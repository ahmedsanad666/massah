<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Catalog\Business\Actions\FindOrCreateModelAction;
use Modules\Listings\Business\DTOs\AddListingPhotosData;
use Modules\Listings\Business\DTOs\CreateListingData;
use Modules\Listings\Business\Events\ListingPublished;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

final class CreateListingAction
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly AccountRepositoryInterface $accounts,
        private readonly AddListingPhotosAction $addPhotos,
        private readonly FindOrCreateModelAction $findOrCreateModel,
    ) {}

    public function execute(CreateListingData $data): EquipmentListing
    {
        // WHY: A cross-module READ through the Accounts repository interface. Listings never writes to accounts.
        $account = $this->accounts->findByPublicId($data->accountPublicId);

        if ($account === null || ! $account->is_active) {
            throw new ListingRuleException('account_public_id', 'الحساب غير موجود أو غير مفعّل.');
        }

        $now = now();
        $isActive = $data->status === ListingStatus::Active;

        // WHY: The transaction keeps the slug check, the insert and the photos together,
        // so a rejected photo never leaves a listing without its pictures.
        $listing = DB::transaction(function () use ($account, $data, $now, $isActive): EquipmentListing {
            $listing = $this->listings->create([
                'slug' => $this->uniqueSlug($data->title),
                'account_id' => $account->id,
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
                'status' => $data->status,
                // WHY: published_at is the first time the listing went live. Hidden/closed has none yet.
                'published_at' => $isActive ? $now : null,
                'content_updated_at' => $now,
            ]);

            $this->listings->syncAccessories($listing, $data->accessories);

            $this->addPhotos->execute($listing, new AddListingPhotosData($data->photos));

            return $listing;
        });

        // WHY: Dispatched after the transaction, so listeners never see a row that could still roll back.
        if ($isActive) {
            ListingPublished::dispatch($listing);
        }

        return $listing;
    }

    /**
     * Typed model text becomes a catalog model under the listing's brand, so the next listing can pick it.
     * WHY: Runs inside the listing transaction, so a rolled-back listing never leaves a model behind.
     *
     * @return array{model_id: ?int, model_other: ?string}
     */
    private function modelFields(CreateListingData $data): array
    {
        // WHY: A model belongs to a brand, so text without a brand stays as free text.
        if ($data->brandId === null || $data->modelId !== null || $data->modelOther === null) {
            return ['model_id' => $data->modelId, 'model_other' => $data->modelOther];
        }

        $model = $this->findOrCreateModel->execute($data->brandId, $data->categoryId, $data->modelOther);

        return ['model_id' => $model->id, 'model_other' => null];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 150, '');

        // WHY: An Arabic-only title can slug to an empty string, so fall back to a unique token.
        if ($base === '') {
            $base = 'listing-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->listings->slugExists($slug)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
