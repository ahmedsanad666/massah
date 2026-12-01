<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name_ar
 * @property string $name_en
 * @property string $slug
 * @property bool $is_active
 * @property int $sort_order
 * @property-read EquipmentCategory|null $parent
 * @property-read Collection<int, EquipmentCategory> $children
 */
#[Fillable(['parent_id', 'name_ar', 'name_en', 'slug', 'is_active', 'sort_order'])]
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
