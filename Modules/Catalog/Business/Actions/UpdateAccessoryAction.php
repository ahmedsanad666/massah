<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\DTOs\UpdateAccessoryData;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;

final class UpdateAccessoryAction
{
    public function __construct(
        private readonly AccessoryRepositoryInterface $accessories,
    ) {}

    public function execute(Accessory $accessory, UpdateAccessoryData $data): Accessory
    {
        // WHY: The slug is the public URL key. Renaming the accessory must not move it.
        return $this->accessories->update($accessory, [
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'sort_order' => $data->sortOrder,
            'is_active' => $data->isActive,
        ]);
    }
}
