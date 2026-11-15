<?php
/**
 * Tab Contact Settings.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-contact" class="es-tab-pane" style="display: none;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">اطلاعات تماس، کارخانه و پشتیبانی</h2>
    
    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">شماره تماس کارخانه اصفهان:</label>
        <input type="text" name="options[phone_factory]" value="<?php echo esc_attr($options['phone_factory'] ?? '031-33932300'); ?>" class="regular-text" style="direction: ltr; text-align: right;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">شماره همراه و واتساپ مشاوره فروش:</label>
        <input type="text" name="options[phone_sales]" value="<?php echo esc_attr($options['phone_sales'] ?? '09133100000'); ?>" class="regular-text" style="direction: ltr; text-align: right;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">پست الکترونیک رسمی (Email):</label>
        <input type="email" name="options[email_contact]" value="<?php echo esc_attr($options['email_contact'] ?? 'info@erfansanat.com'); ?>" class="regular-text" style="direction: ltr; text-align: right;">
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">نشانی کارخانه و دفتر مرکزی اصفهان:</label>
        <textarea name="options[address_factory]" rows="3" style="width: 100%; max-width: 650px;"><?php echo esc_textarea($options['address_factory'] ?? 'اصفهان، شهرک علمی و تحقیقاتی، خیابان فناوری، مجتمع اداری عرفان صنعت'); ?></textarea>
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">نشانی دفتر تهران:</label>
        <textarea name="options[address_office]" rows="2" style="width: 100%; max-width: 650px;"><?php echo esc_textarea($options['address_office'] ?? 'تهران، میدان ونک، خیابان ملاصدرا، پلاک ۴۲'); ?></textarea>
    </div>

    <div style="margin-bottom: 20px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">لینک نقشه گوگل یا کد آی‌فریم نقشه کارخانه:</label>
        <input type="text" name="options[google_maps_embed]" value="<?php echo esc_attr($options['google_maps_embed'] ?? ''); ?>" style="width: 100%; max-width: 650px; direction: ltr;" class="regular-text">
    </div>
</div>
