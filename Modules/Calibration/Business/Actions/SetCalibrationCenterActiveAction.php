<?php

declare(strict_types=1);

namespace Modules\Calibration\Business\Actions;

use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;

final class SetCalibrationCenterActiveAction
{
    public function __construct(
        private readonly CalibrationCenterRepositoryInterface $centers,
    ) {}

    public function execute(CalibrationCenter $center): CalibrationCenter
    {
        return $this->centers->update($center, [
            'is_active' => ! $center->is_active,
        ]);
    }
}
