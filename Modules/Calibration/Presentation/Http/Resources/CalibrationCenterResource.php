<?php

declare(strict_types=1);

namespace Modules\Calibration\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Calibration\Data\Models\CalibrationCenter;

/**
 * @mixin CalibrationCenter
 */
final class CalibrationCenterResource extends JsonResource
{
    /**
     * WHY: A Resource fixes the response shape in one place. It exposes public_id and never the internal id.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'slug' => $this->slug,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            // Lookup id feeds the form select. It is not user data.
            'governorate_id' => $this->governorate_id,
            'governorate_name' => $this->governorate->name_ar,
            'address' => $this->address,
            'phone' => $this->phone,
            'whatsapp_number' => $this->whatsapp_number,
            'website_url' => $this->website_url,
            'is_iso_17025' => $this->is_iso_17025,
            'iso_accreditation_number' => $this->iso_accreditation_number,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            // getFirstMediaUrl returns '' when there is no logo; the frontend wants null.
            'logo_url' => $this->getFirstMediaUrl(CalibrationCenter::LOGO, 'thumb') ?: null,
        ];
    }
}
