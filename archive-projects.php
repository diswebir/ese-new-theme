<?php
/**
 * Projects archive.
 *
 * The filtered list itself lives in `template-parts/projects/archive.php` so
 * the post type archive and the taxonomy archives share one implementation.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;

get_header();

Theme::render(
	'parts/page-header',
	array(
		'eyebrow'     => __( 'نمونه کارها', 'erfansanat-pro' ),
		'title'       => post_type_archive_title( '', false ),
		'description' => __( 'پروژه‌های اجرا شده عرفان صنعت اصفهان در صنایع مختلف؛ بر اساس نوع پروژه، شهر و محبوبیت فیلتر کنید.', 'erfansanat-pro' ),
		'crumbs'      => array(
			array(
				'label' => __( 'پروژه‌ها', 'erfansanat-pro' ),
				'url'   => get_post_type_archive_link( Schema::POST_TYPE_PROJECT ),
			),
		),
	)
);

Theme::render( 'projects/archive' );

get_footer();
