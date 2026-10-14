<?php
/**
 * Front page.
 *
 * Composed entirely of native sections; no page builder, no shortcodes.
 * Every block degrades gracefully when WooCommerce or content is missing.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Setup\Image_Sizes;
use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Support\Site_Info;
use ErfanSanatPro\Theme;

get_header();

$esp_summary   = array(
	'projects' => (int) wp_count_posts( Schema::POST_TYPE_PROJECT )->publish,
	'cities'   => (int) wp_count_terms( array( 'taxonomy' => Schema::TAX_CITY, 'hide_empty' => true ) ),
	'types'    => (int) wp_count_terms( array( 'taxonomy' => Schema::TAX_PROJECT_TYPE, 'hide_empty' => true ) ),
);
$esp_projects  = Project_Repository::query(
	array(
		'posts_per_page' => 8,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
$esp_featured  = array_map( 'intval', $esp_projects->posts );
$esp_types     = taxonomy_exists( Schema::TAX_PROJECT_TYPE )
	? get_terms(
		array(
			'taxonomy'   => Schema::TAX_PROJECT_TYPE,
			'hide_empty' => true,
			'number'     => 8,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	)
	: array();

if ( is_wp_error( $esp_types ) ) {
	$esp_types = array();
}

$esp_categories = array();

if ( Theme::has_woocommerce() && taxonomy_exists( Schema::TAX_PRODUCT_CAT ) ) {
	$esp_categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => 0,
			'number'     => 6,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
}

if ( is_wp_error( $esp_categories ) ) {
	$esp_categories = array();
}

$esp_hero_image = '';

if ( has_post_thumbnail() && is_front_page() ) {
	$esp_hero_image = (string) get_the_post_thumbnail(
		get_the_ID(),
		Image_Sizes::HERO,
		array(
			'class'         => 'esp-hero__image',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
		)
	);
}
?>

<?php if ( '' !== $esp_hero_image ) : ?>
	<section class="esp-hero esp-hero--media">
		<div class="esp-hero__media"><?php echo wp_kses_post( $esp_hero_image ); ?></div>
		<div class="esp-hero__overlay" aria-hidden="true"></div>
<?php else : ?>
	<section class="esp-hero">
		<div class="esp-hero__beam" aria-hidden="true"></div>
<?php endif; ?>

	<div class="esp-container esp-hero__inner">
		<p class="esp-eyebrow"><?php esc_html_e( 'مهندسی نور و روشنایی صنعتی', 'erfansanat-pro' ); ?></p>

		<h1 class="esp-hero__title">
			<?php
			if ( is_front_page() && '' !== trim( (string) get_the_content() ) ) {
				echo esc_html( get_the_title() );
			} else {
				esc_html_e( 'روشنایی حرفه‌ای برای فضاهای صنعتی، ورزشی و تجاری', 'erfansanat-pro' );
			}
			?>
		</h1>

		<p class="esp-hero__lead">
			<?php esc_html_e( 'طراحی، تولید و اجرای سیستم‌های روشنایی با تمرکز بر بهره‌وری انرژی، طول عمر و کیفیت نور — از تأمین چراغ تا تحویل پروژه.', 'erfansanat-pro' ); ?>
		</p>

		<div class="esp-hero__actions">
			<a class="esp-btn esp-btn--primary esp-btn--lg" href="<?php echo esc_url( get_post_type_archive_link( Schema::POST_TYPE_PROJECT ) ?: home_url( '/' ) ); ?>">
				<?php esc_html_e( 'مشاهده پروژه‌ها', 'erfansanat-pro' ); ?>
			</a>

			<a class="esp-btn esp-btn--outline esp-btn--lg" href="<?php echo esc_url( Site_Info::contact_url() ); ?>">
				<?php esc_html_e( 'درخواست مشاوره و استعلام قیمت', 'erfansanat-pro' ); ?>
			</a>
		</div>

		<?php if ( $esp_summary['projects'] > 0 ) : ?>
			<dl class="esp-stats">
				<div class="esp-stats__item">
					<dt class="esp-stats__label"><?php esc_html_e( 'پروژه اجرا شده', 'erfansanat-pro' ); ?></dt>
					<dd class="esp-stats__value"><?php echo esc_html( number_format_i18n( $esp_summary['projects'] ) ); ?>+</dd>
				</div>
				<div class="esp-stats__item">
					<dt class="esp-stats__label"><?php esc_html_e( 'نوع پروژه', 'erfansanat-pro' ); ?></dt>
					<dd class="esp-stats__value"><?php echo esc_html( number_format_i18n( $esp_summary['types'] ) ); ?></dd>
				</div>
				<div class="esp-stats__item">
					<dt class="esp-stats__label"><?php esc_html_e( 'شهر تحت پوشش', 'erfansanat-pro' ); ?></dt>
					<dd class="esp-stats__value"><?php echo esc_html( number_format_i18n( $esp_summary['cities'] ) ); ?></dd>
				</div>
			</dl>
		<?php endif; ?>
	</div>
</section>

<ul class="esp-usp">
	<li class="esp-usp__item">
		<span class="esp-usp__icon" aria-hidden="true">◈</span>
		<span class="esp-usp__title"><?php esc_html_e( 'تولید داخلی', 'erfansanat-pro' ); ?></span>
		<span class="esp-usp__text"><?php esc_html_e( 'ساخت ایران با تضمین تأمین قطعات', 'erfansanat-pro' ); ?></span>
	</li>
	<li class="esp-usp__item">
		<span class="esp-usp__icon" aria-hidden="true">◍</span>
		<span class="esp-usp__title"><?php esc_html_e( 'بهره‌وری انرژی', 'erfansanat-pro' ); ?></span>
		<span class="esp-usp__text"><?php esc_html_e( 'طراحی مبتنی بر محاسبات نورسنجی', 'erfansanat-pro' ); ?></span>
	</li>
	<li class="esp-usp__item">
		<span class="esp-usp__icon" aria-hidden="true">⬡</span>
		<span class="esp-usp__title"><?php esc_html_e( 'پشتیبانی پروژه‌ای', 'erfansanat-pro' ); ?></span>
		<span class="esp-usp__text"><?php esc_html_e( 'از مشاوره فنی تا نصب و راه‌اندازی', 'erfansanat-pro' ); ?></span>
	</li>
	<li class="esp-usp__item">
		<span class="esp-usp__icon" aria-hidden="true">⟡</span>
		<span class="esp-usp__title"><?php esc_html_e( 'استاندارد و گارانتی', 'erfansanat-pro' ); ?></span>
		<span class="esp-usp__text"><?php esc_html_e( 'کنترل کیفیت و آزمون‌های نور و ایمنی', 'erfansanat-pro' ); ?></span>
	</li>
</ul>

<?php if ( array() !== $esp_categories ) : ?>
	<section class="esp-section">
		<div class="esp-container">
			<header class="esp-section__head">
				<p class="esp-eyebrow"><?php esc_html_e( 'دسته‌بندی محصولات', 'erfansanat-pro' ); ?></p>
				<h2 class="esp-section__title"><?php esc_html_e( 'راه‌حل‌های روشنایی بر اساس نوع فضا', 'erfansanat-pro' ); ?></h2>
			</header>

			<ul class="esp-cat-grid">
				<?php
				foreach ( $esp_categories as $esp_term ) :
					$esp_thumb_id = (int) \ErfanSanatPro\Support\Meta::int( (int) $esp_term->term_id, 'thumbnail', 'term', 0 );
					$esp_link     = get_term_link( $esp_term );
					?>
					<li class="esp-cat-card">
						<a class="esp-cat-card__link" href="<?php echo esc_url( is_wp_error( $esp_link ) ? '#' : (string) $esp_link ); ?>">
							<?php if ( $esp_thumb_id > 0 ) : ?>
								<span class="esp-cat-card__media">
									<?php echo wp_kses_post( wp_get_attachment_image( $esp_thumb_id, Image_Sizes::PRODUCT_CARD, false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>
								</span>
							<?php endif; ?>

							<span class="esp-cat-card__body">
								<span class="esp-cat-card__title"><?php echo esc_html( $esp_term->name ); ?></span>
								<span class="esp-cat-card__count">
									<?php
									printf(
										/* translators: %s: number of products. */
										esc_html__( '%s محصول', 'erfansanat-pro' ),
										esc_html( number_format_i18n( (int) $esp_term->count ) )
									);
									?>
								</span>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php if ( array() !== $esp_featured ) : ?>
	<?php
	Theme::render(
		'projects/slider',
		array(
			'ids'     => $esp_featured,
			'eyebrow' => __( 'نمونه کارها', 'erfansanat-pro' ),
			'title'   => __( 'پروژه‌های اخیر', 'erfansanat-pro' ),
			'link'    => get_post_type_archive_link( Schema::POST_TYPE_PROJECT ),
			'style'   => 'dark',
		)
	);
	?>
<?php endif; ?>

<?php if ( array() !== $esp_types ) : ?>
	<section class="esp-section esp-section--tint">
		<div class="esp-container">
			<header class="esp-section__head">
				<p class="esp-eyebrow"><?php esc_html_e( 'کاربردها', 'erfansanat-pro' ); ?></p>
				<h2 class="esp-section__title"><?php esc_html_e( 'صنایعی که در آن‌ها اجرا کرده‌ایم', 'erfansanat-pro' ); ?></h2>
			</header>

			<ul class="esp-industry-grid">
				<?php
				foreach ( $esp_types as $esp_type ) :
					$esp_link = get_term_link( $esp_type );
					?>
					<li class="esp-industry">
						<a class="esp-industry__link" href="<?php echo esc_url( is_wp_error( $esp_link ) ? '#' : (string) $esp_link ); ?>">
							<span class="esp-industry__name"><?php echo esc_html( $esp_type->name ); ?></span>
							<span class="esp-industry__count"><?php echo esc_html( number_format_i18n( (int) $esp_type->count ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<section class="esp-section">
	<div class="esp-container">
		<div class="esp-prose esp-intro">
			<?php
			if ( is_front_page() ) {
				the_content();
			}
			?>
		</div>
	</div>
</section>

<?php Theme::render( 'parts/cta', array( 'variant' => 'band' ) ); ?>

<?php
get_footer();
