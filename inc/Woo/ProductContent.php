<?php
/** Legacy product presentation through WooCommerce's public hooks. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Woo;
use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
use ErfanSanat\Theme\Views\Content;
defined('ABSPATH') || exit;
final class ProductContent implements Bootable {
	public function boot(): void {
		add_filter('woocommerce_product_tabs', array($this, 'tabs'));
		add_action('woocommerce_single_product_summary', array($this, 'summary'), 6);
		add_action('woocommerce_after_single_product_summary', array($this, 'projects'), 18);
		add_filter('woocommerce_product_get_gallery_image_ids', array($this, 'gallery'), 10, 2);
	}
	public function gallery(array $ids, $product): array {
		return array_values(array_unique(array_merge($ids, MetaStore::get_ids($product->get_id(), Keys::PRODUCT_GALLERY))));
	}
	public function summary(): void {
		get_template_part('template-parts/product-summary');
	}
	public function tabs(array $tabs): array {
		$tabs['erfansanat_specs'] = array('title' => __('مشخصات و کاربردها', 'erfansanat-pro'), 'priority' => 25, 'callback' => array($this, 'specifications'));
		return $tabs;
	}
	public function specifications(): void {
		get_template_part('template-parts/product-specs');
		get_template_part('template-parts/faq');
	}
	public function projects(): void {
		$query = Content::related(get_the_ID(), Keys::PRODUCT_PROJECT_IDS, 'projects');
		if ($query->have_posts()) {
			echo '<section class="clear-both py-10"><h2 class="es-section-title mb-8">' . esc_html__('پروژه‌های مرتبط', 'erfansanat-pro') . '</h2><div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">';
			while ($query->have_posts()) { $query->the_post(); get_template_part('template-parts/card'); }
			echo '</div></section>';
		}
		wp_reset_postdata();
	}
}
