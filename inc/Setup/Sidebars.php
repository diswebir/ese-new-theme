<?php
/**
 * Widget areas.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Setup;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the theme's sidebars.
 */
final class Sidebars implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'widgets_init', array( $this, 'add' ) );
	}

	/**
	 * Register sidebars.
	 */
	public function add(): void {
		register_sidebar(
			array(
				'name'          => __( 'نوار کناری مقالات', 'erfansanat' ),
				'id'            => 'sidebar-blog',
				'description'   => __( 'در کنار فهرست و مطلب وبلاگ نمایش داده می‌شود.', 'erfansanat' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);

		register_sidebar(
			array(
				'name'          => __( 'نوار کناری فروشگاه', 'erfansanat' ),
				'id'            => 'sidebar-shop',
				'description'   => __( 'زیر فیلترهای فروشگاه نمایش داده می‌شود.', 'erfansanat' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);

		register_sidebar(
			array(
				'name'          => __( 'فوتر — ستون ویدجت', 'erfansanat' ),
				'id'            => 'footer-widgets',
				'description'   => __( 'ستون چهارم فوتر؛ مناسب نشان‌ها و نمادها.', 'erfansanat' ),
				'before_widget' => '<section id="%1$s" class="widget widget--footer %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
