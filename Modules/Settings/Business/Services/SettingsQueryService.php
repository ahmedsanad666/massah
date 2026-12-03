<?php

declare(strict_types=1);

namespace Modules\Settings\Business\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Settings\Data\Enums\SettingKey;
use Modules\Settings\Data\Models\SiteSetting;
use Modules\Settings\DataAccess\Contracts\SettingsRepositoryInterface;

// WHY: Reads and caching live in a Service so write-Actions stay small
// and the future public site can reuse the same cached lookups.
final class SettingsQueryService
{
    public const CACHE_KEY = 'site_settings.values';

    public const BRAND_CACHE_KEY = 'site_settings.public_brand';

    public const SEO_CACHE_KEY = 'site_settings.public_seo';

    public function __construct(
        private readonly SettingsRepositoryInterface $settings,
    ) {}

    /**
     * Everything the admin page needs: text values plus the current brand files.
     *
     * @return array{values: array<string, string|null>, media: array<string, array{url: string, name: string, size: int, mime: string}|null>}
     */
    public function forAdmin(): array
    {
        $rows = $this->settings->allKeyed();

        $values = [];
        foreach (SettingKey::textKeys() as $key) {
            $values[$key->value] = $rows->get($key->value)?->value;
        }

        $media = [];
        foreach (SettingKey::mediaKeys() as $key) {
            $media[$key->value] = $this->mediaFor($rows->get($key->value), $key);
        }

        return ['values' => $values, 'media' => $media];
    }

    /**
     * One cached text value, for the public site and emails later.
     */
    public function get(SettingKey $key): ?string
    {
        return $this->allValues()[$key->value] ?? null;
    }

    /**
     * Brand slice shared with every public page (navbar).
     *
     * WHY: The logo file lives in the media table, so it cannot ride on the text-value cache.
     *
     * @return array{name_ar: string|null, slogan_ar: string|null, logo_url: string|null}
     */
    public function forPublicBrand(): array
    {
        /** @var array{name_ar: string|null, slogan_ar: string|null, logo_url: string|null} */
        return Cache::rememberForever(self::BRAND_CACHE_KEY, fn (): array => [
            'name_ar' => $this->get(SettingKey::SiteNameAr),
            'slogan_ar' => $this->get(SettingKey::SloganAr),
            'logo_url' => $this->logoUrl(),
        ]);
    }

    /**
     * Arabic SEO text plus the OG image URL, for the Blade head.
     *
     * @return array{title: string|null, description: string|null, keywords: string|null, og_image: string|null}
     */
    public function forPublicSeo(): array
    {
        /** @var array{title: string|null, description: string|null, keywords: string|null, og_image: string|null} */
        return Cache::rememberForever(self::SEO_CACHE_KEY, fn (): array => [
            'title' => $this->get(SettingKey::MetaTitleAr),
            'description' => $this->get(SettingKey::MetaDescriptionAr),
            'keywords' => $this->get(SettingKey::MetaKeywordsAr),
            'og_image' => $this->mediaUrl(SettingKey::OgImage),
        ]);
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::BRAND_CACHE_KEY);
        Cache::forget(self::SEO_CACHE_KEY);
    }

    /**
     * @return array<string, string|null>
     */
    private function allValues(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => $this->settings->allKeyed()
                ->map(fn (SiteSetting $row): ?string => $row->value)
                ->all(),
        );
    }

    private function logoUrl(): ?string
    {
        return $this->mediaUrl(SettingKey::Logo);
    }

    private function mediaUrl(SettingKey $key): ?string
    {
        $url = $this->settings
            ->findByKey($key->value)
            ?->getFirstMedia($key->value)
            ?->getUrl();

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * @return array{url: string, name: string, size: int, mime: string}|null
     */
    private function mediaFor(?SiteSetting $row, SettingKey $key): ?array
    {
        $media = $row?->getFirstMedia($key->value);

        if ($media === null) {
            return null;
        }

        return [
            'url' => $media->getUrl(),
            'name' => $media->file_name,
            'size' => (int) $media->size,
            'mime' => (string) $media->mime_type,
        ];
    }
}
