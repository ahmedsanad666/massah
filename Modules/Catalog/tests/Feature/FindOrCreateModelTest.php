<?php

declare(strict_types=1);

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Modules\Catalog\Business\Actions\FindOrCreateModelAction;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;
use Modules\Catalog\DataAccess\Repositories\EloquentModelRepository;
use Tests\TestCase;

final class FindOrCreateModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_active_model_under_the_brand_and_category(): void
    {
        $brand = $this->brand('Leica');
        $category = $this->category();

        $model = $this->action()->execute($brand->id, $category->id, 'BLK360');

        $this->assertSame($brand->id, $model->brand_id);
        $this->assertSame($category->id, $model->category_id);
        $this->assertSame('BLK360', $model->name);
        $this->assertSame('leica-blk360', $model->slug);
        $this->assertTrue($model->is_active);
    }

    public function test_it_reuses_the_existing_model_whatever_the_case_or_spacing(): void
    {
        $brand = $this->brand('Leica');
        $category = $this->category();
        $action = $this->action();

        $first = $action->execute($brand->id, $category->id, 'BLK360');
        $again = $action->execute($brand->id, $category->id, ' blk 360 ');
        $lower = $action->execute($brand->id, $category->id, 'blk360');

        $this->assertSame($first->id, $again->id);
        $this->assertSame($first->id, $lower->id);
        $this->assertSame(1, EquipmentModel::query()->count());
    }

    public function test_the_same_name_under_another_brand_is_a_separate_model(): void
    {
        $leica = $this->brand('Leica');
        $trimble = $this->brand('Trimble');
        $category = $this->category();
        $action = $this->action();

        $a = $action->execute($leica->id, $category->id, 'S7');
        $b = $action->execute($trimble->id, $category->id, 'S7');

        $this->assertNotSame($a->id, $b->id);
        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_the_database_rejects_a_second_model_with_the_same_name_under_one_brand(): void
    {
        $brand = $this->brand('Leica');
        $category = $this->category();

        EquipmentModel::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'TS07',
            'slug' => 'leica-ts07-a',
            'is_active' => true,
        ]);

        // WHY: The slug differs, so only the (brand_id, name) unique index can reject this row.
        $this->expectException(QueryException::class);

        EquipmentModel::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'TS07',
            'slug' => 'leica-ts07-b',
            'is_active' => true,
        ]);
    }

    public function test_a_model_another_request_saved_meanwhile_is_reused_not_duplicated(): void
    {
        $brand = $this->brand('Leica');
        $category = $this->category();

        // The other request's row is committed before our insert. Our first lookup is forced to miss,
        // as if it ran just before that commit. The insert then hits the unique index, and the
        // Action must fall back to the row that now exists.
        $other = EquipmentModel::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'BLK360',
            'slug' => 'leica-blk360-other',
            'is_active' => true,
        ]);

        $real = $this->app->make(EloquentModelRepository::class);
        $this->mock(ModelRepositoryInterface::class, function (MockInterface $mock) use ($real): void {
            $mock->shouldReceive('findByBrandAndName')->once()->andReturnNull();
            $mock->shouldReceive('findByBrandAndName')
                ->andReturnUsing(fn (int $brandId, string $name) => $real->findByBrandAndName($brandId, $name));
            $mock->shouldReceive('findBySlug')
                ->andReturnUsing(fn (string $slug) => $real->findBySlug($slug));
            $mock->shouldReceive('create')
                ->andReturnUsing(fn (array $attributes) => $real->create($attributes));
        });

        $model = $this->action()->execute($brand->id, $category->id, 'BLK360');

        $this->assertSame($other->id, $model->id);
        $this->assertSame(1, EquipmentModel::query()->count());
    }

    private function action(): FindOrCreateModelAction
    {
        return $this->app->make(FindOrCreateModelAction::class);
    }

    private function brand(string $name): EquipmentBrand
    {
        return EquipmentBrand::query()->firstOrCreate(['slug' => strtolower($name)], [
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function category(): EquipmentCategory
    {
        return EquipmentCategory::query()->firstOrCreate(['slug' => 'total-stations'], [
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'total-station',
        ]);
    }
}
