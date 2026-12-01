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
 * @property string $full_name
 * @property string|null $professional_title
 * @property string|null $about
 * @property int|null $governorate_id
 * @property string|null $whatsapp_number
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Account $account
 * @property-read Governorate|null $governorate
 */
#[Fillable([
    'account_id',
    'full_name',
    'professional_title',
    'about',
    'governorate_id',
    'whatsapp_number',
])]
class IndividualProfile extends Model
{
    protected $table = 'individual_profiles';

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }
}
