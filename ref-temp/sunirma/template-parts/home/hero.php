<?php
/**
 * Home: hero section.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$hero_image = sanirma_image_url( sanirma_opt( 'hero_image' ) );
if ( ! $hero_image ) {
	$hero_image = sanirma_placeholder_image();
}
$stats     = sanirma_rows( 'hero_stats' );
$features  = sanirma_rows( 'hero_features' );
$container = sanirma_container();
?>
<section class="relative overflow-hidden bg-night-900">
	<div class="absolute inset-0 snr-glow-hero"></div>
	<?php sanirma_icon( 'sunburst', 'absolute -bottom-56 end-[-140px] w-[560px] h-[560px] text-solar/50 pointer-events-none' ); ?>

	<div class="relative <?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 pt-16 md:pt-24 pb-10 grid lg:grid-cols-[1.05fr_0.95fr] gap-12 items-center">
		<div>
			<?php if ( sanirma_opt( 'hero_badge' ) ) : ?>
				<div class="reveal" style="transition-delay:0ms;--y:26px">
					<span class="inline-flex items-center gap-2 rounded-full border border-solar/40 bg-solar/10 px-4 py-1.5 text-xs font-bold text-gold">
						<span class="w-1.5 h-1.5 rounded-full bg-solar animate-pulse-dot"></span><?php echo esc_html( sanirma_opt( 'hero_badge' ) ); ?>
					</span>
				</div>
			<?php endif; ?>

			<h1 class="font-display lines snr-h1 mt-6 text-cream">
				<?php if ( sanirma_opt( 'hero_title1' ) ) : ?>
					<span class="mask-line"><span style="transition-delay:0ms"><?php echo esc_html( sanirma_opt( 'hero_title1' ) ); ?></span></span>
				<?php endif; ?>
				<?php if ( sanirma_opt( 'hero_title2' ) ) : ?>
					<span class="mask-line"><span style="transition-delay:140ms"><?php echo esc_html( sanirma_opt( 'hero_title2' ) ); ?></span></span>
				<?php endif; ?>
			</h1>

			<?php if ( sanirma_opt( 'hero_desc' ) ) : ?>
				<div class="reveal" style="transition-delay:300ms;--y:26px">
					<p class="mt-7 max-w-xl text-sm md:text-base leading-8 text-sage"><?php echo esc_html( sanirma_opt( 'hero_desc' ) ); ?></p>
				</div>
			<?php endif; ?>

			<div class="reveal" style="transition-delay:420ms;--y:26px">
				<div class="mt-9 flex flex-wrap items-center gap-4">
					<?php sanirma_button( sanirma_opt( 'hero_btn1' ), sanirma_opt( 'hero_btn1_url' ), 'primary' ); ?>
					<?php sanirma_button( sanirma_opt( 'hero_btn2' ), sanirma_opt( 'hero_btn2_url' ), 'ghost' ); ?>
					<?php if ( sanirma_is_on( 'hero_show_tel' ) && sanirma_opt( 'contact_phone' ) ) : ?>
						<a class="flex items-center gap-2 text-sm font-bold text-cream/80 hover:text-gold transition-colors px-2" href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>">
							<?php sanirma_icon( 'phone', 'w-5 h-5 text-solar' ); ?><?php echo esc_html( sanirma_opt( 'contact_phone' ) ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $features ) : ?>
				<div class="reveal" style="transition-delay:520ms;--y:26px">
					<div class="mt-9 flex flex-wrap gap-x-6 gap-y-3 text-[12px] font-semibold text-sage">
						<?php foreach ( $features as $feature ) : ?>
							<span class="flex items-center gap-1.5">
								<?php sanirma_icon( sanirma_row( $feature, 'icon', 'check' ), 'w-4 h-4 text-moss' ); ?><?php echo esc_html( sanirma_row( $feature, 'text' ) ); ?>
							</span>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<div class="reveal" style="transition-delay:250ms;--y:40px">
			<div class="relative">
				<div class="snr-media relative overflow-hidden border border-cream/10 aspect-[4/3] snr-shadow-media">
					<?php sanirma_img( $hero_image, sanirma_opt( 'hero_title2' ), 'w-full h-full object-cover ' . ( sanirma_is_on( 'hero_kenburns' ) ? 'kenburns' : '' ), array( 'eager' => true ) ); ?>
					<div class="absolute inset-0 bg-gradient-to-t from-night-950/70 via-transparent to-transparent"></div>

					<div class="absolute bottom-4 right-4 left-4 flex items-end justify-between gap-3">
						<?php if ( sanirma_is_on( 'hero_live_box' ) ) : ?>
							<div class="rounded-xl bg-night-950/80 backdrop-blur px-4 py-3 border border-cream/10">
								<div class="text-[10px] font-bold text-sage"><?php echo esc_html( sanirma_opt( 'hero_live_label' ) ); ?></div>
								<div class="font-display text-2xl text-gold mt-0.5">
									<span class="sanirma-count" data-to="<?php echo esc_attr( (int) sanirma_opt( 'hero_live_value' ) ); ?>"><?php echo esc_html( sanirma_num( sanirma_opt( 'hero_live_value' ) ) ); ?></span>
									<span class="text-xs font-sans font-bold text-sage"><?php echo esc_html( sanirma_opt( 'hero_live_unit' ) ); ?></span>
								</div>
							</div>
						<?php endif; ?>
						<?php if ( sanirma_opt( 'hero_live_chip' ) ) : ?>
							<div class="flex items-center gap-2 rounded-full bg-solar text-night-950 px-3.5 py-1.5 text-[11px] font-black">
								<?php sanirma_icon( 'sun', 'w-4 h-4' ); ?><?php echo esc_html( sanirma_opt( 'hero_live_chip' ) ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( sanirma_is_on( 'hero_float_box' ) && sanirma_opt( 'hero_float_title' ) ) : ?>
					<div class="absolute -top-6 -start-4 md:-start-10 animate-floaty rounded-xl bg-night-800/95 backdrop-blur border border-cream/10 px-4 py-3 flex items-center gap-3 shadow-xl">
						<span class="grid place-items-center w-10 h-10 rounded-full bg-moss/15 text-moss"><?php sanirma_icon( sanirma_opt( 'hero_float_icon', 'bolt' ), 'w-5 h-5' ); ?></span>
						<div>
							<div class="text-[11px] font-black text-cream"><?php echo esc_html( sanirma_opt( 'hero_float_title' ) ); ?></div>
							<div class="text-[10px] text-sage mt-0.5"><?php echo esc_html( sanirma_opt( 'hero_float_desc' ) ); ?></div>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<?php if ( $stats ) : ?>
		<div class="relative border-t border-cream/10 bg-night-950/60">
			<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 py-7 grid grid-cols-2 md:grid-cols-4 gap-6">
				<?php foreach ( $stats as $i => $stat ) : ?>
					<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 100 ); ?>ms;--y:26px">
						<div class="text-center md:text-start md:border-s md:border-cream/10 md:ps-6">
							<div class="font-display text-3xl md:text-4xl text-gold">
								<span><?php echo esc_html( sanirma_num( sanirma_row( $stat, 'value' ) ) . sanirma_row( $stat, 'suffix' ) ); ?></span>
							</div>
							<div class="mt-1.5 text-[12px] font-semibold text-sage"><?php echo esc_html( sanirma_row( $stat, 'label' ) ); ?></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</section>
