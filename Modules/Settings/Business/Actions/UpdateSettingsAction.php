<?php

declare(strict_types=1);

namespace Modules\Settings\Business\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Settings\Business\DTOs\UpdateSettingsData;
use Modules\Settings\Business\Services\SettingsQueryService;
use Modules\Settings\DataAccess\Contracts\SettingsRepositoryInterface;

final class UpdateSettingsAction
{
    public function __construct(
        private readonly SettingsRepositoryInterface $settings,
        private readonly SettingsQueryService $query,
    ) {}

    public function execute(UpdateSettingsData $data): void
    {
        // WHY: One transaction, so a failed upload cannot leave half the text values saved.
        DB::transaction(function () use ($data): void {
            $this->settings->updateValues($data->values);

            foreach ($data->removeMedia as $key) {
                $this->settings->findByKey($key)?->clearMediaCollection($key);
            }

            foreach ($data->files as $key => $file) {
                // singleFile() on the collection replaces the previous file by itself.
                $this->settings->findByKey($key)?->addMedia($file)->toMediaCollection($key);
            }
        });

        // WHY: Cache is dropped here, not in the repository, because a repository only stores data.
        $this->query->flushCache();
    }
}
