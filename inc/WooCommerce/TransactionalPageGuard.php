<?php
/**
 * WooCommerce Transactional Page Security & Integrity Guard.
 *
 * Prevents frozen Elementor HTML snapshots (containing admin PII, billing details,
 * customer greetings, or session nonces) stored in wp_posts.post_content from ever
 * being exposed on WooCommerce core pages (My Account, Checkout, Cart) via frontend
 * templates, the_content, excerpts, search results, MetaManager, oEmbed, REST API,
 * or proxy/CDN page caches, and performs an idempotent one-time DB repair.
 *
 * @package ErfanSanat\Theme\WooCommerce
 */

namespace ErfanSanat\Theme\WooCommerce;

defined('ABSPATH') || exit;

class TransactionalPageGuard {

    /**
     * Option tracking one-time DB cleanup of corrupted WooCommerce core pages.
     */
    public const REPAIR_OPTION = 'ese_wc_pages_guard_version';

    /**
     * Current schema/repair version for WooCommerce core page sanitization.
     */
    public const REPAIR_VERSION = '1.0.0';

    /**
     * Canonical shortcodes expected on WooCommerce transactional pages.
     *
     * @var array<string, string>
     */
    public const PAGE_SHORTCODES = [
        'myaccount' => 'woocommerce_my_account',
        'checkout'  => 'woocommerce_checkout',
        'cart'      => 'woocommerce_cart',
    ];

    /**
     * Re-entrancy guard for save_post repair hooks.
     *
     * @var array<int, bool>
     */
    private static array $repairingPostIds = [];

    /**
     * Register runtime, REST, search, cache, and save-time safeguards.
     */
    public static function init(): void {
        if (!function_exists('add_action') || !function_exists('add_filter')) {
            return;
        }

        // One-time idempotent DB repair on init, theme switch, upgrade, or WC page reassignment
        add_action('init', [__CLASS__, 'repairOnInit'], 6);
        add_action('after_switch_theme', [__CLASS__, 'forceRepairTransactionalPages']);
        add_action('upgrader_process_complete', [__CLASS__, 'forceRepairTransactionalPages']);
        add_action('update_option_woocommerce_myaccount_page_id', [__CLASS__, 'forceRepairTransactionalPages']);
        add_action('update_option_woocommerce_checkout_page_id', [__CLASS__, 'forceRepairTransactionalPages']);
        add_action('update_option_woocommerce_cart_page_id', [__CLASS__, 'forceRepairTransactionalPages']);

        // Prevent future Elementor or editor saves from storing rendered PII snapshots in post_content
        add_action('save_post_page', [__CLASS__, 'sanitizeSavedTransactionalPage'], 20, 3);
        add_action('elementor/editor/after_save', [__CLASS__, 'sanitizeElementorSavedPage'], 20, 2);

        // Runtime content, excerpt, search, oEmbed, and REST API protection
        add_filter('the_content', [__CLASS__, 'filterTheContent'], 1);
        add_filter('get_the_excerpt', [__CLASS__, 'filterTransactionalExcerpt'], 1, 2);
        add_filter('rest_prepare_page', [__CLASS__, 'filterRestPageResponse'], 20, 3);
        add_filter('rest_prepare_elementor_library', [__CLASS__, 'filterRestLibraryResponse'], 20, 3);
        add_filter('oembed_response_data', [__CLASS__, 'filterOembedResponseData'], 20, 4);
        add_action('pre_get_posts', [__CLASS__, 'excludeTransactionalPagesFromSearch'], 20);

        // Strict no-cache enforcement on personalized/transactional WooCommerce pages
        add_action('template_redirect', [__CLASS__, 'enforceNoCacheForTransactionalPages'], 1);
        add_filter('wp_headers', [__CLASS__, 'filterTransactionalResponseHeaders'], 20, 2);
    }

    /**
     * Return configured page IDs for WooCommerce core transactional pages.
     *
     * @return array<string, int>
     */
    public static function getTransactionalPageIds(): array {
        $ids = [];
        foreach (array_keys(self::PAGE_SHORTCODES) as $pageKey) {
            $pageId = 0;
            if (function_exists('wc_get_page_id')) {
                $pageId = (int) wc_get_page_id($pageKey);
            } elseif (function_exists('get_option')) {
                $pageId = (int) get_option('woocommerce_' . $pageKey . '_page_id', 0);
            }
            if ($pageId > 0) {
                $ids[$pageKey] = $pageId;
            }
        }
        return $ids;
    }

    /**
     * Resolve whether a post ID or the current request corresponds to a WC transactional page.
     *
     * @return string 'myaccount'|'checkout'|'cart'|''
     */
    public static function resolveTransactionalPageType(int $postId = 0): string {
        $pageIds = self::getTransactionalPageIds();
        if ($postId > 0) {
            foreach ($pageIds as $pageKey => $configuredId) {
                if ($configuredId === $postId) {
                    return $pageKey;
                }
            }
        }

        $queriedId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
        if ($postId <= 0 && $queriedId > 0) {
            foreach ($pageIds as $pageKey => $configuredId) {
                if ($configuredId === $queriedId) {
                    return $pageKey;
                }
            }
        }

        if ($postId <= 0 || ($queriedId > 0 && $postId === $queriedId)) {
            if (function_exists('is_page')) {
                foreach ($pageIds as $pageKey => $configuredId) {
                    if ($configuredId > 0 && is_page($configuredId)) {
                        return $pageKey;
                    }
                }
            }
            if (function_exists('is_account_page') && is_account_page()) {
                return 'myaccount';
            }
            if (function_exists('is_checkout') && is_checkout()) {
                return 'checkout';
            }
            if (function_exists('is_cart') && is_cart()) {
                return 'cart';
            }
        }

        return '';
    }

    /**
     * Return the canonical shortcode tag (without brackets) for a transactional page type.
     */
    public static function getExpectedShortcode(string $pageType): string {
        return self::PAGE_SHORTCODES[$pageType] ?? '';
    }

    /**
     * Detect frozen Elementor/HTML snapshot markup, nonces, or rendered forms inside post_content.
     */
    public static function containsLeakedSnapshotMarkup(string $html): bool {
        if ($html === '') {
            return false;
        }

        if (
            str_contains($html, '_wpnonce')
            || str_contains($html, 'elementor_wc_logout')
            || str_contains($html, 'elementor_my_account_redirect')
            || str_contains($html, 'customer-logout')
            || str_contains($html, 'save-account-details-nonce')
            || str_contains($html, 'elementor-widget-woocommerce-')
        ) {
            return true;
        }

        if (
            preg_match('/wp-login\.php\?[^"\'\s]*action=logout/i', $html) === 1
            || preg_match('/woocommerce-(?:process-checkout|login|register|lost-password|reset-password|edit-address|cart)-nonce/i', $html) === 1
            || preg_match('/<(?:form|input|select|textarea|nav)\b/i', $html) === 1
            || preg_match('/\bwoocommerce-(?:MyAccount|billing-fields|shipping-fields|checkout-review-order|cart-form)\b/i', $html) === 1
        ) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether stored content on a WooCommerce transactional page is corrupted,
     * contains leaked session/PII snapshot markup, or lacks its dynamic shortcode/block.
     */
    public static function isCorruptedTransactionalContent(string $content, string $pageType): bool {
        $shortcode = self::getExpectedShortcode($pageType);
        if ($shortcode === '') {
            return false;
        }

        $trimmed = trim($content);
        if ($trimmed === '') {
            return true;
        }

        if (self::containsLeakedSnapshotMarkup($trimmed)) {
            return true;
        }

        $hasShortcode = (function_exists('has_shortcode') && has_shortcode($trimmed, $shortcode))
            || preg_match('/\[' . preg_quote($shortcode, '/') . '(?:\s[^\]]*)?\]/i', $trimmed) === 1;

        if ($hasShortcode) {
            return false;
        }

        // Preserve legitimate WooCommerce Gutenberg blocks (when no leak markers exist).
        if (preg_match('/<!--\s*wp:woocommerce\//i', $trimmed) === 1) {
            return false;
        }

        return true;
    }

    /**
     * Sanitize transactional page content, returning the canonical shortcode when corrupted.
     */
    public static function sanitizeContentForPage(string $content, string $pageType): string {
        $shortcode = self::getExpectedShortcode($pageType);
        if ($shortcode === '') {
            return $content;
        }

        if (self::isCorruptedTransactionalContent($content, $pageType)) {
            return '[' . $shortcode . ']';
        }

        return $content;
    }

    /**
     * Filter the_content early (priority 1) to block frozen HTML snapshots on WC core pages.
     */
    public static function filterTheContent(string $content): string {
        if (function_exists('is_admin') && is_admin() && (!function_exists('wp_doing_ajax') || !wp_doing_ajax())) {
            return $content;
        }

        // Never rewrite nested apply_filters('the_content', ...) inside shortcodes (e.g. terms page).
        $activeFilters = (array) ($GLOBALS['wp_current_filter'] ?? []);
        $filterCounts  = array_count_values(array_filter($activeFilters, 'is_string'));
        if (($filterCounts['the_content'] ?? 0) > 1) {
            return $content;
        }

        $postId = function_exists('get_the_ID') ? (int) get_the_ID() : 0;
        if ($postId <= 0 && function_exists('get_queried_object_id')) {
            $postId = (int) get_queried_object_id();
        }

        $pageType = self::resolveTransactionalPageType($postId);
        if ($pageType === '') {
            return $content;
        }

        if (defined('REST_REQUEST') && REST_REQUEST) {
            $canEditPages = function_exists('is_user_logged_in')
                && is_user_logged_in()
                && function_exists('current_user_can')
                && current_user_can('edit_pages');
            if (!$canEditPages) {
                return '';
            }
        }

        return self::sanitizeContentForPage($content, $pageType);
    }

    /**
     * Render WooCommerce My Account page safely in page.php with post-render verification.
     */
    public static function renderCurrentAccountContent(): void {
        if (!function_exists('the_content')) {
            return;
        }

        ob_start();
        the_content();
        $rendered = (string) ob_get_clean();

        if (self::isRenderedAccountOutputUnsafe($rendered)) {
            $fallback = function_exists('apply_filters')
                ? (string) apply_filters('the_content', '[woocommerce_my_account]')
                : '';

            if (!self::isRenderedAccountOutputUnsafe($fallback)) {
                $rendered = $fallback;
            } elseif (function_exists('do_shortcode')) {
                $rendered = (string) do_shortcode('[woocommerce_my_account]');
            } else {
                $rendered = '';
            }

            if (self::isRenderedAccountOutputUnsafe($rendered)) {
                $rendered = '';
                if (!function_exists('is_user_logged_in') || !is_user_logged_in()) {
                    if (function_exists('wc_get_template')) {
                        ob_start();
                        wc_get_template('myaccount/form-login.php');
                        $rendered = (string) ob_get_clean();
                    }
                }
            }
        }

        echo $rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Verify rendered My Account HTML never leaks unauthenticated dashboard markup or raw shortcodes.
     */
    public static function isRenderedAccountOutputUnsafe(string $rendered): bool {
        $trimmed = trim($rendered);
        if ($trimmed === '') {
            return true;
        }

        if (
            str_contains($trimmed, 'elementor_wc_logout')
            || str_contains($trimmed, 'elementor_my_account_redirect')
            || str_contains($trimmed, '[woocommerce_my_account')
        ) {
            return true;
        }

        $isLoggedIn = function_exists('is_user_logged_in')
            && is_user_logged_in()
            && function_exists('get_current_user_id')
            && (int) get_current_user_id() > 0;

        if (!$isLoggedIn) {
            if (
                str_contains($trimmed, 'customer-logout')
                || str_contains($trimmed, 'woocommerce-MyAccount-content')
                || str_contains($trimmed, 'es-myaccount-container')
                || preg_match('/wp-login\.php\?[^"\'\s]*action=logout/i', $trimmed) === 1
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Prevent excerpt generation from leaking transactional page HTML/PII.
     *
     * @param mixed $post Optional WP_Post or post ID.
     */
    public static function filterTransactionalExcerpt(string $excerpt, mixed $post = null): string {
        $postId = 0;
        if (is_object($post) && isset($post->ID)) {
            $postId = (int) $post->ID;
        } elseif (is_numeric($post)) {
            $postId = (int) $post;
        } elseif (function_exists('get_the_ID')) {
            $postId = (int) get_the_ID();
        }

        if ($postId > 0 && self::resolveTransactionalPageType($postId) !== '') {
            return '';
        }

        return $excerpt;
    }

    /**
     * Strip rendered content and excerpts from REST API responses for WC transactional pages
     * when requested by unauthenticated users or non-editors.
     *
     * @param mixed $response WP_REST_Response instance.
     * @param mixed $post     WP_Post instance.
     * @param mixed $request  WP_REST_Request instance.
     * @return mixed
     */
    public static function filterRestPageResponse(mixed $response, mixed $post, mixed $request = null): mixed {
        $postId = is_object($post) && isset($post->ID) ? (int) $post->ID : 0;
        if ($postId <= 0 || self::resolveTransactionalPageType($postId) === '') {
            return $response;
        }

        if (
            function_exists('is_user_logged_in')
            && is_user_logged_in()
            && function_exists('current_user_can')
            && current_user_can('edit_pages')
        ) {
            return $response;
        }

        return self::stripSensitiveRestFields($response);
    }

    /**
     * Strip content/excerpts from elementor_library REST responses containing nonces or logout links.
     *
     * @param mixed $response WP_REST_Response instance.
     * @param mixed $post     WP_Post instance.
     * @param mixed $request  WP_REST_Request instance.
     * @return mixed
     */
    public static function filterRestLibraryResponse(mixed $response, mixed $post, mixed $request = null): mixed {
        if (
            function_exists('is_user_logged_in')
            && is_user_logged_in()
            && function_exists('current_user_can')
            && current_user_can('edit_pages')
        ) {
            return $response;
        }

        $rawContent = is_object($post) && isset($post->post_content) ? (string) $post->post_content : '';
        if ($rawContent !== '' && self::containsLeakedSnapshotMarkup($rawContent)) {
            return self::stripSensitiveRestFields($response);
        }

        return $response;
    }

    /**
     * Clear content and excerpt payload fields in a WP_REST_Response object.
     */
    private static function stripSensitiveRestFields(mixed $response): mixed {
        if (is_object($response) && isset($response->data) && is_array($response->data)) {
            if (isset($response->data['content']) && is_array($response->data['content'])) {
                $response->data['content']['rendered'] = '';
                unset($response->data['content']['raw']);
            }
            if (isset($response->data['excerpt']) && is_array($response->data['excerpt'])) {
                $response->data['excerpt']['rendered'] = '';
                unset($response->data['excerpt']['raw']);
            }
        }
        return $response;
    }

    /**
     * Strip oEmbed HTML/description for WooCommerce transactional pages.
     *
     * @param array<string, mixed> $data
     * @param mixed                $post
     * @return array<string, mixed>
     */
    public static function filterOembedResponseData(array $data, mixed $post, int $width = 0, int $height = 0): array {
        $postId = is_object($post) && isset($post->ID) ? (int) $post->ID : 0;
        if ($postId > 0 && self::resolveTransactionalPageType($postId) !== '') {
            unset($data['html'], $data['description']);
        }
        return $data;
    }

    /**
     * Exclude WooCommerce transactional pages from public frontend WordPress search results.
     */
    public static function excludeTransactionalPagesFromSearch(mixed $query): void {
        if (
            !is_object($query)
            || !method_exists($query, 'is_main_query')
            || !method_exists($query, 'is_search')
            || !$query->is_main_query()
            || !$query->is_search()
        ) {
            return;
        }

        if (function_exists('is_admin') && is_admin()) {
            return;
        }

        $ids = array_values(self::getTransactionalPageIds());
        if ($ids === []) {
            return;
        }

        $existing = method_exists($query, 'get') ? (array) $query->get('post__not_in') : [];
        $merged   = array_values(array_unique(array_merge(array_map('intval', $existing), $ids)));
        if (method_exists($query, 'set')) {
            $query->set('post__not_in', $merged);
        }
    }

    /**
     * Enforce cache-exclusion constants and LiteSpeed/proxy no-cache signals on transactional pages.
     */
    public static function enforceNoCacheForTransactionalPages(): void {
        if (!self::isCurrentRequestTransactional()) {
            return;
        }

        foreach (['DONOTCACHEPAGE', 'DONOTCACHEDB', 'DONOTCACHEOBJECT', 'LSCACHE_NO_CACHE'] as $constName) {
            if (!defined($constName)) {
                define($constName, true);
            }
        }

        if (function_exists('do_action')) {
            do_action('litespeed_control_set_nocache', 'WooCommerce transactional page');
        }

        if (function_exists('nocache_headers') && !headers_sent()) {
            nocache_headers();
            header('Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0');
            header('Pragma: no-cache');
            header('X-LiteSpeed-Cache-Control: no-cache');
            header('Vary: Cookie');
        }
    }

    /**
     * Ensure HTTP response headers forbid proxy, CDN, LiteSpeed, and browser caching on transactional pages.
     *
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    public static function filterTransactionalResponseHeaders(array $headers, mixed $wp = null): array {
        if (!self::isCurrentRequestTransactional()) {
            return $headers;
        }

        $headers['Cache-Control']             = 'no-store, no-cache, must-revalidate, private, max-age=0';
        $headers['Pragma']                    = 'no-cache';
        $headers['Expires']                   = 'Wed, 11 Jan 1984 05:00:00 GMT';
        $headers['X-LiteSpeed-Cache-Control'] = 'no-cache';

        $existingVary = trim((string) ($headers['Vary'] ?? ''));
        if ($existingVary === '') {
            $headers['Vary'] = 'Cookie';
        } elseif (!preg_match('/\bCookie\b/i', $existingVary)) {
            $headers['Vary'] = $existingVary . ', Cookie';
        }

        return $headers;
    }

    /**
     * Check whether the current HTTP request targets My Account, Checkout, or Cart.
     */
    public static function isCurrentRequestTransactional(): bool {
        $pageIds = array_values(self::getTransactionalPageIds());
        if ($pageIds !== []) {
            if (function_exists('is_page') && is_page($pageIds)) {
                return true;
            }
            if (function_exists('get_queried_object_id')) {
                $queriedId = (int) get_queried_object_id();
                if ($queriedId > 0 && in_array($queriedId, $pageIds, true)) {
                    return true;
                }
            }
        }

        return (function_exists('is_account_page') && is_account_page())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_cart') && is_cart());
    }

    /**
     * Trigger immediate DB repair (used on theme activation, upgrade, or WC page option change).
     */
    /**
     * init callback: actions must not return a value, so drop the bool result.
     */
    public static function repairOnInit(): void {
        self::maybeRepairTransactionalPages();
    }

    public static function forceRepairTransactionalPages(): void {
        self::maybeRepairTransactionalPages(true);
    }

    /**
     * Idempotently restore canonical shortcodes on WooCommerce transactional pages
     * whenever corrupted/frozen Elementor HTML is detected in post_content.
     */
    public static function maybeRepairTransactionalPages(bool $force = false): bool {
        if (!function_exists('get_option') || !function_exists('update_option') || !function_exists('get_post') || !function_exists('wp_update_post')) {
            return false;
        }

        if (!$force && get_option(self::REPAIR_OPTION, '') === self::REPAIR_VERSION) {
            return false;
        }

        $pageIds = self::getTransactionalPageIds();
        if ($pageIds === []) {
            return false;
        }

        $repairedAny = false;
        $allHealthy  = true;

        foreach ($pageIds as $pageKey => $pageId) {
            if (!empty(self::$repairingPostIds[$pageId])) {
                continue;
            }

            $post = get_post($pageId);
            if (!is_object($post) || ($post->post_type ?? '') !== 'page') {
                continue;
            }

            $rawContent = (string) ($post->post_content ?? '');
            if (!self::isCorruptedTransactionalContent($rawContent, $pageKey)) {
                continue;
            }

            $canonicalShortcode = '[' . self::PAGE_SHORTCODES[$pageKey] . ']';
            self::$repairingPostIds[$pageId] = true;
            try {
                $res = wp_update_post([
                    'ID'           => $pageId,
                    'post_content' => $canonicalShortcode,
                ], true);
                if ((!function_exists('is_wp_error') || !is_wp_error($res)) && (int) $res > 0) {
                    $repairedAny = true;
                } else {
                    $allHealthy = false;
                }
            } finally {
                unset(self::$repairingPostIds[$pageId]);
            }
        }

        if ($allHealthy) {
            update_option(self::REPAIR_OPTION, self::REPAIR_VERSION, true);
        }

        return $repairedAny;
    }

    /**
     * Sanitize WooCommerce transactional page post_content whenever saved in WordPress.
     */
    public static function sanitizeSavedTransactionalPage(int $postId, mixed $post = null, bool $update = true): void {
        if ($postId <= 0 || !empty(self::$repairingPostIds[$postId])) {
            return;
        }
        if (function_exists('wp_is_post_revision') && wp_is_post_revision($postId)) {
            return;
        }
        if (function_exists('wp_is_post_autosave') && wp_is_post_autosave($postId)) {
            return;
        }

        $pageType = self::resolveTransactionalPageType($postId);
        if ($pageType === '') {
            return;
        }

        if (!is_object($post) && function_exists('get_post')) {
            $post = get_post($postId);
        }
        if (!is_object($post)) {
            return;
        }

        $rawContent = (string) ($post->post_content ?? '');
        if (!self::isCorruptedTransactionalContent($rawContent, $pageType)) {
            return;
        }

        $canonicalShortcode = '[' . self::PAGE_SHORTCODES[$pageType] . ']';
        if (function_exists('wp_update_post')) {
            self::$repairingPostIds[$postId] = true;
            try {
                wp_update_post([
                    'ID'           => $postId,
                    'post_content' => $canonicalShortcode,
                ]);
            } finally {
                unset(self::$repairingPostIds[$postId]);
            }
        }
    }

    /**
     * Guard against Elementor saving a static HTML snapshot into post_content of WC transactional pages.
     *
     * @param mixed $editorData Optional Elementor save payload.
     */
    public static function sanitizeElementorSavedPage(int $postId, mixed $editorData = null): void {
        if ($postId <= 0 || !function_exists('get_post')) {
            return;
        }
        $post = get_post($postId);
        if (is_object($post) && ($post->post_type ?? '') === 'page') {
            self::sanitizeSavedTransactionalPage($postId, $post, true);
        }
    }
}
