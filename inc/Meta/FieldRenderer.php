<?php
/**
 * Field renderer for the native meta box system.
 *
 * Produces the admin markup for every supported field type. All output is
 * escaped here, so meta boxes only ever declare field definitions.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

use ErfanSanat\Theme\Core\ViewCounter;

defined('ABSPATH') || exit;

/**
 * Renders field controls and full field rows.
 */
final class FieldRenderer {

	/** Default request array name used by the meta boxes. */
	public const DEFAULT_PREFIX = 'erfansanat_meta';

	/** Request array name used by the term meta boxes. */
	public const TERM_PREFIX = 'erfansanat_term_meta';

	/** Placeholder replaced with the row index inside repeater templates. */
	public const INDEX_PLACEHOLDER = '__INDEX__';

	/**
	 * Render a full set of fields for an object.
	 *
	 * @param array<int, array<string, mixed>> $fields      Field definitions.
	 * @param int                              $object_id   Post or term ID (0 for "add new" forms).
	 * @param string                           $object_type Either `post` or `term`.
	 * @param string                           $prefix      Request array name.
	 */
	public static function render_fields( array $fields, int $object_id, string $object_type = 'post', string $prefix = self::DEFAULT_PREFIX ): string {
		$html = '<div class="es-fields">';

		foreach ($fields as $field) {
			$html .= self::render_field($field, $object_id, $object_type, $prefix);
		}

		return $html . '</div>';
	}

	/**
	 * Render one field row, reading its current value from the database.
	 *
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Post or term ID.
	 * @param string               $object_type Either `post` or `term`.
	 * @param string               $prefix      Request array name.
	 */
	public static function render_field( array $field, int $object_id, string $object_type = 'post', string $prefix = self::DEFAULT_PREFIX ): string {
		if (! isset($field['key'], $field['type'])) {
			return '';
		}

		$key   = (string) $field['key'];
		$type  = (string) $field['type'];
		$width = isset($field['width']) ? (string) $field['width'] : 'half';
		$id    = 'es-field-' . sanitize_html_class($key);

		$value = self::read_value($field, $object_id, $object_type);

		$label = isset($field['label']) ? (string) $field['label'] : $key;

		$html  = sprintf(
			'<div class="es-field es-field--%s" data-es-field="%s">',
			esc_attr($width),
			esc_attr($key)
		);

		if ('counters' !== $type) {
			$html .= sprintf(
				'<label class="es-field__label" for="%s">%s%s</label>',
				esc_attr($id),
				esc_html($label),
				! empty($field['required']) ? '<span class="es-field__required" aria-hidden="true">*</span>' : ''
			);
		} else {
			$html .= sprintf('<span class="es-field__label">%s</span>', esc_html($label));
		}

		$html .= '<div class="es-field__control">';

		if ('repeater' === $type) {
			$subfields = isset($field['subfields']) && is_array($field['subfields']) ? $field['subfields'] : array();

			$html .= RepeaterField::render($key, $subfields, is_array($value) ? $value : array(), $prefix);
		} else {
			$html .= self::render_control($field, $value, $prefix . '[' . $key . ']', $id);
		}

		$html .= '</div>';

		if (! empty($field['description'])) {
			$html .= sprintf('<p class="es-field__hint">%s</p>', esc_html((string) $field['description']));
		}

		return $html . '</div>';
	}

	/**
	 * Render a single control.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Current value.
	 * @param string               $name  Request field name (repeatable for checkboxes).
	 * @param string               $id    Control DOM id.
	 */
	public static function render_control( array $field, $value, string $name, string $id ): string {
		$type = isset($field['type']) ? (string) $field['type'] : 'text';

		switch ($type) {
			case 'textarea':
				return self::control_textarea($field, (string) $value, $name, $id);

			case 'select':
				return self::control_select($field, (string) $value, $name, $id);

			case 'media':
				return self::control_media((int) $value, $name, $id);

			case 'gallery':
				return self::control_gallery((string) $value, $name, $id);

			case 'file':
				return self::control_file((string) $value, $name, $id);

			case 'posts':
			case 'terms':
				return self::control_objects($field, is_array($value) ? $value : array(), $name, $id);

			case 'counters':
				return self::control_counters($field, is_array($value) ? $value : array());

			case 'url':
			case 'email':
			case 'number':
			case 'text':
			default:
				return self::control_input($field, (string) $value, $name, $id);
		}
	}

	/**
	 * Read the current value of a field from the database.
	 *
	 * @param array<string, mixed> $field       Field definition.
	 * @param int                  $object_id   Post or term ID.
	 * @param string               $object_type Either `post` or `term`.
	 * @return mixed
	 */
	private static function read_value( array $field, int $object_id, string $object_type ) {
		$type = (string) $field['type'];
		$key  = (string) $field['key'];

		if ('counters' === $type) {
			$counters = array();

			foreach (self::counter_keys($field) as $counter_key) {
				$counters[ $counter_key ] = ViewCounter::get($object_id, $counter_key, $object_type);
			}

			return $counters;
		}

		if ($object_id <= 0) {
			return in_array($type, array( 'repeater', 'posts', 'terms' ), true) ? array() : '';
		}

		if ('repeater' === $type) {
			$subfields = isset($field['subfields']) && is_array($field['subfields']) ? $field['subfields'] : array();

			return MetaStore::get_rows($object_id, $key, $subfields, $object_type);
		}

		if (in_array($type, array( 'posts', 'terms' ), true)) {
			return MetaStore::get_ids($object_id, $key, $object_type);
		}

		if ('media' === $type) {
			return MetaStore::get_string($object_id, $key, $object_type);
		}

		return MetaStore::get_string($object_id, $key, $object_type);
	}

	/**
	 * Counter meta keys declared by a `counters` field.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @return array<int, string>
	 */
	private static function counter_keys( array $field ): array {
		$keys = isset($field['keys']) && is_array($field['keys']) ? $field['keys'] : Keys::view_counters();

		return array_values(array_map('strval', $keys));
	}

	/**
	 * Text-like input control.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param string               $value Current value.
	 * @param string               $name  Request field name.
	 * @param string               $id    Control DOM id.
	 */
	private static function control_input( array $field, string $value, string $name, string $id ): string {
		$type        = (string) $field['type'];
		$input_type  = 'number' === $type ? 'number' : ('email' === $type ? 'email' : ('url' === $type ? 'url' : 'text'));
		$dir         = ! empty($field['dir']) ? (string) $field['dir'] : ('url' === $type || 'email' === $type ? 'ltr' : '');
		$placeholder = isset($field['placeholder']) ? (string) $field['placeholder'] : '';
		$extra       = '';

		if ('number' === $input_type) {
			$extra = ' min="0" step="1" inputmode="numeric"';
		}

		return sprintf(
			'<input type="%1$s" class="es-input" id="%2$s" name="%3$s" value="%4$s"%5$s%6$s%7$s />',
			esc_attr($input_type),
			esc_attr($id),
			esc_attr($name),
			esc_attr($value),
			'' !== $dir ? ' dir="' . esc_attr($dir) . '"' : '',
			'' !== $placeholder ? ' placeholder="' . esc_attr($placeholder) . '"' : '',
			$extra
		);
	}

	/**
	 * Textarea control.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param string               $value Current value.
	 * @param string               $name  Request field name.
	 * @param string               $id    Control DOM id.
	 */
	private static function control_textarea( array $field, string $value, string $name, string $id ): string {
		$rows        = isset($field['rows']) ? absint($field['rows']) : 4;
		$placeholder = isset($field['placeholder']) ? (string) $field['placeholder'] : '';

		return sprintf(
			'<textarea class="es-input es-input--textarea" id="%1$s" name="%2$s" rows="%3$d"%4$s>%5$s</textarea>',
			esc_attr($id),
			esc_attr($name),
			max(2, $rows),
			'' !== $placeholder ? ' placeholder="' . esc_attr($placeholder) . '"' : '',
			esc_textarea($value)
		);
	}

	/**
	 * Select control.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param string               $value Current value.
	 * @param string               $name  Request field name.
	 * @param string               $id    Control DOM id.
	 */
	private static function control_select( array $field, string $value, string $name, string $id ): string {
		$options = isset($field['options']) && is_array($field['options']) ? $field['options'] : array();

		$html = sprintf('<select class="es-input es-input--select" id="%s" name="%s">', esc_attr($id), esc_attr($name));

		foreach ($options as $option_value => $option_label) {
			$html .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr((string) $option_value),
				selected((string) $option_value, $value, false),
				esc_html((string) $option_label)
			);
		}

		return $html . '</select>';
	}

	/**
	 * Single media (attachment) picker.
	 *
	 * @param int    $value Current attachment ID.
	 * @param string $name  Request field name.
	 * @param string $id    Control DOM id.
	 */
	private static function control_media( int $value, string $name, string $id ): string {
		$preview = '';

		if ($value > 0) {
			$image = wp_get_attachment_image($value, 'medium', false, array( 'class' => 'es-media__image' ));

			if ('' !== $image) {
				$preview = $image;
			}
		}

		return sprintf(
			'<div class="es-media" data-es-media>
				<input type="hidden" id="%1$s" name="%2$s" value="%3$s" data-es-media-input />
				<div class="es-media__box" data-es-media-box>%4$s<span class="es-media__empty"%5$s>%6$s</span></div>
				<div class="es-media__actions">
					<button type="button" class="es-button" data-es-media-select>%7$s</button>
					<button type="button" class="es-button es-button--danger"%8$s data-es-media-remove>%9$s</button>
				</div>
			</div>',
			esc_attr($id),
			esc_attr($name),
			esc_attr((string) $value),
			$preview, // Already escaped by wp_get_attachment_image().
			$value > 0 ? ' hidden' : '',
			esc_html__('تصویری انتخاب نشده است.', 'erfansanat-pro'),
			esc_html__('انتخاب تصویر', 'erfansanat-pro'),
			$value > 0 ? '' : ' hidden',
			esc_html__('حذف تصویر', 'erfansanat-pro')
		);
	}

	/**
	 * Multi-image gallery picker storing a comma separated ID list.
	 *
	 * @param string $value Current comma separated ID list.
	 * @param string $name  Request field name.
	 * @param string $id    Control DOM id.
	 */
	private static function control_gallery( string $value, string $name, string $id ): string {
		$ids  = wp_parse_id_list($value);
		$list = '';

		foreach ($ids as $attachment_id) {
			$image = wp_get_attachment_image($attachment_id, 'thumbnail', false, array( 'class' => 'es-gallery__image' ));

			$list .= sprintf(
				'<li class="es-gallery__item" data-es-gallery-item data-id="%1$d">%2$s<button type="button" class="es-gallery__remove" data-es-gallery-remove aria-label="%3$s"><span aria-hidden="true">&times;</span></button></li>',
				absint($attachment_id),
				$image,
				esc_attr__('حذف تصویر', 'erfansanat-pro')
			);
		}

		return sprintf(
			'<div class="es-gallery" data-es-gallery>
				<input type="hidden" id="%1$s" name="%2$s" value="%3$s" data-es-gallery-input />
				<ul class="es-gallery__list" data-es-gallery-list>%4$s</ul>
				<button type="button" class="es-button" data-es-gallery-add>%5$s</button>
			</div>',
			esc_attr($id),
			esc_attr($name),
			esc_attr(implode(',', $ids)),
			$list, // Built from wp_get_attachment_image() output and escaped markup above.
			esc_html__('افزودن تصاویر', 'erfansanat-pro')
		);
	}

	/**
	 * File URL picker (media library URL or a manually pasted URL).
	 *
	 * @param string $value Current URL.
	 * @param string $name  Request field name.
	 * @param string $id    Control DOM id.
	 */
	private static function control_file( string $value, string $name, string $id ): string {
		$file_name = '';

		if ('' !== $value) {
			$path = wp_parse_url($value, PHP_URL_PATH);

			if (is_string($path) && '' !== $path) {
				$file_name = wp_basename($path);
			}
		}

		return sprintf(
			'<div class="es-file" data-es-file>
				<input type="url" class="es-input es-input--url" id="%1$s" name="%2$s" value="%3$s" dir="ltr" data-es-file-input />
				<button type="button" class="es-button" data-es-file-select>%4$s</button>
				<span class="es-file__name" data-es-file-name>%5$s</span>
			</div>',
			esc_attr($id),
			esc_attr($name),
			esc_attr($value),
			esc_html__('انتخاب فایل', 'erfansanat-pro'),
			esc_html($file_name)
		);
	}

	/**
	 * Searchable multi-select for posts or terms, stored as an ID array.
	 *
	 * The selected items are rendered as removable chips inside the form, so the
	 * value survives even when JavaScript is unavailable.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param array<int, mixed>    $value Selected object IDs.
	 * @param string               $name  Request field name.
	 * @param string               $id    Control DOM id.
	 */
	private static function control_objects( array $field, array $value, string $name, string $id ): string {
		$type     = (string) $field['type'];
		$ids      = Sanitizer::ids($value);
		$chips    = '';
		$is_terms = 'terms' === $type;

		foreach ($ids as $object_id) {
			$title = '';

			if ($is_terms) {
				$term = get_term($object_id);

				if ($term instanceof \WP_Term) {
					$title = $term->name;
				}
			} else {
				$post = get_post($object_id);

				if ($post instanceof \WP_Post) {
					$title = '' !== $post->post_title
						? $post->post_title
						: sprintf(/* translators: %d: post ID. */ __('(بدون عنوان) #%d', 'erfansanat-pro'), $post->ID);
				}
			}

			if ('' === $title) {
				continue;
			}

			$chips .= sprintf(
				'<span class="es-chip" data-es-chip data-id="%1$d"><span class="es-chip__text">%2$s</span><button type="button" class="es-chip__remove" data-es-chip-remove aria-label="%3$s"><span aria-hidden="true">&times;</span></button><input type="hidden" name="%4$s[]" value="%1$d" data-es-chip-input /></span>',
				absint($object_id),
				esc_html($title),
				esc_attr__('حذف مورد', 'erfansanat-pro'),
				esc_attr($name)
			);
		}

		$post_type = isset($field['post_type']) ? (string) $field['post_type'] : '';
		$taxonomy  = isset($field['taxonomy']) ? (string) $field['taxonomy'] : '';

		return sprintf(
			'<div class="es-object" data-es-object data-object-type="%1$s" data-post-type="%2$s" data-taxonomy="%3$s" data-input-name="%4$s">
				<div class="es-object__chips" data-es-chips>%5$s</div>
				<div class="es-object__search">
					<input type="text" class="es-input es-input--search" id="%6$s" data-es-object-input role="combobox" aria-expanded="false" autocomplete="off" placeholder="%7$s" />
					<span class="es-object__spinner" data-es-spinner hidden></span>
				</div>
				<ul class="es-object__results" data-es-results role="listbox" hidden></ul>
			</div>',
			esc_attr($is_terms ? 'term' : 'post'),
			esc_attr($post_type),
			esc_attr($taxonomy),
			esc_attr($name),
			$chips,
			esc_attr($id),
			esc_attr__('برای جستجو تایپ کنید…', 'erfansanat-pro')
		);
	}

	/**
	 * Read-only view counter readout with optional reset toggles.
	 *
	 * @param array<string, mixed> $field  Field definition.
	 * @param array<string, mixed> $values Counter key => value.
	 */
	private static function control_counters( array $field, array $values ): string {
		$labels = isset($field['labels']) && is_array($field['labels']) ? $field['labels'] : array();
		$allow_reset = ! isset($field['reset']) || (bool) $field['reset'];

		$html = '<div class="es-counters" data-es-counters>';

		foreach ($values as $counter_key => $count) {
			$label = isset($labels[ $counter_key ])
				? (string) $labels[ $counter_key ]
				: (string) $counter_key;

			$html .= sprintf(
				'<div class="es-counter"><span class="es-counter__label">%1$s</span><strong class="es-counter__value">%2$s</strong></div>',
				esc_html($label),
				esc_html(ViewCounter::format((int) $count))
			);
		}

		if ($allow_reset) {
			$html .= '<div class="es-counters__actions">';

			foreach (array_keys($values) as $counter_key) {
				$html .= sprintf(
					'<label class="es-checkbox"><input type="checkbox" name="erfansanat_reset_counter[%1$s]" value="1" /><span>%2$s</span></label>',
					esc_attr((string) $counter_key),
					sprintf(/* translators: %s: counter meta key. */ esc_html__('بازنشانی «%s»', 'erfansanat-pro'), esc_html((string) $counter_key))
				);
			}

			$html .= '</div>';
		}

		return $html . '</div>';
	}
}
