<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Services;

use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Spatie\Permission\Models\Role;

final class AdminQueryService
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
    ) {}

    /**
     * Flat rows for the staff table.
     *
     * WHY: The shape is built here so the page never receives the internal id or the password.
     *
     * @return list<array{public_id: string, name: string, email: string, is_active: bool, roles: list<string>, last_login_at: string|null, created_at: string|null}>
     */
    public function listForAdmin(): array
    {
        $rows = [];

        foreach ($this->admins->listForAdmin() as $admin) {
            $rows[] = [
                'public_id' => $admin->public_id,
                'name' => $admin->name,
                'email' => $admin->email,
                'is_active' => $admin->is_active,
                'roles' => array_values($admin->roles->map(fn (Role $role): string => $role->name)->all()),
                'last_login_at' => $admin->last_login_at?->toIso8601String(),
                'created_at' => $admin->created_at?->toIso8601String(),
            ];
        }

        return $rows;
    }
}
