<?php
/**
 * WC-backed cart adapter — Phase C (v6.0.0).
 *
 * Keeps the theme's historical public cart API (`sanirma_cart_active()`,
 * `sanirma_cart_button()`) but routes everything to the WooCommerce cart.
 * The localStorage inquiry-list module that used to live in assets/js/theme.js
 * is retired; the single source of truth for basket contents is now
 * `WC()->cart` (server-side session, works across devices and tabs).
 *
 * Soft dependency: every function checks `sanirma_wc_active()` first and
 * degrades to a no-op when WooCommerce is missing, so the theme keeps booting
 * with the plugin deactivated.
 *
 * @package Sanirma
 * @since   6.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the cart feature active?
 *
 * Phase C semantics: the cart requires BOTH the panel toggle (`cart_enable`)
 * and an active WooCommerce install (soft dependency — R2/Q3).
 *
 * @return bool
 */
function sanirma_cart_active() {
        return sanirma_is_on( 'cart_enable' ) && sanirma_wc_active();
}

/**
 * Server-side cart item count (used by the header badge fallback).
 *
 * @return int
 */
function sanirma_wc_cart_count() {
        if ( ! sanirma_wc_active() || ! function_exists( 'WC' ) ) {
                return 0;
        }
        if ( ! WC()->cart ) {
                return 0;
        }
        return (int) WC()->cart->get_cart_contents_count();
}

/**
 * Build a JSON-safe payload of the current WC cart.
 *
 * Shape:
 *  array(
 *    'count'         => int,   // number of items (qty sum)
 *    'lines'         => int,   // number of distinct lines
 *    'items'         => array, // one entry per cart line
 *    'subtotal_html' => string,// wc_price() markup
 *    'total_html'    => string,// wc_price() markup
 *    'is_empty'      => bool,
 *  )
 *
 * @return array
 */
function sanirma_wc_cart_payload() {
        $payload = array(
                'count'         => 0,
                'lines'         => 0,
                'items'         => array(),
                'subtotal_html' => '',
                'total_html'    => '',
                'is_empty'      => true,
        );

        if ( ! sanirma_wc_active() || ! function_exists( 'WC' ) || ! WC()->cart ) {
                return $payload;
        }

        $cart = WC()->cart;
        $cart->calculate_totals();

        foreach ( $cart->get_cart() as $key => $item ) {
                $product = $item['data'];
                if ( ! $product || ! $product->exists() ) {
                        continue;
                }

                $attachment_id = $product->get_image_id();
                $image_url     = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'sanirma-card' ) : '';

                $payload['items'][] = array(
                        'key'        => (string) $key,
                        'id'         => (int) $product->get_id(),
                        'title'      => $product->get_name(),
                        'qty'        => (int) $item['quantity'],
                        'price_html' => wc_price( $product->get_price() ),
                        'line_html'  => wc_price( (float) $product->get_price() * (int) $item['quantity'] ),
                        'url'        => (string) get_permalink( $product->get_id() ),
                        'image'      => $image_url ? $image_url : '',
                        'sku'        => $product->get_sku(),
                        'brand'      => (string) get_post_meta( $product->get_id(), '_sanirma_brand', true ),
                        'in_stock'   => (bool) $product->is_in_stock(),
                        'max_qty'    => $product->is_sold_individually() ? 1 : ( $product->managing_stock() ? (int) $product->get_stock_quantity() : -1 ),
                );
        }

        $payload['count']         = (int) $cart->get_cart_contents_count();
        $payload['lines']         = count( $payload['items'] );
        $payload['subtotal_html'] = wc_price( $cart->get_subtotal() );
        $payload['total_html']    = wc_price( (float) $cart->get_total( 'edit' ) );
        $payload['is_empty']      = 0 === $payload['count'];

        return $payload;
}

/**
 * Add-to-cart button markup — WC-native AJAX behaviour.
 *
 * Renders the WooCommerce `.add_to_cart_button .ajax_add_to_cart` anchor so
 * WooCommerce's own `add-to-cart.js` handles the POST (`?wc-ajax=add_to_cart`)
 * and fires the `added_to_cart` jQuery event our woo-cart.js listens to.
 * The old inquiry flow (localStorage + toggle-to-remove slot) is retired.
 *
 * @param int    $post_id Product ID.
 * @param string $class   Extra classes.
 * @return void
 */
function sanirma_cart_button( $post_id = 0, $class = '' ) {
        if ( ! sanirma_cart_active() ) {
                return;
        }
        $post_id = $post_id ? $post_id : get_the_ID();
        if ( ! $post_id || 'product' !== get_post_type( $post_id ) ) {
                return;
        }
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
        if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
                return;
        }

        $classes = trim( 'sanirma-btn sanirma-cart-add add_to_cart_button ajax_add_to_cart inline-flex items-center justify-center gap-2 rounded-full bg-solar px-5 py-2.5 text-[12.5px] font-black transition-colors ' . $class );
        printf(
                '<a href="%1$s" rel="nofollow" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s" aria-label="%5$s">%6$s<span>%7$s</span></a>',
                esc_url( add_query_arg( 'add-to-cart', (int) $post_id, home_url( '/' ) ) ),
                (int) $post_id,
                esc_attr( $product->get_sku() ),
                esc_attr( $classes ),
                esc_attr( sprintf( '%s %s', sanirma_opt( 'cart_add', 'افزودن به سبد خرید' ), $product->get_name() ) ),
                sanirma_get_icon( 'cart', 'w-4 h-4' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                esc_html( sanirma_opt( 'cart_add', 'افزودن به سبد خرید' ) )
        );
}

/**
 * Persian label for a WC payment gateway id (falls back to the given title).
 *
 * @param string $id        Gateway id (e.g. 'cod').
 * @param string $fallback  Fallback label (the gateway's own title).
 * @return string
 */
function sanirma_wc_gateway_label_by_id( $id, $fallback = '' ) {
        $map = array(
                'cod'    => 'پرداخت در محل',
                'bacs'   => 'کارت به کارت / انتقال بانکی',
                'cheque' => 'چک',
                'paypal' => 'پی‌پال',
        );
        return isset( $map[ $id ] ) ? $map[ $id ] : (string) $fallback;
}

/**
 * Persian label for a WC payment gateway (falls back to its own title).
 *
 * @param WC_Payment_Gateway $gateway Gateway object.
 * @return string
 */
function sanirma_wc_gateway_label( $gateway ) {
        /* WC_Settings_API exposes the gateway slug as the public $id property
           (there is no get_id() method on WC_Payment_Gateway). */
        $id = is_object( $gateway ) && isset( $gateway->id ) ? (string) $gateway->id : '';
        $title = is_object( $gateway ) && method_exists( $gateway, 'get_title' ) ? $gateway->get_title() : '';
        return sanirma_wc_gateway_label_by_id( $id, $title );
}

// ---------------------------------------------------------------------------
// Phase F — unified badge renderer + WC-native fragments + nav cart item.
// ---------------------------------------------------------------------------

/**
 * Render the live cart-count badge — the ONE markup used everywhere.
 *
 * Phase DRY: the header icon (header.php), the mobile bottom-bar button
 * (footer.php), the desktop nav item and the mobile drawer row all call this
 * single renderer, and `sanirma_wc_cart_fragments()` hands the very same
 * markup to WooCommerce's fragment-refresh pipeline — so every badge on the
 * page is updated by WC's own JS (add-to-cart, mini-cart plugins, quantity
 * changes) without a full reload.
 *
 * Variants:
 *   'header' — floating dot over the header cart icon (Tailwind utilities,
 *              identical to the classes the header shipped with since v5).
 *   'mobile' — bottom-bar badge (adds .sanirma-mobile-bar__badge).
 *   'nav'    — compact badge for the nav menu item / mobile drawer row
 *              (adds .sanirma-nav-cart__badge, styled in woocommerce.css).
 *
 * @param string $variant Which badge variant to render.
 * @return string HTML span (always carries the .sanirma-cart-count base class
 *                so woo-cart.js setBadges() keeps working as a fallback path).
 * @since 6.0.0
 */
function sanirma_wc_cart_badge_html( $variant = 'header' ) {
        $count = sanirma_wc_cart_count();
        $class = 'sanirma-cart-count' . ( $count ? '' : ' hidden' );

        if ( 'mobile' === $variant ) {
                $class .= ' sanirma-mobile-bar__badge sanirma-cart-count--bar';
        } elseif ( 'nav' === $variant ) {
                $class .= ' sanirma-nav-cart__badge';
        } else {
                $class .= ' sanirma-cart-count--hdr absolute -top-1 -end-1 min-w-[18px] h-[18px] px-1 grid place-items-center rounded-full bg-solar text-night-950 text-[10px] font-black';
        }

        return sprintf(
                '<span class="%s" role="status" aria-live="polite">%s</span>',
                esc_attr( $class ),
                esc_html( sanirma_num( $count ) )
        );
}

/**
 * Cart subtotal markup for the nav cart item (fragment-friendly).
 *
 * Always returns a `.sanirma-nav-cart__subtotal` span so the WC fragment
 * pipeline has a stable selector to replace, whether the cart is full or
 * empty. Prices use wc_price() so the store's currency settings stay the
 * single source of truth (same markup as the 4-step cart page).
 *
 * @return string
 * @since 6.0.0
 */
function sanirma_wc_cart_subtotal_html() {
        if ( ! sanirma_wc_active() || ! function_exists( 'WC' ) || ! WC()->cart ) {
                return '<span class="sanirma-nav-cart__subtotal is-empty"></span>';
        }

        if ( sanirma_wc_cart_count() < 1 ) {
                return '<span class="sanirma-nav-cart__subtotal is-empty">سبد خالی</span>';
        }

        WC()->cart->calculate_totals();

        return '<span class="sanirma-nav-cart__subtotal">جمع: ' . wc_price( WC()->cart->get_subtotal() ) . '</span>';
}

/**
 * The cart nav item appended to the primary desktop menu.
 *
 * Markup mirrors the Sanirma_Nav_Walker output (div.sanirma-nav-item >
 * a.sanirma-navlink) so every menu style / hover effect from the customizer
 * applies to it for free. Hidden entirely when the cart is off or WC is
 * inactive (soft dependency — decision R2/Q3).
 *
 * @return string
 * @since 6.0.0
 */
function sanirma_wc_nav_cart_item() {
        if ( ! sanirma_cart_active() || ! sanirma_is_on( 'header_nav_cart' ) ) {
                return '';
        }

        $url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
        $html = '<div class="sanirma-nav-item sanirma-nav-cart">'
                . '<a class="sanirma-navlink sanirma-nav-cart__link" href="' . esc_url( $url ) . '" aria-label="سبد خرید">'
                . sanirma_get_icon( 'cart', 'w-4 h-4' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                . '<span>سبد خرید</span>'
                . sanirma_wc_cart_badge_html( 'nav' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                . ( sanirma_is_on( 'nav_cart_subtotal' ) ? sanirma_wc_cart_subtotal_html() : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                . '</a></div>';

        return $html;
}

/**
 * Append the cart item to assigned primary menus (desktop rendering only).
 *
 * The same wp_nav_menu() call renders the mobile drawer (mobile walker
 * variant) — the mobile drawer gets its own cart row via
 * sanirma_wc_mobile_cart_row() in header.php, so the filter skips it.
 *
 * @param string   $items Menu items HTML.
 * @param stdClass $args  Nav args.
 * @return string
 * @since 6.0.0
 */
function sanirma_wc_append_nav_cart( $items, $args ) {
        if ( empty( $args->theme_location ) || 'primary' !== $args->theme_location ) {
                return $items;
        }
        if ( isset( $args->walker ) && $args->walker instanceof Sanirma_Nav_Walker && $args->walker->mobile ) {
                return $items;
        }
        return $items . sanirma_wc_nav_cart_item();
}
add_filter( 'wp_nav_menu_items', 'sanirma_wc_append_nav_cart', 20, 2 );

/**
 * Cart row for the mobile drawer (rendered above the menu links).
 *
 * @return string
 * @since 6.0.0
 */
function sanirma_wc_mobile_cart_row() {
        if ( ! sanirma_cart_active() || ! sanirma_is_on( 'mmenu_cart' ) ) {
                return '';
        }

        $url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
        return '<div class="sanirma-mrow sanirma-mcart-row">'
                . '<a class="sanirma-mitem sanirma-mcart" href="' . esc_url( $url ) . '" aria-label="سبد خرید">'
                . sanirma_get_icon( 'cart', 'w-4 h-4' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                . '<span>سبد خرید</span>'
                . sanirma_wc_cart_badge_html( 'nav' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                . ( sanirma_is_on( 'nav_cart_subtotal' ) ? sanirma_wc_cart_subtotal_html() : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                . '</a></div>';
}

/**
 * Register the Sanirma cart badges as WooCommerce cart fragments.
 *
 * This is the native WC refresh pipeline: every time WC's JS refreshes
 * fragments (add-to-cart from the loop, mini-cart updates, quantity changes,
 * third-party plugins firing `wc-refresh`), the server re-renders our badge
 * and subtotal spans and WC swaps them in place — no page reload, no custom
 * polling, and it works on every page of the site.
 *
 * woo-cart.js keeps its own `added_to_cart` / `removed_from_cart` listeners
 * as a second line of defence (e.g. WC's script not loaded), so the two
 * mechanisms converge on the same server-rendered markup.
 *
 * @param array $fragments Fragment map (selector => HTML).
 * @return array
 * @since 6.0.0
 */
function sanirma_wc_cart_fragments( $fragments ) {
        if ( ! sanirma_wc_active() ) {
                return $fragments;
        }

        $fragments['.sanirma-cart-count--hdr'] = sanirma_wc_cart_badge_html( 'header' );
        $fragments['.sanirma-cart-count--bar'] = sanirma_wc_cart_badge_html( 'mobile' );
        $fragments['.sanirma-nav-cart__badge'] = sanirma_wc_cart_badge_html( 'nav' );

        if ( sanirma_is_on( 'nav_cart_subtotal' ) ) {
                $fragments['.sanirma-nav-cart__subtotal'] = sanirma_wc_cart_subtotal_html();
        }

        return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'sanirma_wc_cart_fragments' );

/**
 * Take over WC's cart page with the Sanirma 4-step template.
 *
 * WooCommerce points its "cart" page (Settings → Advanced) at a normal WP
 * page that normally renders the [woocommerce_cart] block. We hijack the
 * `page_template` filter so that page always renders our 4-step UI
 * (templates/template-cart.php) — the admin never has to assign anything
 * manually, and the panel's "Pages & Routes" tab keeps working.
 *
 * @param string $template Resolved page template path.
 * @return string
 */
function sanirma_wc_cart_page_template( $template ) {
        if ( ! sanirma_wc_active() || ! function_exists( 'is_cart' ) || ! function_exists( 'wc_get_page_id' ) ) {
                return $template;
        }
        $cart_page_id = (int) wc_get_page_id( 'cart' );
        if ( $cart_page_id > 0 && is_page( $cart_page_id ) ) {
                $candidate = locate_template( 'templates/template-cart.php' );
                if ( $candidate ) {
                        return $candidate;
                }
        }
        return $template;
}
add_filter( 'page_template', 'sanirma_wc_cart_page_template', 20 );

/**
 * The WC cart page should still feel like "the cart": keep WC's body classes
 * (already handled by sanirma_wc_body_class()) and make sure the block-based
 * cart markup of the page content is never double-rendered alongside ours.
 * template-cart.php simply never calls the_content(), so nothing else is
 * needed here — this filter only documents the intent.
 */
