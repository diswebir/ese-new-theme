<?php
/**
 * DeBloat Optimization Module.
 * Removes Gutenberg block bloat, emojis, and unnecessary head tags.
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
        // Remove block styles and global styles on front-end
        add_action('wp_enqueue_scripts', [$this, 'removeBlockStyles'], 100);

        // Remove SVG filters inserted by WP 5.9.1+
        remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');

        // Disable WordPress emojis
        $this->disableEmojis();

        // Clean up head meta tags
        $this->cleanupHead();
    }

    /**
     * Dequeue and deregister unused block and global styles.
     */
    public function removeBlockStyles(): void {
        if (!is_admin()) {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wp-block-library-theme');
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('global-styles');
            wp_dequeue_style('classic-theme-styles');

            wp_deregister_style('wp-block-library');
            wp_deregister_style('wp-block-library-theme');
            wp_deregister_style('wc-blocks-style');
            wp_deregister_style('global-styles');
            wp_deregister_style('classic-theme-styles');
        }
    }

    /**
     * Completely disable WordPress emojis.
     */
    public function disableEmojis(): void {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('tiny_mce_plugins', [$this, 'disableEmojisTinymce']);
        add_filter('wp_resource_hints', [$this, 'disableEmojisDnsPrefetch'], 10, 2);
    }

    /**
     * Filter function to remove the tinymce emoji plugin.
     *
     * @param array $plugins
     * @return array
     */
    public function disableEmojisTinymce(array $plugins): array {
        return is_array($plugins) ? array_diff($plugins, ['wpemoji']) : [];
    }

    /**
     * Remove emoji CDN hostname from DNS prefetching hints.
     *
     * @param array $urls
     * @param string $relationType
     * @return array
     */
    public function disableEmojisDnsPrefetch(array $urls, string $relationType): array {
        if ('dns-prefetch' === $relationType) {
            $emojiSvgUrl = apply_filters('emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/');
            $urls = array_diff($urls, [$emojiSvgUrl]);
        }
        return $urls;
    }

    /**
     * Clean up unnecessary tags from wp_head.
     */
    public function cleanupHead(): void {
        // Remove Really Simple Discovery (RSD) link
        remove_action('wp_head', 'rsd_link');

        // Remove Windows Live Writer link
        remove_action('wp_head', 'wlwmanifest_link');

        // Remove WordPress version generator tag
        remove_action('wp_head', 'wp_generator');

        // Remove shortlink from head
        remove_action('wp_head', 'wp_shortlink_wp_head', 10);

        // Remove REST API links from HTML head
        remove_action('wp_head', 'rest_output_link_wp_head', 10);
        remove_action('template_redirect', 'rest_output_link_header', 11);

        // Remove oEmbed discovery links
        remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);
    }
}
