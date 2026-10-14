<?php
/**
 * Post / page card used in archives and search results.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `post_id`, `label`.
 */

declare( strict_types = 1 );

$esp_post_id = (int) ( $args['post_id'] ?? 0 );
$esp_label   = (string) ( $args['label'] ?? '' );

if ( $esp_post_id <= 0 ) {
	return;
}

$esp_permalink = (string) get_permalink( $esp_post_id );
$esp_title     = (string) get_the_title( $esp_post_id );
$esp_excerpt   = (string) get_the_excerpt( $esp_post_id );
$esp_thumb_id  = (int) get_post_thumbnail_id( $esp_post_id );
?>
<article class="esp-card esp-card--post">
	<a class="esp-card__link" href="<?php echo esc_url( $esp_permalink ); ?>">
		<span class="esp-card__media">
			<?php if ( $esp_thumb_id > 0 ) : ?>
				<?php
				echo wp_kses_post(
					wp_get_attachment_image(
						$esp_thumb_id,
						'medium_large',
						false,
						array(
							'class'    => 'esp-card__image',
							'loading'  => 'lazy',
							'decoding' => 'async',
						)
					)
				);
				?>
			<?php else : ?>
				<span class="esp-card__media-fallback" aria-hidden="true">✦</span>
			<?php endif; ?>

			<?php if ( '' !== $esp_label ) : ?>
				<span class="esp-card__badge"><?php echo esc_html( $esp_label ); ?></span>
			<?php endif; ?>
		</span>

		<span class="esp-card__body">
			<span class="esp-card__title"><?php echo esc_html( '' !== $esp_title ? $esp_title : __( '(بدون عنوان)', 'erfansanat-pro' ) ); ?></span>

			<?php if ( '' !== $esp_excerpt ) : ?>
				<span class="esp-card__excerpt"><?php echo esc_html( wp_trim_words( $esp_excerpt, 20, '…' ) ); ?></span>
			<?php endif; ?>

			<span class="esp-card__meta">
				<span class="esp-card__meta-item">
					<span class="esp-card__meta-icon" aria-hidden="true">◷</span>
					<?php echo esc_html( (string) get_the_date( '', $esp_post_id ) ); ?>
				</span>
			</span>
		</span>
	</a>
</article>
