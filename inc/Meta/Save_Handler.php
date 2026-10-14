<?php
/**
 * Persists the submitted meta values.
 *
 * Hard rules enforced here:
 *   - a valid nonce and `edit_post` capability are required,
 *   - autosaves, revisions and bulk edits are ignored,
 *   - only keys declared in the registry for the submitted post type are
 *     written (no arbitrary meta injection),
 *   - a box that was not rendered cannot be wiped: only boxes whose marker
 *     field was submitted are processed,
 *   - view counters are never written from a form.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Meta;

use ErfanSanatPro\Compatibility\JetEngine;
use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Security\Sanitizer;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Saves post meta written through the theme meta boxes.
 */
final class Save_Handler implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'meta.save-handler';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'save_post', array( $this, 'save_post' ), 10, 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Saving happens on `save_post`.
	}

	/**
	 * Persist every submitted field of the current post.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an update.
	 */
	public function save_post( int $post_id, \WP_Post $post, bool $update ): void {
		unset( $update );

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ Registry::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ Registry::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, Registry::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! JetEngine::theme_owns_meta_boxes() ) {
			return;
		}

		$submitted_boxes = $this->submitted_boxes();

		if ( array() === $submitted_boxes ) {
			return;
		}

		$payload = $this->payload();

		if ( array() === $payload ) {
			return;
		}

		$boxes = Registry::boxes_for( $post->post_type );

		foreach ( $boxes as $box_id => $box ) {
			if ( ! in_array( (string) $box_id, $submitted_boxes, true ) ) {
				continue;
			}

			foreach ( Registry::savable_fields( (array) $box ) as $meta_key => $field ) {
				$this->save_field( $post_id, (string) $meta_key, (array) $field, $payload );
			}
		}

		/**
		 * Fires after the theme has saved the meta of a post.
		 *
		 * @param int           $post_id Post ID.
		 * @param list<string>  $boxes   Box ids that were processed.
		 */
		do_action( 'erfansanat/meta/saved', $post_id, $submitted_boxes );
	}

	/**
	 * Save a single field from the payload.
	 *
	 * @param int                  $object_id Object ID.
	 * @param string               $meta_key  Meta key.
	 * @param array<string, mixed> $field     Field definition.
	 * @param array<string, mixed> $payload   Unslashed request payload.
	 */
	private function save_field( int $object_id, string $meta_key, array $field, array $payload ): void {
		$type      = (string) ( $field['type'] ?? 'text' );
		$raw       = $payload[ $meta_key ] ?? null;
		$is_single = in_array( $type, array( 'media', 'media-list', 'relation-posts', 'relation-terms', 'repeater' ), true );

		if ( null === $raw && ! $is_single ) {
			// The field was not part of the request at all: leave the value alone.
			return;
		}

		if ( 'repeater' === $type ) {
			$rows = Sanitizer::repeater_rows( $meta_key, $raw );

			if ( array() === $rows ) {
				Meta::delete( $object_id, $meta_key );

				return;
			}

			Meta::update_repeater( $object_id, $meta_key, $rows );

			return;
		}

		$value = Sanitizer::meta_value( $meta_key, $raw );

		if ( array() === $value ) {
			Meta::delete( $object_id, $meta_key );

			return;
		}

		if ( '' === $value && 'readonly' !== $type ) {
			Meta::delete( $object_id, $meta_key );

			return;
		}

		Meta::update( $object_id, $meta_key, $value );
	}

	/**
	 * Box ids whose marker field was submitted.
	 *
	 * @return list<string>
	 */
	private function submitted_boxes(): array {
		if ( ! isset( $_POST[ Registry::BOXES_KEY ] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized key by key below.
		$raw = wp_unslash( $_POST[ Registry::BOXES_KEY ] );

		if ( ! is_array( $raw ) ) {
			return array();
		}

		$boxes = array();

		foreach ( array_keys( $raw ) as $box_id ) {
			$boxes[] = sanitize_key( (string) $box_id );
		}

		return array_values( array_unique( $boxes ) );
	}

	/**
	 * Unslashed meta payload of the request.
	 *
	 * @return array<string, mixed>
	 */
	private function payload(): array {
		if ( ! isset( $_POST[ Registry::REQUEST_KEY ] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitised individually by the Sanitizer.
		$payload = wp_unslash( $_POST[ Registry::REQUEST_KEY ] );

		return is_array( $payload ) ? $payload : array();
	}
}
