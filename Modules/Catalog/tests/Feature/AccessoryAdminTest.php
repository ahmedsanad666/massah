<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\database\seeders\AccessorySeeder;
use Modules\Catalog\Data\Models\Accessory;
use Tests\TestCase;

final class AccessoryAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.accessories.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $accessory = $this->accessory('حقيبة', 'Case');

        $this->actingAs($admin, 'admin')->get(route('admin.accessories.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.accessories.store'), $this->payload('شاحن', 'Charger'))
            ->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.accessories.update', $accessory), $this->payload('حقيبة 2', 'Case 2'))
            ->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.accessories.active', $accessory))->assertForbidden();
        $this->actingAs($admin, 'admin')->delete(route('admin.accessories.destroy', $accessory))->assertForbidden();

        $this->assertDatabaseHas('accessories', ['id' => $accessory->id, 'name_en' => 'Case']);
    }

    public function test_index_renders_accessories(): void
    {
        $admin = $this->superAdmin();
        $this->accessory('حقيبة', 'Case');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accessories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Catalog/Accessories/Index')
                ->has('accessories', 1)
                ->where('accessories.0.name_en', 'Case')
                ->where('accessories.0.listings_count', 0));
    }

    public function test_create_builds_a_slug_from_the_english_name(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.accessories.store'), $this->payload('حقيبة حمل', 'Carrying Case'))
            ->assertRedirect();

        $accessory = Accessory::query()->firstOrFail();

        $this->assertSame('carrying-case', $accessory->slug);
        $this->assertTrue($accessory->is_active);
    }

    public function test_a_duplicate_name_fails_validation(): void
    {
        $admin = $this->superAdmin();
        $this->accessory('حقيبة', 'Case');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accessories.index'))
            ->post(route('admin.accessories.store'), $this->payload('حقيبة', 'Other'))
            ->assertSessionHasErrors('name_ar');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accessories.index'))
            ->post(route('admin.accessories.store'), $this->payload('شيء آخر', 'Case'))
            ->assertSessionHasErrors('name_en');

        $this->assertSame(1, Accessory::query()->count());
    }

    public function test_update_keeps_the_slug_and_allows_the_own_name(): void
    {
        $admin = $this->superAdmin();
        $accessory = $this->accessory('حقيبة', 'Case');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.accessories.update', $accessory), $this->payload('حقيبة جديدة', 'Case', 5))
            ->assertSessionHasNoErrors();

        $accessory->refresh();

        $this->assertSame('حقيبة جديدة', $accessory->name_ar);
        $this->assertSame(5, $accessory->sort_order);
        $this->assertSame('case', $accessory->slug);
    }

    public function test_active_toggle_flips_the_flag(): void
    {
        $admin = $this->superAdmin();
        $accessory = $this->accessory('حقيبة', 'Case');

        $this->actingAs($admin, 'admin')->patch(route('admin.accessories.active', $accessory))->assertRedirect();

        $this->assertFalse($accessory->refresh()->is_active);
    }

    public function test_delete_removes_an_unused_accessory(): void
    {
        $admin = $this->superAdmin();
        $accessory = $this->accessory('حقيبة', 'Case');

        $this->actingAs($admin, 'admin')->delete(route('admin.accessories.destroy', $accessory))->assertRedirect();

        $this->assertDatabaseMissing('accessories', ['id' => $accessory->id]);
    }

    public function test_the_seeder_is_idempotent_and_keeps_admin_changes(): void
    {
        $this->seed(AccessorySeeder::class);
        $count = Accessory::query()->count();

        $this->assertGreaterThan(0, $count);

        $first = Accessory::query()->firstOrFail();
        $first->update(['name_ar' => 'اسم معدّل', 'name_en' => 'Renamed', 'sort_order' => 99, 'is_active' => false]);

        $this->seed(AccessorySeeder::class);

        $this->assertSame($count, Accessory::query()->count());
        $first->refresh();
        $this->assertSame('اسم معدّل', $first->name_ar);
        $this->assertSame('Renamed', $first->name_en);
        $this->assertSame(99, $first->sort_order);
        $this->assertFalse($first->is_active);
    }

    // --------------------------------------------------------------- helpers

    /**
     * @return array<string, mixed>
     */
    private function payload(string $nameAr, string $nameEn, int $sortOrder = 0): array
    {
        return ['name_ar' => $nameAr, 'name_en' => $nameEn, 'sort_order' => $sortOrder, 'is_active' => true];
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

    private function accessory(string $nameAr, string $nameEn): Accessory
    {
        return Accessory::query()->create([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'slug' => strtolower(str_replace(' ', '-', $nameEn)),
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }
}
