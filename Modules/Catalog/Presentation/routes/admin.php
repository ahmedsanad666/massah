<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\BrandController;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\CategoryController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category:slug}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('categories/{category:slug}/active', [CategoryController::class, 'activate'])->name('categories.active');
        Route::delete('categories/{category:slug}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
        Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
        Route::put('brands/{brand:slug}', [BrandController::class, 'update'])->name('brands.update');
        Route::patch('brands/{brand:slug}/active', [BrandController::class, 'activate'])->name('brands.active');
        Route::delete('brands/{brand:slug}', [BrandController::class, 'destroy'])->name('brands.destroy');
    });
