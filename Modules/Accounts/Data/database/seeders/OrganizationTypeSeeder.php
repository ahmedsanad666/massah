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
            // WHY: Match on slug and only fill names when the row is new.
            // Re-seeding must not undo a rename or an is_active change an admin saved.
            OrganizationType::query()->firstOrCreate(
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
