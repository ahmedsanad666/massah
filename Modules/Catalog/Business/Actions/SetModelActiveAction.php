<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

final class SetModelActiveAction
{
    public function __construct(
        private readonly ModelRepositoryInterface $models,
    ) {}

    public function execute(EquipmentModel $model): EquipmentModel
    {
        return $this->models->update($model, [
            'is_active' => ! $model->is_active,
        ]);
    }
}
