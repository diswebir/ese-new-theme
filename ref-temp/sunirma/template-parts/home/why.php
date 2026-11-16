<?php
/**
 * Home: why choose us.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$items     = sanirma_rows( 'why_items' );
$container = sanirma_container();
?>
<section class="relative bg-cream text-ink py-20 md:py-28 overflow-hidden">
	<div class="absolute -top-32 -end-32 w-96 h-96 rounded-full bg-solar/10 blur-3xl"></div>
	<div class="relative <?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-[0.9fr_1.1fr] gap-12 items-start">
		<div class="lg:sticky lg:top-32">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'why_eyebrow' ),
					'title1'  => sanirma_opt( 'why_title1' ),
					'title2'  => sanirma_opt( 'why_title2' ),
					'desc'    => sanirma_opt( 'why_desc' ),
					'light'   => true,
				)
			);
			?>
			<div class="reveal" style="transition-delay:200ms;--y:26px">
				<div class="grid grid-cols-2 gap-4">
					<div class="rounded-2xl bg-night-900 text-cream p-5">
						<div class="font-display text-3xl text-gold"><span class="sanirma-count" data-to="<?php echo esc_attr( (int) sanirma_opt( 'why_stat1' ) ); ?>"><?php echo esc_html( sanirma_num( sanirma_opt( 'why_stat1' ) ) ); ?>+</span></div>
						<div class="mt-1 text-[11px] font-semibold text-sage"><?php echo esc_html( sanirma_opt( 'why_stat1_l' ) ); ?></div>
					</div>
					<div class="rounded-2xl bg-night-900 text-cream p-5">
						<div class="font-display text-3xl text-gold"><span class="sanirma-count" data-to="<?php echo esc_attr( (int) sanirma_opt( 'why_stat2' ) ); ?>"><?php echo esc_html( sanirma_num( sanirma_opt( 'why_stat2' ) ) ); ?>+</span></div>
						<div class="mt-1 text-[11px] font-semibold text-sage"><?php echo esc_html( sanirma_opt( 'why_stat2_l' ) ); ?></div>
					</div>
				</div>
			</div>
			<div class="reveal" style="transition-delay:300ms;--y:26px">
				<a class="group inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 text-sm font-bold transition-all duration-300 select-none bg-ink text-cream hover:bg-night-700 hover:-translate-y-0.5 mt-6" href="<?php echo esc_url( sanirma_url( sanirma_opt( 'why_btn_url' ) ) ); ?>">
					<?php echo esc_html( sanirma_opt( 'why_btn' ) ); ?><?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1' ); ?>
				</a>
			</div>
		</div>

		<div class="grid sm:grid-cols-2 gap-4">
			<?php foreach ( $items as $i => $item ) : ?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 2 ) * 110 ); ?>ms;--y:26px">
					<div class="card-lift h-full rounded-2xl bg-night-900/5 border border-ink/10 p-5 hover:bg-night-900 hover:text-cream hover:border-transparent transition-colors duration-500 group">
						<span class="grid place-items-center w-11 h-11 rounded-xl bg-solar/15 text-solar-deep group-hover:bg-solar group-hover:text-night-950 transition-colors duration-500">
							<?php sanirma_icon( sanirma_row( $item, 'icon', 'bolt' ), 'w-6 h-6' ); ?>
						</span>
						<h3 class="mt-4 font-black text-[15px]"><?php echo esc_html( sanirma_row( $item, 'title' ) ); ?></h3>
						<p class="mt-1.5 text-[12.5px] leading-6 text-ink-2 group-hover:text-sage transition-colors duration-500"><?php echo esc_html( sanirma_row( $item, 'desc' ) ); ?></p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
