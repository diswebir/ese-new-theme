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
     * Handle incoming AJAX live search request.
     */
    public function handleLiveSearch(): void {
        // Optional nonce check if provided
        if (isset($_REQUEST['nonce']) && !wp_verify_nonce(sanitize_text_field(wp_unslash($_REQUEST['nonce'])), 'es_ajax_nonce')) {
            wp_send_json_error(['message' => 'Security check failed'], 403);
        }

        $term = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';

        if (mb_strlen($term) < 2) {
            wp_send_json_success(['results' => [], 'count' => 0]);
        }

        $queryArgs = [
            's'              => $term,
            'post_type'      => ['product', 'projects', 'post'],
            'post_status'    => 'publish',
            'posts_per_page' => 8,
            'no_found_rows'  => true,
        ];

        $searchQuery = new \WP_Query($queryArgs);
        $results = [];

        if ($searchQuery->have_posts()) {
            while ($searchQuery->have_posts()) {
                $searchQuery->the_post();
                $pId      = get_the_ID();
                $postType = get_post_type();

                $typeLabel = 'مقاله';
                $extraInfo = '';

                if ($postType === 'product') {
                    $typeLabel = 'محصول';
                    $product = function_exists('wc_get_product') ? wc_get_product($pId) : null;
                    if ($product) {
                        $extraInfo = $product->get_price_html() ?: 'استعلامی';
                    }
                } elseif ($postType === 'projects') {
                    $typeLabel = 'پروژه';
                    $cities = get_the_terms($pId, 'city');
                    if (!empty($cities) && !is_wp_error($cities)) {
                        $extraInfo = $cities[0]->name;
                    }
                }

                $thumbUrl = get_the_post_thumbnail_url($pId, 'thumbnail') ?: es_asset('images/placeholder.jpg');

                $results[] = [
                    'id'        => $pId,
                    'title'     => get_the_title(),
                    'url'       => get_permalink(),
                    'type'      => $postType,
                    'type_label'=> $typeLabel,
                    'extra'     => $extraInfo,
                    'thumbnail' => $thumbUrl,
                ];
            }
            wp_reset_postdata();
        }

        wp_send_json_success([
            'results' => $results,
            'count'   => count($results),
            'term'    => $term,
        ]);
    }
}
