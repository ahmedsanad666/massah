<?php

use App\Providers\AppServiceProvider;
use Modules\Accounts\AccountsServiceProvider;
use Modules\Admins\AdminsServiceProvider;
use Modules\Catalog\CatalogServiceProvider;
use Modules\Core\CoreServiceProvider;
use Modules\Listings\ListingsServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    CatalogServiceProvider::class,
    AdminsServiceProvider::class,
    AccountsServiceProvider::class,
    ListingsServiceProvider::class,
];
