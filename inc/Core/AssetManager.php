<?php
/**
 * Asset Manager Module.
 * Enqueues styles and scripts with filemtime versioning and localization.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class AssetManager {

    /**
     * Initialize AssetManager hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register asset hooks.
     */
    public function registerHooks(): void {
        add_action('wp_enqueue_scripts', [$this, 'enqueueFrontendAssets']);
    }

    /**
     * Enqueue stylesheets and scripts for the frontend.
     */
    public function enqueueFrontendAssets(): void {
        // Enqueue compiled main stylesheet
        $cssFile = ERFAN_SANAT_DIR . '/assets/css/styles.css';
        $cssVersion = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;

        wp_enqueue_style(
            'erfansanat-styles',
            ERFAN_SANAT_ASSETS . '/css/styles.css',
            [],
            $cssVersion
        );

        // Enqueue theme interactive JavaScript
        $jsFile = ERFAN_SANAT_DIR . '/assets/js/main.js';
        $jsVersion = file_exists($jsFile) ? (string) filemtime($jsFile) : ERFAN_SANAT_VERSION;

        wp_enqueue_script(
            'erfansanat-main',
            ERFAN_SANAT_ASSETS . '/js/main.js',
            [],
            $jsVersion,
            [
                'strategy'  => 'defer',
                'in_footer' => true,
            ]
        );

        // Enqueue live-filters script
        $filtersJsFile = ERFAN_SANAT_DIR . '/assets/js/live-filters.js';
        $filtersJsVer  = file_exists($filtersJsFile) ? (string) filemtime($filtersJsFile) : ERFAN_SANAT_VERSION;

        wp_enqueue_script(
            'erfansanat-live-filters',
            ERFAN_SANAT_ASSETS . '/js/live-filters.js',
            ['erfansanat-main'],
            $filtersJsVer,
            [
                'strategy'  => 'defer',
                'in_footer' => true,
            ]
        );

        wp_localize_script('erfansanat-live-filters', 'es_ajax_object', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('es_ajax_nonce'),
        ]);

        // Localize script data for AJAX and theme configuration
        wp_localize_script('erfansanat-main', 'erfanSanatData', [
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce('erfansanat_nonce'),
            'themeUri'  => ERFAN_SANAT_URI,
            'assetsUri' => ERFAN_SANAT_ASSETS,
            'isRtl'     => is_rtl(),
        ]);

        // Enqueue single product script conditionally
        if (function_exists('is_product') && is_product()) {
            $singleProdJsFile = ERFAN_SANAT_DIR . '/assets/js/single-product.js';
            $singleProdJsVer  = file_exists($singleProdJsFile) ? (string) filemtime($singleProdJsFile) : ERFAN_SANAT_VERSION;

            wp_enqueue_script(
                'erfansanat-single-product',
                ERFAN_SANAT_ASSETS . '/js/single-product.js',
                ['erfansanat-main'],
                $singleProdJsVer,
                [
                    'strategy'  => 'defer',
                    'in_footer' => true,
                ]
            );
        }

        // Enqueue custom WooCommerce / Projects styles & homepage theme customizations
        $isProjects = is_post_type_archive('projects') || is_tax('project_type') || is_tax('city');
        $isWc = (function_exists('is_woocommerce') && is_woocommerce())
             || (function_exists('is_product') && is_product())
             || (function_exists('is_cart') && is_cart())
             || (function_exists('is_checkout') && is_checkout())
             || (function_exists('is_account_page') && is_account_page())
             || $isProjects
             || is_front_page()
             || is_home();

        if ($isWc) {
            $wcCssFile = ERFAN_SANAT_DIR . '/assets/css/woocommerce-custom.css';
            $wcCssVer  = file_exists($wcCssFile) ? (string) filemtime($wcCssFile) : ERFAN_SANAT_VERSION;

            wp_enqueue_style(
                'erfansanat-woocommerce-custom',
                ERFAN_SANAT_ASSETS . '/css/woocommerce-custom.css',
                ['erfansanat-styles'],
                $wcCssVer
            );
        }

        // Enqueue comment reply script when needed
        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }
}
