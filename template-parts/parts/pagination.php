<?php
/**
 * Archive pagination that preserves active filters.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `query` (WP_Query),
 *                                         optional `params` and `base` so the
 *                                         REST route can reuse this markup.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Filters\Projects_Filter;

$esp_query = $args['query'] ?? ( $GLOBALS['wp_query'] ?? null );

if ( ! $esp_query instanceof \WP_Query ) {
	return;
}

$esp_total = (int) $esp_query->max_num_pages;

if ( $esp_total < 2 ) {
	return;
}

// Filter state is carried over into every page link. The REST route passes its
// own parameters and pagination base, because `$_GET` and the current URL are
// not the front-end archive there.
$esp_params = is_array( $args['params'] ?? null ) ? $args['params'] : Projects_Filter::params();
$esp_base   = (string) ( $args['base'] ?? '' );
$esp_add    = array_filter(
	array(
		'project_type'                 => implode( ',', array_map( 'strval', (array) $esp_params['project_type'] ) ),
		'city'                         => implode( ',', array_map( 'strval', (array) $esp_params['city'] ) ),
		's'                            => (string) $esp_params['search'],
		Projects_Filter::ORDER_VAR     => 'newest' !== $esp_params['order'] ? (string) $esp_params['order'] : '',
	),
	static fn( string $value ): bool => '' !== $value
);

$esp_pagination_args = array(
	'total'     => $esp_total,
		'current'   => max( 1, (int) $esp_query->get( 'paged' ) ),
		'type'      => 'array',
		'mid_size'  => 1,
		'end_size'  => 1,
		'prev_text' => '<span aria-hidden="true">&rarr;</span><span class="screen-reader-text">' . esc_html__( 'صفحه قبلی', 'erfansanat-pro' ) . '</span>',
		'next_text' => '<span aria-hidden="true">&larr;</span><span class="screen-reader-text">' . esc_html__( 'صفحه بعدی', 'erfansanat-pro' ) . '</span>',
	'add_args'  => $esp_add,
);

if ( '' !== $esp_base ) {
	// `%_%` is where paginate_links injects its page format.
	$esp_pagination_args['base'] = trailingslashit( $esp_base ) . '%_%';
}

$esp_links = paginate_links( $esp_pagination_args );

if ( ! is_array( $esp_links ) || array() === $esp_links ) {
	return;
}
?>
<nav class="esp-pagination" aria-label="<?php esc_attr_e( 'صفحه‌بندی', 'erfansanat-pro' ); ?>">
	<?php foreach ( $esp_links as $esp_link ) : ?>
		<?php echo wp_kses_post( $esp_link ); ?>
	<?php endforeach; ?>
</nav>
