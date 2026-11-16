<?php
/**
 * The template for displaying product content within loops.
 *
 * Sanirma override of WooCommerce's content-product.php (Phase B, v6.0.0).
 *
 * Replaces WC's default `<li>` card with Sanirma's card markup (matches the
 * pre-v6.0 `template-parts/cards/product.php` look: dark background, gold
 * accents, badge + stock pills, brand subtitle, price + view-prd footer).
 *
 * Uses WC product data instead of post_meta:
 *   - $product->get_price_html() for the price
 *   - $product->is_in_stock() for the stock pill (Sanirma _sanirma_stock overrides if set)
 *   - wc_get_product() + the_post_thumbnail() for the image
 *   - product_cat taxonomy for the badge
 *
 * WC hooks still fire (woocommerce_before_shop_loop_item etc.) so AJAX add-to-
 * cart continues to work and other WC plugins can extend the loop.
 *
 * @package Sanirma
 * @since   6.0.0
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure visibility.
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

// Sanirma custom fields (saved as post_meta _sanirma_* on the product post).
$brand      = sanirma_meta( 'brand' );
$stock_meta = sanirma_meta( 'stock' );
$stock_text = $stock_meta ? $stock_meta : ( $product->is_in_stock() ? 'موجود' : 'ناموجود' );
$terms      = get_the_terms( $product->get_id(), 'product_cat' );

$card_classes = 'card-lift group h-full rounded-2xl overflow-hidden border border-cream/10 bg-night-800/50 flex flex-col list-none';
?>
<li <?php wc_product_class( $card_classes, $product ); ?>>

	<a class="relative h-48 overflow-hidden bg-night-950/40 grid place-items-center block"
		href="<?php the_permalink(); ?>"
		aria-label="<?php echo esc_attr( the_title_attribute( array( 'echo' => false ) ) ); ?>">

		<?php
		// woocommerce_before_shop_loop_item — opens WC's product link (we skip the
		// default opener since we open ours above). WC's add-to-cart etc. still work.
		do_action( 'woocommerce_before_shop_loop_item' );
		?>

		<?php
		// Sanirma image style — use the WP thumbnail (WC product image is the same).
		$image_html = get_the_post_thumbnail( $product->get_id(), 'woocommerce_thumbnail', array( 'class' => 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110', 'loading' => 'lazy', 'decoding' => 'async' ) );
		if ( ! $image_html ) {
			// Fallback to Sanirma's placeholder.
			$placeholder = sanirma_image_url( sanirma_opt( 'placeholder_image' ) );
			sanirma_img( $placeholder ? $placeholder : SANIRMA_URI . '/assets/img/placeholder.png', get_the_title(), 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110' );
		} else {
			echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — get_the_post_thumbnail returns escaped HTML.
		}
		?>

		<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
			<span class="absolute top-3 start-3 rounded-full bg-night-950/80 backdrop-blur border border-cream/10 px-3 py-1 text-[10.5px] font-black text-gold"><?php echo esc_html( $terms[0]->name ); ?></span>
		<?php endif; ?>

		<span class="absolute top-3 end-3 rounded-full bg-moss/20 border border-moss/40 px-3 py-1 text-[10.5px] font-black text-moss"><?php echo esc_html( $stock_text ); ?></span>

		<?php
		// woocommerce_before_shop_loop_item_title — sale flash + thumbnail.
		do_action( 'woocommerce_before_shop_loop_item_title' );
		?>
	</a>

	<div class="p-5 flex flex-col grow">
		<h3 class="font-bold text-[14.5px] leading-7 text-cream">
			<a href="<?php the_permalink(); ?>" class="hover:text-gold transition-colors"><?php the_title(); ?></a>
		</h3>

		<?php if ( $brand ) : ?>
			<p class="mt-1 text-[11.5px] text-sage"><?php echo esc_html( $brand ); ?></p>
		<?php endif; ?>

		<p class="mt-2 text-[12px] leading-6 text-sage line-clamp-2"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : get_the_excerpt() ), 18 ) ); ?></p>

		<div class="mt-4">
			<?php
			// woocommerce_after_shop_loop_item — WC's AJAX add-to-cart button.
			do_action( 'woocommerce_after_shop_loop_item' );
			?>
		</div>

		<div class="mt-auto pt-4 border-t border-cream/10 flex items-center justify-between text-[12px]">
			<span class="text-sage">
				<?php echo esc_html( sanirma_opt( 'lbl_price' ) ); ?>
				<b class="text-gold"><?php echo $product->get_price_html(); // phpcs:ignore — escaped by WC ?></b>
			</span>
			<a class="inline-flex items-center gap-1.5 text-[12.5px] font-black text-gold hover:text-solar transition-colors" href="<?php the_permalink(); ?>">
				<?php echo esc_html( sanirma_opt( 'lbl_view_prd' ) ); ?><?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1.5' ); ?>
			</a>
		</div>

		<?php
		// woocommerce_after_shop_loop_item_title — rating + price (kept for compat
		// with WC plugins that hook here). Sanirma renders its own price above.
		do_action( 'woocommerce_after_shop_loop_item_title' );
		?>
	</div>
</li>
