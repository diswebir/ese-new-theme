<?php
/**
 * Projects archive.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;

$erfan_context = 'projects';
$erfan_filters = \ErfanSanat\Content\ArchiveFilters::from_request();
$erfan_facets  = \ErfanSanat\Content\ArchiveFilters::facets( 'projects', $erfan_filters );
$erfan_terms   = get_terms(
	array(
		'taxonomy'   => 'project_type',
		'hide_empty' => true,
		'number'     => 12,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
?>
<div class="archive-projects">
	<header class="archive-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="archive-header__title h1 mt-4"><?php echo esc_html( get_the_archive_title() ); ?></h1>

			<?php if ( '' !== (string) get_the_archive_description() ) : ?>
				<div class="archive-header__description entry-content mt-3"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $erfan_terms ) && $erfan_terms ) : ?>
				<ul class="chips flex flex-wrap gap-2 mt-6">
					<?php foreach ( $erfan_terms as $erfan_term ) : ?>
						<li>
							<a class="chip" href="<?php echo esc_url( (string) get_term_link( $erfan_term ) ); ?>">
								<?php echo esc_html( $erfan_term->name ); ?>
								<span class="chip__count"><?php echo esc_html( erfan_number( (int) $erfan_term->count ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</header>

	<div class="section section--tight">
		<div class="shell">
			<div class="archive-layout grid gap-10 lg:grid-cols-[320px_1fr] lg:items-start">
				<aside class="archive-layout__sidebar" aria-label="<?php esc_attr_e( 'فیلتر پروژه‌ها', 'erfansanat' ); ?>">
					<?php
					get_template_part(
						'templates/parts/filters-panel',
						null,
						array(
							'context'  => $erfan_context,
							'base_url' => erfan_archive_url( 'projects' ),
							'facets'   => $erfan_facets,
							'filters'  => $erfan_filters,
						)
					);
					?>

					<?php if ( is_active_sidebar( 'sidebar-shop' ) ) : ?>
						<div class="archive-layout__widgets mt-8">
							<?php dynamic_sidebar( 'sidebar-shop' ); ?>
						</div>
					<?php endif; ?>
				</aside>

				<div class="archive-layout__results" data-results>
					<p class="screen-reader-text" role="status" data-results-status></p>

					<?php echo wp_kses_post( \ErfanSanat\Content\ArchiveFilters::render_grid( 'projects', $wp_query ) ); ?>
				</div>
			</div>
		</div>
	</div>

	<?php get_template_part( 'templates/parts/cta-band' ); ?>
</div>
<?php
get_footer();
