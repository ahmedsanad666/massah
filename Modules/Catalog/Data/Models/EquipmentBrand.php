<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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
