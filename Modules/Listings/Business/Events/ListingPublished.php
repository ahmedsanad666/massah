<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Listings\Data\Models\EquipmentListing;

// WHY: Fired the first time a listing becomes active. Other modules (notifications,
// sitemap) can listen later without the Listings module knowing about them.
final class ListingPublished
{
    use Dispatchable;

    public function __construct(
        public readonly EquipmentListing $listing,
    ) {}
}
