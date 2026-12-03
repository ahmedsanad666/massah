<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<OrganizationType>
 */
interface OrganizationTypeRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?OrganizationType;

    /**
     * @return Collection<int, OrganizationType>
     */
    public function listOrdered(): Collection;

    /**
     * @return Collection<int, OrganizationType>
     */
    public function listActive(): Collection;

    /**
     * Every type with a profiles_count column, for the admin table.
     *
     * @return Collection<int, OrganizationType>
     */
    public function listForAdmin(): Collection;
}
