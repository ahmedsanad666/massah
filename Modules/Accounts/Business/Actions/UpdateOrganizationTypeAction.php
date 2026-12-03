<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Business\DTOs\UpdateOrganizationTypeData;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;

final class UpdateOrganizationTypeAction
{
    public function __construct(
        private readonly OrganizationTypeRepositoryInterface $types,
    ) {}

    public function execute(OrganizationType $type, UpdateOrganizationTypeData $data): OrganizationType
    {
        // WHY: The slug is the URL key and the seeder's identity. Renaming must not move it.
        return $this->types->update($type, [
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'is_active' => $data->isActive,
        ]);
    }
}
