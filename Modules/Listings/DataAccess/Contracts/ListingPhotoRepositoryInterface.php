<?php

declare(strict_types=1);

namespace Modules\Listings\DataAccess\Contracts;

use Illuminate\Support\Collection;
use Modules\Listings\Data\Models\EquipmentListing;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

// WHY: Photos are persisted data too, so Actions reach them through an interface
// instead of calling Spatie's model methods and static helpers directly.
interface ListingPhotoRepositoryInterface
{
    /**
     * Photos of the listing, cover first.
     *
     * @return Collection<int, Media>
     */
    public function list(EquipmentListing $listing): Collection;

    public function count(EquipmentListing $listing): int;

    /**
     * Store an already-normalised file as the last photo of the listing.
     */
    public function add(EquipmentListing $listing, string $path, string $name, string $fileName): Media;

    public function findByUuid(EquipmentListing $listing, string $uuid): ?Media;

    public function delete(Media $photo): void;

    /**
     * @param  list<string>  $uuids  every photo uuid of the listing, in the wanted order
     */
    public function reorder(EquipmentListing $listing, array $uuids): void;
}
