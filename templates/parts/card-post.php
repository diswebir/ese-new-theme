<?php
/**
 * Blog post card.
 *
 * @package ErfanSanat
 *
 * @var int $post_id
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );
$terms   = get_the_category( $post_id );
$term    = $terms ? $terms[0] : null;
?>
<article <?php post_class( 'card card--interactive post-card', $post_id ); ?>>
	<a class="card__media media-frame media-frame--16x9" href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		$thumb = get_the_post_thumbnail( $post_id, 'erfan-card', array( 'class' => 'post-card__image', 'loading' => 'lazy' ) );

		if ( $thumb ) {
			echo wp_kses_post( $thumb );
		} else {
			echo '<span class="post-card__placeholder"></span>';
		}
		?>
	</a>

	<div class="card__body">
		<?php if ( $term instanceof \WP_Term ) : ?>
			<a class="chip chip--xs" href="<?php echo esc_url( (string) get_category_link( $term->term_id ) ); ?>"><?php echo esc_html( $term->name ); ?></a>
		<?php endif; ?>

		<h3 class="card__title h6 mt-3">
			<a href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
		</h3>

		<p class="clamp-2 text-sm text-content-muted"><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>

		<div class="card__meta flex items-center justify-between text-xs text-content-muted mt-4">
			<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $post_id ) ); ?>">
				<?php echo esc_html( erfan_jalali_date( (string) get_post_field( 'post_date', $post_id ), 'j F Y' ) ); ?>
			</time>
			<span><?php echo esc_html( erfan_reading_time_label( $post_id ) ); ?></span>
		</div>
	</div>
</article>
