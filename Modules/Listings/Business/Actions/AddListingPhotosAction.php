<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Listings\Business\DTOs\AddListingPhotosData;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Business\Services\PhotoNormalizer;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingPhotoRepositoryInterface;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class AddListingPhotosAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly ListingPhotoRepositoryInterface $photos,
        private readonly PhotoNormalizer $normalizer,
    ) {}

    public function execute(EquipmentListing $listing, AddListingPhotosData $data): void
    {
        if ($data->files === []) {
            return;
        }

        // WHY: One transaction, so a failing file never leaves half of the batch saved.
        DB::transaction(function () use ($listing, $data): void {
            $current = $this->photos->count($listing);
            $remaining = EquipmentListing::PHOTO_LIMIT - $current;

            // WHY: The collection's onlyKeepLatest would silently delete the oldest photo,
            // so the limit is enforced here, before anything is stored.
            if (count($data->files) > $remaining) {
                throw new ListingRuleException('photos', $remaining <= 0
                    ? 'وصل الإعلان للحد الأقصى وهو '.EquipmentListing::PHOTO_LIMIT.' صور. احذف صورة قبل إضافة غيرها.'
                    : 'الحد الأقصى '.EquipmentListing::PHOTO_LIMIT.' صور. يمكنك إضافة '.$remaining.' صورة أخرى فقط.');
            }

            foreach ($data->files as $file) {
                $path = $this->normalizer->normalize($file);

                try {
                    $this->photos->add(
                        $listing,
                        $path,
                        $this->displayName($file->getClientOriginalName()),
                        // WHY: A generated name avoids collisions and never trusts the client's file name.
                        Str::lower((string) Str::ulid()).'.'.pathinfo($path, PATHINFO_EXTENSION),
                    );
                } finally {
                    // Media Library moves the file; this only cleans up if storing failed.
                    if (is_file($path)) {
                        @unlink($path);
                    }
                }
            }

            // WHY: Photos are public content, so crawlers and sitemaps should see a fresh date.
            $this->listings->update($listing, ['content_updated_at' => now()]);
        });
    }

    private function displayName(string $clientName): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', pathinfo($clientName, PATHINFO_FILENAME)));

        return $name === '' ? 'photo' : Str::limit($name, 100, '');
    }
}
