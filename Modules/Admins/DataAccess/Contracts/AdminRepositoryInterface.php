<?php

declare(strict_types=1);

namespace Modules\Admins\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Admins\Data\Models\Admin;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Admin>
 */
interface AdminRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?Admin;

    /**
     * @return Collection<int, Admin>
     */
    public function listOrdered(): Collection;

    /**
     * Every admin with roles eager-loaded, for the admin table.
     *
     * @return Collection<int, Admin>
     */
    public function listForAdmin(): Collection;

    /**
     * Active admins who currently hold the Super Admin role.
     */
    public function countActiveSuperAdmins(): int;

    /**
     * @param  list<string>  $roleNames
     */
    public function syncRoles(Admin $admin, array $roleNames): void;
}
