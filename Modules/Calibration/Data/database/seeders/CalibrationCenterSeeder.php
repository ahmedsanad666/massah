<?php

declare(strict_types=1);

namespace Modules\Calibration\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Catalog\Data\Models\Governorate;
use RuntimeException;

// MODULE: Calibration | LAYER: Data (seeders)
// WHY: These six centers are directory data, like the governorates. The admin page
// starts with real labs instead of an empty table.
class CalibrationCenterSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            $governorateId = Governorate::query()->where('slug', $definition['governorate'])->value('id');

            if ($governorateId === null) {
                throw new RuntimeException("Governorate [{$definition['governorate']}] is missing. Seed governorates first.");
            }

            // WHY: Match on slug and fill the rest only when the row is new.
            // Re-seeding must not undo a rename, a phone edit, or an is_active change.
            $center = CalibrationCenter::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name_ar' => $definition['name_ar'],
                    'name_en' => $definition['name_en'],
                    'governorate_id' => (int) $governorateId,
                    'address' => $definition['address'],
                    'phone' => $definition['phone'],
                    'whatsapp_number' => $definition['whatsapp_number'],
                    'website_url' => $definition['website_url'],
                    'is_iso_17025' => $definition['is_iso_17025'],
                    'iso_accreditation_number' => $definition['iso_accreditation_number'],
                    'is_active' => true,
                    'sort_order' => $definition['sort_order'],
                ],
            );

            $this->attachLogo($center);
        }
    }

    /**
     * Published directory rows. ISO is set only when the lab publishes an EGAC number.
     *
     * @return list<array{
     *     slug: string,
     *     name_ar: string,
     *     name_en: string,
     *     governorate: string,
     *     address: string,
     *     phone: string|null,
     *     whatsapp_number: string|null,
     *     website_url: string,
     *     is_iso_17025: bool,
     *     iso_accreditation_number: string|null,
     *     sort_order: int
     * }>
     */
    public static function definitions(): array
    {
        return [
            [
                'slug' => 'national-institute-of-standards',
                'name_ar' => 'المعهد القومي للمعايرة',
                'name_en' => 'National Institute of Standards',
                'governorate' => 'giza',
                'address' => 'شارع محمد أنور السادات (ترسا)، الهرم',
                'phone' => '0237401113',
                'whatsapp_number' => null,
                'website_url' => 'https://www.nis.sci.eg',
                'is_iso_17025' => false,
                'iso_accreditation_number' => null,
                'sort_order' => 1,
            ],
            [
                'slug' => 'nile-measurement-calibration-center',
                'name_ar' => 'مركز النيل للقياس والمعايرة',
                'name_en' => 'Nile Measurement and Calibration Center',
                'governorate' => 'sharqia',
                'address' => 'قطعة 21، الشارع الجديد، العاشر من رمضان',
                'phone' => '01110420475',
                'whatsapp_number' => '+201110420475',
                'website_url' => 'https://nct-nmcc.com',
                'is_iso_17025' => true,
                'iso_accreditation_number' => '042012/1A',
                'sort_order' => 2,
            ],
            [
                'slug' => 'trust-egypt-quality',
                'name_ar' => 'تراست ايجيبت لـ نظم الجودة والمعايرة',
                'name_en' => 'Trust Egypt for Quality Systems',
                'governorate' => 'cairo',
                'address' => '24 شارع الدكتور محمود حب الله، مدينة نصر',
                'phone' => '0226705455',
                'whatsapp_number' => '+201032050003',
                'website_url' => 'https://teqegypt.com',
                'is_iso_17025' => true,
                'iso_accreditation_number' => '041701',
                'sort_order' => 3,
            ],
            [
                'slug' => 'egyptian-engineering-scientific-services',
                'name_ar' => 'الخدمات الهندسية والعلمية المصرية',
                'name_en' => 'Egyptian Engineering and Scientific Services',
                'governorate' => 'cairo',
                'address' => '215 شارع رمسيس، الظاهر',
                'phone' => '01208880773',
                'whatsapp_number' => '+201208880773',
                'website_url' => 'https://eess-co.com',
                'is_iso_17025' => true,
                'iso_accreditation_number' => '042101',
                'sort_order' => 4,
            ],
            [
                'slug' => 'egyptian-engineering-systems',
                'name_ar' => 'الأنظمة الهندسية المصرية',
                'name_en' => 'Egyptian Engineering Systems',
                'governorate' => 'cairo',
                'address' => '12 ميدان ابن سندر، كوبري القبة',
                'phone' => '0224506814',
                'whatsapp_number' => '+201220088814',
                'website_url' => 'https://www.ees.eg',
                'is_iso_17025' => false,
                'iso_accreditation_number' => null,
                'sort_order' => 5,
            ],
            [
                'slug' => 'egyptian-survey-authority',
                'name_ar' => 'الهيئة المصرية العامة للمساحة',
                'name_en' => 'Egyptian Survey Authority',
                'governorate' => 'giza',
                'address' => '1 شارع عبد السلام عارف، الدقي، أمام مبنى مديرية أمن الجيزة القديم',
                'phone' => '0237484422',
                'whatsapp_number' => null,
                'website_url' => 'https://www.esa.gov.eg',
                'is_iso_17025' => false,
                'iso_accreditation_number' => null,
                'sort_order' => 6,
            ],
        ];
    }

    /**
     * WHY: preservingOriginal leaves the file in the repo. An existing logo is left
     * alone so a later admin upload is not replaced on the next seed.
     */
    private function attachLogo(CalibrationCenter $center): void
    {
        if ($center->getFirstMedia(CalibrationCenter::LOGO) !== null) {
            return;
        }

        $path = __DIR__.'/logos/'.$center->slug.'.png';

        if (! is_file($path)) {
            throw new RuntimeException("Logo file is missing for [{$center->slug}].");
        }

        $center->addMedia($path)
            ->preservingOriginal()
            ->toMediaCollection(CalibrationCenter::LOGO);
    }
}
