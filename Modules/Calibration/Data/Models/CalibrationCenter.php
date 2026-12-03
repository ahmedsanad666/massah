<?php

declare(strict_types=1);

namespace Modules\Calibration\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Catalog\Data\Models\Governorate;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $public_id
 * @property string $slug
 * @property string $name_ar
 * @property string $name_en
 * @property int $governorate_id
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $whatsapp_number
 * @property string|null $website_url
 * @property bool $is_iso_17025
 * @property string|null $iso_accreditation_number
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Governorate $governorate
 */
#[Fillable([
    'public_id',
    'slug',
    'name_ar',
    'name_en',
    'governorate_id',
    'address',
    'phone',
    'whatsapp_number',
    'website_url',
    'is_iso_17025',
    'iso_accreditation_number',
    'is_active',
    'sort_order',
])]
class CalibrationCenter extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const LOGO = 'logo';

    /** @var list<string> */
    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    protected $table = 'calibration_centers';

    protected static function booted(): void
    {
        static::creating(function (CalibrationCenter $center): void {
            // WHY: HasUlids would replace the primary key. The ERD keeps id internal.
            $publicId = $center->getAttributes()['public_id'] ?? null;

            if (! is_string($publicId) || $publicId === '') {
                $center->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * WHY: Routes bind by public_id, so the internal id never appears in a URL.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_iso_17025' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * A read across modules (Catalog owns governorates). Calibration never writes to it.
     *
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @param  Builder<CalibrationCenter>  $query
     * @return Builder<CalibrationCenter>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<CalibrationCenter>  $query
     * @return Builder<CalibrationCenter>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name_ar');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::LOGO)
            ->acceptsMimeTypes(self::IMAGE_MIME_TYPES)
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // WHY: nonQueued writes the thumb during the upload. Shared hosting has no queue worker.
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::LOGO)
            ->nonQueued()
            ->fit(Fit::Crop, 150, 150);
    }
}
