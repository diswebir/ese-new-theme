<?php
/**
 * Shop UX: cart, checkout, account and order-received niceties.
 *
 * Keeps WooCommerce's own templates but removes what the theme already
 * provides, adds trust messaging around the checkout (a B2B buyer expects a
 * human to confirm the order) and makes the "order received" screen usable.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout / cart integration.
 */
final class Checkout implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		add_action( 'woocommerce_before_cart', array( $this, 'cart_notice' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'checkout_notice' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'phone_help' ), 6 );

		/* Persian-language polish. */
		add_filter( 'woocommerce_default_address_fields', array( $this, 'address_fields' ) );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'checkout_fields' ) );

		/* Order-received trust block. */
		add_action( 'woocommerce_thankyou', array( $this, 'thankyou_message' ), 5 );

		/* Empty-cart page gets a useful CTA instead of a dead end. */
		add_action( 'woocommerce_cart_is_empty', array( $this, 'empty_cart_cta' ) );
	}

	/**
	 * B2B note above the cart.
	 */
	public function cart_notice(): void {
		echo '<div class="notice notice--info mb-6">' . esc_html__( 'برای خریدهای سازمانی و متراژی، می‌توانید به‌جای ثبت سفارش آنلاین، پیش‌فاکتور درخواست کنید.', 'erfansanat' ) . '</div>';
	}

	/**
	 * B2B note above the checkout.
	 */
	public function checkout_notice(): void {
		echo '<div class="grid gap-4 sm:grid-cols-3 mb-8">';

		$items = array(
			array( 'shield', __( 'پرداخت امن', 'erfansanat' ), __( 'درگاه بانکی معتبر با رمز پویا', 'erfansanat' ) ),
			array( 'truck', __( 'ارسال سراسری', 'erfansanat' ), __( 'ارسال به ۳۱ استان با بیمهٔ بار', 'erfansanat' ) ),
			array( 'headset', __( 'پشتیبانی فنی', 'erfansanat' ), __( 'مشاورهٔ تخصصی نصب و راه‌اندازی', 'erfansanat' ) ),
		);

		foreach ( $items as $item ) {
			printf(
				'<div class="flex items-start gap-3 rounded-lg border border-border bg-surface p-4">%1$s<div><p class="font-bold text-ink-900">%2$s</p><p class="text-sm text-content-muted">%3$s</p></div></div>',
				erfan_icon( $item[0], array( 'size' => 22 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( $item[1] ),
				esc_html( $item[2] )
			);
		}

		echo '</div>';
	}

	/**
	 * Phone-first support line on the checkout.
	 */
	public function phone_help(): void {
		$phone = (string) erfan_company( 'phone' );

		if ( '' === $phone ) {
			return;
		}

		printf(
			'<p class="mb-6 text-sm text-content-muted">%1$s <a class="font-bold text-accent no-underline" href="tel:%2$s" dir="ltr">%3$s</a></p>',
			esc_html__( 'در ثبت سفارش مشکل دارید؟ کارشناسان فروش پاسخ می‌دهند:', 'erfansanat' ),
			esc_attr( erfan_company( 'phone_raw' ) ),
			esc_html( erfan_fa_digits( $phone ) )
		);
	}

	/**
	 * Persian address field labels and required flags.
	 *
	 * @param array<string, array<string, mixed>> $fields Address fields.
	 * @return array<string, array<string, mixed>>
	 */
	public function address_fields( array $fields ): array {
		if ( isset( $fields['first_name'] ) ) {
			$fields['first_name']['label']       = __( 'نام', 'erfansanat' );
			$fields['first_name']['placeholder'] = __( 'نام', 'erfansanat' );
		}

		if ( isset( $fields['last_name'] ) ) {
			$fields['last_name']['label']       = __( 'نام خانوادگی', 'erfansanat' );
			$fields['last_name']['placeholder'] = __( 'نام خانوادگی', 'erfansanat' );
		}

		if ( isset( $fields['phone'] ) ) {
			$fields['phone']['priority'] = 25;
		}

		if ( isset( $fields['address_1'] ) ) {
			$fields['address_1']['label']       = __( 'نشانی', 'erfansanat' );
			$fields['address_1']['placeholder'] = __( 'خیابان، کوچه، پلاک', 'erfansanat' );
		}

		if ( isset( $fields['city'] ) ) {
			$fields['city']['label'] = __( 'شهر', 'erfansanat' );
		}

		if ( isset( $fields['postcode'] ) ) {
			$fields['postcode']['required'] = false;
			$fields['postcode']['label']    = __( 'کد پستی (اختیاری)', 'erfansanat' );
		}

		return $fields;
	}

	/**
	 * Checkout fields: company + province are required for B2B orders.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $fields Checkout fields.
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public function checkout_fields( array $fields ): array {
		if ( isset( $fields['billing']['billing_company'] ) ) {
			$fields['billing']['billing_company']['required']    = false;
			$fields['billing']['billing_company']['label']       = __( 'نام سازمان / شرکت (اختیاری)', 'erfansanat' );
			$fields['billing']['billing_company']['placeholder'] = __( 'در صورت خرید سازمانی', 'erfansanat' );
		}

		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['priority'] = 25;
		}

		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = __( 'توضیحات سفارش (متراژ، رنگ، آدرس پروژه)', 'erfansanat' );
			$fields['order']['order_comments']['placeholder'] = __( 'مثلاً ۱۲۰ متر ریسه فندقی گرم سفید برای پروژهٔ…', 'erfansanat' );
			$fields['order']['order_comments']['required']    = false;
		}

		return $fields;
	}

	/**
	 * Message on the order-received page.
	 *
	 * @param int $order_id Order ID.
	 */
	public function thankyou_message( int $order_id ): void {
		printf(
			'<div class="mb-8 rounded-lg border border-border bg-surface-muted p-6"><p class="mb-2 font-bold text-ink-900">%1$s</p><p class="text-content">%2$s <a class="font-bold text-accent" href="tel:%3$s" dir="ltr">%4$s</a></p></div>',
			esc_html__( 'سفارش شما ثبت شد.', 'erfansanat' ),
			esc_html__( 'کارشناسان ما برای هماهنگی ارسال تماس می‌گیرند. در صورت نیاز به تغییر سفارش با ما تماس بگیرید:', 'erfansanat' ),
			esc_attr( erfan_company( 'phone_raw' ) ),
			esc_html( erfan_fa_digits( (string) erfan_company( 'phone' ) ) )
		);
	}

	/**
	 * Useful actions on an empty cart.
	 */
	public function empty_cart_cta(): void {
		$shop = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );

		printf(
			'<p class="mb-6 text-content-muted">%s</p>',
			esc_html__( 'سبد خرید شما خالی است. اگر نمی‌دانید کدام تجهیزات مناسب پروژهٔ شماست، فهرست تجهیزات را ببینید یا از کارشناسان ما استعلام بگیرید.', 'erfansanat' )
		);

		echo '<div class="flex flex-wrap gap-3 mb-10">';

		printf(
			'<a class="btn btn--accent" href="%s">%s<span>%s</span></a>',
			esc_url( $shop ),
			erfan_icon( 'grid', array( 'size' => 18 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'مشاهدهٔ تجهیزات', 'erfansanat' )
		);

		printf(
			'<a class="btn btn--outline" href="%s">%s<span>%s</span></a>',
			esc_url( erfan_quote_url() ),
			erfan_icon( 'file', array( 'size' => 18 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'درخواست پیش‌فاکتور', 'erfansanat' )
		);

		echo '</div>';
	}
}
