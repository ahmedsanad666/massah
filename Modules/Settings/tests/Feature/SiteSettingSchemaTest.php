<?php

declare(strict_types=1);

namespace Modules\Settings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Settings\Data\database\seeders\SiteSettingSeeder;
use Modules\Settings\Data\Enums\SettingGroup;
use Modules\Settings\Data\Enums\SettingKey;
use Modules\Settings\DataAccess\Contracts\SettingsRepositoryInterface;
use Tests\TestCase;

final class SiteSettingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_settings_table_matches_the_erd(): void
    {
        $this->assertTrue(Schema::hasColumns('site_settings', [
            'id', 'key', 'value', 'group', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('site_settings', 'created_at'));
    }

    public function test_seeder_writes_defaults_and_does_not_overwrite_an_edited_value(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $settings = $this->app->make(SettingsRepositoryInterface::class);

        $this->assertDatabaseCount('site_settings', count(SiteSettingSeeder::definitions()));

        $title = $settings->findByKey('meta_title_ar');
        $this->assertNotNull($title);

        $settings->update($title, ['value' => 'عنوان معدّل']);
        $this->seed(SiteSettingSeeder::class);

        $this->assertSame('عنوان معدّل', $settings->findByKey('meta_title_ar')?->value);
        $this->assertEqualsCanonicalizing(
            [
                'meta_description_ar', 'meta_description_en',
                'meta_keywords_ar', 'meta_keywords_en',
                'meta_title_ar', 'meta_title_en',
            ],
            $settings->listByGroup(SettingGroup::Seo)->pluck('key')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['favicon', 'logo', 'og_image'],
            $settings->listByGroup(SettingGroup::Brand)->pluck('key')->all(),
        );
    }

    public function test_every_setting_key_has_a_seeded_row(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $this->assertDatabaseCount('site_settings', count(SettingKey::cases()));
    }

    public function test_legacy_keys_are_renamed_by_the_migration(): void
    {
        DB::table('site_settings')->insert([
            ['key' => 'site_title', 'value' => 'قديم', 'group' => 'seo', 'updated_at' => now()],
        ]);

        $migration = require base_path('Modules/Settings/Data/database/migrations/2026_12_02_400002_rename_legacy_site_setting_keys.php');
        $migration->up();

        $this->assertDatabaseMissing('site_settings', ['key' => 'site_title']);
        $this->assertDatabaseHas('site_settings', ['key' => 'meta_title_ar', 'value' => 'قديم']);
    }
}
