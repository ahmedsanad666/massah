<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Business\Actions\FindOrCreateModelAction;
use Modules\Listings\Business\DTOs\UpdateListingData;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class UpdateListingAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly FindOrCreateModelAction $findOrCreateModel,
    ) {}

    public function execute(EquipmentListing $listing, UpdateListingData $data): EquipmentListing
    {
        // WHY: The row update and the accessory sync commit together, so a failure never leaves half an edit.
        return DB::transaction(function () use ($listing, $data): EquipmentListing {
            // WHY: slug and owner are not in this list. The slug is part of the public URL
            // and must not move, and a listing never changes owner.
            $updated = $this->listings->update($listing, [
                'direction' => $data->direction,
                'deal_type' => $data->dealType,
                'category_id' => $data->categoryId,
                'brand_id' => $data->brandId,
                ...$this->modelFields($data),
                'serial_number' => $data->serialNumber,
                'title' => $data->title,
                'description' => $data->description,
                'seo_description' => $data->seoDescription,
                'condition' => $data->condition,
                'manufacture_year' => $data->manufactureYear,
                'has_calibration_certificate' => $data->hasCalibrationCertificate,
                'has_warranty' => $data->hasWarranty,
                'governorate_id' => $data->governorateId,
                'whatsapp_number' => $data->whatsappNumber,
                // WHY: Feeds the sitemap lastmod. A status change (moderation) does not touch it.
                'content_updated_at' => now(),
            ]);

            $this->listings->syncAccessories($updated, $data->accessories);

            return $updated;
        });
    }

    /**
     * Typed model text becomes a catalog model under the listing's brand, so the next listing can pick it.
     *
     * @return array{model_id: ?int, model_other: ?string}
     */
    private function modelFields(UpdateListingData $data): array
    {
        // WHY: A model belongs to a brand, so text without a brand stays as free text.
        if ($data->brandId === null || $data->modelId !== null || $data->modelOther === null) {
            return ['model_id' => $data->modelId, 'model_other' => $data->modelOther];
        }

        $model = $this->findOrCreateModel->execute($data->brandId, $data->categoryId, $data->modelOther);

        return ['model_id' => $model->id, 'model_other' => null];
    }
}
