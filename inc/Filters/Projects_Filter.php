<?php
/**
 * Native project filter engine (JetSmartFilters replacement).
 *
 * The filter is a plain HTML form first: it works without JavaScript, keeps
 * shareable URLs and is fully server rendered. The front-end script upgrades it
 * to instant filtering through the `esp/v1/projects` REST route, which reuses
 * exactly the same query builder and the same templates.
 *
 * Supported parameters:
 *   project_type  comma separated `project_type` slugs
 *   city          comma separated `city` slugs
 *   esp_order     newest | oldest | views | title
 *   s             free text search
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Filters;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Project_Repository;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Filters, counts and renders the project archive.
 */
final class Projects_Filter implements Bootable {

	/**
	 * Query variable holding the sort order.
	 */
	public const ORDER_VAR = 'esp_order';

	/**
	 * Projects per page in filtered archives.
	 */
	public const PER_PAGE = 12;

	/**
	 * REST namespace.
	 */
	public const REST_NAMESPACE = 'esp/v1';

	/**
	 * REST route for filtered results.
	 */
	public const REST_ROUTE = '/projects';

	/**
	 * Taxonomies that can be filtered.
	 *
	 * @return list<string>
	 */
	public static function filterable_taxonomies(): array {
		return array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY );
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'filters.projects';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'pre_get_posts', array( $this, 'filter_main_query' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Filtering happens on `pre_get_posts` and on the REST route.
	}

	/* ---------------------------------------------------------------------
	 * Request parsing
	 * ------------------------------------------------------------------ */

	/**
	 * Sanitised filter parameters of the current request.
	 *
	 * @param array<string, mixed>|null $source Optional source array instead of `$_GET`.
	 *
	 * @return array<string, mixed>
	 */
	public static function params( ?array $source = null ): array {
		$source ??= $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filtering of public archives.

		$params = array(
			'project_type' => array(),
			'city'         => array(),
			'order'        => 'newest',
			'search'       => '',
			'paged'        => 1,
		);

		foreach ( self::filterable_taxonomies() as $taxonomy ) {
			$raw = $source[ $taxonomy ] ?? '';

			if ( is_array( $raw ) ) {
				$raw = implode( ',', array_map( 'strval', $raw ) );
			}

			$params[ $taxonomy ] = self::parse_slugs( (string) $raw );
		}

		// Every scalar parameter is read through a scalar check: a crafted
		// request (`?esp_order[]=x`) must never reach a string cast.
		$raw_order = $source[ self::ORDER_VAR ] ?? '';

		if ( is_scalar( $raw_order ) ) {
			$order = sanitize_key( wp_unslash( (string) $raw_order ) );

			if ( array_key_exists( $order, self::order_options() ) ) {
				$params['order'] = $order;
			}
		}

		$raw_search = $source['s'] ?? '';

		if ( is_scalar( $raw_search ) ) {
			$params['search'] = sanitize_text_field( wp_unslash( (string) $raw_search ) );
		}

		$raw_paged = $source['paged'] ?? 1;

		if ( is_scalar( $raw_paged ) ) {
			$params['paged'] = max( 1, absint( $raw_paged ) );
		}

		/**
		 * Filters the parsed project filter parameters.
		 *
		 * @param array<string, mixed> $params Parsed parameters.
		 */
		return (array) apply_filters( 'erfansanat/projects/filter_params', $params );
	}

	/**
	 * Split a comma separated parameter into unique, sanitised slugs.
	 *
	 * @param string $value Raw parameter value.
	 *
	 * @return list<string>
	 */
	private static function parse_slugs( string $value ): array {
		$value = trim( $value );

		if ( '' === $value ) {
			return array();
		}

		// Slugs may arrive percent encoded in a shareable URL.
		$value = rawurldecode( $value );

		$slugs = array_filter( array_map( 'sanitize_title', preg_split( '/[,\s]+/', $value, -1, PREG_SPLIT_NO_EMPTY ) ?: array() ) );

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Sort options exposed by the filter UI.
	 *
	 * @return array<string, string>
	 */
	public static function order_options(): array {
		return array(
			'newest' => __( 'جدیدترین', 'erfansanat-pro' ),
			'oldest' => __( 'قدیمی‌ترین', 'erfansanat-pro' ),
			'views'  => __( 'پربازدیدترین', 'erfansanat-pro' ),
			'title'  => __( 'الفبایی', 'erfansanat-pro' ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Query building
	 * ------------------------------------------------------------------ */

	/**
	 * Tax query clauses produced by the given parameters.
	 *
	 * @param array<string, mixed> $params Filter parameters.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function tax_query_clauses( array $params ): array {
		$clauses = array();

		foreach ( self::filterable_taxonomies() as $taxonomy ) {
			$slugs = (array) ( $params[ $taxonomy ] ?? array() );

			if ( array() === $slugs ) {
				continue;
			}

			$clauses[] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'slug',
				'terms'            => array_map( 'strval', $slugs ),
				'operator'         => 'IN',
				'include_children' => is_taxonomy_hierarchical( $taxonomy ),
			);
		}

		if ( count( $clauses ) > 1 ) {
			$clauses['relation'] = 'AND';
		}

		return $clauses;
	}

	/**
	 * Build the WP_Query arguments implied by the parameters.
	 *
	 * @param array<string, mixed> $params Filter parameters.
	 * @param array<string, mixed> $base   Base arguments.
	 *
	 * @return array<string, mixed>
	 */
	public static function query_args( array $params, array $base = array() ): array {
		$args = array_merge(
			Project_Repository::default_query_args(),
			array(
				'posts_per_page' => self::PER_PAGE,
				'paged'          => (int) ( $params['paged'] ?? 1 ),
			),
			$base
		);

		$clauses = self::tax_query_clauses( $params );

		if ( array() !== $clauses ) {
			$args['tax_query'] = $clauses; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( '' !== (string) ( $params['search'] ?? '' ) ) {
			$args['s'] = (string) $params['search'];
		}

		switch ( (string) ( $params['order'] ?? 'newest' ) ) {
			case 'oldest':
				$args['orderby'] = 'date';
				$args['order']   = 'ASC';
				break;

			case 'views':
				$args['meta_key'] = Schema::M_VIEWS; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				break;

			case 'title':
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;

			default:
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;
		}

		/**
		 * Filters the project archive query arguments.
		 *
		 * @param array<string, mixed> $args   Query arguments.
		 * @param array<string, mixed> $params Filter parameters.
		 */
		return (array) apply_filters( 'erfansanat/projects/filter_query_args', $args, $params );
	}

	/**
	 * Apply the filter parameters to the main project query.
	 *
	 * @param \WP_Query $query Query being prepared.
	 */
	public function filter_main_query( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$is_archive = $query->is_post_type_archive( Schema::POST_TYPE_PROJECT );
		$is_tax     = $query->is_tax( self::filterable_taxonomies() );

		if ( ! $is_archive && ! $is_tax ) {
			return;
		}

		$params = self::params();

		if ( $is_tax ) {
			// Keep the archive's own term constraint and merge ours with it.
			$existing = $query->get( 'tax_query' );
			$existing = is_array( $existing ) ? $existing : array();
			$ours     = self::tax_query_clauses( $params );

			if ( array() !== $ours ) {
				if ( array() !== $existing ) {
					$existing['relation'] = 'AND';
					$ours                 = array_merge( $existing, $ours );
				}

				$query->set( 'tax_query', $ours ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			}
		} else {
			$ours = self::tax_query_clauses( $params );

			if ( array() !== $ours ) {
				$query->set( 'tax_query', $ours ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			}
		}

		if ( '' !== (string) $params['search'] ) {
			$query->set( 's', (string) $params['search'] );
		}

		$query->set( 'posts_per_page', self::PER_PAGE );

		switch ( (string) $params['order'] ) {
			case 'oldest':
				$query->set( 'orderby', 'date' );
				$query->set( 'order', 'ASC' );
				break;

			case 'views':
				$query->set( 'meta_key', Schema::M_VIEWS );
				$query->set( 'orderby', 'meta_value_num' );
				$query->set( 'order', 'DESC' );
				break;

			case 'title':
				$query->set( 'orderby', 'title' );
				$query->set( 'order', 'ASC' );
				break;

			default:
				$query->set( 'orderby', 'date' );
				$query->set( 'order', 'DESC' );
				break;
		}
	}

	/* ---------------------------------------------------------------------
	 * Facets
	 * ------------------------------------------------------------------ */

	/**
	 * Term options of a taxonomy with live counts.
	 *
	 * Counts are computed with every *other* filter applied, which is the
	 * expected faceted-search behaviour: choosing a city does not zero out the
	 * project types that are still reachable.
	 *
	 * @param string               $taxonomy Taxonomy slug.
	 * @param array<string, mixed> $params   Filter parameters.
	 *
	 * @return list<array{id: int, slug: string, name: string, count: int, selected: bool}>
	 */
	public static function term_options( string $taxonomy, array $params ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) || array() === $terms ) {
			return array();
		}

		$counts   = self::term_counts( $taxonomy, $params );
		$selected = array_map( 'strval', (array) ( $params[ $taxonomy ] ?? array() ) );
		$options  = array();

		foreach ( $terms as $term ) {
			$options[] = array(
				'id'       => (int) $term->term_id,
				'slug'     => (string) $term->slug,
				'name'     => (string) $term->name,
				'count'    => (int) ( $counts[ $term->term_id ] ?? 0 ),
				'selected' => in_array( (string) $term->slug, $selected, true ),
			);
		}

		return $options;
	}

	/**
	 * Number of matching projects per term of a taxonomy.
	 *
	 * @param string               $taxonomy Taxonomy slug to count.
	 * @param array<string, mixed> $params   Filter parameters.
	 *
	 * @return array<int, int> Term ID => count.
	 */
	public static function term_counts( string $taxonomy, array $params ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		// Count with every filter except the one being counted.
		$scoped = $params;
		$scoped[ $taxonomy ] = array();
		$scoped['paged']     = 1;

		$query = new \WP_Query(
			array_merge(
				self::query_args(
					$scoped,
					array(
						'fields'         => 'ids',
						'posts_per_page' => -1,
						'no_found_rows'  => true,
					)
				)
			)
		);

		$ids = array_map( 'intval', $query->posts );

		if ( array() === $ids ) {
			return array();
		}

		$relationships = wp_get_object_terms(
			$ids,
			$taxonomy,
			array(
				'fields' => 'all_with_object_id',
			)
		);

		if ( is_wp_error( $relationships ) ) {
			return array();
		}

		$counts = array();

		foreach ( $relationships as $relationship ) {
			$term_id = (int) $relationship->term_id;

			$counts[ $term_id ] = ( $counts[ $term_id ] ?? 0 ) + 1;
		}

		return $counts;
	}

	/* ---------------------------------------------------------------------
	 * URLs and active filters
	 * ------------------------------------------------------------------ */

	/**
	 * Current archive URL with filter parameters applied.
	 *
	 * @param array<string, mixed> $overrides Parameters to merge in; an empty
	 *                                        array value removes a parameter.
	 *
	 * @return string
	 */
	public static function results_url( array $overrides = array() ): string {
		$params = self::params();

		$query = array(
			'project_type'  => $params['project_type'],
			'city'          => $params['city'],
			self::ORDER_VAR => $params['order'],
			's'             => $params['search'],
			'paged'         => $params['paged'],
		);

		foreach ( $overrides as $key => $value ) {
			$query[ $key ] = $value;
		}

		// Slugs travel as a single comma separated value inside a shareable URL.
		$query['project_type'] = implode( ',', array_map( 'strval', (array) $query['project_type'] ) );
		$query['city']         = implode( ',', array_map( 'strval', (array) $query['city'] ) );

		$cleaned = array();

		foreach ( $query as $key => $value ) {
			$value = is_scalar( $value ) ? (string) $value : '';

			if ( '' === $value ) {
				continue;
			}

			// Defaults are omitted so the canonical archive URL stays clean.
			if ( self::ORDER_VAR === $key && 'newest' === $value ) {
				continue;
			}

			if ( 'paged' === $key && '1' === $value ) {
				continue;
			}

			$cleaned[ $key ] = $value;
		}

		$base = self::archive_base_url();

		return '' === $base ? '' : add_query_arg( $cleaned, $base );
	}

	/**
	 * Canonical, unfiltered URL of the projects archive.
	 */
	public static function archive_base_url(): string {
		$base = get_post_type_archive_link( Schema::POST_TYPE_PROJECT );

		if ( ! is_string( $base ) || '' === $base ) {
			$base = home_url( '/' );
		}

		/**
		 * Filters the base URL used to build filter links.
		 *
		 * @param string $base Base URL.
		 */
		return (string) apply_filters( 'erfansanat/projects/filter_base_url', $base );
	}

	/**
	 * Human readable chips of the active filters, each with a removal link.
	 *
	 * @return list<array{label: string, value: string, url: string}>
	 */
	public static function active_filters(): array {
		$params = self::params();
		$chips  = array();

		foreach ( self::filterable_taxonomies() as $taxonomy ) {
			$slugs = (array) $params[ $taxonomy ];

			if ( array() === $slugs ) {
				continue;
			}

			foreach ( $slugs as $slug ) {
				$term = get_term_by( 'slug', (string) $slug, $taxonomy );

				if ( ! $term instanceof \WP_Term ) {
					continue;
				}

				$remaining = array_values( array_diff( $slugs, array( $slug ) ) );

				$chips[] = array(
					'label' => $term->name,
					'value' => $taxonomy,
					'url'   => self::results_url( array( $taxonomy => $remaining ) ),
				);
			}
		}

		if ( '' !== (string) $params['search'] ) {
			$chips[] = array(
				'label' => sprintf( /* translators: %s: search phrase. */ __( 'جستجو: %s', 'erfansanat-pro' ), (string) $params['search'] ),
				'value' => 's',
				'url'   => self::results_url( array( 's' => '' ) ),
			);
		}

		return $chips;
	}

	/**
	 * Number of active filters.
	 *
	 * @return int
	 */
	public static function active_count(): int {
		return count( self::active_filters() );
	}

	/* ---------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------ */

	/**
	 * Register the filtered results route.
	 */
	public function register_rest_route(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_projects' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'project_type' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'city'         => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					self::ORDER_VAR => array(
						'type'    => 'string',
						'required' => false,
						'enum'    => array_keys( self::order_options() ),
					),
					's'            => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'paged'        => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
				),
			)
		);
	}

	/**
	 * Answer with rendered project cards and refreshed facet counts.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 */
	public function rest_projects( \WP_REST_Request $request ): \WP_REST_Response {
		$params = self::params(
			array(
				'project_type'  => (string) $request->get_param( 'project_type' ),
				'city'          => (string) $request->get_param( 'city' ),
				self::ORDER_VAR => (string) $request->get_param( self::ORDER_VAR ),
				's'             => (string) $request->get_param( 's' ),
				'paged'         => (int) $request->get_param( 'paged' ),
			)
		);

		$query = Project_Repository::query( self::query_args( $params ) );

		// The response mirrors `template-parts/projects/archive.php` exactly —
		// the card grid plus its pagination — so the client can swap the whole
		// results container without special cases.
		ob_start();

		if ( $query->have_posts() ) {
			echo '<div class="esp-grid esp-grid--3" data-esp-cards>';

			while ( $query->have_posts() ) {
				$query->the_post();

				$card = Project_Repository::card( (int) get_the_ID() );

				if ( null !== $card ) {
					Theme::render( 'projects/card', array( 'card' => $card ) );
				}
			}

			echo '</div>';

			wp_reset_postdata();

			Theme::render(
				'parts/pagination',
				array(
					'query'  => $query,
					'params' => $params,
					'base'   => self::archive_base_url(),
				)
			);
		} else {
			Theme::render( 'projects/no-results', array( 'search' => (string) $params['search'] ) );
		}

		$html = (string) ob_get_clean();

		$counts = array();

		foreach ( self::filterable_taxonomies() as $taxonomy ) {
			$counts[ $taxonomy ] = self::term_counts( $taxonomy, $params );
		}

		return new \WP_REST_Response(
			array(
				'html'      => $html,
				'found'     => (int) $query->found_posts,
				'maxPages'  => (int) $query->max_num_pages,
				'page'      => (int) $params['paged'],
				'counts'    => $counts,
				'activeCount' => self::active_count(),
				'resultsUrl'  => self::results_url(),
			),
			200
		);
	}
}
