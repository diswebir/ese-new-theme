<?php
/**
 * Project filters (JetSmartFilters replacement).
 *
 * Progressive enhancement: a native GET form that works without JavaScript and
 * is upgraded to instant filtering by `assets/js/app.js` through the
 * `esp/v1/projects` REST route.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `params`, `active`.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Filters\Projects_Filter;
use ErfanSanatPro\Support\Schema;

$esp_params = (array) ( $args['params'] ?? Projects_Filter::params() );
$esp_orders = Projects_Filter::order_options();
$esp_action = Projects_Filter::archive_base_url();
?>
<form
	id="esp-filters-form"
	class="esp-filters"
	method="get"
	action="<?php echo esc_url( $esp_action ); ?>"
	data-esp-filters
	data-rest="<?php echo esc_url( rest_url( Projects_Filter::REST_NAMESPACE . Projects_Filter::REST_ROUTE ) ); ?>"
>
	<div class="esp-filters__head">
		<h2 class="esp-filters__title"><?php esc_html_e( 'فیلترها', 'erfansanat-pro' ); ?></h2>

		<a class="esp-filters__reset" href="<?php echo esc_url( $esp_action ); ?>" data-esp-filters-reset>
			<?php esc_html_e( 'حذف همه', 'erfansanat-pro' ); ?>
		</a>
	</div>

	<?php foreach ( Projects_Filter::filterable_taxonomies() as $esp_taxonomy ) : ?>
		<?php
		$esp_options = Projects_Filter::term_options( $esp_taxonomy, $esp_params );

		if ( array() === $esp_options ) {
			continue;
		}

		$esp_tax_object = get_taxonomy( $esp_taxonomy );
		$esp_legend     = $esp_tax_object instanceof \WP_Taxonomy
			? $esp_tax_object->labels->singular_name
			: $esp_taxonomy;

		if ( Schema::TAX_CITY === $esp_taxonomy ) {
			$esp_legend = __( 'شهر اجرا', 'erfansanat-pro' );
		} elseif ( Schema::TAX_PROJECT_TYPE === $esp_taxonomy ) {
			$esp_legend = __( 'نوع پروژه', 'erfansanat-pro' );
		}
		?>
		<fieldset class="esp-filters__group" data-esp-facet="<?php echo esc_attr( $esp_taxonomy ); ?>">
			<legend class="esp-filters__legend"><?php echo esc_html( (string) $esp_legend ); ?></legend>

			<ul class="esp-filters__list">
				<?php foreach ( $esp_options as $esp_option ) : ?>
					<li class="esp-filters__item<?php echo 0 === (int) $esp_option['count'] && ! $esp_option['selected'] ? ' is-empty' : ''; ?>">
						<label class="esp-check">
							<input
								type="checkbox"
								class="esp-check__input"
								name="<?php echo esc_attr( $esp_taxonomy ); ?>[]"
								value="<?php echo esc_attr( $esp_option['slug'] ); ?>"
								data-facet-value="<?php echo esc_attr( $esp_option['slug'] ); ?>"
								data-term-id="<?php echo absint( (int) $esp_option['id'] ); ?>"
								<?php checked( true, (bool) $esp_option['selected'] ); ?>
							/>
							<span class="esp-check__label"><?php echo esc_html( $esp_option['name'] ); ?></span>
							<span class="esp-check__count" data-facet-count="<?php echo absint( (int) $esp_option['id'] ); ?>">
								<?php echo esc_html( number_format_i18n( (int) $esp_option['count'] ) ); ?>
							</span>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>
		</fieldset>
	<?php endforeach; ?>

	<div class="esp-filters__group">
		<label class="esp-filters__legend" for="esp-filters-search"><?php esc_html_e( 'جستجوی پروژه', 'erfansanat-pro' ); ?></label>
		<input
			type="search"
			id="esp-filters-search"
			class="esp-input"
			name="s"
			value="<?php echo esc_attr( (string) $esp_params['search'] ); ?>"
			placeholder="<?php esc_attr_e( 'نام پروژه…', 'erfansanat-pro' ); ?>"
			data-esp-filters-search
		/>
	</div>

	<div class="esp-filters__group esp-filters__group--submit">
		<button type="submit" class="esp-btn esp-btn--primary esp-btn--block">
			<?php esc_html_e( 'اعمال فیلترها', 'erfansanat-pro' ); ?>
		</button>

		<p class="esp-filters__hint">
			<?php esc_html_e( 'با فعال بودن جاوااسکریپت، نتایج بدون بارگذاری مجدد صفحه به‌روزرسانی می‌شوند.', 'erfansanat-pro' ); ?>
		</p>
	</div>

	<div class="esp-filters__status" data-esp-filters-status aria-live="polite" hidden></div>
</form>

<div class="esp-filters__mobile-bar">
	<button type="button" class="esp-btn esp-btn--outline esp-btn--block" data-esp-filters-toggle aria-expanded="false" aria-controls="esp-filters-form">
		<?php esc_html_e( 'نمایش فیلترها', 'erfansanat-pro' ); ?>
	</button>

	<label class="esp-select-inline">
		<span class="screen-reader-text"><?php esc_html_e( 'ترتیب نمایش', 'erfansanat-pro' ); ?></span>
		<select class="esp-select" name="<?php echo esc_attr( Projects_Filter::ORDER_VAR ); ?>" form="esp-filters-form" data-esp-order>
			<?php foreach ( $esp_orders as $esp_key => $esp_label ) : ?>
				<option value="<?php echo esc_attr( $esp_key ); ?>" <?php selected( (string) $esp_params['order'], $esp_key ); ?>>
					<?php echo esc_html( $esp_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</label>
</div>
