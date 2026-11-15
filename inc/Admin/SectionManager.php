<?php
/**
 * Dynamic Section Manager for Modular Page Templates.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class SectionManager {

    /**
     * Option key for saved section orders and states.
     */
    public const OPTION_KEY_PREFIX = 'es_sections_';

    /**
     * Initialize SectionManager.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register hooks.
     */
    public function registerHooks(): void {
        // Additional ajax or filter hooks if required in admin
    }

    /**
     * Get default predefined sections for a given page.
     *
     * @param string $page
     * @return array
     */
    public static function getDefaultSections(string $page = 'home'): array {
        if ($page !== 'home') {
            return [];
        }

        return [
            'hero' => [
                'id'       => 'hero',
                'title'    => __('اسلایدر و بنر هیرو اصلی', 'erfansanat'),
                'template' => 'template-parts/home/section-hero',
                'enabled'  => true,
                'order'    => 1,
            ],
            'projects-filter' => [
                'id'       => 'projects-filter',
                'title'    => __('تب‌های فیلتر پروژه‌های نوری', 'erfansanat'),
                'template' => 'template-parts/home/section-projects-filter',
                'enabled'  => true,
                'order'    => 2,
            ],
            'projects-grid' => [
                'id'       => 'projects-grid',
                'title'    => __('گرید نمونه‌کارهای اجراشده کلان‌شهرها', 'erfansanat'),
                'template' => 'template-parts/home/section-projects-grid',
                'enabled'  => true,
                'order'    => 3,
            ],
            'about-intro' => [
                'id'       => 'about-intro',
                'title'    => __('معرفی ۲۵ سال تجربه مهندسی و کارخانه', 'erfansanat'),
                'template' => 'template-parts/home/section-about-intro',
                'enabled'  => true,
                'order'    => 4,
            ],
            'features' => [
                'id'       => 'features',
                'title'    => __('ویژگی‌های متمایز و بومی‌سازی سازه‌ها', 'erfansanat'),
                'template' => 'template-parts/home/section-features',
                'enabled'  => true,
                'order'    => 5,
            ],
            'timeline' => [
                'id'       => 'timeline',
                'title'    => __('تایم‌لاین دستاوردها و تاریخچه (۱۳۸۰ تا ۱۴۰۵)', 'erfansanat'),
                'template' => 'template-parts/home/section-timeline',
                'enabled'  => true,
                'order'    => 6,
            ],
            'products-featured' => [
                'id'       => 'products-featured',
                'title'    => __('ویترین منتخب محصولات پرچمدار', 'erfansanat'),
                'template' => 'template-parts/home/section-products-featured',
                'enabled'  => true,
                'order'    => 7,
            ],
            'products-catalog' => [
                'id'       => 'products-catalog',
                'title'    => __('کاتالوگ جامع محصولات و دسته‌بندی‌ها', 'erfansanat'),
                'template' => 'template-parts/home/section-products-catalog',
                'enabled'  => true,
                'order'    => 8,
            ],
            'services' => [
                'id'       => 'services',
                'title'    => __('خدمات تخصصی نورپردازی معابر و میادین', 'erfansanat'),
                'template' => 'template-parts/home/section-services',
                'enabled'  => true,
                'order'    => 9,
            ],
            'standards' => [
                'id'       => 'standards',
                'title'    => __('استانداردهای کیفیت و آب‌بندی IP68', 'erfansanat'),
                'template' => 'template-parts/home/section-standards',
                'enabled'  => true,
                'order'    => 10,
            ],
            'warranty-support' => [
                'id'       => 'warranty-support',
                'title'    => __('پشتیبانی فنی و گارانتی تعویض ۲۴ ماهه', 'erfansanat'),
                'template' => 'template-parts/home/section-warranty-support',
                'enabled'  => true,
                'order'    => 11,
            ],
            'clients' => [
                'id'       => 'clients',
                'title'    => __('مشتریان، شهرداری‌ها و سازمان‌های همکار', 'erfansanat'),
                'template' => 'template-parts/home/section-clients',
                'enabled'  => true,
                'order'    => 12,
            ],
            'blog-preview' => [
                'id'       => 'blog-preview',
                'title'    => __('جدیدترین مقالات و راهنماهای وبلاگ', 'erfansanat'),
                'template' => 'template-parts/home/section-blog-preview',
                'enabled'  => true,
                'order'    => 13,
            ],
            'contact-cta' => [
                'id'       => 'contact-cta',
                'title'    => __('بنر فراخوان اقدام و فرم استعلام سریع', 'erfansanat'),
                'template' => 'template-parts/home/section-contact-cta',
                'enabled'  => true,
                'order'    => 14,
            ],
            'branches-info' => [
                'id'       => 'branches-info',
                'title'    => __('نشانی کارخانه، دفتر مرکزی و اطلاعات تماس', 'erfansanat'),
                'template' => 'template-parts/home/section-branches-info',
                'enabled'  => true,
                'order'    => 15,
            ],
        ];
    }

    /**
     * Get active ordered sections for rendering.
     *
     * @param string $page
     * @return array
     */
    public static function getActiveSections(string $page = 'home'): array {
        $defaults = self::getDefaultSections($page);
        if ($page !== 'home') {
            return $defaults;
        }

        // 1. Check if theme options has configured home_sections_order
        $orderOpt = function_exists('es_opt') ? es_opt('home_sections_order', '') : '';
        if (!empty($orderOpt) && is_string($orderOpt)) {
            $slugs = array_filter(array_map('trim', explode(',', $orderOpt)));
            $active = [];
            foreach ($slugs as $slug) {
                if (isset($defaults[$slug])) {
                    $toggleKey = 'section_' . str_replace('-', '_', $slug) . '_enabled';
                    $isEnabled = function_exists('es_is_on') ? es_is_on($toggleKey, true) : true;
                    if ($isEnabled) {
                        $active[$slug] = $defaults[$slug];
                    }
                }
            }
            // Check for any defaults not in the order string
            foreach ($defaults as $slug => $sec) {
                if (!in_array($slug, $slugs, true)) {
                    $toggleKey = 'section_' . str_replace('-', '_', $slug) . '_enabled';
                    $isEnabled = function_exists('es_is_on') ? es_is_on($toggleKey, true) : true;
                    if ($isEnabled && !isset($active[$slug])) {
                        $active[$slug] = $sec;
                    }
                }
            }
            return $active;
        }

        // 2. Check legacy / alternative option key
        $saved = function_exists('get_option') ? get_option(self::OPTION_KEY_PREFIX . $page, null) : null;
        if (is_array($saved) && !empty($saved)) {
            $active = [];
            foreach ($saved as $item) {
                $id = $item['id'] ?? '';
                if (isset($defaults[$id])) {
                    $section = $defaults[$id];
                    $section['enabled'] = !empty($item['enabled']);
                    if ($section['enabled']) {
                        $active[$id] = $section;
                    }
                }
            }
            foreach ($defaults as $id => $section) {
                if (!isset($saved[$id]) && $section['enabled'] && !isset($active[$id])) {
                    $active[$id] = $section;
                }
            }
            return $active;
        }

        return $defaults;
    }

    /**
     * Render a single section template part.
     *
     * @param string $sectionId
     * @param array $args
     */
    public static function renderSection(string $sectionId, array $args = []): void {
        $defaults = self::getDefaultSections('home');
        if (!isset($defaults[$sectionId])) {
            return;
        }

        $template = $defaults[$sectionId]['template'];
        if (function_exists('get_template_part')) {
            get_template_part($template, null, $args);
        } else {
            $file = ERFAN_SANAT_DIR . '/' . $template . '.php';
            if (file_exists($file)) {
                extract($args);
                include $file;
            }
        }
    }

    /**
     * Render all active sections sequentially for a page.
     *
     * @param string $page
     */
    public static function renderAllActive(string $page = 'home'): void {
        $sections = self::getActiveSections($page);
        foreach ($sections as $sec) {
            self::renderSection($sec['id']);
        }
    }
}
