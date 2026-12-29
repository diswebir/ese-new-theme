<?php
/**
 * DeBloat Optimization Module.
 * Conditionally dequeues unused block styles (preserving Gutenberg blocks where present),
 * trims WooCommerce assets on non-shop pages, disables WordPress emojis cleanly,
 * and strips unnecessary head tags, embeds, and XML-RPC.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class DeBloat {

    /**
     * Initialize DeBloat hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register optimization hooks.
     */
    public function registerHooks(): void {
        // Block styles debloat
        if ($this->isOn('perf_debloat_blocks', true)) {
            add_action('wp_enqueue_scripts', [$this, 'removeBlockStyles'], 100);
            remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
        }

        // WooCommerce asset trimming on non-WC pages
        if ($this->isOn('perf_debloat_wc', true)) {
            add_action('wp_enqueue_scripts', [$this, 'removeWooCommerceAssets'], 100);
        }

        // SEO-28: defer jQuery and its dependents on WooCommerce pages only.
        if ($this->isOn('perf_defer_wc_jquery', true)) {
            add_action('wp_enqueue_scripts', [$this, 'deferStorefrontJquery'], 200, 0);
        }

        // WP-Embed disabling
        if ($this->isOn('perf_no_embeds', true)) {
            $this->disableEmbeds();
        }

        // XML-RPC and Pingback disabling
        if ($this->isOn('perf_disable_xmlrpc', true)) {
            $this->disableXmlRpc();
        }

        // Emojis disabling
        if ($this->isOn('perf_no_emoji', true)) {
            $this->disableEmojis();
        }

        // Clean head tags
        if ($this->isOn('perf_clean_head', true)) {
            $this->cleanupHead();
        }

        // Remove legacy jquery-migrate on frontend (zero modern theme/WC dependency)
        add_action('wp_default_scripts', [$this, 'removeJqueryMigrate']);

        // WordPress 6.8+ native Speculation Rules API for near-instant hover/pointerdown prefetch
        add_filter('wp_speculation_rules_configuration', [$this, 'filterSpeculationRulesConfig']);
        add_filter('wp_speculation_rules_href_exclude_paths', [$this, 'filterSpeculationRulesExclusions']);
    }

    /**
     * Strip legacy jquery-migrate from frontend jQuery dependency graph.
     */
    public function removeJqueryMigrate(object $scripts): void {
        if (is_admin()) {
            return;
        }
        if (isset($scripts->registered['jquery']) && is_array($scripts->registered['jquery']->deps)) {
            $scripts->registered['jquery']->deps = array_values(array_diff(
                $scripts->registered['jquery']->deps,
                ['jquery-migrate']
            ));
        }
    }

    /**
     * Configure native WordPress 6.8+ Speculation Rules for safe moderate prefetching.
     *
     * @param array<string, mixed>|null $config
     * @return array<string, mixed>|null
     */
    public function filterSpeculationRulesConfig(?array $config): ?array {
        if ($config === null) {
            return null;
        }
        return [
            'mode'      => 'prefetch',
            'eagerness' => 'moderate',
        ];
    }

    /**
     * Exclude stateful/transactional WooCommerce and admin paths from speculative prefetching.
     *
     * @param array<int, string> $excludePaths
     * @return array<int, string>
     */
    public function filterSpeculationRulesExclusions(array $excludePaths): array {
        $extra = [
            '/cart/*',
            '/checkout/*',
            '/my-account/*',
            '/*add-to-cart=*',
            '/wp-admin/*',
        ];

        $dynamicUrls = [];
        if (function_exists('wc_get_cart_url')) {
            $dynamicUrls[] = (string) wc_get_cart_url();
        }
        if (function_exists('wc_get_checkout_url')) {
            $dynamicUrls[] = (string) wc_get_checkout_url();
        }
        if (function_exists('wc_get_page_permalink')) {
            $dynamicUrls[] = (string) wc_get_page_permalink('myaccount');
        }
        foreach ($dynamicUrls as $wcUrl) {
            if ($wcUrl === '') {
                continue;
            }
            $parsedPath = function_exists('wp_parse_url')
                ? wp_parse_url($wcUrl, PHP_URL_PATH)
                : parse_url($wcUrl, PHP_URL_PATH);
            $trimmed = is_string($parsedPath) ? trim($parsedPath, '/') : '';
            if ($trimmed === '') {
                continue;
            }
            $extra[] = '/' . $trimmed . '/*';
            $decoded = trim(rawurldecode($trimmed), '/');
            if ($decoded !== '' && $decoded !== $trimmed) {
                $extra[] = '/' . $decoded . '/*';
            }
        }

        return array_values(array_unique(array_merge($excludePaths, $extra)));
    }

    /**
     * Collect a script handle plus every registered handle that depends on it,
     * directly or transitively.
     *
     * @param array<string, array<int, string>> $dependencies handle => deps
     * @param array<int, string>                $roots
     * @return array<int, string>
     */
    public static function collectScriptDependents(array $dependencies, array $roots): array {
        $found   = array_values(array_unique($roots));
        $changed = true;

        while ($changed) {
            $changed = false;
            foreach ($dependencies as $handle => $deps) {
                if (in_array($handle, $found, true)) {
                    continue;
                }
                foreach ((array) $deps as $dep) {
                    if (in_array($dep, $found, true)) {
                        $found[]  = (string) $handle;
                        $changed  = true;
                        break;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Defer jQuery and all of its dependents on WooCommerce pages (SEO-28).
     */
    public function deferStorefrontJquery(?object $scripts = null): void {
        if (is_admin()) {
            return;
        }
        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return;
        }

        if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) {
            return;
        }

        $isWc = (function_exists('is_woocommerce') && is_woocommerce())
            || (function_exists('is_product') && is_product())
            || (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page());
        $isWc = (bool) apply_filters('es_defer_jquery_is_storefront', $isWc);
        if (!$isWc) {
            return;
        }

        if ($scripts === null) {
            if (!function_exists('wp_scripts')) {
                return;
            }
            $scripts = wp_scripts();
        }
        if (!is_object($scripts) || !isset($scripts->registered) || !is_array($scripts->registered)) {
            return;
        }

        $dependencies = [];
        foreach ($scripts->registered as $handle => $script) {
            $dependencies[(string) $handle] = array_map('strval', (array) ($script->deps ?? []));
        }

        $roots = array_values(array_filter(['jquery', 'jquery-core', 'jquery-migrate'], static function (string $handle) use ($dependencies): bool {
            return isset($dependencies[$handle]);
        }));
        if ($roots === []) {
            return;
        }

        $handles = self::collectScriptDependents($dependencies, $roots);
        if (self::hasInlineJqueryCode($scripts, $handles)) {
            return;
        }

        // #35: handles that need jQuery synchronously (e.g. a plugin that also prints raw
        // jQuery(...) <script> tags the theme cannot detect). If any is registered on this
        // request, jQuery stays undeferred.
        $exclude = (array) apply_filters('erfansanat_jquery_defer_exclude', []);
        foreach ($exclude as $excluded) {
            if (is_string($excluded) && isset($scripts->registered[$excluded])) {
                return;
            }
        }

        foreach ($handles as $handle) {
            // Aliases belong to the dependency graph but have no script tag to defer.
            if (empty($scripts->registered[$handle]->src)) {
                continue;
            }
            // Never downgrade an async script to defer.
            $current = (string) $scripts->get_data($handle, 'strategy');
            if ($current === 'async') {
                continue;
            }
            $scripts->add_data($handle, 'strategy', 'defer');
        }
    }

    /**
     * Inline code that calls jQuery as soon as it is parsed would run before a deferred
     * jQuery exists: the theme's header/footer scripts options, or inline before/after
     * scripts attached to jQuery or one of its dependents.
     *
     * @param array<int, string> $handles jQuery and its dependents.
     */
    protected static function hasInlineJqueryCode(object $scripts, array $handles): bool {
        if (function_exists('es_opt')) {
            foreach (['header_scripts', 'footer_scripts'] as $key) {
                $code = (string) es_opt($key, '');
                if ($code !== '' && (stripos($code, 'jQuery') !== false || str_contains($code, '$('))) {
                    return true;
                }
            }
        }

        if (!method_exists($scripts, 'get_data')) {
            return false;
        }
        foreach ($handles as $handle) {
            foreach (['before', 'after'] as $position) {
                $inline = $scripts->get_data($handle, $position);
                if (is_array($inline) ? array_filter($inline) !== [] : (string) $inline !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Helper to read toggle options.
     */
    protected function isOn(string $key, bool $default = true): bool {
        if (function_exists('es_is_on')) {
            return es_is_on($key, $default);
        }
        return $default;
    }

    /**
     * True when an actively enqueued style or script (or its recursive dependencies)
     * depends on dashicons, so removing it would break a plugin's icons (PLG-03).
     */
    protected function dashiconsInUse(): bool {
        $styles  = function_exists('wp_styles') ? wp_styles() : null;
        $scripts = function_exists('wp_scripts') ? wp_scripts() : null;

        return $this->queueDependsOnDashicons(is_object($styles) ? $styles : null)
            || $this->queueDependsOnDashicons(is_object($scripts) ? $scripts : null);
    }

    /**
     * Traverse active queue handles and their recursive dependencies to detect dashicons usage.
     */
    private function queueDependsOnDashicons(?object $dependencies): bool {
        if (!is_object($dependencies) || empty($dependencies->queue) || !is_array($dependencies->queue)) {
            return false;
        }

        $registered = is_array($dependencies->registered ?? null) ? $dependencies->registered : [];
        $visited    = [];
        $stack      = [];

        foreach ($dependencies->queue as $queuedHandle) {
            if (is_string($queuedHandle) && $queuedHandle !== '' && $queuedHandle !== 'dashicons') {
                $stack[] = $queuedHandle;
            }
        }

        while (!empty($stack)) {
            $handle = array_pop($stack);
            if (isset($visited[$handle])) {
                continue;
            }
            $visited[$handle] = true;

            $item = $registered[$handle] ?? null;
            if (!is_object($item) || empty($item->deps) || !is_array($item->deps)) {
                continue;
            }

            foreach ($item->deps as $dep) {
                if ($dep === 'dashicons') {
                    return true;
                }
                if (is_string($dep) && $dep !== '' && !isset($visited[$dep])) {
                    $stack[] = $dep;
                }
            }
        }

        return false;
    }

    /**
     * True when Elementor Theme Builder renders any part of the current page
     * (header, footer, single or archive), even without per-post builder meta (PLG-01).
     */
    protected function hasElementorThemeBuilderParts(): bool {
        if (!function_exists('es_elementor_has_location')) {
            return false;
        }

        foreach (['header', 'footer', 'single', 'archive'] as $location) {
            if (es_elementor_has_location($location)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Conditionally dequeue unused block styles on non-block pages.
     */
    public function removeBlockStyles(): void {
        if (is_admin()) {
            return;
        }

        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return;
        }

        // Preserve on cart and checkout pages
        $isCart     = function_exists('is_cart') && is_cart();
        $isCheckout = function_exists('is_checkout') && is_checkout();
        if ($isCart || $isCheckout) {
            return;
        }

        // Preserve Gutenberg core block styles ONLY when singular post/page actually has blocks,
        // without skipping unused WC blocks, guest dashicons, or non-Elementor CSS cleanup.
        $hasGutenbergBlocks = is_singular() && function_exists('has_blocks') && has_blocks();

        $hasElementorWc = class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            && \ErfanSanat\Theme\Integrations\Elementor::pageHasWooCommerceWidgets();

        // Dequeue core Gutenberg block styles on non-block pages
        if (!$hasGutenbergBlocks) {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wp-block-library-theme');
            wp_dequeue_style('classic-theme-styles');
            wp_dequeue_style('global-styles');
            wp_dequeue_style('core-block-supports');
        }

        if (!$hasElementorWc) {
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('wc-blocks-vendors-style');
            wp_dequeue_style('wc-blocks-packages-style');
            wp_dequeue_style('brands-styles');
        }

        // PLG-03: only drop dashicons when nothing else on the page depends on it.
        if ((!function_exists('is_user_logged_in') || !is_user_logged_in()) && !$this->dashiconsInUse()) {
            wp_dequeue_style('dashicons');
        }

        // #41: Dequeue unused Elementor frontend CSS on non-Elementor pages
        $isElementorPage = is_singular() && get_post_meta(get_queried_object_id(), '_elementor_edit_mode', true) === 'builder';
        if (!$isElementorPage && $this->hasElementorThemeBuilderParts()) {
            $isElementorPage = true;
        }
        if (!$isElementorPage) {
            wp_dequeue_style('elementor-frontend');
            wp_dequeue_style('elementor-icons');
        }
    }

    /**
     * Conditionally dequeue WooCommerce assets on non-WC pages.
     * Retains CartHandler AJAX functionality via main.js native fetch().
     */
    public function removeWooCommerceAssets(): void {
        if (is_admin()) {
            return;
        }

        // If WooCommerce is inactive, nothing to dequeue
        if (!class_exists('WooCommerce')) {
            return;
        }

        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return;
        }

        if (class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            && \ErfanSanat\Theme\Integrations\Elementor::pageHasWooCommerceWidgets()) {
            return;
        }

        $isWc = (function_exists('is_woocommerce') && is_woocommerce())
             || (function_exists('is_cart') && is_cart())
             || (function_exists('is_checkout') && is_checkout())
             || (function_exists('is_account_page') && is_account_page());

        if (!$isWc) {
            // Dequeue WC frontend styles (never dequeue woocommerce-custom.css)
            wp_dequeue_style('woocommerce-general');
            wp_dequeue_style('woocommerce-layout');
            wp_dequeue_style('woocommerce-smallscreen');
            wp_dequeue_style('woocommerce-inline');
            wp_dequeue_style('brands-styles');
            wp_dequeue_style('wc-blocks-packages-style');
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('wc-blocks-vendors-style');

            // Dequeue WC frontend scripts
            wp_dequeue_script('wc-add-to-cart');
            wp_dequeue_script('woocommerce');
            wp_dequeue_script('sourcebuster-js');
            wp_dequeue_script('wc-order-attribution');
            wp_dequeue_script('wc-cart-fragments');
            wp_dequeue_script('jquery-blockui');
            wp_dequeue_script('js-cookie');
        }
    }

    /**
     * Disable WP-Embed scripts and oEmbed host JS.
     */
    public function disableEmbeds(): void {
        add_action('wp_enqueue_scripts', function () {
            wp_deregister_script('wp-embed');
            wp_dequeue_script('wp-embed');
        }, 100);

        remove_action('wp_head', 'wp_oembed_add_host_js');
    }

    /**
     * Disable XML-RPC and remove X-Pingback headers.
     */
    public function disableXmlRpc(): void {
        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('wp_headers', [$this, 'removePingbackHeader']);
        add_filter('pings_open', '__return_false', 20, 2);
    }

    /**
     * Strip X-Pingback from HTTP response headers.
     */
    public function removePingbackHeader(array $headers): array {
        unset($headers['X-Pingback']);
        return $headers;
    }

    /**
     * Disable WordPress emojis cleanly on WP 6.4+ and legacy versions.
     *
     * WordPress 6.4+ still registers `print_emoji_styles` on `wp_print_styles`
     * and `admin_print_styles` for backward compatibility, expecting
     * `wp_enqueue_emoji_styles()` to unhook it. When unhooking
     * `wp_enqueue_emoji_styles`, we must also unhook `print_emoji_styles`
     * (and re-run on `admin_init` after `admin-filters.php` loads) so WordPress
     * never invokes the deprecated callback.
     */
    public function disableEmojis(): void {
        $this->unhookEmojiHooks();
        add_action('admin_init', [$this, 'unhookEmojiHooks'], 1);

        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('tiny_mce_plugins', [$this, 'disableEmojisTinymce']);
        add_filter('wp_resource_hints', [$this, 'disableEmojisDnsPrefetch'], 10, 2);
    }

    /**
     * Remove both modern and legacy emoji script/style callbacks.
     */
    public function unhookEmojiHooks(): void {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('embed_head', 'print_emoji_detection_script');
        remove_action('admin_print_scripts', 'print_emoji_detection_script');

        remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
        remove_action('admin_enqueue_scripts', 'wp_enqueue_emoji_styles');
        remove_action('enqueue_embed_scripts', 'wp_enqueue_emoji_styles');

        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
    }

    /**
     * Filter function to remove the tinymce emoji plugin cleanly regardless of input type.
     */
    public function disableEmojisTinymce(mixed $plugins): mixed {
        // PLG-04: a non-array payload must pass through untouched; returning an
        // empty list would silently remove every editor plugin.
        if (!is_array($plugins)) {
            return $plugins;
        }

        return array_values(array_diff($plugins, ['wpemoji']));
    }

    /**
     * Remove emoji CDN hostname from DNS prefetching hints.
     */
    public function disableEmojisDnsPrefetch(array $urls, string $relationType): array {
        if ('dns-prefetch' !== $relationType) {
            return $urls;
        }

        $emojiSvgUrl = apply_filters('emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/');
        $emojiUrlStr = is_string($emojiSvgUrl) ? $emojiSvgUrl : '';

        return array_values(array_filter(
            $urls,
            static function (mixed $url) use ($emojiUrlStr): bool {
                $href = is_string($url)
                    ? $url
                    : (is_array($url) && isset($url['href']) && is_string($url['href']) ? $url['href'] : '');

                if ($href === '') {
                    return true;
                }
                if ($emojiUrlStr !== '' && $href === $emojiUrlStr) {
                    return false;
                }
                return !str_contains($href, 's.w.org/images/core/emoji/');
            }
        ));
    }

    /**
     * Clean up unnecessary tags from wp_head.
     */
    public function cleanupHead(): void {
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'wp_shortlink_wp_head', 10);
        remove_action('wp_head', 'rest_output_link_wp_head', 10);
        remove_action('template_redirect', 'rest_output_link_header', 11);
        remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);
        remove_action('wp_head', 'adjacent_posts_rel_link_wp_head', 10, 0);
        remove_action('wp_head', 'feed_links_extra', 3);
        remove_action('template_redirect', 'wp_shortlink_header', 11);
    }
}
