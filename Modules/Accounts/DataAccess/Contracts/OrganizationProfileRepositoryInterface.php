<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Contracts;

use Modules\Accounts\Data\Models\OrganizationProfile;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<OrganizationProfile>
 */
interface OrganizationProfileRepositoryInterface extends RepositoryInterface
{
    public function existsBySlug(string $slug): bool;
}
