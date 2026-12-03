<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<EquipmentCategory>
 */
interface CategoryRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?EquipmentCategory;

    /**
     * @return Collection<int, EquipmentCategory>
     */
    public function listOrdered(): Collection;

    /**
     * Ordered rows with the parent loaded, for the admin table.
     *
     * @return Collection<int, EquipmentCategory>
     */
    public function listOrderedWithParent(): Collection;

    /**
     * @return Collection<int, EquipmentCategory>
     */
    public function listActive(): Collection;

    /**
     * Top-level categories with their children eager-loaded.
     *
     * @return Collection<int, EquipmentCategory>
     */
    public function listRoots(): Collection;

    /**
     * Active root categories with a count of published, active listings.
     *
     * @return Collection<int, EquipmentCategory>
     */
    public function getParentCategoriesWithCount(): Collection;
}
