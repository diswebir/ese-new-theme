<?php
/**
 * Article card.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$image = sanirma_thumb();
$tag   = sanirma_meta( 'tag_label' );
if ( ! $tag ) {
	$cats = get_the_category();
	$tag  = $cats ? $cats[0]->name : '';
}
$read = sanirma_meta( 'read' );
?>
<article <?php post_class( 'h-full' ); ?>><a class="card-lift group block h-full rounded-2xl overflow-hidden bg-night-900 border border-ink/10" href="<?php the_permalink(); ?>">
	<div class="relative h-44 overflow-hidden">
		<?php sanirma_img( $image, get_the_title(), 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110' ); ?>
		<?php if ( $tag ) : ?>
			<span class="absolute top-3 start-3 rounded-full bg-solar text-night-950 px-3 py-1 text-[10.5px] font-black"><?php echo esc_html( $tag ); ?></span>
		<?php endif; ?>
	</div>
	<div class="p-5">
		<h3 class="font-bold text-[14.5px] leading-7 text-cream"><?php the_title(); ?></h3>
		<p class="mt-2 text-[12px] leading-6 text-sage line-clamp-2"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
		<div class="mt-4 pt-4 border-t border-cream/10 flex items-center justify-between text-[11px] text-sage">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( sanirma_num( get_the_date( 'j F Y' ) ) ); ?></time>
			<span class="text-gold font-black inline-flex items-center gap-1">
				<?php echo esc_html( $read ? $read . ' ' . sanirma_opt( 'lbl_minutes' ) : sanirma_opt( 'lbl_read' ) ); ?><?php sanirma_icon( 'arrow', 'w-3.5 h-3.5 transition-transform duration-300 group-hover:-translate-x-1' ); ?>
			</span>
		</div>
	</div>
</a></article>
