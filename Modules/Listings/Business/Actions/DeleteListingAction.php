<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class DeleteListingAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
    ) {}

    public function execute(EquipmentListing $listing): void
    {
        // WHY: A soft delete. The row and its photos stay, so an admin can restore it.
        $this->listings->delete($listing);
    }
}
