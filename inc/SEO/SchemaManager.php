<?php
/**
 * SEO & Schema Manager Module.
 * Generates lightweight, compliant JSON-LD structured data for Google & SEOPress.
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

        // Never emit JSON-LD schemas on 404 or search pages
        if (is_404() || is_search()) {
            return;
        }

        // Prevent duplicate Product JSON-LD with WooCommerce core WC_Structured_Data
        if (function_exists('is_product') && is_product()) {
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

        // 2. Website & SearchAction Schema (homepage only)
        if (is_front_page()) {
            $webSchema = $this->getWebsiteSchema();
            if ($webSchema) {
                $graph[] = $webSchema;
            }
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

        // 5. Article Schema & Google-compliant AggregateRating (CreativeWorkSeries) on Single Post
        if (is_singular('post')) {
            $articleSchema = $this->getArticleSchema();
            if ($articleSchema) {
                $graph[] = $articleSchema;
            }
            $postRatingSchema = $this->getPostRatingSchema();
            if ($postRatingSchema) {
                $graph[] = $postRatingSchema;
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
     * Get Organization Schema.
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

        $phone = function_exists('es_option') ? (string) es_option('phone_sales', '09137976915') : '09137976915';
        if (function_exists('es_clean_phone')) {
            $phone = es_clean_phone($phone);
        } else {
            $phone = preg_replace('/[^0-9+]/', '', $phone);
        }

        $email   = function_exists('es_option') ? (string) es_option('email_contact', 'info@erfansanat.com') : 'info@erfansanat.com';
        $address = function_exists('es_option') ? (string) es_option('address_factory', 'اصفهان، شهرک صنعتی برق و الکترونیک') : 'اصفهان، شهرک صنعتی برق و الکترونیک';

        // Logo fallback: replace non-existent logo.png with ese-logo.svg or fallback image
        $logo = function_exists('es_option') ? (string) es_option('logo_image', '') : '';
        if ($logo === '' || str_contains($logo, 'logo.png')) {
            $logo = function_exists('es_asset') ? es_asset('images/ese-logo.svg') : home_url('/assets/images/ese-logo.svg');
        } elseif (!preg_match('#^https?://#i', $logo)) {
            $logo = home_url('/' . ltrim($logo, '/'));
        }

        // Social links (sameAs)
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
            '@type' => 'Organization',
            '@id'   => home_url('/#organization'),
            'name'  => $name,
            'url'   => home_url('/'),
            'logo'  => [
                '@type'   => 'ImageObject',
                '@id'     => home_url('/#logo'),
                'url'     => $logo,
                'caption' => $name,
            ],
            'image' => $logo,
        ];

        if (!empty($phone)) {
            $schema['contactPoint'] = [
                '@type'             => 'ContactPoint',
                'telephone'         => $phone,
                'contactType'       => 'customer service',
                'areaServed'        => 'IR',
                'availableLanguage' => ['Persian', 'English', 'Arabic'],
            ];
        }

        if (!empty($email)) {
            $schema['email'] = $email;
        }

        if (!empty($address)) {
            $postalCode = function_exists('es_option') ? trim((string) es_option('postal_code_factory', '')) : '';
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

        $currency = function_exists('es_option') ? (es_option('schema_price_curr', 'IRR') ?: 'IRR') : 'IRR';
        $orgName  = function_exists('es_option')
            ? (es_option('schema_org_name') ?: es_option('site_title', 'عرفان صنعت اصفهان'))
            : 'عرفان صنعت اصفهان';

        // Image resolution: omit empty array [] if no image
        $image = '';
        $imgId = $product->get_image_id();
        if ($imgId) {
            $image = wp_get_attachment_image_url($imgId, 'full') ?: '';
        }
        if (empty($image) && function_exists('es_fallback_image')) {
            $image = es_fallback_image();
        }

        // Clean description
        $rawDesc = $product->get_short_description() ?: $product->get_description();
        $desc    = wp_strip_all_tags(strip_shortcodes($rawDesc));
        $desc    = trim(preg_replace('/\s+/', ' ', $desc));

        $permalink = get_permalink($product->get_id());
        $schema = [
            '@type'       => 'Product',
            '@id'         => $permalink . '#product',
            'url'         => $permalink,
            'inLanguage'  => 'fa-IR',
            'name'        => $product->get_name(),
            'description' => $desc,
            'sku'         => $product->get_sku() ?: (string) $product->get_id(),
            'brand'       => [
                '@type' => 'Brand',
                'name'  => $orgName,
            ],
        ];

        $catTerms = get_the_terms($product->get_id(), 'product_cat');
        if (!empty($catTerms) && !is_wp_error($catTerms)) {
            $schema['category'] = $catTerms[0]->name;
        }

        if (!empty($image)) {
            $schema['image'] = [$image];
        }

        // GS1 ID / GTIN / MPN
        $gs1Id = get_post_meta($product->get_id(), 'gs1_id', true);
        if (!empty($gs1Id)) {
            $schema['gtin'] = (string) $gs1Id;
        }
        $productId = get_post_meta($product->get_id(), 'product_id', true);
        if (!empty($productId)) {
            $schema['mpn'] = (string) $productId;
        }

        // Check if product is inquiry-only (true_sale === 'false')
        $trueSale = get_post_meta($product->get_id(), 'true_sale', true);
        $isInquiryOnly = ($trueSale === 'false' || $trueSale === '0');

        if (!$isInquiryOnly) {
            if ($product->is_type('variable')) {
                $minPrice = $product->get_variation_price('min');
                $maxPrice = $product->get_variation_price('max');
                if ($minPrice !== '' && $minPrice !== false && (float) $minPrice > 0) {
                    $children = $product->get_children();
                    $schema['offers'] = [
                        '@type'         => 'AggregateOffer',
                        'url'           => $permalink,
                        'priceCurrency' => $currency,
                        'lowPrice'      => (string) $minPrice,
                        'highPrice'     => (string) ($maxPrice ?: $minPrice),
                        'offerCount'    => count($children) ?: 1,
                        'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition' => 'https://schema.org/NewCondition',
                        'seller'        => ['@id' => home_url('/#organization')],
                    ];
                }
            } else {
                $price = $product->get_price();
                if ($price !== '' && $price !== false && (float) $price > 0) {
                    $schema['offers'] = [
                        '@type'         => 'Offer',
                        'url'           => $permalink,
                        'priceCurrency' => $currency,
                        'price'         => (string) $price,
                        'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition' => 'https://schema.org/NewCondition',
                        'seller'        => ['@id' => home_url('/#organization')],
                    ];
                }
            }
        }

        // Collect genuine approved comments/reviews so visible counts & JSON-LD match
        $approvedComments = get_comments([
            'post_id' => $product->get_id(),
            'status'  => 'approve',
            'number'  => 20,
            'orderby' => 'comment_date_gmt',
            'order'   => 'DESC',
        ]);

        $reviewNodes   = [];
        $ratedSum      = 0;
        $ratedCountRaw = 0;

        if (!empty($approvedComments)) {
            foreach ($approvedComments as $commentObj) {
                $cRating = (int) get_comment_meta((int) $commentObj->comment_ID, 'rating', true);
                if ($cRating >= 1 && $cRating <= 5) {
                    $ratedSum += $cRating;
                    $ratedCountRaw++;
                }

                $body = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $commentObj->comment_content)));
                if ($body === '') {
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
                if (count($reviewNodes) >= 10) {
                    break;
                }
            }
        }

        $wcRatingCount = (int) $product->get_rating_count();
        $wcAvgRating   = (float) $product->get_average_rating();

        $finalRatingCount = $wcRatingCount > 0 ? $wcRatingCount : $ratedCountRaw;
        $finalAvgRating   = $wcRatingCount > 0 && $wcAvgRating > 0
            ? $wcAvgRating
            : ($ratedCountRaw > 0 ? ($ratedSum / $ratedCountRaw) : 0.0);

        // Append aggregateRating & review array only when genuine ratings/reviews exist
        if ($finalRatingCount > 0 && $finalAvgRating > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => number_format($finalAvgRating, 1, '.', ''),
                'ratingCount' => $finalRatingCount,
                'reviewCount' => max($finalRatingCount, count($reviewNodes)),
                'bestRating'  => '5',
                'worstRating' => '1',
            ];
        }

        if (!empty($reviewNodes)) {
            $schema['review'] = $reviewNodes;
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

        $title = wp_strip_all_tags(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'));
        $rawDesc = has_excerpt($post) ? get_the_excerpt($post) : wp_strip_all_tags(strip_shortcodes($post->post_content));
        $desc    = mb_substr(trim(preg_replace('/\s+/', ' ', $rawDesc)), 0, 200);

        $thumbId = get_post_thumbnail_id($post);
        $image   = $thumbId ? wp_get_attachment_image_url($thumbId, 'full') : '';

        $schema = [
            '@type'            => 'Article',
            '@id'              => get_permalink($post) . '#article',
            'headline'         => $title,
            'description'      => $desc,
            'inLanguage'       => 'fa-IR',
            'mainEntityOfPage' => get_permalink($post),
            'datePublished'    => get_the_date('c', $post),
            'dateModified'     => get_the_modified_date('c', $post),
            'publisher'        => [
                '@id' => home_url('/#organization'),
            ],
            'author'           => [
                '@type' => 'Person',
                'name'  => get_the_author_meta('display_name', (int) $post->post_author) ?: 'عرفان صنعت اصفهان',
            ],
        ];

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
     * Get Google-compliant AggregateRating Schema (CreativeWorkSeries) for rated blog posts.
     * Google Search Central does not support aggregateRating directly on Article;
     * CreativeWorkSeries is an officially supported Review Snippet item type.
     *
     * @param \WP_Post|null $post
     * @return array<string, mixed>|null
     */
    public function getPostRatingSchema(?\WP_Post $post = null): ?array {
        if (!$post) {
            $post = get_post();
        }

        if (!$post || $post->post_type !== 'post' || !function_exists('es_get_post_rating_stats')) {
            return null;
        }

        $ratingStats = es_get_post_rating_stats((int) $post->ID);
        if ($ratingStats['count'] <= 0 || $ratingStats['average'] <= 0) {
            return null;
        }

        $title = wp_strip_all_tags(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'));
        $url   = get_permalink($post);

        return [
            '@type'           => 'CreativeWorkSeries',
            '@id'             => $url . '#rating',
            'name'            => $title,
            'url'             => $url,
            'aggregateRating' => [
                '@type'       => 'AggregateRating',
                'ratingValue' => number_format((float) $ratingStats['average'], 1, '.', ''),
                'ratingCount' => (int) $ratingStats['count'],
                'bestRating'  => '5',
                'worstRating' => '1',
            ],
        ];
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
        $desc    = mb_substr(trim(preg_replace('/\s+/', ' ', $rawDesc)), 0, 200);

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
            'creator'       => [
                '@id' => home_url('/#organization'),
            ],
        ];

        if (!empty($image)) {
            $schema['image'] = [$image];
        }

        // Add location if city taxonomy exists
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

        if (!$post) {
            $post = get_post();
        }
        $postId = $post ? (int) $post->ID : (int) get_the_ID();

        $rawFaq = null;

        $isFaqPage = false;
        if ($postId > 0) {
            $tpl  = (string) get_post_meta($postId, '_wp_page_template', true);
            $slug = $post ? (string) $post->post_name : (string) get_post_field('post_name', $postId);
            if ($tpl === 'page-templates/page-faq.php' || $slug === 'faq' || (function_exists('is_page_template') && is_page_template('page-templates/page-faq.php'))) {
                $isFaqPage = true;
            }
        }

        if ($isFaqPage) {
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

            if (empty($rawFaq)) {
                $rawFaq = [
                    ['name_question' => 'شرکت دانش‌بنیان عرفان صنعت اصفهان در چه زمینه‌ای فعالیت می‌کند؟', 'answer_question' => 'طراحی، مهندسی و تولید تجهیزات نورپردازی پیشرفته شهری، صنعتی و سیستم‌های هوشمند کنترل روشنایی.'],
                    ['name_question' => 'آیا محصولات شامل گارانتی تعویض هستند؟', 'answer_question' => 'بله، تمامی محصولات تولیدی عرفان صنعت دارای ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش می‌باشند.'],
                ];
            }
        } elseif (is_tax('product_cat')) {
            $termId = get_queried_object_id();
            if ($termId) {
                $catFaq = get_term_meta($termId, 'faq', true);
                if (is_array($catFaq) && !empty($catFaq)) {
                    $rawFaq = $catFaq;
                }
            }
        } elseif (function_exists('is_product') && is_product()) {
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
        if (is_wp_error($currentUrl)) {
            $currentUrl = home_url();
        }

        return [
            '@type'      => 'FAQPage',
            '@id'        => trailingslashit($currentUrl) . '#faq',
            'mainEntity' => $questions,
        ];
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
                'name'     => 'صفحه اصلی',
                'item'     => home_url('/'),
            ],
        ];

        $pos = 2;

        if (function_exists('is_product') && is_product()) {
            $shopId  = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $shopUrl = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'فروشگاه',
                'item'     => $shopUrl,
            ];

            $terms = get_the_terms(get_the_ID(), 'product_cat');
            if (!empty($terms) && !is_wp_error($terms)) {
                $mainTerm = reset($terms);
                if ($mainTerm && isset($mainTerm->term_id)) {
                    $ancestors = get_ancestors($mainTerm->term_id, 'product_cat', 'taxonomy');
                    if (!empty($ancestors)) {
                        $ancestors = array_reverse($ancestors);
                        foreach ($ancestors as $ancestorId) {
                            $anc = get_term($ancestorId, 'product_cat');
                            if ($anc && !is_wp_error($anc)) {
                                $itemList[] = [
                                    '@type'    => 'ListItem',
                                    'position' => $pos++,
                                    'name'     => $anc->name,
                                    'item'     => get_term_link($anc),
                                ];
                            }
                        }
                    }

                    $termLink = get_term_link($mainTerm);
                    if (!is_wp_error($termLink)) {
                        $itemList[] = [
                            '@type'    => 'ListItem',
                            'position' => $pos++,
                            'name'     => $mainTerm->name,
                            'item'     => $termLink,
                        ];
                    }
                }
            }

            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => get_permalink(),
            ];
        } elseif (is_singular('projects')) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'پروژه‌ها',
                'item'     => get_post_type_archive_link('projects') ?: home_url('/projects/'),
            ];

            $ptTerms = get_the_terms(get_the_ID(), 'project_type');
            if (!empty($ptTerms) && !is_wp_error($ptTerms)) {
                $pt = reset($ptTerms);
                if ($pt && !is_wp_error(get_term_link($pt))) {
                    $itemList[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => $pt->name,
                        'item'     => get_term_link($pt),
                    ];
                }
            }

            $cityTerms = get_the_terms(get_the_ID(), 'city');
            if (!empty($cityTerms) && !is_wp_error($cityTerms)) {
                $ct = reset($cityTerms);
                if ($ct && !is_wp_error(get_term_link($ct))) {
                    $itemList[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => $ct->name,
                        'item'     => get_term_link($ct),
                    ];
                }
            }

            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => get_permalink(),
            ];
        } elseif (is_singular('post')) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];

            $cats = get_the_category(get_the_ID());
            if (!empty($cats) && !is_wp_error($cats)) {
                $mainCat = reset($cats);
                if ($mainCat && isset($mainCat->term_id)) {
                    $ancestors = get_ancestors($mainCat->term_id, 'category', 'taxonomy');
                    if (!empty($ancestors)) {
                        $ancestors = array_reverse($ancestors);
                        foreach ($ancestors as $ancestorId) {
                            $anc = get_term($ancestorId, 'category');
                            if ($anc && !is_wp_error($anc)) {
                                $itemList[] = [
                                    '@type'    => 'ListItem',
                                    'position' => $pos++,
                                    'name'     => $anc->name,
                                    'item'     => get_term_link($anc),
                                ];
                            }
                        }
                    }

                    $catLink = get_term_link($mainCat);
                    if (!is_wp_error($catLink)) {
                        $itemList[] = [
                            '@type'    => 'ListItem',
                            'position' => $pos++,
                            'name'     => $mainCat->name,
                            'item'     => $catLink,
                        ];
                    }
                }
            }

            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => get_permalink(),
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

            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8')),
                'item'     => get_permalink(),
            ];
        } elseif (function_exists('is_shop') && is_shop()) {
            $shopId  = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $shopUrl = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => 'فروشگاه',
                'item'     => $shopUrl,
            ];
        } elseif (is_tax('product_cat')) {
            $shopId  = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $shopUrl = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'فروشگاه',
                'item'     => $shopUrl,
            ];

            $term = get_queried_object();
            if ($term && !is_wp_error($term) && isset($term->term_id)) {
                $ancestors = get_ancestors($term->term_id, 'product_cat', 'taxonomy');
                if (!empty($ancestors)) {
                    $ancestors = array_reverse($ancestors);
                    foreach ($ancestors as $ancestorId) {
                        $anc = get_term($ancestorId, 'product_cat');
                        if ($anc && !is_wp_error($anc)) {
                            $itemList[] = [
                                '@type'    => 'ListItem',
                                'position' => $pos++,
                                'name'     => $anc->name,
                                'item'     => get_term_link($anc),
                            ];
                        }
                    }
                }
                $itemList[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos,
                    'name'     => $term->name,
                    'item'     => get_term_link($term),
                ];
            }
        } elseif (is_post_type_archive('projects')) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => 'پروژه‌ها',
                'item'     => get_post_type_archive_link('projects') ?: home_url('/projects/'),
            ];
        } elseif (is_tax('project_type') || is_tax('city')) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'پروژه‌ها',
                'item'     => get_post_type_archive_link('projects') ?: home_url('/projects/'),
            ];
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $itemList[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos,
                    'name'     => $term->name,
                    'item'     => get_term_link($term),
                ];
            }
        } elseif (is_home() && !is_front_page()) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];
        } elseif (is_category()) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];

            $term = get_queried_object();
            if ($term && !is_wp_error($term) && isset($term->term_id)) {
                $ancestors = get_ancestors($term->term_id, 'category', 'taxonomy');
                if (!empty($ancestors)) {
                    $ancestors = array_reverse($ancestors);
                    foreach ($ancestors as $ancestorId) {
                        $anc = get_term($ancestorId, 'category');
                        if ($anc && !is_wp_error($anc)) {
                            $itemList[] = [
                                '@type'    => 'ListItem',
                                'position' => $pos++,
                                'name'     => $anc->name,
                                'item'     => get_term_link($anc),
                            ];
                        }
                    }
                }
                $itemList[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos,
                    'name'     => $term->name,
                    'item'     => get_term_link($term),
                ];
            }
        } elseif (is_tag()) {
            $blogUrl = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => 'وبلاگ',
                'item'     => $blogUrl,
            ];
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $itemList[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos,
                    'name'     => $term->name,
                    'item'     => get_term_link($term),
                ];
            }
        } elseif (is_archive()) {
            $itemList[] = [
                '@type'    => 'ListItem',
                'position' => $pos,
                'name'     => wp_strip_all_tags(get_the_archive_title()),
                'item'     => home_url(add_query_arg([], $GLOBALS['wp']->request ? '/' . $GLOBALS['wp']->request . '/' : '/')),
            ];
        }

        if (count($itemList) <= 1) {
            return null;
        }

        $currentUrl = is_singular() ? get_permalink() : (is_tax() || is_category() || is_tag() ? get_term_link(get_queried_object_id()) : home_url());
        if (is_wp_error($currentUrl)) {
            $currentUrl = home_url();
        }

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => trailingslashit($currentUrl) . '#breadcrumb',
            'itemListElement' => $itemList,
        ];
    }
}
