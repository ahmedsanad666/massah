<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;

final class DeleteAdminAction
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
    ) {}

    public function execute(Admin $admin, Admin $actor): void
    {
        if ($actor->is($admin)) {
            throw new AdminRuleException('admin', 'لا يمكنك حذف حسابك.');
        }

        if ($admin->hasRole(Admin::SUPER_ADMIN_ROLE) && ! $actor->hasRole(Admin::SUPER_ADMIN_ROLE)) {
            throw new AdminRuleException(
                'admin',
                'لا يمكن حذف حساب المشرف الأعلى إلا بواسطة مشرف أعلى.',
            );
        }

        if (
            $admin->is_active
            && $admin->hasRole(Admin::SUPER_ADMIN_ROLE)
            && $this->admins->countActiveSuperAdmins() <= 1
        ) {
            throw new AdminRuleException(
                'admin',
                'يجب أن يبقى مشرف أعلى واحد مفعّل على الأقل.',
            );
        }

        $this->admins->delete($admin);
    }
}
