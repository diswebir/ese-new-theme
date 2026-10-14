<?php
/**
 * 404 template.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Support\Site_Info;
use ErfanSanatPro\Theme;
use ErfanSanatPro\Views\Counter;

get_header();

Theme::render(
	'parts/page-header',
	array(
		'eyebrow'     => __( 'خطای ۴۰۴', 'erfansanat-pro' ),
		'title'       => __( 'صفحه‌ای که دنبال آن بودید پیدا نشد', 'erfansanat-pro' ),
		'description' => __( 'ممکن است نشانی تغییر کرده باشد یا محتوا حذف شده باشد. از راه‌های زیر ادامه دهید.', 'erfansanat-pro' ),
		'crumbs'      => array(),
	)
);

$esp_popular = Counter::top_viewed( 8, Schema::POST_TYPE_PROJECT );
?>

<div class="esp-container esp-404">
	<div class="esp-404__search">
		<?php get_search_form(); ?>
	</div>

	<div class="esp-404__actions">
		<a class="esp-btn esp-btn--primary" href="<?php echo esc_url( get_post_type_archive_link( Schema::POST_TYPE_PROJECT ) ?: home_url( '/' ) ); ?>">
			<?php esc_html_e( 'آرشیو پروژه‌ها', 'erfansanat-pro' ); ?>
		</a>

		<a class="esp-btn esp-btn--outline" href="<?php echo esc_url( Site_Info::contact_url() ); ?>">
			<?php esc_html_e( 'تماس با ما', 'erfansanat-pro' ); ?>
		</a>
	</div>
</div>

<?php
if ( array() !== $esp_popular ) {
	Theme::render(
		'projects/slider',
		array(
			'ids'     => $esp_popular,
			'eyebrow' => __( 'پیشنهاد ما', 'erfansanat-pro' ),
			'title'   => __( 'پربازدیدترین پروژه‌ها', 'erfansanat-pro' ),
			'style'   => 'tint',
		)
	);
}

get_footer();
