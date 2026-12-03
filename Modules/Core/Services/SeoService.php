<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Modules\Settings\Business\Services\SettingsQueryService;

// WHY: Every public page needs the same head tags. Controllers pass this to Blade
// with withViewData(), so crawlers read the tags without running JavaScript.
final class SeoService
{
    public function __construct(
        private readonly SettingsQueryService $settings,
    ) {}

    /**
     * Homepage and fallback tags, from the Arabic SEO settings and the OG image file.
     *
     * @return array{
     *     title: string,
     *     description: string,
     *     keywords: string,
     *     og_title: string,
     *     og_description: string,
     *     og_image: string|null,
     *     og_type: string,
     *     canonical: string,
     *     json_ld: array<string, mixed>
     * }
     */
    public function defaults(): array
    {
        $stored = $this->settings->forPublicSeo();

        $title = $stored['title'] ?? 'مساحة — سوق معدات المساحة في مصر';
        $description = $stored['description'] ?? 'أكبر سوق إلكتروني لمعدات المساحة في مصر';
        $keywords = $stored['keywords'] ?? '';

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'og_title' => $title,
            'og_description' => $description,
            'og_image' => $stored['og_image'],
            'og_type' => 'website',
            // WHY: These tags are also the fallback for other pages, which must not point at the homepage.
            'canonical' => url()->current(),
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'مساحة',
                'alternateName' => 'Massah',
                'url' => config('app.url'),
                'description' => $description,
                'inLanguage' => 'ar',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => rtrim((string) config('app.url'), '/').'/equipment?q={search_term_string}',
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];
    }
}
