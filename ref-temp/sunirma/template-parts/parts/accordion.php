<?php
/**
 * Reusable FAQ accordion.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$sanirma_faq_query = isset( $args['query'] ) ? $args['query'] : null;
$sanirma_dark      = ! empty( $args['dark'] );
$sanirma_box       = $sanirma_dark ? 'border-cream/10 bg-night-800/50 hover:border-solar/40' : 'border-ink/10 bg-night-900/5';
$sanirma_qcolor    = $sanirma_dark ? 'text-cream' : 'text-ink';
$sanirma_acolor    = $sanirma_dark ? 'text-sage' : 'text-ink-2';
$sanirma_icolor    = $sanirma_dark ? 'bg-solar/15 text-solar' : 'bg-solar/15 text-solar-deep';
if ( ! $sanirma_faq_query || ! $sanirma_faq_query->have_posts() ) {
	return;
}
?>
<div class="space-y-3">
	<?php
	while ( $sanirma_faq_query->have_posts() ) :
		$sanirma_faq_query->the_post();
		$sanirma_answer = trim( wp_strip_all_tags( get_the_content() ) );
		?>
		<div class="sanirma-acc rounded-2xl border <?php echo esc_attr( $sanirma_box ); ?> overflow-hidden transition-colors">
			<h3 class="m-0">
				<button type="button" class="sanirma-acc__btn w-full flex items-center justify-between gap-4 px-5 py-4 text-start" aria-expanded="false">
					<span class="font-bold text-[14px] <?php echo esc_attr( $sanirma_qcolor ); ?>"><?php the_title(); ?></span>
					<span class="sanirma-acc__icon grid place-items-center w-8 h-8 rounded-full <?php echo esc_attr( $sanirma_icolor ); ?> shrink-0 transition-transform duration-300"><?php sanirma_icon( 'plus', 'w-4 h-4' ); ?></span>
				</button>
			</h3>
			<div class="sanirma-acc__body max-h-0 overflow-hidden transition-[max-height] duration-500">
				<div class="px-5 pb-5 text-[13px] leading-8 <?php echo esc_attr( $sanirma_acolor ); ?>"><?php echo esc_html( $sanirma_answer ); ?></div>
			</div>
		</div>
		<?php
	endwhile;
	?>
</div>
