<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Services;

use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

final class ModelQueryService
{
    public function __construct(
        private readonly ModelRepositoryInterface $models,
        private readonly BrandRepositoryInterface $brands,
        private readonly CategoryQueryService $categories,
    ) {}

    /**
     * Flat rows for the admin table.
     *
     * WHY: The shape is built here, so every client (web now, API later) gets the same fields.
     *
     * @return list<array{
     *     id: int,
     *     slug: string,
     *     name: string,
     *     is_active: bool,
     *     brand_id: int,
     *     brand_name: string,
     *     category_id: int,
     *     category_name: string,
     *     listings_count: int
     * }>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->models->listOrderedWithListingsCount() as $model) {
            $rows[] = [
                'id' => $model->id,
                'slug' => $model->slug,
                'name' => $model->name,
                'is_active' => $model->is_active,
                'brand_id' => $model->brand_id,
                'brand_name' => $model->brand->name,
                'category_id' => $model->category_id,
                'category_name' => $model->category->name_ar,
                'listings_count' => (int) ($model->listings_count ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Selects for the add/edit drawer.
     *
     * @return array{
     *     brands: list<array{id: int, name: string}>,
     *     categories: list<array{id: int, label: string, depth: int}>
     * }
     */
    public function formOptions(): array
    {
        $brands = [];

        foreach ($this->brands->listActive() as $brand) {
            $brands[] = ['id' => $brand->id, 'name' => $brand->name];
        }

        return [
            'brands' => $brands,
            'categories' => $this->categories->activeOptions(),
        ];
    }
}
