<?php

declare(strict_types=1);

namespace Modules\Settings\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Settings\Data\Enums\SettingGroup;
use Modules\Settings\Data\Models\SiteSetting;
use Modules\Settings\DataAccess\Contracts\SettingsRepositoryInterface;

final class EloquentSettingsRepository implements SettingsRepositoryInterface
{
    public function findById(int $id): ?SiteSetting
    {
        return SiteSetting::query()->whereKey($id)->first();
    }

    public function findByKey(string $key): ?SiteSetting
    {
        return SiteSetting::query()->where('key', $key)->first();
    }

    public function listByGroup(SettingGroup $group): Collection
    {
        return SiteSetting::query()
            ->where('group', $group)
            ->orderBy('key')
            ->get();
    }

    public function allKeyed(): Collection
    {
        return SiteSetting::query()->get()->keyBy('key');
    }

    public function updateValues(array $values): void
    {
        foreach ($values as $key => $value) {
            // WHY: One UPDATE per key keeps `updated_at` correct and uses bindings, never raw SQL.
            SiteSetting::query()->where('key', $key)->update(['value' => $value]);
        }
    }

    public function create(array $attributes): SiteSetting
    {
        return SiteSetting::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): SiteSetting
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
