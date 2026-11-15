<?php
/**
 * Taxonomies Registration for Projects and WooCommerce Product Cat Rewrites.
 *
 * @package ErfanSanat\Theme\Taxonomies
 */

namespace ErfanSanat\Theme\Taxonomies;

defined('ABSPATH') || exit;

class ProjectTaxonomies {

    /**
     * Initialize Taxonomies.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress hooks.
     */
    public function registerHooks(): void {
        add_action('init', [$this, 'registerTaxonomies'], 0);
        add_filter('woocommerce_taxonomy_args_product_cat', [$this, 'filterProductCatRewriteArgs']);
    }

    /**
     * Register project_type and city taxonomies for projects CPT.
     */
    public function registerTaxonomies(): void {
        // 1. project_type (نوع پروژه)
        $typeLabels = [
            'name'              => _x('انواع پروژه', 'taxonomy general name', 'erfansanat'),
            'singular_name'     => _x('نوع پروژه', 'taxonomy singular name', 'erfansanat'),
            'search_items'      => __('جستجوی انواع پروژه', 'erfansanat'),
            'all_items'         => __('همه انواع پروژه', 'erfansanat'),
            'parent_item'       => __('نوع پروژه والد', 'erfansanat'),
            'parent_item_colon' => __('نوع پروژه والد:', 'erfansanat'),
            'edit_item'         => __('ویرایش نوع پروژه', 'erfansanat'),
            'update_item'       => __('به‌روزرسانی نوع پروژه', 'erfansanat'),
            'add_new_item'      => __('افزودن نوع پروژه جدید', 'erfansanat'),
            'new_item_name'     => __('نام نوع پروژه جدید', 'erfansanat'),
            'menu_name'         => __('انواع پروژه', 'erfansanat'),
        ];

        register_taxonomy('project_type', ['projects'], [
            'hierarchical'      => true,
            'labels'            => $typeLabels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rewrite'           => [
                'slug'         => 'project_type',
                'with_front'   => false,
                'hierarchical' => false,
            ],
        ]);

        // 2. city (شهر محل اجرا)
        $cityLabels = [
            'name'              => _x('شهرها و استان‌ها', 'taxonomy general name', 'erfansanat'),
            'singular_name'     => _x('شهر', 'taxonomy singular name', 'erfansanat'),
            'search_items'      => __('جستجوی شهرها', 'erfansanat'),
            'all_items'         => __('همه شهرها', 'erfansanat'),
            'parent_item'       => __('استان / منطقه والد', 'erfansanat'),
            'parent_item_colon' => __('استان / منطقه والد:', 'erfansanat'),
            'edit_item'         => __('ویرایش شهر', 'erfansanat'),
            'update_item'       => __('به‌روزرسانی شهر', 'erfansanat'),
            'add_new_item'      => __('افزودن شهر جدید', 'erfansanat'),
            'new_item_name'     => __('نام شهر جدید', 'erfansanat'),
            'menu_name'         => __('شهرها و مناطق', 'erfansanat'),
        ];

        register_taxonomy('city', ['projects'], [
            'hierarchical'      => true,
            'labels'            => $cityLabels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rewrite'           => [
                'slug'         => 'city',
                'with_front'   => false,
                'hierarchical' => false,
            ],
        ]);
    }

    /**
     * Ensure WooCommerce product_cat taxonomy adheres strictly to the live database slug (/product_cat/).
     *
     * @param array $args
     * @return array
     */
    public function filterProductCatRewriteArgs(array $args): array {
        $args['rewrite'] = [
            'slug'         => 'product_cat',
            'with_front'   => true,
            'hierarchical' => true,
        ];
        return $args;
    }
}
