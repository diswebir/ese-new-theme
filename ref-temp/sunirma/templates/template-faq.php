<?php
/**
 * Template Name: پرسش‌های متداول
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'faq_eyebrow' ),
		'title'   => get_the_title(),
		'desc'    => 'پاسخ کارشناسان سانیرما به پرتکرارترین سوالات درباره احداث نیروگاه خورشیدی.',
		'image'   => has_post_thumbnail() ? sanirma_thumb() : '',
	)
);

$faq = sanirma_query( 'sanirma_faq', 50 );
?>
<section class="bg-cream text-ink py-20">
	<div class="max-w-4xl mx-auto px-5 md:px-8">
		<?php if ( $faq->have_posts() ) : ?>
			<h2 class="sr-only">فهرست پرسش‌های متداول</h2>
			<?php get_template_part( 'template-parts/parts/accordion', null, array( 'query' => $faq ) ); ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<p class="text-center text-ink-2">هنوز پرسشی ثبت نشده است.</p>
		<?php endif; ?>

		<?php
		while ( have_posts() ) :
			the_post();
			if ( trim( wp_strip_all_tags( get_the_content() ) ) ) :
				?>
				<div class="mt-12 sanirma-prose"><?php the_content(); ?></div>
				<?php
			endif;
		endwhile;
		?>
	</div>
</section>

<?php
get_template_part( 'template-parts/home/cta' );
get_footer();
