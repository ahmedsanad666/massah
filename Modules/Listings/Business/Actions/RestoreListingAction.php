<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class RestoreListingAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
    ) {}

    public function execute(EquipmentListing $listing): EquipmentListing
    {
        return $this->listings->restore($listing);
    }
}
