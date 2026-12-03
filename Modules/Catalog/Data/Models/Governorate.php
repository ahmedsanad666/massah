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
 * @property string $name_ar
 * @property string $name_en
 * @property string $slug
 * @property bool $is_active
 * @property-read int $listings_count
 */
#[Fillable(['name_ar', 'name_en', 'slug', 'is_active'])]
class Governorate extends Model
{
    // WHY: The ERD defines governorates as lookup rows with no timestamps.
    public $timestamps = false;

    protected $table = 'governorates';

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
     * WHY: A read across modules, so the admin table can show how many listings use this governorate.
     *
     * @return HasMany<EquipmentListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(EquipmentListing::class, 'governorate_id');
    }

    /**
     * @param  Builder<Governorate>  $query
     * @return Builder<Governorate>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Governorate>  $query
     * @return Builder<Governorate>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name_ar');
    }
}
