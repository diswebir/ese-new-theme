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
        CacheManager::init();
        FontManager::init();
        AssetManager::init();
        \ErfanSanat\Theme\Admin\SectionManager::init();

        // Boot custom post types & taxonomies
        \ErfanSanat\Theme\PostTypes\Projects::init();
        \ErfanSanat\Theme\PostTypes\SiteReports::init();
        \ErfanSanat\Theme\Taxonomies\ProjectTaxonomies::init();

        // Boot Elementor & Elementor Pro compatibility layer (safe no-op when plugin is inactive)
        \ErfanSanat\Theme\Integrations\Elementor::init();

        // Boot AJAX Search, Filters & Cart Handler
        \ErfanSanat\Theme\Ajax\SearchHandler::init();
        \ErfanSanat\Theme\Ajax\FilterHandler::init();
        \ErfanSanat\Theme\Ajax\CartHandler::init();

        // Boot Forms Engine
        \ErfanSanat\Theme\Forms\FormHandler::init();

        // Boot SEO & Schemas
        \ErfanSanat\Theme\SEO\SchemaManager::init();
        \ErfanSanat\Theme\SEO\MetaManager::init();
        \ErfanSanat\Theme\SEO\SeoOverrides::init();
        \ErfanSanat\Theme\SEO\LegacyLanguageRedirects::init();
        \ErfanSanat\Theme\SEO\AttachmentRedirects::init();

        // Language map: /en and /ar twins, header switcher, hreflang (#33)
        \ErfanSanat\Theme\LanguageMap\Module::init();

        // Boot WooCommerce Shop Manager (pricing, catalog mode, stock & ordering options)
        \ErfanSanat\Theme\WooCommerce\ShopManager::init();

        // Boot WooCommerce Transactional Page Guard (prevents leaked/cached account, checkout & cart snapshots)
        \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::init();

        // Boot Theme Options frontend CSS tokens, custom CSS, and scripts unconditionally
        \ErfanSanat\Theme\Admin\ThemeOptions::registerFrontendHooks();

        // Boot GitHub Releases Theme Auto-Updater (admin, cron & WP-CLI only)
        ThemeUpdater::init();

        // Boot admin modules if in WP Admin
        if (is_admin()) {
            \ErfanSanat\Theme\Admin\ThemeOptions::init();
            \ErfanSanat\Theme\Admin\SalesExpertManager::init();
            \ErfanSanat\Theme\Admin\SubmissionsManager::init();
            \ErfanSanat\Theme\Admin\ProductMetaboxes::init();
            \ErfanSanat\Theme\Admin\ProjectMetaboxes::init();
            \ErfanSanat\Theme\Admin\TaxonomyMetaboxes::init();
            \ErfanSanat\Theme\Navigation\NavMenuMetaBox::init();
        }
    }

    /**
     * Add fixed-header and topbar state classes to <body> for zero-CLS header clearance.
     *
     * @param array<int, string> $classes Existing body classes.
     * @return array<int, string>
     */
    public function filterHeaderBodyClasses(array $classes): array {
        $isProtectedManaged = class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            && \ErfanSanat\Theme\Integrations\Elementor::isProtectedManagedPage();
        if (function_exists('is_page_template') && is_page_template('elementor_canvas') && !$isProtectedManaged) {
            return $classes;
        }
        $hasElementorHeader = function_exists('es_elementor_has_location') && es_elementor_has_location('header');
        if (!$hasElementorHeader) {
            $stickyMode = function_exists('es_opt') ? (string) es_opt('header_sticky_mode', 'fixed') : 'fixed';
            $bgStyle    = function_exists('es_opt') ? (string) es_opt('header_bg_style', 'glass') : 'glass';
            $isTransparentHome = ($bgStyle === 'transparent_home' && function_exists('is_front_page') && is_front_page());

            if ($stickyMode === 'static') {
                $classes[] = 'es-static-header-active';
            } elseif (!$isTransparentHome) {
                $classes[] = 'es-fixed-header-active';
            }
            if (function_exists('es_is_on') && es_is_on('topbar_enable', true)) {
                $classes[] = 'es-topbar-active';
                if (es_is_on('topbar_mobile_enable', false)) {
                    $classes[] = 'es-topbar-mobile-active';
                }
            }
        }
        if (!function_exists('es_is_on') || es_is_on('perf_gpu_static_blobs', true)) {
            $classes[] = 'es-gpu-static-blobs';
        }
        if (!function_exists('es_is_on') || es_is_on('perf_gpu_light_glass', true)) {
            $classes[] = 'es-gpu-light-glass';
        }
        return array_values(array_unique($classes));
    }

    /**
     * Define core theme constants.
     */
    protected function defineConstants(): void {
        if (!defined('ERFAN_SANAT_DIR')) {
            define('ERFAN_SANAT_DIR', get_template_directory());
        }
        if (!defined('ERFAN_SANAT_VERSION')) {
            $liveStyleVersion = function_exists('es_read_style_css_version')
                ? es_read_style_css_version(ERFAN_SANAT_DIR . '/style.css')
                : '';
            if ($liveStyleVersion !== '') {
                define('ERFAN_SANAT_VERSION', $liveStyleVersion);
            } else {
                define('ERFAN_SANAT_VERSION', '2.13.0');
            }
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
        add_action('after_setup_theme', [$this, 'setupTheme'], 1);
        add_action('after_switch_theme', [$this, 'handleThemeSwitch']);
        add_action('init', [$this, 'runDeferredMigrations'], 5);
        add_filter('navigation_markup_template', [$this, 'filterPaginationMarkup'], 10, 2);
        add_filter('paginate_links_output', [$this, 'addPaginationRelLinks'], 10, 2);
        add_filter('previous_comments_link_attributes', static fn (string $attrs): string => trim($attrs . ' rel="prev"'));
        add_filter('next_comments_link_attributes', static fn (string $attrs): string => trim($attrs . ' rel="next"'));
        add_filter('get_the_archive_title_prefix', '__return_empty_string');
        add_filter('the_content', [$this, 'demoteContentH1'], 20);
        add_filter('body_class', [$this, 'filterHeaderBodyClasses']);

        // WooCommerce account localization & Persian fallback filters (only under Persian locales)
        $isPersianLocale = str_starts_with(function_exists('determine_locale') ? determine_locale() : get_locale(), 'fa');
        if ($isPersianLocale) {
            add_filter('woocommerce_account_orders_columns', [$this, 'filterAccountOrdersColumns'], 20);
            add_filter('woocommerce_my_account_my_orders_actions', [$this, 'filterAccountOrdersActions'], 20, 2);
            add_filter('gettext', [$this, 'translateWooCommerceStrings'], 20, 3);
            add_filter('gettext_with_context', [$this, 'translateWooCommerceContextStrings'], 20, 4);
            add_filter('woocommerce_product_single_add_to_cart_text', [$this, 'filterSingleAddToCartText']);
            add_filter('woocommerce_reset_variations_link', [$this, 'filterResetVariationsLink']);
        }

        // Single Product Page: remove default WooCommerce summary hooks that our
        // custom template (template-parts/product/summary.php) renders manually.
        add_action('wp', [$this, 'unhookSingleProductSummary']);

        // Phase 2 cache invalidation hooks for page URLs, urban portfolio counts, mega-menu taxonomy trees & category thumbnails
        $clearPageUrls = static function (): void {
            if (function_exists('es_clear_page_url_cache')) {
                es_clear_page_url_cache();
            }
        };
        add_action('save_post_page', $clearPageUrls);
        add_action('update_option_page_for_posts', $clearPageUrls);
        add_action('update_option_woocommerce_shop_page_id', $clearPageUrls);
        add_action('update_option_woocommerce_cart_page_id', $clearPageUrls);
        add_action('update_option_woocommerce_checkout_page_id', $clearPageUrls);
        add_action('update_option_woocommerce_myaccount_page_id', $clearPageUrls);

        $clearProjectCaches = static function (): void {
            if (function_exists('es_clear_urban_projects_cache')) {
                es_clear_urban_projects_cache();
            }
            if (class_exists('\ErfanSanat\Theme\Navigation\MenuRegistry', false)) {
                \ErfanSanat\Theme\Navigation\MenuRegistry::clearTaxonomyCache();
            } else {
                delete_transient('es_menu_tax_groups_v1');
            }
            if (class_exists('\ErfanSanat\Theme\Admin\SiteBugFixer', false)) {
                \ErfanSanat\Theme\Admin\SiteBugFixer::clearTermCache();
            }
        };
        add_action('save_post_projects', $clearProjectCaches);
        add_action('edited_project_type', $clearProjectCaches);
        add_action('delete_project_type', $clearProjectCaches);
        add_action('edited_city', $clearProjectCaches);
        add_action('delete_city', $clearProjectCaches);

        $clearProductCatCaches = static function (): void {
            if (function_exists('es_clear_product_cat_image_cache')) {
                es_clear_product_cat_image_cache();
            }
            if (class_exists('\ErfanSanat\Theme\Navigation\MenuRegistry', false)) {
                \ErfanSanat\Theme\Navigation\MenuRegistry::clearTaxonomyCache();
            } else {
                delete_transient('es_menu_tax_groups_v1');
            }
            if (class_exists('\ErfanSanat\Theme\Admin\SiteBugFixer', false)) {
                \ErfanSanat\Theme\Admin\SiteBugFixer::clearTermCache();
            }
        };
        add_action('save_post_product', $clearProductCatCaches);
        add_action('edited_product_cat', $clearProductCatCaches);
        add_action('delete_product_cat', $clearProductCatCaches);

        $clearOnPostLifecycle = static function (int $postId, mixed $post = null) use ($clearPageUrls, $clearProjectCaches, $clearProductCatCaches): void {
            $pt = ($post instanceof \WP_Post)
                ? (string) $post->post_type
                : (function_exists('get_post_type') ? (string) get_post_type($postId) : '');
            if ($pt === 'page') {
                $clearPageUrls();
            } elseif ($pt === 'projects') {
                $clearProjectCaches();
            } elseif ($pt === 'product') {
                $clearProductCatCaches();
            }
        };
        add_action('deleted_post', $clearOnPostLifecycle, 10, 2);
        add_action('trashed_post', $clearOnPostLifecycle);
        add_action('untrashed_post', $clearOnPostLifecycle);

        add_action('set_object_terms', static function (int $objectId, array $terms, array $ttIds, string $taxonomy) use ($clearProjectCaches, $clearProductCatCaches): void {
            if ($taxonomy === 'project_type' || $taxonomy === 'city') {
                $clearProjectCaches();
            } elseif ($taxonomy === 'product_cat') {
                $clearProductCatCaches();
            }
        }, 10, 4);

        // Save custom comment/review meta (organization/city & star rating)
        add_filter('preprocess_comment', [$this, 'normalizeProductCommentType']);
        add_action('comment_post', [$this, 'saveCommentCustomMeta']);
        add_filter('comment_form_default_fields', [$this, 'removeCommentWebsiteField']);
        add_filter('get_comment_author_link', [$this, 'stripCommentAuthorUrl'], 10, 2);
        add_filter('comment_text', [$this, 'prependCommentStarRating'], 10, 2);
    }

    /**
     * Normalize <h1> tags inside filtered content so every page keeps a single semantic <h1>.
     *
     * Templates with their own outer <h1> demote all content <h1> tags to <h2>.
     * Templates that delegate the primary <h1> to the_content() (My Account and
     * Elementor singular templates without an outer <h1>) preserve their first <h1>,
     * demote any duplicate <h1> tags, and emit an accessible title <h1> if none exists.
     */
    public function demoteContentH1(string $content): string {
        $preserveFirst = $this->shouldPreserveFirstContentH1();

        if ($content === '' || stripos($content, '<h1') === false) {
            if ($preserveFirst && $this->shouldInjectMissingContentH1Fallback()) {
                $postId = function_exists('get_the_ID') ? (int) get_the_ID() : 0;
                $title  = function_exists('get_the_title') ? trim(wp_strip_all_tags((string) get_the_title($postId))) : '';
                if ($title !== '') {
                    $heading = '<h1 class="screen-reader-text sr-only">' . esc_html($title) . '</h1>';
                    return $content !== '' ? $heading . "\n" . $content : $heading;
                }
            }
            return $content;
        }

        if (!$preserveFirst) {
            $content = (string) preg_replace('/<h1(\b[^>]*)>/i', '<h2$1>', $content);
            $content = (string) preg_replace('/<\/h1>/i', '</h2>', $content);
            return $content;
        }

        $seenFirstOpen = false;
        $insideKeptH1  = false;

        return (string) preg_replace_callback(
            '/<(\/?)h1(\b[^>]*)?>/i',
            static function (array $matches) use (&$seenFirstOpen, &$insideKeptH1): string {
                $isClose = ($matches[1] === '/');
                $attrs   = $matches[2] ?? '';

                if (!$isClose) {
                    if (!$seenFirstOpen) {
                        $seenFirstOpen = true;
                        $insideKeptH1  = true;
                        return $matches[0];
                    }
                    return '<h2' . $attrs . '>';
                }

                if ($insideKeptH1) {
                    $insideKeptH1 = false;
                    return $matches[0];
                }

                return '</h2>';
            },
            $content
        );
    }

    /**
     * Determine whether the current the_content filter pass owns the page's sole <h1>.
     */
    protected function shouldPreserveFirstContentH1(): bool {
        if (!function_exists('doing_filter') || !doing_filter('the_content')) {
            return false;
        }
        if (function_exists('is_admin') && is_admin()) {
            return false;
        }
        if (function_exists('is_feed') && is_feed()) {
            return false;
        }
        if (!function_exists('in_the_loop') || !in_the_loop()) {
            return false;
        }
        if (!function_exists('is_main_query') || !is_main_query()) {
            return false;
        }

        $postId    = function_exists('get_the_ID') ? (int) get_the_ID() : 0;
        $queriedId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
        if ($postId <= 0 || $queriedId <= 0 || $postId !== $queriedId) {
            return false;
        }

        // Custom theme page templates (e.g. page-templates/page-services.php) render an outer <h1>.
        $tplSlug = function_exists('get_page_template_slug') ? (string) get_page_template_slug($postId) : '';
        if ($tplSlug !== '' && $tplSlug !== 'default' && !str_starts_with($tplSlug, 'elementor_')) {
            return false;
        }

        if (function_exists('is_account_page') && is_account_page()) {
            return true;
        }

        $isElementorTemplate = function_exists('is_page_template')
            && (is_page_template('elementor_canvas') || is_page_template('elementor_header_footer'));
        if ($isElementorTemplate) {
            return true;
        }

        if (
            (function_exists('is_front_page') && is_front_page())
            || (function_exists('is_product') && is_product())
            || (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
        ) {
            return false;
        }

        if (function_exists('es_elementor_has_location') && es_elementor_has_location('single')) {
            return false;
        }

        return function_exists('is_singular')
            && is_singular()
            && function_exists('es_is_built_with_elementor')
            && es_is_built_with_elementor($postId);
    }

    /**
     * Guard fallback <h1> injection so it never emits inside <head> or Elementor editor previews.
     */
    protected function shouldInjectMissingContentH1Fallback(): bool {
        if (function_exists('doing_action') && doing_action('wp_head')) {
            return false;
        }
        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return false;
        }
        return true;
    }

    /**
     * Run idempotent theme options migrations on init.
     */
    public function runDeferredMigrations(): void {
        if (function_exists('es_maybe_migrate_options')) {
            es_maybe_migrate_options();
        }
        if (is_admin() && function_exists('es_maybe_split_options_autoload')) {
            es_maybe_split_options_autoload();
        }
    }

    /**
     * Flush rewrite rules cleanly on theme switch and ensure migrations run.
     */
    public function handleThemeSwitch(): void {
        if (function_exists('es_maybe_migrate_options')) {
            es_maybe_migrate_options();
        }
        if (function_exists('es_maybe_split_options_autoload')) {
            es_maybe_split_options_autoload();
        }
        flush_rewrite_rules(false);
    }

    /**
     * Filter single product Add to Cart button label.
     *
     * @return string
     */
    public function filterSingleAddToCartText(): string {
        return function_exists('es_buy_button_text') ? es_buy_button_text() : __('افزودن به سبد خرید', 'erfansanat');
    }

    /**
     * Filter reset variations link text to Persian.
     *
     * @param string $link
     * @return string
     */
    public function filterResetVariationsLink(string $link): string {
        return str_replace(['>Clear<', '>پاک کردن<'], '>پاک کردن گزینه‌ها<', $link);
    }

    /**
     * Ensure comments submitted on WooCommerce products are stored as 'review' type.
     *
     * @param array<string, mixed> $commentdata
     * @return array<string, mixed>
     */
    public function normalizeProductCommentType(array $commentdata): array {
        $postId = isset($commentdata['comment_post_ID']) ? (int) $commentdata['comment_post_ID'] : 0;
        if ($postId > 0 && get_post_type($postId) === 'product' && empty($commentdata['comment_parent'])) {
            $commentdata['comment_type'] = 'review';
        }
        return $commentdata;
    }

    /**
     * Save custom comment/review meta fields (rating for posts/products/projects, comment_org for products).
     *
     * @param int $commentId
     */
    public function saveCommentCustomMeta(int $commentId): void {
        $comment = get_comment($commentId);
        if (!$comment) {
            return;
        }
        $postId   = (int) $comment->comment_post_ID;
        $postType = get_post_type($postId);
        if (!in_array($postType, ['product', 'post', 'projects'], true)) {
            return;
        }
        if ($postType === 'product' && isset($_POST['comment_org']) && is_string($_POST['comment_org'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comment_post hook: core comment submissions carry no nonce; values are sanitized
            $org = sanitize_text_field(wp_unslash($_POST['comment_org'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comment_post hook: core comment submissions carry no nonce; values are sanitized
            if (!empty($org)) {
                update_comment_meta($commentId, 'comment_org', $org);
            }
        }
        if (isset($_POST['rating']) && is_numeric($_POST['rating'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comment_post hook: core comment submissions carry no nonce; values are sanitized
            $rating = (int) $_POST['rating']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comment_post hook: core comment submissions carry no nonce; values are sanitized
            if ($rating >= 1 && $rating <= 5) {
                update_comment_meta($commentId, 'rating', $rating);
                if ($postType === 'product') {
                    if (class_exists('\WC_Comments') && method_exists('\WC_Comments', 'clear_transients')) {
                        \WC_Comments::clear_transients($postId);
                    }
                    if (function_exists('wc_delete_product_transients')) {
                        wc_delete_product_transients($postId);
                    }
                }
            }
        }
    }

    /**
     * Remove website URL field from WordPress comment forms.
     *
     * @param array<string, string> $fields
     * @return array<string, string>
     */
    public function removeCommentWebsiteField(array $fields): array {
        unset($fields['url']);
        return $fields;
    }

    /**
     * Strip external website link from comment author display.
     *
     * @param string $return
     * @param string $author
     * @return string
     */
    public function stripCommentAuthorUrl(string $return, string $author): string {
        return esc_html($author);
    }

    /**
     * Prepend star rating display to comment text on single blog posts / projects.
     *
     * @param string          $text
     * @param \WP_Comment|int $comment
     * @return string
     */
    public function prependCommentStarRating(string $text, $comment = null): string {
        if (is_admin()) {
            return $text;
        }
        $commentObj = $comment instanceof \WP_Comment ? $comment : ($comment ? get_comment($comment) : get_comment());
        if (!$commentObj) {
            return $text;
        }
        $postType = get_post_type((int) $commentObj->comment_post_ID);
        if ($postType === 'product') {
            return $text;
        }
        $rating = (int) get_comment_meta((int) $commentObj->comment_ID, 'rating', true);
        if ($rating < 1 || $rating > 5) {
            return $text;
        }

        $faRating = function_exists('es_fa_num') ? es_fa_num((string) $rating) : (string) $rating;
        $starsHtml = '<div class="es-comment-rating mb-2 inline-flex items-center gap-1" role="img" aria-label="' . sprintf(esc_attr__('امتیاز %s از ۵', 'erfansanat'), esc_attr($faRating)) . '">';
        for ($i = 1; $i <= 5; $i++) {
            $isFilled = ($i <= $rating);
            $fillAttr = $isFilled ? '#f59e0b' : 'none';
            $strokeAttr = $isFilled ? '#f59e0b' : '#cbd5e1';
            $starsHtml .= '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="' . $fillAttr . '" stroke="' . $strokeAttr . '" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
        }
        $starsHtml .= '<span class="mr-1 text-[11px] font-extrabold text-amber-600 tabular-nums">' . esc_html($faRating . __(' از ۵', 'erfansanat')) . '</span></div>';

        return $starsHtml . "\n" . $text;
    }

    /**
     * Remove duplicate WooCommerce single-product default hooks.
     * Must run on 'wp' so is_product() is available.
     * We keep hook entry points intact so third-party plugins (analytics, schema, marketing)
     * continue to function, while eliminating duplicate core visual outputs.
     */
    public function unhookSingleProductSummary(): void {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        // 0. Before & After Main Content: remove default WooCommerce wrappers and breadcrumb
        // (Otherwise woocommerce_breadcrumb outputs raw text above <main> behind the fixed header)
        remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
        remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
        remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);

        // 1. Before Single Product Summary: remove default sale flash and core gallery
        // (Template uses bespoke template-parts/product/gallery.php)
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20);

        // 2. Single Product Summary: remove duplicate title, rating, price, excerpt, add-to-cart, meta & sharing
        // (Rendered custom in hero banner & template-parts/product/summary.php)
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50);

        // 3. After Single Product Summary: remove default WC tabs, upsells & related products
        // (Rendered in custom Section 3 tabs, Section 4 projects, Section 5 FAQ, and Section 6 related)
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15);
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
    }

    /**
     * Translate WooCommerce account orders columns to Persian.
     *
     * @param array $columns Default columns.
     * @return array
     */
    public function filterAccountOrdersColumns(array $columns = []): array {
        return [
            'order-number'  => __('شماره سفارش', 'erfansanat'),
            'order-date'    => __('تاریخ ثبت', 'erfansanat'),
            'order-status'  => __('وضعیت', 'erfansanat'),
            'order-total'   => __('مبلغ کل', 'erfansanat'),
            'order-actions' => __('عملیات', 'erfansanat'),
        ];
    }

    /**
     * Translate WooCommerce account orders actions to Persian.
     *
     * @param array      $actions Default actions.
     * @param mixed|null $order   Order object.
     * @return array
     */
    public function filterAccountOrdersActions(array $actions, $order = null): array {
        $labels = [
            'view'   => __('مشاهده فاکتور', 'erfansanat'),
            'pay'    => __('پرداخت سفارش', 'erfansanat'),
            'cancel' => __('لغو سفارش', 'erfansanat'),
        ];
        foreach ($actions as $key => &$action) {
            if (isset($labels[$key])) {
                $action['name'] = $labels[$key];
            }
        }
        return $actions;
    }

    /**
     * Fallback translation map for WooCommerce core strings when woocommerce-fa_IR.mo is missing.
     *
     * @param string $translation Translated text.
     * @param string $text        Original text.
     * @param string $domain      Text domain.
     * @return string
     */
    public function translateWooCommerceStrings(string $translation, string $text, string $domain): string {
        if ('woocommerce' !== $domain) {
            return $translation;
        }

        static $wcTranslations = [
            'Order' => 'شماره سفارش',
            'Date' => 'تاریخ ثبت',
            'Status' => 'وضعیت',
            'Total' => 'مبلغ کل',
            'Actions' => 'عملیات',
            'View' => 'مشاهده فاکتور',
            'Pay' => 'پرداخت سفارش',
            'Cancel' => 'لغو سفارش',
            'Previous' => 'صفحه قبلی',
            'Next' => 'صفحه بعدی',
            'Order details' => 'جزئیات فاکتور و اقلام سفارش',
            'Product' => 'محصول / تجهیزات نوری',
            'Subtotal:' => 'جمع جزء:',
            'Shipping:' => 'روش ارسال باربری:',
            'Payment method:' => 'نحوه تسویه حساب:',
            'Username or email address' => 'نام کاربری یا نشانی ایمیل',
            'Password' => 'کلمه عبور',
            'Lost your password?' => 'رمز عبور خود را فراموش کرده‌اید؟',
            'Remember me' => 'مرا به خاطر بسپار',
            'Log in' => 'ورود به حساب کاربری',
            'Register' => 'ثبت‌نام در سامانه',
            'Username' => 'نام کاربری',
            'Email address' => 'نشانی ایمیل',
            'Save address' => 'ذخیره آدرس',
            'Save changes' => 'ذخیره تغییرات حساب',
            'Billing address' => 'نشانی صورت‌حساب',
            'Shipping address' => 'نشانی تحویل کالا / کارگاه',
            'Edit' => 'ویرایش',
            'Add' => 'افزودن',
            'Downloads' => 'اسناد و کاتالوگ‌ها',
            'Addresses' => 'نشانی‌ها',
            'Account details' => 'مشخصات حساب',
            'Logout' => 'خروج از حساب',
            'Dashboard' => 'پیشخوان کاربری',
            'Orders' => 'سفارش‌های من',
            'Note:' => 'یادداشت:',
            'Order again' => 'سفارش مجدد',
            'Reset password' => 'بازنشانی کلمه عبور',
            'Add to cart' => 'افزودن به سبد خرید',
            'Clear' => 'پاک کردن گزینه‌ها',
            'Choose an option' => 'انتخاب گزینه...',
            'A password reset email has been sent.' => 'لینک بازنشانی کلمه عبور به ایمیل شما ارسال گردید.',
            'A link to set a new password will be sent to your email address.' => 'لینک تنظیم کلمه عبور جدید به آدرس ایمیل شما ارسال خواهد شد.',
        ];

        return $wcTranslations[$text] ?? $translation;
    }

    /**
     * Fallback translation map for WooCommerce context-based strings.
     *
     * @param string $translation Translated text.
     * @param string $text        Original text.
     * @param string $context     Context string.
     * @param string $domain      Text domain.
     * @return string
     */
    public function translateWooCommerceContextStrings(string $translation, string $text, string $context, string $domain): string {
        if ('woocommerce' === $domain) {
            if ('hash before order number' === $context && '#' === $text) {
                return ''; // Prevent duplicate ## when template already prepends #
            }
        }
        return $translation;
    }

    /**
     * Filter the pagination markup template to ensure screen reader text is visually hidden with sr-only.
     *
     * @param string $template Default navigation markup.
     * @param string $class    Navigation class.
     * @return string
     */
    public function filterPaginationMarkup(string $template, string $class = ''): string {
        return '<nav class="navigation %1$s" aria-label="%4$s">' .
               '<h2 class="screen-reader-text sr-only">%2$s</h2>' .
               '<div class="nav-links">%3$s</div>' .
               '</nav>';
    }

    /**
     * Inject rel="prev" and rel="next" on WordPress pagination links.
     *
     * @param string               $output Rendered pagination HTML.
     * @param array<string, mixed> $args   Paginate links args.
     * @return string
     */
    public function addPaginationRelLinks(string $output, array $args = []): string {
        if ($output === '') {
            return $output;
        }
        $output = (string) preg_replace('/<a\b(?![^>]*\brel=)([^>]*\bclass="[^"]*\bprev\b[^"]*"[^>]*)>/i', '<a rel="prev"$1>', $output);
        $output = (string) preg_replace('/<a\b(?![^>]*\brel=)([^>]*\bclass="[^"]*\bnext\b[^"]*"[^>]*)>/i', '<a rel="next"$1>', $output);
        return $output;
    }

    /**
     * Configure theme supports and navigation.
     */
    public function setupTheme(): void {
        // Load text domain for translations
        load_theme_textdomain('erfansanat', ERFAN_SANAT_DIR . '/languages');
        if (class_exists('\ErfanSanat\Theme\Admin\OptionsSchema', false)) {
            \ErfanSanat\Theme\Admin\OptionsSchema::clearCache();
        }

        // Let WordPress manage document title tag
        add_theme_support('title-tag');

        // Enable feature images / post thumbnails
        add_theme_support('post-thumbnails');
        add_image_size('es-hero-square', 640, 640, ['center', 'center']);
        add_image_size('es-hero', 1600, 900, ['center', 'center']);
        add_image_size('es-card', 640, 400, ['center', 'center']);
        add_image_size('es-thumb', 320, 320, ['center', 'center']);
        add_theme_support('responsive-embeds');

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

        // Enable WooCommerce support (custom gallery & lightbox handled in gallery.php + single-product.js)
        add_theme_support('woocommerce');

        // Enable RSS feeds
        add_theme_support('automatic-feed-links');

        // Register core navigation menu locations
        register_nav_menus([
            'main-mega-menu'       => esc_html__('مگامنوی اصلی دسکتاپ', 'erfansanat'),
            'mobile-menu'          => esc_html__('فهرست موبایل چندسطحی', 'erfansanat'),
            'topbar-menu'          => esc_html__('منوی لینک‌های سریع نوار بالایی (Top Bar)', 'erfansanat'),
            'footer-products-menu' => esc_html__('منوی تولیدات شرکت (فوتر)', 'erfansanat'),
            'landing-menu'         => esc_html__('منوی اسکرول لندینگ‌ها', 'erfansanat'),
            'tolidat-sherkat'      => esc_html__('منوی تولیدات شرکت (کلید سنتی)', 'erfansanat'),
            'landing'              => esc_html__('منوی اسکرول لندینگ‌ها (کلید سنتی)', 'erfansanat'),
        ]);
    }
}
