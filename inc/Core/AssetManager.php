<?php
/**
 * Asset Manager Module.
 * Enqueues styles and scripts with filemtime versioning, conditional filtering,
 * and outputs high-priority font/LCP preload hints.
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
        add_action('wp_enqueue_scripts', [$this, 'enqueueElementorCompatAssets'], 99);
        add_action('elementor/frontend/after_enqueue_post_styles', [$this, 'enqueueElementorCompatAssets'], 20);
        add_action('elementor/preview/enqueue_styles', [$this, 'enqueueElementorPreviewAssets'], 20);
        add_action('wp_head', [$this, 'outputPreloadHints'], 1);
    }

    /**
     * Enqueue stylesheets and scripts for the frontend.
     */
    public function enqueueFrontendAssets(): void {
        $styleDeps = [];

        if (FontManager::isVazirmatnUsed()) {
            $fontsCssFile = get_theme_file_path('assets/css/fonts.css');
            $fontsCssVer  = file_exists($fontsCssFile) ? (string) filemtime($fontsCssFile) : ERFAN_SANAT_VERSION;

            wp_enqueue_style(
                'erfansanat-fonts',
                get_theme_file_uri('assets/css/fonts.css'),
                [],
                $fontsCssVer
            );
            $styleDeps[] = 'erfansanat-fonts';
        }

        // Enqueue compiled main stylesheet
        $cssFile    = ERFAN_SANAT_DIR . '/assets/css/styles.css';
        $cssVersion = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;

        wp_enqueue_style(
            'erfansanat-styles',
            ERFAN_SANAT_ASSETS . '/css/styles.css',
            $styleDeps,
            $cssVersion
        );

        // Enqueue theme interactive JavaScript
        $jsFile    = ERFAN_SANAT_DIR . '/assets/js/main.js';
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

        // Scope live-filters script conditionally only where archives or filters are active
        $needsFilters = (function_exists('is_shop') && is_shop())
            || (function_exists('is_product_taxonomy') && is_product_taxonomy())
            || is_post_type_archive('projects')
            || is_tax('project_type')
            || is_tax('city')
            || is_search()
            || is_page_template('page-templates/contact.php')
            || is_page_template('page-templates/page-contact.php')
            || is_page_template('page-templates/page-recruitment.php');

        if ($needsFilters) {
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
        }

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
        $isProjects = is_post_type_archive('projects') || is_tax('project_type') || is_tax('city') || is_singular('projects');
        $isWc = (function_exists('is_woocommerce') && is_woocommerce())
             || (function_exists('is_product') && is_product())
             || (function_exists('is_cart') && is_cart())
             || (function_exists('is_checkout') && is_checkout())
             || (function_exists('is_account_page') && is_account_page())
             || $isProjects
             || is_front_page()
             || is_home()
             || is_singular('post')
             || is_search()
             || is_archive();

        if ($isWc) {
            $wcCssFile = ERFAN_SANAT_DIR . '/assets/css/woocommerce-custom.css';
            $wcCssVer  = file_exists($wcCssFile) ? (string) filemtime($wcCssFile) : ERFAN_SANAT_VERSION;

            $wcStyleDeps = ['erfansanat-styles'];
            foreach (['woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general'] as $wcHandle) {
                if (wp_style_is($wcHandle, 'enqueued') || wp_style_is($wcHandle, 'registered')) {
                    $wcStyleDeps[] = $wcHandle;
                }
            }

            wp_enqueue_style(
                'erfansanat-woocommerce-custom',
                ERFAN_SANAT_ASSETS . '/css/woocommerce-custom.css',
                $wcStyleDeps,
                $wcCssVer
            );
        }

        // Enqueue dedicated guest My Account auth script conditionally
        if (function_exists('is_account_page') && is_account_page()) {
            $accountAuthJsFile = ERFAN_SANAT_DIR . '/assets/js/account-auth.js';
            if (file_exists($accountAuthJsFile)) {
                wp_enqueue_script(
                    'erfansanat-account-auth',
                    ERFAN_SANAT_ASSETS . '/js/account-auth.js',
                    [],
                    (string) filemtime($accountAuthJsFile),
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // Enqueue dedicated FAQ page styles & interactive script conditionally
        $isFaqPage = (function_exists('is_page') && is_page('faq'))
            || (function_exists('is_page_template') && is_page_template('page-templates/page-faq.php'));

        if ($isFaqPage) {
            $faqCssFile = ERFAN_SANAT_DIR . '/assets/css/faq-page.css';
            if (file_exists($faqCssFile)) {
                wp_enqueue_style(
                    'erfansanat-faq-page',
                    ERFAN_SANAT_ASSETS . '/css/faq-page.css',
                    ['erfansanat-styles'],
                    (string) filemtime($faqCssFile)
                );
            }

            $faqJsFile = ERFAN_SANAT_DIR . '/assets/js/faq-page.js';
            if (file_exists($faqJsFile)) {
                wp_enqueue_script(
                    'erfansanat-faq-page',
                    ERFAN_SANAT_ASSETS . '/js/faq-page.js',
                    [],
                    (string) filemtime($faqJsFile),
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // Enqueue dedicated home services slider styles on the front page
        if (function_exists('is_front_page') && is_front_page()) {
            $homeServicesCssFile = ERFAN_SANAT_DIR . '/assets/css/home-services.css';
            if (file_exists($homeServicesCssFile)) {
                wp_enqueue_style(
                    'erfansanat-home-services',
                    ERFAN_SANAT_ASSETS . '/css/home-services.css',
                    ['erfansanat-styles'],
                    (string) filemtime($homeServicesCssFile)
                );
            }
        }

        // Enqueue comment reply script when needed
        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }

    /**
     * Enqueue Elementor compatibility stylesheet after theme styles, elementor-frontend,
     * WooCommerce notices, and active Elementor Kit CSS. Idempotent across multiple hooks.
     */
    public function enqueueElementorCompatAssets(): void {
        if (!function_exists('es_is_elementor_active') || !es_is_elementor_active()) {
            return;
        }

        $compatFile = ERFAN_SANAT_DIR . '/assets/css/elementor-compat.css';
        if (!file_exists($compatFile)) {
            return;
        }

        $deps = [];
        if (wp_style_is('erfansanat-styles', 'enqueued') || wp_style_is('erfansanat-styles', 'registered')) {
            $deps[] = 'erfansanat-styles';
        }
        if (wp_style_is('elementor-frontend', 'enqueued') || wp_style_is('elementor-frontend', 'registered')) {
            $deps[] = 'elementor-frontend';
        }
        if (wp_style_is('e-woocommerce-notices', 'enqueued') || wp_style_is('e-woocommerce-notices', 'registered')) {
            $deps[] = 'e-woocommerce-notices';
        }

        $kitId = (int) get_option('elementor_active_kit', 0);
        if ($kitId > 0) {
            $kitHandle = 'elementor-post-' . $kitId;
            if (wp_style_is($kitHandle, 'enqueued') || wp_style_is($kitHandle, 'registered')) {
                $deps[] = $kitHandle;
            }
        }

        if (wp_style_is('erfansanat-elementor-compat', 'registered')) {
            $wpStyles = wp_styles();
            if (isset($wpStyles->registered['erfansanat-elementor-compat'])) {
                $wpStyles->registered['erfansanat-elementor-compat']->deps = array_values(array_unique(array_merge(
                    $wpStyles->registered['erfansanat-elementor-compat']->deps,
                    $deps
                )));
            }
        }

        $compatVer = (string) filemtime($compatFile);
        wp_enqueue_style(
            'erfansanat-elementor-compat',
            ERFAN_SANAT_ASSETS . '/css/elementor-compat.css',
            array_values(array_unique($deps)),
            $compatVer
        );
    }

    /**
     * Ensure theme fonts, main stylesheet, and Elementor compatibility CSS are enqueued in Elementor Preview.
     */
    public function enqueueElementorPreviewAssets(): void {
        if (!function_exists('es_is_elementor_active') || !es_is_elementor_active()) {
            return;
        }

        $styleDeps = [];
        if (FontManager::isVazirmatnUsed() && !wp_style_is('erfansanat-fonts', 'enqueued')) {
            $fontsCssFile = get_theme_file_path('assets/css/fonts.css');
            if (file_exists($fontsCssFile)) {
                wp_enqueue_style(
                    'erfansanat-fonts',
                    get_theme_file_uri('assets/css/fonts.css'),
                    [],
                    (string) filemtime($fontsCssFile)
                );
                $styleDeps[] = 'erfansanat-fonts';
            }
        } elseif (wp_style_is('erfansanat-fonts', 'enqueued') || wp_style_is('erfansanat-fonts', 'registered')) {
            $styleDeps[] = 'erfansanat-fonts';
        }

        if (!wp_style_is('erfansanat-styles', 'enqueued')) {
            $cssFile    = ERFAN_SANAT_DIR . '/assets/css/styles.css';
            $cssVersion = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;
            wp_enqueue_style(
                'erfansanat-styles',
                ERFAN_SANAT_ASSETS . '/css/styles.css',
                $styleDeps,
                $cssVersion
            );
        }

        $this->enqueueElementorCompatAssets();
    }

    /**
     * Output resource preload hints in wp_head for key webfonts and LCP image.
     */
    public function outputPreloadHints(): void {
        // Preload active WOFF2 webfonts dynamically based on configured typography
        $preloadFonts = function_exists('es_is_on') ? es_is_on('perf_preload_fonts', true) : true;
        if ($preloadFonts) {
            foreach (FontManager::getPreloadFontItems() as $fontUrl) {
                echo '<link rel="preload" href="' . esc_url($fontUrl) . '" as="font" type="font/woff2" crossorigin>' . "\n";
            }
        }

        // Preload LCP hero poster image on front page
        $preloadLcp = function_exists('es_is_on') ? es_is_on('perf_preload_lcp', true) : true;
        if ($preloadLcp && is_front_page()) {
            $videoPoster = function_exists('es_opt') ? (string) es_opt('hero_video_poster', 'images/hero.jpg') : 'images/hero.jpg';
            if (empty($videoPoster)) {
                $videoPoster = 'images/hero.jpg';
            }
            $posterUrl = '';
            if (str_starts_with($videoPoster, 'http://') || str_starts_with($videoPoster, 'https://') || str_starts_with($videoPoster, '//') || str_starts_with($videoPoster, '/')) {
                $posterUrl = function_exists('es_resolve_url') ? es_resolve_url($videoPoster, 'images/hero.jpg') : $videoPoster;
            } elseif (function_exists('es_asset')) {
                $posterUrl = es_asset($videoPoster);
            }
            if ($posterUrl !== '') {
                echo '<link rel="preload" as="image" href="' . esc_url($posterUrl) . '" fetchpriority="high">' . "\n";
            }
        }
    }
}
