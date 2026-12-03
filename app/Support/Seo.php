<?php

namespace App\Support;

use App\Models\Setting;

class Seo
{
    /**
     * Allowed robots directives (must match the admin form options).
     */
    public const ROBOTS = [
        'index, follow',
        'noindex, follow',
        'noindex, nofollow',
    ];

    /**
     * Resolve all head metadata for the current request.
     *
     * @return array<string, mixed>
     */
    public static function head(array $settings = []): array
    {
        $siteName = (string) ($settings['site_name']
            ?? Setting::get('site_name', 'Ady Budisantika — Portofolio & Direktori Tools'));
        $pageTitle = trim((string) ($settings['seo_title'] ?? $settings['meta_title'] ?? $siteName));

        $template = trim((string) Setting::get('seo_site_title_template', '%title%'));
        $title = $template === ''
            ? $pageTitle
            : (str_contains($template, '%title%')
                ? str_replace('%title%', $pageTitle, $template)
                : $template);

        $description = (string) ($settings['seo_meta_desc']
            ?? Setting::get('seo_meta_desc', 'Portofolio Ady Budisantika, Software Developer di Bali.'));

        $keywords = (string) ($settings['seo_keywords']
            ?? Setting::get('seo_keywords', ''));

        $robots = (string) Setting::get('seo_robots_indexing', 'index, follow');

        if (! in_array($robots, self::ROBOTS, true)) {
            $robots = 'index, follow';
        }

        $canonical = (string) ($settings['canonical'] ?? url()->current());

        $ogPath = (string) (($settings['seo_og_image'] ?? '') ?: Setting::get('seo_og_image_path', ''));
        $ogImage = uploaded_asset($ogPath !== '' ? $ogPath : ($settings['hero_avatar'] ?? 'uploads/profile.webp'));

        $verification = trim((string) Setting::get('seo_google_site_verification', ''));
        $ga4 = trim((string) Setting::get('seo_ga4_id', ''));

        if (! preg_match('/^G-[A-Z0-9]{4,20}$/', $ga4)) {
            $ga4 = '';
        }

        $twitter = self::twitterHandle((string) Setting::get('seo_twitter_handle', ''));
        $author = (string) Setting::get('seo_author_name', 'Ady Budisantika');
        $schemaEnabled = Setting::get('seo_enable_schema_jsonld', '1') === '1';

        return [
            'brand' => (string) Setting::get('site_name', $siteName),
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'robots' => $robots,
            'og_type' => (string) ($settings['og_type'] ?? 'website'),
            'og_image' => $ogImage,
            'og_image_width' => 1200,
            'og_image_height' => 630,
            'og_image_alt' => (string) ($settings['seo_og_image_alt'] ?? $pageTitle),
            'verification' => $verification,
            'ga4' => $ga4,
            'twitter' => $twitter,
            'author' => $author,
            'schema_enabled' => $schemaEnabled,
            'schema' => $schemaEnabled ? self::schema($settings) : null,
        ];
    }

    /**
     * Build a Schema.org JSON-LD graph for the current page.
     *
     * @return array<string, mixed>
     */
    public static function schema(array $settings = []): array
    {
        $base = url('/');
        $name = (string) Setting::get('site_name', $settings['site_name'] ?? 'Ady Budisantika — Portofolio & Direktori Tools');
        $logo = uploaded_asset(Setting::get('hero_avatar', 'uploads/profile.webp'));
        $email = Setting::get('email', 'madeady98@gmail.com');

        $sameAs = array_values(array_filter([
            Setting::get('github_url'),
            Setting::get('linkedin_url'),
        ]));

        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $base.'#organization',
                'name' => $name,
                'url' => $base,
                'logo' => $logo,
                'email' => $email,
                'sameAs' => $sameAs,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $base.'#website',
                'url' => $base,
                'name' => $name,
                'publisher' => ['@id' => $base.'#organization'],
            ],
            [
                '@type' => 'Person',
                '@id' => $base.'#person',
                'name' => Setting::get('seo_author_name', 'Ady Budisantika'),
                'jobTitle' => 'Software Developer',
                'url' => $base,
                'worksFor' => ['@id' => $base.'#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => url()->current().'#webpage',
                'url' => url()->current(),
                'name' => (string) ($settings['site_name'] ?? $name),
                'isPartOf' => ['@id' => $base.'#website'],
            ],
        ];

        if (request()->routeIs('tools.merge-pdf', 'tools.pdf-split-organize', 'tools.pdf-watermark', 'tools.image-converter', 'tools.exif-cleaner', 'tools.pdf-to-jpg', 'tools.image-to-pdf', 'tools.heic-to-jpg', 'tools.compress-image', 'tools.set-image-on-pdf', 'tools.scanner', 'tools.pas-foto', 'tools.qr-code')) {
            $graph[] = [
                '@type' => 'SoftwareApplication',
                'name' => (string) ($settings['site_name'] ?? 'Tool'),
                'description' => (string) ($settings['seo_meta_desc'] ?? ''),
                'url' => url()->current(),
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'Any',
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'IDR',
                ],
            ];
        }

        if (!empty($settings['schema_items']) && is_array($settings['schema_items'])) {
            foreach ($settings['schema_items'] as $schemaItem) {
                if (is_array($schemaItem) && !empty($schemaItem['@type'])) {
                    $graph[] = $schemaItem;
                }
            }
        }

        if (!empty($settings['breadcrumbs']) && is_array($settings['breadcrumbs'])) {
            $items = [];

            foreach (array_values($settings['breadcrumbs']) as $position => $crumb) {
                if (!is_array($crumb) || empty($crumb['name']) || empty($crumb['url'])) {
                    continue;
                }

                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $position + 1,
                    'name' => (string) $crumb['name'],
                    'item' => (string) $crumb['url'],
                ];
            }

            if (!empty($items)) {
                $graph[] = [
                    '@type' => 'BreadcrumbList',
                    '@id' => url()->current().'#breadcrumb',
                    'itemListElement' => $items,
                ];
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    public static function jsonEncode(array $schema): string
    {
        return (string) json_encode(
            $schema,
            JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        );
    }

    private static function twitterHandle(string $handle): string
    {
        $handle = trim($handle);

        if ($handle === '') {
            return '';
        }

        if (! preg_match('/^@?[A-Za-z0-9_]{1,15}$/', $handle)) {
            return '';
        }

        return str_starts_with($handle, '@') ? $handle : '@'.$handle;
    }
}
