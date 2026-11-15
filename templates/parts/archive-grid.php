<?php
/**
 * Results panel for the filterable archives.
 *
 * The wrapper carries every hook `assets/js/modules/filters.js` needs, so the
 * same markup works for the initial server render and for every AJAX swap.
 *
 * @package ErfanSanat
 *
 * @var string $context `projects` or `product`.
 * @var string $html    Pre-rendered cards.
 * @var int    $found   Number of results.
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$context = (string) ( $context ?? $args['context'] ?? 'projects' );
$found = (int) ( $found ?? $args['found'] ?? 0 );
$is_shop = 'product' === $context;

$max_pages = (int) ( $GLOBALS['wp_query']->max_num_pages ?? 1 );
$paged     = max( 1, (int) get_query_var( 'paged' ) );
?>
<div class="results-panel" data-results-panel aria-busy="false">
	<p class="results-bar__count" data-results-count>
		<?php
		printf(
			/* translators: %s: number of results. */
			esc_html( $is_shop ? __( 'تنوع محصول: %s عدد', 'erfansanat' ) : __( '%s پروژه', 'erfansanat' ) ),
			esc_html( erfan_number( $found ) )
		);
		?>
	</p>

	<?php if ( '' !== (string) $html ) : ?>
		<div class="results__grid <?php echo esc_attr( $is_shop ? 'products-grid' : 'projects-grid' ); ?>" data-results-grid data-view="grid">
			<?php echo wp_kses_post( $html ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $max_pages > 1 ) : ?>
		<div class="results-panel__footer flex flex-col items-center gap-4 mt-10">
			<button
				type="button"
				class="btn btn--outline btn--lg"
				data-load-more
				data-paged="<?php echo esc_attr( (string) $paged ); ?>"
				data-label="<?php esc_attr_e( 'نمایش بیشتر', 'erfansanat' ); ?>"
				<?php echo $paged >= $max_pages ? ' hidden' : ''; ?>
			>
				<span><?php esc_html_e( 'نمایش بیشتر', 'erfansanat' ); ?></span>
			</button>

			<div class="results-panel__pagination" data-results-pagination>
				<?php erfan_pagination(); ?>
			</div>
		</div>
	<?php endif; ?>
</div>
