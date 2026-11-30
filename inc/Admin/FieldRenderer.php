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
        if ($type === 'custom_fonts') {
            return;
        }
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

        $hasTooltip = !empty($field['tooltip']);
        echo '<div class="es-field__label">';
        if ($hasTooltip) {
            echo '<div class="es-field__title-row">';
        }
        if ($isGrouped) {
            echo '<span class="es-field__title">' . esc_html($label) . '</span>';
        } else {
            echo '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        }
        if ($hasTooltip) {
            self::renderHelpTooltip($field['tooltip'], (string) $label);
            echo '</div>';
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

            case 'page_url':
                self::renderPageUrlField($key, $field, $value, $prefix);
                break;

            default:
                $dirAttr         = !empty($field['dir']) && $field['dir'] === 'ltr' ? ' dir="ltr"' : '';
                $extraInputClass = !empty($field['dir']) && $field['dir'] === 'ltr' ? ' es-input--ltr' : '';
                $placeholderAttr = isset($field['placeholder']) && $field['placeholder'] !== ''
                    ? ' placeholder="' . esc_attr((string) $field['placeholder']) . '"'
                    : '';
                printf(
                    '<input type="text" id="%s" name="%s" value="%s" class="es-input%s"%s%s />',
                    esc_attr($id),
                    esc_attr($name),
                    esc_attr((string) $value),
                    esc_attr($extraInputClass),
                    $dirAttr,
                    $placeholderAttr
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

    /**
     * Render page URL field with real-time status inspection & 1-click action buttons.
     */
    public static function renderPageUrlField(string $key, array $field, mixed $value, string $prefix = 'es_options'): void {
        $cleanPrefix    = preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $prefix);
        $id             = 'es-' . $cleanPrefix . '-' . $key;
        $name           = $prefix . '[' . $key . ']';
        $valStr         = (string) $value;
        $targetTemplate = (string) ($field['target_template'] ?? '');
        $targetType     = (string) ($field['target_type'] ?? 'template');
        $targetTitle    = (string) ($field['target_title'] ?? $field['target_page_title'] ?? $field['page_title'] ?? '');
        $fallbackSlugs  = isset($field['fallback_slugs']) && is_array($field['fallback_slugs']) ? $field['fallback_slugs'] : [];
        $placeholder    = (string) ($field['placeholder'] ?? $field['default'] ?? '');

        $initialStatus = class_exists(ThemeOptions::class)
            ? ThemeOptions::getPageSlugStatus($valStr, $targetTemplate, $targetType, $targetTitle, $fallbackSlugs)
            : ['state' => 'neutral', 'message' => ''];

        $slugsAttr = esc_attr((string) wp_json_encode($fallbackSlugs));

        echo '<div class="es-page-url-field" data-key="' . esc_attr($key) . '">';
        echo '<div class="es-page-url-field__input-wrap">';
        printf(
            '<input type="text" id="%s" name="%s" value="%s" placeholder="%s" class="es-input es-input--ltr es-page-url-input" ' .
            'data-key="%s" data-target-template="%s" data-target-type="%s" data-target-title="%s" data-fallback-slugs="%s" autocomplete="off" />',
            esc_attr($id),
            esc_attr($name),
            esc_attr($valStr),
            esc_attr($placeholder),
            esc_attr($key),
            esc_attr($targetTemplate),
            esc_attr($targetType),
            esc_attr($targetTitle),
            $slugsAttr
        );
        echo '<span class="es-page-url-field__spinner spinner" style="display:none;float:none;margin:0 6px;"></span>';
        echo '</div>';
        echo '<div class="es-page-url-status-wrap">';
        echo self::renderPageStatusBadge($initialStatus);
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render the visual status badge and 1-click action buttons based on page inspection state.
     *
     * @param array $status Status payload containing state, message, page_id, slug, target_template, etc.
     * @return string Rendered HTML.
     */
    public static function renderPageStatusBadge(array $status): string {
        $state          = $status['state'] ?? 'neutral';
        $message        = $status['message'] ?? '';
        $pageId         = (int) ($status['page_id'] ?? 0);
        $slug           = (string) ($status['slug'] ?? '');
        $targetTemplate = (string) ($status['target_template'] ?? '');
        $targetTitle    = (string) ($status['page_title'] ?? $status['target_title'] ?? '');

        $stateClass = 'es-page-status--' . esc_attr($state);
        $icon       = 'dashicons-info';

        switch ($state) {
            case 'green':
                $icon = 'dashicons-yes-alt';
                break;
            case 'yellow':
                $icon = 'dashicons-warning';
                break;
            case 'red':
                $icon = 'dashicons-trash';
                break;
            case 'blue':
                $icon = 'dashicons-info';
                break;
            case 'slate':
            case 'external':
            case 'neutral':
                $icon = 'dashicons-admin-links';
                break;
        }

        ob_start();
        ?>
        <div class="es-page-status <?php echo esc_attr($stateClass); ?>">
            <div class="es-page-status__header">
                <span class="dashicons <?php echo esc_attr($icon); ?> es-page-status__icon"></span>
                <span class="es-page-status__message"><?php echo esc_html($message); ?></span>
            </div>
            <div class="es-page-status__actions">
                <?php if ($state === 'green' && $pageId > 0): ?>
                    <a href="<?php echo esc_url(get_permalink($pageId)); ?>" target="_blank" class="button button-small es-btn-view">
                        <?php esc_html_e('مشاهده برگه ↗', 'erfansanat'); ?>
                    </a>
                    <a href="<?php echo esc_url(get_edit_post_link($pageId)); ?>" target="_blank" class="button button-small es-btn-edit">
                        <?php esc_html_e('ویرایش در وردپرس ↗', 'erfansanat'); ?>
                    </a>
                <?php elseif ($state === 'yellow' && $pageId > 0): ?>
                    <?php if (!empty($targetTemplate)): ?>
                        <button type="button" class="button button-small button-primary es-btn-assign-template" data-page-id="<?php echo esc_attr((string) $pageId); ?>" data-template="<?php echo esc_attr($targetTemplate); ?>">
                            <span class="dashicons dashicons-update" style="font-size:14px;vertical-align:middle;margin-left:2px;"></span>
                            <?php esc_html_e('تنظیم خودکار قالب هدف (۱ کلیک)', 'erfansanat'); ?>
                        </button>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(get_edit_post_link($pageId)); ?>" target="_blank" class="button button-small es-btn-edit">
                        <?php esc_html_e('ویرایش در وردپرس ↗', 'erfansanat'); ?>
                    </a>
                <?php elseif ($state === 'red'): ?>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_status=trash&post_type=page')); ?>" target="_blank" class="button button-small button-link-delete es-btn-trash">
                        <span class="dashicons dashicons-trash" style="font-size:14px;vertical-align:middle;margin-left:2px;"></span>
                        <?php esc_html_e('مشاهده و پاکسازی سطل زباله', 'erfansanat'); ?>
                    </a>
                <?php elseif ($state === 'blue'): ?>
                    <button type="button" class="button button-small button-primary es-btn-create-page" data-slug="<?php echo esc_attr($slug); ?>" data-template="<?php echo esc_attr($targetTemplate); ?>" data-title="<?php echo esc_attr($targetTitle); ?>">
                        <span class="dashicons dashicons-plus-alt" style="font-size:14px;vertical-align:middle;margin-left:2px;"></span>
                        <?php esc_html_e('ایجاد خودکار این برگه با یک کلیک', 'erfansanat'); ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return trim((string) ob_get_clean());
    }

    /**
     * Escape tooltip text safely and format backtick-wrapped spans as inline LTR <code>.
     */
    protected static function formatTooltipText(string $text): string {
        $escaped = esc_html($text);
        $escaped = (string) preg_replace('/`([^`]+)`/', '<code dir="ltr">$1</code>', $escaped);
        return (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped);
    }

    /**
     * Render an exclamation-mark ("!") help tooltip trigger and structured RTL guide popover.
     *
     * @param array<string, mixed>|string $tooltip
     */
    public static function renderHelpTooltip(array|string $tooltip, string $fallbackTitle = ''): void {
        if (is_string($tooltip)) {
            $tooltip = ['summary' => $tooltip];
        }

        $title      = trim((string) ($tooltip['title'] ?? $fallbackTitle));
        $summary    = trim((string) ($tooltip['summary'] ?? ''));
        $stepsTitle = trim((string) ($tooltip['steps_title'] ?? __('آموزش گام‌به‌گام برطرف کردن:', 'erfansanat')));
        $steps      = isset($tooltip['steps']) && is_array($tooltip['steps']) ? array_filter(array_map('strval', $tooltip['steps'])) : [];
        $note       = trim((string) ($tooltip['note'] ?? ''));
        $variant    = sanitize_html_class((string) ($tooltip['variant'] ?? 'info'));

        if ($summary === '' && empty($steps) && $note === '') {
            return;
        }

        $ariaLabel = $title !== ''
            ? sprintf(__('راهنمای آموزشی: %s', 'erfansanat'), $title)
            : __('راهنمای آموزشی', 'erfansanat');
        ?>
        <span class="es-help-tip es-help-tip--<?php echo esc_attr($variant); ?>">
            <button type="button" class="es-help-tip__trigger" aria-expanded="false" aria-label="<?php echo esc_attr($ariaLabel); ?>">
                <span aria-hidden="true">!</span>
            </button>
            <div class="es-help-tip__popover" role="tooltip">
                <?php if ($title !== ''): ?>
                    <div class="es-help-tip__header">
                        <span class="es-help-tip__badge" aria-hidden="true">!</span>
                        <strong class="es-help-tip__title"><?php echo esc_html($title); ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($summary !== ''): ?>
                    <p class="es-help-tip__summary"><?php echo self::formatTooltipText($summary); ?></p>
                <?php endif; ?>

                <?php if (!empty($steps)): ?>
                    <div class="es-help-tip__section">
                        <div class="es-help-tip__section-title"><?php echo esc_html($stepsTitle); ?></div>
                        <ol class="es-help-tip__steps">
                            <?php foreach ($steps as $step): ?>
                                <li><?php echo self::formatTooltipText($step); ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>

                <?php if ($note !== ''): ?>
                    <div class="es-help-tip__note">
                        <span class="dashicons dashicons-info" aria-hidden="true"></span>
                        <span><?php echo self::formatTooltipText($note); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </span>
        <?php
    }
}
