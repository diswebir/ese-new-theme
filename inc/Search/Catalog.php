<?php
/** Public, bounded read-only search and project filtering. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Search;
use ErfanSanat\Theme\Contracts\Bootable;
defined('ABSPATH') || exit;
final class Catalog implements Bootable {
	public function boot(): void {
		foreach (array('wp_ajax_', 'wp_ajax_nopriv_') as $prefix) {
			add_action($prefix . 'erfansanat_catalog', array($this, 'results'));
			add_action($prefix . 'erfansanat_live_search', array($this, 'suggestions'));
		}
		add_action('wp_enqueue_scripts', array($this, 'assets'));
		add_action('pre_get_posts', array($this, 'filter_main'));
	}
	/** Non-JavaScript fallback. Public reads are nonce-guarded, not edit-gated. */
	public function filter_main($query): void {
		if (is_admin() || !$query->is_main_query()) { return; }
		$nonce = isset($_GET['es_filter_nonce']) && is_string($_GET['es_filter_nonce']) ? sanitize_text_field(wp_unslash($_GET['es_filter_nonce'])) : '';
		if (!$nonce || !wp_verify_nonce($nonce, 'erfansanat_filters')) { return; }
		$type = $query->get('post_type');
		if (!in_array($type, array('projects', 'product'), true)) { return; }
		if (isset($_GET['search']) && is_string($_GET['search'])) { $query->set('s', wp_html_excerpt(sanitize_text_field(wp_unslash($_GET['search'])), 100, '')); }
		$tax = (array) $query->get('tax_query');
		foreach ('product' === $type ? array('product_cat') : array('project_type', 'city') as $taxonomy) {
			$key = 'filter_' . $taxonomy;
			if (!empty($_GET[$key]) && is_scalar($_GET[$key])) { $tax[] = array('taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => absint($_GET[$key])); }
		}
		$query->set('tax_query', $tax);
		if ('product' !== $type) { return; }
		$meta = (array) $query->get('meta_query');
		foreach (array('min_price' => '>=', 'max_price' => '<=') as $key => $comparison) {
			if (isset($_GET[$key]) && is_scalar($_GET[$key]) && '' !== $_GET[$key] && is_numeric($_GET[$key])) { $meta[] = array('key' => '_price', 'value' => max(0, (float) $_GET[$key]), 'type' => 'DECIMAL(20,6)', 'compare' => $comparison); }
		}
		$query->set('meta_query', $meta);
		$order = isset($_GET['order']) && is_string($_GET['order']) ? sanitize_key($_GET['order']) : '';
		if (in_array($order, array('price', 'price-desc'), true)) { $query->set('meta_key', '_price'); $query->set('orderby', 'meta_value_num'); $query->set('order', 'price' === $order ? 'ASC' : 'DESC'); }
	}

	public function assets(): void {
		wp_enqueue_script('erfansanat-catalog', get_theme_file_uri('/assets/js/catalog.js'), array(), (string) filemtime(get_theme_file_path('/assets/js/catalog.js')), array('in_footer' => true, 'strategy' => 'defer'));
		wp_localize_script('erfansanat-catalog', 'erfansanatCatalog', array('url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('erfansanat_catalog'), 'loading' => __('در حال دریافت…', 'erfansanat-pro'), 'error' => __('دریافت اطلاعات ناموفق بود. دوباره تلاش کنید.', 'erfansanat-pro'), 'empty' => __('نتیجه‌ای پیدا نشد.', 'erfansanat-pro')));
	}
	/** Public reads need no edit capability; only published objects are queried. */
	public function suggestions(): void {
		check_ajax_referer('erfansanat_catalog', 'nonce');
		$search = isset($_POST['search']) && is_string($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
		if (strlen($search) < 2) { wp_send_json_success(array()); }
		$query = new \WP_Query(array('s' => wp_html_excerpt($search, 100, ''), 'post_type' => array_values(array_filter(array('post', 'page', 'projects', 'product'), 'post_type_exists')), 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 7, 'no_found_rows' => true));
		$items = array();
		foreach ($query->posts as $post) {
			if ('product' === $post->post_type && function_exists('wc_get_product')) {
				$product = wc_get_product($post->ID);
				if (!$product || in_array($product->get_catalog_visibility(), array('hidden', 'catalog'), true) || ('yes' === get_option('woocommerce_hide_out_of_stock_items') && !$product->is_in_stock())) { continue; }
			}
			$items[] = array('title' => get_the_title($post), 'url' => get_permalink($post));
		}
		wp_send_json_success($items);
	}
	public function results(): void {
		check_ajax_referer('erfansanat_catalog', 'nonce');
		$args = array('post_type' => 'projects', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 12, 'paged' => isset($_POST['page']) && is_scalar($_POST['page']) ? min(1000, max(1, absint($_POST['page']))) : 1);
		if (isset($_POST['search']) && is_string($_POST['search'])) { $args['s'] = wp_html_excerpt(sanitize_text_field(wp_unslash($_POST['search'])), 100, ''); }
		foreach (array('project_type', 'city') as $taxonomy) {
			if (!empty($_POST['filter_' . $taxonomy]) && is_scalar($_POST['filter_' . $taxonomy])) { $args['tax_query'][] = array('taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => absint($_POST['filter_' . $taxonomy])); }
		}
		$type = isset($_POST['type']) && 'product' === $_POST['type'] && function_exists('wc_get_product') ? 'product' : 'projects';
		$args['post_type'] = $type;
		if ('product' === $type) {
			unset($args['tax_query']);
			$visibility = wc_get_product_visibility_term_ids();
			$excluded = array($visibility['exclude-from-catalog']);
			if ('yes' === get_option('woocommerce_hide_out_of_stock_items')) { $excluded[] = $visibility['outofstock']; }
			$args['tax_query'][] = array('taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => $excluded, 'operator' => 'NOT IN');
			if (!empty($_POST['filter_product_cat']) && is_scalar($_POST['filter_product_cat'])) { $args['tax_query'][] = array('taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => absint($_POST['filter_product_cat'])); }
			foreach (array('min_price' => '>=', 'max_price' => '<=') as $key => $comparison) {
				if (isset($_POST[$key]) && is_scalar($_POST[$key]) && '' !== $_POST[$key] && is_numeric($_POST[$key])) { $args['meta_query'][] = array('key' => '_price', 'value' => max(0, (float) $_POST[$key]), 'type' => 'DECIMAL(20,6)', 'compare' => $comparison); }
			}
			$order = isset($_POST['order']) && is_string($_POST['order']) ? sanitize_key($_POST['order']) : 'date';
			if (in_array($order, array('price', 'price-desc'), true)) { $args['meta_key'] = '_price'; $args['orderby'] = 'meta_value_num'; $args['order'] = 'price' === $order ? 'ASC' : 'DESC'; }
		}
		$query = new \WP_Query($args);
		ob_start();
		if ($query->have_posts()) {
			if ('product' === $type) { wc_set_loop_prop('columns', 3); woocommerce_product_loop_start(); } else { echo '<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">'; }
			while ($query->have_posts()) { $query->the_post(); if ('product' === $type) { wc_get_template_part('content', 'product'); } else { get_template_part('template-parts/card'); } }
			if ('product' === $type) { woocommerce_product_loop_end(); wc_reset_loop(); } else { echo '</div>'; }
		} else { echo '<p class="es-card p-8">' . esc_html__('موردی یافت نشد.', 'erfansanat-pro') . '</p>'; }
		$html = (string) ob_get_clean();
		wp_reset_postdata();
		wp_send_json_success(array('html' => $html, 'pages' => $query->max_num_pages, 'page' => $args['paged']));
	}
}
