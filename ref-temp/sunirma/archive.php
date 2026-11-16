<?php
/**
 * Generic archive.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

sanirma_page_hero(
	array(
		'eyebrow' => 'آرشیو',
		'title'   => wp_strip_all_tags( get_the_archive_title() ),
		'desc'    => wp_strip_all_tags( get_the_archive_description() ),
	)
);
?>
<section class="bg-night-900 py-16 md:py-20">
	<div class="max-w-7xl mx-auto px-5 md:px-8">
		<?php if ( have_posts() ) : ?>
			<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<div class="reveal" style="--y:26px"><?php get_template_part( 'template-parts/cards/post' ); ?></div>
					<?php
				endwhile;
				?>
			</div>
			<?php sanirma_pagination(); ?>
		<?php else : ?>
			<p class="text-sage">موردی یافت نشد.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
