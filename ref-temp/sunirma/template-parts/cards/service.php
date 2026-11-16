<?php
/**
 * Service / process card.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$index = isset( $args['index'] ) ? (int) $args['index'] : 0;
$icon  = sanirma_meta( 'icon' );
?>
<a class="card-lift group h-full block rounded-2xl border border-cream/10 bg-night-800/50 p-6 hover:border-solar/40" href="<?php the_permalink(); ?>">
	<div class="flex items-center justify-between">
		<span class="grid place-items-center w-12 h-12 rounded-xl bg-solar/10 text-solar transition-colors duration-300 group-hover:bg-solar group-hover:text-night-950">
			<?php sanirma_icon( $icon ? $icon : 'compass', 'w-6 h-6' ); ?>
		</span>
		<span class="font-display text-4xl text-cream/10 group-hover:text-solar/25 transition-colors duration-300">
			<?php echo esc_html( sanirma_num( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ) ); ?>
		</span>
	</div>
	<h3 class="mt-5 font-bold text-lg text-cream"><?php the_title(); ?></h3>
	<p class="mt-2.5 text-[13px] leading-7 text-sage"><?php echo esc_html( get_the_excerpt() ); ?></p>
</a>
