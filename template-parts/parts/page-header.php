<?php
/**
 * Page / archive header with breadcrumbs and optional meta.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `eyebrow`, `title`,
 *      `description`, `crumbs`, `meta`.
 */

declare( strict_types = 1 );

$esp_eyebrow     = (string) ( $args['eyebrow'] ?? '' );
$esp_title       = (string) ( $args['title'] ?? '' );
$esp_description = (string) ( $args['description'] ?? '' );
$esp_crumbs      = (array) ( $args['crumbs'] ?? array() );
$esp_meta        = (array) ( $args['meta'] ?? array() );

$esp_meta_items = array();

if ( ! empty( $esp_meta['date'] ) ) {
	$esp_meta_items[] = array(
		'label' => __( 'تاریخ', 'erfansanat-pro' ),
		'value' => (string) $esp_meta['date'],
	);
}

if ( ! empty( $esp_meta['count'] ) ) {
	$esp_meta_items[] = array(
		'label' => __( 'تعداد پروژه', 'erfansanat-pro' ),
		'value' => (string) $esp_meta['count'],
	);
}

if ( ! empty( $esp_meta['views'] ) ) {
	$esp_meta_items[] = array(
		'label' => __( 'بازدید', 'erfansanat-pro' ),
		'value' => (string) $esp_meta['views'],
	);
}
?>
<header class="esp-page-header">
	<div class="esp-page-header__beam" aria-hidden="true"></div>

	<div class="esp-container">
		<?php if ( array() !== $esp_crumbs ) : ?>
			<nav class="esp-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'erfansanat-pro' ); ?>">
				<ol class="esp-breadcrumb__list">
					<li class="esp-breadcrumb__item">
						<a class="esp-breadcrumb__link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
							<?php esc_html_e( 'خانه', 'erfansanat-pro' ); ?>
						</a>
					</li>

					<?php foreach ( $esp_crumbs as $esp_crumb ) : ?>
						<?php if ( ! is_array( $esp_crumb ) || empty( $esp_crumb['label'] ) ) : ?>
							<?php continue; ?>
						<?php endif; ?>

						<li class="esp-breadcrumb__item">
							<?php if ( ! empty( $esp_crumb['url'] ) ) : ?>
								<a class="esp-breadcrumb__link" href="<?php echo esc_url( (string) $esp_crumb['url'] ); ?>">
									<?php echo esc_html( (string) $esp_crumb['label'] ); ?>
								</a>
							<?php else : ?>
								<span class="esp-breadcrumb__current" aria-current="page"><?php echo esc_html( (string) $esp_crumb['label'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>

					<li class="esp-breadcrumb__item esp-breadcrumb__item--current">
						<span class="esp-breadcrumb__current" aria-current="page"><?php echo esc_html( $esp_title ); ?></span>
					</li>
				</ol>
			</nav>
		<?php endif; ?>

		<?php if ( '' !== $esp_eyebrow ) : ?>
			<p class="esp-eyebrow"><?php echo esc_html( $esp_eyebrow ); ?></p>
		<?php endif; ?>

		<h1 class="esp-page-header__title"><?php echo esc_html( $esp_title ); ?></h1>

		<?php if ( '' !== trim( wp_strip_all_tags( $esp_description ) ) ) : ?>
			<div class="esp-page-header__lead"><?php echo wp_kses_post( wpautop( $esp_description ) ); ?></div>
		<?php endif; ?>

		<?php if ( array() !== $esp_meta_items ) : ?>
			<dl class="esp-page-header__meta">
				<?php foreach ( $esp_meta_items as $esp_item ) : ?>
					<div class="esp-page-header__meta-item">
						<dt class="esp-page-header__meta-label"><?php echo esc_html( $esp_item['label'] ); ?></dt>
						<dd class="esp-page-header__meta-value"><?php echo esc_html( $esp_item['value'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
	</div>
</header>
