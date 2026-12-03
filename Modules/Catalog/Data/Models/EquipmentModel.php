<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Listings\Data\Models\EquipmentListing;

/**
 * @property int $id
 * @property int $brand_id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EquipmentBrand $brand
 * @property-read EquipmentCategory $category
 */
#[Fillable(['brand_id', 'category_id', 'name', 'slug', 'is_active'])]
class EquipmentModel extends Model
{
    protected $table = 'equipment_models';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<EquipmentBrand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(EquipmentBrand::class, 'brand_id');
    }

    /**
     * @return BelongsTo<EquipmentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }

    /**
     * WHY: A read across modules. Delete checks this before the database
     * would silently null model_id on live listings.
     *
     * @return HasMany<EquipmentListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(EquipmentListing::class, 'model_id');
    }

    /**
     * @param  Builder<EquipmentModel>  $query
     * @return Builder<EquipmentModel>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<EquipmentModel>  $query
     * @return Builder<EquipmentModel>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }
}
