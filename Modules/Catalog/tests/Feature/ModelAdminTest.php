<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Models\EquipmentListing;
use Tests\TestCase;

final class ModelAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.models.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')->get(route('admin.models.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.models.store'), $this->payload($model->brand_id, $model->category_id))
            ->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.models.update', $model), $this->payload($model->brand_id, $model->category_id))
            ->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.models.active', $model))->assertForbidden();
        $this->actingAs($admin, 'admin')->delete(route('admin.models.destroy', $model))->assertForbidden();

        $this->assertDatabaseHas('equipment_models', ['id' => $model->id, 'is_active' => true]);
    }

    public function test_a_view_only_admin_can_list_but_not_write(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('viewer@massah.test');
        $admin->givePermissionTo(Permission::ModelsView->value);
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')->get(route('admin.models.index'))->assertOk();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.models.store'), $this->payload($model->brand_id, $model->category_id, 'TS09'))
            ->assertForbidden();
    }

    public function test_index_renders_models_with_brand_and_category_names(): void
    {
        $admin = $this->superAdmin();
        $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.models.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Catalog/Models/Index')
                ->has('models', 1)
                ->where('models.0.name', 'TS07')
                ->where('models.0.brand_name', 'Leica')
                ->where('models.0.listings_count', 0)
                ->has('options.brands')
                ->has('options.categories'));
    }

    public function test_create_builds_a_slug_from_brand_and_name_with_a_numeric_suffix_on_collision(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica');
        $category = $this->category();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.models.store'), $this->payload($brand->id, $category->id, 'TS07'))
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_models', ['slug' => 'leica-ts07', 'is_active' => true]);

        // A different name that slugs to the same value gets a suffix.
        $this->actingAs($admin, 'admin')
            ->post(route('admin.models.store'), $this->payload($brand->id, $category->id, 'TS-07'))
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_models', ['name' => 'TS-07', 'slug' => 'leica-ts-07']);
        $this->assertSame(2, EquipmentModel::query()->count());
    }

    public function test_the_same_name_is_allowed_under_two_brands_but_not_twice_under_one(): void
    {
        $admin = $this->superAdmin();
        $leica = $this->brand('Leica');
        $trimble = $this->brand('Trimble');
        $category = $this->category();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.models.store'), $this->payload($leica->id, $category->id, 'S7'))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.models.store'), $this->payload($trimble->id, $category->id, 'S7'))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.models.index'))
            ->post(route('admin.models.store'), $this->payload($leica->id, $category->id, 'S7'))
            ->assertSessionHasErrors('name');

        $this->assertSame(2, EquipmentModel::query()->count());
    }

    public function test_inactive_brand_or_category_is_rejected(): void
    {
        $admin = $this->superAdmin();
        $brand = $this->brand('Leica', active: false);
        $category = $this->category();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.models.index'))
            ->post(route('admin.models.store'), $this->payload($brand->id, $category->id))
            ->assertSessionHasErrors('brand_id');

        $this->assertSame(0, EquipmentModel::query()->count());
    }

    public function test_update_changes_the_name_but_keeps_the_slug(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.models.update', $model), $this->payload($model->brand_id, $model->category_id, 'TS07 Plus'))
            ->assertSessionHasNoErrors();

        $model->refresh();

        $this->assertSame('TS07 Plus', $model->name);
        $this->assertSame('leica-ts07', $model->slug);
    }

    public function test_active_toggle_flips_the_flag(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')->patch(route('admin.models.active', $model))->assertRedirect();
        $this->assertFalse($model->refresh()->is_active);

        $this->actingAs($admin, 'admin')->patch(route('admin.models.active', $model))->assertRedirect();
        $this->assertTrue($model->refresh()->is_active);
    }

    public function test_delete_removes_an_unused_model(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')->delete(route('admin.models.destroy', $model))->assertRedirect();

        $this->assertDatabaseMissing('equipment_models', ['id' => $model->id]);
    }

    public function test_a_model_used_by_a_listing_cannot_be_deleted_or_moved_to_another_brand(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');
        $other = $this->brand('Trimble');
        $this->listingFor($model);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.models.index'))
            ->delete(route('admin.models.destroy', $model))
            ->assertSessionHasErrors('model');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.models.index'))
            ->put(route('admin.models.update', $model), $this->payload($other->id, $model->category_id, 'TS07'))
            ->assertSessionHasErrors('brand_id');

        $this->assertDatabaseHas('equipment_models', ['id' => $model->id, 'brand_id' => $model->brand_id]);
    }

    public function test_a_brand_or_category_with_models_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.brands.index'))
            ->delete(route('admin.brands.destroy', $model->brand))
            ->assertSessionHasErrors();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $model->category))
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('equipment_models', ['id' => $model->id]);
    }

    // --------------------------------------------------------------- helpers

    /**
     * @return array<string, mixed>
     */
    private function payload(int $brandId, int $categoryId, string $name = 'TS07'): array
    {
        return ['brand_id' => $brandId, 'category_id' => $categoryId, 'name' => $name, 'is_active' => true];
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

    private function brand(string $name, bool $active = true): EquipmentBrand
    {
        return EquipmentBrand::query()->firstOrCreate(['slug' => strtolower($name)], [
            'name' => $name,
            'is_active' => $active,
        ]);
    }

    private function category(): EquipmentCategory
    {
        return EquipmentCategory::query()->firstOrCreate(['slug' => 'total-stations'], [
            'name_ar' => '????? ?????',
            'name_en' => 'Total Stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'total-station',
        ]);
    }

    private function model(string $brandName, string $name): EquipmentModel
    {
        return EquipmentModel::query()->create([
            'brand_id' => $this->brand($brandName)->id,
            'category_id' => $this->category()->id,
            'name' => $name,
            'slug' => strtolower($brandName.'-'.$name),
            'is_active' => true,
        ]);
    }

    private function listingFor(EquipmentModel $model): void
    {
        EquipmentListing::query()->forceCreate([
            'public_id' => (string) Str::ulid(),
            'slug' => 'listing-1',
            'account_id' => $this->account()->id,
            'direction' => 'offer',
            'deal_type' => 'sale',
            'category_id' => $model->category_id,
            'brand_id' => $model->brand_id,
            'model_id' => $model->id,
            'title' => 'Leica TS07',
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => 'active',
            'content_updated_at' => now(),
        ]);
    }

    private function account(): Account
    {
        return $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
    }

    private function governorate(): Governorate
    {
        return Governorate::query()->firstOrCreate(['slug' => 'cairo'], [
            'name_ar' => '???????',
            'name_en' => 'Cairo',
            'is_active' => true,
        ]);
    }
}
