<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Governorate>
 */
interface GovernorateRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Governorate;

    /**
     * @return Collection<int, Governorate>
     */
    public function listOrdered(): Collection;

    /**
     * Every governorate with a listings_count column, for the admin table.
     *
     * @return Collection<int, Governorate>
     */
    public function listForAdmin(): Collection;

    /**
     * @return Collection<int, Governorate>
     */
    public function listActive(): Collection;

    public function countWithListings(): int;
}
