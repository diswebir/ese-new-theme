<?php
/**
 * Login Form
 *
 * Clean standard WooCommerce Login & Registration template with RTL styling.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.9.0
 */

if (!defined('ABSPATH')) {
    exit;
}

do_action('woocommerce_before_customer_login_form');

$enableRegistration = ('yes' === get_option('woocommerce_enable_myaccount_registration'));
$activeTab          = ($enableRegistration && isset($_POST['register'])) ? 'register' : 'login';
$buttonClass        = function_exists('wc_wp_theme_get_element_class_name') ? wc_wp_theme_get_element_class_name('button') : '';
$siteTitle          = get_bloginfo('name') ?: __('عرفان صنعت اصفهان', 'erfansanat');
?>

<div class="woocommerce mx-auto max-w-xl px-4 py-8 sm:px-6 lg:py-14">
    <div id="customer_login" class="u-columns <?php echo $enableRegistration ? 'col2-set' : ''; ?> overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/50">
        <?php if ($enableRegistration) : ?>
            <div class="flex border-b border-slate-100 bg-slate-50/70 p-2.5 gap-2 text-center text-xs sm:text-sm font-extrabold" role="tablist" aria-label="<?php esc_attr_e('ورود یا ثبت‌نام', 'erfansanat'); ?>">
                <button
                    type="button"
                    id="tab-btn-login"
                    role="tab"
                    aria-selected="<?php echo $activeTab === 'login' ? 'true' : 'false'; ?>"
                    aria-controls="ese-auth-login-panel"
                    onclick="esSwitchAuthTab('login')"
                    class="flex-1 rounded-2xl py-3 px-4 transition-all duration-200 cursor-pointer <?php echo $activeTab === 'login' ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60'; ?>"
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
                    class="flex-1 rounded-2xl py-3 px-4 transition-all duration-200 cursor-pointer <?php echo $activeTab === 'register' ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/60'; ?>"
                    data-tab="register"
                >
                    <?php esc_html_e('عضویت در سامانه', 'erfansanat'); ?>
                </button>
            </div>
        <?php else : ?>
            <div class="border-b border-slate-100 bg-slate-50/70 p-6 text-center">
                <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-emerald-100/70 text-emerald-800" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </div>
                <h2 class="text-xl font-black text-slate-900"><?php esc_html_e('ورود به حساب کاربری', 'erfansanat'); ?></h2>
                <p class="mt-1 text-xs text-slate-500"><?php echo esc_html(sprintf(__('جهت دسترسی به حساب کاربری در %s وارد شوید.', 'erfansanat'), $siteTitle)); ?></p>
            </div>
        <?php endif; ?>

        <div class="p-6 sm:p-8">
            <div id="ese-auth-login-panel" class="u-column1 col-1 <?php echo $activeTab === 'login' ? '' : 'hidden'; ?>" <?php echo $enableRegistration ? 'role="tabpanel" aria-labelledby="tab-btn-login"' : ''; ?>>
                <h2 class="sr-only"><?php esc_html_e('Login', 'woocommerce'); ?></h2>

                <form id="ese-auth-login" class="woocommerce-form woocommerce-form-login login space-y-4" method="post" novalidate>
                    <?php do_action('woocommerce_login_form_start'); ?>

                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-1.5">
                        <label for="username" class="block text-xs font-bold text-slate-700">
                            <?php esc_html_e('Username or email address', 'woocommerce'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                        </label>
                        <input
                            type="text"
                            class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            name="username"
                            id="username"
                            autocomplete="username"
                            value="<?php echo (!empty($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>"
                            required
                            aria-required="true"
                        />
                    </p>

                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-1.5">
                        <label for="password" class="block text-xs font-bold text-slate-700">
                            <?php esc_html_e('Password', 'woocommerce'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                        </label>
                        <input
                            class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            type="password"
                            name="password"
                            id="password"
                            autocomplete="current-password"
                            required
                            aria-required="true"
                        />
                    </p>

                    <?php do_action('woocommerce_login_form'); ?>

                    <p class="form-row flex items-center justify-between pt-1">
                        <label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                            <input class="woocommerce-form__input woocommerce-form__input-checkbox h-4 w-4 rounded-md border-slate-300 text-emerald-600 focus:ring-emerald-500" name="rememberme" type="checkbox" id="rememberme" value="forever" />
                            <span><?php esc_html_e('Remember me', 'woocommerce'); ?></span>
                        </label>
                        <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="woocommerce-LostPassword lost_password text-[11.5px] font-bold text-emerald-700 hover:underline">
                            <?php esc_html_e('Lost your password?', 'woocommerce'); ?>
                        </a>
                    </p>

                    <p class="form-row pt-2">
                        <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
                        <button
                            type="submit"
                            class="woocommerce-button button woocommerce-form-login__submit<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer"
                            name="login"
                            value="<?php esc_attr_e('Log in', 'woocommerce'); ?>"
                        >
                            <span><?php esc_html_e('Log in', 'woocommerce'); ?></span>
                        </button>
                    </p>

                    <?php do_action('woocommerce_login_form_end'); ?>
                </form>
            </div>

            <?php if ($enableRegistration) : ?>
                <div id="ese-auth-register-panel" class="u-column2 col-2 <?php echo $activeTab === 'register' ? '' : 'hidden'; ?>" role="tabpanel" aria-labelledby="tab-btn-register">
                    <h2 class="sr-only"><?php esc_html_e('Register', 'woocommerce'); ?></h2>

                    <form id="ese-auth-register" method="post" class="woocommerce-form woocommerce-form-register register space-y-4" <?php do_action('woocommerce_register_form_tag'); ?>>
                        <?php do_action('woocommerce_register_form_start'); ?>

                        <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
                            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-1.5">
                                <label for="reg_username" class="block text-xs font-bold text-slate-700">
                                    <?php esc_html_e('Username', 'woocommerce'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                </label>
                                <input
                                    type="text"
                                    class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    name="username"
                                    id="reg_username"
                                    autocomplete="username"
                                    value="<?php echo (!empty($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>"
                                    required
                                    aria-required="true"
                                />
                            </p>
                        <?php endif; ?>

                        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-1.5">
                            <label for="reg_email" class="block text-xs font-bold text-slate-700">
                                <?php esc_html_e('Email address', 'woocommerce'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                            </label>
                            <input
                                type="email"
                                class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                name="email"
                                id="reg_email"
                                autocomplete="email"
                                value="<?php echo (!empty($_POST['email']) && is_string($_POST['email'])) ? esc_attr(wp_unslash($_POST['email'])) : ''; ?>"
                                required
                                aria-required="true"
                            />
                        </p>

                        <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
                            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide space-y-1.5">
                                <label for="reg_password" class="block text-xs font-bold text-slate-700">
                                    <?php esc_html_e('Password', 'woocommerce'); ?>&nbsp;<span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                                </label>
                                <input
                                    type="password"
                                    class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    name="password"
                                    id="reg_password"
                                    autocomplete="new-password"
                                    required
                                    aria-required="true"
                                />
                            </p>
                        <?php else : ?>
                            <p class="text-xs text-slate-500 leading-relaxed"><?php esc_html_e('A link to set a new password will be sent to your email address.', 'woocommerce'); ?></p>
                        <?php endif; ?>

                        <?php do_action('woocommerce_register_form'); ?>

                        <p class="woocommerce-form-row form-row pt-2">
                            <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                            <button
                                type="submit"
                                class="woocommerce-Button woocommerce-button button<?php echo esc_attr($buttonClass ? ' ' . $buttonClass : ''); ?> woocommerce-form-register__submit group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-800 via-emerald-700 to-emerald-800 px-5 py-3.5 text-sm font-black text-white shadow-md transition-all hover:from-emerald-900 hover:to-emerald-900 cursor-pointer"
                                name="register"
                                value="<?php esc_attr_e('Register', 'woocommerce'); ?>"
                            >
                                <span><?php esc_html_e('Register', 'woocommerce'); ?></span>
                            </button>
                        </p>

                        <?php do_action('woocommerce_register_form_end'); ?>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($enableRegistration) : ?>
<script>
function esSwitchAuthTab(tab) {
    var loginPanel = document.getElementById('ese-auth-login-panel');
    var regPanel   = document.getElementById('ese-auth-register-panel');
    var btnLogin   = document.getElementById('tab-btn-login');
    var btnReg     = document.getElementById('tab-btn-register');
    var activeCls  = 'flex-1 rounded-2xl py-3 px-4 transition-all duration-200 bg-emerald-800 text-white shadow-sm cursor-pointer';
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
</script>
<?php endif; ?>

<?php do_action('woocommerce_after_customer_login_form'); ?>
