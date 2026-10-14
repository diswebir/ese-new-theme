<?php
/**
 * Project gallery: Swiper main slider with thumbnails.
 *
 * The markup is a plain grid of figures; the slider is created by the theme
 * script only when Swiper is available, so the gallery is fully usable (and
 * printable) without JavaScript.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `images`, `title`.
 */

declare( strict_types = 1 );

$esp_images = (array) ( $args['images'] ?? array() );
$esp_title  = (string) ( $args['title'] ?? '' );

if ( array() === $esp_images ) {
	return;
}

$esp_unique = wp_unique_id( 'esp-gallery-' );
?>
<figure
	class="esp-gallery"
	data-esp-gallery
	id="<?php echo esc_attr( $esp_unique ); ?>"
>
	<div class="swiper esp-gallery__main">
		<div class="swiper-wrapper">
			<?php foreach ( $esp_images as $esp_index => $esp_image ) : ?>
				<div class="swiper-slide">
					<a
						class="esp-gallery__link"
						href="<?php echo esc_url( (string) $esp_image['full'] ); ?>"
						data-esp-lightbox="<?php echo absint( (int) $esp_index ); ?>"
					>
						<img
							class="esp-gallery__image"
							src="<?php echo esc_url( (string) $esp_image['src'] ); ?>"
							width="<?php echo absint( (int) $esp_image['width'] ); ?>"
							height="<?php echo absint( (int) $esp_image['height'] ); ?>"
							alt="<?php echo esc_attr( '' !== (string) $esp_image['alt'] ? (string) $esp_image['alt'] : $esp_title ); ?>"
							loading="<?php echo 0 === (int) $esp_index ? 'eager' : 'lazy'; ?>"
							decoding="async"
							<?php echo 0 === (int) $esp_index ? ' fetchpriority="high"' : ''; ?>
						/>
					</a>

					<?php if ( '' !== (string) $esp_image['caption'] ) : ?>
						<figcaption class="esp-gallery__caption"><?php echo esc_html( (string) $esp_image['caption'] ); ?></figcaption>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( count( $esp_images ) > 1 ) : ?>
			<button type="button" class="esp-gallery__arrow esp-gallery__arrow--prev" data-slider-prev aria-label="<?php esc_attr_e( 'تصویر قبلی', 'erfansanat-pro' ); ?>">&rarr;</button>
			<button type="button" class="esp-gallery__arrow esp-gallery__arrow--next" data-slider-next aria-label="<?php esc_attr_e( 'تصویر بعدی', 'erfansanat-pro' ); ?>">&larr;</button>
		<?php endif; ?>
	</div>

	<?php if ( count( $esp_images ) > 1 ) : ?>
		<div class="swiper esp-gallery__thumbs">
			<div class="swiper-wrapper">
				<?php foreach ( $esp_images as $esp_index => $esp_image ) : ?>
					<div class="swiper-slide">
						<button
							type="button"
							class="esp-gallery__thumb"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image number. */ __( 'نمایش تصویر %d', 'erfansanat-pro' ), (int) $esp_index + 1 ) ); ?>"
						>
							<img
								src="<?php echo esc_url( (string) $esp_image['thumbnail'] ); ?>"
								alt=""
								loading="lazy"
								decoding="async"
								width="160"
								height="120"
							/>
						</button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</figure>
