<?php
/**
 * Mini-cart totals and checkout actions.
 *
 * @package ErfanSanat
 *
 * @var array{cart?: \WC_Cart} $args
 */

defined( 'ABSPATH' ) || exit;

$args = (array) ( $args ?? array() ); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis -- `$args` is provided by get_template_part().

$cart = $cart ?? ( $args['cart'] ?? null );

if ( ! $cart instanceof \WC_Cart || $cart->is_empty() ) {
	return;
}
?>
<div class="cart-totals">
	<?php get_template_part( 'templates/parts/cart-subtotal', null, array( 'cart' => $cart ) ); ?>

	<div class="cart-totals__actions flex flex-col gap-2 mt-4">
		<a class="btn btn--accent btn--block" href="<?php echo esc_url( erfan_archive_url( 'checkout' ) ); ?>">
			<?php echo erfan_icon( 'credit-card', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'تکمیل سفارش و پرداخت', 'erfansanat' ); ?></span>
		</a>

		<a class="btn btn--outline btn--block" href="<?php echo esc_url( erfan_archive_url( 'cart' ) ); ?>">
			<span><?php esc_html_e( 'مشاهدهٔ سبد خرید', 'erfansanat' ); ?></span>
		</a>
	</div>

	<p class="cart-totals__note mt-3 text-xs text-content-muted">
		<?php esc_html_e( 'هزینهٔ ارسال در مرحلهٔ پرداخت محاسبه می‌شود. برای سفارش‌های پروژه‌ای، پیش‌فاکتور بگیرید.', 'erfansanat' ); ?>
	</p>
</div>
