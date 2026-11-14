<?php
/**
 * Shared escaped renderers and sanitizers for native metadata controls.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Admin;

final class MetaBoxFields {
	/** Render an escaped single-line text input. */
	public static function render_text_field( string $meta_key, string $label, $value, string $description = '' ): void {
		$id    = self::field_id( $meta_key );
		$value = is_scalar( $value ) ? (string) $value : '';
		?>
		<div class="es-admin-field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input class="widefat" type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( $value ); ?>" autocomplete="off">
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render an upload control that stores either an attachment ID or a URL.
	 *
	 * @param string $meta_key Meta key.
	 * @param string $label    Visible label.
	 * @param mixed  $value    Existing metadata value.
	 * @param string $kind     Either image or file.
	 * @param string $store    Either id or url.
	 */
	public static function render_media_field( string $meta_key, string $label, $value, string $kind = 'image', string $store = 'id' ): void {
		$kind       = in_array( $kind, array( 'image', 'file' ), true ) ? $kind : 'image';
		$store      = in_array( $store, array( 'id', 'url' ), true ) ? $store : 'id';
		$field_id   = self::field_id( $meta_key );
		$field_value = self::media_value_for_input( $value );
		$preview_url = self::media_preview_url( $value, $kind );
		$has_value  = '' !== $field_value;
		?>
		<div class="es-admin-field es-media-field" data-es-media-field data-media-kind="<?php echo esc_attr( $kind ); ?>" data-media-store="<?php echo esc_attr( $store ); ?>">
			<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="hidden" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( $field_value ); ?>" data-media-input>
			<div class="es-media-preview" data-media-preview>
				<?php if ( $has_value && '' !== $preview_url && 'image' === $kind ) : ?>
					<img src="<?php echo esc_url( $preview_url ); ?>" alt="" loading="lazy">
				<?php elseif ( $has_value && '' !== $preview_url ) : ?>
					<a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'مشاهده فایل انتخاب‌شده', 'erfansanat-pro' ); ?></a>
				<?php elseif ( $has_value ) : ?>
					<span class="es-media-value"><?php echo esc_html( $field_value ); ?></span>
				<?php endif; ?>
			</div>
			<div class="es-media-actions">
				<button class="button" type="button" data-media-upload><?php echo esc_html( 'image' === $kind ? __( 'انتخاب تصویر', 'erfansanat-pro' ) : __( 'انتخاب فایل', 'erfansanat-pro' ) ); ?></button>
				<button class="button-link-delete" type="button" data-media-remove<?php echo $has_value ? '' : ' hidden'; ?>><?php esc_html_e( 'حذف فایل', 'erfansanat-pro' ); ?></button>
			</div>
		</div>
		<?php
	}

	/** Render a gallery control whose stored legacy format is comma-separated IDs. */
	public static function render_gallery_field( string $meta_key, string $label, $value ): void {
		$ids      = self::normalize_id_list( $value );
		$field_id = self::field_id( $meta_key );
		?>
		<div class="es-admin-field es-gallery-field" data-es-gallery-field>
			<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="hidden" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" data-gallery-input>
			<div class="es-gallery-preview" data-gallery-preview>
				<?php foreach ( $ids as $attachment_id ) : ?>
					<?php
					$image = wp_get_attachment_image( $attachment_id, 'thumbnail', false, array( 'loading' => 'lazy' ) );
					if ( ! $image ) {
						continue;
					}
					?>
					<div class="es-gallery-item" data-gallery-item data-attachment-id="<?php echo esc_attr( (string) $attachment_id ); ?>">
						<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image(). ?>
						<button type="button" class="button-link-delete" data-gallery-remove aria-label="<?php esc_attr_e( 'حذف تصویر از گالری', 'erfansanat-pro' ); ?>">&times;</button>
					</div>
				<?php endforeach; ?>
			</div>
			<button class="button" type="button" data-gallery-upload><?php esc_html_e( 'انتخاب تصاویر گالری', 'erfansanat-pro' ); ?></button>
			<p class="description"><?php esc_html_e( 'شناسهٔ فایل‌ها با ویرگول و در همین متای قدیمی ذخیره می‌شود.', 'erfansanat-pro' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render a searchable multi-select with IDs stored as a legacy-compatible array.
	 *
	 * @param string $meta_key    Meta key.
	 * @param string $label       Field label.
	 * @param mixed  $value       Existing array of IDs.
	 * @param string $object_type products, projects, or project_type.
	 */
	public static function render_relationship_field( string $meta_key, string $label, $value, string $object_type ): void {
		$ids        = self::normalize_id_list( $value );
		$search_id  = self::field_id( $meta_key ) . '-search';
		$results_id = self::field_id( $meta_key ) . '-results';
		?>
		<div class="es-admin-field es-relationship-field" data-es-relationship data-object-type="<?php echo esc_attr( $object_type ); ?>" data-meta-key="<?php echo esc_attr( $meta_key ); ?>">
			<label for="<?php echo esc_attr( $search_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="hidden" name="_es_relationship_present[]" value="<?php echo esc_attr( $meta_key ); ?>">
			<div class="es-relationship-selected" data-relationship-selected>
				<?php foreach ( $ids as $id ) : ?>
					<?php self::render_relationship_chip( $meta_key, $object_type, $id ); ?>
				<?php endforeach; ?>
			</div>
			<input class="widefat" type="search" id="<?php echo esc_attr( $search_id ); ?>" data-relationship-search autocomplete="off" aria-controls="<?php echo esc_attr( $results_id ); ?>" aria-autocomplete="list" placeholder="<?php esc_attr_e( 'برای جستجو حداقل دو حرف وارد کنید…', 'erfansanat-pro' ); ?>">
			<div class="es-relationship-results" id="<?php echo esc_attr( $results_id ); ?>" data-relationship-results role="listbox" hidden></div>
			<p class="description" data-relationship-status aria-live="polite"><?php esc_html_e( 'برای انتخاب چند مورد جستجو کنید؛ موارد انتخاب‌شده حفظ می‌شوند.', 'erfansanat-pro' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render a JetEngine-compatible item-N repeater.
	 *
	 * @param string $meta_key Repeater meta key.
	 * @param string $label    Repeater label.
	 * @param mixed  $value    Existing repeater array.
	 * @param array  $fields   Field definitions: key, label, type.
	 */
	public static function render_repeater( string $meta_key, string $label, $value, array $fields ): void {
		$rows = array();
		if ( is_array( $value ) ) {
			foreach ( $value as $row ) {
				if ( is_array( $row ) ) {
					$rows[] = $row;
				}
			}
		}

		?>
		<section class="es-admin-field es-repeater" data-es-repeater data-meta-key="<?php echo esc_attr( $meta_key ); ?>" data-row-label="<?php esc_attr_e( 'ردیف', 'erfansanat-pro' ); ?>">
			<div class="es-repeater-heading">
				<h4><?php echo esc_html( $label ); ?></h4>
				<input type="hidden" name="_es_repeater_present[]" value="<?php echo esc_attr( $meta_key ); ?>">
			</div>
			<div class="es-repeater-rows" data-repeater-rows>
				<?php foreach ( $rows as $index => $row ) : ?>
					<?php self::render_repeater_row( $meta_key, $row, $fields, $index, false ); ?>
				<?php endforeach; ?>
			</div>
			<button class="button" type="button" data-repeater-add><?php esc_html_e( 'افزودن ردیف', 'erfansanat-pro' ); ?></button>
			<template data-repeater-template>
				<?php self::render_repeater_row( $meta_key, array(), $fields, 0, true ); ?>
			</template>
		</section>
		<?php
	}

	/** Normalize an array, serialized string, or comma-separated list to positive IDs. */
	public static function normalize_id_list( $value ): array {
		if ( is_string( $value ) ) {
			$maybe_unserialized = maybe_unserialize( $value );
			if ( is_array( $maybe_unserialized ) ) {
				$value = $maybe_unserialized;
			} else {
				$value = preg_split( '/[,\s]+/', trim( $value ), -1, PREG_SPLIT_NO_EMPTY );
			}
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $candidate ) {
			if ( ! is_scalar( $candidate ) || '' === (string) $candidate ) {
				continue;
			}
			$id = absint( $candidate );
			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}

		return array_values( $ids );
	}

	/** Sanitize a media input while retaining attachment-ID or URL formats. */
	public static function sanitize_media_value( $value ) {
		if ( is_array( $value ) ) {
			foreach ( array( 'id', 'ID', 'attachment_id' ) as $id_key ) {
				if ( isset( $value[ $id_key ] ) ) {
					$value = $value[ $id_key ];
					break;
				}
			}
			if ( is_array( $value ) ) {
				foreach ( array( 'url', 'src' ) as $url_key ) {
					if ( isset( $value[ $url_key ] ) ) {
						$value = $value[ $url_key ];
						break;
					}
				}
			}
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		if ( ctype_digit( $value ) ) {
			return absint( $value );
		}

		return esc_url_raw( $value, array( 'http', 'https' ) );
	}

	/** Sanitize a submitted repeater into item-0, item-1, ... structure. */
	public static function sanitize_repeater( $value, array $fields ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$field_types = array();
		foreach ( $fields as $field ) {
			if ( is_array( $field ) && isset( $field['key'] ) ) {
				$field_types[ (string) $field['key'] ] = isset( $field['type'] ) && 'textarea' === $field['type'] ? 'textarea' : 'text';
			}
		}

		$clean_rows = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$clean_row = array();
			$has_value = false;
			foreach ( $field_types as $field_key => $field_type ) {
				$raw = isset( $row[ $field_key ] ) && is_scalar( $row[ $field_key ] ) ? (string) $row[ $field_key ] : '';
				$clean_value = 'textarea' === $field_type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
				$clean_row[ $field_key ] = $clean_value;
				if ( '' !== trim( $clean_value ) ) {
					$has_value = true;
				}
			}

			if ( $has_value ) {
				$clean_rows[] = $clean_row;
			}
		}

		$repeater = array();
		foreach ( $clean_rows as $index => $row ) {
			$repeater[ 'item-' . $index ] = $row;
		}

		return $repeater;
	}

	private static function render_relationship_chip( string $meta_key, string $object_type, int $id ): void {
		$label = self::relationship_label( $object_type, $id );
		?>
		<span class="es-relationship-chip" data-relationship-chip data-item-id="<?php echo esc_attr( (string) $id ); ?>">
			<span class="es-relationship-chip-label"><?php echo esc_html( $label ); ?></span>
			<input type="hidden" name="<?php echo esc_attr( $meta_key ); ?>[]" value="<?php echo esc_attr( (string) $id ); ?>">
			<button class="es-relationship-remove" type="button" data-relationship-remove aria-label="<?php echo esc_attr( sprintf( __( 'حذف %s', 'erfansanat-pro' ), $label ) ); ?>">&times;</button>
		</span>
		<?php
	}

	private static function relationship_label( string $object_type, int $id ): string {
		if ( 'project_type' === $object_type ) {
			$term = get_term( $id, 'project_type' );
			return $term instanceof \WP_Term ? $term->name : sprintf( __( 'شناسهٔ نوع پروژه: %d', 'erfansanat-pro' ), $id );
		}

		$post = get_post( $id );
		if ( $post instanceof \WP_Post ) {
			$title = get_the_title( $post );
			return '' !== $title ? $title : sprintf( __( 'بدون عنوان (#%d)', 'erfansanat-pro' ), $id );
		}

		return sprintf( __( 'مورد حذف‌شده (#%d)', 'erfansanat-pro' ), $id );
	}

	private static function render_repeater_row( string $meta_key, array $row, array $fields, int $index, bool $template ): void {
		$item_key = 'item-' . $index;
		?>
		<div class="es-repeater-row" data-repeater-row data-item-key="<?php echo esc_attr( $item_key ); ?>">
			<div class="es-repeater-row-heading">
				<strong data-repeater-row-title><?php echo esc_html( sprintf( __( 'ردیف %s', 'erfansanat-pro' ), number_format_i18n( $index + 1 ) ) ); ?></strong>
				<button class="button-link-delete" type="button" data-repeater-remove><?php esc_html_e( 'حذف ردیف', 'erfansanat-pro' ); ?></button>
			</div>
			<div class="es-repeater-fields">
				<?php foreach ( $fields as $field ) : ?>
					<?php
					if ( ! is_array( $field ) || empty( $field['key'] ) ) {
						continue;
					}
					$field_key = (string) $field['key'];
					$field_type = isset( $field['type'] ) && 'textarea' === $field['type'] ? 'textarea' : 'text';
					$field_label = isset( $field['label'] ) ? (string) $field['label'] : $field_key;
					$field_value = isset( $row[ $field_key ] ) && is_scalar( $row[ $field_key ] ) ? (string) $row[ $field_key ] : '';
					$field_id = self::field_id( $meta_key . '-' . $item_key . '-' . $field_key );
					$field_name = $template ? '' : $meta_key . '[' . $item_key . '][' . $field_key . ']';
					?>
					<div class="es-admin-field es-repeater-subfield">
						<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field_label ); ?></label>
						<?php if ( 'textarea' === $field_type ) : ?>
							<textarea class="widefat" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field_name ); ?>" rows="3" data-repeater-field="<?php echo esc_attr( $field_key ); ?>"<?php echo $template ? ' disabled' : ''; ?>><?php echo esc_textarea( $field_value ); ?></textarea>
						<?php else : ?>
							<input class="widefat" type="text" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo esc_attr( $field_value ); ?>" data-repeater-field="<?php echo esc_attr( $field_key ); ?>"<?php echo $template ? ' disabled' : ''; ?>>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private static function media_value_for_input( $value ): string {
		$clean = self::sanitize_media_value( $value );
		return is_scalar( $clean ) ? (string) $clean : '';
	}

	private static function media_preview_url( $value, string $kind ): string {
		$clean = self::sanitize_media_value( $value );
		if ( is_int( $clean ) && $clean > 0 ) {
			if ( 'image' === $kind ) {
				$url = wp_get_attachment_image_url( $clean, 'medium' );
				return is_string( $url ) ? $url : '';
			}

			$url = wp_get_attachment_url( $clean );
			return is_string( $url ) ? $url : '';
		}

		return is_string( $clean ) ? $clean : '';
	}

	private static function field_id( string $meta_key ): string {
		$id = sanitize_key( str_replace( '_', '-', $meta_key ) );
		return 'es-field-' . ( '' !== $id ? $id : 'meta' );
	}
}
