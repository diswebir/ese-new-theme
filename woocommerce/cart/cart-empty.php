<?php
/**
 * Empty cart.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$shop = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/');
?>
<div class="esp-empty esp-woo-empty">
    <?php
    wc_print_notice(
        wp_kses_post(apply_filters(
            'woocommerce_empty_cart_message',
            __('سبد خرید شما خالی است.', 'erfansanat-pro')
        )),
        'notice'
    );
    do_action('woocommerce_cart_is_empty');
    ?>
    <p class="return-to-shop">
        <a class="button wc-backward" href="<?php echo esc_url(apply_filters('woocommerce_return_to_shop_redirect', $shop)); ?>">
            <?php esc_html_e('بازگشت به فروشگاه', 'erfansanat-pro'); ?>
        </a>
    </p>
</div>
