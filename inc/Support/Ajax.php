<?php
/**
 * Admin AJAX endpoints.
 *
 * Used by the meta box relation search. Every endpoint verifies the shared
 * theme nonce and a capability before touching the database, and answers with
 * a minimal, escaped JSON payload.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

use ErfanSanatPro\Contracts\Bootable;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and handles theme AJAX actions.
 */
final class Ajax implements Bootable {

	/**
	 * Shared AJAX nonce action.
	 */
	public const NONCE_ACTION = 'esp_ajax';

	/**
	 * Post types the relation search may query.
	 *
	 * @return list<string>
	 */
	public static function searchable_post_types(): array {
		$types = array( 'post', 'page', Schema::POST_TYPE_PROJECT );

		if ( post_type_exists( Schema::POST_TYPE_PRODUCT ) ) {
			$types[] = Schema::POST_TYPE_PRODUCT;
		}

		return $types;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'support.ajax';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'wp_ajax_esp_admin_search', array( $this, 'handle_admin_search' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Endpoints are registered on `wp_ajax_*`.
	}

	/**
	 * Search posts of a whitelisted type by title, for the relation field.
	 */
	public function handle_admin_search(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'دسترسی کافی وجود ندارد.', 'erfansanat-pro' ) ),
				403
			);
		}

		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['post_type'] ) ) : '';

		if ( ! in_array( $post_type, self::searchable_post_types(), true ) ) {
			wp_send_json_error(
				array( 'message' => __( 'نوع محتوای درخواستی مجاز نیست.', 'erfansanat-pro' ) ),
				400
			);
		}

		$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ) : '';
		$limit  = isset( $_GET['limit'] ) ? min( 50, max( 1, absint( $_GET['limit'] ) ) ) : 20;

		$query = new \WP_Query(
			array(
				'post_type'              => $post_type,
				'post_status'            => array( 'publish', 'draft', 'private', 'pending', 'future' ),
				's'                      => $search,
				'posts_per_page'         => $limit,
				'orderby'                => 'relevance' === $search ? 'relevance' : 'title',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'suppress_filters'       => false,
			)
		);

		$results = array();

		foreach ( $query->posts as $post_id ) {
			$post_id = (int) $post_id;
			$title   = get_the_title( $post_id );

			$results[] = array(
				'id'     => $post_id,
				'title'  => '' !== $title ? $title : sprintf( /* translators: %d: post ID. */ __( '(بدون عنوان) #%d', 'erfansanat-pro' ), $post_id ),
				'type'   => (string) get_post_type( $post_id ),
				'status' => (string) get_post_status( $post_id ),
				'edit'   => (string) get_edit_post_link( $post_id, 'raw' ),
			);
		}

		/**
		 * Filters the relation search results.
		 *
		 * @param list<array<string, mixed>> $results   Search results.
		 * @param string                     $post_type Queried post type.
		 * @param string                     $search    Search phrase.
		 */
		$results = (array) apply_filters( 'erfansanat/ajax/admin_search_results', $results, $post_type, $search );

		wp_send_json_success(
			array(
				'results' => $results,
				'count'   => count( $results ),
			)
		);
	}
}
