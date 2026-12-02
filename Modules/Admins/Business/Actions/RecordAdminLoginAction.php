<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Actions;

use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;

final class RecordAdminLoginAction
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
    ) {}

    /**
     * WHY: Admins owns the admins table. Auth calls this Action instead of
     * writing to another module's table directly.
     */
    public function execute(Admin $admin): Admin
    {
        return $this->admins->update($admin, [
            'last_login_at' => now(),
        ]);
    }
}
