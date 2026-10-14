<?php
/**
 * Page template.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Theme;

get_header();

while ( have_posts() ) :
	the_post();
	?>

	<article id="post-<?php the_ID(); ?>" <?php post_class( 'esp-single esp-single--page' ); ?>>

		<?php
		if ( ! is_front_page() ) {
			Theme::render(
				'parts/page-header',
				array(
					'eyebrow'     => '',
					'title'       => get_the_title(),
					'description' => '',
					'crumbs'      => array(
						array(
							'label' => get_the_title(),
							'url'   => get_permalink(),
						),
					),
					'meta'        => array(),
				)
			);
		}
		?>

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
		</div>

		<?php
		$esp_children = wp_list_pages(
			array(
				'child_of' => get_the_ID(),
				'title_li' => '',
				'echo'     => false,
			)
		);

		if ( '' !== trim( (string) $esp_children ) ) {
			printf(
				'<div class="esp-container esp-container--narrow"><nav class="esp-child-pages" aria-label="%1$s"><h2 class="esp-child-pages__title">%2$s</h2><ul>%3$s</ul></nav></div>',
				esc_attr__( 'زیرصفحه‌ها', 'erfansanat-pro' ),
				esc_html__( 'صفحه‌های مرتبط', 'erfansanat-pro' ),
				wp_kses_post( $esp_children )
			);
		}
		?>
	</article>

	<?php
	if ( comments_open() || get_comments_number() ) {
		echo '<div class="esp-container esp-container--narrow">';
		comments_template();
		echo '</div>';
	}

endwhile;

get_footer();
