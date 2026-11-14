<?php
/**
 * Native hreflang metadata registration, editorial controls, and head output.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use WP_Post;
use WP_Term;

final class HreflangManager {
	private const POST_TYPES = array( 'post', 'page', 'product', 'projects' );
	private const TAXONOMIES = array( 'city', 'project_type', 'product_cat', 'product_tag', 'category', 'post_tag' );
	private const LANGUAGES = array(
		'hrefmeta_en' => array( 'hreflang' => 'en', 'label' => 'نشانی نسخهٔ انگلیسی' ),
		'hrefmeta_ar' => array( 'hreflang' => 'ar', 'label' => 'نشانی نسخهٔ عربی' ),
		'hrefmeta_fa' => array( 'hreflang' => 'fa', 'label' => 'نشانی نسخهٔ فارسی' ),
	);
	private const POST_NONCE_ACTION = 'es_save_hreflang_post';
	private const POST_NONCE_NAME = '_es_hreflang_post_nonce';
	private const TERM_NONCE_NAME = '_es_hreflang_term_nonce';

	public function __construct() {
		add_action( 'init', array( $this, 'register_metadata' ), 20 );
		add_action( 'add_meta_boxes', array( $this, 'add_post_meta_box' ), 20, 2 );
		add_action( 'save_post', array( $this, 'save_post_metadata' ), 10, 2 );
		add_action( 'wp_head', array( $this, 'print_alternate_links' ), 5 );

		foreach ( self::TAXONOMIES as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( $this, 'render_add_term_fields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'render_edit_term_fields' ), 10, 2 );
			add_action( 'created_' . $taxonomy, array( $this, 'save_term_metadata' ), 10, 2 );
			add_action( 'edited_' . $taxonomy, array( $this, 'save_term_metadata' ), 10, 2 );
		}
	}

	/** Register the exact legacy shared keys for their existing object types. */
	public function register_metadata(): void {
		foreach ( self::POST_TYPES as $post_type ) {
			foreach ( array_keys( self::LANGUAGES ) as $meta_key ) {
				register_post_meta(
					$post_type,
					$meta_key,
					array(
						'type'              => 'string',
						'single'            => true,
					'show_in_rest'      => false,
					'sanitize_callback' => array( $this, 'sanitize_url' ),
					'auth_callback'     => static function ( $allowed, $key, $post_id ): bool {
						return current_user_can( 'edit_post', (int) $post_id );
					},
					)
				);
			}
		}

		foreach ( self::TAXONOMIES as $taxonomy ) {
			foreach ( array_keys( self::LANGUAGES ) as $meta_key ) {
				register_term_meta(
					$taxonomy,
					$meta_key,
					array(
						'type'              => 'string',
						'single'            => true,
						'show_in_rest'      => false,
					'sanitize_callback' => array( $this, 'sanitize_url' ),
					'auth_callback'     => static function ( $allowed, $key, $term_id ): bool {
						return current_user_can( 'edit_term', (int) $term_id );
					},
					)
				);
			}
		}
	}

	/** Add a language-link metabox to each supported post type. */
	public function add_post_meta_box( string $post_type, $post ): void {
		if ( ! in_array( $post_type, self::POST_TYPES, true ) ) {
			return;
		}

		add_meta_box(
			'es-hreflang-meta',
			__( 'پیوندهای زبان (hreflang)', 'erfansanat-pro' ),
			array( $this, 'render_post_meta_box' ),
			$post_type,
			'normal',
			'default'
		);
	}

	/** Render post-level hreflang URL fields. */
	public function render_post_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::POST_NONCE_ACTION, self::POST_NONCE_NAME );
		?>
		<div class="es-hreflang-fields">
			<p class="description"><?php esc_html_e( 'نشانی کامل نسخه‌های زبانی متناظر را وارد کنید. مقدار خالی پیوندی چاپ نمی‌کند.', 'erfansanat-pro' ); ?></p>
			<?php foreach ( self::LANGUAGES as $meta_key => $language ) : ?>
				<?php $value = get_post_meta( $post->ID, $meta_key, true ); ?>
				<div class="es-admin-field">
					<label for="<?php echo esc_attr( 'es-' . $meta_key ); ?>"><?php echo esc_html( $language['label'] ); ?> <code><?php echo esc_html( $language['hreflang'] ); ?></code></label>
					<input class="widefat" type="url" id="<?php echo esc_attr( 'es-' . $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( is_scalar( $value ) ? (string) $value : '' ); ?>" inputmode="url" placeholder="https://example.com/">
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/** Save post-level links only after nonce, autosave, and capability checks. */
	public function save_post_metadata( int $post_id, WP_Post $post ): void {
		if ( ! in_array( $post->post_type, self::POST_TYPES, true ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::POST_NONCE_NAME ] ) || ! is_scalar( $_POST[ self::POST_NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::POST_NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::POST_NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array_keys( self::LANGUAGES ) as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $_POST ) ) {
				continue;
			}

			$raw_value = wp_unslash( $_POST[ $meta_key ] );
			if ( ! is_scalar( $raw_value ) ) {
				continue;
			}
			$value = $this->sanitize_url( $raw_value );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}
	}

	/** Render language URL fields on taxonomy creation forms. */
	public function render_add_term_fields( string $taxonomy ): void {
		if ( ! in_array( $taxonomy, self::TAXONOMIES, true ) ) {
			return;
		}

		wp_nonce_field( $this->term_nonce_action( $taxonomy ), self::TERM_NONCE_NAME );
		foreach ( self::LANGUAGES as $meta_key => $language ) :
			?>
			<div class="form-field es-term-hreflang-field">
				<label for="<?php echo esc_attr( 'es-term-' . $meta_key ); ?>"><?php echo esc_html( $language['label'] ); ?> <code><?php echo esc_html( $language['hreflang'] ); ?></code></label>
				<input type="url" id="<?php echo esc_attr( 'es-term-' . $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="" inputmode="url" placeholder="https://example.com/">
			</div>
			<?php
		endforeach;
	}

	/** Render language URL fields on taxonomy edit forms. */
	public function render_edit_term_fields( WP_Term $term, string $taxonomy ): void {
		if ( ! in_array( $taxonomy, self::TAXONOMIES, true ) ) {
			return;
		}

		?>
		<tr class="form-field es-term-hreflang-nonce-row">
			<th scope="row"></th>
			<td><?php wp_nonce_field( $this->term_nonce_action( $taxonomy ), self::TERM_NONCE_NAME ); ?></td>
		</tr>
		<?php
		foreach ( self::LANGUAGES as $meta_key => $language ) :
			$value = get_term_meta( $term->term_id, $meta_key, true );
			?>
			<tr class="form-field es-term-hreflang-field">
				<th scope="row"><label for="<?php echo esc_attr( 'es-term-' . $meta_key ); ?>"><?php echo esc_html( $language['label'] ); ?> <code><?php echo esc_html( $language['hreflang'] ); ?></code></label></th>
				<td>
					<input class="regular-text" type="url" id="<?php echo esc_attr( 'es-term-' . $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( is_scalar( $value ) ? (string) $value : '' ); ?>" inputmode="url" placeholder="https://example.com/">
				</td>
			</tr>
			<?php
		endforeach;
	}

	/** Save taxonomy links with the exact term-meta keys. */
	public function save_term_metadata( int $term_id, int $term_taxonomy_id = 0 ): void {
		$term = get_term( $term_id );
		if ( ! $term instanceof WP_Term || ! in_array( $term->taxonomy, self::TAXONOMIES, true ) ) {
			return;
		}

		$nonce_name = self::TERM_NONCE_NAME;
		if ( ! isset( $_POST[ $nonce_name ] ) || ! is_scalar( $_POST[ $nonce_name ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ $nonce_name ] ) );
		if ( ! wp_verify_nonce( $nonce, $this->term_nonce_action( $term->taxonomy ) ) ) {
			return;
		}
		$taxonomy_object = get_taxonomy( $term->taxonomy );
		$edit_terms_cap  = $taxonomy_object && isset( $taxonomy_object->cap->edit_terms ) ? $taxonomy_object->cap->edit_terms : 'manage_categories';
		if ( ! current_user_can( 'edit_term', $term_id ) && ! current_user_can( $edit_terms_cap ) ) {
			return;
		}

		foreach ( array_keys( self::LANGUAGES ) as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $_POST ) ) {
				continue;
			}

			$raw_value = wp_unslash( $_POST[ $meta_key ] );
			if ( ! is_scalar( $raw_value ) ) {
				continue;
			}
			$value = $this->sanitize_url( $raw_value );
			if ( '' === $value ) {
				delete_term_meta( $term_id, $meta_key );
			} else {
				update_term_meta( $term_id, $meta_key, $value );
			}
		}
	}

	/** Print valid language alternates for the queried post or taxonomy term. */
	public function print_alternate_links(): void {
		if ( is_admin() || is_feed() || is_embed() ) {
			return;
		}

		$object = get_queried_object();
		if ( $object instanceof WP_Post && in_array( $object->post_type, self::POST_TYPES, true ) ) {
			$meta_getter = static function ( string $key ) use ( $object ) {
				return get_post_meta( $object->ID, $key, true );
			};
		} elseif ( $object instanceof WP_Term && in_array( $object->taxonomy, self::TAXONOMIES, true ) ) {
			$meta_getter = static function ( string $key ) use ( $object ) {
				return get_term_meta( $object->term_id, $key, true );
			};
		} else {
			return;
		}

		foreach ( self::LANGUAGES as $meta_key => $language ) {
			$value = $meta_getter( $meta_key );
			$url   = $this->sanitize_url( $value );
			if ( '' === $url ) {
				continue;
			}

			printf(
				"\t<link rel=\"alternate\" hreflang=\"%1$s\" href=\"%2$s\" />\n",
				esc_attr( $language['hreflang'] ),
				esc_url( $url, array( 'http', 'https' ) )
			);
		}
	}

	/** Restrict hreflang values to safe absolute HTTP(S) URLs. */
	public function sanitize_url( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		$url = esc_url_raw( $value, array( 'http', 'https' ) );
		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}
		if ( ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}

		return $url;
	}

	private function term_nonce_action( string $taxonomy ): string {
		return 'es_save_hreflang_term_' . sanitize_key( $taxonomy );
	}
}
