<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\DTOs\UpdateCategoryData;
use Modules\Catalog\Business\Exceptions\CategoryRuleException;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;

final class UpdateCategoryAction
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    public function execute(EquipmentCategory $category, UpdateCategoryData $data): EquipmentCategory
    {
        $this->assertValidParent($category, $data->parentId);

        // WHY: The slug is the public URL key. Renaming the category must not move it.
        return $this->categories->update($category, [
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'parent_id' => $data->parentId,
            'sort_order' => $data->sortOrder,
            'is_active' => $data->isActive,
            'icon' => $data->icon,
        ]);
    }

    private function assertValidParent(EquipmentCategory $category, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        if ($parentId === $category->id) {
            throw new CategoryRuleException('parent_id', 'لا يمكن أن يكون التصنيف أباً لنفسه.');
        }

        $parent = $this->categories->findById($parentId);

        if ($parent === null) {
            throw new CategoryRuleException('parent_id', 'التصنيف الأب غير موجود.');
        }

        $current = $parent;

        while ($current->parent_id !== null) {
            if ($current->parent_id === $category->id) {
                throw new CategoryRuleException('parent_id', 'لا يمكن نقل التصنيف تحت أحد فروعه.');
            }

            $next = $this->categories->findById($current->parent_id);

            if ($next === null) {
                break;
            }

            $current = $next;
        }
    }
}
