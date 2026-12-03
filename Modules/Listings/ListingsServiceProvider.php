<?php

declare(strict_types=1);

namespace Modules\Listings;

use Illuminate\Support\ServiceProvider;
use Modules\Listings\DataAccess\Contracts\ListingPhotoRepositoryInterface;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Modules\Listings\DataAccess\Repositories\EloquentListingPhotoRepository;
use Modules\Listings\DataAccess\Repositories\EloquentListingRepository;
use Modules\Listings\Presentation\Console\FetchDemoImagesCommand;

final class ListingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on the interface,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(ListingRepositoryInterface::class, EloquentListingRepository::class);
        $this->app->bind(ListingPhotoRepositoryInterface::class, EloquentListingPhotoRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');

        if ($this->app->runningInConsole()) {
            $this->commands([FetchDemoImagesCommand::class]);
        }
    }
}
