<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<EquipmentModel>
 */
interface ModelRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?EquipmentModel;

    /**
     * Finds a model under one brand by name, ignoring letter case and spaces ("BLK 360" = "blk360").
     */
    public function findByBrandAndName(int $brandId, string $name): ?EquipmentModel;

    /**
     * Every model with brand, category and a listings_count column, for the admin table.
     *
     * @return Collection<int, EquipmentModel>
     */
    public function listOrderedWithListingsCount(): Collection;

    /**
     * Active models, for the listing form selects.
     *
     * @return Collection<int, EquipmentModel>
     */
    public function listActive(): Collection;
}
