<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Services;

use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;

/**
 * @phpstan-type OrganizationTypeItem array{
 *     slug: string,
 *     name_ar: string,
 *     name_en: string,
 *     is_active: bool,
 *     profiles_count: int
 * }
 */
final class OrganizationTypeQueryService
{
    public function __construct(
        private readonly OrganizationTypeRepositoryInterface $types,
    ) {}

    /**
     * Flat rows for the admin table.
     *
     * WHY: The shape is built here, not in the controller, so the page
     * never receives the internal id.
     *
     * @return list<array{slug: string, name_ar: string, name_en: string, is_active: bool, profiles_count: int}>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->types->listForAdmin() as $type) {
            $rows[] = [
                'slug' => $type->slug,
                'name_ar' => $type->name_ar,
                'name_en' => $type->name_en,
                'is_active' => $type->is_active,
                'profiles_count' => (int) $type->profiles_count,
            ];
        }

        return $rows;
    }
}
