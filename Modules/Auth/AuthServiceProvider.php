<?php

declare(strict_types=1);

namespace Modules\Auth;

use Illuminate\Support\ServiceProvider;

final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/admin.php');
        $this->loadRoutesFrom(__DIR__.'/Presentation/routes/web.php');
    }
}
