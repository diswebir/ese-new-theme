<?php
/**
 * Theme options schema: every variable an admin can change.
 *
 * Field types supported by the admin renderer:
 * text, textarea, code, number, range, toggle, color, select, radio,
 * icon, image, repeater, sortable, info.
 *
 * Optional keys: desc, default, choices, min, max, step, unit, placeholder,
 * condition (array key => value|array of values), width (full|half).
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Font family choices shared by typography fields.
 *
 * @return array
 */
function sanirma_font_choices() {
        return array(
                'Vazirmatn' => 'وزیرمتن (همراه قالب)',
                'Lalezar'   => 'لاله‌زار (همراه قالب)',
                'custom'    => 'فونت سفارشی (آدرس CSS)',
                'system'    => 'فونت پیش‌فرض سیستم',
        );
}

/**
 * Full option schema.
 *
 * @return array
 */
function sanirma_options_schema() {
        static $schema = null;
        if ( null !== $schema ) {
                return $schema;
        }

        $schema = array(

                /* ---------------------------------------------------------- general */
                'general'    => array(
                        'label'  => 'عمومی و برندینگ',
                        'icon'   => 'dashicons-admin-home',
                        'panels' => array(
                                array(
                                        'title'  => 'هویت برند',
                                        'desc'   => 'لوگو، نام و نشان سایت که در هدر، فوتر و داده‌های ساختاریافته استفاده می‌شود.',
                                        'fields' => array(
                                                'logo_image'      => array( 'type' => 'image', 'label' => 'لوگوی حالت تیره', 'desc' => 'اگر خالی باشد، لوگوی متنی نمایش داده می‌شود.', 'default' => '' ),
                                                'logo_image_light' => array( 'type' => 'image', 'label' => 'لوگوی حالت روشن', 'desc' => 'اختیاری؛ برای زمانی که بازدیدکننده حالت روز را انتخاب می‌کند.', 'default' => '' ),
                                                'logo_width'      => array( 'type' => 'range', 'label' => 'عرض لوگو', 'default' => 150, 'min' => 60, 'max' => 320, 'step' => 5, 'unit' => 'px', 'condition' => array( 'logo_image' => '!empty' ) ),
                                                'logo_text'       => array( 'type' => 'text', 'label' => 'نام برند', 'default' => 'سانیرما', 'width' => 'half' ),
                                                'logo_sub'        => array( 'type' => 'text', 'label' => 'زیرعنوان برند', 'default' => 'انرژی خورشیدی', 'width' => 'half' ),
                                                'logo_icon'       => array( 'type' => 'icon', 'label' => 'آیکون لوگوی متنی', 'default' => 'sun' ),
                                                'favicon'         => array( 'type' => 'image', 'label' => 'فاوآیکون', 'desc' => 'تصویر مربعی ۵۱۲×۵۱۲ پیشنهاد می‌شود.', 'default' => '' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'رفتار کلی سایت',
                                        'fields' => array(
                                                'back_to_top'   => array( 'type' => 'toggle', 'label' => 'دکمه بازگشت به بالا', 'default' => 1 ),
                                                'scroll_bar'    => array( 'type' => 'toggle', 'label' => 'نوار پیشرفت اسکرول', 'default' => 1 ),
                                                'noise_overlay' => array( 'type' => 'toggle', 'label' => 'بافت نویز روی پس‌زمینه', 'default' => 1 ),
                                                'smooth_scroll' => array( 'type' => 'toggle', 'label' => 'اسکرول نرم', 'default' => 1 ),
                                                'lazy_images'   => array( 'type' => 'toggle', 'label' => 'بارگذاری تنبل تصاویر', 'default' => 1 ),
                                                'breadcrumbs'   => array( 'type' => 'toggle', 'label' => 'نمایش مسیر راهنما (بردکرامب)', 'default' => 1 ),
                                                'container'     => array(
                                                        'type'    => 'select',
                                                        'label'   => 'حداکثر عرض محتوا',
                                                        'default' => 'max-w-7xl',
                                                        'choices' => array(
                                                                'max-w-6xl'   => 'فشرده (۱۱۵۲px)',
                                                                'max-w-7xl'   => 'استاندارد (۱۲۸۰px)',
                                                                'max-w-\[1440px\]' => 'عریض (۱۴۴۰px)',
                                                                'max-w-full'  => 'تمام‌عرض',
                                                        ),
                                                ),
                                                'img_fallback'  => array( 'type' => 'image', 'label' => 'تصویر پیش‌فرض کارت‌ها', 'desc' => 'وقتی برای یک مطلب تصویر شاخص تعیین نشده باشد استفاده می‌شود.', 'default' => '' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'دکمه‌های شناور و تماس سریع',
                                        'fields' => array(
                                                'float_whatsapp'      => array( 'type' => 'toggle', 'label' => 'دکمه شناور واتساپ', 'default' => 1 ),
                                                'float_whatsapp_link' => array( 'type' => 'text', 'label' => 'لینک واتساپ شناور', 'default' => 'https://wa.me/989126402810', 'condition' => array( 'float_whatsapp' => 1 ) ),
                                                'float_call'          => array( 'type' => 'toggle', 'label' => 'دکمه شناور تماس', 'default' => 0 ),
                                        ),
                                ),
                        ),
                ),

                /* ------------------------------------------------------- page routing */
                'routing'    => array(
                        'label'  => 'برگه‌ها و مسیرها',
                        'icon'   => 'dashicons-admin-page',
                        'panels' => array(
                                array(
                                        'title'  => 'انتخاب برگه هر بخش',
                                        'desc'   => 'اگر برگه‌ای را حذف یا جابه‌جا کردید، اینجا برگه جایگزین را انتخاب کنید. همه دکمه‌ها، منوی پیش‌فرض، لینک‌های فوتر و نوار موبایل از همین تنظیمات پیروی می‌کنند.',
                                        'fields' => array(
                                                'page_home'     => array( 'type' => 'page', 'label' => 'برگه خانه', 'desc' => 'خالی بگذارید تا از تنظیمات خواندن وردپرس استفاده شود.', 'default' => 0, 'width' => 'half' ),
                                                'page_about'    => array( 'type' => 'page', 'label' => 'برگه درباره ما', 'default' => 0, 'width' => 'half' ),
                                                'page_contact'  => array( 'type' => 'page', 'label' => 'برگه تماس با ما', 'default' => 0, 'width' => 'half' ),
                                                'page_faq'      => array( 'type' => 'page', 'label' => 'برگه سؤالات متداول', 'default' => 0, 'width' => 'half' ),
                                                'page_cart'     => array( 'type' => 'page', 'label' => 'برگه سبد خرید', 'default' => 0, 'width' => 'half' ),
                                                'page_blog'     => array( 'type' => 'page', 'label' => 'برگه مقالات', 'desc' => 'اگر خالی باشد از «برگه نوشته‌ها»ی وردپرس استفاده می‌شود.', 'default' => 0, 'width' => 'half' ),
                                                'page_packages' => array( 'type' => 'page', 'label' => 'برگه پکیج‌ها', 'desc' => 'خالی = آرشیو پیش‌فرض پکیج‌ها.', 'default' => 0, 'width' => 'half' ),
                                                'page_services' => array( 'type' => 'page', 'label' => 'برگه خدمات', 'desc' => 'خالی = آرشیو پیش‌فرض خدمات.', 'default' => 0, 'width' => 'half' ),
                                                'page_projects' => array( 'type' => 'page', 'label' => 'برگه پروژه‌ها', 'default' => 0, 'width' => 'half' ),
                                                'page_products' => array( 'type' => 'page', 'label' => 'برگه فروشگاه تجهیزات', 'default' => 0, 'width' => 'half' ),
                                                'page_smart'    => array( 'type' => 'page', 'label' => 'برگه سیستم‌های هوشمند', 'desc' => 'خالی = برگه‌ای که قالب «سیستم‌های هوشمند» دارد.', 'default' => 0, 'width' => 'half' ),
                                                'page_loan'     => array( 'type' => 'page', 'label' => 'برگه تسهیلات (وام)', 'desc' => 'خالی = برگه‌ای که قالب «دریافت وام نیروگاه خورشیدی» دارد.', 'default' => 0, 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'وضعیت مسیرها',
                                        'desc'   => 'اینجا می‌بینید هر لینک قالب در حال حاضر به کجا می‌رود.',
                                        'fields' => array(
                                                'routing_info' => array( 'type' => 'info', 'label' => 'نقشه لینک‌ها', 'callback' => 'sanirma_routing_report' ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- colors */
                'colors'     => array(
                        'label'  => 'رنگ‌ها و ظاهر',
                        'icon'   => 'dashicons-art',
                        'panels' => array(
                                array(
                                        'title'  => 'پالت‌های آماده',
                                        'desc'   => 'با یک کلیک کل پالت رنگی سایت (حالت شب و روز) را تغییر دهید؛ سپس در صورت نیاز هر رنگ را دستی اصلاح کنید.',
                                        'fields' => array(
                                                'palette' => array(
                                                        'type'    => 'palette',
                                                        'label'   => 'پالت رنگ',
                                                        'default' => 'solar',
                                                        'choices' => array(
                                                                'solar'  => array( 'label' => 'خورشیدی (پیش‌فرض)', 'colors' => array( '#f2a31b', '#ffc65c', '#2f9e6a', '#0b110e', '#f4efe4' ) ),
                                                                'ocean'  => array( 'label' => 'اقیانوسی', 'colors' => array( '#1b9af2', '#5cc8ff', '#2f7f9e', '#08121a', '#eef4f8' ) ),
                                                                'forest' => array( 'label' => 'جنگلی', 'colors' => array( '#3faa54', '#8ede8f', '#2f9e6a', '#0a1410', '#eef5ec' ) ),
                                                                'violet' => array( 'label' => 'بنفش شب', 'colors' => array( '#8b5cf6', '#c4b5fd', '#22c1a4', '#0d0a16', '#f2effa' ) ),
                                                                'ruby'   => array( 'label' => 'یاقوتی', 'colors' => array( '#e0455c', '#ff8fa0', '#2f9e6a', '#140a0d', '#faeef0' ) ),
                                                        ),
                                                ),
                                                'admin_colors' => array( 'type' => 'toggle', 'label' => 'اعمال رنگ برند روی پیشخوان مدیریت', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'حالت شب — رنگ‌های برند',
                                        'fields' => array(
                                                'color_solar'      => array( 'type' => 'color', 'label' => 'رنگ اصلی (برند)', 'default' => '#f2a31b', 'width' => 'half' ),
                                                'color_solar_deep' => array( 'type' => 'color', 'label' => 'رنگ اصلی تیره', 'default' => '#d9880b', 'width' => 'half' ),
                                                'color_gold'       => array( 'type' => 'color', 'label' => 'رنگ تأکید (هاور)', 'default' => '#ffc65c', 'width' => 'half' ),
                                                'color_moss'       => array( 'type' => 'color', 'label' => 'رنگ موفقیت', 'default' => '#2f9e6a', 'width' => 'half' ),
                                                'color_sage'       => array( 'type' => 'color', 'label' => 'متن ثانویه', 'default' => '#9fb1a4', 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'حالت شب — پس‌زمینه و متن',
                                        'fields' => array(
                                                'color_night_950' => array( 'type' => 'color', 'label' => 'تیره‌ترین', 'default' => '#060a08', 'width' => 'half' ),
                                                'color_night_900' => array( 'type' => 'color', 'label' => 'پس‌زمینه اصلی', 'default' => '#0b110e', 'width' => 'half' ),
                                                'color_night_850' => array( 'type' => 'color', 'label' => 'سطح ۸۵۰', 'default' => '#0e1613', 'width' => 'half' ),
                                                'color_night_800' => array( 'type' => 'color', 'label' => 'کارت‌ها', 'default' => '#121b17', 'width' => 'half' ),
                                                'color_night_700' => array( 'type' => 'color', 'label' => 'حاشیه‌ها', 'default' => '#1a2620', 'width' => 'half' ),
                                                'color_cream'     => array( 'type' => 'color', 'label' => 'متن اصلی روی تیره', 'default' => '#f4efe4', 'width' => 'half' ),
                                                'color_ink'       => array( 'type' => 'color', 'label' => 'متن روی بخش روشن', 'default' => '#161d19', 'width' => 'half' ),
                                                'color_ink_2'     => array( 'type' => 'color', 'label' => 'متن ثانویه روی بخش روشن', 'default' => '#3a463f', 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'حالت روز — رنگ‌های مستقل',
                                        'desc'   => 'این رنگ‌ها فقط زمانی اعمال می‌شوند که بازدیدکننده حالت روز را انتخاب کند.',
                                        'fields' => array(
                                                'light_enable'     => array( 'type' => 'toggle', 'label' => 'فعال بودن حالت روز', 'default' => 1 ),
                                                'lpalette'         => array(
                                                        'type'      => 'palette',
                                                        'scope'     => 'light',
                                                        'label'     => 'پالت رنگ حالت روز',
                                                        'desc'      => 'با انتخاب هر پالت، ۱۲ رنگ زیر (پس‌زمینه، سطوح، حاشیه، متن‌ها و رنگ‌های برند حالت روز) به‌صورت خودکار تنظیم می‌شوند.',
                                                        'default'   => 'solar',
                                                        'condition' => array( 'light_enable' => 1 ),
                                                        'choices'   => array(
                                                                'solar'  => array( 'label' => 'خورشیدی (پیش‌فرض)', 'colors' => array( '#f5eedd', '#fbf6ea', '#d9880b', '#1e7a4e', '#1a221d' ) ),
                                                                'ocean'  => array( 'label' => 'اقیانوسی', 'colors' => array( '#eaf2f8', '#f6fafd', '#0b7ac9', '#1d6b85', '#12202a' ) ),
                                                                'forest' => array( 'label' => 'جنگلی', 'colors' => array( '#edf4ec', '#f7fbf6', '#2c8540', '#1e7a4e', '#14201a' ) ),
                                                                'violet' => array( 'label' => 'بنفش شب', 'colors' => array( '#f1eefb', '#f9f7fe', '#6d3fe0', '#12836f', '#1a1626' ) ),
                                                                'ruby'   => array( 'label' => 'یاقوتی', 'colors' => array( '#fbeef0', '#fdf7f8', '#bd2f45', '#1e7a4e', '#201417' ) ),
                                                        ),
                                                ),
                                                'lcolor_solar'      => array( 'type' => 'color', 'label' => 'رنگ اصلی', 'default' => '#d9880b', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_solar_deep' => array( 'type' => 'color', 'label' => 'رنگ اصلی تیره', 'default' => '#a76a08', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_gold'       => array( 'type' => 'color', 'label' => 'رنگ تأکید', 'default' => '#a76a08', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_moss'       => array( 'type' => 'color', 'label' => 'رنگ موفقیت', 'default' => '#1e7a4e', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_sage'       => array( 'type' => 'color', 'label' => 'متن ثانویه', 'default' => '#5c6c63', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_bg'         => array( 'type' => 'color', 'label' => 'پس‌زمینه اصلی', 'default' => '#f5eedd', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_surface'    => array( 'type' => 'color', 'label' => 'سطح کارت‌ها', 'default' => '#fbf6ea', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_surface2'   => array( 'type' => 'color', 'label' => 'سطح دوم', 'default' => '#f0e8d3', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_border'     => array( 'type' => 'color', 'label' => 'حاشیه‌ها', 'default' => '#e5dcc0', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_text'       => array( 'type' => 'color', 'label' => 'متن اصلی', 'default' => '#1a221d', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_section'    => array( 'type' => 'color', 'label' => 'پس‌زمینه بخش‌های کرم', 'default' => '#ede2c8', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                                'lcolor_section_tx' => array( 'type' => 'color', 'label' => 'متن بخش‌های کرم', 'default' => '#1a221d', 'width' => 'half', 'condition' => array( 'light_enable' => 1 ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'گردی گوشه‌ها، سایه و انیمیشن',
                                        'fields' => array(
                                                'radius_card'  => array( 'type' => 'range', 'label' => 'گردی کارت‌ها', 'default' => 16, 'min' => 0, 'max' => 40, 'unit' => 'px', 'width' => 'half' ),
                                                'radius_btn'   => array( 'type' => 'range', 'label' => 'گردی دکمه‌ها', 'default' => 999, 'min' => 0, 'max' => 999, 'unit' => 'px', 'width' => 'half' ),
                                                'radius_img'   => array( 'type' => 'range', 'label' => 'گردی تصاویر', 'default' => 16, 'min' => 0, 'max' => 40, 'unit' => 'px', 'width' => 'half' ),
                                                'radius_input' => array( 'type' => 'range', 'label' => 'گردی فیلدهای فرم', 'default' => 12, 'min' => 0, 'max' => 30, 'unit' => 'px', 'width' => 'half' ),
                                                'shadow_level' => array(
                                                        'type'    => 'select',
                                                        'label'   => 'شدت سایه کارت‌ها',
                                                        'default' => 'medium',
                                                        'choices' => array( 'none' => 'بدون سایه', 'soft' => 'ملایم', 'medium' => 'متوسط', 'strong' => 'قوی' ),
                                                        'width'   => 'half',
                                                ),
                                                'dark_default' => array(
                                                        'type'    => 'select',
                                                        'label'   => 'حالت پیش‌فرض سایت',
                                                        'default' => 'dark',
                                                        'choices' => array( 'dark' => 'شب (تیره)', 'light' => 'روز (روشن)', 'auto' => 'بر اساس تنظیم دستگاه کاربر' ),
                                                        'width'   => 'half',
                                                ),
                                                'enable_anim'  => array( 'type' => 'toggle', 'label' => 'انیمیشن ظاهرشدن بخش‌ها', 'default' => 1, 'width' => 'half' ),
                                                'anim_speed'   => array( 'type' => 'range', 'label' => 'سرعت انیمیشن', 'default' => 850, 'min' => 200, 'max' => 2000, 'step' => 50, 'unit' => 'ms', 'width' => 'half', 'condition' => array( 'enable_anim' => 1 ) ),
                                                'enable_hover' => array( 'type' => 'toggle', 'label' => 'افکت هاور کارت‌ها', 'default' => 1, 'width' => 'half' ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- typography */
                'typography' => array(
                        'label'  => 'تایپوگرافی',
                        'icon'   => 'dashicons-editor-textcolor',
                        'panels' => array(
                                array(
                                        'title'  => 'فونت‌ها',
                                        'desc'   => 'فونت‌های وزیرمتن و لاله‌زار همراه قالب ارائه می‌شوند و از سرور خودتان بارگذاری می‌گردند؛ هیچ درخواستی به سرویس خارجی ارسال نمی‌شود.',
                                        'fields' => array(
                                                'font_body'           => array( 'type' => 'select', 'label' => 'فونت متن', 'default' => 'Vazirmatn', 'choices' => sanirma_font_choices(), 'width' => 'half' ),
                                                'font_display'        => array( 'type' => 'select', 'label' => 'فونت عناوین', 'default' => 'Lalezar', 'choices' => sanirma_font_choices(), 'width' => 'half' ),
                                                'font_ui'             => array( 'type' => 'select', 'label' => 'فونت دکمه‌ها و منو', 'default' => 'inherit', 'choices' => array_merge( array( 'inherit' => 'مانند فونت متن' ), sanirma_font_choices() ), 'width' => 'half' ),
                                                'font_admin'          => array( 'type' => 'toggle', 'label' => 'اعمال فونت وزیرمتن روی پیشخوان وردپرس', 'default' => 1, 'width' => 'half' ),
                                                'font_custom_body'    => array( 'type' => 'text', 'label' => 'نام فونت سفارشی متن', 'default' => '', 'condition' => array( 'font_body' => 'custom' ) ),
                                                'font_custom_display' => array( 'type' => 'text', 'label' => 'نام فونت سفارشی عنوان', 'default' => '', 'condition' => array( 'font_display' => 'custom' ) ),
                                                'font_url'            => array( 'type' => 'text', 'label' => 'آدرس CSS فونت سفارشی', 'desc' => 'فقط اگر فونت را روی هاست خودتان آپلود کرده‌اید.', 'default' => '' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'اندازه و وزن عنوان‌ها',
                                        'desc'   => 'اندازه‌ها به‌صورت واکنش‌گرا محاسبه می‌شوند: مقدار موبایل تا مقدار دسکتاپ.',
                                        'fields' => array(
                                                'h1_size_mobile' => array( 'type' => 'range', 'label' => 'عنوان اصلی — موبایل', 'default' => 34, 'min' => 20, 'max' => 60, 'unit' => 'px', 'width' => 'half' ),
                                                'h1_size'        => array( 'type' => 'range', 'label' => 'عنوان اصلی — دسکتاپ', 'default' => 68, 'min' => 28, 'max' => 110, 'unit' => 'px', 'width' => 'half' ),
                                                'h1_weight'      => array( 'type' => 'select', 'label' => 'وزن عنوان اصلی', 'default' => '400', 'choices' => array( '300' => 'نازک', '400' => 'معمولی', '500' => 'متوسط', '600' => 'نیمه‌ضخیم', '700' => 'ضخیم', '800' => 'خیلی ضخیم', '900' => 'سیاه' ), 'width' => 'half' ),
                                                'h1_lh'          => array( 'type' => 'range', 'label' => 'ارتفاع خط عنوان اصلی', 'default' => 1.18, 'min' => 1, 'max' => 2, 'step' => 0.02, 'width' => 'half' ),
                                                'h2_size_mobile' => array( 'type' => 'range', 'label' => 'عنوان بخش — موبایل', 'default' => 28, 'min' => 18, 'max' => 48, 'unit' => 'px', 'width' => 'half' ),
                                                'h2_size'        => array( 'type' => 'range', 'label' => 'عنوان بخش — دسکتاپ', 'default' => 48, 'min' => 22, 'max' => 80, 'unit' => 'px', 'width' => 'half' ),
                                                'h2_weight'      => array( 'type' => 'select', 'label' => 'وزن عنوان بخش', 'default' => '400', 'choices' => array( '300' => 'نازک', '400' => 'معمولی', '500' => 'متوسط', '600' => 'نیمه‌ضخیم', '700' => 'ضخیم', '800' => 'خیلی ضخیم', '900' => 'سیاه' ), 'width' => 'half' ),
                                                'h2_lh'          => array( 'type' => 'range', 'label' => 'ارتفاع خط عنوان بخش', 'default' => 1.25, 'min' => 1, 'max' => 2, 'step' => 0.02, 'width' => 'half' ),
                                                'h3_size'        => array( 'type' => 'range', 'label' => 'عنوان کارت‌ها', 'default' => 22, 'min' => 14, 'max' => 40, 'unit' => 'px', 'width' => 'half' ),
                                                'h3_weight'      => array( 'type' => 'select', 'label' => 'وزن عنوان کارت‌ها', 'default' => '700', 'choices' => array( '400' => 'معمولی', '500' => 'متوسط', '600' => 'نیمه‌ضخیم', '700' => 'ضخیم', '800' => 'خیلی ضخیم', '900' => 'سیاه' ), 'width' => 'half' ),
                                                'heading_ls'     => array( 'type' => 'range', 'label' => 'فاصله حروف عنوان‌ها', 'default' => 0, 'min' => -2, 'max' => 4, 'step' => 0.1, 'unit' => 'px', 'width' => 'half' ),
                                                'heading_upper'  => array( 'type' => 'toggle', 'label' => 'عناوین لاتین با حروف بزرگ', 'default' => 0, 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'متن و اجزای دیگر',
                                        'fields' => array(
                                                'font_size'    => array( 'type' => 'range', 'label' => 'اندازه پایه متن', 'default' => 16, 'min' => 13, 'max' => 22, 'unit' => 'px', 'width' => 'half' ),
                                                'body_weight'  => array( 'type' => 'select', 'label' => 'وزن متن', 'default' => '400', 'choices' => array( '300' => 'نازک', '400' => 'معمولی', '500' => 'متوسط', '600' => 'نیمه‌ضخیم' ), 'width' => 'half' ),
                                                'line_height'  => array( 'type' => 'range', 'label' => 'ارتفاع خط متن', 'default' => 2, 'min' => 1.4, 'max' => 2.6, 'step' => 0.05, 'width' => 'half' ),
                                                'letter_space' => array( 'type' => 'range', 'label' => 'فاصله حروف متن', 'default' => 0, 'min' => -1, 'max' => 3, 'step' => 0.1, 'unit' => 'px', 'width' => 'half' ),
                                                'small_size'   => array( 'type' => 'range', 'label' => 'اندازه متن‌های ریز', 'default' => 13, 'min' => 10, 'max' => 18, 'unit' => 'px', 'width' => 'half' ),
                                                'btn_size'     => array( 'type' => 'range', 'label' => 'اندازه متن دکمه‌ها', 'default' => 14, 'min' => 11, 'max' => 20, 'unit' => 'px', 'width' => 'half' ),
                                                'btn_weight'   => array( 'type' => 'select', 'label' => 'وزن متن دکمه‌ها', 'default' => '700', 'choices' => array( '500' => 'متوسط', '600' => 'نیمه‌ضخیم', '700' => 'ضخیم', '800' => 'خیلی ضخیم', '900' => 'سیاه' ), 'width' => 'half' ),
                                                'menu_size'    => array( 'type' => 'range', 'label' => 'اندازه متن منو', 'default' => 13, 'min' => 11, 'max' => 18, 'unit' => 'px', 'width' => 'half' ),
                                                'prose_size'   => array( 'type' => 'range', 'label' => 'اندازه متن مقالات', 'default' => 16, 'min' => 13, 'max' => 22, 'unit' => 'px', 'width' => 'half' ),
                                                'prose_lh'     => array( 'type' => 'range', 'label' => 'ارتفاع خط مقالات', 'default' => 2.1, 'min' => 1.5, 'max' => 2.8, 'step' => 0.05, 'width' => 'half' ),
                                                'persian_nums' => array( 'type' => 'toggle', 'label' => 'تبدیل خودکار اعداد به فارسی', 'default' => 1, 'width' => 'half' ),
                                                'min_text'    => array( 'type' => 'range', 'label' => 'حداقل اندازه متن‌های ریز', 'desc' => 'برچسب‌ها و متن‌های کوچک قالب هرگز کوچک‌تر از این مقدار نمایش داده نمی‌شوند (۰ = غیرفعال).', 'default' => 12, 'min' => 0, 'max' => 16, 'unit' => 'px', 'width' => 'half' ),
                                                'contrast_boost' => array( 'type' => 'toggle', 'label' => 'تقویت خودکار کنتراست متن‌ها', 'desc' => 'رنگ متن‌های کم‌رنگ و متن روی دکمه‌های رنگی به‌صورت خودکار طوری تنظیم می‌شود که در همه پالت‌ها استاندارد WCAG AA رعایت شود.', 'default' => 1, 'width' => 'half' ),
                                                'font_smooth'  => array( 'type' => 'toggle', 'label' => 'نرم‌سازی فونت (antialiasing)', 'default' => 1, 'width' => 'half' ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- header */
                'header'     => array(
                        'label'  => 'هدر و منو',
                        'icon'   => 'dashicons-menu',
                        'panels' => array(
                                array(
                                        'title'  => 'نوار بالایی',
                                        'fields' => array(
                                                'topbar_enable'   => array( 'type' => 'toggle', 'label' => 'نمایش نوار بالایی', 'default' => 1 ),
                                                'topbar_hours'    => array( 'type' => 'text', 'label' => 'ساعات کاری', 'default' => 'شنبه تا چهارشنبه: ۸ تا ۷ | پنجشنبه: ۸ تا ۱۳', 'condition' => array( 'topbar_enable' => 1 ) ),
                                                'topbar_email'    => array( 'type' => 'text', 'label' => 'ایمیل', 'default' => 'info@sunirma.ir', 'width' => 'half', 'condition' => array( 'topbar_enable' => 1 ) ),
                                                'topbar_whatsapp' => array( 'type' => 'text', 'label' => 'لینک واتساپ', 'default' => 'https://wa.me/989126402810', 'width' => 'half', 'condition' => array( 'topbar_enable' => 1 ) ),
                                                'topbar_eitaa'    => array( 'type' => 'text', 'label' => 'لینک ایتا', 'default' => 'https://eitaa.com/sunirma', 'width' => 'half', 'condition' => array( 'topbar_enable' => 1 ) ),
                                                'topbar_phone'    => array( 'type' => 'text', 'label' => 'تلفن (نمایشی)', 'default' => '۰۲ - ۳۷۸ ۲۱۰۰', 'width' => 'half', 'condition' => array( 'topbar_enable' => 1 ) ),
                                                'topbar_phone_l'  => array( 'type' => 'text', 'label' => 'تلفن (لینک)', 'default' => 'tel:+982634782100', 'width' => 'half', 'condition' => array( 'topbar_enable' => 1 ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'هدر اصلی',
                                        'fields' => array(
                                                'header_sticky'    => array( 'type' => 'toggle', 'label' => 'هدر چسبان هنگام اسکرول', 'default' => 1 ),
                                                'header_dark_btn'  => array( 'type' => 'toggle', 'label' => 'کلید حالت شب/روز', 'default' => 1 ),
                                                'header_search'    => array( 'type' => 'toggle', 'label' => 'آیکون جستجو', 'default' => 1 ),
                                                'header_cart'      => array( 'type' => 'toggle', 'label' => 'آیکون سبد خرید', 'default' => 0 ),
                                                'header_cart_url'  => array( 'type' => 'text', 'label' => 'لینک سبد خرید', 'default' => '/cart', 'condition' => array( 'header_cart' => 1 ) ),
                                                'header_nav_cart'  => array(
                                                        'type'    => 'toggle',
                                                        'label'   => 'آیتم سبد خرید در منوی اصلی',
                                                        'desc'    => 'با فعال‌بودن ووکامرس، آیتم «سبد خرید» با شمارنده زنده به انتهای منوی دسکتاپ اضافه می‌شود و بدون رفرش صفحه به‌روز می‌ماند (فاز F).',
                                                        'default' => 1,
                                                        'width'   => 'half',
                                                ),
                                                'nav_cart_subtotal' => array(
                                                        'type'    => 'toggle',
                                                        'label'   => 'نمایش جمع کل کنار سبد',
                                                        'desc'    => 'جمع مبلغ سبد خرید زیر عنوان آیتم سبد در منو نمایش داده می‌شود (ووکامرس).',
                                                        'default' => 0,
                                                        'width'   => 'half',
                                                ),
                                                'header_cta'       => array( 'type' => 'text', 'label' => 'متن دکمه هدر', 'default' => 'مشاوره رایگان', 'width' => 'half' ),
                                                'header_cta_url'   => array( 'type' => 'text', 'label' => 'لینک دکمه هدر', 'default' => '/contact', 'width' => 'half' ),
                                                'header_shadow'    => array( 'type' => 'toggle', 'label' => 'سایه هدر بعد از اسکرول', 'default' => 1 ),
                                                'header_layout'    => array(
                                                        'type'    => 'select',
                                                        'label'   => 'چیدمان هدر',
                                                        'default' => 'classic',
                                                        'choices' => array(
                                                                'classic'  => 'کلاسیک — لوگو راست، منو وسط، دکمه‌ها چپ',
                                                                'split'    => 'فشرده — منو کنار لوگو',
                                                                'centered' => 'وسط‌چین — لوگو بالا، منو زیر آن',
                                                        ),
                                                        'width'   => 'half',
                                                ),
                                                'header_width'     => array(
                                                        'type'    => 'select',
                                                        'label'   => 'عرض هدر',
                                                        'default' => 'container',
                                                        'choices' => array( 'container' => 'هم‌عرض محتوا', 'full' => 'تمام‌عرض صفحه' ),
                                                        'width'   => 'half',
                                                ),
                                                'header_height'    => array( 'type' => 'range', 'label' => 'ارتفاع هدر', 'default' => 16, 'min' => 8, 'max' => 32, 'step' => 1, 'unit' => 'px فاصله عمودی', 'width' => 'half' ),
                                                'header_bg'        => array(
                                                        'type'    => 'select',
                                                        'label'   => 'پس‌زمینه هدر (بالای صفحه)',
                                                        'default' => 'transparent',
                                                        'choices' => array( 'transparent' => 'شفاف', 'solid' => 'یکدست', 'blur' => 'شیشه‌ای (بلور)' ),
                                                        'width'   => 'half',
                                                ),
                                                'header_border'    => array( 'type' => 'toggle', 'label' => 'خط جداکننده زیر هدر', 'default' => 0, 'width' => 'half' ),
                                                'header_hide_scroll' => array( 'type' => 'toggle', 'label' => 'پنهان‌شدن هدر هنگام اسکرول به پایین', 'default' => 0, 'width' => 'half', 'condition' => array( 'header_sticky' => 1 ) ),
                                        ),
                                ),

                                array(
                                        'title'  => 'طراحی منوی اصلی (دسکتاپ)',
                                        'desc'   => 'حالت نمایش آیتم‌های منو، افکت هاور و فاصله‌ها.',
                                        'fields' => array(
                                                'menu_style'   => array(
                                                        'type'    => 'select',
                                                        'label'   => 'مدل آیتم‌های منو',
                                                        'default' => 'dot',
                                                        'choices' => array(
                                                                'dot'       => 'نقطه زیر آیتم فعال (پیش‌فرض)',
                                                                'underline' => 'خط زیر آیتم',
                                                                'pill'      => 'کپسول رنگی',
                                                                'box'       => 'کادر با گوشه گرد',
                                                                'bracket'   => 'قلاب دو طرف',
                                                                'plain'     => 'ساده (فقط تغییر رنگ)',
                                                        ),
                                                        'width'   => 'half',
                                                ),
                                                'menu_hover'   => array(
                                                        'type'    => 'select',
                                                        'label'   => 'افکت هاور',
                                                        'default' => 'grow',
                                                        'choices' => array(
                                                                'grow'  => 'رشد خط از وسط',
                                                                'fade'  => 'تغییر رنگ نرم',
                                                                'lift'  => 'کمی بالا رفتن',
                                                                'glow'  => 'درخشش پس‌زمینه',
                                                                'none'  => 'بدون افکت',
                                                        ),
                                                        'width'   => 'half',
                                                ),
                                                'menu_gap'     => array( 'type' => 'range', 'label' => 'فاصله بین آیتم‌ها', 'default' => 4, 'min' => 0, 'max' => 28, 'unit' => 'px', 'width' => 'half' ),
                                                'menu_weight'  => array( 'type' => 'select', 'label' => 'ضخامت متن منو', 'default' => '600', 'choices' => array( '400' => 'معمولی', '500' => 'نیمه‌ضخیم', '600' => 'ضخیم', '700' => 'خیلی ضخیم', '900' => 'سیاه' ), 'width' => 'half' ),
                                                'menu_caret'   => array( 'type' => 'toggle', 'label' => 'نمایش فلش برای آیتم‌های دارای زیرمنو', 'default' => 1, 'width' => 'half' ),
                                                'menu_divider' => array( 'type' => 'toggle', 'label' => 'خط جداکننده بین آیتم‌ها', 'default' => 0, 'width' => 'half' ),
                                        ),
                                ),

                                array(
                                        'title'  => 'زیرمنو و مگا منو',
                                        'desc'   => 'برای تبدیل زیرمنوی یک آیتم به «مگا منو»، در «نمایش → منوها» گزینه «کلاس‌های CSS» را فعال کرده و برای آن آیتم کلاس mega را وارد کنید.',
                                        'fields' => array(
                                                'submenu_style' => array(
                                                        'type'    => 'select',
                                                        'label'   => 'مدل زیرمنو',
                                                        'default' => 'card',
                                                        'choices' => array(
                                                                'card'    => 'کارت شناور با سایه',
                                                                'minimal' => 'لیست ساده',
                                                                'bordered' => 'کادر با حاشیه رنگی',
                                                        ),
                                                        'width'   => 'half',
                                                ),
                                                'submenu_anim'  => array(
                                                        'type'    => 'select',
                                                        'label'   => 'انیمیشن باز شدن',
                                                        'default' => 'slide',
                                                        'choices' => array( 'slide' => 'حرکت از بالا', 'fade' => 'محو شدن', 'scale' => 'بزرگ‌شدن', 'none' => 'بدون انیمیشن' ),
                                                        'width'   => 'half',
                                                ),
                                                'submenu_width' => array( 'type' => 'range', 'label' => 'عرض زیرمنوی معمولی', 'default' => 230, 'min' => 170, 'max' => 360, 'unit' => 'px', 'width' => 'half' ),
                                                'submenu_desc'  => array( 'type' => 'toggle', 'label' => 'نمایش توضیح آیتم زیر عنوان', 'desc' => 'از فیلد «توضیحات» هر آیتم منو در وردپرس خوانده می‌شود.', 'default' => 1, 'width' => 'half' ),
                                                'mega_enable'   => array( 'type' => 'toggle', 'label' => 'فعال‌سازی مگا منو (کلاس mega)', 'default' => 1 ),
                                                'mega_cols'     => array( 'type' => 'range', 'label' => 'تعداد ستون‌های مگا منو', 'default' => 3, 'min' => 2, 'max' => 5, 'unit' => 'ستون', 'width' => 'half', 'condition' => array( 'mega_enable' => 1 ) ),
                                                'mega_width'    => array( 'type' => 'select', 'label' => 'عرض مگا منو', 'default' => 'container', 'choices' => array( 'container' => 'هم‌عرض محتوا', 'full' => 'تمام‌عرض صفحه' ), 'width' => 'half', 'condition' => array( 'mega_enable' => 1 ) ),
                                                'mega_promo'    => array( 'type' => 'toggle', 'label' => 'کارت تبلیغاتی داخل مگا منو', 'default' => 1, 'condition' => array( 'mega_enable' => 1 ) ),
                                                'mega_promo_title' => array( 'type' => 'text', 'label' => 'عنوان کارت', 'default' => 'مشاوره رایگان نیروگاه خورشیدی', 'condition' => array( 'mega_promo' => 1 ) ),
                                                'mega_promo_desc' => array( 'type' => 'textarea', 'label' => 'توضیح کارت', 'default' => 'ظرفیت مناسب، برآورد هزینه و زمان بازگشت سرمایه را رایگان بگیرید.', 'condition' => array( 'mega_promo' => 1 ) ),
                                                'mega_promo_btn' => array( 'type' => 'text', 'label' => 'متن دکمه کارت', 'default' => 'درخواست مشاوره', 'width' => 'half', 'condition' => array( 'mega_promo' => 1 ) ),
                                                'mega_promo_url' => array( 'type' => 'text', 'label' => 'لینک دکمه کارت', 'default' => '/contact', 'width' => 'half', 'condition' => array( 'mega_promo' => 1 ) ),
                                                'mega_promo_img' => array( 'type' => 'image', 'label' => 'تصویر کارت', 'default' => '', 'condition' => array( 'mega_promo' => 1 ) ),
                                        ),
                                ),

                                array(
                                        'title'  => 'منوی موبایل (کشویی از کنار)',
                                        'fields' => array(
                                                'mmenu_style'    => array(
                                                        'type'    => 'select',
                                                        'label'   => 'مدل باز شدن منو',
                                                        'default' => 'drawer-start',
                                                        'choices' => array(
                                                                'drawer-end'   => 'کشویی از سمت چپ صفحه',
                                                                'drawer-start' => 'کشویی از سمت راست صفحه',
                                                                'fullscreen'   => 'تمام‌صفحه',
                                                                'dropdown'     => 'بازشونده از زیر هدر (ساده)',
                                                        ),
                                                        'width'   => 'half',
                                                ),
                                                'mmenu_width'    => array( 'type' => 'range', 'label' => 'عرض منوی کشویی', 'default' => 320, 'min' => 240, 'max' => 460, 'unit' => 'px', 'width' => 'half' ),
                                                'mmenu_overlay'  => array( 'type' => 'toggle', 'label' => 'تیره‌کردن پس‌زمینه هنگام باز بودن', 'default' => 1, 'width' => 'half' ),
                                                'mmenu_logo'     => array( 'type' => 'toggle', 'label' => 'نمایش لوگو در بالای منو', 'default' => 1, 'width' => 'half' ),
                                                'mmenu_search'   => array( 'type' => 'toggle', 'label' => 'جعبه جستجو در منو', 'default' => 1, 'width' => 'half' ),
                                                'mmenu_cart'     => array(
                                                        'type'    => 'toggle',
                                                        'label'   => 'ردیف سبد خرید در منو',
                                                        'desc'    => 'با فعال‌بودن ووکامرس، ردیف سبد خرید با شمارنده زنده بالای لینک‌های منوی موبایل نمایش داده می‌شود (فاز F).',
                                                        'default' => 1,
                                                        'width'   => 'half',
                                                ),
                                                'mmenu_accordion' => array( 'type' => 'toggle', 'label' => 'زیرمنوهای آکاردئونی', 'default' => 1, 'width' => 'half' ),
                                                'mmenu_cta'      => array( 'type' => 'toggle', 'label' => 'دکمه فراخوان در منو', 'default' => 1, 'width' => 'half' ),
                                                'mmenu_contact'  => array( 'type' => 'toggle', 'label' => 'بخش تماس و شبکه‌های اجتماعی', 'default' => 1, 'width' => 'half' ),
                                                'mmenu_footer'   => array( 'type' => 'text', 'label' => 'متن پایین منو', 'default' => 'سانیرما — انرژی خورشیدی پایدار' ),
                                        ),
                                ),

                                array(
                                        'title'  => 'نوار چسبان پایین صفحه (موبایل)',
                                        'desc'   => 'دکمه‌های این نوار کاملاً قابل تعریف هستند؛ نوع هر دکمه مشخص می‌کند چه کاری انجام دهد.',
                                        'fields' => array(
                                                'mobile_bar'        => array( 'type' => 'toggle', 'label' => 'نمایش نوار پایین در موبایل', 'default' => 1 ),
                                                'mbar_style'        => array(
                                                        'type'    => 'select',
                                                        'label'   => 'ظاهر نوار',
                                                        'default' => 'blur',
                                                        'choices' => array( 'blur' => 'شیشه‌ای', 'solid' => 'یکدست', 'floating' => 'شناور با گوشه گرد' ),
                                                        'width'   => 'half',
                                                        'condition' => array( 'mobile_bar' => 1 ),
                                                ),
                                                'mbar_labels'       => array( 'type' => 'toggle', 'label' => 'نمایش متن زیر آیکون‌ها', 'default' => 1, 'width' => 'half', 'condition' => array( 'mobile_bar' => 1 ) ),
                                                'mbar_label_mode'   => array(
                                                        'type'      => 'select',
                                                        'label'     => 'حالت نمایش متن‌ها',
                                                        'default'   => 'all',
                                                        'choices'   => array( 'all' => 'همه دکمه‌ها متن داشته باشند', 'active' => 'فقط دکمه اصلی متن داشته باشد (سبک دک مدرن)' ),
                                                        'width'     => 'half',
                                                        'condition' => array( 'mobile_bar' => 1, 'mbar_labels' => 1 ),
                                                        'desc'      => 'در حالت «فقط دکمه اصلی»، دکمه‌های کناری فقط آیکون دارند و دکمه برجسته وسط با متن کشیده می‌شود.',
                                                ),
                                                'mbar_hide_scroll'  => array( 'type' => 'toggle', 'label' => 'پنهان‌شدن هنگام اسکرول به پایین', 'default' => 0, 'width' => 'half', 'condition' => array( 'mobile_bar' => 1 ) ),
                                                'mbar_items'        => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'دکمه‌های نوار',
                                                        'title_field' => 'label',
                                                        'condition'   => array( 'mobile_bar' => 1 ),
                                                        'fields'      => array(
                                                                'label'     => array( 'type' => 'text', 'label' => 'متن' ),
                                                                'icon'      => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'type'      => array(
                                                                        'type'    => 'select',
                                                                        'label'   => 'نوع دکمه',
                                                                        'choices' => array(
                                                                                'link'     => 'لینک معمولی',
                                                                                'phone'    => 'تماس تلفنی',
                                                                                'whatsapp' => 'واتساپ',
                                                                                'cart'     => 'سبد خرید (با شمارنده)',
                                                                                'menu'     => 'باز کردن منوی موبایل',
                                                                                'top'      => 'بازگشت به بالای صفحه',
                                                                        ),
                                                                ),
                                                                'url'       => array( 'type' => 'text', 'label' => 'لینک (برای نوع لینک)' ),
                                                                'highlight' => array( 'type' => 'select', 'label' => 'برجسته', 'choices' => array( '0' => 'عادی', '1' => 'دکمه رنگی' ) ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'label' => 'تماس', 'icon' => 'phone', 'type' => 'phone', 'url' => '', 'highlight' => '0' ),
                                                                array( 'label' => 'واتساپ', 'icon' => 'whatsapp', 'type' => 'whatsapp', 'url' => '', 'highlight' => '0' ),
                                                                array( 'label' => 'سبد خرید', 'icon' => 'cart', 'type' => 'cart', 'url' => '', 'highlight' => '0' ),
                                                                array( 'label' => 'مشاوره رایگان', 'icon' => 'bolt', 'type' => 'link', 'url' => '/contact', 'highlight' => '1' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- hero */
                'hero'       => array(
                        'label'  => 'هیرو (سربرگ صفحه اصلی)',
                        'icon'   => 'dashicons-format-image',
                        'panels' => array(
                                array(
                                        'title'  => 'متن‌ها',
                                        'fields' => array(
                                                'hero_badge'  => array( 'type' => 'text', 'label' => 'برچسب بالای عنوان', 'default' => 'شرکت دانش‌بنیان — EPC نیروگاه‌های خورشیدی' ),
                                                'hero_title1' => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'خورشید را به', 'width' => 'half' ),
                                                'hero_title2' => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'سرمایه‌ای پایدار تبدیل کنید', 'width' => 'half' ),
                                                'hero_desc'   => array( 'type' => 'textarea', 'label' => 'توضیحات', 'default' => 'سانیرما با بیش از دو دهه تجربه اجرایی، راهکارهای یکپارچه خورشیدی ارائه می‌دهد؛ از امکان‌سنجی و طراحی مهندسی و تأمین تجهیزات اصیل تا نصب، راه‌اندازی، مانیتورینگ و پشتیبانی مستمر — برای خانه، کسب‌وکار، صنعت و سرمایه‌گذاران.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'دکمه‌ها',
                                        'fields' => array(
                                                'hero_btn1'     => array( 'type' => 'text', 'label' => 'دکمه اول', 'default' => 'درخواست مشاوره رایگان', 'width' => 'half' ),
                                                'hero_btn1_url' => array( 'type' => 'text', 'label' => 'لینک دکمه اول', 'default' => '/contact', 'width' => 'half' ),
                                                'hero_btn2'     => array( 'type' => 'text', 'label' => 'دکمه دوم', 'default' => 'مشاهده پکیج‌ها', 'width' => 'half' ),
                                                'hero_btn2_url' => array( 'type' => 'text', 'label' => 'لینک دکمه دوم', 'default' => '/packages', 'width' => 'half' ),
                                                'hero_show_tel' => array( 'type' => 'toggle', 'label' => 'نمایش تلفن کنار دکمه‌ها', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'تصویر و کارت‌های شناور',
                                        'fields' => array(
                                                'hero_image'       => array( 'type' => 'image', 'label' => 'تصویر هیرو', 'default' => '' ),
                                                'hero_kenburns'    => array( 'type' => 'toggle', 'label' => 'انیمیشن آرام تصویر', 'default' => 1 ),
                                                'hero_live_box'    => array( 'type' => 'toggle', 'label' => 'نمایش کارت تولید امروز', 'default' => 1 ),
                                                'hero_live_label'  => array( 'type' => 'text', 'label' => 'برچسب تولید', 'default' => 'تولید پاک امروز', 'width' => 'half', 'condition' => array( 'hero_live_box' => 1 ) ),
                                                'hero_live_value'  => array( 'type' => 'number', 'label' => 'مقدار تولید', 'default' => 12480, 'width' => 'half', 'condition' => array( 'hero_live_box' => 1 ) ),
                                                'hero_live_unit'   => array( 'type' => 'text', 'label' => 'واحد', 'default' => 'kWh', 'width' => 'half', 'condition' => array( 'hero_live_box' => 1 ) ),
                                                'hero_live_chip'   => array( 'type' => 'text', 'label' => 'متن چیپ', 'default' => 'در حال تولید', 'width' => 'half', 'condition' => array( 'hero_live_box' => 1 ) ),
                                                'hero_float_box'   => array( 'type' => 'toggle', 'label' => 'نمایش کارت شناور', 'default' => 1 ),
                                                'hero_float_icon'  => array( 'type' => 'icon', 'label' => 'آیکون کارت شناور', 'default' => 'bolt', 'condition' => array( 'hero_float_box' => 1 ) ),
                                                'hero_float_title' => array( 'type' => 'text', 'label' => 'عنوان کارت شناور', 'default' => '۲۵ سال گارانتی عملکرد پنل', 'condition' => array( 'hero_float_box' => 1 ) ),
                                                'hero_float_desc'  => array( 'type' => 'text', 'label' => 'توضیح کارت شناور', 'default' => 'با تجهیزات اصیل و برندهای معتبر', 'condition' => array( 'hero_float_box' => 1 ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'ویژگی‌های کوتاه و آمار',
                                        'fields' => array(
                                                'hero_features' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'ویژگی‌های زیر دکمه‌ها',
                                                        'title_field' => 'text',
                                                        'fields'      => array(
                                                                'text' => array( 'type' => 'text', 'label' => 'متن' ),
                                                                'icon' => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'text' => 'مطابق با استانداردهای روز جهانی', 'icon' => 'check' ),
                                                                array( 'text' => 'گارانتی تجهیزات', 'icon' => 'check' ),
                                                                array( 'text' => 'سراسر کشور و کشورهای همسایه', 'icon' => 'check' ),
                                                        ),
                                                ),
                                                'hero_stats'    => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'آمار زیر هیرو',
                                                        'title_field' => 'label',
                                                        'fields'      => array(
                                                                'value'  => array( 'type' => 'text', 'label' => 'عدد' ),
                                                                'suffix' => array( 'type' => 'text', 'label' => 'پسوند' ),
                                                                'label'  => array( 'type' => 'text', 'label' => 'برچسب' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'value' => '20', 'suffix' => '+', 'label' => 'سال تجربه EPC و پروژه‌محور' ),
                                                                array( 'value' => '150', 'suffix' => '+', 'label' => 'پروژه اجرایی موفق' ),
                                                                array( 'value' => '۲۵ مگاوات', 'suffix' => '+', 'label' => 'ظرفیت نصب‌شده خورشیدی' ),
                                                                array( 'value' => '24/7', 'suffix' => '', 'label' => 'پشتیبانی و پایش از راه دور' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- sections */
                'sections'   => array(
                        'label'  => 'بخش‌های صفحه اصلی',
                        'icon'   => 'dashicons-layout',
                        'panels' => array(
                                array(
                                        'title'  => 'چیدمان بخش‌ها',
                                        'desc'   => 'با کشیدن و رها کردن، ترتیب بخش‌ها را تغییر دهید و با کلید کنار هر بخش آن را روشن یا خاموش کنید.',
                                        'fields' => array(
                                                'sec_order' => array(
                                                        'type'    => 'sortable',
                                                        'label'   => 'ترتیب و نمایش',
                                                        'default' => 'marquee,clusters,packages,smart,process,why,audience,projects,testimonials,blog,faq,cta',
                                                        'choices' => array(
                                                                'marquee'      => 'نوار متحرک',
                                                                'clusters'     => 'خوشه‌های انرژی',
                                                                'packages'     => 'پکیج‌های منتخب',
                                                                'smart'        => 'سیستم هوشمند',
                                                                'process'      => 'زنجیره خدمات',
                                                                'why'          => 'چرا ما',
                                                                'audience'     => 'مخاطبان',
                                                                'projects'     => 'نمونه کارها',
                                                                'testimonials' => 'نظرات مشتریان',
                                                                'blog'         => 'مقالات',
                                                                'faq'          => 'پرسش‌های متداول',
                                                                'cta'          => 'فراخوان پایانی',
                                                        ),
                                                        'toggles' => array(
                                                                'marquee'      => 'sec_marquee',
                                                                'clusters'     => 'sec_clusters',
                                                                'packages'     => 'sec_packages',
                                                                'smart'        => 'sec_smart',
                                                                'process'      => 'sec_process',
                                                                'why'          => 'sec_why',
                                                                'audience'     => 'sec_audience',
                                                                'projects'     => 'sec_projects',
                                                                'testimonials' => 'sec_testimonials',
                                                                'blog'         => 'sec_blog',
                                                                'faq'          => 'sec_faq',
                                                                'cta'          => 'sec_cta',
                                                        ),
                                                ),
                                                'sec_marquee'      => array( 'type' => 'hidden_toggle', 'label' => 'نوار متحرک', 'default' => 1 ),
                                                'sec_clusters'     => array( 'type' => 'hidden_toggle', 'label' => 'خوشه‌های انرژی', 'default' => 1 ),
                                                'sec_packages'     => array( 'type' => 'hidden_toggle', 'label' => 'پکیج‌ها', 'default' => 1 ),
                                                'sec_smart'        => array( 'type' => 'hidden_toggle', 'label' => 'سیستم هوشمند', 'default' => 1 ),
                                                'sec_process'      => array( 'type' => 'hidden_toggle', 'label' => 'زنجیره خدمات', 'default' => 1 ),
                                                'sec_why'          => array( 'type' => 'hidden_toggle', 'label' => 'چرا ما', 'default' => 1 ),
                                                'sec_audience'     => array( 'type' => 'hidden_toggle', 'label' => 'مخاطبان', 'default' => 1 ),
                                                'sec_projects'     => array( 'type' => 'hidden_toggle', 'label' => 'پروژه‌ها', 'default' => 1 ),
                                                'sec_testimonials' => array( 'type' => 'hidden_toggle', 'label' => 'نظرات مشتریان', 'default' => 1 ),
                                                'sec_blog'         => array( 'type' => 'hidden_toggle', 'label' => 'مقالات', 'default' => 1 ),
                                                'sec_faq'          => array( 'type' => 'hidden_toggle', 'label' => 'پرسش‌های متداول', 'default' => 0 ),
                                                'sec_cta'          => array( 'type' => 'hidden_toggle', 'label' => 'فراخوان', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'نوار متحرک',
                                        'fields' => array(
                                                'marquee_speed' => array( 'type' => 'range', 'label' => 'سرعت حرکت', 'default' => 30, 'min' => 8, 'max' => 90, 'unit' => 'ثانیه' ),
                                                'marquee_icon'  => array( 'type' => 'icon', 'label' => 'آیکون جداکننده', 'default' => 'sun-alt' ),
                                                'marquee_items' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'عبارت‌ها',
                                                        'title_field' => 'text',
                                                        'fields'      => array( 'text' => array( 'type' => 'text', 'label' => 'متن' ) ),
                                                        'default'     => array(
                                                                array( 'text' => 'نیروگاه‌های خورشیدی' ),
                                                                array( 'text' => 'سیستم‌های هیبریدی' ),
                                                                array( 'text' => 'اجرای EPC پروژه‌محور' ),
                                                                array( 'text' => 'آفگرید — مستقل از شبکه' ),
                                                                array( 'text' => 'آن‌گرید — متصل به شبکه' ),
                                                                array( 'text' => 'طراحی و مهندسی' ),
                                                                array( 'text' => 'تأمین تجهیزات اصیل' ),
                                                                array( 'text' => 'راه‌اندازی و مانیتورینگ' ),
                                                                array( 'text' => 'پشتیبانی ۲۴/۷' ),
                                                                array( 'text' => 'سراسر ایران و کشورهای همسایه' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'خوشه‌های انرژی',
                                        'fields' => array(
                                                'clusters_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'خوشه‌های انرژی', 'width' => 'half' ),
                                                'clusters_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'سه ساختار، یک هدف:', 'width' => 'half' ),
                                                'clusters_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'انرژی مطمئن برای شما', 'width' => 'half' ),
                                                'clusters_btn'     => array( 'type' => 'text', 'label' => 'متن دکمه کارت‌ها', 'default' => 'جزئیات و استعلام', 'width' => 'half' ),
                                                'clusters_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'هر پروژه شرایط متفاوتی دارد؛ به همین دلیل در سانیرما هر سه ساختار اصلی نیروگاه‌های خورشیدی را با رویکرد مهندسی و متناسب با الگوی مصرف شما طراحی و اجرا می‌کنیم.' ),
                                                'clusters_items'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'کارت‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'kicker' => array( 'type' => 'text', 'label' => 'برچسب بالا' ),
                                                                'title'  => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'   => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                                'tags'   => array( 'type' => 'text', 'label' => 'برچسب‌ها (با کاما)' ),
                                                                'icon'   => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'image'  => array( 'type' => 'image', 'label' => 'تصویر' ),
                                                                'link'   => array( 'type' => 'text', 'label' => 'لینک', 'desc' => 'مثلاً /packages#offgrid' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'kicker' => 'مستقل از شبکه', 'title' => 'آفگرید', 'desc' => 'تأمین برق بدون وابستگی به شبکه؛ از پکیج ۱.۵ کیلووات اضطراری تا ۵ کیلووات برای مصارف روزمره.', 'tags' => '۱.۵ kW,۳ kW,۵ kW', 'icon' => 'battery', 'image' => '', 'link' => '/packages#offgrid' ),
                                                                array( 'kicker' => 'متصل به شبکه', 'title' => 'آن‌گرید', 'desc' => 'تولید و فروش برق تضمینی به شبکه؛ سرمایه‌گذاری اقتصادی برای کسب‌وکارها و واحدهای صنعتی.', 'tags' => '۱۰ kW,۳۰ kW,۵۰ kW', 'icon' => 'bolt', 'image' => '', 'link' => '/packages#ongrid' ),
                                                                array( 'kicker' => 'دو منظوره', 'title' => 'هیبرید', 'desc' => 'ترکیب هوشمند خورشید، شبکه و باتری؛ هم درآمد از فروش برق و هم امنیت در قطعی‌ها.', 'tags' => 'ذخیره‌سازی,مدیریت هوشمند', 'icon' => 'inverter', 'image' => '', 'link' => '/packages#hybrid' ),
                                                        ),
                                                ),
                                                'large_enable'     => array( 'type' => 'toggle', 'label' => 'نمایش کارت بزرگ پایین', 'default' => 1 ),
                                                'large_kicker'     => array( 'type' => 'text', 'label' => 'کارت بزرگ: برچسب', 'default' => 'خورشید در خدمت صنعت', 'width' => 'half', 'condition' => array( 'large_enable' => 1 ) ),
                                                'large_title'      => array( 'type' => 'text', 'label' => 'کارت بزرگ: عنوان', 'default' => 'نیروگاه‌های مقیاس بزرگ', 'width' => 'half', 'condition' => array( 'large_enable' => 1 ) ),
                                                'large_desc'       => array( 'type' => 'textarea', 'label' => 'کارت بزرگ: توضیح', 'default' => 'طراحی و اجرای نیروگاه‌های چند مگاواتی با تجهیزات صنعتی و راندمان بالا؛ راهکاری استراتژیک برای کاهش هزینه‌های انرژی واحدهای تولیدی بزرگ و سرمایه‌گذاری بلندمدت.', 'condition' => array( 'large_enable' => 1 ) ),
                                                'large_btn'        => array( 'type' => 'text', 'label' => 'کارت بزرگ: دکمه', 'default' => 'بررسی پروژه من', 'width' => 'half', 'condition' => array( 'large_enable' => 1 ) ),
                                                'large_link'       => array( 'type' => 'text', 'label' => 'کارت بزرگ: لینک', 'desc' => 'برای پرش مستقیم به یک بخش صفحه پکیج‌ها از /packages#offgrid، #ongrid، #hybrid یا #large استفاده کنید.', 'default' => '/packages#large', 'width' => 'half', 'condition' => array( 'large_enable' => 1 ) ),
                                                'large_image'      => array( 'type' => 'image', 'label' => 'کارت بزرگ: تصویر', 'default' => '', 'condition' => array( 'large_enable' => 1 ) ),
                                                'large_specs'      => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'کارت بزرگ: مشخصات',
                                                        'title_field' => 'label',
                                                        'condition'   => array( 'large_enable' => 1 ),
                                                        'fields'      => array(
                                                                'label' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'value' => array( 'type' => 'text', 'label' => 'مقدار' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'label' => 'ظرفیت پروژه‌ها', 'value' => 'از ۱۰۰ کیلووات تا مگاواتی+' ),
                                                                array( 'label' => 'مطالعات', 'value' => 'فنی، اقتصادی و اتصال به شبکه' ),
                                                                array( 'label' => 'مدل همکاری', 'value' => 'EPC / سرمایه‌گذاری' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پکیج‌های منتخب',
                                        'fields' => array(
                                                'pkg_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'پرفروش‌ترین‌ها', 'width' => 'half' ),
                                                'pkg_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'پکیج‌هایی که مشتری‌ها', 'width' => 'half' ),
                                                'pkg_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'بیشتر انتخاب می‌کنند', 'width' => 'half' ),
                                                'pkg_btn'     => array( 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'همه پکیج‌ها', 'width' => 'half' ),
                                                'pkg_count'   => array( 'type' => 'range', 'label' => 'تعداد نمایش', 'default' => 2, 'min' => 1, 'max' => 8, 'unit' => 'پکیج' ),
                                                'pkg_cols'    => array( 'type' => 'select', 'label' => 'تعداد ستون', 'default' => '2', 'choices' => array( '2' => 'دو ستون', '3' => 'سه ستون', '4' => 'چهار ستون' ) ),
                                                'pkg_only_popular' => array( 'type' => 'toggle', 'label' => 'فقط پکیج‌های پرفروش', 'default' => 0 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'زنجیره خدمات',
                                        'fields' => array(
                                                'proc_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'زنجیره خدمات یکپارچه', 'width' => 'half' ),
                                                'proc_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'از یک جلسه مشاوره', 'width' => 'half' ),
                                                'proc_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'تا بهره‌برداری و فراتر از آن', 'width' => 'half' ),
                                                'proc_count'   => array( 'type' => 'range', 'label' => 'تعداد مراحل', 'default' => 6, 'min' => 3, 'max' => 12, 'unit' => 'مرحله' ),
                                                'proc_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'در سانیرما با ده‌ها فروشنده و نصاب سروکله نمی‌زنید؛ یک متعهد واحد، کل مسیر را از امکان‌سنجی تا پشتیبانی بلندمدت بر عهده می‌گیرد.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'چرا ما',
                                        'fields' => array(
                                                'why_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'چرا سانیرما؟', 'width' => 'half' ),
                                                'why_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'مزیت‌هایی که در پایان', 'width' => 'half' ),
                                                'why_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'پروژه مشخص می‌شود', 'width' => 'half' ),
                                                'why_btn'     => array( 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'درباره سانیرما', 'width' => 'half' ),
                                                'why_btn_url' => array( 'type' => 'text', 'label' => 'لینک دکمه', 'default' => '/about', 'width' => 'half' ),
                                                'why_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'رقابت در انرژی خورشیدی با قیمت تمام نمی‌شود؛ با مسئولیت‌پذیری، کیفیت و همراهی بلندمدت برنده است. ما خود را در ۲۵ سال آینده نیروگاه شما سنجیده می‌دانیم.' ),
                                                'why_stat1'   => array( 'type' => 'text', 'label' => 'آمار ۱ — عدد', 'default' => '20', 'width' => 'half' ),
                                                'why_stat1_l' => array( 'type' => 'text', 'label' => 'آمار ۱ — برچسب', 'default' => 'سال تجربه EPC و پروژه‌محور', 'width' => 'half' ),
                                                'why_stat2'   => array( 'type' => 'text', 'label' => 'آمار ۲ — عدد', 'default' => '150', 'width' => 'half' ),
                                                'why_stat2_l' => array( 'type' => 'text', 'label' => 'آمار ۲ — برچسب', 'default' => 'پروژه اجرایی موفق', 'width' => 'half' ),
                                                'why_items'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'مزیت‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'globe', 'title' => 'استانداردهای روز جهانی', 'desc' => 'اجرای کلیه پروژه‌ها مطابق با استانداردهای فنی و ایمنی روز دنیا' ),
                                                                array( 'icon' => 'shield', 'title' => 'کیفیت و بهره‌وری بلندمدت', 'desc' => 'توجه ویژه به کیفیت تجهیزات، طراحی اصولی و عمر اقتصادی نیروگاه' ),
                                                                array( 'icon' => 'layers', 'title' => 'سابقه طولانی در EPC', 'desc' => 'بیش از دو دهه تجربه اجرایی در پروژه‌های الکتریکی و شهری' ),
                                                                array( 'icon' => 'compass', 'title' => 'خدمات یکپارچه', 'desc' => 'همراهی از مرحله مشاوره و امکان‌سنجی تا بهره‌برداری و پشتیبانی' ),
                                                                array( 'icon' => 'users', 'title' => 'متخصصین مجرب', 'desc' => 'حضور مؤثر مهندسان باتجربه در طراحی و اجرای نیروگاه‌های خورشیدی' ),
                                                                array( 'icon' => 'target', 'title' => 'رویکرد پروژه‌محور', 'desc' => 'تمرکز کامل بر اجرای نیروگاه‌های خورشیدی متناسب با شرایط هر مشتری' ),
                                                                array( 'icon' => 'bank', 'title' => 'تأمین مالی و تسهیلات', 'desc' => 'معرفی و بررسی گزینه‌های تأمین مالی و تسهیلات احداث نیروگاه' ),
                                                                array( 'icon' => 'wrench', 'title' => 'خدمات پس از اجرا', 'desc' => 'نگهداری، تعمیرات و پشتیبانی مستمر پس از بهره‌برداری' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'مخاطبان',
                                        'fields' => array(
                                                'aud_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'برای چه کسانی می‌سازیم', 'width' => 'half' ),
                                                'aud_title'   => array( 'type' => 'text', 'label' => 'عنوان', 'default' => 'هر مصرف‌کننده‌ای، یک نیروگاه', 'width' => 'half' ),
                                                'aud_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'از ویلایی با قطعی مکرر تا کارخانه‌ای با فاکتور سنگین؛ اگر برق مصرف می‌کنید، جای خورشید در سقف یا زمین شما خالی است.' ),
                                                'aud_items'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'گروه‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'text', 'label' => 'توضیح' ),
                                                                'link'  => array( 'type' => 'text', 'label' => 'لینک (اختیاری)' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'factory', 'title' => 'صنایع و کارخانه‌ها', 'desc' => 'کاهش وابستگی به شبکه و مدیریت هزینه انرژی', 'link' => '' ),
                                                                array( 'icon' => 'building', 'title' => 'شرکت‌ها و مجتمع‌های تجاری', 'desc' => 'تأمین بخشی از برق مصرفی با انرژی خورشیدی', 'link' => '' ),
                                                                array( 'icon' => 'farm', 'title' => 'بخش کشاورزی', 'desc' => 'تأمین برق چاه‌ها، پمپ‌ها و تجهیزات آبیاری', 'link' => '' ),
                                                                array( 'icon' => 'leaf', 'title' => 'گلخانه و دامداری', 'desc' => 'تأمین انرژی پایدار و کاهش هزینه‌های برق', 'link' => '' ),
                                                                array( 'icon' => 'home', 'title' => 'ساختمان مسکونی و ویلا', 'desc' => 'سامانه‌های خورشیدی متناسب با مصرف خانوار', 'link' => '' ),
                                                                array( 'icon' => 'gov', 'title' => 'سازمان‌ها و مجموعه‌های دولتی', 'desc' => 'توسعه زیرساخت انرژی تجدیدپذیر', 'link' => '' ),
                                                                array( 'icon' => 'coin', 'title' => 'سرمایه‌گذاران و صاحبان زمین', 'desc' => 'احداث نیروگاه با هدف تولید برق و سرمایه‌گذاری', 'link' => '' ),
                                                                array( 'icon' => 'bolt', 'title' => 'مجموعه‌های پرمصرف', 'desc' => 'طراحی راهکار اختصاصی تأمین و مدیریت انرژی', 'link' => '' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پروژه‌ها و مقالات',
                                        'fields' => array(
                                                'proj_eyebrow' => array( 'type' => 'text', 'label' => 'پروژه‌ها — برچسب', 'default' => 'نمونه کارها', 'width' => 'half' ),
                                                'proj_title1'  => array( 'type' => 'text', 'label' => 'پروژه‌ها — عنوان ۱', 'default' => 'پروژه‌هایی که امروز', 'width' => 'half' ),
                                                'proj_title2'  => array( 'type' => 'text', 'label' => 'پروژه‌ها — عنوان ۲', 'default' => 'برای صاحبانشان برق می‌سازند', 'width' => 'half' ),
                                                'proj_btn'     => array( 'type' => 'text', 'label' => 'پروژه‌ها — دکمه', 'default' => 'همه پروژه‌ها', 'width' => 'half' ),
                                                'proj_count'   => array( 'type' => 'range', 'label' => 'پروژه‌ها — تعداد', 'default' => 3, 'min' => 1, 'max' => 9, 'unit' => 'مورد' ),
                                                'blog_eyebrow' => array( 'type' => 'text', 'label' => 'مقالات — برچسب', 'default' => 'دانشگاه خورشید', 'width' => 'half' ),
                                                'blog_title1'  => array( 'type' => 'text', 'label' => 'مقالات — عنوان ۱', 'default' => 'مقالات تخصصی برای', 'width' => 'half' ),
                                                'blog_title2'  => array( 'type' => 'text', 'label' => 'مقالات — عنوان ۲', 'default' => 'تصمیم‌گیری آگاهانه', 'width' => 'half' ),
                                                'blog_btn'     => array( 'type' => 'text', 'label' => 'مقالات — دکمه', 'default' => 'همه مقالات', 'width' => 'half' ),
                                                'blog_count'   => array( 'type' => 'range', 'label' => 'مقالات — تعداد', 'default' => 3, 'min' => 1, 'max' => 9, 'unit' => 'مورد' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'نظرات مشتریان',
                                        'fields' => array(
                                                'tst_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'رضایت مشتریان', 'width' => 'half' ),
                                                'tst_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'کارفرمایان ما', 'width' => 'half' ),
                                                'tst_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'چه می‌گویند؟', 'width' => 'half' ),
                                                'tst_items'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'نظرات',
                                                        'title_field' => 'name',
                                                        'fields'      => array(
                                                                'text'   => array( 'type' => 'textarea', 'label' => 'متن نظر' ),
                                                                'name'   => array( 'type' => 'text', 'label' => 'نام' ),
                                                                'role'   => array( 'type' => 'text', 'label' => 'سمت / شرکت' ),
                                                                'avatar' => array( 'type' => 'image', 'label' => 'تصویر' ),
                                                                'rating' => array( 'type' => 'select', 'label' => 'امتیاز', 'choices' => array( '5' => '۵', '4' => '۴', '3' => '۳' ) ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'text' => 'از امکان‌سنجی تا تحویل، همه‌چیز شفاف و طبق زمان‌بندی پیش رفت. فاکتور برق کارخانه ما تقریباً نصف شد.', 'name' => 'مهندس رضایی', 'role' => 'مدیر کارخانه — اصفهان', 'avatar' => '', 'rating' => '5' ),
                                                                array( 'text' => 'نیروگاه ۵۰ کیلوواتی ما بدون کوچک‌ترین وقفه در تولید نصب شد و تیم پشتیبانی همیشه در دسترس است.', 'name' => 'آقای کریمی', 'role' => 'صاحب مجتمع تجاری — کرج', 'avatar' => '', 'rating' => '5' ),
                                                                array( 'text' => 'برای چاه کشاورزی سیستم آفگرید گرفتیم؛ هزینه گازوئیل و دیزل کاملاً حذف شد.', 'name' => 'آقای موسوی', 'role' => 'کشاورز — یزد', 'avatar' => '', 'rating' => '4' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پرسش‌های متداول (صفحه اصلی)',
                                        'fields' => array(
                                                'faq_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'پرسش و پاسخ', 'width' => 'half' ),
                                                'faq_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'هر آنچه قبل از شروع', 'width' => 'half' ),
                                                'faq_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'باید بدانید', 'width' => 'half' ),
                                                'faq_count'   => array( 'type' => 'range', 'label' => 'تعداد پرسش', 'default' => 6, 'min' => 2, 'max' => 20, 'unit' => 'مورد' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'فراخوان پایانی',
                                        'fields' => array(
                                                'cta_title1' => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'آماده‌اید خورشید را به', 'width' => 'half' ),
                                                'cta_title2' => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'سرمایه تبدیل کنید؟', 'width' => 'half' ),
                                                'cta_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'همین امروز با کارشناسان ما صحبت کنید؛ امکان‌سنجی و مشاوره اولیه کاملاً رایگان است.' ),
                                                'cta_btn'    => array( 'type' => 'text', 'label' => 'دکمه', 'default' => 'درخواست مشاوره رایگان', 'width' => 'half' ),
                                                'cta_url'    => array( 'type' => 'text', 'label' => 'لینک دکمه', 'default' => '/contact', 'width' => 'half' ),
                                                'cta_image'  => array( 'type' => 'image', 'label' => 'تصویر پس‌زمینه', 'default' => '' ),
                                                'cta_overlay' => array( 'type' => 'range', 'label' => 'شفافیت پوشش تیره', 'default' => 80, 'min' => 0, 'max' => 100, 'unit' => '%' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'سیستم هوشمند (مانیتورینگ)',
                                        'desc'   => 'بخش معرفی قابلیت‌های هوشمند و مانیتورینگ از راه دور در صفحه اصلی؛ دکمه به برگه اختصاصی «سیستم‌های هوشمند» لینک می‌شود.',
                                        'fields' => array(
                                                'smart_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'هوشمند و متصل', 'width' => 'half' ),
                                                'smart_title1'  => array( 'type' => 'text', 'label' => 'عنوان خط اول', 'default' => 'نیروگاه شما در جیب شما:', 'width' => 'half' ),
                                                'smart_title2'  => array( 'type' => 'text', 'label' => 'عنوان خط دوم', 'default' => 'مانیتورینگ لحظه‌ای از راه دور', 'width' => 'half' ),
                                                'smart_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'تمام پنل‌ها و سیستم‌های خورشیدی سانیرما به‌صورت استاندارد هوشمند تحویل داده می‌شوند؛ تولید، مصرف و سلامت تجهیزات را لحظه‌ای از موبایل یا کامپیوتر پایش کنید.' ),
                                                'smart_image'   => array( 'type' => 'image', 'label' => 'تصویر اصلی', 'desc' => 'پیشنهاد: تصویر نیروگاه یا داشبورد مانیتورینگ.', 'default' => SANIRMA_URI . '/assets/demo/images/proj1.jpg' ),
                                                'smart_badge_enable' => array( 'type' => 'toggle', 'label' => 'نمایش نشان بالای تصویر', 'default' => 1 ),
                                                'smart_badge_text' => array( 'type' => 'text', 'label' => 'متن نشان بالای تصویر', 'default' => 'نمایش نمونه؛ داده زنده نیست', 'condition' => array( 'smart_badge_enable' => 1 ) ),
                                                'smart_overlay_enable' => array( 'type' => 'toggle', 'label' => 'نمایش کارت روی تصویر', 'default' => 1 ),
                                                'smart_image_stats_enable' => array( 'type' => 'toggle', 'label' => 'نمایش نکات کنار کارت تصویر', 'default' => 1 ),
                                                'smart_stats_icon' => array( 'type' => 'icon', 'label' => 'آیکون نکات روی تصویر', 'default' => 'check' ),
                                                'smart_btn_icon' => array( 'type' => 'icon', 'label' => 'آیکون دکمه', 'default' => 'arrow' ),
                                                'smart_live_value' => array( 'type' => 'text', 'label' => 'کارت روی تصویر: مقدار', 'desc' => 'مقدار نمایشی روی کارت «تولید اکنون».', 'default' => 'پایش تولید و مصرف', 'width' => 'half' ),
                                                'smart_live_label' => array( 'type' => 'text', 'label' => 'کارت روی تصویر: عنوان', 'default' => 'نمایش نمونه؛ داده زنده نیست', 'width' => 'half' ),
                                                'smart_image_alt' => array( 'type' => 'text', 'label' => 'متن جایگزین تصویر', 'default' => 'پنل‌های نیروگاه خورشیدی' ),
                                                'smart_stats_enable' => array( 'type' => 'toggle', 'label' => 'نمایش نکات برجسته', 'default' => 1 ),
                                                'smart_stats'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'آمار',
                                                        'title_field' => 'value',
                                                        'fields'      => array(
                                                                'value' => array( 'type' => 'text', 'label' => 'مقدار' ),
                                                                'label' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'value' => 'آنلاین', 'label' => 'پایش از راه دور' ),
                                                                array( 'value' => 'یکپارچه', 'label' => 'مشاهده وضعیت تجهیزات' ),
                                                                array( 'value' => 'لحظه‌ای', 'label' => 'گزارش تولید و مصرف' ),
                                                        ),
                                                ),
                                                'smart_features' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'قابلیت‌های هوشمند',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'gauge', 'title' => 'پایش لحظه‌ای تولید', 'desc' => 'مشاهده قدرت لحظه‌ای، نمودار تولید روز/ماه و مقایسه با عملکرد مورد انتظار.' ),
                                                                array( 'icon' => 'chat', 'title' => 'هشدار هوشمند خطا', 'desc' => 'بررسی خطاها و افت عملکرد از راه دور؛ نوع اعلان‌ها متناسب با تجهیزات و سامانه پایش پروژه تعیین می‌شود.' ),
                                                                array( 'icon' => 'target', 'title' => 'مدیریت مصرف', 'desc' => 'مشاهده تولید و مصرف و تصمیم‌گیری برای استفاده بهتر از انرژی بر اساس داده‌های واقعی.' ),
                                                                array( 'icon' => 'headset', 'title' => 'پشتیبانی از راه دور', 'desc' => 'تیم فنی با بررسی اطلاعات سامانه، وضعیت عملکرد را ارزیابی و برای عیب‌یابی شما را راهنمایی می‌کند.' ),
                                                        ),
                                                ),
                                                'smart_btn'  => array( 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'معرفی کامل قابلیت‌های هوشمند', 'width' => 'half' ),
                                                'smart_link' => array( 'type' => 'text', 'label' => 'لینک دکمه', 'desc' => 'پیش‌فرض به برگه اختصاصی سیستم‌های هوشمند می‌رود.', 'default' => '/smart', 'width' => 'half' ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- inner pages */
                'pages'      => array(
                        'label'  => 'صفحات داخلی',
                        'icon'   => 'dashicons-admin-page',
                        'panels' => array(
                                array(
                                        'title'  => 'سربرگ برگه‌ها (هیرو مشترک)',
                                        'desc'   => 'این تنظیم روی سربرگ تصویری همهٔ برگه‌ها و آرشیوها اثر می‌گذارد؛ میزان نمایان‌بودن تصویر پس‌زمینه را تعیین می‌کند.',
                                        'fields' => array(
                                                'hero_image_opacity' => array( 'type' => 'range', 'label' => 'وضوح تصویر سربرگ', 'desc' => 'درصد نمایان‌بودن تصویر پس‌زمینهٔ سربرگ برگه‌ها؛ عدد بالاتر = تصویر واضح‌تر.', 'default' => 20, 'min' => 5, 'max' => 100, 'step' => 5, 'unit' => '٪' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'آرشیو پکیج‌ها',
                                        'fields' => array(
                                                'arc_pkg_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'پکیج‌ها و نیروگاه‌ها', 'width' => 'half' ),
                                                'arc_pkg_title'   => array( 'type' => 'text', 'label' => 'عنوان', 'default' => 'پکیجی متناسب با مصرف و بودجه شما', 'width' => 'half' ),
                                                'arc_pkg_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'از پکیج‌های خانگی آفگرید تا نیروگاه‌های صنعتی مقیاس بزرگ؛ همه با تجهیزات اصیل، طراحی مهندسی و پشتیبانی بلندمدت.' ),
                                                'arc_pkg_image'   => array( 'type' => 'image', 'label' => 'تصویر سربرگ', 'default' => '' ),
                                                'arc_pkg_filter'  => array( 'type' => 'toggle', 'label' => 'نمایش فیلتر دسته‌ها', 'default' => 1 ),
                                                'arc_pkg_cols'    => array( 'type' => 'select', 'label' => 'تعداد ستون', 'default' => '3', 'choices' => array( '2' => 'دو', '3' => 'سه', '4' => 'چهار' ) ),
                                                'arc_pkg_cta'     => array( 'type' => 'toggle', 'label' => 'نمایش فراخوان انتهای صفحه', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'آرشیو پروژه‌ها',
                                        'fields' => array(
                                                'arc_prj_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'نمونه کارها', 'width' => 'half' ),
                                                'arc_prj_title'   => array( 'type' => 'text', 'label' => 'عنوان', 'default' => 'پروژه‌هایی که امروز برق می‌سازند', 'width' => 'half' ),
                                                'arc_prj_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'گزیده‌ای از نیروگاه‌های اجراشده در حوزه‌های صنعتی، کشاورزی، تجاری و مسکونی.' ),
                                                'arc_prj_image'   => array( 'type' => 'image', 'label' => 'تصویر سربرگ', 'default' => '' ),
                                                'arc_prj_cols'    => array( 'type' => 'select', 'label' => 'تعداد ستون', 'default' => '3', 'choices' => array( '2' => 'دو', '3' => 'سه', '4' => 'چهار' ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'آرشیو فروشگاه',
                                        'fields' => array(
                                                'arc_prd_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'فروشگاه تجهیزات', 'width' => 'half' ),
                                                'arc_prd_title'   => array( 'type' => 'text', 'label' => 'عنوان', 'default' => 'تجهیزات اصیل با گارانتی معتبر', 'width' => 'half' ),
                                                'arc_prd_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'پنل، اینورتر، باتری، سازه و متعلقات — با مشاوره فنی رایگان برای انتخاب درست.' ),
                                                'arc_prd_image'   => array( 'type' => 'image', 'label' => 'تصویر سربرگ', 'default' => '' ),
                                                'arc_prd_cols'    => array( 'type' => 'select', 'label' => 'تعداد ستون', 'default' => '4', 'choices' => array( '2' => 'دو', '3' => 'سه', '4' => 'چهار' ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'آرشیو خدمات و مقالات',
                                        'fields' => array(
                                                'arc_srv_eyebrow' => array( 'type' => 'text', 'label' => 'خدمات — برچسب', 'default' => 'زنجیره خدمات یکپارچه', 'width' => 'half' ),
                                                'arc_srv_title'   => array( 'type' => 'text', 'label' => 'خدمات — عنوان', 'default' => 'خدمات یکپارچه سانیرما', 'width' => 'half' ),
                                                'arc_srv_desc'    => array( 'type' => 'textarea', 'label' => 'خدمات — توضیح', 'default' => 'از مشاوره و امکان‌سنجی تا نصب، راه‌اندازی و پشتیبانی بلندمدت نیروگاه شما.' ),
                                                'arc_blog_eyebrow' => array( 'type' => 'text', 'label' => 'مقالات — برچسب', 'default' => 'دانشگاه خورشید', 'width' => 'half' ),
                                                'arc_blog_title'  => array( 'type' => 'text', 'label' => 'مقالات — عنوان', 'default' => 'مقالات و راهنماهای تخصصی', 'width' => 'half' ),
                                                'arc_blog_desc'   => array( 'type' => 'textarea', 'label' => 'مقالات — توضیح', 'default' => 'هر آنچه برای تصمیم‌گیری درست درباره نیروگاه خورشیدی لازم است بدانید.' ),
                                                'blog_sidebar'    => array( 'type' => 'toggle', 'label' => 'نمایش ستون کناری در وبلاگ', 'default' => 1 ),
                                                'blog_cols'       => array( 'type' => 'select', 'label' => 'تعداد ستون مقالات', 'default' => '2', 'choices' => array( '2' => 'دو', '3' => 'سه' ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'صفحه تماس',
                                        'fields' => array(
                                                'contact_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب سربرگ', 'default' => 'تماس و درخواست', 'width' => 'half' ),
                                                'contact_title'   => array( 'type' => 'text', 'label' => 'عنوان سربرگ', 'default' => 'اولین گام پروژه شما؛ یک تماس ساده', 'width' => 'half' ),
                                                'contact_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح سربرگ', 'default' => 'مشاوره، استعلام قیمت، پیش‌فاکتور و درخواست اجرای پروژه — از هر مسیری که راحت‌ترید؛ جلسه مشاوره اولیه رایگان و بدون تعهد است.' ),
                                                'contact_faq'     => array( 'type' => 'toggle', 'label' => 'نمایش پرسش‌های متداول در صفحه تماس', 'default' => 1 ),
                                                'contact_channels' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'کانال‌های ارتباطی',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'value' => array( 'type' => 'text', 'label' => 'مقدار نمایشی' ),
                                                                'link'  => array( 'type' => 'text', 'label' => 'لینک' ),
                                                                'note'  => array( 'type' => 'text', 'label' => 'توضیح کوتاه' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'phone', 'title' => 'تماس تلفنی', 'value' => '۰۲ - ۳۷۸ ۲۱۰۰', 'link' => 'tel:+982634782100', 'note' => 'پاسخگویی در ساعات اداری' ),
                                                                array( 'icon' => 'whatsapp', 'title' => 'واتساپ', 'value' => 'ارسال مدارک و تصاویر پروژه', 'link' => 'https://wa.me/989126402810', 'note' => 'پاسخ سریع' ),
                                                                array( 'icon' => 'eitaa', 'title' => 'ایتا', 'value' => 'کانال و پشتیبانی', 'link' => 'https://eitaa.com/sunirma', 'note' => 'اطلاع‌رسانی پروژه‌ها' ),
                                                                array( 'icon' => 'mail', 'title' => 'ایمیل', 'value' => 'info@sunirma.ir', 'link' => 'mailto:info@sunirma.ir', 'note' => 'برای مدارک و RFQ' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'صفحه ۴۰۴ و جستجو',
                                        'fields' => array(
                                                'e404_title' => array( 'type' => 'text', 'label' => '۴۰۴ — عنوان', 'default' => 'صفحه‌ای که دنبالش بودید پیدا نشد' ),
                                                'e404_desc'  => array( 'type' => 'textarea', 'label' => '۴۰۴ — توضیح', 'default' => 'شاید آدرس تغییر کرده باشد. از منوی بالا یا دکمه زیر مسیر خود را ادامه دهید.' ),
                                                'e404_btn'   => array( 'type' => 'text', 'label' => '۴۰۴ — دکمه', 'default' => 'بازگشت به خانه', 'width' => 'half' ),
                                                'search_title' => array( 'type' => 'text', 'label' => 'جستجو — عنوان', 'default' => 'نتایج جستجو', 'width' => 'half' ),
                                        ),
                                ),
                        ),
                ),


                /* ---------------------------------------------------------- singles */
                'singles'    => array(
                        'label'  => 'صفحات تکی و برچسب‌ها',
                        'icon'   => 'dashicons-media-text',
                        'panels' => array(
                                array(
                                        'title'  => 'صفحه تکی پکیج',
                                        'fields' => array(
                                                'sp_uses'      => array( 'type' => 'text', 'label' => 'عنوان موارد مصرف', 'default' => 'موارد مصرف', 'width' => 'half' ),
                                                'sp_equipment' => array( 'type' => 'text', 'label' => 'عنوان تجهیزات', 'default' => 'تجهیزات پکیج', 'width' => 'half' ),
                                                'sp_benefits'  => array( 'type' => 'text', 'label' => 'عنوان مزایا', 'default' => 'مزایا', 'width' => 'half' ),
                                                'sp_extra'     => array( 'type' => 'text', 'label' => 'عنوان جدول مشخصات', 'default' => 'مشخصات تکمیلی', 'width' => 'half' ),
                                                'sp_btn1'      => array( 'type' => 'text', 'label' => 'دکمه اصلی', 'default' => 'استعلام قیمت و مشاوره', 'width' => 'half' ),
                                                'sp_btn2'      => array( 'type' => 'text', 'label' => 'دکمه دوم', 'default' => 'مشاهده همه پکیج‌ها', 'width' => 'half' ),
                                                'sp_form'      => array( 'type' => 'toggle', 'label' => 'نمایش فرم استعلام در پایین صفحه', 'default' => 1 ),
                                                'sp_form_title' => array( 'type' => 'text', 'label' => 'عنوان فرم', 'default' => 'استعلام قیمت این پکیج', 'condition' => array( 'sp_form' => 1 ) ),
                                                'sp_related'   => array( 'type' => 'toggle', 'label' => 'نمایش پکیج‌های مشابه', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'صفحه تکی پروژه، محصول و خدمت',
                                        'fields' => array(
                                                'spr_btn'      => array( 'type' => 'text', 'label' => 'پروژه — دکمه', 'default' => 'پروژه مشابه می‌خواهم', 'width' => 'half' ),
                                                'spr_specs'    => array( 'type' => 'text', 'label' => 'پروژه — عنوان جدول', 'default' => 'مشخصات پروژه', 'width' => 'half' ),
                                                'spd_btn'      => array( 'type' => 'text', 'label' => 'محصول — دکمه', 'default' => 'استعلام و خرید', 'width' => 'half' ),
                                                'spd_specs'    => array( 'type' => 'text', 'label' => 'محصول — عنوان مشخصات فنی', 'default' => 'مشخصات فنی', 'width' => 'half' ),
                                                'spd_content'  => array( 'type' => 'toggle', 'label' => 'محصول — نمایش توضیحات کامل (محتوای نوشته)', 'default' => 1, 'width' => 'half' ),
                                                'spd_content_title' => array( 'type' => 'text', 'label' => 'محصول — عنوان بخش توضیحات', 'default' => 'توضیحات محصول', 'width' => 'half', 'condition' => array( 'spd_content' => 1 ) ),
                                                'spd_features' => array( 'type' => 'text', 'label' => 'محصول — عنوان ویژگی‌ها', 'default' => 'ویژگی‌های محصول', 'width' => 'half' ),
                                                'sps_points'   => array( 'type' => 'text', 'label' => 'خدمت — عنوان سرفصل‌ها', 'default' => 'سرفصل‌های این خدمت', 'width' => 'half' ),
                                                'sps_btn'      => array( 'type' => 'text', 'label' => 'خدمت — دکمه', 'default' => 'درخواست این خدمت', 'width' => 'half' ),
                                                'sp_related_title' => array( 'type' => 'text', 'label' => 'عنوان بخش موارد مشابه', 'default' => 'موارد مشابه', 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'صفحه تکی خدمات — چیدمان کامل',
                                        'desc'   => 'هر بخش صفحه خدمت را می‌توانید روشن/خاموش کرده و عنوانش را تغییر دهید. محتوای هر خدمت از متاباکس همان خدمت خوانده می‌شود و اگر خالی باشد از مقادیر پیش‌فرض زیر استفاده می‌شود.',
                                        'fields' => array(
                                                'svc_intro'         => array( 'type' => 'toggle', 'label' => 'بخش معرفی و آمار', 'default' => 1 ),
                                                'svc_points_on'     => array( 'type' => 'toggle', 'label' => 'بخش سرفصل‌ها', 'default' => 1, 'width' => 'half' ),
                                                'svc_points_title'  => array( 'type' => 'text', 'label' => 'عنوان سرفصل‌ها', 'default' => 'سرفصل‌های این خدمت', 'width' => 'half', 'condition' => array( 'svc_points_on' => 1 ) ),
                                                'svc_deliv_on'      => array( 'type' => 'toggle', 'label' => 'بخش خروجی‌ها', 'default' => 1, 'width' => 'half' ),
                                                'svc_deliv_title'   => array( 'type' => 'text', 'label' => 'عنوان خروجی‌ها', 'default' => 'چه چیزی تحویل می‌گیرید؟', 'width' => 'half', 'condition' => array( 'svc_deliv_on' => 1 ) ),
                                                'svc_steps_on'      => array( 'type' => 'toggle', 'label' => 'بخش مراحل انجام کار', 'default' => 1, 'width' => 'half' ),
                                                'svc_steps_title'   => array( 'type' => 'text', 'label' => 'عنوان مراحل', 'default' => 'مراحل انجام کار', 'width' => 'half', 'condition' => array( 'svc_steps_on' => 1 ) ),
                                                'svc_steps_default' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'مراحل پیش‌فرض (وقتی خدمتی مرحله ندارد)',
                                                        'title_field' => 'title',
                                                        'condition'   => array( 'svc_steps_on' => 1 ),
                                                        'fields'      => array(
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان مرحله' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'title' => 'ثبت درخواست', 'desc' => 'فرم کوتاه این صفحه را پر می‌کنید یا تماس می‌گیرید.' ),
                                                                array( 'title' => 'بررسی اولیه و مشاوره', 'desc' => 'کارشناس ما شرایط، مصرف و محل پروژه را بررسی می‌کند.' ),
                                                                array( 'title' => 'ارائه راهکار و برآورد', 'desc' => 'راهکار فنی، زمان‌بندی و برآورد سرمایه‌گذاری ارائه می‌شود.' ),
                                                                array( 'title' => 'اجرا و تحویل', 'desc' => 'پس از تأیید شما، اجرا آغاز و در پایان تحویل و آموزش انجام می‌شود.' ),
                                                        ),
                                                ),
                                                'svc_faq_on'        => array( 'type' => 'toggle', 'label' => 'بخش پرسش‌های متداول', 'default' => 1, 'width' => 'half' ),
                                                'svc_faq_title'     => array( 'type' => 'text', 'label' => 'عنوان پرسش‌ها', 'default' => 'پرسش‌های متداول درباره این خدمت', 'width' => 'half', 'condition' => array( 'svc_faq_on' => 1 ) ),
                                                'svc_form_on'       => array( 'type' => 'toggle', 'label' => 'فرم درخواست در ستون کناری', 'default' => 1, 'width' => 'half' ),
                                                'svc_form_title'    => array( 'type' => 'text', 'label' => 'عنوان فرم', 'default' => 'درخواست این خدمت', 'width' => 'half', 'condition' => array( 'svc_form_on' => 1 ) ),
                                                'svc_form_note'     => array( 'type' => 'text', 'label' => 'توضیح زیر فرم', 'default' => 'کارشناس ما حداکثر تا یک روز کاری تماس می‌گیرد.', 'condition' => array( 'svc_form_on' => 1 ) ),
                                                'svc_contact_box'   => array( 'type' => 'toggle', 'label' => 'کارت تماس سریع در ستون کناری', 'default' => 1 ),
                                                'svc_related_on'    => array( 'type' => 'toggle', 'label' => 'خدمات مرتبط', 'default' => 1, 'width' => 'half' ),
                                                'svc_related_title' => array( 'type' => 'text', 'label' => 'عنوان خدمات مرتبط', 'default' => 'خدمات مرتبط', 'width' => 'half', 'condition' => array( 'svc_related_on' => 1 ) ),
                                                'svc_related_count' => array( 'type' => 'range', 'label' => 'تعداد خدمات مرتبط', 'default' => 3, 'min' => 2, 'max' => 6, 'unit' => 'مورد', 'condition' => array( 'svc_related_on' => 1 ) ),
                                                'svc_projects_on'   => array( 'type' => 'toggle', 'label' => 'نمونه پروژه‌های مرتبط', 'default' => 1, 'width' => 'half' ),
                                                'svc_projects_title' => array( 'type' => 'text', 'label' => 'عنوان نمونه پروژه‌ها', 'default' => 'نمونه پروژه‌های اجراشده', 'width' => 'half', 'condition' => array( 'svc_projects_on' => 1 ) ),
                                                'svc_cta_on'        => array( 'type' => 'toggle', 'label' => 'نوار فراخوان پایانی', 'default' => 1 ),
                                                'svc_cta_title'     => array( 'type' => 'text', 'label' => 'عنوان فراخوان', 'default' => 'برای شروع همین امروز مشاوره بگیرید', 'condition' => array( 'svc_cta_on' => 1 ) ),
                                                'svc_cta_desc'      => array( 'type' => 'textarea', 'label' => 'توضیح فراخوان', 'default' => 'جلسه مشاوره اولیه رایگان است و هیچ تعهدی ایجاد نمی‌کند.', 'condition' => array( 'svc_cta_on' => 1 ) ),
                                                'svc_cta_btn'       => array( 'type' => 'text', 'label' => 'متن دکمه فراخوان', 'default' => 'درخواست مشاوره رایگان', 'width' => 'half', 'condition' => array( 'svc_cta_on' => 1 ) ),
                                                'svc_cta_url'       => array( 'type' => 'text', 'label' => 'لینک دکمه فراخوان', 'default' => '/contact', 'width' => 'half', 'condition' => array( 'svc_cta_on' => 1 ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'صفحه تکی مقاله',
                                        'fields' => array(
                                                'post_sidebar'  => array( 'type' => 'toggle', 'label' => 'ستون کناری در مقاله', 'default' => 1 ),
                                                'post_related'  => array( 'type' => 'toggle', 'label' => 'مقالات مرتبط', 'default' => 1 ),
                                                'post_related_title' => array( 'type' => 'text', 'label' => 'عنوان مقالات مرتبط', 'default' => 'مقالات مرتبط', 'condition' => array( 'post_related' => 1 ) ),
                                                'post_related_count' => array( 'type' => 'range', 'label' => 'تعداد مقالات مرتبط', 'default' => 3, 'min' => 1, 'max' => 6, 'unit' => 'مورد', 'condition' => array( 'post_related' => 1 ) ),
                                                'post_cta'      => array( 'type' => 'toggle', 'label' => 'باکس فراخوان انتهای مقاله', 'default' => 1 ),
                                                'post_cta_title' => array( 'type' => 'text', 'label' => 'عنوان باکس', 'default' => 'سوالی درباره این موضوع دارید؟', 'condition' => array( 'post_cta' => 1 ) ),
                                                'post_cta_desc' => array( 'type' => 'text', 'label' => 'توضیح باکس', 'default' => 'کارشناسان سانیرما رایگان راهنمایی می‌کنند.', 'condition' => array( 'post_cta' => 1 ) ),
                                                'post_cta_btn'  => array( 'type' => 'text', 'label' => 'دکمه باکس', 'default' => 'مشاوره رایگان', 'condition' => array( 'post_cta' => 1 ) ),
                                                'post_share'    => array( 'type' => 'toggle', 'label' => 'دکمه‌های اشتراک‌گذاری', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'برچسب‌های تکراری کارت‌ها',
                                        'fields' => array(
                                                'lbl_price'     => array( 'type' => 'text', 'label' => 'برچسب قیمت', 'default' => 'قیمت:', 'width' => 'half' ),
                                                'lbl_quote'     => array( 'type' => 'text', 'label' => 'متن جایگزین قیمت', 'default' => 'استعلام رایگان', 'width' => 'half' ),
                                                'lbl_view_pkg'  => array( 'type' => 'text', 'label' => 'دکمه کارت پکیج', 'default' => 'مشاهده پکیج', 'width' => 'half' ),
                                                'lbl_view_prd'  => array( 'type' => 'text', 'label' => 'دکمه کارت محصول', 'default' => 'جزئیات', 'width' => 'half' ),
                                                'lbl_read'      => array( 'type' => 'text', 'label' => 'دکمه کارت مقاله', 'default' => 'مطالعه مقاله', 'width' => 'half' ),
                                                'lbl_popular'   => array( 'type' => 'text', 'label' => 'برچسب پرفروش', 'default' => 'پرفروش‌ترین', 'width' => 'half' ),
                                                'lbl_minutes'   => array( 'type' => 'text', 'label' => 'پسوند زمان مطالعه', 'default' => 'مطالعه', 'width' => 'half' ),
                                                'lbl_empty'     => array( 'type' => 'text', 'label' => 'متن نبود محتوا', 'default' => 'موردی برای نمایش وجود ندارد.', 'width' => 'half' ),
                                        ),
                                ),
                        ),
                ),


                /* ---------------------------------------------------------- packages page */
                'packagespage' => array(
                        'label'  => 'صفحه پکیج‌ها (پیشرفته)',
                        'icon'   => 'dashicons-superhero',
                        'panels' => array(
                                array(
                                        'title'  => 'ساختار صفحه',
                                        'desc'   => 'صفحه پکیج‌ها به بخش‌های آفگرید، آن‌گرید، هیبرید و مقیاس بزرگ تقسیم می‌شود؛ هر بخش را می‌توانید مستقل تنظیم کنید.',
                                        'fields' => array(
                                                'pkgpage_subnav'   => array( 'type' => 'toggle', 'label' => 'نوار پیمایش چسبان دسته‌ها', 'default' => 1 ),
                                                'pkgpage_layout'   => array(
                                                        'type'    => 'select',
                                                        'label'   => 'نوع نمایش',
                                                        'default' => 'sections',
                                                        'choices' => array( 'sections' => 'بخش‌بندی‌شده (مثل طرح اصلی)', 'grid' => 'شبکه ساده با فیلتر' ),
                                                ),
                                                'pkgpage_card'     => array(
                                                        'type'    => 'select',
                                                        'label'   => 'نوع کارت پکیج',
                                                        'default' => 'rich',
                                                        'choices' => array( 'rich' => 'کامل (مصرف، مزایا، تجهیزات، جدول)', 'compact' => 'فشرده' ),
                                                ),
                                                'pkg_off_eyebrow'  => array( 'type' => 'text', 'label' => 'آفگرید — برچسب', 'default' => 'مستقل از شبکه', 'width' => 'half' ),
                                                'pkg_off_title1'   => array( 'type' => 'text', 'label' => 'آفگرید — عنوان ۱', 'default' => 'سیستم‌های آفگرید؛', 'width' => 'half' ),
                                                'pkg_off_title2'   => array( 'type' => 'text', 'label' => 'آفگرید — عنوان ۲', 'default' => 'برق، حتی وقتی شبکه نیست', 'width' => 'half' ),
                                                'pkg_off_desc'     => array( 'type' => 'textarea', 'label' => 'آفگرید — توضیح', 'default' => 'سیستم‌های مستقل از شبکه با باتری، برای مناطقی که برق ندارند یا قطعی مکرر دارند؛ از پکیج اضطراری ۱.۵ کیلووات تا ۵ کیلووات مصارف روزمره.' ),
                                                'pkg_on_eyebrow'   => array( 'type' => 'text', 'label' => 'آن‌گرید — برچسب', 'default' => 'متصل به شبکه', 'width' => 'half' ),
                                                'pkg_on_title1'    => array( 'type' => 'text', 'label' => 'آن‌گرید — عنوان ۱', 'default' => 'آن‌گرید؛ برق پاک که', 'width' => 'half' ),
                                                'pkg_on_title2'    => array( 'type' => 'text', 'label' => 'آن‌گرید — عنوان ۲', 'default' => 'هم صرفه‌جویی است، هم درآمد', 'width' => 'half' ),
                                                'pkg_on_desc'      => array( 'type' => 'textarea', 'label' => 'آن‌گرید — توضیح', 'default' => 'نیروگاه متصل به شبکه بدون باتری؛ برق تولیدی مصرف و مازاد آن با قرارداد تضمینی به شبکه فروخته می‌شود.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'جدول مقایسه آفگرید',
                                        'fields' => array(
                                                'tbl_off_title' => array( 'type' => 'text', 'label' => 'عنوان جدول', 'default' => 'مقایسه فنی پکیج‌های آفگرید' ),
                                                'tbl_off_cols'  => array( 'type' => 'text', 'label' => 'ستون‌ها (با کاما)', 'default' => 'اقتصادی ۱.۵kW,استاندارد ۳kW,ویژه ۵kW' ),
                                                'tbl_off_rows'  => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'ردیف‌ها',
                                                        'title_field' => 'label',
                                                        'fields'      => array(
                                                                'label' => array( 'type' => 'text', 'label' => 'عنوان ردیف' ),
                                                                'c1'    => array( 'type' => 'text', 'label' => 'ستون ۱' ),
                                                                'c2'    => array( 'type' => 'text', 'label' => 'ستون ۲' ),
                                                                'c3'    => array( 'type' => 'text', 'label' => 'ستون ۳' ),
                                                        ),
                                                        'default'     => array(),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'جدول مقایسه آن‌گرید',
                                        'fields' => array(
                                                'tbl_on_title' => array( 'type' => 'text', 'label' => 'عنوان جدول', 'default' => 'مقایسه فنی پکیج‌های آن‌گرید' ),
                                                'tbl_on_cols'  => array( 'type' => 'text', 'label' => 'ستون‌ها (با کاما)', 'default' => 'تجاری کوچک ۱۰kW,تجاری متوسط ۳۰kW,تجاری-صنعتی ۵۰kW' ),
                                                'tbl_on_rows'  => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'ردیف‌ها',
                                                        'title_field' => 'label',
                                                        'fields'      => array(
                                                                'label' => array( 'type' => 'text', 'label' => 'عنوان ردیف' ),
                                                                'c1'    => array( 'type' => 'text', 'label' => 'ستون ۱' ),
                                                                'c2'    => array( 'type' => 'text', 'label' => 'ستون ۲' ),
                                                                'c3'    => array( 'type' => 'text', 'label' => 'ستون ۳' ),
                                                        ),
                                                        'default'     => array(),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'بخش هیبرید',
                                        'fields' => array(
                                                'hyb_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'ترکیب هوشمند', 'width' => 'half' ),
                                                'hyb_title1'  => array( 'type' => 'text', 'label' => 'عنوان ۱', 'default' => 'هیبریدی؛ هم در شبکه،', 'width' => 'half' ),
                                                'hyb_title2'  => array( 'type' => 'text', 'label' => 'عنوان ۲', 'default' => 'هم با ذخیره‌سازی', 'width' => 'half' ),
                                                'hyb_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'سیستم هیبرید ترکیبی از آن‌گرید و آفگرید است؛ هم از شبکه استفاده می‌کند، هم انرژی را در باتری ذخیره می‌کند تا در قطعی‌ها برق داشته باشید.' ),
                                                'hyb_flow'    => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'مراحل جریان انرژی',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'text', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'sun', 'title' => 'پنل خورشیدی', 'desc' => 'تولید در روز' ),
                                                                array( 'icon' => 'inverter', 'title' => 'اینورتر هیبرید', 'desc' => 'مدیریت هوشمند' ),
                                                                array( 'icon' => 'battery', 'title' => 'باتری ذخیره‌سازی', 'desc' => 'انرژی برای شب' ),
                                                                array( 'icon' => 'bolt', 'title' => 'شبکه + مصرف', 'desc' => 'تأمین و فروش' ),
                                                        ),
                                                ),
                                                'hyb_benefits' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'مزایای هیبرید',
                                                        'title_field' => 'text',
                                                        'fields'      => array( 'text' => array( 'type' => 'text', 'label' => 'مزیت' ) ),
                                                        'default'     => array(),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'بخش مقیاس بزرگ',
                                        'fields' => array(
                                                'lrg_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'خورشید در خدمت صنعت', 'width' => 'half' ),
                                                'lrg_title1'  => array( 'type' => 'text', 'label' => 'عنوان ۱', 'default' => 'نیروگاه‌های مقیاس بزرگ؛', 'width' => 'half' ),
                                                'lrg_title2'  => array( 'type' => 'text', 'label' => 'عنوان ۲', 'default' => 'سرمایه‌گذاری استراتژیک', 'width' => 'half' ),
                                                'lrg_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'طراحی و اجرای نیروگاه‌های چند مگاواتی روی زمین یا پشت‌بام واحدهای صنعتی، با مطالعات فنی-اقتصادی و پیگیری مجوزهای اتصال به شبکه.' ),
                                                'lrg_items'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'ویژگی‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'text', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'gauge', 'title' => 'ظرفیت پروژه‌ها', 'desc' => 'از ۱۰۰ کیلووات تا چند مگاوات' ),
                                                                array( 'icon' => 'draft', 'title' => 'مطالعات کامل', 'desc' => 'فنی، اقتصادی و اتصال به شبکه' ),
                                                                array( 'icon' => 'bank', 'title' => 'مدل همکاری', 'desc' => 'EPC، سرمایه‌گذاری یا مشارکت' ),
                                                                array( 'icon' => 'headset', 'title' => 'بهره‌برداری', 'desc' => 'پایش و نگهداری بلندمدت' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- forms */
                'forms'      => array(
                        'label'  => 'فرم‌های چندمرحله‌ای',
                        'icon'   => 'dashicons-feedback',
                        'panels' => array(
                                array(
                                        'title'  => 'رفتار فرم‌ها',
                                        'desc'   => 'صفحه تماس می‌تواند چند فرم تب‌دار داشته باشد (مشاوره، استعلام قیمت، درخواست اجرا).',
                                        'fields' => array(
                                                'forms_tabs'      => array( 'type' => 'toggle', 'label' => 'فرم تب‌دار در صفحه تماس', 'default' => 1 ),
                                                'forms_code'      => array( 'type' => 'toggle', 'label' => 'نمایش کد پیگیری پس از ثبت', 'default' => 1 ),
                                                'forms_code_pre'  => array( 'type' => 'text', 'label' => 'پیشوند کد پیگیری', 'default' => 'ES-1404-', 'condition' => array( 'forms_code' => 1 ) ),
                                                'forms_success_t' => array( 'type' => 'text', 'label' => 'عنوان پیام موفقیت', 'default' => 'درخواست شما ثبت شد' ),
                                                'forms_success_d' => array( 'type' => 'textarea', 'label' => 'متن پیام موفقیت', 'default' => 'کارشناسان ما حداکثر تا ۲۴ ساعت آینده با شما تماس می‌گیرند. در صورت فوریت، از واتساپ یا تلفن همراه با ما در تماس باشید.' ),
                                                'forms_reset'     => array( 'type' => 'text', 'label' => 'متن دکمه ثبت درخواست جدید', 'default' => 'ثبت درخواست جدید' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'تب‌ها و فیلدها',
                                        'desc'   => 'برای هر فیلد: نوع را انتخاب کنید و در صورت نیاز گزینه‌ها را با کاما بنویسید. عرض «کامل» یعنی تمام‌عرض فرم.',
                                        'fields' => array(
                                                'form_tabs' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'تب‌های فرم',
                                                        'title_field' => 'label',
                                                        'fields'      => array(
                                                                'key'   => array( 'type' => 'text', 'label' => 'شناسه (انگلیسی)' ),
                                                                'label' => array( 'type' => 'text', 'label' => 'عنوان تب' ),
                                                                'btn'   => array( 'type' => 'text', 'label' => 'متن دکمه ثبت' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'key' => 'consult', 'label' => 'درخواست مشاوره', 'btn' => 'ثبت درخواست مشاوره' ),
                                                                array( 'key' => 'quote', 'label' => 'استعلام قیمت و پیش‌فاکتور', 'btn' => 'ارسال استعلام' ),
                                                                array( 'key' => 'project', 'label' => 'درخواست اجرای پروژه', 'btn' => 'ثبت درخواست اجرا' ),
                                                        ),
                                                ),
                                                'form_fields' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'فیلدهای فرم',
                                                        'title_field' => 'label',
                                                        'fields'      => array(
                                                                'tab'      => array( 'type' => 'text', 'label' => 'شناسه تب' ),
                                                                'name'     => array( 'type' => 'text', 'label' => 'نام فیلد (انگلیسی)' ),
                                                                'label'    => array( 'type' => 'text', 'label' => 'برچسب' ),
                                                                'type'     => array( 'type' => 'select', 'label' => 'نوع', 'choices' => array( 'text' => 'متن', 'tel' => 'تلفن', 'email' => 'ایمیل', 'select' => 'انتخابی', 'textarea' => 'متن بلند', 'checkbox' => 'تیک' ) ),
                                                                'options'  => array( 'type' => 'textarea', 'label' => 'گزینه‌ها (با کاما)' ),
                                                                'required' => array( 'type' => 'select', 'label' => 'الزامی', 'choices' => array( '0' => 'خیر', '1' => 'بله' ) ),
                                                                'width'    => array( 'type' => 'select', 'label' => 'عرض', 'choices' => array( 'half' => 'نصف', 'full' => 'کامل' ) ),
                                                                'ph'       => array( 'type' => 'text', 'label' => 'راهنمای داخل فیلد' ),
                                                        ),
                                                        'default'     => array(),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- cart */
                'cart'       => array(
                        'label'  => 'سبد خرید (ووکامرس)',
                        'icon'   => 'dashicons-cart',
                        'panels' => array(
                                array(
                                        'title'  => 'سبد خرید و پرداخت چهار مرحله‌ای',
                                        'desc'   => 'سبد خرید بر پایه ووکامرس: بازدیدکننده تجهیزات را به سبد اضافه می‌کند و در چهار مرحله (سبد، اطلاعات تماس، بازبینی، پرداخت) سفارش ثبت می‌شود. برای فعال‌سازی کامل، افزونه ووکامرس باید نصب و فعال باشد.',
                                        'fields' => array(
                                                'cart_enable'   => array( 'type' => 'toggle', 'label' => 'فعال‌سازی سبد خرید', 'default' => 1 ),
                                                'cart_title'    => array( 'type' => 'text', 'label' => 'عنوان صفحه', 'default' => 'سبد خرید شما', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_desc'     => array( 'type' => 'textarea', 'label' => 'توضیح صفحه', 'default' => 'اقلام انتخابی شما در سبد خرید ذخیره شده است؛ پس از بازبینی و انتخاب روش پرداخت، سفارش شما ثبت می‌شود.', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_add'      => array( 'type' => 'text', 'label' => 'متن دکمه افزودن', 'default' => 'افزودن به سبد خرید', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_added'    => array( 'type' => 'text', 'label' => 'پیام پس از افزودن', 'default' => 'به سبد خرید اضافه شد ✓', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_remove'   => array( 'type' => 'text', 'label' => 'متن حذف از سبد', 'default' => 'حذف از سبد', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_removed_msg' => array( 'type' => 'text', 'label' => 'پیغام حذف از سبد', 'default' => 'از سبد خرید حذف شد', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_checkout' => array( 'type' => 'text', 'label' => 'متن دکمه تکمیل خرید', 'default' => 'تکمیل خرید', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_toast'    => array( 'type' => 'range', 'label' => 'مدت نمایش پیغام شناور', 'default' => 5, 'min' => 2, 'max' => 12, 'unit' => 'ثانیه', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_in'       => array( 'type' => 'text', 'label' => 'راهنمای محصول موجود در سبد', 'default' => 'این محصول در سبد خرید شماست', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_empty'    => array( 'type' => 'text', 'label' => 'متن سبد خالی', 'default' => 'سبد خرید شما خالی است.', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_submit'   => array( 'type' => 'text', 'label' => 'متن دکمه ثبت سفارش', 'default' => 'پرداخت و ثبت سفارش', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_step1'    => array( 'type' => 'text', 'label' => 'عنوان مرحله ۱', 'default' => 'سبد خرید', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_step2'    => array( 'type' => 'text', 'label' => 'عنوان مرحله ۲', 'default' => 'اطلاعات تماس', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_step3'    => array( 'type' => 'text', 'label' => 'عنوان مرحله ۳', 'default' => 'بازبینی و پرداخت', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_step4'    => array( 'type' => 'text', 'label' => 'عنوان مرحله ۴', 'default' => 'تأیید و پرداخت', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_next1'    => array( 'type' => 'text', 'label' => 'دکمه مرحله ۱', 'default' => 'ادامه و تکمیل اطلاعات', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_next2'    => array( 'type' => 'text', 'label' => 'دکمه مرحله ۲', 'default' => 'بازبینی و پرداخت', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_line_note' => array( 'type' => 'text', 'label' => 'متن زیر هر قلم در سبد (قدیمی)', 'default' => 'قیمت: استعلام از کارشناس', 'desc' => 'در سبد خرید ووکامرسی، قیمت واقعی محصول نمایش داده می‌شود.', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_price_note' => array( 'type' => 'text', 'label' => 'متن ستون هزینه (قدیمی)', 'default' => 'در مرحلهٔ پایانی پرداخت', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_help'     => array( 'type' => 'textarea', 'label' => 'راهنمای کنار خلاصه سفارش', 'default' => 'پس از پرداخت، سفارش شما ثبت می‌شود و کارشناسان ما برای هماهنگی ارسال تماس می‌گیرند.', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_terms'    => array( 'type' => 'text', 'label' => 'متن تأیید شرایط (خالی = بدون تیک)', 'default' => 'اطلاعات واردشده صحیح است و با شرایط فروش موافقم.', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_stale'    => array( 'type' => 'text', 'label' => 'پیام حذف خودکار اقلام ناموجود', 'default' => 'برخی اقلام دیگر در دسترس نیستند و از سبد حذف شدند.', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_sales_email' => array( 'type' => 'text', 'label' => 'ایمیل کارشناسان فروش', 'desc' => 'خالی = ایمیل پیش‌فرض فرم‌ها.', 'default' => '', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_customer_copy' => array( 'type' => 'toggle', 'label' => 'ارسال رسید برای مشتری', 'default' => 1, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_email_required' => array( 'type' => 'toggle', 'label' => 'ایمیل اجباری است', 'default' => 0, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_field_email' => array( 'type' => 'toggle', 'label' => 'فیلد ایمیل', 'default' => 1, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_field_company' => array( 'type' => 'toggle', 'label' => 'فیلد نام شرکت', 'default' => 1, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_field_city' => array( 'type' => 'toggle', 'label' => 'فیلد استان و شهر', 'default' => 1, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_field_postcode' => array( 'type' => 'toggle', 'label' => 'فیلد کد پستی', 'default' => 0, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_field_address' => array( 'type' => 'toggle', 'label' => 'فیلد نشانی تحویل', 'default' => 1, 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                                'cart_success'  => array( 'type' => 'text', 'label' => 'پیام موفقیت', 'default' => 'سفارش شما با موفقیت ثبت شد؛ به‌زودی تماس می‌گیریم.', 'width' => 'half', 'condition' => array( 'cart_enable' => 1 ) ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- about */
                'about'      => array(
                        'label'  => 'صفحه درباره ما',
                        'icon'   => 'dashicons-groups',
                        'panels' => array(
                                array(
                                        'title'  => 'داستان ما',
                                        'fields' => array(
                                                'ab_hero_kicker' => array( 'type' => 'text', 'label' => 'سربرگ — برچسب', 'default' => 'درباره سانیرما', 'width' => 'half' ),
                                                'ab_hero_title'  => array( 'type' => 'text', 'label' => 'سربرگ — عنوان', 'default' => 'از نور شهر، به نور خورشید', 'width' => 'half' ),
                                                'ab_hero_desc'   => array( 'type' => 'textarea', 'label' => 'سربرگ — توضیح', 'default' => 'سانیرما یک شرکت دانش‌بنیان با بیش از دو دهه تجربه در محصولات الکتریکی و نورپردازی شهری است که توسعه فعالیت‌های خود را به سمت انرژی‌های تجدیدپذیر و نیروگاه‌های خورشیدی برده است.' ),
                                                'ab_story_kicker' => array( 'type' => 'text', 'label' => 'داستان — برچسب', 'default' => 'داستان ما', 'width' => 'half' ),
                                                'ab_story_title1' => array( 'type' => 'text', 'label' => 'داستان — عنوان ۱', 'default' => 'توانمندی اجرایی شهری،', 'width' => 'half' ),
                                                'ab_story_title2' => array( 'type' => 'text', 'label' => 'داستان — عنوان ۲', 'default' => 'سرمایه‌ای برای خورشید', 'width' => 'half' ),
                                                'ab_story_desc'  => array( 'type' => 'textarea', 'label' => 'داستان — متن', 'default' => 'هر نیروگاه خورشیدی در نهایت یک پروژه مهندسی و اجرایی است؛ از طراحی تابلو و سازه تا کابل‌کشی، ارتینگ و راه‌اندازی. ما این تجربه اجرایی را سال‌ها در پروژه‌های نورپردازی و الکتریکی شهری ساخته‌ایم و حالا به صنعت خورشیدی آورده‌ایم.' ),
                                                'ab_story_image' => array( 'type' => 'image', 'label' => 'تصویر داستان', 'default' => '' ),
                                                'ab_badge_num'   => array( 'type' => 'text', 'label' => 'عدد کارت روی تصویر', 'default' => '20', 'width' => 'half' ),
                                                'ab_badge_label' => array( 'type' => 'text', 'label' => 'متن کارت روی تصویر', 'default' => 'سال تجربه مهندسی و اجرایی', 'width' => 'half' ),
                                                'ab_btn'         => array( 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'خدمات ما', 'width' => 'half' ),
                                                'ab_btn_url'     => array( 'type' => 'text', 'label' => 'لینک دکمه', 'default' => '/services', 'width' => 'half' ),
                                                'ab_points'      => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'نکات کلیدی',
                                                        'title_field' => 'text',
                                                        'fields'      => array( 'text' => array( 'type' => 'text', 'label' => 'متن' ) ),
                                                        'default'     => array(
                                                                array( 'text' => 'تأمین‌کننده راهکارهای خورشیدی خانگی، صنعتی، تجاری، کشاورزی و پشت‌بامی' ),
                                                                array( 'text' => 'اجرای سیستم‌های متصل به شبکه، مستقل از شبکه، هیبریدی و مقیاس بزرگ' ),
                                                                array( 'text' => 'زنجیره کامل: امکان‌سنجی، طراحی، تأمین، اجرا، راه‌اندازی و خدمات پس از فروش' ),
                                                                array( 'text' => 'رویکرد توسعه فناوری و گسترش فعالیت‌های تخصصی در انرژی‌های تجدیدپذیر' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'مسیر رشد (تایم‌لاین)',
                                        'fields' => array(
                                                'ab_tl_kicker' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'مسیر رشد', 'width' => 'half' ),
                                                'ab_tl_title1' => array( 'type' => 'text', 'label' => 'عنوان ۱', 'default' => 'پنج فصل یک مسیر', 'width' => 'half' ),
                                                'ab_tl_title2' => array( 'type' => 'text', 'label' => 'عنوان ۲', 'default' => 'پروژه‌محور', 'width' => 'half' ),
                                                'ab_timeline'  => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'فصل‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'year'  => array( 'type' => 'text', 'label' => 'سال' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'year' => '۱۳۸۳', 'title' => 'تأسیس شرکت', 'desc' => 'شروع فعالیت در حوزه تزیینات و نورپردازی شهری و محصولات الکتریکی در اصفهان.' ),
                                                                array( 'year' => '۱۳۹۰', 'title' => 'پروژه‌های EPC شهری', 'desc' => 'اجرای پروژه‌های بزرگ الکتریکی و روشنایی شهری با رویکرد پروژه‌محور.' ),
                                                                array( 'year' => '۱۳۹۹', 'title' => 'دریافت دانش‌بنیانی', 'desc' => 'تأیید ظرفیت‌های تحقیق و توسعه شرکت و دریافت گواهی دانش‌بنیان.' ),
                                                                array( 'year' => '۱۴۰۱', 'title' => 'ورود به انرژی خورشیدی', 'desc' => 'راه‌اندازی واحد نیروگاه‌های خورشیدی با تیم مهندسی و اجرایی تخصصی.' ),
                                                                array( 'year' => '۱۴۰۳', 'title' => 'گسترش سراسری', 'desc' => 'اجرای پروژه‌های خانگی تا مگاواتی در استان‌های مختلف و برنامه کشورهای همسایه.' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- services page */
                'servicespage' => array(
                        'label'  => 'صفحه خدمات (پیشرفته)',
                        'icon'   => 'dashicons-hammer',
                        'panels' => array(
                                array(
                                        'title'  => 'فرآیند اجرای پروژه',
                                        'fields' => array(
                                                'srv_proc_enable' => array( 'type' => 'toggle', 'label' => 'نمایش فرآیند گام‌به‌گام', 'default' => 1 ),
                                                'srv_proc_kicker' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'فرآیند اجرای پروژه', 'width' => 'half' ),
                                                'srv_proc_title1' => array( 'type' => 'text', 'label' => 'عنوان ۱', 'default' => 'ده گام شفاف', 'width' => 'half' ),
                                                'srv_proc_title2' => array( 'type' => 'text', 'label' => 'عنوان ۲', 'default' => 'از مشاوره تا توسعه', 'width' => 'half' ),
                                                'srv_steps'       => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'گام‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان گام' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پشتیبانی پس از اجرا',
                                        'fields' => array(
                                                'srv_sup_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش پشتیبانی', 'default' => 1 ),
                                                'srv_sup_kicker' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'پشتیبانی بعد از اجرا', 'width' => 'half' ),
                                                'srv_sup_title1' => array( 'type' => 'text', 'label' => 'عنوان ۱', 'default' => 'راه‌اندازی پایان کار نیست؛', 'width' => 'half' ),
                                                'srv_sup_title2' => array( 'type' => 'text', 'label' => 'عنوان ۲', 'default' => 'شروع همراهی ماست', 'width' => 'half' ),
                                                'srv_sup_items'  => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'خدمات پشتیبانی',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'text', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'gauge', 'title' => 'پایش از راه دور', 'desc' => 'کنترل تولید و سلامت تجهیزات از طریق سامانه مانیتورینگ' ),
                                                                array( 'icon' => 'wrench', 'title' => 'سرویس دوره‌ای', 'desc' => 'بازدید، شست‌وشوی پنل و بررسی اتصالات طبق برنامه' ),
                                                                array( 'icon' => 'headset', 'title' => 'پشتیبانی ۲۴/۷', 'desc' => 'پاسخگویی و اعزام تیم فنی در شرایط اضطراری' ),
                                                                array( 'icon' => 'box', 'title' => 'تأمین قطعات', 'desc' => 'تأمین سریع قطعات یدکی و تعویض تجهیزات معیوب' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- smart page */
                'smartpage'  => array(
                        'label'  => 'برگه سیستم‌های هوشمند',
                        'icon'   => 'dashicons-monitor',
                        'panels' => array(
                                array(
                                        'title'  => 'هیرو برگه',
                                        'desc'   => 'سربرگ برگه اختصاصی «سیستم‌های هوشمند». عنوان، متن و تصاویر از همین بخش قابل ویرایش هستند.',
                                        'fields' => array(
                                                'spage_hero_enable' => array( 'type' => 'toggle', 'label' => 'نمایش سربرگ تصویری', 'default' => 1 ),
                                                'spage_title' => array( 'type' => 'text', 'label' => 'عنوان اصلی برگه', 'default' => 'سامانه هوشمند مانیتورینگ نیروگاه خورشیدی' ),
                                                'spage_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'پایش لحظه‌ای، تحلیل هوشمند، تصمیم‌گیری دقیق', 'width' => 'half' ),
                                                'spage_desc'    => array( 'type' => 'textarea', 'label' => 'توضیح هیرو', 'default' => 'تبدیل داده‌های خام اینورترهای نیروگاه خورشیدی به اطلاعات کاربردی برای بهره‌برداری، نگهداری و تصمیم‌گیری مدیریتی؛ با هر مقیاسی از نیروگاه — از پروژه‌های کوچک تا نیروگاه‌های صنعتی و دولتی چندمگاواتی.' ),
                                                'spage_image'   => array( 'type' => 'image', 'label' => 'تصویر هیرو', 'default' => SANIRMA_URI . '/assets/demo/images/smart-hero.svg' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'مسئله و ضرورت',
                                        'desc'   => 'چرا صرف دیدن تولید روزانه کافی نیست؛ همراه با جدول «خروجی مورد انتظار هر محور».',
                                        'fields' => array(
                                                'spage_problem_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش مسئله و ضرورت', 'default' => 1 ),
                                                'spage_problem_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'مسئله و ضرورت فنی و اقتصادی', 'width' => 'half' ),
                                                'spage_problem_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'چرا صرف دیدن تولید روزانه کافی نیست؟', 'width' => 'half' ),
                                                'spage_problem_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'یک اینورتر ممکن است در وضعیت RUNNING باشد اما کمتر از حد معمول خود تولید کند؛ از قطع ارتباط، توقف برنامه‌ریزی‌شده یا شرایط بهره‌برداری. اثر اقتصادی مستقیم نیز به کاهش انرژی بازده‌محور، افزایش زمان رفع خرابی و از دست رفتن فرصت تصمیم‌گیری سریع مربوط است. سامانه باید میان خاموشی، افت عملکرد، اختلال ارتباط و تغییر طبیعی تولید تمایز ایجاد کند.' ),
                                                'spage_problem_rows'   => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'جدول محور / خروجی مورد انتظار',
                                                        'title_field' => 'axis',
                                                        'fields'      => array(
                                                                'axis'   => array( 'type' => 'text', 'label' => 'محور' ),
                                                                'output' => array( 'type' => 'text', 'label' => 'خروجی مورد انتظار' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'axis' => 'پایش', 'output' => 'توان، انرژی، وضعیت، جریان، ولتاژ، دما و پارامترهای قابل دسترس' ),
                                                                array( 'axis' => 'تحلیل', 'output' => 'روند، خط مبنا، انحراف، افت تدریجی/ناگهانی و مقایسه تجهیز به تجهیز' ),
                                                                array( 'axis' => 'بهره‌برداری', 'output' => 'هشدار، رخداد، Recovery و گزارش‌های فنی/مدیریتی' ),
                                                                array( 'axis' => 'ارزش اقتصادی', 'output' => 'کاهش زمان تشخیص و پشتیبانی تصمیم تعمیراتی' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'معماری و جریان داده',
                                        'desc'   => 'شماتیک کل سامانه (از پنل تا وابلیکیشن) و مراحل زنجیره ارزیابی داده در سامانه پایش.',
                                        'fields' => array(
                                                'spage_flow_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش معماری', 'default' => 1 ),
                                                'spage_flow_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'معماری و جریان داده', 'width' => 'half' ),
                                                'spage_flow_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'نمای کل سامانه: از پنل تا وابلیکیشن', 'width' => 'half' ),
                                                'spage_flow_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'تفکیک مراحل Acquisition، Validation، Normalization، Storage، Analytics و Presentation باعث می‌شود توسعه و نگهداری نرم‌افزار ساده‌تر شود و منبع داده جدید بدون وابستگی شدید به منطق تحلیل اضافه گردد.' ),
                                                'spage_flow_image'  => array( 'type' => 'image', 'label' => 'تصویر معماری', 'default' => SANIRMA_URI . '/assets/demo/images/smart-arch.png' ),
                                                'spage_flow_image_alt' => array( 'type' => 'text', 'label' => 'متن جایگزین تصویر معماری', 'default' => 'شماتیک معماری و جریان داده سامانه پایش' ),
                                                'spage_flow_steps'  => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'مراحل زنجیره داده',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان مرحله' ),
                                                                'desc'  => array( 'type' => 'text', 'label' => 'توضیح کوتاه' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'sun-alt', 'title' => 'تولید DC', 'desc' => 'پنل‌ها و رشته‌های خورشیدی' ),
                                                                array( 'icon' => 'inverter', 'title' => 'تبدیل AC + داده', 'desc' => 'اینورترها و خروجی توان' ),
                                                                array( 'icon' => 'flowline', 'title' => 'جمع‌آوری و ارسال', 'desc' => 'دیتالاگر Gateway؛ ارسال با VPN / 4G / اینترنت' ),
                                                                array( 'icon' => 'layers', 'title' => 'ذخیره و تحلیل', 'desc' => 'سرور تحلیل، دیتابیس و وب‌سرویس' ),
                                                                array( 'icon' => 'users', 'title' => 'نمایش و گزارش', 'desc' => 'کاربران، مدیران و ابزارهای مدیریتی' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'داشبورد و پارامترها',
                                        'desc'   => 'نمایش داشبورد پیشخوان سیستم انرژی خورشیدی و جدول پارامترهای کلیدی قابل پایش.',
                                        'fields' => array(
                                                'spage_dash_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش داشبورد', 'default' => 1 ),
                                                'spage_dash_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'داشبورد مانیتورینگ', 'width' => 'half' ),
                                                'spage_dash_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'پیشخوان سیستم انرژی خورشیدی', 'width' => 'half' ),
                                                'spage_dash_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'جزئیات اینورتر — وضعیت عملیاتی، MPPT و رجیسترهای Modbus — در یک نگاه: توان لحظه‌ای، انرژی امروز و کل، واریانس شبکه و نمودار تولید روزانه.' ),
                                                'spage_dash_image'  => array( 'type' => 'image', 'label' => 'تصویر داشبورد', 'default' => SANIRMA_URI . '/assets/demo/images/smart-dashboard.png' ),
                                                'spage_dash_image_alt' => array( 'type' => 'text', 'label' => 'متن جایگزین تصویر داشبورد', 'default' => 'داشبورد پیشخوان سیستم انرژی خورشیدی با نمودار تولید روزانه' ),
                                                'spage_dash_caption' => array( 'type' => 'text', 'label' => 'زیرنویس تصویر', 'default' => 'داشبورد نمونه سامانه پایش — داده نمایشی است', 'width' => 'half' ),
                                                'spage_dash_params' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'پارامترهای کلیدی قابل پایش',
                                                        'title_field' => 'category',
                                                        'fields'      => array(
                                                                'category' => array( 'type' => 'text', 'label' => 'دسته' ),
                                                                'params'   => array( 'type' => 'text', 'label' => 'نمونه پارامترها' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'category' => 'DC', 'params' => 'ولتاژ، جریان، توان DC' ),
                                                                array( 'category' => 'AC', 'params' => 'توان اکتیو/راکتیو/ظاهری، ضریب توان، فرکانس' ),
                                                                array( 'category' => 'انرژی', 'params' => 'انرژی روزانه، تجمعی و کانال‌های موجود' ),
                                                                array( 'category' => 'وضعیت', 'params' => 'Running، Standby، Fault، Warning، Offline' ),
                                                                array( 'category' => 'رخداد', 'params' => 'Fault Code، Warning Code، Alarm History' ),
                                                                array( 'category' => 'استرینگ', 'params' => 'در صورت ارائه توسط اینورتر یا سامانه متصل' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'شاخص‌های عملکردی',
                                        'desc'   => 'جدول شاخص‌های عملکردی قابل استخراج از داده‌های موجود.',
                                        'fields' => array(
                                                'spage_kpi_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش شاخص‌ها', 'default' => 1 ),
                                                'spage_kpi_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'شاخص‌های عملکردی', 'width' => 'half' ),
                                                'spage_kpi_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'شاخص‌های کلیدی قابل استخراج از داده موجود', 'width' => 'half' ),
                                                'spage_kpi_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'داده دقیق پارامترها به مدل، برند، Firmware، پروتکل و رجیسترهای اینورتر وابسته است و بخشی از داده Timestamp ثبت محلی، زمان دریافت و در صورت نیاز زمان تجهیز باید قابل تفکیک باشد.' ),
                                                'spage_kpis'       => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'شاخص‌ها',
                                                        'title_field' => 'name',
                                                        'fields'      => array(
                                                                'name'  => array( 'type' => 'text', 'label' => 'شاخص' ),
                                                                'usage' => array( 'type' => 'text', 'label' => 'کاربرد' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'name' => 'Current Power', 'usage' => 'نمایش وضعیت جاری تولید' ),
                                                                array( 'name' => 'Energy Yield', 'usage' => 'بررسی تولید در بازه روزانه/ماهانه' ),
                                                                array( 'name' => 'Availability', 'usage' => 'درصد زمان در وضعیت معتبر طبق تعریف پروژه' ),
                                                                array( 'name' => 'Specific Yield', 'usage' => 'مقایسه انرژی با ظرفیت نامی' ),
                                                                array( 'name' => 'Performance Deviation', 'usage' => 'فاصله عملکرد واقعی از خط مبنا' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'تشخیص افت عملکرد',
                                        'desc'   => 'فرمول انحراف، نمودار مقایسه Baseline و Actual و سطح‌بندی هشدارها.',
                                        'fields' => array(
                                                'spage_dev_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش تشخیص افت', 'default' => 1 ),
                                                'spage_dev_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'هسته تحلیلی محصول', 'width' => 'half' ),
                                                'spage_dev_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'تشخیص افت عملکرد و کاهش بازده', 'width' => 'half' ),
                                                'spage_dev_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'برای هر اینورتر Baseline از ساعات و روزهای مشابه، میانگین متحرک، توزیع تاریخی توان/انرژی و وضعیت عملیاتی ساخته می‌شود. محاسبه فقط روی نقاطی انجام می‌شود که کیفیت داده و شرایط عملیاتی لازم را داشته باشند؛ افت ناگهانی با تغییر سریع توان و رخدادهای مرتبط و افت تدریجی با روند، شیب تغییرات و تکرار انحراف در چند بازه شناسایی می‌شود.' ),
                                                'spage_dev_formula' => array( 'type' => 'text', 'label' => 'فرمول انحراف', 'default' => 'Deviation (%) = 100 × (Actual − Baseline) / Baseline' ),
                                                'spage_dev_levels' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'سطح‌بندی هشدارها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'level' => array( 'type' => 'select', 'label' => 'رنگ سطح', 'choices' => array( 'info' => 'اطلاع (آبی)', 'review' => 'بررسی مهم (طلایی)', 'critical' => 'بحرانی (قرمز)' ), 'default' => 'info' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان سطح' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'منطق واکنش' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'level' => 'info', 'title' => 'اطلاع (Info)', 'desc' => 'انحراف کوچک و کوتاه‌مدت؛ نمایش در داشبورد' ),
                                                                array( 'level' => 'review', 'title' => 'بررسی مهم (Review)', 'desc' => 'انحراف متوسط یا تکرارشونده؛ نیازمند بررسی اپراتور' ),
                                                                array( 'level' => 'critical', 'title' => 'بحرانی/فنی (Critical)', 'desc' => 'افت پایدار یا شدید همراه با نشانه‌های Stop/Fault؛ اقدام سریع' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'ماژول تحلیل مالی',
                                        'desc'   => 'تحلیل درآمد و سهم شرکا: تصویر منطق محاسبه، فرمول‌ها و جدول قابلیت‌ها.',
                                        'fields' => array(
                                                'spage_fin_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش ماژول مالی', 'default' => 1 ),
                                                'spage_fin_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'ماژول تحلیل مالی', 'width' => 'half' ),
                                                'spage_fin_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'مازول تحلیل درآمد و سهم شرکا', 'width' => 'half' ),
                                                'spage_fin_formula' => array( 'type' => 'textarea', 'label' => 'فرمول‌های محاسبه (هر خط یک فرمول)', 'default' => "درآمد ناخالص = انرژی قابل فروش × نرخ/تعرفه تعریف شده\nسهم شریک = درآمد مبنا × درصد سهم تعریف شده برای شریک" ),
                                                'spage_fin_note'   => array( 'type' => 'textarea', 'label' => 'نکته تکمیلی', 'default' => 'درصد ها، نرخ‌ها و قواعد تقسیم باید کاملاً توسط مالک/قرارداد تعیین شوند و سامانه صرفاً محاسبه و گزارش‌گیری کند. با این لایه، ارتباط مستقیم میان عملکرد فنی نیروگاه و اثر مالی آن است؛ برای مثال کاهش Energy Shortfall می‌تواند در گزارش مالی به‌صورت اثر بالقوه بر درآمد در همان بازه نمایش داده شود.' ),
                                                'spage_fin_params' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'قابلیت / پارامتر',
                                                        'title_field' => 'param',
                                                        'fields'      => array(
                                                                'param' => array( 'type' => 'text', 'label' => 'قابلیت' ),
                                                                'value' => array( 'type' => 'text', 'label' => 'پارامتر' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'param' => 'تولید انرژی', 'value' => 'استفاده از Energy Yield روزانه/ماهانه/سالانه' ),
                                                                array( 'param' => 'نرخ فروش', 'value' => 'ثبت نرخ ثابت، دوره‌ای یا سناریویی توسط کاربر' ),
                                                                array( 'param' => 'هزینه‌ها', 'value' => 'تعریف هزینه‌های قابل کسر در صورت وجود داده قراردادی' ),
                                                                array( 'param' => 'شرکا', 'value' => 'افزودن چند شریک و تعیین درصد/قاعده سهم' ),
                                                                array( 'param' => 'بازه تسویه', 'value' => 'روزانه، ماهانه یا بازه انتخابی' ),
                                                                array( 'param' => 'سناریو', 'value' => 'مقایسه درآمد تحت نرخ‌ها یا تولیدهای مختلف' ),
                                                                array( 'param' => 'گزارش', 'value' => 'نمایش درآمد کل، سهم هر شریک و مبنای محاسبه' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'استقرار، امنیت و پذیرش',
                                        'desc'   => 'امنیت، مقیاس‌پذیری، خروجی‌های قابل تحویل و معیارهای پذیرش.',
                                        'fields' => array(
                                                'spage_sec_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش استقرار و امنیت', 'default' => 1 ),
                                                'spage_sec_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'استقرار، امنیت و مقیاس‌پذیری', 'width' => 'half' ),
                                                'spage_sec_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'مقیاس‌پذیری، امنیت، معیار پذیرش و پشتیبانی', 'width' => 'half' ),
                                                'spage_sec_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'مدل نرم‌افزار باید مفاهیم Company، Site، Inverter و Channel را مستقل مدیریت کند تا از یک نیروگاه به چند نیروگاه قابل توسعه باشد؛ ظرفیت نهایی تابع منابع زیرساخت و تنظیمات استقرار خواهد بود.' ),
                                                'spage_sec_image'  => array( 'type' => 'image', 'label' => 'تصویر معماری امن', 'default' => SANIRMA_URI . '/assets/demo/images/smart-security.svg' ),
                                                'spage_sec_image_alt' => array( 'type' => 'text', 'label' => 'متن جایگزین تصویر', 'default' => 'معماری سلسله‌مراتبی شرکت، نیروگاه و اینورتر با سپر امنیتی، دسترسی مبتنی بر نقش و Audit Log' ),
                                                'spage_sec_cards'  => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'کارت‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'   => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title'  => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'points' => array( 'type' => 'textarea', 'label' => 'موارد (هر خط یک مورد)' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'shield', 'title' => 'مدیریت ارتباط و امنیت', 'points' => "ساماندهی داده پس از بازیابی بر اساس Timestamp واقعی\nاحراز هویت و کنترل دسترسی مبتنی بر نقش\nAudit Log برای رخدادهای مهم و حفاظت از داده تاریخی\nپشتیبان‌گیری و بازیابی متناسب با اهمیت داده" ),
                                                                array( 'icon' => 'layers', 'title' => 'مقیاس‌پذیری', 'points' => "مدل Company، Site، Inverter و Channel\nمدیریت مستقل از یک نیروگاه تا چند نیروگاه قابل\nظرفیت نهایی تابع منابع زیرساخت و تنظیمات استقرار" ),
                                                                array( 'icon' => 'box', 'title' => 'خروجی‌های قابل تحویل', 'points' => "نرم‌افزار دریافت و پایش داده اینورترها در محدوده توافق‌شده\nداشبورد وضعیت، عملکرد، تاریخچه و رخدادها\nسامانه هشدار و گزارش‌های عملکرد/رخداد\nمستند راه‌اندازی، راهنمای کاربری و مشخصات داده‌های پشتیبان‌شده" ),
                                                                array( 'icon' => 'check', 'title' => 'معیارهای پذیرش', 'points' => "تطبیق پارامترهای خوانده‌شده با منبع داده\nبررسی Timestamp و پیوستگی تاریخچه\nمطابقت Status/Fault با تجهیز\nتطبیق محاسبات با داده پایه گزارش\nاجرای پیوسته در دوره بهره‌برداری" ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'محدودیت‌ها و جمع‌بندی',
                                        'desc'   => 'محدودیت‌های فنی، جمع‌بندی نهایی و نکته پایانی.',
                                        'fields' => array(
                                                'spage_sum_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش جمع‌بندی', 'default' => 1 ),
                                                'spage_sum_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'محدودیت‌ها، مزیت تجاری و جمع‌بندی', 'width' => 'half' ),
                                                'spage_sum_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'محدودیت‌های فنی و جمع‌بندی نهایی', 'width' => 'half' ),
                                                'spage_sum_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'تمایز اصلی سامانه در تشخیص افت و تحلیل عملکرد است، نه صرفاً نمایش مقادیر آنی؛ نظارت متمرکز، گزارش شفاف و پاسخ‌گویی سریع به کارفرما و ناظر، خروجی اصلی این محصول است.' ),
                                                'spage_sum_limits' => array( 'type' => 'textarea', 'label' => 'محدودیت‌ها (هر خط یک مورد)', 'default' => "دقت تحلیل به کیفیت، رزولوشن زمانی و صحت داده اینورتر وابسته است\nتفاوت ظرفیت، مدل، تنظیمات و شرایط نصب می‌تواند مقایسه مستقیم را مخدوش کند\nعدم دریافت داده الزاماً به معنی عدم تولید نیست؛ وضعیت ارتباط جداگانه تحلیل می‌شود\nهشدار تحلیلی به‌تنهایی اثبات قطعی خرابی نیست و برای تصمیم تعمیراتی باید با بررسی فنی/میدانی تأیید شود\nمدل‌های هوشمند در صورت کمبود داده یا تغییر شرایط سایت ممکن است نیازمند ارزیابی مجدد باشند" ),
                                                'spage_sum_note'   => array( 'type' => 'textarea', 'label' => 'نکته پایانی', 'default' => 'مدل اجرا و ارائه با توجه به نیازسنجی و درخواست کارفرما و بررسی دقیق نیروگاه‌ها از لحاظ سخت‌افزاری و نرم‌افزاری و از نظر هزینه قابل مذاکره می‌باشد.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'قابلیت‌های هوشمند (بلوک‌های تصویری)',
                                        'desc'   => 'هر ردیف یک قابلیت را با تصویر و متن معرفی می‌کند؛ ردیف‌ها یکی‌درمیان راست/چپ چیده می‌شوند.',
                                        'fields' => array(
                                                'spage_features_desc' => array( 'type' => 'textarea', 'label' => 'توضیح بخش قابلیت‌ها', 'default' => '' ),
                                                'spage_alternate' => array( 'type' => 'toggle', 'label' => 'چیدمان یکی‌درمیان تصاویر', 'default' => 1 ),
                                                'spage_points_icon' => array( 'type' => 'icon', 'label' => 'آیکون فهرست ویژگی‌ها', 'default' => 'check' ),
                                                'spage_features_enable' => array( 'type' => 'toggle', 'label' => 'نمایش قابلیت‌ها', 'default' => 1 ),
                                                'spage_features_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'امکانات کلیدی', 'width' => 'half' ),
                                                'spage_features_title'   => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'از داده خام اینورتر تا تصمیم‌گیری دقیق', 'width' => 'half' ),
                                                'spage_features'         => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'بلوک‌ها',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'    => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'kicker' => array( 'type' => 'text', 'label' => 'برچسب کوتاه کنار آیکون (اختیاری)' ),
                                                                'image_fit' => array( 'type' => 'select', 'label' => 'نمایش تصویر', 'choices' => array( 'cover' => 'پوشش قاب', 'contain' => 'نمایش کامل بدون برش' ), 'default' => 'cover' ),
                                                                'title'   => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'    => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                                'points'  => array( 'type' => 'textarea', 'label' => 'ویژگی‌ها (هر خط یک مورد)' ),
                                                                'image'   => array( 'type' => 'image', 'label' => 'تصویر' ),
                                                                'image_alt' => array( 'type' => 'text', 'label' => 'متن جایگزین تصویر (alt)' ),
                                                        ),
                                                        'default'     => array(
                                                                array(
                                                                        'icon'  => 'target',
                                                                        'kicker' => 'تحلیل هوشمند',
                                                                        'title' => 'تشخیص هوشمند افت عملکرد',
                                                                        'desc'  => 'ساخت خط مبنای عملکرد برای هر تجهیز و مقایسه تولید واقعی با رفتار مورد انتظار، برای شناسایی افت‌های ناگهانی و تدریجی پیش از تبدیل شدن به خرابی جدی.',
                                                                        'points' => "خط مبنای عملکرد برای هر تجهیز\nتشخیص افت ناگهانی و تدریجی\nهشدار پیش از تبدیل افت به خرابی جدی",
                                                                        'image' => SANIRMA_URI . '/assets/demo/images/smart-baseline.png',
                                                                        'image_alt' => 'نمودار مقایسه خط مبنای عملکرد و عملکرد واقعی',
                                                                        'image_fit' => 'contain',
                                                                ),
                                                                array(
                                                                        'icon'  => 'bolt',
                                                                        'kicker' => 'هشدار و رخداد',
                                                                        'title' => 'مدیریت هشدار و رخداد',
                                                                        'desc'  => 'ثبت و طبقه‌بندی خطاها (Fault/Warning) با تحلیل زمانی قبل، حین و بعد از رخداد، همراه با سطح‌بندی اهمیت (اطلاع / بررسی مهم / بحرانی).',
                                                                        'points' => "ثبت و طبقه‌بندی Fault/Warning\nتحلیل زمانی قبل، حین و بعد از رخداد\nسطح‌بندی اطلاع، بررسی مهم و بحرانی",
                                                                        'image' => SANIRMA_URI . '/assets/demo/images/smart-alerts.png',
                                                                        'image_alt' => 'سطح‌بندی هشدارها: اطلاع، بررسی مهم و بحرانی',
                                                                        'image_fit' => 'contain',
                                                                ),
                                                                array(
                                                                        'icon'  => 'document',
                                                                        'kicker' => 'گزارش‌گیری',
                                                                        'title' => 'گزارش‌گیری حرفه‌ای',
                                                                        'desc'  => 'گزارش‌های روزانه، هفتگی، ماهانه و مدیریتی، قابل استفاده برای پاسخ‌گویی و حسابرسی.',
                                                                        'points' => "گزارش روزانه، هفتگی و ماهانه\nگزارش مدیریتی برای پاسخ‌گویی\nخروجی شفاف و قابل حسابرسی",
                                                                        'image' => SANIRMA_URI . '/assets/demo/images/smart-reports.svg',
                                                                        'image_alt' => 'نمونه گزارش عملکرد ماهانه با نمودار تولید روزانه، خط مبنا و شاخص انحراف',
                                                                        'image_fit' => 'contain',
                                                                ),
                                                                array(
                                                                        'icon'  => 'coin',
                                                                        'kicker' => 'ماژول مالی',
                                                                        'title' => 'تحلیل مالی و سهم شرکا',
                                                                        'desc'  => 'تبدیل داده تولید انرژی به گزارش درآمد بر اساس نرخ/تعرفه دلخواه و محاسبه خودکار سهم هر شریک — کاملاً قابل تنظیم توسط کارفرما.',
                                                                        'points' => "نرخ/تعرفه دلخواه و سناریویی\nمحاسبه خودکار سهم هر شریک\nگزارش درآمد قابل شخصی‌سازی",
                                                                        'image' => SANIRMA_URI . '/assets/demo/images/smart-revenue.png',
                                                                        'image_alt' => 'منطق محاسبه درآمد و تقسیم سهم شرکا',
                                                                        'image_fit' => 'contain',
                                                                ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'آمار و اعداد',
                                        'fields' => array(
                                                'spage_stats_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش آمار', 'default' => 1 ),
                                                'spage_stats'        => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'آمار',
                                                        'title_field' => 'value',
                                                        'condition'   => array( 'spage_stats_enable' => 1 ),
                                                        'fields'      => array(
                                                                'value' => array( 'type' => 'text', 'label' => 'مقدار' ),
                                                                'label' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'value' => '۱۲ مگاواتی', 'label' => 'سازگار با نیروگاه‌های دولتی' ),
                                                                array( 'value' => '۵ مرحله', 'label' => 'معماری پردازش داده' ),
                                                                array( 'value' => '۳ سطح', 'label' => 'طبقه‌بندی هشدار' ),
                                                                array( 'value' => '۱۰۰٪', 'label' => 'قابل تنظیم توسط کارفرما' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پرسش‌های متداول هوشمند',
                                        'fields' => array(
                                                'spage_faq_desc' => array( 'type' => 'textarea', 'label' => 'توضیح بخش پرسش‌ها', 'default' => '' ),
                                                'spage_faq_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش پرسش‌ها', 'default' => 1 ),
                                                'spage_faq_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'پرسش و پاسخ', 'width' => 'half' ),
                                                'spage_faq_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'سؤالات پرتکرار درباره پایش هوشمند', 'width' => 'half' ),
                                                'spage_faq'        => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'پرسش و پاسخ',
                                                        'title_field' => 'q',
                                                        'condition'   => array( 'spage_faq_enable' => 1 ),
                                                        'fields'      => array(
                                                                'q' => array( 'type' => 'text', 'label' => 'پرسش' ),
                                                                'a' => array( 'type' => 'textarea', 'label' => 'پاسخ' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'q' => 'آیا مانیتورینگ هزینه جداگانه دارد؟', 'a' => 'همه سیستم‌های ما با قابلیت پایش هوشمند طراحی می‌شوند. هزینه اتصال، تجهیزات جانبی و خدمات سامانه در پیشنهاد فنی و قرارداد هر پروژه مشخص می‌شود.' ),
                                                                array( 'q' => 'اگر اینترنت قطع شود چه اتفاقی می‌افتد؟', 'a' => 'در زمان قطع اینترنت، دسترسی از راه دور ممکن است موقتاً قطع شود. امکان ذخیره محلی و همگام‌سازی مجدد داده‌ها به دستگاه پایش بستگی دارد؛ رفتار سیستم در شرایط قطع ارتباط هنگام تحویل توضیح داده می‌شود.' ),
                                                                array( 'q' => 'از کجا می‌فهمم پنل‌ها درست کار می‌کنند؟', 'a' => 'اطلاعات تولید و وضعیت تجهیزات را در سامانه پایش مشاهده می‌کنید. برای تفسیر افت عملکرد و بررسی جزئیات هشدارها، تیم فنی اطلاعات پروژه را ارزیابی می‌کند.' ),
                                                                array( 'q' => 'برای سیستم‌های قدیمی هم قابل اضافه‌شدن است؟', 'a' => 'امکان ارتقا به مدل اینورتر، درگاه ارتباطی و تجهیزات موجود بستگی دارد. برای بررسی سازگاری، مشخصات سیستم خود را برای تیم فنی ارسال کنید.' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'فراخوان پایانی برگه',
                                        'fields' => array(
                                                'spage_cta_icon_enable' => array( 'type' => 'toggle', 'label' => 'نمایش نقش تزئینی فراخوان', 'default' => 1 ),
                                                'spage_cta_icon' => array( 'type' => 'icon', 'label' => 'نقش تزئینی فراخوان', 'default' => 'sunburst' ),
                                                'spage_cta_btn_icon' => array( 'type' => 'icon', 'label' => 'آیکون دکمه فراخوان', 'default' => 'arrow' ),
                                                'spage_cta_enable' => array( 'type' => 'toggle', 'label' => 'نمایش فراخوان', 'default' => 1 ),
                                                'spage_cta_title' => array( 'type' => 'text', 'label' => 'عنوان', 'default' => 'داشبورد نیروگاه خود را فعال کنید', 'width' => 'half' ),
                                                'spage_cta_desc'  => array( 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'برای امکان‌سنجی سامانه مانیتورینگ و بررسی نیروگاه شما، درخواست خود را ثبت کنید تا کارشناسان فنی با شما تماس بگیرند.' ),
                                                'spage_cta_btn'   => array( 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'درخواست مشاوره مانیتورینگ', 'width' => 'half' ),
                                                'spage_cta_url'   => array( 'type' => 'text', 'label' => 'لینک دکمه', 'default' => '/contact', 'width' => 'half' ),
                                        ),
                                ),
                        ),
                ),

                /* ------------------------------------------------------- loan page */
                'loan'       => array(
                        'label'  => 'برگه تسهیلات (وام)',
                        'icon'   => 'dashicons-money-alt',
                        'panels' => array(
                                array(
                                        'title'  => 'سربرگ برگه تسهیلات',
                                        'desc'   => 'متن بالای برگهٔ «دریافت وام نیروگاه خورشیدی خانگی».',
                                        'fields' => array(
                                                'loan_eyebrow'   => array( 'type' => 'text', 'label' => 'سربرگ — برچسب', 'default' => 'تسهیلات نیروگاه خورشیدی', 'width' => 'half' ),
                                                'loan_title'     => array( 'type' => 'text', 'label' => 'سربرگ — عنوان', 'default' => 'دریافت وام نیروگاه خورشیدی خانگی', 'width' => 'half' ),
                                                'loan_desc'      => array( 'type' => 'textarea', 'label' => 'سربرگ — توضیح', 'default' => 'متقاضیان واجد شرایط می‌توانند برای دریافت تسهیلات احداث نیروگاه خورشیدی خانگی، مراحل ارزیابی و تشکیل پرونده را به‌صورت غیرحضوری از طریق همین صفحه آغاز کنند.' ),
                                                'loan_image'     => array( 'type' => 'image', 'label' => 'تصویر سربرگ', 'default' => '' ),
                                                'loan_hero_enable' => array( 'type' => 'toggle', 'label' => 'نمایش سربرگ تصویری', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'شرایط تسهیلات',
                                        'desc'   => 'ارقام و شرایطی که در کارت‌های بالای فرم به متقاضی نمایش داده می‌شود.',
                                        'fields' => array(
                                                'loan_amount'    => array( 'type' => 'text', 'label' => 'سقف تسهیلات', 'default' => '۴۰۰ میلیون تومان', 'width' => 'half' ),
                                                'loan_interest'  => array( 'type' => 'text', 'label' => 'نرخ سود', 'default' => '۱۴٪ سالانه', 'width' => 'half' ),
                                                'loan_installment' => array( 'type' => 'text', 'label' => 'مدت بازپرداخت', 'default' => '۶۰ ماهه', 'width' => 'half' ),
                                                'loan_grace'     => array( 'type' => 'text', 'label' => 'دوره تنفس', 'default' => '۲ ماه', 'width' => 'half' ),
                                                'loan_terms_enable' => array( 'type' => 'toggle', 'label' => 'نمایش بخش شرایط', 'default' => 1 ),
                                                'loan_terms_note' => array( 'type' => 'textarea', 'label' => 'توضیح زیر کارت‌های شرایط', 'default' => 'مبلغ نهایی تسهیلات، با توجه به شرایط فنی محل احداث، وضعیت مالی متقاضی جهت پرداخت اقساط، تکمیل بودن مدارک، اعتبارسنجی و نداشتن بدهی معوق بانکی تعیین می‌شود و پس از بررسی کارشناسان، مبلغ نهایی از سوی سازمان ساتبا اعلام خواهد شد.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'مراحل دریافت وام',
                                        'fields' => array(
                                                'loan_steps_enable' => array( 'type' => 'toggle', 'label' => 'نمایش مراحل', 'default' => 1 ),
                                                'loan_steps' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'مراحل',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'title' => 'بررسی شرایط متقاضی و محل احداث', 'desc' => 'بررسی وضعیت مالی و اعتباری متقاضی، تکمیل بودن مدارک، نداشتن بدهی معوق بانکی و کارشناسی محل احداث.' ),
                                                                array( 'title' => 'امکان‌سنجی و بررسی فنی پروژه', 'desc' => 'تعیین ظرفیت نیروگاه متناسب با شرایط فنی محل و برآورد اولیه ظرفیت قابل تسهیلات.' ),
                                                                array( 'title' => 'تکمیل مدارک و تشکیل پرونده تسهیلات', 'desc' => 'ثبت اطلاعات هویتی و مشخصات محل احداث و تکمیل فرم درخواست تسهیلات از طریق همین صفحه.' ),
                                                                array( 'title' => 'بررسی و تأیید درخواست', 'desc' => 'ارسال مدارک به سازمان ساتبا جهت بررسی اولیه و اعلام مبلغ نهایی تسهیلات.' ),
                                                                array( 'title' => 'احداث و راه‌اندازی نیروگاه', 'desc' => 'تأمین تجهیزات، طراحی، اجرا و راه‌اندازی نیروگاه خورشیدی توسط تیم فنی سانیرما.' ),
                                                                array( 'title' => 'اتصال به شبکه و فروش برق', 'desc' => 'پیگیری اخذ قرارداد تضمینی برق، اتصال به شبکه و آغاز فرایند فروش برق تولیدی.' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'خدمات سانیرما',
                                        'desc'   => 'خدماتی که سانیرما در فرایند اخذ تسهیلات ارائه می‌کند.',
                                        'fields' => array(
                                                'loan_services_enable' => array( 'type' => 'toggle', 'label' => 'نمایش خدمات', 'default' => 1 ),
                                                'loan_services' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'خدمات',
                                                        'title_field' => 'title',
                                                        'fields'      => array(
                                                                'icon'  => array( 'type' => 'icon', 'label' => 'آیکون' ),
                                                                'title' => array( 'type' => 'text', 'label' => 'عنوان' ),
                                                                'desc'  => array( 'type' => 'textarea', 'label' => 'توضیح' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'icon' => 'document', 'title' => 'تکمیل فرم درخواست تسهیلات', 'desc' => 'ثبت و ارسال فرم درخواست از طریق همین صفحه، بدون نیاز به مراجعه حضوری.' ),
                                                                array( 'icon' => 'user', 'title' => 'ثبت اطلاعات هویتی و محل احداث', 'desc' => 'ثبت مشخصات فردی متقاضی و نشانی و مشخصات فنی محل نصب نیروگاه.' ),
                                                                array( 'icon' => 'shield', 'title' => 'ارسال مدارک به سازمان ساتبا', 'desc' => 'بررسی اولیه مدارک توسط سازمان ساتبا جهت احراز شرایط متقاضی.' ),
                                                                array( 'icon' => 'gauge', 'title' => 'بررسی شرایط فنی و مالی', 'desc' => 'ارزیابی توسط کارشناسان سانیرما و برآورد ظرفیت و مبلغ قابل تسهیلات.' ),
                                                                array( 'icon' => 'document', 'title' => 'تشکیل پرونده و ارسال درخواست', 'desc' => 'تکمیل فرایند تشکیل پرونده و ارسال درخواست برای مرجع تأمین‌کننده تسهیلات.' ),
                                                                array( 'icon' => 'bank', 'title' => 'پیگیری قرارداد تضمینی برق', 'desc' => 'پیگیری اخذ قرارداد تضمینی برق از مرجع مربوطه.' ),
                                                                array( 'icon' => 'wrench', 'title' => 'تأمین و اجرای نیروگاه', 'desc' => 'تأمین تجهیزات، طراحی، اجرا و راه‌اندازی نیروگاه پس از اخذ تسهیلات.' ),
                                                                array( 'icon' => 'bolt', 'title' => 'اتصال به شبکه و فروش برق', 'desc' => 'اتصال نیروگاه به شبکه جهت فروش برق تولیدی به شبکه توزیع برق.' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'فرم درخواست تسهیلات',
                                        'desc'   => 'فرم غیرحضوری متقاضی. اطلاعات ثبت‌شده به‌صورت یک «درخواست تسهیلات» در صندوق ورودی سایت ذخیره می‌شود.',
                                        'fields' => array(
                                                'loan_form_enable' => array( 'type' => 'toggle', 'label' => 'نمایش فرم درخواست', 'default' => 1 ),
                                                'loan_form_title'  => array( 'type' => 'text', 'label' => 'عنوان فرم', 'default' => 'فرم درخواست تسهیلات', 'width' => 'half' ),
                                                'loan_form_btn'    => array( 'type' => 'text', 'label' => 'متن دکمهٔ ثبت', 'default' => 'ثبت درخواست تسهیلات', 'width' => 'half' ),
                                                'loan_form_note'   => array( 'type' => 'textarea', 'label' => 'توضیح بالای فرم', 'default' => 'پس از ثبت فرم، کارشناسان ما شرایط فنی محل احداث و وضعیت مالی شما را بررسی کرده و مبلغ نهایی تسهیلات را به شما اعلام می‌کنند.' ),
                                                'loan_form_consent' => array( 'type' => 'textarea', 'label' => 'متن رضایت', 'default' => 'با ثبت این فرم، اجازه می‌دهم اطلاعات تماس و مشخصات محل احداث برای بررسی و پیگیری درخواست تسهیلات استفاده شود.' ),
                                                'loan_form_type'   => array( 'type' => 'text', 'label' => 'برچسب نوع درخواست', 'default' => 'درخواست تسهیلات نیروگاه خورشیدی', 'desc' => 'همین متن در صندوق ورودی سایت به‌عنوان نوع درخواست نمایش داده می‌شود.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پرسش‌های متداول تسهیلات',
                                        'fields' => array(
                                                'loan_faq_enable' => array( 'type' => 'toggle', 'label' => 'نمایش پرسش‌ها', 'default' => 1 ),
                                                'loan_faq_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب', 'default' => 'پرسش‌های متداول', 'width' => 'half' ),
                                                'loan_faq_title1'  => array( 'type' => 'text', 'label' => 'عنوان ۱', 'default' => 'شرایط دریافت وام', 'width' => 'half' ),
                                                'loan_faq_title2'  => array( 'type' => 'text', 'label' => 'عنوان ۲', 'default' => 'نیروگاه خورشیدی', 'width' => 'half' ),
                                                'loan_faq' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'پرسش و پاسخ',
                                                        'title_field' => 'q',
                                                        'fields'      => array(
                                                                'q' => array( 'type' => 'text', 'label' => 'پرسش' ),
                                                                'a' => array( 'type' => 'textarea', 'label' => 'پاسخ' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'q' => 'آیا دریافت سقف ۴۰۰ میلیون تومان برای هر پروژه‌ای امکان‌پذیر است؟', 'a' => 'خیر. سقف دریافت تسهیلات ۴۰۰ میلیون تومان است و بسته به شرایط متقاضی، پس از بررسی‌های کارشناس مربوطه، مبلغ نهایی توسط سازمان ساتبا اعلام خواهد شد.' ),
                                                                array( 'q' => 'آیا برای دریافت تسهیلات، الزام به قرارداد تضمینی برق وجود دارد؟', 'a' => 'بله. در حال حاضر تنها به متقاضیان نیروگاه‌های آن‌گرید و هیبرید که اتصال به شبکه در آن‌ها انجام می‌شود، تسهیلات تعلق می‌گیرد.' ),
                                                                array( 'q' => 'آیا امکان پرداخت کل هزینه‌های نیروگاه با مبلغ دریافتی از تسهیلات ممکن است؟', 'a' => 'در برخی پروژه‌ها تنها بخشی از هزینه‌های نیروگاه از طریق دریافت تسهیلات قابل تأمین است. به‌طور کلی، هزینه احداث نیروگاه بسته به نوع نصب و تجهیزات مصرفی و با در نظر گرفتن شرایط هر پروژه متفاوت است.' ),
                                                                array( 'q' => 'متقاضیان واجد شرایط دریافت وام چه کسانی هستند؟', 'a' => 'افرادی که محل احداث نیروگاه آن‌ها کارشناسی شده، شرایط فنی و ظرفیت نیروگاه تعیین شده و وضعیت مالی و اعتباری متقاضی، تکمیل بودن مدارک، نداشتن معوقات بانکی و توان بازپرداخت وام نیز بررسی شده باشد.' ),
                                                                array( 'q' => 'پس از دریافت تسهیلات چه اتفاقی می‌افتد؟', 'a' => 'مراحل طراحی، تأمین تجهیزات و اجرای نیروگاه انجام شده و پس از اتصال نیروگاه به شبکه، برق تولیدی مطابق ضوابط مربوطه قابلیت فروش به شبکه را خواهد داشت.' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- contact */
                'contact'    => array(
                        'label'  => 'تماس، فرم و شبکه‌ها',
                        'icon'   => 'dashicons-email',
                        'panels' => array(
                                array(
                                        'title'  => 'اطلاعات تماس',
                                        'fields' => array(
                                                'contact_phone'    => array( 'type' => 'text', 'label' => 'تلفن', 'default' => '۰۲ - ۳۷۸ ۲۱۰۰', 'width' => 'half' ),
                                                'contact_phone_l'  => array( 'type' => 'text', 'label' => 'لینک تلفن', 'default' => 'tel:+982634782100', 'width' => 'half' ),
                                                'contact_mobile'   => array( 'type' => 'text', 'label' => 'موبایل', 'default' => '۰۹۱۲ - ۶۴۰ ۲۸۱', 'width' => 'half' ),
                                                'contact_mobile_l' => array( 'type' => 'text', 'label' => 'لینک موبایل', 'default' => 'tel:+989126402810', 'width' => 'half' ),
                                                'contact_email'    => array( 'type' => 'text', 'label' => 'ایمیل', 'default' => 'info@sunirma.ir', 'width' => 'half' ),
                                                'contact_hours'    => array( 'type' => 'text', 'label' => 'ساعات کاری', 'default' => 'شنبه تا چهارشنبه: ۸ تا ۷ | پنجشنبه: ۸ تا ۱۳', 'width' => 'half' ),
                                                'contact_address'  => array( 'type' => 'textarea', 'label' => 'آدرس', 'default' => 'اصفهان، شهرک صنعتی شماره ۲، بلوار صنعت، مجتمع سانیرما' ),
                                                'contact_map'        => array( 'type' => 'code', 'label' => 'کد امبد نقشه', 'desc' => 'کد iframe نقشه گوگل یا نشان را اینجا قرار دهید.', 'default' => '' ),
                                                'contact_map_height' => array( 'type' => 'range', 'label' => 'ارتفاع نقشه', 'default' => 420, 'min' => 200, 'max' => 700, 'step' => 20, 'unit' => 'px', 'width' => 'half', 'condition' => array( 'contact_map' => '!empty' ) ),
                                                'contact_map_full'   => array( 'type' => 'toggle', 'label' => 'نمایش تمام‌عرض در برگه تماس', 'desc' => 'اگر فعال باشد نقشه به‌صورت یک مستطیل یکسره از چپ تا راست صفحه نمایش داده می‌شود؛ در غیر این صورت داخل ستون چپ صفحه تماس باقی می‌ماند.', 'default' => 1, 'width' => 'half', 'condition' => array( 'contact_map' => '!empty' ) ),
                                        ),
                                ),
                                array(
                                        'title'  => 'پرسنل فروش (برگه تماس با ما)',
                                        'desc'   => 'پرسنل فروش شرکت را با عکس، نام، سمت و شماره تماس اینجا تعریف کنید؛ کارت هر نفر در ابتدای برگهٔ «تماس با ما» نمایش داده می‌شود و مشتری می‌تواند مستقیم با او تماس بگیرد یا در پیام‌رسان‌ها ارتباط برقرار کند. حداقل ۳ و حداکثر ۱۰ نفر.',
                                        'fields' => array(
                                                'sales_team_on'     => array( 'type' => 'toggle', 'label' => 'نمایش بخش پرسنل فروش', 'default' => 1 ),
                                                'sales_team_eyebrow' => array( 'type' => 'text', 'label' => 'برچسب بخش', 'default' => 'تیم فروش', 'width' => 'half' ),
                                                'sales_team_title'  => array( 'type' => 'text', 'label' => 'عنوان بخش', 'default' => 'با کدام کارشناس صحبت کنیم؟', 'width' => 'half' ),
                                                'sales_team_desc'   => array( 'type' => 'textarea', 'label' => 'توضیح بخش', 'default' => 'کارشناسان فروش سانیرما برای پاسخ به سؤال فنی، استعلام قیمت و انتخاب پکیج مناسب در کنار شما هستند؛ روی کارت هر نفر کلیک کنید یا از پیام‌رسان‌ها مستقیم پیام بدهید.' ),
                                                'sales_team'        => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'افراد تیم فروش',
                                                        'title_field' => 'name',
                                                        'min_rows'    => 3,
                                                        'max_rows'    => 10,
                                                        'fields'      => array(
                                                                'photo'     => array( 'type' => 'image', 'label' => 'عکس پرسنل' ),
                                                                'name'      => array( 'type' => 'text', 'label' => 'نام و نام خانوادگی' ),
                                                                'role'      => array( 'type' => 'text', 'label' => 'سمت' ),
                                                                'phone'     => array( 'type' => 'text', 'label' => 'شماره تماس', 'desc' => 'مثال: ۰۹۱۲ ۳۴۵ ۶۷۸۹ — کلیک مشتری مستقیماً شماره‌گیری می‌کند.' ),
                                                                'extension' => array( 'type' => 'text', 'label' => 'شماره داخلی', 'desc' => 'مثال: ۱۰۲ (اختیاری)' ),
                                                                'whatsapp'  => array( 'type' => 'text', 'label' => 'لینک واتساپ', 'desc' => 'مثال: https://wa.me/989123456789 (اختیاری)' ),
                                                                'telegram'  => array( 'type' => 'text', 'label' => 'لینک تلگرام', 'desc' => 'مثال: https://t.me/username (اختیاری)' ),
                                                                'eitaa'     => array( 'type' => 'text', 'label' => 'لینک ایتا', 'desc' => 'مثال: https://eitaa.com/username (اختیاری)' ),
                                                                'email'     => array( 'type' => 'text', 'label' => 'ایمیل', 'desc' => 'مثال: sales@sunirma.ir (اختیاری)' ),
                                                        ),
                                                        'default'     => array(
                                                                array( 'photo' => '', 'name' => 'امیر رضایی', 'role' => 'مدیر فروش نیروگاه‌های آفگرید', 'phone' => '۰۹۱۲ ۳۴۵ ۶۷۸۹', 'extension' => '۱۰۱', 'whatsapp' => 'https://wa.me/989123456789', 'telegram' => '', 'eitaa' => '', 'email' => 'amir@sunirma.ir' ),
                                                                array( 'photo' => '', 'name' => 'سارا محمدی', 'role' => 'کارشناس فروش آن‌گرید و هیبرید', 'phone' => '۰۹۱۲ ۳۴۵ ۶۷۹۰', 'extension' => '۱۰۲', 'whatsapp' => 'https://wa.me/989123456790', 'telegram' => '', 'eitaa' => '', 'email' => 'sara@sunirma.ir' ),
                                                                array( 'photo' => '', 'name' => 'حسین کریمی', 'role' => 'مشاور فروش تجهیزات و پشتیبانی', 'phone' => '۰۹۱۲ ۳۴۵ ۶۷۹۱', 'extension' => '۱۰۳', 'whatsapp' => 'https://wa.me/989123456791', 'telegram' => '', 'eitaa' => '', 'email' => 'hossein@sunirma.ir' ),
                                                        ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'شبکه‌های اجتماعی',
                                        'fields' => array(
                                                'social_whatsapp'  => array( 'type' => 'text', 'label' => 'واتساپ', 'default' => 'https://wa.me/989126402810', 'width' => 'half' ),
                                                'social_eitaa'     => array( 'type' => 'text', 'label' => 'ایتا', 'default' => 'https://eitaa.com/sunirma', 'width' => 'half' ),
                                                'social_telegram'  => array( 'type' => 'text', 'label' => 'تلگرام', 'default' => '', 'width' => 'half' ),
                                                'social_instagram' => array( 'type' => 'text', 'label' => 'اینستاگرام', 'default' => '', 'width' => 'half' ),
                                                'social_linkedin'  => array( 'type' => 'text', 'label' => 'لینکدین', 'default' => '', 'width' => 'half' ),
                                                'social_aparat'    => array( 'type' => 'text', 'label' => 'آپارات', 'default' => '', 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'فرم درخواست مشاوره',
                                        'fields' => array(
                                                'form_title'    => array( 'type' => 'text', 'label' => 'عنوان فرم', 'default' => 'درخواست مشاوره رایگان', 'width' => 'half' ),
                                                'form_btn'      => array( 'type' => 'text', 'label' => 'متن دکمه ارسال', 'default' => 'ارسال درخواست', 'width' => 'half' ),
                                                'form_to'       => array( 'type' => 'text', 'label' => 'ایمیل دریافت پیام‌ها', 'desc' => 'خالی = ایمیل مدیر سایت', 'default' => '' ),
                                                'form_success'  => array( 'type' => 'text', 'label' => 'پیام موفقیت', 'default' => 'درخواست شما ثبت شد؛ کارشناسان ما به‌زودی تماس می‌گیرند.' ),
                                                'form_error'    => array( 'type' => 'text', 'label' => 'پیام خطا', 'default' => 'ارسال انجام نشد. لطفاً دوباره تلاش کنید.' ),
                                                'form_consent'  => array( 'type' => 'text', 'label' => 'متن زیر فرم', 'default' => 'اطلاعات شما محرمانه است و صرفاً برای پاسخگویی استفاده می‌شود.' ),
                                                'forms_code_label' => array( 'type' => 'text', 'label' => 'برچسب کد پیگیری', 'default' => 'کد پیگیری:', 'width' => 'half' ),
                                                'form_throttle' => array( 'type' => 'range', 'label' => 'فاصله مجاز بین دو ارسال فرم', 'desc' => 'برای جلوگیری از اسپم؛ ۰ یعنی بدون محدودیت. کاربران وارد شده مشمول نمی‌شوند.', 'default' => 20, 'min' => 0, 'max' => 120, 'unit' => 'ثانیه', 'width' => 'half' ),
                                                'form_store'    => array( 'type' => 'toggle', 'label' => 'ذخیره درخواست‌ها در پیشخوان', 'default' => 1 ),
                                                'form_email'    => array( 'type' => 'toggle', 'label' => 'ارسال ایمیل اطلاع‌رسانی', 'default' => 1 ),
                                                'form_subjects' => array(
                                                        'type'        => 'repeater',
                                                        'label'       => 'موضوعات قابل انتخاب',
                                                        'title_field' => 'text',
                                                        'fields'      => array( 'text' => array( 'type' => 'text', 'label' => 'موضوع' ) ),
                                                        'default'     => array(
                                                                array( 'text' => 'مشاوره و امکان‌سنجی' ),
                                                                array( 'text' => 'پکیج آفگرید' ),
                                                                array( 'text' => 'پکیج آن‌گرید' ),
                                                                array( 'text' => 'سیستم هیبرید' ),
                                                                array( 'text' => 'نیروگاه مقیاس بزرگ' ),
                                                                array( 'text' => 'خرید تجهیزات' ),
                                                                array( 'text' => 'خدمات پشتیبانی' ),
                                                        ),
                                                ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- footer */
                'footer'     => array(
                        'label'  => 'فوتر',
                        'icon'   => 'dashicons-align-center',
                        'panels' => array(
                                array(
                                        'title'  => 'محتوای فوتر',
                                        'fields' => array(
                                                'footer_about'      => array( 'type' => 'textarea', 'label' => 'درباره کوتاه', 'default' => 'سانیرما، شرکت دانش‌بنیان، با تکیه بر بیش از دو دهه تجربه در پروژه‌های الکتریکی و انرژی، طراحی، تأمین، اجرا و پشتیبانی نیروگاه‌های خورشیدی را به‌صورت یکپارچه انجام می‌دهد.' ),
                                                'footer_badge'      => array( 'type' => 'text', 'label' => 'برچسب سبز زیر معرفی', 'default' => 'شرکت دانش‌بنیان', 'width' => 'half' ),
                                                'footer_col1_title' => array( 'type' => 'text', 'label' => 'عنوان ستون ۱', 'default' => 'دسترسی سریع', 'width' => 'half' ),
                                                'footer_col2_title' => array( 'type' => 'text', 'label' => 'عنوان ستون ۲', 'default' => 'پکیج‌های ما', 'width' => 'half' ),
                                                'footer_col3_title' => array( 'type' => 'text', 'label' => 'عنوان ستون ۳', 'default' => 'راه‌های ارتباط', 'width' => 'half' ),
                                                'footer_copy'       => array( 'type' => 'text', 'label' => 'متن کپی‌رایت', 'desc' => 'برای درج سال جاری از {year} استفاده کنید.', 'default' => '© {year} شرکت سانیرما — تمامی حقوق محفوظ است.' ),
                                                'footer_tagline'    => array( 'type' => 'text', 'label' => 'شعار پایین', 'default' => 'SANIRMA — خورشید، سرمایه‌ای پایدار' ),
                                                'footer_newsletter' => array( 'type' => 'toggle', 'label' => 'فرم خبرنامه در فوتر', 'default' => 0 ),
                                                'footer_newsletter_title' => array( 'type' => 'text', 'label' => 'عنوان خبرنامه', 'default' => 'عضویت در خبرنامه', 'condition' => array( 'footer_newsletter' => 1 ) ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- seo */
                'seo'        => array(
                        'label'  => 'سئو و بهینه‌سازی',
                        'icon'   => 'dashicons-chart-line',
                        'panels' => array(
                                array(
                                        'title'  => 'وضعیت موتور سئو',
                                        'desc'   => 'اگر افزونه‌ای مثل Yoast یا Rank Math فعال باشد، موتور سئوی قالب به‌صورت خودکار خاموش می‌شود تا تگ‌ها تکراری نشوند.',
                                        'fields' => array(
                                                'seo_enable' => array( 'type' => 'toggle', 'label' => 'فعال بودن موتور سئوی قالب', 'default' => 1 ),
                                                'seo_locale' => array( 'type' => 'text', 'label' => 'کد زبان سایت (lang / og:locale)', 'desc' => 'مثال: fa-IR — روی تگ html و اشتراک‌گذاری اعمال می‌شود.', 'default' => 'fa-IR' ),
                                                'seo_sep'    => array(
                                                        'type'    => 'select',
                                                        'label'   => 'جداکننده عنوان',
                                                        'default' => '|',
                                                        'choices' => array( '|' => '|', '-' => '-', '–' => '–', '—' => '—', '·' => '·', '•' => '•', '»' => '»' ),
                                                ),
                                        ),
                                ),
                                array(
                                        'title'  => 'الگوی عنوان صفحات',
                                        'desc'   => 'متغیرها: %title% عنوان مطلب، %sitename% نام سایت، %tagline% شعار، %sep% جداکننده، %category% دسته، %brand% نام برند، %year% سال.',
                                        'fields' => array(
                                                'seo_title_home'    => array( 'type' => 'text', 'label' => 'صفحه اصلی', 'default' => '%sitename% %sep% طراحی و اجرای نیروگاه خورشیدی' ),
                                                'seo_title_post'    => array( 'type' => 'text', 'label' => 'مقالات', 'default' => '%title% %sep% %sitename%' ),
                                                'seo_title_single'  => array( 'type' => 'text', 'label' => 'صفحات و محتواهای دیگر', 'default' => '%title% %sep% %sitename%' ),
                                                'seo_title_archive' => array( 'type' => 'text', 'label' => 'آرشیوها', 'default' => '%title% %sep% %sitename%' ),
                                                'seo_desc'          => array( 'type' => 'textarea', 'label' => 'توضیحات متا صفحه اصلی', 'default' => 'سانیرما (SANIRMA)؛ طراحی، تأمین، اجرا و پشتیبانی نیروگاه‌های خورشیدی آفگرید، آن‌گرید، هیبریدی و مقیاس بزرگ در سراسر ایران — مشاوره و امکان‌سنجی رایگان.' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'ایندکس‌شدن در موتورهای جستجو',
                                        'fields' => array(
                                                'seo_noindex_author' => array( 'type' => 'toggle', 'label' => 'آرشیو نویسنده ایندکس نشود', 'default' => 1 ),
                                                'seo_noindex_date'   => array( 'type' => 'toggle', 'label' => 'آرشیو تاریخ ایندکس نشود', 'default' => 1 ),
                                                'seo_noindex_paged'  => array( 'type' => 'toggle', 'label' => 'صفحات دوم به بعد ایندکس نشوند', 'default' => 0 ),
                                                'seo_sitemap'        => array( 'type' => 'toggle', 'label' => 'نقشه سایت XML وردپرس', 'default' => 1 ),
                                                'seo_sitemap_exclude' => array( 'type' => 'text', 'label' => 'حذف از نقشه سایت (نوع محتوا با کاما)', 'default' => '', 'condition' => array( 'seo_sitemap' => 1 ) ),
                                                'seo_robots_extra'   => array( 'type' => 'code', 'label' => 'قوانین اضافه robots.txt', 'default' => '' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'داده ساختاریافته (Schema)',
                                        'desc'   => 'باعث نمایش نتایج غنی در گوگل می‌شود: اطلاعات کسب‌وکار، مسیر راهنما، مقاله، محصول و پرسش‌های متداول. برای هر نوع محتوا می‌توانید اسکیما را جداگانه کنترل کنید.',
                                        'fields' => array(
                                                'seo_schema'           => array( 'type' => 'toggle', 'label' => 'فعال بودن داده ساختاریافته', 'default' => 1 ),
                                                'seo_schema_article'   => array( 'type' => 'toggle', 'label' => 'اسکیمای مقالات (BlogPosting)', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_schema_page'      => array( 'type' => 'toggle', 'label' => 'اسکیمای برگه‌ها (WebPage)', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_schema_product'   => array( 'type' => 'toggle', 'label' => 'اسکیمای محصولات ووکامرس (Product + Offer)', 'desc' => 'قیمت، موجودی، شناسه کالا و برند از خود ووکامرس خوانده می‌شود.', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_schema_package'   => array( 'type' => 'toggle', 'label' => 'اسکیمای پکیج‌ها (Service)', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_schema_service'   => array( 'type' => 'toggle', 'label' => 'اسکیمای خدمات (Service)', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_schema_project'   => array( 'type' => 'toggle', 'label' => 'اسکیمای پروژه‌ها (CreativeWork)', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_schema_list'      => array( 'type' => 'toggle', 'label' => 'اسکیمای آرشیوها (ItemList)', 'desc' => 'برای صفحه فروشگاه، وبلاگ، دسته‌ها و آرشیو پکیج/خدمت/پروژه.', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_breadcrumb_schema' => array( 'type' => 'toggle', 'label' => 'اسکیمای مسیر راهنما', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_faq_schema'       => array( 'type' => 'toggle', 'label' => 'اسکیمای پرسش‌های متداول', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_searchbox'        => array( 'type' => 'toggle', 'label' => 'کادر جستجوی گوگل (Sitelinks Searchbox)', 'default' => 1, 'condition' => array( 'seo_schema' => 1 ) ),
                                                'seo_og'               => array( 'type' => 'toggle', 'label' => 'تگ‌های اشتراک‌گذاری (OpenGraph و توییتر)', 'default' => 1 ),
                                                'seo_og_image'         => array( 'type' => 'image', 'label' => 'تصویر پیش‌فرض اشتراک‌گذاری', 'desc' => 'اندازه پیشنهادی ۱۲۰۰×۶۳۰ پیکسل.', 'default' => '' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'کسب‌وکار محلی (Local SEO)',
                                        'desc'   => 'برای دیده‌شدن در جستجوهای محلی و نقشه؛ اطلاعات دقیق شرکت را وارد کنید.',
                                        'fields' => array(
                                                'seo_local'       => array( 'type' => 'toggle', 'label' => 'فعال‌سازی اسکیمای کسب‌وکار محلی', 'default' => 1 ),
                                                'seo_city'        => array( 'type' => 'text', 'label' => 'شهر', 'default' => 'اصفهان', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_region'      => array( 'type' => 'text', 'label' => 'استان', 'default' => 'اصفهان', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_postal'      => array( 'type' => 'text', 'label' => 'کد پستی', 'default' => '', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_country'     => array( 'type' => 'text', 'label' => 'کد کشور', 'default' => 'IR', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_lat'         => array( 'type' => 'text', 'label' => 'عرض جغرافیایی', 'default' => '', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_lng'         => array( 'type' => 'text', 'label' => 'طول جغرافیایی', 'default' => '', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_hours'       => array( 'type' => 'text', 'label' => 'ساعات کاری (فرمت اسکیما)', 'desc' => 'مثال: Sa-We 08:00-19:00,Th 08:00-13:00', 'default' => 'Sa-We 08:00-19:00,Th 08:00-13:00', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_price_range' => array( 'type' => 'text', 'label' => 'محدوده قیمت', 'default' => '$$', 'width' => 'half', 'condition' => array( 'seo_local' => 1 ) ),
                                                'seo_area'        => array( 'type' => 'text', 'label' => 'محدوده خدمات', 'default' => 'ایران و کشورهای همسایه', 'width' => 'half' ),
                                                'seo_currency'    => array( 'type' => 'text', 'label' => 'واحد پول محصولات', 'default' => 'IRR', 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'تأییدیه‌ها و ابزارها',
                                        'fields' => array(
                                                'seo_verify_google' => array( 'type' => 'text', 'label' => 'کد تأیید گوگل سرچ کنسول', 'default' => '' ),
                                                'seo_verify_bing'   => array( 'type' => 'text', 'label' => 'کد تأیید Bing', 'default' => '' ),
                                                'seo_verify_yandex' => array( 'type' => 'text', 'label' => 'کد تأیید Yandex', 'default' => '' ),
                                                'seo_ga'            => array( 'type' => 'text', 'label' => 'شناسه گوگل آنالیتیکس (GA4)', 'desc' => 'مثال: G-XXXXXXX', 'default' => '' ),
                                                'seo_gtm'           => array( 'type' => 'text', 'label' => 'شناسه Google Tag Manager', 'desc' => 'مثال: GTM-XXXXXX', 'default' => '' ),
                                        ),
                                ),
                                array(
                                        'title'  => 'کارایی و Core Web Vitals',
                                        'desc'   => 'سرعت سایت یکی از فاکتورهای مستقیم رتبه‌بندی گوگل است.',
                                        'fields' => array(
                                                'perf_defer_js'    => array( 'type' => 'toggle', 'label' => 'بارگذاری تعویقی جاوااسکریپت', 'default' => 1 ),
                                                'perf_clean_head'  => array( 'type' => 'toggle', 'label' => 'حذف تگ‌های غیرضروری از head', 'default' => 1 ),
                                                'perf_no_emoji'    => array( 'type' => 'toggle', 'label' => 'غیرفعال‌سازی اسکریپت ایموجی', 'default' => 1 ),
                                                'perf_no_embeds'   => array( 'type' => 'toggle', 'label' => 'غیرفعال‌سازی wp-embed', 'default' => 1 ),
                                                'perf_preload_lcp' => array( 'type' => 'toggle', 'label' => 'پیش‌بارگذاری تصویر هیرو (LCP)', 'default' => 1 ),
                                                'perf_local_avatar' => array( 'type' => 'toggle', 'label' => 'آواتار محلی به‌جای گراواتار', 'desc' => 'جلوگیری از درخواست به gravatar.com که در ایران کند/مسدود است.', 'default' => 1 ),
                                                'perf_no_external' => array( 'type' => 'toggle', 'label' => 'هشدار درباره درخواست‌های خارجی', 'desc' => 'در «بررسی سئو» بررسی می‌کند که هیچ منبع خارجی بارگذاری نشود.', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title'  => 'کدهای سفارشی',
                                        'fields' => array(
                                                'custom_css'  => array( 'type' => 'code', 'label' => 'CSS سفارشی', 'default' => '' ),
                                                'custom_js'   => array( 'type' => 'code', 'label' => 'JS سفارشی', 'default' => '' ),
                                                'head_code'   => array( 'type' => 'code', 'label' => 'کد داخل head', 'default' => '' ),
                                                'footer_code' => array( 'type' => 'code', 'label' => 'کد انتهای body', 'default' => '' ),
                                        ),
                                ),
                        ),
                ),

                /* ---------------------------------------------------------- woocommerce (v6.0.0+) */
                'woocommerce' => array(
                        'label'  => 'ووکامرس',
                        'icon'   => 'dashicons-products',
                        'panels' => array(
                                array(
                                        'title'  => 'رفتار فروشگاه',
                                        'desc'   => 'تنظیمات کلی فروشگاه ووکامرس. قالب ووکامرس را به‌صورت نرم (بدون وابستگی سخت) پشتیبانی می‌کند.',
                                        'fields' => array(
                                                'wc_enabled'              => array( 'type' => 'toggle', 'label' => 'فعال‌سازی بخش فروشگاه (نرم)', 'desc' => 'اگر ووکامرس فعال باشد، نمایش محصولات و فرایند خرید فعال می‌شود. در غیر این صورت بخش محصولات مخفی می‌ماند.', 'default' => 1 ),
                                                'wc_shop_columns'          => array( 'type' => 'range', 'label' => 'تعداد ستون‌های صفحه فروشگاه', 'default' => 3, 'min' => 1, 'max' => 6, 'step' => 1, 'unit' => 'ستون' ),
                                                'wc_shop_rows'             => array( 'type' => 'range', 'label' => 'تعداد ردیف‌های صفحه فروشگاه', 'default' => 3, 'min' => 1, 'max' => 8, 'step' => 1, 'unit' => 'ردیف' ),
                                                'wc_thumbnail_width'      => array( 'type' => 'number', 'label' => 'عرض تصویر بندانگشتی محصول', 'default' => 400, 'min' => 100, 'max' => 1200, 'step' => 10, 'unit' => 'px' ),
                                                'wc_single_image_width'   => array( 'type' => 'number', 'label' => 'عرض تصویر صفحه محصول', 'default' => 800, 'min' => 200, 'max' => 1600, 'step' => 10, 'unit' => 'px' ),
                                                'wc_hide_products_nav_when_inactive' => array( 'type' => 'toggle', 'label' => 'مخفی کردن منوی «محصولات» زمانی که ووکامرس غیرفعال است', 'desc' => 'طبق تصمیم R3، پیش‌فرض فعال است.', 'default' => 1 ),
                                        ),
                                ),
                                array(
                                        'title' => 'درگاه‌های پرداخت',
                                        'desc'  => 'قالب افزونه درگاه را بسته‌بندی نمی‌کند. هر درگاهی که ووکامرس بپذیرد قابل استفاده است. درگاه‌های فعال فعلی: زرین‌پال و بانک ملت.',
                                        'fields' => array(
                                                'wc_gateway_zarinpal'     => array( 'type' => 'toggle', 'label' => 'درگاه زرین‌پال', 'desc' => 'افزونه درگاه را جداگانه نصب کنید.', 'default' => 1 ),
                                                'wc_gateway_mellat'       => array( 'type' => 'toggle', 'label' => 'درگاه بانک ملت', 'desc' => 'افزونه درگاه را جداگانه نصب کنید.', 'default' => 1 ),
                                                'wc_gateway_cod'          => array( 'type' => 'toggle', 'label' => 'پرداخت در محل (COD)', 'default' => 1 ),
                                                'wc_gateway_manual'       => array( 'type' => 'toggle', 'label' => 'انتقال بانکی دستی', 'default' => 0 ),
                                        ),
                                ),
                                array(
                                        'title' => 'سفارش‌ها و سرنخ‌ها',
                                        'desc'  => 'سینک یک‌طرفه وضعیت سفارش → سرنخ (طبق تصمیم R5). شماره سفارش = شماره سفارش ووکامرس (طبق تصمیم R9، شماره‌های INQ بازنشسته شدند).',
                                        'fields' => array(
                                                'wc_lead_sync'            => array( 'type' => 'toggle', 'label' => 'سینک سفارش ووکامرس با سرنخ سانیرما', 'desc' => 'وقتی وضعیت سفارش در ووکامرس عوض می‌شود، وضعیت سرنخ مرتبط نیز همگام می‌شود.', 'default' => 1 ),
                                                'wc_sales_email'          => array( 'type' => 'toggle', 'label' => 'ارسال ایمیل جداگانه فروش به تیم فروش', 'default' => 1 ),
                                                'wc_sales_email_recipient' => array( 'type' => 'text', 'label' => 'گیرنده ایمیل فروش', 'default' => 'sales@sanirma.local', 'width' => 'full', 'condition' => array( 'wc_sales_email' => 1 ) ),
                                                'wc_order_prefix'         => array( 'type' => 'text', 'label' => 'پیشوند نمایشی شماره سفارش', 'desc' => 'فقط نمایشی؛ مثلاً SNR. خالی = بدون پیشوند.', 'default' => '', 'width' => 'half' ),
                                        ),
                                ),
                                array(
                                        'title' => 'بومی‌سازی رشته‌ها',
                                        'desc'  => ' override رشته‌های فارسی ووکامرس برای لحن یکدست‌تر (R6).',
                                        'fields' => array(
                                                'wc_override_strings'     => array( 'type' => 'toggle', 'label' => 'override رشته‌های فارسی ووکامرس', 'default' => 1 ),
                                        ),
                                ),
                        ),
                ),
        );

        /**
         * Filter the option schema.
         *
         * @param array $schema Schema.
         */
        return apply_filters( 'sanirma_options_schema', $schema );
}

/**
 * Flat map of option key => default value.
 *
 * @return array
 */
function sanirma_default_options() {
        static $defaults = null;
        if ( null !== $defaults ) {
                return $defaults;
        }
        $defaults = array();
        foreach ( sanirma_options_schema() as $tab ) {
                foreach ( $tab['panels'] as $panel ) {
                        foreach ( $panel['fields'] as $key => $field ) {
                                $defaults[ $key ] = isset( $field['default'] ) ? $field['default'] : '';
                        }
                }
        }
        return $defaults;
}

/**
 * Find a field definition by key.
 *
 * @param string $key Option key.
 * @return array|null
 */
function sanirma_get_field( $key ) {
        static $index = null;
        if ( null === $index ) {
                $index = array();
                foreach ( sanirma_options_schema() as $tab ) {
                        foreach ( $tab['panels'] as $panel ) {
                                foreach ( $panel['fields'] as $field_key => $field ) {
                                        $index[ $field_key ] = $field;
                                }
                        }
                }
        }
        return isset( $index[ $key ] ) ? $index[ $key ] : null;
}
