<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\DTOs\UpdateGovernorateData;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;

final class UpdateGovernorateAction
{
    public function __construct(
        private readonly GovernorateRepositoryInterface $governorates,
    ) {}

    public function execute(Governorate $governorate, UpdateGovernorateData $data): Governorate
    {
        // WHY: The slug is the seeder key. Renaming the governorate must not move it,
        // or the next seed would create a second row.
        return $this->governorates->update($governorate, [
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'is_active' => $data->isActive,
        ]);
    }
}
