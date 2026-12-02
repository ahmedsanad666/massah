<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Listings\Presentation\Http\Controllers\Web\Admin\ListingController;
use Modules\Listings\Presentation\Http\Controllers\Web\Admin\ListingPhotoController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
        Route::get('listings/create', [ListingController::class, 'create'])->name('listings.create');
        Route::get('listings/accounts/search', [ListingController::class, 'searchAccounts'])->name('listings.accounts.search');
        Route::post('listings', [ListingController::class, 'store'])->name('listings.store');

        // WHY: Bind by public_id (a ULID). The internal id never appears in a URL.
        Route::get('listings/{listing:public_id}/edit', [ListingController::class, 'edit'])->name('listings.edit');
        Route::put('listings/{listing:public_id}', [ListingController::class, 'update'])->name('listings.update');
        Route::patch('listings/{listing:public_id}/status', [ListingController::class, 'moderate'])->name('listings.status');
        Route::delete('listings/{listing:public_id}', [ListingController::class, 'destroy'])->name('listings.destroy');

        // WHY: Photos are addressed by the media uuid, never the internal media id.
        Route::post('listings/{listing:public_id}/photos', [ListingPhotoController::class, 'store'])->name('listings.photos.store');
        Route::put('listings/{listing:public_id}/photos/order', [ListingPhotoController::class, 'reorder'])->name('listings.photos.reorder');
        Route::delete('listings/{listing:public_id}/photos/{photo}', [ListingPhotoController::class, 'destroy'])
            ->whereUuid('photo')
            ->name('listings.photos.destroy');

        // WHY: Only restore looks at soft-deleted rows. Every other route 404s on a deleted listing.
        Route::post('listings/{listing:public_id}/restore', [ListingController::class, 'restore'])
            ->withTrashed()
            ->name('listings.restore');
    });
