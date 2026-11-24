<?php
/**
 * Login Form
 *
 * Clean standard WooCommerce Login & Registration template with RTL B2B Portal styling.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.9.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$enableRegistration = ('yes' === get_option('woocommerce_enable_myaccount_registration'));
$activeTab          = ($enableRegistration && isset($_POST['register'])) ? 'register' : 'login';
$buttonClass        = function_exists('wc_wp_theme_get_element_class_name') ? wc_wp_theme_get_element_class_name('button') : '';
$siteTitle          = get_bloginfo('name') ?: __('عرفان صنعت اصفهان', 'erfansanat');
$shopUrl            = function_exists('es_wc_shop_url') ? es_wc_shop_url() : home_url('/shop/');
$supportPhone       = function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱';
$supportPhoneClean  = function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone);
?>

<section class="relative min-h-screen overflow-hidden bg-[#f8faf9] pt-28 pb-16 lg:pt-36 lg:pb-24">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.09), transparent 60%)"></div>
        <div class="light-dot-grid absolute inset-0 opacity-50"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <div class="mb-6">
            <?php
            get_template_part('template-parts/common/breadcrumb', null, [
                'items' => [
                    ['label' => 'فروشگاه تجهیزات', 'url' => $shopUrl],
                    ['label' => 'ورود به حساب کاربری'],
                ],
            ]);
            ?>
        </div>

        <!-- WooCommerce Notices -->
        <div class="mb-6">
            <?php do_action('woocommerce_before_customer_login_form'); ?>
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
            <!-- Brand & B2B Portal Trust Column -->
            <div class="space-y-6 lg:col-span-5 lg:pt-2">
                <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-extrabold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                    <span>پرتال مشتریان و سازمان‌ها</span>
                </div>

                <div>
                    <h1 class="text-2xl font-black leading-snug tracking-tight text-slate-950 sm:text-3xl">
                        ورود به میز کار اختصاصی
                        <span class="text-emerald-700"><?php echo esc_html($siteTitle); ?></span>
                    </h1>
                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        داشبورد جامع پیمانکاران، شهرداری‌ها و خریداران سازمانی جهت پیگیری سفارش‌ها، پیش‌فاکتورها و گارانتی محصولات.
                    </p>
                </div>

                <ul class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                    <li class="flex items-start gap-3 text-xs font-bold leading-6 text-slate-700">
                        <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                        </span>
                        <span>رهگیری لحظه‌ای سفارش‌های ووکامرس از خط تولید تا باربری</span>
                    </li>
                    <li class="flex items-start gap-3 text-xs font-bold leading-6 text-slate-700">
                        <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                        </span>
                        <span>دسترسی به نقشه‌های فونداسیون، دیاگرام سیم‌کشی و مدارک مناقصات</span>
                    </li>
                    <li class="flex items-start gap-3 text-xs font-bold leading-6 text-slate-700">
                        <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                        </span>
                        <span>ثبت شماره سریال و مدیریت ضمانت ۲۴ ماهه تعویض کارخانه</span>
                    </li>
                </ul>

                <!-- Factory Support Card -->
                <div class="rounded-3xl border border-emerald-100 bg-emerald-50/60 p-5">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-black text-emerald-950">پشتیبانی و راهنمایی ورود</div>
                            <p class="mt-1 text-[11px] font-medium text-slate-600">در صورت بروز مشکل در ورود با واحد فروش تماس بگیرید.</p>
                        </div>
                        <a href="tel:<?php echo esc_attr($supportPhoneClean); ?>" dir="ltr" class="inline-flex shrink-0 items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-xs font-black text-emerald-800 border border-emerald-200/80 shadow-2xs transition-colors hover:bg-emerald-700 hover:text-white">
                            <span><?php echo esc_html($supportPhone); ?></span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Auth Form Card Column -->
            <div class="lg:col-span-7">
                <div id="customer_login" class="u-columns <?php echo $enableRegistration ? 'col2-set' : ''; ?> overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/40">
                    <?php if ($enableRegistration) : ?>
                        <div class="flex gap-2 border-b border-slate-100 bg-[#f8faf9] p-2.5 text-center text-xs sm:text-sm font-extrabold" role="tablist" aria-label="<?php esc_attr_e('ورود یا ثبت‌نام', 'erfansanat'); ?>">
                            <button
                                type="button"
                                id="tab-btn-login"
                                role="tab"
                                aria-selected="<?php echo $activeTab === 'login' ? 'true' : 'false'; ?>"
                                aria-controls="ese-auth-login-panel"
                                onclick="esSwitchAuthTab('login')"
                                class="flex-1 rounded-2xl py-3 px-4 transition-all duration-200 cursor-pointer <?php echo $activeTab === 'login' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60'; ?>"
                                data-tab="login"
                            >
                                <?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?>
                            </button>
                            <button
                                type="button"
                                id="tab-btn-register"
                                role="tab"
                                aria-selected="<?php echo $activeTab === 'register' ? 'true' : 'false'; ?>"
                                aria-controls="ese-auth-register-panel"
                                onclick="esSwitchAuthTab('register')"
                                class="flex-1 rounded-2xl py-3 px-4 transition-all duration-200 cursor-pointer <?php echo $activeTab === 'register' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60'; ?>"
                                data-tab="register"
                            >
                                <?php esc_html_e('عضویت در سامانه', 'erfansanat'); ?>
                            </button>
                        </div>
                    <?php else : ?>
                        <div class="flex items-center gap-3.5 border-b border-slate-100 bg-[#f8faf9] px-6 py-5 sm:px-8">
                            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-100/80 text-emerald-800" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-black text-slate-900 sm:text-lg"><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></h2>
                                <p class="text-xs text-slate-500 mt-0.5"><?php esc_html_e('نام کاربری یا ایمیل سازمانی و کلمه عبور خود را وارد نمایید.', 'erfansanat'); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="p-6 sm:p-8 lg:p-10">
                        <!-- Login Panel -->
                        <div id="ese-auth-login-panel" class="u-column1 col-1 <?php echo $activeTab === 'login' ? '' : 'hidden'; ?>" <?php echo $enableRegistration ? 'role="tabpanel" aria-labelledby="tab-btn-login"' : ''; ?>>
                            <h2 class="sr-only"><?php esc_html_e('Login', 'woocommerce'); ?></h2>

                            <form id="ese-auth-login" class="woocommerce-form woocommerce-form-login login space-y-5" method="post" novalidate>
                                <?php do_action('woocommerce_login_form_start'); ?>

                                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-2">
                                    <label for="username" class="block text-xs font-extrabold text-slate-700">
                                        <?php esc_html_e('نام کاربری یا آدرس ایمیل', 'erfansanat'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                    </label>
                                    <input
                                        type="text"
                                        class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-[#f8faf9] px-4 py-3.5 text-sm font-medium text-slate-900 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                        name="username"
                                        id="username"
                                        autocomplete="username"
                                        placeholder="example@company.ir"
                                        dir="auto"
                                        value="<?php echo (!empty($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>"
                                        required
                                        aria-required="true"
                                    />
                                </p>

                                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-2">
                                    <label for="password" class="block text-xs font-extrabold text-slate-700">
                                        <?php esc_html_e('کلمه عبور', 'erfansanat'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                    </label>
                                    <span class="relative block">
                                        <input
                                            class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-[#f8faf9] px-4 py-3.5 pl-12 text-sm font-medium text-slate-900 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            type="password"
                                            name="password"
                                            id="password"
                                            autocomplete="current-password"
                                            placeholder="••••••••"
                                            dir="ltr"
                                            required
                                            aria-required="true"
                                        />
                                        <button
                                            type="button"
                                            data-es-toggle-password="password"
                                            aria-label="نمایش یا مخفی‌سازی کلمه عبور"
                                            class="absolute inset-y-0 left-3 my-auto grid h-8 w-8 place-items-center rounded-xl text-slate-400 transition-colors hover:bg-slate-200/60 hover:text-slate-700 cursor-pointer"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </button>
                                    </span>
                                </p>

                                <?php do_action('woocommerce_login_form'); ?>

                                <p class="form-row flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                                        <input class="woocommerce-form__input woocommerce-form__input-checkbox h-4 w-4 rounded-md border-slate-300 text-emerald-700 focus:ring-emerald-500" name="rememberme" type="checkbox" id="rememberme" value="forever" />
                                        <span><?php esc_html_e('مرا به خاطر بسپار', 'erfansanat'); ?></span>
                                    </label>
                                    <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="woocommerce-LostPassword lost_password text-xs font-bold text-emerald-700 hover:text-emerald-900 hover:underline">
                                        <?php esc_html_e('کلمه عبور را فراموش کرده‌اید؟', 'erfansanat'); ?>
                                    </a>
                                </p>

                                <p class="form-row pt-2">
                                    <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
                                    <button
                                        type="submit"
                                        class="woocommerce-button button woocommerce-form-login__submit<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-emerald-700 px-6 py-4 text-sm font-black text-white shadow-xs transition-all hover:bg-emerald-800 cursor-pointer"
                                        name="login"
                                        value="<?php esc_attr_e('Log in', 'woocommerce'); ?>"
                                    >
                                        <span><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                    </button>
                                </p>

                                <?php do_action('woocommerce_login_form_end'); ?>
                            </form>
                        </div>

                        <?php if ($enableRegistration) : ?>
                            <!-- Register Panel -->
                            <div id="ese-auth-register-panel" class="u-column2 col-2 <?php echo $activeTab === 'register' ? '' : 'hidden'; ?>" role="tabpanel" aria-labelledby="tab-btn-register">
                                <h2 class="sr-only"><?php esc_html_e('Register', 'woocommerce'); ?></h2>

                                <form id="ese-auth-register" method="post" class="woocommerce-form woocommerce-form-register register space-y-5" <?php do_action('woocommerce_register_form_tag'); ?>>
                                    <?php do_action('woocommerce_register_form_start'); ?>

                                    <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
                                        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-2">
                                            <label for="reg_username" class="block text-xs font-extrabold text-slate-700">
                                                <?php esc_html_e('نام کاربری', 'erfansanat'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                            </label>
                                            <input
                                                type="text"
                                                class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-[#f8faf9] px-4 py-3.5 text-sm font-medium text-slate-900 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                name="username"
                                                id="reg_username"
                                                autocomplete="username"
                                                dir="auto"
                                                value="<?php echo (!empty($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>"
                                                required
                                                aria-required="true"
                                            />
                                        </p>
                                    <?php endif; ?>

                                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-2">
                                        <label for="reg_email" class="block text-xs font-extrabold text-slate-700">
                                            <?php esc_html_e('آدرس ایمیل', 'erfansanat'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                        </label>
                                        <input
                                            type="email"
                                            class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-[#f8faf9] px-4 py-3.5 text-sm font-medium text-slate-900 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            name="email"
                                            id="reg_email"
                                            autocomplete="email"
                                            placeholder="name@company.ir"
                                            dir="ltr"
                                            value="<?php echo (!empty($_POST['email']) && is_string($_POST['email'])) ? esc_attr(wp_unslash($_POST['email'])) : ''; ?>"
                                            required
                                            aria-required="true"
                                        />
                                    </p>

                                    <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
                                        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-2">
                                            <label for="reg_password" class="block text-xs font-extrabold text-slate-700">
                                                <?php esc_html_e('کلمه عبور', 'erfansanat'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                            </label>
                                            <span class="relative block">
                                                <input
                                                    type="password"
                                                    class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-[#f8faf9] px-4 py-3.5 pl-12 text-sm font-medium text-slate-900 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                                    name="password"
                                                    id="reg_password"
                                                    autocomplete="new-password"
                                                    placeholder="••••••••"
                                                    dir="ltr"
                                                    required
                                                    aria-required="true"
                                                />
                                                <button
                                                    type="button"
                                                    data-es-toggle-password="reg_password"
                                                    aria-label="نمایش یا مخفی‌سازی کلمه عبور"
                                                    class="absolute inset-y-0 left-3 my-auto grid h-8 w-8 place-items-center rounded-xl text-slate-400 transition-colors hover:bg-slate-200/60 hover:text-slate-700 cursor-pointer"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                </button>
                                            </span>
                                        </p>
                                    <?php else : ?>
                                        <p class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-3.5 text-xs font-medium leading-6 text-slate-600">
                                            <?php esc_html_e('لینک تنظیم کلمه عبور جدید به آدرس ایمیل شما ارسال خواهد شد.', 'erfansanat'); ?>
                                        </p>
                                    <?php endif; ?>

                                    <?php do_action('woocommerce_register_form'); ?>

                                    <p class="woocommerce-form-row form-row pt-2">
                                        <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                                        <button
                                            type="submit"
                                            class="woocommerce-Button woocommerce-button button<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> woocommerce-form-register__submit inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-emerald-700 px-6 py-4 text-sm font-black text-white shadow-xs transition-all hover:bg-emerald-800 cursor-pointer"
                                            name="register"
                                            value="<?php esc_attr_e('Register', 'woocommerce'); ?>"
                                        >
                                            <span><?php esc_html_e('ثبت‌نام و ایجاد حساب', 'erfansanat'); ?></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                        </button>
                                    </p>

                                    <?php do_action('woocommerce_register_form_end'); ?>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    var toggles = document.querySelectorAll('[data-es-toggle-password]');
    for (var i = 0; i < toggles.length; i++) {
        toggles[i].addEventListener('click', function() {
            var targetId = this.getAttribute('data-es-toggle-password');
            var input = document.getElementById(targetId);
            if (!input) return;
            input.type = (input.type === 'password') ? 'text' : 'password';
        });
    }
})();
<?php if ($enableRegistration) : ?>
function esSwitchAuthTab(tab) {
    var loginPanel = document.getElementById('ese-auth-login-panel');
    var regPanel   = document.getElementById('ese-auth-register-panel');
    var btnLogin   = document.getElementById('tab-btn-login');
    var btnReg     = document.getElementById('tab-btn-register');
    var activeCls  = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 bg-emerald-700 text-white shadow-xs cursor-pointer';
    var idleCls    = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60 cursor-pointer';

    if (tab === 'login') {
        if (loginPanel) loginPanel.classList.remove('hidden');
        if (regPanel) regPanel.classList.add('hidden');
        if (btnLogin) { btnLogin.className = activeCls; btnLogin.setAttribute('aria-selected', 'true'); }
        if (btnReg) { btnReg.className = idleCls; btnReg.setAttribute('aria-selected', 'false'); }
    } else {
        if (loginPanel) loginPanel.classList.add('hidden');
        if (regPanel) regPanel.classList.remove('hidden');
        if (btnReg) { btnReg.className = activeCls; btnReg.setAttribute('aria-selected', 'true'); }
        if (btnLogin) { btnLogin.className = idleCls; btnLogin.setAttribute('aria-selected', 'false'); }
    }
}
<?php endif; ?>
</script>

<?php do_action('woocommerce_after_customer_login_form'); ?>
