<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Model;
use Modules\Accounts\Data\Models\OrganizationProfile;
use Modules\Accounts\DataAccess\Contracts\OrganizationProfileRepositoryInterface;

final class EloquentOrganizationProfileRepository implements OrganizationProfileRepositoryInterface
{
    public function findById(int $id): ?OrganizationProfile
    {
        return OrganizationProfile::query()->whereKey($id)->first();
    }

    public function existsBySlug(string $slug): bool
    {
        return OrganizationProfile::query()->where('slug', $slug)->exists();
    }

    public function create(array $attributes): OrganizationProfile
    {
        return OrganizationProfile::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): OrganizationProfile
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
