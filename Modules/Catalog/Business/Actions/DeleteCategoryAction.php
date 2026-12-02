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

        $this->categories->delete($category);
    }
}
