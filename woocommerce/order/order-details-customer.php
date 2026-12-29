<?php
/**
 * Order Customer Details
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/order/order-details-customer.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.7.0
 */

defined('ABSPATH') || exit;

$show_shipping = function_exists('wc_ship_to_billing_address_only')
    ? (!wc_ship_to_billing_address_only() && $order->needs_shipping_address())
    : false;

$resolveStateName = static function (string $countryCode, string $stateCode): string {
    if ($stateCode === '') {
        return '';
    }
    if (function_exists('WC') && WC()->countries) {
        $states = WC()->countries->get_states($countryCode);
        if (is_array($states) && isset($states[$stateCode])) {
            return (string) $states[$stateCode];
        }
    }
    return $stateCode;
};

$renderAddressCard = static function (string $type, WC_Order $order) use ($resolveStateName): void {
    $isShipping = ($type === 'shipping');

    if ($isShipping) {
        $title     = __('نشانی تحویل کالا / کارگاه', 'woocommerce');
        $fullName  = trim((string) $order->get_formatted_shipping_full_name());
        $company   = trim((string) $order->get_shipping_company());
        $country   = trim((string) $order->get_shipping_country());
        $state     = $resolveStateName($country, trim((string) $order->get_shipping_state()));
        $city      = trim((string) $order->get_shipping_city());
        $addr1     = trim((string) $order->get_shipping_address_1());
        $addr2     = trim((string) $order->get_shipping_address_2());
        $postcode  = trim((string) $order->get_shipping_postcode());
        $phone     = trim((string) $order->get_shipping_phone());
        $email     = '';
        $fallback  = $order->get_formatted_shipping_address(esc_html__('N/A', 'woocommerce'));
    } else {
        $title     = __('نشانی صورت‌حساب', 'woocommerce');
        $fullName  = trim((string) $order->get_formatted_billing_full_name());
        $company   = trim((string) $order->get_billing_company());
        $country   = trim((string) $order->get_billing_country());
        $state     = $resolveStateName($country, trim((string) $order->get_billing_state()));
        $city      = trim((string) $order->get_billing_city());
        $addr1     = trim((string) $order->get_billing_address_1());
        $addr2     = trim((string) $order->get_billing_address_2());
        $postcode  = trim((string) $order->get_billing_postcode());
        $phone     = trim((string) $order->get_billing_phone());
        $email     = trim((string) $order->get_billing_email());
        $fallback  = $order->get_formatted_billing_address(esc_html__('N/A', 'woocommerce'));
    }

    $locationParts = array_values(array_filter(array_unique([$state, $city]), static fn ($v) => $v !== ''));
    $streetParts   = array_values(array_filter([$addr1, $addr2], static fn ($v) => $v !== ''));
    $hasStructured = ($fullName !== '' || !empty($streetParts) || !empty($locationParts) || $postcode !== '');
    $cleanPhoneTel = function_exists('es_clean_phone')
        ? es_clean_phone($phone)
        : (string) preg_replace('/[^0-9+]/', '', function_exists('es_ascii_digits') ? es_ascii_digits($phone) : $phone);
    ?>
    <h2 class="woocommerce-column__title flex items-center gap-2.5">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl <?php echo $isShipping ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700'; ?>">
            <?php if ($isShipping) : ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
            <?php else : ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <?php endif; ?>
        </span>
        <span><?php echo esc_html($title); ?></span>
    </h2>

    <address class="es-customer-address-card space-y-3.5">
        <?php if ($hasStructured) : ?>
            <?php if ($fullName !== '' || $company !== '') : ?>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <?php if ($fullName !== '') : ?>
                        <div class="text-sm font-black text-slate-900"><?php echo esc_html($fullName); ?></div>
                    <?php endif; ?>
                    <?php if ($company !== '') : ?>
                        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-bold text-slate-600"><?php echo esc_html($company); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-3.5 space-y-2.5">
                <?php if (!empty($locationParts)) : ?>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11.5px] font-bold text-emerald-800">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-emerald-700" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        <span><?php echo esc_html(implode('، ', $locationParts)); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($streetParts)) : ?>
                    <div class="text-xs leading-6 font-medium text-slate-600">
                        <?php echo esc_html(implode('، ', $streetParts)); ?>
                    </div>
                <?php endif; ?>

                <?php if ($postcode !== '') : ?>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-200/70 pt-2 text-[11.5px]">
                        <span class="font-bold text-slate-500"><?php esc_html_e('کد پستی:', 'erfansanat'); ?></span>
                        <span dir="ltr" class="font-mono font-extrabold text-slate-800 tabular-nums"><?php echo esc_html($postcode); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-3.5 text-xs leading-6 text-slate-600">
                <?php echo wp_kses_post($fallback); ?>
            </div>
        <?php endif; ?>

        <?php if ($phone !== '' || $email !== '') : ?>
            <div class="space-y-2 pt-0.5">
                <?php if ($phone !== '' && $cleanPhoneTel !== '') : ?>
                    <p class="woocommerce-customer-details--phone">
                        <a href="tel:<?php echo esc_attr($cleanPhoneTel); ?>" class="flex items-center justify-between gap-2 rounded-xl border border-emerald-200/70 bg-emerald-50/50 px-3 py-2 text-xs transition-colors hover:bg-emerald-50">
                            <span class="flex items-center gap-2 font-bold text-slate-600">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-emerald-700" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                                <span><?php esc_html_e('تلفن تماس', 'erfansanat'); ?></span>
                            </span>
                            <span dir="ltr" class="font-mono font-extrabold text-emerald-900 tabular-nums"><?php echo esc_html($phone); ?></span>
                        </a>
                    </p>
                <?php elseif ($phone !== '') : ?>
                    <p class="woocommerce-customer-details--phone flex items-center justify-between gap-2 rounded-xl border border-emerald-200/70 bg-emerald-50/50 px-3 py-2 text-xs">
                        <span class="font-bold text-slate-600"><?php esc_html_e('تلفن تماس', 'erfansanat'); ?></span>
                        <span dir="ltr" class="font-mono font-extrabold text-emerald-900 tabular-nums"><?php echo esc_html($phone); ?></span>
                    </p>
                <?php endif; ?>

                <?php if ($email !== '') : ?>
                    <p class="woocommerce-customer-details--email">
                        <a href="mailto:<?php echo esc_attr($email); ?>" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 text-xs transition-colors hover:border-slate-300 hover:bg-slate-50">
                            <span class="flex items-center gap-2 font-bold text-slate-600">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-500" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                                <span><?php esc_html_e('ایمیل', 'erfansanat'); ?></span>
                            </span>
                            <span dir="ltr" class="font-mono font-semibold text-slate-700 break-all"><?php echo esc_html($email); ?></span>
                        </a>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php
        /**
         * Action hook fired after an address in the order customer details.
         *
         * @since 8.7.0
         * @param string   $address_type Type of address (billing or shipping).
         * @param WC_Order $order        Order object.
         */
        do_action('woocommerce_order_details_after_customer_address', $type, $order);
        ?>
    </address>
    <?php
};
?>
<section class="woocommerce-customer-details">

    <?php if ($show_shipping) : ?>
        <section class="woocommerce-columns woocommerce-columns--2 woocommerce-columns--addresses col2-set addresses">
            <div class="woocommerce-column woocommerce-column--1 woocommerce-column--billing-address col-1">
    <?php endif; ?>

    <?php $renderAddressCard('billing', $order); ?>

    <?php if ($show_shipping) : ?>
            </div><!-- /.col-1 -->

            <div class="woocommerce-column woocommerce-column--2 woocommerce-column--shipping-address col-2">
                <?php $renderAddressCard('shipping', $order); ?>
            </div><!-- /.col-2 -->
        </section><!-- /.col2-set -->
    <?php endif; ?>

    <?php do_action('woocommerce_order_details_after_customer_details', $order); ?>

</section>
