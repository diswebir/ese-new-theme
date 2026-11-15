<?php
/**
 * Project meta.
 *
 * Registers and reads the exact production keys:
 *   second-image, three-image, foure-image, five-image, six-image,
 *   finish-pro-time, mortabet_mahsole_2 (array of WooCommerce product IDs).
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Meta;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Project fields + accessors.
 */
final class ProjectMeta implements Module {

	/**
	 * Gallery keys, in display order. `foure-image` keeps the historical typo.
	 */
	public const GALLERY_KEYS = array( 'second-image', 'three-image', 'foure-image', 'five-image', 'six-image' );

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 15 );
		add_filter( 'rest_prepare_projects', array( $this, 'rest_fields' ), 10, 2 );
	}

	/**
	 * Register the project meta keys.
	 */
	public function register_meta(): void {
		$keys = array_merge(
			Schema::project(),
			Schema::shared(),
			array(
				'project_executor' => array( 'format' => 'text' ),
				'project_customer' => array( 'format' => 'text' ),
				'project_address'  => array( 'format' => 'text' ),
				'erfan_rating'     => array( 'format' => 'text' ),
				'erfan_noindex'    => array( 'format' => 'text' ),
			)
		);

		foreach ( $keys as $key => $definition ) {
			register_post_meta(
				Schema::POST_TYPE_PROJECT,
				(string) $key,
				array(
					'type'              => Schema::storage_type( (string) $key ),
					'description'       => (string) ( $definition['description'] ?? '' ),
					'single'            => true,
					'sanitize_callback' => static fn ( $value ) => Schema::sanitize( (string) $key, $value ),
					'auth_callback'     => static fn () => current_user_can( 'edit_posts' ),
					'show_in_rest'      => Schema::rest_schema( (string) $key ),
				)
			);
		}
	}

	/**
	 * Expose the derived data (gallery, related products) over REST.
	 *
	 * @param \WP_REST_Response $response Response object.
	 * @param \WP_Post          $post     Project post.
	 * @return \WP_REST_Response
	 */
	public function rest_fields( $response, $post ): \WP_REST_Response {
		if ( ! $response instanceof \WP_REST_Response || ! $post instanceof \WP_Post ) {
			return $response;
		}

		$response->data['erfan'] = array(
			'gallery'          => self::gallery( (int) $post->ID ),
			'related_products' => wp_list_pluck( self::related_products( (int) $post->ID, 12 ), 'ID' ),
			'finish_time'      => self::finish_time_iso( (int) $post->ID ),
			'views'            => Views::get( (int) $post->ID ),
		);

		return $response;
	}

	/**
	 * Gallery attachment IDs for a project (featured image first).
	 *
	 * @param int $project_id Project ID.
	 * @param int $limit      Optional maximum number of images.
	 * @return int[]
	 */
	public static function gallery( int $project_id, int $limit = 0 ): array {
		$ids = array();

		$featured = (int) get_post_thumbnail_id( $project_id );

		if ( $featured > 0 ) {
			$ids[] = $featured;
		}

		foreach ( self::GALLERY_KEYS as $key ) {
			$value = get_post_meta( $project_id, $key, true );

			foreach ( self::to_ids( $value ) as $id ) {
				$ids[] = $id;
			}
		}

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( $limit > 0 ) {
			$ids = array_slice( $ids, 0, $limit );
		}

		/**
		 * Filters a project's gallery.
		 *
		 * @param int[] $ids        Attachment IDs.
		 * @param int   $project_id Project ID.
		 */
		return (array) apply_filters( 'erfan_sanat/project/gallery', $ids, $project_id );
	}

	/**
	 * Products used in a project (`mortabet_mahsole_2`), in stored order.
	 *
	 * @param int $project_id Project ID.
	 * @param int $limit      Maximum products.
	 * @return \WP_Post[]
	 */
	public static function related_products( int $project_id, int $limit = 8 ): array {
		$ids = self::to_ids( get_post_meta( $project_id, 'mortabet_mahsole_2', true ) );

		if ( ! $ids ) {
			return array();
		}

		if ( $limit > 0 ) {
			$ids = array_slice( $ids, 0, $limit );
		}

		$posts = get_posts(
			array(
				'post_type'      => 'product',
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
				'post_status'    => array( 'publish', 'private' ),
			)
		);

		/**
		 * Filters the products attached to a project.
		 *
		 * @param \WP_Post[] $posts      Product posts.
		 * @param int        $project_id Project ID.
		 */
		return (array) apply_filters( 'erfan_sanat/project/related_products', $posts, $project_id );
	}

	/**
	 * Completion date, formatted in Jalali for display.
	 *
	 * @param int    $project_id Project ID.
	 * @param string $format     Jalali format tokens.
	 */
	public static function finish_time( int $project_id, string $format = 'j F Y' ): string {
		$raw = trim( (string) get_post_meta( $project_id, 'finish-pro-time', true ) );

		if ( '' === $raw || str_starts_with( $raw, '0000' ) ) {
			return '';
		}

		return erfan_jalali_date( $raw, $format );
	}

	/**
	 * Completion date as ISO 8601 (for schema + `<time>`).
	 *
	 * @param int $project_id Project ID.
	 */
	public static function finish_time_iso( int $project_id ): string {
		$raw = trim( (string) get_post_meta( $project_id, 'finish-pro-time', true ) );

		if ( '' === $raw || str_starts_with( $raw, '0000' ) ) {
			return '';
		}

		$timestamp = strtotime( $raw );

		return false === $timestamp ? '' : gmdate( 'c', $timestamp );
	}

	/**
	 * Executive contractor for a project.
	 *
	 * @param int $project_id Project ID.
	 */
	public static function executor( int $project_id ): string {
		$executor = trim( (string) get_post_meta( $project_id, 'project_executor', true ) );

		return '' !== $executor ? $executor : (string) erfan_company( 'legal_name' );
	}

	/**
	 * Client / employer of a project.
	 *
	 * @param int $project_id Project ID.
	 */
	public static function customer( int $project_id ): string {
		return trim( (string) get_post_meta( $project_id, 'project_customer', true ) );
	}

	/**
	 * Site address of the project.
	 *
	 * @param int $project_id Project ID.
	 */
	public static function address( int $project_id ): string {
		return trim( (string) get_post_meta( $project_id, 'project_address', true ) );
	}

	/**
	 * Spec box rows: نوع پروژه، محل اجرا، تاریخ تکمیل، مجری، کارفرما.
	 *
	 * @param int $project_id Project ID.
	 * @return array<int, array{key: string, label: string, value: string, url?: string}>
	 */
	public static function spec_rows( int $project_id ): array {
		$rows = array();

		$types = get_the_terms( $project_id, Schema::TAX_PROJECT_TYPE );

		if ( is_array( $types ) && $types ) {
			$rows[] = array(
				'key'   => Schema::TAX_PROJECT_TYPE,
				'label' => __( 'نوع پروژه', 'erfansanat' ),
				'value' => implode( '، ', wp_list_pluck( $types, 'name' ) ),
				'url'   => (string) get_term_link( $types[0] ),
			);
		}

		$cities = get_the_terms( $project_id, Schema::TAX_CITY );

		if ( is_array( $cities ) && $cities ) {
			$rows[] = array(
				'key'   => Schema::TAX_CITY,
				'label' => __( 'محل اجرای پروژه', 'erfansanat' ),
				'value' => implode( '، ', wp_list_pluck( $cities, 'name' ) ),
				'url'   => (string) get_term_link( $cities[0] ),
			);
		}

		$finish = self::finish_time( $project_id );

		if ( '' !== $finish ) {
			$rows[] = array(
				'key'   => 'finish-pro-time',
				'label' => __( 'تاریخ تکمیل پروژه', 'erfansanat' ),
				'value' => $finish,
			);
		}

		$executor = self::executor( $project_id );

		if ( '' !== $executor ) {
			$rows[] = array(
				'key'   => 'project_executor',
				'label' => __( 'مجری پروژه', 'erfansanat' ),
				'value' => $executor,
			);
		}

		$customer = self::customer( $project_id );

		if ( '' !== $customer ) {
			$rows[] = array(
				'key'   => 'project_customer',
				'label' => __( 'کارفرما', 'erfansanat' ),
				'value' => $customer,
			);
		}

		$address = self::address( $project_id );

		if ( '' !== $address ) {
			$rows[] = array(
				'key'   => 'project_address',
				'label' => __( 'نشانی محل اجرا', 'erfansanat' ),
				'value' => $address,
			);
		}

		$rating = (float) get_post_meta( $project_id, 'erfan_rating', true );

		if ( $rating > 0 ) {
			$rows[] = array(
				'key'   => 'erfan_rating',
				'label' => __( 'امتیاز پروژه', 'erfansanat' ),
				'value' => erfan_number( $rating, 1 ),
			);
		}

		/**
		 * Filters the project specification rows.
		 *
		 * @param array $rows       Rows.
		 * @param int   $project_id Project ID.
		 */
		return (array) apply_filters( 'erfan_sanat/project/spec_rows', $rows, $project_id );
	}

	/**
	 * Coerce any stored relation shape into attachment/post IDs.
	 *
	 * @param mixed $value Stored meta value.
	 * @return int[]
	 */
	public static function to_ids( $value ): array {
		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );

			if ( is_array( $decoded ) ) {
				$value = $decoded;
			} else {
				$value = preg_split( '/[\s,|]+/', $value ) ?: array();
			}
		}

		if ( ! is_array( $value ) ) {
			$value = array( $value );
		}

		$ids = array();

		foreach ( $value as $item ) {
			if ( is_array( $item ) ) {
				$ids = array_merge( $ids, self::to_ids( $item ) );

				continue;
			}

			$id = absint( $item );

			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}
}
