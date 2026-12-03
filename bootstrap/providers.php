<?php

use App\Providers\AppServiceProvider;
use Modules\Accounts\AccountsServiceProvider;
use Modules\Admins\AdminsServiceProvider;
use Modules\Auth\AuthServiceProvider;
use Modules\Calibration\CalibrationServiceProvider;
use Modules\Catalog\CatalogServiceProvider;
use Modules\Core\CoreServiceProvider;
use Modules\Dashboard\DashboardServiceProvider;
use Modules\Listings\ListingsServiceProvider;
use Modules\Settings\SettingsServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    CatalogServiceProvider::class,
    AdminsServiceProvider::class,
    AccountsServiceProvider::class,
    ListingsServiceProvider::class,
    CalibrationServiceProvider::class,
    SettingsServiceProvider::class,
    AuthServiceProvider::class,
    DashboardServiceProvider::class,
];
