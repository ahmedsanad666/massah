<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Model;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

final class EloquentAccountRepository implements AccountRepositoryInterface
{
    public function findById(int $id): ?Account
    {
        return Account::query()->whereKey($id)->first();
    }

    public function findByPublicId(string $publicId): ?Account
    {
        return Account::query()->where('public_id', $publicId)->first();
    }

    public function findByEmail(string $email): ?Account
    {
        return Account::query()->where('email', $email)->first();
    }

    public function create(array $attributes): Account
    {
        return Account::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Account
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
