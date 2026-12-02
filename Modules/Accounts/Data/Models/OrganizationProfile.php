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
class OrganizationProfile extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** @var list<string> */
    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->acceptsMimeTypes(self::IMAGE_MIME_TYPES)
            ->singleFile();

        $this->addMediaCollection('cover')
            ->acceptsMimeTypes(self::IMAGE_MIME_TYPES)
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // WHY: nonQueued writes the thumb during the upload. Shared hosting has no queue worker.
        $this->addMediaConversion('thumb')
            ->performOnCollections('logo')
            ->nonQueued()
            ->fit(Fit::Crop, 150, 150);

        $this->addMediaConversion('banner')
            ->performOnCollections('cover')
            ->nonQueued()
            ->fit(Fit::Crop, 1200, 400);
    }
}
