<?php
/**
 * Empty state.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$sanirma_text = isset( $args['text'] ) ? $args['text'] : sanirma_opt( 'lbl_empty' );
$sanirma_link = isset( $args['link'] ) ? $args['link'] : '/contact';
$sanirma_btn  = isset( $args['btn'] ) ? $args['btn'] : 'تماس با کارشناسان';
?>
<div class="rounded-2xl border border-dashed border-cream/15 bg-night-800/30 p-12 text-center">
	<span class="mx-auto grid place-items-center w-16 h-16 rounded-full bg-solar/10 text-solar mb-5"><?php sanirma_icon( 'box', 'w-8 h-8' ); ?></span>
	<p class="text-sage text-sm leading-8"><?php echo esc_html( $sanirma_text ); ?></p>
	<div class="mt-6 flex justify-center">
		<?php sanirma_button( $sanirma_btn, $sanirma_link, 'ghost' ); ?>
	</div>
</div>
