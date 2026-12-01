<?php

declare(strict_types=1);

namespace Modules\Listings;

use Illuminate\Support\ServiceProvider;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Modules\Listings\DataAccess\Repositories\EloquentListingRepository;

final class ListingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on the interface,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(ListingRepositoryInterface::class, EloquentListingRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
    }
}
