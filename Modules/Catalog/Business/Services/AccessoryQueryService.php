<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Services;

use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;

final class AccessoryQueryService
{
    public function __construct(
        private readonly AccessoryRepositoryInterface $accessories,
    ) {}

    /**
     * Flat rows for the admin table.
     *
     * @return list<array{
     *     id: int,
     *     slug: string,
     *     name_ar: string,
     *     name_en: string,
     *     sort_order: int,
     *     is_active: bool,
     *     listings_count: int
     * }>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->accessories->listOrderedWithListingsCount() as $accessory) {
            $rows[] = [
                'id' => $accessory->id,
                'slug' => $accessory->slug,
                'name_ar' => $accessory->name_ar,
                'name_en' => $accessory->name_en,
                'sort_order' => $accessory->sort_order,
                'is_active' => $accessory->is_active,
                'listings_count' => (int) ($accessory->listings_count ?? 0),
            ];
        }

        return $rows;
    }
}
