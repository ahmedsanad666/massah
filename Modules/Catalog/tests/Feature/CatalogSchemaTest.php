<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\Data\database\seeders\GovernorateSeeder;
use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Tests\TestCase;

final class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_tables_match_the_erd(): void
    {
        $this->assertTrue(Schema::hasColumns('governorates', [
            'id', 'name_ar', 'name_en', 'slug', 'is_active',
        ]));
        $this->assertTrue(Schema::hasColumns('equipment_brands', [
            'id', 'name', 'slug', 'is_active',
        ]));
        $this->assertTrue(Schema::hasColumns('equipment_categories', [
            'id', 'parent_id', 'name_ar', 'name_en', 'slug', 'is_active', 'sort_order', 'icon',
        ]));

        $this->assertFalse(Schema::hasColumn('governorates', 'created_at'));
        $this->assertFalse(Schema::hasColumn('equipment_brands', 'created_at'));
        $this->assertFalse(Schema::hasColumn('equipment_categories', 'created_at'));
    }

    public function test_governorate_seeder_loads_every_egyptian_governorate(): void
    {
        $this->seed(GovernorateSeeder::class);

        $governorates = $this->app->make(GovernorateRepositoryInterface::class);

        $this->assertDatabaseCount('governorates', count(GovernorateSeeder::definitions()));
        $this->assertSame('القاهرة', $governorates->findBySlug('cairo')?->name_ar);
        $this->assertCount(27, $governorates->listActive());
    }

    public function test_repositories_persist_brands_and_category_trees(): void
    {
        $brands = $this->app->make(BrandRepositoryInterface::class);
        $categories = $this->app->make(CategoryRepositoryInterface::class);

        $brand = $brands->create([
            'name' => 'Leica',
            'slug' => 'leica',
            'is_active' => true,
        ]);

        $parent = $categories->create([
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'slug' => 'total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => CategoryIcon::Compass->value,
        ]);

        $child = $categories->create([
            'name_ar' => 'محطات روبوتية',
            'name_en' => 'Robotic Total Stations',
            'slug' => 'robotic-total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => CategoryIcon::Level->value,
            'parent_id' => $parent->id,
        ]);

        $this->assertSame($brand->id, $brands->findBySlug('leica')?->id);
        $this->assertTrue($categories->listRoots()->first()?->children->contains('id', $child->id));
    }

    public function test_a_category_with_children_cannot_be_deleted(): void
    {
        $categories = $this->app->make(CategoryRepositoryInterface::class);

        $parent = $categories->create([
            'name_ar' => 'أجهزة مساحية',
            'name_en' => 'Surveying Instruments',
            'slug' => 'surveying-instruments',
            'is_active' => true,
            'sort_order' => 0,
            'icon' => CategoryIcon::Ruler->value,
        ]);

        $categories->create([
            'name_ar' => 'ميزانية',
            'name_en' => 'Levels',
            'slug' => 'levels',
            'is_active' => true,
            'sort_order' => 0,
            'icon' => CategoryIcon::Tripod->value,
            'parent_id' => $parent->id,
        ]);

        $this->expectException(QueryException::class);

        $categories->delete($parent);
    }
}
