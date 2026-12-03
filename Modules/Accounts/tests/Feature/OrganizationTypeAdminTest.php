<?php

declare(strict_types=1);

namespace Modules\Accounts\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\database\seeders\OrganizationTypeSeeder;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationProfileRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Tests\TestCase;

final class OrganizationTypeAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.organization-types.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $type = $this->type('مكتب استشاري', 'Survey Consultant');

        $this->actingAs($admin, 'admin')->get(route('admin.organization-types.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')->post(route('admin.organization-types.store'), $this->payload())->assertForbidden();
        $this->actingAs($admin, 'admin')->put(route('admin.organization-types.update', $type), $this->payload())->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.organization-types.active', $type))->assertForbidden();
        $this->actingAs($admin, 'admin')->delete(route('admin.organization-types.destroy', $type))->assertForbidden();

        $this->assertTrue($type->refresh()->is_active);
    }

    public function test_view_permission_can_list_but_cannot_create_or_delete(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('viewer@massah.test');
        $admin->givePermissionTo(Permission::OrganizationTypesView->value);
        $type = $this->type('مكتب استشاري', 'Survey Consultant');

        $this->actingAs($admin, 'admin')->get(route('admin.organization-types.index'))->assertOk();
        $this->actingAs($admin, 'admin')->post(route('admin.organization-types.store'), $this->payload())->assertForbidden();
        $this->actingAs($admin, 'admin')->delete(route('admin.organization-types.destroy', $type))->assertForbidden();
    }

    public function test_index_counts_profiles_and_hides_the_internal_id(): void
    {
        $admin = $this->superAdmin();
        $this->seed(OrganizationTypeSeeder::class);

        $type = $this->app->make(OrganizationTypeRepositoryInterface::class)->findBySlug('engineering-office');
        $this->assertInstanceOf(OrganizationType::class, $type);
        $this->profileFor($type);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.organization-types.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Accounts/OrganizationTypes/Index')
                ->has('organizationTypes', 3)
                ->missing('organizationTypes.0.id')
                ->where('organizationTypes', function (Collection $types): bool {
                    $office = $types->firstWhere('slug', 'engineering-office');

                    return is_array($office)
                        && $office['profiles_count'] === 1
                        && ! array_key_exists('id', $office);
                }));
    }

    public function test_create_makes_a_slug_and_rejects_duplicate_names(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.organization-types.store'), [
                'name_ar' => 'مكتب استشاري',
                'name_en' => 'Survey Consultant',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $type = OrganizationType::query()->where('slug', 'survey-consultant')->first();

        $this->assertInstanceOf(OrganizationType::class, $type);
        $this->assertTrue($type->is_active);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.organization-types.store'), [
                'name_ar' => 'مكتب استشاري',
                'name_en' => 'Another Office',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('name_ar');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.organization-types.store'), [
                'name_ar' => 'مكتب آخر',
                'name_en' => 'Survey Consultant',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('name_en');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.organization-types.store'), [
                'name_ar' => 'مكتب ثالث',
                'name_en' => 'Survey Consultant!',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('organization_types', [
            'name_en' => 'Survey Consultant!',
            'slug' => 'survey-consultant-2',
        ]);
    }

    public function test_update_keeps_the_slug(): void
    {
        $admin = $this->superAdmin();
        $type = $this->type('مكتب استشاري', 'Survey Consultant');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.organization-types.update', $type), [
                'name_ar' => 'مكتب استشاري عام',
                'name_en' => 'General Survey Bureau',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $type->refresh();
        $this->assertSame('survey-consultant', $type->slug);
        $this->assertSame('مكتب استشاري عام', $type->name_ar);
        $this->assertSame('General Survey Bureau', $type->name_en);
    }

    public function test_activate_flips_is_active(): void
    {
        $admin = $this->superAdmin();
        $type = $this->type('مكتب استشاري', 'Survey Consultant');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.organization-types.active', $type))
            ->assertRedirect();
        $this->assertFalse($type->refresh()->is_active);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.organization-types.active', $type))
            ->assertRedirect();
        $this->assertTrue($type->refresh()->is_active);
    }

    public function test_an_unused_type_can_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $type = $this->type('مكتب استشاري', 'Survey Consultant');

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.organization-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('organization_types', ['slug' => 'survey-consultant']);
    }

    public function test_a_type_used_by_a_profile_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $type = $this->type('مكتب استشاري', 'Survey Consultant');
        $this->profileFor($type);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.organization-types.destroy', $type))
            ->assertSessionHasErrors('organization_type');

        $this->assertDatabaseHas('organization_types', ['slug' => 'survey-consultant']);
    }

    public function test_reseeding_does_not_overwrite_a_renamed_type(): void
    {
        $this->seed(OrganizationTypeSeeder::class);

        $type = $this->app->make(OrganizationTypeRepositoryInterface::class)->findBySlug('engineering-office');
        $this->assertInstanceOf(OrganizationType::class, $type);
        $type->forceFill(['name_ar' => 'مكتب مساحة', 'is_active' => false])->save();

        $this->seed(OrganizationTypeSeeder::class);

        $type->refresh();
        $this->assertSame('مكتب مساحة', $type->name_ar);
        $this->assertFalse($type->is_active);
    }

    /**
     * @return array{name_ar: string, name_en: string, is_active: bool}
     */
    private function payload(): array
    {
        return [
            'name_ar' => 'مورد معدات',
            'name_en' => 'Equipment Supplier',
            'is_active' => true,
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

    private function type(string $nameAr, string $nameEn): OrganizationType
    {
        return $this->app->make(OrganizationTypeRepositoryInterface::class)->create([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'slug' => 'survey-consultant',
            'is_active' => true,
        ]);
    }

    private function profileFor(OrganizationType $type): void
    {
        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Organization,
            'email' => 'office@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $governorate = Governorate::query()->firstOrCreate(['slug' => 'cairo'], [
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'is_active' => true,
        ]);

        $this->app->make(OrganizationProfileRepositoryInterface::class)->create([
            'account_id' => $account->id,
            'organization_type_id' => $type->id,
            'name' => 'مكتب النيل',
            'slug' => 'nile-office',
            'governorate_id' => $governorate->id,
        ]);
    }
}
