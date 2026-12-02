<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Modules\Listings\Business\DTOs\ModerateListingData;
use Modules\Listings\Business\Events\ListingPublished;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class ModerateListingAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
    ) {}

    public function execute(EquipmentListing $listing, ModerateListingData $data): EquipmentListing
    {
        if ($data->status === ListingStatus::Hidden && $data->note === null) {
            throw new ListingRuleException('moderation_note', 'يرجى كتابة سبب إخفاء الإعلان.');
        }

        $isActive = $data->status === ListingStatus::Active;
        $firstPublish = $isActive && $listing->published_at === null;

        $attributes = [
            'status' => $data->status,
            'moderated_by_admin_id' => $data->adminId,
            // WHY: A note explains a hide or close. Once the listing is live again it is stale.
            'moderation_note' => $isActive ? null : $data->note,
        ];

        // WHY: published_at records the first time the listing went live, so it is written once.
        if ($firstPublish) {
            $attributes['published_at'] = now();
        }

        $listing = $this->listings->update($listing, $attributes);

        if ($firstPublish) {
            ListingPublished::dispatch($listing);
        }

        return $listing;
    }
}
