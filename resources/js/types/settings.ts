// Mirrors Modules/Settings SettingKey (text keys). Values arrive as string|null from SettingsQueryService::forAdmin().
export type SettingsLocale = 'ar' | 'en';

// Shared on every Inertia page for the public navbar. Mirrors SettingsQueryService::forPublicBrand().
export type PublicSiteBrand = {
    name_ar: string | null;
    slogan_ar: string | null;
    logo_url: string | null;
};

export type SettingsMediaKey = 'logo' | 'favicon' | 'og_image';

export type SettingsTextValues = {
    site_name_ar: string | null;
    site_name_en: string | null;
    slogan_ar: string | null;
    slogan_en: string | null;
    address_ar: string | null;
    address_en: string | null;
    meta_title_ar: string | null;
    meta_title_en: string | null;
    meta_description_ar: string | null;
    meta_description_en: string | null;
    meta_keywords_ar: string | null;
    meta_keywords_en: string | null;
    support_email: string | null;
    phone: string | null;
    whatsapp_number: string | null;
    facebook_url: string | null;
    instagram_url: string | null;
    youtube_url: string | null;
    x_url: string | null;
    google_analytics_id: string | null;
    gtm_id: string | null;
    facebook_pixel_id: string | null;
    search_console_verification: string | null;
    robots_txt: string | null;
};

export type SettingsMediaFile = {
    url: string;
    name: string;
    size: number;
    mime: string;
};

export type SettingsPageData = {
    values: SettingsTextValues;
    media: Record<SettingsMediaKey, SettingsMediaFile | null>;
};

// The form sends every text value as a string ('' means blank) plus optional files and remove flags.
export type SettingsFormData = {
    [K in keyof SettingsTextValues]: string;
} & {
    logo: File | null;
    favicon: File | null;
    og_image: File | null;
    remove_logo: boolean;
    remove_favicon: boolean;
    remove_og_image: boolean;
};
