<?php
/**
 * Repeater field renderer.
 *
 * Renders and templates the JetEngine-compatible repeater markup:
 * `meta[key][item-N][subfield]` rows that are re-indexed on every structural
 * change, so the stored array always reads `item-0 … item-N` in order.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

defined('ABSPATH') || exit;

/**
 * Builds the markup for repeatable field groups.
 */
final class RepeaterField {

	/**
	 * Render a repeater control.
	 *
	 * @param string                           $meta_key  Repeater meta key.
	 * @param array<int, array<string, mixed>> $subfields Subfield definitions.
	 * @param array<int, array<string, mixed>> $rows      Ordered rows of values.
	 * @param string                           $prefix    Request array name.
	 */
	public static function render( string $meta_key, array $subfields, array $rows, string $prefix = FieldRenderer::DEFAULT_PREFIX ): string {
		if (array() === $subfields) {
			return '';
		}

		$rows_html = '';
		$index     = 0;

		foreach ($rows as $row) {
			$rows_html .= self::row($meta_key, $subfields, $row, $prefix, (string) $index);
			++$index;
		}

		/*
		 * Existing rows keep their real index so the markup submits the legacy
		 * `item-N` shape even without JavaScript. The `<template>` row carries
		 * INDEX_PLACEHOLDER instead; the JavaScript layer swaps it for the index
		 * of the row being appended, then re-indexes every row in order.
		 */
		return sprintf(
			'<div class="es-repeater" data-es-repeater data-key="%1$s">
				<div class="es-repeater__rows" data-es-rows>%2$s</div>
				<div class="es-repeater__empty"%3$s data-es-empty>%4$s</div>
				<template data-es-template>%5$s</template>
				<button type="button" class="es-button es-button--add" data-es-add>%6$s</button>
			</div>',
			esc_attr($meta_key),
			$rows_html,
			array() === $rows ? '' : ' hidden',
			esc_html__('هنوز ردیفی ثبت نشده است.', 'erfansanat-pro'),
			self::row($meta_key, $subfields, array(), $prefix, FieldRenderer::INDEX_PLACEHOLDER),
			esc_html__('افزودن ردیف', 'erfansanat-pro')
		);
	}

	/**
	 * Render one repeater row.
	 *
	 * @param string                           $meta_key  Repeater meta key.
	 * @param array<int, array<string, mixed>> $subfields Subfield definitions.
	 * @param array<string, mixed>             $values    Current row values.
	 * @param string                           $prefix    Request array name.
	 * @param string                           $index     Row index, or the template placeholder.
	 */
	private static function row( string $meta_key, array $subfields, array $values, string $prefix, string $index ): string {
		$fields_html = '';
		$item        = 'item-' . $index;

		foreach ($subfields as $subfield) {
			if (! isset($subfield['key'])) {
				continue;
			}

			$sub_key   = (string) $subfield['key'];
			$sub_label = isset($subfield['label']) ? (string) $subfield['label'] : $sub_key;
			$width     = isset($subfield['width']) ? (string) $subfield['width'] : 'half';
			$value     = $values[ $sub_key ] ?? '';
			$name      = $prefix . '[' . $meta_key . '][' . $item . '][' . $sub_key . ']';
			$id        = 'es-' . sanitize_html_class($meta_key) . '-' . sanitize_html_class($item) . '-' . sanitize_html_class($sub_key);

			$fields_html .= sprintf(
				'<div class="es-field es-field--%1$s"><label class="es-field__label" for="%2$s">%3$s</label><div class="es-field__control">%4$s</div>%5$s</div>',
				esc_attr($width),
				esc_attr($id),
				esc_html($sub_label),
				FieldRenderer::render_control($subfield, $value, $name, $id),
				! empty($subfield['description']) ? '<p class="es-field__hint">' . esc_html((string) $subfield['description']) . '</p>' : ''
			);
		}

		return sprintf(
			'<div class="es-repeater__row" data-es-row data-es-item="%1$s">
				<div class="es-repeater__head">
					<span class="es-repeater__index" data-es-index>%2$s</span>
					<div class="es-repeater__tools">
						<button type="button" class="es-icon-button" data-es-move="up" title="%3$s" aria-label="%3$s"><span aria-hidden="true">↑</span></button>
						<button type="button" class="es-icon-button" data-es-move="down" title="%4$s" aria-label="%4$s"><span aria-hidden="true">↓</span></button>
						<button type="button" class="es-icon-button es-icon-button--danger" data-es-remove title="%5$s" aria-label="%5$s"><span aria-hidden="true">&times;</span></button>
					</div>
				</div>
				<div class="es-repeater__fields">%6$s</div>
			</div>',
			esc_attr($item),
			esc_html__('ردیف', 'erfansanat-pro'),
			esc_attr__('انتقال به بالا', 'erfansanat-pro'),
			esc_attr__('انتقال به پایین', 'erfansanat-pro'),
			esc_attr__('حذف ردیف', 'erfansanat-pro'),
			$fields_html
		);
	}
}
