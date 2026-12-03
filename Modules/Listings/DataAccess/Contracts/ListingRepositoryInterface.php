<?php

declare(strict_types=1);

namespace Modules\Listings\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Contracts\RepositoryInterface;
use Modules\Listings\Business\DTOs\ListingFiltersData;
use Modules\Listings\Data\Models\EquipmentListing;

/**
 * @extends RepositoryInterface<EquipmentListing>
 */
interface ListingRepositoryInterface extends RepositoryInterface
{
    public function findByPublicId(string $publicId): ?EquipmentListing;

    // Includes soft-deleted rows, so an admin can restore one.
    public function findByPublicIdWithTrashed(string $publicId): ?EquipmentListing;

    public function restore(EquipmentListing $listing): EquipmentListing;

    /**
     * Replace the listing's accessories with exactly this set.
     *
     * @param  array<int, int>  $accessories  accessory id => quantity
     */
    public function syncAccessories(EquipmentListing $listing, array $accessories): void;

    // Checks soft-deleted rows too, because the slug column is unique across all rows.
    public function slugExists(string $slug): bool;

    /**
     * Filtered, newest-first page for the admin table, with every relation it shows eager-loaded.
     *
     * @return LengthAwarePaginator<int, EquipmentListing>
     */
    public function paginateFiltered(ListingFiltersData $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * Newest published, active listings for the public homepage.
     *
     * @return Collection<int, EquipmentListing>
     */
    public function getLatestActive(int $limit = 6): Collection;

    public function countActive(): int;
}
