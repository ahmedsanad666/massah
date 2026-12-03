<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

final class DeleteRoleAction
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    public function execute(Role $role): void
    {
        if ($role->name === Admin::SUPER_ADMIN_ROLE) {
            throw new AdminRuleException('role', 'لا يمكن حذف دور المشرف الأعلى.');
        }

        // WHY: Deleting the role would silently unassign it. The admin must take it off people first.
        if ($this->roles->adminsCount($role) > 0) {
            throw new AdminRuleException(
                'role',
                'لا يمكن حذف دور مرتبط بمشرفين. أزل الدور منهم أولاً.',
            );
        }

        $this->roles->delete($role);
    }
}
