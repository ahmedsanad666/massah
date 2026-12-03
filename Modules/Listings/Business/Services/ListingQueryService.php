<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;
use Modules\Listings\Business\DTOs\ListingFiltersData;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingCondition;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Enums\TrashedFilter;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;

// WHY: Read logic lives in a Service, separate from the write Actions, so the
// controller (and a future API controller) share one place for query shapes.
final class ListingQueryService
{
    private const ACCOUNT_SEARCH_MIN_LENGTH = 2;

    public function __construct(
        private readonly ListingRepositoryInterface $listings,
        private readonly CategoryRepositoryInterface $categories,
        private readonly BrandRepositoryInterface $brands,
        private readonly ModelRepositoryInterface $models,
        private readonly AccessoryRepositoryInterface $accessories,
        private readonly GovernorateRepositoryInterface $governorates,
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    /**
     * @return LengthAwarePaginator<int, EquipmentListing>
     */
    public function paginateForAdmin(ListingFiltersData $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->listings->paginateFiltered($filters, $perPage);
    }

    /**
     * Load the relations the edit form shows (the resource reads them).
     * WHY: Query work stays out of the controller, even for a single record.
     */
    public function loadForEdit(EquipmentListing $listing): EquipmentListing
    {
        return $listing->loadMissing([
            'account.individualProfile',
            'account.organizationProfile',
            'category',
            'brand',
            'model',
            'accessories',
            'governorate',
            'media',
        ]);
    }

    /**
     * Everything the filter bar and the create/edit form need to render their selects.
     *
     * @return array{
     *     categories: list<array{id: int, label: string, depth: int}>,
     *     brands: list<array{id: int, name: string}>,
     *     models: list<array{id: int, name: string, brand_id: int, category_id: int}>,
     *     accessories: list<array{id: int, name_ar: string, name_en: string}>,
     *     governorates: list<array{id: int, name_ar: string, name_en: string}>,
     *     directions: list<string>,
     *     deal_types: list<string>,
     *     conditions: list<string>,
     *     statuses: list<string>,
     *     trashed: list<string>
     * }
     */
    public function formOptions(): array
    {
        $brands = [];

        foreach ($this->brands->listActive() as $brand) {
            $brands[] = ['id' => $brand->id, 'name' => $brand->name];
        }

        // WHY: The form filters models by the chosen brand in the browser, so it gets every active model once.
        $models = [];

        foreach ($this->models->listActive() as $model) {
            $models[] = [
                'id' => $model->id,
                'name' => $model->name,
                'brand_id' => $model->brand_id,
                'category_id' => $model->category_id,
            ];
        }

        $accessories = [];

        foreach ($this->accessories->listActive() as $accessory) {
            $accessories[] = [
                'id' => $accessory->id,
                'name_ar' => $accessory->name_ar,
                'name_en' => $accessory->name_en,
            ];
        }

        $governorates = [];

        foreach ($this->governorates->listActive() as $governorate) {
            $governorates[] = [
                'id' => $governorate->id,
                'name_ar' => $governorate->name_ar,
                'name_en' => $governorate->name_en,
            ];
        }

        return [
            'categories' => $this->categoryOptions(),
            'brands' => $brands,
            'models' => $models,
            'accessories' => $accessories,
            'governorates' => $governorates,
            'directions' => array_column(ListingDirection::cases(), 'value'),
            'deal_types' => array_column(DealType::cases(), 'value'),
            'conditions' => array_column(ListingCondition::cases(), 'value'),
            'statuses' => array_column(ListingStatus::cases(), 'value'),
            'trashed' => array_column(TrashedFilter::cases(), 'value'),
        ];
    }

    /**
     * Owner picker for the create form. Returns public ids only, never internal ids.
     *
     * @return list<array{public_id: string, display_name: string, email: string, account_type: string}>
     */
    public function searchAccounts(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < self::ACCOUNT_SEARCH_MIN_LENGTH) {
            return [];
        }

        $rows = [];

        foreach ($this->accounts->searchActive($term) as $account) {
            $rows[] = [
                'public_id' => $account->public_id,
                'display_name' => $account->displayName(),
                'email' => $account->email,
                'account_type' => $account->account_type->value,
            ];
        }

        return $rows;
    }

    /**
     * Active categories as an indented flat list. A child whose parent is inactive is left out,
     * because the public site could not reach it either.
     *
     * @return list<array{id: int, label: string, depth: int}>
     */
    private function categoryOptions(): array
    {
        /** @var array<int, list<EquipmentCategory>> $byParent */
        $byParent = [];

        foreach ($this->categories->listActive() as $category) {
            $byParent[$category->parent_id ?? 0][] = $category;
        }

        return $this->walk($byParent, 0, 0);
    }

    /**
     * @param  array<int, list<EquipmentCategory>>  $byParent
     * @return list<array{id: int, label: string, depth: int}>
     */
    private function walk(array $byParent, int $parentId, int $depth): array
    {
        $options = [];

        foreach ($byParent[$parentId] ?? [] as $category) {
            $options[] = ['id' => $category->id, 'label' => $category->name_ar, 'depth' => $depth];

            foreach ($this->walk($byParent, $category->id, $depth + 1) as $child) {
                $options[] = $child;
            }
        }

        return $options;
    }
}
