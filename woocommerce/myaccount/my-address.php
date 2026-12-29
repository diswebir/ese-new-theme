<?php
/**
 * My Addresses
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-address.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.4.0
 */

defined('ABSPATH') || exit;

$customer_id = get_current_user_id();

$shipToBillingOnly = function_exists('wc_ship_to_billing_address_only') ? wc_ship_to_billing_address_only() : false;
$shippingEnabled   = function_exists('wc_shipping_enabled') ? wc_shipping_enabled() : false;

if (!$shipToBillingOnly && $shippingEnabled) {
    $get_addresses = apply_filters(
        'woocommerce_my_account_get_addresses',
        [
            'billing'  => __('صورت‌حساب و صدور فاکتور', 'woocommerce'),
            'shipping' => __('نشانی تحویل کالا / کارگاه پروژه', 'woocommerce'),
        ],
        $customer_id
    );
} else {
    $get_addresses = apply_filters(
        'woocommerce_my_account_get_addresses',
        [
            'billing' => __('صورت‌حساب و صدور فاکتور', 'woocommerce'),
        ],
        $customer_id
    );
}
?>

<div class="es-addresses-page space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
            </span>
            <div>
                <h2 class="text-base font-black text-slate-900 sm:text-lg"><?php esc_html_e('نشانی‌ها و اطلاعات ارسال بار', 'erfansanat'); ?></h2>
                <p class="text-xs text-slate-500">
                    <?php echo apply_filters('woocommerce_my_account_my_address_description', esc_html__('نشانی‌های ثبت‌شده پیش‌فرض برای صدور فاکتور رسمی و ارسال قطعات به کارگاه‌های شهری', 'woocommerce')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce core filter over an esc_html__() string, as in core my-address.php ?>
                </p>
            </div>
        </div>
    </div>

    <?php
    $formatted_addresses = [];
    foreach (array_keys($get_addresses) as $name) {
        $formatted_addresses[$name] = function_exists('wc_get_account_formatted_address') ? wc_get_account_formatted_address($name) : '';
    }
    $copyable_from = [
        'billing'  => 'shipping',
        'shipping' => 'billing',
    ];
    ?>

    <!-- Address Cards Grid -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <?php foreach ($get_addresses as $name => $address_title) :
            $address     = $formatted_addresses[$name];
            $copy_source = $copyable_from[$name] ?? '';
            $can_copy    = !$address && $copy_source && !empty($formatted_addresses[$copy_source]) && class_exists('WC_Form_Handler') && method_exists('WC_Form_Handler', 'get_copy_address_url');
            $editUrl = function_exists('wc_get_endpoint_url') ? wc_get_endpoint_url('edit-address', $name) : es_wc_account_url();
            $isShipping = ('shipping' === $name);
        ?>
            <div class="woocommerce-Address rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs flex flex-col justify-between gap-5 transition-all hover:border-emerald-300 hover:shadow-sm">
                <div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="grid h-8 w-8 place-items-center rounded-xl <?php echo $isShipping ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700'; ?>">
                                <?php if ($isShipping) : ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
                                <?php else : ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                <?php endif; ?>
                            </span>
                            <h3 class="text-sm font-black text-slate-900"><?php echo esc_html($address_title); ?></h3>
                        </div>
                        <a href="<?php echo esc_url($editUrl); ?>" class="edit text-xs font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 hover:underline">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path><path d="m15 5 4 4"></path></svg>
                            <span><?php echo $address ? esc_html__('ویرایش', 'woocommerce') : esc_html__('افزودن', 'woocommerce'); ?></span>
                        </a>
                    </div>

                    <?php if ($can_copy) : ?>
                        <p class="woocommerce-Address-copy pt-3">
                            <a href="<?php echo esc_url(WC_Form_Handler::get_copy_address_url($name)); ?>" class="copy no-prefetch inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:text-emerald-900 hover:underline" rel="nofollow">
                                <?php
                                /* translators: %s: Address title of the address being copied, e.g. "Billing address" */
                                printf(esc_html__('کپی از %s', 'erfansanat'), esc_html($get_addresses[$copy_source]));
                                ?>
                            </a>
                        </p>
                    <?php endif; ?>

                    <div class="pt-4 text-xs leading-6 text-slate-600 font-medium">
                        <?php if ($address) : ?>
                            <address class="not-italic">
                                <?php echo wp_kses_post($address); ?>
                            </address>
                        <?php else : ?>
                            <p class="text-slate-500 italic">
                                <?php esc_html_e('You have not set up this type of address yet.', 'woocommerce'); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php
                /**
                 * Fires after the address on the my account page.
                 *
                 * @param string $name Address type.
                 * @since 8.7.0
                 */
                do_action('woocommerce_my_account_after_my_address', $name);
                ?>

                <div class="pt-2">
                    <a href="<?php echo esc_url($editUrl); ?>" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 py-2.5 text-xs font-black text-slate-700 transition-colors hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                        <span><?php echo $address ? esc_html__('تغییر و ویرایش این نشانی', 'erfansanat') : esc_html__('ثبت نشانی جدید', 'erfansanat'); ?></span>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>
