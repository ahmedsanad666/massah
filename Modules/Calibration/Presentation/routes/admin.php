<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Calibration\Presentation\Http\Controllers\Web\Admin\CalibrationCenterController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('calibration-centers', [CalibrationCenterController::class, 'index'])->name('calibration-centers.index');
        Route::post('calibration-centers', [CalibrationCenterController::class, 'store'])->name('calibration-centers.store');
        // WHY: Bound by public_id (a ULID), so the internal id never appears in a URL.
        // Updates arrive as POST + _method=PUT from the browser, because a file upload needs multipart.
        Route::put('calibration-centers/{center}', [CalibrationCenterController::class, 'update'])->name('calibration-centers.update');
        Route::patch('calibration-centers/{center}/active', [CalibrationCenterController::class, 'activate'])->name('calibration-centers.active');
        Route::delete('calibration-centers/{center}', [CalibrationCenterController::class, 'destroy'])->name('calibration-centers.destroy');
    });
