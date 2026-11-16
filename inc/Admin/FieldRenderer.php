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
     * Render a single field control.
     *
     * @param string $key Field key.
     * @param array $field Field definition.
     * @param mixed $value Current value.
     * @param string $prefix Input name prefix.
     */
    public static function renderField(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        $type      = $field['type'] ?? 'text';
        $label     = $field['label'] ?? $key;
        $desc      = $field['desc'] ?? '';
        $width     = isset($field['width']) && $field['width'] === 'half' ? ' es-field--half' : '';
        $name        = $prefix . '[' . $key . ']';
        // Unique DOM ID based on prefix to fix BUG-HTML-16 for repeaters
        $cleanPrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $prefix);
        $cleanPrefix = preg_replace('/-+/', '-', (string) $cleanPrefix);
        $cleanPrefix = trim((string) $cleanPrefix, '-');
        $id          = 'es-' . preg_replace('/^es[_-]/', '', $cleanPrefix) . '-' . $key;
        $searchKey   = mb_strtolower($label . ' ' . $desc . ' ' . $key);

        if ($type === 'sortable') {
            $choices = $field['choices'] ?? [];
            $searchKeywords = implode(' ', array_values($choices));
            $searchKey = mb_strtolower($label . ' ' . $desc . ' ' . $key . ' ' . $searchKeywords);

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
            echo '</div>';
            echo '</div>';
            return;
        }

        if ($type === 'repeater') {
            $searchKey = mb_strtolower($label . ' ' . $desc . ' ' . $key);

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
            echo '</div>';
            echo '</div>';
            return;
        }

        $isGrouped = in_array($type, ['toggle', 'image', 'color', 'range'], true);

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
                printf(
                    '<input type="number" id="%s" name="%s" value="%s" class="es-input es-input--number" />',
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr((string) $value)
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
                printf(
                    '<label class="es-switch"><input type="hidden" name="%s" value="0" /><input type="checkbox" id="%s" name="%s" value="1" %s class="es-switch__input" /><span class="es-switch__track"><span class="es-switch__dot"></span></span></label>',
                    esc_attr($name),
                    esc_attr($id),
                    esc_attr($name),
                    !empty($value) && (string) $value !== '0' ? 'checked="checked"' : ''
                );
                break;

            case 'color':
                $colorVal = !empty($value) ? (string) $value : ($field['default'] ?? '#047857');
                printf(
                    '<div class="es-color"><input type="color" value="%s" class="es-color__picker" /><input type="text" id="%s" name="%s" value="%s" class="es-color__text" dir="ltr" /><button type="button" class="es-color__reset" data-default="%s" title="بازنشانی">↺</button></div>',
                    esc_attr($colorVal),
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr($colorVal),
                    esc_attr($field['default'] ?? '#047857')
                );
                break;

            case 'select':
                echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" class="es-select">';
                if (isset($field['choices']) && is_array($field['choices'])) {
                    foreach ($field['choices'] as $valKey => $valLabel) {
                        printf(
                            '<option value="%s" %s>%s</option>',
                            esc_attr($valKey),
                            (string) $value === (string) $valKey ? 'selected="selected"' : '',
                            esc_html($valLabel)
                        );
                    }
                }
                echo '</select>';
                break;

            case 'image':
                self::renderImagePicker($key, $field, $value, $prefix);
                break;

            default:
                printf(
                    '<input type="text" id="%s" name="%s" value="%s" class="es-input" />',
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr((string) $value)
                );

                if ($key === 'sms_emergency_key') {
                    $keyVal = !empty($value) ? (string) $value : 'ese-admin-emergency-bypass';
                    $emergencyUrl = function_exists('site_url') ? site_url('wp-login.php?emergency_key=' . rawurlencode($keyVal)) : '/wp-login.php?emergency_key=' . rawurlencode($keyVal);
                    echo '<div class="ese-emergency-link-box" style="margin-top:12px;padding:14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;">';
                    echo '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">';
                    echo '<span style="font-size:12px;font-weight:800;color:#0f172a;">🔗 آدرس مستقیم ورود اضطراری به سایت:</span>';
                    echo '<span style="font-size:10.5px;color:#047857;font-weight:700;background:#dcfce7;padding:3px 9px;border-radius:6px;">آماده استفاده و کپی</span>';
                    echo '</div>';
                    echo '<div style="display:flex;align-items:center;gap:8px;" dir="ltr">';
                    echo '<input type="text" readonly id="ese-emergency-link-input" value="' . esc_url($emergencyUrl) . '" style="flex:1;background:#ffffff;border:1px solid #94a3b8;border-radius:8px;padding:8px 12px;font-family:monospace;font-size:12px;color:#0f172a;direction:ltr;" />';
                    echo '<button type="button" id="ese-btn-copy-emergency" class="button button-secondary" style="white-space:nowrap;font-size:12px;font-weight:700;padding:5px 14px;height:auto;line-height:26px;">';
                    echo '<span class="dashicons dashicons-admin-page" style="vertical-align:middle;font-size:15px;width:15px;height:15px;"></span> ';
                    echo '<span class="ese-copy-text">کپی لینک</span>';
                    echo '</button>';
                    echo '</div>';
                    echo '<p style="margin:8px 0 0 0;font-size:11px;color:#64748b;line-height:1.6;">';
                    echo 'این پیوند را کپی و در جایی امن یادداشت فرمایید. در صورت بروز هرگونه اختلال یا اتمام شارژ پنل پیامک، با باز کردن این آدرس فرم ورود سنتی رمز عبور فعال خواهد شد.';
                    echo '</p>';
                    echo '</div>';
                }
                break;
        }

        echo '</div>'; // .es-field__control
        echo '</div>'; // .es-field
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
        $url         = (string) $value;

        echo '<div class="es-image" data-target="' . esc_attr($id) . '">';
        echo '<div class="es-image__preview' . (!empty($url) ? ' has-image' : '') . '">';
        if (!empty($url)) {
            echo '<img src="' . esc_url($url) . '" alt="" class="es-image__img" />';
        } else {
            echo '<div class="es-image__empty"><span class="dashicons dashicons-cloud-upload"></span><span class="es-image__placeholder">انتخاب تصویر</span></div>';
        }
        echo '</div>';

        echo '<div class="es-image__actions">';
        printf(
            '<input type="text" id="%s" name="%s" value="%s" class="es-input es-input--ltr es-image__input" placeholder="آدرس تصویر یا انتخاب از رسانه..." />',
            esc_attr($id),
            esc_attr($name),
            esc_attr($url)
        );
        echo '<div class="es-image__btns">';
        echo '<button type="button" class="button button-secondary es-image__pick"><span class="dashicons dashicons-format-image"></span> انتخاب از گالری رسانه</button>';
        echo '<button type="button" class="button es-image__remove" title="حذف تصویر"><span class="dashicons dashicons-trash"></span></button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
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
            $enabled = true;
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
            $value = is_array($decoded) ? $decoded : [];
        }

        $rows       = is_array($value) ? array_values($value) : [];
        $subFields  = $field['fields'] ?? [];
        $repeaterId = 'es-repeater-' . $key;

        printf('<div class="es-repeater" id="%s" data-key="%s">', esc_attr($repeaterId), esc_attr($key));
        // Fallback input so empty repeaters submit empty value instead of missing field (Fix BUG-DATA-03)
        printf('<input type="hidden" name="%s[%s]" value="" />', esc_attr($prefix), esc_attr($key));
        echo '<div class="es-repeater__rows">';

        foreach ($rows as $index => $row) {
            echo '<div class="es-repeater__row" data-index="' . esc_attr($index) . '">';
            echo '<div class="es-repeater__header">';
            echo '<span class="dashicons dashicons-menu es-repeater__handle"></span>';
            echo '<span class="es-repeater__row-title">ردیف #' . esc_html($index + 1) . '</span>';
            echo '<button type="button" class="es-repeater__delete" title="حذف ردیف"><span class="dashicons dashicons-trash"></span></button>';
            echo '</div>';

            echo '<div class="es-repeater__content">';
            foreach ($subFields as $subKey => $subDef) {
                $subVal = $row[$subKey] ?? ($subDef['default'] ?? '');
                $subNamePrefix = $prefix . '[' . $key . '][' . $index . ']';
                self::renderField($subKey, $subDef, $subVal, $subNamePrefix);
            }
            echo '</div>';
            echo '</div>'; // .es-repeater__row
        }

        echo '</div>'; // .es-repeater__rows

        echo '<div class="es-repeater__footer">';
        echo '<button type="button" class="button button-secondary es-repeater__add" data-key="' . esc_attr($key) . '"><span class="dashicons dashicons-plus-alt2"></span> افزودن ردیف جدید</button>';
        echo '</div>';

        // Hidden empty template for JS cloning using standard HTML5 template (Fix BUG-UI-04)
        echo '<template class="es-repeater__template" data-key="' . esc_attr($key) . '">';
        echo '<div class="es-repeater__row" data-index="__INDEX__">';
        echo '<div class="es-repeater__header"><span class="dashicons dashicons-menu es-repeater__handle"></span><span class="es-repeater__row-title">ردیف جدید</span><button type="button" class="es-repeater__delete"><span class="dashicons dashicons-trash"></span></button></div>';
        echo '<div class="es-repeater__content">';
        foreach ($subFields as $subKey => $subDef) {
            $subVal = $subDef['default'] ?? '';
            $subNamePrefix = $prefix . '[' . $key . '][__INDEX__]';
            self::renderField($subKey, $subDef, $subVal, $subNamePrefix);
        }
        echo '</div></div></template>';

        echo '</div>'; // .es-repeater
    }
}
