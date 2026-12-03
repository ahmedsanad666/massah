<?php

declare(strict_types=1);

namespace Modules\Admins\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Modules\Core\Enums\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.admins.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.roles.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $actor = $this->admin('editor@massah.test');
        $target = $this->admin('other@massah.test');
        $role = Role::findByName(Admin::SUPER_ADMIN_ROLE, 'admin');

        $this->actingAs($actor, 'admin')->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs($actor, 'admin')->post(route('admin.admins.store'), $this->adminPayload())->assertForbidden();
        $this->actingAs($actor, 'admin')->put(route('admin.admins.update', $target), $this->adminPayload())->assertForbidden();
        $this->actingAs($actor, 'admin')->patch(route('admin.admins.active', $target))->assertForbidden();
        $this->actingAs($actor, 'admin')->delete(route('admin.admins.destroy', $target))->assertForbidden();
        $this->actingAs($actor, 'admin')->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($actor, 'admin')->post(route('admin.roles.store'), $this->rolePayload())->assertForbidden();
        $this->actingAs($actor, 'admin')->put(route('admin.roles.update', $role), $this->rolePayload('Super Admin'))->assertForbidden();
        $this->actingAs($actor, 'admin')->delete(route('admin.roles.destroy', $role))->assertForbidden();
    }

    public function test_view_permission_can_list_admins_but_cannot_create_or_open_roles(): void
    {
        $this->seed(PermissionSeeder::class);

        $actor = $this->admin('viewer@massah.test');
        $actor->givePermissionTo(Permission::AdminsView->value);

        $this->actingAs($actor, 'admin')->get(route('admin.admins.index'))->assertOk();
        $this->actingAs($actor, 'admin')->post(route('admin.admins.store'), $this->adminPayload())->assertForbidden();
        $this->actingAs($actor, 'admin')->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_create_stores_the_role_and_hides_id_and_password(): void
    {
        $admin = $this->superAdmin();
        $this->editorRole();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.admins.store'), $this->adminPayload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $created = Admin::query()->where('email', 'new@massah.test')->first();

        $this->assertInstanceOf(Admin::class, $created);
        $this->assertTrue($created->hasRole('Editor'));
        $this->assertTrue(Hash::check('secret-secret', $created->password));
        $this->assertSame(26, strlen($created->public_id));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.admins.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Admins/Index')
                ->missing('admins.0.id')
                ->missing('admins.0.password')
                ->where('admins', function (Collection $admins): bool {
                    $row = $admins->firstWhere('email', 'new@massah.test');

                    return is_array($row)
                        && ! array_key_exists('id', $row)
                        && ! array_key_exists('password', $row)
                        && $row['roles'] === ['Editor'];
                }));
    }

    public function test_a_non_super_admin_cannot_assign_the_super_admin_role(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $actor = $this->admin('editor@massah.test');
        $actor->givePermissionTo(Permission::AdminsCreate->value);

        $this->actingAs($actor, 'admin')
            ->post(route('admin.admins.store'), $this->adminPayload(roles: [Admin::SUPER_ADMIN_ROLE]))
            ->assertSessionHasErrors('roles');

        $this->assertDatabaseMissing('admins', ['email' => 'new@massah.test']);
    }

    public function test_a_non_super_admin_cannot_edit_deactivate_or_delete_a_super_admin(): void
    {
        // WHY: Generated, so secret scanners do not report a test value as a leaked password.
        $newPassword = Str::password(16);
        $super = $this->superAdmin();
        // WHY: A second Super Admin, so the "last one" rule is not what blocks the request.
        $this->admin('second@massah.test')->assignRole(Admin::SUPER_ADMIN_ROLE);

        $actor = $this->admin('editor@massah.test');
        $actor->givePermissionTo(Permission::AdminsEdit->value, Permission::AdminsDelete->value);

        $this->actingAs($actor, 'admin')
            ->put(route('admin.admins.update', $super), [
                'name' => 'Owner',
                'email' => 'taken-over@massah.test',
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
                'is_active' => true,
                'roles' => [Admin::SUPER_ADMIN_ROLE],
            ])
            ->assertSessionHasErrors('roles');

        $this->actingAs($actor, 'admin')
            ->patch(route('admin.admins.active', $super))
            ->assertSessionHasErrors('admin');

        $this->actingAs($actor, 'admin')
            ->delete(route('admin.admins.destroy', $super))
            ->assertSessionHasErrors('admin');

        $super->refresh();
        $this->assertSame('owner@massah.test', $super->email);
        $this->assertTrue(Hash::check('secret-secret', $super->password));
        $this->assertTrue($super->is_active);
    }

    public function test_a_role_name_with_a_slash_is_rejected(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.roles.store'), $this->rolePayload('Editor/Reviewer'))
            ->assertSessionHasErrors('name');
    }

    public function test_a_blank_password_on_edit_keeps_the_hash(): void
    {
        // WHY: Generated, so secret scanners do not report a test value as a leaked password.
        $newPassword = Str::password(16);
        $actor = $this->superAdmin();
        $this->editorRole();
        $target = $this->admin('editor@massah.test');
        $this->app->make(AdminRepositoryInterface::class)->syncRoles($target, ['Editor']);
        $hash = $target->password;

        $this->actingAs($actor, 'admin')
            ->put(route('admin.admins.update', $target), [
                'name' => 'Editor',
                'email' => 'editor@massah.test',
                'password' => '',
                'password_confirmation' => '',
                'is_active' => true,
                'roles' => ['Editor'],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($hash, $target->refresh()->password);

        $this->actingAs($actor, 'admin')
            ->put(route('admin.admins.update', $target), [
                'name' => 'Editor',
                'email' => 'editor@massah.test',
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
                'is_active' => true,
                'roles' => ['Editor'],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check($newPassword, $target->refresh()->password));
    }

    public function test_an_admin_cannot_deactivate_or_delete_themselves(): void
    {
        $actor = $this->superAdmin();

        $this->actingAs($actor, 'admin')
            ->patch(route('admin.admins.active', $actor))
            ->assertSessionHasErrors('admin');
        $this->assertTrue($actor->refresh()->is_active);

        $this->actingAs($actor, 'admin')
            ->delete(route('admin.admins.destroy', $actor))
            ->assertSessionHasErrors('admin');
        $this->assertDatabaseHas('admins', ['email' => $actor->email]);
    }

    public function test_the_last_active_super_admin_cannot_be_deactivated_or_unassigned(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->editorRole();

        $super = $this->admin('owner@massah.test');
        $super->assignRole(Admin::SUPER_ADMIN_ROLE);

        $editor = $this->admin('editor@massah.test');
        $editor->givePermissionTo(Permission::AdminsEdit->value);

        $this->actingAs($editor, 'admin')
            ->patch(route('admin.admins.active', $super))
            ->assertSessionHasErrors('admin');
        $this->assertTrue($super->refresh()->is_active);

        $this->actingAs($super, 'admin')
            ->put(route('admin.admins.update', $super), [
                'name' => 'Owner',
                'email' => 'owner@massah.test',
                'password' => '',
                'password_confirmation' => '',
                'is_active' => true,
                'roles' => ['Editor'],
            ])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($super->refresh()->hasRole(Admin::SUPER_ADMIN_ROLE));
    }

    public function test_the_super_admin_role_cannot_be_renamed_or_deleted(): void
    {
        $actor = $this->superAdmin();
        $role = Role::findByName(Admin::SUPER_ADMIN_ROLE, 'admin');

        $this->actingAs($actor, 'admin')
            ->put(route('admin.roles.update', $role), [
                'name' => 'Owner Role',
                'permissions' => [Permission::ListingsView->value],
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('roles', ['name' => 'Owner Role']);

        $this->actingAs($actor, 'admin')
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', [
            'name' => Admin::SUPER_ADMIN_ROLE,
            'guard_name' => 'admin',
        ]);
    }

    public function test_a_role_assigned_to_an_admin_cannot_be_deleted_and_an_unused_one_can(): void
    {
        $actor = $this->superAdmin();
        $role = $this->editorRole();
        $editor = $this->admin('editor@massah.test');
        $this->app->make(AdminRepositoryInterface::class)->syncRoles($editor, ['Editor']);

        $this->actingAs($actor, 'admin')
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['name' => 'Editor', 'guard_name' => 'admin']);

        $this->actingAs($actor, 'admin')
            ->post(route('admin.roles.store'), $this->rolePayload('Temp'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $temp = Role::findByName('Temp', 'admin');

        $this->actingAs($actor, 'admin')
            ->delete(route('admin.roles.destroy', $temp))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('roles', ['name' => 'Temp', 'guard_name' => 'admin']);
    }

    public function test_an_unknown_permission_name_is_rejected(): void
    {
        $actor = $this->superAdmin();

        $this->actingAs($actor, 'admin')
            ->post(route('admin.roles.store'), [
                'name' => 'Reviewer',
                'permissions' => ['not.real'],
            ])
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('roles', ['name' => 'Reviewer']);
    }

    public function test_role_permissions_sync_and_the_catalog_lists_every_permission(): void
    {
        $actor = $this->superAdmin();

        $this->actingAs($actor, 'admin')
            ->post(route('admin.roles.store'), [
                'name' => 'Reviewer',
                'permissions' => [Permission::ListingsView->value, Permission::ListingsEdit->value],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $role = Role::findByName('Reviewer', 'admin');

        $this->actingAs($actor, 'admin')
            ->put(route('admin.roles.update', $role), [
                'name' => 'Reviewer',
                'permissions' => [Permission::ListingsEdit->value],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $role = Role::findByName('Reviewer', 'admin');
        $this->assertSame([Permission::ListingsEdit->value], $role->permissions->pluck('name')->all());

        $this->actingAs($actor, 'admin')
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Admins/Roles')
                ->where('permissionGroups', function (Collection $groups): bool {
                    $names = $groups
                        ->flatMap(fn (array $group): array => array_column($group['permissions'], 'name'))
                        ->all();

                    return array_diff(Permission::values(), $names) === [];
                }));
    }

    /**
     * @param  list<string>  $roles
     * @return array{name: string, email: string, password: string, password_confirmation: string, is_active: bool, roles: list<string>}
     */
    private function adminPayload(array $roles = ['Editor']): array
    {
        return [
            'name' => 'New Admin',
            'email' => 'new@massah.test',
            'password' => 'secret-secret',
            'password_confirmation' => 'secret-secret',
            'is_active' => true,
            'roles' => $roles,
        ];
    }

    /**
     * @return array{name: string, permissions: list<string>}
     */
    private function rolePayload(string $name = 'Reviewer'): array
    {
        return [
            'name' => $name,
            'permissions' => [Permission::ListingsView->value],
        ];
    }

    private function superAdmin(): Admin
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = $this->admin('owner@massah.test');
        $admin->assignRole(Admin::SUPER_ADMIN_ROLE);

        return $admin;
    }

    private function admin(string $email): Admin
    {
        return $this->app->make(AdminRepositoryInterface::class)->create([
            'name' => 'Admin',
            'email' => $email,
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
    }

    private function editorRole(): Role
    {
        return $this->app->make(RoleRepositoryInterface::class)->create([
            'name' => 'Editor',
        ]);
    }
}
