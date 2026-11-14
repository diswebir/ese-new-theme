<?php
/**
 * Mini-cart drawer (printed once in the footer).
 *
 * @package ErfanSanat
 *
 * @var \WC_Cart $cart Cart object.
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="erfan-mini-cart" class="erfan-drawer erfan-drawer--cart" data-overlay role="dialog" aria-modal="true" aria-labelledby="erfan-mini-cart-title" hidden>
	<div class="erfan-backdrop" data-overlay-backdrop></div>

	<div class="erfan-drawer__panel">
		<header class="erfan-drawer__header">
			<h2 class="erfan-drawer__title h5" id="erfan-mini-cart-title"><?php esc_html_e( 'سبد خرید شما', 'erfansanat' ); ?></h2>

			<button type="button" class="icon-btn icon-btn--plain" data-overlay-close>
				<?php echo erfan_icon( 'close', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'بستن', 'erfansanat' ); ?></span>
			</button>
		</header>

		<div class="erfan-drawer__body" data-mini-cart-body>
			<?php get_template_part( 'templates/parts/mini-cart-body', null, array( 'cart' => $cart ) ); ?>
		</div>

		<footer class="erfan-drawer__footer" data-mini-cart-footer>
			<?php get_template_part( 'templates/parts/mini-cart-footer', null, array( 'cart' => $cart ) ); ?>
		</footer>
	</div>
</div>
