<?php
/**
 * Admin field renderer (RTL, JetEngine-compatible names).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Admin;

defined('ABSPATH') || exit;

final class Fields
{
    private static string $context = 'post';

    private static bool $noncePrinted = false;

    public static function setContext(string $context): void
    {
        self::$context = $context;
    }

    public static function nonce(): void
    {
        if (self::$noncePrinted) {
            return;
        }

        wp_nonce_field('esp_save_metaboxes', 'esp_metabox_nonce');
        self::$noncePrinted = true;
    }

    public static function openGrid(int $cols = 2): void
    {
        $cols = max(1, min(4, $cols));
        printf('<div class="esp-grid esp-grid--%d">', $cols);
    }

    public static function closeGrid(): void
    {
        echo '</div>';
    }

    public static function section(string $title, string $description = ''): void
    {
        echo '<div class="esp-section">';
        echo '<h3 class="esp-section__title">' . esc_html($title) . '</h3>';
        if ($description !== '') {
            echo '<p class="esp-section__desc">' . esc_html($description) . '</p>';
        }
        echo '</div>';
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function text(string $name, string $label, mixed $value, array $args = []): void
    {
        $value  = is_scalar($value) ? (string) $value : '';
        $suffix = (string) ($args['suffix'] ?? '');
        self::openField($name, $label, $args);
        if ($suffix !== '') {
            echo '<div class="esp-affix">';
        }
        printf(
            '<input type="%s" class="esp-input" name="%s" id="%s" value="%s" placeholder="%s" autocomplete="off"%s />',
            esc_attr((string) ($args['type'] ?? 'text')),
            esc_attr($name),
            esc_attr(self::id($name)),
            esc_attr($value),
            esc_attr((string) ($args['placeholder'] ?? '')),
            self::extraAttrs($args)
        );
        if ($suffix !== '') {
            echo '<span class="esp-affix__txt">' . esc_html($suffix) . '</span></div>';
        }
        self::closeField($args);
    }

    /**
     * @param array<string, string> $choices
     * @param array<string, mixed>  $args
     */
    public static function select(string $name, string $label, mixed $value, array $choices, array $args = []): void
    {
        $value = is_scalar($value) ? (string) $value : '';
        self::openField($name, $label, $args);
        echo '<div class="esp-select-wrap">';
        printf('<select class="esp-input esp-select" name="%s" id="%s">', esc_attr($name), esc_attr(self::id($name)));
        foreach ($choices as $optionValue => $optionLabel) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr((string) $optionValue),
                selected($value, (string) $optionValue, false),
                esc_html($optionLabel)
            );
        }
        echo '</select></div>';
        self::closeField($args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function color(string $name, string $label, mixed $value, array $args = []): void
    {
        $value = is_scalar($value) ? (string) $value : '';
        if ($value === '' || !is_string($value)) {
            $value = (string) ($args['default'] ?? '#00b140');
        }
        self::openField($name, $label, $args);
        echo '<div class="esp-color">';
        printf(
            '<input type="color" class="esp-color__picker" value="%s" aria-label="%s" />',
            esc_attr($value),
            esc_attr($label)
        );
        printf(
            '<input type="text" class="esp-input esp-color__text" name="%s" id="%s" value="%s" maxlength="7" dir="ltr" />',
            esc_attr($name),
            esc_attr(self::id($name)),
            esc_attr($value)
        );
        echo '</div>';
        self::closeField($args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function code(string $name, string $label, mixed $value, array $args = []): void
    {
        $value = is_scalar($value) ? (string) $value : '';
        $rows  = (int) ($args['rows'] ?? 8);
        self::openField($name, $label, $args);
        printf(
            '<textarea class="esp-input esp-code" name="%s" id="%s" rows="%d" dir="ltr" spellcheck="false" placeholder="%s">%s</textarea>',
            esc_attr($name),
            esc_attr(self::id($name)),
            $rows,
            esc_attr((string) ($args['placeholder'] ?? '')),
            esc_textarea($value)
        );
        self::closeField($args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function url(string $name, string $label, mixed $value, array $args = []): void
    {
        $args['type']        = 'url';
        $args['placeholder'] = $args['placeholder'] ?? 'https://';
        $args['dir']         = $args['dir'] ?? 'ltr';
        $args['inputmode']   = $args['inputmode'] ?? 'url';
        self::text($name, $label, $value, $args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function number(string $name, string $label, mixed $value, array $args = []): void
    {
        $args['type'] = 'number';
        self::text($name, $label, $value === '' ? 0 : $value, $args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function textarea(string $name, string $label, mixed $value, array $args = []): void
    {
        $value = is_scalar($value) ? (string) $value : '';
        $rows  = (int) ($args['rows'] ?? 4);
        self::openField($name, $label, $args);
        printf(
            '<textarea class="esp-input esp-textarea" name="%s" id="%s" rows="%d" placeholder="%s">%s</textarea>',
            esc_attr($name),
            esc_attr(self::id($name)),
            $rows,
            esc_attr((string) ($args['placeholder'] ?? '')),
            esc_textarea($value)
        );
        self::closeField($args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function trueFalse(string $name, string $label, mixed $value, array $args = []): void
    {
        $on = in_array((string) $value, ['true', '1', 'yes', 'on'], true);
        self::openField($name, $label, $args);
        echo '<label class="esp-switch">';
        printf('<input type="hidden" name="%s" value="false" />', esc_attr($name));
        printf(
            '<input type="checkbox" class="esp-switch__input" name="%s" id="%s" value="true"%s />',
            esc_attr($name),
            esc_attr(self::id($name)),
            $on ? ' checked' : ''
        );
        echo '<span class="esp-switch__ui" aria-hidden="true"></span>';
        $onLabel = array_key_exists('on_label', $args)
            ? (string) $args['on_label']
            : __('فعال', 'erfansanat-pro');
        if ($onLabel !== '') {
            echo '<span class="esp-switch__text">' . esc_html($onLabel) . '</span>';
        }
        echo '</label>';
        self::closeField($args);
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function media(string $name, string $label, mixed $value, array $args = []): void
    {
        $id       = absint($value);
        $url      = $id > 0 ? wp_get_attachment_image_url($id, 'medium') : '';
        $mime     = $id > 0 ? (string) get_post_mime_type($id) : '';
        $isImg    = $url !== '' && str_starts_with($mime, 'image/');
        $filename = $id > 0 ? basename((string) get_attached_file($id)) : '';
        $filled   = $id > 0;
        $emptyLbl = (string) ($args['select_label'] ?? __('انتخاب از رسانه', 'erfansanat-pro'));
        $fillLbl  = (string) ($args['replace_label'] ?? __('جایگزینی', 'erfansanat-pro'));

        self::openField($name, $label, $args);
        echo '<div class="esp-media' . ($filled ? ' is-filled' : '') . '" data-esp-media>';
        printf('<input type="hidden" class="esp-media__id" name="%s" value="%s" />', esc_attr($name), esc_attr((string) $id));
        echo '<button type="button" class="esp-media__preview" aria-label="' . esc_attr($emptyLbl) . '">';
        if ($isImg && $url) {
            printf('<img src="%s" alt="" />', esc_url($url));
        } elseif ($filled) {
            echo self::svg('file');
            echo '<span class="esp-media__file">' . esc_html($filename !== '' ? $filename : ('#' . $id)) . '</span>';
        } else {
            echo '<span class="esp-media__placeholder">';
            echo self::svg('upload');
            echo '<strong>' . esc_html__('برای آپلود کلیک کنید', 'erfansanat-pro') . '</strong>';
            echo '<em>' . esc_html__('یا از کتابخانه رسانه انتخاب کنید', 'erfansanat-pro') . '</em>';
            echo '</span>';
        }
        echo '</button>';
        echo '<div class="esp-media__bar">';
        echo '<span class="esp-media__name">' . esc_html($filename) . '</span>';
        echo '<div class="esp-media__actions">';
        printf(
            '<button type="button" class="esp-btn esp-btn--primary esp-btn--sm esp-media__select" data-empty-label="%s" data-filled-label="%s">%s</button>',
            esc_attr($emptyLbl),
            esc_attr($fillLbl),
            esc_html($filled ? $fillLbl : $emptyLbl)
        );
        printf(
            '<button type="button" class="esp-btn esp-btn--danger-ghost esp-btn--sm esp-media__remove"%s>%s</button>',
            $filled ? '' : ' hidden',
            esc_html__('حذف', 'erfansanat-pro')
        );
        echo '</div></div></div>';
        self::closeField($args);
    }

    /**
     * Gallery stored as comma-separated attachment IDs (galerry_produ).
     *
     * @param array<string, mixed> $args
     */
    public static function gallery(string $name, string $label, mixed $value, array $args = []): void
    {
        $ids = \ErfanSanatPro\Support\Meta::toIdArray($value);
        $n   = count($ids);

        self::openField($name, $label, $args);
        echo '<div class="esp-gallery' . ($n === 0 ? ' is-empty' : '') . '" data-esp-gallery>';
        printf(
            '<input type="hidden" class="esp-gallery__ids" name="%s" value="%s" />',
            esc_attr($name),
            esc_attr(implode(',', $ids))
        );
        echo '<div class="esp-gallery__list" data-empty="' . esc_attr__('هنوز تصویری نیست — برای افزودن کلیک کنید', 'erfansanat-pro') . '">';
        foreach ($ids as $id) {
            self::galleryItem($id);
        }
        echo '</div>';
        echo '<div class="esp-gallery__toolbar">';
        echo '<button type="button" class="esp-btn esp-btn--primary esp-btn--sm esp-gallery__add">';
        echo self::svg('plus');
        echo esc_html__('افزودن تصاویر', 'erfansanat-pro');
        echo '</button>';
        echo '<span class="esp-gallery__count" data-esp-gallery-count>' . ($n > 0
            ? esc_html(sprintf(
                /* translators: %d image count */
                _n('%d تصویر', '%d تصویر', $n, 'erfansanat-pro'),
                $n
            ))
            : '') . '</span>';
        echo '<span class="esp-gallery__hint">' . esc_html__('برای مرتب‌سازی بکشید', 'erfansanat-pro') . '</span>';
        echo '</div></div>';
        self::closeField($args);
    }

    public static function galleryItem(int $id): void
    {
        $url = wp_get_attachment_image_url($id, 'thumbnail');
        echo '<div class="esp-gallery__item" draggable="true" data-id="' . esc_attr((string) $id) . '">';
        if ($url) {
            printf('<img src="%s" alt="" />', esc_url($url));
        }
        echo '<button type="button" class="esp-gallery__remove" aria-label="' . esc_attr__('حذف', 'erfansanat-pro') . '">';
        echo '<span aria-hidden="true">&times;</span>';
        echo '</button>';
        echo '</div>';
    }

    /**
     * File URL with media library picker (product-catalog-file).
     *
     * @param array<string, mixed> $args
     */
    public static function fileUrl(string $name, string $label, mixed $value, array $args = []): void
    {
        $value = is_scalar($value) ? (string) $value : '';
        $has   = $value !== '';
        self::openField($name, $label, $args);
        echo '<div class="esp-fileurl' . ($has ? ' is-filled' : '') . '" data-esp-fileurl>';
        echo '<div class="esp-fileurl__row">';
        printf(
            '<input type="url" class="esp-input esp-fileurl__input" name="%s" id="%s" value="%s" placeholder="https://" dir="ltr" inputmode="url" />',
            esc_attr($name),
            esc_attr(self::id($name)),
            esc_attr($value)
        );
        echo '<button type="button" class="esp-btn esp-btn--primary esp-btn--sm esp-fileurl__select">';
        echo self::svg('file');
        echo esc_html__('انتخاب فایل', 'erfansanat-pro');
        echo '</button>';
        printf(
            '<a class="esp-btn esp-btn--ghost esp-btn--sm esp-fileurl__open" href="%s" target="_blank" rel="noopener"%s>%s</a>',
            $has ? esc_url($value) : '#',
            $has ? '' : ' hidden',
            esc_html__('مشاهده', 'erfansanat-pro')
        );
        printf(
            '<button type="button" class="esp-btn esp-btn--danger-ghost esp-btn--sm esp-fileurl__clear"%s>%s</button>',
            $has ? '' : ' hidden',
            esc_html__('حذف', 'erfansanat-pro')
        );
        echo '</div></div>';
        self::closeField($args);
    }

    /**
     * AJAX multi-select for products or projects.
     *
     * @param array<int, int>      $ids
     * @param array<string, mixed> $args
     */
    public static function relation(string $name, string $label, array $ids, string $objectType, array $args = []): void
    {
        $ids = array_values(array_filter(array_map('absint', $ids)));

        self::openField($name, $label, $args);
        printf(
            '<div class="esp-relation" data-esp-relation data-type="%s" data-name="%s">',
            esc_attr($objectType),
            esc_attr($name)
        );
        printf('<input type="hidden" name="esp_relations_present[]" value="%s" />', esc_attr($name));
        echo '<div class="esp-relation__selected">';

        foreach ($ids as $id) {
            $title = get_the_title($id);
            $thumb = get_the_post_thumbnail_url($id, 'thumbnail');
            echo '<div class="esp-chip" data-id="' . esc_attr((string) $id) . '">';
            if ($thumb) {
                printf('<img src="%s" alt="" />', esc_url($thumb));
            }
            echo '<span>' . esc_html($title !== '' ? $title : ('#' . $id)) . '</span>';
            echo '<button type="button" class="esp-chip__remove" aria-label="' . esc_attr__('حذف', 'erfansanat-pro') . '"><span aria-hidden="true">&times;</span></button>';
            printf('<input type="hidden" name="%s[]" value="%s" />', esc_attr($name), esc_attr((string) $id));
            echo '</div>';
        }

        echo '</div>';
        echo '<div class="esp-relation__search-wrap">';
        printf(
            '<input type="search" class="esp-relation__search" placeholder="%s" autocomplete="off" />',
            esc_attr((string) ($args['placeholder'] ?? __('جستجو و افزودن…', 'erfansanat-pro')))
        );
        echo '<div class="esp-relation__results" hidden></div>';
        echo '</div></div>';
        self::closeField($args);
    }

    /**
     * Multi-select of taxonomy terms (usage_countr → project_type IDs).
     *
     * @param array<int, int>      $ids
     * @param array<string, mixed> $args
     */
    public static function terms(string $name, string $label, array $ids, string $taxonomy, array $args = []): void
    {
        $ids   = array_values(array_filter(array_map('absint', $ids)));
        $terms = get_terms([
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if ($terms instanceof \WP_Error) {
            $terms = [];
        }

        self::openField($name, $label, $args);
        printf(
            '<div class="esp-terms" data-esp-terms data-name="%s">',
            esc_attr($name)
        );
        printf('<input type="hidden" name="esp_relations_present[]" value="%s" />', esc_attr($name));
        echo '<input type="search" class="esp-terms__filter" placeholder="' . esc_attr__('فیلتر…', 'erfansanat-pro') . '" autocomplete="off" />';
        echo '<div class="esp-terms__list">';

        foreach ($terms as $term) {
            if (!$term instanceof \WP_Term) {
                continue;
            }

            $labelText = $term->name;
            if ($term->parent) {
                $parent = get_term($term->parent, $taxonomy);
                if ($parent instanceof \WP_Term) {
                    $labelText = $parent->name . ' / ' . $term->name;
                }
            }

            $checked    = in_array($term->term_id, $ids, true);
            $labelLower = function_exists('mb_strtolower')
                ? mb_strtolower($labelText)
                : strtolower($labelText);
            echo '<label class="esp-check" data-label="' . esc_attr($labelLower) . '">';
            printf(
                '<input type="checkbox" name="%s[]" value="%s"%s />',
                esc_attr($name),
                esc_attr((string) $term->term_id),
                $checked ? ' checked' : ''
            );
            echo '<span>' . esc_html($labelText) . '</span>';
            echo '</label>';
        }

        echo '</div></div>';
        self::closeField($args);
    }

    /**
     * JetEngine-compatible repeater (`item-0`, `item-1`, …).
     *
     * @param array<string, array<string, mixed>> $items
     * @param array<int, array<string, string>>   $subfields
     * @param array<string, mixed>                $args
     */
    public static function repeater(string $name, string $label, array $items, array $subfields, array $args = []): void
    {
        self::openField($name, $label, $args);
        printf(
            '<div class="esp-repeater" data-esp-repeater data-name="%s">',
            esc_attr($name)
        );
        printf('<input type="hidden" name="esp_repeaters_present[]" value="%s" />', esc_attr($name));
        echo '<div class="esp-repeater__items">';

        $index = 0;
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            self::repeaterItem($name, $index, $subfields, $row);
            $index++;
        }

        echo '</div>';
        echo '<button type="button" class="esp-btn esp-btn--ghost esp-repeater__add">';
        echo self::svg('plus');
        echo esc_html((string) ($args['add_label'] ?? __('افزودن مورد', 'erfansanat-pro')));
        echo '</button>';

        echo '<template class="esp-repeater__tpl">';
        self::repeaterItem($name, '__INDEX__', $subfields, []);
        echo '</template>';

        echo '</div>';
        self::closeField($args);
    }

    /**
     * @param array<int, array<string, string>> $subfields
     * @param array<string, mixed>              $row
     */
    private static function repeaterItem(string $name, int|string $index, array $subfields, array $row): void
    {
        $indexAttr = (string) $index;
        echo '<div class="esp-repeater__item" data-index="' . esc_attr($indexAttr) . '" draggable="false">';
        echo '<div class="esp-repeater__item-head">';
        echo '<span class="esp-repeater__handle" aria-hidden="true" title="' . esc_attr__('جابه‌جایی', 'erfansanat-pro') . '">⋮⋮</span>';
        echo '<span class="esp-repeater__item-title">' . esc_html__('مورد', 'erfansanat-pro') . ' <span class="esp-repeater__num"></span></span>';
        echo '<div class="esp-repeater__item-actions">';
        echo '<button type="button" class="esp-btn esp-btn--ghost esp-btn--sm esp-repeater__dup">' . esc_html__('تکرار', 'erfansanat-pro') . '</button>';
        echo '<button type="button" class="esp-btn esp-btn--danger-ghost esp-btn--sm esp-repeater__remove">' . esc_html__('حذف', 'erfansanat-pro') . '</button>';
        echo '</div></div><div class="esp-repeater__item-body">';

        foreach ($subfields as $field) {
            $key   = $field['key'];
            $label = $field['label'];
            $type  = $field['type'] ?? 'text';
            $val   = isset($row[$key]) && is_scalar($row[$key]) ? (string) $row[$key] : '';
            $fname = $name . '[item-' . $indexAttr . '][' . $key . ']';

            echo '<div class="esp-repeater__sub">';
            echo '<label class="esp-label">' . esc_html($label) . '</label>';

            if ($type === 'textarea') {
                printf(
                    '<textarea class="esp-input esp-textarea" name="%s" rows="3">%s</textarea>',
                    esc_attr($fname),
                    esc_textarea($val)
                );
            } elseif ($type === 'url') {
                printf(
                    '<input type="url" class="esp-input" name="%s" value="%s" dir="ltr" placeholder="https://" />',
                    esc_attr($fname),
                    esc_attr($val)
                );
            } elseif ($type === 'media') {
                $mediaId = absint($val);
                $url     = $mediaId > 0 ? wp_get_attachment_image_url($mediaId, 'thumbnail') : '';
                echo '<div class="esp-media esp-media--sm' . ($mediaId > 0 ? ' is-filled' : '') . '" data-esp-media>';
                printf(
                    '<input type="hidden" class="esp-media__id" name="%s" value="%s" />',
                    esc_attr($fname),
                    esc_attr((string) $mediaId)
                );
                echo '<button type="button" class="esp-media__preview" aria-label="' . esc_attr__('انتخاب تصویر', 'erfansanat-pro') . '">';
                if ($url) {
                    printf('<img src="%s" alt="" />', esc_url($url));
                } else {
                    echo '<span class="esp-media__placeholder">' . self::svg('image') . esc_html__('تصویر', 'erfansanat-pro') . '</span>';
                }
                echo '</button>';
                echo '<div class="esp-media__bar"><div class="esp-media__actions">';
                printf(
                    '<button type="button" class="esp-btn esp-btn--primary esp-btn--sm esp-media__select" data-empty-label="%s" data-filled-label="%s">%s</button>',
                    esc_attr__('انتخاب', 'erfansanat-pro'),
                    esc_attr__('جایگزینی', 'erfansanat-pro'),
                    esc_html($mediaId > 0 ? __('جایگزینی', 'erfansanat-pro') : __('انتخاب', 'erfansanat-pro'))
                );
                printf(
                    '<button type="button" class="esp-btn esp-btn--danger-ghost esp-btn--sm esp-media__remove"%s>%s</button>',
                    $mediaId > 0 ? '' : ' hidden',
                    esc_html__('حذف', 'erfansanat-pro')
                );
                echo '</div></div></div>';
            } else {
                printf(
                    '<input type="text" class="esp-input" name="%s" value="%s" />',
                    esc_attr($fname),
                    esc_attr($val)
                );
            }

            echo '</div>';
        }

        echo '</div></div>';
    }

    /**
     * @param array<string, mixed> $args
     */
    private static function openField(string $name, string $label, array $args): void
    {
        $class  = 'esp-field' . (!empty($args['class']) ? ' ' . $args['class'] : '');
        $layout = (string) ($args['layout'] ?? '');
        if ($layout === 'row') {
            $class .= ' esp-field--row';
        }

        if (empty($args['option_key']) && preg_match('/^[A-Za-z0-9_-]+$/', $name) === 1) {
            $args['option_key'] = $name;
        }

        $data = '';
        if (!empty($args['depends'])) {
            $data .= ' data-esp-depends="' . esc_attr((string) $args['depends']) . '"';
            $data .= ' data-esp-depends-value="' . esc_attr((string) ($args['depends_value'] ?? 'true')) . '"';
        }
        if (!empty($args['search'])) {
            $q = (string) $args['search'];
            $q = function_exists('mb_strtolower') ? mb_strtolower($q) : strtolower($q);
            $data .= ' data-esp-q="' . esc_attr($q) . '"';
        }
        if (!empty($args['css_var'])) {
            $data .= ' data-esp-css-var="' . esc_attr((string) $args['css_var']) . '"';
        }
        if (!empty($args['option_key'])) {
            $data .= ' data-esp-key="' . esc_attr((string) $args['option_key']) . '"';
        }

        if (self::$context === 'term-edit') {
            echo '<tr class="form-field ' . esc_attr($class) . '"' . $data . '>';
            echo '<th scope="row">';
            echo '<label for="' . esc_attr(self::id($name)) . '">' . esc_html($label) . '</label>';
            self::keyChip($args);
            echo '</th><td>';
            return;
        }

        if (self::$context === 'term-add') {
            echo '<div class="form-field ' . esc_attr($class) . '"' . $data . '>';
            echo '<label for="' . esc_attr(self::id($name)) . '">' . esc_html($label) . '</label>';
            self::keyChip($args);
            return;
        }

        echo '<div class="' . esc_attr($class) . '"' . $data . '>';

        if ($layout === 'row') {
            echo '<div class="esp-field__copy">';
            echo '<label class="esp-label" for="' . esc_attr(self::id($name)) . '">' . esc_html($label) . '</label>';
            $help = (string) ($args['help'] ?? '');
            if ($help !== '') {
                echo '<p class="esp-help">' . esc_html($help) . '</p>';
            }
            self::keyChip($args);
            echo '</div><div class="esp-field__control">';
            return;
        }

        echo '<div class="esp-field__head">';
        echo '<label class="esp-label" for="' . esc_attr(self::id($name)) . '">' . esc_html($label) . '</label>';
        self::keyChip($args);
        echo '</div>';
    }

    /**
     * @param array<string, mixed> $args
     */
    private static function closeField(array $args): void
    {
        if (($args['layout'] ?? '') === 'row') {
            echo '</div></div>';
            return;
        }

        $help = (string) ($args['help'] ?? '');
        if ($help !== '') {
            echo '<p class="esp-help">' . esc_html($help) . '</p>';
        }

        if (self::$context === 'term-edit') {
            echo '</td></tr>';
            return;
        }

        echo '</div>';
    }

    private static function id(string $name): string
    {
        $slug = str_replace(['[', ']', '_'], ['-', '', '-'], $name);
        $slug = trim(preg_replace('/-+/', '-', $slug) ?: $slug, '-');

        return 'esp-' . sanitize_html_class($slug);
    }

    /**
     * @param array<string, mixed> $args
     */
    private static function extraAttrs(array $args): string
    {
        $html = '';
        foreach (['min', 'max', 'step', 'dir', 'inputmode', 'maxlength'] as $attr) {
            if (!isset($args[$attr]) || $args[$attr] === '') {
                continue;
            }
            $html .= sprintf(' %s="%s"', $attr, esc_attr((string) $args[$attr]));
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $args
     */
    private static function keyChip(array $args): void
    {
        $key = (string) ($args['option_key'] ?? '');
        if ($key === '') {
            return;
        }

        echo '<button type="button" class="esp-field__key" data-esp-copy="' . esc_attr($key) . '" title="' . esc_attr__('کپی کلید تنظیم', 'erfansanat-pro') . '">' . esc_html($key) . '</button>';
    }

    private static function svg(string $name): string
    {
        $path = match ($name) {
            'upload' => '<path d="M12 16V6"/><path d="m8 10 4-4 4 4"/><path d="M4 20h16"/>',
            'image'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10.5" r="1.5"/><path d="m21 15-5-4-11 8"/>',
            'file'   => '<path d="M7 3h8l5 5v13H7z"/><path d="M15 3v5h5"/>',
            'plus'   => '<path d="M12 5v14M5 12h14"/>',
            default  => '<circle cx="12" cy="12" r="4"/>',
        };

        return '<svg class="esp-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
    }
}
