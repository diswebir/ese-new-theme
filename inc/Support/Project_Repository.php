<?php
/**
 * Data access layer for the `projects` content type.
 *
 * Templates never touch meta keys directly: they ask the repository for a
 * prepared array. This keeps every legacy key (including the misspelled
 * `foure-image` and the array shaped relations) in exactly one place.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Setup\Image_Sizes;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and shapes project data for the front end.
 */
final class Project_Repository implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'support.project-repository';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Pure data access: no hooks.
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Nothing to boot.
	}

	/* ---------------------------------------------------------------------
	 * Collections
	 * ------------------------------------------------------------------ */

	/**
	 * Default arguments of any project query rendered by the theme.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_query_args(): array {
		return array(
			'post_type'              => Schema::POST_TYPE_PROJECT,
			'post_status'            => 'publish',
			'posts_per_page'         => 12,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
			'no_found_rows'          => false,
		);
	}

	/**
	 * Run a project query with theme defaults applied.
	 *
	 * @param array<string, mixed> $args WP_Query arguments to override.
	 */
	public static function query( array $args = array() ): \WP_Query {
		/**
		 * Filters the arguments of a project query before it runs.
		 *
		 * @param array<string, mixed> $args Prepared arguments.
		 */
		$args = (array) apply_filters( 'erfansanat/projects/query_args', array_merge( self::default_query_args(), $args ) );

		return new \WP_Query( $args );
	}

	/**
	 * Related projects, sharing a project type or a city.
	 *
	 * @param int $project_id Current project.
	 * @param int $limit      Maximum number of projects.
	 *
	 * @return list<int> Project IDs, current project excluded.
	 */
	public static function related_project_ids( int $project_id, int $limit = 4 ): array {
		if ( $project_id <= 0 || $limit <= 0 ) {
			return array();
		}

		$tax_query = array(
			'relation' => 'OR',
		);

		$type_ids = wp_get_post_terms( $project_id, Schema::TAX_PROJECT_TYPE, array( 'fields' => 'ids' ) );
		$city_ids = wp_get_post_terms( $project_id, Schema::TAX_CITY, array( 'fields' => 'ids' ) );

		if ( is_array( $type_ids ) && array() !== $type_ids ) {
			$tax_query[] = array(
				'taxonomy' => Schema::TAX_PROJECT_TYPE,
				'field'    => 'term_id',
				'terms'    => array_map( 'intval', $type_ids ),
			);
		}

		if ( is_array( $city_ids ) && array() !== $city_ids ) {
			$tax_query[] = array(
				'taxonomy' => Schema::TAX_CITY,
				'field'    => 'term_id',
				'terms'    => array_map( 'intval', $city_ids ),
			);
		}

		if ( count( $tax_query ) === 1 ) {
			// No terms assigned: fall back to the newest projects.
			$tax_query = array();
		}

		$query = self::query(
			array(
				'posts_per_page' => $limit,
				'post__not_in'   => array( $project_id ),
				'fields'         => 'ids',
				'orderby'        => 'rand',
				'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'no_found_rows'  => true,
			)
		);

		/**
		 * Filters the related projects of a project.
		 *
		 * @param list<int> $ids        Related project IDs.
		 * @param int       $project_id Current project ID.
		 * @param int       $limit      Requested limit.
		 */
		return (array) apply_filters(
			'erfansanat/projects/related_ids',
			array_map( 'intval', $query->posts ),
			$project_id,
			$limit
		);
	}

	/**
	 * Projects that reference a product, using the `project-ids` product meta.
	 *
	 * @param int $product_id WooCommerce product ID.
	 * @param int $limit      Maximum number of projects.
	 *
	 * @return list<int>
	 */
	public static function project_ids_for_product( int $product_id, int $limit = 6 ): array {
		$ids = Meta::ids( $product_id, Schema::M_PRODUCT_PROJECT_IDS );

		return array_slice( array_values( array_filter( $ids, static fn( int $id ): bool => 'publish' === get_post_status( $id ) ) ), 0, max( 0, $limit ) );
	}

	/* ---------------------------------------------------------------------
	 * Single project
	 * ------------------------------------------------------------------ */

	/**
	 * Everything a project card needs, prepared and escaped-ready.
	 *
	 * @param int|null $project_id Project ID; defaults to the current post.
	 *
	 * @return array<string, mixed>|null Null when the project does not exist.
	 */
	public static function card( ?int $project_id = null ): ?array {
		$project_id = $project_id ?? (int) get_the_ID();

		if ( $project_id <= 0 || Schema::POST_TYPE_PROJECT !== get_post_type( $project_id ) ) {
			return null;
		}

		$thumbnail_id = (int) get_post_thumbnail_id( $project_id );

		return array(
			'id'          => $project_id,
			'title'       => get_the_title( $project_id ),
			'permalink'   => (string) get_permalink( $project_id ),
			'excerpt'     => get_the_excerpt( $project_id ),
			'thumbnail'   => $thumbnail_id > 0
				? (string) wp_get_attachment_image(
					$thumbnail_id,
					Image_Sizes::PROJECT_CARD,
					false,
					array(
						'class'    => 'esp-card__image',
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				)
				: '',
			'finish_time' => Meta::string( $project_id, Schema::M_PROJECT_FINISH_TIME ),
			'city'        => self::term_names( $project_id, Schema::TAX_CITY ),
			'type'        => self::term_names( $project_id, Schema::TAX_PROJECT_TYPE ),
			'views'       => Meta::views( $project_id ),
			'products'    => self::related_product_ids( $project_id ),
		);
	}

	/**
	 * Prepared gallery of a project.
	 *
	 * Order: featured image, then `second-image` … `six-image`, de-duplicated.
	 *
	 * @param int|null $project_id Project ID; defaults to the current post.
	 * @param string   $size       Image size to use for the slides.
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function gallery( ?int $project_id = null, string $size = Image_Sizes::PROJECT_GALLERY ): array {
		$project_id = $project_id ?? (int) get_the_ID();
		$images     = array();

		foreach ( Meta::project_gallery_ids( $project_id ) as $attachment_id ) {
			$image = wp_get_attachment_image_src( $attachment_id, $size );

			if ( ! is_array( $image ) ) {
				continue;
			}

			$full = wp_get_attachment_image_src( $attachment_id, 'full' );

			$images[] = array(
				'id'        => $attachment_id,
				'src'       => (string) $image[0],
				'width'     => (int) $image[1],
				'height'    => (int) $image[2],
				'full'      => is_array( $full ) ? (string) $full[0] : (string) $image[0],
				'alt'       => (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
				'caption'   => wp_get_attachment_caption( $attachment_id ),
				'thumbnail' => (string) wp_get_attachment_image_url( $attachment_id, Image_Sizes::PROJECT_CARD ),
			);
		}

		/**
		 * Filters the prepared gallery of a project.
		 *
		 * @param list<array<string, mixed>> $images     Gallery images.
		 * @param int                        $project_id Project ID.
		 */
		return (array) apply_filters( 'erfansanat/projects/gallery', $images, $project_id );
	}

	/**
	 * Related WooCommerce products of a project.
	 *
	 * Reads `mortabet_mahsole_2` (array of product IDs), keeps the stored order
	 * and drops anything that is no longer a published product.
	 *
	 * @param int $project_id Project ID.
	 *
	 * @return list<int> Product IDs.
	 */
	public static function related_product_ids( int $project_id ): array {
		$ids = Meta::ids( $project_id, Schema::M_PROJECT_RELATED_PRODUCTS );

		if ( array() === $ids ) {
			return array();
		}

		$valid = array();

		foreach ( $ids as $id ) {
			if ( 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
				$valid[] = $id;
			}
		}

		/**
		 * Filters the related products of a project.
		 *
		 * @param list<int> $valid      Product IDs.
		 * @param int       $project_id Project ID.
		 */
		return (array) apply_filters( 'erfansanat/projects/related_product_ids', $valid, $project_id );
	}

	/**
	 * Names of the terms of a project in a taxonomy.
	 *
	 * @param int    $project_id Project ID.
	 * @param string $taxonomy   Taxonomy slug.
	 *
	 * @return list<string>
	 */
	public static function term_names( int $project_id, string $taxonomy ): array {
		$terms = get_the_terms( $project_id, $taxonomy );

		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values( array_map( static fn( \WP_Term $term ): string => $term->name, $terms ) );
	}

	/**
	 * Terms of a project prepared for rendering (name + link).
	 *
	 * @param int    $project_id Project ID.
	 * @param string $taxonomy   Taxonomy slug.
	 *
	 * @return list<array{id: int, name: string, link: string, slug: string}>
	 */
	public static function term_links( int $project_id, string $taxonomy ): array {
		$terms = get_the_terms( $project_id, $taxonomy );

		if ( ! is_array( $terms ) ) {
			return array();
		}

		$prepared = array();

		foreach ( $terms as $term ) {
			$link = get_term_link( $term );

			$prepared[] = array(
				'id'   => (int) $term->term_id,
				'name' => $term->name,
				'link' => is_wp_error( $link ) ? '' : (string) $link,
				'slug' => $term->slug,
			);
		}

		return $prepared;
	}

	/**
	 * Technical specification rows of a project.
	 *
	 * The legacy site stored the delivery time and the classification terms as
	 * the specification list of a project; this method shapes them together so
	 * the single project template renders one consistent table.
	 *
	 * @param int $project_id Project ID.
	 *
	 * @return list<array{label: string, value: string}>
	 */
	public static function specifications( int $project_id ): array {
		$rows = array();

		$finish_time = Meta::string( $project_id, Schema::M_PROJECT_FINISH_TIME );

		if ( '' !== $finish_time ) {
			$rows[] = array(
				'label' => __( 'زمان تحویل', 'erfansanat-pro' ),
				'value' => $finish_time,
			);
		}

		$type_names = self::term_names( $project_id, Schema::TAX_PROJECT_TYPE );

		if ( array() !== $type_names ) {
			$rows[] = array(
				'label' => __( 'نوع پروژه', 'erfansanat-pro' ),
				'value' => implode( '، ', $type_names ),
			);
		}

		$city_names = self::term_names( $project_id, Schema::TAX_CITY );

		if ( array() !== $city_names ) {
			$rows[] = array(
				'label' => __( 'شهر اجرا', 'erfansanat-pro' ),
				'value' => implode( '، ', $city_names ),
			);
		}

		$rows[] = array(
			'label' => __( 'تعداد بازدید', 'erfansanat-pro' ),
			'value' => number_format_i18n( Meta::views( $project_id ) ),
		);

		/**
		 * Filters the specification rows of a project.
		 *
		 * @param list<array{label: string, value: string}> $rows       Specification rows.
		 * @param int                                       $project_id Project ID.
		 */
		return (array) apply_filters( 'erfansanat/projects/specifications', $rows, $project_id );
	}
}
