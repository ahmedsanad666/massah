<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;

final class SetBrandActiveAction
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    public function execute(EquipmentBrand $brand): EquipmentBrand
    {
        return $this->brands->update($brand, [
            'is_active' => ! $brand->is_active,
        ]);
    }
}
