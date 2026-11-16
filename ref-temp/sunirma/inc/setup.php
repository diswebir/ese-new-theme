<?php
/**
 * Theme setup.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports, menus and image sizes.
 *
 * @return void
 */
function sanirma_setup() {
        load_theme_textdomain( 'sanirma', SANIRMA_DIR . '/languages' );

        add_theme_support( 'title-tag' );
        add_theme_support( 'post-thumbnails' );
        add_theme_support( 'automatic-feed-links' );
        add_theme_support( 'customize-selective-refresh-widgets' );
        add_theme_support( 'responsive-embeds' );
        add_theme_support( 'align-wide' );
        add_theme_support( 'editor-styles' );
        add_theme_support( 'custom-logo', array( 'height' => 60, 'width' => 200, 'flex-height' => true, 'flex-width' => true ) );
        add_theme_support(
                'html5',
                array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
        );

        // WooCommerce — soft dependency (Q3, R2). These supports are only
        // consumed by WC when it is active; declaring them is always safe.
        add_theme_support( 'woocommerce', array(
                'thumbnail_image_width' => 400,
                'single_image_width'    => 800,
                'product_grid'          => array(
                        'default_rows'    => 4,
                        'default_columns' => 3,
                        'min_rows'         => 2,
                        'max_rows'         => 8,
                        'min_columns'      => 1,
                        'max_columns'      => 6,
                ),
        ) );
        add_theme_support( 'wc-product-gallery-zoom' );
        add_theme_support( 'wc-product-gallery-lightbox' );
        add_theme_support( 'wc-product-gallery-slider' );

        // Remove WooCommerce default stylesheets — the theme ships its own
        // (assets/css/woocommerce.css in Phase B). Dequeue happens via
        // woocommerce.php once WC is active.
        add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

        register_nav_menus(
                array(
                        'primary' => 'منوی اصلی',
                        'footer'  => 'منوی فوتر',
                        'legal'   => 'منوی پایین فوتر',
                )
        );

        add_image_size( 'sanirma-card', 800, 600, true );
        add_image_size( 'sanirma-wide', 1200, 627, true );
}
add_action( 'after_setup_theme', 'sanirma_setup' );

/**
 * Widget areas.
 *
 * @return void
 */
function sanirma_widgets_init() {
        register_sidebar(
                array(
                        'name'          => 'ستون کناری وبلاگ',
                        'id'            => 'blog-sidebar',
                        'description'   => 'ابزارک‌های کنار مقالات',
                        'before_widget' => '<div id="%1$s" class="widget %2$s rounded-2xl border border-cream/10 bg-night-800/60 p-5 mb-6">',
                        'after_widget'  => '</div>',
                        'before_title'  => '<h3 class="font-display text-lg text-cream mb-4">',
                        'after_title'   => '</h3>',
                )
        );
        register_sidebar(
                array(
                        'name'          => 'فوتر — ستون آزاد',
                        'id'            => 'footer-widgets',
                        'description'   => 'ابزارک‌های ستون چهارم فوتر',
                        'before_widget' => '<div id="%1$s" class="widget %2$s mb-6">',
                        'after_widget'  => '</div>',
                        'before_title'  => '<h4 class="font-display text-base text-cream mb-4">',
                        'after_title'   => '</h4>',
                )
        );
}
add_action( 'widgets_init', 'sanirma_widgets_init' );

/**
 * Content width.
 *
 * @return void
 */
function sanirma_content_width() {
        $GLOBALS['content_width'] = 1280;
}
add_action( 'after_setup_theme', 'sanirma_content_width', 0 );

/**
 * Body classes.
 *
 * @param array $classes Classes.
 * @return array
 */
function sanirma_body_class( $classes ) {
        $classes[] = 'sanirma';
        $classes[] = 'bg-night-900';
        $classes[] = 'text-cream';
        if ( ! sanirma_opt( 'enable_anim' ) ) {
                $classes[] = 'no-anim';
        }
        return $classes;
}
add_filter( 'body_class', 'sanirma_body_class' );

/**
 * Excerpt tweaks.
 *
 * @return string
 */
function sanirma_excerpt_more() {
        return '…';
}
add_filter( 'excerpt_more', 'sanirma_excerpt_more' );

/**
 * Excerpt length.
 *
 * @return int
 */
function sanirma_excerpt_length() {
        return 28;
}
add_filter( 'excerpt_length', 'sanirma_excerpt_length' );

/**
 * Clean up archive titles (remove the "Archives:" prefixes).
 *
 * @param string $title Title.
 * @return string
 */
function sanirma_archive_title( $title ) {
        if ( is_post_type_archive() ) {
                $title = post_type_archive_title( '', false );
        } elseif ( is_category() || is_tag() || is_tax() ) {
                $title = single_term_title( '', false );
        } elseif ( is_author() ) {
                $title = get_the_author();
        } elseif ( is_year() ) {
                $title = get_the_date( 'Y' );
        } elseif ( is_month() ) {
                $title = get_the_date( 'F Y' );
        }
        return $title;
}
add_filter( 'get_the_archive_title', 'sanirma_archive_title' );

/**
 * Customizer bridge: point users to the dedicated theme dashboard.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 * @return void
 */
function sanirma_customize_register( $wp_customize ) {
        $wp_customize->add_section(
                'sanirma_bridge',
                array(
                        'title'       => 'تنظیمات قالب سانیرما',
                        'priority'    => 1,
                        'description' => sprintf(
                                'تمام تنظیمات ظاهری و محتوایی این قالب در پیشخوان اختصاصی آن قرار دارد: <a href="%s" target="_blank" rel="noopener">باز کردن پیشخوان قالب سانیرما</a>',
                                esc_url( admin_url( 'admin.php?page=sanirma' ) )
                        ),
                )
        );
}
add_action( 'customize_register', 'sanirma_customize_register' );

/**
 * Make the theme feel complete right after activation.
 *
 * @return void
 */
function sanirma_after_activation() {
        if ( ! get_option( 'sanirma_activated' ) ) {
                update_option( 'sanirma_activated', time() );
        }
        // Make sure our post types exist before rewriting rules.
        sanirma_register_post_types();
        flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'sanirma_after_activation' );

/**
 * Menu / header design choices as body classes so the stylesheet can react.
 *
 * @param array $classes Classes.
 * @return array
 */
function sanirma_design_body_classes( $classes ) {
        $classes[] = 'snr-menu-' . sanitize_html_class( sanirma_opt( 'menu_style', 'dot' ) );
        $classes[] = 'snr-menuhover-' . sanitize_html_class( sanirma_opt( 'menu_hover', 'grow' ) );
        $classes[] = 'snr-sub-' . sanitize_html_class( sanirma_opt( 'submenu_style', 'card' ) );
        $classes[] = 'snr-subanim-' . sanitize_html_class( sanirma_opt( 'submenu_anim', 'slide' ) );
        if ( sanirma_is_on( 'menu_divider' ) ) {
                $classes[] = 'snr-menu-divider';
        }
        return $classes;
}
add_filter( 'body_class', 'sanirma_design_body_classes' );
