<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admins\Presentation\Http\Controllers\Web\Admin\AdminController;
use Modules\Admins\Presentation\Http\Controllers\Web\Admin\RoleController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('admins', [AdminController::class, 'index'])->name('admins.index');
        Route::post('admins', [AdminController::class, 'store'])->name('admins.store');
        // WHY: Bound by public_id (a ULID), so the internal id never appears in a URL.
        Route::put('admins/{admin:public_id}', [AdminController::class, 'update'])->name('admins.update');
        Route::patch('admins/{admin:public_id}/active', [AdminController::class, 'activate'])->name('admins.active');
        Route::delete('admins/{admin:public_id}', [AdminController::class, 'destroy'])->name('admins.destroy');

        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        // WHY: The role name is already unique per guard. Spatie's table has no public id.
        Route::put('roles/{role:name}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role:name}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });
