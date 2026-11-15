<?php
/**
 * Tab Header Settings.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-header" class="es-tab-pane" style="display: none;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">تنظیمات هدر و نوار اعلان</h2>
    
    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">فعال‌سازی نوار اعلان بالای هدر (Topbar):</label>
        <label>
            <input type="checkbox" name="options[enable_topbar]" value="1" <?php checked($options['enable_topbar'] ?? '1', '1'); ?>>
            نمایش نوار سبز اعلان در بالاترین نقطه سایت
        </label>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">متن پیام نوار اعلان:</label>
        <input type="text" name="options[topbar_text]" value="<?php echo esc_attr($options['topbar_text'] ?? 'تولیدکننده تخصصی سازه‌ها و تجهیزات نورپردازی شهری، معابر و میادین با استاندارد صنعتی و گارانتی تعویض ۲۴ ماهه'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">عنوان دکمه اقدام هدر (CTA):</label>
        <input type="text" name="options[header_cta_text]" value="<?php echo esc_attr($options['header_cta_text'] ?? 'استعلام قیمت پروژه'); ?>" style="width: 100%; max-width: 400px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">لینک دکمه اقدام هدر:</label>
        <input type="text" name="options[header_cta_link]" value="<?php echo esc_attr($options['header_cta_link'] ?? '#contact'); ?>" style="width: 100%; max-width: 400px;" class="regular-text">
    </div>
</div>
