<?php
/**
 * Native, privacy-conscious view counters for legacy post and term meta keys.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use WP_Post;
use WP_Term;

final class ViewCounter {
	private const POST_TYPES = array( 'post', 'page', 'product', 'projects' );
	private const TAXONOMIES = array( 'city', 'project_type', 'product_cat', 'product_tag', 'category', 'post_tag' );
	private const META_KEYS = array( 'number2-viewc', 'number-viewc' );

	private bool $counted_this_request = false;

	public function __construct() {
		add_action( 'wp', array( $this, 'count_view' ), 20 );
	}

	/** Increment both historical counters once for an eligible public view. */
	public function count_view(): void {
		if ( $this->counted_this_request || is_admin() || is_feed() || is_preview() || is_404() || is_embed() ) {
			return;
		}
		if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $request_method ) {
			return;
		}

		$object = get_queried_object();
		if ( $object instanceof WP_Post ) {
			$this->count_post_view( $object );
			return;
		}

		if ( $object instanceof WP_Term ) {
			$this->count_term_view( $object );
		}
	}

	private function count_post_view( WP_Post $post ): void {
		if ( ! in_array( $post->post_type, self::POST_TYPES, true ) || ! is_singular( $post->post_type ) || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return;
		}

		if ( ! $this->should_count( (int) $post->ID, $post ) ) {
			return;
		}

		$this->counted_this_request = true;
		foreach ( self::META_KEYS as $meta_key ) {
			$this->increment_post_meta( (int) $post->ID, $meta_key );
		}
		wp_cache_delete( (int) $post->ID, 'post_meta' );
	}

	private function count_term_view( WP_Term $term ): void {
		if ( ! in_array( $term->taxonomy, self::TAXONOMIES, true ) ) {
			return;
		}
		if ( ! is_tax( self::TAXONOMIES ) && ! is_category() && ! is_tag() ) {
			return;
		}

		if ( ! $this->should_count( (int) $term->term_id, $term ) ) {
			return;
		}

		$this->counted_this_request = true;
		foreach ( self::META_KEYS as $meta_key ) {
			$this->increment_term_meta( (int) $term->term_id, $meta_key );
		}
		wp_cache_delete( (int) $term->term_id, 'term_meta' );
	}

	/** @param WP_Post|WP_Term $object Queried public object. */
	private function should_count( int $object_id, $object ): bool {
		/**
		 * Let an installation suppress a view (for example, for internal monitoring).
		 * No visitor identifiers or IP addresses are stored by this counter.
		 *
		 * @param bool          $should_count Whether to increment the counters.
		 * @param int           $object_id    Viewed post or term ID.
		 * @param WP_Post|WP_Term $object      Viewed object.
		 */
		return (bool) apply_filters( 'erfansanat_pro_should_count_view', true, $object_id, $object );
	}

	/** Atomically increment a post metadata value. */
	private function increment_post_meta( int $post_id, string $meta_key ): void {
		global $wpdb;

		$table   = $wpdb->postmeta;
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s",
				$post_id,
				$meta_key
			)
		);

		if ( false === $updated || 0 !== (int) $updated ) {
			return;
		}

		$added = add_post_meta( $post_id, $meta_key, 1, true );
		if ( false === $added ) {
			$this->retry_post_increment( $post_id, $meta_key );
		}
	}

	/** Atomically increment a term metadata value. */
	private function increment_term_meta( int $term_id, string $meta_key ): void {
		global $wpdb;

		$table   = $wpdb->termmeta;
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE term_id = %d AND meta_key = %s",
				$term_id,
				$meta_key
			)
		);

		if ( false === $updated || 0 !== (int) $updated ) {
			return;
		}

		$added = add_term_meta( $term_id, $meta_key, 1, true );
		if ( false === $added ) {
			$this->retry_term_increment( $term_id, $meta_key );
		}
	}

	private function retry_post_increment( int $post_id, string $meta_key ): void {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s",
				$post_id,
				$meta_key
			)
		);
	}

	private function retry_term_increment( int $term_id, string $meta_key ): void {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->termmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE term_id = %d AND meta_key = %s",
				$term_id,
				$meta_key
			)
		);
	}
}
