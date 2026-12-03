<?php

declare(strict_types=1);

namespace Modules\Catalog\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;

final class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function findById(int $id): ?EquipmentCategory
    {
        return EquipmentCategory::query()->whereKey($id)->first();
    }

    public function findBySlug(string $slug): ?EquipmentCategory
    {
        return EquipmentCategory::query()->where('slug', $slug)->first();
    }

    public function listOrdered(): Collection
    {
        return EquipmentCategory::query()->ordered()->get();
    }

    public function listOrderedWithParent(): Collection
    {
        // WHY: withCount adds listings_count in the same query, so the admin tree has no N+1.
        return EquipmentCategory::query()
            ->with('parent')
            ->withCount('listings')
            ->ordered()
            ->get();
    }

    public function listActive(): Collection
    {
        return EquipmentCategory::query()->active()->ordered()->get();
    }

    public function listRoots(): Collection
    {
        // WHY: Eager-loading children avoids an N+1 when a menu renders the tree.
        return EquipmentCategory::query()
            ->whereNull('parent_id')
            ->with('children')
            ->ordered()
            ->get();
    }

    public function getParentCategoriesWithCount(): Collection
    {
        // WHY: A listing usually points at a child category. The homepage shows roots,
        // so the count includes those children as well as a listing filed on the root itself.
        $listings = EquipmentListing::query()
            ->selectRaw('count(*)')
            ->where('status', ListingStatus::Active)
            ->whereNotNull('published_at')
            ->where(function ($query): void {
                $query->whereColumn('equipment_listings.category_id', 'equipment_categories.id')
                    ->orWhereIn('equipment_listings.category_id', function ($children): void {
                        $children->select('id')
                            ->from('equipment_categories as child_categories')
                            ->whereColumn('child_categories.parent_id', 'equipment_categories.id');
                    });
            });

        return EquipmentCategory::query()
            ->whereNull('parent_id')
            ->active()
            ->select(['id', 'name_ar', 'name_en', 'slug', 'icon', 'sort_order'])
            ->selectSub($listings, 'listings_count')
            ->ordered()
            ->get();
    }

    public function create(array $attributes): EquipmentCategory
    {
        return EquipmentCategory::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): EquipmentCategory
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
