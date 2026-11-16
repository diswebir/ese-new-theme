<?php
/**
 * Rich package card (matches the reference design).
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$cat_map = array(
	'offgrid' => 'آفگرید',
	'ongrid'  => 'آن‌گرید',
	'hybrid'  => 'هیبرید',
	'large'   => 'مقیاس بزرگ',
);

$power     = sanirma_meta( 'power' );
$cat       = sanirma_meta( 'cat' );
$price     = sanirma_meta( 'price' );
$uses      = sanirma_meta_lines( 'uses' );
$benefits  = sanirma_meta_lines( 'benefits' );
$equipment = sanirma_meta_lines( 'equipment' );
$extra     = sanirma_meta_pairs( 'extra' );
$title     = trim( str_replace( $power, '', get_the_title() ) );
?>
<article class="card-lift group relative h-full flex flex-col rounded-2xl border border-cream/10 bg-night-800/60 overflow-hidden hover:border-solar/40">
	<?php if ( sanirma_meta( 'popular' ) ) : ?>
		<span class="absolute top-4 end-4 z-10 rounded-full bg-solar text-night-950 px-3.5 py-1.5 text-[11px] font-black shadow-lg">
			<?php echo esc_html( sanirma_opt( 'lbl_popular' ) ); ?>
		</span>
	<?php endif; ?>

	<a class="relative h-52 overflow-hidden block" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
		<?php sanirma_img( sanirma_thumb(), get_the_title(), 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110' ); ?>
		<div class="absolute inset-0 bg-gradient-to-t from-night-800 via-night-800/20 to-transparent"></div>
		<?php if ( $power ) : ?>
			<span class="absolute bottom-3 start-4 font-display text-4xl text-gold drop-shadow"><?php echo esc_html( $power ); ?></span>
		<?php endif; ?>
	</a>

	<div class="p-6 flex flex-col grow">
		<div class="flex items-center justify-between gap-2">
			<h3 class="font-display snr-h3 text-cream">
				<a href="<?php the_permalink(); ?>" class="hover:text-gold transition-colors"><?php echo esc_html( $title ); ?></a>
			</h3>
			<?php if ( $cat && isset( $cat_map[ $cat ] ) ) : ?>
				<span class="inline-flex items-center rounded-full border border-solar/30 px-3 py-1 text-[11px] font-semibold text-gold shrink-0"><?php echo esc_html( $cat_map[ $cat ] ); ?></span>
			<?php endif; ?>
		</div>

		<?php if ( sanirma_meta( 'tagline' ) ) : ?>
			<p class="mt-1.5 text-[13px] font-bold text-sage leading-7"><?php echo esc_html( sanirma_meta( 'tagline' ) ); ?></p>
		<?php endif; ?>

		<?php if ( $uses ) : ?>
			<h4 class="mt-5 text-[11px] font-black tracking-widest text-solar"><?php echo esc_html( sanirma_opt( 'sp_uses' ) ); ?></h4>
			<ul class="mt-2.5 flex flex-wrap gap-1.5">
				<?php foreach ( $uses as $use ) : ?>
					<li class="rounded-full bg-night-700/70 px-3 py-1 text-[11px] font-semibold text-cream/85"><?php echo esc_html( $use ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $benefits ) : ?>
			<h4 class="mt-5 text-[11px] font-black tracking-widest text-solar"><?php echo esc_html( sanirma_opt( 'sp_benefits' ) ); ?></h4>
			<ul class="mt-2.5 space-y-1.5">
				<?php foreach ( $benefits as $benefit ) : ?>
					<li class="flex items-start gap-2 text-[12.5px] leading-6 text-cream/85">
						<?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-0.5' ); ?><?php echo esc_html( $benefit ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $equipment ) : ?>
			<h4 class="mt-5 text-[11px] font-black tracking-widest text-solar"><?php echo esc_html( sanirma_opt( 'sp_equipment' ) ); ?></h4>
			<ul class="mt-2.5 flex flex-wrap gap-1.5">
				<?php foreach ( $equipment as $item ) : ?>
					<li class="rounded-full border border-cream/15 px-3 py-1 text-[11px] font-semibold text-sage"><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $extra ) : ?>
			<div class="mt-5 rounded-xl bg-night-950/60 border border-cream/10 divide-y divide-cream/5">
				<?php foreach ( $extra as $row ) : ?>
					<div class="flex items-center justify-between gap-3 px-4 py-2.5 text-[12px]">
						<span class="text-sage"><?php echo esc_html( $row['label'] ); ?></span>
						<span class="font-bold text-cream text-left"><?php echo esc_html( $row['value'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="mt-auto pt-5 border-t border-cream/10 flex items-center justify-between gap-3">
			<div>
				<div class="text-[10px] text-sage"><?php echo esc_html( sanirma_opt( 'lbl_price' ) ); ?></div>
				<div class="text-[13px] font-black text-gold"><?php echo esc_html( $price ? $price : sanirma_opt( 'lbl_quote' ) ); ?></div>
			</div>
			<div class="flex gap-2">
				<a class="sanirma-btn inline-flex items-center gap-1.5 rounded-full bg-solar text-night-950 px-4 py-2.5 text-[12px] font-black hover:bg-gold transition-colors" href="<?php echo esc_url( sanirma_url( '/contact' ) ); ?>">
					<?php echo esc_html( sanirma_opt( 'sp_btn1' ) ); ?>
				</a>
				<a class="grid place-items-center w-10 h-10 rounded-full border border-cream/20 text-cream/70 hover:border-solar hover:text-gold transition-colors" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sanirma_opt( 'lbl_view_pkg' ) ); ?>">
					<?php sanirma_icon( 'arrow', 'w-4 h-4' ); ?>
				</a>
			</div>
		</div>
	</div>
</article>
