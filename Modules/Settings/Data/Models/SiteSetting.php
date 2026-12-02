<?php

declare(strict_types=1);

namespace Modules\Settings\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Settings\Data\Enums\SettingGroup;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property SettingGroup $group
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'value', 'group'])]
class SiteSetting extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const CREATED_AT = null;

    /** @var list<string> */
    public const LOGO_MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'];

    /** @var list<string> */
    public const FAVICON_MIME_TYPES = ['image/png', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'];

    /** @var list<string> */
    public const OG_IMAGE_MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    protected $table = 'site_settings';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => SettingGroup::class,
        ];
    }

    // WHY: site_settings is key/value, so each brand file hangs off its own row.
    // The row with key `logo` only ever uses the `logo` collection, and so on.
    // No conversions: the original file is served as-is and needs no queue worker.
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->acceptsMimeTypes(self::LOGO_MIME_TYPES)
            ->singleFile();

        $this->addMediaCollection('favicon')
            ->acceptsMimeTypes(self::FAVICON_MIME_TYPES)
            ->singleFile();

        $this->addMediaCollection('og_image')
            ->acceptsMimeTypes(self::OG_IMAGE_MIME_TYPES)
            ->singleFile();
    }
}
