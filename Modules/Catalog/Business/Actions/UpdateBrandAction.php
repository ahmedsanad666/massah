<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\DTOs\UpdateBrandData;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;

final class UpdateBrandAction
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    public function execute(EquipmentBrand $brand, UpdateBrandData $data): EquipmentBrand
    {
        // WHY: The slug is the public URL key. Renaming the brand must not move it.
        return $this->brands->update($brand, [
            'name' => $data->name,
            'is_active' => $data->isActive,
        ]);
    }
}
