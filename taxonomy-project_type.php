<?php
/**
 * `project_type` taxonomy archive.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;
use ErfanSanatPro\Views\Counter;

get_header();

$esp_term = get_queried_object();

Theme::render(
	'parts/page-header',
	array(
		'eyebrow'     => __( 'نوع پروژه', 'erfansanat-pro' ),
		'title'       => $esp_term instanceof \WP_Term ? $esp_term->name : post_type_archive_title( '', false ),
		'description' => $esp_term instanceof \WP_Term ? term_description( $esp_term ) : '',
		'crumbs'      => array(
			array(
				'label' => __( 'پروژه‌ها', 'erfansanat-pro' ),
				'url'   => get_post_type_archive_link( Schema::POST_TYPE_PROJECT ),
			),
		),
		'meta'        => array(
			'count' => $esp_term instanceof \WP_Term ? number_format_i18n( (int) $esp_term->count ) : '',
			'views' => $esp_term instanceof \WP_Term ? Counter::formatted( (int) $esp_term->term_id, 'term' ) : '',
		),
	)
);

Theme::render( 'projects/archive' );

get_footer();
