<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;

final class EloquentAccessoryRepository implements AccessoryRepositoryInterface
{
    public function findById(int $id): ?Accessory
    {
        return Accessory::query()->whereKey($id)->first();
    }

    public function findBySlug(string $slug): ?Accessory
    {
        return Accessory::query()->where('slug', $slug)->first();
    }

    public function listOrderedWithListingsCount(): Collection
    {
        return Accessory::query()->withCount('listings')->ordered()->get();
    }

    public function listActive(): Collection
    {
        return Accessory::query()->active()->ordered()->get();
    }

    public function create(array $attributes): Accessory
    {
        return Accessory::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Accessory
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
