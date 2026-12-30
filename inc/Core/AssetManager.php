<?php
/**
 * Asset Manager Module.
 * Enqueues styles and scripts with content-hash versioning, conditional filtering,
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
        add_action('init', [$this, 'registerLiteSpeedNonces']);
    }

    /**
     * Guest nonces are printed into pages LiteSpeed caches; registering their actions
     * lets LiteSpeed serve them through ESI so cached pages never carry an expired nonce.
     */
    public function registerLiteSpeedNonces(): void {
        if (!defined('LSCWP_V') && !has_action('litespeed_nonce')) {
            return;
        }
        do_action('litespeed_nonce', 'erfansanat_nonce');
        do_action('litespeed_nonce', 'es_ajax_nonce');
    }

    /**
     * Resolve theme-relative asset path/URI/version, preferring prebuilt .min siblings unless SCRIPT_DEBUG is true.
     *
     * @param string $relativePath Relative path from theme root (e.g. 'assets/css/styles.css').
     * @return array{path: string, uri: string, ver: string, exists: bool}
     */
    protected function resolveAsset(string $relativePath): array {
        $rel = ltrim($relativePath, '/');
        $useMin = !defined('SCRIPT_DEBUG') || !SCRIPT_DEBUG;

        if ($useMin && preg_match('/^(.+)\.(css|js)$/i', $rel, $m) && !str_ends_with(strtolower($m[1]), '.min')) {
            $minRel  = $m[1] . '.min.' . $m[2];
            $minPath = ERFAN_SANAT_DIR . '/' . $minRel;
            if (is_file($minPath) && filesize($minPath) > 0) {
                $ver = function_exists('es_asset_version')
                    ? es_asset_version($minPath)
                    : (substr((string) @md5_file($minPath), 0, 10) ?: ERFAN_SANAT_VERSION);
                return [
                    'path'   => $minPath,
                    'uri'    => ERFAN_SANAT_URI . '/' . $minRel,
                    'ver'    => $ver,
                    'exists' => true,
                ];
            }
        }

        $rawPath = ERFAN_SANAT_DIR . '/' . $rel;
        $exists  = file_exists($rawPath);
        $ver     = ERFAN_SANAT_VERSION;
        if ($exists) {
            $ver = function_exists('es_asset_version')
                ? es_asset_version($rawPath)
                : (substr((string) @md5_file($rawPath), 0, 10) ?: ERFAN_SANAT_VERSION);
        }
        return [
            'path'   => $rawPath,
            'uri'    => ERFAN_SANAT_URI . '/' . $rel,
            'ver'    => $ver,
            'exists' => $exists,
        ];
    }

    /**
     * Enqueue stylesheets and scripts for the frontend.
     */
    public function enqueueFrontendAssets(): void {
        $styleDeps = [];

        if (FontManager::isVazirmatnUsed()) {
            $builtinFontsCss = FontManager::buildBuiltinFontsCss();
            if ($builtinFontsCss !== '' && function_exists('wp_register_style') && function_exists('wp_add_inline_style')) {
                wp_register_style('erfansanat-fonts', false, [], ERFAN_SANAT_VERSION);
                wp_enqueue_style('erfansanat-fonts');
                wp_add_inline_style('erfansanat-fonts', $builtinFontsCss);
                $styleDeps[] = 'erfansanat-fonts';
            } else {
                $fontsAsset = $this->resolveAsset('assets/css/fonts.css');
                wp_enqueue_style(
                    'erfansanat-fonts',
                    $fontsAsset['uri'],
                    [],
                    $fontsAsset['ver']
                );
                $styleDeps[] = 'erfansanat-fonts';
            }
        }

        // Enqueue compiled main stylesheet
        $stylesAsset = $this->resolveAsset('assets/css/styles.css');
        wp_enqueue_style(
            'erfansanat-styles',
            $stylesAsset['uri'],
            $styleDeps,
            $stylesAsset['ver']
        );

        // Enqueue theme interactive JavaScript
        $mainJsAsset = $this->resolveAsset('assets/js/main.js');
        wp_enqueue_script(
            'erfansanat-main',
            $mainJsAsset['uri'],
            [],
            $mainJsAsset['ver'],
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
            || is_page_template('page-templates/page-recruitment.php')
            || is_page_template('page-templates/recruitment.php')
            || is_page('recruitment');

        if ($needsFilters) {
            $filtersJsAsset = $this->resolveAsset('assets/js/live-filters.js');
            wp_enqueue_script(
                'erfansanat-live-filters',
                $filtersJsAsset['uri'],
                ['erfansanat-main'],
                $filtersJsAsset['ver'],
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

        // FE-18: translated JS UI strings (only those a translation changes; empty on the Persian site).
        wp_localize_script('erfansanat-main', 'erfanSanatI18n', \ErfanSanat\Theme\Core\ScriptStrings::forBrowser());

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
            $singleProdAsset = $this->resolveAsset('assets/js/single-product.js');
            wp_enqueue_script(
                'erfansanat-single-product',
                $singleProdAsset['uri'],
                ['erfansanat-main'],
                $singleProdAsset['ver'],
                [
                    'strategy'  => 'defer',
                    'in_footer' => true,
                ]
            );
        }

        // FE-19a: licenses & honors lightbox (template-parts/licenses/section-grid.php) only on the licenses page.
        $isLicensesPage = (function_exists('is_page_template') && is_page_template('page-templates/page-licenses.php'))
            || (function_exists('is_page') && is_page('licenses-and-honors'));
        if ($isLicensesPage) {
            $licenseJsAsset = $this->resolveAsset('assets/js/license-lightbox.js');
            if ($licenseJsAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-license-lightbox',
                    $licenseJsAsset['uri'],
                    ['erfansanat-main'],
                    $licenseJsAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // FE-19e: auth modal JS only where template-parts/header/site-header.php renders auth-modal.php (same conditions).
        $needAuthModal = !is_user_logged_in() && (
            (function_exists('es_opt') && es_opt('header_account_action', 'direct_link') === 'modal_login')
            || (function_exists('is_product') && is_product())
            || (function_exists('is_page_template') && is_page_template('page-templates/page-recruitment.php'))
            || (function_exists('is_page') && is_page('recruitment'))
        );
        if ($needAuthModal) {
            $authJsAsset = $this->resolveAsset('assets/js/auth-modal.js');
            if ($authJsAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-auth-modal',
                    $authJsAsset['uri'],
                    ['erfansanat-main'],
                    $authJsAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // Keep WooCommerce-only styles off pages that only use shared components.
        $isProjects = is_post_type_archive('projects') || is_tax('project_type') || is_tax('city') || is_singular('projects');
        $isWc = (function_exists('is_woocommerce') && is_woocommerce())
             || (function_exists('is_product') && is_product())
             || (function_exists('is_cart') && is_cart())
             || (function_exists('is_checkout') && is_checkout())
             || (function_exists('is_account_page') && is_account_page());
        $styleDeps = ['erfansanat-styles'];
        if ($isWc) {
            foreach (['woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general'] as $handle) {
                if (wp_style_is($handle, 'enqueued') || wp_style_is($handle, 'registered')) {
                    $styleDeps[] = $handle;
                }
            }
        }
        // Skip theme-components.css on pure blog views where cards-blog.css provides all card styles.
        $isPureBlogArchive = is_home() || is_category() || is_tag() || is_author() || is_date();
        if ($isWc || $isProjects || is_front_page() || is_search() || (is_archive() && !$isPureBlogArchive)) {
            $components = $this->resolveAsset('assets/css/theme-components.css');
            wp_enqueue_style('erfansanat-components', $components['uri'], $styleDeps, $components['ver']);
        }
        if ($isWc) {
            $wcCssAsset = $this->resolveAsset('assets/css/woocommerce-custom.css');
            wp_enqueue_style('erfansanat-woocommerce-custom', $wcCssAsset['uri'], ['erfansanat-components'], $wcCssAsset['ver']);
        }

        // FE-19f: price range slider styles (split out of styles.css) only where woocommerce/archive-product.php renders it.
        $isShopArchive = (function_exists('is_shop') && is_shop())
            || (function_exists('is_product_taxonomy') && is_product_taxonomy());
        if ($isShopArchive) {
            $priceRangeCssAsset = $this->resolveAsset('assets/css/shop-price-range.css');
            if ($priceRangeCssAsset['exists']) {
                wp_enqueue_style(
                    'erfansanat-shop-price-range',
                    $priceRangeCssAsset['uri'],
                    ['erfansanat-styles'],
                    $priceRangeCssAsset['ver']
                );
            }
        }

        // Enqueue dedicated guest My Account auth script conditionally
        if (function_exists('is_account_page') && is_account_page()) {
            $accountAuthAsset = $this->resolveAsset('assets/js/account-auth.js');
            if ($accountAuthAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-account-auth',
                    $accountAuthAsset['uri'],
                    [],
                    $accountAuthAsset['ver'],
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
            $faqCssAsset = $this->resolveAsset('assets/css/faq-page.css');
            if ($faqCssAsset['exists']) {
                wp_enqueue_style(
                    'erfansanat-faq-page',
                    $faqCssAsset['uri'],
                    ['erfansanat-styles'],
                    $faqCssAsset['ver']
                );
            }

            $faqJsAsset = $this->resolveAsset('assets/js/faq-page.js');
            if ($faqJsAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-faq-page',
                    $faqJsAsset['uri'],
                    [],
                    $faqJsAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // Enqueue dedicated home services slider styles on the front page
        if (function_exists('is_front_page') && is_front_page()) {
            $homeServicesAsset = $this->resolveAsset('assets/css/home-services.css');
            if ($homeServicesAsset['exists']) {
                wp_enqueue_style(
                    'erfansanat-home-services',
                    $homeServicesAsset['uri'],
                    ['erfansanat-styles'],
                    $homeServicesAsset['ver']
                );
            }

            // FE-19d: history timeline styles (split out of styles.css) for the front-page timeline section.
            $timelineCssAsset = $this->resolveAsset('assets/css/home-timeline.css');
            if ($timelineCssAsset['exists']) {
                wp_enqueue_style(
                    'erfansanat-home-timeline',
                    $timelineCssAsset['uri'],
                    ['erfansanat-styles'],
                    $timelineCssAsset['ver']
                );
            }

            // FE-19c: home hero scene switcher / inline video / LED matrix (template-parts/home/section-hero.php) is a front-page section only.
            $heroJsAsset = $this->resolveAsset('assets/js/home-hero.js');
            if ($heroJsAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-home-hero',
                    $heroJsAsset['uri'],
                    ['erfansanat-main'],
                    $heroJsAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }

            // FE-19b: history timeline (template-parts/home/section-timeline.php) is a front-page section only.
            $timelineJsAsset = $this->resolveAsset('assets/js/home-timeline.js');
            if ($timelineJsAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-home-timeline',
                    $timelineJsAsset['uri'],
                    ['erfansanat-main'],
                    $timelineJsAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }

            $heroShown    = !function_exists('es_is_on') || es_is_on('section_hero_enabled', true);
            $heroEseStyle = function_exists('es_opt') ? (string) es_opt('hero_ese_style', 'led_matrix') : 'led_matrix';
            if (!in_array($heroEseStyle, ['led_matrix', 'led_ese', 'classic', 'none'], true)) {
                $heroEseStyle = 'led_matrix';
            }
            if ($heroShown && $heroEseStyle === 'led_matrix') {
                $heroLogoLedAsset = $this->resolveAsset('assets/js/hero-logo-led.js');
                if ($heroLogoLedAsset['exists']) {
                    wp_enqueue_script(
                        'erfansanat-hero-logo-led',
                        $heroLogoLedAsset['uri'],
                        [],
                        $heroLogoLedAsset['ver'],
                        [
                            'strategy'  => 'defer',
                            'in_footer' => true,
                        ]
                    );
                }
            }
        }

        // Enqueue 404 animation stylesheet conditionally
        if (is_404()) {
            $page404Asset = $this->resolveAsset('assets/css/page-404.css');
            if ($page404Asset['exists']) {
                wp_enqueue_style(
                    'erfansanat-page-404',
                    $page404Asset['uri'],
                    ['erfansanat-styles'],
                    $page404Asset['ver']
                );
            }
        }

        // Enqueue lightweight blog, archive & search card styles on non-WC views
        $isBlogView = is_home()
            || is_singular('post')
            || is_category()
            || is_tag()
            || is_author()
            || is_date()
            || (!$isWc && (is_search() || is_archive()));
        if ($isBlogView) {
            $cardsBlogAsset = $this->resolveAsset('assets/css/cards-blog.css');
            if ($cardsBlogAsset['exists']) {
                wp_enqueue_style(
                    'erfansanat-cards-blog',
                    $cardsBlogAsset['uri'],
                    ['erfansanat-styles'],
                    $cardsBlogAsset['ver']
                );
            }
        }

        // Enqueue single project gallery & sidebar script conditionally
        if (is_singular('projects')) {
            $singleProjAsset = $this->resolveAsset('assets/js/single-project.js');
            if ($singleProjAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-single-project',
                    $singleProjAsset['uri'],
                    ['erfansanat-main'],
                    $singleProjAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // Enqueue unified shop & projects archive UI script conditionally
        $isArchiveUi = (function_exists('is_shop') && is_shop())
            || (function_exists('is_product_taxonomy') && is_product_taxonomy())
            || is_post_type_archive('projects')
            || is_tax('project_type')
            || is_tax('city')
            || is_search();
        if ($isArchiveUi) {
            $archiveUiAsset = $this->resolveAsset('assets/js/archive-ui.js');
            if ($archiveUiAsset['exists']) {
                wp_enqueue_script(
                    'erfansanat-archive-ui',
                    $archiveUiAsset['uri'],
                    ['erfansanat-main'],
                    $archiveUiAsset['ver'],
                    [
                        'strategy'  => 'defer',
                        'in_footer' => true,
                    ]
                );
            }
        }

        // Enqueue comment reply script when needed
        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }

    /**
     * True when the current request actually uses Elementor (builder post, preview, or Theme Builder location).
     */
    protected function shouldLoadElementorCompat(): bool {
        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return true;
        }
        if (function_exists('es_is_built_with_elementor') && es_is_built_with_elementor()) {
            return true;
        }
        if (function_exists('es_elementor_has_location')) {
            foreach (['header', 'footer', 'single', 'archive'] as $location) {
                if (es_elementor_has_location($location)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Enqueue Elementor compatibility stylesheet after theme styles, elementor-frontend,
     * WooCommerce notices, and active Elementor Kit CSS. Idempotent across multiple hooks.
     */
    public function enqueueElementorCompatAssets(): void {
        if (!function_exists('es_is_elementor_active') || !es_is_elementor_active()) {
            return;
        }

        if (!$this->shouldLoadElementorCompat()) {
            return;
        }

        $compatAsset = $this->resolveAsset('assets/css/elementor-compat.css');
        if (!$compatAsset['exists']) {
            return;
        }

        $deps = [];
        if (wp_style_is('erfansanat-styles', 'enqueued') || wp_style_is('erfansanat-styles', 'registered')) {
            $deps[] = 'erfansanat-styles';
        }
        if (wp_style_is('elementor-frontend', 'enqueued')) {
            $deps[] = 'elementor-frontend';
        }
        if (wp_style_is('e-woocommerce-notices', 'enqueued')) {
            $deps[] = 'e-woocommerce-notices';
        }

        $kitId = (int) get_option('elementor_active_kit', 0);
        if ($kitId > 0) {
            $kitHandle = 'elementor-post-' . $kitId;
            if (wp_style_is($kitHandle, 'enqueued')) {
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

        wp_enqueue_style(
            'erfansanat-elementor-compat',
            $compatAsset['uri'],
            array_values(array_unique($deps)),
            $compatAsset['ver']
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
            $builtinFontsCss = FontManager::buildBuiltinFontsCss();
            if ($builtinFontsCss !== '' && function_exists('wp_register_style') && function_exists('wp_add_inline_style')) {
                wp_register_style('erfansanat-fonts', false, [], ERFAN_SANAT_VERSION);
                wp_enqueue_style('erfansanat-fonts');
                wp_add_inline_style('erfansanat-fonts', $builtinFontsCss);
                $styleDeps[] = 'erfansanat-fonts';
            } else {
                $fontsAsset = $this->resolveAsset('assets/css/fonts.css');
                if ($fontsAsset['exists']) {
                    wp_enqueue_style(
                        'erfansanat-fonts',
                        $fontsAsset['uri'],
                        [],
                        $fontsAsset['ver']
                    );
                    $styleDeps[] = 'erfansanat-fonts';
                }
            }
        } elseif (wp_style_is('erfansanat-fonts', 'enqueued') || wp_style_is('erfansanat-fonts', 'registered')) {
            $styleDeps[] = 'erfansanat-fonts';
        }

        if (!wp_style_is('erfansanat-styles', 'enqueued')) {
            $stylesAsset = $this->resolveAsset('assets/css/styles.css');
            wp_enqueue_style(
                'erfansanat-styles',
                $stylesAsset['uri'],
                $styleDeps,
                $stylesAsset['ver']
            );
        }

        $this->enqueueElementorCompatAssets();
    }

    /**
     * Collect key preload resources (active WOFF2 webfonts + front-page LCP hero image)
     * once per request so both `<head>` preload tags and HTTP `Link:` Early Hints stay in sync.
     *
     * @return array{fonts: array<int, string>, lcp_image: array{url: string, srcset: string, sizes: string}|null}
     */
    public static function collectPreloadResources(bool $resetCache = false): array {
        static $cachedSig = '';
        static $cachedVal = null;

        if ($resetCache) {
            $cachedSig = '';
            $cachedVal = null;
        }

        $preloadFonts = function_exists('es_is_on') ? es_is_on('perf_preload_fonts', true) : true;
        $preloadLcp   = function_exists('es_is_on') ? es_is_on('perf_preload_lcp', true) : true;
        $heroShown    = !function_exists('es_is_on') || es_is_on('section_hero_enabled', true);
        $isFront      = function_exists('is_front_page') && is_front_page();
        $posterOpt    = ($preloadLcp && $heroShown && $isFront && function_exists('es_opt'))
            ? (string) es_opt('hero_video_poster', 'images/hero.webp')
            : '';

        $singularId = (!$isFront && function_exists('is_singular') && function_exists('get_queried_object_id') && is_singular(['product', 'post', 'projects']))
            ? (int) get_queried_object_id()
            : 0;
        $sig = ($preloadFonts ? '1' : '0') . ($preloadLcp ? '1' : '0') . ($heroShown ? '1' : '0') . ($isFront ? '1' : '0') . '|' . $posterOpt . '|' . $singularId;
        if ($cachedVal !== null && $cachedSig === $sig) {
            return $cachedVal;
        }

        $fonts    = [];
        $lcpImage = null;

        // Preload active WOFF2 webfonts dynamically based on configured typography
        if ($preloadFonts) {
            foreach (FontManager::getPreloadFontItems() as $fontUrl) {
                $url = trim((string) $fontUrl);
                if ($url !== '') {
                    $fonts[] = $url;
                }
            }
        }

        // Preload LCP hero poster image on front page
        if ($preloadLcp && $heroShown && $isFront) {
            $videoPoster = $posterOpt;
            if (empty($videoPoster)) {
                $videoPoster = 'images/hero.webp';
            }
            $posterUrl    = '';
            $posterSrcset = '';
            $posterSizes  = '';
            $heroLcpSizes = '(max-width: 1300px) calc(100vw - 2rem), 1236px';
            if (ctype_digit(trim($videoPoster)) && (int) $videoPoster > 0) {
                $posterId = (int) $videoPoster;
                if (function_exists('wp_get_attachment_image_srcset')) {
                    $srcset = wp_get_attachment_image_srcset($posterId, '1536x1536');
                    if (is_string($srcset) && $srcset !== '') {
                        $posterSrcset = $srcset;
                        $posterSizes  = $heroLcpSizes;
                    }
                }
                if (function_exists('wp_get_attachment_image_url')) {
                    $largeUrl = (string) (wp_get_attachment_image_url($posterId, '1536x1536') ?: wp_get_attachment_image_url($posterId, 'full') ?: '');
                    if ($largeUrl !== '') {
                        $posterUrl = $largeUrl;
                    }
                }
            } elseif (str_starts_with($videoPoster, 'http://') || str_starts_with($videoPoster, 'https://') || str_starts_with($videoPoster, '//') || str_starts_with($videoPoster, '/')) {
                $posterUrl = function_exists('es_resolve_url') ? es_resolve_url($videoPoster, 'images/hero.webp') : $videoPoster;
                if (function_exists('attachment_url_to_postid') && $posterUrl !== '') {
                    $posterId = (int) attachment_url_to_postid($posterUrl);
                    if ($posterId > 0 && function_exists('wp_get_attachment_image_srcset')) {
                        $srcset = wp_get_attachment_image_srcset($posterId, '1536x1536');
                        if (is_string($srcset) && $srcset !== '') {
                            $posterSrcset = $srcset;
                            $posterSizes  = $heroLcpSizes;
                        }
                        $largeUrl = wp_get_attachment_image_url($posterId, '1536x1536');
                        if (is_string($largeUrl) && $largeUrl !== '') {
                            $posterUrl = $largeUrl;
                        }
                    }
                }
            } elseif (function_exists('es_asset')) {
                $posterUrl = es_asset($videoPoster);
                $normalizedPoster = ltrim(preg_replace('#^assets/#', '', trim($videoPoster)) ?? '', '/');
                if (in_array($normalizedPoster, ['images/hero.webp', 'images/hero.jpg'], true)) {
                    $variants = [];
                    foreach ([640 => 'images/hero-640w.webp', 960 => 'images/hero.webp', 1280 => 'images/hero-1280w.webp'] as $w => $rel) {
                        if (defined('ERFAN_SANAT_DIR') && is_file(ERFAN_SANAT_DIR . '/assets/' . $rel)) {
                            $variants[] = es_asset($rel) . ' ' . $w . 'w';
                        }
                    }
                    if (count($variants) >= 2) {
                        $posterSrcset = implode(', ', $variants);
                        $posterSizes  = $heroLcpSizes;
                    }
                }
            }
            if ($posterUrl !== '') {
                $lcpImage = [
                    'url'    => $posterUrl,
                    'srcset' => $posterSrcset,
                    'sizes'  => $posterSizes,
                ];
            }
        }

        // Product / post / project pages: their featured image is the LCP element.
        if ($preloadLcp && $lcpImage === null && $singularId > 0 && function_exists('get_post_thumbnail_id') && is_singular(['product', 'post', 'projects'])) {
            $featuredId = (int) get_post_thumbnail_id($singularId);
            $featured   = $featuredId > 0 && function_exists('wp_get_attachment_image_url')
                ? (string) wp_get_attachment_image_url($featuredId, 'large')
                : '';
            if ($featured !== '') {
                $srcset = function_exists('wp_get_attachment_image_srcset') ? (string) wp_get_attachment_image_srcset($featuredId, 'large') : '';
                $sizes  = function_exists('wp_get_attachment_image_sizes') ? (string) wp_get_attachment_image_sizes($featuredId, 'large') : '';
                $lcpImage = [
                    'url'    => $featured,
                    'srcset' => ($srcset !== '' && $sizes !== '') ? $srcset : '',
                    'sizes'  => ($srcset !== '' && $sizes !== '') ? $sizes : '',
                ];
            }
        }

        $cachedSig = $sig;
        $cachedVal = [
            'fonts'     => array_values(array_unique($fonts)),
            'lcp_image' => $lcpImage,
        ];

        return $cachedVal;
    }

    /**
     * Output resource preload hints in wp_head for key webfonts and LCP image.
     */
    public function outputPreloadHints(): void {
        $resources = self::collectPreloadResources();

        foreach ($resources['fonts'] as $fontUrl) {
            echo '<link rel="preload" href="' . esc_url($fontUrl) . '" as="font" type="font/woff2" crossorigin>' . "\n";
        }

        $lcp = $resources['lcp_image'];
        if (is_array($lcp) && !empty($lcp['url'])) {
            $attrs = 'rel="preload" as="image" href="' . esc_url($lcp['url']) . '" fetchpriority="high"';
            if (!empty($lcp['srcset'])) {
                $attrs .= ' imagesrcset="' . esc_attr($lcp['srcset']) . '" imagesizes="' . esc_attr($lcp['sizes']) . '"';
            }
            echo '<link ' . $attrs . '>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes built with esc_url()/esc_attr() above
        }
    }
}
