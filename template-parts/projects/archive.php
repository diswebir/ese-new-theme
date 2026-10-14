<?php
/**
 * Shared project archive layout: filters, results grid and pagination.
 *
 * Used by the `projects` archive and by both project taxonomies, so the filter
 * engine, the empty state and the pagination behaviour are defined once.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Optional template arguments.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Filters\Projects_Filter;
use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Theme;

$esp_params      = Projects_Filter::params();
$esp_active      = Projects_Filter::active_filters();
$esp_fquery      = $GLOBALS['wp_query'] instanceof \WP_Query ? $GLOBALS['wp_query'] : null;
$esp_found_posts = $esp_fquery instanceof \WP_Query ? (int) $esp_fquery->found_posts : 0;
$esp_results_url = Projects_Filter::results_url();
?>

<div class="esp-container">
	<div class="esp-archive" data-esp-filter-root data-results-url="<?php echo esc_url( $esp_results_url ); ?>">

		<aside class="esp-archive__aside" aria-label="<?php esc_attr_e( 'فیلتر پروژه‌ها', 'erfansanat-pro' ); ?>">
			<?php Theme::render( 'projects/filters', array( 'params' => $esp_params, 'active' => $esp_active ) ); ?>
		</aside>

		<div class="esp-archive__main">
			<div class="esp-archive__toolbar">
				<p class="esp-archive__count" data-esp-count aria-live="polite">
					<?php
					printf(
						/* translators: %s: number of results. */
						esc_html__( '%s پروژه یافت شد', 'erfansanat-pro' ),
						esc_html( number_format_i18n( $esp_found_posts ) )
					);
					?>
				</p>

				<?php if ( array() !== $esp_active ) : ?>
					<ul class="esp-chips" aria-label="<?php esc_attr_e( 'فیلترهای فعال', 'erfansanat-pro' ); ?>">
						<?php foreach ( $esp_active as $esp_chip ) : ?>
							<li class="esp-chip">
								<span class="esp-chip__label"><?php echo esc_html( $esp_chip['label'] ); ?></span>
								<a class="esp-chip__remove" href="<?php echo esc_url( $esp_chip['url'] ); ?>" aria-label="<?php esc_attr_e( 'حذف این فیلتر', 'erfansanat-pro' ); ?>">&times;</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="esp-archive__results" data-esp-results>
				<?php if ( $esp_fquery instanceof \WP_Query && $esp_fquery->have_posts() ) : ?>
					<div class="esp-grid esp-grid--3" data-esp-cards>
						<?php
						while ( $esp_fquery->have_posts() ) :
							$esp_fquery->the_post();

							$esp_card = Project_Repository::card( (int) get_the_ID() );

							if ( null !== $esp_card ) {
								Theme::render( 'projects/card', array( 'card' => $esp_card ) );
							}
						endwhile;

						wp_reset_postdata();
						?>
					</div>

					<?php Theme::render( 'parts/pagination', array( 'query' => $esp_fquery ) ); ?>
				<?php else : ?>
					<?php Theme::render( 'projects/no-results', array( 'search' => (string) $esp_params['search'] ) ); ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
