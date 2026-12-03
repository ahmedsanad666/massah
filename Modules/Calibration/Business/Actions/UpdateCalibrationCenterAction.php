<?php

declare(strict_types=1);

namespace Modules\Calibration\Business\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Calibration\Business\DTOs\UpdateCalibrationCenterData;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;

final class UpdateCalibrationCenterAction
{
    public function __construct(
        private readonly CalibrationCenterRepositoryInterface $centers,
    ) {}

    public function execute(CalibrationCenter $center, UpdateCalibrationCenterData $data): CalibrationCenter
    {
        return DB::transaction(function () use ($center, $data): CalibrationCenter {
            // WHY: The slug is not in this list. It is part of the public URL and must not move.
            $updated = $this->centers->update($center, [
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

            // WHY: A new file replaces the old logo by itself (single-file collection). Removal is explicit.
            if ($data->logo !== null) {
                $this->centers->replaceLogo($updated, $data->logo);
            } elseif ($data->removeLogo) {
                $this->centers->removeLogo($updated);
            }

            return $updated;
        });
    }
}
