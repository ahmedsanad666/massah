<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * WHY: A typed pivot, so `quantity` is always an int and static analysis knows the column exists.
 *
 * @property int $listing_id
 * @property int $accessory_id
 * @property int $quantity
 */
final class ListingAccessory extends Pivot
{
    protected $table = 'equipment_listing_accessory';

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }
}
