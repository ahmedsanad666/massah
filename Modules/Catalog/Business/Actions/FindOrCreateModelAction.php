<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Business\DTOs\CreateModelData;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

// WHY: Called by the Listings module when an admin types a model that is not in the catalog.
// Listings never writes to equipment_models itself; it goes through this Action.
final class FindOrCreateModelAction
{
    public function __construct(
        private readonly ModelRepositoryInterface $models,
        private readonly CreateModelAction $createModel,
    ) {}

    public function execute(int $brandId, int $categoryId, string $name): EquipmentModel
    {
        // WHY: Collapse runs of spaces, so the stored name and the lookup agree on the same text.
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        $existing = $this->models->findByBrandAndName($brandId, $name);

        if ($existing !== null) {
            return $existing;
        }

        try {
            // WHY: A nested transaction is a savepoint. If another request inserts the same name between
            // our find and our insert, the unique index rejects ours and only this step rolls back.
            return DB::transaction(fn (): EquipmentModel => $this->createModel->execute(new CreateModelData(
                brandId: $brandId,
                categoryId: $categoryId,
                name: $name,
                // WHY: The admin form is admin-only, so the model is usable at once.
                // A public form later should create it inactive for review.
                isActive: true,
            )));
        } catch (QueryException $exception) {
            $raced = $this->models->findByBrandAndName($brandId, $name);

            if ($raced === null) {
                throw $exception;
            }

            return $raced;
        }
    }
}
