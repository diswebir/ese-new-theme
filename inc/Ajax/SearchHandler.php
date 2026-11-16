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
            'آ' => 'ا',
            'أ' => 'ا',
            'إ' => 'ا',
            'ؤ' => 'و',
            'ئ' => 'ی',
            "\xE2\x80\x8C" => ' ', // Zero-width non-joiner (نیم‌فاصله)
            "\xC2\xA0"     => ' ', // Non-breaking space
        ];
        return trim(strtr($text, $map));
    }

    /**
     * Generate search variants for Persian fuzzy matching (آ ↔ ا, ی ↔ ي, ک ↔ ك, etc.).
     *
     * @param string $term
     * @return array
     */
    public static function getSearchVariants(string $term): array {
        $term = trim($term);
        $variants = [$term];

        $norm = self::normalizePersian($term);
        if (!in_array($norm, $variants, true)) {
            $variants[] = $norm;
        }

        // Swap initial Alef (آ vs ا) - e.g. ارتام ↔ آرتام
        $firstChar = mb_substr($term, 0, 1);
        $rest = mb_substr($term, 1);
        if ($firstChar === 'ا') {
            $withKolah = 'آ' . $rest;
            if (!in_array($withKolah, $variants, true)) {
                $variants[] = $withKolah;
            }
        } elseif ($firstChar === 'آ') {
            $withoutKolah = 'ا' . $rest;
            if (!in_array($withoutKolah, $variants, true)) {
                $variants[] = $withoutKolah;
            }
        }

        // Swaps for common character divergences
        $swaps = [
            'ی' => 'ي',
            'ي' => 'ی',
            'ک' => 'ك',
            'ك' => 'ک',
            'آ' => 'ا',
            'ا' => 'آ',
            'ه' => 'ة',
            'ة' => 'ه',
        ];

        foreach ($swaps as $from => $to) {
            if (mb_strpos($term, $from) !== false) {
                $swapped = str_replace($from, $to, $term);
                if (!in_array($swapped, $variants, true)) {
                    $variants[] = $swapped;
                }
            }
        }

        return array_values(array_unique(array_filter($variants)));
    }

    /**
     * Filter WP_Query WHERE clause to match across all Persian search variants.
     */
    public function filterPostsSearchByVariants(string $search, \WP_Query $wp_query): string {
        $variants = $wp_query->get('es_search_variants');
        if (empty($variants) || !is_array($variants)) {
            return $search;
        }

        global $wpdb;
        $conditions = [];

        foreach ($variants as $v) {
            if (mb_strlen($v) < 2) {
                continue;
            }
            $like = '%' . $wpdb->esc_like($v) . '%';
            $conditions[] = $wpdb->prepare("({$wpdb->posts}.post_title LIKE %s)", $like);
            $conditions[] = $wpdb->prepare("({$wpdb->posts}.post_content LIKE %s)", $like);
        }

        if (empty($conditions)) {
            return $search;
        }

        return ' AND (' . implode(' OR ', $conditions) . ') ';
    }

    /**
     * Handle incoming AJAX live search request.
     */
    public function handleLiveSearch(): void {
        // Optional nonce check if provided
        if (isset($_REQUEST['nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
            if (!wp_verify_nonce($nonce, 'es_ajax_nonce') && !wp_verify_nonce($nonce, 'erfansanat_nonce')) {
                wp_send_json_error(['message' => 'Security check failed'], 403);
            }
        }

        $term = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';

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

        $variants = self::getSearchVariants($term);

        // Attach variant SQL filter
        add_filter('posts_search', [$this, 'filterPostsSearchByVariants'], 10, 2);

        $products = [];
        $projects = [];
        $posts    = [];

        // Determine Search Scope
        $scope = isset($_REQUEST['scope']) ? sanitize_key($_REQUEST['scope']) : (function_exists('es_opt') ? es_opt('header_search_scope', 'all') : 'all');
        $includeProducts = ($scope === 'all' || $scope === 'products');
        $includeProjects = ($scope === 'all' || $scope === 'projects');
        $includePosts    = ($scope === 'all');

        // 1. Query Products
        if ($includeProducts) {
            $prodQuery = new \WP_Query([
                'post_type'          => 'product',
                'post_status'        => 'publish',
                'posts_per_page'     => 6,
                'no_found_rows'      => true,
                'es_search_variants' => $variants,
                'suppress_filters'   => false,
            ]);

            if ($prodQuery->have_posts()) {
                while ($prodQuery->have_posts()) {
                    $prodQuery->the_post();
                    $pId     = get_the_ID();
                    $product = function_exists('wc_get_product') ? wc_get_product($pId) : null;

                    $priceHtml = 'استعلامی';
                    if ($product) {
                        $rawPrice = $product->get_price();
                        if ($rawPrice !== '' && is_numeric($rawPrice)) {
                            $formattedPrice = number_format_i18n((float) $rawPrice);
                            $priceHtml = (function_exists('es_to_persian_digits') ? es_to_persian_digits($formattedPrice) : $formattedPrice) . ' تومان';
                        } else {
                            $priceHtml = $product->get_price_html() ?: 'استعلامی';
                        }
                    }

                    $cats = get_the_terms($pId, 'product_cat');
                    $catName = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : 'تجهیزات روشنایی';

                    $thumb = get_the_post_thumbnail_url($pId, 'medium') ?: (function_exists('es_asset') ? es_asset('images/placeholder.jpg') : '');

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
        if ($includeProjects) {
            $projQuery = new \WP_Query([
                'post_type'          => 'projects',
                'post_status'        => 'publish',
                'posts_per_page'     => 6,
                'no_found_rows'      => true,
                'es_search_variants' => $variants,
                'suppress_filters'   => false,
            ]);

            if ($projQuery->have_posts()) {
                while ($projQuery->have_posts()) {
                    $projQuery->the_post();
                    $pId = get_the_ID();

                    $cities = get_the_terms($pId, 'city');
                    $cityName = (!empty($cities) && !is_wp_error($cities)) ? $cities[0]->name : '';

                    $types = get_the_terms($pId, 'project_type');
                    $typeName = (!empty($types) && !is_wp_error($types)) ? $types[0]->name : 'پروژه نورپردازی';

                    $extra = $cityName ? ($cityName . ' · ' . $typeName) : $typeName;
                    $thumb = get_the_post_thumbnail_url($pId, 'medium') ?: (function_exists('es_asset') ? es_asset('images/placeholder.jpg') : '');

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

        // 3. Query Blog Posts (fallback)
        if ($includePosts) {
            $postQuery = new \WP_Query([
                'post_type'          => 'post',
                'post_status'        => 'publish',
                'posts_per_page'     => 4,
                'no_found_rows'      => true,
                'es_search_variants' => $variants,
                'suppress_filters'   => false,
            ]);

            if ($postQuery->have_posts()) {
                while ($postQuery->have_posts()) {
                    $postQuery->the_post();
                    $pId = get_the_ID();
                    $cats = get_the_category($pId);
                    $catName = !empty($cats) ? $cats[0]->name : 'وبلاگ';
                    $thumb = get_the_post_thumbnail_url($pId, 'medium') ?: (function_exists('es_asset') ? es_asset('images/placeholder.jpg') : '');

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

        // Clean up filter
        remove_filter('posts_search', [$this, 'filterPostsSearchByVariants'], 10);

        // Sort items so exact title matches rank above content-only matches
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

        $allResults = array_merge($products, $projects, $posts);

        wp_send_json_success([
            'results'  => $allResults,
            'products' => $products,
            'projects' => $projects,
            'posts'    => $posts,
            'count'    => count($allResults),
            'term'     => $term,
            'scope'    => $scope,
        ]);
    }
}
