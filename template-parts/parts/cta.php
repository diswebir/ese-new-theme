<?php
/**
 * Inquiry / contact call to action band.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `variant`, `product`, `title`.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Site_Info;

$esp_variant = (string) ( $args['variant'] ?? 'band' );
$esp_title   = (string) ( $args['title'] ?? __( 'برای انتخاب درست، مشاوره فنی بگیرید', 'erfansanat-pro' ) );
$esp_phone   = Site_Info::phone();
$esp_mobile  = Site_Info::mobile();
?>
<section class="esp-cta esp-cta--<?php echo esc_attr( $esp_variant ); ?>" id="esp-inquiry">
	<div class="esp-cta__glow" aria-hidden="true"></div>

	<div class="esp-container esp-cta__inner">
		<div class="esp-cta__text">
			<h2 class="esp-cta__title"><?php echo esc_html( $esp_title ); ?></h2>
			<p class="esp-cta__lead">
				<?php esc_html_e( 'کارشناسان ما بر اساس ابعاد فضا، کاربری و بودجه شما، مناسب‌ترین راه‌حل روشنایی را پیشنهاد می‌دهند و قیمت را اعلام می‌کنند.', 'erfansanat-pro' ); ?>
			</p>
		</div>

		<div class="esp-cta__actions">
			<a class="esp-btn esp-btn--primary esp-btn--lg" href="<?php echo esc_url( Site_Info::contact_url() ); ?>">
				<?php esc_html_e( 'تکمیل فرم استعلام', 'erfansanat-pro' ); ?>
			</a>

			<?php if ( '' !== $esp_phone ) : ?>
				<a class="esp-btn esp-btn--outline esp-btn--lg" href="<?php echo esc_url( Site_Info::tel_link( $esp_phone ) ); ?>" dir="ltr">
					<?php echo esc_html( $esp_phone ); ?>
				</a>
			<?php elseif ( '' !== $esp_mobile ) : ?>
				<a class="esp-btn esp-btn--outline esp-btn--lg" href="<?php echo esc_url( Site_Info::tel_link( $esp_mobile ) ); ?>" dir="ltr">
					<?php echo esc_html( $esp_mobile ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>
