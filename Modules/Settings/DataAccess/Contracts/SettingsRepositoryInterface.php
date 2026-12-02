<?php

declare(strict_types=1);

namespace Modules\Settings\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Contracts\RepositoryInterface;
use Modules\Settings\Data\Enums\SettingGroup;
use Modules\Settings\Data\Models\SiteSetting;

/**
 * @extends RepositoryInterface<SiteSetting>
 */
interface SettingsRepositoryInterface extends RepositoryInterface
{
    public function findByKey(string $key): ?SiteSetting;

    /**
     * @return Collection<int, SiteSetting>
     */
    public function listByGroup(SettingGroup $group): Collection;

    /**
     * Every row, indexed by its key.
     *
     * @return Collection<string, SiteSetting>
     */
    public function allKeyed(): Collection;

    /**
     * Write many text values at once. Keys that have no row are ignored.
     *
     * @param  array<string, string|null>  $values  key => value
     */
    public function updateValues(array $values): void;
}
