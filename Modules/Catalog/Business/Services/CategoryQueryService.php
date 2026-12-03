<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Services;

use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;

/**
 * @phpstan-type CategoryNode array{
 *     id: int,
 *     slug: string,
 *     name_ar: string,
 *     name_en: string,
 *     parent_id: int|null,
 *     sort_order: int,
 *     is_active: bool,
 *     icon: string,
 *     listings_count: int,
 *     children: list<array<string, mixed>>
 * }
 */
final class CategoryQueryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    /**
     * Nested tree for the admin page: every root with its children under it.
     *
     * WHY: The tree is built here, not in the controller or the Vue page,
     * so every client (web now, API later) gets the same shape.
     *
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(): array
    {
        /** @var array<int, list<EquipmentCategory>> $byParent */
        $byParent = [];

        foreach ($this->categories->listOrderedWithParent() as $category) {
            $byParent[$category->parent_id ?? 0][] = $category;
        }

        return $this->branch($byParent, 0);
    }

    /**
     * Active categories as an indented flat list, for selects (a child under an inactive parent is left out).
     *
     * @return list<array{id: int, label: string, depth: int}>
     */
    public function activeOptions(): array
    {
        /** @var array<int, list<EquipmentCategory>> $byParent */
        $byParent = [];

        foreach ($this->categories->listActive() as $category) {
            $byParent[$category->parent_id ?? 0][] = $category;
        }

        return $this->walk($byParent, 0, 0);
    }

    /**
     * @param  array<int, list<EquipmentCategory>>  $byParent
     * @return list<array{id: int, label: string, depth: int}>
     */
    private function walk(array $byParent, int $parentId, int $depth): array
    {
        $options = [];

        foreach ($byParent[$parentId] ?? [] as $category) {
            $options[] = ['id' => $category->id, 'label' => $category->name_ar, 'depth' => $depth];

            foreach ($this->walk($byParent, $category->id, $depth + 1) as $child) {
                $options[] = $child;
            }
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public function iconKeys(): array
    {
        return array_map(
            static fn (CategoryIcon $icon): string => $icon->value,
            CategoryIcon::cases(),
        );
    }

    /**
     * @param  array<int, list<EquipmentCategory>>  $byParent
     * @return list<array<string, mixed>>
     */
    private function branch(array $byParent, int $parentId): array
    {
        $nodes = [];

        foreach ($byParent[$parentId] ?? [] as $category) {
            $nodes[] = [
                'id' => $category->id,
                'slug' => $category->slug,
                'name_ar' => $category->name_ar,
                'name_en' => $category->name_en,
                'parent_id' => $category->parent_id,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'icon' => $category->icon->value,
                'listings_count' => (int) ($category->listings_count ?? 0),
                'children' => $this->branch($byParent, $category->id),
            ];
        }

        return $nodes;
    }
}
