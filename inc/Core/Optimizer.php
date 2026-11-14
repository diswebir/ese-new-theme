<?php
/**
 * Front-end performance and head cleanup for a classic theme.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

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
        add_action('wp_enqueue_scripts', [$this, 'dequeueNoise'], 100);
        add_action('wp_default_scripts', [$this, 'dropJqueryMigrate']);
        add_filter('the_generator', '__return_empty_string');
        add_filter('xmlrpc_methods', [$this, 'disablePingback']);
        add_filter('wp_headers', [$this, 'removePingbackHeader']);
        add_filter('emoji_svg_url', '__return_false');
        add_action('wp_enqueue_scripts', [$this, 'disableDashiconsForGuests'], 100);
    }

    public function cleanHead(): void
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'wp_shortlink_wp_head', 10);
        remove_action('wp_head', 'adjacent_posts_rel_link_wp_head', 10);
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_oembed_add_host_js');
        remove_action('wp_head', 'rest_output_link_wp_head', 10);
        remove_action('template_redirect', 'rest_output_link_header', 11);
        remove_action('wp_head', 'feed_links_extra', 3);

        add_filter('tiny_mce_plugins', [$this, 'disableEmojiTinymce']);
        add_filter('wp_resource_hints', [$this, 'removeEmojiDnsPrefetch'], 10, 2);
    }

    public function dequeueNoise(): void
    {
        if (is_admin()) {
            return;
        }

        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
        wp_dequeue_style('global-styles');
        wp_deregister_script('wp-embed');
    }

    public function dropJqueryMigrate(\WP_Scripts $scripts): void
    {
        if (is_admin() || !isset($scripts->registered['jquery'])) {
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
        unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);

        return $methods;
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    public function removePingbackHeader(array $headers): array
    {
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
        if (is_admin() || is_user_logged_in()) {
            return;
        }

        wp_dequeue_style('dashicons');
    }
}
