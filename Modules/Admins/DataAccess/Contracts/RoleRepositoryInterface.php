<?php

declare(strict_types=1);

namespace Modules\Admins\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Contracts\RepositoryInterface;
use Spatie\Permission\Models\Role;

/**
 * @extends RepositoryInterface<Role>
 */
interface RoleRepositoryInterface extends RepositoryInterface
{
    public function findByName(string $name): ?Role;

    /**
     * Admin-guard roles with permissions and an admins_count column.
     *
     * @return Collection<int, Role>
     */
    public function listForAdmin(): Collection;

    /**
     * @param  list<string>  $permissionNames
     */
    public function syncPermissions(Role $role, array $permissionNames): void;

    public function adminsCount(Role $role): int;
}
