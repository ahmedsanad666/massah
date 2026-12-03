<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Business\Exceptions\OrganizationTypeRuleException;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;

final class DeleteOrganizationTypeAction
{
    public function __construct(
        private readonly OrganizationTypeRepositoryInterface $types,
    ) {}

    public function execute(OrganizationType $type): void
    {
        // WHY: organization_profiles.organization_type_id is restrictOnDelete, so the
        // database would throw. We refuse and point the admin to deactivate instead.
        if ($type->profiles()->exists()) {
            throw new OrganizationTypeRuleException(
                'organization_type',
                'لا يمكن حذف نوع مرتبط بحسابات. يمكنك تعطيله بدلاً من ذلك.',
            );
        }

        $this->types->delete($type);
    }
}
