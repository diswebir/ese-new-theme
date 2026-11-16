<?php
/**
 * Product card.
 *
 * Phase B (v6.0.0): This card is now WC-aware. When the global `$product`
 * is a WooCommerce product (set by WC's loop or by `wc_get_product()`),
 * the card uses WC product data (price, stock, taxonomy). When the post
 * is a legacy `sanirma_product` CPT (kept for backward-compat), it falls
 * back to the post_meta approach.
 *
 * The template-parts/cards/product.php file is still used by:
 *   - WP search results (when a WC product appears in search)
 *   - The home page product showcase
 *   - Manual `get_template_part('template-parts/cards/product')` calls
 *
 * On the shop archive, the WC loop uses woocommerce/content-product.php
 * instead, which is the canonical card for WC products.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Try WC product first; fall back to global post.
if ( empty( $product ) || ! is_a( $product, 'WC_Product' ) ) {
	$product = ( function_exists( 'wc_get_product' ) ) ? wc_get_product( get_the_ID() ) : null;
}

$is_wc = $product && is_a( $product, 'WC_Product' ) && sanirma_wc_active();

$image = sanirma_thumb();
$brand = sanirma_meta( 'brand' );
$stock = sanirma_meta( 'stock' );

if ( $is_wc ) {
	$stock_text = $stock ? $stock : ( $product->is_in_stock() ? 'موجود' : 'ناموجود' );
	$terms      = get_the_terms( $product->get_id(), 'product_cat' );
	$price_html = $product->get_price_html();
	$excerpt    = $product->get_short_description() ? $product->get_short_description() : get_the_excerpt();
} else {
	// Legacy CPT path (or WC inactive — soft dependency).
	$stock_text = $stock ? $stock : '';
	$terms      = get_the_terms( get_the_ID(), 'product_cat_s' );
	$price_html = sanirma_meta( 'price' ) ? esc_html( sanirma_meta( 'price' ) ) : esc_html( sanirma_opt( 'lbl_quote' ) );
	$excerpt    = get_the_excerpt();
}
?>
<article class="card-lift group h-full rounded-2xl overflow-hidden border border-cream/10 bg-night-800/50 flex flex-col">
	<a class="relative h-48 overflow-hidden bg-night-950/40 grid place-items-center block" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( the_title_attribute( array( 'echo' => false ) ) ); ?>">
		<?php sanirma_img( $image, get_the_title(), 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110' ); ?>
		<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
			<span class="absolute top-3 start-3 rounded-full bg-night-950/80 backdrop-blur border border-cream/10 px-3 py-1 text-[10.5px] font-black text-gold"><?php echo esc_html( $terms[0]->name ); ?></span>
		<?php endif; ?>
		<?php if ( $stock_text ) : ?>
			<span class="absolute top-3 end-3 rounded-full bg-moss/20 border border-moss/40 px-3 py-1 text-[10.5px] font-black text-moss"><?php echo esc_html( $stock_text ); ?></span>
		<?php endif; ?>
	</a>
	<div class="p-5 flex flex-col grow">
		<h3 class="font-bold text-[14.5px] leading-7 text-cream"><a href="<?php the_permalink(); ?>" class="hover:text-gold transition-colors"><?php the_title(); ?></a></h3>
		<?php if ( $brand ) : ?>
			<p class="mt-1 text-[11.5px] text-sage"><?php echo esc_html( $brand ); ?></p>
		<?php endif; ?>
		<p class="mt-2 text-[12px] leading-6 text-sage line-clamp-2"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $excerpt ), 18 ) ); ?></p>

		<?php if ( $is_wc ) : ?>
			<?php
			// Use WC's AJAX add-to-cart button when WC is active.
			echo do_shortcode( '[add_to_cart id="' . (int) $product->get_id() . '" show_price="false" style="border:0;padding:0;"]' );
			?>
		<?php elseif ( sanirma_cart_active() ) : ?>
			<div class="mt-4"><?php sanirma_cart_button( get_the_ID(), 'w-full' ); ?></div>
		<?php endif; ?>

		<div class="mt-auto pt-4 border-t border-cream/10 flex items-center justify-between text-[12px]">
			<span class="text-sage"><?php echo esc_html( sanirma_opt( 'lbl_price' ) ); ?> <b class="text-gold"><?php echo $price_html; // phpcs:ignore — escaped above ?></b></span>
			<a class="inline-flex items-center gap-1.5 text-[12.5px] font-black text-gold hover:text-solar transition-colors" href="<?php the_permalink(); ?>">
				<?php echo esc_html( sanirma_opt( 'lbl_view_prd' ) ); ?><?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1.5' ); ?>
			</a>
		</div>
	</div>
</article>
