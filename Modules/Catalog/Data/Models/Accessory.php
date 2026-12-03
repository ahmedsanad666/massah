<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\Data\Models\ListingAccessory;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $slug
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ListingAccessory $pivot Set only when the accessory is loaded through a listing.
 */
#[Fillable(['name_ar', 'name_en', 'slug', 'is_active', 'sort_order'])]
class Accessory extends Model
{
    protected $table = 'accessories';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * WHY: A read across modules. Delete checks this before the pivot cascade
     * would silently strip the accessory from live listings.
     *
     * @return BelongsToMany<EquipmentListing, $this, ListingAccessory>
     */
    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(EquipmentListing::class, 'equipment_listing_accessory', 'accessory_id', 'listing_id')
            ->using(ListingAccessory::class)
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /**
     * @param  Builder<Accessory>  $query
     * @return Builder<Accessory>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Accessory>  $query
     * @return Builder<Accessory>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name_ar');
    }
}
