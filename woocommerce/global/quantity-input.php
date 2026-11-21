<?php
/**
 * Product quantity input
 *
 * This template overrides woocommerce/templates/global/quantity-input.php.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

/* translators: %s: Quantity. */
$label = !empty($args['product_name']) ? sprintf(esc_html__('%s quantity', 'woocommerce'), wp_strip_all_tags($args['product_name'])) : esc_html__('Quantity', 'woocommerce');

$classList = array_merge(
    (array) ($classes ?? []),
    ['ese-qty-input', 'w-12', 'text-center', 'text-sm', 'font-black', 'text-slate-800', 'bg-transparent', 'outline-none', 'border-none', 'p-0', 'focus:ring-0']
);
?>
<div class="ese-quantity-stepper flex items-center rounded-xl border border-slate-200 bg-slate-50 p-1 shadow-2xs transition-colors hover:border-slate-300">
    <button type="button" class="ese-qty-btn ese-qty-minus grid h-8 w-8 place-items-center rounded-lg bg-white text-slate-600 shadow-2xs hover:bg-emerald-50 hover:text-emerald-700 transition cursor-pointer" aria-label="<?php esc_attr_e('کاهش تعداد', 'erfansanat'); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 pointer-events-none"><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    </button>
    <input
        type="number"
        id="<?php echo esc_attr($input_id); ?>"
        class="<?php echo esc_attr(join(' ', $classList)); ?>"
        name="<?php echo esc_attr($input_name); ?>"
        value="<?php echo esc_attr($input_value); ?>"
        aria-label="<?php echo esc_attr($label); ?>"
        size="4"
        min="<?php echo esc_attr($min_value); ?>"
        max="<?php echo esc_attr(0 < $max_value ? $max_value : ''); ?>"
        <?php if (!$readonly) : ?>
            step="<?php echo esc_attr($step); ?>"
            placeholder="<?php echo esc_attr($placeholder); ?>"
            inputmode="<?php echo esc_attr($inputmode); ?>"
            autocomplete="<?php echo esc_attr(isset($autocomplete) ? $autocomplete : 'on'); ?>"
        <?php endif; ?>
    />
    <button type="button" class="ese-qty-btn ese-qty-plus grid h-8 w-8 place-items-center rounded-lg bg-white text-slate-600 shadow-2xs hover:bg-emerald-50 hover:text-emerald-700 transition cursor-pointer" aria-label="<?php esc_attr_e('افزایش تعداد', 'erfansanat'); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 pointer-events-none"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    </button>
</div>
