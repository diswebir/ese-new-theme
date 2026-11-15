<?php
/**
 * Tab Mega Menu Settings.
 *
 * @package ErfanSanat\Theme\Admin
 */

defined('ABSPATH') || exit;
?>

<div id="tab-megamenu" class="es-tab-pane" style="display: none;">
    <h2 style="margin-top: 0; font-size: 18px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; color: #0f172a;">تنظیمات و کوئری‌های مگامنو</h2>
    
    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">حالت تولید محتوای مگامنو:</label>
        <label>
            <input type="checkbox" name="options[enable_dynamic_megamenu]" value="1" <?php checked($options['enable_dynamic_megamenu'] ?? '1', '1'); ?>>
            تولید هوشمند ستون‌های مگامنو از دسته‌بندی‌های فعال دیتابیس (محصولات و پروژه‌ها)
        </label>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">دسته‌بندی‌های نمایش داده شده در مگامنوی محصولات (product_cat):</label>
        <input type="text" name="options[megamenu_product_cats]" value="<?php echo esc_attr($options['megamenu_product_cats'] ?? 'strings-and-lighting-decorations,light-tree,urban-lighting-elements,wall-washer'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
        <p class="description">اسلاگ‌های دسته‌بندی را با کاما جدا کنید، یا خالی بگذارید تا تمام دسته‌های دارای محصول نمایش داده شوند.</p>
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">انواع پروژه‌های مگامنو (project_type):</label>
        <input type="text" name="options[megamenu_project_types]" value="<?php echo esc_attr($options['megamenu_project_types'] ?? 'light-tunnel,light-tree,bridge-lighting,square-lighting,urban-lighting'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">شهرهای منتخب در مگامنوی پروژه‌ها (city):</label>
        <input type="text" name="options[megamenu_cities]" value="<?php echo esc_attr($options['megamenu_cities'] ?? 'esfahan,tehran,mashhad,qom,alborz'); ?>" style="width: 100%; max-width: 650px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">عنوان بنر ویژه داخل مگامنو:</label>
        <input type="text" name="options[megamenu_featured_title]" value="<?php echo esc_attr($options['megamenu_featured_title'] ?? 'درخت نوری آرتام هوشمند'); ?>" style="width: 100%; max-width: 450px;" class="regular-text">
    </div>

    <div style="margin-bottom: 24px;">
        <label style="display: block; font-weight: 600; margin-bottom: 8px;">زیرعنوان بنر ویژه مگامنو:</label>
        <input type="text" name="options[megamenu_featured_subtitle]" value="<?php echo esc_attr($options['megamenu_featured_subtitle'] ?? 'پرچمدار نورپردازی میادین و بلوارهای شهری'); ?>" style="width: 100%; max-width: 450px;" class="regular-text">
    </div>
</div>
