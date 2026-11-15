<?php
/**
 * Quantity input with +/- stepper (WPC Product Quantity replacement).
 *
 * @package ErfanSanatPro
 *
 * @var string $input_id
 * @var string $input_name
 * @var string $input_value
 * @var string $classes
 * @var int    $min_value
 * @var int    $max_value
 * @var int    $step
 * @var string $placeholder
 * @var string $inputmode
 * @var bool   $readonly
 * @var string $type
 * @var string $autocomplete
 * @var string $pattern
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$input_id    = $input_id ?? '';
$input_name  = $input_name ?? 'quantity';
$input_value = $input_value ?? '1';
$min_value   = $min_value ?? 1;
$max_value   = $max_value ?? 0;
$step        = $step ?? 1;

if ($max_value && $min_value === $max_value) {
    ?>
    <div class="quantity hidden">
        <input type="hidden" id="<?php echo esc_attr($input_id); ?>" class="qty" name="<?php echo esc_attr($input_name); ?>" value="<?php echo esc_attr($input_value); ?>" />
    </div>
    <?php
    return;
}

$label = (isset($product_name) && is_string($product_name) && $product_name !== '')
    ? $product_name
    : __('تعداد', 'erfansanat-pro');
?>
<div class="quantity esp-qty" data-esp-qty>
    <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($label); ?></label>
    <button type="button" class="esp-qty__btn" data-esp-qty-minus aria-label="<?php esc_attr_e('کم کردن', 'erfansanat-pro'); ?>">−</button>
    <?php
    $classStr = isset($classes) ? (is_array($classes) ? implode(' ', $classes) : (string) $classes) : 'input-text qty text';
    ?>
    <input
        type="<?php echo esc_attr($type ?? 'number'); ?>"
        id="<?php echo esc_attr($input_id); ?>"
        class="<?php echo esc_attr($classStr); ?>"
        name="<?php echo esc_attr($input_name); ?>"
        value="<?php echo esc_attr($input_value); ?>"
        aria-label="<?php esc_attr_e('تعداد محصول', 'erfansanat-pro'); ?>"
        min="<?php echo esc_attr((string) $min_value); ?>"
        <?php if (0 < (float) $max_value) : ?>
            max="<?php echo esc_attr((string) $max_value); ?>"
        <?php endif; ?>
        step="<?php echo esc_attr((string) $step); ?>"
        placeholder="<?php echo esc_attr($placeholder ?? ''); ?>"
        inputmode="<?php echo esc_attr($inputmode ?? 'numeric'); ?>"
        autocomplete="<?php echo esc_attr($autocomplete ?? 'off'); ?>"
        <?php echo !empty($readonly) ? 'readonly' : ''; ?>
    />
    <button type="button" class="esp-qty__btn" data-esp-qty-plus aria-label="<?php esc_attr_e('زیاد کردن', 'erfansanat-pro'); ?>">+</button>
</div>
