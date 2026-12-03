<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Business\DTOs\CreateAdminData;
use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;

final class CreateAdminAction
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
    ) {}

    public function execute(CreateAdminData $data, Admin $actor): Admin
    {
        $this->guardSuperAdminAssignment($data->roles, $actor, hadRole: false);

        $admin = $this->admins->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
            'is_active' => $data->isActive,
        ]);

        $this->admins->syncRoles($admin, $data->roles);

        return $admin;
    }

    /**
     * @param  list<string>  $roles
     */
    private function guardSuperAdminAssignment(array $roles, Admin $actor, bool $hadRole): void
    {
        $willHaveRole = in_array(Admin::SUPER_ADMIN_ROLE, $roles, true);

        // WHY: Gate::before lets this role pass every check, so handing it out is not a normal edit.
        if ($hadRole !== $willHaveRole && ! $actor->hasRole(Admin::SUPER_ADMIN_ROLE)) {
            throw new AdminRuleException(
                'roles',
                'لا يمكنك منح دور المشرف الأعلى أو سحبه.',
            );
        }
    }
}
