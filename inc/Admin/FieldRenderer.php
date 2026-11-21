<?php
/**
 * Admin Field Renderer Component Engine.
 * Renders modern, responsive Persian UI controls for Theme Options.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class FieldRenderer {

    /**
     * Resolve relative asset path for admin previews cleanly.
     */
    protected static function resolvePreviewUrl(string $val): string {
        $trimmed = trim($val);
        if ($trimmed === '') {
            return '';
        }
        if (function_exists('es_resolve_url')) {
            return es_resolve_url($trimmed, '');
        }
        if (preg_match('#^(https?:)?//#i', $trimmed) || str_starts_with($trimmed, '/')) {
            return $trimmed;
        }
        return function_exists('es_asset') ? es_asset($trimmed) : $trimmed;
    }

    /**
     * Render a single field control.
     *
     * @param string $key    Field key.
     * @param array  $field  Field definition.
     * @param mixed  $value  Current value.
     * @param string $prefix Input name prefix.
     */
    public static function renderField(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        $type  = $field['type'] ?? 'text';
        $label = $field['label'] ?? $key;
        $desc  = $field['desc'] ?? '';

        $width = '';
        if (isset($field['width'])) {
            if ($field['width'] === 'half') {
                $width = ' es-field--half';
            } elseif ($field['width'] === 'third') {
                $width = ' es-field--third';
            }
        }

        $name        = $prefix . '[' . $key . ']';
        $cleanPrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $prefix);
        $cleanPrefix = preg_replace('/-+/', '-', (string) $cleanPrefix);
        $cleanPrefix = trim((string) $cleanPrefix, '-');
        $id          = 'es-' . preg_replace('/^es[_-]/', '', $cleanPrefix) . '-' . $key;
        $searchKey   = mb_strtolower($label . ' ' . $desc . ' ' . $key);

        if ($type === 'sortable') {
            $choices        = $field['choices'] ?? [];
            $searchKeywords = implode(' ', array_values($choices));
            $searchKey      = mb_strtolower($label . ' ' . $desc . ' ' . $key . ' ' . $searchKeywords);

            printf(
                '<div class="es-field es-field--sortable%s" data-field="%s" data-search="%s">',
                esc_attr($width),
                esc_attr($key),
                esc_attr($searchKey)
            );

            if (!empty($label)) {
                echo '<div class="es-field__label">';
                echo '<span class="es-field__title">' . esc_html($label) . '</span>';
                if (!empty($desc)) {
                    echo '<span class="es-field__desc">' . esc_html($desc) . '</span>';
                }
                echo '</div>';
            }

            echo '<div class="es-field__control">';
            self::renderSortable($key, $field, $value, $prefix);
            echo '</div></div>';
            return;
        }

        if ($type === 'repeater') {
            printf(
                '<div class="es-field es-field--repeater%s" data-field="%s" data-search="%s">',
                esc_attr($width),
                esc_attr($key),
                esc_attr($searchKey)
            );

            if (!empty($label)) {
                echo '<div class="es-field__label">';
                echo '<span class="es-field__title">' . esc_html($label) . '</span>';
                if (!empty($desc)) {
                    echo '<span class="es-field__desc">' . esc_html($desc) . '</span>';
                }
                echo '</div>';
            }

            echo '<div class="es-field__control">';
            self::renderRepeater($key, $field, $value, $prefix);
            echo '</div></div>';
            return;
        }

        $isGrouped = in_array($type, ['toggle', 'checkbox', 'image', 'video', 'color', 'range'], true);

        printf(
            '<div class="es-field es-field--%s%s" data-field="%s" data-search="%s">',
            esc_attr($type),
            esc_attr($width),
            esc_attr($key),
            esc_attr($searchKey)
        );

        echo '<div class="es-field__label">';
        if ($isGrouped) {
            echo '<span class="es-field__title">' . esc_html($label) . '</span>';
        } else {
            echo '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        }

        if (!empty($desc)) {
            echo '<span class="es-field__desc">' . esc_html($desc) . '</span>';
        }
        echo '</div>';

        echo '<div class="es-field__control">';

        switch ($type) {
            case 'textarea':
                printf(
                    '<textarea id="%s" name="%s" rows="4" class="es-textarea">%s</textarea>',
                    esc_attr($id),
                    esc_attr($name),
                    esc_textarea((string) $value)
                );
                break;

            case 'code':
                printf(
                    '<textarea id="%s" name="%s" rows="6" class="es-code" spellcheck="false" dir="ltr">%s</textarea>',
                    esc_attr($id),
                    esc_attr($name),
                    esc_textarea((string) $value)
                );
                break;

            case 'number':
                $minAttr = isset($field['min']) ? ' min="' . esc_attr((string) $field['min']) . '"' : '';
                $maxAttr = isset($field['max']) ? ' max="' . esc_attr((string) $field['max']) . '"' : '';
                printf(
                    '<input type="number" id="%s" name="%s" value="%s" class="es-input es-input--number"%s%s />',
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr((string) $value),
                    $minAttr,
                    $maxAttr
                );
                break;

            case 'range':
                $min  = $field['min'] ?? 0;
                $max  = $field['max'] ?? 100;
                $step = $field['step'] ?? 1;
                $unit = $field['unit'] ?? '';
                printf(
                    '<div class="es-range"><input type="range" id="%s" name="%s" value="%s" min="%s" max="%s" step="%s" class="es-range__slider" /><span class="es-range__val">%s<small>%s</small></span></div>',
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr((string) $value),
                    esc_attr((string) $min),
                    esc_attr((string) $max),
                    esc_attr((string) $step),
                    esc_html((string) $value),
                    esc_html($unit)
                );
                break;

            case 'toggle':
            case 'checkbox':
                printf(
                    '<label class="es-switch"><input type="hidden" name="%s" value="0" /><input type="checkbox" id="%s" name="%s" value="1" %s class="es-switch__input" /><span class="es-switch__track"><span class="es-switch__dot"></span></span></label>',
                    esc_attr($name),
                    esc_attr($id),
                    esc_attr($name),
                    !empty($value) && (string) $value !== '0' ? 'checked="checked"' : ''
                );
                break;

            case 'color':
                $rawColor  = trim((string) $value);
                $pickerVal = preg_match('/^#[0-9a-f]{6}$/i', $rawColor) ? $rawColor : ($field['default'] ?? '#047857');
                printf(
                    '<div class="es-color"><input type="color" value="%s" class="es-color__picker" /><input type="text" id="%s" name="%s" value="%s" class="es-color__text" dir="ltr" placeholder="#047857" /><button type="button" class="es-color__reset" data-default="%s" title="بازنشانی">↺</button></div>',
                    esc_attr($pickerVal),
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr($rawColor),
                    esc_attr($field['default'] ?? '#047857')
                );
                break;

            case 'select':
                echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" class="es-select">';
                if (isset($field['choices']) && is_array($field['choices'])) {
                    foreach ($field['choices'] as $valKey => $valLabel) {
                        printf(
                            '<option value="%s" %s>%s</option>',
                            esc_attr((string) $valKey),
                            (string) $value === (string) $valKey ? 'selected="selected"' : '',
                            esc_html((string) $valLabel)
                        );
                    }
                }
                echo '</select>';
                break;

            case 'image':
                self::renderImagePicker($key, $field, $value, $prefix);
                break;

            case 'video':
                self::renderVideoPicker($key, $field, $value, $prefix);
                break;

            default:
                printf(
                    '<input type="text" id="%s" name="%s" value="%s" class="es-input" />',
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr((string) $value)
                );
                break;
        }

        echo '</div></div>';
    }

    /**
     * Render Image Picker with WordPress Media Library modal.
     */
    public static function renderImagePicker(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        $name        = $prefix . '[' . $key . ']';
        $cleanPrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $prefix);
        $cleanPrefix = preg_replace('/-+/', '-', (string) $cleanPrefix);
        $cleanPrefix = trim((string) $cleanPrefix, '-');
        $id          = 'es-' . preg_replace('/^es[_-]/', '', $cleanPrefix) . '-' . $key;
        $rawUrl      = (string) $value;
        $previewUrl  = self::resolvePreviewUrl($rawUrl);

        echo '<div class="es-image" data-target="' . esc_attr($id) . '">';
        echo '<div class="es-image__preview' . (!empty($previewUrl) ? ' has-image' : '') . '">';
        if (!empty($previewUrl)) {
            echo '<img src="' . esc_url($previewUrl) . '" alt="" class="es-image__img" />';
        } else {
            echo '<div class="es-image__empty"><span class="dashicons dashicons-cloud-upload"></span><span class="es-image__placeholder">انتخاب تصویر</span></div>';
        }
        echo '</div>';

        echo '<div class="es-image__actions">';
        printf(
            '<input type="text" id="%s" name="%s" value="%s" class="es-input es-input--ltr es-image__input" placeholder="آدرس تصویر یا انتخاب از رسانه..." />',
            esc_attr($id),
            esc_attr($name),
            esc_attr($rawUrl)
        );
        echo '<div class="es-image__btns">';
        echo '<button type="button" class="button button-secondary es-image__pick"><span class="dashicons dashicons-format-image"></span> انتخاب از گالری رسانه</button>';
        echo '<button type="button" class="button es-image__remove" title="حذف تصویر"><span class="dashicons dashicons-trash"></span></button>';
        echo '</div></div></div>';
    }

    /**
     * Render Video Picker with WordPress Media Library modal (supports MP4/WebM URLs).
     */
    public static function renderVideoPicker(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        $name        = $prefix . '[' . $key . ']';
        $cleanPrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $prefix);
        $cleanPrefix = preg_replace('/-+/', '-', (string) $cleanPrefix);
        $cleanPrefix = trim((string) $cleanPrefix, '-');
        $id          = 'es-' . preg_replace('/^es[_-]/', '', $cleanPrefix) . '-' . $key;
        $rawUrl      = (string) $value;
        $previewUrl  = self::resolvePreviewUrl($rawUrl);

        echo '<div class="es-video" data-target="' . esc_attr($id) . '">';
        echo '<div class="es-video__preview' . (!empty($previewUrl) ? ' has-video' : '') . '">';
        if (!empty($previewUrl)) {
            echo '<video src="' . esc_url($previewUrl) . '" muted playsinline preload="metadata" class="es-video__player"></video>';
        } else {
            echo '<div class="es-video__empty"><span class="dashicons dashicons-video-alt3"></span><span class="es-video__placeholder">انتخاب ویدیو</span></div>';
        }
        echo '</div>';

        echo '<div class="es-video__actions">';
        printf(
            '<input type="text" id="%s" name="%s" value="%s" class="es-input es-input--ltr es-video__input" placeholder="آدرس فایل ویدیو (mp4/webm) یا انتخاب از کتابخانه رسانه..." />',
            esc_attr($id),
            esc_attr($name),
            esc_attr($rawUrl)
        );
        echo '<div class="es-video__btns">';
        echo '<button type="button" class="button button-secondary es-video__pick"><span class="dashicons dashicons-video-alt3"></span> انتخاب ویدیو از رسانه</button>';
        echo '<button type="button" class="button es-video__remove" title="حذف ویدیو"><span class="dashicons dashicons-trash"></span></button>';
        echo '</div></div></div>';
    }

    /**
     * Render Sortable Sections list with drag handles and individual on/off switches.
     */
    public static function renderSortable(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        $choices = $field['choices'] ?? [];
        $toggles = $field['toggles'] ?? [];
        $name    = $prefix . '[' . $key . ']';
        $id      = 'es-' . $key;

        $order = array_filter(array_map('trim', explode(',', (string) $value)));
        foreach (array_keys($choices) as $slug) {
            if (!in_array($slug, $order, true)) {
                $order[] = $slug;
            }
        }

        $allOptions = function_exists('es_opt') ? es_opt() : [];

        printf('<div class="es-sortable" data-key="%s">', esc_attr($key));
        printf('<input type="hidden" name="%s" id="%s" value="%s" class="es-sortable__input" />', esc_attr($name), esc_attr($id), esc_attr(implode(',', $order)));

        echo '<ul class="es-sortable__list">';
        foreach ($order as $slug) {
            if (!isset($choices[$slug])) {
                continue;
            }

            $toggleKey = $toggles[$slug] ?? '';
            $enabled   = true;
            if ($toggleKey) {
                $enabled = isset($allOptions[$toggleKey]) ? !empty($allOptions[$toggleKey]) && (string) $allOptions[$toggleKey] !== '0' : true;
            }

            printf(
                '<li class="es-sortable__item%s" data-slug="%s">',
                $enabled ? '' : ' is-disabled',
                esc_attr($slug)
            );

            echo '<div class="es-sortable__left">';
            echo '<span class="dashicons dashicons-menu es-sortable__handle" title="جابه‌جایی برای تغییر اولویت"></span>';
            echo '<span class="es-sortable__label">' . esc_html($choices[$slug]) . '</span>';
            echo '</div>';

            if ($toggleKey) {
                $toggleName = $prefix . '[' . $toggleKey . ']';
                echo '<div class="es-sortable__right">';
                printf(
                    '<label class="es-switch es-switch--sm" title="فعال یا غیرفعال کردن سکشن"><input type="hidden" name="%s" value="0" /><input type="checkbox" name="%s" value="1" %s class="es-switch__input es-sortable__toggle" data-toggle-key="%s" /><span class="es-switch__track"><span class="es-switch__dot"></span></span></label>',
                    esc_attr($toggleName),
                    esc_attr($toggleName),
                    $enabled ? 'checked="checked"' : '',
                    esc_attr($toggleKey)
                );
                echo '</div>';
            }

            echo '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }

    /**
     * Render Repeater component with collapsible row cards.
     */
    public static function renderRepeater(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value   = is_array($decoded) ? $decoded : [];
        }

        $rows        = is_array($value) ? array_values($value) : [];
        $subFields   = $field['fields'] ?? [];
        $repeaterId  = 'es-repeater-' . $key;
        $buttonLabel = !empty($field['button_label']) ? (string) $field['button_label'] : 'افزودن ردیف جدید';

        printf('<div class="es-repeater" id="%s" data-key="%s" data-next-index="%d">', esc_attr($repeaterId), esc_attr($key), count($rows));
        printf('<input type="hidden" name="%s[%s]" value="" />', esc_attr($prefix), esc_attr($key));
        echo '<div class="es-repeater__rows">';

        foreach ($rows as $index => $row) {
            echo '<div class="es-repeater__row" data-index="' . esc_attr((string) $index) . '">';
            echo '<div class="es-repeater__header">';
            echo '<span class="dashicons dashicons-menu es-repeater__handle"></span>';
            echo '<span class="es-repeater__row-title">ردیف #' . esc_html((string) ($index + 1)) . '</span>';
            echo '<button type="button" class="es-repeater__delete" title="حذف ردیف"><span class="dashicons dashicons-trash"></span></button>';
            echo '</div>';

            echo '<div class="es-repeater__content">';
            foreach ($subFields as $subKey => $subDef) {
                $subVal        = is_array($row) && array_key_exists($subKey, $row) ? $row[$subKey] : ($subDef['default'] ?? '');
                $subNamePrefix = $prefix . '[' . $key . '][' . $index . ']';
                self::renderField($subKey, $subDef, $subVal, $subNamePrefix);
            }
            echo '</div></div>';
        }

        echo '</div>';

        echo '<div class="es-repeater__footer">';
        echo '<button type="button" class="button button-secondary es-repeater__add" data-key="' . esc_attr($key) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html($buttonLabel) . '</button>';
        echo '</div>';

        echo '<template class="es-repeater__template" data-key="' . esc_attr($key) . '">';
        echo '<div class="es-repeater__row" data-index="__INDEX__">';
        echo '<div class="es-repeater__header"><span class="dashicons dashicons-menu es-repeater__handle"></span><span class="es-repeater__row-title">ردیف جدید</span><button type="button" class="es-repeater__delete"><span class="dashicons dashicons-trash"></span></button></div>';
        echo '<div class="es-repeater__content">';
        foreach ($subFields as $subKey => $subDef) {
            $subVal        = $subDef['default'] ?? '';
            $subNamePrefix = $prefix . '[' . $key . '][__INDEX__]';
            self::renderField($subKey, $subDef, $subVal, $subNamePrefix);
        }
        echo '</div></div></template>';

        echo '</div>';
    }
}
