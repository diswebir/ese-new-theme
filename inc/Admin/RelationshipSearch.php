<?php
/**
 * Capability-checked AJAX search for large native relationship fields.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Admin;

use WP_Post;
use WP_Term;

final class RelationshipSearch {
	private const MAX_RESULTS = 20;
	private const MIN_QUERY_LENGTH = 2;

	public function __construct() {
		add_action( 'wp_ajax_es_relationship_search', array( $this, 'search' ) );
	}

	/** Return a short list of post or taxonomy matches to an authenticated editor. */
	public function search(): void {
		$raw_nonce = isset( $_POST['nonce'] ) ? wp_unslash( $_POST['nonce'] ) : '';
		$nonce     = is_scalar( $raw_nonce ) ? sanitize_text_field( (string) $raw_nonce ) : '';
		if ( ! wp_verify_nonce( $nonce, 'es_relationship_search' ) ) {
			wp_send_json_error( array( 'message' => __( 'درخواست معتبر نیست؛ صفحه را تازه‌سازی کنید.', 'erfansanat-pro' ) ), 403 );
		}

		if ( ! $this->can_search_relationships() ) {
			wp_send_json_error( array( 'message' => __( 'برای این کار دسترسی کافی ندارید.', 'erfansanat-pro' ) ), 403 );
		}

		$raw_type = isset( $_POST['type'] ) ? wp_unslash( $_POST['type'] ) : '';
		$raw_query = isset( $_POST['q'] ) ? wp_unslash( $_POST['q'] ) : '';
		$type      = is_scalar( $raw_type ) ? sanitize_key( (string) $raw_type ) : '';
		$query     = is_scalar( $raw_query ) ? sanitize_text_field( (string) $raw_query ) : '';
		$query     = trim( $query );

		$query_length = function_exists( 'mb_strlen' ) ? mb_strlen( $query ) : strlen( $query );
		if ( $query_length < self::MIN_QUERY_LENGTH ) {
			wp_send_json_success( array() );
		}

		if ( 'project_type' === $type ) {
			wp_send_json_success( $this->search_project_types( $query ) );
		}

		$post_types = array(
			'products' => array( 'product' ),
			'projects' => array( 'projects' ),
		);
		if ( ! isset( $post_types[ $type ] ) ) {
			wp_send_json_error( array( 'message' => __( 'نوع جستجو معتبر نیست.', 'erfansanat-pro' ) ), 400 );
		}

		wp_send_json_success( $this->search_posts( $post_types[ $type ], $query ) );
	}

	private function can_search_relationships(): bool {
		return current_user_can( 'edit_posts' )
			|| current_user_can( 'edit_products' )
			|| current_user_can( 'manage_woocommerce' )
			|| current_user_can( 'manage_categories' );
	}

	/** @return list<array{id:int,label:string}> */
	private function search_posts( array $post_types, string $query ): array {
		$registered_types = array_values(
			array_filter(
				$post_types,
				static function ( string $post_type ): bool {
					return post_type_exists( $post_type );
				}
			)
		);
		if ( empty( $registered_types ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'              => $registered_types,
				'post_status'            => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				's'                      => $query,
				'posts_per_page'         => self::MAX_RESULTS,
				'orderby'                => 'relevance',
				'order'                  => 'DESC',
				'fields'                 => 'all',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$results = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			$is_public = 'publish' === $post->post_status;
			if ( ! $is_public && ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}

			$title = get_the_title( $post );
			if ( '' === $title ) {
				$title = sprintf( __( 'بدون عنوان (#%d)', 'erfansanat-pro' ), $post->ID );
			}
			$results[] = array(
				'id'    => (int) $post->ID,
				'label' => wp_strip_all_tags( $title ),
			);
		}

		return $results;
	}

	/** @return list<array{id:int,label:string}> */
	private function search_project_types( string $query ): array {
		if ( ! taxonomy_exists( 'project_type' ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'project_type',
				'hide_empty' => false,
				'search'     => $query,
				'number'     => self::MAX_RESULTS,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		$results = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$results[] = array(
				'id'    => (int) $term->term_id,
				'label' => wp_strip_all_tags( $term->name ),
			);
		}

		return $results;
	}
}
