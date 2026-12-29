<?php
/**
 * Edit address form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-edit-address.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

$page_title = ('billing' === $load_address) ? esc_html__('ویرایش نشانی صورت‌حساب', 'woocommerce') : esc_html__('ویرایش نشانی تحویل کالا / کارگاه', 'woocommerce');
$page_title = apply_filters('woocommerce_my_account_edit_address_title', $page_title, $load_address);

do_action('woocommerce_before_edit_account_address_form');
?>

<div class="es-edit-address-form space-y-6">

    <?php if (!$load_address) : ?>
        <?php wc_get_template('myaccount/my-address.php'); ?>
    <?php else : ?>

        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <a href="<?php echo esc_url(es_wc_account_url('edit-address')); ?>" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 text-slate-500 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 transition-colors" title="<?php esc_attr_e('بازگشت به نشانی‌ها', 'erfansanat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 rotate-180"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </a>
                <div>
                    <h2 class="text-base font-black text-slate-900 sm:text-lg"><?php echo esc_html($page_title); ?></h2>
                    <p class="text-xs text-slate-500"><?php esc_html_e('اطلاعات این نشانی برای صدور فاکتور و ترخیص بار استفاده می‌گردد', 'erfansanat'); ?></p>
                </div>
            </div>
        </div>

        <form method="post" class="space-y-4" novalidate>

            <div class="woocommerce-address-fields">
                <?php do_action("woocommerce_before_edit_address_form_{$load_address}"); ?>

                <div class="woocommerce-address-fields__field-wrapper grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <?php
                    foreach ($address as $key => $field) {
                        woocommerce_form_field($key, $field, wc_get_post_data_by_key($key, $field['value']));
                    }
                    ?>
                </div>

                <?php do_action("woocommerce_after_edit_address_form_{$load_address}"); ?>

                <div class="pt-4 flex items-center gap-3">
                    <button type="submit" class="woocommerce-button button woocommerce-form-save-address__submit<?php echo esc_attr(function_exists('wc_wp_theme_get_element_class_name') && wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?> inline-flex items-center gap-2 rounded-2xl bg-emerald-700 px-6 py-3 text-xs font-black text-white shadow-sm transition-all hover:bg-emerald-800 cursor-pointer" name="save_address" value="<?php esc_attr_e('Save address', 'woocommerce'); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                        <span><?php esc_html_e('Save address', 'woocommerce'); ?></span>
                    </button>
                    <a href="<?php echo esc_url(es_wc_account_url('edit-address')); ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                        <?php esc_html_e('انصراف', 'erfansanat'); ?>

                    </a>
                    <?php wp_nonce_field('woocommerce-edit_address', 'woocommerce-edit-address-nonce'); ?>
                    <input type="hidden" name="action" value="edit_address" />
                </div>
            </div>

        </form>

    <?php endif; ?>

</div>

<?php do_action('woocommerce_after_edit_account_address_form'); ?>
