<?php
/** Reference routes resolve to real WordPress objects, never static .html files. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Views;
defined('ABSPATH') || exit;
final class Reference {
	public static function url(string $path): string {
		$path = preg_replace('/\.html(?=#|$)/', '', ltrim($path, '/'));
		$parts = explode('#', $path, 2);
		$path = $parts[0];
		$fragment = isset($parts[1]) ? '#' . sanitize_title($parts[1]) : '';
		if (in_array($path, array('', 'index'), true)) { return home_url('/') . $fragment; }
		if ('projects' === $path) { return (get_post_type_archive_link('projects') ?: home_url('/')) . $fragment; }
		if (in_array($path, array('products', 'shop', 'cart', 'checkout', 'my-account'), true)) {
			if (!function_exists('wc_get_page_permalink')) { return home_url('/#contact'); }
			return wc_get_page_permalink(in_array($path, array('products', 'shop'), true) ? 'shop' : ('my-account' === $path ? 'myaccount' : $path)) . $fragment;
		}
		$segments = explode('/', $path, 2);
		if (count($segments) === 2) {
			[$group, $slug] = $segments;
			if (in_array($group, array('product_cat', 'project_type', 'city', 'category'), true) && taxonomy_exists($group)) {
				$term = get_term_by('slug', $slug, $group);
				if ($term) { $url = get_term_link($term); if (!is_wp_error($url)) { return $url . $fragment; } }
				return in_array($group, array('project_type', 'city'), true) ? self::url('projects') : self::url('shop');
			}
			$type = array('product' => 'product', 'products' => 'product', 'projects' => 'projects', 'blog' => 'post')[$group] ?? 'page';
			$post = get_page_by_path('page' === $type ? $path : $slug, OBJECT, $type);
			if ($post && 'publish' === $post->post_status) { return get_permalink($post) . $fragment; }
			return self::url(in_array($group, array('product', 'products'), true) ? 'shop' : ('projects' === $group ? 'projects' : 'index#' . sanitize_title($group)));
		}
		$post = get_page_by_path($path);
		if ($post && 'publish' === $post->post_status) { return get_permalink($post) . $fragment; }
		if ('blog' === $path) { $blog = absint(get_option('page_for_posts')); return $blog ? get_permalink($blog) : (get_post_type_archive_link('post') ?: home_url('/')); }
		return home_url('/#' . (array('about' => 'about', 'services' => 'services', 'contact' => 'contact', 'licenses-and-honors' => 'licenses-and-honors', 'refund_returns' => 'licenses-and-honors')[$path] ?? 'contact'));
	}
}
