<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\database\seeders\GovernorateSeeder;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Models\EquipmentListing;
use Tests\TestCase;

final class GovernorateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.governorates.index'))->assertRedirect(route('admin.login'));
    }

    public function test_there_is_no_store_or_destroy_route(): void
    {
        $this->assertFalse(Route::has('admin.governorates.store'));
        $this->assertFalse(Route::has('admin.governorates.destroy'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(GovernorateSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $cairo = Governorate::query()->where('slug', 'cairo')->firstOrFail();

        $this->actingAs($admin, 'admin')->get(route('admin.governorates.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.governorates.update', $cairo), $this->payload())
            ->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.governorates.active', $cairo))
            ->assertForbidden();

        $this->assertSame('القاهرة', $cairo->refresh()->name_ar);
    }

    public function test_a_view_only_admin_can_list_but_not_edit(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(GovernorateSeeder::class);

        $admin = $this->admin('viewer@massah.test');
        $admin->givePermissionTo(Permission::GovernoratesView->value);
        $cairo = Governorate::query()->where('slug', 'cairo')->firstOrFail();

        $this->actingAs($admin, 'admin')->get(route('admin.governorates.index'))->assertOk();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.governorates.update', $cairo), $this->payload('قاهرة', 'Greater Cairo'))
            ->assertForbidden();
    }

    public function test_index_renders_the_seeded_governorates_with_a_listings_count(): void
    {
        $admin = $this->superAdmin();
        $this->seed(GovernorateSeeder::class);
        $this->listingIn('cairo');

        $ordered = Governorate::query()->ordered()->pluck('slug');
        $cairoIndex = $ordered->search('cairo');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.governorates.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Catalog/Governorates/Index')
                ->has('governorates', count(GovernorateSeeder::definitions()))
                ->where('governorates.'.$cairoIndex.'.slug', 'cairo')
                ->where('governorates.'.$cairoIndex.'.listings_count', 1));
    }

    public function test_update_changes_both_names_and_keeps_the_slug(): void
    {
        $admin = $this->superAdmin();
        $this->seed(GovernorateSeeder::class);
        $cairo = Governorate::query()->where('slug', 'cairo')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.governorates.update', $cairo), $this->payload('القاهرة الكبرى', 'Greater Cairo'))
            ->assertSessionHasNoErrors();

        $cairo->refresh();

        $this->assertSame('القاهرة الكبرى', $cairo->name_ar);
        $this->assertSame('Greater Cairo', $cairo->name_en);
        $this->assertSame('cairo', $cairo->slug);
    }

    public function test_running_the_seeder_again_keeps_admin_edits(): void
    {
        $this->seed(GovernorateSeeder::class);
        Governorate::query()->where('slug', 'cairo')->update(['name_ar' => 'القاهرة الكبرى', 'is_active' => false]);

        $this->seed(GovernorateSeeder::class);

        $cairo = Governorate::query()->where('slug', 'cairo')->firstOrFail();

        $this->assertSame('القاهرة الكبرى', $cairo->name_ar);
        $this->assertFalse($cairo->is_active);
        $this->assertDatabaseCount('governorates', count(GovernorateSeeder::definitions()));
    }

    public function test_a_duplicate_name_fails_validation(): void
    {
        $admin = $this->superAdmin();
        $this->seed(GovernorateSeeder::class);
        $giza = Governorate::query()->where('slug', 'giza')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.governorates.index'))
            ->put(route('admin.governorates.update', $giza), $this->payload('القاهرة', 'Giza'))
            ->assertSessionHasErrors('name_ar');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.governorates.index'))
            ->put(route('admin.governorates.update', $giza), $this->payload('الجيزة', 'Cairo'))
            ->assertSessionHasErrors('name_en');

        $this->assertSame('الجيزة', $giza->refresh()->name_ar);
    }

    public function test_saving_the_same_name_is_allowed(): void
    {
        $admin = $this->superAdmin();
        $this->seed(GovernorateSeeder::class);
        $cairo = Governorate::query()->where('slug', 'cairo')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.governorates.update', $cairo), $this->payload('القاهرة', 'Cairo'))
            ->assertSessionHasNoErrors();
    }

    public function test_active_toggle_flips_the_flag(): void
    {
        $admin = $this->superAdmin();
        $this->seed(GovernorateSeeder::class);
        $cairo = Governorate::query()->where('slug', 'cairo')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.governorates.active', $cairo))
            ->assertRedirect();
        $this->assertFalse($cairo->refresh()->is_active);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.governorates.active', $cairo))
            ->assertRedirect();
        $this->assertTrue($cairo->refresh()->is_active);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $nameAr = 'القاهرة', string $nameEn = 'Cairo', bool $active = true): array
    {
        return ['name_ar' => $nameAr, 'name_en' => $nameEn, 'is_active' => $active];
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

    private function listingIn(string $slug): void
    {
        $governorate = Governorate::query()->where('slug', $slug)->firstOrFail();

        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $category = EquipmentCategory::query()->create([
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'slug' => 'total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'total-station',
        ]);

        EquipmentListing::query()->forceCreate([
            'public_id' => (string) Str::ulid(),
            'slug' => 'listing-cairo',
            'account_id' => $account->id,
            'direction' => 'offer',
            'deal_type' => 'sale',
            'category_id' => $category->id,
            'title' => 'Leica Total Station',
            'governorate_id' => $governorate->id,
            'whatsapp_number' => '+201001234567',
            'status' => 'active',
            'content_updated_at' => now(),
        ]);
    }
}
