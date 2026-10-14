<?php
/**
 * Products used in a project (legacy `mortabet_mahsole_2` relation).
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `product_ids`, `title`.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Compatibility\WooCommerce;
use ErfanSanatPro\Setup\Image_Sizes;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;

$esp_ids = array_map( 'intval', (array) ( $args['product_ids'] ?? array() ) );
$esp_title = (string) ( $args['title'] ?? __( 'محصولات مرتبط', 'erfansanat-pro' ) );

if ( array() === $esp_ids ) {
	return;
}

$esp_wc_active = Theme::has_woocommerce();
?>
<section class="esp-section esp-section--products">
	<div class="esp-container">
		<header class="esp-section__head">
			<p class="esp-eyebrow"><?php esc_html_e( 'تأمین تجهیزات', 'erfansanat-pro' ); ?></p>
			<h2 class="esp-section__title"><?php echo esc_html( $esp_title ); ?></h2>
		</header>

		<ul class="esp-product-grid">
			<?php
			foreach ( $esp_ids as $esp_product_id ) :
				$esp_permalink = (string) get_permalink( $esp_product_id );
				$esp_thumb_id  = (int) get_post_thumbnail_id( $esp_product_id );
				$esp_subtitle  = Meta::string( $esp_product_id, Schema::M_PRODUCT_SUBTITLE );
				$esp_inquiry   = $esp_wc_active && WooCommerce::is_inquiry_only( $esp_product_id );
				$esp_price     = '';

				if ( $esp_wc_active && function_exists( 'wc_get_product' ) ) {
					$esp_product = wc_get_product( $esp_product_id );

					if ( $esp_product instanceof \WC_Product ) {
						$esp_price = (string) $esp_product->get_price_html();
					}
				}
				?>
				<li class="esp-product-card" data-product-id="<?php echo absint( $esp_product_id ); ?>">
					<a class="esp-product-card__link" href="<?php echo esc_url( $esp_permalink ); ?>">
						<span class="esp-product-card__media">
							<?php if ( $esp_thumb_id > 0 ) : ?>
								<?php
								echo wp_kses_post(
									wp_get_attachment_image(
										$esp_thumb_id,
										Image_Sizes::PRODUCT_CARD,
										false,
										array(
											'class'    => 'esp-product-card__image',
											'loading'  => 'lazy',
											'decoding' => 'async',
										)
									)
								);
								?>
							<?php else : ?>
								<span class="esp-card__media-fallback" aria-hidden="true">◈</span>
							<?php endif; ?>

							<?php if ( $esp_inquiry ) : ?>
								<span class="esp-badge esp-badge--inquiry"><?php esc_html_e( 'استعلام قیمت', 'erfansanat-pro' ); ?></span>
							<?php endif; ?>
						</span>

						<span class="esp-product-card__body">
							<span class="esp-product-card__title"><?php echo esc_html( (string) get_the_title( $esp_product_id ) ); ?></span>

							<?php if ( '' !== $esp_subtitle ) : ?>
								<span class="esp-product-card__subtitle"><?php echo esc_html( $esp_subtitle ); ?></span>
							<?php endif; ?>

							<?php if ( '' !== $esp_price ) : ?>
								<span class="esp-product-card__price"><?php echo wp_kses_post( $esp_price ); ?></span>
							<?php endif; ?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
