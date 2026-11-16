<?php
/**
 * Meta boxes for the custom content types.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta field definitions per post type.
 *
 * @return array
 */
function sanirma_meta_schema() {
        return array(
                'sanirma_package' => array(
                        'title'  => 'مشخصات پکیج سانیرما',
                        'fields' => array(
                                'power'     => array( 'label' => 'توان سیستم', 'type' => 'text', 'placeholder' => 'مثلاً ۳ کیلووات' ),
                                'cat'       => array( 'label' => 'ساختار', 'type' => 'select', 'choices' => array( 'offgrid' => 'آفگرید', 'ongrid' => 'آن‌گرید', 'hybrid' => 'هیبرید', 'large' => 'مقیاس بزرگ' ) ),
                                'price'     => array( 'label' => 'قیمت', 'type' => 'text', 'placeholder' => 'خالی = استعلام رایگان' ),
                                'popular'   => array( 'label' => 'نمایش برچسب «پرفروش‌ترین»', 'type' => 'checkbox' ),
                                'tagline'   => array( 'label' => 'شعار کوتاه', 'type' => 'text', 'wide' => true ),
                                'fits'      => array( 'label' => 'مناسب برای', 'type' => 'text', 'wide' => true ),
                                'uses'      => array( 'label' => 'موارد مصرف', 'type' => 'lines', 'hint' => 'هر خط یک مورد' ),
                                'equipment' => array( 'label' => 'تجهیزات', 'type' => 'lines', 'hint' => 'هر خط یک مورد' ),
                                'benefits'  => array( 'label' => 'مزایا', 'type' => 'lines', 'hint' => 'هر خط یک مورد' ),
                                'extra'     => array( 'label' => 'مشخصات تکمیلی', 'type' => 'lines', 'hint' => 'هر خط: عنوان | مقدار' ),
                        ),
                ),
		'sanirma_project' => array(
			'title'  => 'مشخصات پروژه',
			'fields' => array(
				'location'    => array( 'label' => 'موقعیت', 'type' => 'text' ),
				'capacity'    => array( 'label' => 'ظرفیت', 'type' => 'text' ),
				'type'        => array( 'label' => 'نوع سیستم', 'type' => 'text' ),
				'sector'      => array( 'label' => 'حوزه', 'type' => 'text' ),
				'result'      => array( 'label' => 'نتیجه پروژه', 'type' => 'textarea', 'wide' => true ),
				'client'      => array( 'label' => 'کارفرما', 'type' => 'text' ),
				'year'        => array( 'label' => 'سال اجرا', 'type' => 'text' ),
				'description' => array( 'label' => 'توضیحات تکمیلی پروژه', 'type' => 'textarea', 'wide' => true, 'hint' => 'توضیح کامل درباره فرآیند اجرا، چالش‌ها و دستاوردها' ),
				'gallery'     => array(
					'label'       => 'گالری تصاویر پروژه',
					'type'        => 'repeater',
					'wide'        => true,
					'title_field' => 'caption',
					'min_rows'    => 0,
					'max_rows'    => 30,
					'hint'        => 'برای هر تصویر یک ردیف اضافه کنید و از کتابخانهٔ رسانه انتخاب کنید. اولین تصویر به‌عنوان تصویر اصلی استفاده می‌شود.',
					'fields'      => array(
						'image'  => array( 'label' => 'تصویر', 'type' => 'image' ),
						'caption' => array( 'label' => 'توضیح کوتاه (اختیاری)', 'type' => 'text', 'wide' => true ),
					),
				),
				'video'       => array( 'label' => 'لینک ویدیو پروژه', 'type' => 'text', 'wide' => true, 'placeholder' => 'مثلاً: https://www.aparat.com/embed/xxxxx یا YouTube embed URL', 'hint' => 'لینک embed ویدیو از آپارات، یوتیوب یا سرویس دیگر' ),
			),
		),
                'sanirma_product' => array(
                        // Phase B (v6.0.0): legacy CPT metabox kept for graceful fallback
                        // if any old post of this type remains in the user's DB. The schema
                        // is hidden from new editors because the CPT is unregistered.
                        'title'  => 'مشخصات محصول (قدیمی)',
                        'fields' => array(
                                'brand'    => array( 'label' => 'برند', 'type' => 'text' ),
                                'price'    => array( 'label' => 'قیمت', 'type' => 'text', 'placeholder' => 'خالی = استعلام رایگان' ),
                                'warranty' => array( 'label' => 'گارانتی', 'type' => 'text' ),
                                'stock'    => array( 'label' => 'وضعیت موجودی', 'type' => 'text', 'placeholder' => 'موجود / تأمین سفارشی' ),
                                'specs'    => array( 'label' => 'مشخصات فنی', 'type' => 'lines', 'hint' => 'هر خط: عنوان | مقدار', 'wide' => true ),
                                'features' => array( 'label' => 'ویژگی‌ها', 'type' => 'lines', 'hint' => 'هر خط یک مورد', 'wide' => true ),
                        ),
                ),
                // Phase B (v6.0.0): WooCommerce 'product' post type — brand + warranty + specs.
                'product'         => array(
                        'title'  => 'اطلاعات تکمیلی محصول (سانیرما)',
                        'fields' => array(
                                'brand'    => array( 'label' => 'برند', 'type' => 'text', 'placeholder' => 'مثلاً: LONGi / Canadian Solar' ),
                                'warranty' => array( 'label' => 'گارانتی', 'type' => 'text', 'placeholder' => 'مثلاً: ۱۲ سال کارکرد' ),
                                'stock'    => array( 'label' => 'وضعیت موجودی', 'type' => 'text', 'placeholder' => 'موجود / تأمین سفارشی' ),
                                'specs'    => array( 'label' => 'مشخصات فنی', 'type' => 'lines', 'hint' => 'هر خط: عنوان | مقدار', 'wide' => true ),
                                'features' => array( 'label' => 'ویژگی‌ها', 'type' => 'lines', 'hint' => 'هر خط یک مورد', 'wide' => true ),
                        ),
                ),
                'sanirma_service' => array(
                        'title'  => 'مشخصات خدمت',
                        'fields' => array(
                                'icon'         => array( 'label' => 'آیکون', 'type' => 'icon' ),
                                'tagline'      => array( 'label' => 'یک‌خطی معرفی', 'type' => 'text', 'placeholder' => 'مثلاً: از ایده تا گزارش امکان‌سنجی در ۷ روز' ),
                                'duration'     => array( 'label' => 'مدت زمان اجرا', 'type' => 'text', 'placeholder' => 'مثلاً: ۳ تا ۷ روز کاری' ),
                                'price'        => array( 'label' => 'هزینه / شرایط', 'type' => 'text', 'placeholder' => 'مثلاً: رایگان برای پروژه‌های بالای ۱۰ کیلووات' ),
                                'points'       => array( 'label' => 'سرفصل‌ها', 'type' => 'lines', 'hint' => 'هر خط یک مورد', 'wide' => true ),
                                'deliverables' => array( 'label' => 'خروجی‌های این خدمت', 'type' => 'lines', 'hint' => 'هر خط: عنوان | توضیح کوتاه', 'wide' => true ),
                                'steps'        => array( 'label' => 'مراحل انجام کار', 'type' => 'lines', 'hint' => 'هر خط: عنوان مرحله | توضیح', 'wide' => true ),
                                'stats'        => array( 'label' => 'آمار / اعداد کلیدی', 'type' => 'lines', 'hint' => 'هر خط: عدد | برچسب', 'wide' => true ),
                                'faqs'         => array( 'label' => 'پرسش‌های متداول این خدمت', 'type' => 'lines', 'hint' => 'هر خط: پرسش | پاسخ', 'wide' => true ),
                        ),
                ),
                'post'            => array(
                        'title'  => 'تنظیمات نمایش مقاله',
                        'fields' => array(
                                'tag_label' => array( 'label' => 'برچسب رنگی روی تصویر', 'type' => 'text' ),
                                'read'      => array( 'label' => 'زمان مطالعه', 'type' => 'text', 'placeholder' => 'مثلاً ۷ دقیقه' ),
                        ),
                ),
                'sanirma_lead'    => array(
                        'title'  => 'اطلاعات درخواست',
                        'fields' => array(
                                'lead_phone'   => array( 'label' => 'تلفن', 'type' => 'text' ),
                                'lead_email'   => array( 'label' => 'ایمیل', 'type' => 'text' ),
                                'lead_subject' => array( 'label' => 'موضوع', 'type' => 'text' ),
                                'lead_city'    => array( 'label' => 'شهر', 'type' => 'text' ),
                                'lead_source'  => array( 'label' => 'صفحه ارسال', 'type' => 'text', 'wide' => true ),
                        ),
                ),
        );
}

/**
 * Register meta boxes.
 *
 * @return void
 */
function sanirma_add_meta_boxes() {
        foreach ( sanirma_meta_schema() as $type => $box ) {
                add_meta_box( 'sanirma_meta_' . $type, $box['title'], 'sanirma_render_meta_box', $type, 'normal', 'high' );
        }
}
add_action( 'add_meta_boxes', 'sanirma_add_meta_boxes' );

/**
 * Render meta box.
 *
 * @param WP_Post $post Post.
 * @return void
 */
function sanirma_render_meta_box( $post ) {
        $schema = sanirma_meta_schema();
        if ( ! isset( $schema[ $post->post_type ] ) ) {
                return;
        }
        wp_nonce_field( 'sanirma_meta', 'sanirma_meta_nonce' );

        echo '<div class="snr-meta">';
        foreach ( $schema[ $post->post_type ]['fields'] as $key => $field ) {
                $raw_value = get_post_meta( $post->ID, '_sanirma_' . $key, true );
                $wide      = ! empty( $field['wide'] ) || in_array( $field['type'], array( 'lines', 'textarea', 'repeater' ), true );
                $name      = 'sanirma_' . $key;

                echo '<div class="snr-meta__field' . ( $wide ? ' snr-meta__field--wide' : '' ) . '">';
                echo '<label for="' . esc_attr( $name ) . '">' . esc_html( $field['label'] ) . '</label>';

                switch ( $field['type'] ) {
                        case 'textarea':
                        case 'lines':
                                echo '<textarea id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" rows="' . ( 'lines' === $field['type'] ? 5 : 3 ) . '">' . esc_textarea( $raw_value ) . '</textarea>';
                                break;
                        case 'checkbox':
                                echo '<label class="snr-switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="" />';
                                echo '<input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $raw_value, '1', false ) . ' />';
                                echo '<span class="snr-switch__track"><span class="snr-switch__dot"></span></span></label>';
                                break;
                        case 'select':
                                echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
                                foreach ( $field['choices'] as $ckey => $label ) {
                                        echo '<option value="' . esc_attr( $ckey ) . '" ' . selected( $raw_value, $ckey, false ) . '>' . esc_html( $label ) . '</option>';
                                }
                                echo '</select>';
                                break;
                        case 'icon':
                                sanirma_render_icon_picker( $name, $name, $raw_value );
                                break;
                        case 'repeater':
                                $rows = is_array( $raw_value ) ? array_values( $raw_value ) : array();
                                $min  = isset( $field['min_rows'] ) ? (int) $field['min_rows'] : 0;
                                $max  = isset( $field['max_rows'] ) ? (int) $field['max_rows'] : 0;
                                echo '<div class="snr-repeater" data-key="' . esc_attr( $key ) . '" data-title="' . esc_attr( isset( $field['title_field'] ) ? $field['title_field'] : '' ) . '"'
                                        . ( $min ? ' data-min="' . esc_attr( $min ) . '"' : '' )
                                        . ( $max ? ' data-max="' . esc_attr( $max ) . '"' : '' ) . '>';
                                echo '<input type="hidden" name="sanirma_repeaters[]" value="' . esc_attr( $key ) . '" />';
                                echo '<div class="snr-repeater__rows">';
                                foreach ( $rows as $i => $row ) {
                                        sanirma_render_meta_repeater_row( $key, $field, $i, $row );
                                }
                                echo '</div>';
                                echo '<div class="snr-repeater__foot">';
                                echo '<button type="button" class="snr-btn snr-btn--ghost snr-repeater__add"'
                                        . ( $max && count( $rows ) >= $max ? ' disabled' : '' ) . '>+ افزودن ردیف</button>';
                                echo '<span class="snr-repeater__count">' . esc_html( count( $rows ) ) . ' ردیف</span>';
                                if ( $min || $max ) {
                                        echo '<span class="snr-repeater__limit">' . esc_html(
                                                ( $min && $max )
                                                        ? sprintf( 'حداقل %1$d و حداکثر %2$d ردیف', $min, $max )
                                                        : ( $max ? sprintf( 'حداکثر %d ردیف', $max ) : sprintf( 'حداقل %d ردیف', $min ) )
                                        ) . '</span>';
                                }
                                echo '</div>';
                                echo '<script type="text/html" class="snr-repeater__tpl">';
                                sanirma_render_meta_repeater_row( $key, $field, '__i__', array(), true );
                                echo '</script>';
                                echo '</div>';
                                break;
                        default:
                                echo '<input type="text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $raw_value ) . '" placeholder="' . esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) . '" />';
                }

                if ( ! empty( $field['hint'] ) ) {
                        echo '<span class="snr-meta__hint">' . esc_html( $field['hint'] ) . '</span>';
                }
                echo '</div>';
        }
        echo '</div>';
}

/**
 * Render a single repeater row for a meta box.
 *
 * Mirrors the options-panel repeater renderer so the same admin.js handlers
 * work on both surfaces. Sub-field 'image' is wired to the WP media picker
 * through the standard snr-image__pick button (already used by the simple
 * 'image' field).
 *
 * @param string     $key      Field key.
 * @param array      $field    Field definition.
 * @param int|string $index    Row index.
 * @param array      $row      Row values.
 * @param bool       $template Template mode for the JS clone.
 * @return void
 */
function sanirma_render_meta_repeater_row( $key, $field, $index, $row, $template = false ) {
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
                $sub_wide  = ! empty( $sub['wide'] );

                echo '<p class="snr-sub snr-sub--' . esc_attr( $sub['type'] ) . ( $sub_wide ? ' snr-sub--wide' : '' ) . '"><label>' . esc_html( $sub['label'] ) . '</label>';
                switch ( $sub['type'] ) {
                        case 'textarea':
                                echo '<textarea name="' . esc_attr( $sub_name ) . '" rows="3" data-sub="' . esc_attr( $sub_key ) . '">' . esc_textarea( $sub_value ) . '</textarea>';
                                break;
                        case 'image':
                                $preview = $template ? '' : sanirma_image_url( $sub_value );
                                echo '<span class="snr-image snr-image--row" data-target="' . esc_attr( $sub_id ) . '">';
                                echo '<span class="snr-image__preview">' . ( $preview ? '<img src="' . esc_url( $preview ) . '" alt="" />' : '<span>—</span>' ) . '</span>';
                                echo '<input type="text" id="' . esc_attr( $sub_id ) . '" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ) . '" data-sub="' . esc_attr( $sub_key ) . '" />';
                                echo '<button type="button" class="snr-btn snr-btn--ghost snr-image__pick">انتخاب از رسانه</button>';
                                echo '<button type="button" class="snr-btn snr-btn--ghost snr-image__clear" aria-label="حذف">&#10005;</button>';
                                echo '</span>';
                                break;
                        case 'icon':
                                sanirma_render_icon_picker( $sub_name, $sub_id, $sub_value );
                                break;
                        case 'select':
                                echo '<select name="' . esc_attr( $sub_name ) . '" data-sub="' . esc_attr( $sub_key ) . '">';
                                foreach ( (array) ( $sub['choices'] ?? array() ) as $ckey => $clabel ) {
                                        echo '<option value="' . esc_attr( $ckey ) . '" ' . selected( $sub_value, $ckey, false ) . '>' . esc_html( $clabel ) . '</option>';
                                }
                                echo '</select>';
                                break;
                        case 'color':
                                echo '<input type="color" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ? $sub_value : '#f2a31b' ) . '" data-sub="' . esc_attr( $sub_key ) . '" />';
                                break;
                        default:
                                echo '<input type="text" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ) . '" placeholder="' . esc_attr( isset( $sub['placeholder'] ) ? $sub['placeholder'] : '' ) . '" data-sub="' . esc_attr( $sub_key ) . '" />';
                }
                echo '</p>';
        }

        echo '</div></div>';
}

/**
 * Save meta box values.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function sanirma_save_meta( $post_id ) {
        if ( ! isset( $_POST['sanirma_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sanirma_meta_nonce'] ) ), 'sanirma_meta' ) ) {
                return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
                return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
                return;
        }

        $schema = sanirma_meta_schema();
        $type   = get_post_type( $post_id );
        if ( ! isset( $schema[ $type ] ) ) {
                return;
        }

        // Track which repeater keys were submitted so we can clear deleted ones.
        $submitted_repeaters = isset( $_POST['sanirma_repeaters'] )
                ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['sanirma_repeaters'] ) )
                : array(); // phpcs:ignore

        foreach ( $schema[ $type ]['fields'] as $key => $field ) {
                $name = 'sanirma_' . $key;
                if ( 'checkbox' === $field['type'] ) {
                        update_post_meta( $post_id, '_sanirma_' . $key, ( isset( $_POST[ $name ] ) && '1' === $_POST[ $name ] ) ? '1' : '' ); // phpcs:ignore
                        continue;
                }

                if ( 'repeater' === $field['type'] ) {
                        // Repeater was submitted (and is still relevant) — sanitize the array.
                        if ( in_array( $key, $submitted_repeaters, true ) && isset( $_POST['sanirma'][ $key ] ) && is_array( $_POST['sanirma'][ $key ] ) ) {
                                $rows     = array();
                                $raw_rows = wp_unslash( $_POST['sanirma'][ $key ] ); // phpcs:ignore
                                foreach ( (array) $raw_rows as $row ) {
                                        if ( ! is_array( $row ) ) {
                                                continue;
                                        }
                                        $clean = array();
                                        foreach ( (array) ( $field['fields'] ?? array() ) as $sub_key => $sub_field ) {
                                                $sub_val = isset( $row[ $sub_key ] ) ? $row[ $sub_key ] : '';
                                                if ( is_array( $sub_val ) ) {
                                                        $sub_val = '';
                                                }
                                                $sub_val = (string) $sub_val;
                                                $sub_val = in_array( $sub_field['type'] ?? 'text', array( 'textarea' ), true )
                                                        ? sanitize_textarea_field( $sub_val )
                                                        : sanitize_text_field( $sub_val );
                                                $clean[ $sub_key ] = $sub_val;
                                        }
                                        $rows[] = $clean;
                                }
                                // Drop rows that are entirely empty.
                                $rows = array_values( array_filter( $rows, static function ( $r ) {
                                        foreach ( $r as $v ) {
                                                if ( '' !== $v ) { return true; }
                                        }
                                        return false;
                                } ) );
                                update_post_meta( $post_id, '_sanirma_' . $key, $rows );
                        } else {
                                // Repeater was present in the form but received no rows this save.
                                update_post_meta( $post_id, '_sanirma_' . $key, array() );
                        }
                        continue;
                }

                if ( ! isset( $_POST[ $name ] ) ) {
                        continue;
                }
                $raw = wp_unslash( $_POST[ $name ] ); // phpcs:ignore
                $val = in_array( $field['type'], array( 'textarea', 'lines' ), true ) ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
                update_post_meta( $post_id, '_sanirma_' . $key, $val );
        }
}
add_action( 'save_post', 'sanirma_save_meta' );

/**
 * Read a meta value.
 *
 * @param string $key     Key without prefix.
 * @param int    $post_id Post ID.
 * @return string
 */
function sanirma_meta( $key, $post_id = 0 ) {
        $post_id = $post_id ? $post_id : get_the_ID();
        if ( ! $post_id ) {
                return '';
        }
        return (string) get_post_meta( $post_id, '_sanirma_' . $key, true );
}

/**
 * Read a multi-line meta value as array.
 *
 * @param string $key     Key without prefix.
 * @param int    $post_id Post ID.
 * @return array
 */
function sanirma_meta_lines( $key, $post_id = 0 ) {
        $raw = sanirma_meta( $key, $post_id );
        if ( '' === trim( $raw ) ) {
                return array();
        }
        $lines = preg_split( '/\r\n|\r|\n/', $raw );
        return array_values( array_filter( array_map( 'trim', $lines ) ) );
}

/**
 * Read "label | value" lines as pairs.
 *
 * @param string $key     Key without prefix.
 * @param int    $post_id Post ID.
 * @return array
 */
function sanirma_meta_pairs( $key, $post_id = 0 ) {
        $out = array();
        foreach ( sanirma_meta_lines( $key, $post_id ) as $line ) {
                $parts = array_map( 'trim', explode( '|', $line, 2 ) );
                $out[] = array(
                        'label' => $parts[0],
                        'value' => isset( $parts[1] ) ? $parts[1] : '',
                );
        }
        return $out;
}

/**
 * Admin columns for the custom types.
 *
 * @param array $columns Columns.
 * @return array
 */
function sanirma_package_columns( $columns ) {
        $new = array();
        foreach ( $columns as $key => $label ) {
                $new[ $key ] = $label;
                if ( 'title' === $key ) {
                        $new['sanirma_power'] = 'توان';
                        $new['sanirma_cat']   = 'ساختار';
                        $new['sanirma_thumb'] = 'تصویر';
                }
        }
        return $new;
}
add_filter( 'manage_sanirma_package_posts_columns', 'sanirma_package_columns' );

/**
 * Render custom columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function sanirma_render_columns( $column, $post_id ) {
        $labels = array( 'offgrid' => 'آفگرید', 'ongrid' => 'آن‌گرید', 'hybrid' => 'هیبرید', 'large' => 'مقیاس بزرگ' );
        switch ( $column ) {
                case 'sanirma_power':
                        echo esc_html( sanirma_meta( 'power', $post_id ) );
                        break;
                case 'sanirma_cat':
                        $cat = sanirma_meta( 'cat', $post_id );
                        echo esc_html( isset( $labels[ $cat ] ) ? $labels[ $cat ] : '—' );
                        break;
                case 'sanirma_thumb':
                        if ( has_post_thumbnail( $post_id ) ) {
                                echo get_the_post_thumbnail( $post_id, array( 60, 45 ), array( 'style' => 'border-radius:6px' ) );
                        } else {
                                echo '<span style="color:#b32d2e">بدون تصویر</span>';
                        }
                        break;
        }
}
add_action( 'manage_sanirma_package_posts_custom_column', 'sanirma_render_columns', 10, 2 );
add_action( 'manage_sanirma_project_posts_custom_column', 'sanirma_render_columns', 10, 2 );

/**
 * Thumbnail column for projects and products.
 *
 * @param array $columns Columns.
 * @return array
 */
function sanirma_thumb_column( $columns ) {
        $new = array();
        foreach ( $columns as $key => $label ) {
                $new[ $key ] = $label;
                if ( 'title' === $key ) {
                        $new['sanirma_thumb'] = 'تصویر';
                }
        }
        return $new;
}
add_filter( 'manage_sanirma_project_posts_columns', 'sanirma_thumb_column' );
