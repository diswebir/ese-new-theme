<?php
/**
 * Main Theme Core Class.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class Theme {

    /**
     * Theme singleton instance.
     *
     * @var Theme|null
     */
    protected static ?Theme $instance = null;

    /**
     * Get theme instance.
     */
    public static function instance(): Theme {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize theme.
     */
    public static function init(): void {
        self::instance()->boot();
    }

    /**
     * Boot theme services.
     */
    public function boot(): void {
        $this->defineConstants();
        $this->initHooks();
        DeBloat::init();
        AssetManager::init();
        \ErfanSanat\Theme\Admin\SectionManager::init();

        // Boot custom post types & taxonomies
        \ErfanSanat\Theme\PostTypes\Projects::init();
        \ErfanSanat\Theme\Taxonomies\ProjectTaxonomies::init();

        // Boot AJAX Search & Filters
        \ErfanSanat\Theme\Ajax\SearchHandler::init();
        \ErfanSanat\Theme\Ajax\FilterHandler::init();

        // Boot Forms Engine
        \ErfanSanat\Theme\Forms\FormHandler::init();

        // Boot SEO & Schemas
        \ErfanSanat\Theme\SEO\SchemaManager::init();

        // Boot admin modules if in WP Admin
        if (is_admin()) {
            \ErfanSanat\Theme\Admin\ThemeOptions::init();
            \ErfanSanat\Theme\Admin\SubmissionsManager::init();
            \ErfanSanat\Theme\Admin\ProductMetaboxes::init();
            \ErfanSanat\Theme\Admin\ProjectMetaboxes::init();
            \ErfanSanat\Theme\Admin\TaxonomyMetaboxes::init();
        }
    }

    /**
     * Define core theme constants.
     */
    protected function defineConstants(): void {
        if (!defined('ERFAN_SANAT_VERSION')) {
            define('ERFAN_SANAT_VERSION', '1.0.0');
        }
        if (!defined('ERFAN_SANAT_DIR')) {
            define('ERFAN_SANAT_DIR', get_template_directory());
        }
        if (!defined('ERFAN_SANAT_URI')) {
            define('ERFAN_SANAT_URI', get_template_directory_uri());
        }
        if (!defined('ERFAN_SANAT_ASSETS')) {
            define('ERFAN_SANAT_ASSETS', ERFAN_SANAT_URI . '/assets');
        }
    }

    /**
     * Register core WordPress hooks.
     */
    protected function initHooks(): void {
        add_action('after_setup_theme', [$this, 'setupTheme']);
    }

    /**
     * Configure theme supports and navigation.
     */
    public function setupTheme(): void {
        // Load text domain for translations
        load_theme_textdomain('erfansanat', ERFAN_SANAT_DIR . '/languages');

        // Let WordPress manage document title tag
        add_theme_support('title-tag');

        // Enable feature images / post thumbnails
        add_theme_support('post-thumbnails');

        // Enable HTML5 markup support
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        ]);

        // Enable full WooCommerce support
        add_theme_support('woocommerce');
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');

        // Enable RSS feeds
        add_theme_support('automatic-feed-links');

        // Register core navigation menu locations
        register_nav_menus([
            'main-mega-menu'       => esc_html__('مگامنوی اصلی دسکتاپ', 'erfansanat'),
            'mobile-menu'          => esc_html__('فهرست موبایل چندسطحی', 'erfansanat'),
            'footer-products-menu' => esc_html__('منوی تولیدات شرکت (فوتر)', 'erfansanat'),
            'landing-menu'         => esc_html__('منوی اسکرول لندینگ‌ها', 'erfansanat'),
            'tolidat-sherkat'      => esc_html__('منوی تولیدات شرکت (کلید سنتی)', 'erfansanat'),
            'landing'              => esc_html__('منوی اسکرول لندینگ‌ها (کلید سنتی)', 'erfansanat'),
        ]);
    }
}
