<?php
/**
 * WooCommerce integration layer — soft dependency.
 *
 * This file is the canonical entry point for everything WooCommerce-related
 * inside the Sanirma theme. It is loaded unconditionally by functions.php,
 * but every WC feature is gated behind `sanirma_wc_active()`.
 *
 * Soft dependency rules (Q3, R2):
 *  - Theme activates even without WC installed.
 *  - Admin notice (custom Persian text — R2) appears on every /wp-admin/ page
 *    when WC is inactive. The notice is dismissible, but the dismissal flag
 *    is cleared automatically the moment WC is activated, so the notice
 *    reappears if WC is later deactivated.
 *  - All product-related features (shop archives, single product templates,
 *    cart, checkout, lead sync) are no-ops until WC is active.
 *
 * @package Sanirma
 * @since   6.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is WooCommerce active right now?
 *
 * Uses the WC convention: the `woocommerce` class is loaded iff the plugin
 * is active. Falls back to `is_plugin_active()` for very early hooks.
 *
 * @return bool
 */
function sanirma_wc_active() {
        static $cached = null;
        if ( null !== $cached ) {
                return $cached;
        }
        if ( class_exists( 'WooCommerce' ) ) {
                $cached = true;
                return $cached;
        }
        // Fallback: check the active_plugins option directly.
        if ( ! function_exists( 'is_plugin_active' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $cached = is_plugin_active( 'woocommerce/woocommerce.php' );
        return $cached;
}

/**
 * Is the WooCommerce plugin file present on disk (installed but maybe inactive)?
 *
 * @return bool
 */
function sanirma_wc_installed() {
        return file_exists( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' );
}

/**
 * Get the URL to activate the WooCommerce plugin, or the install search URL
 * if the plugin is not yet present on disk.
 *
 * @return string
 */
function sanirma_wc_activate_url() {
        if ( sanirma_wc_installed() ) {
                // wp_nonce_url + admin_url for the activate action.
                $activate_url = wp_nonce_url(
                        admin_url( 'plugins.php?action=activate&amp;plugin=woocommerce/woocommerce.php' ),
                        'activate-plugin_woocommerce/woocommerce.php'
                );
                return $activate_url;
        }
        return admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
}

// ---------------------------------------------------------------------------
// Admin notice (R2 wording — custom Persian text).
// ---------------------------------------------------------------------------

/**
 * Clear the dismissal flag whenever WC state changes, so the notice
 * reappears if WC is later deactivated.
 *
 * Hooked on `activate_woocommerce/woocommerce.php` and
 * `deactivate_woocommerce/woocommerce.php`.
 *
 * @return void
 */
function sanirma_wc_clear_dismiss_flag() {
        delete_option( 'sanirma_wc_notice_dismissed' );
}

/**
 * Render the WC-required admin notice (only if WC is inactive and not
 * dismissed).
 *
 * Hooked on `admin_notices`.
 *
 * @return void
 */
function sanirma_wc_render_admin_notice() {
        // If WC is active, never show the notice.
        if ( sanirma_wc_active() ) {
                return;
        }

        // If the admin has dismissed it AND WC state hasn't changed since, skip.
        if ( get_option( 'sanirma_wc_notice_dismissed' ) ) {
                return;
        }

        // Don't show on the plugins page itself when we're about to activate —
        // the URL would feel noisy. We still want it everywhere else.
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && 'plugins' === $screen->id && isset( $_GET['action'] ) && 'activate' === $_GET['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                return;
        }

        $activate_url = sanirma_wc_activate_url();
        $dismiss_url  = wp_nonce_url(
                admin_url( 'admin-post.php?action=sanirma_wc_dismiss_notice' ),
                'sanirma_wc_dismiss_notice',
                'sanirma_wc_dismiss_nonce'
        );

        $cta_label = sanirma_wc_installed() ? 'فعال‌سازی ووکامرس' : 'نصب ووکامرس';
        ?>
        <div class="notice notice-warning sanirma-wc-notice" style="border-right-color: #f2a31b; background: #1a261f; color: #f4efe4; border-radius: 8px; padding: 16px 20px;">
                <p style="display:flex; align-items:center; gap:10px; font-size:15px; font-weight:700; margin:0 0 8px 0;">
                        <span style="font-size:20px;">⚡</span>
                        سامانه فروش محصولات سانیرما فعال نیست
                </p>
                <p style="margin:0 0 12px 0; line-height:1.9; color:#9fb1a4;">
                        برای فعال‌سازی فروشگاه، افزونه ووکامرس را فعال کنید. پس از فعال‌سازی، این پیام به‌طور خودکار مخفی می‌شود.
                        پشتیبانی درگاه‌های پرداخت: زرین‌پال و بانک ملت (هر درگاهی که ووکامرس بپذیرد قابل استفاده است).
                </p>
                <p style="margin:0; display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="<?php echo esc_url( $activate_url ); ?>" class="button button-primary" style="background:#f2a31b; border-color:#f2a31b; color:#0b110e; font-weight:700; text-decoration:none; padding:6px 16px; border-radius:6px;">
                                <?php echo esc_html( $cta_label ); ?>
                        </a>
                        <a href="<?php echo esc_url( $dismiss_url ); ?>" class="button" style="background:transparent; color:#9fb1a4; border-color:rgba(244,239,228,0.2); text-decoration:none; padding:6px 16px; border-radius:6px;">
                                مخفی کردن این پیام
                        </a>
                </p>
        </div>
        <?php
}

/**
 * Handle the dismissal POST. Validates nonce, sets the option, redirects back.
 *
 * Hooked on `admin_post_sanirma_wc_dismiss_notice`.
 *
 * @return void
 */
function sanirma_wc_handle_dismiss() {
        if ( ! isset( $_GET['sanirma_wc_dismiss_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['sanirma_wc_dismiss_nonce'] ) ), 'sanirma_wc_dismiss_notice' ) ) {
                wp_die( esc_html__( 'لینک نامعتبر است.', 'sanirma' ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'دسترسی غیرمجاز.', 'sanirma' ) );
        }
        update_option( 'sanirma_wc_notice_dismissed', 1 );
        $redirect = wp_get_referer() ? wp_get_referer() : admin_url();
        wp_safe_redirect( $redirect );
        exit;
}

/**
 * Phase A — register all admin notice hooks.
 *
 * @return void
 */
function sanirma_wc_register_admin_notice() {
        if ( is_admin() ) {
                add_action( 'admin_notices', 'sanirma_wc_render_admin_notice' );
                add_action( 'admin_post_sanirma_wc_dismiss_notice', 'sanirma_wc_handle_dismiss' );
        }
        // Activation / deactivation hooks (registered even if not admin — WP
        // fires them on the plugin page).
        register_activation_hook( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php', 'sanirma_wc_clear_dismiss_flag' );
        register_deactivation_hook( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php', 'sanirma_wc_clear_dismiss_flag' );
}
add_action( 'after_setup_theme', 'sanirma_wc_register_admin_notice', 5 );

// ---------------------------------------------------------------------------
// Soft dependency helper — gates product features.
// ---------------------------------------------------------------------------

/**
 * Filter nav menu objects to hide WC-required items when WC is inactive.
 *
 * Menu items can be marked with the CSS class `sf-wc-required` (set in the
 * nav walker or in Appearance → Menus → CSS classes). When WC is inactive,
 * those items are removed from the rendered menu.
 *
 * @param array $items Menu items.
 * @return array Filtered menu items.
 */
function sanirma_wc_filter_nav_menu( $items ) {
        if ( sanirma_wc_active() ) {
                return $items;
        }
        $out = array();
        foreach ( $items as $item ) {
                $classes = isset( $item->classes ) ? (array) $item->classes : array();
                if ( in_array( 'sf-wc-required', $classes, true ) ) {
                        continue;
                }
                $out[] = $item;
        }
        return $out;
}
add_filter( 'wp_nav_menu_objects', 'sanirma_wc_filter_nav_menu', 20 );

// ---------------------------------------------------------------------------
// Phase D — Lead sync + sales emails (one-way WC → Sanirma, R5).
// ---------------------------------------------------------------------------

/**
 * Map WC order status → Sanirma lead status.
 *
 * Lead statuses are the inbox ones: new / progress / done / archived.
 *
 * @param string $wc_status WC order status (e.g. 'processing', 'completed').
 * @return string Sanirma lead status. Defaults to 'new'.
 */
function sanirma_wc_lead_status_for_order( $wc_status ) {
        $map = array(
                'pending'    => 'new',
                'processing' => 'progress',
                'on-hold'    => 'progress',
                'completed'  => 'done',
                'cancelled'  => 'archived',
                'refunded'   => 'archived',
                'failed'     => 'archived',
        );
        return $map[ $wc_status ] ?? 'new';
}

/**
 * Is the WC → lead pipeline enabled? (panel toggle `wc_lead_sync`, R5).
 *
 * @return bool
 */
function sanirma_wc_lead_sync_enabled() {
        return sanirma_wc_active() && sanirma_is_on( 'wc_lead_sync' );
}

/**
 * Is the separate sales notice email enabled? (panel toggle `wc_sales_email`).
 *
 * @return bool
 */
function sanirma_wc_sales_email_enabled() {
        return sanirma_wc_active() && sanirma_is_on( 'wc_sales_email' );
}

/**
 * Find the lead post linked to a WC order (one-way link, stored on the lead).
 *
 * Uses a direct $wpdb query instead of a WP_Query meta_value_num lookup —
 * the SQLite drop-in translates the numeric CAST comparison unreliably and
 * could return an unrelated lead, collapsing all orders onto one lead.
 *
 * @param int $order_id WC order ID.
 * @return int Lead post ID or 0.
 */
function sanirma_wc_find_lead_for_order( $order_id ) {
        global $wpdb;
        $found = $wpdb->get_col(
                $wpdb->prepare(
                        "SELECT p.ID FROM {$wpdb->posts} p
                                                INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
                                                WHERE p.post_type = 'sanirma_lead'
                                                  AND p.post_status <> 'trash'
                                                  AND pm.meta_key = '_sanirma_lead_order_id'
                                                  AND pm.meta_value = %s
                                                ORDER BY p.ID ASC
                                                LIMIT 1",
                        (string) (int) $order_id
                )
        );
        return $found ? (int) $found[0] : 0;
}

/**
 * Build the `_sanirma_order_items` payload for a lead from a WC order
 * (same shape the legacy inquiry flow stored, so the admin order table
 * renders order leads out of the box).
 *
 * @param WC_Order $order Order.
 * @return array[] { id, title, qty, brand }
 */
function sanirma_wc_order_lead_items( $order ) {
        $items = array();
        foreach ( $order->get_items() as $item ) {
                $pid  = $item->get_product_id();
                $qty  = $item->get_quantity();
                $name = $item->get_name();
                $brand = '';
                if ( $pid ) {
                        $brand = (string) get_post_meta( $pid, '_sanirma_brand', true );
                }
                $items[] = array(
                        'id'    => (int) $pid,
                        'title' => $name,
                        'qty'   => (int) $qty,
                        'brand' => $brand,
                );
        }
        return $items;
}

/**
 * Display order number for an order (panel prefix + order number).
 *
 * @param WC_Order $order Order.
 * @return string
 */
function sanirma_wc_order_number( $order ) {
        if ( ! is_object( $order ) || ! method_exists( $order, 'get_order_number' ) ) {
                return '';
        }
        $prefix = trim( (string) sanirma_opt( 'wc_order_prefix', '' ) );
        return $prefix . $order->get_order_number();
}

/**
 * Admin deep-link to a WC order (HPOS-aware: wc-orders admin page).
 *
 * @param int $order_id Order ID.
 * @return string
 */
function sanirma_wc_order_admin_url( $order_id ) {
        return admin_url( 'admin.php?page=wc-orders&action=edit&id=' . (int) $order_id );
}

/**
 * Create or update the Sanirma lead linked to a WC order (idempotent).
 *
 * Runs on `sanirma_wc_order_placed` (inline gateways) and on
 * `woocommerce_thankyou` (hosted gateways), so whichever path fires first
 * creates the lead and the other one just refreshes it.
 *
 * @param int $order_id WC order ID.
 * @return int Lead post ID (0 on failure).
 */
function sanirma_wc_sync_lead_for_order( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order || 'shop_order' !== $order->get_type() ) {
                return 0;
        }

        $name    = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $phone   = (string) $order->get_billing_phone();
        $email   = (string) $order->get_billing_email();
        $city    = (string) $order->get_billing_city();
        $address = (string) $order->get_billing_address_1();
        $status  = sanirma_wc_lead_status_for_order( $order->get_status() );
        $number  = sanirma_wc_order_number( $order );
        $method  = sanirma_wc_gateway_label_by_id( $order->get_payment_method(), $order->get_payment_method_title() );
        $items   = sanirma_wc_order_lead_items( $order );
        $total   = wp_strip_all_tags( html_entity_decode( $order->get_formatted_order_total(), ENT_QUOTES, 'UTF-8' ) );

        /* Structured payload for the admin card view. */
        $data = array(
                'نام'          => $name,
                'تلفن'         => $phone,
                'ایمیل'        => $email,
                'شهر / محل پروژه' => $city,
                'آدرس'         => $address,
                'روش پرداخت'   => $method,
                'مبلغ کل'      => $total,
                'شماره سفارش'  => $number,
        );
        $data = array_filter(
                $data,
                function ( $v ) {
                        return '' !== trim( (string) $v );
                }
        );

        $customer_note = trim( (string) $order->get_customer_note() );

        $body = sprintf(
                "نوع درخواست: سفارش فروشگاه\nنام: %s\nتلفن: %s\nایمیل: %s\nموضوع: سفارش %s\nشهر: %s\nصفحه: %s\nاقلام:\n%s\nپیام:\n%s",
                $name,
                $phone,
                $email,
                $number,
                $city,
                (string) $order->get_created_via(),
                implode(
                        "\n",
                        array_map(
                                function ( $it ) {
                                        return sprintf( '- %s × %s', $it['title'], sanirma_num( $it['qty'] ) );
                                },
                                $items
                        )
                ),
                $customer_note
        );

        $lead_id = sanirma_wc_find_lead_for_order( $order_id );
        if ( $lead_id ) {
                wp_update_post(
                        array(
                                'ID'           => $lead_id,
                                'post_content' => $body,
                        )
                );
        } else {
                $lead_id = wp_insert_post(
                        array(
                                'post_type'    => 'sanirma_lead',
                                'post_title'   => trim( $name . ' — ' . $phone ),
                                'post_content' => $body,
                                'post_status'  => 'publish',
                        )
                );
                if ( ! $lead_id || is_wp_error( $lead_id ) ) {
                        return 0;
                }
        }

        update_post_meta( $lead_id, '_sanirma_lead_phone', $phone );
        update_post_meta( $lead_id, '_sanirma_lead_email', $email );
        update_post_meta( $lead_id, '_sanirma_lead_city', $city );
        update_post_meta( $lead_id, '_sanirma_lead_source', 'checkout' );
        update_post_meta( $lead_id, '_sanirma_lead_status', $status );
        update_post_meta( $lead_id, '_sanirma_lead_data', wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) );
        update_post_meta( $lead_id, '_sanirma_lead_message', $customer_note );
        update_post_meta( $lead_id, '_sanirma_lead_type', 'سفارش فروشگاه' );
        update_post_meta( $lead_id, '_sanirma_lead_kind', 'order' );
        update_post_meta( $lead_id, '_sanirma_lead_order_id', (int) $order_id );
        update_post_meta( $lead_id, '_sanirma_order_number', $number );
        update_post_meta( $lead_id, '_sanirma_order_qty', (int) $order->get_item_count() );
        update_post_meta( $lead_id, '_sanirma_order_total', $total );
        update_post_meta( $lead_id, '_sanirma_order_method', $method );
        update_post_meta( $lead_id, '_sanirma_order_items', wp_json_encode( $items, JSON_UNESCAPED_UNICODE ) );

        return (int) $lead_id;
}

/**
 * One-way status sync: WC order status change → lead status (R5).
 *
 * @param int      $order_id Order ID.
 * @param string   $from     Old status.
 * @param string   $to       New status.
 * @param WC_Order $order    Order object.
 * @return void
 */
function sanirma_wc_on_order_status_changed( $order_id, $from, $to, $order ) {
        if ( ! sanirma_wc_lead_sync_enabled() ) {
                return;
        }
        $lead_id = sanirma_wc_find_lead_for_order( $order_id );
        if ( ! $lead_id ) {
                return;
        }
        update_post_meta( $lead_id, '_sanirma_lead_status', sanirma_wc_lead_status_for_order( $to ) );
}
add_action( 'woocommerce_order_status_changed', 'sanirma_wc_on_order_status_changed', 10, 4 );

/**
 * Order placed (inline gateway receipt or hosted-gateway thankyou):
 * sync the linked lead + send the sales notice email.
 *
 * Both hooks are idempotent — the lead is looked up (never duplicated) and
 * the email is guarded by an order meta flag (sent exactly once).
 *
 * @param int $order_id WC order ID.
 * @return void
 */
function sanirma_wc_on_order_placed( $order_id ) {
        if ( ! sanirma_wc_active() ) {
                return;
        }
        if ( sanirma_wc_lead_sync_enabled() ) {
                sanirma_wc_sync_lead_for_order( $order_id );
        }
        if ( sanirma_wc_sales_email_enabled() ) {
                sanirma_wc_send_sales_notice( $order_id );
        }
}
add_action( 'sanirma_wc_order_placed', 'sanirma_wc_on_order_placed' );
add_action( 'woocommerce_thankyou', 'sanirma_wc_on_order_placed' );

/**
 * Send the Persian sales notice email to the sales team.
 *
 * Renders the woocommerce/emails/sanirma-sales-notice.php template with the
 * order passed in; guarded by `_sanirma_sales_notice_sent` order meta so the
 * thankyou page can be reloaded freely.
 *
 * @param int $order_id WC order ID.
 * @return bool True when the mail was accepted (or already sent earlier).
 */
function sanirma_wc_send_sales_notice( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order || 'shop_order' !== $order->get_type() ) {
                return false;
        }
        if ( $order->get_meta( '_sanirma_sales_notice_sent' ) ) {
                return true;
        }

        $to = trim( (string) sanirma_opt( 'wc_sales_email_recipient', '' ) );
        if ( ! $to || ! is_email( $to ) ) {
                $to = (string) get_option( 'admin_email' );
        }

        $name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $number = sanirma_wc_order_number( $order );

        ob_start();
        $items = sanirma_wc_order_lead_items( $order );
        include get_theme_file_path( 'woocommerce/emails/sanirma-sales-notice.php' );
        $body = ob_get_clean();

        $subject = sprintf(
                'فروش جدید — سفارش %s — %s',
                $number ? $number : '#' . $order->get_id(),
                $name
        );

        $ok = wp_mail(
                $to,
                $subject,
                $body,
                array( 'Content-Type: text/html; charset=UTF-8' )
        );

        $order->update_meta_data( '_sanirma_sales_notice_sent', time() );
        $order->save();
        return (bool) $ok;
}

// ---------------------------------------------------------------------------
// Persian string overrides (R6) — full list shipped in Phase D.
// ---------------------------------------------------------------------------

/**
 * Filter WC strings to use Sanirma's preferred Persian tone.
 *
 * Matches the *untranslated* English source text, so it works whether or not
 * the fa_IR WC translation pack is installed (the sandbox runs WC in English;
 * production sites may have the Persian pack — either way our wording wins).
 * Respects the panel toggle `wc_override_strings`.
 *
 * @param string $translated Translated text.
 * @param string $untranslated Original text.
 * @param string $domain Text domain.
 * @return string Filtered translation.
 */
function sanirma_wc_override_strings( $translated, $untranslated, $domain = '' ) {
        if ( ! sanirma_is_on( 'wc_override_strings' ) ) {
                return $translated;
        }
        static $overrides = null;
        if ( null === $overrides ) {
                /**
                 * Sanirma's canonical Persian wording for the storefront.
                 *
                 * @param array $overrides English source → Sanirma Persian.
                 */
                $overrides = apply_filters(
                    'sanirma_wc_string_overrides',
                    array(
                            'Add to cart'                        => 'افزودن به سبد خرید',
                            'View cart'                          => 'مشاهده سبد خرید',
                            'Cart'                               => 'سبد خرید',
                            'Cart totals'                        => 'جمع سبد خرید',
                            'Update cart'                        => 'به‌روزرسانی سبد خرید',
                            'Empty cart'                         => 'سبد خرید خالی است',
                            'Checkout'                           => 'تسویه‌حساب',
                            'Proceed to checkout'                => 'ادامه فرآیند خرید',
                            'Place order'                        => 'ثبت سفارش',
                            'Your order'                         => 'سفارش شما',
                            'Order details'                      => 'جزئیات سفارش',
                            'Thank you. Your order has been received.' => 'سپاسگزاریم. سفارش شما ثبت شد.',
                            'Product'                            => 'محصول',
                            'Products'                           => 'محصولات',
                            'Price'                              => 'قیمت',
                            'Quantity'                           => 'تعداد',
                            'Total'                              => 'جمع کل',
                            'Subtotal'                           => 'جمع جزء',
                            'Shipping'                           => 'هزینه ارسال',
                            'Coupon code'                        => 'کد تخفیف',
                            'Apply coupon'                       => 'اعمال کد تخفیف',
                            'Sale!'                              => 'تخفیف!',
                            'Related products'                   => 'محصولات مرتبط',
                            'Default sorting'                    => 'مرتب‌سازی پیش‌فرض',
                            'Cash on delivery'                   => 'پرداخت در محل',
                            'Direct bank transfer'               => 'کارت به کارت / انتقال بانکی',
                            'Sorry, this product cannot be purchased.' => 'شرمنده، این محصول در حال حاضر قابل خرید نیست.',
                    )
                );
        }
        if ( '' !== $domain && 'woocommerce' !== $domain ) {
                return $translated;
        }
        return $overrides[ $untranslated ] ?? $translated;
}
// Only run the gettext filter when WC is active — avoids noise otherwise.
if ( sanirma_wc_active() ) {
        add_filter( 'gettext', 'sanirma_wc_override_strings', 10, 3 );
}

/**
 * Log outgoing mail to a file when SANIRMA_MAIL_LOG is defined — the sandbox
 * has no MTA, so this is how the test suite verifies "the email arrived".
 *
 * Production sites never define the constant, so there is zero overhead.
 */
function sanirma_wc_mail_log_capture( $args ) {
        if ( ! defined( 'SANIRMA_MAIL_LOG' ) || ! SANIRMA_MAIL_LOG ) {
                return $args;
        }
        $entry = array(
                'time'    => gmdate( 'c' ),
                'to'      => $args['to'],
                'subject' => $args['subject'],
                'message' => $args['message'],
                'headers' => $args['headers'],
        );
        $path = is_string( SANIRMA_MAIL_LOG ) ? SANIRMA_MAIL_LOG : WP_CONTENT_DIR . '/mail-log.jsonl';
        @file_put_contents( // phpcs:ignore
                $path,
                wp_json_encode( $entry, JSON_UNESCAPED_UNICODE ) . "\n",
                FILE_APPEND | LOCK_EX
        );
        return $args;
}
add_filter( 'wp_mail', 'sanirma_wc_mail_log_capture', 5 );

// ---------------------------------------------------------------------------
// Convenience accessors.
// ---------------------------------------------------------------------------

/**
 * Return the theme's recommended Iranian payment gateways (R1 answer).
 *
 * The theme itself does not bundle gateway plugins; this list is purely for
 * the admin "WooCommerce" tab to display recommendations to the user.
 *
 * @return array{ id: string, name: string, status: string }[]
 */
function sanirma_wc_recommended_gateways() {
        return array(
                array(
                        'id'     => 'zarinpal',
                        'name'   => 'زرین‌پال',
                        'status' => 'current',
                ),
                array(
                        'id'     => 'mellat',
                        'name'   => 'بانک ملت',
                        'status' => 'current',
                ),
        );
}

// ---------------------------------------------------------------------------
// Phase B — WC template customisations.
// ---------------------------------------------------------------------------

/**
 * Strip WC's content-wrapper shortcodes so Sanirma's outer markup is the only
 * outer markup (avoids duplicate <div> nesting and mismatched styling).
 *
 * Unhook the WC open/close wrapper functions and the WC breadcrumb (Sanirma
 * renders its own breadcrumbs on single-product.php).
 *
 * Also unhook the redundant summary pieces (title, price, excerpt) that
 * duplicate the hand-written markup in single-product.php.
 *
 * @return void
 */
function sanirma_wc_unhook_default_wrappers() {
        // Content wrappers — Sanirma provides its own.
        remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
        remove_action( 'woocommerce_after_main_content',  'woocommerce_output_content_wrapper_end', 10 );

        // Breadcrumb — Sanirma renders its own.
        remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

        // Sidebar — not used in Sanirma's layout.
        remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

        // Shop-loop thumbnail — Sanirma renders the product image itself in
        // woocommerce/content-product.php (with its own fallback). Without
        // this removal WC stacks a second placeholder image on top of the
        // card and it overlaps the add-to-cart button.
        if ( function_exists( 'woocommerce_template_loop_product_thumbnail' ) ) {
                remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
        }

        // Shop-loop link wrapper — Sanirma opens its own card anchor in
        // content-product.php. WC's woocommerce_template_loop_product_link_open
        // would emit a NESTED <a class="woocommerce-LoopProduct-link"> inside
        // our anchor, which is invalid HTML5 (anchors cannot nest). Browsers
        // and html.parser try to "fix" the markup by auto-closing the outer
        // anchor the moment they hit the inner one, which in turn mis-nests
        // every following <li> inside the first card's anchor — making the
        // shop grid look like a single card to any HTML5 parser that respects
        // the spec. The link_close partner is removed symmetrically so the
        // emitted card has exactly one <a> for the image wrap and one <a>
        // for the add-to-cart button, both at the same level (no nesting).
        // Bug-hunter Phase G v6.0.0-rc.4.
        if ( function_exists( 'woocommerce_template_loop_product_link_open' ) ) {
                remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
        }
        if ( function_exists( 'woocommerce_template_loop_product_link_close' ) ) {
                remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
        }

        // Single product summary — unhook pieces that duplicate Sanirma's manual
        // markup in single-product.php. Keep add-to-cart + meta + sharing + tabs.
        if ( function_exists( 'woocommerce_template_single_title' ) ) {
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
        }
        if ( function_exists( 'woocommerce_template_single_rating' ) ) {
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
        }
        if ( function_exists( 'woocommerce_template_single_price' ) ) {
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
        }
        if ( function_exists( 'woocommerce_template_single_excerpt' ) ) {
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
        }
}
add_action( 'after_setup_theme', 'sanirma_wc_unhook_default_wrappers', 11 );

/**
 * Enqueue Sanirma's WC stylesheet (assets/css/woocommerce.css) on WC pages.
 *
 * Only loads when WC is active + we're on a WC-related front-end page (shop,
 * product, cart, checkout, account). The CSS is dark-theme-tinted; loading
 * it on non-WC pages would just waste bytes.
 *
 * @return void
 */
function sanirma_wc_enqueue_styles() {
        if ( is_admin() ) {
                return;
        }
        if ( ! sanirma_wc_active() ) {
                return;
        }
        // Always enqueue on front-end — WC may inject fragments (mini-cart, etc.)
        // on any page via shortcodes.
        wp_enqueue_style(
                'sanirma-woocommerce',
                SANIRMA_URI . '/assets/css/woocommerce.css',
                array( 'sanirma-theme' ),
                SANIRMA_VERSION
        );
}
add_action( 'wp_enqueue_scripts', 'sanirma_wc_enqueue_styles', 20 );

/**
 * Enqueue the WC cart module (assets/js/woo-cart.js) — Phase C.
 *
 * Loaded on every front-end page when WC is active: it owns the header/footer
 * cart badges (listening to WC's `added_to_cart` events) and, when the page
 * contains the 4-step markup, drives the whole checkout flow. jQuery is a
 * dependency because WooCommerce's add-to-cart script triggers its events
 * through jQuery(document.body).
 *
 * @return void
 */
function sanirma_wc_enqueue_cart_script() {
        if ( is_admin() || ! sanirma_wc_active() ) {
                return;
        }
        wp_enqueue_script(
                'sanirma-woo-cart',
                SANIRMA_URI . '/assets/js/woo-cart.js',
                array( 'jquery', 'sanirma-theme' ),
                SANIRMA_VERSION,
                true
        );
        wp_localize_script(
                'sanirma-woo-cart',
                'sanirmaWooData',
                array(
                        'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
                        'shopUrl' => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ),
                        'i18n'    => array(
                                'cartAdded'   => sanirma_opt( 'cart_added', 'به سبد خرید اضافه شد ✓' ),
                                'cartRemoved' => sanirma_opt( 'cart_removed_msg', 'از سبد خرید حذف شد' ),
                                'acceptTerms' => 'برای ثبت سفارش، شرایط را تأیید کنید.',
                                'noGateway'   => 'روش پرداخت را انتخاب کنید.',
                                'sending'     => 'در حال ثبت سفارش…',
                                'serverError' => 'خطا در ارتباط با سرور',
                                'phone'       => 'شماره تماس معتبر نیست.',
                                'email'       => 'ایمیل معتبر نیست.',
                                'fillRequired' => 'لطفاً فیلدهای الزامی را کامل کنید.',
                                'qtyMinus'    => 'کاهش تعداد',
                                'qtyPlus'     => 'افزایش تعداد',
                                'qtyLabel'    => 'تعداد',
                                'remove'      => 'حذف',
                                'sku'         => 'کد:',
                                'close'       => 'بستن',
                        ),
                )
        );
}
add_action( 'wp_enqueue_scripts', 'sanirma_wc_enqueue_cart_script', 20 );

/**
 * Add a Sanirma-friendly body class on WC pages so the stylesheet can scope.
 *
 * @param array $classes Existing body classes.
 * @return array
 */
function sanirma_wc_body_class( $classes ) {
        if ( ! sanirma_wc_active() ) {
                return $classes;
        }
        $classes[] = 'sanirma-woo';
        if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
                $classes[] = 'sanirma-woo-page';
        }
        if ( function_exists( 'is_shop' ) && is_shop() ) {
                $classes[] = 'sanirma-woo-shop';
        }
        if ( function_exists( 'is_product' ) && is_product() ) {
                $classes[] = 'sanirma-woo-single';
        }
        if ( function_exists( 'is_cart' ) && is_cart() ) {
                $classes[] = 'sanirma-woo-cart';
        }
        if ( function_exists( 'is_checkout' ) && is_checkout() ) {
                $classes[] = 'sanirma-woo-checkout';
        }
        return $classes;
}
add_filter( 'body_class', 'sanirma_wc_body_class' );

// ---------------------------------------------------------------------------
// Phase E — SEO schema coordination (inc/seo.php owns the JSON-LD graph).
// ---------------------------------------------------------------------------

/**
 * Stop WooCommerce from printing its own duplicate structured data in the
 * footer while the theme SEO engine already emits a full Product JSON-LD
 * graph (price, availability, SKU, brand, breadcrumbs) in <head>.
 *
 * WC's built-in block conflicts with ours (it reports USD from the store
 * default instead of the seo_currency controller). When the theme product
 * schema is turned off — or the whole SEO engine stands down for a plugin —
 * WC's own output simply stays, so there is always exactly one graph.
 *
 * @return void
 */
function sanirma_wc_dedupe_structured_data() {
        if ( ! function_exists( 'wc' ) || ! class_exists( 'WC_Structured_Data' ) ) {
                return;
        }
        if ( ! function_exists( 'sanirma_seo_enabled' ) ) {
                return;
        }
        if ( ! sanirma_seo_enabled() || ! sanirma_is_on( 'seo_schema' ) || ! sanirma_is_on( 'seo_schema_product' ) ) {
                return;
        }
        $wc = wc();
        if ( $wc && isset( $wc->structured_data ) && $wc->structured_data instanceof WC_Structured_Data ) {
                remove_action( 'wp_footer', array( $wc->structured_data, 'output_structured_data' ), 10 );
        }
}
add_action( 'template_redirect', 'sanirma_wc_dedupe_structured_data', 20 );
