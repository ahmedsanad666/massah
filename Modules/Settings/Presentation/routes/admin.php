<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Settings\Presentation\Http\Controllers\Web\Admin\SiteSettingController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('settings', [SiteSettingController::class, 'index'])->name('settings.index');
        // WHY: POST, not PUT. Multipart file uploads do not work with PUT in Inertia forms.
        Route::post('settings', [SiteSettingController::class, 'update'])->name('settings.update');
    });
