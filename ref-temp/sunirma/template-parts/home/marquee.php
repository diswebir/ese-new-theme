<?php
/**
 * Home: marquee strip.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$items = sanirma_rows( 'marquee_items' );
if ( ! $items ) {
	return;
}
$icon = sanirma_opt( 'marquee_icon', 'sun-alt' );
?>
<div class="bg-night-950 border-b border-cream/5 text-sage overflow-x-clip">
		<div class="overflow-hidden" dir="ltr" aria-hidden="true">
		<div class="marquee-track flex w-max items-center gap-6 py-4">
			<?php for ( $copy = 0; $copy < 2; $copy++ ) : ?>
				<div class="flex items-center gap-6">
					<?php foreach ( $items as $item ) : ?>
						<span class="flex items-center gap-6 whitespace-nowrap" dir="rtl">
							<span class="text-sm md:text-base tracking-wide"><?php echo esc_html( sanirma_row( $item, 'text' ) ); ?></span>
							<?php sanirma_icon( $icon, 'w-3.5 h-3.5 text-solar shrink-0' ); ?>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endfor; ?>
		</div>
	</div>
</div>
