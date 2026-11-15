<?php
/**
 * Tab Footer Settings.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-footer" class="es-tab-pane" style="display: none;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">تنظیمات فوتر و کپی‌رایت</h2>
    
    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">متن معرفی کوتاه شرکت در فوتر:</label>
        <textarea name="options[footer_about]" rows="4" style="width: 100%; max-width: 650px;"><?php echo esc_textarea($options['footer_about'] ?? 'شرکت دانش‌بنیان عرفان صنعت اصفهان (ESE) با بیش از ۲۵ سال تجربه مهندسی، طراح و سازنده پیشرو المان‌های نوری شهری، درخت‌های نوری هوشمند و تجهیزات روشنایی معابر در سراسر کشور.'); ?></textarea>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">متن کپی‌رایت انتهای سایت:</label>
        <input type="text" name="options[footer_copyright]" value="<?php echo esc_attr($options['footer_copyright'] ?? 'تمامی حقوق مادی و معنوی متعلق به شرکت عرفان صنعت اصفهان می‌باشد.'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">اطلاعیه نمادها، گواهینامه‌ها و استانداردها:</label>
        <input type="text" name="options[footer_license_text]" value="<?php echo esc_attr($options['footer_license_text'] ?? 'دارای گواهینامه دانش‌بنیان، استاندارد IP68 و پروانه بهره‌برداری صنایع'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">کد یا اسکریپت اینماد (اختیاری):</label>
        <textarea name="options[footer_enamad_code]" rows="3" style="width: 100%; max-width: 650px; font-family: monospace; direction: ltr;"><?php echo esc_textarea($options['footer_enamad_code'] ?? ''); ?></textarea>
    </div>
</div>
