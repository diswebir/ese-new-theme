<?php
/**
 * Template Name: صفحه اصلی سانیرما
 * Template Post Type: page
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/home/hero' );

$sanirma_order = sanirma_split( sanirma_opt( 'sec_order', 'marquee,clusters,packages,smart,process,why,audience,projects,testimonials,blog,faq,cta' ) );
$sanirma_known = array( 'marquee', 'clusters', 'packages', 'smart', 'process', 'why', 'audience', 'projects', 'testimonials', 'blog', 'faq', 'cta' );

// Stored orders may predate the smart section; preserve all existing section choices.
if ( ! in_array( 'smart', $sanirma_order, true ) ) {
	$sanirma_position = array_search( 'packages', $sanirma_order, true );
	array_splice( $sanirma_order, false === $sanirma_position ? 0 : $sanirma_position + 1, 0, array( 'smart' ) );
}

foreach ( $sanirma_order as $sanirma_section ) {
	if ( ! in_array( $sanirma_section, $sanirma_known, true ) ) {
		continue;
	}
	if ( ! sanirma_is_on( 'sec_' . $sanirma_section ) ) {
		continue;
	}
	get_template_part( 'template-parts/home/' . $sanirma_section );
}

get_footer();
