<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Services;

use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

// WHY: The homepage reads several modules. One service maps them to public
// arrays so the controller stays a single call and internal ids never leave the server.
final class HomePageQueryService
{
    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly CategoryRepositoryInterface $categories,
        private readonly GovernorateRepositoryInterface $governorates,
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function latestListings(): array
    {
        return array_values($this->listings->getLatestActive(6)
            ->map(fn (EquipmentListing $listing): array => $this->listingSummary($listing))
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function categories(): array
    {
        return array_values($this->categories->getParentCategoriesWithCount()
            ->map(fn (EquipmentCategory $category): array => [
                'name_ar' => $category->name_ar,
                'name_en' => $category->name_en,
                'slug' => $category->slug,
                'icon' => $category->icon->value,
                'listings_count' => (int) $category->listings_count,
            ])
            ->all());
    }

    /**
     * @return list<array{name_ar: string, name_en: string, slug: string}>
     */
    public function governorates(): array
    {
        return array_values($this->governorates->listActive()
            ->map(fn (Governorate $governorate): array => [
                'name_ar' => $governorate->name_ar,
                'name_en' => $governorate->name_en,
                'slug' => $governorate->slug,
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function verifiedOrganizations(): array
    {
        return array_values($this->accounts->getVerifiedOrganizations(8)
            ->map(function (Account $account): ?array {
                $profile = $account->organizationProfile;

                if ($profile === null) {
                    return null;
                }

                $logo = $profile->getFirstMediaUrl('logo', 'thumb');

                if ($logo === '') {
                    $logo = $profile->getFirstMediaUrl('logo');
                }

                return [
                    'public_id' => $account->public_id,
                    'name' => $profile->name,
                    'slug' => $profile->slug,
                    'about' => $profile->about,
                    'code' => strtoupper(substr($profile->slug, 0, 3)),
                    'type_name' => $profile->organizationType->name_ar,
                    'governorate_name' => $profile->governorate->name_ar,
                    'logo_url' => $logo !== '' ? $logo : null,
                ];
            })
            ->filter()
            ->all());
    }

    /**
     * @return array{listings_count: int, governorates_count: int, organizations_count: int}
     */
    public function stats(): array
    {
        return [
            'listings_count' => $this->listings->countActive(),
            'governorates_count' => $this->governorates->countWithListings(),
            'organizations_count' => $this->accounts->countVerifiedOrganizations(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listingSummary(EquipmentListing $listing): array
    {
        $photo = $listing->getFirstMediaUrl(EquipmentListing::PHOTOS, 'medium');

        if ($photo === '') {
            $photo = $listing->getFirstMediaUrl(EquipmentListing::PHOTOS);
        }

        $account = $listing->account;

        return [
            'public_id' => $listing->public_id,
            'slug' => $listing->slug,
            'title' => $listing->title,
            'direction' => $listing->direction->value,
            'deal_type' => $listing->deal_type->value,
            'condition' => $listing->condition?->value,
            'manufacture_year' => $listing->manufacture_year,
            'whatsapp_number' => $listing->whatsapp_number,
            'has_calibration_certificate' => $listing->has_calibration_certificate,
            'published_at' => $listing->published_at?->toIso8601String(),
            'photo_url' => $photo !== '' ? $photo : null,
            'account' => [
                'public_id' => $account->public_id,
                'account_type' => $account->account_type->value,
                'name' => $this->accountName($account),
            ],
            'category' => [
                'name_ar' => $listing->category->name_ar,
                'slug' => $listing->category->slug,
                'icon' => $listing->category->icon->value,
            ],
            'brand' => $listing->brand === null ? null : [
                'name' => $listing->brand->name,
                'slug' => $listing->brand->slug,
            ],
            'governorate' => [
                'name_ar' => $listing->governorate->name_ar,
                'slug' => $listing->governorate->slug,
            ],
        ];
    }

    private function accountName(Account $account): string
    {
        if ($account->account_type === AccountType::Organization) {
            return $account->organizationProfile->name ?? '';
        }

        return $account->individualProfile->full_name ?? '';
    }
}
