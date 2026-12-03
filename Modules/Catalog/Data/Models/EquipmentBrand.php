<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Listings\Data\Models\EquipmentListing;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_active
 */
#[Fillable(['name', 'slug', 'is_active'])]
class EquipmentBrand extends Model
{
    // WHY: The ERD defines brands as lookup rows with no timestamps.
    public $timestamps = false;

    protected $table = 'equipment_brands';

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
     * WHY: A read across modules. Delete checks this before the database
     * would silently null brand_id on live listings.
     *
     * @return HasMany<EquipmentListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(EquipmentListing::class, 'brand_id');
    }

    /**
     * @return HasMany<EquipmentModel, $this>
     */
    public function models(): HasMany
    {
        return $this->hasMany(EquipmentModel::class, 'brand_id');
    }

    /**
     * @param  Builder<EquipmentBrand>  $query
     * @return Builder<EquipmentBrand>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<EquipmentBrand>  $query
     * @return Builder<EquipmentBrand>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }
}
