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
		add_filter('posts_clauses', array($this, 'price_clauses'), 20, 2);
		add_filter('loop_shop_per_page', static fn(): int => 12);
	}
	/** Non-JavaScript fallback. Public reads are nonce-guarded, not edit-gated. */
	public function filter_main($query): void {
		if (is_admin() || !$query->is_main_query()) { return; }
		if ($query->is_post_type_archive('projects') || $query->is_tax(array('city', 'project_type'))) { $query->set('posts_per_page', 12); }
		$nonce = isset($_GET['es_filter_nonce']) && is_string($_GET['es_filter_nonce']) ? sanitize_text_field(wp_unslash($_GET['es_filter_nonce'])) : '';
		if (!$nonce || !wp_verify_nonce($nonce, 'erfansanat_filters')) { return; }
		$type = $query->get('post_type');
		if (!in_array($type, array('projects', 'product'), true)) { return; }
		$state = FilterState::current();
		$query->set('s', $state['search']);
		$query->set('posts_per_page', 12);
		$tax = (array) $query->get('tax_query');
		foreach ('product' === $type ? array('product_cat') : array('project_type', 'city') as $taxonomy) {
			if ($state['filter_' . $taxonomy]) { $tax[] = array('taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $state['filter_' . $taxonomy]); }
		}
		$query->set('tax_query', $tax);
		if ('product' === $type) { $query->set('erfansanat_prices', $state); }

	}

	public function price_clauses(array $clauses, $query): array {
		$state = $query->get('erfansanat_prices');
		if (!is_array($state) || !function_exists('wc_get_product')) { return $clauses; }
		if ('' === $state['price_from'] && '' === $state['price_to'] && 'date' === $state['order']) { return $clauses; }
		if ('' !== $state['price_from'] && '' !== $state['price_to'] && (float) $state['price_from'] > (float) $state['price_to']) { $clauses['where'] .= ' AND 1=0 '; return $clauses; }
		global $wpdb;
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		$clauses['join'] .= " INNER JOIN {$lookup} AS es_price ON {$wpdb->posts}.ID = es_price.product_id ";
		if ('' !== $state['price_from']) { $clauses['where'] .= $wpdb->prepare(' AND es_price.max_price >= %f', (float) $state['price_from']); }
		if ('' !== $state['price_to']) { $clauses['where'] .= $wpdb->prepare(' AND es_price.min_price <= %f', (float) $state['price_to']); }
		if ('price' === $state['order']) { $clauses['orderby'] = "es_price.min_price ASC, {$wpdb->posts}.ID ASC"; }
		if ('price-desc' === $state['order']) { $clauses['orderby'] = "es_price.max_price DESC, {$wpdb->posts}.ID DESC"; }
		return $clauses;
	}

	public function assets(): void {
		wp_enqueue_script('erfansanat-catalog', get_theme_file_uri('/assets/js/catalog.js'), array(), (string) filemtime(get_theme_file_path('/assets/js/catalog.js')), array('in_footer' => true, 'strategy' => 'defer'));
		wp_localize_script('erfansanat-catalog', 'erfansanatCatalog', array('url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('erfansanat_catalog'), 'loading' => __('در حال دریافت…', 'erfansanat-pro'), 'error' => __('دریافت اطلاعات ناموفق بود. دوباره تلاش کنید.', 'erfansanat-pro'), 'empty' => __('نتیجه‌ای پیدا نشد.', 'erfansanat-pro'), 'previous' => __('صفحهٔ قبلی', 'erfansanat-pro'), 'next' => __('صفحهٔ بعدی', 'erfansanat-pro'), 'found' => __('تعداد نتایج:', 'erfansanat-pro')));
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
		$state = FilterState::normalize($_POST);
		$args['s'] = $state['search'];
		foreach (array('project_type', 'city') as $taxonomy) {
			if ($state['filter_' . $taxonomy]) { $args['tax_query'][] = array('taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $state['filter_' . $taxonomy]); }
		}
		$type = isset($_POST['type']) && 'product' === $_POST['type'] && function_exists('wc_get_product') ? 'product' : 'projects';
		$args['post_type'] = $type;
		if ('product' === $type) {
			unset($args['tax_query']);
			$visibility = wc_get_product_visibility_term_ids();
			$excluded = array($visibility['exclude-from-catalog']);
			if ('yes' === get_option('woocommerce_hide_out_of_stock_items')) { $excluded[] = $visibility['outofstock']; }
			$args['tax_query'][] = array('taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => $excluded, 'operator' => 'NOT IN');
			if ($state['filter_product_cat']) { $args['tax_query'][] = array('taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $state['filter_product_cat']); }
			$args['erfansanat_prices'] = $state;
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
		wp_send_json_success(array('html' => $html, 'pages' => $query->max_num_pages, 'page' => $args['paged'], 'total' => $query->found_posts));
	}
}
