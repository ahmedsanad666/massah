<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\Exceptions\ModelRuleException;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

final class DeleteModelAction
{
    public function __construct(
        private readonly ModelRepositoryInterface $models,
    ) {}

    public function execute(EquipmentModel $model): void
    {
        // WHY: listings.model_id is nullOnDelete, so the database would silently
        // strip the model from live listings. We refuse and point to deactivate.
        if ($model->listings()->exists()) {
            throw new ModelRuleException(
                'model',
                'لا يمكن حذف موديل مرتبط بإعلانات. يمكنك تعطيله بدلاً من ذلك.',
            );
        }

        $this->models->delete($model);
    }
}
