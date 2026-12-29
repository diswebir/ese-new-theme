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
     * Output JSON-LD Schemas in head.
     */
    public function outputJsonLdSchemas(): void {
        if (function_exists('es_is_on') && !es_is_on('schema_enable', true)) {
            return;
        }

        $seoPluginActive = self::isExternalSeoActive();
        if (!apply_filters('erfansanat_enable_schema', !$seoPluginActive)) {
            return;
        }

        // Never emit JSON-LD schemas on 404, search, WooCommerce transactional pages, or noindex requests
        if (is_404()
            || is_search()
            || (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page())
            || MetaManager::isNoindexRequest()) {
            return;
        }

        // Prevent duplicate WooCommerce WC_Structured_Data on all WooCommerce pages (shop, category, product)
        if (function_exists('is_woocommerce') && is_woocommerce()) {
            if (function_exists('WC') && WC() && isset(WC()->structured_data)) {
                remove_action('wp_footer', [WC()->structured_data, 'output_structured_data'], 10);
            }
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

        // 3. BreadcrumbList Schema on all pages except front page
        if (!is_front_page()) {
            $breadcrumbSchema = $this->getBreadcrumbSchema();
            if ($breadcrumbSchema) {
                $graph[] = $breadcrumbSchema;
            }
        }

        // 4. Product Schema on Single Product
        if (function_exists('is_product') && is_product()) {
            $productSchema = $this->getProductSchema();
            if ($productSchema) {
                $graph[] = $productSchema;
            }
        }

        // 5. Article Schema on Single Post (no CreativeWorkSeries rating spam)
        if (is_singular('post')) {
            $articleSchema = $this->getArticleSchema();
            if ($articleSchema) {
                $graph[] = $articleSchema;
            }
        }

        // 6. CreativeWork Schema on Single Projects
        if (is_singular('projects')) {
            $creativeWorkSchema = $this->getCreativeWorkSchema();
            if ($creativeWorkSchema) {
                $graph[] = $creativeWorkSchema;
            }
        }

        // 7. FAQPage Schema (page-faq, product_cat, single-product)
        $faqSchema = $this->getFaqSchema();
        if ($faqSchema) {
            $graph[] = $faqSchema;
        }

        // 8. ContactPage Schema on Contact template
        if (is_page_template(['page-templates/contact.php', 'page-templates/page-contact.php']) || is_page('contact')) {
            $graph[] = $this->getContactPageSchema();
        }

        // 9. AboutPage Schema on About template
        if (is_page_template('page-templates/page-about.php') || is_page('about')) {
            $graph[] = $this->getAboutPageSchema();
        }

        // 10. JobPosting Schemas on Recruitment template (only with a visible jobs list)
        if ((is_page_template('page-templates/page-recruitment.php') || is_page('recruitment'))
            && (!function_exists('es_is_on') || es_is_on('recruit_jobs_enabled', true))) {
            foreach ($this->getJobPostingSchemas() as $jobNode) {
                $graph[] = $jobNode;
            }
        }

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
            echo '<script type="application/ld+json">' . $json . "</script>\n";
        }
    }

    /**
     * Get Organization Schema (with raster logo + GEO entity signals).
     *
     * @return array<string, mixed>
     */
    public function getOrganizationSchema(): array {
        $name = function_exists('es_option')
            ? (es_option('schema_org_name') ?: es_option('site_title', 'شرکت دانش‌بنیان عرفان صنعت اصفهان'))
            : get_bloginfo('name');
        if (empty($name)) {
            $name = 'شرکت دانش‌بنیان عرفان صنعت اصفهان';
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
        $address = function_exists('es_option') ? (string) es_option('address_factory', 'اصفهان، شهرک صنعتی برق و الکترونیک') : 'اصفهان، شهرک صنعتی برق و الکترونیک';
        $desc    = function_exists('es_option') ? (string) es_option('site_tagline', '') : '';
        if ($desc === '') {
            $desc = 'شرکت دانش‌بنیان عرفان صنعت اصفهان؛ طراح و تولیدکننده تجهیزات نورپردازی شهری، درخت نوری هوشمند، پوینت لایت و ریسه‌های صنعتی IP68 از سال ۱۳۷۸.';
        }

        // Raster logo required by Google Search Central (SVG is rejected for Organization.logo)
        $logo = function_exists('es_option') ? (string) es_option('logo_image', '') : '';
        $logoWidth  = 0;
        $logoHeight = 0;

        if ($logo !== '' && is_numeric($logo)) {
            $src = wp_get_attachment_image_src((int) $logo, 'full');
            if (is_array($src) && !empty($src[0])) {
                $logo       = (string) $src[0];
                $logoWidth  = (int) ($src[1] ?? 0);
                $logoHeight = (int) ($src[2] ?? 0);
            } else {
                $logo = '';
            }
        }

        if ($logo === '') {
            $optLogo = '';
            if ($optLogo !== '' && is_numeric($optLogo)) {
                $src = wp_get_attachment_image_src((int) $optLogo, 'full');
                if (is_array($src) && !empty($src[0])) {
                    $candidateLogo = (string) $src[0];
                    if (!str_contains($candidateLogo, 'logo.png') && !str_ends_with(strtolower((string) strtok($candidateLogo, '?')), '.svg')) {
                        $logo       = $candidateLogo;
                        $logoWidth  = (int) ($src[1] ?? 0);
                        $logoHeight = (int) ($src[2] ?? 0);
                    }
                }
            } elseif ($optLogo !== '' && !str_contains($optLogo, 'logo.png') && !str_ends_with(strtolower($optLogo), '.svg')) {
                $logo = $optLogo;
            }
        }

        if ($logo !== '' && str_ends_with(strtolower((string) strtok($logo, '?')), '.svg')) {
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
            'areaServed'   => 'IR',
            'knowsAbout'   => [
                'نورپردازی شهری',
                'المان‌های نوری',
                'درخت نوری هوشمند',
                'پوینت لایت پیکسل',
                'ریسه LED ضدآب IP68',
                'والواشر نمای ساختمان',
            ],
        ];

        // Only a genuine raster logo is published (SEO-08); no photo stand-in.
        if ($logo !== '') {
            $schema['logo'] = [
                '@type'   => 'ImageObject',
                '@id'     => home_url('/#logo'),
                'url'     => $logo,
                'caption' => $name,
            ];
            if ($logoWidth > 0 && $logoHeight > 0) {
                $schema['logo']['width']  = $logoWidth;
                $schema['logo']['height'] = $logoHeight;
            }
            $schema['image'] = $logo;
        }

        if (!empty($phone)) {
            $schema['contactPoint'] = [
                '@type'             => 'ContactPoint',
                'telephone'         => $phone,
                'contactType'       => 'customer service',
                'areaServed'        => 'IR',
                'availableLanguage' => ['fa'],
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
            ? ((string) es_option('contact_hero_title', '') ?: 'تماس با ما')
            : 'تماس با ما';
        $desc = function_exists('es_option')
            ? (string) es_option('contact_hero_desc', '')
            : '';

        $node = [
            '@type'       => 'ContactPage',
            '@id'         => trailingslashit($url) . '#webpage',
            'url'         => $url,
            'name'        => $name,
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
            ? ((string) es_option('about_hero_title', '') ?: 'درباره شرکت دانش‌بنیان عرفان صنعت اصفهان')
            : 'درباره شرکت دانش‌بنیان عرفان صنعت اصفهان';
        $desc = function_exists('es_option')
            ? (string) es_option('about_hero_desc', '')
            : '';

        $node = [
            '@type'      => 'AboutPage',
            '@id'        => trailingslashit($url) . '#webpage',
            'url'        => $url,
            'name'       => wp_strip_all_tags($name),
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
            $name   = 'فروشگاه تجهیزات نورپردازی شهری و صنعتی';
        } elseif (is_post_type_archive('projects')) {
            $url  = get_post_type_archive_link('projects') ?: home_url('/projects/');
            $name = 'پروژه‌های نورپردازی شهری و صنعتی';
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
            $name = 'وبلاگ و مقالات تخصصی عرفان صنعت';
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
            '@id'        => trailingslashit($url) . '#collection',
            'url'        => $url,
            'name'       => wp_strip_all_tags($name),
            'isPartOf'   => ['@id' => home_url('/#website')],
            'inLanguage' => 'fa-IR',
        ];
    }

    /**
     * Get JobPosting Schemas for the Recruitment template.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getJobPostingSchemas(): array {
        if (function_exists('es_is_on') && !es_is_on('recruit_jobs_enabled', true)) {
            return [];
        }
        $defaultJobs = [
            [
                'title' => 'مهندس الکترونیک و میکروکنترلر (R&D)',
                'desc'  => 'تسلط بر طراحی مدارهای دیجیتال، برنامه‌نویسی STM32 / ARM و پروتکل‌های نوری DMX512 و SPI.',
            ],
            [
                'title' => 'کارشناس فروش سازمانی و مناقصات',
                'desc'  => 'آشنا با سامانه تدارکات الکترونیکی دولت (ستاد)، فرآیندهای مناقصات شهرداری‌ها و روابط عمومی قوی.',
            ],
            [
                'title' => 'تکنسین مونتاژ و کنترل کیفیت (QC)',
                'desc'  => 'آشنا با مونتاژ بردهای الکترونیکی، آزمون‌های تست عایق IP68 و استانداردسازی صنعتی.',
            ],
        ];
        $jobs = function_exists('es_resolve_repeater_rows')
            ? es_resolve_repeater_rows('recruit_jobs', $defaultJobs)
            : (function_exists('es_rows') ? es_rows('recruit_jobs') : []);
        if (empty($jobs)) {
            return [];
        }

        $postedDate = is_singular() ? get_the_date('Y-m-d') : gmdate('Y-m-d');
        $out = [];
        foreach ($jobs as $job) {
            $title = trim((string) ($job['title'] ?? ''));
            $desc  = trim((string) ($job['desc'] ?? ''));
            if ($title === '' || $desc === '') {
                continue;
            }
            $out[] = [
                '@type'              => 'JobPosting',
                'title'              => wp_strip_all_tags($title),
                'description'        => wp_strip_all_tags($desc),
                'datePosted'         => $postedDate,
                // SEO-13: Google expects validThrough on JobPosting; keep a rolling window.
                'validThrough'       => gmdate('Y-m-d', strtotime('+90 days')),
                'employmentType'     => 'FULL_TIME',
                'identifier'         => [
                    '@type' => 'PropertyValue',
                    'name'  => 'ErfanSanat',
                    'value' => md5($title . $postedDate),
                ],
                'hiringOrganization' => ['@id' => home_url('/#organization')],
                'jobLocation'        => [
                    '@type'   => 'Place',
                    'address' => [
                        '@type'           => 'PostalAddress',
                        'addressRegion'   => 'Isfahan',
                        'addressCountry'  => 'IR',
                    ],
                ],
            ];
        }

        return $out;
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
            $name = 'عرفان صنعت اصفهان';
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
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => home_url('/?s={search_term_string}'),
                ],
                'query-input' => 'required name=search_term_string',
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
            ? (es_option('schema_org_name') ?: es_option('site_title', 'عرفان صنعت اصفهان'))
            : 'عرفان صنعت اصفهان';

        // Collect primary + gallery images
        $images = [];
        $imgId = $product->get_image_id();
        if ($imgId) {
            $primaryUrl = wp_get_attachment_image_url($imgId, 'full');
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
            '@id'        => $permalink . '#product',
            'url'        => $permalink,
            'inLanguage' => 'fa-IR',
            'name'       => $product->get_name(),
            'brand'      => [
                '@type' => 'Brand',
                'name'  => $brandName,
            ],
        ];

        if ($desc !== '') {
            $schema['description'] = $desc;
        }

        $catTerms = get_the_terms($product->get_id(), 'product_cat');
        if (!empty($catTerms) && !is_wp_error($catTerms)) {
            $schema['category'] = $catTerms[0]->name;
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

        if (!$hidePrices && !$catalogMode && !$isInquiryOnly) {
            if ($product->is_type('variable')) {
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
        }

        // Collect genuine approved top-level reviews (capped & meta-primed to avoid N+1 commentmeta queries)
        $approvedComments = $product->get_id() > 0 ? get_comments([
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

                $authorName = trim((string) $commentObj->comment_author) ?: 'خریدار محصول';
                $reviewNode = [
                    '@type'         => 'Review',
                    '@id'           => $permalink . '#review-' . (int) $commentObj->comment_ID,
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

        if ($finalRatingCount > 0 && $finalAvgRating > 0) {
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

        // An inquiry-only product legitimately has no offer. The bare Product node
        // still tells Google and AI engines name/brand/gtin/image, while a
        // fabricated offer would be a structured-data violation (SEO-06).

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
        $title     = wp_strip_all_tags(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'));
        $rawDesc   = has_excerpt($post) ? get_the_excerpt($post) : wp_strip_all_tags(strip_shortcodes($post->post_content));
        $desc      = mb_substr(trim((string) preg_replace('/\s+/', ' ', $rawDesc)), 0, 200);
        $wordCount = count(preg_split('/\s+/u', trim(wp_strip_all_tags(strip_shortcodes($post->post_content))), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $thumbId = get_post_thumbnail_id($post);
        $image   = $thumbId ? wp_get_attachment_image_url($thumbId, 'full') : '';
        if (empty($image) && function_exists('es_fallback_image')) {
            $image = es_fallback_image();
        }

        $authorId   = (int) $post->post_author;
        $authorName = get_the_author_meta('display_name', $authorId) ?: 'عرفان صنعت اصفهان';
        // SEO-16: author archives are noindex, so the entity links to the About page.
        $authorUrl  = function_exists('es_get_page_url') ? es_get_page_url('about') : home_url('/about/');

        $schema = [
            '@type'            => 'Article',
            '@id'              => $permalink . '#article',
            'headline'         => $title,
            'description'      => $desc,
            'inLanguage'       => 'fa-IR',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $permalink,
            ],
            'datePublished'    => get_the_date('c', $post),
            'dateModified'     => get_the_modified_date('c', $post),
            'publisher'        => [
                '@id' => home_url('/#organization'),
            ],
            'author'           => [
                '@type' => 'Person',
                'name'  => $authorName,
                'url'   => $authorUrl ?: home_url('/about/'),
            ],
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

        $title = wp_strip_all_tags(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'));
        $rawDesc = has_excerpt($post) ? get_the_excerpt($post) : wp_strip_all_tags(strip_shortcodes($post->post_content));
        $desc    = mb_substr(trim((string) preg_replace('/\s+/', ' ', $rawDesc)), 0, 200);

        $thumbId = get_post_thumbnail_id($post);
        $image   = $thumbId ? wp_get_attachment_image_url($thumbId, 'full') : '';

        $schema = [
            '@type'         => 'CreativeWork',
            '@id'           => get_permalink($post) . '#creativework',
            'name'          => $title,
            'headline'      => $title,
            'description'   => $desc,
            'inLanguage'    => 'fa-IR',
            'url'           => get_permalink($post),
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
                $postFaq = get_post_meta($postId, 'faq', true);
                if (is_array($postFaq) && !empty($postFaq)) {
                    $rawFaq = $postFaq;
                }
            }

            // No hardcoded FAQ fallback: schema must only describe visible content.
        } elseif (is_tax('product_cat')) {
            // SEO-10: the archive renders its FAQ block on page 1 only.
            if (function_exists('is_paged') && is_paged()) {
                return null;
            }
            $termId = get_queried_object_id();
            if ($termId) {
                $catFaq = get_term_meta($termId, 'faq', true);
                if (is_array($catFaq) && !empty($catFaq)) {
                    $rawFaq = $catFaq;
                }
            }
        } elseif (function_exists('is_product') && is_product()) {
            // SEO-10: never emit FAQPage for a FAQ block the template does not render.
            if (function_exists('es_is_on') && !es_is_on('spd_faq_enabled', true)) {
                return null;
            }
            $prodFaq = get_post_meta($postId, 'faq', true);
            if (is_array($prodFaq) && !empty($prodFaq)) {
                $rawFaq = $prodFaq;
            }
        }

        if (empty($rawFaq) || !is_array($rawFaq)) {
            return null;
        }

        $questions = [];
        foreach ($rawFaq as $item) {
            $q = '';
            $a = '';
            if (isset($item['name_question'])) {
                $q = (string) $item['name_question'];
                $a = (string) ($item['answer_question'] ?? '');
            } elseif (isset($item['question'])) {
                $q = (string) $item['question'];
                $a = (string) ($item['answer'] ?? '');
            }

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

        return [
            '@type'      => 'FAQPage',
            '@id'        => trailingslashit((string) $currentUrl) . '#faq',
            'mainEntity' => $questions,
        ];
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
    /**
     * Visible breadcrumb items (without Home) from the same chain the
     * BreadcrumbList schema uses, so the two can never diverge.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function getBreadcrumbItems(): array {
        $schema = (new self())->getBreadcrumbSchema();
        $items = [];
        foreach ((array) ($schema['itemListElement'] ?? []) as $element) {
            if ((int) ($element['position'] ?? 0) <= 1) {
                continue;
            }
            $items[] = [
                'label' => (string) ($element['name'] ?? ''),
                'url'   => (string) ($element['item'] ?? ''),
            ];
        }
        // Last item is the current page: no link, aria-current in the component.
        if (!empty($items)) {
            $items[count($items) - 1]['url'] = '';
        }
        return $items;
    }

    public function getBreadcrumbSchema(): ?array {
        $itemList = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'صفحه اصلی',
                'item'     => home_url('/'),
            ],
        ];

        $pos        = 2;
        $currentUrl = '';

        if (function_exists('is_product') && is_product()) {
            $shopId  = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $shopUrl = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'فروشگاه محصولات',
                'item'     => $shopUrl,
            ];

            $terms = get_the_terms(get_the_ID(), 'product_cat');
            if (!empty($terms) && !is_wp_error($terms)) {
                $mainTerm = reset($terms);
                if ($mainTerm) {
                    $this->appendTermHierarchyToBreadcrumb($itemList, $pos, $mainTerm, 'product_cat');
                }
            }

            $currentUrl = (string) get_permalink();
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => $currentUrl,
            ];
        } elseif (is_singular('projects')) {
            $projArcUrl = get_post_type_archive_link('projects') ?: home_url('/projects/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'پروژه‌ها',
                'item'     => $projArcUrl,
            ];

            $ptTerms = get_the_terms(get_the_ID(), 'project_type');
            if (!empty($ptTerms) && !is_wp_error($ptTerms)) {
                $pt = reset($ptTerms);
                if ($pt) {
                    $this->appendTermHierarchyToBreadcrumb($itemList, $pos, $pt, 'project_type');
                }
            }

            $currentUrl = (string) get_permalink();
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => $currentUrl,
            ];
        } elseif (is_singular('post')) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/blog/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];

            $cats = get_the_category(get_the_ID());
            if (!empty($cats) && !is_wp_error($cats)) {
                $mainCat = reset($cats);
                if ($mainCat) {
                    $this->appendTermHierarchyToBreadcrumb($itemList, $pos, $mainCat, 'category');
                }
            }

            $currentUrl = (string) get_permalink();
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => $currentUrl,
            ];
        } elseif (is_page()) {
            $ancestors = get_post_ancestors(get_the_ID());
            if (!empty($ancestors)) {
                $ancestors = array_reverse($ancestors);
                foreach ($ancestors as $ancestorId) {
                    $itemList[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => wp_strip_all_tags(html_entity_decode(get_the_title($ancestorId), ENT_QUOTES, 'UTF-8')),
                        'item'     => get_permalink($ancestorId),
                    ];
                }
            }

            $currentUrl = (string) get_permalink();
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => $currentUrl,
            ];
        } elseif (function_exists('is_shop') && is_shop()) {
            $shopId     = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $currentUrl = $shopId > 0 ? (string) get_permalink($shopId) : home_url('/shop/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => 'فروشگاه محصولات',
                'item'     => $currentUrl,
            ];
        } elseif (is_tax('product_cat')) {
            $shopId  = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $shopUrl = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'فروشگاه محصولات',
                'item'     => $shopUrl,
            ];

            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $this->appendTermHierarchyToBreadcrumb($itemList, $pos, $term, 'product_cat');
                $tLink = get_term_link($term);
                $currentUrl = !is_wp_error($tLink) ? (string) $tLink : $shopUrl;
            }
        } elseif (is_post_type_archive('projects')) {
            $currentUrl = get_post_type_archive_link('projects') ?: home_url('/projects/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => 'پروژه‌ها',
                'item'     => $currentUrl,
            ];
        } elseif (is_tax('project_type') || is_tax('city')) {
            $projUrl = get_post_type_archive_link('projects') ?: home_url('/projects/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'پروژه‌ها',
                'item'     => $projUrl,
            ];
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $taxName = is_tax('project_type') ? 'project_type' : 'city';
                $this->appendTermHierarchyToBreadcrumb($itemList, $pos, $term, $taxName);
                $tLink = get_term_link($term);
                $currentUrl = !is_wp_error($tLink) ? (string) $tLink : $projUrl;
            }
        } elseif (is_home() && !is_front_page()) {
            $currentUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/blog/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => 'وبلاگ',
                'item'     => $currentUrl,
            ];
        } elseif (is_category()) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/blog/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];

            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $this->appendTermHierarchyToBreadcrumb($itemList, $pos, $term, 'category');
                $tLink = get_term_link($term);
                $currentUrl = !is_wp_error($tLink) ? (string) $tLink : $blogUrl;
            }
        } elseif (is_tag()) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/blog/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $termLink = get_term_link($term);
                if (!is_wp_error($termLink)) {
                    $currentUrl = (string) $termLink;
                    $itemList[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos,
                        'name'     => $term->name,
                        'item'     => $currentUrl,
                    ];
                }
            }
        } elseif (is_archive()) {
            $req = isset($GLOBALS['wp']->request) ? trim((string) $GLOBALS['wp']->request, '/') : '';
            $req = (string) preg_replace('#(?:^|/)page/\d+$#', '', $req);
            $currentUrl = home_url($req !== '' ? '/' . $req . '/' : '/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(get_the_archive_title()),
                'item'     => $currentUrl,
            ];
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
            '@id'             => trailingslashit($currentUrl) . '#breadcrumb',
            'itemListElement' => $itemList,
        ];
    }
}
