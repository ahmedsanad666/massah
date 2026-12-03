<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Business\DTOs\SaveRoleData;
use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

final class UpdateRoleAction
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    public function execute(Role $role, SaveRoleData $data): Role
    {
        // WHY: Gate::before keys off this name. Renaming it, or editing its list, would pretend the bypass is configurable.
        if ($role->name === Admin::SUPER_ADMIN_ROLE) {
            throw new AdminRuleException('role', 'لا يمكن تعديل دور المشرف الأعلى.');
        }

        if ($data->name === Admin::SUPER_ADMIN_ROLE) {
            throw new AdminRuleException('name', 'لا يمكن إنشاء دور بهذا الاسم.');
        }

        $role = $this->roles->update($role, [
            'name' => $data->name,
        ]);

        $this->roles->syncPermissions($role, $data->permissions);

        return $role;
    }
}
