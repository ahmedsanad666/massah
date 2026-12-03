<?php

declare(strict_types=1);

namespace Modules\Admins;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Modules\Admins\DataAccess\Repositories\EloquentAdminRepository;
use Modules\Admins\DataAccess\Repositories\EloquentRoleRepository;
use Spatie\Permission\Models\Role;

final class AdminsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on the interface,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(AdminRepositoryInterface::class, EloquentAdminRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, EloquentRoleRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');

        // WHY: Scope the lookup to the admin guard. The name is unique only together with guard_name.
        Route::bind('role', function (string $value): Role {
            $role = $this->app->make(RoleRepositoryInterface::class)->findByName($value);

            abort_if($role === null, 404);

            return $role;
        });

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
