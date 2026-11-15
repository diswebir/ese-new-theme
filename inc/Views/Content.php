<?php
/** Content read models for classic templates. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Views;
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
defined('ABSPATH') || exit;
final class Content {
	/** Published, ordered related content; never exposes private objects. */
	public static function related(int $id, string $key, string $type): \WP_Query {
		$ids = MetaStore::get_ids($id, $key);
		return new \WP_Query(array_merge(self::visibility($type), array('post_type' => $type, 'post_status' => 'publish', 'has_password' => false, 'post__in' => $ids ?: array(0), 'orderby' => 'post__in', 'posts_per_page' => 12, 'no_found_rows' => true)));
	}
	public static function latest(string $type, int $limit = 6): \WP_Query {
		return new \WP_Query(array_merge(self::visibility($type), array('post_type' => $type, 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $limit, 'no_found_rows' => true, 'ignore_sticky_posts' => true)));
	}
	private static function visibility(string $type): array {
		if ('product' !== $type || !function_exists('wc_get_product_visibility_term_ids')) { return array(); }
		$ids = wc_get_product_visibility_term_ids();
		$exclude = array($ids['exclude-from-catalog']);
		if ('yes' === get_option('woocommerce_hide_out_of_stock_items')) { $exclude[] = $ids['outofstock']; }
		return array('tax_query' => array(array('taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => $exclude, 'operator' => 'NOT IN')));
	}

	/** Valid attachment images, preserving gallery order. */
	public static function gallery(int $id): array {
		$ids = array(get_post_thumbnail_id($id));
		foreach (Keys::project_gallery_keys() as $key) {
			$ids[] = absint(MetaStore::get_string($id, $key));
		}
		return array_values(array_filter(array_unique($ids), 'wp_attachment_is_image'));
	}
	public static function rows(int $id, string $key, array $fields, string $object = 'post'): array {
		return MetaStore::get_rows($id, $key, array_map(static fn(string $field): array => array('key' => $field), $fields), $object);
	}
	public static function term_links(int $id, string $taxonomy): string {
		$links = get_the_term_list($id, $taxonomy, '', ' · ');
		return is_string($links) ? $links : '';
	}

	public static function terms(string $taxonomy): array {
		$terms = get_terms(array('taxonomy' => $taxonomy, 'hide_empty' => true));
		return is_wp_error($terms) ? array() : $terms;
	}
}
