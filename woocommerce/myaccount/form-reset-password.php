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

do_action('woocommerce_before_reset_password_form');
?>

<div class="woocommerce mx-auto max-w-xl px-4 py-10 sm:px-6 lg:py-16">
    <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/50">

        <!-- Header -->
        <div class="border-b border-slate-100 bg-slate-50/70 p-6 text-center">
            <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-emerald-100/70 text-emerald-800">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <h1 class="text-xl font-black text-slate-900">تنظیم گذرواژه جدید</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                <?php echo apply_filters('woocommerce_reset_password_message', esc_html__('گذرواژه جدید خود را در فیلدهای زیر وارد نمایید.', 'woocommerce')); ?>
            </p>
        </div>

        <div class="p-6 sm:p-8">
            <form method="post" class="woocommerce-ResetPassword lost_reset_password space-y-5">

                <div class="space-y-1.5">
                    <label for="password_1" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('کلمه عبور جدید', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                    </label>
                    <input type="password" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="password_1" id="password_1" autocomplete="new-password" required aria-required="true" dir="ltr" />
                </div>

                <div class="space-y-1.5">
                    <label for="password_2" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('تکرار کلمه عبور جدید', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                    </label>
                    <input type="password" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="password_2" id="password_2" autocomplete="new-password" required aria-required="true" dir="ltr" />
                </div>

                <input type="hidden" name="reset_key" value="<?php echo esc_attr($args['key'] ?? ''); ?>" />
                <input type="hidden" name="reset_login" value="<?php echo esc_attr($args['login'] ?? ''); ?>" />

                <div class="clear"></div>

                <?php do_action('woocommerce_resetpassword_form'); ?>

                <div class="pt-2">
                    <input type="hidden" name="wc_reset_password" value="true" />
                    <?php wp_nonce_field('reset_password', 'woocommerce-reset-password-nonce'); ?>
                    <button type="submit" class="woocommerce-Button button<?php echo esc_attr(function_exists('wc_wp_theme_get_element_class_name') && wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?> group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer" value="<?php esc_attr_e('ذخیره کلمه عبور جدید', 'woocommerce'); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                        <span><?php esc_html_e('ذخیره و ورود به سامانه', 'woocommerce'); ?></span>
                    </button>
                </div>

            </form>
        </div>

    </div>
</div>

<?php
do_action('woocommerce_after_reset_password_form');
