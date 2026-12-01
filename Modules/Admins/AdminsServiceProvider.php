<?php

declare(strict_types=1);

namespace Modules\Admins;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Admins\DataAccess\Repositories\EloquentAdminRepository;

final class AdminsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on the interface,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(AdminRepositoryInterface::class, EloquentAdminRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');

        // WHY: This lives here, not in Core. Core is not allowed to depend on the Admin model.
        // hasRole() does not call the gate, so this callback cannot recurse.
        // Returning null lets Spatie's normal can() check run for every other admin.
        Gate::before(function (mixed $user, string $ability): ?bool {
            if (! $user instanceof Admin) {
                return null;
            }

            return $user->hasRole(Admin::SUPER_ADMIN_ROLE) ? true : null;
        });
    }
}
