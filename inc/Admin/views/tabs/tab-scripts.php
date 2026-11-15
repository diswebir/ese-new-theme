<?php
/**
 * Tab Custom Scripts & CSS.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-scripts" class="es-tab-pane" style="display: none;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">کدهای سفارشی هدر و فوتر</h2>
    
    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">کدهای سفارشی هدر (داخل تگ &lt;head&gt;):</label>
        <textarea name="options[custom_head_code]" rows="5" style="width: 100%; max-width: 650px; font-family: monospace; direction: ltr;"><?php echo esc_textarea($options['custom_head_code'] ?? ''); ?></textarea>
        <p class="description">برای قرار دادن اسکریپت‌های گوگل آنالیتیکس، تگ منیجر، یکتانت یا متاتگ‌های تایید هویت مالکیت سایت.</p>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">کدهای سفارشی فوتر (قبل از بسته شدن تگ &lt;/body&gt;):</label>
        <textarea name="options[custom_footer_code]" rows="5" style="width: 100%; max-width: 650px; font-family: monospace; direction: ltr;"><?php echo esc_textarea($options['custom_footer_code'] ?? ''); ?></textarea>
        <p class="description">برای قرار دادن ابزارک‌های چت آنلاین، ویجت‌های پشتیبانی یا کدهای رهگیری تبدیل.</p>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">کدهای CSS سفارشی اضافی:</label>
        <textarea name="options[custom_css]" rows="5" style="width: 100%; max-width: 650px; font-family: monospace; direction: ltr;"><?php echo esc_textarea($options['custom_css'] ?? ''); ?></textarea>
    </div>
</div>
