<?php

declare(strict_types=1);

namespace Modules\Calibration;

use Illuminate\Support\ServiceProvider;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;
use Modules\Calibration\DataAccess\Repositories\EloquentCalibrationCenterRepository;

final class CalibrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on the interface,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(CalibrationCenterRepositoryInterface::class, EloquentCalibrationCenterRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');
    }
}
