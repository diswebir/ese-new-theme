<?php
/** Hook-compatible catalogue preserving WooCommerce visibility and ordering. @package ErfanSanatPro */
defined('ABSPATH') || exit;
if (!function_exists('woocommerce_product_loop')) { return; }
get_header('shop'); ?>
<div class="es-container py-10 woocommerce" data-es-catalog="product">
<?php do_action('woocommerce_before_main_content'); do_action('woocommerce_shop_loop_header'); ?>
<div class="es-archive-layout">
<aside class="es-filter-sidebar space-y-6"><?php get_template_part('template-parts/product-filters'); ?><?php if (is_active_sidebar('sidebar-shop')) { dynamic_sidebar('sidebar-shop'); } ?></aside>
<div>
<p class="my-4" role="status" data-es-status></p><div data-es-catalog-results>
<?php if (woocommerce_product_loop()) {
	do_action('woocommerce_before_shop_loop');
	woocommerce_product_loop_start();
	if (wc_get_loop_prop('total')) {
		while (have_posts()) { the_post(); do_action('woocommerce_shop_loop'); wc_get_template_part('content', 'product'); }
	}
	woocommerce_product_loop_end();
	do_action('woocommerce_after_shop_loop');
} else { do_action('woocommerce_no_products_found'); }
echo '</div>';
if (is_product_category()) { get_template_part('template-parts/faq', null, array('id' => get_queried_object_id(), 'object' => 'term')); }
?>
</div></div>
<?php do_action('woocommerce_after_main_content'); ?>
</div>
<?php get_footer('shop');
