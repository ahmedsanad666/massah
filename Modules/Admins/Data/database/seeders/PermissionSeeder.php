<?php

declare(strict_types=1);

namespace Modules\Admins\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Core\Enums\Permission as PermissionName;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::values() as $name) {
            Permission::findOrCreate($name, 'admin');
        }
    }
}
