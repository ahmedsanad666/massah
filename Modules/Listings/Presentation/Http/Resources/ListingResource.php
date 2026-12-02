<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Listings\Data\Models\EquipmentListing;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin EquipmentListing
 */
final class ListingResource extends JsonResource
{
    /**
     * WHY: A Resource fixes the response shape in one place. It exposes public_id
     * and never the internal id of the listing or its owner account.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Uses the eager-loaded media relation when present, so a table of rows costs no extra queries.
        $photos = $this->getMedia(EquipmentListing::PHOTOS);

        return [
            'public_id' => $this->public_id,
            'slug' => $this->slug,
            'title' => $this->title,
            'model_name' => $this->model_name,
            'description' => $this->description,
            'seo_description' => $this->seo_description,
            'direction' => $this->direction->value,
            'deal_type' => $this->deal_type->value,
            'condition' => $this->condition?->value,
            'manufacture_year' => $this->manufacture_year,
            'whatsapp_number' => $this->whatsapp_number,
            'status' => $this->status->value,
            'moderation_note' => $this->moderation_note,
            // Lookup ids (categories, brands, governorates) feed the form selects. They are not user data.
            'category_id' => $this->category_id,
            'category_name' => $this->category->name_ar,
            'brand_id' => $this->brand_id,
            'brand_name' => $this->brand?->name,
            'governorate_id' => $this->governorate_id,
            'governorate_name' => $this->governorate->name_ar,
            'account' => [
                'public_id' => $this->account->public_id,
                'display_name' => $this->account->displayName(),
                'email' => $this->account->email,
            ],
            // WHY: Photos are identified by the media uuid. The internal media id stays hidden.
            'cover_thumb_url' => $photos->first()?->getUrl('thumb'),
            'photos' => $photos->values()->map(fn (Media $photo, int $index): array => [
                'uuid' => $photo->uuid,
                'name' => $photo->name,
                'size' => $photo->size,
                'url' => $photo->getUrl('medium'),
                'thumb_url' => $photo->getUrl('thumb'),
                'position' => $index + 1,
            ])->all(),
            'published_at' => $this->published_at?->toIso8601String(),
            'content_updated_at' => $this->content_updated_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
