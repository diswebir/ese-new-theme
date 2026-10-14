<?php
/**
 * WooCommerce integration.
 *
 * Implements the two behaviours the legacy site delegated to plugins:
 *
 * 1. Catalog / inquiry mode driven by the `true_sale` meta key
 *    (`true` → purchasable, `false` → no price anywhere and only an
 *    «استعلام قیمت» call to action).
 * 2. The legacy `before-sale-c` price used as the struck-through reference
 *    price when WooCommerce itself has no sale price configured.
 *
 * Every integration point is guarded by `Theme::has_woocommerce()`: the theme
 * never loads or requires WooCommerce files.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Compatibility;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Security\Sanitizer;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Support\Site_Info;
use ErfanSanatPro\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce theme supports and catalog mode enforcement.
 */
final class WooCommerce implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'compat.woocommerce';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'add_theme_support' ), 11 );

		if ( ! Theme::has_woocommerce() ) {
			return;
		}

		// Inquiry mode: no price, no purchase, an inquiry CTA instead.
		add_filter( 'woocommerce_product_get_price', array( $this, 'filter_product_price' ), 10, 2 );
		add_filter( 'woocommerce_product_get_regular_price', array( $this, 'filter_product_price' ), 10, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( $this, 'filter_product_price' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'filter_product_price' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_regular_price', array( $this, 'filter_product_price' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_sale_price', array( $this, 'filter_product_price' ), 10, 2 );

		add_filter( 'woocommerce_is_purchasable', array( $this, 'filter_is_purchasable' ), 10, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'filter_is_purchasable' ), 10, 2 );

		add_filter( 'woocommerce_empty_price_html', array( $this, 'filter_empty_price_html' ), 10, 2 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'filter_price_html' ), 10, 2 );

		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'filter_add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'filter_add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'filter_add_to_cart_url' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'filter_add_to_cart_validation' ), 10, 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Nothing to boot: every behaviour is a hook.
	}

	/**
	 * Declare WooCommerce theme supports with the theme's image dimensions.
	 */
	public function add_theme_support(): void {
		if ( ! Theme::has_woocommerce() ) {
			return;
		}

		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1400,
				'product_grid'          => array(
					'default_rows'    => 3,
					'min_rows'        => 1,
					'max_rows'        => 8,
					'default_columns' => 3,
					'min_columns'     => 2,
					'max_columns'     => 4,
				),
			)
		);

		// The theme ships its own Swiper powered galleries; WooCommerce still
		// provides the lightbox and the noscript fallback.
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
	}

	/* ---------------------------------------------------------------------
	 * Catalog / inquiry mode
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a product must be quoted instead of sold.
	 *
	 * Reads the legacy `true_sale` key: `false` means inquiry only.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function is_inquiry_only( int $product_id ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		return ! Meta::is_purchasable_flag( $product_id );
	}

	/**
	 * URL of the inquiry call to action for a product.
	 *
	 * Defaults to the product page anchor of the native inquiry form so the
	 * link works with zero configuration, and can be pointed at a contact page
	 * through the `erfansanat/inquiry_url` filter.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function inquiry_url( int $product_id ): string {
		$configured = Site_Info::inquiry_url();

		if ( '' !== $configured ) {
			$url = add_query_arg( 'product', $product_id, $configured );
		} else {
			$url = (string) get_permalink( $product_id ) . '#esp-inquiry';
		}

		/**
		 * Filters the inquiry CTA URL of a product.
		 *
		 * @param string $url        Inquiry URL.
		 * @param int    $product_id Product ID.
		 */
		return (string) apply_filters( 'erfansanat/inquiry_url', $url, $product_id );
	}

	/**
	 * Blank every price of an inquiry-only product in view context.
	 *
	 * Because `WC_Product::is_purchasable()` and `get_price_html()` both derive
	 * from `get_price()`, this single guard removes prices from the loop, the
	 * single product page, the cart, feeds and structured data at once, while
	 * leaving the admin (edit context) untouched.
	 *
	 * @param mixed  $price   Price value (string or float depending on the data store).
	 * @param object $product Product object.
	 *
	 * @return mixed Blank string for inquiry-only products, the value otherwise.
	 */
	public function filter_product_price( mixed $price, object $product ): mixed {
		if ( ! $product instanceof \WC_Product ) {
			return $price;
		}

		return self::is_inquiry_only( $product->get_id() ) ? '' : $price;
	}

	/**
	 * Inquiry-only products can never be purchased.
	 *
	 * @param bool   $purchasable Current state.
	 * @param object $product     Product object.
	 */
	public function filter_is_purchasable( bool $purchasable, object $product ): bool {
		if ( ! $product instanceof \WC_Product ) {
			return $purchasable;
		}

		return self::is_inquiry_only( $product->get_id() ) ? false : $purchasable;
	}

	/**
	 * Replace the empty price HTML of an inquiry-only product with the inquiry
	 * chip, so cards and the single page stay visually consistent.
	 *
	 * @param string $html    Empty price HTML.
	 * @param object $product Product object.
	 */
	public function filter_empty_price_html( string $html, object $product ): string {
		if ( ! $product instanceof \WC_Product || ! self::is_inquiry_only( $product->get_id() ) ) {
			return $html;
		}

		return sprintf(
			'<span class="esp-price-inquiry">%s</span>',
			esc_html__( 'قیمت: استعلام بگیرید', 'erfansanat-pro' )
		);
	}

	/**
	 * Render the legacy `before-sale-c` price as the struck-through reference
	 * price when WooCommerce has no sale price of its own.
	 *
	 * @param string $html    Price HTML produced by WooCommerce.
	 * @param object $product Product object.
	 */
	public function filter_price_html( string $html, object $product ): string {
		if ( ! $product instanceof \WC_Product || $html === '' ) {
			return $html;
		}

		$product_id = $product->get_id();

		if ( self::is_inquiry_only( $product_id ) ) {
			return $html;
		}

		// Never second-guess a real WooCommerce sale price.
		if ( '' !== (string) $product->get_sale_price() ) {
			return $html;
		}

		$legacy = self::legacy_reference_price( $product_id );
		$price  = $product->get_price();

		if ( null === $legacy || '' === $price || ! is_numeric( $price ) ) {
			return $html;
		}

		$current = (float) $price;

		if ( $legacy <= $current ) {
			return $html;
		}

		/**
		 * Filters whether the legacy `before-sale-c` price is displayed.
		 *
		 * @param bool   $display    Whether to display it.
		 * @param int    $product_id Product ID.
		 * @param float  $legacy     Legacy reference price.
		 */
		if ( ! apply_filters( 'erfansanat/display_legacy_reference_price', true, $product_id, $legacy ) ) {
			return $html;
		}

		return sprintf(
			'<span class="esp-price-legacy"><del aria-hidden="true">%1$s</del><span class="screen-reader-text">%2$s</span></span> %3$s',
			// `wc_price()` returns WooCommerce generated, already escaped markup.
			wc_price( $legacy ),
			esc_html(
				sprintf(
					/* translators: %s: previous price. */
					__( 'قیمت پیشین: %s', 'erfansanat-pro' ),
					wp_strip_all_tags( wc_price( $legacy ) )
				)
			),
			$html
		);
	}

	/**
	 * Legacy reference price of a product (`before-sale-c`), or null.
	 *
	 * Persian digits typed on a Persian keyboard are normalised to ASCII
	 * before the value is cast to a float.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function legacy_reference_price( int $product_id ): ?float {
		$raw = Meta::string( $product_id, Schema::M_PRODUCT_BEFORE_SALE );

		if ( '' === $raw ) {
			return null;
		}

		$normalised = Sanitizer::numeric( $raw );

		return '' === $normalised ? null : (float) $normalised;
	}

	/**
	 * Discount percentage of a product, based on the reference price.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return int Percentage between 0 and 99, or 0 when there is no discount.
	 */
	public static function discount_percent( int $product_id ): int {
		$legacy = self::legacy_reference_price( $product_id );

		if ( null === $legacy || $legacy <= 0 ) {
			return 0;
		}

		$current = (float) Meta::string( $product_id, '_price' );

		if ( $current <= 0 || $current >= $legacy ) {
			return 0;
		}

		return (int) max( 0, min( 99, (int) round( ( ( $legacy - $current ) / $legacy ) * 100 ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Add to cart replacement
	 * ------------------------------------------------------------------ */

	/**
	 * Loop and single add-to-cart label of an inquiry-only product.
	 *
	 * @param string $text    Current label.
	 * @param object $product Product object.
	 */
	public function filter_add_to_cart_text( string $text, object $product ): string {
		if ( ! $product instanceof \WC_Product ) {
			return $text;
		}

		return self::is_inquiry_only( $product->get_id() )
			? esc_html__( 'استعلام قیمت', 'erfansanat-pro' )
			: $text;
	}

	/**
	 * Point the add-to-cart link of an inquiry-only product at the inquiry form.
	 *
	 * @param string $url     Current URL.
	 * @param object $product Product object.
	 */
	public function filter_add_to_cart_url( string $url, object $product ): string {
		if ( ! $product instanceof \WC_Product ) {
			return $url;
		}

		return self::is_inquiry_only( $product->get_id() )
			? self::inquiry_url( $product->get_id() )
			: $url;
	}

	/**
	 * Block adding an inquiry-only product to the cart through a crafted URL.
	 *
	 * @param bool $passed     Validation state.
	 * @param int  $product_id Product ID being added.
	 * @param int  $quantity   Quantity being added.
	 */
	public function filter_add_to_cart_validation( bool $passed, int $product_id, int $quantity ): bool {
		if ( ! $passed || $quantity <= 0 || ! self::is_inquiry_only( $product_id ) ) {
			return $passed;
		}

		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice(
				esc_html__( 'این محصول فروش آنلاین ندارد. برای دریافت قیمت، فرم استعلام را تکمیل کنید.', 'erfansanat-pro' ),
				'error'
			);
		}

		return false;
	}
}
