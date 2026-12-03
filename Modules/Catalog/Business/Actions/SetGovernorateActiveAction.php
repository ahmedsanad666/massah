<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;

final class SetGovernorateActiveAction
{
    public function __construct(
        private readonly GovernorateRepositoryInterface $governorates,
    ) {}

    public function execute(Governorate $governorate): Governorate
    {
        return $this->governorates->update($governorate, [
            'is_active' => ! $governorate->is_active,
        ]);
    }
}
