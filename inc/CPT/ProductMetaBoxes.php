<?php
/**
 * Native WooCommerce product fields and JetEngine-compatible repeaters.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Admin\MetaBoxFields;
use WP_Post;

final class ProductMetaBoxes {
	private const NONCE_ACTION = 'es_save_product_metadata';
	private const NONCE_NAME = '_es_product_meta_nonce';

	private const TEXT_FIELDS = array(
		'gs1_id'       => 'شناسه GS1',
		'national_code'=> 'کد ملی',
		'hs_id'        => 'کد HS',
		'isic_id'      => 'کد ISIC',
		'cpc_id'       => 'کد CPC',
		'product_id'   => 'شناسه محصول',
		'zireonvan'    => 'زیرعنوان محصول',
		'english_titl' => 'عنوان انگلیسی',
		'before-sale-c'=> 'قیمت پیش از فروش',
	);

	private const REPEATERS = array(
		'product-feature' => array(
			'label'  => 'ویژگی‌های محصول',
			'fields' => array(
				array( 'key' => 'add-new-feature', 'label' => 'ویژگی', 'type' => 'text' ),
			),
		),
		'product-feature2_copy' => array(
			'label'  => 'ویژگی‌ها و مقادیر',
			'fields' => array(
				array( 'key' => 'add-new-feature', 'label' => 'عنوان ویژگی', 'type' => 'text' ),
				array( 'key' => 'vaule_of_variable', 'label' => 'مقدار ویژگی', 'type' => 'text' ),
			),
		),
		'usage_product' => array(
			'label'  => 'موارد و روش‌های استفاده',
			'fields' => array(
				array( 'key' => 'add-new-usage', 'label' => 'مورد استفاده', 'type' => 'textarea' ),
			),
		),
		'faq' => array(
			'label'  => 'پرسش‌های متداول محصول',
			'fields' => array(
				array( 'key' => 'name_question', 'label' => 'پرسش', 'type' => 'text' ),
				array( 'key' => 'answer_question', 'label' => 'پاسخ', 'type' => 'textarea' ),
			),
		),
	);

	public function __construct() {
		add_action( 'add_meta_boxes_product', array( $this, 'register_meta_box' ) );
		add_action( 'save_post_product', array( $this, 'save_metadata' ), 10, 2 );
	}

	/** Register the product-specific compatibility panel. */
	public function register_meta_box( $post ): void {
		add_meta_box(
			'es-product-legacy-data',
			__( 'اطلاعات تکمیلی و سازگاری محصول', 'erfansanat-pro' ),
			array( $this, 'render_meta_box' ),
			'product',
			'normal',
			'high'
		);
	}

	/** Render the exact legacy product fields and repeaters. */
	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="es-meta-box-content">
			<p class="description"><?php esc_html_e( 'مقادیر با کلیدها و قالب آرایه‌ای سازگار با داده‌های قبلی ذخیره می‌شوند.', 'erfansanat-pro' ); ?></p>

			<div class="es-admin-section">
				<h3><?php esc_html_e( 'شناسه‌ها و مشخصات محصول', 'erfansanat-pro' ); ?></h3>
				<div class="es-admin-grid es-admin-grid-fields">
					<?php foreach ( self::TEXT_FIELDS as $meta_key => $label ) : ?>
						<?php MetaBoxFields::render_text_field( $meta_key, __( $label, 'erfansanat-pro' ), get_post_meta( $post->ID, $meta_key, true ) ); ?>
					<?php endforeach; ?>

					<?php
					$true_sale = get_post_meta( $post->ID, 'true_sale', true );
					if ( ! in_array( $true_sale, array( 'true', 'false' ), true ) ) {
						$true_sale = 'false';
					}
					?>
					<div class="es-admin-field">
						<label for="es-field-true-sale"><?php esc_html_e( 'وضعیت true_sale', 'erfansanat-pro' ); ?></label>
						<select class="widefat" id="es-field-true-sale" name="true_sale">
							<option value="true" <?php selected( $true_sale, 'true' ); ?>><?php esc_html_e( 'فعال (true)', 'erfansanat-pro' ); ?></option>
							<option value="false" <?php selected( $true_sale, 'false' ); ?>><?php esc_html_e( 'غیرفعال (false)', 'erfansanat-pro' ); ?></option>
						</select>
					</div>
				</div>
			</div>

			<div class="es-admin-section">
				<h3><?php esc_html_e( 'فایل‌ها و رسانه', 'erfansanat-pro' ); ?></h3>
				<div class="es-admin-grid es-admin-grid-media">
					<?php MetaBoxFields::render_media_field( 'product-catalog-file', __( 'فایل کاتالوگ محصول', 'erfansanat-pro' ), get_post_meta( $post->ID, 'product-catalog-file', true ), 'file', 'url' ); ?>
					<?php MetaBoxFields::render_gallery_field( 'galerry_produ', __( 'گالری تصاویر محصول', 'erfansanat-pro' ), get_post_meta( $post->ID, 'galerry_produ', true ) ); ?>
				</div>
			</div>

			<div class="es-admin-section">
				<h3><?php esc_html_e( 'ارتباط با پروژه و نوع پروژه', 'erfansanat-pro' ); ?></h3>
				<div class="es-admin-grid es-admin-grid-relations">
					<?php MetaBoxFields::render_relationship_field( 'project-ids', __( 'پروژه‌های مرتبط', 'erfansanat-pro' ), get_post_meta( $post->ID, 'project-ids', true ), 'projects' ); ?>
					<?php MetaBoxFields::render_relationship_field( 'usage_countr', __( 'انواع پروژهٔ محل استفاده', 'erfansanat-pro' ), get_post_meta( $post->ID, 'usage_countr', true ), 'project_type' ); ?>
				</div>
			</div>

			<?php foreach ( self::REPEATERS as $meta_key => $repeater ) : ?>
				<div class="es-admin-section es-repeater-section">
					<?php MetaBoxFields::render_repeater( $meta_key, __( $repeater['label'], 'erfansanat-pro' ), get_post_meta( $post->ID, $meta_key, true ), $repeater['fields'] ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/** Save product data after verifying the editor nonce and capability. */
	public function save_metadata( int $post_id, WP_Post $post ): void {
		if ( 'product' !== $post->post_type || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_scalar( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( self::TEXT_FIELDS as $meta_key => $label ) {
			if ( ! array_key_exists( $meta_key, $_POST ) || ! is_scalar( $_POST[ $meta_key ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( (string) $_POST[ $meta_key ] ) );
			update_post_meta( $post_id, $meta_key, $value );
		}

		if ( isset( $_POST['true_sale'] ) && is_scalar( $_POST['true_sale'] ) ) {
			$true_sale = sanitize_text_field( wp_unslash( (string) $_POST['true_sale'] ) );
			if ( in_array( $true_sale, array( 'true', 'false' ), true ) ) {
				update_post_meta( $post_id, 'true_sale', $true_sale );
			}
		}

		if ( array_key_exists( 'product-catalog-file', $_POST ) ) {
			$catalog = MetaBoxFields::sanitize_media_value( wp_unslash( $_POST['product-catalog-file'] ) );
			if ( is_int( $catalog ) && $catalog > 0 ) {
				$attachment_url = wp_get_attachment_url( $catalog );
				$catalog        = is_string( $attachment_url ) ? esc_url_raw( $attachment_url, array( 'http', 'https' ) ) : '';
			} elseif ( is_string( $catalog ) ) {
				$catalog = esc_url_raw( $catalog, array( 'http', 'https' ) );
			}
			update_post_meta( $post_id, 'product-catalog-file', $catalog );
		}

		if ( array_key_exists( 'galerry_produ', $_POST ) ) {
			$gallery_ids = MetaBoxFields::normalize_id_list( wp_unslash( $_POST['galerry_produ'] ) );
			update_post_meta( $post_id, 'galerry_produ', implode( ',', $gallery_ids ) );
		}

		$this->save_relationship_if_submitted( $post_id, 'project-ids' );
		$this->save_relationship_if_submitted( $post_id, 'usage_countr' );

		foreach ( self::REPEATERS as $meta_key => $repeater ) {
			if ( ! $this->repeater_was_submitted( $meta_key ) ) {
				continue;
			}
			$raw_value = isset( $_POST[ $meta_key ] ) && is_array( $_POST[ $meta_key ] ) ? wp_unslash( $_POST[ $meta_key ] ) : array();
			update_post_meta( $post_id, $meta_key, MetaBoxFields::sanitize_repeater( $raw_value, $repeater['fields'] ) );
		}
	}

	private function save_relationship_if_submitted( int $post_id, string $meta_key ): void {
		if ( ! $this->marker_was_submitted( '_es_relationship_present', $meta_key ) ) {
			return;
		}

		$raw_value = isset( $_POST[ $meta_key ] ) ? wp_unslash( $_POST[ $meta_key ] ) : array();
		update_post_meta( $post_id, $meta_key, MetaBoxFields::normalize_id_list( $raw_value ) );
	}

	private function repeater_was_submitted( string $meta_key ): bool {
		return $this->marker_was_submitted( '_es_repeater_present', $meta_key );
	}

	private function marker_was_submitted( string $marker_key, string $meta_key ): bool {
		if ( ! isset( $_POST[ $marker_key ] ) || ! is_array( $_POST[ $marker_key ] ) ) {
			return false;
		}

		$submitted = array_map(
			static function ( $key ): string {
				return is_scalar( $key ) ? sanitize_key( wp_unslash( (string) $key ) ) : '';
			},
			$_POST[ $marker_key ]
		);

		return in_array( sanitize_key( $meta_key ), $submitted, true );
	}
}
