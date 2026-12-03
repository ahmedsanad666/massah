<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\Exceptions\AccessoryRuleException;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;

final class DeleteAccessoryAction
{
    public function __construct(
        private readonly AccessoryRepositoryInterface $accessories,
    ) {}

    public function execute(Accessory $accessory): void
    {
        // WHY: The pivot cascades on delete, so the accessory would silently vanish from live listings.
        if ($accessory->listings()->exists()) {
            throw new AccessoryRuleException(
                'accessory',
                'لا يمكن حذف ملحق مرتبط بإعلانات. يمكنك تعطيله بدلاً من ذلك.',
            );
        }

        $this->accessories->delete($accessory);
    }
}
