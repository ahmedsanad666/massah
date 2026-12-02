<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Accounts\Data\Models\Account;
use Modules\Admins\Data\Models\Admin;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingCondition;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $public_id
 * @property string $slug
 * @property int $account_id
 * @property ListingDirection $direction
 * @property DealType $deal_type
 * @property int $category_id
 * @property int|null $brand_id
 * @property string|null $model_name
 * @property string $title
 * @property string|null $description
 * @property string|null $seo_description
 * @property ListingCondition|null $condition
 * @property int|null $manufacture_year
 * @property int $governorate_id
 * @property string $whatsapp_number
 * @property ListingStatus $status
 * @property int|null $moderated_by_admin_id
 * @property string|null $moderation_note
 * @property Carbon|null $published_at
 * @property Carbon|null $content_updated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Account $account
 * @property-read EquipmentCategory $category
 * @property-read EquipmentBrand|null $brand
 * @property-read Governorate $governorate
 * @property-read Admin|null $moderatedBy
 */
#[Fillable([
    'public_id',
    'slug',
    'account_id',
    'direction',
    'deal_type',
    'category_id',
    'brand_id',
    'model_name',
    'title',
    'description',
    'seo_description',
    'condition',
    'manufacture_year',
    'governorate_id',
    'whatsapp_number',
    'status',
    'moderated_by_admin_id',
    'moderation_note',
    'published_at',
    'content_updated_at',
])]
class EquipmentListing extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;

    public const PHOTOS = 'photos';

    // WHY: One number for the collection limit, the validation and the Action, so they cannot drift apart.
    public const PHOTO_LIMIT = 10;

    /** @var list<string> */
    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    protected $table = 'equipment_listings';

    protected static function booted(): void
    {
        static::creating(function (EquipmentListing $listing): void {
            // WHY: HasUlids would replace the primary key. The ERD keeps id internal.
            $publicId = $listing->getAttributes()['public_id'] ?? null;

            if (! is_string($publicId) || $publicId === '') {
                $listing->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ListingDirection::class,
            'deal_type' => DealType::class,
            'condition' => ListingCondition::class,
            'manufacture_year' => 'integer',
            'status' => ListingStatus::class,
            'published_at' => 'datetime',
            'content_updated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<EquipmentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<EquipmentBrand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(EquipmentBrand::class, 'brand_id');
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * Read-only link to the admin who moderated the listing.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function moderatedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'moderated_by_admin_id');
    }

    public function registerMediaCollections(): void
    {
        // WARNING: onlyKeepLatest silently deletes the oldest photo past the limit.
        // AddListingPhotosAction rejects the upload first, so this is only a safety net.
        $this->addMediaCollection(self::PHOTOS)
            ->acceptsMimeTypes(self::IMAGE_MIME_TYPES)
            ->onlyKeepLatest(self::PHOTO_LIMIT);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // WHY: nonQueued writes the thumb during the upload. Shared hosting has no queue worker.
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::PHOTOS)
            ->nonQueued()
            ->fit(Fit::Crop, 300, 300);

        $this->addMediaConversion('medium')
            ->performOnCollections(self::PHOTOS)
            ->nonQueued()
            ->fit(Fit::Contain, 800, 600);
    }
}
