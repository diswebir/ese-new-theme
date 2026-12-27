<?php
/**
 * Live AJAX Search Handler (Native Replacement for JetSearch).
 *
 * @package ErfanSanat\Theme\Ajax
 */

namespace ErfanSanat\Theme\Ajax;

defined('ABSPATH') || exit;

class SearchHandler {

    /**
     * Initialize live search AJAX hooks.
     */
    public static function init(): void {
        $instance = new self();
        add_action('wp_ajax_es_live_search', [$instance, 'handleLiveSearch']);
        add_action('wp_ajax_nopriv_es_live_search', [$instance, 'handleLiveSearch']);
    }

    /**
     * Normalize Persian characters to standardized forms.
     */
    public static function normalizePersian(string $text): string {
        $map = [
            'ي' => 'ی',
            'ى' => 'ی',
            'ك' => 'ک',
            'ة' => 'ه',
            'أ' => 'ا',
            'إ' => 'ا',
            'ؤ' => 'و',
            'ئ' => 'ی',
            "\xE2\x80\x8C" => ' ', // Zero-width non-joiner
            "\xC2\xA0"     => ' ', // Non-breaking space
        ];
        return trim(strtr($text, $map));
    }

    /**
     * Generate bounded search variants for Persian fuzzy matching (آ ↔ ا, ی ↔ ي, ک ↔ ك).
     *
     * @param string $term
     * @return array<int, string>
     */
    public static function getSearchVariants(string $term): array {
        $term     = mb_substr(trim($term), 0, 80);
        $variants = [$term];

        $norm = self::normalizePersian($term);
        if ($norm !== '' && !in_array($norm, $variants, true)) {
            $variants[] = $norm;
        }

        // Handle initial Alef Kolah (آ vs ا) - e.g. ارتام ↔ آرتام
        $firstChar = mb_substr($norm, 0, 1);
        $rest      = mb_substr($norm, 1);
        if ($firstChar === 'ا') {
            $variants[] = 'آ' . $rest;
        } elseif ($firstChar === 'آ') {
            $variants[] = 'ا' . $rest;
        }

        // Limited Arabic/Persian character variant for DB LIKE
        $arabicAlt = strtr($norm, ['ی' => 'ي', 'ک' => 'ك', 'آ' => 'ا']);
        if ($arabicAlt !== '' && !in_array($arabicAlt, $variants, true)) {
            $variants[] = $arabicAlt;
        }

        return array_slice(array_values(array_unique(array_filter($variants))), 0, 5);
    }

    /**
     * Filter WP_Query WHERE clause to match across bounded Persian search variants.
     */
    public function filterPostsSearchByVariants(string $search, \WP_Query $wp_query): string {
        $variants = $wp_query->get('es_search_variants');
        if (empty($variants) || !is_array($variants)) {
            return $search;
        }

        global $wpdb;
        $conditions = [];

        foreach ($variants as $v) {
            if (!is_string($v) || mb_strlen($v) < 2) {
                continue;
            }
            $like = '%' . $wpdb->esc_like($v) . '%';
            $conditions[] = $wpdb->prepare("({$wpdb->posts}.post_title LIKE %s)", $like);
            $conditions[] = $wpdb->prepare("({$wpdb->posts}.post_excerpt LIKE %s)", $like);
        }

        if (empty($conditions)) {
            return $search;
        }

        return ' AND (' . implode(' OR ', $conditions) . ') ';
    }

    /**
     * Build WP_Query arguments for live product search, honoring visibility and out-of-stock settings.
     *
     * @param array<int, string> $variants Bounded Persian search variants.
     * @return array<string, mixed>
     */
    public static function buildProductQueryArgs(array $variants): array {
        $prodArgs = [
            'post_type'          => 'product',
            'post_status'        => 'publish',
            'has_password'       => false,
            'posts_per_page'     => 6,
            'no_found_rows'      => true,
            'es_search_variants' => $variants,
            'suppress_filters'   => false,
        ];

        if (function_exists('wc_get_product_visibility_term_ids')) {
            $visIds = wc_get_product_visibility_term_ids();
            $hiddenTerms = array_values(array_filter([
                $visIds['exclude-from-search'] ?? 0,
            ]));
            if (!empty($hiddenTerms)) {
                $prodArgs['tax_query'] = [[
                    'taxonomy' => 'product_visibility',
                    'field'    => 'term_taxonomy_id',
                    'terms'    => array_map('intval', $hiddenTerms),
                    'operator' => 'NOT IN',
                ]];
            }
        }

        if (function_exists('es_is_on') && es_is_on('shop_hide_out_of_stock', false)) {
            $prodArgs['meta_query'] = [[
                'key'     => '_stock_status',
                'value'   => 'outofstock',
                'compare' => '!=',
            ]];
        }

        return $prodArgs;
    }

    /**
     * Format product price label for live search results without leaking hidden or inquiry prices.
     *
     * @param int         $productId Product ID.
     * @param object|null $product   Optional product instance.
     */
    public static function formatProductSearchPrice(int $productId, ?object $product): string {
        if (class_exists('\ErfanSanat\Theme\WooCommerce\ShopManager')) {
            return \ErfanSanat\Theme\WooCommerce\ShopManager::formatCompactProductPrice(
                $productId,
                $product,
                __('استعلامی', 'erfansanat')
            );
        }

        return __('استعلامی', 'erfansanat');
    }

    /**
     * Handle incoming AJAX live search request.
     */
    public function handleLiveSearch(): void {
        $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
            ? sanitize_text_field(wp_unslash($_POST['nonce']))
            : (isset($_SERVER['HTTP_X_WP_NONCE']) && is_string($_SERVER['HTTP_X_WP_NONCE'])
                ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WP_NONCE']))
                : '');

        if ($nonce === '' || (!wp_verify_nonce($nonce, 'es_ajax_nonce') && !wp_verify_nonce($nonce, 'erfansanat_nonce'))) {
            wp_send_json_error(['message' => __('نشست امنیتی نامعتبر است.', 'erfansanat')], 403);
        }

        $ip = function_exists('es_get_client_ip')
            ? es_get_client_ip()
            : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $rateKey = 'rl_src_' . md5($ip);
        if (class_exists('\ErfanSanat\Theme\Core\CacheManager')) {
            $hits = \ErfanSanat\Theme\Core\CacheManager::increment($rateKey, MINUTE_IN_SECONDS);
            if ($hits > 60) {
                wp_send_json_error(['message' => __('تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی صبر کنید.', 'erfansanat')], 429);
            }
        } else {
            $hits = (int) get_transient('es_src_rl_' . md5($ip));
            if ($hits >= 60) {
                wp_send_json_error(['message' => __('تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی صبر کنید.', 'erfansanat')], 429);
            }
            set_transient('es_src_rl_' . md5($ip), $hits + 1, MINUTE_IN_SECONDS);
        }

        $term = isset($_POST['term'])
            ? sanitize_text_field(wp_unslash($_POST['term']))
            : (isset($_GET['term']) ? sanitize_text_field(wp_unslash($_GET['term'])) : '');

        // Strict 3-character threshold
        if (mb_strlen($term) < 3) {
            wp_send_json_success([
                'results'  => [],
                'products' => [],
                'projects' => [],
                'posts'    => [],
                'count'    => 0,
                'term'     => $term,
            ]);
        }

        $scopeRaw = isset($_POST['scope'])
            ? sanitize_key(wp_unslash($_POST['scope']))
            : (isset($_GET['scope']) ? sanitize_key(wp_unslash($_GET['scope'])) : (function_exists('es_opt') ? (string) es_opt('header_search_scope', 'all') : 'all'));
        $scope = in_array($scopeRaw, ['all', 'products', 'projects'], true) ? $scopeRaw : 'all';

        // Object Cache (Redis / Memcached) lookup for repeated live-search terms
        $canCacheSearch = class_exists('\ErfanSanat\Theme\Core\CacheManager')
            && (!function_exists('es_is_on') || es_is_on('perf_object_cache_search', true));
        $searchCacheKey = '';
        if ($canCacheSearch) {
            $normTerm       = mb_strtolower(self::normalizePersian($term), 'UTF-8');
            $hideOosFlag    = (function_exists('es_is_on') && es_is_on('shop_hide_out_of_stock', false)) ? '1' : '0';
            $catalogFlag    = (function_exists('es_is_on') && es_is_on('shop_catalog_mode', false)) ? '1' : '0';
            $hidePriceFlag  = (function_exists('es_is_on') && es_is_on('shop_hide_prices', false)) ? '1' : '0';
            $searchGen      = \ErfanSanat\Theme\Core\CacheManager::getGeneration('search');
            $searchCacheKey = 'srch_' . $searchGen . '_' . md5($scope . '|' . $normTerm . '|' . $hideOosFlag . $catalogFlag . $hidePriceFlag);
            $cachedPayload  = \ErfanSanat\Theme\Core\CacheManager::get($searchCacheKey, null);
            if (is_array($cachedPayload)) {
                $cachedPayload['term'] = $term;
                wp_send_json_success($cachedPayload);
            }
        }

        $variants = self::getSearchVariants($term);
        add_filter('posts_search', [$this, 'filterPostsSearchByVariants'], 10, 2);

        $products = [];
        $projects = [];
        $posts    = [];

        $includeProducts = ($scope === 'all' || $scope === 'products');
        $includeProjects = ($scope === 'all' || $scope === 'projects');
        $includePosts    = ($scope === 'all');

        $fallbackImg = function_exists('es_fallback_image')
            ? es_fallback_image()
            : (function_exists('es_asset') ? es_asset('images/hero.jpg') : '');

        // 1. Query Products
        if ($includeProducts && post_type_exists('product')) {
            $prodArgs  = self::buildProductQueryArgs($variants);
            $prodQuery = new \WP_Query($prodArgs);

            if ($prodQuery->have_posts()) {
                while ($prodQuery->have_posts()) {
                    $prodQuery->the_post();
                    $pId       = (int) get_the_ID();
                    $product   = function_exists('wc_get_product') ? wc_get_product($pId) : null;
                    $priceHtml = self::formatProductSearchPrice($pId, is_object($product) ? $product : null);

                    $cats    = get_the_terms($pId, 'product_cat');
                    $catName = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : __('تجهیزات روشنایی', 'erfansanat');
                    $thumb   = get_the_post_thumbnail_url($pId, 'medium') ?: $fallbackImg;

                    $products[] = [
                        'id'        => $pId,
                        'title'     => get_the_title(),
                        'url'       => get_permalink(),
                        'type'      => 'product',
                        'category'  => $catName,
                        'price'     => $priceHtml,
                        'thumbnail' => $thumb,
                    ];
                }
                wp_reset_postdata();
            }
        }

        // 2. Query Projects
        if ($includeProjects && post_type_exists('projects')) {
            $projQuery = new \WP_Query([
                'post_type'          => 'projects',
                'post_status'        => 'publish',
                'has_password'       => false,
                'posts_per_page'     => 6,
                'no_found_rows'      => true,
                'es_search_variants' => $variants,
                'suppress_filters'   => false,
            ]);

            if ($projQuery->have_posts()) {
                while ($projQuery->have_posts()) {
                    $projQuery->the_post();
                    $pId      = get_the_ID();
                    $cities   = get_the_terms($pId, 'city');
                    $cityName = (!empty($cities) && !is_wp_error($cities)) ? $cities[0]->name : '';
                    $types    = get_the_terms($pId, 'project_type');
                    $typeName = (!empty($types) && !is_wp_error($types)) ? $types[0]->name : __('پروژه نورپردازی', 'erfansanat');

                    $extra = $cityName ? ($cityName . ' · ' . $typeName) : $typeName;
                    $thumb = get_the_post_thumbnail_url($pId, 'medium') ?: $fallbackImg;

                    $projects[] = [
                        'id'        => $pId,
                        'title'     => get_the_title(),
                        'url'       => get_permalink(),
                        'type'      => 'projects',
                        'extra'     => $extra,
                        'city'      => $cityName,
                        'thumbnail' => $thumb,
                    ];
                }
                wp_reset_postdata();
            }
        }

        // 3. Query Blog Posts
        if ($includePosts) {
            $postQuery = new \WP_Query([
                'post_type'          => 'post',
                'post_status'        => 'publish',
                'has_password'       => false,
                'posts_per_page'     => 4,
                'no_found_rows'      => true,
                'es_search_variants' => $variants,
                'suppress_filters'   => false,
            ]);

            if ($postQuery->have_posts()) {
                while ($postQuery->have_posts()) {
                    $postQuery->the_post();
                    $pId     = get_the_ID();
                    $cats    = get_the_category($pId);
                    $catName = !empty($cats) ? $cats[0]->name : __('وبلاگ', 'erfansanat');
                    $thumb   = get_the_post_thumbnail_url($pId, 'medium') ?: $fallbackImg;

                    $posts[] = [
                        'id'        => $pId,
                        'title'     => get_the_title(),
                        'url'       => get_permalink(),
                        'type'      => 'post',
                        'category'  => $catName,
                        'thumbnail' => $thumb,
                    ];
                }
                wp_reset_postdata();
            }
        }

        remove_filter('posts_search', [$this, 'filterPostsSearchByVariants'], 10);

        $sortByTitle = function ($a, $b) use ($variants) {
            $aMatch = false;
            $bMatch = false;
            foreach ($variants as $v) {
                if (mb_stripos($a['title'], $v) !== false) {
                    $aMatch = true;
                    break;
                }
            }
            foreach ($variants as $v) {
                if (mb_stripos($b['title'], $v) !== false) {
                    $bMatch = true;
                    break;
                }
            }
            if ($aMatch && !$bMatch) return -1;
            if (!$aMatch && $bMatch) return 1;
            return 0;
        };

        usort($products, $sortByTitle);
        usort($projects, $sortByTitle);
        usort($posts, $sortByTitle);

        $allResults = array_merge($products, $projects, $posts);

        $responsePayload = [
            'results'  => $allResults,
            'products' => $products,
            'projects' => $projects,
            'posts'    => $posts,
            'count'    => count($allResults),
            'term'     => $term,
            'scope'    => $scope,
        ];

        if ($canCacheSearch && $searchCacheKey !== '') {
            \ErfanSanat\Theme\Core\CacheManager::set($searchCacheKey, $responsePayload, 10 * MINUTE_IN_SECONDS);
        }

        wp_send_json_success($responsePayload);
    }
}
