<?php
/**
 * Product grid (or carousel) embed.
 *
 * @package ErfanSanat
 *
 * @var string    $title
 * @var int       $columns
 * @var bool      $slider
 * @var bool      $link
 * @var \WP_Query $query
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$query = $query ?? null;

if ( ! $query instanceof \WP_Query || ! $query->have_posts() ) {
	return;
}

$title = (string) ( $title ?? $args['title'] ?? '' );
$columns = max( 1, min( 4, (int) ( $columns ?? 4 ) ) );
$slider = (bool) ( $slider ?? $args['slider'] ?? false );

$grid = array(
	1 => 'grid-cols-1',
	2 => 'grid-cols-1 sm:grid-cols-2',
	3 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
	4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
);
?>
<section class="section section--tight">
	<div class="shell">
		<?php if ( '' !== $title ) : ?>
			<?php erfan_section_header( array( 'title' => $title ) ); ?>
		<?php endif; ?>

		<?php if ( $slider ) : ?>
			<div class="slider-wrap" data-slider-root>
				<div class="swiper" data-slider="cards" data-slides="<?php echo esc_attr( (string) $columns ); ?>">
					<div class="swiper-wrapper">
						<?php
						while ( $query->have_posts() ) :
							$query->the_post();
							?>
							<div class="swiper-slide">
								<?php get_template_part( 'templates/parts/card-product', null, array( 'post_id' => (int) get_the_ID() ) ); ?>
							</div>
						<?php endwhile; ?>
					</div>
				</div>

				<div class="swiper-controls">
					<button type="button" class="swiper-button-prev" data-slider-prev="cards" aria-label="<?php esc_attr_e( 'قبلی', 'erfansanat' ); ?>"></button>
					<button type="button" class="swiper-button-next" data-slider-next="cards" aria-label="<?php esc_attr_e( 'بعدی', 'erfansanat' ); ?>"></button>
				</div>
			</div>
		<?php else : ?>
			<div class="products-grid grid gap-5 <?php echo esc_attr( $grid[ $columns ] ); ?>">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();

					get_template_part( 'templates/parts/card-product', null, array( 'post_id' => (int) get_the_ID() ) );
				endwhile;
				?>
			</div>
		<?php endif; ?>

		<?php wp_reset_postdata(); ?>

		<?php if ( ! empty( $link ) ) : ?>
			<p class="mt-8 text-center">
				<a class="btn btn--outline" href="<?php echo esc_url( erfan_archive_url( 'shop' ) ); ?>">
					<span><?php esc_html_e( 'مشاهدهٔ همهٔ محصولات', 'erfansanat' ); ?></span>
					<?php echo erfan_icon( 'arrow-left', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			</p>
		<?php endif; ?>
	</div>
</section>
