<?php
/**
 * Term meta UI for `product_cat`, `project_type` and `city`.
 *
 * Keeps the legacy term meta contract intact:
 *   - `product_cat` → `thumbnail` (media ID) and the `faq` repeater,
 *   - all three taxonomies → the shared `hrefmeta_*` keys and the read-only
 *     view counters.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Meta;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Meta\Fields\Renderer;
use ErfanSanatPro\Security\Sanitizer;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Views\Counter;

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves term meta.
 */
final class Term_Fields implements Bootable {

	/**
	 * Taxonomies that receive the theme term fields.
	 *
	 * @return list<string>
	 */
	public static function taxonomies(): array {
		$taxonomies = array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY );

		if ( taxonomy_exists( Schema::TAX_PRODUCT_CAT ) ) {
			array_unshift( $taxonomies, Schema::TAX_PRODUCT_CAT );
		}

		return $taxonomies;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'meta.term-fields';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		foreach ( self::taxonomies() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( $this, 'render_add_fields' ), 10, 1 );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'render_edit_fields' ), 10, 2 );
			add_action( 'created_term', array( $this, 'save' ), 10, 3 );
			add_action( 'edited_term', array( $this, 'save' ), 10, 3 );
			add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'filter_columns' ) );
			add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'render_column' ), 10, 3 );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Term fields are rendered inside the taxonomy admin screens.
	}

	/**
	 * Fields for the "add new term" screen.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public function render_add_fields( string $taxonomy ): void {
		$fields = Registry::term_fields_for( $taxonomy );

		if ( array() === $fields ) {
			return;
		}

		wp_nonce_field( Registry::NONCE_ACTION, Registry::NONCE_NAME );

		printf(
			'<input type="hidden" name="%1$s[esp-term-%2$s]" value="1" />',
			esc_attr( Registry::BOXES_KEY ),
			esc_attr( $taxonomy )
		);

		foreach ( $fields as $meta_key => $field ) {
			printf( '<div class="form-field esp-term-field">' );
			Renderer::field( (string) $meta_key, (array) $field, 0, 'term' );
			echo '</div>';
		}
	}

	/**
	 * Fields for the "edit term" screen.
	 *
	 * @param \WP_Term $term     Term being edited.
	 * @param string   $taxonomy Taxonomy slug.
	 */
	public function render_edit_fields( \WP_Term $term, string $taxonomy ): void {
		$fields = Registry::term_fields_for( $taxonomy );

		if ( array() === $fields ) {
			return;
		}

		wp_nonce_field( Registry::NONCE_ACTION, Registry::NONCE_NAME );

		printf(
			'<input type="hidden" name="%1$s[esp-term-%2$s]" value="1" />',
			esc_attr( Registry::BOXES_KEY ),
			esc_attr( $taxonomy )
		);

		foreach ( $fields as $meta_key => $field ) {
			printf(
				'<tr class="form-field esp-term-field"><th scope="row">%s</th><td>',
				esc_html( (string) ( $field['label'] ?? $meta_key ) )
			);

			$field_copy          = (array) $field;
			$field_copy['label'] = (string) ( $field['label'] ?? $meta_key );

			Renderer::field( (string) $meta_key, $field_copy, (int) $term->term_id, 'term' );

			echo '</td></tr>';
		}
	}

	/**
	 * Save the submitted term fields.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy slug.
	 */
	public function save( int $term_id, int $tt_id, string $taxonomy = '' ): void {
		unset( $tt_id );

		if ( '' === $taxonomy || ! in_array( $taxonomy, self::taxonomies(), true ) ) {
			return;
		}

		if ( ! isset( $_POST[ Registry::NONCE_NAME ] ) || ! isset( $_POST[ Registry::BOXES_KEY ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ Registry::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, Registry::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys are sanitized below.
		$boxes = wp_unslash( $_POST[ Registry::BOXES_KEY ] );

		if ( ! is_array( $boxes ) || ! isset( $boxes[ 'esp-term-' . $taxonomy ] ) ) {
			return;
		}

		if ( ! isset( $_POST[ Registry::REQUEST_KEY ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- values are sanitised field by field.
		$payload = wp_unslash( $_POST[ Registry::REQUEST_KEY ] );

		if ( ! is_array( $payload ) ) {
			return;
		}

		foreach ( Registry::term_fields_for( $taxonomy ) as $meta_key => $field ) {
			$meta_key = (string) $meta_key;
			$field    = (array) $field;
			$type     = (string) ( $field['type'] ?? 'text' );

			if ( 'readonly' === $type ) {
				continue;
			}

			$raw = $payload[ $meta_key ] ?? null;

			if ( 'repeater' === $type ) {
				$rows = Sanitizer::repeater_rows( $meta_key, $raw, 'term' );

				if ( array() === $rows ) {
					Meta::delete( $term_id, $meta_key, 'term' );

					continue;
				}

				Meta::update_repeater( $term_id, $meta_key, $rows, 'term' );

				continue;
			}

			$value = Sanitizer::meta_value( $meta_key, $raw, 'term' );

			if ( array() === $value || '' === $value ) {
				Meta::delete( $term_id, $meta_key, 'term' );

				continue;
			}

			Meta::update( $term_id, $meta_key, $value, 'term' );
		}

		/**
		 * Fires after the theme saved the meta of a term.
		 *
		 * @param int    $term_id  Term ID.
		 * @param string $taxonomy Taxonomy slug.
		 */
		do_action( 'erfansanat/term_meta/saved', $term_id, $taxonomy );
	}

	/**
	 * Add a thumbnail column to `product_cat`.
	 *
	 * @param array<string, string> $columns Existing columns.
	 *
	 * @return array<string, string>
	 */
	public function filter_columns( array $columns ): array {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'name' === $key ) {
				$new['esp_term_thumb'] = __( 'تصویر', 'erfansanat-pro' );
			}
		}

		return $new;
	}

	/**
	 * Render the term thumbnail column.
	 *
	 * @param string $content Existing column content.
	 * @param string $column  Column key.
	 * @param int    $term_id Term ID.
	 */
	public function render_column( string $content, string $column, int $term_id ): string {
		if ( 'esp_term_thumb' !== $column ) {
			return $content;
		}

		$attachment_id = Meta::int( $term_id, 'thumbnail', 'term', 0 );
		$image         = $attachment_id > 0
			? wp_get_attachment_image( $attachment_id, array( 60, 60 ), false, array( 'style' => 'border-radius:4px;' ) )
			: '';

		return '' !== $image ? $image : '&mdash;';
	}
}
