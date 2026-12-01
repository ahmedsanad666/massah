<?php

use App\Providers\AppServiceProvider;
use Modules\Admins\AdminsServiceProvider;
use Modules\Catalog\CatalogServiceProvider;
use Modules\Core\CoreServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    CatalogServiceProvider::class,
    AdminsServiceProvider::class,
];
