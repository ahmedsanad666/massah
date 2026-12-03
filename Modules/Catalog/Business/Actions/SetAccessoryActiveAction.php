<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;

final class SetAccessoryActiveAction
{
    public function __construct(
        private readonly AccessoryRepositoryInterface $accessories,
    ) {}

    public function execute(Accessory $accessory): Accessory
    {
        return $this->accessories->update($accessory, [
            'is_active' => ! $accessory->is_active,
        ]);
    }
}
