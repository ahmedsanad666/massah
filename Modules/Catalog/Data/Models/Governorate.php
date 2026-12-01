<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $slug
 * @property bool $is_active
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
