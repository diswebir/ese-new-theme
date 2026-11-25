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
     * Conditionally dequeue unused block styles on non-block pages.
     */
    public function removeBlockStyles(): void {
        if (is_admin()) {
            return;
        }

        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return;
        }

        // Preserve Gutenberg / WC block styles when singular post/page has blocks
        if (is_singular() && function_exists('has_blocks') && has_blocks()) {
            return;
        }

        // Preserve on cart and checkout pages
        $isCart     = function_exists('is_cart') && is_cart();
        $isCheckout = function_exists('is_checkout') && is_checkout();
        if ($isCart || $isCheckout) {
            return;
        }

        $hasElementorWc = class_exists('\ErfanSanat\Theme\Integrations\Elementor')
            && \ErfanSanat\Theme\Integrations\Elementor::pageHasWooCommerceWidgets();

        // Dequeue block styles on all non-block pages
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
        wp_dequeue_style('global-styles');
        wp_dequeue_style('core-block-supports');
        if (!$hasElementorWc) {
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('wc-blocks-vendors-style');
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

            // Dequeue WC frontend scripts
            wp_dequeue_script('wc-add-to-cart');
            wp_dequeue_script('woocommerce');
            wp_dequeue_script('sourcebuster-js');
            wp_dequeue_script('wc-order-attribution');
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
     * Disable WordPress emojis without calling deprecated WP <6.4 hooks.
     */
    public function disableEmojis(): void {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');

        if (function_exists('wp_enqueue_emoji_styles')) {
            remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
            remove_action('admin_enqueue_scripts', 'wp_enqueue_emoji_styles');
            remove_action('enqueue_embed_scripts', 'wp_enqueue_emoji_styles');
        }
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');

        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('tiny_mce_plugins', [$this, 'disableEmojisTinymce']);
        add_filter('wp_resource_hints', [$this, 'disableEmojisDnsPrefetch'], 10, 2);
    }

    /**
     * Filter function to remove the tinymce emoji plugin cleanly regardless of input type.
     */
    public function disableEmojisTinymce(mixed $plugins): array {
        return is_array($plugins) ? array_values(array_diff($plugins, ['wpemoji'])) : [];
    }

    /**
     * Remove emoji CDN hostname from DNS prefetching hints.
     */
    public function disableEmojisDnsPrefetch(array $urls, string $relationType): array {
        if ('dns-prefetch' === $relationType) {
            $emojiSvgUrl = apply_filters('emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/');
            $urls        = array_diff($urls, [$emojiSvgUrl]);
        }
        return $urls;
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
    }
}
