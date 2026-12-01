<?php

declare(strict_types=1);

namespace Modules\Admins\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Core\Enums\Permission as PermissionName;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_tables_match_the_erd_and_installed_spatie_packages(): void
    {
        $this->assertTrue(Schema::hasColumns('admins', [
            'id', 'name', 'email', 'password', 'is_active', 'last_login_at', 'created_at', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('admins', 'public_id'));
        $this->assertFalse(Schema::hasColumn('admins', 'deleted_at'));

        $this->assertTrue(Schema::hasTable('permissions'));
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('role_has_permissions'));
        $this->assertTrue(Schema::hasTable('model_has_roles'));
        $this->assertTrue(Schema::hasTable('model_has_permissions'));

        $this->assertTrue(Schema::hasColumns('activity_log', [
            'log_name', 'description', 'event', 'attribute_changes', 'properties',
        ]));
        $this->assertFalse(Schema::hasColumn('activity_log', 'batch_uuid'));
    }

    public function test_permission_seeder_writes_every_enum_case_on_the_admin_guard(): void
    {
        $this->seed(PermissionSeeder::class);

        $stored = Permission::query()->where('guard_name', 'admin')->pluck('name')->all();

        $this->assertEqualsCanonicalizing(PermissionName::values(), $stored);
    }

    public function test_super_admin_bypasses_a_permission_removed_from_the_role(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admins = $this->app->make(AdminRepositoryInterface::class);

        $plain = $admins->create([
            'name' => 'Editor',
            'email' => 'editor@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $this->assertFalse(Gate::forUser($plain)->allows('settings.edit'));

        $super = $admins->create([
            'name' => 'Owner',
            'email' => 'owner@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
        $super->assignRole(Admin::SUPER_ADMIN_ROLE);

        Role::findByName(Admin::SUPER_ADMIN_ROLE, 'admin')->revokePermissionTo('settings.edit');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $super = $admins->findById($super->id);

        $this->assertInstanceOf(Admin::class, $super);
        $this->assertTrue(Gate::forUser($super)->allows('settings.edit'));
    }
}
