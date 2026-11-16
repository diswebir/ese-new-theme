<?php
/**
 * Custom post types and taxonomies.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register content types.
 *
 * @return void
 */
function sanirma_register_post_types() {

        $types = array(
                'sanirma_package' => array(
                        'single'  => 'پکیج',
                        'plural'  => 'پکیج‌ها و نیروگاه‌ها',
                        'slug'    => 'packages',
                        'icon'    => 'dashicons-superhero',
                        'tax'     => array( 'package_type' => array( 'پکیج', 'انواع پکیج' ) ),
                        'support' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
                ),
                'sanirma_project' => array(
                        'single'  => 'پروژه',
                        'plural'  => 'پروژه‌ها',
                        'slug'    => 'projects',
                        'icon'    => 'dashicons-portfolio',
                        'tax'     => array( 'project_sector' => array( 'حوزه', 'حوزه‌های پروژه' ) ),
                        'support' => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
                ),
                // Phase B (v6.0.0): sanirma_product CPT removed — WooCommerce 'product' is the canonical type now.
                'sanirma_service' => array(
                        'single'  => 'خدمت',
                        'plural'  => 'خدمات',
                        'slug'    => 'services',
                        'icon'    => 'dashicons-hammer',
                        'tax'     => array(),
                        'support' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
                ),
                'sanirma_faq'     => array(
                        'single'  => 'پرسش متداول',
                        'plural'  => 'پرسش‌های متداول',
                        'slug'    => 'faq',
                        'icon'    => 'dashicons-editor-help',
                        'tax'     => array(),
                        'support' => array( 'title', 'editor', 'page-attributes' ),
                        'public'  => false,
                ),
                'sanirma_lead'    => array(
                        'caps'    => array( 'create_posts' => 'do_not_allow' ),
                        'search'  => true,
                        'single'  => 'درخواست',
                        'plural'  => 'درخواست‌های مشاوره',
                        'slug'    => 'leads',
                        'icon'    => 'dashicons-email-alt',
                        'tax'     => array(),
                        'support' => array( 'title', 'editor' ),
                        'public'  => false,
                ),
        );

        foreach ( $types as $key => $t ) {
                $public = isset( $t['public'] ) ? $t['public'] : true;
                $args   = array(
                                'labels'       => array(
                                        'name'               => $t['plural'],
                                        'singular_name'      => $t['single'],
                                        'add_new'            => 'افزودن',
                                        'add_new_item'       => 'افزودن ' . $t['single'],
                                        'edit_item'          => 'ویرایش ' . $t['single'],
                                        'new_item'           => $t['single'] . ' جدید',
                                        'view_item'          => 'مشاهده ' . $t['single'],
                                        'search_items'       => 'جستجوی ' . $t['plural'],
                                        'not_found'          => 'موردی یافت نشد',
                                        'all_items'          => 'همه ' . $t['plural'],
                                        'menu_name'          => $t['plural'],
                                ),
                                'public'       => $public,
                                'show_ui'      => true,
                                'show_in_menu' => true,
                                'show_in_rest' => true,
                                'has_archive'  => $public ? $t['slug'] : false,
                                'rewrite'      => $public ? array( 'slug' => $t['slug'], 'with_front' => false ) : false,
                                'menu_icon'    => $t['icon'],
                                'supports'     => $t['support'],
                                'menu_position' => 22,
                );

                if ( ! empty( $t['caps'] ) ) {
                        $args['capabilities'] = $t['caps'];
                        $args['map_meta_cap'] = true;
                }

                register_post_type( $key, $args );

                foreach ( $t['tax'] as $tax_key => $tax ) {
                        register_taxonomy(
                                $tax_key,
                                $key,
                                array(
                                        'labels'            => array(
                                                'name'          => $tax[1],
                                                'singular_name' => $tax[0],
                                                'add_new_item'  => 'افزودن ' . $tax[0],
                                                'menu_name'     => $tax[1],
                                        ),
                                        'hierarchical'      => true,
                                        'show_admin_column' => true,
                                        'show_in_rest'      => true,
                                        'rewrite'           => array( 'slug' => str_replace( '_', '-', $tax_key ) ),
                                )
                        );
                }
        }
}
add_action( 'init', 'sanirma_register_post_types' );

/**
 * Flush rewrite rules on activation.
 *
 * @return void
 */
function sanirma_rewrite_flush() {
        sanirma_register_post_types();
        flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'sanirma_rewrite_flush' );

/**
 * Show more items on CPT archives.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function sanirma_archive_query( $query ) {
        if ( is_admin() || ! $query->is_main_query() ) {
                return;
        }
        if ( $query->is_post_type_archive( array( 'sanirma_package', 'sanirma_project', 'sanirma_service' ) ) ) {
                $query->set( 'posts_per_page', 24 );
                $query->set( 'orderby', 'menu_order date' );
                $query->set( 'order', 'ASC' );
        }
}
add_action( 'pre_get_posts', 'sanirma_archive_query' );
