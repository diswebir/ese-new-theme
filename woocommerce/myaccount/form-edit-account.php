<?php
/**
 * Edit account form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-edit-account.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.0.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_edit_account_form');
?>

<div class="es-edit-account-page space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            </span>
            <div>
                <h2 class="text-base font-black text-slate-900 sm:text-lg"><?php esc_html_e('مشخصات و امنیت حساب کاربری', 'erfansanat'); ?></h2>
                <p class="text-xs text-slate-500"><?php esc_html_e('ویرایش نام و نام‌خانوادگی، نام نمایشی، آدرس ایمیل و تغییر کلمه عبور', 'erfansanat'); ?></p>
            </div>
        </div>
    </div>

    <form class="woocommerce-EditAccountForm edit-account space-y-6" action="" method="post" <?php do_action('woocommerce_edit_account_form_tag'); ?>>

        <?php do_action('woocommerce_edit_account_form_start'); ?>

        <!-- Basic User Information -->
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-4">
            <h3 class="text-xs font-black text-slate-500 tracking-wider"><?php esc_html_e('اطلاعات هویتی و ارتباطی', 'erfansanat'); ?></h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="account_first_name" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('نام', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr($user->first_name); ?>" required aria-required="true" />
                </div>

                <div class="space-y-1.5">
                    <label for="account_last_name" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('نام خانوادگی', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr($user->last_name); ?>" required aria-required="true" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div class="space-y-1.5">
                    <label for="account_display_name" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('نام نمایشی در سامانه', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="account_display_name" id="account_display_name" value="<?php echo esc_attr($user->display_name); ?>" required aria-required="true" aria-describedby="account_display_name_description" />
                    <span id="account_display_name_description" class="text-[11px] text-slate-500 block"><?php esc_html_e('این نام در پیشخوان و دیدگاه‌های شما نمایش داده می‌شود.', 'erfansanat'); ?></span>
                </div>

                <div class="space-y-1.5">
                    <label for="account_email" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('آدرس ایمیل رسمی', 'woocommerce'); ?> <span class="required text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <input type="email" class="woocommerce-Input woocommerce-Input--email input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr($user->user_email); ?>" required aria-required="true" dir="ltr" />
                </div>
            </div>

            <?php do_action('woocommerce_edit_account_form_fields'); ?>
        </div>

        <?php
        /**
         * Hook where additional custom fields can be injected.
         */
        do_action('woocommerce_edit_account_form');
        ?>

        <!-- Password Change Card -->
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="grid h-7 w-7 place-items-center rounded-lg bg-amber-50 text-amber-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </span>
                <h3 class="text-xs font-black text-slate-700 tracking-wider"><?php esc_html_e('تغییر کلمه عبور (اختیاری)', 'erfansanat'); ?></h3>
            </div>
            <p class="text-xs text-slate-500"><?php esc_html_e('در صورتی که مایل به تغییر رمز عبور خود نیستید، این بخش را خالی بگذارید.', 'erfansanat'); ?></p>

            <div class="space-y-1.5">
                <label for="password_current" class="text-xs font-bold text-slate-700">
                    <?php esc_html_e('کلمه عبور فعلی', 'woocommerce'); ?>
                </label>
                <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                    <input type="password" class="woocommerce-Input woocommerce-Input--password input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 py-3 pr-4 pl-12 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="password_current" id="password_current" autocomplete="current-password" dir="ltr" />
                    <button
                        type="button"
                        data-es-toggle-password="password_current"
                        aria-pressed="false"
                        aria-label="<?php esc_attr_e('نمایش کلمه عبور', 'erfansanat'); ?>"
                        class="ese-auth-password-toggle"
                    >
                        <svg class="ese-icon-eye" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        <svg class="ese-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path><path d="m2 2 20 20"></path></svg>
                    </button>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div class="space-y-1.5">
                    <label for="password_1" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('کلمه عبور جدید', 'woocommerce'); ?>
                    </label>
                    <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                        <input type="password" class="woocommerce-Input woocommerce-Input--password input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 py-3 pr-4 pl-12 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="password_1" id="password_1" autocomplete="new-password" dir="ltr" />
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
                </div>

                <div class="space-y-1.5">
                    <label for="password_2" class="text-xs font-bold text-slate-700">
                        <?php esc_html_e('تکرار کلمه عبور جدید', 'woocommerce'); ?>
                    </label>
                    <span class="ese-auth-input-wrap ese-auth-input-wrap--password">
                        <input type="password" class="woocommerce-Input woocommerce-Input--password input-text w-full rounded-2xl border border-slate-200 bg-slate-50/50 py-3 pr-4 pl-12 text-sm font-medium text-slate-800 transition-colors focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20" name="password_2" id="password_2" autocomplete="new-password" dir="ltr" />
                        <button
                            type="button"
                            data-es-toggle-password="password_2"
                            aria-pressed="false"
                            aria-label="<?php esc_attr_e('نمایش کلمه عبور', 'erfansanat'); ?>"
                            class="ese-auth-password-toggle"
                        >
                            <svg class="ese-icon-eye" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <svg class="ese-icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path><path d="m2 2 20 20"></path></svg>
                        </button>
                    </span>
                </div>
            </div>
        </div>

        <?php do_action('woocommerce_edit_account_form_end'); ?>

        <div class="pt-2 flex items-center gap-3">
            <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
            <button type="submit" class="woocommerce-Button button woocommerce-Button--primary<?php echo esc_attr(function_exists('wc_wp_theme_get_element_class_name') && wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?> inline-flex items-center gap-2 rounded-2xl bg-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-sm transition-all hover:bg-emerald-800 cursor-pointer" name="save_account_details" value="<?php esc_attr_e('Save changes', 'woocommerce'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                <span><?php esc_html_e('ذخیره تغییرات حساب کاربری', 'erfansanat'); ?></span>
            </button>
            <input type="hidden" name="action" value="save_account_details" />
        </div>

    </form>

</div>

<?php do_action('woocommerce_after_edit_account_form'); ?>
