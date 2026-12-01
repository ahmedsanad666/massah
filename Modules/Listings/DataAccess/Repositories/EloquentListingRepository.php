<?php

declare(strict_types=1);

namespace Modules\Listings\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Model;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class EloquentListingRepository implements ListingRepositoryInterface
{
    public function findById(int $id): ?EquipmentListing
    {
        return EquipmentListing::query()->whereKey($id)->first();
    }

    public function findByPublicId(string $publicId): ?EquipmentListing
    {
        return EquipmentListing::query()->where('public_id', $publicId)->first();
    }

    public function create(array $attributes): EquipmentListing
    {
        return EquipmentListing::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): EquipmentListing
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
