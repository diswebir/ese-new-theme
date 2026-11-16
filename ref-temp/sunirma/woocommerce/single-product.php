<?php
/**
 * The Template for displaying all single products.
 *
 * Sanirma override of WooCommerce's single-product.php (Phase B, v6.0.0).
 *
 * Mirrors the pre-v6.0 `single-sanirma_product.php` look (dark two-column grid
 * with image on one side, brand + price + add-to-cart on the other, content
 * block, specs table). Keeps WC hooks firing so gallery, AJAX add-to-cart,
 * reviews, and structured data all work.
 *
 * @package Sanirma
 * @since   6.0.0
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

while ( have_posts() ) :
	the_post();

	$product  = wc_get_product( get_the_ID() );
	$brand    = sanirma_meta( 'brand' );
	$features = sanirma_meta_lines( 'features' );
	$specs    = sanirma_meta_pairs( 'specs' );
	?>

	<section class="bg-night-900 border-b border-cream/5 py-14 md:py-20 sanirma-single-product">

		<?php do_action( 'woocommerce_before_main_content' ); ?>

		<div class="<?php echo esc_attr( sanirma_container() ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-2 gap-10 items-start">

			<div class="rounded-2xl overflow-hidden border border-cream/10 bg-night-800/50 aspect-[4/3] grid place-items-center sanirma-wc-gallery">
				<?php
				/**
				 * woocommerce_before_single_product_summary — outputs the sale
				 * flash (priority 10) and product images/gallery (priority 20).
				 * Our CSS (assets/css/woocommerce.css) restyles these to fit the
				 * Sanirma dark theme.
				 */
				do_action( 'woocommerce_before_single_product_summary' );
				?>
			</div>

			<div class="sanirma-single-summary">
				<?php sanirma_breadcrumbs(); ?>

				<h1 class="font-display mt-4 text-3xl md:text-5xl text-cream leading-[1.25]"><?php the_title(); ?></h1>

				<?php if ( $brand ) : ?>
					<p class="mt-3 text-[13px] text-gold font-bold"><?php echo esc_html( $brand ); ?></p>
				<?php endif; ?>

				<p class="mt-4 text-sage text-sm leading-8"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : get_the_excerpt() ), 40 ) ); ?></p>

				<?php if ( $features ) : ?>
					<?php if ( sanirma_opt( 'spd_features' ) ) : ?>
						<h2 class="mt-7 text-[12px] font-black tracking-widest text-solar"><?php echo esc_html( sanirma_opt( 'spd_features' ) ); ?></h2>
					<?php endif; ?>
					<ul class="mt-3 grid sm:grid-cols-2 gap-2 text-[12.5px] text-cream/80">
						<?php foreach ( $features as $feature ) : ?>
							<li class="flex items-start gap-2"><?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-1' ); ?><?php echo esc_html( $feature ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<div class="mt-7 flex flex-wrap items-center gap-4">
					<span class="rounded-full border border-cream/15 bg-night-800/60 px-4 py-2 text-[12.5px] font-bold text-gold sanirma-price-pill">
						<?php echo $product->get_price_html(); // phpcs:ignore — escaped by WC ?>
					</span>

					<div class="sanirma-wc-add-to-cart">
						<?php
						/**
						 * woocommerce_single_product_summary — fires WC's title,
						 * rating, price, excerpt, add-to-cart, meta, sharing hooks.
						 *
						 * The title (priority 5), price (priority 10) and excerpt
						 * (priority 20) would duplicate our hand-written markup
						 * above, so we unhook those in inc/woocommerce.php and
						 * keep only the add-to-cart (priority 30), meta (priority
						 * 40) and sharing (priority 50) hooks here.
						 */
						do_action( 'woocommerce_single_product_summary' );
						?>
					</div>
				</div>
			</div>
		</div>
	</section>

	<?php if ( sanirma_has_real_content() && sanirma_is_on( 'spd_content' ) ) : ?>
		<section class="bg-night-900 py-14 border-b border-cream/5">
			<div class="max-w-4xl mx-auto px-5 md:px-8">
				<h2 class="snr-h2 font-display text-cream gold-line mb-6"><?php echo esc_html( sanirma_opt( 'spd_content_title', 'توضیحات محصول' ) ); ?></h2>
				<div class="sanirma-prose"><?php the_content(); ?></div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $specs ) : ?>
		<section class="bg-night-950 py-14">
			<div class="max-w-4xl mx-auto px-5 md:px-8">
				<h2 class="font-display text-2xl text-cream mb-5"><?php echo esc_html( sanirma_opt( 'spd_specs' ) ); ?></h2>
				<div class="rounded-2xl border border-cream/10 bg-night-850 overflow-hidden">
					<table class="w-full text-[13px]">
						<tbody>
							<?php foreach ( $specs as $row ) : ?>
								<tr class="border-b border-cream/5 last:border-0">
									<th class="text-start px-5 py-4 font-bold text-sage w-1/2"><?php echo esc_html( $row['label'] ); ?></th>
									<td class="px-5 py-4 text-cream"><?php echo esc_html( $row['value'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	/**
	 * woocommerce_after_single_product_summary — product data tabs, upsells,
	 * and related products. Rendered on its own section so our CSS can style
	 * the WC markup cleanly.
	 */
	?>
	<section class="bg-night-900 py-14">
		<div class="<?php echo esc_attr( sanirma_container() ); ?> mx-auto px-5 md:px-8">
			<?php do_action( 'woocommerce_after_single_product_summary' ); ?>
		</div>
	</section>

	<?php
endwhile;

get_footer( 'shop' );
