<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Services;

use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;

// WHY: Read logic lives in a Service, so the controller does not shape the rows.
final class GovernorateQueryService
{
    public function __construct(
        private readonly GovernorateRepositoryInterface $governorates,
    ) {}

    /**
     * @return list<array{id: int, name_ar: string, name_en: string, slug: string, is_active: bool, listings_count: int}>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->governorates->listForAdmin() as $governorate) {
            $rows[] = [
                'id' => $governorate->id,
                'name_ar' => $governorate->name_ar,
                'name_en' => $governorate->name_en,
                'slug' => $governorate->slug,
                'is_active' => $governorate->is_active,
                'listings_count' => (int) ($governorate->listings_count ?? 0),
            ];
        }

        return $rows;
    }
}
