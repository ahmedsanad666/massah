<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;

final class SetCategoryActiveAction
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    public function execute(EquipmentCategory $category): EquipmentCategory
    {
        return $this->categories->update($category, [
            'is_active' => ! $category->is_active,
        ]);
    }
}
