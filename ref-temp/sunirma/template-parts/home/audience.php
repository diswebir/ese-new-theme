<?php
/**
 * Home: audience grid.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$items     = sanirma_rows( 'aud_items' );
$container = sanirma_container();
?>
<section class="bg-night-900 py-20 md:py-24">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<?php
		sanirma_section_heading(
			array(
				'eyebrow' => sanirma_opt( 'aud_eyebrow' ),
				'title1'  => sanirma_opt( 'aud_title' ),
				'desc'    => sanirma_opt( 'aud_desc' ),
				'center'  => true,
			)
		);
		?>
		<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
			<?php foreach ( $items as $i => $item ) : ?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 4 ) * 100 ); ?>ms;--y:26px">
					<div class="card-lift h-full rounded-2xl border border-cream/10 bg-night-800/40 p-5 text-center group hover:border-solar/40">
						<span class="mx-auto grid place-items-center w-12 h-12 rounded-full bg-solar/10 text-solar">
							<?php sanirma_icon( sanirma_row( $item, 'icon', 'bolt' ), 'w-6 h-6' ); ?>
						</span>
						<h3 class="mt-4 font-black text-[13.5px] text-cream"><?php echo esc_html( sanirma_row( $item, 'title' ) ); ?></h3>
						<p class="mt-1.5 text-[11.5px] leading-6 text-sage"><?php echo esc_html( sanirma_row( $item, 'desc' ) ); ?></p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
