<?php
/**
 * Single post / page fallback.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Theme;
use ErfanSanatPro\Views\Counter;

get_header();

while ( have_posts() ) :
	the_post();

	Theme::render(
		'parts/page-header',
		array(
			'eyebrow'     => is_page() ? '' : __( 'مقاله', 'erfansanat-pro' ),
			'title'       => get_the_title(),
			'description' => is_page() ? '' : get_the_excerpt(),
			'crumbs'      => is_page() ? array( array( 'label' => get_the_title(), 'url' => get_permalink() ) ) : array(),
			'meta'        => is_page() ? array() : array(
				'date'  => get_the_date(),
				'views' => Counter::formatted( (int) get_the_ID() ),
			),
		)
	);
	?>

	<article id="post-<?php the_ID(); ?>" <?php post_class( 'esp-single esp-single--entry' ); ?>>
		<div class="esp-container esp-container--narrow">
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="esp-single__featured">
					<?php
					the_post_thumbnail(
						'large',
						array(
							'class'         => 'esp-single__image',
							'fetchpriority' => 'high',
						)
					);
					?>
				</figure>
			<?php endif; ?>

			<div class="esp-prose">
				<?php
				the_content();

				wp_link_pages(
					array(
						'before' => '<nav class="esp-page-links">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>

			<?php the_tags( '<ul class="esp-tags"><li>', '</li><li>', '</li></ul>' ); ?>
		</div>
	</article>

	<?php
	if ( is_singular( 'post' ) ) {
		$esp_previous = get_previous_post();
		$esp_next     = get_next_post();

		if ( $esp_previous instanceof \WP_Post || $esp_next instanceof \WP_Post ) {
			echo '<nav class="esp-post-nav esp-container esp-container--narrow" aria-label="' . esc_attr__( 'پیمایش مطالب', 'erfansanat-pro' ) . '">';

			if ( $esp_previous instanceof \WP_Post ) {
				printf(
					'<a class="esp-post-nav__item" href="%1$s"><span class="esp-post-nav__label">%2$s</span><span class="esp-post-nav__title">%3$s</span></a>',
					esc_url( (string) get_permalink( $esp_previous ) ),
					esc_html__( 'مطلب قبلی', 'erfansanat-pro' ),
					esc_html( get_the_title( $esp_previous ) )
				);
			}

			if ( $esp_next instanceof \WP_Post ) {
				printf(
					'<a class="esp-post-nav__item esp-post-nav__item--next" href="%1$s"><span class="esp-post-nav__label">%2$s</span><span class="esp-post-nav__title">%3$s</span></a>',
					esc_url( (string) get_permalink( $esp_next ) ),
					esc_html__( 'مطلب بعدی', 'erfansanat-pro' ),
					esc_html( get_the_title( $esp_next ) )
				);
			}

			echo '</nav>';
		}
	}

	if ( comments_open() || get_comments_number() ) {
		echo '<div class="esp-container esp-container--narrow">';
		comments_template();
		echo '</div>';
	}

endwhile;

get_footer();
