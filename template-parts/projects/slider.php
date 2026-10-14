<?php
/**
 * Project slider (Swiper).
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `ids`, `eyebrow`, `title`, `link`, `style`.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Theme;

$esp_ids = array_map( 'intval', (array) ( $args['ids'] ?? array() ) );

if ( array() === $esp_ids ) {
	return;
}

$esp_eyebrow = (string) ( $args['eyebrow'] ?? '' );
$esp_title   = (string) ( $args['title'] ?? '' );
$esp_link    = (string) ( $args['link'] ?? '' );
$esp_style   = (string) ( $args['style'] ?? 'plain' );
$esp_unique  = wp_unique_id( 'esp-slider-' );
?>
<section class="esp-section esp-section--projects esp-section--<?php echo esc_attr( $esp_style ); ?>">
	<div class="esp-container">
		<header class="esp-section__head esp-section__head--row">
			<div>
				<?php if ( '' !== $esp_eyebrow ) : ?>
					<p class="esp-eyebrow"><?php echo esc_html( $esp_eyebrow ); ?></p>
				<?php endif; ?>

				<?php if ( '' !== $esp_title ) : ?>
					<h2 class="esp-section__title"><?php echo esc_html( $esp_title ); ?></h2>
				<?php endif; ?>
			</div>

			<?php if ( '' !== $esp_link ) : ?>
				<a class="esp-btn esp-btn--ghost" href="<?php echo esc_url( $esp_link ); ?>">
					<?php esc_html_e( 'مشاهده همه', 'erfansanat-pro' ); ?>
				</a>
			<?php endif; ?>
		</header>

		<div
			class="esp-slider"
			data-esp-slider
			data-slider-type="projects"
			data-slides-desktop="3"
			data-slides-mobile="1.15"
		>
			<div class="swiper" id="<?php echo esc_attr( $esp_unique ); ?>">
				<div class="swiper-wrapper">
					<?php
					foreach ( $esp_ids as $esp_project_id ) {
						$esp_card = Project_Repository::card( $esp_project_id );

						if ( null === $esp_card ) {
							continue;
						}

						echo '<div class="swiper-slide">';
						Theme::render( 'projects/card', array( 'card' => $esp_card ) );
						echo '</div>';
					}
					?>
				</div>

				<div class="esp-slider__controls">
					<button type="button" class="esp-slider__arrow" data-slider-prev aria-label="<?php esc_attr_e( 'اسلاید قبلی', 'erfansanat-pro' ); ?>">&rarr;</button>
					<div class="esp-slider__pagination" data-slider-pagination></div>
					<button type="button" class="esp-slider__arrow" data-slider-next aria-label="<?php esc_attr_e( 'اسلاید بعدی', 'erfansanat-pro' ); ?>">&larr;</button>
				</div>
			</div>
		</div>
	</div>
</section>
