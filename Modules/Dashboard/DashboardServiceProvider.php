<?php

declare(strict_types=1);

namespace Modules\Dashboard;

use Illuminate\Support\ServiceProvider;

final class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');
    }
}
