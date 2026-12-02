<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Listings\Business\DTOs\ReorderListingPhotosData;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingPhotoRepositoryInterface;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class ReorderListingPhotosAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly ListingPhotoRepositoryInterface $photos,
    ) {}

    public function execute(EquipmentListing $listing, ReorderListingPhotosData $data): void
    {
        /** @var list<string> $current */
        $current = $this->photos->list($listing)->pluck('uuid')->map(fn (mixed $uuid): string => (string) $uuid)->all();

        $requested = $data->order;

        // WHY: The order must be exactly the current photos. A missing, extra, unknown or repeated
        // uuid means the page is out of date, and half a reorder would scramble the cover.
        $sortedCurrent = $current;
        $sortedRequested = $requested;
        sort($sortedCurrent);
        sort($sortedRequested);

        if ($sortedCurrent !== $sortedRequested) {
            throw new ListingRuleException('order', 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.');
        }

        if ($current === $requested) {
            return;
        }

        DB::transaction(function () use ($listing, $requested): void {
            $this->photos->reorder($listing, $requested);
            $this->listings->update($listing, ['content_updated_at' => now()]);
        });
    }
}
