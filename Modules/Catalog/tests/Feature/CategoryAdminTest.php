<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Business\Services\CategoryQueryService;
use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Tests\TestCase;

final class CategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.categories.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_cannot_create_a_category(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name_ar' => 'أجهزة المساحة',
                'name_en' => 'Survey Instruments',
                'icon' => CategoryIcon::Compass->value,
            ])
            ->assertForbidden();
    }

    public function test_super_admin_creates_a_root_a_child_and_a_unique_slug(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name_ar' => 'أجهزة المساحة',
                'name_en' => 'Survey Instruments',
                'icon' => CategoryIcon::Compass->value,
            ])
            ->assertRedirect();

        $parent = EquipmentCategory::query()->where('slug', 'survey-instruments')->first();

        $this->assertInstanceOf(EquipmentCategory::class, $parent);
        $this->assertNull($parent->parent_id);
        $this->assertTrue($parent->is_active);
        $this->assertSame(0, $parent->sort_order);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name_ar' => 'محطات روبوتية',
                'name_en' => 'Robotic Total Stations',
                'parent_id' => $parent->id,
                'sort_order' => 1,
                'icon' => CategoryIcon::Level->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_categories', [
            'slug' => 'robotic-total-stations',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name_ar' => 'نسخة',
                'name_en' => 'Survey Instruments',
                'icon' => CategoryIcon::Compass->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_categories', [
            'name_ar' => 'نسخة',
            'slug' => 'survey-instruments-2',
        ]);
    }

    public function test_store_requires_an_icon(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.store'), [
                'name_ar' => 'أجهزة المساحة',
                'name_en' => 'Survey Instruments',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('icon');

        $this->assertDatabaseMissing('equipment_categories', ['slug' => 'survey-instruments']);
    }

    public function test_store_rejects_an_icon_outside_the_set(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.store'), [
                'name_ar' => 'أجهزة المساحة',
                'name_en' => 'Survey Instruments',
                'icon' => 'not-an-icon',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('icon');

        $this->assertDatabaseMissing('equipment_categories', ['slug' => 'survey-instruments']);
    }

    public function test_store_saves_the_chosen_icon(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name_ar' => 'مستويات',
                'name_en' => 'Levels',
                'icon' => CategoryIcon::TotalStation->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_categories', [
            'slug' => 'levels',
            'icon' => 'total-station',
        ]);
    }

    public function test_updating_the_arabic_name_keeps_the_slug(): void
    {
        $admin = $this->superAdmin();
        $category = $this->category('survey-instruments');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $category), [
                'name_ar' => 'أجهزة الرصد',
                'name_en' => 'Survey Instruments',
                'sort_order' => 3,
                'is_active' => true,
                'icon' => CategoryIcon::Drone->value,
            ])
            ->assertRedirect();

        $category->refresh();

        $this->assertSame('أجهزة الرصد', $category->name_ar);
        $this->assertSame('survey-instruments', $category->slug);
        $this->assertSame(3, $category->sort_order);
    }

    public function test_update_changes_the_icon(): void
    {
        $admin = $this->superAdmin();
        $category = $this->category('survey-instruments');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $category), [
                'name_ar' => 'أجهزة المساحة',
                'name_en' => 'Survey Instruments',
                'sort_order' => 0,
                'is_active' => true,
                'icon' => CategoryIcon::Prism->value,
            ])
            ->assertRedirect();

        $this->assertSame(CategoryIcon::Prism, $category->refresh()->icon);
    }

    public function test_a_category_cannot_be_its_own_parent(): void
    {
        $admin = $this->superAdmin();
        $category = $this->category('survey-instruments');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $category), [
                'name_ar' => 'أجهزة المساحة',
                'name_en' => 'Survey Instruments',
                'parent_id' => $category->id,
                'sort_order' => 0,
                'is_active' => true,
                'icon' => CategoryIcon::Compass->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($category->refresh()->parent_id);
    }

    public function test_a_parent_with_children_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $parent = $this->category('survey-instruments');
        $this->category('levels', $parent->id);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $parent))
            ->assertRedirect()
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('equipment_categories', [
            'slug' => 'survey-instruments',
        ]);
    }

    public function test_the_active_endpoint_hides_a_category(): void
    {
        $admin = $this->superAdmin();
        $category = $this->category('survey-instruments');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->patch(route('admin.categories.active', $category))
            ->assertRedirect();

        $this->assertFalse($category->refresh()->is_active);
    }

    public function test_the_admin_query_payload_includes_the_icon_key(): void
    {
        $this->category('survey-instruments', icon: CategoryIcon::Compass);

        $rows = $this->app->make(CategoryQueryService::class)->listForAdmin();

        $this->assertSame('compass', $rows[0]['icon']);
    }

    public function test_the_admin_query_payload_is_a_tree_with_listing_counts(): void
    {
        $parent = $this->category('survey-instruments');
        $child = $this->category('levels', $parent->id);
        $this->category('drones');

        $rows = $this->app->make(CategoryQueryService::class)->listForAdmin();

        $this->assertCount(2, $rows);
        $this->assertSame('survey-instruments', $rows[0]['slug']);
        $this->assertSame(0, $rows[0]['listings_count']);
        $this->assertCount(1, $rows[0]['children']);
        $this->assertSame($child->id, $rows[0]['children'][0]['id']);
        $this->assertSame($parent->id, $rows[0]['children'][0]['parent_id']);
        $this->assertSame([], $rows[0]['children'][0]['children']);
    }

    public function test_index_renders_the_page_with_the_tree_and_icon_keys(): void
    {
        $admin = $this->superAdmin();
        $this->category('survey-instruments');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Catalog/Categories/Index')
                ->has('categories', 1)
                ->has('icons', count(CategoryIcon::cases())));
    }

    public function test_writes_flash_a_success_message(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.store'), [
                'name_ar' => 'مستويات',
                'name_en' => 'Levels',
                'icon' => CategoryIcon::Ruler->value,
            ])
            ->assertSessionHas('success', 'تم إنشاء التصنيف بنجاح.');

        $category = EquipmentCategory::query()->where('slug', 'levels')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $category), [
                'name_ar' => 'مستويات',
                'name_en' => 'Levels',
                'sort_order' => 0,
                'is_active' => true,
                'icon' => CategoryIcon::Ruler->value,
            ])
            ->assertSessionHas('success', 'تم تحديث التصنيف بنجاح.');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->patch(route('admin.categories.active', $category))
            ->assertSessionHas('success', 'تم إخفاء التصنيف.');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('success', 'تم حذف التصنيف.');

        $this->assertDatabaseMissing('equipment_categories', ['slug' => 'levels']);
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

    private function category(
        string $slug,
        ?int $parentId = null,
        CategoryIcon $icon = CategoryIcon::Compass,
    ): EquipmentCategory {
        return EquipmentCategory::query()->create([
            'name_ar' => 'تصنيف',
            'name_en' => $slug,
            'slug' => $slug,
            'parent_id' => $parentId,
            'is_active' => true,
            'sort_order' => 0,
            'icon' => $icon,
        ]);
    }
}
