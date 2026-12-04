<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Accounts\Business\DTOs\AccountFiltersData;
use Modules\Accounts\Data\Enums\AccountType;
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
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function paginateForAdmin(AccountFiltersData $filters, int $perPage = 15): LengthAwarePaginator
    {
        // WHY: Eager-load what the table shows, so a page of rows costs a fixed number of queries.
        $query = Account::query()
            ->with([
                'individualProfile.governorate',
                'organizationProfile.governorate',
            ])
            ->withCount('listings')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filters->search !== null) {
            // WHY: Escape % and _ so the term is matched literally.
            $like = '%'.addcslashes($filters->search, '%_\\').'%';

            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('email', 'like', $like)
                    ->orWhereHas('individualProfile', fn (Builder $profile) => $profile->where('full_name', 'like', $like))
                    ->orWhereHas('organizationProfile', fn (Builder $profile) => $profile->where('name', 'like', $like));
            });
        }

        if ($filters->accountType !== null) {
            $query->where('account_type', $filters->accountType);
        }

        if ($filters->verified === true) {
            $query->whereNotNull('verified_at');
        } elseif ($filters->verified === false) {
            $query->whereNull('verified_at');
        }

        if ($filters->active !== null) {
            $query->where('is_active', $filters->active);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function getVerifiedOrganizations(int $limit = 8): Collection
    {
        return $this->verifiedOrganizations()
            ->with([
                'organizationProfile.organizationType',
                'organizationProfile.governorate',
                'organizationProfile.media',
            ])
            ->orderByDesc('verified_at')
            ->limit($limit)
            ->get();
    }

    public function countVerifiedOrganizations(): int
    {
        return $this->verifiedOrganizations()->count();
    }

    /**
     * @return Builder<Account>
     */
    private function verifiedOrganizations(): Builder
    {
        return Account::query()
            ->where('account_type', AccountType::Organization)
            ->whereNotNull('verified_at')
            ->where('is_active', true);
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
