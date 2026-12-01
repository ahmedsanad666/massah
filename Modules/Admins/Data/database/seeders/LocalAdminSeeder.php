<?php

declare(strict_types=1);

namespace Modules\Admins\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;

class LocalAdminSeeder extends Seeder
{
    public const EMAIL = 'admin@massah.test';

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $admins = app(AdminRepositoryInterface::class);
        $admin = $admins->findByEmail(self::EMAIL);

        if ($admin === null) {
            $admin = $admins->create([
                'name' => 'Super Admin',
                'email' => self::EMAIL,
                'password' => config('auth.local_admin_password'),
                'is_active' => true,
            ]);
        }

        $admin->syncRoles([Admin::SUPER_ADMIN_ROLE]);
    }
}
