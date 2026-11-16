<?php
/**
 * Package card.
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

$image   = sanirma_thumb();
$power   = sanirma_meta( 'power' );
$cat     = sanirma_meta( 'cat' );
$popular = sanirma_meta( 'popular' );
$price   = sanirma_meta( 'price' );
$uses    = array_slice( sanirma_meta_lines( 'uses' ), 0, 4 );
$tagline = sanirma_meta( 'tagline' ) ? sanirma_meta( 'tagline' ) : get_the_excerpt();
$title   = str_replace( ' ' . $power, '', get_the_title() );
?>
<article class="h-full"><a class="card-lift group block rounded-2xl border border-cream/10 bg-night-800/60 overflow-hidden h-full" href="<?php the_permalink(); ?>">
	<div class="relative h-56 overflow-hidden">
		<?php sanirma_img( $image, get_the_title(), 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110' ); ?>
		<div class="absolute inset-0 bg-gradient-to-t from-night-800 via-transparent to-transparent"></div>
		<?php if ( $popular ) : ?>
			<span class="absolute top-4 end-4 rounded-full bg-solar text-night-950 px-3.5 py-1.5 text-[11px] font-black"><?php echo esc_html( sanirma_opt( 'lbl_popular' ) ); ?></span>
		<?php endif; ?>
		<?php if ( $power ) : ?>
			<span class="absolute bottom-4 start-4 font-display text-4xl text-gold drop-shadow"><?php echo esc_html( $power ); ?></span>
		<?php endif; ?>
	</div>
	<div class="p-6">
		<div class="flex items-center justify-between gap-3">
			<h3 class="font-display snr-h3 text-cream"><?php echo esc_html( $title ); ?></h3>
			<?php if ( $cat && isset( $cat_map[ $cat ] ) ) : ?>
				<span class="inline-flex items-center gap-1.5 rounded-full border border-solar/30 bg-night-700/50 px-3 py-1 text-[11px] font-semibold text-gold"><?php echo esc_html( $cat_map[ $cat ] ); ?></span>
			<?php endif; ?>
		</div>
		<p class="mt-2 text-[13px] leading-7 text-sage"><?php echo esc_html( $tagline ); ?></p>
		<?php if ( $uses ) : ?>
			<ul class="mt-4 grid grid-cols-2 gap-2 text-[12px] text-cream/80">
				<?php foreach ( $uses as $use ) : ?>
					<li class="flex items-center gap-1.5"><?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0' ); ?><?php echo esc_html( $use ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<div class="mt-5 pt-5 border-t border-cream/10 flex items-center justify-between">
			<span class="text-[12px] text-sage"><?php echo esc_html( sanirma_opt( 'lbl_price' ) ); ?> <b class="text-gold"><?php echo esc_html( $price ? $price : sanirma_opt( 'lbl_quote' ) ); ?></b></span>
			<span class="inline-flex items-center gap-1.5 text-[13px] font-black text-gold">
				<?php echo esc_html( sanirma_opt( 'lbl_view_pkg' ) ); ?><?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1.5' ); ?>
			</span>
		</div>
	</div>
</a></article>
