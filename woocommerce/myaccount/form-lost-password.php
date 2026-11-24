<?php
/**
 * Lost password form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-lost-password.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.2.0
 */

defined('ABSPATH') || exit;
?>

<section class="relative min-h-screen overflow-hidden bg-[#f8faf9] pt-28 pb-16 lg:pt-36 lg:pb-24">
    <div class="mx-auto max-w-xl px-4 sm:px-6">
        <div class="mb-6">
            <?php
            get_template_part('template-parts/common/breadcrumb', null, [
                'items' => [
                    ['label' => 'حساب کاربری', 'url' => function_exists('es_wc_account_url') ? es_wc_account_url() : home_url('/my-account/')],
                    ['label' => 'بازیابی کلمه عبور'],
                ],
            ]);
            ?>
        </div>
        <div class="mb-4">
            <?php do_action('woocommerce_before_lost_password_form'); ?>
        </div>
    </div>

<div class="woocommerce mx-auto max-w-xl px-4 sm:px-6">
    <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/50">

        <!-- Header -->
        <div class="border-b border-slate-100 bg-slate-50/70 p-6 text-center">
            <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-emerald-100/70 text-emerald-800">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <h1 class="text-xl font-black text-slate-900">بازیابی کلمه عبور</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                <?php echo apply_filters('woocommerce_lost_password_message', esc_html__('نام کاربری یا آدرس ایمیل ثبت‌نامی خود را وارد نمایید. پیوند ایجاد کلمه عبور جدید برای شما ارسال خواهد شد.', 'woocommerce')); ?>
            </p>
        </div>

        <div class="p-6 sm:p-8">
            <form method="post" class="woocommerce-ResetPassword lost_reset_password space-y-5">

                <div class="space-y-1.5">
                    <label for="user_login" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('نام کاربری یا ایمیل', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'woocommerce'); ?></span>
                    </label>
                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="user_login" id="user_login" autocomplete="username" required aria-required="true" dir="auto" />
                </div>

                <div class="clear"></div>

                <?php do_action('woocommerce_lostpassword_form'); ?>

                <div class="pt-2">
                    <input type="hidden" name="wc_reset_password" value="true" />
                    <?php wp_nonce_field('lost_password', 'woocommerce-lost-password-nonce'); ?>
                    <button type="submit" class="woocommerce-Button button<?php echo esc_attr(function_exists('wc_wp_theme_get_element_class_name') && wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?> group relative inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-sm font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer" value="<?php esc_attr_e('بازنشانی گذرواژه', 'woocommerce'); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M21 2l-2 2m-1-1l-3 3m2-2l-3 3m2-2l-2 2m-1-1l-3 3m2-2l-3 3"></path><circle cx="7.5" cy="15.5" r="5.5"></circle><path d="m11.5 11.5 6.5-6.5"></path></svg>
                        <span><?php esc_html_e('ارسال لینک بازنشانی گذرواژه', 'woocommerce'); ?></span>
                    </button>
                </div>

                <div class="pt-3 text-center border-t border-slate-100">
                    <a href="<?php echo esc_url(es_wc_account_url()); ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-emerald-700 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 rotate-180"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        <span>بازگشت به فرم ورود</span>
                    </a>
                </div>

            </form>
        </div>

    </div>
</div>
</section>

<?php
do_action('woocommerce_after_lost_password_form');
