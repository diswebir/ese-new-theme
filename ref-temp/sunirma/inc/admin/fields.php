<?php
/**
 * Admin field renderer.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render a single field control.
 *
 * @param string $key   Field key.
 * @param array  $field Field definition.
 * @param mixed  $value Current value.
 * @return void
 */
function sanirma_render_field( $key, $field, $value ) {
        $type = isset( $field['type'] ) ? $field['type'] : 'text';

        if ( 'hidden_toggle' === $type ) {
                printf(
                        '<input type="hidden" name="sanirma[%1$s]" id="sanirma-%1$s" value="%2$s" data-snr-toggle="%1$s" />',
                        esc_attr( $key ),
                        esc_attr( $value ? 1 : 0 )
                );
                return;
        }

        $name      = 'sanirma[' . $key . ']';
        $id        = 'sanirma-' . $key;
        $width     = isset( $field['width'] ) && 'half' === $field['width'] ? ' snr-field--half' : '';
        $condition = isset( $field['condition'] ) ? wp_json_encode( $field['condition'] ) : '';
        $search    = $field['label'] . ' ' . ( isset( $field['desc'] ) ? $field['desc'] : '' ) . ' ' . $key;

        printf(
                '<div class="snr-field snr-field--%1$s%2$s" data-field="%3$s" data-search="%4$s"%5$s>',
                esc_attr( $type ),
                esc_attr( $width ),
                esc_attr( $key ),
                esc_attr( mb_strtolower( $search ) ),
                $condition ? ' data-condition="' . esc_attr( $condition ) . '"' : ''
        );

        /* Field types that do not render a single focusable control with $id must not
           claim a <label for>; they use a group label instead (a11y). */
        $grouped = in_array( $type, array( 'repeater', 'palette', 'image', 'icon', 'sortable', 'info', 'toggle', 'color', 'range' ), true );
        if ( $grouped ) {
                echo '<div class="snr-field__label"><span class="snr-field__title" id="' . esc_attr( $id ) . '-label">' . esc_html( $field['label'] ) . '</span>';
        } else {
                echo '<div class="snr-field__label"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
        }
        if ( ! empty( $field['desc'] ) ) {
                echo '<span class="snr-field__desc">' . esc_html( $field['desc'] ) . '</span>';
        }
        echo '</div><div class="snr-field__control"' . ( $grouped ? ' role="group" aria-labelledby="' . esc_attr( $id ) . '-label"' : '' ) . '>';

        switch ( $type ) {
                case 'textarea':
                        echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4">' . esc_textarea( $value ) . '</textarea>';
                        break;

                case 'code':
                        echo '<textarea id="' . esc_attr( $id ) . '" class="snr-code" name="' . esc_attr( $name ) . '" rows="8" spellcheck="false">' . esc_textarea( $value ) . '</textarea>';
                        break;

                case 'number':
                        printf(
                                '<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s" />',
                                esc_attr( $id ),
                                esc_attr( $name ),
                                esc_attr( $value ),
                                esc_attr( isset( $field['min'] ) ? $field['min'] : '' ),
                                esc_attr( isset( $field['max'] ) ? $field['max'] : '' ),
                                esc_attr( isset( $field['step'] ) ? $field['step'] : 'any' )
                        );
                        break;

                case 'range':
                        printf(
                                '<span class="snr-range"><input type="range" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s" />
                                <output class="snr-range__out">%3$s<i>%7$s</i></output></span>',
                                esc_attr( $id ),
                                esc_attr( $name ),
                                esc_attr( $value ),
                                esc_attr( isset( $field['min'] ) ? $field['min'] : 0 ),
                                esc_attr( isset( $field['max'] ) ? $field['max'] : 100 ),
                                esc_attr( isset( $field['step'] ) ? $field['step'] : 1 ),
                                esc_html( isset( $field['unit'] ) ? $field['unit'] : '' )
                        );
                        break;

                case 'toggle':
                        echo '<label class="snr-switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="0" />';
                        echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (string) $value, '1', false ) . ' data-snr-key="' . esc_attr( $key ) . '" />';
                        echo '<span class="snr-switch__track"><span class="snr-switch__dot"></span></span></label>';
                        break;

                case 'color':
                        echo '<span class="snr-color">';
                        echo '<input type="color" value="' . esc_attr( $value ? $value : '#000000' ) . '" data-target="' . esc_attr( $id ) . '" class="snr-color__picker" />';
                        echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="snr-color__text" dir="ltr" />';
                        echo '<button type="button" class="snr-color__reset" title="بازگردانی پیش‌فرض" data-default="' . esc_attr( isset( $field['default'] ) ? $field['default'] : '' ) . '">↺</button>';
                        echo '</span>';
                        break;

                case 'palette':
                        $scope = isset( $field['scope'] ) ? $field['scope'] : 'all';
                        echo '<div class="snr-palettes" data-scope="' . esc_attr( $scope ) . '">';
                        foreach ( $field['choices'] as $pkey => $palette ) {
                                echo '<label class="snr-palette' . ( $value === $pkey ? ' is-active' : '' ) . '">';
                                echo '<input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $pkey ) . '" data-scope="' . esc_attr( $scope ) . '" ' . checked( $value, $pkey, false ) . ' />';
                                echo '<span class="snr-palette__swatches">';
                                foreach ( $palette['colors'] as $color ) {
                                        echo '<i style="background:' . esc_attr( $color ) . '"></i>';
                                }
                                echo '</span>';
                                $defs = sanirma_palettes();
                                if ( 'all' === $scope && isset( $defs[ $pkey ]['light'] ) ) {
                                        $light = $defs[ $pkey ]['light'];
                                        echo '<span class="snr-palette__swatches snr-palette__swatches--light" title="رنگ‌های حالت روز">';
                                        foreach ( array( 'lcolor_bg', 'lcolor_surface2', 'lcolor_solar', 'lcolor_text' ) as $lkey ) {
                                                echo '<i style="background:' . esc_attr( $light[ $lkey ] ) . '"></i>';
                                        }
                                        echo '</span>';
                                }
                                echo '<span class="snr-palette__label">' . esc_html( $palette['label'] ) . '</span></label>';
                        }
                        echo '</div>';
                        if ( 'light' === $scope ) {
                                echo '<p class="snr-hint">با انتخاب پالت و ذخیره، ۱۲ رنگ حالت روز بازنویسی می‌شوند؛ رنگ‌های حالت شب دست‌نخورده می‌مانند.</p>';
                                echo '<label class="snr-palette__apply"><input type="checkbox" name="sanirma_lpalette_apply" value="1" /> <span>بازنشانی رنگ‌های حالت روز بر اساس پالت انتخاب‌شده هنگام ذخیره (تغییرات دستی حذف می‌شود)</span></label>';
                        } else {
                                echo '<p class="snr-hint">با انتخاب پالت و ذخیره، همهٔ رنگ‌های حالت شب و حالت روز (پس‌زمینه‌ها، کارت‌ها، حاشیه‌ها، متن‌ها و رنگ‌های برند) یکجا بازنویسی می‌شوند.</p>';
                                echo '<label class="snr-palette__apply"><input type="checkbox" name="sanirma_palette_apply" value="1" /> <span>بازنشانی کامل رنگ‌ها بر اساس پالت انتخاب‌شده هنگام ذخیره (تغییرات دستی رنگ‌ها حذف می‌شود)</span></label>';
                        }
                        break;

                case 'page':
                        $pages = get_pages( array( 'sort_column' => 'menu_order,post_title', 'post_status' => 'publish,draft,private' ) );
                        echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-snr-key="' . esc_attr( $key ) . '">';
                        echo '<option value="0">— انتخاب خودکار (بر اساس نشانی پیش‌فرض) —</option>';
                        foreach ( $pages as $page_item ) {
                                printf(
                                        '<option value="%1$d" %2$s>%3$s%4$s</option>',
                                        (int) $page_item->ID,
                                        selected( (int) $value, (int) $page_item->ID, false ),
                                        esc_html( $page_item->post_title ? $page_item->post_title : '(بدون عنوان)' ),
                                        'publish' === $page_item->post_status ? '' : ' — ' . esc_html( $page_item->post_status )
                                );
                        }
                        echo '</select>';
                        $assigned = (int) $value;
                        if ( $assigned && get_post( $assigned ) ) {
                                printf(
                                        '<p class="snr-hint"><a href="%1$s" target="_blank" rel="noreferrer">مشاهده برگه</a> · <a href="%2$s">ویرایش برگه</a></p>',
                                        esc_url( (string) get_permalink( $assigned ) ),
                                        esc_url( (string) get_edit_post_link( $assigned ) )
                                );
                        } elseif ( $assigned ) {
                                echo '<p class="snr-hint" style="color:#b32d2e">برگه انتخاب‌شده حذف شده است؛ یک برگه دیگر انتخاب کنید.</p>';
                        }
                        break;

                case 'select':
                        echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-snr-key="' . esc_attr( $key ) . '">';
                        foreach ( $field['choices'] as $ckey => $label ) {
                                echo '<option value="' . esc_attr( $ckey ) . '" ' . selected( $value, $ckey, false ) . '>' . esc_html( $label ) . '</option>';
                        }
                        echo '</select>';
                        break;

                case 'radio':
                        echo '<div class="snr-radios">';
                        foreach ( $field['choices'] as $ckey => $label ) {
                                echo '<label class="snr-radio"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $ckey ) . '" ' . checked( $value, $ckey, false ) . ' /><span>' . esc_html( $label ) . '</span></label>';
                        }
                        echo '</div>';
                        break;

                case 'icon':
                        sanirma_render_icon_picker( $name, $id, $value );
                        break;

                case 'image':
                        $preview = sanirma_image_url( $value );
                        echo '<div class="snr-image" data-target="' . esc_attr( $id ) . '">';
                        echo '<div class="snr-image__preview">' . ( $preview ? '<img src="' . esc_url( $preview ) . '" alt="" />' : '<span>بدون تصویر</span>' ) . '</div>';
                        echo '<div class="snr-image__side">';
                        echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="انتخاب از رسانه یا آدرس تصویر" />';
                        echo '<span class="snr-image__buttons"><button type="button" class="snr-btn snr-btn--ghost snr-image__pick">انتخاب از رسانه</button>';
                        echo '<button type="button" class="snr-btn snr-btn--ghost snr-image__clear">حذف</button></span>';
                        echo '</div></div>';
                        break;

                case 'sortable':
                        sanirma_render_sortable( $key, $field, $value );
                        break;

                case 'repeater':
                        sanirma_render_repeater( $key, $field, $value );
                        break;

                case 'info':
                        if ( ! empty( $field['callback'] ) && is_callable( $field['callback'] ) ) {
                                echo '<div class="snr-info">' . wp_kses_post( call_user_func( $field['callback'] ) ) . '</div>';
                        } else {
                                echo '<div class="snr-info">' . wp_kses_post( isset( $field['default'] ) ? $field['default'] : '' ) . '</div>';
                        }
                        break;

                default:
                        printf(
                                '<input type="text" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" />',
                                esc_attr( $id ),
                                esc_attr( $name ),
                                esc_attr( $value ),
                                esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
                        );
        }

        echo '</div></div>';
}

/**
 * Icon picker control.
 *
 * @param string $name  Input name.
 * @param string $id    Input id.
 * @param string $value Current icon.
 * @return void
 */
function sanirma_render_icon_picker( $name, $id, $value ) {
        $value = $value ? $value : 'bolt';
        echo '<div class="snr-iconpicker">';
        echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
        echo '<button type="button" class="snr-iconpicker__current">' . sanirma_get_icon( $value, 'snr-svg' ) . '<span>' . esc_html( $value ) . '</span></button>'; // phpcs:ignore
        echo '<div class="snr-iconpicker__grid">';
        foreach ( array_keys( sanirma_icon_library() ) as $icon ) {
                echo '<button type="button" class="snr-iconpicker__item' . ( $icon === $value ? ' is-active' : '' ) . '" data-icon="' . esc_attr( $icon ) . '" title="' . esc_attr( $icon ) . '">' . sanirma_get_icon( $icon, 'snr-svg' ) . '</button>'; // phpcs:ignore
        }
        echo '</div></div>';
}

/**
 * Sortable list with per-item toggles (used for the home section order).
 *
 * @param string $key   Key.
 * @param array  $field Definition.
 * @param string $value Comma separated order.
 * @return void
 */
function sanirma_render_sortable( $key, $field, $value ) {
        $order   = array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
        $choices = $field['choices'];
        $toggles = isset( $field['toggles'] ) ? $field['toggles'] : array();
        $options = sanirma_options();

        // Append any section missing from the stored order (e.g. after an update).
        foreach ( array_keys( $choices ) as $slug ) {
                if ( ! in_array( $slug, $order, true ) ) {
                        $order[] = $slug;
                }
        }

        echo '<div class="snr-sortable" data-key="' . esc_attr( $key ) . '">';
        echo '<input type="hidden" name="sanirma[' . esc_attr( $key ) . ']" id="sanirma-' . esc_attr( $key ) . '" value="' . esc_attr( implode( ',', $order ) ) . '" />';
        echo '<ul class="snr-sortable__list">';
        foreach ( $order as $slug ) {
                if ( ! isset( $choices[ $slug ] ) ) {
                        continue;
                }
                $toggle_key = isset( $toggles[ $slug ] ) ? $toggles[ $slug ] : '';
                $enabled    = $toggle_key ? ! empty( $options[ $toggle_key ] ) : true;
                echo '<li class="snr-sortable__item' . ( $enabled ? '' : ' is-off' ) . '" data-slug="' . esc_attr( $slug ) . '">';
                echo '<span class="dashicons dashicons-menu snr-sortable__handle"></span>';
                echo '<span class="snr-sortable__label">' . esc_html( $choices[ $slug ] ) . '</span>';
                if ( $toggle_key ) {
                        echo '<label class="snr-switch snr-switch--sm"><input type="checkbox" class="snr-sortable__toggle" data-toggle-key="' . esc_attr( $toggle_key ) . '" ' . checked( $enabled, true, false ) . ' />';
                        echo '<span class="snr-switch__track"><span class="snr-switch__dot"></span></span></label>';
                }
                echo '</li>';
        }
        echo '</ul></div>';
}

/**
 * Render a repeater control.
 *
 * @param string $key   Key.
 * @param array  $field Definition.
 * @param mixed  $value Rows.
 * @return void
 */
function sanirma_render_repeater( $key, $field, $value ) {
        if ( is_string( $value ) ) {
                $value = json_decode( $value, true );
        }
        $rows     = is_array( $value ) ? array_values( $value ) : array();
        $min_rows = isset( $field['min_rows'] ) ? (int) $field['min_rows'] : 0;
        $max_rows = isset( $field['max_rows'] ) ? (int) $field['max_rows'] : 0;
        echo '<div class="snr-repeater" data-key="' . esc_attr( $key ) . '" data-title="' . esc_attr( isset( $field['title_field'] ) ? $field['title_field'] : '' ) . '"'
                . ( $min_rows ? ' data-min="' . esc_attr( $min_rows ) . '"' : '' )
                . ( $max_rows ? ' data-max="' . esc_attr( $max_rows ) . '"' : '' ) . '>';
        // Marker so an emptied repeater can actually be saved as empty.
        echo '<input type="hidden" name="sanirma_repeaters[]" value="' . esc_attr( $key ) . '" />';
        echo '<div class="snr-repeater__rows">';
        foreach ( $rows as $i => $row ) {
                sanirma_render_repeater_row( $key, $field, $i, $row );
        }
        echo '</div>';
        echo '<div class="snr-repeater__foot">';
        echo '<button type="button" class="snr-btn snr-btn--ghost snr-repeater__add"'
                . ( $max_rows && count( $rows ) >= $max_rows ? ' disabled' : '' ) . '>+ افزودن ردیف</button>';
        echo '<span class="snr-repeater__count">' . esc_html( count( $rows ) ) . ' ردیف</span>';
        if ( $min_rows || $max_rows ) {
                echo '<span class="snr-repeater__limit">' . esc_html(
                        ( $min_rows && $max_rows )
                                ? sprintf( 'حداقل %1$d و حداکثر %2$d ردیف', $min_rows, $max_rows )
                                : ( $max_rows ? sprintf( 'حداکثر %d ردیف', $max_rows ) : sprintf( 'حداقل %d ردیف', $min_rows ) )
                ) . '</span>';
        }
        echo '</div>';
        echo '<script type="text/html" class="snr-repeater__tpl">';
        sanirma_render_repeater_row( $key, $field, '__i__', array(), true );
        echo '</script>';
        echo '</div>';
}

/**
 * Render one repeater row.
 *
 * @param string     $key      Key.
 * @param array      $field    Definition.
 * @param int|string $index    Index.
 * @param array      $row      Row values.
 * @param bool       $template Whether this is the JS template.
 * @return void
 */
function sanirma_render_repeater_row( $key, $field, $index, $row, $template = false ) {
        $title_field = isset( $field['title_field'] ) ? $field['title_field'] : '';
        $title       = $title_field && ! empty( $row[ $title_field ] ) ? $row[ $title_field ] : 'ردیف جدید';

        echo '<div class="snr-row is-collapsed" data-index="' . esc_attr( $index ) . '">';
        echo '<div class="snr-row__head">';
        echo '<span class="snr-row__handle dashicons dashicons-menu"></span>';
        echo '<strong class="snr-row__title">' . esc_html( $title ) . '</strong>';
        echo '<span class="snr-row__actions">';
        echo '<button type="button" class="snr-row__btn snr-row__toggle" title="ویرایش"><span class="dashicons dashicons-edit"></span></button>';
        echo '<button type="button" class="snr-row__btn snr-row__clone" title="کپی"><span class="dashicons dashicons-admin-page"></span></button>';
        echo '<button type="button" class="snr-row__btn snr-row__remove" title="حذف"><span class="dashicons dashicons-trash"></span></button>';
        echo '</span></div>';
        echo '<div class="snr-row__body">';

        foreach ( $field['fields'] as $sub_key => $sub ) {
                $sub_name  = 'sanirma[' . $key . '][' . $index . '][' . $sub_key . ']';
                $sub_value = isset( $row[ $sub_key ] ) ? $row[ $sub_key ] : ( isset( $sub['default'] ) ? $sub['default'] : '' );
                $sub_id    = 'sanirma-' . $key . '-' . $index . '-' . $sub_key;

                echo '<div class="snr-sub snr-sub--' . esc_attr( $sub['type'] ) . '"><label>' . esc_html( $sub['label'] ) . '</label>';
                switch ( $sub['type'] ) {
                        case 'textarea':
                                echo '<textarea name="' . esc_attr( $sub_name ) . '" rows="3" data-sub="' . esc_attr( $sub_key ) . '">' . esc_textarea( $sub_value ) . '</textarea>';
                                break;
                        case 'image':
                                $preview = $template ? '' : sanirma_image_url( $sub_value );
                                echo '<span class="snr-image snr-image--row" data-target="' . esc_attr( $sub_id ) . '">';
                                echo '<span class="snr-image__preview">' . ( $preview ? '<img src="' . esc_url( $preview ) . '" alt="" />' : '<span>—</span>' ) . '</span>';
                                echo '<input type="text" id="' . esc_attr( $sub_id ) . '" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ) . '" data-sub="' . esc_attr( $sub_key ) . '" />';
                                echo '<button type="button" class="snr-btn snr-btn--ghost snr-image__pick">انتخاب</button>';
                                echo '<button type="button" class="snr-btn snr-btn--ghost snr-image__clear" aria-label="حذف">&#10005;</button>';
                                echo '</span>';
                                break;
                        case 'icon':
                                sanirma_render_icon_picker( $sub_name, $sub_id, $sub_value );
                                break;
                        case 'select':
                                echo '<select name="' . esc_attr( $sub_name ) . '" data-sub="' . esc_attr( $sub_key ) . '">';
                                foreach ( $sub['choices'] as $ckey => $label ) {
                                        echo '<option value="' . esc_attr( $ckey ) . '" ' . selected( $sub_value, $ckey, false ) . '>' . esc_html( $label ) . '</option>';
                                }
                                echo '</select>';
                                break;
                        case 'color':
                                echo '<input type="color" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ? $sub_value : '#f2a31b' ) . '" data-sub="' . esc_attr( $sub_key ) . '" />';
                                break;
                        default:
                                echo '<input type="text" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ) . '" data-sub="' . esc_attr( $sub_key ) . '" />';
                }
                echo '</div>';
        }

        echo '</div></div>';
}
