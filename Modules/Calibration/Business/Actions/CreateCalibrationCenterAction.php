<?php

declare(strict_types=1);

namespace Modules\Calibration\Business\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Calibration\Business\DTOs\CreateCalibrationCenterData;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;

final class CreateCalibrationCenterAction
{
    public function __construct(
        private readonly CalibrationCenterRepositoryInterface $centers,
    ) {}

    public function execute(CreateCalibrationCenterData $data): CalibrationCenter
    {
        // WHY: One transaction, so a failing logo upload never leaves a center row without its logo.
        return DB::transaction(function () use ($data): CalibrationCenter {
            $center = $this->centers->create([
                // WHY: The slug comes from the English name, because Arabic text slugs to an empty string.
                'slug' => $this->uniqueSlug($data->nameEn),
                'name_ar' => $data->nameAr,
                'name_en' => $data->nameEn,
                'governorate_id' => $data->governorateId,
                'address' => $data->address,
                'phone' => $data->phone,
                'whatsapp_number' => $data->whatsappNumber,
                'website_url' => $data->websiteUrl,
                'is_iso_17025' => $data->isIso17025,
                'iso_accreditation_number' => $data->isoAccreditationNumber,
                'is_active' => $data->isActive,
                'sort_order' => $data->sortOrder,
            ]);

            if ($data->logo !== null) {
                $this->centers->replaceLogo($center, $data->logo);
            }

            return $center;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 150, '');

        if ($base === '') {
            $base = 'center-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->centers->slugExists($slug)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
