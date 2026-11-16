<?php
/**
 * 4-step checkout AJAX endpoints — Phase C (v6.0.0).
 *
 * Endpoints (all via admin-ajax.php, nonce-protected with the theme's
 * `sanirma_form` nonce, available to guests and logged-in users alike):
 *
 *   sanirma_wc_cart_get          — full cart payload (items + totals + count)
 *   sanirma_wc_cart_update       — change a line's quantity  (key, qty)
 *   sanirma_wc_cart_remove       — remove a line              (key)
 *   sanirma_wc_cart_clear        — empty the cart
 *   sanirma_wc_checkout_save_step— validate + persist step-2 fields to the
 *                                  WC session (works for guests)
 *   sanirma_wc_checkout_place_order — create the WC order from the cart +
 *                                  run the selected payment gateway.
 *
 * The final endpoint mirrors the plan §4 risk-table contract:
 *  - inline gateways (COD, bank transfer) → JSON receipt rendered in-page
 *    (step 4 of the UI), no redirect.
 *  - hosted gateways (ZarinPal, Stripe …) → JSON { redirect } and the JS
 *    performs the full-page redirect to the gateway.
 *
 * @package Sanirma
 * @since   6.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Guard: bail (JSON error) unless WC + cart are usable in this request.
 *
 * @return void
 */
function sanirma_wc_ajax_require_cart() {
        if ( ! check_ajax_referer( 'sanirma_form', 'nonce', false ) ) {
                sanirma_send_json_error( array( 'message' => 'نشست شما منقضی شده است؛ صفحه را تازه‌سازی کنید.' ) );
        }
        if ( ! sanirma_wc_active() || ! function_exists( 'WC' ) || ! WC()->cart ) {
                sanirma_send_json_error( array( 'message' => 'فروشگاه در دسترس نیست.' ) );
        }
}

/**
 * AJAX: full cart payload.
 *
 * @return void
 */
function sanirma_wc_ajax_cart_get() {
	sanirma_ajax_capture_output();
        sanirma_wc_ajax_require_cart();
        $payload = sanirma_wc_cart_payload();
        sanirma_send_json_success( $payload );
}
add_action( 'wp_ajax_sanirma_wc_cart_get', 'sanirma_wc_ajax_cart_get' );
add_action( 'wp_ajax_nopriv_sanirma_wc_cart_get', 'sanirma_wc_ajax_cart_get' );

/**
 * AJAX: update a line quantity.
 *
 * @return void
 */
function sanirma_wc_ajax_cart_update() {
	sanirma_ajax_capture_output();
        sanirma_wc_ajax_require_cart();

        $key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $qty = isset( $_POST['qty'] ) ? (int) $_POST['qty'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if ( '' === $key ) {
                sanirma_send_json_error( array( 'message' => 'قلم نامعتبر است.' ) );
        }

        // Mirror the classic cart behaviour: qty <= 0 removes the line.
        if ( $qty <= 0 ) {
                WC()->cart->remove_cart_item( $key );
        } elseif ( ! WC()->cart->set_quantity( $key, $qty ) ) {
                sanirma_send_json_error( array( 'message' => 'تعداد قابل به‌روزرسانی نیست.' ) );
        }

        sanirma_send_json_success( sanirma_wc_cart_payload() );
}
add_action( 'wp_ajax_sanirma_wc_cart_update', 'sanirma_wc_ajax_cart_update' );
add_action( 'wp_ajax_nopriv_sanirma_wc_cart_update', 'sanirma_wc_ajax_cart_update' );

/**
 * AJAX: remove a line.
 *
 * @return void
 */
function sanirma_wc_ajax_cart_remove() {
	sanirma_ajax_capture_output();
        sanirma_wc_ajax_require_cart();

        $key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ( '' === $key || ! WC()->cart->remove_cart_item( $key ) ) {
                sanirma_send_json_error( array( 'message' => 'این قلم در سبد نیست.' ) );
        }
        sanirma_send_json_success( sanirma_wc_cart_payload() );
}
add_action( 'wp_ajax_sanirma_wc_cart_remove', 'sanirma_wc_ajax_cart_remove' );
add_action( 'wp_ajax_nopriv_sanirma_wc_cart_remove', 'sanirma_wc_ajax_cart_remove' );

/**
 * AJAX: empty the cart.
 *
 * @return void
 */
function sanirma_wc_ajax_cart_clear() {
	sanirma_ajax_capture_output();
        sanirma_wc_ajax_require_cart();
        WC()->cart->empty_cart();
        sanirma_send_json_success( sanirma_wc_cart_payload() );
}
add_action( 'wp_ajax_sanirma_wc_cart_clear', 'sanirma_wc_ajax_cart_clear' );
add_action( 'wp_ajax_nopriv_sanirma_wc_cart_clear', 'sanirma_wc_ajax_cart_clear' );

/**
 * Collect + sanitize the step-2 (contact details) fields from the request.
 *
 * @return array<string,string>
 */
function sanirma_wc_collect_fields() {
        $fields = array();
        foreach ( sanirma_checkout_fields() as $key => $field ) {
                if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
                        continue; // Only collect keys actually present in the request.
                }
                $raw            = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $fields[ $key ] = 'textarea' === $field['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
        }
        return $fields;
}

/**
 * Server-side validation — mirrors the client-side rules of the old inquiry
 * flow (required fields, phone digit-length, email format).
 *
 * @param array $fields Sanitized field values keyed by field name.
 * @return array<string,string> field => error message (empty = valid).
 */
function sanirma_wc_validate_fields( $fields ) {
        $errors = array();
        foreach ( sanirma_checkout_fields() as $key => $field ) {
                if ( ! empty( $field['required'] ) && '' === trim( (string) $fields[ $key ] ) ) {
                        $errors[ $key ] = 'این فیلد الزامی است.';
                        continue;
                }
                if ( 'tel' === $field['type'] && '' !== $fields[ $key ] ) {
                        $digits = preg_replace( '/\D+/', '', sanirma_to_latin_digits( $fields[ $key ] ) );
                        if ( strlen( $digits ) < 8 || strlen( $digits ) > 15 ) {
                                $errors[ $key ] = 'شماره تماس معتبر نیست.';
                        }
                }
                if ( 'email' === $field['type'] && '' !== $fields[ $key ] && ! is_email( $fields[ $key ] ) ) {
                        $errors[ $key ] = 'ایمیل معتبر نیست.';
                }
        }
        return $errors;
}

/**
 * Persist the step-2 fields on the WC session (guest-friendly).
 *
 * @param array $fields Sanitized fields.
 * @return void
 */
function sanirma_wc_save_fields( $fields ) {
        if ( function_exists( 'WC' ) && WC()->session ) {
                WC()->session->set( 'sanirma_checkout_fields', $fields );
        }
}

/**
 * Read the persisted step-2 fields (empty array when none saved).
 *
 * @return array
 */
function sanirma_wc_saved_fields() {
        if ( function_exists( 'WC' ) && WC()->session ) {
                $saved = WC()->session->get( 'sanirma_checkout_fields' );
                if ( is_array( $saved ) ) {
                        return array_map( 'strval', $saved );
                }
        }
        return array();
}

/**
 * AJAX: validate + save step 2.
 *
 * @return void
 */
function sanirma_wc_ajax_save_step() {
	sanirma_ajax_capture_output();
        sanirma_wc_ajax_require_cart();

        $fields = sanirma_wc_collect_fields();
        $errors = sanirma_wc_validate_fields( $fields );
        if ( $errors ) {
                sanirma_send_json_error( array( 'message' => 'لطفاً خطاهای فرم را برطرف کنید.', 'fields' => $errors ) );
        }

        sanirma_wc_save_fields( $fields );
        sanirma_send_json_success( array( 'message' => 'اطلاعات ذخیره شد.' ) );
}
add_action( 'wp_ajax_sanirma_wc_checkout_save_step', 'sanirma_wc_ajax_save_step' );
add_action( 'wp_ajax_nopriv_sanirma_wc_checkout_save_step', 'sanirma_wc_ajax_save_step' );

/**
 * Persian label for a WC order status (used on the step-4 receipt).
 *
 * @param string $status Raw status without the `wc-` prefix.
 * @return string
 */
function sanirma_wc_order_status_label( $status ) {
        $labels = array(
                'pending'    => 'در انتظار پرداخت',
                'processing' => 'در حال پردازش',
                'on-hold'    => 'در انتظار بررسی',
                'completed'  => 'تکمیل شده',
                'cancelled'  => 'لغو شده',
                'refunded'   => 'مسترد شده',
                'failed'     => 'ناموفق',
        );
        return $labels[ $status ] ?? $status;
}

/**
 * AJAX: place the order (create + pay).
 *
 * @return void
 */
function sanirma_wc_ajax_place_order() {
	sanirma_ajax_capture_output();
        sanirma_wc_ajax_require_cart();

        /* honeypot */
        if ( ! empty( $_POST['snr_hp'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
                sanirma_send_json_error( array( 'message' => 'ارسال نامعتبر است.' ) );
        }

        $posted = sanirma_wc_collect_fields();
        $fields = $posted ? $posted : sanirma_wc_saved_fields();
        $errors = sanirma_wc_validate_fields( $fields );
        if ( $errors ) {
                sanirma_send_json_error( array( 'message' => 'لطفاً خطاهای فرم را برطرف کنید.', 'fields' => $errors ) );
        }

        $cart = WC()->cart;
        $cart->calculate_totals();
        if ( $cart->is_empty() ) {
                sanirma_send_json_error( array( 'message' => 'سبد خرید شما خالی است.' ) );
        }
        foreach ( $cart->get_cart() as $item ) {
                $product = $item['data'];
                if ( ! $product || ! $product->is_in_stock() || ! $product->has_enough_stock( $item['quantity'] ) ) {
                        sanirma_send_json_error( array( 'message' => 'برخی اقلام ناموجود شده‌اند؛ سبد را به‌روزرسانی کنید.' ) );
                }
        }

        /* ---- payment method ---------------------------------------------- */
        $available = WC()->payment_gateways()->get_available_payment_gateways();
        if ( empty( $available ) ) {
                sanirma_send_json_error( array( 'message' => 'هیچ درگاه پرداختی فعال نیست؛ با ما تماس بگیرید.' ) );
        }
        $method  = isset( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $gateway = isset( $available[ $method ] ) ? $available[ $method ] : null;
        if ( ! $gateway ) {
                sanirma_send_json_error( array( 'message' => 'روش پرداخت انتخاب‌شده معتبر نیست.' ) );
        }

        /* ---- build the order --------------------------------------------- */
        $name_parts = preg_split( '/\s+/', trim( (string) $fields['name'] ), 2 );
        $billing    = array(
                'first_name' => $name_parts ? $name_parts[0] : '',
                'last_name'  => ( $name_parts && isset( $name_parts[1] ) ) ? $name_parts[1] : '',
                'company'    => isset( $fields['company'] ) ? $fields['company'] : '',
                'email'      => isset( $fields['email'] ) ? $fields['email'] : '',
                'phone'      => isset( $fields['phone'] ) ? $fields['phone'] : '',
                'city'       => isset( $fields['city'] ) ? $fields['city'] : '',
                'postcode'   => isset( $fields['postcode'] ) ? $fields['postcode'] : '',
                'address_1'  => isset( $fields['address'] ) ? $fields['address'] : '',
                'country'    => 'IR',
                'state'      => '',
        );

        try {
                $order = wc_create_order(
                        array(
                                'status'      => 'pending',
                                'customer_id' => get_current_user_id(),
                                'created_via' => 'sanirma_4step',
                        )
                );

                foreach ( $cart->get_cart() as $item ) {
                        $order->add_product( $item['data'], $item['quantity'] );
                }

                $order->set_address( $billing, 'billing' );
                $order->set_address( $billing, 'shipping' );
                if ( ! empty( $fields['message'] ) ) {
                        $order->set_customer_note( $fields['message'] );
                }
                $order->set_payment_method( $gateway );
                $order->update_meta_data( '_sanirma_order_source', 'sanirma-4step' );
                $order->calculate_totals();
                $order->save();
        } catch ( Exception $e ) {
                sanirma_send_json_error( array( 'message' => 'ثبت سفارش ناموفق بود: ' . $e->getMessage() ) );
        }

        /* ---- run the gateway --------------------------------------------- */
        try {
                $result = $gateway->process_payment( $order->get_id() );
        } catch ( Exception $e ) {
                $order->update_status( 'failed', 'Gateway error: ' . $e->getMessage() );
                sanirma_send_json_error( array( 'message' => 'پرداخت ناموفق بود: ' . $e->getMessage() ) );
        }

        if ( ! is_array( $result ) || ( isset( $result['result'] ) && 'success' !== $result['result'] ) ) {
                sanirma_send_json_error( array( 'message' => 'پرداخت ناموفق بود؛ دوباره تلاش کنید.' ) );
        }

        /* Defensive empty — hosted gateways may need the cart during redirect
           handling, so only empty it for inline (internal-redirect) gateways. */
        $redirect = isset( $result['redirect'] ) ? (string) $result['redirect'] : '';
        $external = false;
        if ( '' !== $redirect ) {
                $redirect_host = wp_parse_url( $redirect, PHP_URL_HOST );
                $site_host     = wp_parse_url( home_url(), PHP_URL_HOST );
                $external      = $redirect_host && $site_host && strtolower( $redirect_host ) !== strtolower( $site_host );
        }
        if ( ! $external && WC()->cart && ! WC()->cart->is_empty() ) {
                WC()->cart->empty_cart();
        }

        /* Phase D hooks here (lead sync + sales email). */
        do_action( 'sanirma_wc_order_placed', $order->get_id() );

        /* Fresh copy — process_payment may have changed the status (COD → processing). */
        $order = wc_get_order( $order->get_id() );

        $prefix = trim( (string) sanirma_opt( 'wc_order_prefix', '' ) );
        $receipt = array(
                'order_id'      => $order->get_id(),
                'order_number'  => $prefix . $order->get_order_number(),
                'total_html'    => $order->get_formatted_order_total(),
                'items'         => (int) $order->get_item_count(),
                'method_title'  => sanirma_wc_gateway_label_by_id( $order->get_payment_method(), $order->get_payment_method_title() ),
                'status'        => $order->get_status(),
                'status_label'  => sanirma_wc_order_status_label( $order->get_status() ),
                'message'       => sanirma_opt( 'cart_success', 'سفارش شما با موفقیت ثبت شد.' ),
                'redirect'      => $external ? $redirect : '',
        );

        sanirma_send_json_success( $receipt );
}
add_action( 'wp_ajax_sanirma_wc_checkout_place_order', 'sanirma_wc_ajax_place_order' );
add_action( 'wp_ajax_nopriv_sanirma_wc_checkout_place_order', 'sanirma_wc_ajax_place_order' );
