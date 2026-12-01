<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Catalog\Data\Models\Governorate;

/**
 * @property int $id
 * @property int $account_id
 * @property int $organization_type_id
 * @property string $name
 * @property string $slug
 * @property string|null $about
 * @property int $governorate_id
 * @property string|null $address_text
 * @property string|null $website_url
 * @property string|null $whatsapp_number
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Account $account
 * @property-read OrganizationType $organizationType
 * @property-read Governorate $governorate
 */
#[Fillable([
    'account_id',
    'organization_type_id',
    'name',
    'slug',
    'about',
    'governorate_id',
    'address_text',
    'website_url',
    'whatsapp_number',
])]
class OrganizationProfile extends Model
{
    protected $table = 'organization_profiles';

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<OrganizationType, $this>
     */
    public function organizationType(): BelongsTo
    {
        return $this->belongsTo(OrganizationType::class);
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }
}
