<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

    public function searchActive(string $term, int $limit = 20): Collection
    {
        // WHY: Escape % and _ so the term is matched literally.
        $like = '%'.addcslashes(trim($term), '%_\\').'%';

        return Account::query()
            ->with(['individualProfile', 'organizationProfile'])
            ->where('is_active', true)
            ->where(function (Builder $query) use ($like): void {
                $query->where('email', 'like', $like)
                    ->orWhereHas('individualProfile', fn (Builder $profile) => $profile->where('full_name', 'like', $like))
                    ->orWhereHas('organizationProfile', fn (Builder $profile) => $profile->where('name', 'like', $like));
            })
            ->orderBy('email')
            ->limit($limit)
            ->get();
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
