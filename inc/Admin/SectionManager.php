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
        if ($page === 'about') {
            return [
                'hero' => [
                    'id'       => 'hero',
                    'title'    => __('بنر هیرو و آمارهای کلیدی', 'erfansanat'),
                    'template' => 'template-parts/about/section-hero',
                    'enabled'  => true,
                    'order'    => 1,
                ],
                'overview' => [
                    'id'       => 'overview',
                    'title'    => __('معرفی، تاریخچه و آمار کارخانه', 'erfansanat'),
                    'template' => 'template-parts/about/section-overview',
                    'enabled'  => true,
                    'order'    => 2,
                ],
                'iso' => [
                    'id'       => 'iso',
                    'title'    => __('گواهینامه بین‌المللی ISO 9001:2015', 'erfansanat'),
                    'template' => 'template-parts/about/section-iso',
                    'enabled'  => true,
                    'order'    => 3,
                ],
                'principles' => [
                    'id'       => 'principles',
                    'title'    => __('اصول بنیادین و بنر پروژه‌ها', 'erfansanat'),
                    'template' => 'template-parts/about/section-principles',
                    'enabled'  => true,
                    'order'    => 4,
                ],
                'cta' => [
                    'id'       => 'cta',
                    'title'    => __('فراخوان مشاوره و اطلاعات تماس', 'erfansanat'),
                    'template' => 'template-parts/about/section-cta',
                    'enabled'  => true,
                    'order'    => 5,
                ],
            ];
        }

        if ($page === 'licenses') {
            return [
                'hero' => [
                    'id'       => 'hero',
                    'title'    => __('بنر هیرو و معرفی مجوزها', 'erfansanat'),
                    'template' => 'template-parts/licenses/section-hero',
                    'enabled'  => true,
                    'order'    => 1,
                ],
                'highlights' => [
                    'id'       => 'highlights',
                    'title'    => __('نوار ۴ تاییدیه کلیدی', 'erfansanat'),
                    'template' => 'template-parts/licenses/section-highlights',
                    'enabled'  => true,
                    'order'    => 2,
                ],
                'grid' => [
                    'id'       => 'grid',
                    'title'    => __('گرید کارت‌ها و تصاویر مجوزها و افتخارات', 'erfansanat'),
                    'template' => 'template-parts/licenses/section-grid',
                    'enabled'  => true,
                    'order'    => 3,
                ],
                'tenders' => [
                    'id'       => 'tenders',
                    'title'    => __('باکس مناقصات و سامانه ستاد', 'erfansanat'),
                    'template' => 'template-parts/licenses/section-tenders',
                    'enabled'  => true,
                    'order'    => 4,
                ],
                'cta' => [
                    'id'       => 'cta',
                    'title'    => __('فراخوان مشاوره و اطلاعات تماس', 'erfansanat'),
                    'template' => 'template-parts/licenses/section-cta',
                    'enabled'  => true,
                    'order'    => 5,
                ],
            ];
        }

        if ($page === 'faq') {
            return [
                'hero' => [
                    'id'         => 'hero',
                    'title'      => __('بنر هیرو، آمار و جستجوی زنده', 'erfansanat'),
                    'template'   => 'template-parts/faq/section-hero',
                    'toggle_key' => 'faq_page_hero_enabled',
                    'enabled'    => true,
                    'order'      => 1,
                ],
                'highlights' => [
                    'id'         => 'highlights',
                    'title'      => __('نوار کارت‌های موضوعی و دسترسی سریع', 'erfansanat'),
                    'template'   => 'template-parts/faq/section-highlights',
                    'toggle_key' => 'faq_page_highlights_enabled',
                    'enabled'    => true,
                    'order'      => 2,
                ],
                'accordions' => [
                    'id'         => 'accordions',
                    'title'      => __('فهرست پرسش و پاسخ‌ها و فیلتر دسته‌بندی', 'erfansanat'),
                    'template'   => 'template-parts/faq/section-accordions',
                    'toggle_key' => 'faq_page_accordions_enabled',
                    'enabled'    => true,
                    'order'      => 3,
                ],
                'cta' => [
                    'id'         => 'cta',
                    'title'      => __('باکس فراخوان مشاوره و اطلاعات تماس', 'erfansanat'),
                    'template'   => 'template-parts/faq/section-cta',
                    'toggle_key' => 'faq_page_cta_enabled',
                    'enabled'    => true,
                    'order'      => 4,
                ],
            ];
        }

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
        if (empty($defaults)) {
            return [];
        }

        $orderOptionKey = match ($page) {
            'home'  => 'home_sections_order',
            'faq'   => 'faq_page_sections_order',
            default => $page . '_sections_order',
        };
        $togglePrefix = $page === 'home' ? 'section_' : $page . '_section_';

        // 1. Determine ordered list of sections
        $ordered = [];
        $orderOpt = function_exists('es_opt') ? es_opt($orderOptionKey, '') : '';
        if (!empty($orderOpt) && is_string($orderOpt)) {
            $slugs = array_filter(array_map('trim', explode(',', $orderOpt)));
            foreach ($slugs as $slug) {
                if (isset($defaults[$slug])) {
                    $ordered[$slug] = $defaults[$slug];
                }
            }
            foreach ($defaults as $slug => $sec) {
                if (!isset($ordered[$slug])) {
                    $ordered[$slug] = $sec;
                }
            }
        } else {
            $saved = function_exists('get_option') ? get_option(self::OPTION_KEY_PREFIX . $page, null) : null;
            if (is_array($saved) && !empty($saved)) {
                foreach ($saved as $item) {
                    $id = $item['id'] ?? '';
                    if (isset($defaults[$id])) {
                        $ordered[$id] = $defaults[$id];
                    }
                }
                foreach ($defaults as $id => $section) {
                    if (!isset($ordered[$id])) {
                        $ordered[$id] = $section;
                    }
                }
            } else {
                $ordered = $defaults;
            }
        }

        // 2. Filter every section by its individual toggle switch (Fix BUG-CORE-09)
        $active = [];
        foreach ($ordered as $slug => $sec) {
            $toggleKey = $sec['toggle_key'] ?? ($togglePrefix . str_replace('-', '_', $slug) . '_enabled');
            $defaultState = $sec['enabled'] ?? true;
            $isEnabled = function_exists('es_is_on') ? es_is_on($toggleKey, $defaultState) : $defaultState;
            if ($isEnabled) {
                $active[$slug] = $sec;
            }
        }

        return $active;
    }

    /**
     * Render a single section template part.
     *
     * @param string $sectionId
     * @param array $args
     * @param string $page
     */
    public static function renderSection(string $sectionId, array $args = [], string $page = 'home'): void {
        $defaults = self::getDefaultSections($page);
        if (!isset($defaults[$sectionId])) {
            return;
        }

        $template = $defaults[$sectionId]['template'];
        if (function_exists('get_template_part')) {
            get_template_part($template, null, $args);
        } else {
            $file = ERFAN_SANAT_DIR . '/' . $template . '.php';
            if (file_exists($file)) {
                $renderIsolated = static function (string $__esTemplateFile, array $args): void {
                    include $__esTemplateFile;
                };
                $renderIsolated($file, $args);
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
            self::renderSection($sec['id'], [], $page);
        }
    }
}
