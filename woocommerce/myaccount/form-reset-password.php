<?php
/**
 * Reset password form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-reset-password.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.2.0
 */

defined('ABSPATH') || exit;

$accountUrl        = function_exists('es_wc_account_url') ? es_wc_account_url() : home_url('/my-account/');
$buttonClass       = function_exists('wc_wp_theme_get_element_class_name') ? wc_wp_theme_get_element_class_name('button') : '';
$supportPhone      = function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱';
$supportPhoneClean = function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone);
$supportDesc       = function_exists('es_opt') ? trim((string) es_opt('myaccount_support_desc', '')) : '';
if ($supportDesc === '') {
    $supportDesc = __('در صورت بروز مشکل در تنظیم گذرواژه جدید با واحد فروش تماس بگیرید.', 'erfansanat');
}
?>

<section class="ese-auth-page relative min-h-screen overflow-hidden">
    <div aria-hidden="true" class="ese-auth-bg pointer-events-none absolute inset-0">
        <div class="ese-auth-bg-glow"></div>
        <div class="light-dot-grid ese-auth-bg-grid"></div>
    </div>

    <div class="ese-auth-container">
        <!-- Back to Account Login -->
        <div class="ese-auth-breadcrumb">
            <a href="<?php echo esc_url($accountUrl); ?>" class="inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-white px-4 py-2 text-xs font-extrabold text-slate-700 shadow-xs transition-all hover:border-emerald-300 hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
                <span><?php esc_html_e('بازگشت به ورود حساب کاربری', 'erfansanat'); ?></span>
            </a>
        </div>

        <!-- WooCommerce Notices -->
        <div class="ese-auth-notices">
            <?php do_action('woocommerce_before_reset_password_form'); ?>
        </div>

        <div class="ese-auth-grid">
            <!-- Brand & Security Guidance Column -->
            <div class="ese-auth-brand-col">
                <div class="ese-auth-badge">
                    <span class="ese-auth-badge-dot" aria-hidden="true"></span>
                    <span><?php esc_html_e('تنظیم گذرواژه امن', 'erfansanat'); ?></span>
                </div>

                <div class="ese-auth-headline-wrap">
                    <h1 class="ese-auth-headline">
                        <?php esc_html_e('تنظیم گذرواژه جدید', 'erfansanat'); ?>
                    </h1>
                    <p class="ese-auth-lead">
                        <?php esc_html_e('کلمه عبور جدیدی با حداقل ۸ کاراکتر و ترکیب حروف و اعداد انتخاب نمایید تا دسترسی شما با امنیت کامل برقرار شود.', 'erfansanat'); ?>
                    </p>
                </div>

                <!-- Factory Support Card -->
                <div class="ese-auth-support-card">
                    <div class="ese-auth-support-info">
                        <span class="ese-auth-support-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        </span>
                        <div>
                            <div class="ese-auth-support-title"><?php esc_html_e('پشتیبانی و راهنمایی ورود', 'erfansanat'); ?></div>
                            <p class="ese-auth-support-desc"><?php echo esc_html($supportDesc); ?></p>
                        </div>
                    </div>
                    <?php if ($supportPhoneClean !== '') : ?>
                        <a href="tel:<?php echo esc_attr($supportPhoneClean); ?>" dir="ltr" class="ese-auth-support-phone">
                            <span><?php echo esc_html($supportPhone); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Reset Password Form Card Column -->
            <div class="ese-auth-form-col">
                <div class="woocommerce ese-auth-card overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/40">
                    <div class="ese-auth-single-header">
                        <div class="ese-auth-single-header-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        </div>
                        <div>
                            <h2 class="ese-auth-single-header-title"><?php esc_html_e('ثبت کلمه عبور جدید', 'erfansanat'); ?></h2>
                            <p class="ese-auth-single-header-desc">
                                <?php echo apply_filters('woocommerce_reset_password_message', esc_html__('گذرواژه جدید خود را در فیلدهای زیر وارد نمایید.', 'woocommerce')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </p>
                        </div>
                    </div>

                    <div class="ese-auth-card-body">
                        <form method="post" class="woocommerce-ResetPassword lost_reset_password ese-auth-form">
                            <p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first ese-auth-field">
                                <label for="password_1" class="ese-auth-label">
                                    <?php esc_html_e('کلمه عبور جدید', 'woocommerce'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                </label>
                                <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                                    <span class="ese-auth-input-icon" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    </span>
                                    <input
                                        type="password"
                                        class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input ese-auth-input--has-toggle"
                                        name="password_1"
                                        id="password_1"
                                        autocomplete="new-password"
                                        placeholder="••••••••"
                                        required
                                        aria-required="true"
                                        dir="ltr"
                                    />
                                    <button
                                        type="button"
                                        data-es-toggle-password="password_1"
                                        aria-pressed="false"
                                        aria-label="<?php esc_attr_e('نمایش کلمه عبور', 'erfansanat'); ?>"
                                        class="ese-auth-password-toggle"
                                    >
                                        <svg class="ese-icon-eye" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <svg class="ese-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path><path d="m2 2 20 20"></path></svg>
                                    </button>
                                </span>
                            </p>

                            <p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last ese-auth-field">
                                <label for="password_2" class="ese-auth-label">
                                    <?php esc_html_e('تکرار کلمه عبور جدید', 'woocommerce'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                </label>
                                <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                                    <span class="ese-auth-input-icon" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    </span>
                                    <input
                                        type="password"
                                        class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input ese-auth-input--has-toggle"
                                        name="password_2"
                                        id="password_2"
                                        autocomplete="new-password"
                                        placeholder="••••••••"
                                        required
                                        aria-required="true"
                                        dir="ltr"
                                    />
                                    <button
                                        type="button"
                                        data-es-toggle-password="password_2"
                                        aria-pressed="false"
                                        aria-label="<?php esc_attr_e('نمایش تکرار کلمه عبور', 'erfansanat'); ?>"
                                        class="ese-auth-password-toggle"
                                    >
                                        <svg class="ese-icon-eye" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <svg class="ese-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path><path d="m2 2 20 20"></path></svg>
                                    </button>
                                </span>
                            </p>

                            <input type="hidden" name="reset_key" value="<?php echo esc_attr($args['key'] ?? ''); ?>" />
                            <input type="hidden" name="reset_login" value="<?php echo esc_attr($args['login'] ?? ''); ?>" />

                            <div class="clear"></div>

                            <?php do_action('woocommerce_resetpassword_form'); ?>

                            <p class="form-row ese-auth-submit-row">
                                <input type="hidden" name="wc_reset_password" value="true" />
                                <?php wp_nonce_field('reset_password', 'woocommerce-reset-password-nonce'); ?>
                                <button
                                    type="submit"
                                    class="woocommerce-Button button<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> ese-auth-submit"
                                    value="<?php esc_attr_e('ذخیره کلمه عبور جدید', 'woocommerce'); ?>"
                                >
                                    <span><?php esc_html_e('ذخیره و ورود به سامانه', 'woocommerce'); ?></span>
                                    <svg class="ese-auth-submit-arrow" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                </button>
                            </p>
                        </form>

                        <div class="ese-auth-card-footer">
                            <div class="ese-auth-switch-prompt">
                                <span><?php esc_html_e('بازگشت به صفحه اصلی پرتال:', 'erfansanat'); ?></span>
                                <a href="<?php echo esc_url($accountUrl); ?>" class="ese-auth-switch-btn">
                                    <?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?>
                                </a>
                            </div>
                            <div class="ese-auth-security-note">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path><path d="m9 12 2 2 4-4"></path></svg>
                                <span><?php esc_html_e('اتصال امن پرتال مشتریان', 'erfansanat'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
do_action('woocommerce_after_reset_password_form');
