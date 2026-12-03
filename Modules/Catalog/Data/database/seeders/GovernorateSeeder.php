<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Data\Models\Governorate;

class GovernorateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $governorate) {
            // WHY: Admins can rename or deactivate a governorate, so running the seeder again
            // only adds missing rows and never overwrites an existing one.
            Governorate::query()->firstOrCreate(
                ['slug' => $governorate['slug']],
                [
                    'name_ar' => $governorate['name_ar'],
                    'name_en' => $governorate['name_en'],
                ],
            );
        }
    }

    /**
     * Egypt's 27 governorates. Slug is the public key; the internal id stays hidden.
     *
     * @return list<array{name_ar: string, name_en: string, slug: string}>
     */
    public static function definitions(): array
    {
        return [
            ['name_ar' => 'القاهرة', 'name_en' => 'Cairo', 'slug' => 'cairo'],
            ['name_ar' => 'الجيزة', 'name_en' => 'Giza', 'slug' => 'giza'],
            ['name_ar' => 'الإسكندرية', 'name_en' => 'Alexandria', 'slug' => 'alexandria'],
            ['name_ar' => 'الدقهلية', 'name_en' => 'Dakahlia', 'slug' => 'dakahlia'],
            ['name_ar' => 'البحر الأحمر', 'name_en' => 'Red Sea', 'slug' => 'red-sea'],
            ['name_ar' => 'البحيرة', 'name_en' => 'Beheira', 'slug' => 'beheira'],
            ['name_ar' => 'الفيوم', 'name_en' => 'Fayoum', 'slug' => 'fayoum'],
            ['name_ar' => 'الغربية', 'name_en' => 'Gharbia', 'slug' => 'gharbia'],
            ['name_ar' => 'الإسماعيلية', 'name_en' => 'Ismailia', 'slug' => 'ismailia'],
            ['name_ar' => 'المنوفية', 'name_en' => 'Monufia', 'slug' => 'monufia'],
            ['name_ar' => 'المنيا', 'name_en' => 'Minya', 'slug' => 'minya'],
            ['name_ar' => 'القليوبية', 'name_en' => 'Qalyubia', 'slug' => 'qalyubia'],
            ['name_ar' => 'الوادي الجديد', 'name_en' => 'New Valley', 'slug' => 'new-valley'],
            ['name_ar' => 'السويس', 'name_en' => 'Suez', 'slug' => 'suez'],
            ['name_ar' => 'أسوان', 'name_en' => 'Aswan', 'slug' => 'aswan'],
            ['name_ar' => 'أسيوط', 'name_en' => 'Assiut', 'slug' => 'assiut'],
            ['name_ar' => 'بني سويف', 'name_en' => 'Beni Suef', 'slug' => 'beni-suef'],
            ['name_ar' => 'بورسعيد', 'name_en' => 'Port Said', 'slug' => 'port-said'],
            ['name_ar' => 'دمياط', 'name_en' => 'Damietta', 'slug' => 'damietta'],
            ['name_ar' => 'الشرقية', 'name_en' => 'Sharqia', 'slug' => 'sharqia'],
            ['name_ar' => 'جنوب سيناء', 'name_en' => 'South Sinai', 'slug' => 'south-sinai'],
            ['name_ar' => 'كفر الشيخ', 'name_en' => 'Kafr El Sheikh', 'slug' => 'kafr-el-sheikh'],
            ['name_ar' => 'مطروح', 'name_en' => 'Matrouh', 'slug' => 'matrouh'],
            ['name_ar' => 'الأقصر', 'name_en' => 'Luxor', 'slug' => 'luxor'],
            ['name_ar' => 'قنا', 'name_en' => 'Qena', 'slug' => 'qena'],
            ['name_ar' => 'شمال سيناء', 'name_en' => 'North Sinai', 'slug' => 'north-sinai'],
            ['name_ar' => 'سوهاج', 'name_en' => 'Sohag', 'slug' => 'sohag'],
        ];
    }
}
