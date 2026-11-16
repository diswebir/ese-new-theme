<?php
/**
 * Single package.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();

while ( have_posts() ) :
	the_post();

	$cat_map = array( 'offgrid' => 'آفگرید', 'ongrid' => 'آن‌گرید', 'hybrid' => 'هیبرید', 'large' => 'مقیاس بزرگ' );
	$cat     = sanirma_meta( 'cat' );
	$price   = sanirma_meta( 'price' );
	?>
	<article>
		<section class="relative bg-night-900 border-b border-cream/5 overflow-hidden">
			<div class="absolute inset-0 snr-glow-top"></div>
			<div class="relative <?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 py-14 md:py-20 grid lg:grid-cols-2 gap-10 items-center">
				<div>
					<?php sanirma_breadcrumbs(); ?>
					<span class="mt-5 inline-flex items-center gap-2 rounded-full border border-solar/40 bg-solar/10 px-4 py-1.5 text-xs font-bold text-gold">
						<span class="w-1.5 h-1.5 rounded-full bg-solar animate-pulse-dot"></span>
						<?php echo esc_html( isset( $cat_map[ $cat ] ) ? $cat_map[ $cat ] : 'پکیج خورشیدی' ); ?>
					</span>
					<h1 class="font-display snr-h1 mt-5 text-cream"><?php the_title(); ?></h1>

					<?php if ( sanirma_meta( 'tagline' ) ) : ?>
						<p class="mt-4 text-sage text-sm md:text-base leading-8"><?php echo esc_html( sanirma_meta( 'tagline' ) ); ?></p>
					<?php endif; ?>

					<div class="mt-7 flex flex-wrap gap-3">
						<?php if ( sanirma_meta( 'power' ) ) : ?>
							<span class="rounded-full border border-cream/15 bg-night-800/60 px-4 py-2 text-[12.5px] font-bold text-gold"><?php echo esc_html( sanirma_meta( 'power' ) ); ?></span>
						<?php endif; ?>
						<?php if ( sanirma_meta( 'fits' ) ) : ?>
							<span class="rounded-full border border-cream/15 bg-night-800/60 px-4 py-2 text-[12.5px] font-bold text-cream/80">مناسب: <?php echo esc_html( sanirma_meta( 'fits' ) ); ?></span>
						<?php endif; ?>
						<span class="rounded-full border border-moss/30 bg-moss/10 px-4 py-2 text-[12.5px] font-bold text-moss">
							<?php echo esc_html( sanirma_opt( 'lbl_price' ) . ' ' . ( $price ? $price : sanirma_opt( 'lbl_quote' ) ) ); ?>
						</span>
					</div>

					<div class="mt-8 flex flex-wrap gap-4">
						<?php sanirma_button( sanirma_opt( 'sp_btn1' ), '/contact', 'primary' ); ?>
						<?php sanirma_button( sanirma_opt( 'sp_btn2' ), '/packages', 'ghost' ); ?>
					</div>
				</div>

				<div class="snr-media relative overflow-hidden border border-cream/10 aspect-[4/3] snr-shadow-media">
					<?php sanirma_img( sanirma_thumb(), get_the_title(), 'w-full h-full object-cover', array( 'eager' => true ) ); ?>
				</div>
			</div>
		</section>

		<section class="bg-night-900 py-16">
			<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-3 gap-6">
				<?php
				$blocks = array(
					array( sanirma_opt( 'sp_uses' ), sanirma_meta_lines( 'uses' ), 'bolt' ),
					array( sanirma_opt( 'sp_equipment' ), sanirma_meta_lines( 'equipment' ), 'box' ),
					array( sanirma_opt( 'sp_benefits' ), sanirma_meta_lines( 'benefits' ), 'check' ),
				);
				foreach ( $blocks as $block ) :
					if ( ! $block[1] ) {
						continue;
					}
					?>
					<div class="reveal rounded-2xl border border-cream/10 bg-night-800/50 p-6" style="--y:26px">
						<div class="flex items-center gap-3">
							<span class="grid place-items-center w-11 h-11 rounded-xl bg-solar/10 text-solar"><?php sanirma_icon( $block[2], 'w-6 h-6' ); ?></span>
							<h2 class="font-display text-2xl text-cream"><?php echo esc_html( $block[0] ); ?></h2>
						</div>
						<ul class="mt-5 space-y-2.5 text-[13px] text-cream/80">
							<?php foreach ( $block[1] as $line ) : ?>
								<li class="flex items-start gap-2"><?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-1' ); ?><?php echo esc_html( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>

			<?php $extra = sanirma_meta_pairs( 'extra' ); ?>
			<?php if ( $extra ) : ?>
				<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 mt-6">
					<h2 class="font-display text-2xl text-cream mb-4"><?php echo esc_html( sanirma_opt( 'sp_extra' ) ); ?></h2>
					<div class="rounded-2xl border border-cream/10 bg-night-850 overflow-hidden overflow-x-auto">
						<table class="w-full text-[13px]">
							<tbody>
							<?php foreach ( $extra as $row ) : ?>
								<tr class="border-b border-cream/5 last:border-0">
									<th class="text-start px-5 py-4 font-bold text-sage w-1/3"><?php echo esc_html( $row['label'] ); ?></th>
									<td class="px-5 py-4 text-cream"><?php echo esc_html( $row['value'] ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( sanirma_has_real_content() ) : ?>
				<div class="max-w-4xl mx-auto px-5 md:px-8 mt-10 sanirma-prose"><?php the_content(); ?></div>
			<?php endif; ?>
		</section>

		<?php if ( sanirma_is_on( 'sp_related' ) ) : ?>
			<?php
			$related = sanirma_query(
				'sanirma_package',
				3,
				array(
					'post__not_in' => array( get_the_ID() ),
					'orderby'      => 'rand',
				)
			);
			if ( $related->have_posts() ) :
				?>
				<section class="bg-night-950 py-16 border-t border-cream/5">
					<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
						<h2 class="font-display text-2xl text-cream mb-6"><?php echo esc_html( sanirma_opt( 'sp_related_title' ) ); ?></h2>
						<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
							<?php
							while ( $related->have_posts() ) :
								$related->the_post();
								?>
								<div class="reveal" style="--y:26px"><?php get_template_part( 'template-parts/cards/package' ); ?></div>
								<?php
							endwhile;
							wp_reset_postdata();
							?>
						</div>
					</div>
				</section>
				<?php
			endif;
			?>
		<?php endif; ?>

		<?php if ( sanirma_is_on( 'sp_form' ) ) : ?>
			<section class="bg-night-900 py-16 border-t border-cream/5">
				<div class="max-w-4xl mx-auto px-5 md:px-8">
					<?php sanirma_render_form( array( 'title' => sanirma_opt( 'sp_form_title' ) ) ); ?>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
