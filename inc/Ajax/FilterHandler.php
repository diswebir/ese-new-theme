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
     * Filter WooCommerce Products via AJAX.
     */
    public function filterProducts(): void {
        $paged    = isset($_POST['paged']) ? max(1, (int) $_POST['paged']) : 1;
        $category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
        $search   = isset($_POST['s']) ? sanitize_text_field(wp_unslash($_POST['s'])) : '';
        $inStock  = isset($_POST['in_stock']) ? sanitize_text_field(wp_unslash($_POST['in_stock'])) : '';
        $trueSale = isset($_POST['true_sale']) ? sanitize_text_field(wp_unslash($_POST['true_sale'])) : '';

        $queryArgs = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 12,
            'paged'          => $paged,
        ];

        if (!empty($search)) {
            $queryArgs['s'] = $search;
        }

        // Tax Query: product_cat
        $taxQuery = [];
        if (!empty($category) && $category !== 'all') {
            $field = is_numeric($category) ? 'term_id' : 'slug';
            $taxQuery[] = [
                'taxonomy' => 'product_cat',
                'field'    => $field,
                'terms'    => $category,
            ];
        }
        if (!empty($taxQuery)) {
            $queryArgs['tax_query'] = $taxQuery;
        }

        // Meta Query: true_sale or stock
        $metaQuery = [];
        if ($trueSale === '1' || $trueSale === 'true') {
            $metaQuery[] = [
                'key'   => 'true_sale',
                'value' => '1',
            ];
        }
        if (!empty($metaQuery)) {
            $queryArgs['meta_query'] = $metaQuery;
        }

        $query = new \WP_Query($queryArgs);

        ob_start();
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                get_template_part('template-parts/cards/card-product');
            }
        } else {
            echo '<div class="col-span-full py-12 text-center text-xs font-bold text-slate-500">هیچ محصولی با این مشخصات یافت نشد.</div>';
        }
        $html = ob_get_clean();
        wp_reset_postdata();

        $pagination = paginate_links([
            'total'   => $query->max_num_pages,
            'current' => $paged,
            'type'    => 'list',
        ]);

        wp_send_json_success([
            'html'          => $html,
            'count'         => $query->found_posts,
            'max_pages'     => $query->max_num_pages,
            'pagination'    => $pagination,
        ]);
    }

    /**
     * Filter Projects via AJAX.
     */
    public function filterProjects(): void {
        $paged       = isset($_POST['paged']) ? max(1, (int) $_POST['paged']) : 1;
        $projectType = isset($_POST['project_type']) ? sanitize_text_field(wp_unslash($_POST['project_type'])) : '';
        $city        = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';
        $search      = isset($_POST['s']) ? sanitize_text_field(wp_unslash($_POST['s'])) : '';

        $queryArgs = [
            'post_type'      => 'projects',
            'post_status'    => 'publish',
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
            while ($query->have_posts()) {
                $query->the_post();
                get_template_part('template-parts/cards/card-project');
            }
        } else {
            echo '<div class="col-span-full py-12 text-center text-xs font-bold text-slate-500">پروژه‌ای با این مشخصات یافت نشد.</div>';
        }
        $html = ob_get_clean();
        wp_reset_postdata();

        $pagination = paginate_links([
            'total'   => $query->max_num_pages,
            'current' => $paged,
            'type'    => 'list',
        ]);

        wp_send_json_success([
            'html'          => $html,
            'count'         => $query->found_posts,
            'max_pages'     => $query->max_num_pages,
            'pagination'    => $pagination,
        ]);
    }
}
