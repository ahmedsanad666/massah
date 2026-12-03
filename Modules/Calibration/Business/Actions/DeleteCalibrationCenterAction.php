<?php

declare(strict_types=1);

namespace Modules\Calibration\Business\Actions;

use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;

final class DeleteCalibrationCenterAction
{
    public function __construct(
        private readonly CalibrationCenterRepositoryInterface $centers,
    ) {}

    public function execute(CalibrationCenter $center): void
    {
        // WHY: Centers are a standalone directory with no listings pointing at them, so no usage check is needed.
        // Spatie removes the logo files when the model is deleted.
        $this->centers->delete($center);
    }
}
