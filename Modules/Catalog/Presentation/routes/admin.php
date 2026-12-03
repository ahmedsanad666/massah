<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\AccessoryController;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\BrandController;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\CategoryController;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\GovernorateController;
use Modules\Catalog\Presentation\Http\Controllers\Web\Admin\ModelController;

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

        Route::get('models', [ModelController::class, 'index'])->name('models.index');
        Route::post('models', [ModelController::class, 'store'])->name('models.store');
        Route::put('models/{model:slug}', [ModelController::class, 'update'])->name('models.update');
        Route::patch('models/{model:slug}/active', [ModelController::class, 'activate'])->name('models.active');
        Route::delete('models/{model:slug}', [ModelController::class, 'destroy'])->name('models.destroy');

        Route::get('accessories', [AccessoryController::class, 'index'])->name('accessories.index');
        Route::post('accessories', [AccessoryController::class, 'store'])->name('accessories.store');
        Route::put('accessories/{accessory:slug}', [AccessoryController::class, 'update'])->name('accessories.update');
        Route::patch('accessories/{accessory:slug}/active', [AccessoryController::class, 'activate'])->name('accessories.active');
        Route::delete('accessories/{accessory:slug}', [AccessoryController::class, 'destroy'])->name('accessories.destroy');

        // WHY: No store or destroy. The seeder owns the 27 rows, and the only permissions are view and edit.
        Route::get('governorates', [GovernorateController::class, 'index'])->name('governorates.index');
        Route::put('governorates/{governorate:slug}', [GovernorateController::class, 'update'])->name('governorates.update');
        Route::patch('governorates/{governorate:slug}/active', [GovernorateController::class, 'activate'])->name('governorates.active');
    });
