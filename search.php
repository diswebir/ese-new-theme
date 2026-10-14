<?php
/**
 * Search results.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;

get_header();

Theme::render(
	'parts/page-header',
	array(
		'eyebrow'     => __( 'نتایج جستجو', 'erfansanat-pro' ),
		'title'       => sprintf(
			/* translators: %s: search phrase. */
			__( 'نتایج برای «%s»', 'erfansanat-pro' ),
			get_search_query()
		),
		'description' => '',
		'crumbs'      => array(
			array(
				'label' => __( 'جستجو', 'erfansanat-pro' ),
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

				$esp_type = get_post_type();

				if ( Schema::POST_TYPE_PROJECT === $esp_type ) {
					$esp_card = \ErfanSanatPro\Support\Project_Repository::card( (int) get_the_ID() );

					if ( null !== $esp_card ) {
						Theme::render( 'projects/card', array( 'card' => $esp_card ) );
					}
				} else {
					Theme::render(
						'parts/post-card',
						array(
							'post_id' => (int) get_the_ID(),
							'label'   => (string) get_post_type_object( $esp_type )?->labels->singular_name,
						)
					);
				}
			endwhile;
			?>
		</div>

		<?php Theme::render( 'parts/pagination' ); ?>
	</div>
	<?php
else :
	Theme::render( 'projects/no-results', array( 'search' => get_search_query() ) );
endif;

get_footer();
