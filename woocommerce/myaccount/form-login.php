<?php
/**
 * Login and Registration Form Template.
 * Fully supports 3 distinct modern SMS OTP layouts powered by IPPanel Edge API,
 * with style-specific dynamic configurations, security hardening, and optional classic fallback.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_customer_login_form');

$smsEnabled         = function_exists('es_is_on') ? es_is_on('sms_enabled', true) : true;
$forceMobileOnly    = function_exists('es_is_on') ? es_is_on('sms_force_mobile_only', true) : true;
$loginStyle         = function_exists('es_opt') ? (string) es_opt('sms_login_style', 'style-modern-card') : 'style-modern-card';

// Global UI Texts (Title and Buttons fall back to safe text if empty)
$uiTitle            = function_exists('es_opt') ? (string) es_opt('sms_ui_title') : '';
if (empty($uiTitle)) {
    $uiTitle = 'ورود و عضویت در سامانه عرفان صنعت';
}

$uiSubtitle         = function_exists('es_opt') ? (string) es_opt('sms_ui_subtitle') : '';
$btnSendText        = function_exists('es_opt') ? (string) es_opt('sms_ui_btn_send') : '';
if (empty($btnSendText)) {
    $btnSendText = 'دریافت کد تایید پیامکی';
}
$btnVerifyText      = function_exists('es_opt') ? (string) es_opt('sms_ui_btn_verify') : '';
if (empty($btnVerifyText)) {
    $btnVerifyText = 'ورود به حساب کاربری';
}
$enableRegistration = ('yes' === get_option('woocommerce_enable_myaccount_registration'));

// Style 1: Modern Card Specific Options (If cleared in options, omitted completely)
$style1Badge          = function_exists('es_opt') ? (string) es_opt('sms_style1_badge') : '';
$style1FooterNote     = function_exists('es_opt') ? (string) es_opt('sms_style1_footer_note') : '';
$style1ShowGuarantee  = function_exists('es_is_on') ? es_is_on('sms_style1_show_guarantee', true) : true;

// Style 2: Split-Screen Editorial Specific Options
$splitImage         = function_exists('es_opt') ? (string) es_opt('sms_split_image', '') : '';
if (empty($splitImage)) {
    $splitImage = function_exists('es_asset') ? es_asset('images/light-tunnel.jpg') : '';
}
$splitQuote         = function_exists('es_opt') ? (string) es_opt('sms_split_quote') : '';
$splitAuthor        = function_exists('es_opt') ? (string) es_opt('sms_split_author') : '';
$splitStat1         = function_exists('es_opt') ? (string) es_opt('sms_split_stat1') : '';
$splitStat2         = function_exists('es_opt') ? (string) es_opt('sms_split_stat2') : '';

// Style 3: Executive Architectural Canvas Specific Options
$style3Tagline      = function_exists('es_opt') ? (string) es_opt('sms_style3_header_tagline') : '';
$style3Trust1       = function_exists('es_opt') ? (string) es_opt('sms_style3_trust1') : '';
$style3Trust2       = function_exists('es_opt') ? (string) es_opt('sms_style3_trust2') : '';
$style3Trust3       = function_exists('es_opt') ? (string) es_opt('sms_style3_trust3') : '';

// Container sizing based on layout
$containerClass = 'max-w-xl';
if ($loginStyle === 'style-split-editorial') {
    $containerClass = 'max-w-6xl';
} elseif ($loginStyle === 'style-brand-banner' || $loginStyle === 'style-cyber-dark') {
    $containerClass = 'max-w-5xl';
}
?>

<div class="woocommerce mx-auto px-4 py-8 sm:px-6 lg:py-14 <?php echo esc_attr($containerClass); ?>">

    <?php if ($smsEnabled) : ?>
        <div id="ese-sms-auth-main">

            <?php if ($loginStyle === 'style-split-editorial') : ?>
                <!-- ===================================================================
                     STYLE 2: SPLIT-SCREEN EDITORIAL GLASS
                     =================================================================== -->
                <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-2xl shadow-slate-200/60 grid lg:grid-cols-12 min-h-[580px]">
                    <!-- Left Side: Editorial Brand Photography & Credentials -->
                    <div class="relative hidden lg:flex lg:col-span-5 flex-col justify-between p-8 text-white overflow-hidden bg-emerald-950">
                        <img src="<?php echo esc_url($splitImage); ?>" alt="عرفان صنعت اصفهان" class="absolute inset-0 h-full w-full object-cover opacity-35 mix-blend-overlay" />
                        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950 via-emerald-950/80 to-emerald-900/40"></div>

                        <div class="relative z-10 space-y-4">
                            <div class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-1.5 backdrop-blur-md border border-white/10 text-xs font-black tracking-wide text-emerald-300">
                                <span>شرکت دانش‌بنیان عرفان صنعت</span>
                            </div>
                            <h2 class="text-2xl font-black leading-snug">تولیدکننده پیشرفته‌ترین المان‌ها و تجهیزات نورپردازی ایران</h2>
                        </div>

                        <?php if (!empty($splitQuote) || !empty($splitStat1) || !empty($splitStat2)) : ?>
                            <div class="relative z-10 space-y-6">
                                <?php if (!empty($splitQuote)) : ?>
                                    <blockquote class="rounded-2xl border border-white/10 bg-white/5 p-4 text-xs leading-6 text-slate-200 backdrop-blur-sm">
                                        "<?php echo esc_html($splitQuote); ?>"
                                        <?php if (!empty($splitAuthor)) : ?>
                                            <div class="mt-2 text-[11px] font-bold text-emerald-300">— <?php echo esc_html($splitAuthor); ?></div>
                                        <?php endif; ?>
                                    </blockquote>
                                <?php endif; ?>

                                <?php if (!empty($splitStat1) || !empty($splitStat2)) : ?>
                                    <div class="grid grid-cols-2 gap-3 border-t border-white/10 pt-4 text-center">
                                        <?php if (!empty($splitStat1)) : ?>
                                            <div class="rounded-xl bg-white/5 p-2.5 backdrop-blur-xs">
                                                <div class="text-xs font-black text-amber-400"><?php echo esc_html($splitStat1); ?></div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($splitStat2)) : ?>
                                            <div class="rounded-xl bg-white/5 p-2.5 backdrop-blur-xs">
                                                <div class="text-xs font-black text-emerald-400"><?php echo esc_html($splitStat2); ?></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Right Side: Clean Modern Form -->
                    <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
                        <div class="mb-6">
                            <span class="inline-block rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-black text-emerald-800 mb-2">سامانه احراز هویت ایمن مشتریان</span>
                            <h1 class="text-2xl font-black text-slate-900"><?php echo esc_html($uiTitle); ?></h1>
                            <?php if (!empty($uiSubtitle)) : ?>
                                <p class="mt-1 text-xs text-slate-500"><?php echo esc_html($uiSubtitle); ?></p>
                            <?php endif; ?>
                        </div>

                        <!-- Alerts -->
                        <div id="ese-sms-error" class="hidden mb-4 rounded-2xl border border-rose-200 bg-rose-50/80 p-4 text-xs font-bold text-rose-800 leading-relaxed text-right"></div>
                        <div id="ese-sms-success" class="hidden mb-4 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs font-bold text-emerald-800 leading-relaxed text-right"></div>

                        <!-- Step 1: Mobile -->
                        <div id="ese-sms-step-mobile" class="space-y-4">
                            <div class="space-y-2 text-right">
                                <label for="ese-sms-mobile" class="text-xs font-bold text-slate-700 block">
                                    شماره تلفن همراه <span class="text-rose-500">*</span>
                                </label>
                                <div class="ese-phone-group">
                                    <div class="ese-phone-prefix">
                                        <span class="ese-phone-flag">🇮🇷</span>
                                        <span class="ese-phone-dialcode">+۹۸</span>
                                    </div>
                                    <input
                                        type="tel"
                                        id="ese-sms-mobile"
                                        name="ese_mobile"
                                        dir="ltr"
                                        maxlength="14"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        autocomplete="tel"
                                        placeholder="09123456789"
                                        class="ese-phone-input"
                                        required
                                    />
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    شماره همراه را با ۰ یا بدون ۰ وارد نمایید (مثال: ۰۹۱۲۱۲۳۴۵۶۷ یا ۹۱۲۱۲۳۴۵۶۷).
                                </p>
                            </div>

                            <button
                                type="button"
                                id="ese-sms-btn-send"
                                class="group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3.5 text-sm font-black text-white shadow-lg shadow-emerald-900/20 transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                            >
                                <span class="ese-btn-spinner hidden">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </span>
                                <span class="ese-btn-text"><?php echo esc_html($btnSendText); ?></span>
                            </button>
                        </div>

                        <!-- Step 2: OTP -->
                        <div id="ese-sms-step-otp" class="hidden space-y-5">
                            <div class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs">
                                <div class="flex items-center gap-2 font-bold text-emerald-900">
                                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-700 text-white text-[11px]">✓</span>
                                    <span>کد تایید به: <strong id="ese-sms-display-mobile" class="font-mono text-emerald-950 font-black"></strong></span>
                                </div>
                                <button type="button" id="ese-sms-btn-edit-phone" class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer">ویرایش</button>
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-slate-700 block text-center">کد تایید پیامکی را وارد فرمایید:</label>
                                <div id="ese-otp-inputs-container" class="flex items-center justify-center gap-2 sm:gap-3" dir="ltr"></div>
                            </div>

                            <div class="text-center text-xs">
                                <div id="ese-sms-timer-display" class="font-bold text-slate-500">
                                    ارسال مجدد تا <span id="ese-sms-timer-countdown" class="font-black font-mono text-emerald-800 text-sm">--:--</span>
                                </div>
                                <button type="button" id="ese-sms-btn-resend" class="hidden font-black text-emerald-700 hover:underline cursor-pointer">↺ ارسال مجدد کد تایید</button>
                            </div>

                            <button
                                type="button"
                                id="ese-sms-btn-verify"
                                class="group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3.5 text-sm font-black text-white shadow-lg shadow-emerald-900/20 transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                            >
                                <span class="ese-btn-spinner hidden">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </span>
                                <span class="ese-btn-text"><?php echo esc_html($btnVerifyText); ?></span>
                            </button>
                        </div>

                        <?php if (!$forceMobileOnly) : ?>
                            <div class="mt-6 border-t border-slate-100 pt-4 text-center">
                                <button type="button" id="ese-auth-fallback-toggle" class="text-xs font-bold text-slate-500 hover:text-emerald-800 transition-colors cursor-pointer">
                                    ورود با نام کاربری و کلمه عبور سنتی &larr;
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($loginStyle === 'style-brand-banner' || $loginStyle === 'style-cyber-dark') : ?>
                <!-- ===================================================================
                     STYLE 3: EXECUTIVE ARCHITECTURAL CANVAS (LIGHT LUXURY)
                     =================================================================== -->
                <div class="ese-style3-wrapper grid lg:grid-cols-12 min-h-[580px]">
                    <!-- Left Column: Light Slate Executive Showcase (5 cols on Desktop) -->
                    <div class="hidden lg:flex lg:col-span-5 ese-style3-sidebar">
                        <div class="space-y-4">
                            <div class="inline-flex items-center gap-2 rounded-xl bg-emerald-100/90 px-3 py-1.5 border border-emerald-200 text-[11px] font-black text-emerald-900 w-fit">
                                <span class="text-xs">🏛️</span>
                                <span>شرکت دانش‌بنیان عرفان صنعت</span>
                            </div>
                            <h2 class="text-xl font-black text-slate-900 leading-snug">
                                پرتال تخصصی کارفرمایان و پروژه‌های روشنایی و صنعتی
                            </h2>
                            <?php if (!empty($style3Tagline)) : ?>
                                <p class="text-xs text-slate-600 leading-6">
                                    <?php echo esc_html($style3Tagline); ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <!-- 3 Feature / Trust Cards -->
                        <div class="space-y-3.5 my-6">
                            <?php if (!empty($style3Trust1)) : ?>
                                <div class="ese-style3-feature-card">
                                    <div class="ese-style3-icon-badge">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                    </div>
                                    <div>
                                        <div class="text-xs font-black text-slate-800 leading-5"><?php echo esc_html($style3Trust1); ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($style3Trust2)) : ?>
                                <div class="ese-style3-feature-card">
                                    <div class="ese-style3-icon-badge">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                    </div>
                                    <div>
                                        <div class="text-xs font-black text-slate-800 leading-5"><?php echo esc_html($style3Trust2); ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($style3Trust3)) : ?>
                                <div class="ese-style3-feature-card">
                                    <div class="ese-style3-icon-badge">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                    </div>
                                    <div>
                                        <div class="text-xs font-black text-slate-800 leading-5"><?php echo esc_html($style3Trust3); ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Bottom Credentials & Hotline -->
                        <div class="pt-4 border-t border-slate-200/90 text-[11px] text-slate-500 space-y-2">
                            <div class="flex items-center gap-2 font-bold text-slate-700">
                                <span>🛡️</span>
                                <span>گواهینامه ISO 9001:2015 و شناسه ملی سامانه ستاد</span>
                            </div>
                            <div class="text-[10.5px] font-medium text-slate-500">
                                پشتیبانی مهندسی و پروژه‌ها: <span class="font-bold text-emerald-800" dir="ltr">031-91091011</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Clean Premium Auth Form (7 cols) -->
                    <div class="lg:col-span-7 p-6 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                        <div class="mb-6">
                            <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-black text-emerald-800 border border-emerald-200/80 mb-3 w-fit">
                                <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>احراز هویت متمرکز مشتریان</span>
                            </div>
                            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                                <?php echo esc_html($uiTitle); ?>
                            </h1>
                            <?php if (!empty($uiSubtitle)) : ?>
                                <p class="mt-2 text-xs sm:text-sm text-slate-500 leading-relaxed"><?php echo esc_html($uiSubtitle); ?></p>
                            <?php endif; ?>
                        </div>

                        <!-- Alerts -->
                        <div id="ese-sms-error" class="hidden mb-4 rounded-2xl border border-rose-200 bg-rose-50/80 p-4 text-xs font-bold text-rose-800 leading-relaxed text-right"></div>
                        <div id="ese-sms-success" class="hidden mb-4 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs font-bold text-emerald-800 leading-relaxed text-right"></div>

                        <!-- Step 1: Mobile -->
                        <div id="ese-sms-step-mobile" class="space-y-5">
                            <div class="space-y-2 text-right">
                                <label for="ese-sms-mobile" class="text-xs font-bold text-slate-700 block">
                                    شماره تلفن همراه <span class="text-rose-500">*</span>
                                </label>
                                <div class="ese-phone-group">
                                    <div class="ese-phone-prefix">
                                        <span class="ese-phone-flag">🇮🇷</span>
                                        <span class="ese-phone-dialcode">+۹۸</span>
                                    </div>
                                    <input
                                        type="tel"
                                        id="ese-sms-mobile"
                                        name="ese_mobile"
                                        dir="ltr"
                                        maxlength="14"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        autocomplete="tel"
                                        placeholder="09123456789"
                                        class="ese-phone-input"
                                        required
                                    />
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    شماره را با ۰ یا بدون ۰ وارد نمایید (مثال: ۰۹۱۲۱۲۳۴۵۶۷ یا ۹۱۲۱۲۳۴۵۶۷).
                                </p>
                            </div>

                            <button
                                type="button"
                                id="ese-sms-btn-send"
                                class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-6 py-4 text-sm font-black text-white shadow-lg shadow-emerald-900/20 transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                            >
                                <span class="ese-btn-spinner hidden">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </span>
                                <span class="ese-btn-text"><?php echo esc_html($btnSendText); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 transition-transform group-hover:-translate-x-1"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                            </button>
                        </div>

                        <!-- Step 2: OTP -->
                        <div id="ese-sms-step-otp" class="hidden space-y-6">
                            <div class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs">
                                <div class="flex items-center gap-2 font-bold text-emerald-900">
                                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-700 text-white text-[11px]">✓</span>
                                    <span>کد ارسال شده به:</span>
                                    <strong id="ese-sms-display-mobile" class="font-mono text-emerald-950 font-black"></strong>
                                </div>
                                <button type="button" id="ese-sms-btn-edit-phone" class="text-xs font-bold text-emerald-700 hover:text-emerald-900 hover:underline cursor-pointer">ویرایش شماره</button>
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-slate-700 block text-center">کد تایید پیامک‌شده را وارد فرمایید:</label>
                                <div id="ese-otp-inputs-container" class="flex items-center justify-center gap-2 sm:gap-3" dir="ltr"></div>
                            </div>

                            <div class="text-center text-xs">
                                <div id="ese-sms-timer-display" class="font-bold text-slate-500">
                                    امکان ارسال مجدد کد تا <span id="ese-sms-timer-countdown" class="font-black font-mono text-emerald-800 text-sm">--:--</span> دیگر
                                </div>
                                <button type="button" id="ese-sms-btn-resend" class="hidden font-black text-emerald-700 hover:text-emerald-900 hover:underline cursor-pointer">↺ ارسال مجدد کد تایید</button>
                            </div>

                            <button
                                type="button"
                                id="ese-sms-btn-verify"
                                class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-6 py-4 text-sm font-black text-white shadow-lg shadow-emerald-900/20 transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                            >
                                <span class="ese-btn-spinner hidden">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </span>
                                <span class="ese-btn-text"><?php echo esc_html($btnVerifyText); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                            </button>
                        </div>

                        <?php if (!$forceMobileOnly) : ?>
                            <div class="mt-6 border-t border-slate-100 pt-4 text-center">
                                <button type="button" id="ese-auth-fallback-toggle" class="text-xs font-bold text-slate-500 hover:text-emerald-800 transition-colors cursor-pointer">
                                    ورود با نام کاربری و کلمه عبور سنتی &larr;
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else : ?>
                <!-- ===================================================================
                     STYLE 1: MODERN INDUSTRIAL CARD (DEFAULT)
                     =================================================================== -->
                <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/50">
                    <!-- Header Banner -->
                    <div class="border-b border-slate-100 bg-slate-50/70 p-6 sm:p-7 text-center">
                        <?php if (!empty($style1Badge)) : ?>
                            <span class="inline-block rounded-full bg-emerald-100/80 px-3 py-1 text-[11px] font-black text-emerald-900 mb-3 border border-emerald-200">
                                <?php echo esc_html($style1Badge); ?>
                            </span>
                        <?php endif; ?>
                        <div class="mx-auto mb-3.5 grid h-13 w-13 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md shadow-emerald-700/20">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
                        </div>
                        <h1 class="text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html($uiTitle); ?></h1>
                        <?php if (!empty($uiSubtitle)) : ?>
                            <p class="mt-1.5 text-xs font-medium text-slate-500 leading-relaxed"><?php echo esc_html($uiSubtitle); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="p-6 sm:p-8 space-y-5">
                        <!-- Alerts -->
                        <div id="ese-sms-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50/80 p-4 text-xs font-bold text-rose-800 leading-relaxed text-right"></div>
                        <div id="ese-sms-success" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs font-bold text-emerald-800 leading-relaxed text-right"></div>

                        <!-- Step 1: Mobile -->
                        <div id="ese-sms-step-mobile" class="space-y-5">
                            <div class="space-y-2 text-right">
                                <label for="ese-sms-mobile" class="text-xs font-bold text-slate-700 block">
                                    شماره تلفن همراه <span class="text-rose-500">*</span>
                                </label>
                                <div class="ese-phone-group">
                                    <div class="ese-phone-prefix">
                                        <span class="ese-phone-flag">🇮🇷</span>
                                        <span class="ese-phone-dialcode">+۹۸</span>
                                    </div>
                                    <input
                                        type="tel"
                                        id="ese-sms-mobile"
                                        name="ese_mobile"
                                        dir="ltr"
                                        maxlength="14"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        autocomplete="tel"
                                        placeholder="09123456789"
                                        class="ese-phone-input"
                                        required
                                    />
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    شماره همراه را با ۰ یا بدون ۰ وارد نمایید (مثال: ۰۹۱۲۱۲۳۴۵۶۷ یا ۹۱۲۱۲۳۴۵۶۷).
                                </p>
                            </div>

                            <button
                                type="button"
                                id="ese-sms-btn-send"
                                class="group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3.5 text-sm font-black text-white shadow-lg shadow-emerald-900/20 transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                            >
                                <span class="ese-btn-spinner hidden">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                                <span class="ese-btn-text"><?php echo esc_html($btnSendText); ?></span>
                            </button>
                        </div>

                        <!-- Step 2: OTP -->
                        <div id="ese-sms-step-otp" class="hidden space-y-6">
                            <div class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs">
                                <div class="flex items-center gap-2 font-bold text-emerald-900">
                                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-700 text-white text-[11px]">✓</span>
                                    <span>کد ارسال شده به:</span>
                                    <strong id="ese-sms-display-mobile" class="font-mono text-emerald-950 font-black"></strong>
                                </div>
                                <button type="button" id="ese-sms-btn-edit-phone" class="text-xs font-bold text-emerald-700 hover:text-emerald-900 hover:underline cursor-pointer">ویرایش شماره</button>
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-slate-700 block text-center">کد تایید پیامک‌شده را وارد فرمایید:</label>
                                <div id="ese-otp-inputs-container" class="flex items-center justify-center gap-2 sm:gap-3" dir="ltr"></div>
                            </div>

                            <div class="text-center text-xs">
                                <div id="ese-sms-timer-display" class="font-bold text-slate-500">
                                    امکان ارسال مجدد کد تا <span id="ese-sms-timer-countdown" class="font-black font-mono text-emerald-800 text-sm">--:--</span> دیگر
                                </div>
                                <button type="button" id="ese-sms-btn-resend" class="hidden font-black text-emerald-700 hover:text-emerald-900 hover:underline cursor-pointer">↺ ارسال مجدد کد تایید</button>
                            </div>

                            <button
                                type="button"
                                id="ese-sms-btn-verify"
                                class="group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3.5 text-sm font-black text-white shadow-lg shadow-emerald-900/20 transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                            >
                                <span class="ese-btn-spinner hidden">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                                <span class="ese-btn-text"><?php echo esc_html($btnVerifyText); ?></span>
                            </button>
                        </div>

                        <?php if ($style1ShowGuarantee) : ?>
                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3 text-center text-xs font-bold text-emerald-900">
                                <span>🛡️ ۲۴ ماه گارانتی طلایی تعویض قطعات و پشتیبانی رسمی کارخانه عرفان صنعت</span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($style1FooterNote)) : ?>
                            <p class="text-[11px] text-center text-slate-400 leading-relaxed"><?php echo esc_html($style1FooterNote); ?></p>
                        <?php endif; ?>

                        <?php if (!$forceMobileOnly) : ?>
                            <div class="border-t border-slate-100 pt-4 text-center">
                                <button type="button" id="ese-auth-fallback-toggle" class="text-xs font-bold text-slate-500 hover:text-emerald-800 transition-colors cursor-pointer">
                                    ورود با نام کاربری و کلمه عبور سنتی &larr;
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    <?php endif; ?>

    <!-- ===================================================================
         CLASSIC WOOCOMMERCE FORM (PASSWORD BASED)
         Only accessible when force mobile-only is false or SMS disabled.
         =================================================================== -->
    <?php if (!$forceMobileOnly || !$smsEnabled) : ?>
        <div id="ese-auth-classic-fallback" class="<?php echo $smsEnabled ? 'hidden' : ''; ?>">
            <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/50">
                <?php if ($enableRegistration) : ?>
                    <div class="flex border-b border-slate-100 bg-slate-50/70 p-2.5 gap-2 text-center text-xs sm:text-sm font-extrabold">
                        <button type="button" id="tab-btn-login" onclick="esSwitchAuthTab('login')" class="flex-1 rounded-2xl py-3 px-4 transition-all duration-200 bg-emerald-800 text-white shadow-sm cursor-pointer" data-tab="login">
                            ورود به حساب کاربری
                        </button>
                        <button type="button" id="tab-btn-register" onclick="esSwitchAuthTab('register')" class="flex-1 rounded-2xl py-3 px-4 transition-all duration-200 text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60 cursor-pointer" data-tab="register">
                            عضویت در سامانه
                        </button>
                    </div>
                <?php else : ?>
                    <div class="border-b border-slate-100 bg-slate-50/70 p-6 text-center">
                        <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-emerald-100/70 text-emerald-800">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        </div>
                        <h2 class="text-xl font-black text-slate-900">ورود با کلمه عبور</h2>
                        <p class="mt-1 text-xs text-slate-500">جهت دسترسی به پنل مدیریت یا حساب کاربری وارد شوید</p>
                    </div>
                <?php endif; ?>

                <div class="p-6 sm:p-8">
                    <!-- Login Form -->
                    <form id="ese-auth-login" class="woocommerce-form woocommerce-form-login login space-y-4" method="post">
                        <?php do_action('woocommerce_login_form_start'); ?>

                        <div class="space-y-1.5">
                            <label for="username" class="text-xs font-bold text-slate-700">
                                <?php esc_html_e('Username or email address', 'woocommerce'); ?> <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="username" id="username" autocomplete="username" value="<?php echo (!empty($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>" required />
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="password" class="text-xs font-bold text-slate-700">
                                    <?php esc_html_e('Password', 'woocommerce'); ?> <span class="text-rose-500">*</span>
                                </label>
                                <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="text-[11.5px] font-bold text-emerald-700 hover:underline">
                                    <?php esc_html_e('Lost your password?', 'woocommerce'); ?>
                                </a>
                            </div>
                            <input class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" type="password" name="password" id="password" autocomplete="current-password" required />
                        </div>

                        <?php do_action('woocommerce_login_form'); ?>

                        <div class="flex items-center justify-between pt-1">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                                <input class="woocommerce-form__input woocommerce-form__input-checkbox h-4 w-4 rounded-md border-slate-300 text-emerald-600 focus:ring-emerald-500" name="rememberme" type="checkbox" id="rememberme" value="forever" />
                                <span><?php esc_html_e('Remember me', 'woocommerce'); ?></span>
                            </label>
                        </div>

                        <div class="pt-2">
                            <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
                            <button type="submit" class="woocommerce-button woocommerce-form-login__submit group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer" name="login" value="<?php esc_attr_e('Log in', 'woocommerce'); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                                <span>ورود با رمز عبور</span>
                            </button>
                        </div>

                        <?php do_action('woocommerce_login_form_end'); ?>
                    </form>

                    <?php if ($enableRegistration) : ?>
                        <!-- Register Form -->
                        <form id="ese-auth-register" class="woocommerce-form woocommerce-form-register register space-y-4 hidden" method="post" <?php do_action('woocommerce_register_form_tag'); ?>>
                            <?php do_action('woocommerce_register_form_start'); ?>

                            <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
                                <div class="space-y-1.5">
                                    <label for="reg_username" class="text-xs font-bold text-slate-700">
                                        <?php esc_html_e('Username', 'woocommerce'); ?> <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="username" id="reg_username" autocomplete="username" value="<?php echo (!empty($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>" required />
                                </div>
                            <?php endif; ?>

                            <div class="space-y-1.5">
                                <label for="reg_email" class="text-xs font-bold text-slate-700">
                                    <?php esc_html_e('Email address', 'woocommerce'); ?> <span class="text-rose-500">*</span>
                                </label>
                                <input type="email" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="email" id="reg_email" autocomplete="email" value="<?php echo (!empty($_POST['email'])) ? esc_attr(wp_unslash($_POST['email'])) : ''; ?>" required />
                            </div>

                            <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
                                <div class="space-y-1.5">
                                    <label for="reg_password" class="text-xs font-bold text-slate-700">
                                        <?php esc_html_e('Password', 'woocommerce'); ?> <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="password" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="password" id="reg_password" autocomplete="new-password" required />
                                </div>
                            <?php else : ?>
                                <p class="text-xs text-slate-500 leading-relaxed"><?php esc_html_e('A link to set a new password will be sent to your email address.', 'woocommerce'); ?></p>
                            <?php endif; ?>

                            <?php do_action('woocommerce_register_form'); ?>

                            <div class="pt-2">
                                <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                                <button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3.5 text-sm font-black text-white shadow-md transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer" name="register" value="<?php esc_attr_e('Register', 'woocommerce'); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                                    <span>عضویت در سایت</span>
                                </button>
                            </div>

                            <?php do_action('woocommerce_register_form_end'); ?>
                        </form>
                    <?php endif; ?>

                    <?php if ($smsEnabled) : ?>
                        <div class="mt-4 border-t border-slate-100 pt-4 text-center">
                            <button type="button" onclick="document.getElementById('ese-auth-classic-fallback').classList.add('hidden');document.getElementById('ese-sms-auth-main').classList.remove('hidden');" class="text-xs font-bold text-emerald-800 hover:underline cursor-pointer">
                                &rarr; بازگشت به ورود با کد تایید پیامکی (OTP)
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<script>
function esSwitchAuthTab(tab) {
    var loginForm = document.getElementById('ese-auth-login');
    var regForm = document.getElementById('ese-auth-register');
    var btnLogin = document.getElementById('tab-btn-login');
    var btnReg = document.getElementById('tab-btn-register');

    if (tab === 'login') {
        if (loginForm) loginForm.classList.remove('hidden');
        if (regForm) regForm.classList.add('hidden');
        if (btnLogin) {
            btnLogin.className = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 bg-emerald-800 text-white shadow-sm cursor-pointer';
        }
        if (btnReg) {
            btnReg.className = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60 cursor-pointer';
        }
    } else {
        if (loginForm) loginForm.classList.add('hidden');
        if (regForm) regForm.classList.remove('hidden');
        if (btnReg) {
            btnReg.className = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 bg-emerald-800 text-white shadow-sm cursor-pointer';
        }
        if (btnLogin) {
            btnLogin.className = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60 cursor-pointer';
        }
    }
}
</script>

<?php do_action('woocommerce_after_customer_login_form'); ?>
