<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Business\DTOs\UpdateAdminData;
use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;

final class UpdateAdminAction
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
    ) {}

    public function execute(Admin $admin, UpdateAdminData $data, Admin $actor): Admin
    {
        $hadRole = $admin->hasRole(Admin::SUPER_ADMIN_ROLE);
        $willHaveRole = in_array(Admin::SUPER_ADMIN_ROLE, $data->roles, true);

        // WHY: Any edit counts, not just a role change. Setting a Super Admin's email or
        // password would let a limited admin sign in as them.
        if (($hadRole || $willHaveRole) && ! $actor->hasRole(Admin::SUPER_ADMIN_ROLE)) {
            throw new AdminRuleException(
                'roles',
                $hadRole
                    ? 'لا يمكن تعديل حساب المشرف الأعلى إلا بواسطة مشرف أعلى.'
                    : 'لا يمكنك منح دور المشرف الأعلى.',
            );
        }

        $staysActiveSuper = $data->isActive && $willHaveRole;
        $isActiveSuper = $admin->is_active && $hadRole;

        // WHY: Gate::before is the only thing that cannot be locked out. One active holder must remain.
        if ($isActiveSuper && ! $staysActiveSuper && $this->admins->countActiveSuperAdmins() <= 1) {
            throw new AdminRuleException(
                'roles',
                'يجب أن يبقى مشرف أعلى واحد مفعّل على الأقل.',
            );
        }

        $attributes = [
            'name' => $data->name,
            'email' => $data->email,
            'is_active' => $data->isActive,
        ];

        // WHY: An empty password means "keep the current one". Filling it would rehash a blank.
        if ($data->password !== null) {
            $attributes['password'] = $data->password;
        }

        $admin = $this->admins->update($admin, $attributes);
        $this->admins->syncRoles($admin, $data->roles);

        return $admin;
    }
}
