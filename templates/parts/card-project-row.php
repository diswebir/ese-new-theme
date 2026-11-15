<?php
/**
 * Project row card (projects archive + filtered results).
 *
 * Mirrors the live archive: completion date, title, excerpt, rating, project
 * type and city.
 *
 * @package ErfanSanat
 *
 * @var int    $post_id
 * @var string $context
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );
$specs   = erfan_project_specs( $post_id );

$title = get_the_title( $post_id );
$date  = '';

foreach ( $specs as $spec ) {
	if ( 'finish-pro-time' === $spec['key'] ) {
		$date = (string) $spec['value'];
		break;
	}
}

$types = get_the_terms( $post_id, 'project_type' );
$cities = get_the_terms( $post_id, 'city' );
$rating = (float) get_post_meta( $post_id, 'erfan_rating', true );
?>
<article <?php post_class( 'project-card project-card--row card', $post_id ); ?>>
	<a class="project-card__media card__media media-frame media-frame--16x9" href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		$thumb = get_the_post_thumbnail( $post_id, 'erfan-project-card', array( 'class' => 'project-card__image', 'loading' => 'lazy' ) );

		if ( $thumb ) {
			echo wp_kses_post( $thumb );
		} else {
			echo '<span class="project-card__placeholder"></span>';
		}
		?>
	</a>

	<div class="project-card__body card__body">
		<?php if ( '' !== $date ) : ?>
			<p class="project-card__date text-xs text-content-muted">
				<?php echo erfan_icon( 'calendar', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo esc_html( $date ); ?>
			</p>
		<?php endif; ?>

		<h3 class="project-card__title card__title h6">
			<a href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>"><?php echo esc_html( $title ); ?></a>
		</h3>

		<p class="project-card__excerpt clamp-3"><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>

		<ul class="project-card__meta card__meta flex flex-wrap items-center gap-x-4 gap-y-2 text-xs">
			<?php if ( $rating > 0 ) : ?>
				<li class="stars-row" title="<?php echo esc_attr( sprintf( /* translators: %s: rating. */ __( 'امتیاز: %s', 'erfansanat' ), erfan_number( $rating, 1 ) ) ); ?>">
					<?php echo erfan_icon( 'star', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( erfan_number( $rating, 1 ) ); ?></span>
				</li>
			<?php endif; ?>

			<?php if ( is_array( $types ) && $types ) : ?>
				<li class="flex flex-wrap items-center gap-1">
					<?php echo erfan_icon( 'layers', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php
					$type_links = array();

					foreach ( $types as $term ) {
						$type_links[] = sprintf(
							'<a class="link-underline" href="%s">%s</a>',
							esc_url( (string) get_term_link( $term ) ),
							esc_html( $term->name )
						);
					}

					echo wp_kses_post( implode( '<span aria-hidden="true"> | </span>', $type_links ) );
					?>
				</li>
			<?php endif; ?>

			<?php if ( is_array( $cities ) && $cities ) : ?>
				<li class="flex flex-wrap items-center gap-1">
					<?php echo erfan_icon( 'pin', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php
					$city_links = array();

					foreach ( $cities as $term ) {
						$city_links[] = sprintf(
							'<a class="link-underline" href="%s">%s</a>',
							esc_url( (string) get_term_link( $term ) ),
							esc_html( $term->name )
						);
					}

					echo wp_kses_post( implode( '<span aria-hidden="true"> | </span>', $city_links ) );
					?>
				</li>
			<?php endif; ?>

			<li class="text-content-muted">
				<?php
				printf(
					/* translators: %s: number of views. */
					esc_html__( 'بازدید : %s', 'erfansanat' ),
					esc_html( erfan_views( $post_id ) )
				);
				?>
			</li>
		</ul>
	</div>
</article>
