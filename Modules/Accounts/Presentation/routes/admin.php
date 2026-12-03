<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Accounts\Presentation\Http\Controllers\Web\Admin\AccountController;
use Modules\Accounts\Presentation\Http\Controllers\Web\Admin\OrganizationTypeController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
        // WHY: Bound by public_id (a ULID), so the internal id never appears in a URL.
        Route::get('accounts/{account:public_id}', [AccountController::class, 'show'])->name('accounts.show');
        Route::patch('accounts/{account:public_id}/verify', [AccountController::class, 'verify'])->name('accounts.verify');
        Route::patch('accounts/{account:public_id}/unverify', [AccountController::class, 'unverify'])->name('accounts.unverify');
        Route::patch('accounts/{account:public_id}/active', [AccountController::class, 'activate'])->name('accounts.active');

        Route::get('organization-types', [OrganizationTypeController::class, 'index'])->name('organization-types.index');
        Route::post('organization-types', [OrganizationTypeController::class, 'store'])->name('organization-types.store');
        // WHY: Bound by slug. Organization types have no public_id, and the slug never changes on rename.
        Route::put('organization-types/{organizationType:slug}', [OrganizationTypeController::class, 'update'])->name('organization-types.update');
        Route::patch('organization-types/{organizationType:slug}/active', [OrganizationTypeController::class, 'activate'])->name('organization-types.active');
        Route::delete('organization-types/{organizationType:slug}', [OrganizationTypeController::class, 'destroy'])->name('organization-types.destroy');
    });
