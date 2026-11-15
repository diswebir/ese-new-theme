<?php
/**
 * Homepage hero.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$hero_image = (string) get_theme_mod( 'erfan_hero_image', '' );

if ( '' === $hero_image && erfan_is_woocommerce() ) {
	$featured = get_posts(
		array(
			'post_type'      => 'product',
			'posts_per_page' => 1,
			'post_status'    => 'publish',
			'meta_key'       => 'number-viewc', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
		)
	);

	if ( $featured ) {
		$hero_image = (string) get_the_post_thumbnail_url( $featured[0], 'erfan-hero' );
	}
}
?>
<section class="hero section">
	<div class="shell">
		<div class="hero__inner grid gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
			<div class="hero__content">
				<p class="eyebrow"><?php esc_html_e( 'طراحی، تولید و اجرای نورپردازی شهری', 'erfansanat' ); ?></p>

				<h1 class="hero__title"><?php esc_html_e( 'نورپردازی شهری و المان‌های نوری اختصاصی', 'erfansanat' ); ?></h1>

				<p class="hero__lead">
					<?php esc_html_e( 'عرفان صنعت اصفهان از سال ۱۳۹۰ تجهیزات نورپردازی شهری را طراحی، تولید و در پروژه‌های شهرداری‌ها و پیمانکاران کشور اجرا می‌کند: ریسه‌های نورپردازی، تونل و درخت نوری، گوی نورانی و المان‌های حجمی دانش‌بنیان.', 'erfansanat' ); ?>
				</p>

				<div class="hero__actions flex flex-wrap items-center gap-3">
					<a class="btn btn--accent btn--lg" href="<?php echo esc_url( erfan_archive_url( 'projects' ) ); ?>">
						<?php echo erfan_icon( 'layers', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'مشاهدهٔ پروژه‌ها', 'erfansanat' ); ?></span>
					</a>

					<a class="btn btn--outline btn--lg" href="<?php echo esc_url( erfan_archive_url( 'shop' ) ); ?>">
						<?php echo erfan_icon( 'box', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'فروشگاه تجهیزات', 'erfansanat' ); ?></span>
					</a>

					<?php get_template_part( 'templates/parts/phone-button', null, array( 'style' => 'btn--ghost' ) ); ?>
				</div>

				<div class="hero__types mt-8">
					<p class="hero__types-title"><?php esc_html_e( 'دسته‌بندی‌های پرطرفدار', 'erfansanat' ); ?></p>
					<?php do_action( 'erfan_sanat/front/hero_types' ); ?>
				</div>
			</div>

			<div class="hero__media">
				<div class="hero-card">
					<?php if ( '' !== $hero_image ) : ?>
						<img class="hero-card__image" src="<?php echo esc_url( $hero_image ); ?>" alt="<?php echo esc_attr( (string) erfan_company( 'legal_name' ) ); ?>" width="960" height="720" fetchpriority="high" decoding="async">
					<?php endif; ?>

					<ul class="hero-card__facts">
						<li class="hero-card__row">
							<span class="hero-card__label"><?php esc_html_e( 'مجوزهای بین‌المللی', 'erfansanat' ); ?></span>
							<span class="hero-card__value"><?php esc_html_e( 'دارای شناسهٔ ملی کالا', 'erfansanat' ); ?></span>
						</li>
						<li class="hero-card__row">
							<span class="hero-card__label"><?php esc_html_e( 'گارانتی', 'erfansanat' ); ?></span>
							<span class="hero-card__value"><?php esc_html_e( '۲۴ ماه گارانتی رسمی', 'erfansanat' ); ?></span>
						</li>
						<li class="hero-card__row">
							<span class="hero-card__label"><?php esc_html_e( 'ارسال', 'erfansanat' ); ?></span>
							<span class="hero-card__value"><?php esc_html_e( 'ارسال به سراسر ایران', 'erfansanat' ); ?></span>
						</li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</section>
