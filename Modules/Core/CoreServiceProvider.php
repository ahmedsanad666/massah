<?php

declare(strict_types=1);

namespace Modules\Core;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\SeoService;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Data/database/migrations');

        // WHY: A page that forgets withViewData() still ships a title and description.
        View::composer('app', function ($view): void {
            if (! array_key_exists('seo', $view->getData())) {
                $view->with('seo', $this->app->make(SeoService::class)->defaults());
            }
        });
    }
}
