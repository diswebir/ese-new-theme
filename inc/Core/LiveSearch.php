<?php
/**
 * Front-end live search (JetSearch replacement).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class LiveSearch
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
        add_action('wp_ajax_esp_live_search', [$this, 'search']);
        add_action('wp_ajax_nopriv_esp_live_search', [$this, 'search']);
        add_action('pre_get_posts', [$this, 'restrictSearch']);
    }

    public function restrictSearch(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query() || !$query->is_search()) {
            return;
        }

        $types = $this->types();
        if ($types !== []) {
            $query->set('post_type', $types);
        }
    }

    public function search(): void
    {
        check_ajax_referer('esp_front', 'nonce');

        $q = sanitize_text_field((string) wp_unslash($_REQUEST['q'] ?? ''));
        $q = trim($q);

        $len = function_exists('mb_strlen') ? mb_strlen($q) : strlen($q);
        $min = max(1, Options::int('search.min_chars', 2));
        if ($len < $min) {
            wp_send_json_success(['items' => []]);
        }

        $types = $this->types();
        if ($types === []) {
            wp_send_json_success(['items' => []]);
        }

        $query = new \WP_Query([
            'post_type'              => $types,
            'post_status'            => 'publish',
            's'                      => $q,
            'posts_per_page'         => max(3, min(20, Options::int('search.max_results', 8))),
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => false,
        ]);

        $items = [];
        foreach ($query->posts as $post) {
            if (!$post instanceof \WP_Post) {
                continue;
            }

            $thumb = get_the_post_thumbnail_url($post, 'thumbnail');
            $items[] = [
                'id'    => $post->ID,
                'title' => $post->post_title !== '' ? $post->post_title : ('#' . $post->ID),
                'url'   => get_permalink($post),
                'type'  => $this->typeLabel($post->post_type),
                'thumb' => $thumb ?: '',
                'query' => $q,
            ];
        }
        wp_reset_postdata();

        wp_send_json_success(['items' => $items]);
    }

    /**
     * @return array<int, string>
     */
    public function types(): array
    {
        $types = [];
        if (Options::bool('search.in_products', true)) {
            $types[] = 'product';
        }
        if (Options::bool('search.in_projects', true)) {
            $types[] = 'projects';
        }
        if (Options::bool('search.in_posts', true)) {
            $types[] = 'post';
        }
        if (Options::bool('search.in_pages', false)) {
            $types[] = 'page';
        }

        return $types;
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'product'  => __('محصول', 'erfansanat-pro'),
            'projects' => __('پروژه', 'erfansanat-pro'),
            'page'     => __('برگه', 'erfansanat-pro'),
            default    => __('مقاله', 'erfansanat-pro'),
        };
    }
}
