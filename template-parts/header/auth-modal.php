<?php
/**
 * Fast SMS OTP Login Modal Template Part.
 *
 * Rendered on frontend pages for guests when modal_login is active.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

if (is_user_logged_in()) {
    return;
}

$siteTitle = function_exists('es_opt') ? es_opt('site_title', 'عرفان صنعت اصفهان') : 'عرفان صنعت اصفهان';
$otpDigits = function_exists('es_opt') ? (int) es_opt('sms_otp_digits', 5) : 5;
$uiTitle   = function_exists('es_opt') ? (string) es_opt('sms_ui_title', 'ورود و عضویت') : 'ورود و عضویت';
if (empty($uiTitle)) {
    $uiTitle = 'ورود و عضویت';
}
$uiSubtitle = function_exists('es_opt') ? (string) es_opt('sms_ui_subtitle', 'برای ثبت سفارش یا دریافت استعلام وارد شوید') : 'برای ثبت سفارش یا دریافت استعلام وارد شوید';
if (empty($uiSubtitle)) {
    $uiSubtitle = 'برای ثبت سفارش یا دریافت استعلام وارد شوید';
}
$btnSendText = function_exists('es_opt') ? (string) es_opt('sms_ui_btn_send', 'دریافت کد تایید پیامکی') : 'دریافت کد تایید پیامکی';
if (empty($btnSendText)) {
    $btnSendText = 'دریافت کد تایید پیامکی';
}
$btnVerifyText = function_exists('es_opt') ? (string) es_opt('sms_ui_btn_verify', 'تایید و ورود به حساب کاربری') : 'تایید و ورود به حساب کاربری';
if (empty($btnVerifyText)) {
    $btnVerifyText = 'تایید و ورود به حساب کاربری';
}
?>

<div data-auth-modal="true" id="ese-auth-modal" aria-hidden="true" class="fixed inset-0 z-[100] items-center justify-center p-3 sm:p-4 hidden">
    <!-- Modal Backdrop -->
    <div data-auth-modal-backdrop="true" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity"></div>

    <!-- Modal Dialog Window -->
    <div role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($uiTitle); ?>" style="max-width: 390px; width: 100%;" class="relative z-10 flex w-full max-w-[390px] flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-2xl shadow-slate-900/20 transition-all max-h-[92dvh] overflow-y-auto no-scrollbar">
        
        <!-- Minimal Ghost Close Button (Top-Left for RTL) -->
        <button type="button" data-auth-modal-close="true" aria-label="<?php esc_attr_e('بستن پنجره ورود', 'erfansanat'); ?>" class="absolute top-4 left-4 z-20 grid h-8 w-8 place-items-center rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4" aria-hidden="true">
                <path d="M18 6 6 18"></path>
                <path d="m6 6 12 12"></path>
            </svg>
        </button>

        <!-- Header / Identity (Generous Top Padding) -->
        <div class="px-6 pt-9 pb-2 text-center sm:px-7 sm:pt-10">
            <div class="mx-auto mb-3.5 flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-100/80 shadow-2xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-check">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
            </div>
            <h2 class="text-base sm:text-lg font-black text-slate-900 tracking-tight"><?php echo esc_html($uiTitle); ?></h2>
            <p class="mt-1 text-xs text-slate-500 font-medium leading-relaxed"><?php echo esc_html($uiSubtitle); ?></p>
        </div>

        <!-- Body Form Container -->
        <div id="ese-sms-auth-main" class="px-6 pb-6 sm:px-7 sm:pb-7 space-y-4">
            
            <!-- Dynamic Alert Boxes -->
            <div id="ese-sms-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-800 leading-relaxed text-right"></div>
            <div id="ese-sms-success" class="hidden rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-800 leading-relaxed text-right"></div>

            <!-- Step 1: Mobile Phone Input (100% Right-Aligned Persian) -->
            <div id="ese-sms-step-mobile" class="space-y-4">
                <div class="space-y-1.5 text-right">
                    <label for="ese-sms-mobile" class="block text-xs font-bold text-slate-700">
                        <?php esc_html_e('شماره تلفن همراه', 'erfansanat'); ?>
                    </label>
                    <div class="relative flex items-center">
                        <input
                            type="tel"
                            id="ese-sms-mobile"
                            dir="rtl"
                            inputmode="numeric"
                            maxlength="14"
                            placeholder="۰۹۱۲ ۳۴۵ ۶۷۸۹"
                            autocomplete="tel"
                        />
                        <div class="pointer-events-none absolute left-3.5 flex items-center text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-smartphone text-emerald-600">
                                <rect width="14" height="20" x="5" y="2" rx="2" ry="2"></rect>
                                <path d="M12 18h.01"></path>
                            </svg>
                        </div>
                    </div>
                    <p class="text-[11px] font-medium text-slate-400 text-right">
                        <?php esc_html_e('کد تایید یکبار مصرف به این شماره پیامک خواهد شد.', 'erfansanat'); ?>
                    </p>
                </div>

                <button
                    type="button"
                    id="ese-sms-btn-send"
                    class="group relative inline-flex w-full items-center justify-center gap-2 rounded-xl text-xs sm:text-sm font-black text-white cursor-pointer mt-1"
                >
                    <span class="ese-btn-text"><?php echo esc_html($btnSendText); ?></span>
                    <svg class="ese-btn-spinner hidden h-4 w-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left transition-transform group-hover:-translate-x-1">
                        <path d="m12 19-7-7 7-7"></path>
                        <path d="M19 12H5"></path>
                    </svg>
                </button>
            </div>

            <!-- Step 2: OTP Verification -->
            <div id="ese-sms-step-otp" class="hidden space-y-4">
                <div class="flex items-center justify-between rounded-xl border border-emerald-100 bg-emerald-50/70 px-3.5 py-2.5 text-xs">
                    <div class="flex items-center gap-1.5 font-bold text-emerald-900">
                        <span class="text-slate-500 font-medium text-[11px]">ارسال کد به:</span>
                        <strong id="ese-sms-display-mobile" class="font-mono text-emerald-950 font-black tracking-wide text-xs" dir="ltr"></strong>
                    </div>
                    <button type="button" id="ese-sms-btn-edit-phone" class="flex items-center gap-1 text-[11px] font-black text-emerald-700 hover:text-emerald-900 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                        <span><?php esc_html_e('ویرایش شماره', 'erfansanat'); ?></span>
                    </button>
                </div>

                <div class="space-y-2.5 text-center">
                    <label class="block text-xs font-bold text-slate-700">
                        <?php printf(esc_html__('کد تایید %d رقمی پیامک‌شده را وارد نمایید:', 'erfansanat'), $otpDigits); ?>
                    </label>
                    <div id="ese-otp-inputs-container" class="flex items-center justify-center gap-1.5 sm:gap-2" dir="ltr"></div>
                </div>

                <div class="flex items-center justify-between text-xs px-1">
                    <div id="ese-sms-timer-display" class="font-medium text-slate-500 text-[11.5px]">
                        امکان ارسال مجدد: <span id="ese-sms-timer-countdown" class="font-black font-mono text-emerald-800">--:--</span>
                    </div>
                    <button type="button" id="ese-sms-btn-resend" class="hidden font-black text-emerald-700 hover:text-emerald-900 hover:underline cursor-pointer text-xs">
                        <?php esc_html_e('↺ ارسال مجدد کد تایید', 'erfansanat'); ?>
                    </button>
                </div>

                <button
                    type="button"
                    id="ese-sms-btn-verify"
                    class="group relative inline-flex w-full items-center justify-center gap-2 rounded-xl text-xs sm:text-sm font-black text-white cursor-pointer mt-1"
                >
                    <span class="ese-btn-text"><?php echo esc_html($btnVerifyText); ?></span>
                    <svg class="ese-btn-spinner hidden h-4 w-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </button>
            </div>

            <!-- Trust & Policy Micro-Footer -->
            <div class="pt-4 border-t border-slate-100 text-center space-y-2 mt-2">
                <p class="text-[11px] font-medium text-slate-400 leading-relaxed">
                    ورود شما به سامانه به‌منزله پذیرش <a href="<?php echo esc_url(home_url('/terms/')); ?>" class="text-emerald-700 font-bold hover:underline">قوانین و حریم خصوصی</a> عرفان صنعت است.
                </p>
                <div class="flex items-center justify-center gap-1.5 text-[10.5px] font-semibold text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock text-emerald-600">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span><?php esc_html_e('رمزنگاری امن و حفظ حریم خصوصی • عرفان صنعت اصفهان', 'erfansanat'); ?></span>
                </div>
            </div>

        </div>
    </div>
</div>
