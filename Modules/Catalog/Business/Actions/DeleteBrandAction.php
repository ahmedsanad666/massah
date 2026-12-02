<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\Exceptions\BrandRuleException;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;

final class DeleteBrandAction
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    public function execute(EquipmentBrand $brand): void
    {
        // WHY: listings.brand_id is nullOnDelete, so the database would silently
        // strip the brand from live listings. We refuse and point to deactivate.
        if ($brand->listings()->exists()) {
            throw new BrandRuleException(
                'brand',
                'لا يمكن حذف ماركة مرتبطة بإعلانات. يمكنك تعطيلها بدلاً من ذلك.',
            );
        }

        $this->brands->delete($brand);
    }
}
