<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Accounts\Data\database\seeders\DemoAccountSeeder;
use Modules\Accounts\Data\database\seeders\OrganizationTypeSeeder;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Calibration\Data\database\seeders\CalibrationCenterSeeder;
use Modules\Catalog\Data\database\seeders\AccessorySeeder;
use Modules\Catalog\Data\database\seeders\BrandSeeder;
use Modules\Catalog\Data\database\seeders\CategorySeeder;
use Modules\Catalog\Data\database\seeders\GovernorateSeeder;
use Modules\Listings\Data\database\seeders\DemoListingSeeder;
use Modules\Settings\Data\database\seeders\SiteSettingSeeder;

// WHY: WithoutModelEvents is not used. It would silence the Account `creating` hook that
// generates public_id, and Spatie's media events that build photo conversions.
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            GovernorateSeeder::class,
            CalibrationCenterSeeder::class,
            BrandSeeder::class,
            CategorySeeder::class,
            AccessorySeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            OrganizationTypeSeeder::class,
            SiteSettingSeeder::class,
        ]);

        // WHY: Demo data is for local development only. Production must never get fake accounts or listings.
        if (app()->environment('local')) {
            $this->call([
                DemoAccountSeeder::class,
                DemoListingSeeder::class,
            ]);
        }
    }
}
