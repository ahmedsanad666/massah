<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Modules\Listings\Business\DTOs\UpdateListingData;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class UpdateListingAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
    ) {}

    public function execute(EquipmentListing $listing, UpdateListingData $data): EquipmentListing
    {
        // WHY: slug and owner are not in this list. The slug is part of the public URL
        // and must not move, and a listing never changes owner.
        return $this->listings->update($listing, [
            'direction' => $data->direction,
            'deal_type' => $data->dealType,
            'category_id' => $data->categoryId,
            'brand_id' => $data->brandId,
            'model_name' => $data->modelName,
            'title' => $data->title,
            'description' => $data->description,
            'seo_description' => $data->seoDescription,
            'condition' => $data->condition,
            'manufacture_year' => $data->manufactureYear,
            'governorate_id' => $data->governorateId,
            'whatsapp_number' => $data->whatsappNumber,
            // WHY: Feeds the sitemap lastmod. A status change (moderation) does not touch it.
            'content_updated_at' => now(),
        ]);
    }
}
