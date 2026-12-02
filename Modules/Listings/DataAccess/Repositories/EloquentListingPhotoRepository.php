<?php

declare(strict_types=1);

namespace Modules\Listings\DataAccess\Repositories;

use Illuminate\Support\Collection;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingPhotoRepositoryInterface;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class EloquentListingPhotoRepository implements ListingPhotoRepositoryInterface
{
    public function list(EquipmentListing $listing): Collection
    {
        // WHY: A fresh query, not the cached relation, so the count is right right after an add or delete.
        return $listing->media()
            ->where('collection_name', EquipmentListing::PHOTOS)
            ->orderBy('order_column')
            ->orderBy('id')
            ->get()
            ->toBase();
    }

    public function count(EquipmentListing $listing): int
    {
        return $listing->media()->where('collection_name', EquipmentListing::PHOTOS)->count();
    }

    public function add(EquipmentListing $listing, string $path, string $name, string $fileName): Media
    {
        $media = $listing->addMedia($path)
            ->usingName($name)
            ->usingFileName($fileName)
            ->toMediaCollection(EquipmentListing::PHOTOS);

        // WHY: Drop any cached media relation so the next read sees the new photo.
        $listing->unsetRelation('media');

        return $media;
    }

    public function findByUuid(EquipmentListing $listing, string $uuid): ?Media
    {
        /** @var Media|null $media */
        $media = $listing->media()
            ->where('collection_name', EquipmentListing::PHOTOS)
            ->where('uuid', $uuid)
            ->first();

        return $media;
    }

    public function delete(Media $photo): void
    {
        $photo->delete();
    }

    public function reorder(EquipmentListing $listing, array $uuids): void
    {
        $idsByUuid = $this->list($listing)->pluck('id', 'uuid');

        $ids = array_map(fn (string $uuid): int => (int) $idsByUuid[$uuid], $uuids);

        Media::setNewOrder($ids);

        $listing->unsetRelation('media');
    }
}
