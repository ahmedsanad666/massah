<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Accounts\Data\database\seeders\OrganizationTypeSeeder;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Catalog\Data\database\seeders\BrandSeeder;
use Modules\Catalog\Data\database\seeders\GovernorateSeeder;
use Modules\Settings\Data\database\seeders\SiteSettingSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            GovernorateSeeder::class,
            BrandSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            OrganizationTypeSeeder::class,
            SiteSettingSeeder::class,
        ]);
    }
}
