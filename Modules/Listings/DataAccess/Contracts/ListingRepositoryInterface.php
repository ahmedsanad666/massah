<?php

declare(strict_types=1);

namespace Modules\Listings\DataAccess\Contracts;

use Modules\Core\Contracts\RepositoryInterface;
use Modules\Listings\Data\Models\EquipmentListing;

/**
 * @extends RepositoryInterface<EquipmentListing>
 */
interface ListingRepositoryInterface extends RepositoryInterface
{
    public function findByPublicId(string $publicId): ?EquipmentListing;
}
