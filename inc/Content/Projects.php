<?php
/**
 * Projects post type presentation.
 *
 * Mirrors the live archive: a title, the `project_type` chip row, the city
 * filter, and cards that show the completion date, the excerpt, the rating, the
 * project type and the city.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

use ErfanSanat\Core\Module;
use ErfanSanat\Core\View;
use ErfanSanat\Data\Meta\ProjectMeta;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Archive integration for `projects`.
 */
final class Projects implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'pre_get_posts', array( $this, 'archive_query' ) );
		add_filter( 'get_the_archive_title', array( $this, 'archive_title' ), 10, 1 );
		add_filter( 'get_the_archive_description', array( $this, 'archive_description' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_head', array( $this, 'og_image' ), 5 );
		add_action( 'wp', array( $this, 'register_hooks' ), 20 );
	}

	/**
	 * Hooks that should only run on project requests.
	 */
	public function register_hooks(): void {
		if ( ! is_singular( Schema::POST_TYPE_PROJECT ) && ! is_post_type_archive( Schema::POST_TYPE_PROJECT ) && ! is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) ) ) {
			return;
		}

		add_filter( 'erfan_sanat/breadcrumbs', array( $this, 'breadcrumbs' ), 10, 1 );
	}

	/**
	 * Archive query: per-page, ordering, and the shared filters.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function archive_query( $query ): void {
		if ( ! $query instanceof \WP_Query || is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$is_archive = $query->is_post_type_archive( Schema::POST_TYPE_PROJECT ) || $query->is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) );

		if ( ! $is_archive ) {
			return;
		}

		$query->set( 'posts_per_page', (int) ( erfan_option( 'projects_per_page', 12 ) ?: 12 ) );
		$query->set( 'orderby', 'date' );
		$query->set( 'order', 'DESC' );

		$filters = ArchiveFilters::from_request();

		/* Search + explicit sorting arrive as query vars, so apply them always. */
		ArchiveFilters::apply_to_query( $query, 'projects', $filters );
	}

	/**
	 * Archive titles.
	 *
	 * @param string $title Default title.
	 */
	public function archive_title( string $title ): string {
		if ( is_post_type_archive( Schema::POST_TYPE_PROJECT ) ) {
			return __( 'پروژه‌ها', 'erfansanat' );
		}

		if ( is_tax( Schema::TAX_PROJECT_TYPE ) ) {
			return sprintf(
				/* translators: %s: project type name. */
				__( 'پروژه‌های %s', 'erfansanat' ),
				single_term_title( '', false )
			);
		}

		if ( is_tax( Schema::TAX_CITY ) ) {
			return sprintf(
				/* translators: %s: city name. */
				__( 'پروژه‌های اجراشده در %s', 'erfansanat' ),
				single_term_title( '', false )
			);
		}

		return $title;
	}

	/**
	 * Archive descriptions come from the term description when available.
	 *
	 * @param string $description Default description.
	 */
	public function archive_description( string $description ): string {
		if ( is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) ) ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term && '' !== trim( (string) $term->description ) ) {
				return wpautop( wp_kses_post( $term->description ) );
			}
		}

		return $description;
	}

	/**
	 * Extra body classes for projects requests.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( is_singular( Schema::POST_TYPE_PROJECT ) ) {
			$classes[] = 'is-project-single';
		}

		if ( is_post_type_archive( Schema::POST_TYPE_PROJECT ) ) {
			$classes[] = 'is-projects-archive';
		}

		if ( is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) ) ) {
			$classes[] = 'is-projects-tax';
		}

		return $classes;
	}

	/**
	 * Add the project's own Open Graph image.
	 */
	public function og_image(): void {
		if ( ! is_singular( Schema::POST_TYPE_PROJECT ) ) {
			return;
		}

		$project_id = (int) get_queried_object_id();
		$images     = ProjectMeta::gallery( $project_id, 6 );

		if ( ! $images ) {
			return;
		}

		foreach ( $images as $image_id ) {
			$url = wp_get_attachment_image_url( (int) $image_id, 'erfan-project-wide' );

			if ( ! $url ) {
				continue;
			}

			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( (string) $url ) );
		}

		printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );
	}

	/**
	 * Other projects in the same city («پروژه‌های مشابه در …»).
	 *
	 * @param int $project_id Project ID.
	 * @param int $limit      Number of projects.
	 * @return array<int, \WP_Post>
	 */
	public static function same_city_projects( int $project_id, int $limit = 4 ): array {
		$cities = get_the_terms( $project_id, Schema::TAX_CITY );

		if ( ! is_array( $cities ) || ! $cities ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => Schema::POST_TYPE_PROJECT,
				'posts_per_page' => $limit,
				'post_status'    => 'publish',
				'post__not_in'   => array( $project_id ),
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => Schema::TAX_CITY,
						'field'    => 'term_id',
						'terms'    => wp_list_pluck( $cities, 'term_id' ),
					),
				),
			)
		);

		/**
		 * Filters the same-city project list.
		 *
		 * @param \WP_Post[] $posts      Projects.
		 * @param int        $project_id Project ID.
		 */
		return (array) apply_filters( 'erfan_sanat/project/same_city', $posts, $project_id );
	}

	/**
	 * Previous/next project inside the same city (then globally).
	 *
	 * @param int $project_id Project ID.
	 * @return array{previous: ?\WP_Post, next: ?\WP_Post}
	 */
	public static function adjacent( int $project_id ): array {
		$previous = get_previous_post( true, '', Schema::TAX_CITY );
		$next     = get_next_post( true, '', Schema::TAX_CITY );

		if ( ! $previous instanceof \WP_Post ) {
			$previous = get_previous_post();
		}

		if ( ! $next instanceof \WP_Post ) {
			$next = get_next_post();
		}

		/**
		 * Filters the previous/next project links.
		 *
		 * @param array{previous: ?\WP_Post, next: ?\WP_Post} $links      Adjacent posts.
		 * @param int                                          $project_id Project ID.
		 */
		return (array) apply_filters(
			'erfan_sanat/project/adjacent',
			array(
				'previous' => $previous instanceof \WP_Post ? $previous : null,
				'next'     => $next instanceof \WP_Post ? $next : null,
			),
			$project_id
		);
	}

	/**
	 * Breadcrumb trail for project views.
	 *
	 * @param array<int, array{label: string, url: string}> $items Existing trail.
	 * @return array<int, array{label: string, url: string}>
	 */
	public function breadcrumbs( array $items ): array {
		$archive = array(
			'label' => __( 'پروژه‌ها', 'erfansanat' ),
			'url'   => erfan_archive_url( 'projects' ),
		);

		if ( is_singular( Schema::POST_TYPE_PROJECT ) ) {
			$project_id = (int) get_queried_object_id();

			$items = array_merge(
				$items,
				array( $archive ),
				self::spec_crumbs( $project_id ),
				array(
					array(
						'label' => get_the_title( $project_id ),
						'url'   => (string) get_permalink( $project_id ),
					),
				)
			);
		} elseif ( is_post_type_archive( Schema::POST_TYPE_PROJECT ) ) {
			$items[] = $archive;
		} else {
			$items[] = $archive;

			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				$items[] = array(
					'label' => $term->name,
					'url'   => (string) get_term_link( $term ),
				);
			}
		}

		return $items;
	}

	/**
	 * Spec-box rows for a project (used by the single template + preview).
	 *
	 * @param int $project_id Project ID.
	 * @return array<int, array{label: string, value: string, url?: string}>
	 */
	public static function card_data( int $project_id ): array {
		return array(
			'post_id'  => $project_id,
			'specs'    => ProjectMeta::spec_rows( $project_id ),
			'rating'   => (float) get_post_meta( $project_id, 'erfan_rating', true ),
			'views'    => ProjectMeta::related_products( $project_id, 1 ) ? true : false,
			'products' => ProjectMeta::related_products( $project_id, 4 ),
		);
	}

	/**
	 * Render a single project card.
	 *
	 * @param int    $project_id Project ID.
	 * @param string $size       Image size.
	 * @param bool   $horizontal Whether to render the row layout.
	 */
	public static function card( int $project_id, string $size = 'erfan-project-card', bool $horizontal = false ): string {
		return View::render(
			'parts/card-project',
			array(
				'post_id'    => $project_id,
				'size'       => $size,
				'horizontal' => $horizontal,
				'specs'      => ProjectMeta::spec_rows( $project_id ),
			)
		);
	}

	/**
	 * Category crumbs for a project (type → city when present).
	 *
	 * @param int $project_id Project ID.
	 * @return array<int, array{label: string, url: string}>
	 */
	private static function spec_crumbs( int $project_id ): array {
		$crumbs = array();

		$types = get_the_terms( $project_id, Schema::TAX_PROJECT_TYPE );

		if ( is_array( $types ) && $types ) {
			$crumbs[] = array(
				'label' => $types[0]->name,
				'url'   => (string) get_term_link( $types[0] ),
			);
		}

		return $crumbs;
	}
}
