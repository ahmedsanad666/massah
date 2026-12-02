<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Model;
use Modules\Accounts\Data\Models\IndividualProfile;
use Modules\Accounts\DataAccess\Contracts\IndividualProfileRepositoryInterface;

final class EloquentIndividualProfileRepository implements IndividualProfileRepositoryInterface
{
    public function findById(int $id): ?IndividualProfile
    {
        return IndividualProfile::query()->whereKey($id)->first();
    }

    public function create(array $attributes): IndividualProfile
    {
        return IndividualProfile::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): IndividualProfile
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
