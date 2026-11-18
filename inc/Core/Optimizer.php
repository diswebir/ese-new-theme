<?php
/**
 * Front-end performance and head cleanup for a classic theme.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Optimizer
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('init', [$this, 'cleanHead']);
        add_action('after_setup_theme', [$this, 'stripCoreStyles'], 20);
        add_action('wp_enqueue_scripts', [$this, 'dequeueNoise'], 999);
        add_action('wp_default_scripts', [$this, 'dropJqueryMigrate']);
        add_filter('the_generator', [$this, 'generator']);
        add_filter('xmlrpc_methods', [$this, 'disablePingback']);
        add_filter('wp_headers', [$this, 'removePingbackHeader']);
        add_filter('emoji_svg_url', [$this, 'emojiSvg']);
        add_action('wp_enqueue_scripts', [$this, 'disableDashiconsForGuests'], 100);
        add_filter('woocommerce_enqueue_styles', [$this, 'dropWooStyles'], 100);
        add_filter('should_load_block_editor_scripts_and_styles', [$this, 'frontBlockAssets']);
        add_action('wp_enqueue_scripts', [$this, 'heartbeat'], 1);
        add_filter('the_content', [$this, 'lazyIframes'], 20);
        add_filter('widget_text', [$this, 'lazyIframes'], 20);
        add_action('wp_enqueue_scripts', [$this, 'dropFrontJquery'], 1000);
    }

    public function heartbeat(): void
    {
        if (is_admin() || !Options::bool('optimizer.heartbeat', true)) {
            return;
        }

        wp_deregister_script('heartbeat');
        wp_dequeue_script('heartbeat');
    }

    public function lazyIframes(string $html): string
    {
        if ($html === '' || !Options::bool('optimizer.lazy_iframes', true) || is_admin()) {
            return $html;
        }

        $out = preg_replace_callback(
            '/<iframe\b([^>]*)>/i',
            static function (array $m): string {
                $attrs = $m[1];
                if (preg_match('/\bloading\s*=/i', $attrs)) {
                    return $m[0];
                }

                return '<iframe' . $attrs . ' loading="lazy">';
            },
            $html
        );

        return is_string($out) ? $out : $html;
    }

    public function dropFrontJquery(): void
    {
        if (is_admin() || !Options::bool('optimizer.jquery_front', false)) {
            return;
        }

        if (function_exists('is_woocommerce') && is_woocommerce()) {
            return;
        }
        if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
            return;
        }

        wp_dequeue_script('jquery');
        wp_deregister_script('jquery');
        wp_dequeue_script('jquery-core');
        wp_dequeue_script('jquery-migrate');
    }

    public function cleanHead(): void
    {
        if (Options::bool('optimizer.emoji', true)) {
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('admin_print_scripts', 'print_emoji_detection_script');
            remove_action('wp_print_styles', 'print_emoji_styles');
            remove_action('admin_print_styles', 'print_emoji_styles');
            remove_filter('the_content_feed', 'wp_staticize_emoji');
            remove_filter('comment_text_rss', 'wp_staticize_emoji');
            remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
            add_filter('tiny_mce_plugins', [$this, 'disableEmojiTinymce']);
            add_filter('wp_resource_hints', [$this, 'removeEmojiDnsPrefetch'], 10, 2);
        }

        if (Options::bool('optimizer.rsd', true)) {
            remove_action('wp_head', 'rsd_link');
            remove_action('wp_head', 'wlwmanifest_link');
        }

        if (Options::bool('optimizer.generator', true)) {
            remove_action('wp_head', 'wp_generator');
        }

        if (Options::bool('optimizer.shortlink', true)) {
            remove_action('wp_head', 'wp_shortlink_wp_head', 10);
            remove_action('wp_head', 'adjacent_posts_rel_link_wp_head', 10);
        }

        if (Options::bool('optimizer.embeds', true)) {
            remove_action('wp_head', 'wp_oembed_add_discovery_links');
            remove_action('wp_head', 'wp_oembed_add_host_js');
        }

        if (Options::bool('optimizer.rest_head', true)) {
            remove_action('wp_head', 'rest_output_link_wp_head', 10);
            remove_action('template_redirect', 'rest_output_link_header', 11);
        }

        remove_action('wp_head', 'feed_links_extra', 3);
    }

    public function generator(string $html): string
    {
        return Options::bool('optimizer.generator', true) ? '' : $html;
    }

    public function emojiSvg(string $url): string
    {
        return Options::bool('optimizer.emoji', true) ? '' : $url;
    }

    public function stripCoreStyles(): void
    {
        if (!Options::bool('optimizer.block_styles', true)) {
            return;
        }

        remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles_custom_css');
        remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
        remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
        remove_action('wp_head', 'wp_global_styles_render_svg_filters');
    }

    public function frontBlockAssets(bool $load): bool
    {
        if (is_admin()) {
            return $load;
        }

        return Options::bool('optimizer.block_styles', true) ? false : $load;
    }

    public function dequeueNoise(): void
    {
        if (is_admin()) {
            return;
        }

        if (Options::bool('optimizer.block_styles', true)) {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wp-block-library-theme');
            wp_dequeue_style('classic-theme-styles');
            wp_dequeue_style('global-styles');
            wp_dequeue_style('core-block-supports');
            wp_dequeue_style('global-styles-inline');
            wp_deregister_style('global-styles');
            wp_deregister_style('classic-theme-styles');
            wp_deregister_style('wp-block-library');
        }

        $keepWoo = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
        if (!$keepWoo) {
            wp_dequeue_style('woocommerce-general');
            wp_dequeue_style('woocommerce-layout');
            wp_dequeue_style('woocommerce-smallscreen');
            wp_dequeue_style('woocommerce-inline');
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('wc-blocks-vendors-style');
            wp_dequeue_style('wc-blocks-checkout-style');
            wp_dequeue_style('wc-blocks-cart-style');
        }

        if (Options::bool('optimizer.embeds', true)) {
            wp_deregister_script('wp-embed');
        }

        if (Options::bool('optimizer.comments_css', true) && (!is_singular() || !comments_open())) {
            wp_dequeue_style('wp-block-library-theme');
            wp_dequeue_script('comment-reply');
        }
    }

    /**
     * @param mixed $styles
     * @return array<string, mixed>
     */
    public function dropWooStyles(mixed $styles): array
    {
        if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
            return is_array($styles) ? $styles : [];
        }

        unset($styles);

        return [];
    }

    public function dropJqueryMigrate(\WP_Scripts $scripts): void
    {
        if (is_admin() || !Options::bool('optimizer.jquery_migrate', true) || !isset($scripts->registered['jquery'])) {
            return;
        }

        $deps = $scripts->registered['jquery']->deps;
        $scripts->registered['jquery']->deps = array_values(
            array_diff($deps, ['jquery-migrate'])
        );
    }

    /**
     * @param array<string, callable> $methods
     * @return array<string, callable>
     */
    public function disablePingback(array $methods): array
    {
        if (!Options::bool('optimizer.xmlrpc_pingback', true)) {
            return $methods;
        }

        unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);

        return $methods;
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    public function removePingbackHeader(array $headers): array
    {
        if (!Options::bool('optimizer.xmlrpc_pingback', true)) {
            return $headers;
        }

        unset($headers['X-Pingback']);

        return $headers;
    }

    /**
     * @param array<int, string> $plugins
     * @return array<int, string>
     */
    public function disableEmojiTinymce(array $plugins): array
    {
        return array_values(array_diff($plugins, ['wpemoji']));
    }

    /**
     * @param array<int, string> $urls
     * @return array<int, string>
     */
    public function removeEmojiDnsPrefetch(array $urls, string $relation): array
    {
        if ($relation !== 'dns-prefetch') {
            return $urls;
        }

        return array_values(array_filter(
            $urls,
            static fn(string $url): bool => !str_contains($url, 's.w.org')
        ));
    }

    public function disableDashiconsForGuests(): void
    {
        if (is_admin() || is_user_logged_in() || !Options::bool('optimizer.dashicons_guests', true)) {
            return;
        }

        wp_dequeue_style('dashicons');
    }
}
