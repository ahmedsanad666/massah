<?php

declare(strict_types=1);

namespace Modules\Settings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Settings\Business\Services\SettingsQueryService;
use Modules\Settings\Data\database\seeders\SiteSettingSeeder;
use Modules\Settings\Data\Enums\SettingKey;
use Modules\Settings\Data\Models\SiteSetting;
use Tests\TestCase;

final class SiteSettingAdminTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SiteSettingSeeder::class);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.settings.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');

        $this->actingAs($admin, 'admin')->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.update'), $this->payload())
            ->assertForbidden();
    }

    public function test_page_receives_every_value_and_the_brand_media_slots(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/Index')
                ->where('settings.values.site_name_ar', 'مساحة')
                ->has('settings.values', count(SettingKey::textKeys()))
                ->where('settings.media.logo', null)
                ->has('settings.media', 3));
    }

    public function test_saving_persists_arabic_and_english_values_and_clears_blanks(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.settings.update'), $this->payload([
                'site_name_en' => 'Massah',
                'meta_title_en' => 'Massah — Surveying equipment',
                'slogan_ar' => '   ',
                'phone' => '+201001234567',
                'instagram_url' => 'https://www.instagram.com/massah/',
                'gtm_id' => 'GTM-ABC123',
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertValue('site_name_ar', 'مساحة');
        $this->assertValue('site_name_en', 'Massah');
        $this->assertValue('meta_title_en', 'Massah — Surveying equipment');
        $this->assertValue('phone', '+201001234567');
        $this->assertValue('gtm_id', 'GTM-ABC123');
        $this->assertValue('slogan_ar', null);
    }

    public function test_unknown_keys_are_ignored(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.settings.update'), $this->payload(['not_a_setting' => 'x']))
            ->assertRedirect();

        $this->assertDatabaseMissing('site_settings', ['key' => 'not_a_setting']);
        $this->assertDatabaseCount('site_settings', count(SettingKey::cases()));
    }

    public function test_arabic_required_fields_and_formats_are_validated(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.settings.update'), $this->payload([
                'site_name_ar' => '',
                'meta_title_ar' => '',
                'meta_description_ar' => '',
                'support_email' => 'not-an-email',
                'phone' => '0100 123',
                'whatsapp_number' => '+20abc',
                'facebook_url' => 'javascript:alert(1)',
                'google_analytics_id' => 'nope',
                'gtm_id' => 'nope',
                'facebook_pixel_id' => 'abc',
                'meta_title_en' => str_repeat('a', 71),
            ]))
            ->assertSessionHasErrors([
                'site_name_ar', 'meta_title_ar', 'meta_description_ar', 'support_email',
                'phone', 'whatsapp_number', 'facebook_url', 'google_analytics_id',
                'gtm_id', 'facebook_pixel_id', 'meta_title_en',
            ]);
    }

    public function test_logo_is_uploaded_replaced_and_removed(): void
    {
        Storage::fake('public');
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.update'), $this->payload([
                'logo' => $this->png('logo.png'),
            ]))
            ->assertRedirect();

        $row = SiteSetting::query()->where('key', 'logo')->firstOrFail();
        $this->assertCount(1, $row->getMedia('logo'));
        $this->assertSame('logo.png', $row->getFirstMedia('logo')?->file_name);
        $this->assertNotNull($this->app->make(SettingsQueryService::class)->forPublicBrand()['logo_url']);

        // Replacing keeps a single file (singleFile collection).
        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.update'), $this->payload([
                'logo' => $this->png('logo-new.png'),
            ]))
            ->assertRedirect();

        $row->refresh();
        $this->assertCount(1, $row->getMedia('logo'));
        $this->assertSame('logo-new.png', $row->getFirstMedia('logo')?->file_name);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.update'), $this->payload(['remove_logo' => '1']))
            ->assertRedirect();

        $this->assertCount(0, $row->refresh()->getMedia('logo'));
    }

    public function test_media_uploads_are_validated(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.settings.update'), $this->payload([
                'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
                'favicon' => UploadedFile::fake()->createWithContent('big.png', str_repeat('a', 600 * 1024)),
            ]))
            ->assertSessionHasErrors(['logo', 'favicon']);
    }

    public function test_cache_is_flushed_after_saving(): void
    {
        $query = $this->app->make(SettingsQueryService::class);

        $this->assertSame('مساحة', $query->get(SettingKey::SiteNameAr));
        $this->assertSame('مساحة', $query->forPublicBrand()['name_ar']);
        $this->assertNull($query->forPublicBrand()['logo_url']);
        $this->assertSame('مساحة — سوق معدات المساحة في مصر', $query->forPublicSeo()['title']);
        $this->assertTrue(Cache::has(SettingsQueryService::CACHE_KEY));
        $this->assertTrue(Cache::has(SettingsQueryService::BRAND_CACHE_KEY));
        $this->assertTrue(Cache::has(SettingsQueryService::SEO_CACHE_KEY));

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.settings.update'), $this->payload(['site_name_ar' => 'مساحة الجديدة']))
            ->assertRedirect();

        $this->assertFalse(Cache::has(SettingsQueryService::CACHE_KEY));
        $this->assertFalse(Cache::has(SettingsQueryService::BRAND_CACHE_KEY));
        $this->assertFalse(Cache::has(SettingsQueryService::SEO_CACHE_KEY));
        $this->assertSame('مساحة الجديدة', $query->get(SettingKey::SiteNameAr));
        $this->assertSame('مساحة الجديدة', $query->forPublicBrand()['name_ar']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'site_name_ar' => 'مساحة',
            'meta_title_ar' => 'مساحة — سوق معدات المساحة في مصر',
            'meta_description_ar' => 'أكبر سوق إلكتروني لمعدات المساحة في مصر',
        ], $overrides);
    }

    private function assertValue(string $key, ?string $expected): void
    {
        $this->assertSame($expected, SiteSetting::query()->where('key', $key)->value('value'));
    }

    private function png(string $name): UploadedFile
    {
        $png = base64_decode(self::TINY_PNG, true);
        $this->assertNotFalse($png);

        return UploadedFile::fake()->createWithContent($name, $png);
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
}
