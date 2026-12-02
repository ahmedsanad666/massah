<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Catalog\Data\Models\EquipmentCategory;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $index => $category) {
            $parentId = $category['parent'] === null
                ? null
                : EquipmentCategory::query()->where('slug', $category['parent'])->value('id');

            // WHY: firstOrCreate on slug writes a row only when it is missing. An admin's later
            // edits (renaming, deactivating, reordering) are never overwritten by a re-seed.
            EquipmentCategory::query()->firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'parent_id' => $parentId,
                    'name_ar' => $category['name_ar'],
                    'name_en' => $category['name_en'],
                    'icon' => $category['icon'],
                    'is_active' => true,
                    'sort_order' => ($index + 1) * 10,
                ],
            );
        }
    }

    /**
     * Parents come before their children, so the parent row exists when the child is created.
     *
     * @return list<array{slug: string, parent: string|null, name_ar: string, name_en: string, icon: CategoryIcon}>
     */
    public static function definitions(): array
    {
        return [
            ['slug' => 'survey-instruments', 'parent' => null, 'name_ar' => 'أجهزة المساحة الشاملة', 'name_en' => 'Survey Instruments', 'icon' => CategoryIcon::TotalStation],
            ['slug' => 'total-stations', 'parent' => 'survey-instruments', 'name_ar' => 'توتال ستيشن', 'name_en' => 'Total Stations', 'icon' => CategoryIcon::TotalStation],
            ['slug' => 'theodolites', 'parent' => 'survey-instruments', 'name_ar' => 'ثيودوليت', 'name_en' => 'Theodolites', 'icon' => CategoryIcon::Theodolite],
            ['slug' => 'robotic-total-stations', 'parent' => 'survey-instruments', 'name_ar' => 'توتال ستيشن روبوتيك', 'name_en' => 'Robotic Total Stations', 'icon' => CategoryIcon::TotalStation],

            ['slug' => 'gnss-gps', 'parent' => null, 'name_ar' => 'أجهزة تحديد المواقع', 'name_en' => 'GNSS & GPS', 'icon' => CategoryIcon::GpsGnss],
            ['slug' => 'rtk-systems', 'parent' => 'gnss-gps', 'name_ar' => 'أجهزة RTK', 'name_en' => 'RTK Systems', 'icon' => CategoryIcon::GpsGnss],
            ['slug' => 'handheld-gps', 'parent' => 'gnss-gps', 'name_ar' => 'أجهزة GPS محمولة', 'name_en' => 'Handheld GPS', 'icon' => CategoryIcon::GpsGnss],
            ['slug' => 'gnss-antennas', 'parent' => 'gnss-gps', 'name_ar' => 'هوائيات GNSS', 'name_en' => 'GNSS Antennas', 'icon' => CategoryIcon::GpsGnss],

            ['slug' => 'levels', 'parent' => null, 'name_ar' => 'أجهزة التسوية (ليفل)', 'name_en' => 'Levels', 'icon' => CategoryIcon::Level],
            ['slug' => 'digital-levels', 'parent' => 'levels', 'name_ar' => 'ليفل رقمي', 'name_en' => 'Digital Levels', 'icon' => CategoryIcon::Level],
            ['slug' => 'automatic-levels', 'parent' => 'levels', 'name_ar' => 'ليفل أوتوماتيك', 'name_en' => 'Automatic Levels', 'icon' => CategoryIcon::Level],

            ['slug' => 'drones-uav', 'parent' => null, 'name_ar' => 'الطائرات المسيّرة', 'name_en' => 'Drones & UAV', 'icon' => CategoryIcon::Drone],
            ['slug' => 'survey-drones', 'parent' => 'drones-uav', 'name_ar' => 'درون للمساحة والتصوير الجوي', 'name_en' => 'Survey Drones', 'icon' => CategoryIcon::Drone],

            ['slug' => 'laser-scanners', 'parent' => null, 'name_ar' => 'أجهزة المسح الليزري', 'name_en' => 'Laser Scanners', 'icon' => CategoryIcon::Laser],
            ['slug' => 'terrestrial-laser-scanners', 'parent' => 'laser-scanners', 'name_ar' => 'ليزر سكانر أرضي', 'name_en' => 'Terrestrial Laser Scanners', 'icon' => CategoryIcon::Laser],

            ['slug' => 'survey-accessories', 'parent' => null, 'name_ar' => 'ملحقات المساحة', 'name_en' => 'Survey Accessories', 'icon' => CategoryIcon::Accessories],
            ['slug' => 'prisms-poles', 'parent' => 'survey-accessories', 'name_ar' => 'بريزمات وأعمدة', 'name_en' => 'Prisms & Poles', 'icon' => CategoryIcon::Prism],
            ['slug' => 'tripods', 'parent' => 'survey-accessories', 'name_ar' => 'ترايبود (حوامل)', 'name_en' => 'Tripods', 'icon' => CategoryIcon::Tripod],
        ];
    }
}
