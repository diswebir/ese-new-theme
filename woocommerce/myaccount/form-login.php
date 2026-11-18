<?php
/**
 * Login / register — RTL account forms.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Support\Options;

do_action('woocommerce_before_customer_login_form');

$reg = 'yes' === get_option('woocommerce_enable_myaccount_registration');
$loginTitle = Options::string('account.login_title', __('ورود به حساب', 'erfansanat-pro'));
$regTitle   = Options::string('account.register_title', __('ثبت‌نام', 'erfansanat-pro'));
$regNote    = Options::string('account.register_note');
?>
<div class="esp-login<?php echo $reg ? ' esp-login--split' : ''; ?>" id="customer_login">
    <section class="esp-login__col">
        <h2><?php echo esc_html($loginTitle !== '' ? $loginTitle : __('ورود به حساب', 'erfansanat-pro')); ?></h2>
        <form class="woocommerce-form woocommerce-form-login login" method="post">
            <?php do_action('woocommerce_login_form_start'); ?>
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="username"><?php esc_html_e('ایمیل یا نام کاربری', 'erfansanat-pro'); ?>&nbsp;<span class="required">*</span></label>
                <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" value="<?php echo (!empty($_POST['username'])) ? esc_attr(wp_unslash((string) $_POST['username'])) : ''; ?>" required />
            </p>
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="password"><?php esc_html_e('رمز عبور', 'erfansanat-pro'); ?>&nbsp;<span class="required">*</span></label>
                <input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required />
            </p>
            <?php do_action('woocommerce_login_form'); ?>
            <p class="form-row esp-login__actions">
                <label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
                    <input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" />
                    <span><?php esc_html_e('مرا به خاطر بسپار', 'erfansanat-pro'); ?></span>
                </label>
                <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
                <button type="submit" class="woocommerce-button button woocommerce-form-login__submit" name="login" value="<?php esc_attr_e('ورود', 'erfansanat-pro'); ?>">
                    <?php esc_html_e('ورود', 'erfansanat-pro'); ?>
                </button>
            </p>
            <p class="woocommerce-LostPassword lost_password">
                <a href="<?php echo esc_url(wp_lostpassword_url()); ?>"><?php esc_html_e('رمز عبور را فراموش کرده‌اید؟', 'erfansanat-pro'); ?></a>
            </p>
            <?php do_action('woocommerce_login_form_end'); ?>
        </form>
    </section>

    <?php if ($reg) : ?>
        <section class="esp-login__col">
            <h2><?php echo esc_html($regTitle !== '' ? $regTitle : __('ثبت‌نام', 'erfansanat-pro')); ?></h2>
            <?php if ($regNote !== '') : ?>
                <p class="esp-account-lede"><?php echo esc_html($regNote); ?></p>
            <?php endif; ?>
            <form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action('woocommerce_register_form_tag'); ?>>
                <?php do_action('woocommerce_register_form_start'); ?>
                <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                        <label for="reg_username"><?php esc_html_e('نام کاربری', 'erfansanat-pro'); ?>&nbsp;<span class="required">*</span></label>
                        <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo (!empty($_POST['username'])) ? esc_attr(wp_unslash((string) $_POST['username'])) : ''; ?>" required />
                    </p>
                <?php endif; ?>
                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="reg_email"><?php esc_html_e('ایمیل', 'erfansanat-pro'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo (!empty($_POST['email'])) ? esc_attr(wp_unslash((string) $_POST['email'])) : ''; ?>" required />
                </p>
                <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                        <label for="reg_password"><?php esc_html_e('رمز عبور', 'erfansanat-pro'); ?>&nbsp;<span class="required">*</span></label>
                        <input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required />
                    </p>
                <?php else : ?>
                    <p><?php esc_html_e('رمز عبور به ایمیل شما ارسال می‌شود.', 'erfansanat-pro'); ?></p>
                <?php endif; ?>
                <?php do_action('woocommerce_register_form'); ?>
                <p class="woocommerce-form-row form-row">
                    <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                    <button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit" name="register" value="<?php esc_attr_e('ثبت‌نام', 'erfansanat-pro'); ?>">
                        <?php esc_html_e('ثبت‌نام', 'erfansanat-pro'); ?>
                    </button>
                </p>
                <?php do_action('woocommerce_register_form_end'); ?>
            </form>
        </section>
    <?php endif; ?>
</div>
<?php
do_action('woocommerce_after_customer_login_form');
