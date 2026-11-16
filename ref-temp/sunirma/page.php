<?php
/**
 * Default page template.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	sanirma_page_hero(
		array(
			'title' => get_the_title(),
			'image' => sanirma_thumb(),
		)
	);
	?>
	<section class="bg-night-900 py-16 md:py-20">
		<div class="max-w-4xl mx-auto px-5 md:px-8">
			<div class="sanirma-prose text-sage leading-8"><?php the_content(); ?></div>
			<?php
			wp_link_pages(
				array(
					'before' => '<div class="mt-8 text-sage">صفحات: ',
					'after'  => '</div>',
				)
			);
			?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
