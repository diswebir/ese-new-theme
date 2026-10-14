<?php
/**
 * Site footer.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Site_Info;
use ErfanSanatPro\Theme;

$esp_phone   = Site_Info::phone();
$esp_mobile  = Site_Info::mobile();
$esp_email   = Site_Info::email();
$esp_address = Site_Info::address();
$esp_social  = Site_Info::social();
$esp_map     = Site_Info::map_embed();

$esp_social_labels = array(
	'instagram' => 'اینستاگرام',
	'telegram'  => 'تلگرام',
	'whatsapp'  => 'واتس‌اپ',
	'linkedin'  => 'لینکدین',
	'aparat'    => 'آپارات',
	'youtube'   => 'یوتیوب',
);

?>
	</main><!-- #esp-main -->

	<footer class="esp-footer">
		<div class="esp-footer__glow" aria-hidden="true"></div>

		<div class="esp-container">
			<div class="esp-footer__grid">

				<div class="esp-footer__col esp-footer__col--about">
					<?php if ( has_custom_logo() ) : ?>
						<div class="esp-footer__logo"><?php the_custom_logo(); ?></div>
					<?php else : ?>
						<p class="esp-footer__brand"><?php bloginfo( 'name' ); ?></p>
					<?php endif; ?>

					<?php
					$esp_description = get_bloginfo( 'description', 'display' );

					if ( '' !== $esp_description ) :
						?>
						<p class="esp-footer__about"><?php echo esc_html( $esp_description ); ?></p>
					<?php endif; ?>

					<?php if ( array() !== $esp_social ) : ?>
						<ul class="esp-social" aria-label="<?php esc_attr_e( 'شبکه‌های اجتماعی', 'erfansanat-pro' ); ?>">
							<?php foreach ( $esp_social as $esp_network => $esp_url ) : ?>
								<li class="esp-social__item">
									<a
										class="esp-social__link"
										href="<?php echo esc_url( $esp_url ); ?>"
										target="_blank"
										rel="noopener noreferrer nofollow"
									>
										<?php echo esc_html( $esp_social_labels[ $esp_network ] ?? $esp_network ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<div class="esp-footer__col">
					<h2 class="esp-footer__title"><?php esc_html_e( 'محصولات', 'erfansanat-pro' ); ?></h2>
					<?php Theme::render( 'footer/menu', array( 'location' => 'footer-shop' ) ); ?>
				</div>

				<div class="esp-footer__col">
					<h2 class="esp-footer__title"><?php esc_html_e( 'درباره شرکت', 'erfansanat-pro' ); ?></h2>
					<?php Theme::render( 'footer/menu', array( 'location' => 'footer-about' ) ); ?>
				</div>

				<div class="esp-footer__col">
					<h2 class="esp-footer__title"><?php esc_html_e( 'تماس با ما', 'erfansanat-pro' ); ?></h2>

					<ul class="esp-contact-list">
						<?php if ( '' !== $esp_phone ) : ?>
							<li class="esp-contact-list__item">
								<span class="esp-contact-list__label"><?php esc_html_e( 'تلفن', 'erfansanat-pro' ); ?></span>
								<a href="<?php echo esc_url( Site_Info::tel_link( $esp_phone ) ); ?>" dir="ltr"><?php echo esc_html( $esp_phone ); ?></a>
							</li>
						<?php endif; ?>

						<?php if ( '' !== $esp_mobile ) : ?>
							<li class="esp-contact-list__item">
								<span class="esp-contact-list__label"><?php esc_html_e( 'همراه', 'erfansanat-pro' ); ?></span>
								<a href="<?php echo esc_url( Site_Info::tel_link( $esp_mobile ) ); ?>" dir="ltr"><?php echo esc_html( $esp_mobile ); ?></a>
							</li>
						<?php endif; ?>

						<?php if ( '' !== $esp_email ) : ?>
							<li class="esp-contact-list__item">
								<span class="esp-contact-list__label"><?php esc_html_e( 'ایمیل', 'erfansanat-pro' ); ?></span>
								<a href="mailto:<?php echo esc_attr( $esp_email ); ?>" dir="ltr"><?php echo esc_html( $esp_email ); ?></a>
							</li>
						<?php endif; ?>

						<?php if ( '' !== $esp_address ) : ?>
							<li class="esp-contact-list__item esp-contact-list__item--address">
								<span class="esp-contact-list__label"><?php esc_html_e( 'نشانی', 'erfansanat-pro' ); ?></span>
								<address><?php echo esc_html( $esp_address ); ?></address>
							</li>
						<?php endif; ?>
					</ul>
				</div>
			</div>

			<?php if ( '' !== $esp_map ) : ?>
				<div class="esp-footer__map">
					<?php echo wp_kses( $esp_map, array( 'iframe' => array( 'src' => true, 'width' => true, 'height' => true, 'style' => true, 'title' => true, 'loading' => true, 'allowfullscreen' => true, 'referrerpolicy' => true, 'class' => true ) ) ); ?>
				</div>
			<?php endif; ?>

			<div class="esp-footer__bottom">
				<p class="esp-footer__copy">
					<?php
					printf(
						/* translators: 1: current year, 2: site name. */
						esc_html__( '© %1$s — تمامی حقوق برای %2$s محفوظ است.', 'erfansanat-pro' ),
						esc_html( (string) wp_date( 'Y' ) ),
						esc_html( get_bloginfo( 'name' ) )
					);
					?>
				</p>

				<?php Theme::render( 'footer/menu', array( 'location' => 'footer-legal', 'variant' => 'inline' ) ); ?>
			</div>
		</div>
	</footer>

	<button type="button" class="esp-to-top" data-esp-to-top aria-label="<?php esc_attr_e( 'بازگشت به بالا', 'erfansanat-pro' ); ?>" hidden>
		<span aria-hidden="true">&uarr;</span>
	</button>
</div><!-- #esp-page -->

<?php wp_footer(); ?>
</body>
</html>
