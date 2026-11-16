<?php
/**
 * Project card.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$image    = sanirma_thumb();
$capacity = sanirma_meta( 'capacity' );
$type     = sanirma_meta( 'type' );
$location = sanirma_meta( 'location' );
$result   = sanirma_meta( 'result' );
?>
<article class="h-full"><a class="card-lift group block rounded-2xl overflow-hidden border border-cream/10 bg-night-800/50 h-full" href="<?php the_permalink(); ?>">
	<div class="relative h-52 overflow-hidden">
		<?php sanirma_img( $image, get_the_title(), 'w-full h-full object-cover transition-transform duration-[1.6s] group-hover:scale-110' ); ?>
		<div class="absolute inset-0 bg-gradient-to-t from-night-950/85 via-transparent to-transparent"></div>
		<?php if ( $capacity ) : ?>
			<span class="absolute top-4 start-4 rounded-full bg-night-950/80 backdrop-blur border border-cream/10 px-3 py-1 text-[10.5px] font-black text-gold"><?php echo esc_html( $capacity ); ?></span>
		<?php endif; ?>
	</div>
	<div class="p-5">
		<h3 class="font-bold text-[15px] leading-7 text-cream"><?php the_title(); ?></h3>
		<div class="mt-2 flex flex-wrap gap-2">
			<?php foreach ( array( $type, $location ) as $chip ) : ?>
				<?php if ( $chip ) : ?>
					<span class="inline-flex items-center gap-1.5 rounded-full border border-cream/15 bg-night-700/50 px-3 py-1 text-[11px] font-semibold text-cream/80"><?php echo esc_html( $chip ); ?></span>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $result ) : ?>
			<p class="mt-3 text-[12px] leading-6 text-sage flex items-start gap-2">
				<?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-0.5' ); ?><?php echo esc_html( $result ); ?>
			</p>
		<?php endif; ?>
	</div>
</a></article>
