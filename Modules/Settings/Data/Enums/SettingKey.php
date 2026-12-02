<?php

declare(strict_types=1);

namespace Modules\Settings\Data\Enums;

// WHY: Every key the admin can write is listed here once. Validation, the Action and the
// page all read this list, so a key that is not a case can never reach the database.
enum SettingKey: string
{
    // general (translated)
    case SiteNameAr = 'site_name_ar';
    case SiteNameEn = 'site_name_en';
    case SloganAr = 'slogan_ar';
    case SloganEn = 'slogan_en';
    case AddressAr = 'address_ar';
    case AddressEn = 'address_en';

    // seo (translated)
    case MetaTitleAr = 'meta_title_ar';
    case MetaTitleEn = 'meta_title_en';
    case MetaDescriptionAr = 'meta_description_ar';
    case MetaDescriptionEn = 'meta_description_en';
    case MetaKeywordsAr = 'meta_keywords_ar';
    case MetaKeywordsEn = 'meta_keywords_en';

    // contact
    case SupportEmail = 'support_email';
    case Phone = 'phone';
    case WhatsappNumber = 'whatsapp_number';

    // social
    case FacebookUrl = 'facebook_url';
    case InstagramUrl = 'instagram_url';
    case YoutubeUrl = 'youtube_url';
    case XUrl = 'x_url';

    // analytics and robots
    case GoogleAnalyticsId = 'google_analytics_id';
    case GtmId = 'gtm_id';
    case FacebookPixelId = 'facebook_pixel_id';
    case SearchConsoleVerification = 'search_console_verification';
    case RobotsTxt = 'robots_txt';

    // brand media (the row holds no text, the file lives in the media table)
    case Logo = 'logo';
    case Favicon = 'favicon';
    case OgImage = 'og_image';

    public function group(): SettingGroup
    {
        return match ($this) {
            self::SiteNameAr, self::SiteNameEn,
            self::SloganAr, self::SloganEn,
            self::AddressAr, self::AddressEn => SettingGroup::General,

            self::MetaTitleAr, self::MetaTitleEn,
            self::MetaDescriptionAr, self::MetaDescriptionEn,
            self::MetaKeywordsAr, self::MetaKeywordsEn => SettingGroup::Seo,

            self::SupportEmail, self::Phone, self::WhatsappNumber => SettingGroup::Contact,

            self::FacebookUrl, self::InstagramUrl,
            self::YoutubeUrl, self::XUrl => SettingGroup::Social,

            self::GoogleAnalyticsId, self::GtmId, self::FacebookPixelId,
            self::SearchConsoleVerification, self::RobotsTxt => SettingGroup::Analytics,

            self::Logo, self::Favicon, self::OgImage => SettingGroup::Brand,
        };
    }

    public function isMedia(): bool
    {
        return $this->group() === SettingGroup::Brand;
    }

    /** @return list<self> */
    public static function textKeys(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $key): bool => ! $key->isMedia()));
    }

    /** @return list<self> */
    public static function mediaKeys(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $key): bool => $key->isMedia()));
    }

    /** Value written to a brand-new row by the seeder. */
    public function defaultValue(): ?string
    {
        return match ($this) {
            self::SiteNameAr => 'مساحة',
            self::MetaTitleAr => 'مساحة — سوق معدات المساحة في مصر',
            self::MetaDescriptionAr => 'أكبر سوق إلكتروني لمعدات المساحة في مصر',
            self::RobotsTxt => "User-agent: *\nAllow: /\nDisallow: /admin",
            default => null,
        };
    }
}
