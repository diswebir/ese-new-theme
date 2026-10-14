<?php
/**
 * Blog index / fallback template.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Theme;

get_header();

Theme::render(
	'parts/page-header',
	array(
		'eyebrow'     => __( 'آخرین مطالب', 'erfansanat-pro' ),
		'title'       => is_home() && ! is_front_page() ? (string) get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'مقالات و اخبار', 'erfansanat-pro' ),
		'description' => '',
		'crumbs'      => array(
			array(
				'label' => __( 'مقالات', 'erfansanat-pro' ),
				'url'   => home_url( '/' ),
			),
		),
	)
);

if ( have_posts() ) :
	?>
	<div class="esp-container">
		<div class="esp-grid esp-grid--3">
			<?php
			while ( have_posts() ) :
				the_post();
				Theme::render( 'parts/post-card', array( 'post_id' => (int) get_the_ID() ) );
			endwhile;
			?>
		</div>

		<?php Theme::render( 'parts/pagination' ); ?>
	</div>
	<?php
else :
	?>
	<div class="esp-container">
		<p class="esp-empty"><?php esc_html_e( 'مطلبی برای نمایش وجود ندارد.', 'erfansanat-pro' ); ?></p>
	</div>
	<?php
endif;

get_footer();
