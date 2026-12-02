<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Auth\Presentation\Http\Controllers\Web\EmailVerificationController;
use Modules\Auth\Presentation\Http\Controllers\Web\LoginController;
use Modules\Auth\Presentation\Http\Controllers\Web\RegisterController;

Route::middleware('web')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
        Route::get('register', [RegisterController::class, 'show'])->name('register');
        Route::post('register', [RegisterController::class, 'store'])->name('register.store');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
        Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
        Route::get('email/verify/{public_id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware('signed')
            ->name('verification.verify');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    });
});
