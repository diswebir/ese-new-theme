<?php
/**
 * Archive filtering (replaces JetSmartFilters).
 *
 * One engine drives both the projects archive and the shop sidebar:
 *
 *   projects : project_type, city, s, orderby
 *   shop     : product_cat, pa_voltage, pa_ip, purchase status, usage (project_type
 *              term IDs stored in `usage_countr`), price range, s, orderby
 *
 * The same facet definitions power the server-rendered sidebar and the AJAX
 * response, so a filtered page is byte-identical whether JavaScript runs or not.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

use ErfanSanat\Core\View;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Facet definitions, query building and AJAX rendering.
 */
final class ArchiveFilters {

	/**
	 * AJAX endpoint: `wp_ajax_erfan_filter`.
	 */
	public static function ajax(): void {
		check_ajax_referer( 'erfan_sanat_ajax', 'nonce' );

		$context  = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'projects';
		$context  = in_array( $context, array( 'projects', 'product' ), true ) ? $context : 'projects';
		$page     = isset( $_POST['paged'] ) ? max( 1, absint( wp_unslash( $_POST['paged'] ) ) ) : ( isset( $_POST['page'] ) ? max( 1, absint( wp_unslash( $_POST['page'] ) ) ) : 1 );
		$append   = isset( $_POST['append'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['append'] ) );
		$filters  = self::from_request( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above.

		$query = new \WP_Query( self::query_args( $context, $filters, $page ) );

		$data = self::response_data( $context, $query, $filters, $page );

		if ( $append ) {
			/* Load-more only needs the new cards, wrapped so the client can slice them. */
			$data['html'] = sprintf(
				'<div class="results__grid" data-results-grid>%s</div>',
				self::render_cards( $context, $query )
			);
		}

		wp_send_json_success( $data );
	}

	/**
	 * Facet definitions per context (drives markup + validation).
	 *
	 * @param string $context `projects` or `product`.
	 * @return array<string, mixed>
	 */
	public static function context_config( string $context ): array {
		$config = array(
			'projects' => array(
				'label'      => __( 'پروژه‌ها', 'erfansanat' ),
				'archive'    => erfan_archive_url( 'projects' ),
				'per_page'   => (int) ( erfan_option( 'projects_per_page', 12 ) ?: 12 ),
				'card'       => 'parts/card-project-row',
				'grid_class' => 'projects-grid',
				'taxonomies' => array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ),
				'chips'      => Schema::TAX_PROJECT_TYPE,
				'search'     => true,
				'sort'       => array(
					'newest' => __( 'جدیدترین', 'erfansanat' ),
					'oldest' => __( 'قدیمی‌ترین', 'erfansanat' ),
					'popular' => __( 'محبوب‌ترین', 'erfansanat' ),
					'views'  => __( 'پربازدیدترین', 'erfansanat' ),
				),
			),
			'product'  => array(
				'label'      => __( 'محصولات', 'erfansanat' ),
				'archive'    => erfan_archive_url( 'shop' ),
				'per_page'   => (int) ( erfan_option( 'shop_per_page', 12 ) ?: 12 ),
				'card'       => 'parts/card-product',
				'grid_class' => 'products-grid',
				'taxonomies' => array( 'product_cat' ),
				'attributes' => array( 'pa_voltage', 'pa_ip' ),
				'chips'      => 'product_cat',
				'search'     => true,
				'sort'       => array(
					'price'      => __( 'ارزان‌ترین', 'erfansanat' ),
					'price-desc' => __( 'گران‌ترین', 'erfansanat' ),
					'best'       => __( 'پرفروش‌ترین', 'erfansanat' ),
					'popular'    => __( 'محبوب‌ترین', 'erfansanat' ),
					'newest'     => __( 'جدیدترین', 'erfansanat' ),
					'views'      => __( 'پربازدیدترین', 'erfansanat' ),
				),
			),
		);

		$config = $config[ $context ] ?? $config['projects'];

		/**
		 * Filters the facet configuration of a context.
		 *
		 * @param array  $config  Configuration.
		 * @param string $context Context name.
		 */
		return (array) apply_filters( 'erfan_sanat/filters/config', $config, $context );
	}

	/**
	 * Purchase-status options (وضعیت خرید).
	 *
	 * @return array<string, string>
	 */
	public static function purchase_statuses(): array {
		return array(
			'all'     => __( 'همه محصولات', 'erfansanat' ),
			'online'  => __( 'قابل خرید آنلاین', 'erfansanat' ),
			'inquiry' => __( 'نیازمند استعلام', 'erfansanat' ),
		);
	}

	/**
	 * Read + sanitise the active filters from any request array.
	 *
	 * @param array<string, mixed> $source Request data (defaults to `$_GET`).
	 * @return array<string, mixed>
	 */
	public static function from_request( array $source = array() ): array {
		if ( ! $source ) {
			$source = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filtering.
		}

		$filters = array();

		/* Scalars. */
		$scalars = array( 's', 'orderby', 'purchase', 'min_price', 'max_price' );

		foreach ( $scalars as $key ) {
			$value = isset( $source[ $key ] ) ? sanitize_text_field( wp_unslash( $source[ $key ] ) ) : '';

			if ( '' !== $value ) {
				$filters[ $key ] = $value;
			}
		}

		/* Terms: accept `key[]`, `key%5B%5D`, comma lists or a single value. */
		$taxonomies = array_merge( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY, 'product_cat' ), array( 'usage_countr' ) );

		$attributes = array( 'pa_voltage', 'pa_ip' );

		foreach ( array_merge( $taxonomies, $attributes ) as $key ) {
			$raw = $source[ $key ] ?? $source[ $key . '[]' ] ?? null;

			if ( null === $raw ) {
				continue;
			}

			if ( is_string( $raw ) ) {
				$raw = preg_split( '/[\s,|]+/', $raw ) ?: array();
			}

			$values = array_values( array_filter( array_map( static fn ( $item ): string => sanitize_text_field( wp_unslash( (string) $item ) ), (array) $raw ) ) );

			if ( $values ) {
				$filters[ $key ] = $values;
			}
		}

		/**
		 * Filters the parsed archive filters.
		 *
		 * @param array $filters Parsed filters.
		 * @param array $source  Raw request data.
		 */
		return (array) apply_filters( 'erfan_sanat/filters/parsed', $filters, $source );
	}

	/**
	 * Build the `WP_Query` arguments for a context + filters.
	 *
	 * @param string               $context Context name.
	 * @param array<string, mixed> $filters Active filters.
	 * @param int                  $page    Page number.
	 * @return array<string, mixed>
	 */
	public static function query_args( string $context, array $filters, int $page = 1 ): array {
		$config = self::context_config( $context );

		$args = array(
			'post_type'           => 'projects' === $context ? Schema::POST_TYPE_PROJECT : 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => (int) $config['per_page'],
			'paged'               => max( 1, $page ),
			'ignore_sticky_posts' => true,
		);

		if ( ! empty( $filters['s'] ) ) {
			$args['s'] = (string) $filters['s'];
		}

		$tax_query = array();

		foreach ( array_merge( (array) $config['taxonomies'], (array) ( $config['attributes'] ?? array() ) ) as $taxonomy ) {
			if ( empty( $filters[ $taxonomy ] ) || ! taxonomy_exists( (string) $taxonomy ) ) {
				continue;
			}

			$tax_query[] = array(
				'taxonomy'         => (string) $taxonomy,
				'field'            => 'slug',
				'terms'            => array_map( 'sanitize_title', (array) $filters[ $taxonomy ] ),
				'include_children' => true,
			);
		}

		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$meta_query = array();

		/* Usage facet: `usage_countr` stores project_type term IDs. */
		if ( ! empty( $filters['usage_countr'] ) ) {
			$usage = array( 'relation' => 'OR' );

			foreach ( (array) $filters['usage_countr'] as $id ) {
				if ( absint( $id ) <= 0 ) {
					continue;
				}

				$usage[] = array(
					'key'     => 'usage_countr',
					'value'   => '"' . absint( $id ) . '"',
					'compare' => 'LIKE',
				);
			}

			if ( count( $usage ) > 1 ) {
				$meta_query[] = $usage;
			}
		}

		if ( 'product' === $context && ! empty( $filters['purchase'] ) && 'all' !== $filters['purchase'] ) {
			$meta_query[] = 'online' === $filters['purchase']
				? array(
					'key'     => '_price',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				)
				: array(
					'relation' => 'OR',
					array(
						'key'     => '_price',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_price',
						'value'   => 0,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				);
		}

		if ( 'product' === $context && ( isset( $filters['min_price'] ) || isset( $filters['max_price'] ) ) ) {
			$min = self::price( $filters['min_price'] ?? '' );
			$max = self::price( $filters['max_price'] ?? '' );

			if ( '' !== $min || '' !== $max ) {
				$meta_query[] = array(
					'key'     => '_price',
					'type'    => 'NUMERIC',
					'compare' => 'BETWEEN',
					'value'   => array( '' !== $min ? (float) $min : 0, '' !== $max ? (float) $max : PHP_INT_MAX ),
				);
			}
		}

		if ( $meta_query ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$args = array_merge( $args, self::order_args( (string) ( $filters['orderby'] ?? '' ), $context ) );

		/**
		 * Filters the archive query arguments.
		 *
		 * @param array  $args    Query arguments.
		 * @param string $context Context name.
		 * @param array  $filters Active filters.
		 */
		return (array) apply_filters( 'erfan_sanat/filters/query_args', $args, $context, $filters );
	}

	/**
	 * Apply the URL filters onto an existing main query (AJAX-free path).
	 *
	 * Used by `Content\Projects` and `Commerce\Catalog` so a shared URL behaves
	 * identically with JavaScript disabled.
	 *
	 * @param \WP_Query            $query   Query to modify.
	 * @param string               $context Context name.
	 * @param array<string, mixed> $filters Filters.
	 */
	public static function apply_to_query( \WP_Query $query, string $context, array $filters = array() ): void {
		$filters = $filters ?: self::from_request();
		$args    = self::query_args( $context, $filters, 1 );

		foreach ( array( 'tax_query', 'meta_query', 's' ) as $key ) {
			if ( ! empty( $args[ $key ] ) ) {
				$query->set( $key, $args[ $key ] );
			}
		}

		if ( ! empty( $filters['s'] ) ) {
			$query->set( 's', (string) $filters['s'] );
		}
	}

	/**
	 * Render the result grid + pagination for a query.
	 *
	 * @param string    $context Context name.
	 * @param \WP_Query $query   Executed query.
	 * @return string
	 */
	public static function render_grid( string $context, \WP_Query $query ): string {
		if ( ! $query->have_posts() ) {
			return View::render(
				'parts/empty-state',
				array(
					'title'  => __( 'محصول یا پروژه‌ای یافت نشد', 'erfansanat' ),
					'text'   => __( 'فیلترها را ساده‌تر کنید یا با کارشناسان ما تماس بگیرید تا گزینهٔ مناسب پروژه‌ شما را پیشنهاد دهند.', 'erfansanat' ),
					'action' => array(
						'label' => __( 'استعلام و مشاورهٔ تخصصی', 'erfansanat' ),
						'url'   => erfan_quote_url(),
					),
				)
			);
		}

		$cards = self::render_cards( $context, $query, true );

		return View::render(
			'parts/archive-grid',
			array(
				'context' => $context,
				'html'    => $cards,
				'found'   => (int) $query->found_posts,
			)
		);
	}

	/**
	 * Render only the cards of a query (used by load-more).
	 *
	 * @param string    $context Context name.
	 * @param \WP_Query $query   Executed query.
	 * @param bool      $reset   Reset postdata afterwards.
	 * @return string
	 */
	public static function render_cards( string $context, \WP_Query $query, bool $reset = true ): string {
		$config = self::context_config( $context );
		$html   = '';

		while ( $query->have_posts() ) {
			$query->the_post();

			$html .= View::render(
				(string) $config['card'],
				array(
					'post_id' => (int) get_the_ID(),
					'context' => $context,
				)
			);
		}

		if ( $reset ) {
			wp_reset_postdata();
		}

		return $html;
	}

	/**
	 * Response payload shared by AJAX and (pre)rendered templates.
	 *
	 * @param string               $context Context.
	 * @param \WP_Query            $query   Executed query.
	 * @param array<string, mixed> $filters Filters.
	 * @param int                  $page    Page number.
	 * @return array<string, mixed>
	 */
	public static function response_data( string $context, \WP_Query $query, array $filters, int $page ): array {
		$config = self::context_config( $context );
		$found  = (int) $query->found_posts;
		$max    = (int) $query->max_num_pages;

		return array(
			'html'      => self::render_grid( $context, $query ),
			'count'     => $found,
			'countText' => self::count_text( $context, $found ),
			'page'      => $page,
			'paged'     => $page,
			'maxPages'  => $max,
			'hasMore'   => $page < $max,
			'isEmpty'   => 0 === $found,
			'baseUrl'   => (string) $config['archive'],
			'activeFilters' => self::active_filters( $context, $filters ),
		);
	}

	/**
	 * Persian counts: «تنوع محصول: 32 عدد» / «۲۴ پروژه».
	 *
	 * @param string $context Context.
	 * @param int    $found   Number of results.
	 */
	public static function count_text( string $context, int $found ): string {
		if ( 'product' === $context ) {
			return sprintf(
				/* translators: %s: number of products. */
				__( 'تنوع محصول: %s عدد', 'erfansanat' ),
				erfan_number( $found )
			);
		}

		return sprintf(
			/* translators: %s: number of projects. */
			__( '%s پروژه', 'erfansanat' ),
			erfan_number( $found )
		);
	}

	/**
	 * Human-readable list of the active filters (rendered as removable chips).
	 *
	 * @param string               $context Context.
	 * @param array<string, mixed> $filters Filters.
	 * @return array<int, array{key: string, value: string, label: string}>
	 */
	public static function active_filters( string $context, array $filters ): array {
		$active = array();
		$config = self::context_config( $context );

		$labels = array(
			Schema::TAX_PROJECT_TYPE => __( 'نوع پروژه', 'erfansanat' ),
			Schema::TAX_CITY         => __( 'شهر', 'erfansanat' ),
			'product_cat'            => __( 'دسته‌بندی', 'erfansanat' ),
			'pa_voltage'             => __( 'ولتاژ', 'erfansanat' ),
			'pa_ip'                  => __( 'درجه حفاظت', 'erfansanat' ),
			'usage_countr'           => __( 'کاربرد', 'erfansanat' ),
		);

		foreach ( $labels as $key => $label ) {
			if ( empty( $filters[ $key ] ) ) {
				continue;
			}

			foreach ( (array) $filters[ $key ] as $value ) {
				$display = self::term_label( (string) $value, $key );

				$active[] = array(
					'key'   => (string) $key,
					'value' => (string) $value,
					'label' => $label . ': ' . $display,
				);
			}
		}

		if ( ! empty( $filters['purchase'] ) && 'all' !== $filters['purchase'] ) {
			$statuses = self::purchase_statuses();

			$active[] = array(
				'key'   => 'purchase',
				'value' => (string) $filters['purchase'],
				'label' => __( 'وضعیت خرید', 'erfansanat' ) . ': ' . ( $statuses[ (string) $filters['purchase'] ] ?? '' ),
			);
		}

		if ( isset( $filters['min_price'] ) || isset( $filters['max_price'] ) ) {
			$active[] = array(
				'key'   => 'price',
				'value' => '',
				'label' => sprintf(
					/* translators: 1: minimum price, 2: maximum price. */
					__( 'قیمت: %1$s تا %2$s تومان', 'erfansanat' ),
					erfan_number( self::price( $filters['min_price'] ?? '' ) ?: 0 ),
					erfan_number( self::price( $filters['max_price'] ?? '' ) ?: 0 )
				),
			);
		}

		if ( ! empty( $filters['s'] ) ) {
			$active[] = array(
				'key'   => 's',
				'value' => (string) $filters['s'],
				'label' => __( 'جست‌وجو', 'erfansanat' ) . ': ' . (string) $filters['s'],
			);
		}

		/**
		 * Filters the active filter list.
		 *
		 * @param array  $active  Active filters.
		 * @param array  $filters Filters.
		 * @param string $context Context.
		 */
		return (array) apply_filters( 'erfan_sanat/filters/active', $active, $filters, $context );
	}

	/**
	 * Term label for a slug, ID or raw value.
	 *
	 * @param string $value Raw value.
	 * @param string $key   Filter key.
	 */
	public static function term_label( string $value, string $key ): string {
		if ( 'usage_countr' === $key ) {
			$term = get_term( absint( $value ), Schema::TAX_PROJECT_TYPE );

			return $term instanceof \WP_Term ? $term->name : $value;
		}

		if ( 'pa_voltage' === $key || 'pa_ip' === $key ) {
			$term = get_term_by( 'slug', sanitize_title( $value ), $key );

			return $term instanceof \WP_Term ? $term->name : $value;
		}

		$term = get_term_by( 'slug', $value, $key );

		return $term instanceof \WP_Term ? $term->name : $value;
	}

	/**
	 * Facet data for the sidebar.
	 *
	 * @param string               $context Context name.
	 * @param array<string, mixed> $filters Current filters (counts ignore self).
	 * @return array<string, mixed>
	 */
	public static function facets( string $context, array $filters = array() ): array {
		$config = self::context_config( $context );
		$facets = array();

		foreach ( (array) $config['taxonomies'] as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => (string) $taxonomy,
					'hide_empty' => true,
					'parent'     => 0,
					'number'     => 60,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);

			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}

			$facets[ $taxonomy ] = array_values( $terms );
		}

		foreach ( (array) ( $config['attributes'] ?? array() ) as $attribute ) {
			if ( ! taxonomy_exists( (string) $attribute ) ) {
				continue;
			}

			$terms = get_terms(
				array(
					'taxonomy'   => (string) $attribute,
					'hide_empty' => true,
					'number'     => 30,
					'orderby'    => 'name',
				)
			);

			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}

			$facets[ $attribute ] = array_values( $terms );
		}

		if ( 'product' === $context ) {
			$facets['usage_countr'] = self::usage_terms();
			$facets['price']        = self::price_bounds();
		}

		/**
		 * Filters the facet data.
		 *
		 * @param array  $facets  Facets.
		 * @param string $context Context.
		 * @param array  $filters Filters.
		 */
		return (array) apply_filters( 'erfan_sanat/filters/facets', $facets, $context, $filters );
	}

	/**
	 * project_type terms used by products (`usage_countr`).
	 *
	 * @return \WP_Term[]
	 */
	public static function usage_terms(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => Schema::TAX_PROJECT_TYPE,
				'hide_empty' => true,
				'number'     => 40,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);

		return is_wp_error( $terms ) ? array() : array_values( $terms );
	}

	/**
	 * Lowest and highest product price, for the range slider.
	 *
	 * @return array{min: int, max: int}
	 */
	public static function price_bounds(): array {
		global $wpdb;

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) AS min_price, MAX(CAST(pm.meta_value AS UNSIGNED)) AS max_price
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_price' AND pm.meta_value > 0 AND p.post_status = 'publish' AND p.post_type = %s",
				'product'
			)
		);

		$min = (int) ( $row->min_price ?? 0 );
		$max = (int) ( $row->max_price ?? 0 );

		if ( $min <= 0 || $max <= 0 ) {
			return array(
				'min' => 0,
				'max' => 0,
			);
		}

		/* Round outwards to a friendly step. */
		$step = 1000000;

		return array(
			'min' => (int) ( floor( $min / $step ) * $step ),
			'max' => (int) ( ceil( $max / $step ) * $step ),
		);
	}

	/**
	 * Order-by arguments for a sort key.
	 *
	 * @param string $orderby Sort key.
	 * @param string $context Context.
	 * @return array<string, mixed>
	 */
	public static function order_args( string $orderby, string $context ): array {
		switch ( $orderby ) {
			case 'price':
			case 'price-asc':
				return array(
					'meta_key' => '_price', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'ASC',
				);

			case 'price-desc':
				return array(
					'meta_key' => '_price', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
				);

			case 'best':
				return array(
					'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
				);

			case 'views':
				return array(
					'meta_key' => 'number-viewc', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
				);

			case 'popular':
				return array( 'orderby' => 'comment_count', 'order' => 'DESC' );

			case 'oldest':
				return array( 'orderby' => 'date', 'order' => 'ASC' );

			case 'title':
				return array( 'orderby' => 'title', 'order' => 'ASC' );

			case 'newest':
			default:
				return array( 'orderby' => 'date', 'order' => 'DESC' );
		}
	}

	/**
	 * Sanitise a price value (accepts Persian digits and separators).
	 *
	 * @param mixed $value Raw value.
	 * @return string Normalised numeric string or ''.
	 */
	private static function price( $value ): string {
		if ( is_array( $value ) ) {
			return '';
		}

		$value = erfan_fa_digits_to_latin( (string) $value );
		$value = str_replace( array( ',', '،', '٬', ' ', '٫' ), array( '', '', '', '', '.' ), $value );
		$value = preg_replace( '/[^0-9.]/', '', $value ) ?? '';

		return '' === $value ? '' : $value;
	}
}
