<?php
/**
 * Cart support functions — Phase C (v6.0.0).
 *
 * Historically this file implemented the whole payment-free inquiry cart
 * (localStorage basket, `sanirma_cart_submit()` AJAX lead, INQ-YYYY-NNNN
 * numbering). Phase C retired that flow in favour of WooCommerce:
 *
 *   - Basket storage & add-to-cart button → inc/wc-cart-adapter.php
 *   - Cart/checkout AJAX endpoints        → inc/wc-checkout-ajax.php
 *   - INQ numbers retired (R9)            → WC order IDs are canonical.
 *
 * What remains here are the pieces the WC flow still reuses: the checkout
 * field schema (step 2 of the 4-step UI), the server-side line validator,
 * and the tracking-code helper used by the contact forms.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitise submitted cart lines (id + quantity) against real products.
 *
 * Kept as a validation utility: it verifies that a list of product IDs still
 * maps to published, purchasable posts. The 4-step UI reads basket contents
 * directly from WC()->cart (see sanirma_wc_cart_payload()), but this helper
 * is still handy whenever raw ID lists arrive from the front end.
 *
 * @param array $items Raw items.
 * @return array
 */
function sanirma_cart_lines( $items ) {
	$lines = array();
	$seen  = array();
	foreach ( (array) $items as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( ! $id || isset( $seen[ $id ] ) ) {
			continue;
		}
		$type = get_post_type( $id );
		// Phase B (v6.0.0): accept WC 'product' posts and legacy 'sanirma_product'
		// (kept for graceful fallback if any old post is still around) and packages.
		if ( ! in_array( $type, array( 'product', 'sanirma_product', 'sanirma_package' ), true ) || 'publish' !== get_post_status( $id ) ) {
			continue;
		}
		$seen[ $id ] = true;
		$qty         = isset( $item['qty'] ) ? (int) $item['qty'] : 1;
		$qty         = max( 1, min( 9999, $qty ) );
		$lines[]     = array(
			'id'    => $id,
			'title' => get_the_title( $id ),
			'qty'   => $qty,
			'sku'   => sanirma_meta( 'sku', $id ),
			'brand' => sanirma_meta( 'brand', $id ),
			'price' => sanirma_meta( 'price', $id ),
			'url'   => get_permalink( $id ),
			'type'  => $type,
		);
	}
	return $lines;
}

/**
 * Checkout fields of the order (configurable from the panel).
 *
 * These feed step 2 of the 4-step UI and are mapped onto the WC billing
 * address when the order is placed (see inc/wc-checkout-ajax.php).
 *
 * @return array
 */
function sanirma_checkout_fields() {
	$fields = array(
		'name'    => array( 'label' => 'نام و نام خانوادگی', 'type' => 'text', 'required' => true, 'width' => 'half', 'ph' => 'مثلاً: رضا محمدی' ),
		'phone'   => array( 'label' => 'شماره موبایل', 'type' => 'tel', 'required' => true, 'width' => 'half', 'ph' => '۰۹۱۲ ۱۱۱ ۲۲۳۳' ),
		'email'   => array( 'label' => 'ایمیل', 'type' => 'email', 'required' => false, 'width' => 'half', 'ph' => 'برای ارسال پیش‌فاکتور' ),
		'company' => array( 'label' => 'نام شرکت / مجموعه', 'type' => 'text', 'required' => false, 'width' => 'half', 'ph' => 'اختیاری' ),
		'city'    => array( 'label' => 'استان و شهر', 'type' => 'text', 'required' => true, 'width' => 'half', 'ph' => 'مثلاً: اصفهان' ),
		'postcode' => array( 'label' => 'کد پستی', 'type' => 'text', 'required' => false, 'width' => 'half', 'ph' => 'اختیاری' ),
		'address' => array( 'label' => 'نشانی تحویل / محل پروژه', 'type' => 'textarea', 'required' => false, 'width' => 'full', 'ph' => 'برای برآورد هزینه ارسال و اجرا' ),
		'message' => array( 'label' => 'توضیحات درخواست', 'type' => 'textarea', 'required' => false, 'width' => 'full', 'ph' => 'زمان‌بندی، برند موردنظر، شرایط پرداخت…' ),
	);

	foreach ( array( 'email', 'company', 'city', 'postcode', 'address' ) as $optional ) {
		if ( ! sanirma_is_on( 'cart_field_' . $optional ) ) {
			unset( $fields[ $optional ] );
		}
	}
	if ( sanirma_is_on( 'cart_email_required' ) && isset( $fields['email'] ) ) {
		$fields['email']['required'] = true;
	}
	return $fields;
}

/**
 * Generate a tracking code for submitted requests.
 *
 * @return string
 */
function sanirma_tracking_code() {
	return sanirma_opt( 'forms_code_pre', 'ES-' ) . wp_rand( 1000, 9999 );
}
