<?php

declare(strict_types=1);

namespace Modules\Admins\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Admins\DataAccess\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

final class EloquentRoleRepository implements RoleRepositoryInterface
{
    public function findById(int $id): ?Role
    {
        $role = Role::query()->whereKey($id)->where('guard_name', 'admin')->first();

        return $role instanceof Role ? $role : null;
    }

    public function findByName(string $name): ?Role
    {
        $role = Role::query()->where('name', $name)->where('guard_name', 'admin')->first();

        return $role instanceof Role ? $role : null;
    }

    public function listForAdmin(): Collection
    {
        return Role::query()
            ->where('guard_name', 'admin')
            ->with('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }

    public function create(array $attributes): Role
    {
        $attributes['guard_name'] = 'admin';

        return Role::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Role
    {
        /** @var Role $model */
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }

    public function syncPermissions(Role $role, array $permissionNames): void
    {
        $role->syncPermissions($permissionNames);
    }

    public function adminsCount(Role $role): int
    {
        return $role->users()->count();
    }
}
