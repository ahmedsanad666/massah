<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Illuminate\Support\Str;
use Modules\Catalog\Business\DTOs\CreateCategoryData;
use Modules\Catalog\Business\Exceptions\CategoryRuleException;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;

final class CreateCategoryAction
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    public function execute(CreateCategoryData $data): EquipmentCategory
    {
        $this->assertParentExists($data->parentId);

        return $this->categories->create([
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'slug' => $this->uniqueSlug($data->nameEn),
            'parent_id' => $data->parentId,
            'sort_order' => $data->sortOrder,
            'is_active' => $data->isActive,
            'icon' => $data->icon,
        ]);
    }

    private function assertParentExists(?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        if ($this->categories->findById($parentId) === null) {
            throw new CategoryRuleException('parent_id', 'التصنيف الأب غير موجود.');
        }
    }

    private function uniqueSlug(string $nameEn): string
    {
        $base = Str::slug($nameEn);

        if ($base === '') {
            $base = 'category-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->categories->findBySlug($slug) !== null) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
