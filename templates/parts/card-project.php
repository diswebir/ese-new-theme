<?php
/**
 * Project card (grid + carousel variant).
 *
 * @package ErfanSanat
 *
 * @var int                   $post_id
 * @var string                $size
 * @var bool                  $horizontal
 * @var array<int, array{label: string, value: string, url?: string}> $specs
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );
$size = (string) ( $size ?? $args['size'] ?? 'erfan-project-card' );
$horizontal = (bool) ( $horizontal ?? $args['horizontal'] ?? false );
$specs = (array) ( $specs ?? $args['specs'] ?? erfan_project_specs( $post_id ) );

if ( $post_id <= 0 ) {
	return;
}

$title    = get_the_title( $post_id );
$excerpt  = get_the_excerpt( $post_id );
$thumb    = get_the_post_thumbnail( $post_id, $size, array( 'class' => 'project-card__image', 'loading' => 'lazy' ) );
$rating   = (float) get_post_meta( $post_id, 'erfan_rating', true );
$city     = '';
$type     = '';

foreach ( $specs as $spec ) {
	if ( 'city' === $spec['key'] ) {
		$city = (string) $spec['value'];
	}

	if ( 'project_type' === $spec['key'] ) {
		$type = (string) $spec['value'];
	}
}

$classes = array( 'project-card', 'card', 'card--interactive' );

if ( $horizontal ) {
	$classes[] = 'project-card--wide';
}
?>
<article <?php post_class( implode( ' ', $classes ), $post_id ); ?>>
	<a class="project-card__media card__media media-frame media-frame--16x9" href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( $thumb ) {
			echo wp_kses_post( $thumb );
		} else {
			echo '<span class="project-card__placeholder"></span>';
		}
		?>
		<span class="project-card__flags card__flags">
			<?php if ( $rating > 0 ) : ?>
				<span class="badge badge--glass">
					<?php echo erfan_icon( 'star', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo esc_html( erfan_number( $rating, 1 ) ); ?>
				</span>
			<?php endif; ?>
		</span>
	</a>

	<div class="project-card__body card__body">
		<h3 class="project-card__title card__title h6">
			<a href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>"><?php echo esc_html( $title ); ?></a>
		</h3>

		<?php if ( '' !== (string) $excerpt ) : ?>
			<p class="project-card__excerpt clamp-2"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>

		<ul class="project-card__meta card__meta">
			<?php if ( '' !== $type ) : ?>
				<li class="project-card__meta-item">
					<?php echo erfan_icon( 'layers', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $type ); ?></span>
				</li>
			<?php endif; ?>

			<?php if ( '' !== $city ) : ?>
				<li class="project-card__meta-item">
					<?php echo erfan_icon( 'pin', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $city ); ?></span>
				</li>
			<?php endif; ?>
		</ul>
	</div>
</article>
