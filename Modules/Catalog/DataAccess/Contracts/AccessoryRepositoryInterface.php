<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Accessory>
 */
interface AccessoryRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Accessory;

    /**
     * Every accessory with a listings_count column, for the admin table.
     *
     * @return Collection<int, Accessory>
     */
    public function listOrderedWithListingsCount(): Collection;

    /**
     * @return Collection<int, Accessory>
     */
    public function listActive(): Collection;
}
