<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;

final class SetOrganizationTypeActiveAction
{
    public function __construct(
        private readonly OrganizationTypeRepositoryInterface $types,
    ) {}

    public function execute(OrganizationType $type): OrganizationType
    {
        return $this->types->update($type, [
            'is_active' => ! $type->is_active,
        ]);
    }
}
