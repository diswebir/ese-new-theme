<?php
/**
 * Product meta.
 *
 * Registers and reads the exact production keys:
 *   gs1_id, national_code, hs_id, isic_id, cpc_id, product_id, zireonvan,
 *   english_titl, before-sale-c, true_sale, product-catalog-file,
 *   galerry_produ, project-ids, usage_countr
 * plus the three JetEngine repeaters (product-feature, product-feature2_copy,
 * usage_product) and the FAQ group.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Meta;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Product fields + accessors.
 */
final class ProductMeta implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 15 );
		add_filter( 'rest_prepare_product', array( $this, 'rest_fields' ), 10, 2 );
	}

	/**
	 * Register the product meta keys.
	 */
	public function register_meta(): void {
		$keys = array_merge(
			Schema::product(),
			Schema::shared(),
			array(
				'erfan_unit_label'   => array( 'format' => 'text' ),
				'erfan_bulk_tiers'   => array( 'format' => 'textarea' ),
				'erfan_inquiry_only' => array( 'format' => 'text' ),
			)
		);

		foreach ( $keys as $key => $definition ) {
			register_post_meta(
				'product',
				(string) $key,
				array(
					'type'              => Schema::storage_type( (string) $key ),
					'description'       => (string) ( $definition['description'] ?? '' ),
					'single'            => true,
					'sanitize_callback' => static fn ( $value ) => Schema::sanitize( (string) $key, $value ),
					'auth_callback'     => static fn () => current_user_can( 'edit_products' ),
					'show_in_rest'      => Schema::rest_schema( (string) $key ),
				)
			);
		}
	}

	/**
	 * Expose derived product data over REST.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Product post.
	 * @return \WP_REST_Response
	 */
	public function rest_fields( $response, $post ): \WP_REST_Response {
		if ( ! $response instanceof \WP_REST_Response || ! $post instanceof \WP_Post ) {
			return $response;
		}

		$response->data['erfan'] = array(
			'gallery'          => self::gallery( (int) $post->ID ),
			'subtitle'         => self::subtitle( (int) $post->ID ),
			'related_projects' => wp_list_pluck( self::related_projects( (int) $post->ID, 12 ), 'ID' ),
			'inquiry_only'     => erfan_is_inquiry_only( (int) $post->ID ),
			'views'            => Views::get( (int) $post->ID ),
		);

		return $response;
	}

	/**
	 * Gallery IDs: featured image, then `galerry_produ`, then WooCommerce's own.
	 *
	 * @param int $product_id Product ID.
	 * @param int $limit      Optional maximum.
	 * @return int[]
	 */
	public static function gallery( int $product_id, int $limit = 0 ): array {
		$ids = array();

		$featured = (int) get_post_thumbnail_id( $product_id );

		if ( $featured > 0 ) {
			$ids[] = $featured;
		}

		$ids = array_merge( $ids, ProjectMeta::to_ids( get_post_meta( $product_id, 'galerry_produ', true ) ) );
		$ids = array_merge( $ids, ProjectMeta::to_ids( get_post_meta( $product_id, '_product_image_gallery', true ) ) );

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( $limit > 0 ) {
			$ids = array_slice( $ids, 0, $limit );
		}

		/**
		 * Filters a product's gallery.
		 *
		 * @param int[] $ids        Attachment IDs.
		 * @param int   $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/gallery', $ids, $product_id );
	}

	/**
	 * Subtitle (`zireonvan`).
	 *
	 * @param int $product_id Product ID.
	 */
	public static function subtitle( int $product_id ): string {
		return trim( (string) get_post_meta( $product_id, 'zireonvan', true ) );
	}

	/**
	 * English title (`english_titl`).
	 *
	 * @param int $product_id Product ID.
	 */
	public static function english_title( int $product_id ): string {
		return trim( (string) get_post_meta( $product_id, 'english_titl', true ) );
	}

	/**
	 * Official identifier rows (کد ملی کالا، GS1، HS، ISIC، CPC…).
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{key: string, label: string, value: string}>
	 */
	public static function spec_rows( int $product_id ): array {
		$map = array(
			'product_id'    => __( 'شناسهٔ داخلی محصول', 'erfansanat' ),
			'national_code' => __( 'کد ملی کالا (ایران‌کد)', 'erfansanat' ),
			'gs1_id'        => __( 'شناسهٔ GS1', 'erfansanat' ),
			'hs_id'         => __( 'کد تعرفه گمرکی (HS)', 'erfansanat' ),
			'isic_id'       => __( 'کد ISIC', 'erfansanat' ),
			'cpc_id'        => __( 'کد CPC', 'erfansanat' ),
			'english_titl'  => __( 'عنوان انگلیسی', 'erfansanat' ),
		);

		$rows = array();

		foreach ( $map as $key => $label ) {
			$value = trim( (string) get_post_meta( $product_id, $key, true ) );

			if ( '' === $value ) {
				continue;
			}

			$rows[] = array(
				'key'   => $key,
				'label' => $label,
				'value' => $value,
			);
		}

		/**
		 * Filters the product identification rows.
		 *
		 * @param array $rows       Rows.
		 * @param int   $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/spec_rows', $rows, $product_id );
	}

	/**
	 * `true_sale` flag.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function is_true_sale( int $product_id ): bool {
		return 'true' === strtolower( trim( (string) get_post_meta( $product_id, 'true_sale', true ) ) );
	}

	/**
	 * Raw sale deadline (`before-sale-c`).
	 *
	 * @param int $product_id Product ID.
	 */
	public static function sale_deadline( int $product_id ): string {
		return trim( (string) get_post_meta( $product_id, 'before-sale-c', true ) );
	}

	/**
	 * Sale deadline as ISO 8601, or '' when unset.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function sale_deadline_iso( int $product_id ): string {
		$raw = self::sale_deadline( $product_id );

		if ( '' === $raw ) {
			return '';
		}

		$timestamp = strtotime( $raw );

		return false === $timestamp ? '' : gmdate( 'c', $timestamp );
	}

	/**
	 * Whether the sale deadline is still in the future.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function has_active_deadline( int $product_id ): bool {
		$iso = self::sale_deadline_iso( $product_id );

		if ( '' === $iso ) {
			return false;
		}

		return strtotime( $iso ) > time();
	}

	/**
	 * Catalogue PDF URL (`product-catalog-file`).
	 *
	 * @param int $product_id Product ID.
	 */
	public static function catalog_url( int $product_id ): string {
		$value = get_post_meta( $product_id, 'product-catalog-file', true );

		if ( is_array( $value ) ) {
			$value = $value['url'] ?? '';
		}

		return esc_url_raw( trim( (string) $value ) );
	}

	/**
	 * Projects this product is used in (`project-ids`).
	 *
	 * @param int $product_id Product ID.
	 * @param int $limit      Maximum projects.
	 * @return \WP_Post[]
	 */
	public static function related_projects( int $product_id, int $limit = 6 ): array {
		$ids = ProjectMeta::to_ids( get_post_meta( $product_id, 'project-ids', true ) );

		if ( ! $ids ) {
			return array();
		}

		if ( $limit > 0 ) {
			$ids = array_slice( $ids, 0, $limit );
		}

		$posts = get_posts(
			array(
				'post_type'      => Schema::POST_TYPE_PROJECT,
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
				'post_status'    => 'publish',
			)
		);

		/**
		 * Filters the projects a product belongs to.
		 *
		 * @param \WP_Post[] $posts      Project posts.
		 * @param int        $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/related_projects', $posts, $product_id );
	}

	/**
	 * Usage terms (`usage_countr` — project_type term IDs).
	 *
	 * @param int $product_id Product ID.
	 * @param int $limit      Maximum terms.
	 * @return \WP_Term[]
	 */
	public static function usage_terms( int $product_id, int $limit = 12 ): array {
		$ids = ProjectMeta::to_ids( get_post_meta( $product_id, 'usage_countr', true ) );

		if ( ! $ids ) {
			return array();
		}

		/* Keep the stored order, drop ids that no longer exist. */
		$terms = array();

		foreach ( $ids as $id ) {
			$term = get_term( (int) $id, Schema::TAX_PROJECT_TYPE );

			if ( $term instanceof \WP_Term ) {
				$terms[] = $term;
			}

			if ( $limit > 0 && count( $terms ) >= $limit ) {
				break;
			}
		}

		/**
		 * Filters a product's usage terms.
		 *
		 * @param \WP_Term[] $terms      Terms.
		 * @param int        $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/usage_terms', $terms, $product_id );
	}

	/**
	 * Key features (`product-feature` repeater).
	 *
	 * @param int $product_id Product ID.
	 * @return string[]
	 */
	public static function features( int $product_id ): array {
		return Repeater::column( $product_id, 'product-feature', 'add-new-feature' );
	}

	/**
	 * Technical specs (`product-feature2_copy` repeater).
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{label: string, value: string}>
	 */
	public static function specs( int $product_id ): array {
		$rows = array();

		foreach ( Repeater::all( $product_id, 'product-feature2_copy' ) as $row ) {
			$label = trim( (string) ( $row['add-new-feature'] ?? '' ) );
			$value = trim( (string) ( $row['vaule_of_variable'] ?? '' ) );

			if ( '' === $label && '' === $value ) {
				continue;
			}

			$rows[] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $rows;
	}

	/**
	 * Usage list (`usage_product` repeater).
	 *
	 * @param int $product_id Product ID.
	 * @return string[]
	 */
	public static function usages( int $product_id ): array {
		return Repeater::column( $product_id, 'usage_product', 'add-new-usage' );
	}

	/**
	 * FAQ rows (`faq` repeater, post or term).
	 *
	 * @param int    $object_id Object ID.
	 * @param string $key       Meta key.
	 * @param string $type      `post` or `term`.
	 * @return array<int, array{question: string, answer: string}>
	 */
	public static function faqs( int $object_id, string $key = 'faq', string $type = 'post' ): array {
		$rows = array();

		foreach ( Repeater::all( $object_id, $key, $type ) as $row ) {
			$question = trim( (string) ( $row['name_question'] ?? '' ) );
			$answer   = trim( (string) ( $row['answer_question'] ?? '' ) );

			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$rows[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
		}

		return $rows;
	}
}
