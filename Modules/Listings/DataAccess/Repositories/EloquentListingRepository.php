<?php

declare(strict_types=1);

namespace Modules\Listings\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Listings\Business\DTOs\ListingFiltersData;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Enums\TrashedFilter;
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

    public function findByPublicIdWithTrashed(string $publicId): ?EquipmentListing
    {
        return EquipmentListing::withTrashed()->where('public_id', $publicId)->first();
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

    public function restore(EquipmentListing $listing): EquipmentListing
    {
        $listing->restore();

        return $listing;
    }

    public function syncAccessories(EquipmentListing $listing, array $accessories): void
    {
        $payload = [];

        foreach ($accessories as $accessoryId => $quantity) {
            $payload[$accessoryId] = ['quantity' => $quantity];
        }

        // WHY: sync() adds, updates and removes pivot rows in one call, so the set always matches the form.
        $listing->accessories()->sync($payload);
    }

    public function slugExists(string $slug): bool
    {
        return EquipmentListing::withTrashed()->where('slug', $slug)->exists();
    }

    public function paginateFiltered(ListingFiltersData $filters, int $perPage = 15): LengthAwarePaginator
    {
        // WHY: Eager-load every relation the table shows, so 15 rows cost a fixed number of queries.
        $query = EquipmentListing::query()
            ->with([
                'account.individualProfile',
                'account.organizationProfile',
                'category',
                'brand',
                'model',
                'governorate',
                // WHY: The table shows the cover photo; with media loaded, getMedia() costs no extra query per row.
                'media',
            ]);

        match ($filters->trashed) {
            TrashedFilter::With => $query->withTrashed(),
            TrashedFilter::Only => $query->onlyTrashed(),
            TrashedFilter::Without => null,
        };

        $this->applyFilters($query, $filters);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getLatestActive(int $limit = 6): Collection
    {
        // WHY: Load the photos collection and pick the first few in the mapper.
        // A limit() inside eager load caps the whole query, not one photo per listing.
        return $this->activePublished()
            ->with([
                'account.organizationProfile',
                'account.individualProfile',
                'category',
                'brand',
                'model',
                'accessories',
                'governorate',
                'media',
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function countActive(): int
    {
        return $this->activePublished()->count();
    }

    /**
     * @return Builder<EquipmentListing>
     */
    private function activePublished(): Builder
    {
        return EquipmentListing::query()
            ->where('status', ListingStatus::Active)
            ->whereNotNull('published_at')
            // WHY: A soft-deleted seller loads as null, and the public card needs the seller.
            ->whereHas('account');
    }

    /**
     * @param  Builder<EquipmentListing>  $query
     */
    private function applyFilters(Builder $query, ListingFiltersData $filters): void
    {
        if ($filters->search !== null) {
            // WHY: Escape % and _ so a search for "100%" is a literal search, not a wildcard.
            $term = '%'.addcslashes($filters->search, '%_\\').'%';

            $query->where(function (Builder $builder) use ($term, $filters): void {
                $builder->where('title', 'like', $term)
                    ->orWhere('model_other', 'like', $term)
                    ->orWhereHas('model', fn (Builder $model) => $model->where('name', 'like', $term))
                    ->orWhere('public_id', $filters->search);
            });
        }

        $query
            ->when($filters->status, fn (Builder $builder) => $builder->where('status', $filters->status))
            ->when($filters->direction, fn (Builder $builder) => $builder->where('direction', $filters->direction))
            ->when($filters->dealType, fn (Builder $builder) => $builder->where('deal_type', $filters->dealType))
            ->when($filters->categoryId, fn (Builder $builder) => $builder->where('category_id', $filters->categoryId))
            ->when($filters->brandId, fn (Builder $builder) => $builder->where('brand_id', $filters->brandId))
            ->when($filters->governorateId, fn (Builder $builder) => $builder->where('governorate_id', $filters->governorateId));
    }
}
