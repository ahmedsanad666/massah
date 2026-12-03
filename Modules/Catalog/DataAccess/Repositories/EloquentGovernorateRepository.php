<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Listings\Data\Enums\ListingStatus;

final class EloquentGovernorateRepository implements GovernorateRepositoryInterface
{
    public function findById(int $id): ?Governorate
    {
        return Governorate::query()->whereKey($id)->first();
    }

    public function findBySlug(string $slug): ?Governorate
    {
        return Governorate::query()->where('slug', $slug)->first();
    }

    public function listOrdered(): Collection
    {
        return Governorate::query()->ordered()->get();
    }

    public function listForAdmin(): Collection
    {
        // WHY: withCount loads the number in the same query, so the table does not query once per row.
        return Governorate::query()->withCount('listings')->ordered()->get();
    }

    public function listActive(): Collection
    {
        return Governorate::query()->active()->ordered()->get();
    }

    public function countWithListings(): int
    {
        return Governorate::query()
            ->active()
            ->whereHas('listings', fn ($query) => $query
                ->where('status', ListingStatus::Active)
                ->whereNotNull('published_at'))
            ->count();
    }

    public function create(array $attributes): Governorate
    {
        return Governorate::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Governorate
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
