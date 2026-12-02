<?php

declare(strict_types=1);

namespace Modules\Settings;

use Illuminate\Support\ServiceProvider;
use Modules\Settings\DataAccess\Contracts\SettingsRepositoryInterface;
use Modules\Settings\DataAccess\Repositories\EloquentSettingsRepository;

final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // WHY: Actions and controllers depend on the interface,
        // so a test can swap the binding without touching Eloquent.
        $this->app->bind(SettingsRepositoryInterface::class, EloquentSettingsRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');
    }
}
