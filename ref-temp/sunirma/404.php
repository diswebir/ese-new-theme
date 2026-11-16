<?php
/**
 * 404 page.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="relative bg-night-900 py-24 md:py-32 text-center overflow-hidden">
	<?php sanirma_icon( 'sunburst', 'absolute -top-40 start-1/2 -translate-x-1/2 w-[560px] h-[560px] text-solar/20 pointer-events-none' ); ?>
	<div class="relative max-w-2xl mx-auto px-5">
		<h1 class="font-display text-7xl md:text-8xl text-gold"><?php echo esc_html( sanirma_num( 404 ) ); ?></h1>
		<h2 class="font-display text-2xl md:text-3xl text-cream mt-4"><?php echo esc_html( sanirma_opt( 'e404_title' ) ); ?></h2>
		<p class="mt-4 text-sage text-sm leading-8"><?php echo esc_html( sanirma_opt( 'e404_desc' ) ); ?></p>

		<div class="mt-8 max-w-md mx-auto"><?php get_search_form(); ?></div>

		<div class="mt-8 flex flex-wrap items-center justify-center gap-4">
			<?php sanirma_button( sanirma_opt( 'e404_btn' ), '/', 'primary' ); ?>
			<?php sanirma_button( 'تماس با ما', '/contact', 'ghost' ); ?>
		</div>
	</div>
</section>
<?php
get_footer();
