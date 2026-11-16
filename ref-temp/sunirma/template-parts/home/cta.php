<?php
/**
 * Home: closing call to action.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$image     = sanirma_image_url( sanirma_opt( 'cta_image' ) );
$container = sanirma_container();
?>
<section class="relative overflow-hidden bg-night-950">
	<?php if ( $image ) : ?>
		<img src="<?php echo esc_url( $image ); ?>" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async" />
	<?php endif; ?>
	<div class="absolute inset-0 bg-night-950" style="opacity:var(--snr-cta-overlay,.8)"></div>
	<?php sanirma_icon( 'sunburst', 'absolute -top-32 -end-32 w-[380px] h-[380px] text-solar/30 pointer-events-none' ); ?>
	<div class="relative <?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 py-20 md:py-28 text-center">
		<h2 class="font-display lines snr-h2 text-cream">
			<?php if ( sanirma_opt( 'cta_title1' ) ) : ?>
				<span class="mask-line"><span style="transition-delay:0ms"><?php echo esc_html( sanirma_opt( 'cta_title1' ) ); ?></span></span>
			<?php endif; ?>
			<?php if ( sanirma_opt( 'cta_title2' ) ) : ?>
				<span class="mask-line"><span style="transition-delay:140ms"><?php echo esc_html( sanirma_opt( 'cta_title2' ) ); ?></span></span>
			<?php endif; ?>
		</h2>
		<?php if ( sanirma_opt( 'cta_desc' ) ) : ?>
			<div class="reveal" style="transition-delay:150ms;--y:26px">
				<p class="mt-6 text-sage max-w-xl mx-auto text-sm md:text-base leading-8"><?php echo esc_html( sanirma_opt( 'cta_desc' ) ); ?></p>
			</div>
		<?php endif; ?>
		<div class="reveal" style="transition-delay:250ms;--y:26px">
			<div class="mt-9 flex flex-wrap items-center justify-center gap-4">
				<?php sanirma_button( sanirma_opt( 'cta_btn' ), sanirma_opt( 'cta_url' ), 'primary' ); ?>
				<?php if ( sanirma_opt( 'contact_phone' ) ) : ?>
					<a class="sanirma-btn group inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 text-sm font-bold transition-all duration-300 border border-cream/25 text-cream hover:border-solar hover:text-gold hover:-translate-y-0.5" href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>">
						<?php sanirma_icon( 'phone', 'w-4 h-4' ); ?><?php echo esc_html( sanirma_opt( 'contact_phone' ) ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
