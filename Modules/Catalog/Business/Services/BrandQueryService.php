<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Services;

use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;

/**
 * @phpstan-type BrandItem array{
 *     id: int,
 *     slug: string,
 *     name: string,
 *     is_active: bool,
 *     listings_count: int
 * }
 */
final class BrandQueryService
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    /**
     * Flat rows for the admin table.
     *
     * WHY: The shape is built here, not in the controller or the Vue page,
     * so every client (web now, API later) gets the same fields.
     *
     * @return list<array{id: int, slug: string, name: string, is_active: bool, listings_count: int}>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->brands->listOrderedWithListingsCount() as $brand) {
            $rows[] = [
                'id' => $brand->id,
                'slug' => $brand->slug,
                'name' => $brand->name,
                'is_active' => $brand->is_active,
                'listings_count' => (int) ($brand->listings_count ?? 0),
            ];
        }

        return $rows;
    }
}
