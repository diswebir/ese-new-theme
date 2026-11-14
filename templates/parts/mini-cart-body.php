<?php
/**
 * Mini-cart line items.
 *
 * @package ErfanSanat
 *
 * @var array{cart?: \WC_Cart} $args
 */

defined( 'ABSPATH' ) || exit;

$args = (array) ( $args ?? array() ); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis -- `$args` is provided by get_template_part().

$cart = $cart ?? ( $args['cart'] ?? null );

if ( ! $cart instanceof \WC_Cart ) {
	return;
}

if ( $cart->is_empty() ) :
	?>
	<div class="empty-state empty-state--compact text-center py-10">
		<?php echo erfan_icon( 'cart', array( 'size' => 40 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<p class="empty-state__title h6 mt-4"><?php esc_html_e( 'سبد خرید شما خالی است.', 'erfansanat' ); ?></p>
		<p class="text-sm text-content-muted mb-5"><?php esc_html_e( 'از فروشگاه، تجهیزات مورد نیاز پروژه‌تان را انتخاب کنید.', 'erfansanat' ); ?></p>
		<a class="btn btn--accent btn--sm" href="<?php echo esc_url( erfan_archive_url( 'shop' ) ); ?>">
			<span><?php esc_html_e( 'مشاهدهٔ فروشگاه', 'erfansanat' ); ?></span>
		</a>
	</div>
	<?php
	return;
endif;

$lines = $cart->get_cart();
?>
<ul class="cart-lines space-y-4">
	<?php foreach ( $lines as $key => $line ) : ?>
		<?php
		$product = $line['data'] ?? null;

		if ( ! $product instanceof \WC_Product ) {
			continue;
		}

		$quantity = (int) ( $line['quantity'] ?? 1 );
		?>
		<li class="cart-line" data-cart-line data-cart-item-key="<?php echo esc_attr( (string) $key ); ?>">
			<a class="cart-line__media" href="<?php echo esc_url( (string) get_permalink( $product->get_id() ) ); ?>">
				<?php echo wp_kses_post( $product->get_image( 'erfan-product-thumb' ) ); ?>
			</a>

			<div class="cart-line__body grow">
				<a class="cart-line__title" href="<?php echo esc_url( (string) get_permalink( $product->get_id() ) ); ?>">
					<?php echo esc_html( $product->get_name() ); ?>
				</a>

				<p class="cart-line__meta text-xs text-content-muted">
					<?php echo wp_kses_post( $product->get_price_html() ); ?>
				</p>

				<div class="flex items-center gap-3 mt-2">
					<div class="qty qty--sm" data-qty>
						<button type="button" class="qty__btn" data-qty-dec aria-label="<?php esc_attr_e( 'کاهش تعداد', 'erfansanat' ); ?>">−</button>
						<input
							class="qty__input"
							type="number"
							name="cart_item_quantity"
							value="<?php echo esc_attr( (string) $quantity ); ?>"
							min="0"
							step="1"
							inputmode="numeric"
							data-qty-input
							data-cart-item-qty
							data-cart-item-key="<?php echo esc_attr( (string) $key ); ?>"
							aria-label="<?php esc_attr_e( 'تعداد', 'erfansanat' ); ?>"
						>
						<button type="button" class="qty__btn" data-qty-inc aria-label="<?php esc_attr_e( 'افزایش تعداد', 'erfansanat' ); ?>">+</button>
					</div>

					<button type="button" class="cart-line__remove" data-remove-cart-item data-cart-item-key="<?php echo esc_attr( (string) $key ); ?>">
						<?php echo erfan_icon( 'trash', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="screen-reader-text"><?php esc_html_e( 'حذف از سبد', 'erfansanat' ); ?></span>
					</button>
				</div>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
