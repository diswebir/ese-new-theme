<?php
/**
 * Product presentation: loop cards, badges, inquiry state and the catalog PDF.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;
use ErfanSanat\Core\View;
use ErfanSanat\Data\Meta\ProductMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Everything that shapes a product in the catalogue.
 */
final class Products implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		/* Replace WooCommerce's default loop template with ours. */
		remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
		remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

		/* Badges & flags are printed inside our own card template. */
		add_action( 'erfan_sanat/product/badges', array( $this, 'badges' ) );

		/* Sale countdown + bespoke true_sale flag. */
		add_action( 'woocommerce_single_product_summary', array( $this, 'sale_countdown' ), 21 );

		/* Catalogue PDF button on the single product page. */
		add_action( 'woocommerce_single_product_summary', array( $this, 'catalog_button' ), 35 );

		/* Inquiry-only products get a quote CTA instead of add-to-cart. */
		add_action( 'woocommerce_single_product_summary', array( $this, 'inquiry_cta' ), 30 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'force_inquiry' ), 10, 2 );
	}

	/**
	 * Sale/new/stock badges.
	 *
	 * @param int $product_id Product ID.
	 */
	public function badges( int $product_id ): void {
		$badges = self::badge_data( $product_id );

		if ( ! $badges ) {
			return;
		}

		echo '<div class="product-card__flags">';

		foreach ( $badges as $badge ) {
			printf(
				'<span class="badge badge--%s">%s</span>',
				esc_attr( $badge['type'] ),
				esc_html( $badge['label'] )
			);
		}

		echo '</div>';
	}

	/**
	 * Compute the badge list for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{type: string, label: string}>
	 */
	public static function badge_data( int $product_id ): array {
		$badges = array();

		if ( ! function_exists( 'wc_get_product' ) ) {
			return $badges;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product instanceof \WC_Product ) {
			return $badges;
		}

		if ( ProductMeta::is_true_sale( $product_id ) || $product->is_on_sale() ) {
			$badges[] = array(
				'type'  => 'sale',
				'label' => __( 'فروش ویژه', 'erfansanat' ),
			);
		}

		if ( erfan_is_inquiry_only( $product_id ) ) {
			$badges[] = array(
				'type'  => 'out',
				'label' => __( 'استعلام قیمت', 'erfansanat' ),
			);
		} elseif ( ! $product->is_in_stock() ) {
			$badges[] = array(
				'type'  => 'out',
				'label' => __( 'ناموجود', 'erfansanat' ),
			);
		}

		$is_new = strtotime( (string) $product->get_date_created() ) > strtotime( '-45 days' );

		if ( $is_new ) {
			$badges[] = array(
				'type'  => 'new',
				'label' => __( 'جدید', 'erfansanat' ),
			);
		}

		/**
		 * Filters a product's badge list.
		 *
		 * @param array $badges     Badges.
		 * @param int   $product_id Product ID.
		 */
		return (array) apply_filters( 'erfan_sanat/product/badges', $badges, $product_id );
	}

	/**
	 * Countdown for products with a `before-sale-c` deadline.
	 */
	public function sale_countdown(): void {
		$product_id = (int) get_the_ID();

		if ( ! ProductMeta::has_active_deadline( $product_id ) ) {
			return;
		}

		$deadline = ProductMeta::sale_deadline_iso( $product_id );

		if ( '' === $deadline ) {
			return;
		}

		printf(
			'<div class="my-5 flex flex-wrap items-center gap-3" data-countdown data-deadline="%1$s">
				<span class="text-sm font-bold text-ink-900">%2$s</span>
				<div class="countdown" data-countdown-units></div>
				<span class="text-sm text-content-muted" data-countdown-done hidden>%3$s</span>
			</div>',
			esc_attr( $deadline ),
			esc_html__( 'پایان فروش ویژه:', 'erfansanat' ),
			esc_html__( 'مهلت این پیشنهاد به پایان رسید.', 'erfansanat' )
		);
	}

	/**
	 * "Download catalogue" button when a PDF is attached.
	 */
	public function catalog_button(): void {
		$product_id = (int) get_the_ID();
		$url        = ProductMeta::catalog_url( $product_id );

		if ( '' === $url ) {
			return;
		}

		printf(
			'<a class="btn btn--outline btn--sm mt-4" href="%s" target="_blank" rel="noopener">%s<span>%s</span></a>',
			esc_url( $url ),
			erfan_icon( 'download', array( 'size' => 18 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			esc_html__( 'دانلود کاتالوگ محصول (PDF)', 'erfansanat' )
		);
	}

	/**
	 * Quote CTA for inquiry-only products.
	 */
	public function inquiry_cta(): void {
		$product_id = (int) get_the_ID();

		if ( ! erfan_is_inquiry_only( $product_id ) ) {
			return;
		}

		$phone = erfan_company( 'phone' );

		echo '<div class="mt-6 rounded-lg border border-border bg-surface-muted p-5">';
		echo '<p class="mb-3 text-sm font-semibold text-ink-900">' . esc_html__( 'این محصول بر اساس متراژ و شرایط پروژه قیمت‌گذاری می‌شود.', 'erfansanat' ) . '</p>';
		echo '<div class="flex flex-wrap gap-3">';

		printf(
			'<a class="btn btn--accent" href="%s">%s<span>%s</span></a>',
			esc_url( erfan_quote_url( $product_id ) ),
			erfan_icon( 'file', array( 'size' => 18 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'استعلام قیمت و مشاوره', 'erfansanat' )
		);

		if ( '' !== (string) $phone ) {
			printf(
				'<a class="btn btn--outline" href="tel:%s">%s<span>%s</span></a>',
				esc_attr( erfan_company( 'phone_raw' ) ),
				erfan_icon( 'phone', array( 'size' => 18 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( erfan_fa_digits( (string) $phone ) )
			);
		}

		echo '</div></div>';
	}

	/**
	 * Inquiry-only products cannot be purchased directly.
	 *
	 * @param bool        $purchasable Current state.
	 * @param \WC_Product $product     Product object.
	 */
	public function force_inquiry( bool $purchasable, $product ): bool {
		if ( $product instanceof \WC_Product && erfan_is_inquiry_only( (int) $product->get_id() ) ) {
			return false;
		}

		return $purchasable;
	}
}
