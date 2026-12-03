<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Business\Services\BrandQueryService;
use Modules\Catalog\Data\database\seeders\BrandSeeder;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Tests\TestCase;

final class BrandAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.brands.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $brand = $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.brands.index'))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.brands.store'), ['name' => 'Trimble'])
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.brands.update', $brand), ['name' => 'Leica 2', 'is_active' => true])
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.brands.active', $brand))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.brands.destroy', $brand))
            ->assertForbidden();

        $this->assertDatabaseHas('equipment_brands', ['slug' => 'leica', 'is_active' => true]);
    }

    public function test_create_makes_a_unique_slug_and_defaults_to_active(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.brands.store'), ['name' => 'Leica'])
            ->assertRedirect();

        $brand = EquipmentBrand::query()->where('slug', 'leica')->first();

        $this->assertInstanceOf(EquipmentBrand::class, $brand);
        $this->assertTrue($brand->is_active);

        // A different name that slugs to the same value gets a numeric suffix.
        $this->actingAs($admin, 'admin')
            ->post(route('admin.brands.store'), ['name' => 'LEICA!'])
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_brands', ['name' => 'LEICA!', 'slug' => 'leica-2']);
    }

    public function test_a_name_with_no_latin_letters_still_gets_a_slug(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.brands.store'), ['name' => '٭٭٭'])
            ->assertRedirect();

        $brand = EquipmentBrand::query()->firstOrFail();

        $this->assertNotSame('', $brand->slug);
    }

    public function test_a_duplicate_name_fails_validation(): void
    {
        $admin = $this->superAdmin();
        $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->post(route('admin.brands.store'), ['name' => 'Leica'])
            ->assertRedirect(route('admin.brands.index'))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, EquipmentBrand::query()->count());
    }

    public function test_a_name_is_required(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->post(route('admin.brands.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_update_changes_the_name_but_keeps_the_slug(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->put(route('admin.brands.update', $brand), [
                'name' => 'Leica Geosystems',
                'is_active' => false,
            ])
            ->assertRedirect();

        $brand->refresh();

        $this->assertSame('Leica Geosystems', $brand->name);
        $this->assertSame('leica', $brand->slug);
        $this->assertFalse($brand->is_active);
    }

    public function test_saving_without_renaming_is_not_a_duplicate(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->put(route('admin.brands.update', $brand), [
                'name' => 'Leica',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_renaming_to_another_brands_name_fails(): void
    {
        $admin = $this->superAdmin();
        $this->brand('Leica');
        $trimble = $this->brand('Trimble');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->put(route('admin.brands.update', $trimble), [
                'name' => 'Leica',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame('Trimble', $trimble->refresh()->name);
    }

    public function test_the_active_endpoint_toggles_a_brand(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->patch(route('admin.brands.active', $brand))
            ->assertRedirect();

        $this->assertFalse($brand->refresh()->is_active);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->patch(route('admin.brands.active', $brand))
            ->assertRedirect();

        $this->assertTrue($brand->refresh()->is_active);
    }

    public function test_a_brand_used_by_a_listing_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica');
        $this->listingFor($brand);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect()
            ->assertSessionHasErrors('brand');

        $this->assertDatabaseHas('equipment_brands', ['slug' => 'leica']);
    }

    public function test_an_unused_brand_can_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect()
            ->assertSessionHas('success', 'تم حذف الماركة.');

        $this->assertDatabaseMissing('equipment_brands', ['slug' => 'leica']);
    }

    public function test_writes_flash_arabic_success_messages(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->post(route('admin.brands.store'), ['name' => 'Topcon'])
            ->assertSessionHas('success', 'تم إنشاء الماركة بنجاح.');

        $brand = EquipmentBrand::query()->where('slug', 'topcon')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->put(route('admin.brands.update', $brand), ['name' => 'Topcon', 'is_active' => true])
            ->assertSessionHas('success', 'تم تحديث الماركة بنجاح.');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->patch(route('admin.brands.active', $brand))
            ->assertSessionHas('success', 'تم تعطيل الماركة.');
    }

    public function test_the_admin_query_payload_includes_listing_counts_in_name_order(): void
    {
        $leica = $this->brand('Leica');
        $this->brand('Alpha');
        $this->listingFor($leica);

        $rows = $this->app->make(BrandQueryService::class)->listForAdmin();

        $this->assertCount(2, $rows);
        $this->assertSame('Alpha', $rows[0]['name']);
        $this->assertSame(0, $rows[0]['listings_count']);
        $this->assertSame('Leica', $rows[1]['name']);
        $this->assertSame(1, $rows[1]['listings_count']);
    }

    public function test_index_renders_the_page_with_the_brands(): void
    {
        $admin = $this->superAdmin();
        $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.brands.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Catalog/Brands/Index')
                ->has('brands', 1)
                ->where('brands.0.slug', 'leica')
                ->where('brands.0.listings_count', 0));
    }

    public function test_running_the_seeder_again_keeps_a_renamed_brand(): void
    {
        $this->seed(BrandSeeder::class);
        EquipmentBrand::query()->where('slug', 'leica-geosystems')->update(['name' => 'Leica']);

        $this->seed(BrandSeeder::class);

        $this->assertSame('Leica', EquipmentBrand::query()->where('slug', 'leica-geosystems')->value('name'));
    }

    public function test_the_seeder_is_idempotent_and_keeps_a_deactivated_brand_off(): void
    {
        $this->seed(BrandSeeder::class);

        $total = count(BrandSeeder::definitions());
        $this->assertSame($total, EquipmentBrand::query()->count());
        $this->assertSame(
            $total,
            count(array_unique(array_column(BrandSeeder::definitions(), 'slug'))),
        );

        EquipmentBrand::query()->where('slug', 'trimble')->update(['is_active' => false]);

        $this->seed(BrandSeeder::class);

        $this->assertSame($total, EquipmentBrand::query()->count());
        $this->assertFalse(
            EquipmentBrand::query()->where('slug', 'trimble')->firstOrFail()->is_active,
        );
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

    private function brand(string $name): EquipmentBrand
    {
        return EquipmentBrand::query()->create([
            'name' => $name,
            'slug' => strtolower($name),
            'is_active' => true,
        ]);
    }

    private function listingFor(EquipmentBrand $brand): void
    {
        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $category = $this->app->make(CategoryRepositoryInterface::class)->create([
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'slug' => 'total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'compass',
        ]);

        $governorate = $this->app->make(GovernorateRepositoryInterface::class)->create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'slug' => 'cairo',
            'is_active' => true,
        ]);

        $this->app->make(ListingRepositoryInterface::class)->create([
            'slug' => 'total-station-leica',
            'account_id' => $account->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'title' => 'Leica Total Station',
            'governorate_id' => $governorate->id,
            'whatsapp_number' => '01000000000',
            'status' => ListingStatus::Active,
        ]);
    }
}
