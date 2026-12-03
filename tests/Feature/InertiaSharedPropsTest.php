<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Core\Enums\Permission;
use Modules\Settings\Business\Services\SettingsQueryService;
use Modules\Settings\Data\database\seeders\SiteSettingSeeder;
use Tests\TestCase;

final class InertiaSharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_do_everything(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = $this->admin('owner@massah.test');
        $admin->assignRole(Admin::SUPER_ADMIN_ROLE);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index'))
            // WHY: Keys like "listings.view" contain a dot, so compare the whole map instead of dotted paths.
            ->assertInertia(fn (Assert $page) => $page->where(
                'auth.admin.can',
                array_fill_keys(Permission::values(), true),
            ));
    }

    public function test_a_limited_admin_only_gets_the_permissions_it_has(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('viewer@massah.test');
        $admin->givePermissionTo(Permission::ListingsView->value);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.admin.can', [
                ...array_fill_keys(Permission::values(), false),
                Permission::ListingsView->value => true,
            ]));
    }

    public function test_guests_get_no_admin_block(): void
    {
        $this->seed(SiteSettingSeeder::class);
        // WHY: The array cache survives between tests, so a previous save could still be cached.
        Cache::forget(SettingsQueryService::CACHE_KEY);
        Cache::forget(SettingsQueryService::BRAND_CACHE_KEY);

        $this->get(route('admin.login'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.admin', null)
                ->where('site.name_ar', 'مساحة')
                ->where('site.slogan_ar', null)
                ->where('site.logo_url', null));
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
}
