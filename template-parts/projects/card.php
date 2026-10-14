<?php
/**
 * Project card.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `card` from Project_Repository::card().
 */

declare( strict_types = 1 );

use ErfanSanatPro\Views\Counter;

$esp_card = $args['card'] ?? null;

if ( ! is_array( $esp_card ) ) {
	return;
}

$esp_types = (array) ( $esp_card['type'] ?? array() );
$esp_cities = (array) ( $esp_card['city'] ?? array() );
?>
<article class="esp-card" data-project-id="<?php echo absint( (int) $esp_card['id'] ); ?>">
	<a class="esp-card__link" href="<?php echo esc_url( (string) $esp_card['permalink'] ); ?>" aria-labelledby="<?php echo esc_attr( 'esp-card-title-' . (int) $esp_card['id'] ); ?>">
		<span class="esp-card__media">
			<?php if ( '' !== (string) $esp_card['thumbnail'] ) : ?>
				<?php echo wp_kses_post( (string) $esp_card['thumbnail'] ); ?>
			<?php else : ?>
				<span class="esp-card__media-fallback" aria-hidden="true">◈</span>
			<?php endif; ?>

			<?php if ( array() !== $esp_types ) : ?>
				<span class="esp-card__badge"><?php echo esc_html( (string) $esp_types[0] ); ?></span>
			<?php endif; ?>
		</span>

		<span class="esp-card__body">
			<span class="esp-card__title" id="<?php echo esc_attr( 'esp-card-title-' . (int) $esp_card['id'] ); ?>">
				<?php echo esc_html( (string) $esp_card['title'] ); ?>
			</span>

			<?php if ( '' !== (string) $esp_card['excerpt'] ) : ?>
				<span class="esp-card__excerpt"><?php echo esc_html( wp_trim_words( (string) $esp_card['excerpt'], 18, '…' ) ); ?></span>
			<?php endif; ?>

			<span class="esp-card__meta">
				<?php if ( array() !== $esp_cities ) : ?>
					<span class="esp-card__meta-item">
						<span class="esp-card__meta-icon" aria-hidden="true">◉</span>
						<?php echo esc_html( implode( '، ', $esp_cities ) ); ?>
					</span>
				<?php endif; ?>

				<?php if ( '' !== (string) $esp_card['finish_time'] ) : ?>
					<span class="esp-card__meta-item">
						<span class="esp-card__meta-icon" aria-hidden="true">◷</span>
						<?php echo esc_html( (string) $esp_card['finish_time'] ); ?>
					</span>
				<?php endif; ?>

				<span class="esp-card__meta-item esp-card__meta-item--views">
					<span class="esp-card__meta-icon" aria-hidden="true">◔</span>
					<?php
					printf(
						/* translators: %s: formatted view count. */
						esc_html__( '%s بازدید', 'erfansanat-pro' ),
						esc_html( Counter::to_persian_digits( number_format_i18n( (int) ( $esp_card['views'] ?? 0 ) ) ) )
					);
					?>
				</span>
			</span>
		</span>
	</a>
</article>
