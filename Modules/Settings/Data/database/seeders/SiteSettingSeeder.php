<?php

declare(strict_types=1);

namespace Modules\Settings\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Data\Enums\SettingGroup;
use Modules\Settings\Data\Enums\SettingKey;
use Modules\Settings\Data\Models\SiteSetting;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $setting) {
            // WHY: firstOrCreate matches on key and does not update value,
            // so a later re-seed cannot wipe an edit made in the admin.
            SiteSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                [
                    'group' => $setting['group'],
                    'value' => $setting['value'],
                ],
            );
        }
    }

    /**
     * @return list<array{key: string, group: SettingGroup, value: string|null}>
     */
    public static function definitions(): array
    {
        // WHY: Built from the enum so a new key becomes a row without editing two lists.
        return array_map(
            static fn (SettingKey $key): array => [
                'key' => $key->value,
                'group' => $key->group(),
                'value' => $key->defaultValue(),
            ],
            SettingKey::cases(),
        );
    }
}
