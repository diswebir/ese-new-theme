<?php
/**
 * Home: testimonials.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$items = sanirma_rows( 'tst_items' );
if ( ! $items ) {
	return;
}
$container = sanirma_container();
?>
<section class="bg-night-950 py-20 md:py-28 border-t border-cream/5">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<?php
		sanirma_section_heading(
			array(
				'eyebrow' => sanirma_opt( 'tst_eyebrow' ),
				'title1'  => sanirma_opt( 'tst_title1' ),
				'title2'  => sanirma_opt( 'tst_title2' ),
				'center'  => true,
			)
		);
		?>
		<div class="grid md:grid-cols-3 gap-6">
			<?php foreach ( $items as $i => $item ) : ?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 120 ); ?>ms;--y:26px">
					<figure class="card-lift h-full rounded-2xl border border-cream/10 bg-night-800/50 p-6 flex flex-col gap-4">
						<?php sanirma_stars( sanirma_row( $item, 'rating', 5 ) ); ?>
						<blockquote class="text-[13px] leading-8 text-sage flex-1">«<?php echo esc_html( sanirma_row( $item, 'text' ) ); ?>»</blockquote>
						<figcaption class="flex items-center gap-3 pt-4 border-t border-cream/10">
							<?php $avatar = sanirma_image_url( sanirma_row( $item, 'avatar' ) ); ?>
							<?php if ( $avatar ) : ?>
								<img src="<?php echo esc_url( $avatar ); ?>" alt="<?php echo esc_attr( sanirma_row( $item, 'name' ) ); ?>" class="w-11 h-11 rounded-full object-cover" loading="lazy" />
							<?php else : ?>
								<span class="grid place-items-center w-11 h-11 rounded-full bg-solar/10 text-solar"><?php sanirma_icon( 'users', 'w-5 h-5' ); ?></span>
							<?php endif; ?>
							<span>
								<span class="block text-[13px] font-black text-cream"><?php echo esc_html( sanirma_row( $item, 'name' ) ); ?></span>
								<span class="block text-[11px] text-sage mt-0.5"><?php echo esc_html( sanirma_row( $item, 'role' ) ); ?></span>
							</span>
						</figcaption>
					</figure>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
