<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

final class EloquentModelRepository implements ModelRepositoryInterface
{
    public function findById(int $id): ?EquipmentModel
    {
        return EquipmentModel::query()->whereKey($id)->first();
    }

    public function findBySlug(string $slug): ?EquipmentModel
    {
        return EquipmentModel::query()->where('slug', $slug)->first();
    }

    public function findByBrandAndName(int $brandId, string $name): ?EquipmentModel
    {
        // WHY: Letter case and spaces are ignored on both sides, so the lookup matches the same row
        // however the admin typed it. The lookup stays a plain query: no normalising in PHP, no side effects.
        return EquipmentModel::query()
            ->where('brand_id', $brandId)
            ->whereRaw("REPLACE(LOWER(name), ' ', '') = REPLACE(LOWER(?), ' ', '')", [$name])
            ->first();
    }

    public function listOrderedWithListingsCount(): Collection
    {
        // WHY: with() and withCount() load brand, category and the count in fixed queries, so no N+1.
        return EquipmentModel::query()
            ->with(['brand', 'category'])
            ->withCount('listings')
            ->ordered()
            ->get();
    }

    public function listActive(): Collection
    {
        return EquipmentModel::query()->active()->ordered()->get();
    }

    public function create(array $attributes): EquipmentModel
    {
        return EquipmentModel::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): EquipmentModel
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
