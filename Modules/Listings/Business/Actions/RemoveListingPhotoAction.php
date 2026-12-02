<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingPhotoRepositoryInterface;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class RemoveListingPhotoAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly ListingPhotoRepositoryInterface $photos,
    ) {}

    public function execute(EquipmentListing $listing, string $photoUuid): void
    {
        // WHY: The lookup is scoped to this listing, so a uuid from another listing is a 404, not a deletion.
        $photo = $this->photos->findByUuid($listing, $photoUuid)
            ?? throw (new ModelNotFoundException)->setModel(Media::class, [$photoUuid]);

        DB::transaction(function () use ($listing, $photo): void {
            $this->photos->delete($photo);
            $this->listings->update($listing, ['content_updated_at' => now()]);
        });
    }
}
