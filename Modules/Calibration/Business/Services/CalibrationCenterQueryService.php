<?php

declare(strict_types=1);

namespace Modules\Calibration\Business\Services;

use Illuminate\Database\Eloquent\Collection;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;

// WHY: Read logic lives in a Service, separate from the write Actions.
final class CalibrationCenterQueryService
{
    public function __construct(
        private readonly CalibrationCenterRepositoryInterface $centers,
        private readonly GovernorateRepositoryInterface $governorates,
    ) {}

    /**
     * @return Collection<int, CalibrationCenter>
     */
    public function listForAdmin(): Collection
    {
        return $this->centers->listForAdmin();
    }

    /**
     * Selects for the add/edit drawer. A cross-module READ through Catalog's repository interface.
     *
     * @return array{governorates: list<array{id: int, name_ar: string, name_en: string}>}
     */
    public function formOptions(): array
    {
        $governorates = [];

        foreach ($this->governorates->listActive() as $governorate) {
            $governorates[] = [
                'id' => $governorate->id,
                'name_ar' => $governorate->name_ar,
                'name_en' => $governorate->name_en,
            ];
        }

        return ['governorates' => $governorates];
    }
}
