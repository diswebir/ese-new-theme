<?php
/**
 * Archive filters (JetSmartFilters replacement).
 *
 * The whole panel is one GET form: without JavaScript it still filters, because
 * `Content\\ArchiveFilters` and `Commerce\\Catalog` read the same query vars the
 * form submits.
 *
 * @package ErfanSanat
 *
 * @var string               $context  `projects` or `product`.
 * @var string               $base_url Archive URL used for the AJAX requests.
 * @var array<string, mixed> $facets   Facet data.
 * @var array<string, mixed> $filters  Active filters.
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$context = (string) ( $context ?? $args['context'] ?? 'projects' );
$is_shop  = 'product' === $context;
$base_url = (string) ( $base_url ?? $args['base_url'] ?? erfan_archive_url( $is_shop ? 'shop' : 'projects' ) );
$facets = (array) ( $facets ?? $args['facets'] ?? array() );
$filters = (array) ( $filters ?? $args['filters'] ?? array() );

$terms_by_tax = static function ( string $taxonomy ) use ( $facets ): array {
	$terms = $facets[ $taxonomy ] ?? array();

	return is_array( $terms ) ? $terms : array();
};

$is_checked = static function ( string $key, string $value ) use ( $filters ): bool {
	$current = $filters[ $key ] ?? array();

	return in_array( $value, array_map( 'strval', (array) $current ), true );
};

$statuses = \ErfanSanat\Content\ArchiveFilters::purchase_statuses();
$price    = is_array( $facets['price'] ?? null ) ? $facets['price'] : array( 'min' => 0, 'max' => 0 );
$sort     = (string) ( $filters['orderby'] ?? ( $is_shop ? 'date' : 'newest' ) );
?>
<div class="filters" data-filter-root>
	<div class="filters__toolbar results-bar flex flex-wrap items-center justify-between gap-4 mb-6">
		<p class="results-bar__count text-sm text-content-muted" data-results-count>
			<?php
			printf(
				/* translators: %s: number of results. */
				esc_html( $is_shop ? __( 'تنوع محصول: %s عدد', 'erfansanat' ) : __( '%s پروژه', 'erfansanat' ) ),
				esc_html( erfan_number( (int) ( $GLOBALS['wp_query']->found_posts ?? 0 ) ) )
			);
			?>
		</p>

		<div class="results-bar__actions flex items-center gap-3">
			<button type="button" class="icon-btn icon-btn--plain filters__toggle lg:hidden" data-filters-toggle aria-expanded="false" aria-controls="erfan-filter-form">
				<?php echo erfan_icon( 'filter', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'فیلترها', 'erfansanat' ); ?></span>
			</button>

			<label class="field field--inline mb-0">
				<span class="field__label"><?php esc_html_e( 'مرتب‌سازی', 'erfansanat' ); ?></span>
				<select class="field__control" name="orderby" form="erfan-filter-form">
					<?php foreach ( erfan_sort_options( $context ) as $value => $option_label ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $sort, (string) $value ); ?>>
							<?php echo esc_html( (string) $option_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>

		</div>
	</div>

	<?php
	$erfan_active_filters = \ErfanSanat\Content\ArchiveFilters::active_filters( $context, $filters );

	if ( $erfan_active_filters ) :
		?>
		<div class="filters__active" data-active-filters>
			<span class="filters__active-label"><?php esc_html_e( 'فیلترهای فعال:', 'erfansanat' ); ?></span>
			<ul class="filters__chips">
				<?php foreach ( $erfan_active_filters as $erfan_chip ) : ?>
					<li>
						<span class="filter-chip">
							<span class="filter-chip__label"><?php echo esc_html( (string) $erfan_chip['label'] ); ?></span>
							<button
								type="button"
								class="filter-chip__remove"
								data-remove-filter
								data-filter-name="<?php echo esc_attr( (string) $erfan_chip['key'] ); ?>"
								data-filter-value="<?php echo esc_attr( (string) $erfan_chip['value'] ); ?>"
								aria-label="<?php echo esc_attr( sprintf( __( 'حذف فیلتر: %s', 'erfansanat' ), (string) $erfan_chip['label'] ) ); ?>"
							>
								<?php echo erfan_icon( 'close', array( 'size' => 12 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<form
		class="filters__form"
		id="erfan-filter-form"
		method="get"
		action="<?php echo esc_url( $base_url ); ?>"
		data-filter-form
		data-context="<?php echo esc_attr( $context ); ?>"
		data-base-url="<?php echo esc_url( $base_url ); ?>"
	>
		<input type="hidden" name="context" value="<?php echo esc_attr( $context ); ?>">

		<fieldset class="filters__group">
			<legend class="filters__legend"><?php esc_html_e( 'جست‌وجو', 'erfansanat' ); ?></legend>

			<label class="field field--search">
				<span class="screen-reader-text"><?php esc_html_e( 'عبارت جست‌وجو', 'erfansanat' ); ?></span>
				<input class="field__control" type="search" name="s" value="<?php echo esc_attr( (string) ( $filters['s'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'نام محصول یا پروژه…', 'erfansanat' ); ?>">
			</label>
		</fieldset>

		<?php if ( $is_shop ) : ?>
			<fieldset class="filters__group">
				<legend class="filters__legend"><?php esc_html_e( 'وضعیت خرید', 'erfansanat' ); ?></legend>

				<ul class="filters__options">
					<?php foreach ( $statuses as $value => $label ) : ?>
						<li>
							<label class="checkbox-row">
								<input type="radio" name="purchase" value="<?php echo esc_attr( (string) $value ); ?>" <?php checked( (string) ( $filters['purchase'] ?? 'all' ), (string) $value ); ?>>
								<span><?php echo esc_html( (string) $label ); ?></span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			</fieldset>

			<?php if ( $price['max'] > 0 ) : ?>
				<fieldset class="filters__group">
					<legend class="filters__legend"><?php esc_html_e( 'محدودهٔ قیمت (تومان)', 'erfansanat' ); ?></legend>

					<div class="filters__price flex items-center gap-3">
						<label class="field mb-0">
							<span class="field__label text-xs"><?php esc_html_e( 'از', 'erfansanat' ); ?></span>
							<input class="field__control" type="number" name="min_price" inputmode="numeric" min="0" step="1000000" value="<?php echo esc_attr( (string) ( $filters['min_price'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( erfan_number( (int) $price['min'] ) ); ?>">
						</label>

						<label class="field mb-0">
							<span class="field__label text-xs"><?php esc_html_e( 'تا', 'erfansanat' ); ?></span>
							<input class="field__control" type="number" name="max_price" inputmode="numeric" min="0" step="1000000" value="<?php echo esc_attr( (string) ( $filters['max_price'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( erfan_number( (int) $price['max'] ) ); ?>">
						</label>
					</div>
				</fieldset>
			<?php endif; ?>

			<?php
			$attribute_groups = array(
				'product_cat'  => __( 'دسته‌بندی محصولات', 'erfansanat' ),
				'usage_countr' => __( 'کاربرد', 'erfansanat' ),
				'pa_voltage'   => __( 'ولتاژ ورودی', 'erfansanat' ),
				'pa_ip'        => __( 'درجهٔ حفاظت (IP)', 'erfansanat' ),
			);

			foreach ( $attribute_groups as $taxonomy => $legend ) :
				$terms = $terms_by_tax( $taxonomy );

				if ( ! $terms ) {
					continue;
				}
				?>
				<fieldset class="filters__group">
					<legend class="filters__legend"><?php echo esc_html( $legend ); ?></legend>

					<ul class="filters__options">
						<?php foreach ( $terms as $term ) : ?>
							<?php
							$value = 'usage_countr' === $taxonomy ? (string) $term->term_id : (string) $term->slug;
							?>
							<li>
								<label class="checkbox-row">
									<input
										type="checkbox"
										name="<?php echo esc_attr( $taxonomy ); ?>[]"
										value="<?php echo esc_attr( $value ); ?>"
										<?php checked( $is_checked( $taxonomy, $value ) ); ?>
									>
									<span><?php echo esc_html( $term->name ); ?></span>
									<span class="check__count"><?php echo esc_html( erfan_number( (int) $term->count ) ); ?></span>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				</fieldset>
			<?php endforeach; ?>
		<?php else : ?>
			<?php
			$project_groups = array(
				'project_type' => __( 'نوع پروژه', 'erfansanat' ),
				'city'         => __( 'شهر اجرا', 'erfansanat' ),
			);

			foreach ( $project_groups as $taxonomy => $legend ) :
				$terms = $terms_by_tax( $taxonomy );

				if ( ! $terms ) {
					continue;
				}
				?>
				<fieldset class="filters__group">
					<legend class="filters__legend"><?php echo esc_html( $legend ); ?></legend>

					<ul class="filters__options filters__options--chips">
						<?php foreach ( $terms as $term ) : ?>
							<li>
								<label class="check">
									<input type="checkbox" name="<?php echo esc_attr( $taxonomy ); ?>[]" value="<?php echo esc_attr( (string) $term->slug ); ?>" <?php checked( $is_checked( $taxonomy, (string) $term->slug ) ); ?>>
									<span><?php echo esc_html( $term->name ); ?></span>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				</fieldset>
			<?php endforeach; ?>
		<?php endif; ?>

		<div class="filters__actions flex flex-wrap items-center gap-3">
			<button type="submit" class="btn btn--primary btn--sm" data-filter-submit>
				<?php echo erfan_icon( 'filter', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'اعمال فیلترها', 'erfansanat' ); ?></span>
			</button>

			<button type="reset" class="btn btn--ghost btn--sm" data-filter-reset>
				<?php echo erfan_icon( 'refresh', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'حذف فیلترها', 'erfansanat' ); ?></span>
			</button>
		</div>

		<div class="view-toggle hidden lg:flex" data-view-toggle>
			<button type="button" class="icon-btn icon-btn--plain" data-view="grid" aria-pressed="true" aria-label="<?php esc_attr_e( 'نمایش شبکه‌ای', 'erfansanat' ); ?>">
				<?php echo erfan_icon( 'grid', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<button type="button" class="icon-btn icon-btn--plain" data-view="list" aria-pressed="false" aria-label="<?php esc_attr_e( 'نمایش فهرستی', 'erfansanat' ); ?>">
				<?php echo erfan_icon( 'list', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</form>
</div>
