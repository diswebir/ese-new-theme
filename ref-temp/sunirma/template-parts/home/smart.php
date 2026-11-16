<?php
/**
 * Home: smart systems / remote monitoring section.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$features  = sanirma_rows( 'smart_features' );
$stats     = sanirma_is_on( 'smart_stats_enable' ) ? sanirma_rows( 'smart_stats' ) : array();
$image     = sanirma_image_url( sanirma_opt( 'smart_image' ) );
$container = sanirma_container();

if ( ! $features && ! $image && ! sanirma_opt( 'smart_title1' ) ) {
	return;
}
?>
<section id="smart" class="sanirma-smart relative bg-cream text-ink py-20 md:py-28 overflow-hidden">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<div class="grid lg:grid-cols-2 gap-10 lg:gap-14 items-center">
			<div>
				<?php
				sanirma_section_heading(
					array(
						'eyebrow' => sanirma_opt( 'smart_eyebrow' ),
						'title1'  => sanirma_opt( 'smart_title1' ),
						'title2'  => sanirma_opt( 'smart_title2' ),
						'desc'    => sanirma_opt( 'smart_desc' ),
						'light'   => true,
					)
				);
				?>
				<?php if ( $features ) : ?>
					<div class="grid sm:grid-cols-2 gap-4 -mt-2">
						<?php foreach ( $features as $i => $feature ) : ?>
							<div class="reveal rounded-2xl border border-ink/10 snr-smart-card p-5" style="transition-delay:<?php echo (int) ( $i * 110 ); ?>ms;--y:26px">
								<span class="grid place-items-center w-10 h-10 rounded-full snr-smart-point mb-3">
									<?php sanirma_icon( sanirma_row( $feature, 'icon', 'gauge' ), 'w-5 h-5' ); ?>
								</span>
								<h3 class="font-bold text-[14px] text-ink"><?php echo esc_html( sanirma_row( $feature, 'title' ) ); ?></h3>
								<p class="mt-2 text-[12px] leading-7 text-ink-2"><?php echo esc_html( sanirma_row( $feature, 'desc' ) ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="reveal relative" style="transition-delay:160ms;--y:26px">
				<div class="relative rounded-2xl overflow-hidden border border-ink/10 shadow-lg aspect-[4/3]">
					<?php sanirma_img( $image, sanirma_opt( 'smart_image_alt' ), 'w-full h-full object-cover' ); ?>
					<div class="absolute inset-0 bg-gradient-to-t from-night-950/85 via-night-950/20 to-transparent"></div>

					<?php if ( sanirma_is_on( 'smart_badge_enable' ) && sanirma_opt( 'smart_badge_text' ) ) : ?>
					<span class="absolute top-4 start-4 inline-flex items-center gap-2 rounded-full bg-night-950/70 backdrop-blur px-3.5 py-1.5 text-[11px] font-black text-cream border border-cream/15">
						<span class="w-1.5 h-1.5 rounded-full bg-solar animate-pulse-dot"></span><?php echo esc_html( sanirma_opt( 'smart_badge_text' ) ); ?>
					</span>
					<?php endif; ?>

					<div class="absolute bottom-4 start-4 end-4 flex items-end justify-between gap-4">
						<?php if ( sanirma_is_on( 'smart_overlay_enable' ) ) : ?>
						<div class="rounded-xl snr-smart-overlay backdrop-blur border border-cream/10 px-4 py-3 text-cream">
							<span class="block text-[10px] font-bold text-sage tracking-wide"><?php echo esc_html( sanirma_opt( 'smart_live_label' ) ); ?></span>
							<span class="font-display text-2xl text-gold leading-snug"><?php echo esc_html( sanirma_opt( 'smart_live_value' ) ); ?></span>
						</div>
						<?php endif; ?>
						<?php if ( $stats && sanirma_is_on( 'smart_image_stats_enable' ) ) : ?>
							<div class="hidden sm:flex flex-col gap-2">
								<?php foreach ( array_slice( $stats, 0, 2 ) as $stat ) : ?>
									<span class="inline-flex items-center gap-2 rounded-full snr-smart-overlay backdrop-blur border border-cream/10 px-3.5 py-1.5 text-[11px] font-bold text-cream">
										<?php sanirma_icon( sanirma_opt( 'smart_stats_icon' ), 'w-3.5 h-3.5 text-solar' ); ?><?php echo esc_html( sanirma_row( $stat, 'label' ) ); ?>
									</span>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<?php if ( $stats ) : ?>
			<div class="mt-12 grid snr-smart-stats gap-4 border-t border-ink/10 pt-8">
				<?php foreach ( $stats as $i => $stat ) : ?>
					<div class="reveal text-center" style="transition-delay:<?php echo (int) ( $i * 100 ); ?>ms;--y:20px">
						<div class="font-display text-3xl md:text-4xl text-solar-deep"><?php echo esc_html( sanirma_row( $stat, 'value' ) ); ?></div>
						<div class="mt-1 text-[12px] font-bold text-ink-2"><?php echo esc_html( sanirma_row( $stat, 'label' ) ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( sanirma_opt( 'smart_btn' ) ) : ?>
			<div class="mt-10 text-center reveal" style="transition-delay:120ms;--y:20px">
				<a class="snr-smart-button inline-flex items-center gap-2 rounded-full px-7 py-3.5 text-[13px] font-black transition-colors" href="<?php echo esc_url( sanirma_url( sanirma_opt( 'smart_link', '/smart' ) ) ); ?>">
					<?php echo esc_html( sanirma_opt( 'smart_btn' ) ); ?><?php sanirma_icon( sanirma_opt( 'smart_btn_icon' ), 'w-4 h-4' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</section>
