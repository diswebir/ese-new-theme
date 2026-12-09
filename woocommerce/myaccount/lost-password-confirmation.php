<?php
/**
 * Lost password confirmation text.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/lost-password-confirmation.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.9.0
 */

defined('ABSPATH') || exit;

$accountUrl        = function_exists('es_wc_account_url') ? es_wc_account_url() : home_url('/my-account/');
$supportPhone      = function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱';
$supportPhoneClean = function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone);
$supportDesc       = function_exists('es_opt') ? trim((string) es_opt('myaccount_support_desc', '')) : '';
if ($supportDesc === '') {
    $supportDesc = __('در صورت بروز مشکل در بازیابی رمز عبور با واحد فروش تماس بگیرید.', 'erfansanat');
}
?>

<section class="ese-auth-page relative min-h-screen overflow-hidden">
    <div aria-hidden="true" class="ese-auth-bg pointer-events-none absolute inset-0">
        <div class="ese-auth-bg-glow"></div>
        <div class="light-dot-grid ese-auth-bg-grid"></div>
    </div>

    <div class="ese-auth-container">
        <div class="ese-auth-breadcrumb">
            <a href="<?php echo esc_url($accountUrl); ?>" class="inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-white px-4 py-2 text-xs font-extrabold text-slate-700 shadow-xs transition-all hover:border-emerald-300 hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
                <span><?php esc_html_e('بازگشت به ورود حساب کاربری', 'erfansanat'); ?></span>
            </a>
        </div>

        <div class="ese-auth-notices">
            <?php wc_print_notice(esc_html__('Password reset email has been sent.', 'woocommerce')); ?>
        </div>

        <div class="ese-auth-grid">
            <div class="ese-auth-brand-col">
                <div class="ese-auth-badge">
                    <span class="ese-auth-badge-dot" aria-hidden="true"></span>
                    <span><?php esc_html_e('بازیابی امن پرتال مشتریان', 'erfansanat'); ?></span>
                </div>

                <div class="ese-auth-headline-wrap">
                    <h1 class="ese-auth-headline">
                        <?php esc_html_e('ایمیل بازنشانی ارسال شد', 'erfansanat'); ?>
                    </h1>
                    <p class="ese-auth-lead">
                        <?php esc_html_e('پیوند امن تنظیم گذرواژه جدید به صندوق ایمیل شما ارسال شده است. لطفاً پوشه ورودی و اسپم ایمیل خود را بررسی نمایید.', 'erfansanat'); ?>
                    </p>
                </div>

                <div class="ese-auth-support-card">
                    <div class="ese-auth-support-info">
                        <span class="ese-auth-support-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        </span>
                        <div>
                            <div class="ese-auth-support-title"><?php esc_html_e('پشتیبانی و راهنمایی بازیابی', 'erfansanat'); ?></div>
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

            <div class="ese-auth-form-col">
                <div class="woocommerce ese-auth-card overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/40">
                    <div class="ese-auth-single-header">
                        <div class="ese-auth-single-header-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                        </div>
                        <div>
                            <h2 class="ese-auth-single-header-title"><?php esc_html_e('بررسی صندوق ایمیل', 'erfansanat'); ?></h2>
                            <p class="ese-auth-single-header-desc"><?php esc_html_e('لینک تنظیم کلمه عبور جدید برایتان ارسال گردید.', 'erfansanat'); ?></p>
                        </div>
                    </div>

                    <div class="ese-auth-card-body space-y-5">
                        <?php do_action('woocommerce_before_lost_password_confirmation_message'); ?>

                        <div class="ese-auth-info-callout">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg>
                            <p class="m-0 leading-relaxed"><?php echo esc_html(apply_filters('woocommerce_lost_password_confirmation_message', esc_html__('A password reset email has been sent to the email address on file for your account, but may take several minutes to show up in your inbox. Please wait at least 10 minutes before attempting another reset.', 'woocommerce'))); ?></p>
                        </div>

                        <?php do_action('woocommerce_after_lost_password_confirmation_message'); ?>

                        <div class="pt-1">
                            <a href="<?php echo esc_url($accountUrl); ?>" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-emerald-700 px-6 py-3.5 text-sm font-extrabold text-white shadow-sm transition-all hover:bg-emerald-800 no-underline">
                                <span><?php esc_html_e('بازگشت به صفحه ورود', 'erfansanat'); ?></span>
                                <svg class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                            </a>
                        </div>

                        <div class="ese-auth-card-footer">
                            <div class="ese-auth-switch-prompt">
                                <span><?php esc_html_e('ایمیل را دریافت نکردید؟', 'erfansanat'); ?></span>
                                <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="ese-auth-switch-btn">
                                    <?php esc_html_e('ارسال مجدد درخواست', 'erfansanat'); ?>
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
