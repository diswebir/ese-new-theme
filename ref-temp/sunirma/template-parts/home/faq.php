<?php
/**
 * Home: FAQ accordion.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$faq = sanirma_query( 'sanirma_faq', (int) sanirma_opt( 'faq_count', 6 ) );
if ( ! $faq->have_posts() ) {
	return;
}
?>
<section class="bg-cream text-ink py-20 md:py-28">
	<div class="max-w-4xl mx-auto px-5 md:px-8">
		<?php
		sanirma_section_heading(
			array(
				'eyebrow' => sanirma_opt( 'faq_eyebrow' ),
				'title1'  => sanirma_opt( 'faq_title1' ),
				'title2'  => sanirma_opt( 'faq_title2' ),
				'light'   => true,
				'center'  => true,
			)
		);
		get_template_part( 'template-parts/parts/accordion', null, array( 'query' => $faq ) );
		wp_reset_postdata();
		?>
	</div>
</section>
