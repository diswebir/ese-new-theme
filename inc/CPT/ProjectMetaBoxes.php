<?php
/**
 * Native editor fields for projects, preserving the site's legacy meta keys.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Admin\MetaBoxFields;
use WP_Post;

final class ProjectMetaBoxes {
	private const NONCE_ACTION = 'es_save_project_metadata';
	private const NONCE_NAME = '_es_project_meta_nonce';

	private const IMAGE_FIELDS = array(
		'second-image' => 'تصویر دوم پروژه',
		'three-image'  => 'تصویر سوم پروژه',
		'foure-image'  => 'تصویر چهارم پروژه',
		'five-image'   => 'تصویر پنجم پروژه',
		'six-image'    => 'تصویر ششم پروژه',
	);

	public function __construct() {
		add_action( 'add_meta_boxes_projects', array( $this, 'register_meta_box' ) );
		add_action( 'save_post_projects', array( $this, 'save_metadata' ), 10, 2 );
	}

	/** Register the project details panel. */
	public function register_meta_box( $post ): void {
		add_meta_box(
			'es-project-details',
			__( 'اطلاعات تکمیلی پروژه', 'erfansanat-pro' ),
			array( $this, 'render_meta_box' ),
			'projects',
			'normal',
			'high'
		);
	}

	/** Render project image uploads, finish time, and related products. */
	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="es-meta-box-content">
			<p class="description"><?php esc_html_e( 'این فیلدها با کلیدهای قدیمی پروژه ذخیره می‌شوند و با داده‌های موجود سازگار هستند.', 'erfansanat-pro' ); ?></p>
			<div class="es-admin-grid es-admin-grid-images">
				<?php foreach ( self::IMAGE_FIELDS as $meta_key => $label ) : ?>
					<?php MetaBoxFields::render_media_field( $meta_key, $label, get_post_meta( $post->ID, $meta_key, true ), 'image', 'id' ); ?>
				<?php endforeach; ?>
			</div>

			<div class="es-admin-section">
				<h3><?php esc_html_e( 'جزئیات اجرا', 'erfansanat-pro' ); ?></h3>
				<?php MetaBoxFields::render_text_field( 'finish-pro-time', __( 'مدت / زمان اجرای پروژه', 'erfansanat-pro' ), get_post_meta( $post->ID, 'finish-pro-time', true ) ); ?>
			</div>

			<div class="es-admin-section">
				<h3><?php esc_html_e( 'محصولات مرتبط', 'erfansanat-pro' ); ?></h3>
				<?php MetaBoxFields::render_relationship_field( 'mortabet_mahsole_2', __( 'انتخاب محصولات مرتبط ووکامرس', 'erfansanat-pro' ), get_post_meta( $post->ID, 'mortabet_mahsole_2', true ), 'products' ); ?>
			</div>
		</div>
		<?php
	}

	/** Save only submitted project fields after verifying ownership and nonce. */
	public function save_metadata( int $post_id, WP_Post $post ): void {
		if ( 'projects' !== $post->post_type || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_scalar( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array_keys( self::IMAGE_FIELDS ) as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $_POST ) ) {
				continue;
			}
			$value = MetaBoxFields::sanitize_media_value( wp_unslash( $_POST[ $meta_key ] ) );
			update_post_meta( $post_id, $meta_key, $value );
		}

		if ( array_key_exists( 'finish-pro-time', $_POST ) ) {
			$raw_value = wp_unslash( $_POST['finish-pro-time'] );
			if ( is_scalar( $raw_value ) ) {
				update_post_meta( $post_id, 'finish-pro-time', sanitize_text_field( (string) $raw_value ) );
			}
		}

		if ( $this->relationship_was_submitted( 'mortabet_mahsole_2' ) ) {
			$raw_value = isset( $_POST['mortabet_mahsole_2'] ) ? wp_unslash( $_POST['mortabet_mahsole_2'] ) : array();
			update_post_meta( $post_id, 'mortabet_mahsole_2', MetaBoxFields::normalize_id_list( $raw_value ) );
		}
	}

	private function relationship_was_submitted( string $meta_key ): bool {
		if ( ! isset( $_POST['_es_relationship_present'] ) || ! is_array( $_POST['_es_relationship_present'] ) ) {
			return false;
		}

		$submitted = array_map(
			static function ( $key ): string {
				return is_scalar( $key ) ? sanitize_key( wp_unslash( (string) $key ) ) : '';
			},
			$_POST['_es_relationship_present']
		);

		return in_array( sanitize_key( $meta_key ), $submitted, true );
	}
}
