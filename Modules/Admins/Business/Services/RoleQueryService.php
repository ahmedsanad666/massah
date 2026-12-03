<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Services;

use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class RoleQueryService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly PermissionCatalog $catalog,
    ) {}

    /**
     * @return list<array{name: string, is_locked: bool, admins_count: int, permissions: list<string>}>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->roles->listForAdmin() as $role) {
            $rows[] = $this->row($role);
        }

        return $rows;
    }

    /**
     * Names for the admin form's role checkboxes.
     *
     * @return list<array{name: string, is_locked: bool}>
     */
    public function options(): array
    {
        $rows = [];

        foreach ($this->roles->listForAdmin() as $role) {
            $rows[] = [
                'name' => $role->name,
                'is_locked' => $role->name === Admin::SUPER_ADMIN_ROLE,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{key: string, label: string, permissions: list<array{name: string, label: string}>}>
     */
    public function permissionGroups(): array
    {
        return $this->catalog->groups();
    }

    /**
     * @return array{name: string, is_locked: bool, admins_count: int, permissions: list<string>}
     */
    private function row(Role $role): array
    {
        return [
            'name' => $role->name,
            'is_locked' => $role->name === Admin::SUPER_ADMIN_ROLE,
            'admins_count' => (int) ($role->users_count ?? 0),
            'permissions' => array_values($role->permissions->map(fn (Permission $permission): string => $permission->name)->all()),
        ];
    }
}
