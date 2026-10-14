<?php
/**
 * Single project.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;
use ErfanSanatPro\Views\Counter;

get_header();

while ( have_posts() ) :
	the_post();

	$esp_project_id = (int) get_the_ID();
	$esp_city       = Project_Repository::term_links( $esp_project_id, Schema::TAX_CITY );
	$esp_types      = Project_Repository::term_links( $esp_project_id, Schema::TAX_PROJECT_TYPE );
	$esp_gallery    = Project_Repository::gallery( $esp_project_id );
	$esp_specs      = Project_Repository::specifications( $esp_project_id );
	$esp_products   = Project_Repository::related_product_ids( $esp_project_id );
	?>

	<article id="post-<?php echo absint( $esp_project_id ); ?>" <?php post_class( 'esp-single esp-single--project' ); ?>>

		<?php
		Theme::render(
			'parts/page-header',
			array(
				'eyebrow'     => __( 'پروژه اجرا شده', 'erfansanat-pro' ),
				'title'       => get_the_title(),
				'description' => get_the_excerpt(),
				'crumbs'      => array_filter(
					array(
						array(
							'label' => __( 'پروژه‌ها', 'erfansanat-pro' ),
							'url'   => get_post_type_archive_link( Schema::POST_TYPE_PROJECT ),
						),
						array() !== $esp_types ? array(
							'label' => $esp_types[0]['name'],
							'url'   => $esp_types[0]['link'],
						) : null,
					)
				),
				'meta'        => array(
					'views' => Counter::formatted( $esp_project_id ),
					'date'  => get_the_date(),
				),
			)
		);
		?>

		<div class="esp-container esp-container--narrow">
			<?php if ( array() !== $esp_gallery ) : ?>
				<?php Theme::render( 'projects/gallery', array( 'images' => $esp_gallery, 'title' => get_the_title() ) ); ?>
			<?php elseif ( has_post_thumbnail() ) : ?>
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

			<div class="esp-single__layout">
				<div class="esp-single__content">
					<div class="esp-prose">
						<?php the_content(); ?>
					</div>
				</div>

				<aside class="esp-single__aside" aria-label="<?php esc_attr_e( 'اطلاعات پروژه', 'erfansanat-pro' ); ?>">
					<?php
					Theme::render(
						'projects/specifications',
						array(
							'rows'    => $esp_specs,
							'city'    => $esp_city,
							'types'   => $esp_types,
							'date'    => get_the_date(),
							'project' => $esp_project_id,
						)
					);
					?>

					<a class="esp-btn esp-btn--primary esp-btn--block" href="<?php echo esc_url( \ErfanSanatPro\Support\Site_Info::contact_url() ); ?>">
						<?php esc_html_e( 'درخواست پروژه مشابه', 'erfansanat-pro' ); ?>
					</a>
				</aside>
			</div>

			<?php if ( array() !== $esp_products ) : ?>
				<?php Theme::render( 'projects/related-products', array( 'product_ids' => $esp_products, 'title' => __( 'محصولات استفاده شده در این پروژه', 'erfansanat-pro' ) ) ); ?>
			<?php endif; ?>
		</div>

		<?php
		$esp_related = Project_Repository::related_project_ids( $esp_project_id, 8 );

		if ( array() !== $esp_related ) {
			Theme::render(
				'projects/slider',
				array(
					'ids'     => $esp_related,
					'eyebrow' => __( 'پروژه‌های مشابه', 'erfansanat-pro' ),
					'title'   => __( 'نمونه‌های مرتبط', 'erfansanat-pro' ),
					'style'   => 'tint',
				)
			);
		}

		Theme::render( 'parts/cta', array( 'variant' => 'band', 'product' => 0 ) );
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
