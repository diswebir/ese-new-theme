<?php
/**
 * Login Form
 *
 * Clean standard WooCommerce Login & Registration template with isolated RTL B2B Portal UI.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.9.0
 */

defined('ABSPATH') || exit;

$enableRegistration = ('yes' === get_option('woocommerce_enable_myaccount_registration'));
$activeTab          = ($enableRegistration && isset($_POST['register'])) ? 'register' : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only selects the visible tab; WooCommerce verifies the login/register nonce
$buttonClass        = function_exists('wc_wp_theme_get_element_class_name') ? wc_wp_theme_get_element_class_name('button') : '';
$siteTitle          = get_bloginfo('name') ?: __('عرفان صنعت اصفهان', 'erfansanat');
$shopUrl            = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
$supportPhone       = function_exists('es_opt') ? (es_opt('myaccount_support_phone', '') ?: es_opt('phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱')) : '۰۳۱-۹۱۰۹۱۰۱۱';
$supportPhoneClean  = function_exists('es_clean_phone') ? es_clean_phone($supportPhone) : preg_replace('/[^0-9+]/', '', $supportPhone);
$supportDesc        = function_exists('es_opt') ? trim((string) es_opt('myaccount_support_desc', '')) : '';
if ($supportDesc === '') {
    $supportDesc = __('در صورت بروز مشکل در ورود با واحد فروش تماس بگیرید.', 'erfansanat');
}
?>

<section class="ese-auth-page relative min-h-screen overflow-hidden">
    <div aria-hidden="true" class="ese-auth-bg pointer-events-none absolute inset-0">
        <div class="ese-auth-bg-glow"></div>
        <div class="light-dot-grid ese-auth-bg-grid"></div>
    </div>

    <div class="ese-auth-container">
        <!-- Back to Home -->
        <div class="ese-auth-breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-white px-4 py-2 text-xs font-extrabold text-slate-700 shadow-xs transition-all hover:border-emerald-300 hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
                <span><?php esc_html_e('صفحه اصلی', 'erfansanat'); ?></span>
            </a>
        </div>

        <!-- WooCommerce Notices -->
        <div class="ese-auth-notices">
            <?php do_action('woocommerce_before_customer_login_form'); ?>
        </div>

        <div class="ese-auth-grid">
            <!-- Brand & B2B Portal Trust Column -->
            <div class="ese-auth-brand-col">
                <div class="ese-auth-badge">
                    <span class="ese-auth-badge-dot" aria-hidden="true"></span>
                    <span><?php esc_html_e('پرتال مشتریان و سازمان‌ها', 'erfansanat'); ?></span>
                </div>

                <div class="ese-auth-headline-wrap">
                    <h1 class="ese-auth-headline">
                        <?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?>
                    </h1>
                    <p class="ese-auth-lead">
                        <?php esc_html_e('داشبورد جامع پیمانکاران، شهرداری‌ها و خریداران سازمانی جهت پیگیری سفارش‌ها، پیش‌فاکتورها و گارانتی محصولات.', 'erfansanat'); ?>
                    </p>
                </div>

                <ul class="ese-auth-benefits">
                    <li class="ese-auth-benefit-item">
                        <span class="ese-auth-benefit-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
                        </span>
                        <div class="ese-auth-benefit-text">
                            <span class="ese-auth-benefit-title"><?php esc_html_e('رهگیری لحظه‌ای سفارش‌ها از خط تولید تا باربری', 'erfansanat'); ?></span>
                        </div>
                    </li>
                    <li class="ese-auth-benefit-item">
                        <span class="ese-auth-benefit-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>
                        </span>
                        <div class="ese-auth-benefit-text">
                            <span class="ese-auth-benefit-title"><?php esc_html_e('دسترسی به نقشه‌های فونداسیون، دیاگرام سیم‌کشی و مدارک مناقصات', 'erfansanat'); ?></span>
                        </div>
                    </li>
                    <li class="ese-auth-benefit-item">
                        <span class="ese-auth-benefit-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                        </span>
                        <div class="ese-auth-benefit-text">
                            <span class="ese-auth-benefit-title"><?php esc_html_e('ثبت شماره سریال و مدیریت ضمانت ۲۴ ماهه تعویض کارخانه', 'erfansanat'); ?></span>
                        </div>
                    </li>
                </ul>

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

            <!-- Auth Form Card Column -->
            <div class="ese-auth-form-col">
                <div id="customer_login" class="u-columns <?php echo $enableRegistration ? 'col2-set' : ''; ?> ese-auth-card overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/40">
                    <?php if ($enableRegistration) : ?>
                        <div class="ese-auth-tabs" role="tablist" aria-label="<?php esc_attr_e('ورود یا ثبت‌نام', 'erfansanat'); ?>">
                            <button
                                type="button"
                                id="tab-btn-login"
                                role="tab"
                                aria-selected="<?php echo $activeTab === 'login' ? 'true' : 'false'; ?>"
                                aria-controls="ese-auth-login-panel"
                                tabindex="<?php echo $activeTab === 'login' ? '0' : '-1'; ?>"
                                data-es-auth-tab="login"
                                class="ese-auth-tab-btn <?php echo $activeTab === 'login' ? 'is-active' : ''; ?>"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                                <span><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></span>
                            </button>
                            <button
                                type="button"
                                id="tab-btn-register"
                                role="tab"
                                aria-selected="<?php echo $activeTab === 'register' ? 'true' : 'false'; ?>"
                                aria-controls="ese-auth-register-panel"
                                tabindex="<?php echo $activeTab === 'register' ? '0' : '-1'; ?>"
                                data-es-auth-tab="register"
                                class="ese-auth-tab-btn <?php echo $activeTab === 'register' ? 'is-active' : ''; ?>"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                                <span><?php esc_html_e('عضویت در سامانه', 'erfansanat'); ?></span>
                            </button>
                        </div>
                    <?php else : ?>
                        <div class="ese-auth-single-header">
                            <div class="ese-auth-single-header-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </div>
                            <div>
                                <h2 class="ese-auth-single-header-title"><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></h2>
                                <p class="ese-auth-single-header-desc"><?php esc_html_e('نام کاربری یا ایمیل سازمانی و کلمه عبور خود را وارد نمایید.', 'erfansanat'); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="ese-auth-card-body ese-auth-panels">
                        <!-- Login Panel -->
                        <div
                            id="ese-auth-login-panel"
                            class="u-column1 col-1 ese-auth-panel <?php echo $activeTab === 'login' ? 'is-active' : 'is-inactive'; ?>"
                            aria-hidden="<?php echo $activeTab === 'login' ? 'false' : 'true'; ?>"
                            <?php echo $activeTab === 'login' ? '' : 'inert'; ?>
                            <?php echo $enableRegistration ? 'role="tabpanel" aria-labelledby="tab-btn-login"' : ''; ?>
                        >
                            <h2 class="sr-only"><?php esc_html_e('فرم ورود به حساب کاربری', 'erfansanat'); ?></h2>

                            <?php if ($enableRegistration) : ?>
                                <div class="ese-auth-panel-head">
                                    <h3 class="ese-auth-panel-title"><?php esc_html_e('خوش آمدید', 'erfansanat'); ?></h3>
                                    <p class="ese-auth-panel-subtitle"><?php esc_html_e('با نام کاربری یا ایمیل سازمانی خود وارد میز کار شوید.', 'erfansanat'); ?></p>
                                </div>
                            <?php endif; ?>

                            <form id="ese-auth-login" class="woocommerce-form woocommerce-form-login login ese-auth-form" method="post" novalidate>
                                <?php do_action('woocommerce_login_form_start'); ?>

                                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ese-auth-field">
                                    <label for="username" class="ese-auth-label">
                                        <?php esc_html_e('نام کاربری یا آدرس ایمیل', 'erfansanat'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                    </label>
                                    <span class="ese-auth-input-wrap">
                                        <span class="ese-auth-input-icon" aria-hidden="true">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        </span>
                                        <input
                                            type="text"
                                            class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input"
                                            name="username"
                                            id="username"
                                            autocomplete="username"
                                            placeholder="example@company.ir"
                                            dir="auto"
                                            value="<?php echo (!empty($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- re-display of the posted value like WooCommerce core form-login.php; esc_attr() on output ?>"
                                            required
                                            aria-required="true"
                                        />
                                    </span>
                                </p>

                                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ese-auth-field">
                                    <label for="password" class="ese-auth-label">
                                        <?php esc_html_e('کلمه عبور', 'erfansanat'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                    </label>
                                    <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                                        <span class="ese-auth-input-icon" aria-hidden="true">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                        </span>
                                        <input
                                            class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input ese-auth-input--has-toggle"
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
                                            aria-pressed="false"
                                            aria-label="<?php esc_attr_e('نمایش کلمه عبور', 'erfansanat'); ?>"
                                            class="ese-auth-password-toggle"
                                        >
                                            <svg class="ese-icon-eye" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <svg class="ese-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path><path d="m2 2 20 20"></path></svg>
                                        </button>
                                    </span>
                                </p>

                                <?php do_action('woocommerce_login_form'); ?>

                                <p class="form-row ese-auth-options-row">
                                    <label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme ese-auth-remember">
                                        <input class="woocommerce-form__input woocommerce-form__input-checkbox ese-auth-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" />
                                        <span><?php esc_html_e('مرا به خاطر بسپار', 'erfansanat'); ?></span>
                                    </label>
                                    <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="woocommerce-LostPassword lost_password ese-auth-lost-link">
                                        <?php esc_html_e('کلمه عبور را فراموش کرده‌اید؟', 'erfansanat'); ?>
                                    </a>
                                </p>

                                <p class="form-row ese-auth-submit-row">
                                    <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
                                    <button
                                        type="submit"
                                        class="woocommerce-button button woocommerce-form-login__submit<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> ese-auth-submit"
                                        name="login"
                                        value="<?php esc_attr_e('Log in', 'woocommerce'); ?>"
                                    >
                                        <span><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></span>
                                        <svg class="ese-auth-submit-arrow" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                    </button>
                                </p>

                                <?php do_action('woocommerce_login_form_end'); ?>
                            </form>

                            <div class="ese-auth-card-footer">
                                <?php if ($enableRegistration) : ?>
                                    <div class="ese-auth-switch-prompt">
                                        <span><?php esc_html_e('حساب کاربری ندارید؟', 'erfansanat'); ?></span>
                                        <button type="button" data-es-auth-switch="register" class="ese-auth-switch-btn">
                                            <?php esc_html_e('عضویت در سامانه', 'erfansanat'); ?>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                <div class="ese-auth-security-note">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path><path d="m9 12 2 2 4-4"></path></svg>
                                    <span><?php esc_html_e('اتصال امن پرتال مشتریان', 'erfansanat'); ?></span>
                                </div>
                            </div>
                        </div>

                        <?php if ($enableRegistration) : ?>
                            <!-- Register Panel -->
                            <div
                                id="ese-auth-register-panel"
                                class="u-column2 col-2 ese-auth-panel <?php echo $activeTab === 'register' ? 'is-active' : 'is-inactive'; ?>"
                                aria-hidden="<?php echo $activeTab === 'register' ? 'false' : 'true'; ?>"
                                <?php echo $activeTab === 'register' ? '' : 'inert'; ?>
                                role="tabpanel"
                                aria-labelledby="tab-btn-register"
                            >
                                <h2 class="sr-only"><?php esc_html_e('فرم ثبت‌نام در سایت', 'erfansanat'); ?></h2>

                                <div class="ese-auth-panel-head">
                                    <h3 class="ese-auth-panel-title"><?php esc_html_e('ایجاد حساب کاربری جدید', 'erfansanat'); ?></h3>
                                    <p class="ese-auth-panel-subtitle"><?php esc_html_e('جهت پیگیری سفارش‌ها، پیش‌فاکتورها و خدمات گارانتی ثبت‌نام کنید.', 'erfansanat'); ?></p>
                                </div>

                                <form id="ese-auth-register" method="post" class="woocommerce-form woocommerce-form-register register ese-auth-form" <?php do_action('woocommerce_register_form_tag'); ?>>
                                    <?php do_action('woocommerce_register_form_start'); ?>

                                    <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
                                        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ese-auth-field">
                                            <label for="reg_username" class="ese-auth-label">
                                                <?php esc_html_e('نام کاربری', 'erfansanat'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                            </label>
                                            <span class="ese-auth-input-wrap">
                                                <span class="ese-auth-input-icon" aria-hidden="true">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                                </span>
                                                <input
                                                    type="text"
                                                    class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input"
                                                    name="username"
                                                    id="reg_username"
                                                    autocomplete="username"
                                                    placeholder="company_username"
                                                    dir="auto"
                                                    value="<?php echo (!empty($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- re-display of the posted value like WooCommerce core form-login.php; esc_attr() on output ?>"
                                                    required
                                                    aria-required="true"
                                                />
                                            </span>
                                        </p>
                                    <?php endif; ?>

                                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ese-auth-field">
                                        <label for="reg_email" class="ese-auth-label">
                                            <?php esc_html_e('آدرس ایمیل', 'erfansanat'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                        </label>
                                        <span class="ese-auth-input-wrap">
                                            <span class="ese-auth-input-icon" aria-hidden="true">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                                            </span>
                                            <input
                                                type="email"
                                                class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input"
                                                name="email"
                                                id="reg_email"
                                                autocomplete="email"
                                                placeholder="name@company.ir"
                                                dir="ltr"
                                                value="<?php echo (!empty($_POST['email']) && is_string($_POST['email'])) ? esc_attr(wp_unslash($_POST['email'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- re-display of the posted value like WooCommerce core form-login.php; esc_attr() on output ?>"
                                                required
                                                aria-required="true"
                                            />
                                        </span>
                                    </p>

                                    <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
                                        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ese-auth-field">
                                            <label for="reg_password" class="ese-auth-label">
                                                <?php esc_html_e('کلمه عبور', 'erfansanat'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                            </label>
                                            <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                                                <span class="ese-auth-input-icon" aria-hidden="true">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                                </span>
                                                <input
                                                    type="password"
                                                    class="woocommerce-Input woocommerce-Input--text input-text ese-auth-input ese-auth-input--has-toggle"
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
                                                    aria-pressed="false"
                                                    aria-label="<?php esc_attr_e('نمایش کلمه عبور', 'erfansanat'); ?>"
                                                    class="ese-auth-password-toggle"
                                                >
                                                    <svg class="ese-icon-eye" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    <svg class="ese-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path><path d="m2 2 20 20"></path></svg>
                                                </button>
                                            </span>
                                        </p>
                                    <?php else : ?>
                                        <p class="ese-auth-info-callout">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg>
                                            <span><?php esc_html_e('لینک تنظیم کلمه عبور جدید به آدرس ایمیل شما ارسال خواهد شد.', 'erfansanat'); ?></span>
                                        </p>
                                    <?php endif; ?>

                                    <?php do_action('woocommerce_register_form'); ?>

                                    <p class="woocommerce-form-row form-row ese-auth-submit-row">
                                        <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                                        <button
                                            type="submit"
                                            class="woocommerce-Button woocommerce-button button<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> woocommerce-form-register__submit ese-auth-submit"
                                            name="register"
                                            value="<?php esc_attr_e('Register', 'woocommerce'); ?>"
                                        >
                                            <span><?php esc_html_e('ثبت‌نام و ایجاد حساب', 'erfansanat'); ?></span>
                                            <svg class="ese-auth-submit-arrow" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                        </button>
                                    </p>

                                    <?php do_action('woocommerce_register_form_end'); ?>
                                </form>

                                <div class="ese-auth-card-footer">
                                    <div class="ese-auth-switch-prompt">
                                        <span><?php esc_html_e('قبلاً ثبت‌نام کرده‌اید؟', 'erfansanat'); ?></span>
                                        <button type="button" data-es-auth-switch="login" class="ese-auth-switch-btn">
                                            <?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?>
                                        </button>
                                    </div>
                                    <div class="ese-auth-security-note">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path><path d="m9 12 2 2 4-4"></path></svg>
                                        <span><?php esc_html_e('ثبت‌نام سریع و امن', 'erfansanat'); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php do_action('woocommerce_after_customer_login_form'); ?>
