<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Modules\Catalog\Business\DTOs\UpdateModelData;
use Modules\Catalog\Business\Exceptions\ModelRuleException;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

final class UpdateModelAction
{
    public function __construct(
        private readonly ModelRepositoryInterface $models,
    ) {}

    public function execute(EquipmentModel $model, UpdateModelData $data): EquipmentModel
    {
        // WHY: Live listings pair this model with its brand. Moving the model to another brand
        // would leave those listings inconsistent, so it is refused while listings use it.
        if ($model->brand_id !== $data->brandId && $model->listings()->exists()) {
            throw new ModelRuleException(
                'brand_id',
                'لا يمكن تغيير ماركة موديل مرتبط بإعلانات.',
            );
        }

        // WHY: The slug is the public URL key. Renaming the model must not move it.
        return $this->models->update($model, [
            'brand_id' => $data->brandId,
            'category_id' => $data->categoryId,
            'name' => $data->name,
            'is_active' => $data->isActive,
        ]);
    }
}
