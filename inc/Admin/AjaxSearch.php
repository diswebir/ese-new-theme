<?php
/**
 * Admin AJAX search for related products and projects.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Admin;

defined('ABSPATH') || exit;

final class AjaxSearch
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
        add_action('wp_ajax_esp_search_products', [$this, 'searchProducts']);
        add_action('wp_ajax_esp_search_projects', [$this, 'searchProjects']);
    }

    public function searchProducts(): void
    {
        $this->guard();
        $this->respond($this->queryPosts('product'));
    }

    public function searchProjects(): void
    {
        $this->guard();
        $this->respond($this->queryPosts('projects'));
    }

    private function guard(): void
    {
        check_ajax_referer('esp_admin', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat-pro')], 403);
        }
    }

    /**
     * @return array<int, array{id:int,title:string,thumb:string,meta:string}>
     */
    private function queryPosts(string $postType): array
    {
        $q = sanitize_text_field((string) wp_unslash($_REQUEST['q'] ?? ''));

        $args = [
            'post_type'              => $postType,
            'post_status'            => ['publish', 'private', 'draft'],
            'posts_per_page'         => 20,
            'orderby'                => $q === '' ? 'date' : 'relevance',
            'order'                  => 'DESC',
            's'                      => $q,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ];

        $ids = [];

        if ($postType === 'product' && $q !== '' && function_exists('wc_get_product_id_by_sku')) {
            $skuId = wc_get_product_id_by_sku($q);
            if ($skuId) {
                $ids[] = $skuId;
            }
        }

        $query = new \WP_Query($args);
        foreach ($query->posts as $post) {
            if ($post instanceof \WP_Post) {
                $ids[] = $post->ID;
            } else {
                $ids[] = (int) $post;
            }
        }
        wp_reset_postdata();

        $ids   = array_values(array_unique(array_filter(array_map('absint', $ids))));
        $items = [];

        foreach ($ids as $id) {
            $title = get_the_title($id);
            $thumb = get_the_post_thumbnail_url($id, 'thumbnail');
            $meta  = '';

            if ($postType === 'product' && function_exists('wc_get_product')) {
                $product = wc_get_product($id);
                if ($product) {
                    $sku  = (string) $product->get_sku();
                    $meta = $sku !== '' ? $sku : $product->get_price_html();
                    $meta = wp_strip_all_tags($meta);
                }
            }

            $items[] = [
                'id'    => $id,
                'title' => $title !== '' ? $title : ('#' . $id),
                'thumb' => $thumb ?: '',
                'meta'  => $meta,
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array{id:int,title:string,thumb:string,meta:string}> $items
     */
    private function respond(array $items): void
    {
        wp_send_json_success(['items' => $items]);
    }
}
