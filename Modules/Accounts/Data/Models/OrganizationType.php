<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\Models;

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
class OrganizationType extends Model
{
    // WHY: The ERD defines organization types as lookup rows with no timestamps.
    public $timestamps = false;

    protected $table = 'organization_types';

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
     * @param  Builder<OrganizationType>  $query
     * @return Builder<OrganizationType>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<OrganizationType>  $query
     * @return Builder<OrganizationType>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name_ar');
    }
}
