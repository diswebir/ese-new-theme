<?php
/**
 * Proceed to checkout button.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="checkout-button button alt wc-forward">
    <?php esc_html_e('ادامه جهت تسویه', 'erfansanat-pro'); ?>
</a>
