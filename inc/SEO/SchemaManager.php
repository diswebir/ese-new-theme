<?php
/**
 * SEO & Schema Manager Module.
 * Generates lightweight, Google-compliant JSON-LD structured data when no external SEO plugin is active.
 *
 * @package ErfanSanat\Theme\SEO
 */

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class SchemaManager {
    /**
     * Memoized result of isThemeSchemaEnabled() for the current request.
     */
    private static ?bool $themeSchemaEnabledCache = null;
    /**
     * Initialize SchemaManager hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register hooks.
     */
    public function registerHooks(): void {
        add_action('wp_head', [$this, 'outputJsonLdSchemas'], 20);
        if (self::isRankMathActive() && function_exists('add_filter')) {
            add_filter('rank_math/json_ld', [$this, 'suppressRankMathJsonLd'], 999, 1);
        }
    }

    /**
     * Detect if an external SEO plugin is active.
     */
    public static function isExternalSeoActive(): bool {
        return defined('SEOPRESS_VERSION')
            || defined('SEOPRESS_PRO_VERSION')
            || defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || function_exists('seopress_get_service');
    }

    /**
     * Detect if Rank Math is active.
     */
    public static function isRankMathActive(): bool {
        return defined('RANK_MATH_VERSION');
    }

    /**
     * Detect if any external SEO plugin other than Rank Math is active.
     */
    public static function hasOtherExternalSeoPlugin(): bool {
        return defined('SEOPRESS_VERSION')
            || defined('SEOPRESS_PRO_VERSION')
            || defined('WPSEO_VERSION')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || function_exists('seopress_get_service');
    }

    /**
     * Whether the theme's own JSON-LD schema engine should run.
     * Hybrid mode (Option 3): stays on with Rank Math alone, off with other/multi SEO plugins.
     */
    public static function isThemeSchemaEnabled(): bool {
        if (self::$themeSchemaEnabledCache !== null) {
            return self::$themeSchemaEnabledCache;
        }
        if (function_exists('es_is_on') && !es_is_on('schema_enable', true)) {
            self::$themeSchemaEnabledCache = false;
            return false;
        }
        $default = !self::isExternalSeoActive()
            || (self::isRankMathActive() && !self::hasOtherExternalSeoPlugin());
        self::$themeSchemaEnabledCache = (bool) (function_exists('apply_filters')
            ? apply_filters('erfansanat_enable_schema', $default)
            : $default);
        return self::$themeSchemaEnabledCache;
    }

    /**
     * Clear the memoized isThemeSchemaEnabled() value (for unit tests).
     */
    public static function resetSchemaEnabledCache(): void {
        self::$themeSchemaEnabledCache = null;
    }

    /**
     * Suppress Rank Math's JSON-LD graph while the theme's schema engine is active.
     *
     * @param mixed $data
     * @return mixed
     */
    public function suppressRankMathJsonLd($data) {
        return self::isThemeSchemaEnabled() ? [] : $data;
    }

    /**
     * Whether the current request should skip schema output due to noindex.
     * Always evaluates MetaManager::isNoindexRequest() first so Rank Math never overrides it.
     */
    public static function isCurrentRequestNoindex(): bool {
        if (MetaManager::isNoindexRequest()) {
            return true;
        }
        if (self::isRankMathActive()) {
            $obj = SeoOverrides::currentObject();
            if ($obj !== null && in_array('noindex', SeoOverrides::rankMathRobotsFor($obj['type'], $obj['id']), true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Decode HTML entities, strip tags, normalize UTF-8 and whitespace, and optionally truncate.
     */
    public static function cleanText(string $text, int $maxLen = 0): string {
        $clean = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = wp_strip_all_tags($clean);
        if (function_exists('wp_check_invalid_utf8')) {
            $clean = (string) wp_check_invalid_utf8($clean);
        }
        $clean = trim((string) (preg_replace('/\s+/u', ' ', $clean) ?? $clean));
        if ($maxLen > 0 && $clean !== '') {
            $clean = mb_substr($clean, 0, $maxLen, 'UTF-8');
        }
        return $clean;
    }

    /**
     * Build a canonical JSON-LD @id using a trailing-slashed URL and fragment.
     */
    public static function nodeId(string $url, string $fragment): string {
        return trailingslashit($url) . '#' . ltrim($fragment, '#');
    }

    /**
     * Resolve per-object SEO text override via SeoOverrides, falling back to $fallback.
     */
    public static function resolveSeoText(string $field, string $fallback): string {
        $override = SeoOverrides::currentValue($field);
        return $override !== '' ? self::cleanText($override) : self::cleanText($fallback);
    }
    
    /**
     * Output JSON-LD Schemas in head.
     */
    public function outputJsonLdSchemas(): void {
        if (!self::isThemeSchemaEnabled()) {
            return;
        }

        // Prevent duplicate WooCommerce WC_Structured_Data before any noindex early return.
        if (function_exists('is_woocommerce') && is_woocommerce()) {
            if (function_exists('WC') && WC() && isset(WC()->structured_data)) {
                remove_action('wp_footer', [WC()->structured_data, 'output_structured_data'], 10);
            }
        }

        // Never emit JSON-LD schemas on 404, search, WooCommerce transactional pages, or noindex requests
        if (is_404()
            || is_search()
            || (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page())
            || self::isCurrentRequestNoindex()) {
            return;
        }

        $graph = [];

        // 1. Organization Schema
        $orgSchema = $this->getOrganizationSchema();
        if ($orgSchema) {
            $graph[] = $orgSchema;
        }

        // 2. Website & SearchAction Schema (all indexable pages so #website @id references always resolve)
        $webSchema = $this->getWebsiteSchema();
        if ($webSchema) {
            $graph[] = $webSchema;
        }

        $breadcrumbSchema = null;
        $productSchema    = null;
        $articleSchema    = null;

        // 3. BreadcrumbList Schema on all pages except front page
        if (!is_front_page()) {
            $breadcrumbSchema = $this->getBreadcrumbSchema();
            if ($breadcrumbSchema) {
                $graph[] = $breadcrumbSchema;
            }
        }

        // 4-9. Mutually exclusive primary page / #webpage node so no URL emits two #webpage nodes.
        $isContactPage = is_page_template(['page-templates/contact.php', 'page-templates/page-contact.php']) || is_page('contact');
        $isAboutPage   = is_page_template('page-templates/page-about.php') || is_page('about');
        if (is_front_page()) {
            $frontUrl = home_url('/');
            $graph[]  = $this->getWebPageSchema(
                'WebPage',
                $frontUrl,
                self::resolveSeoText('title', (string) get_bloginfo('name')),
                self::nodeId($frontUrl, 'organization')
            );
        } elseif ($isContactPage) {
            $graph[] = $this->getContactPageSchema();
        } elseif ($isAboutPage) {
            $graph[] = $this->getAboutPageSchema();
        } elseif (function_exists('is_product') && is_product()) {
            $productSchema = $this->getProductSchema();
            if ($productSchema) {
                $graph[] = $productSchema;
            }
            $permalink = get_permalink();
            if (is_string($permalink) && $permalink !== '') {
                $graph[] = $this->getWebPageSchema(
                    'ItemPage',
                    $permalink,
                    (string) get_the_title(),
                    (string) ($productSchema['@id'] ?? ''),
                    (string) ($breadcrumbSchema['@id'] ?? '')
                );
            }
        } elseif (is_singular('post')) {
            $articleSchema = $this->getArticleSchema();
            if ($articleSchema) {
                $graph[] = $articleSchema;
            }
            $permalink = get_permalink();
            if (is_string($permalink) && $permalink !== '') {
                $graph[] = $this->getWebPageSchema(
                    'WebPage',
                    $permalink,
                    (string) get_the_title(),
                    (string) ($articleSchema['@id'] ?? ''),
                    (string) ($breadcrumbSchema['@id'] ?? '')
                );
            }
        } elseif (is_singular('projects')) {
            $creativeWorkSchema = $this->getCreativeWorkSchema();
            if ($creativeWorkSchema) {
                $graph[] = $creativeWorkSchema;
                $cwUrl   = (string) ($creativeWorkSchema['url'] ?? '');
                if ($cwUrl !== '') {
                    $graph[] = $this->getWebPageSchema(
                        'WebPage',
                        $cwUrl,
                        (string) get_the_title(),
                        (string) ($creativeWorkSchema['@id'] ?? ''),
                        (string) ($breadcrumbSchema['@id'] ?? '')
                    );
                }
            }
        } elseif (is_page()) {
            $permalink = get_permalink();
            if (is_string($permalink) && $permalink !== '') {
                $graph[] = $this->getWebPageSchema(
                    'WebPage',
                    $permalink,
                    self::resolveSeoText('title', (string) get_the_title()),
                    '',
                    (string) ($breadcrumbSchema['@id'] ?? '')
                );
            }
        }

        // FAQPage Schema (page-faq, product_cat, single-product)
        $faqSchema = $this->getFaqSchema();
        if ($faqSchema) {
            $graph[] = $faqSchema;
        }


        // 10. No JobPosting on the recruitment page: it is a listing, and Google allows
        // JobPosting only on a single job's own page with real dates (SEO-R2).

        // 11. CollectionPage Schema on Archives (Shop, Categories, Projects, Blog)
        if (!is_front_page() && (
            (function_exists('is_shop') && is_shop())
            || is_post_type_archive()
            || is_tax()
            || is_category()
            || is_home()
        )) {
            $collectionSchema = $this->getCollectionPageSchema();
            if ($collectionSchema) {
                $graph[] = $collectionSchema;
            }
        }

        if (empty($graph)) {
            return;
        }

        $payload = [
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ];

        $json = wp_json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT
        );

        if (is_string($json) && $json !== '') {
            echo "\n<!-- JSON-LD Structured Data: Erfan Sanat -->\n";
            echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD from wp_json_encode() with JSON_HEX_TAG
        }
    }

    /**
     * SEO-R10: the page node ({url}#webpage) linking #website, the breadcrumb and the main entity.
     *
     * @return array<string, mixed>
     */
    public function getWebPageSchema(string $type, string $url, string $name, string $mainEntityId = '', string $breadcrumbId = ''): array {
        $node = [
            '@type'      => $type,
            '@id'        => self::nodeId($url, 'webpage'),
            'url'        => $url,
            'name'       => self::cleanText($name),
            'isPartOf'   => ['@id' => home_url('/#website')],
            'inLanguage' => 'fa-IR',
        ];
        if ($breadcrumbId !== '') {
            $node['breadcrumb'] = ['@id' => $breadcrumbId];
        }
        if ($mainEntityId !== '') {
            $node['mainEntity'] = ['@id' => $mainEntityId];
        }
        return $node;
    }

    /**
     * #45: whether a URL points at an SVG file, ignoring its ?query and #fragment.
     */
    private static function isSvgUrl(string $url): bool {
        $path = parse_url($url, PHP_URL_PATH);
        return str_ends_with(strtolower(is_string($path) ? $path : $url), '.svg');
    }

    /**
     * Get Organization Schema (with raster logo + GEO entity signals).
     *
     * @return array<string, mixed>
     */
    public function getOrganizationSchema(): array {
        $name = function_exists('es_option')
            ? (es_option('schema_org_name') ?: es_option('site_title', __('شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat')))
            : get_bloginfo('name');
        if (empty($name)) {
            $name = __('شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat');
        }

        $phone = es_clean_phone((string) (es_opt('schema_factory_phone') ?: es_opt('phone_sales')));
        if (str_starts_with($phone, '00')) {
            $phone = '+' . substr($phone, 2);
        } elseif (preg_match('/^0[1-9][0-9]{9}$/D', $phone)) {
            $phone = '+98' . substr($phone, 1);
        }
        if (!preg_match('/^\+[1-9][0-9]{6,14}$/D', $phone)) {
            $phone = '';
        }

        $email   = function_exists('es_option') ? (string) es_option('email_contact', 'info@erfansanat.com') : 'info@erfansanat.com';
        $address = function_exists('es_option') ? (string) es_option('address_factory', __('اصفهان، شهرک صنعتی برق و الکترونیک', 'erfansanat')) : __('اصفهان، شهرک صنعتی برق و الکترونیک', 'erfansanat');
        $desc    = function_exists('es_option') ? (string) es_option('site_tagline', '') : '';
        if ($desc === '') {
            $desc = __('شرکت دانش‌بنیان عرفان صنعت اصفهان؛ طراح و تولیدکننده تجهیزات نورپردازی شهری، درخت نوری هوشمند، پوینت لایت و ریسه‌های صنعتی IP68 از سال ۱۳۷۸.', 'erfansanat');
        }

        // Raster logo required by Google Search Central (SVG is rejected for Organization.logo).
        // The OG banner (1200x630 photo) is never a logo: theme logo option first, then the
        // WordPress custom logo, then the site icon.
        $logo       = '';
        $logoWidth  = 512;
        $logoHeight = 512;

        if ($logo === '') {
            $optLogo = function_exists('es_option') ? (string) es_option('logo_image', '') : '';
            if ($optLogo !== '' && is_numeric($optLogo)) {
                $src = function_exists('wp_get_attachment_image_src') ? wp_get_attachment_image_src((int) $optLogo, 'full') : false;
                if (is_array($src) && !empty($src[0])) {
                    $candidateLogo = (string) $src[0];
                    if (!str_contains($candidateLogo, 'logo.png') && !self::isSvgUrl($candidateLogo)) {
                        $logo       = $candidateLogo;
                        $logoWidth  = max(112, (int) ($src[1] ?? 1200));
                        $logoHeight = max(112, (int) ($src[2] ?? 630));
                    }
                }
            } elseif ($optLogo !== '' && !str_contains($optLogo, 'logo.png') && !self::isSvgUrl($optLogo)) {
                $logo = $optLogo;
            }
        }

        if ($logo === '' && function_exists('get_theme_mod')) {
            $customLogoId = (int) get_theme_mod('custom_logo', 0);
            $src = ($customLogoId > 0 && function_exists('wp_get_attachment_image_src')) ? wp_get_attachment_image_src($customLogoId, 'full') : false;
            if (is_array($src) && !empty($src[0]) && !self::isSvgUrl((string) $src[0])) {
                $logo       = (string) $src[0];
                $logoWidth  = max(112, (int) ($src[1] ?? 512));
                $logoHeight = max(112, (int) ($src[2] ?? 512));
            }
        }
        if ($logo === '' && function_exists('get_site_icon_url')) {
            $icon = (string) get_site_icon_url(512);
            if ($icon !== '') {
                $logo = $icon;
            }
        }

        if ($logo !== '' && self::isSvgUrl($logo)) {
            // Google rejects SVG logos; drop the node rather than substituting a photo.
            $logo = '';
        }

        if ($logo !== '' && !preg_match('#^https?://#i', $logo)) {
            $logo = function_exists('es_resolve_url') ? es_resolve_url($logo) : home_url('/' . ltrim($logo, '/'));
        }

        $sameAs = [];
        $telegram  = function_exists('es_option') ? (string) es_option('social_telegram', '') : '';
        $instagram = function_exists('es_option') ? (string) es_option('social_instagram', '') : '';
        $aparat    = function_exists('es_option') ? (string) es_option('social_aparat', '') : '';

        if (!empty($telegram)) {
            $sameAs[] = $telegram;
        }
        if (!empty($instagram)) {
            $sameAs[] = $instagram;
        }
        if (!empty($aparat)) {
            $sameAs[] = $aparat;
        }

        $schema = [
            '@type'        => 'Organization',
            '@id'          => home_url('/#organization'),
            'name'         => $name,
            'url'          => home_url('/'),
            'description'  => wp_strip_all_tags($desc),
            'foundingDate' => '1999', // 1378 SH
            'areaServed'   => 'IR',
            'knowsAbout'   => [
                __('نورپردازی شهری', 'erfansanat'),
                __('المان‌های نوری', 'erfansanat'),
                __('درخت نوری هوشمند', 'erfansanat'),
                __('پوینت لایت پیکسل', 'erfansanat'),
                __('ریسه LED ضدآب IP68', 'erfansanat'),
                __('والواشر نمای ساختمان', 'erfansanat'),
            ],
        ];

        // Only a genuine raster logo is published (SEO-08); no photo stand-in.
        if ($logo !== '') {
            $schema['logo'] = [
                '@type'   => 'ImageObject',
                '@id'     => home_url('/#logo'),
                'url'     => $logo,
                'width'   => $logoWidth,
                'height'  => $logoHeight,
                'caption' => $name,
            ];
            $schema['image'] = $logo;
        }

        if (!empty($phone)) {
            $schema['contactPoint'] = [
                '@type'             => 'ContactPoint',
                'telephone'         => $phone,
                'contactType'       => 'customer service',
                'areaServed'        => 'IR',
                'availableLanguage' => (bool) (function_exists('apply_filters') ? apply_filters('erfansanat_has_live_translations', MetaManager::isMultilingualActive()) : MetaManager::isMultilingualActive())
                    ? ['Persian', 'English', 'Arabic']
                    : ['Persian'],
            ];
        }

        if (!empty($email)) {
            $schema['email'] = $email;
        }

        if (!empty($address)) {
            $postalCode = function_exists('es_option') ? trim((string) es_option('postal_code_factory', '')) : '';
            if ($postalCode !== '' && function_exists('es_ascii_digits')) {
                $postalCode = preg_replace('/\s+/', '', es_ascii_digits($postalCode));
            }
            $addressNode = [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $address,
                'addressLocality' => 'Isfahan',
                'addressCountry'  => 'IR',
            ];
            if ($postalCode !== '') {
                $addressNode['postalCode'] = $postalCode;
            }
            $schema['address'] = $addressNode;
        }

        $location = ['@type' => 'Place'];
        $lat = trim(es_ascii_digits((string) es_opt('schema_factory_latitude')));
        $lng = trim(es_ascii_digits((string) es_opt('schema_factory_longitude')));
        if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
            $location['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng];
        }
        $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        foreach (es_rows('schema_factory_hours') as $slot) {
            if (!is_array($slot)) {
                continue;
            }
            $day = $slot['day'] ?? '';
            $opens = trim(es_ascii_digits((string) ($slot['opens'] ?? '')));
            $closes = trim(es_ascii_digits((string) ($slot['closes'] ?? '')));
            if (!in_array($day, $days, true) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $opens) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $closes) || $opens === $closes) {
                continue;
            }
            $location['openingHoursSpecification'][] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/' . $day,
                'opens' => $opens,
                'closes' => $closes,
            ];
        }
        if (count($location) > 1) {
            if (isset($schema['address'])) {
                $location['address'] = $schema['address'];
            }
            $schema['location'] = $location;
        }

        if (!empty($sameAs)) {
            $schema['sameAs'] = array_values($sameAs);
        }

        return $schema;
    }

    /**
     * Get ContactPage Schema for the Contact Us template.
     *
     * @return array<string, mixed>
     */
    public function getContactPageSchema(): array {
        $url = is_singular() ? (get_permalink() ?: home_url('/contact/')) : home_url('/contact/');
        $name = function_exists('es_option')
            ? ((string) es_option('contact_hero_title', '') ?: __('تماس با ما', 'erfansanat'))
            : __('تماس با ما', 'erfansanat');
        $desc = function_exists('es_option')
            ? (string) es_option('contact_hero_desc', '')
            : '';

        $node = [
            '@type'       => 'ContactPage',
            '@id'         => self::nodeId($url, 'webpage'),
            'url'         => $url,
            'name'        => self::cleanText($name),
            'isPartOf'    => ['@id' => home_url('/#website')],
            'about'       => ['@id' => home_url('/#organization')],
            'inLanguage'  => 'fa-IR',
        ];
        if ($desc !== '') {
            $node['description'] = wp_strip_all_tags($desc);
        }

        return $node;
    }

    /**
     * Get AboutPage Schema for the About Us template.
     *
     * @return array<string, mixed>
     */
    public function getAboutPageSchema(): array {
        $url = is_singular() ? (get_permalink() ?: home_url('/about/')) : home_url('/about/');
        $name = function_exists('es_option')
            ? ((string) es_option('about_hero_title', '') ?: __('درباره شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'))
            : __('درباره شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat');
        $desc = function_exists('es_option')
            ? (string) es_option('about_hero_desc', '')
            : '';

        $node = [
            '@type'      => 'AboutPage',
            '@id'        => self::nodeId($url, 'webpage'),
            'url'        => $url,
            'name'       => self::cleanText($name),
            'isPartOf'   => ['@id' => home_url('/#website')],
            'about'      => ['@id' => home_url('/#organization')],
            'inLanguage' => 'fa-IR',
        ];
        if ($desc !== '') {
            $node['description'] = wp_strip_all_tags($desc);
        }

        return $node;
    }

    /**
     * Get CollectionPage Schema for Archive / Taxonomy / Shop pages.
     *
     * @return array<string, mixed>|null
     */
    public function getCollectionPageSchema(): ?array {
        $url = home_url('/');
        $name = '';

        if (function_exists('is_shop') && is_shop()) {
            $shopId = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $url    = $shopId > 0 ? (get_permalink($shopId) ?: home_url('/shop/')) : home_url('/shop/');
            $name   = __('فروشگاه تجهیزات نورپردازی شهری و صنعتی', 'erfansanat');
        } elseif (is_post_type_archive('projects')) {
            $url  = get_post_type_archive_link('projects') ?: home_url('/projects/');
            $name = __('پروژه‌های نورپردازی شهری و صنعتی', 'erfansanat');
        } elseif (is_tax() || is_category()) {
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $tLink = get_term_link($term);
                if (!is_wp_error($tLink)) {
                    $url = $tLink;
                }
                $name = $term->name;
            }
        } elseif (is_home()) {
            $url  = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/blog/');
            $name = __('وبلاگ و مقالات تخصصی عرفان صنعت', 'erfansanat');
        }

        if ($name === '') {
            return null;
        }

        $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged > 1 && $url !== '') {
            $cleanUrl = strtok((string) $url, '?');
            $baseUrl  = (string) preg_replace('#/page/\d+/?$#', '', $cleanUrl !== false ? $cleanUrl : (string) $url);
            $url      = trailingslashit($baseUrl) . 'page/' . $paged . '/';
        }

        return [
            '@type'      => 'CollectionPage',
            '@id'        => self::nodeId($url, 'collection'),
            'url'        => $url,
            'name'       => wp_strip_all_tags($name),
            'isPartOf'   => ['@id' => home_url('/#website')],
            'inLanguage' => 'fa-IR',
        ];
    }

    /**
     * Get WebSite Schema with Sitelinks Searchbox.
     *
     * @return array<string, mixed>
     */
    public function getWebsiteSchema(): array {
        $name = function_exists('es_option')
            ? (es_option('site_title') ?: get_bloginfo('name'))
            : get_bloginfo('name');
        if (empty($name)) {
            $name = __('عرفان صنعت اصفهان', 'erfansanat');
        }

        return [
            '@type'      => 'WebSite',
            '@id'        => home_url('/#website'),
            'name'       => $name,
            'url'        => home_url('/'),
            'inLanguage' => 'fa-IR',
            'publisher'  => [
                '@id' => home_url('/#organization'),
            ],
        ];
    }

    /**
     * Normalize WooCommerce Toman (IRT) price into ISO 4217 Iranian Rial (IRR) when needed.
     */
    protected function normalizePriceToIrr(float $rawPrice): string {
        $normalized = $this->normalizeOfferPrice($rawPrice);
        return $normalized['amount'];
    }

    /**
     * Normalize WooCommerce price and currency via MetaManager::normalizeProductOgPrice().
     *
     * @return array{amount: string, currency: string}
     */
    protected function normalizeOfferPrice(float $rawPrice): array {
        $wcCurrency = function_exists('get_woocommerce_currency') ? strtoupper((string) get_woocommerce_currency()) : 'IRT';
        $normalized = MetaManager::normalizeProductOgPrice($rawPrice, $wcCurrency);
        if ($normalized['currency'] === 'IRR') {
            $normalized['amount'] = (string) round((float) $normalized['amount']);
        }
        return $normalized;
    }

    /**
     * Get Product Schema.
     *
     * @param mixed $product
     * @return array<string, mixed>|null
     */
    public function getProductSchema($product = null): ?array {
        if (!function_exists('wc_get_product')) {
            return null;
        }

        if (!$product) {
            global $product;
            if (is_a($product, 'WC_Product') && $product->get_id() === get_the_ID()) {
                // Keep current product
            } else {
                $product = wc_get_product(get_the_ID());
            }
        }

        if (!$product || !is_a($product, 'WC_Product')) {
            return null;
        }

        $currency = 'IRR';
        $orgName  = function_exists('es_option')
            ? (es_option('schema_org_name') ?: es_option('site_title', __('عرفان صنعت اصفهان', 'erfansanat')))
            : __('عرفان صنعت اصفهان', 'erfansanat');

        // Collect primary + gallery images
        $images = [];
        $imgId = $product->get_image_id();
        if ($imgId) {
            $primaryUrl = wp_get_attachment_image_url((int) $imgId, 'full');
            if ($primaryUrl) {
                $images[] = $primaryUrl;
            }
        }
        if (method_exists($product, 'get_gallery_image_ids')) {
            foreach ((array) $product->get_gallery_image_ids() as $gId) {
                $gUrl = wp_get_attachment_image_url((int) $gId, 'full');
                if ($gUrl && !in_array($gUrl, $images, true)) {
                    $images[] = $gUrl;
                }
            }
        }
        if (empty($images) && function_exists('es_fallback_image')) {
            $fallback = es_fallback_image();
            if ($fallback !== '') {
                $images[] = $fallback;
            }
        }

        // Clean description
        $rawDesc = $product->get_short_description() ?: $product->get_description();
        $desc    = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes((string) $rawDesc))));

        $permalink = get_permalink($product->get_id());
        if (!is_string($permalink) || $permalink === '') {
            return null;
        }
        
        // SEO-12: prefer the product's real brand term; the organization name is
        // only a fallback for products without a brand taxonomy value.
        $brandName   = $orgName;
        $brandTerms  = get_the_terms($product->get_id(), 'product_brand');
        if (!empty($brandTerms) && !is_wp_error($brandTerms) && isset($brandTerms[0]->name)) {
            $brandTermName = trim((string) $brandTerms[0]->name);
            if ($brandTermName !== '') {
                $brandName = $brandTermName;
            }
        }

        $schema = [
            '@type'      => 'Product',
            '@id'              => self::nodeId($permalink, 'product'),
            'url'              => $permalink,
            'mainEntityOfPage' => ['@id' => self::nodeId($permalink, 'webpage')],
            'inLanguage' => 'fa-IR',
            'name'       => $product->get_name(),
            'brand'      => [
                '@type' => 'Brand',
                'name'  => $brandName,
            ],
        ];

        // SEO-R11: only a real SKU (no invented ESE-{ID}).
        $sku = trim((string) $product->get_sku());
        if ($sku !== '') {
            $schema['sku'] = $sku;
        }

        if ($desc !== '') {
            $schema['description'] = $desc;
        }

        // SEO-R9: same category as the breadcrumb (primary, else deepest).
        $primaryCat = BreadcrumbTrail::primaryTerm((int) $product->get_id(), 'product_cat');
        if ($primaryCat) {
            $schema['category'] = $primaryCat->name;
        }

        if (!empty($images)) {
            $schema['image'] = $images;
        }

        // GS1 ID / GTIN / MPN (only when genuine non-placeholder meta exists)
        $gs1Raw = trim((string) get_post_meta($product->get_id(), 'gs1_id', true));
        if ($gs1Raw !== '' && !in_array(strtolower($gs1Raw), ['0', '-', '—', 'null', 'none'], true)) {
            // Invalid or Persian-digit GTINs break Rich Results, so the value is
            // normalized and length/check-digit validated before publishing.
            $gtin = function_exists('es_normalize_gtin')
                ? es_normalize_gtin($gs1Raw)
                : $gs1Raw;
            if ($gtin !== '') {
                $schema['gtin'] = $gtin;
            }
        }
        $productId = trim((string) get_post_meta($product->get_id(), 'product_id', true));
        if ($productId !== '' && !in_array(strtolower($productId), ['0', '-', '—', 'null', 'none'], true)) {
            $schema['mpn'] = $productId;
        }

        // Respect global hide-prices, catalog mode, and inquiry-only flags
        $hidePrices    = function_exists('es_is_on') && es_is_on('shop_hide_prices', false);
        $catalogMode   = function_exists('es_is_on') && es_is_on('shop_catalog_mode', false);
        $productId     = (int) $product->get_id();
        $isInquiryOnly = !\ErfanSanat\Theme\Admin\ProductMetaboxes::isSaleEnabled($productId, $product);
        // SEO-R11: priceValidUntil only from a real sale end date.
        $saleTo          = is_callable([$product, 'get_date_on_sale_to']) ? $product->get_date_on_sale_to() : null;
        $priceValidUntil = is_object($saleTo) && method_exists($saleTo, 'date') ? (string) $saleTo->date('Y-m-d') : '';

        if (!$hidePrices && !$catalogMode && !$isInquiryOnly) {
            if ($product->is_type('variable') && is_callable([$product, 'get_variation_price'])) {
                $minPrice = $product->get_variation_price('min');
                $maxPrice = $product->get_variation_price('max');
                if ($minPrice !== '' && $minPrice !== false && (float) $minPrice > 0) {
                    $children = $product->get_children();
                    $lowOffer  = $this->normalizeOfferPrice((float) $minPrice);
                    $highOffer = $this->normalizeOfferPrice((float) ($maxPrice ?: $minPrice));
                    $schema['offers'] = [
                        '@type'           => 'AggregateOffer',
                        'url'             => $permalink,
                        'priceCurrency'   => $lowOffer['currency'],
                        'lowPrice'        => $lowOffer['amount'],
                        'highPrice'       => $highOffer['amount'],
                        'offerCount'      => count($children) ?: 1,
                        'availability'    => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition'   => 'https://schema.org/NewCondition',
                        'seller'          => ['@id' => home_url('/#organization')],
                    ];
                }
            } else {
                $price = $product->get_price();
                if ($price !== '' && $price !== false && (float) $price > 0) {
                    $offer = $this->normalizeOfferPrice((float) $price);
                    $schema['offers'] = [
                        '@type'           => 'Offer',
                        'url'             => $permalink,
                        'priceCurrency'   => $offer['currency'],
                        'price'           => $offer['amount'],
                        'availability'    => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition'   => 'https://schema.org/NewCondition',
                        'seller'          => ['@id' => home_url('/#organization')],
                    ];
                }
            }
            if ($priceValidUntil !== '' && isset($schema['offers'])) {
                $schema['offers']['priceValidUntil'] = $priceValidUntil;
            }
            // #12: returns are accepted during the whole warranty period, return shipping paid by
            // the customer. Only with a real warranty length. No shippingDetails: shipping cost
            // depends on size, weight and city, so there is no truthful fixed shippingRate.
            // Per product `_es_warranty_days` overrides the theme default (730 = 24 months); empty
            // falls back, 0 disables the policy.
            $returnDays = trim((string) get_post_meta($productId, '_es_warranty_days', true));
            if ($returnDays === '') {
                $returnDays = function_exists('es_opt') ? trim((string) es_opt('schema_return_warranty_days')) : '';
            }
            $returnDays = $returnDays === '' ? 730 : (int) $returnDays;
            if ($returnDays > 0 && isset($schema['offers'])) {
                $schema['offers']['hasMerchantReturnPolicy'] = [
                    '@type'                => 'MerchantReturnPolicy',
                    'applicableCountry'    => 'IR',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays'   => $returnDays,
                    'returnFees'           => 'https://schema.org/ReturnFeesCustomerResponsibility',
                ];
            }
        }

        // SEO-R7: reviews and the rating summary are only visible inside the reviews tab;
        // never mark up what the page does not show.
        $reviewsShown = !function_exists('es_is_on') || es_is_on('spd_reviews_tab_enabled', true);
        $ratingsShown = $reviewsShown && (function_exists('wc_review_ratings_enabled')
            ? wc_review_ratings_enabled()
            : get_option('woocommerce_enable_review_rating', 'yes') !== 'no');

        // Collect genuine approved top-level reviews (capped & meta-primed to avoid N+1 commentmeta queries)
        $approvedComments = $reviewsShown && $product->get_id() > 0 ? get_comments([
            'post_id' => $product->get_id(),
            'status'  => 'approve',
            'parent'  => 0,
            'type'    => 'review',
            'number'  => 20,
            'orderby' => 'comment_date_gmt',
            'order'   => 'DESC',
            'update_comment_meta_cache' => true,
        ]) : [];

        $reviewNodes     = [];
        $ratedSum        = 0;
        $ratedCountRaw   = 0;
        $textReviewCount = 0;

        if (!empty($approvedComments)) {
            foreach ($approvedComments as $commentObj) {
                $cRating = (int) get_comment_meta((int) $commentObj->comment_ID, 'rating', true);
                if ($cRating >= 1 && $cRating <= 5) {
                    $ratedSum += $cRating;
                    $ratedCountRaw++;
                }

                $body = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $commentObj->comment_content)));
                if ($body === '') {
                    continue;
                }

                $textReviewCount++;
                if (count($reviewNodes) >= 10) {
                    continue;
                }

                $authorName = trim((string) $commentObj->comment_author) ?: __('خریدار محصول', 'erfansanat');
                $reviewNode = [
                    '@type'         => 'Review',
                    '@id'           => self::nodeId($permalink, 'review-' . (int) $commentObj->comment_ID),
                    'author'        => [
                        '@type' => 'Person',
                        'name'  => $authorName,
                    ],
                    'datePublished' => get_comment_date('c', $commentObj),
                    'reviewBody'    => $body,
                ];

                if ($cRating >= 1 && $cRating <= 5) {
                    $reviewNode['reviewRating'] = [
                        '@type'       => 'Rating',
                        'ratingValue' => (string) $cRating,
                        'bestRating'  => '5',
                        'worstRating' => '1',
                    ];
                }

                $reviewNodes[] = $reviewNode;
            }
        }

        if (count($approvedComments) >= 20 && isset($GLOBALS['wpdb']) && is_object($GLOBALS['wpdb']) && !empty($GLOBALS['wpdb']->comments)) {
            global $wpdb;
            $dbTextCount = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(comment_ID) FROM {$wpdb->comments}
                     WHERE comment_post_ID = %d
                       AND comment_approved = '1'
                       AND comment_parent = 0
                       AND comment_type = 'review'
                       AND TRIM(comment_content) <> ''",
                    $product->get_id()
                )
            );
            if ($dbTextCount > $textReviewCount) {
                $textReviewCount = $dbTextCount;
            }
        }

        $wcRatingCount = (int) $product->get_rating_count();
        $wcAvgRating   = (float) $product->get_average_rating();

        $finalRatingCount = $wcRatingCount > 0 ? $wcRatingCount : $ratedCountRaw;
        $finalAvgRating   = $wcRatingCount > 0 && $wcAvgRating > 0
            ? $wcAvgRating
            : ($ratedCountRaw > 0 ? ($ratedSum / $ratedCountRaw) : 0.0);

        if ($ratingsShown && $finalRatingCount > 0 && $finalAvgRating > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => number_format($finalAvgRating, 1, '.', ''),
                'ratingCount' => $finalRatingCount,
                'bestRating'  => '5',
                'worstRating' => '1',
            ];
            // reviewCount must equal the number of top-level reviews that actually carry
            // text; inflating it with star-only ratings is inaccurate data (SEO-07).
            if ($textReviewCount > 0) {
                $schema['aggregateRating']['reviewCount'] = $textReviewCount;
            }
        }

        if (!empty($reviewNodes)) {
            $schema['review'] = $reviewNodes;
        }

        // SEO-R3: Google rejects a Product snippet with none of offers / review /
        // aggregateRating ("Invalid item"), and a fabricated offer is a violation (SEO-06).
        // Inquiry-only products therefore get no Product node; Breadcrumb/FAQ stay.
        if (!isset($schema['offers']) && !isset($schema['review']) && !isset($schema['aggregateRating'])) {
            return null;
        }

        return $schema;
    }

    /**
     * Get Article Schema for single blog posts.
     *
     * @param \WP_Post|null $post
     * @return array<string, mixed>|null
     */
    public function getArticleSchema(?\WP_Post $post = null): ?array {
        if (!$post) {
            $post = get_post();
        }

        if (!$post || $post->post_type !== 'post') {
            return null;
        }

        $permalink = get_permalink($post);
        if (!is_string($permalink) || $permalink === '') {
            return null;
        }
        $title     = self::cleanText((string) get_the_title($post));
        $rawDesc   = has_excerpt($post) ? get_the_excerpt($post) : strip_shortcodes($post->post_content);
        $desc      = self::cleanText((string) $rawDesc, 200);
        $wordCount = count(preg_split('/\s+/u', trim(wp_strip_all_tags(strip_shortcodes($post->post_content))), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $thumbId = get_post_thumbnail_id($post);
        $image   = $thumbId ? wp_get_attachment_image_url($thumbId, 'full') : '';
        if (empty($image) && function_exists('es_fallback_image')) {
            $image = es_fallback_image();
        }

        // SEO-R15: the real WP author as a Person; author archives are noindex (not public),
        // so no url. No author → the Organization itself (never the About page).
        $authorId   = (int) $post->post_author;
        $authorName = $authorId > 0 ? trim((string) get_the_author_meta('display_name', $authorId)) : '';
        $author     = $authorName !== ''
            ? ['@type' => 'Person', 'name' => $authorName]
            : ['@id' => home_url('/#organization')];

        $schema = [
            '@type'            => 'Article',
            '@id'              => self::nodeId($permalink, 'article'),
            'headline'         => $title,
            'description'      => $desc,
            'inLanguage'       => 'fa-IR',
            'mainEntityOfPage' => ['@id' => self::nodeId($permalink, 'webpage')],
            'datePublished'    => get_the_date('c', $post),
            'dateModified'     => get_the_modified_date('c', $post),
            'publisher'        => [
                '@id' => home_url('/#organization'),
            ],
            'author'           => $author,
        ];

        if ($wordCount > 0) {
            $schema['wordCount'] = $wordCount;
        }

        $cats = get_the_category($post->ID);
        if (!empty($cats) && !is_wp_error($cats)) {
            $schema['articleSection'] = $cats[0]->name;
        }

        if (!empty($image)) {
            $schema['image'] = [$image];
        }

        $commentCount = (int) get_comments_number($post->ID);
        if ($commentCount > 0) {
            $schema['commentCount'] = $commentCount;
        }

        return $schema;
    }

    /**
     * Get CreativeWork Schema for single projects.
     *
     * @param \WP_Post|null $post
     * @return array<string, mixed>|null
     */
    public function getCreativeWorkSchema(?\WP_Post $post = null): ?array {
        if (!$post) {
            $post = get_post();
        }

        if (!$post || $post->post_type !== 'projects') {
            return null;
        }

        $permalink = get_permalink($post);
        if (!is_string($permalink) || $permalink === '') {
            return null;
        }
        $title     = self::cleanText((string) get_the_title($post));
        $rawDesc   = has_excerpt($post) ? get_the_excerpt($post) : strip_shortcodes($post->post_content);
        $desc      = self::cleanText((string) $rawDesc, 200);

        $thumbId = get_post_thumbnail_id($post);
        $image   = $thumbId ? wp_get_attachment_image_url($thumbId, 'full') : '';

        $schema = [
            '@type'         => 'CreativeWork',
            '@id'              => self::nodeId($permalink, 'creativework'),
            'name'             => $title,
            'headline'         => $title,
            'description'      => $desc,
            'inLanguage'       => 'fa-IR',
            'mainEntityOfPage' => ['@id' => self::nodeId($permalink, 'webpage')],
            'url'              => $permalink,
            'datePublished' => get_the_date('c', $post),
            'dateModified'  => get_the_modified_date('c', $post),
            'creator'       => [
                '@id' => home_url('/#organization'),
            ],
        ];

        if (!empty($image)) {
            $schema['image'] = [$image];
        }

        $cities = get_the_terms($post->ID, 'city');
        if (!empty($cities) && !is_wp_error($cities)) {
            $city = reset($cities);
            if ($city && isset($city->name)) {
                $schema['locationCreated'] = [
                    '@type' => 'Place',
                    'name'  => $city->name,
                ];
            }
        }

        return $schema;
    }

    /**
     * Get FAQPage Schema.
     *
     * @param \WP_Post|null $post
     * @return array<string, mixed>|null
     */
    public function getFaqSchema(?\WP_Post $post = null): ?array {
        if (function_exists('es_is_on') && !es_is_on('schema_faq_enable', true)) {
            return null;
        }

        $explicitPost = $post instanceof \WP_Post;
        if (!$post) {
            $post = get_post();
        }
        $postId   = $post ? (int) $post->ID : (int) get_the_ID();
        $postType = $post ? (string) $post->post_type : (string) get_post_type($postId);

        $rawFaq = null;

        $isFaqPage = false;
        if ($postId > 0 && $postType === 'page' && ($explicitPost || is_page())) {
            $tpl  = (string) get_post_meta($postId, '_wp_page_template', true);
            $slug = $post ? (string) $post->post_name : (string) get_post_field('post_name', $postId);
            if ($tpl === 'page-templates/page-faq.php' || $slug === 'faq' || (function_exists('is_page_template') && is_page_template('page-templates/page-faq.php'))) {
                $isFaqPage = true;
            }
        }

        if ($isFaqPage) {
            // Never emit FAQPage JSON-LD if visible FAQ accordions are disabled
            if (function_exists('es_is_on') && !es_is_on('faq_page_accordions_enabled', true)) {
                return null;
            }

            if (function_exists('es_get_faq_page_data')) {
                $faqData = es_get_faq_page_data();
                if (!empty($faqData['flat_items'])) {
                    $rawFaq = array_map(
                        static fn(array $item): array => [
                            'question' => $item['q'],
                            'answer'   => $item['a'],
                        ],
                        $faqData['flat_items']
                    );
                }
            } elseif (function_exists('es_rows')) {
                $optFaq = es_rows('faq_page_items');
                if (!empty($optFaq)) {
                    $rawFaq = $optFaq;
                }
            }

            if (empty($rawFaq)) {
                // #29.3: decode like product/category (JSON / serialized legacy meta).
                $postFaq = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta(get_post_meta($postId, 'faq', true));
                if (is_array($postFaq) && !empty($postFaq)) {
                    $rawFaq = $postFaq;
                }
            }

            // No real FAQ data → no FAQPage (never invent questions the page does not show).
        } elseif (is_tax('product_cat')) {
            // SEO-10: the archive renders its FAQ block on page 1 only.
            if (function_exists('is_paged') && is_paged()) {
                return null;
            }
            $termId = get_queried_object_id();
            if ($termId) {
                // SEO-R8: decode exactly like woocommerce/archive-product.php (JSON / serialized).
                $catFaq = \ErfanSanat\Theme\Admin\TaxonomyMetaboxes::decodeMeta(get_term_meta($termId, 'faq', true));
                if (is_array($catFaq) && !empty($catFaq)) {
                    $rawFaq = $catFaq;
                }
            }
        } elseif (function_exists('is_product') && is_product()) {
            // SEO-10: never emit FAQPage for a FAQ block the template does not render.
            if (function_exists('es_is_on') && !es_is_on('spd_faq_enabled', true)) {
                return null;
            }
            // SEO-R8: decode exactly like template-parts/product/faq.php (JSON / serialized).
            $prodFaq = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta(get_post_meta($postId, 'faq', true));
            if (is_array($prodFaq) && !empty($prodFaq)) {
                $rawFaq = $prodFaq;
            }
        }

        if (empty($rawFaq) || !is_array($rawFaq)) {
            return null;
        }

        $questions = [];
        foreach ($rawFaq as $item) {
            if (!is_array($item)) {
                continue;
            }
            // Same key fallbacks as template-parts/product/faq.php.
            $q = (string) ($item['name_question'] ?? ($item['question'] ?? ($item['title'] ?? '')));
            $a = (string) ($item['answer_question'] ?? ($item['answer'] ?? ($item['desc'] ?? '')));

            $q = trim(wp_strip_all_tags($q));
            $a = trim(wp_strip_all_tags($a));

            if ($q !== '' && $a !== '') {
                $questions[] = [
                    '@type'          => 'Question',
                    'name'           => $q,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => $a,
                    ],
                ];
            }
        }

        if (empty($questions)) {
            return null;
        }

        $currentUrl = is_singular() ? get_permalink() : (is_tax() ? get_term_link(get_queried_object_id()) : home_url());
        if (is_wp_error($currentUrl) || !$currentUrl) {
            $currentUrl = home_url();
        }

        $faqNode = [
            '@type'      => 'FAQPage',
            '@id'        => self::nodeId((string) $currentUrl, 'faq'),
            'mainEntity' => $questions,
        ];
        // SEO-R10: on a product the FAQ belongs to the product's ItemPage.
        if (!$isFaqPage && function_exists('is_product') && is_product()) {
            $prodUrl = get_permalink();
            if (is_string($prodUrl) && $prodUrl !== '') {
                $faqNode['isPartOf'] = ['@id' => self::nodeId($prodUrl, 'webpage')];
            }
        }
        return $faqNode;
    }

    /**
     * Append a taxonomy term and its ancestors safely to a BreadcrumbList.
     *
     * @param array<int, array<string, mixed>> $itemList
     */
    protected function appendTermHierarchyToBreadcrumb(array &$itemList, int &$pos, object $term, string $taxonomy): void {
        if (isset($term->term_id)) {
            $ancestors = get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy');
            if (!empty($ancestors)) {
                $ancestors = array_reverse($ancestors);
                foreach ($ancestors as $ancestorId) {
                    $anc = get_term($ancestorId, $taxonomy);
                    if ($anc && !is_wp_error($anc)) {
                        $termLink = get_term_link($anc);
                        if (!is_wp_error($termLink)) {
                            $itemList[] = [
                                '@type'    => 'ListItem',
                                'position' => $pos++,
                                'name'     => $anc->name,
                                'item'     => $termLink,
                            ];
                        }
                    }
                }
            }
        }

        $termLink = get_term_link($term);
        if (!is_wp_error($termLink)) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => $term->name,
                'item'     => $termLink,
            ];
        }
    }

    /**
     * Get BreadcrumbList Schema.
     *
     * @return array<string, mixed>|null
     */
    public function getBreadcrumbSchema(): ?array {
        $itemList = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => __('صفحه اصلی', 'erfansanat'),
                'item'     => home_url('/'),
            ],
        ];

        // One source with the visible breadcrumb (template-parts/common/breadcrumb.php).
        $currentUrl = '';
        $pos        = 2;
        foreach (BreadcrumbTrail::forCurrentRequest() as $entry) {
            $listItem = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => $entry['label'],
            ];
            if ($entry['url'] !== '') {
                $listItem['item'] = $entry['url'];
                $currentUrl       = $entry['url'];
            }
            $itemList[] = $listItem;
        }

        if (count($itemList) <= 1) {
            return null;
        }

        if ($currentUrl === '') {
            $currentUrl = home_url('/');
        }

        // SEO-05: on paged archives the canonical is /page/N/, so the breadcrumb
        // @id and its last item must point at the same paged URL.
        if (!is_singular() && function_exists('is_paged') && is_paged()) {
            $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
            if ($paged > 1) {
                $baseCurrentUrl = (string) preg_replace('#/page/\d+/?$#', '', (string) strtok($currentUrl, '?'));
                $currentUrl = trailingslashit($baseCurrentUrl) . 'page/' . $paged . '/';
                $lastIndex  = count($itemList) - 1;
                if ($lastIndex >= 0 && isset($itemList[$lastIndex]['item'])) {
                    $itemList[$lastIndex]['item'] = $currentUrl;
                }
            }
        }

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => self::nodeId($currentUrl, 'breadcrumb'),
            'itemListElement' => $itemList,
        ];
    }
}
