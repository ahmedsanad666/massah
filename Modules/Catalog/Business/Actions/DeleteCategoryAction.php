<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\Exceptions\CategoryRuleException;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;

final class DeleteCategoryAction
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    public function execute(EquipmentCategory $category): void
    {
        if ($category->children()->exists() || $category->listings()->exists()) {
            throw new CategoryRuleException(
                'category',
                'لا يمكن حذف تصنيف مرتبط بتصنيفات فرعية أو إعلانات.',
            );
        }

        // WHY: equipment_models.category_id cascades on delete, so removing the category
        // would silently wipe its models. We refuse and ask the admin to remove them first.
        if ($category->models()->exists()) {
            throw new CategoryRuleException(
                'category',
                'لا يمكن حذف تصنيف له موديلات. احذف الموديلات أولاً أو أخفِ التصنيف.',
            );
        }

        $this->categories->delete($category);
    }
}
