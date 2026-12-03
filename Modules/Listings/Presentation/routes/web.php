<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Listings\Presentation\Http\Controllers\Web\Public\HomeController;

// WHY: Loaded from the module provider, so the web group has to be applied here.
Route::middleware('web')->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
});
