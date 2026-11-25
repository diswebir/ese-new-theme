<?php
/**
 * Smart AJAX Filters Handler (Native Replacement for JetSmartFilters).
 *
 * @package ErfanSanat\Theme\Ajax
 */

namespace ErfanSanat\Theme\Ajax;

defined('ABSPATH') || exit;

class FilterHandler {

    /**
     * Initialize AJAX filter hooks.
     */
    public static function init(): void {
        $instance = new self();
        add_action('wp_ajax_es_filter_products', [$instance, 'filterProducts']);
        add_action('wp_ajax_nopriv_es_filter_products', [$instance, 'filterProducts']);

        add_action('wp_ajax_es_filter_projects', [$instance, 'filterProjects']);
        add_action('wp_ajax_nopriv_es_filter_projects', [$instance, 'filterProjects']);
    }

    /**
     * Verify AJAX nonce and apply lightweight IP rate limiting.
     */
    protected function verifyRequest(): void {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if ($nonce === '' || (!wp_verify_nonce($nonce, 'es_ajax_nonce') && !wp_verify_nonce($nonce, 'erfansanat_nonce'))) {
            wp_send_json_error(['message' => __('نشست امنیتی نامعتبر است. لطفاً صفحه را نوسازی کنید.', 'erfansanat')], 403);
        }

        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $rateKey = 'es_flt_rl_' . md5($ip);
        $hits = (int) get_transient($rateKey);
        if ($hits >= 60) {
            wp_send_json_error(['message' => __('تعداد درخواست‌ها بیش از حد مجاز است. لطفاً لحظاتی صبر کنید.', 'erfansanat')], 429);
        }
        set_transient($rateKey, $hits + 1, MINUTE_IN_SECONDS);
    }

    /**
     * Filter WooCommerce Products via AJAX.
     */
    public function filterProducts(): void {
        $this->verifyRequest();

        if (!post_type_exists('product')) {
            wp_send_json_success([
                'html'       => '<div class="col-span-full py-12 text-center text-xs font-bold text-slate-500">' . esc_html__('هیچ محصولی با این مشخصات یافت نشد.', 'erfansanat') . '</div>',
                'count'      => 0,
                'max_pages'  => 0,
                'pagination' => '',
            ]);
            return;
        }

        $paged    = isset($_POST['paged']) ? max(1, (int) $_POST['paged']) : 1;
        $category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
        $search   = isset($_POST['s']) ? sanitize_text_field(wp_unslash($_POST['s'])) : '';
        $inStock  = isset($_POST['in_stock']) ? sanitize_text_field(wp_unslash($_POST['in_stock'])) : '';
        $trueSale = isset($_POST['true_sale']) ? sanitize_text_field(wp_unslash($_POST['true_sale'])) : '';

        $queryArgs = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'has_password'   => false,
            'posts_per_page' => 12,
            'paged'          => $paged,
        ];

        if (!empty($search)) {
            $queryArgs['s'] = $search;
        }

        // Tax Query: product_cat + product_visibility exclusion
        $taxQuery = [];
        if (function_exists('wc_get_product_visibility_term_ids')) {
            $visIds = wc_get_product_visibility_term_ids();
            if (!empty($visIds['exclude-from-catalog'])) {
                $taxQuery[] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'term_taxonomy_id',
                    'terms'    => [(int) $visIds['exclude-from-catalog']],
                    'operator' => 'NOT IN',
                ];
            }
        }
        if (!empty($category) && $category !== 'all') {
            $field = is_numeric($category) ? 'term_id' : 'slug';
            $taxQuery[] = [
                'taxonomy' => 'product_cat',
                'field'    => $field,
                'terms'    => $category,
            ];
        }
        if (!empty($taxQuery)) {
            if (count($taxQuery) > 1) {
                $taxQuery['relation'] = 'AND';
            }
            $queryArgs['tax_query'] = $taxQuery;
        }

        // Meta Query: true_sale & stock status
        $metaQuery = [];
        if (in_array($trueSale, ['1', 'yes', 'true'], true)) {
            $metaQuery[] = [
                'key'     => 'true_sale',
                'value'   => ['1', 'yes'],
                'compare' => 'IN',
            ];
        }
        if (in_array($inStock, ['1', 'yes', 'true'], true)) {
            $metaQuery[] = [
                'key'   => '_stock_status',
                'value' => 'instock',
            ];
        }
        if (!empty($metaQuery)) {
            if (count($metaQuery) > 1) {
                $metaQuery['relation'] = 'AND';
            }
            $queryArgs['meta_query'] = $metaQuery;
        }

        $query = new \WP_Query($queryArgs);

        ob_start();
        if ($query->have_posts()) {
            $ajaxProdStyle = function_exists('es_resolve_card_style')
                ? es_resolve_card_style('shop_archive_product_card_style', 'product_card_style', 'shop')
                : 'shop';
            while ($query->have_posts()) {
                $query->the_post();
                get_template_part('template-parts/cards/card-product', null, ['style' => $ajaxProdStyle]);
            }
        } else {
            echo '<div class="col-span-full py-12 text-center text-xs font-bold text-slate-500">' . esc_html__('هیچ محصولی با این مشخصات یافت نشد.', 'erfansanat') . '</div>';
        }
        $html = ob_get_clean();
        wp_reset_postdata();

        $pagination = paginate_links([
            'base'    => '#page-%#%',
            'format'  => '',
            'total'   => $query->max_num_pages,
            'current' => $paged,
            'type'    => 'list',
        ]);

        wp_send_json_success([
            'html'       => $html,
            'count'      => $query->found_posts,
            'max_pages'  => $query->max_num_pages,
            'pagination' => $pagination ?: '',
        ]);
    }

    /**
     * Filter Projects via AJAX.
     */
    public function filterProjects(): void {
        $this->verifyRequest();

        $paged       = isset($_POST['paged']) ? max(1, (int) $_POST['paged']) : 1;
        $projectType = isset($_POST['project_type']) ? sanitize_text_field(wp_unslash($_POST['project_type'])) : '';
        $city        = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';
        $search      = isset($_POST['s']) ? sanitize_text_field(wp_unslash($_POST['s'])) : '';

        $queryArgs = [
            'post_type'      => 'projects',
            'post_status'    => 'publish',
            'has_password'   => false,
            'posts_per_page' => 9,
            'paged'          => $paged,
        ];

        if (!empty($search)) {
            $queryArgs['s'] = $search;
        }

        $taxQuery = [];
        if (!empty($projectType) && $projectType !== 'all') {
            $taxQuery[] = [
                'taxonomy' => 'project_type',
                'field'    => is_numeric($projectType) ? 'term_id' : 'slug',
                'terms'    => $projectType,
            ];
        }
        if (!empty($city) && $city !== 'all') {
            $taxQuery[] = [
                'taxonomy' => 'city',
                'field'    => is_numeric($city) ? 'term_id' : 'slug',
                'terms'    => $city,
            ];
        }
        if (!empty($taxQuery)) {
            if (count($taxQuery) > 1) {
                $taxQuery['relation'] = 'AND';
            }
            $queryArgs['tax_query'] = $taxQuery;
        }

        $query = new \WP_Query($queryArgs);

        ob_start();
        if ($query->have_posts()) {
            $ajaxProjStyle = function_exists('es_resolve_card_style')
                ? es_resolve_card_style('projects_archive_card_style', 'project_card_style', 'card-1')
                : 'card-1';
            while ($query->have_posts()) {
                $query->the_post();
                get_template_part('template-parts/cards/card-project', null, ['style' => $ajaxProjStyle]);
            }
        } else {
            echo '<div class="col-span-full py-12 text-center text-xs font-bold text-slate-500">' . esc_html__('پروژه‌ای با این مشخصات یافت نشد.', 'erfansanat') . '</div>';
        }
        $html = ob_get_clean();
        wp_reset_postdata();

        $pagination = paginate_links([
            'base'    => '#page-%#%',
            'format'  => '',
            'total'   => $query->max_num_pages,
            'current' => $paged,
            'type'    => 'list',
        ]);

        wp_send_json_success([
            'html'       => $html,
            'count'      => $query->found_posts,
            'max_pages'  => $query->max_num_pages,
            'pagination' => $pagination ?: '',
        ]);
    }
}
