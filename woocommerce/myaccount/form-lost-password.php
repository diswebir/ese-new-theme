<?php
/**
 * Lost password form.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

do_action('woocommerce_before_lost_password_form');
?>
<div class="esp-login">
    <section class="esp-login__col">
        <h2><?php esc_html_e('بازیابی رمز عبور', 'erfansanat-pro'); ?></h2>
        <p class="esp-account-lede"><?php echo esc_html(apply_filters('woocommerce_lost_password_message', __('ایمیل حساب را وارد کنید. لینک بازیابی برایتان ارسال می‌شود.', 'erfansanat-pro'))); ?></p>
        <form method="post" class="woocommerce-ResetPassword lost_reset_password">
            <p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
                <label for="user_login"><?php esc_html_e('ایمیل یا نام کاربری', 'erfansanat-pro'); ?></label>
                <input class="woocommerce-Input woocommerce-Input--text input-text" type="text" name="user_login" id="user_login" autocomplete="username" required />
            </p>
            <div class="clear"></div>
            <?php do_action('woocommerce_lostpassword_form'); ?>
            <p class="woocommerce-form-row form-row">
                <input type="hidden" name="wc_reset_password" value="true" />
                <button type="submit" class="woocommerce-Button button" value="<?php esc_attr_e('ارسال', 'erfansanat-pro'); ?>"><?php esc_html_e('ارسال لینک بازیابی', 'erfansanat-pro'); ?></button>
            </p>
            <?php wp_nonce_field('lost_password', 'woocommerce-lost-password-nonce'); ?>
        </form>
    </section>
</div>
<?php
do_action('woocommerce_after_lost_password_form');
