<?php

declare(strict_types=1);

namespace Modules\Accounts;

use Illuminate\Support\ServiceProvider;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;
use Modules\Accounts\DataAccess\Repositories\EloquentAccountRepository;
use Modules\Accounts\DataAccess\Repositories\EloquentOrganizationTypeRepository;

final class AccountsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on these interfaces,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(AccountRepositoryInterface::class, EloquentAccountRepository::class);
        $this->app->bind(OrganizationTypeRepositoryInterface::class, EloquentOrganizationTypeRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
    }
}
