<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Listings\Data\Models\EquipmentListing;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name_ar
 * @property string $name_en
 * @property string $slug
 * @property bool $is_active
 * @property int $sort_order
 * @property CategoryIcon $icon
 * @property-read EquipmentCategory|null $parent
 * @property-read Collection<int, EquipmentCategory> $children
 * @property-read Collection<int, EquipmentListing> $listings
 */
#[Fillable(['parent_id', 'name_ar', 'name_en', 'slug', 'is_active', 'sort_order', 'icon'])]
class EquipmentCategory extends Model
{
    // WHY: The ERD defines categories as lookup rows with no timestamps.
    public $timestamps = false;

    protected $table = 'equipment_categories';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'icon' => CategoryIcon::class,
        ];
    }

    /**
     * @return BelongsTo<EquipmentCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<EquipmentCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->ordered();
    }

    /**
     * WHY: A read across modules. Delete checks this before the listings
     * foreign key would turn the request into a 500.
     *
     * @return HasMany<EquipmentListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(EquipmentListing::class, 'category_id');
    }

    /**
     * @return HasMany<EquipmentModel, $this>
     */
    public function models(): HasMany
    {
        return $this->hasMany(EquipmentModel::class, 'category_id');
    }

    /**
     * @param  Builder<EquipmentCategory>  $query
     * @return Builder<EquipmentCategory>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<EquipmentCategory>  $query
     * @return Builder<EquipmentCategory>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name_ar');
    }
}
