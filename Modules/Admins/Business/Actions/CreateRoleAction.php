<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Business\DTOs\SaveRoleData;
use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

final class CreateRoleAction
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    public function execute(SaveRoleData $data): Role
    {
        if ($data->name === Admin::SUPER_ADMIN_ROLE) {
            throw new AdminRuleException('name', 'لا يمكن إنشاء دور بهذا الاسم.');
        }

        $role = $this->roles->create([
            'name' => $data->name,
            'guard_name' => 'admin',
        ]);

        $this->roles->syncPermissions($role, $data->permissions);

        return $role;
    }
}
