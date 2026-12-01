<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Accounts\Data\Models\OrganizationType;

class OrganizationTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $type) {
            // WHY: Match on slug so running the seeder again updates names
            // without resetting is_active, which an admin may have turned off.
            OrganizationType::query()->updateOrCreate(
                ['slug' => $type['slug']],
                [
                    'name_ar' => $type['name_ar'],
                    'name_en' => $type['name_en'],
                ],
            );
        }
    }

    /**
     * @return list<array{name_ar: string, name_en: string, slug: string}>
     */
    public static function definitions(): array
    {
        return [
            ['name_ar' => 'مكتب هندسي', 'name_en' => 'Engineering Office', 'slug' => 'engineering-office'],
            ['name_ar' => 'شركة مقاولات', 'name_en' => 'Contractor', 'slug' => 'contractor'],
            ['name_ar' => 'تاجر معدات', 'name_en' => 'Equipment Trader', 'slug' => 'equipment-trader'],
        ];
    }
}
