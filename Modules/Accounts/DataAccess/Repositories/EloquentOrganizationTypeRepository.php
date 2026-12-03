<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;

final class EloquentOrganizationTypeRepository implements OrganizationTypeRepositoryInterface
{
    public function findById(int $id): ?OrganizationType
    {
        return OrganizationType::query()->whereKey($id)->first();
    }

    public function findBySlug(string $slug): ?OrganizationType
    {
        return OrganizationType::query()->where('slug', $slug)->first();
    }

    public function listOrdered(): Collection
    {
        return OrganizationType::query()->ordered()->get();
    }

    public function listActive(): Collection
    {
        return OrganizationType::query()->active()->ordered()->get();
    }

    public function listForAdmin(): Collection
    {
        return OrganizationType::query()->withCount('profiles')->ordered()->get();
    }

    public function create(array $attributes): OrganizationType
    {
        return OrganizationType::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): OrganizationType
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
