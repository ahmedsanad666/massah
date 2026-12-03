<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Data\Models\Accessory;

class AccessorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $index => $accessory) {
            // WHY: Admins can rename, reorder or deactivate an accessory, so running the seeder again
            // only adds missing rows and never overwrites an existing one.
            Accessory::query()->firstOrCreate(
                ['slug' => $accessory['slug']],
                [
                    'name_ar' => $accessory['name_ar'],
                    'name_en' => $accessory['name_en'],
                    'sort_order' => $index + 1,
                ],
            );
        }
    }

    /**
     * Common surveying accessories. Slug is the stable key.
     *
     * @return list<array{name_ar: string, name_en: string, slug: string}>
     */
    public static function definitions(): array
    {
        return [
            ['name_ar' => 'حامل ثلاثي', 'name_en' => 'Tripod', 'slug' => 'tripod'],
            ['name_ar' => 'عاكس (بريزم)', 'name_en' => 'Prism / Reflector', 'slug' => 'prism'],
            ['name_ar' => 'بطارية', 'name_en' => 'Battery', 'slug' => 'battery'],
            ['name_ar' => 'شاحن', 'name_en' => 'Charger', 'slug' => 'charger'],
            ['name_ar' => 'كنترولر', 'name_en' => 'Controller / Data Collector', 'slug' => 'controller'],
            ['name_ar' => 'شنطة حمل', 'name_en' => 'Carrying Case', 'slug' => 'carrying-case'],
            ['name_ar' => 'قاعدة تثبيت', 'name_en' => 'Tribrach', 'slug' => 'tribrach'],
            ['name_ar' => 'قامة (ميرة)', 'name_en' => 'Leveling Staff / Rod', 'slug' => 'leveling-staff'],
            ['name_ar' => 'كابل بيانات', 'name_en' => 'Data Cable', 'slug' => 'data-cable'],
            ['name_ar' => 'حامل عاكس (شيش)', 'name_en' => 'Prism Pole', 'slug' => 'prism-pole'],
            ['name_ar' => 'بلوتوث أدابتر', 'name_en' => 'Bluetooth Adapter', 'slug' => 'bluetooth-adapter'],
            ['name_ar' => 'كارت ذاكرة', 'name_en' => 'Memory Card', 'slug' => 'memory-card'],
        ];
    }
}
