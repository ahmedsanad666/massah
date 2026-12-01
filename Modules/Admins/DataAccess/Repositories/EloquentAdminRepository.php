<?php

declare(strict_types=1);

namespace Modules\Admins\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;

final class EloquentAdminRepository implements AdminRepositoryInterface
{
    public function findById(int $id): ?Admin
    {
        return Admin::query()->whereKey($id)->first();
    }

    public function findByEmail(string $email): ?Admin
    {
        return Admin::query()->where('email', $email)->first();
    }

    public function listOrdered(): Collection
    {
        return Admin::query()->ordered()->get();
    }

    public function create(array $attributes): Admin
    {
        return Admin::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Admin
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
