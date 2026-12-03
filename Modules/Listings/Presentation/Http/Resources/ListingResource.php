<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Core\Enums\Permission;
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
            // WHY: One display name for the table. A catalog model wins over the free-text "other".
            'model_name' => $this->model->name ?? $this->model_other,
            'model_id' => $this->model_id,
            'model_other' => $this->model_other,
            'has_calibration_certificate' => $this->has_calibration_certificate,
            'has_warranty' => $this->has_warranty,
            // WARNING: serial_number must never reach a public response. It is emitted only for admins
            // who can view listings, so reusing this resource on a public page cannot leak it.
            'serial_number' => $this->when(
                $request->user('admin')?->can(Permission::ListingsView->value) ?? false,
                fn (): ?string => $this->serial_number,
            ),
            // whenLoaded keeps the table query-free: only the edit page loads accessories.
            'accessories' => $this->whenLoaded('accessories', fn (): array => $this->accessories
                ->map(fn (Accessory $accessory): array => [
                    'id' => $accessory->id,
                    'name_ar' => $accessory->name_ar,
                    'name_en' => $accessory->name_en,
                    'quantity' => $accessory->pivot->quantity,
                ])
                ->values()
                ->all()),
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
