<?php
/**
 * Live search (replaces JetSearch).
 *
 * Searches products, projects, posts and taxonomy terms, and returns grouped
 * results the header overlay renders instantly. Falls back to the standard
 * `?s=` search page when JavaScript is unavailable.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

use ErfanSanat\Data\Meta\ProductMeta;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Search suggestions.
 */
final class LiveSearch {

	/**
	 * Maximum results per group.
	 */
	private const PER_GROUP = 5;

	/**
	 * AJAX endpoint: `wp_ajax_erfan_live_search`.
	 */
	public static function ajax(): void {
		check_ajax_referer( 'erfan_sanat_ajax', 'nonce' );

		$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';

		if ( mb_strlen( trim( $term ) ) < 2 ) {
			wp_send_json_success(
				array(
					'groups'    => array(),
					'total'     => 0,
					'countText' => __( 'برای جست‌وجو حداقل دو حرف وارد کنید.', 'erfansanat' ),
					'suggestions' => self::popular_terms(),
				)
			);
		}

		$groups = array();

		foreach ( self::sources() as $key => $source ) {
			$items = self::query_source( $key, $term );

			if ( ! $items ) {
				continue;
			}

			$groups[] = array(
				'title' => $source['label'],
				'items' => $items,
			);
		}

		$total = 0;

		foreach ( $groups as $group ) {
			$total += count( $group['items'] );
		}

		/**
		 * Filters the live-search response groups.
		 *
		 * @param array  $groups Result groups.
		 * @param string $term   Search term.
		 */
		$groups = (array) apply_filters( 'erfan_sanat/live_search/groups', $groups, $term );

		wp_send_json_success(
			array(
				'groups'      => $groups,
				'total'       => $total,
				'countText'   => $total > 0
					? sprintf(
						/* translators: %s: number of results. */
						__( '%s نتیجه یافت شد.', 'erfansanat' ),
						erfan_number( $total )
					)
					: __( 'نتیجه‌ای یافت نشد.', 'erfansanat' ),
				'allUrl'      => add_query_arg( 's', $term, home_url( '/' ) ),
				'suggestions' => $total > 0 ? array() : self::popular_terms(),
			)
		);
	}

	/**
	 * Search sources, in display order.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function sources(): array {
		$sources = array(
			'product'      => array(
				'label'     => __( 'محصولات', 'erfansanat' ),
				'post_type' => 'product',
			),
			'projects'     => array(
				'label'     => __( 'پروژه‌ها', 'erfansanat' ),
				'post_type' => 'projects',
			),
			'product_cat'  => array(
				'label'    => __( 'دسته‌های فروشگاه', 'erfansanat' ),
				'taxonomy' => 'product_cat',
			),
			'project_type' => array(
				'label'    => __( 'انواع پروژه', 'erfansanat' ),
				'taxonomy' => Schema::TAX_PROJECT_TYPE,
			),
			'post'         => array(
				'label'     => __( 'مقالات', 'erfansanat' ),
				'post_type' => 'post',
			),
			'page'         => array(
				'label'     => __( 'برگه‌ها', 'erfansanat' ),
				'post_type' => 'page',
			),
		);

		/**
		 * Filters the live-search sources.
		 *
		 * @param array $sources Sources keyed by post type / taxonomy.
		 */
		return (array) apply_filters( 'erfan_sanat/live_search/sources', $sources );
	}

	/**
	 * Query one source.
	 *
	 * @param string $key  Source key.
	 * @param string $term Search term.
	 * @return array<int, array<string, mixed>>
	 */
	private static function query_source( string $key, string $term ): array {
		$sources = self::sources();
		$source  = $sources[ $key ] ?? array();
		$items   = array();

		if ( isset( $source['taxonomy'] ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => (string) $source['taxonomy'],
					'search'     => $term,
					'hide_empty' => true,
					'number'     => self::PER_GROUP,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);

			foreach ( (array) ( is_wp_error( $terms ) ? array() : $terms ) as $term_object ) {
				$items[] = array(
					'url'   => (string) get_term_link( $term_object ),
					'title' => $term_object->name,
					'meta'  => sprintf(
						/* translators: %s: number of items. */
						__( '%s مورد', 'erfansanat' ),
						erfan_number( (int) $term_object->count )
					),
					'thumb' => esc_url_raw( erfan_term_thumbnail_url( (int) $term_object->term_id, 'erfan-product-thumb', (string) $source['taxonomy'] ) ),
					'type'  => __( 'دسته‌بندی', 'erfansanat' ),
				);
			}

			return $items;
		}

		$post_type = (string) ( $source['post_type'] ?? 'post' );

		if ( ! post_type_exists( $post_type ) ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'           => $post_type,
				's'                   => $term,
				'posts_per_page'      => self::PER_GROUP,
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'suppress_filters'    => false,
			)
		);

		foreach ( $query->posts as $post ) {
			$items[] = array(
				'url'   => (string) get_permalink( $post ),
				'title' => get_the_title( $post ),
				'meta'  => self::meta_line( (int) $post->ID, $post_type ),
				'thumb' => esc_url_raw( (string) ( get_the_post_thumbnail_url( $post, 'erfan-product-thumb' ) ?: '' ) ),
				'type'  => (string) ( $source['label'] ?? '' ),
			);
		}

		return $items;
	}

	/**
	 * Secondary line shown under a result title.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Post type.
	 */
	private static function meta_line( int $post_id, string $post_type ): string {
		if ( 'product' === $post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post_id );

			if ( $product instanceof \WC_Product ) {
				if ( erfan_is_inquiry_only( $post_id ) ) {
					return __( 'استعلام قیمت', 'erfansanat' );
				}

				return wp_strip_all_tags( (string) $product->get_price_html() );
			}
		}

		if ( Schema::POST_TYPE_PROJECT === $post_type ) {
			$cities = get_the_terms( $post_id, Schema::TAX_CITY );

			if ( is_array( $cities ) && $cities ) {
				return implode( '، ', wp_list_pluck( $cities, 'name' ) );
			}
		}

		$subtitle = ProductMeta::subtitle( $post_id );

		if ( '' !== $subtitle ) {
			return $subtitle;
		}

		return (string) get_the_date( '', $post_id );
	}

	/**
	 * Suggestion chips shown when there is no query or no results.
	 *
	 * @return string[]
	 */
	public static function popular_terms(): array {
		$terms = erfan_option( 'popular_searches', array() );

		if ( is_string( $terms ) ) {
			$terms = array_map( 'trim', explode( ',', $terms ) );
		}

		$terms = array_values( array_filter( array_map( 'strval', (array) $terms ) ) );

		if ( ! $terms ) {
			$terms = array( 'درخت', '۴۸ پره', 'درخت نوری', 'سوزنی', 'کندو', 'ریسه', 'نرم‌افزار', 'سان لایت', 'پل', 'بلوطی' );
		}

		/**
		 * Filters the popular search chips.
		 *
		 * @param string[] $terms Chips.
		 */
		return array_values( (array) apply_filters( 'erfan_sanat/live_search/suggestions', $terms ) );
	}
}
