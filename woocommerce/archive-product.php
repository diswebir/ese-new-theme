<?php
/**
 * Shop archive (also used for product taxonomy archives).
 *
 * Mirrors `archive-projects.php`: the same filterable layout, with the
 * `product` context driving `Content\ArchiveFilters`. Filtering works without
 * JavaScript because `Commerce\Catalog::shop_query()` applies the same query
 * vars to WooCommerce's main product query.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

global $wp_query;

$erfan_context = 'product';
$erfan_filters = \ErfanSanat\Content\ArchiveFilters::from_request();
$erfan_facets  = \ErfanSanat\Content\ArchiveFilters::facets( 'product', $erfan_filters );
$erfan_terms   = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'number'     => 12,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);

/**
 * Fires before the shop main content.
 *
 * @hooked WooCommerce::open_wrapper() - 5
 * @hooked woocommerce_output_content_wrapper() - 10
 * @hooked woocommerce_breadcrumb() - 20
 */
do_action( 'woocommerce_before_main_content' );
?>
<div class="archive-product">
	<header class="archive-header">
		<h1 class="archive-header__title h1"><?php woocommerce_page_title(); ?></h1>

		<?php do_action( 'woocommerce_archive_description' ); ?>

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
	</header>

	<div class="archive-layout grid gap-10 lg:grid-cols-[320px_1fr] lg:items-start mt-10">
		<aside class="archive-layout__sidebar" aria-label="<?php esc_attr_e( 'فیلتر محصولات', 'erfansanat' ); ?>">
			<?php
			get_template_part(
				'templates/parts/filters-panel',
				null,
				array(
					'context'  => $erfan_context,
					'base_url' => erfan_archive_url( 'shop' ),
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

			<?php echo wp_kses_post( \ErfanSanat\Content\ArchiveFilters::render_grid( 'product', $wp_query ) ); ?>
		</div>
	</div>
</div>
<?php
/**
 * Fires after the shop main content.
 *
 * @hooked woocommerce_output_content_wrapper_end() - 10
 * @hooked WooCommerce::close_wrapper() - 50
 */
do_action( 'woocommerce_after_main_content' );

get_footer( 'shop' );
