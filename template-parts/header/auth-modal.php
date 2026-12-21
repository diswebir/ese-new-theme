<?php
/**
 * Authentication Modal Component
 * Standard WordPress / WooCommerce login modal (SMS/OTP handled externally by plugin if needed).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$wcActive     = class_exists('WooCommerce') && function_exists('wc_get_page_permalink');
$myAccountUrl = $wcActive ? wc_get_page_permalink('myaccount') : wp_login_url();
$formAction   = $wcActive ? ($myAccountUrl ?: wp_login_url()) : wp_login_url();
$logoUrl      = function_exists('es_opt') ? (string) es_opt('logo_image', '') : '';
if (empty($logoUrl) && function_exists('es_asset')) {
    $logoUrl = es_asset('images/ese-logo.svg');
}
$siteTitle    = get_bloginfo('name') ?: __('عرفان صنعت اصفهان', 'erfansanat');
$allowReg     = $wcActive && ('yes' === get_option('woocommerce_enable_myaccount_registration'));
?>

<div
    data-auth-modal="true"
    id="ese-auth-modal"
    aria-hidden="true"
    class="fixed inset-0 z-[100] items-center justify-center p-3 sm:p-4 hidden"
>
    <div data-auth-modal-backdrop="true" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity"></div>

    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="ese-auth-modal-title"
        class="relative z-10 w-full max-w-[440px] overflow-hidden rounded-3xl bg-white shadow-2xl border border-slate-200 transition-all"
    >
        <button
            type="button"
            data-auth-modal-close="true"
            aria-label="<?php esc_attr_e('بستن پنجره ورود', 'erfansanat'); ?>"
            class="absolute top-4 left-4 z-20 grid h-8 w-8 place-items-center rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
        >
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>

        <div class="p-6 sm:p-8 text-center">
            <div class="mx-auto mb-5 flex justify-center">
                <?php if (!empty($logoUrl)) : ?>
                    <img
                        src="<?php echo esc_url($logoUrl); ?>"
                        alt="<?php echo esc_attr($siteTitle); ?>"
                        width="135"
                        height="44"
                        class="h-11 w-auto object-contain"
                    />
                <?php else : ?>
                    <span class="text-base font-black text-emerald-900"><?php echo esc_html($siteTitle); ?></span>
                <?php endif; ?>
            </div>

            <div class="space-y-1.5 mb-6">
                <p id="ese-auth-modal-title" role="heading" aria-level="2" class="text-lg font-black text-slate-900 sm:text-xl">
                    <?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?>
                </p>
                <p class="text-xs leading-relaxed text-slate-500">
                    <?php esc_html_e('جهت دسترسی به پنل کاربری و سفارش‌ها، مشخصات خود را وارد کنید.', 'erfansanat'); ?>
                </p>
            </div>

            <form action="<?php echo esc_url($formAction); ?>" method="post" class="space-y-4 text-right">
                <div class="space-y-1.5">
                    <label for="ese-modal-username" class="block text-xs font-bold text-slate-700">
                        <?php esc_html_e('نام کاربری یا نشانی ایمیل', 'erfansanat'); ?>
                        <span class="text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="ese-modal-username"
                        name="<?php echo $wcActive ? 'username' : 'log'; ?>"
                        autocomplete="username"
                        required
                        aria-required="true"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    />
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="ese-modal-password" class="block text-xs font-bold text-slate-700">
                            <?php esc_html_e('رمز عبور', 'erfansanat'); ?>
                            <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="text-[11px] font-bold text-emerald-700 hover:underline">
                            <?php esc_html_e('فراموشی رمز عبور؟', 'erfansanat'); ?>
                        </a>
                    </div>
                    <input
                        type="password"
                        id="ese-modal-password"
                        name="<?php echo $wcActive ? 'password' : 'pwd'; ?>"
                        autocomplete="current-password"
                        required
                        aria-required="true"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    />
                </div>

                <?php if ($wcActive) : ?>
                    <?php do_action('woocommerce_login_form'); ?>
                <?php endif; ?>

                <div class="flex items-center justify-between pt-1">
                    <label for="ese-modal-rememberme" class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                        <input
                            type="checkbox"
                            id="ese-modal-rememberme"
                            name="rememberme"
                            value="forever"
                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span><?php esc_html_e('مرا به خاطر بسپار', 'erfansanat'); ?></span>
                    </label>
                </div>

                <?php if ($wcActive) : ?>
                    <input type="hidden" name="woocommerce-login-nonce" value="<?php echo esc_attr(wp_create_nonce('woocommerce-login')); ?>" />
                    <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'] ?? '/'))); ?>" />
                    <button
                        type="submit"
                        name="login"
                        value="<?php esc_attr_e('Log in', 'woocommerce'); ?>"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3 text-sm font-black text-white shadow-md transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                    >
                        <span><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></span>
                    </button>
                <?php else : ?>
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url(home_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'] ?? '/')))); ?>" />
                    <button
                        type="submit"
                        name="wp-submit"
                        value="<?php esc_attr_e('Log In', 'erfansanat'); ?>"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3 text-sm font-black text-white shadow-md transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                    >
                        <span><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></span>
                    </button>
                <?php endif; ?>
            </form>

            <?php if ($wcActive) : ?>
                <div class="mt-4 pt-3 border-t border-slate-100 text-center">
                    <a href="<?php echo esc_url($myAccountUrl); ?>" class="text-xs font-bold text-slate-600 hover:text-emerald-800 transition-colors">
                        <?php echo esc_html($allowReg ? __('حساب کاربری ندارید؟ ثبت‌نام در صفحه عضویت', 'erfansanat') : __('ورود از طریق صفحه حساب کاربری', 'erfansanat')); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
