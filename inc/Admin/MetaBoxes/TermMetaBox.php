<?php
/**
 * Taxonomy term fields.
 *
 * `product_cat` carried a thumbnail and a JetEngine FAQ repeater; the project
 * taxonomies carried thumbnails and the shared hreflang URLs. All of it stays
 * editable here with the exact same meta keys, so category landing pages keep
 * their imagery and FAQ schema after the plugins are gone.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Admin\MetaBoxes;

use ErfanSanat\Data\Meta\Repeater;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Term meta fields for every public taxonomy used by the theme.
 */
final class TermMetaBox {

	/**
	 * Nonce action.
	 */
	private const NONCE = 'erfan_term_meta';

	/**
	 * Pages (action => hook) per taxonomy, built in `register()`.
	 *
	 * @var string[]
	 */
	private array $taxonomies = array();

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		/**
		 * Filters which taxonomies get the theme's term fields.
		 *
		 * @param string[] $taxonomies Taxonomy slugs.
		 */
		$this->taxonomies = array_values(
			array_filter(
				(array) apply_filters(
					'erfan_sanat/term_meta_taxonomies',
					array( 'product_cat', 'project_type', 'city', 'category', 'post_tag' )
				),
				static fn ( $taxonomy ): bool => taxonomy_exists( (string) $taxonomy )
			)
		);

		foreach ( $this->taxonomies as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( $this, 'render_add' ) );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'render_edit' ) );
			add_action( 'created_' . $taxonomy, array( $this, 'save' ) );
			add_action( 'edited_' . $taxonomy, array( $this, 'save' ) );
		}
	}

	/**
	 * Fields for a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return array<string, array<string, mixed>>
	 */
	private function fields( string $taxonomy ): array {
		$fields = array(
			'thumbnail' => array(
				'type'  => 'image',
				'label' => __( 'تصویر شاخص دسته', 'erfansanat' ),
				'hint'  => __( 'در کارت‌ها و کاشی‌های دسته‌بندی استفاده می‌شود. کلید ذخیره‌سازی: thumbnail', 'erfansanat' ),
			),
			'faq'       => array(
				'type'       => 'repeater',
				'label'      => __( 'پرسش‌های متداول دسته', 'erfansanat' ),
				'subfields'  => array(
					'name_question'   => __( 'پرسش', 'erfansanat' ),
					'answer_question' => __( 'پاسخ', 'erfansanat' ),
				),
				'hint'       => __( 'در صفحهٔ دسته به‌صورت آکاردئون و در داده‌های ساختاریافته (FAQPage) استفاده می‌شود.', 'erfansanat' ),
			),
			'hrefmeta_en' => array(
				'type'  => 'url',
				'label' => __( 'نشانی نسخهٔ انگلیسی (hreflang en)', 'erfansanat' ),
			),
			'hrefmeta_ar' => array(
				'type'  => 'url',
				'label' => __( 'نشانی نسخهٔ عربی (hreflang ar)', 'erfansanat' ),
			),
			'hrefmeta_fa' => array(
				'type'  => 'url',
				'label' => __( 'نشانی نسخهٔ فارسی (hreflang fa)', 'erfansanat' ),
			),
		);

		if ( 'product_cat' === $taxonomy ) {
			$fields['erfan_swatch_color'] = array(
				'type'  => 'color',
				'label' => __( 'رنگ نمایش دسته (سواچ)', 'erfansanat' ),
				'hint'  => __( 'کد رنگ هگز مانند #1f2937؛ در فیلترهای رنگی استفاده می‌شود.', 'erfansanat' ),
			);

			$fields['erfan_icon'] = array(
				'type'  => 'text',
				'label' => __( 'نام آیکن دسته', 'erfansanat' ),
				'hint'  => __( 'یکی از آیکن‌های قالب؛ مثال: cable، tree، globe، bulb.', 'erfansanat' ),
			);
		}

		/**
		 * Filters the term fields.
		 *
		 * @param array  $fields   Fields.
		 * @param string $taxonomy Taxonomy slug.
		 */
		return (array) apply_filters( 'erfan_sanat/term_meta_fields', $fields, $taxonomy );
	}

	/**
	 * "Add term" screen markup.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public function render_add( $taxonomy = '' ): void {
		$taxonomy = (string) ( $taxonomy ?: current_filter() );
		$taxonomy = str_replace( array( '_add_form_fields' ), '', $taxonomy );

		wp_nonce_field( self::NONCE, 'erfan_term_nonce' );

		foreach ( $this->fields( $taxonomy ) as $key => $field ) {
			echo '<div class="form-field erfan-field">';

			$label = (string) ( $field['label'] ?? $key );

			if ( 'image' === $field['type'] ) {
				printf( '<label for="erfan-%s">%s</label>', esc_attr( $key ), esc_html( $label ) );
				$this->media_control( $key, 0 );
			} elseif ( 'repeater' === $field['type'] ) {
				printf( '<label>%s</label>', esc_html( $label ) );
				$this->repeater_control( $key, array(), (array) ( $field['subfields'] ?? array() ) );
			} elseif ( 'color' === $field['type'] ) {
				printf( '<label for="erfan-%s">%s</label>', esc_attr( $key ), esc_html( $label ) );
				$this->color_control( $key, '' );
			} else {
				printf(
					'<label for="erfan-%1$s">%2$s</label><input type="%3$s" id="erfan-%1$s" name="%1$s" value="" dir="%4$s" />',
					esc_attr( $key ),
					esc_html( $label ),
					esc_attr( 'url' === $field['type'] ? 'url' : 'text' ),
					'url' === $field['type'] ? 'ltr' : 'rtl'
				);
			}

			if ( ! empty( $field['hint'] ) ) {
				printf( '<p class="description">%s</p>', esc_html( (string) $field['hint'] ) );
			}

			echo '</div>';
		}
	}

	/**
	 * "Edit term" screen markup.
	 *
	 * @param \WP_Term $term Term being edited.
	 */
	public function render_edit( $term ): void {
		if ( ! $term instanceof \WP_Term ) {
			return;
		}

		wp_nonce_field( self::NONCE, 'erfan_term_nonce' );

		foreach ( $this->fields( $term->taxonomy ) as $key => $field ) {
			$value = get_term_meta( (int) $term->term_id, $key, true );
			$label = (string) ( $field['label'] ?? $key );

			echo '<tr class="form-field erfan-field"><th scope="row">';
			printf( '<label for="erfan-%s">%s</label>', esc_attr( $key ), esc_html( $label ) );
			echo '</th><td>';

			if ( 'image' === $field['type'] ) {
				$this->media_control( $key, absint( $value ), (int) $term->term_id );
			} elseif ( 'repeater' === $field['type'] ) {
				$this->repeater_control(
					$key,
					is_array( $value ) ? array_values( $value ) : array(),
					(array) ( $field['subfields'] ?? array() )
				);
			} elseif ( 'color' === $field['type'] ) {
				$this->color_control( $key, (string) $value );
			} else {
				printf(
					'<input type="%1$s" id="erfan-%2$s" name="%2$s" value="%3$s" dir="%4$s" class="regular-text" />',
					esc_attr( 'url' === $field['type'] ? 'url' : 'text' ),
					esc_attr( $key ),
					esc_attr( (string) $value ),
					'url' === $field['type'] ? 'ltr' : 'rtl'
				);
			}

			if ( ! empty( $field['hint'] ) ) {
				printf( '<p class="description">%s</p>', esc_html( (string) $field['hint'] ) );
			}

			echo '</td></tr>';
		}
	}

	/**
	 * Media control markup (single attachment).
	 *
	 * @param string $key   Meta key.
	 * @param int    $value Attachment ID.
	 * @param int    $term_id Term ID (edit screen only, for cache-busting).
	 */
	private function media_control( string $key, int $value, int $term_id = 0 ): void {
		$url = $value > 0 ? (string) wp_get_attachment_image_url( $value, 'thumbnail' ) : '';

		printf(
			'<div class="erfan-media" data-media-picker data-mode="single" data-type="image" data-title="%1$s" data-button="%2$s" data-prompt="%3$s">',
			esc_attr__( 'انتخاب تصویر دسته', 'erfansanat' ),
			esc_attr__( 'استفاده از انتخاب', 'erfansanat' ),
			esc_attr__( 'شناسهٔ تصویر را وارد کنید.', 'erfansanat' )
		);

		echo '<div class="erfan-media__preview" data-media-preview>';

		if ( $value > 0 ) {
			printf(
				'<div class="erfan-media__item" data-id="%1$d" data-url="%2$s">',
				$value,
				esc_attr( $url )
			);

			if ( '' !== $url ) {
				printf( '<img src="%s" alt="" />', esc_url( $url ) );
			} else {
				printf( '<span class="erfan-media__file">#%d</span>', $value );
			}

			echo '<div class="erfan-media__actions"><button type="button" class="button-link" data-media-remove aria-label="' . esc_attr__( 'حذف', 'erfansanat' ) . '">×</button></div></div>';
		}

		echo '</div>';

		echo '<div class="erfan-media__toolbar">';
		printf( '<button type="button" class="button button-secondary" data-media-select>%s</button>', esc_html__( 'انتخاب تصویر', 'erfansanat' ) );
		printf( '<button type="button" class="button-link" data-media-clear%1$s>%2$s</button>', $value > 0 ? '' : ' hidden', esc_html__( 'پاک کردن', 'erfansanat' ) );
		echo '</div>';

		printf(
			'<input type="hidden" name="%1$s" value="%2$s" data-media-input data-term-id="%3$d" />',
			esc_attr( $key ),
			$value > 0 ? esc_attr( (string) $value ) : '',
			$term_id
		);

		echo '</div>';
	}

	/**
	 * Repeater control markup.
	 *
	 * @param string                       $key       Meta key.
	 * @param array<int|string, mixed>     $rows      Existing rows.
	 * @param array<string, string>        $subfields Subfield map.
	 */
	private function repeater_control( string $key, array $rows, array $subfields ): void {
		$rows = array_values( $rows );

		if ( ! $rows ) {
			$rows = array( array() );
		}

		$primary = (string) array_key_first( $subfields );

		printf(
			'<div class="erfan-repeater" data-repeater="%1$s" data-max="30" data-max-message="%2$s" data-confirm-message="%3$s">',
			esc_attr( $key ),
			esc_attr__( 'به حداکثر تعداد ردیف رسیده‌اید.', 'erfansanat' ),
			esc_attr__( 'این ردیف حذف شود؟', 'erfansanat' )
		);

		echo '<div class="erfan-repeater__rows" data-repeater-rows>';

		foreach ( $rows as $index => $row ) {
			echo $this->repeater_row( $key, (string) $index, (array) $row, $subfields, $primary, $index > 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		}

		echo '</div>';

		printf( '<template data-repeater-template>%s</template>', $this->repeater_row( $key, '__INDEX__', array(), $subfields, $primary, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.

		echo '<div class="erfan-repeater__footer">';
		printf( '<button type="button" class="button button-secondary" data-repeater-add>%s</button>', esc_html__( 'افزودن ردیف', 'erfansanat' ) );
		printf( '<span class="erfan-repeater__count">%s</span>', esc_html__( 'مرتب‌سازی با کشیدن و رها کردن', 'erfansanat' ) );
		echo '</div></div>';
	}

	/**
	 * One repeater row.
	 *
	 * @param string                $key       Meta key.
	 * @param string                $index     Row index or prototype token.
	 * @param array<string, mixed>  $row       Values.
	 * @param array<string, string> $subfields Subfields.
	 * @param string                $primary   Primary subfield key.
	 * @param bool                  $collapsed Start collapsed.
	 */
	private function repeater_row( string $key, string $index, array $row, array $subfields, string $primary, bool $collapsed ): string {
		$name    = $key . '[item-' . $index . ']';
		$summary = trim( (string) ( $row[ $primary ] ?? '' ) );

		$html = sprintf(
			'<div class="erfan-repeater__row%1$s" data-repeater-row><span class="erfan-repeater__handle" data-repeater-handle aria-hidden="true"></span><div class="erfan-repeater__body"><button type="button" class="erfan-repeater__summary" data-repeater-toggle aria-expanded="%2$s"><span data-repeater-summary data-placeholder="%3$s">%4$s</span></button><div class="erfan-repeater__fields">',
			$collapsed ? '' : ' is-open',
			$collapsed ? 'false' : 'true',
			esc_attr( (string) ( $subfields[ $primary ] ?? '' ) ),
			esc_html( '' !== $summary ? $summary : (string) ( $subfields[ $primary ] ?? '' ) )
		);

		foreach ( $subfields as $subfield => $label ) {
			$field_id = 'erfan-' . sanitize_html_class( $key . '-' . $index . '-' . $subfield );

			if ( false !== mb_strpos( (string) $subfield, 'answer' ) ) {
				$html .= sprintf(
					'<label class="erfan-field__label" for="%1$s">%2$s</label><textarea id="%1$s" name="%3$s" rows="3">%4$s</textarea>',
					esc_attr( $field_id ),
					esc_html( $label ),
					esc_attr( $name . '[' . $subfield . ']' ),
					esc_textarea( (string) ( $row[ $subfield ] ?? '' ) )
				);
			} else {
				$html .= sprintf(
					'<label class="erfan-field__label" for="%1$s">%2$s</label><input type="text" id="%1$s" name="%3$s" value="%4$s" data-repeater-primary />',
					esc_attr( $field_id ),
					esc_html( $label ),
					esc_attr( $name . '[' . $subfield . ']' ),
					esc_attr( (string) ( $row[ $subfield ] ?? '' ) )
				);
			}
		}

		$html .= '</div></div><div class="erfan-repeater__actions">';
		$html .= sprintf( '<button type="button" class="button-link" data-repeater-remove aria-label="%s">×</button>', esc_attr__( 'حذف ردیف', 'erfansanat' ) );
		$html .= '</div></div>';

		return $html;
	}

	/**
	 * Colour control (plain input upgraded by admin.js into a colour picker).
	 *
	 * @param string $key   Meta key.
	 * @param string $value Current colour.
	 */
	private function color_control( string $key, string $value ): void {
		printf(
			'<span class="erfan-color-field"><input type="text" id="erfan-%1$s" name="%1$s" value="%2$s" dir="ltr" class="regular-text code" placeholder="#1f2937" /><input type="color" value="%3$s" data-color-for="erfan-%1$s" aria-hidden="true" /></span>',
			esc_attr( $key ),
			esc_attr( $value ),
			esc_attr( preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? $value : '#1f2937' )
		);
	}

	/**
	 * Persist the term fields.
	 *
	 * @param int $term_id Term ID.
	 */
	public function save( $term_id ): void {
		$term_id = absint( $term_id );

		if ( ! isset( $_POST['erfan_term_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['erfan_term_nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return;
		}

		$term = get_term( $term_id );

		if ( ! $term instanceof \WP_Term || ! in_array( $term->taxonomy, $this->taxonomies, true ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_categories' ) && ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}

		foreach ( $this->fields( $term->taxonomy ) as $key => $field ) {
			if ( 'repeater' === $field['type'] ) {
				$rows = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised below.
					? wp_unslash( $_POST[ $key ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					: array();

				$normalized = Repeater::normalize( $rows, $key, true );

				if ( $normalized ) {
					update_term_meta( $term_id, $key, $normalized );
				} else {
					delete_term_meta( $term_id, $key );
				}

				continue;
			}

			$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per type below.

			switch ( $field['type'] ) {
				case 'image':
					$value = absint( $raw );
					break;

				case 'url':
					$value = esc_url_raw( (string) $raw );
					break;

				case 'color':
					$value = (string) sanitize_hex_color( (string) $raw );
					break;

				default:
					$value = in_array( $key, Schema::keys(), true )
						? Schema::sanitize( $key, $raw )
						: sanitize_text_field( (string) $raw );
			}

			if ( '' === (string) $value || '0' === (string) $value ) {
				delete_term_meta( $term_id, $key );
			} else {
				update_term_meta( $term_id, $key, $value );
			}
		}

		/* Keep WooCommerce's own key in sync so other tools keep working. */
		$thumbnail = absint( get_term_meta( $term_id, 'thumbnail', true ) );

		if ( 'product_cat' === $term->taxonomy ) {
			if ( $thumbnail > 0 ) {
				update_term_meta( $term_id, 'thumbnail_id', $thumbnail );
			} else {
				delete_term_meta( $term_id, 'thumbnail_id' );
			}
		}

		do_action( 'erfan_sanat/term_meta_saved', $term_id, $term->taxonomy );
	}
}
