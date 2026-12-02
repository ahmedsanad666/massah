<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Catalog\Data\Models\Governorate;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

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
class IndividualProfile extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** @var list<string> */
    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->acceptsMimeTypes(self::IMAGE_MIME_TYPES)
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // WHY: nonQueued writes the thumb during the upload. Shared hosting has no queue worker.
        $this->addMediaConversion('thumb')
            ->performOnCollections('avatar')
            ->nonQueued()
            ->fit(Fit::Crop, 150, 150);
    }
}
