<?php
/**
 * Tab Social Networks Settings.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-social" class="es-tab-pane" style="display: none;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">شبکه‌های اجتماعی و پیام‌رسان‌ها</h2>
    
    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">پیج رسمی اینستاگرام:</label>
        <input type="url" name="options[social_instagram]" value="<?php echo esc_attr($options['social_instagram'] ?? 'https://instagram.com/erfansanat'); ?>" class="regular-text" style="direction: ltr;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">شماره یا لینک واتساپ فروش:</label>
        <input type="url" name="options[social_whatsapp]" value="<?php echo esc_attr($options['social_whatsapp'] ?? 'https://wa.me/989133100000'); ?>" class="regular-text" style="direction: ltr;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">کانال یا آیدی تلگرام:</label>
        <input type="url" name="options[social_telegram]" value="<?php echo esc_attr($options['social_telegram'] ?? 'https://t.me/erfansanat'); ?>" class="regular-text" style="direction: ltr;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">صفحه رسمی لینکدین:</label>
        <input type="url" name="options[social_linkedin]" value="<?php echo esc_attr($options['social_linkedin'] ?? 'https://linkedin.com/company/erfansanat'); ?>" class="regular-text" style="direction: ltr;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">کانال آپارات:</label>
        <input type="url" name="options[social_aparat]" value="<?php echo esc_attr($options['social_aparat'] ?? 'https://aparat.com/erfansanat'); ?>" class="regular-text" style="direction: ltr;">
    </div>
</div>
