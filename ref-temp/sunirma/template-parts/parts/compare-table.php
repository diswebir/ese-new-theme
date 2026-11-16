<?php
/**
 * Comparison table part.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$sanirma_title = isset( $args['title'] ) ? $args['title'] : '';
$sanirma_cols  = isset( $args['cols'] ) ? (array) $args['cols'] : array();
$sanirma_rows  = isset( $args['rows'] ) ? (array) $args['rows'] : array();

if ( ! $sanirma_rows || ! $sanirma_cols ) {
	return;
}
?>
<div class="reveal mt-10 rounded-2xl border border-cream/10 overflow-hidden" style="--y:26px">
	<?php if ( $sanirma_title ) : ?>
		<div class="bg-night-800/80 px-5 py-4 flex items-center gap-3">
			<span class="w-1.5 h-6 rounded-full bg-solar"></span>
			<h3 class="font-display text-xl md:text-2xl text-cream"><?php echo esc_html( $sanirma_title ); ?></h3>
		</div>
	<?php endif; ?>
	<div class="overflow-x-auto">
		<table class="sanirma-table w-full min-w-[720px] text-[13px]">
			<thead>
				<tr>
					<th class="text-start px-5 py-3.5 bg-night-800/40 text-cream/60 font-bold">مشخصات</th>
					<?php foreach ( $sanirma_cols as $col ) : ?>
						<th class="text-start px-5 py-3.5 bg-night-800/60 text-gold font-black"><?php echo esc_html( $col ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sanirma_rows as $row ) : ?>
					<tr class="border-t border-cream/5">
						<td class="px-5 py-3.5 font-black text-cream/90 whitespace-nowrap"><?php echo esc_html( sanirma_row( $row, 'label' ) ); ?></td>
						<?php for ( $i = 1; $i <= max( 1, count( $sanirma_cols ) ); $i++ ) : ?>
							<td class="px-5 py-3.5 text-sage leading-6"><?php echo esc_html( sanirma_row( $row, 'c' . $i, '—' ) ); ?></td>
						<?php endfor; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
