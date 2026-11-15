<?php
/**
 * Product gallery: main slider + thumbs + lightbox triggers.
 *
 * @package ErfanSanat
 *
 * @var int    $post_id
 * @var int[]  $images
 * @var string $group
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );
$images = (array) ( $images ?? $args['images'] ?? erfan_product_gallery( $post_id ) );
$group = (string) ( $group ?? $args['group'] ?? 'product-' . $post_id );
$title   = get_the_title( $post_id );

if ( ! $images ) {
	$images = array( (int) get_post_thumbnail_id( $post_id ) );
}

$images = array_values( array_filter( array_map( 'absint', $images ) ) );

if ( ! $images ) {
	echo '<div class="product-gallery product-gallery--empty media-frame media-frame--16x9"><span class="product-card__placeholder"></span></div>';

	return;
}
?>
<div class="product-gallery" data-slider-root>
	<div class="product-gallery__main swiper" data-slider="product-gallery" data-gallery-main="<?php echo esc_attr( $group ); ?>">
		<div class="swiper-wrapper">
			<?php foreach ( $images as $index => $image_id ) : ?>
				<?php
				$full    = (string) wp_get_attachment_image_url( $image_id, 'erfan-product-zoom' );
				$alt     = (string) ( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ?: $title );
				$caption = (string) ( wp_get_attachment_caption( $image_id ) ?: $alt );
				?>
				<figure class="swiper-slide product-gallery__item" data-gallery-item data-gallery-group="<?php echo esc_attr( $group ); ?>" data-gallery-full="<?php echo esc_url( $full ); ?>" data-gallery-caption="<?php echo esc_attr( $caption ); ?>">
					<a class="product-gallery__zoom" href="<?php echo esc_url( $full ); ?>" data-zoom aria-label="<?php esc_attr_e( 'بزرگ‌نمایی تصویر', 'erfansanat' ); ?>">
						<?php
						echo wp_kses_post(
							(string) wp_get_attachment_image(
								$image_id,
								'erfan-product-card',
								false,
								array(
									'class'         => 'product-gallery__image',
									'alt'           => $alt,
									'loading'       => 0 === $index ? 'eager' : 'lazy',
									'fetchpriority' => 0 === $index ? 'high' : 'auto',
									'decoding'      => 'async',
								)
							)
						);
						?>
					</a>
				</figure>
			<?php endforeach; ?>
		</div>

		<?php if ( count( $images ) > 1 ) : ?>
			<button type="button" class="swiper-button-prev" data-slider-prev="product-gallery" aria-label="<?php esc_attr_e( 'تصویر قبلی', 'erfansanat' ); ?>"></button>
			<button type="button" class="swiper-button-next" data-slider-next="product-gallery" aria-label="<?php esc_attr_e( 'تصویر بعدی', 'erfansanat' ); ?>"></button>
		<?php endif; ?>
	</div>

	<?php if ( count( $images ) > 1 ) : ?>
		<div class="product-gallery__thumbs swiper mt-3" data-gallery-thumbs="<?php echo esc_attr( $group ); ?>">
			<div class="swiper-wrapper">
				<?php foreach ( $images as $image_id ) : ?>
					<div class="swiper-slide">
						<?php
						echo wp_kses_post(
							(string) wp_get_attachment_image(
								$image_id,
								'erfan-product-thumb',
								false,
								array(
									'class'   => 'product-gallery__thumb',
									'alt'     => $title,
									'loading' => 'lazy',
								)
							)
						);
						?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
