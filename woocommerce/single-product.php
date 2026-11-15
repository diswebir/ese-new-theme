<?php
/**
 * Single product.
 *
 * The gallery is the theme's own part (Swiper + lightbox, fed by the legacy
 * `galerry_produ` meta); everything else runs through WooCommerce's standard
 * hooks so the Commerce modules (badges, sale countdown, inquiry CTA,
 * catalogue button, quantity tiers, tabs, curated related products) keep
 * working unchanged.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

/**
 * Fires before the single product.
 *
 * @hooked wc_get_template_part( 'content', 'single-product' ) - 10
 */
do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	get_footer( 'shop' );
	return;
}

global $product;

if ( ! $product instanceof \WC_Product ) {
	$product = wc_get_product( get_the_ID() );
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class(); ?>>
	<div class="product-single__layout grid gap-10 lg:grid-cols-2 lg:items-start">
		<div class="product-single__gallery">
			<?php get_template_part( 'templates/parts/product-gallery', null, array( 'post_id' => (int) get_the_ID() ) ); ?>
		</div>

		<div class="summary entry-summary">
			<?php do_action( 'erfan_sanat/product/badges', (int) get_the_ID() ); ?>

			<?php
			/**
			 * Fires inside the product summary.
			 *
			 * @hooked woocommerce_template_single_title() - 10
			 * @hooked woocommerce_template_single_rating() - 15
			 * @hooked woocommerce_template_single_price() - 20
			 * @hooked Products::sale_countdown() - 21
			 * @hooked woocommerce_template_single_excerpt() - 30
			 * @hooked Products::inquiry_cta() - 30
			 * @hooked Products::catalog_button() - 35
			 * @hooked woocommerce_template_single_add_to_cart() - 40
			 * @hooked woocommerce_template_single_meta() - 50
			 * @hooked woocommerce_template_single_sharing() - 60
			 */
			do_action( 'woocommerce_single_product_summary' );
			?>
		</div>
	</div>

	<?php
	/**
	 * Fires after the product summary: tabs, upsells, related products.
	 *
	 * @hooked woocommerce_output_product_data_tabs() - 10
	 * @hooked woocommerce_upsell_display() - 20
	 * @hooked woocommerce_output_related_products() - 30
	 */
	do_action( 'woocommerce_after_single_product_summary' );
	?>
</div>

<?php
/**
 * Fires after the single product.
 *
 * @hooked woocommerce_output_related_products() - 20 (legacy)
 */
do_action( 'woocommerce_after_single_product' );

get_template_part( 'templates/parts/sticky-atc', null, array( 'post_id' => (int) get_the_ID() ) );

get_footer( 'shop' );
