<?php

declare(strict_types=1);

namespace Modules\Catalog;

use Illuminate\Support\ServiceProvider;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;
use Modules\Catalog\DataAccess\Repositories\EloquentAccessoryRepository;
use Modules\Catalog\DataAccess\Repositories\EloquentBrandRepository;
use Modules\Catalog\DataAccess\Repositories\EloquentCategoryRepository;
use Modules\Catalog\DataAccess\Repositories\EloquentGovernorateRepository;
use Modules\Catalog\DataAccess\Repositories\EloquentModelRepository;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on these interfaces,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(GovernorateRepositoryInterface::class, EloquentGovernorateRepository::class);
        $this->app->bind(BrandRepositoryInterface::class, EloquentBrandRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);
        $this->app->bind(ModelRepositoryInterface::class, EloquentModelRepository::class);
        $this->app->bind(AccessoryRepositoryInterface::class, EloquentAccessoryRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');
    }
}
