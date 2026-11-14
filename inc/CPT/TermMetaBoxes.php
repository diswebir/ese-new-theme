<?php
/**
 * Native WooCommerce product-category term metadata controls.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Admin\MetaBoxFields;
use WP_Term;

final class TermMetaBoxes {
	private const TAXONOMY = 'product_cat';
	private const NONCE_ACTION = 'es_save_product_cat_metadata';
	private const NONCE_NAME = '_es_product_cat_meta_nonce';

	private const FAQ_FIELDS = array(
		array( 'key' => 'name_question', 'label' => 'پرسش', 'type' => 'text' ),
		array( 'key' => 'answer_question', 'label' => 'پاسخ', 'type' => 'textarea' ),
	);

	public function __construct() {
		add_action( 'init', array( $this, 'register_term_metadata' ), 20 );
		add_action( self::TAXONOMY . '_add_form_fields', array( $this, 'render_add_fields' ) );
		add_action( self::TAXONOMY . '_edit_form_fields', array( $this, 'render_edit_fields' ), 10, 2 );
		add_action( 'created_' . self::TAXONOMY, array( $this, 'save_metadata' ), 10, 2 );
		add_action( 'edited_' . self::TAXONOMY, array( $this, 'save_metadata' ), 10, 2 );
	}

	/** Register native term metadata using the legacy term-meta keys. */
	public function register_term_metadata(): void {
		register_term_meta(
			self::TAXONOMY,
			'thumbnail',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static function ( $allowed, $meta_key, $term_id ): bool {
					return current_user_can( 'edit_term', (int) $term_id );
				},
			)
		);

		register_term_meta(
			self::TAXONOMY,
			'faq',
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => array( $this, 'sanitize_faq' ),
				'auth_callback'     => static function ( $allowed, $meta_key, $term_id ): bool {
					return current_user_can( 'edit_term', (int) $term_id );
				},
			)
		);
	}

	/** Render product-category controls on the create form. */
	public function render_add_fields( string $taxonomy ): void {
		if ( self::TAXONOMY !== $taxonomy ) {
			return;
		}

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="form-field es-term-meta-field es-term-thumbnail-field">
			<?php MetaBoxFields::render_media_field( 'thumbnail', __( 'تصویر دسته‌بندی محصول', 'erfansanat-pro' ), '', 'image', 'id' ); ?>
		</div>
		<div class="form-field es-term-meta-field es-term-faq-field">
			<?php MetaBoxFields::render_repeater( 'faq', __( 'پرسش‌های متداول دسته‌بندی', 'erfansanat-pro' ), array(), self::FAQ_FIELDS ); ?>
		</div>
		<?php
	}

	/** Render product-category controls on the edit form. */
	public function render_edit_fields( WP_Term $term, string $taxonomy ): void {
		if ( self::TAXONOMY !== $taxonomy ) {
			return;
		}
		?>
		<tr class="form-field es-term-meta-nonce-row">
			<th scope="row"></th>
			<td><?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?></td>
		</tr>
		<tr class="form-field es-term-meta-field es-term-thumbnail-field">
			<th scope="row"><label for="es-field-thumbnail"><?php esc_html_e( 'تصویر دسته‌بندی محصول', 'erfansanat-pro' ); ?></label></th>
			<td><?php MetaBoxFields::render_media_field( 'thumbnail', __( 'تصویر دسته‌بندی محصول', 'erfansanat-pro' ), get_term_meta( $term->term_id, 'thumbnail', true ), 'image', 'id' ); ?></td>
		</tr>
		<tr class="form-field es-term-meta-field es-term-faq-field">
			<th scope="row"><label><?php esc_html_e( 'پرسش‌های متداول دسته‌بندی', 'erfansanat-pro' ); ?></label></th>
			<td><?php MetaBoxFields::render_repeater( 'faq', __( 'پرسش‌های متداول دسته‌بندی', 'erfansanat-pro' ), get_term_meta( $term->term_id, 'faq', true ), self::FAQ_FIELDS ); ?></td>
		</tr>
		<?php
	}

	/** Save term metadata after the native taxonomy form has been validated. */
	public function save_metadata( int $term_id, int $term_taxonomy_id = 0 ): void {
		$term = get_term( $term_id, self::TAXONOMY );
		if ( ! $term instanceof WP_Term || ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_scalar( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_term', $term_id ) && ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		if ( array_key_exists( 'thumbnail', $_POST ) ) {
			$raw_thumbnail = MetaBoxFields::sanitize_media_value( wp_unslash( $_POST['thumbnail'] ) );
			$thumbnail_id  = is_numeric( $raw_thumbnail ) ? absint( $raw_thumbnail ) : 0;
			if ( 0 === $thumbnail_id && is_string( $raw_thumbnail ) && '' !== $raw_thumbnail ) {
				$thumbnail_id = absint( attachment_url_to_postid( $raw_thumbnail ) );
			}

			if ( $thumbnail_id > 0 ) {
				update_term_meta( $term_id, 'thumbnail', $thumbnail_id );
			} else {
				delete_term_meta( $term_id, 'thumbnail' );
			}
		}

		if ( $this->marker_was_submitted( 'faq' ) ) {
			$raw_faq = isset( $_POST['faq'] ) && is_array( $_POST['faq'] ) ? wp_unslash( $_POST['faq'] ) : array();
			update_term_meta( $term_id, 'faq', $this->sanitize_faq( $raw_faq ) );
		}
	}

	/** Sanitize FAQ rows to the historical item-N structure. */
	public function sanitize_faq( $value ): array {
		return MetaBoxFields::sanitize_repeater( $value, self::FAQ_FIELDS );
	}

	private function marker_was_submitted( string $meta_key ): bool {
		if ( ! isset( $_POST['_es_repeater_present'] ) || ! is_array( $_POST['_es_repeater_present'] ) ) {
			return false;
		}

		$submitted = array_map(
			static function ( $key ): string {
				return is_scalar( $key ) ? sanitize_key( wp_unslash( (string) $key ) ) : '';
			},
			$_POST['_es_repeater_present']
		);

		return in_array( sanitize_key( $meta_key ), $submitted, true );
	}
}
