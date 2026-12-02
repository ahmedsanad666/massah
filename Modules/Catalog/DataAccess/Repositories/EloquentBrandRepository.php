<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;

final class EloquentBrandRepository implements BrandRepositoryInterface
{
    public function findById(int $id): ?EquipmentBrand
    {
        return EquipmentBrand::query()->whereKey($id)->first();
    }

    public function findBySlug(string $slug): ?EquipmentBrand
    {
        return EquipmentBrand::query()->where('slug', $slug)->first();
    }

    public function listOrdered(): Collection
    {
        return EquipmentBrand::query()->ordered()->get();
    }

    public function listOrderedWithListingsCount(): Collection
    {
        // WHY: withCount adds listings_count in the same query, so the admin table has no N+1.
        return EquipmentBrand::query()->withCount('listings')->ordered()->get();
    }

    public function listActive(): Collection
    {
        return EquipmentBrand::query()->active()->ordered()->get();
    }

    public function create(array $attributes): EquipmentBrand
    {
        return EquipmentBrand::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): EquipmentBrand
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
