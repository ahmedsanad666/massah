<?php

declare(strict_types=1);

namespace Modules\Admins\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Core\Enums\Permission as PermissionName;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate(Admin::SUPER_ADMIN_ROLE, 'admin');
        $role->syncPermissions(PermissionName::values());
    }
}
