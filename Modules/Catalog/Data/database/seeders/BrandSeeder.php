<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Data\Models\EquipmentBrand;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $brand) {
            // WHY: Admins can rename or deactivate a brand, so running the seeder again
            // only adds missing rows and never overwrites an existing one.
            EquipmentBrand::query()->firstOrCreate(
                ['slug' => $brand['slug']],
                ['name' => $brand['name']],
            );
        }
    }

    /**
     * Brands common in the Egyptian surveying market. Slug is the public key.
     *
     * @return list<array{name: string, slug: string}>
     */
    public static function definitions(): array
    {
        return [
            ['name' => 'Leica Geosystems', 'slug' => 'leica-geosystems'],
            ['name' => 'Trimble', 'slug' => 'trimble'],
            ['name' => 'Topcon', 'slug' => 'topcon'],
            ['name' => 'Sokkia', 'slug' => 'sokkia'],
            ['name' => 'Nikon', 'slug' => 'nikon'],
            ['name' => 'Pentax', 'slug' => 'pentax'],
            ['name' => 'South', 'slug' => 'south'],
            ['name' => 'Hi-Target', 'slug' => 'hi-target'],
            ['name' => 'CHCNAV', 'slug' => 'chcnav'],
            ['name' => 'Stonex', 'slug' => 'stonex'],
            ['name' => 'FOIF', 'slug' => 'foif'],
            ['name' => 'GeoMax', 'slug' => 'geomax'],
            ['name' => 'Spectra Geospatial', 'slug' => 'spectra-geospatial'],
            ['name' => 'Kolida', 'slug' => 'kolida'],
            ['name' => 'Ruide', 'slug' => 'ruide'],
            ['name' => 'Emlid', 'slug' => 'emlid'],
            ['name' => 'DJI', 'slug' => 'dji'],
            ['name' => 'Hilti', 'slug' => 'hilti'],
            ['name' => 'Bosch', 'slug' => 'bosch'],
            ['name' => 'Stabila', 'slug' => 'stabila'],
            ['name' => 'Nedo', 'slug' => 'nedo'],
            ['name' => 'Fluke', 'slug' => 'fluke'],
        ];
    }
}
