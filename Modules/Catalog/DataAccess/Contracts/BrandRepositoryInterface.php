<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<EquipmentBrand>
 */
interface BrandRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?EquipmentBrand;

    /**
     * @return Collection<int, EquipmentBrand>
     */
    public function listOrdered(): Collection;

    /**
     * Every brand with a listings_count column, for the admin table.
     *
     * @return Collection<int, EquipmentBrand>
     */
    public function listOrderedWithListingsCount(): Collection;

    /**
     * @return Collection<int, EquipmentBrand>
     */
    public function listActive(): Collection;
}
