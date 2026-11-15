<?php
/**
 * Tab General Settings.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-general" class="es-tab-pane" style="display: block;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">اطلاعات عمومی و هویت برند</h2>
    
    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">لوگوی اصلی سایت (SVG یا PNG):</label>
        <div style="display: flex; gap: 8px; align-items: center;">
            <input type="text" name="options[site_logo]" id="es_site_logo" value="<?php echo esc_attr($options['site_logo'] ?? ''); ?>" style="width: 70%; max-width: 450px;" class="regular-text">
            <button type="button" class="button es-upload-media" data-target="#es_site_logo">انتخاب رسانه</button>
        </div>
        <p class="description">در صورت خالی بودن، لوگوی پیش‌فرض از assets/images/ese-logo.svg خوانده می‌شود.</p>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">نام رسمی شرکت:</label>
        <input type="text" name="options[company_name]" value="<?php echo esc_attr($options['company_name'] ?? 'شرکت دانش‌بنیان عرفان صنعت اصفهان (ESE)'); ?>" style="width: 100%; max-width: 500px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">شعار سازمانی و عنوان برند:</label>
        <input type="text" name="options[brand_slogan]" value="<?php echo esc_attr($options['brand_slogan'] ?? 'وقتی کیفیت و ماندگاری مهمه'); ?>" style="width: 100%; max-width: 500px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">سال تاسیس و سابقه مهندسی:</label>
        <input type="text" name="options[established_year]" value="<?php echo esc_attr($options['established_year'] ?? 'بیش از ۲۵ سال تجربه مهندسی (از سال ۱۳۸۰)'); ?>" style="width: 100%; max-width: 500px;" class="regular-text">
    </div>
</div>
