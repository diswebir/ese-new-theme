<?php
/**
 * Consultation requests (leads): a real inbox inside wp-admin.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lead statuses.
 *
 * @return array
 */
function sanirma_lead_statuses() {
        return array(
                'new'      => array( 'label' => 'جدید', 'color' => '#d98b0b' ),
                'progress' => array( 'label' => 'در حال پیگیری', 'color' => '#1b9af2' ),
                'done'     => array( 'label' => 'انجام شد', 'color' => '#2f9e6a' ),
                'archived' => array( 'label' => 'بایگانی', 'color' => '#7b8a80' ),
        );
}



/**
 * Items of an inquiry order (empty for other request kinds).
 *
 * @param int $post_id Lead ID.
 * @return array
 */
function sanirma_lead_order_items( $post_id ) {
        $raw = get_post_meta( $post_id, '_sanirma_order_items', true );
        if ( ! $raw ) {
                return array();
        }
        $items = json_decode( $raw, true );
        return is_array( $items ) ? $items : array();
}

/**
 * HTML table of an inquiry order.
 *
 * @param int $post_id Lead ID.
 * @return string
 */
function sanirma_lead_order_table( $post_id ) {
        $items = sanirma_lead_order_items( $post_id );
        if ( ! $items ) {
                return '';
        }
        $order = get_post_meta( $post_id, '_sanirma_order_number', true );
        $qty   = (int) get_post_meta( $post_id, '_sanirma_order_qty', true );

        $html  = '<div class="snr-order">';
        $html .= '<div class="snr-order__head"><span class="dashicons dashicons-cart"></span> اقلام درخواست'
                . ( $order ? ' <b dir="ltr">' . esc_html( $order ) . '</b>' : '' ) . '</div>';
        $html .= '<table class="snr-order__table"><thead><tr><th>#</th><th>محصول</th><th>تعداد</th><th>برند</th></tr></thead><tbody>';
        foreach ( $items as $i => $item ) {
                $title = isset( $item['title'] ) ? $item['title'] : '';
                $link  = isset( $item['id'] ) ? get_edit_post_link( (int) $item['id'] ) : '';
                $html .= '<tr>';
                $html .= '<td>' . esc_html( sanirma_num( $i + 1 ) ) . '</td>';
                $html .= '<td>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</td>';
                $html .= '<td><b>' . esc_html( sanirma_num( isset( $item['qty'] ) ? (int) $item['qty'] : 1 ) ) . '</b></td>';
                $html .= '<td>' . esc_html( isset( $item['brand'] ) ? $item['brand'] : '—' ) . '</td>';
                $html .= '</tr>';
        }
        $span  = 2;
        $html .= '</tbody><tfoot><tr><td colspan="' . $span . '">جمع</td><td colspan="' . $span . '"><b>'
                . esc_html( sanirma_num( count( $items ) ) ) . ' قلم / ' . esc_html( sanirma_num( $qty ) ) . ' عدد</b></td></tr></tfoot>';
        $html .= '</table></div>';
        return $html;
}

/**
 * Canonical request kinds (used by the inbox filter).
 *
 * The list is built from the admin form tabs so a custom tab automatically
 * becomes a filterable request type.
 *
 * @return array slug => label
 */
function sanirma_lead_kinds() {
        $kinds = array();
        foreach ( sanirma_rows( 'form_tabs' ) as $tab ) {
                $key = sanitize_key( sanirma_row( $tab, 'key' ) );
                $lbl = sanirma_row( $tab, 'label' );
                if ( $key && $lbl ) {
                        $kinds[ $key ] = $lbl;
                }
        }
        $kinds['contact']    = isset( $kinds['contact'] ) ? $kinds['contact'] : 'فرم تماس';
        $kinds['inquiry']    = 'استعلام تجهیزات (لیست استعلام)';
        $kinds['service']    = 'درخواست خدمت';
        $kinds['newsletter'] = 'عضویت در خبرنامه';
        $kinds['loan']       = 'درخواست تسهیلات (وام نیروگاه)'; // v6.3.0 — the loan page.
        $kinds['order']      = 'سفارش فروشگاه'; // Phase D — WC order leads.
        $kinds['other']      = 'سایر';
        return $kinds;
}

/**
 * Human label of a lead kind.
 *
 * @param int $post_id Lead ID.
 * @return string
 */
function sanirma_lead_kind_label( $post_id ) {
        $kinds = sanirma_lead_kinds();
        $kind  = (string) get_post_meta( $post_id, '_sanirma_lead_kind', true );
        if ( $kind && isset( $kinds[ $kind ] ) ) {
                return $kinds[ $kind ];
        }
        $legacy = (string) get_post_meta( $post_id, '_sanirma_lead_type', true );
        return $legacy ? $legacy : $kinds['contact'];
}

/**
 * Resolve a kind slug from the submitted request type text.
 *
 * @param string $type Request type text (form tab label, key or free text).
 * @return string
 */
function sanirma_lead_kind_from_type( $type ) {
        $type = trim( (string) $type );
        if ( '' === $type ) {
                return 'contact';
        }
        foreach ( sanirma_lead_kinds() as $slug => $label ) {
                if ( $type === $slug || $type === $label ) {
                        return $slug;
                }
        }
        if ( false !== mb_strpos( $type, 'خبرنامه' ) ) {
                return 'newsletter';
        }
        if ( false !== mb_strpos( $type, 'وام' ) || false !== mb_strpos( $type, 'تسهیلات' ) ) {
                return 'loan';
        }
        if ( false !== mb_strpos( $type, 'خدمت' ) ) {
                return 'service';
        }
        if ( false !== mb_strpos( $type, 'استعلام' ) ) {
                return 'inquiry';
        }
        return 'other';
}

/**
 * Current status of a lead.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function sanirma_lead_status( $post_id ) {
        $status = get_post_meta( $post_id, '_sanirma_lead_status', true );
        return $status ? $status : 'new';
}

/**
 * Replace the editor with a readable request card.
 *
 * @return void
 */
function sanirma_lead_meta_boxes() {
        remove_post_type_support( 'sanirma_lead', 'editor' );
        remove_meta_box( 'sanirma_meta_sanirma_lead', 'sanirma_lead', 'normal' );
        remove_meta_box( 'submitdiv', 'sanirma_lead', 'side' );

        add_meta_box( 'sanirma_lead_view', 'جزئیات درخواست', 'sanirma_lead_view_box', 'sanirma_lead', 'normal', 'high' );
        add_meta_box( 'sanirma_lead_actions', 'وضعیت و اقدامات', 'sanirma_lead_actions_box', 'sanirma_lead', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'sanirma_lead_meta_boxes', 20 );

/**
 * The readable request card.
 *
 * @param WP_Post $post Post.
 * @return void
 */
function sanirma_lead_view_box( $post ) {
        $phone   = sanirma_meta( 'lead_phone', $post->ID );
        $email   = sanirma_meta( 'lead_email', $post->ID );
        $subject = sanirma_meta( 'lead_subject', $post->ID );
        $city    = sanirma_meta( 'lead_city', $post->ID );
        $source  = sanirma_meta( 'lead_source', $post->ID );

        /* Phase D — linked WC order (order leads). */
        $lead_order_id = (int) get_post_meta( $post->ID, '_sanirma_lead_order_id', true );
        $lead_order_url = ( $lead_order_id && function_exists( 'sanirma_wc_order_admin_url' ) ) ? sanirma_wc_order_admin_url( $lead_order_id ) : '';
        $lead_order_number = (string) get_post_meta( $post->ID, '_sanirma_order_number', true );
        $lead_order_total  = (string) get_post_meta( $post->ID, '_sanirma_order_total', true );
        $lead_order_method = (string) get_post_meta( $post->ID, '_sanirma_order_method', true );

        /* Prefer the structured payload; fall back to parsing legacy leads. */
        $stored  = get_post_meta( $post->ID, '_sanirma_lead_data', true );
        $rows    = $stored ? (array) json_decode( $stored, true ) : array();
        $message = (string) get_post_meta( $post->ID, '_sanirma_lead_message', true );

        if ( ! $rows ) {
                $lines  = preg_split( '/\r\n|\r|\n/', (string) $post->post_content );
                $in_msg = false;
                foreach ( $lines as $line ) {
                        $line = trim( $line );
                        if ( '' === $line ) {
                                continue;
                        }
                        if ( in_array( $line, array( 'پیام:', 'توضیحات:', 'اقلام:' ), true ) ) {
                                $in_msg = true;
                                continue;
                        }
                        if ( 'اطلاعات تکمیلی:' === $line ) {
                                $in_msg = false;
                                continue;
                        }
                        if ( $in_msg ) {
                                $message .= $line . "\n";
                                continue;
                        }
                        $parts = array_map( 'trim', explode( ':', $line, 2 ) );
                        if ( 2 === count( $parts ) && '' !== $parts[1] ) {
                                $rows[ $parts[0] ] = $parts[1];
                        }
                }
        }

        /* Never show empty rows. */
        $rows = array_filter(
                $rows,
                function ( $value ) {
                        return '' !== trim( (string) $value );
                }
        );

        $phone_digits = preg_replace( '/\D+/', '', sanirma_to_latin_digits( $phone ) );
        $wa           = $phone_digits ? 'https://wa.me/' . preg_replace( '/^0/', '98', $phone_digits ) : '';
        ?>
        <?php echo wp_kses_post( sanirma_lead_order_table( $post->ID ) ); ?>
        <div class="snr-lead">
                <div class="snr-lead__head">
                        <span class="snr-lead__avatar" aria-hidden="true"><?php sanirma_icon( 'users', 'snr-svg' ); ?></span>
                        <div>
                                <h2 class="snr-lead__name"><?php echo esc_html( get_the_title( $post ) ); ?></h2>
                                <p class="snr-lead__date">
                                        <?php echo esc_html( get_the_date( 'Y/m/d — H:i', $post ) ); ?>
                                        <?php if ( $subject ) : ?>
                                                <span class="snr-lead__chip"><?php echo esc_html( $subject ); ?></span>
                                        <?php endif; ?>
                                </p>
                        </div>
                        <div class="snr-lead__quick">
                                <?php if ( $phone ) : ?>
                                        <a class="snr-btn snr-btn--ghost" href="tel:<?php echo esc_attr( $phone_digits ); ?>"><span class="dashicons dashicons-phone"></span> تماس</a>
                                <?php endif; ?>
                                <?php if ( $wa ) : ?>
                                        <a class="snr-btn snr-btn--ghost" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-format-chat"></span> واتساپ</a>
                                <?php endif; ?>
                                <?php if ( $email ) : ?>
                                        <a class="snr-btn snr-btn--ghost" href="mailto:<?php echo esc_attr( $email ); ?>"><span class="dashicons dashicons-email"></span> ایمیل</a>
                                <?php endif; ?>
                                <?php if ( $lead_order_url ) : ?>
                                        <a class="snr-btn snr-btn--ghost snr-lead__order-btn" href="<?php echo esc_url( $lead_order_url ); ?>" title="<?php echo esc_attr__( 'مشاهده سفارش در ووکامرس', 'sanirma' ); ?>"><span class="dashicons dashicons-cart"></span> سفارش <?php echo esc_html( sanirma_num( $lead_order_number ? $lead_order_number : '#' . $lead_order_id ) ); ?></a>
                                <?php endif; ?>
                        </div>
                </div>

                <table class="snr-lead__table">
                        <tbody>
                                <?php
                                $known = array_filter(
                                        array(
                                                'تلفن'  => $phone,
                                                'ایمیل' => $email,
                                                'موضوع' => $subject,
                                        )
                                );
                                /* Structured data wins; known fields fill the gaps without duplicates. */
                                $display = $rows;
                                foreach ( $known as $label => $value ) {
                                        if ( in_array( trim( (string) $value ), array_map( 'trim', array_map( 'strval', $display ) ), true ) ) {
                                                continue;
                                        }
                                        $display[ $label ] = $value;
                                }

                                foreach ( $display as $label => $value ) {
                                        if ( '' === trim( (string) $value ) ) {
                                                continue;
                                        }
                                        printf(
                                                '<tr><th>%1$s</th><td dir="auto">%2$s</td></tr>',
                                                esc_html( $label ),
                                                esc_html( $value )
                                        );
                                }
                                if ( $source ) {
                                        printf(
                                                '<tr><th>صفحه ارسال</th><td><a href="%1$s" target="_blank" rel="noopener">%1$s</a></td></tr>',
                                                esc_url( $source )
                                        );
                                }
                                ?>
                        </tbody>
                </table>

                <?php if ( trim( $message ) ) : ?>
                        <div class="snr-lead__message">
                                <h3>متن درخواست</h3>
                                <pre><?php echo esc_html( trim( $message ) ); ?></pre>
                        </div>
                <?php endif; ?>
        </div>
        <?php
}

/**
 * Status + actions box.
 *
 * @param WP_Post $post Post.
 * @return void
 */
function sanirma_lead_actions_box( $post ) {
        wp_nonce_field( 'sanirma_lead_status', 'sanirma_lead_nonce' );
        $current = sanirma_lead_status( $post->ID );
        $note    = get_post_meta( $post->ID, '_sanirma_lead_note', true );
        ?>
        <div class="snr-lead-actions">
                <p><label for="sanirma_lead_status"><strong>وضعیت پیگیری</strong></label></p>
                <select name="sanirma_lead_status" id="sanirma_lead_status" style="width:100%">
                        <?php foreach ( sanirma_lead_statuses() as $key => $status ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $status['label'] ); ?></option>
                        <?php endforeach; ?>
                </select>

                <p style="margin-top:14px"><label for="sanirma_lead_note"><strong>یادداشت داخلی</strong></label></p>
                <textarea name="sanirma_lead_note" id="sanirma_lead_note" rows="4" style="width:100%"><?php echo esc_textarea( $note ); ?></textarea>

                <p style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
                        <button type="submit" class="snr-btn">ذخیره</button>
                        <a class="snr-btn snr-btn--danger" href="<?php echo esc_url( get_delete_post_link( $post->ID ) ); ?>">حذف درخواست</a>
                </p>
        </div>
        <?php
}

/**
 * Save the status + note.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function sanirma_lead_save( $post_id ) {
        if ( ! isset( $_POST['sanirma_lead_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sanirma_lead_nonce'] ) ), 'sanirma_lead_status' ) ) {
                return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
                return;
        }
        if ( isset( $_POST['sanirma_lead_status'] ) ) {
                $status = sanitize_key( wp_unslash( $_POST['sanirma_lead_status'] ) );
                if ( array_key_exists( $status, sanirma_lead_statuses() ) ) {
                        update_post_meta( $post_id, '_sanirma_lead_status', $status );
                }
        }
        if ( isset( $_POST['sanirma_lead_note'] ) ) {
                update_post_meta( $post_id, '_sanirma_lead_note', sanitize_textarea_field( wp_unslash( $_POST['sanirma_lead_note'] ) ) );
        }
}
add_action( 'save_post_sanirma_lead', 'sanirma_lead_save' );

/**
 * Inbox columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function sanirma_lead_admin_columns( $columns ) {
        $cols = array(
                'cb'                   => isset( $columns['cb'] ) ? $columns['cb'] : '',
                'title'                => 'درخواست‌کننده',
                'sanirma_lead_phone'   => 'تلفن',
                'sanirma_lead_kind'    => 'نوع درخواست',
                'sanirma_lead_order'   => 'سفارش',
                'sanirma_lead_subject' => 'موضوع',
                'sanirma_lead_excerpt' => 'خلاصه',
                'sanirma_lead_status'  => 'وضعیت',
                'sanirma_lead_date'    => 'زمان دریافت',
        );
        /* Hide the order column entirely when WC is inactive (soft dependency). */
        if ( ! function_exists( 'sanirma_wc_active' ) || ! sanirma_wc_active() ) {
                unset( $cols['sanirma_lead_order'] );
        }
        return $cols;
}
add_filter( 'manage_sanirma_lead_posts_columns', 'sanirma_lead_admin_columns', 20 );

/**
 * Inbox column content.
 *
 * @param string $column  Column.
 * @param int    $post_id Post ID.
 * @return void
 */
function sanirma_lead_admin_column( $column, $post_id ) {
        switch ( $column ) {
                case 'sanirma_lead_phone':
                        $phone = sanirma_meta( 'lead_phone', $post_id );
                        if ( $phone ) {
                                printf( '<a href="tel:%1$s" dir="ltr">%2$s</a>', esc_attr( preg_replace( '/\D+/', '', sanirma_to_latin_digits( $phone ) ) ), esc_html( $phone ) );
                        } else {
                                echo '—';
                        }
                        break;

                case 'sanirma_lead_kind':
                        printf(
                                '<span class="snr-lead__kind">%s</span>',
                                esc_html( sanirma_lead_kind_label( $post_id ) )
                        );
                        $order_items = sanirma_lead_order_items( $post_id );
                        if ( $order_items ) {
                                printf(
                                        '<span class="snr-lead__order" title="%1$s"><span class="dashicons dashicons-cart"></span> %2$s قلم</span>',
                                        esc_attr( (string) get_post_meta( $post_id, '_sanirma_order_number', true ) ),
                                        esc_html( sanirma_num( count( $order_items ) ) )
                                );
                        }
                        break;

                case 'sanirma_lead_order':
                        $order_id = (int) get_post_meta( $post_id, '_sanirma_lead_order_id', true );
                        if ( $order_id && function_exists( 'sanirma_wc_order_admin_url' ) ) {
                                $number = (string) get_post_meta( $post_id, '_sanirma_order_number', true );
                                printf(
                                        '<a class="snr-lead__order-link" href="%1$s" title="%2$s"><span class="dashicons dashicons-cart"></span> %3$s</a>',
                                        esc_url( sanirma_wc_order_admin_url( $order_id ) ),
                                        esc_attr__( 'مشاهده سفارش در ووکامرس', 'sanirma' ),
                                        esc_html( sanirma_num( $number ? $number : '#' . $order_id ) )
                                );
                        } else {
                                echo '—';
                        }
                        break;

                case 'sanirma_lead_subject':
                        echo esc_html( sanirma_meta( 'lead_subject', $post_id ) ? sanirma_meta( 'lead_subject', $post_id ) : '—' );
                        break;

                case 'sanirma_lead_excerpt':
                        $post = get_post( $post_id );
                        echo '<span style="color:#6b7280;font-size:12px">' . esc_html( wp_trim_words( wp_strip_all_tags( $post->post_content ), 12 ) ) . '</span>';
                        break;

                case 'sanirma_lead_date':
                        $stamp = get_post_timestamp( $post_id );
                        printf(
                                '<span title="%1$s">%2$s</span>',
                                esc_attr( get_the_date( 'Y-m-d H:i', $post_id ) ),
                                esc_html( sanirma_num( wp_date( 'Y/m/d', $stamp ) ) . ' — ' . sanirma_num( wp_date( 'H:i', $stamp ) ) )
                        );
                        break;

                case 'sanirma_lead_status':
                        $statuses = sanirma_lead_statuses();
                        $status   = sanirma_lead_status( $post_id );
                        $data     = isset( $statuses[ $status ] ) ? $statuses[ $status ] : $statuses['new'];
                        $chip_bg = function_exists( 'sanirma_mix' ) ? sanirma_mix( '#ffffff', $data['color'], 0.14 ) : '#f2f2f2';
                        $chip_fg = function_exists( 'sanirma_readable' ) ? sanirma_readable( $data['color'], $chip_bg, 4.5 ) : $data['color'];
                        printf(
                                '<span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:11.5px;font-weight:700;background:%1$s;color:%2$s">%3$s</span>',
                                esc_attr( $chip_bg ),
                                esc_attr( $chip_fg ),
                                esc_html( $data['label'] )
                        );
                        break;
        }
}
add_action( 'manage_sanirma_lead_posts_custom_column', 'sanirma_lead_admin_column', 20, 2 );

/**
 * Status filter above the inbox.
 *
 * @param string $post_type Post type.
 * @return void
 */
function sanirma_lead_filter( $post_type ) {
        if ( 'sanirma_lead' !== $post_type ) {
                return;
        }
        $current = isset( $_GET['lead_status'] ) ? sanitize_key( wp_unslash( $_GET['lead_status'] ) ) : ''; // phpcs:ignore
        echo '<select name="lead_status"><option value="">همه وضعیت‌ها</option>';
        foreach ( sanirma_lead_statuses() as $key => $status ) {
                printf(
                        '<option value="%1$s" %2$s>%3$s</option>',
                        esc_attr( $key ),
                        selected( $current, $key, false ),
                        esc_html( $status['label'] )
                );
        }
        echo '</select>';

        $kind = isset( $_GET['lead_kind'] ) ? sanitize_key( wp_unslash( $_GET['lead_kind'] ) ) : ''; // phpcs:ignore
        echo '<select name="lead_kind"><option value="">همه انواع درخواست</option>';
        foreach ( sanirma_lead_kinds() as $slug => $label ) {
                printf(
                        '<option value="%1$s" %2$s>%3$s</option>',
                        esc_attr( $slug ),
                        selected( $kind, $slug, false ),
                        esc_html( $label )
                );
        }
        echo '</select>';
}
add_action( 'restrict_manage_posts', 'sanirma_lead_filter' );

/**
 * Apply the status filter.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function sanirma_lead_filter_query( $query ) {
        global $pagenow;
        if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() ) {
                return;
        }
        if ( 'sanirma_lead' !== $query->get( 'post_type' ) ) {
                return;
        }
        $meta = array( 'relation' => 'AND' );

        if ( ! empty( $_GET['lead_status'] ) ) { // phpcs:ignore
                $status = sanitize_key( wp_unslash( $_GET['lead_status'] ) ); // phpcs:ignore
                if ( 'new' === $status ) {
                        $meta[] = array(
                                'relation' => 'OR',
                                array( 'key' => '_sanirma_lead_status', 'value' => 'new' ),
                                array( 'key' => '_sanirma_lead_status', 'compare' => 'NOT EXISTS' ),
                        );
                } else {
                        $meta[] = array( 'key' => '_sanirma_lead_status', 'value' => $status );
                }
        }

        if ( ! empty( $_GET['lead_kind'] ) ) { // phpcs:ignore
                $kind  = sanitize_key( wp_unslash( $_GET['lead_kind'] ) ); // phpcs:ignore
                $kinds = sanirma_lead_kinds();
                $label = isset( $kinds[ $kind ] ) ? $kinds[ $kind ] : '';
                $sub   = array(
                        'relation' => 'OR',
                        array( 'key' => '_sanirma_lead_kind', 'value' => $kind ),
                );
                if ( $label ) {
                        /* legacy leads stored the human label only */
                        $sub[] = array( 'key' => '_sanirma_lead_type', 'value' => $label );
                }
                if ( 'contact' === $kind ) {
                        $sub[] = array( 'key' => '_sanirma_lead_kind', 'compare' => 'NOT EXISTS' );
                }
                $meta[] = $sub;
        }

        if ( count( $meta ) < 2 ) {
                return;
        }
        $query->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
add_action( 'pre_get_posts', 'sanirma_lead_filter_query' );

/**
 * Unread counter bubble on the menu.
 *
 * @return void
 */
function sanirma_lead_menu_bubble() {
        global $menu, $submenu;

        $new = get_posts(
                array(
                        'post_type'      => 'sanirma_lead',
                        'posts_per_page' => 50,
                        'fields'         => 'ids',
                        'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
                                'relation' => 'OR',
                                array( 'key' => '_sanirma_lead_status', 'value' => 'new' ),
                                array( 'key' => '_sanirma_lead_status', 'compare' => 'NOT EXISTS' ),
                        ),
                )
        );
        $count = count( $new );
        if ( ! $count ) {
                return;
        }

        $bubble = ' <span class="update-plugins count-' . $count . '"><span class="plugin-count">' . number_format_i18n( $count ) . '</span></span>';

        foreach ( $menu as $key => $item ) {
                if ( isset( $item[2] ) && 'edit.php?post_type=sanirma_lead' === $item[2] ) {
                        $menu[ $key ][0] .= $bubble; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
                }
        }
        if ( isset( $submenu['sanirma'] ) ) {
                foreach ( $submenu['sanirma'] as $key => $item ) {
                        if ( isset( $item[2] ) && 'edit.php?post_type=sanirma_lead' === $item[2] ) {
                                $submenu['sanirma'][ $key ][0] .= $bubble; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
                        }
                }
        }
}
add_action( 'admin_menu', 'sanirma_lead_menu_bubble', 999 );

/**
 * Dashboard widget with the latest requests.
 *
 * @return void
 */
function sanirma_lead_dashboard_widget() {
        wp_add_dashboard_widget( 'sanirma_leads_widget', 'درخواست‌های مشاوره سانیرما', 'sanirma_lead_widget_render' );
}
add_action( 'wp_dashboard_setup', 'sanirma_lead_dashboard_widget' );

/**
 * Widget body.
 *
 * @return void
 */
function sanirma_lead_widget_render() {
        $leads = get_posts( array( 'post_type' => 'sanirma_lead', 'posts_per_page' => 5 ) );
        if ( ! $leads ) {
                echo '<p>هنوز درخواستی ثبت نشده است.</p>';
                return;
        }
        echo '<ul style="margin:0">';
        foreach ( $leads as $lead ) {
                printf(
                        '<li style="padding:8px 0;border-bottom:1px solid #f0f0f0"><a href="%1$s"><strong>%2$s</strong></a><br><span style="color:#6b7280;font-size:12px">%3$s — %4$s</span></li>',
                        esc_url( get_edit_post_link( $lead->ID ) ),
                        esc_html( $lead->post_title ),
                        esc_html( sanirma_meta( 'lead_subject', $lead->ID ) ),
                        esc_html( get_the_date( 'Y/m/d H:i', $lead ) )
                );
        }
        echo '</ul>';
        printf(
                '<p style="margin-top:12px"><a class="button" href="%s">مشاهده همه درخواست‌ها</a></p>',
                esc_url( admin_url( 'edit.php?post_type=sanirma_lead' ) )
        );
}

/**
 * Make the received-at column sortable.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function sanirma_lead_sortable( $columns ) {
        $columns['sanirma_lead_date'] = 'date';
        return $columns;
}
add_filter( 'manage_edit-sanirma_lead_sortable_columns', 'sanirma_lead_sortable' );

/**
 * Hide the "Mine / Published" views that make no sense for an inbox.
 *
 * @param array $views Views.
 * @return array
 */
function sanirma_lead_views( $views ) {
        unset( $views['mine'], $views['publish'] );
        return $views;
}
add_filter( 'views_edit-sanirma_lead', 'sanirma_lead_views' );

/**
 * Structured rows of a lead (shared by the metabox and the quick view).
 *
 * @param int $post_id Lead ID.
 * @return array
 */
function sanirma_lead_rows( $post_id ) {
        $stored = get_post_meta( $post_id, '_sanirma_lead_data', true );
        $rows   = $stored ? (array) json_decode( $stored, true ) : array();

        if ( ! $rows ) {
                $post   = get_post( $post_id );
                $lines  = preg_split( '/\r\n|\r|\n/', (string) ( $post ? $post->post_content : '' ) );
                $in_msg = false;
                foreach ( $lines as $line ) {
                        $line = trim( $line );
                        if ( '' === $line ) {
                                continue;
                        }
                        if ( in_array( $line, array( 'پیام:', 'توضیحات:', 'اقلام:' ), true ) ) {
                                $in_msg = true;
                                continue;
                        }
                        if ( $in_msg ) {
                                continue;
                        }
                        $parts = array_map( 'trim', explode( ':', $line, 2 ) );
                        if ( 2 === count( $parts ) && '' !== $parts[1] ) {
                                $rows[ $parts[0] ] = $parts[1];
                        }
                }
        }

        return array_filter(
                $rows,
                function ( $value ) {
                        return '' !== trim( (string) $value );
                }
        );
}

/**
 * A "quick view" row action next to every request.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function sanirma_lead_row_actions( $actions, $post ) {
        if ( 'sanirma_lead' !== $post->post_type ) {
                return $actions;
        }
        unset( $actions['inline hide-if-no-js'], $actions['view'] );
        $quick = array(
                'sanirma_quick' => sprintf(
                        '<a href="#" class="snr-lead-quick" data-lead="%1$d">نمایش سریع</a>',
                        (int) $post->ID
                ),
        );
        return array_merge( $quick, $actions );
}
add_filter( 'post_row_actions', 'sanirma_lead_row_actions', 10, 2 );

/**
 * AJAX: HTML of the quick view popup.
 *
 * @return void
 */
function sanirma_lead_quick_view() {
        check_ajax_referer( 'sanirma_lead_quick', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
                wp_send_json_error( array( 'message' => 'دسترسی ندارید.' ) );
        }

        $id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        $post = $id ? get_post( $id ) : null;
        if ( ! $post || 'sanirma_lead' !== $post->post_type ) {
                wp_send_json_error( array( 'message' => 'درخواست پیدا نشد.' ) );
        }

        $rows    = sanirma_lead_rows( $id );
        $message = (string) get_post_meta( $id, '_sanirma_lead_message', true );
        $phone   = sanirma_meta( 'lead_phone', $id );
        $email   = sanirma_meta( 'lead_email', $id );
        $source  = sanirma_meta( 'lead_source', $id );
        $note    = (string) get_post_meta( $id, '_sanirma_lead_note', true );
        $digits  = preg_replace( '/\D+/', '', sanirma_to_latin_digits( $phone ) );

        ob_start();
        ?>
        <div class="snr-modal__head">
                <div>
                        <h2><?php echo esc_html( get_the_title( $post ) ); ?></h2>
                        <p>
                                <span class="snr-lead__chip"><?php echo esc_html( sanirma_lead_kind_label( $id ) ); ?></span>
                                <?php echo esc_html( sanirma_num( get_the_date( 'Y/m/d', $post ) . ' — ' . get_the_date( 'H:i', $post ) ) ); ?>
                        </p>
                </div>
                <button type="button" class="snr-modal__close" aria-label="بستن">&times;</button>
        </div>

        <div class="snr-modal__body">
                <?php echo wp_kses_post( sanirma_lead_order_table( $id ) ); ?>
                <table class="snr-lead__table">
                        <?php foreach ( $rows as $label => $value ) : ?>
                                <tr><th><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( $value ); ?></td></tr>
                        <?php endforeach; ?>
                        <?php if ( $source ) : ?>
                                <tr><th>صفحه ارسال</th><td><a href="<?php echo esc_url( $source ); ?>" target="_blank" rel="noreferrer" dir="ltr"><?php echo esc_html( $source ); ?></a></td></tr>
                        <?php endif; ?>
                </table>

                <?php if ( trim( $message ) ) : ?>
                        <div class="snr-lead__msg">
                                <h3>متن پیام</h3>
                                <p><?php echo nl2br( esc_html( $message ) ); ?></p>
                        </div>
                <?php endif; ?>

                <?php if ( trim( $note ) ) : ?>
                        <div class="snr-lead__msg snr-lead__msg--note">
                                <h3>یادداشت داخلی</h3>
                                <p><?php echo nl2br( esc_html( $note ) ); ?></p>
                        </div>
                <?php endif; ?>
        </div>

        <div class="snr-modal__foot">
                <label class="snr-modal__status">
                        <span>وضعیت:</span>
                        <select class="snr-lead-quick-status" data-lead="<?php echo (int) $id; ?>">
                                <?php foreach ( sanirma_lead_statuses() as $key => $status ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( sanirma_lead_status( $id ), $key ); ?>><?php echo esc_html( $status['label'] ); ?></option>
                                <?php endforeach; ?>
                        </select>
                        <span class="snr-lead-quick-saved" aria-live="polite"></span>
                </label>
                <span class="snr-modal__actions">
                        <?php if ( $digits ) : ?>
                                <a class="snr-btn snr-btn--ghost" href="tel:<?php echo esc_attr( $digits ); ?>"><span class="dashicons dashicons-phone"></span> تماس</a>
                                <a class="snr-btn snr-btn--ghost" href="https://wa.me/<?php echo esc_attr( preg_replace( '/^0/', '98', $digits ) ); ?>" target="_blank" rel="noreferrer"><span class="dashicons dashicons-format-chat"></span> واتساپ</a>
                        <?php endif; ?>
                        <?php if ( $email ) : ?>
                                <a class="snr-btn snr-btn--ghost" href="mailto:<?php echo esc_attr( $email ); ?>"><span class="dashicons dashicons-email"></span> ایمیل</a>
                        <?php endif; ?>
                        <a class="snr-btn" href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><span class="dashicons dashicons-edit"></span> ویرایش کامل درخواست</a>
                </span>
        </div>
        <?php
        wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_sanirma_lead_quick', 'sanirma_lead_quick_view' );

/**
 * AJAX: change the status straight from the quick view.
 *
 * @return void
 */
function sanirma_lead_quick_status() {
        check_ajax_referer( 'sanirma_lead_quick', 'nonce' );
        $id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
        if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
                wp_send_json_error( array( 'message' => 'دسترسی ندارید.' ) );
        }
        $status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'new';
        $statuses = sanirma_lead_statuses();
        if ( ! isset( $statuses[ $status ] ) ) {
                wp_send_json_error( array( 'message' => 'وضعیت نامعتبر است.' ) );
        }
        update_post_meta( $id, '_sanirma_lead_status', $status );
        wp_send_json_success(
                array(
                        'label' => $statuses[ $status ]['label'],
                        'color' => $statuses[ $status ]['color'],
                )
        );
}
add_action( 'wp_ajax_sanirma_lead_status', 'sanirma_lead_quick_status' );

/**
 * Modal shell + nonce on the inbox screen.
 *
 * @return void
 */
function sanirma_lead_modal_shell() {
        $screen = get_current_screen();
        if ( ! $screen || 'edit-sanirma_lead' !== $screen->id ) {
                return;
        }
        printf(
                '<div class="snr-modal" id="snr-lead-modal" hidden data-nonce="%s"><div class="snr-modal__backdrop"></div><div class="snr-modal__box" role="dialog" aria-modal="true" aria-label="نمایش سریع درخواست"><div class="snr-modal__content"></div></div></div>',
                esc_attr( wp_create_nonce( 'sanirma_lead_quick' ) )
        );
}
add_action( 'admin_footer', 'sanirma_lead_modal_shell' );
