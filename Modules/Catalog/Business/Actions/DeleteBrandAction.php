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

        // WHY: equipment_models.brand_id cascades on delete, so removing the brand
        // would silently wipe its models. We refuse and ask the admin to remove them first.
        if ($brand->models()->exists()) {
            throw new BrandRuleException(
                'brand',
                'لا يمكن حذف ماركة لها موديلات. احذف الموديلات أولاً أو عطّل الماركة.',
            );
        }

        $this->brands->delete($brand);
    }
}
