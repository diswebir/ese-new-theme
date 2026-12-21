<?php
/**
 * Central Menu & Mega Menu Registry, Icon Provider, and Taxonomy Builder.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class MenuRegistry {

    public const META_LAYOUT          = '_es_menu_layout';
    public const META_BADGE           = '_es_menu_badge';
    public const META_BADGE_COLOR     = '_es_menu_badge_color';
    public const META_ICON            = '_es_menu_icon';
    public const META_WIDTH           = '_es_menu_width';
    public const META_SIDEBAR_COLS    = '_es_menu_sidebar_cols';
    public const META_PANEL_TITLE     = '_es_menu_panel_title';
    public const META_PANEL_META      = '_es_menu_panel_meta';
    public const META_CTA1_TEXT       = '_es_menu_cta1_text';
    public const META_CTA1_URL        = '_es_menu_cta1_url';
    public const META_CTA2_TEXT       = '_es_menu_cta2_text';
    public const META_CTA2_URL        = '_es_menu_cta2_url';
    public const META_PROMO_BADGE     = '_es_menu_promo_badge';
    public const META_PROMO_TITLE     = '_es_menu_promo_title';
    public const META_PROMO_DESC      = '_es_menu_promo_desc';
    public const META_PROMO_STAT1_VAL = '_es_menu_promo_stat1_val';
    public const META_PROMO_STAT1_LBL = '_es_menu_promo_stat1_lbl';
    public const META_PROMO_STAT2_VAL = '_es_menu_promo_stat2_val';
    public const META_PROMO_STAT2_LBL = '_es_menu_promo_stat2_lbl';
    public const META_PROMO_CTA_TEXT  = '_es_menu_promo_cta_text';
    public const META_PROMO_CTA_URL   = '_es_menu_promo_cta_url';

    // Depth 1+ item metadata
    public const META_MOBILE_LABEL = '_es_menu_mobile_label';
    public const META_SUBTITLE     = '_es_menu_subtitle';
    public const META_GRID_COLS    = '_es_menu_grid_cols';
    public const META_AUTO_SOURCE  = '_es_menu_auto_source';

    /**
     * Supported mega-menu layouts for top-level items.
     *
     * @return array<string, string>
     */
    public static function getLayouts(): array {
        return [
            'auto'              => __('تشخیص خودکار بر اساس زیرمنوها', 'erfansanat'),
            'tabbed_mega'       => __('مگامنوی تب‌دار ۲ ستونه (مدل محصولات و پروژه‌ها)', 'erfansanat'),
            'featured_cards'    => __('مگامنوی سازمانی با کارت معرفی (مدل درباره شرکت)', 'erfansanat'),
            'compact_dropdown'  => __('کشویی فشرده تک‌ستونه (مدل خدمات)', 'erfansanat'),
            'columns_grid'      => __('چندستونه کلاسیک (ستون‌های موازی)', 'erfansanat'),
            'taxonomy_products' => __('پرشدن خودکار از دسته‌بندی محصولات ووکامرس', 'erfansanat'),
            'taxonomy_projects' => __('پرشدن خودکار از پروژه‌ها (نوع سازه و شهر)', 'erfansanat'),
        ];
    }

    /**
     * Supported badge colors.
     *
     * @return array<string, string>
     */
    public static function getBadgeColors(): array {
        return [
            'emerald' => __('زمردی (پیش‌فرض برند)', 'erfansanat'),
            'amber'   => __('طلایی / کهربایی', 'erfansanat'),
            'rose'    => __('قرمز / فوری', 'erfansanat'),
            'sky'     => __('آبی / اطلاع‌رسانی', 'erfansanat'),
        ];
    }

    /**
     * Supported panel widths.
     *
     * @return array<int|string, string>
     */
    public static function getWidths(): array {
        return [
            'default' => __('پیش‌فرض تنظیمات قالب', 'erfansanat'),
            '740'     => __('متوسط (۷۴۰ پیکسل)', 'erfansanat'),
            '780'     => __('استاندارد مگامنو (۷۸۰ پیکسل)', 'erfansanat'),
            '860'     => __('عریض (۸۶۰ پیکسل)', 'erfansanat'),
            '960'     => __('بسیار عریض (۹۶۰ پیکسل)', 'erfansanat'),
            '340'     => __('فشرده کشویی (۳۴۰ پیکسل)', 'erfansanat'),
        ];
    }

    /**
     * Supported sidebar column ratios.
     *
     * @return array<string, string>
     */
    public static function getSidebarRatios(): array {
        return [
            '5_7' => __('۵ به ۷ (استاندارد محصولات و سازمانی)', 'erfansanat'),
            '4_8' => __('۴ به ۸ (ستون تب باریک‌تر - مدل پروژه‌ها)', 'erfansanat'),
        ];
    }

    /**
     * Supported auto-fill taxonomy sources for depth-1 tab/group items.
     *
     * @return array<string, string>
     */
    public static function getAutoSources(): array {
        return [
            'manual'       => __('زیرمنوهای دستی وردپرس (پیش‌فرض)', 'erfansanat'),
            'product_cat'  => __('پرشدن خودکار از دسته‌بندی محصولات', 'erfansanat'),
            'project_type' => __('پرشدن خودکار از انواع سازه پروژه', 'erfansanat'),
            'city'         => __('پرشدن خودکار از شهرهای اجرای پروژه', 'erfansanat'),
        ];
    }

    /**
     * Curated Lucide SVG icons map (label + inner SVG paths).
     *
     * @return array<string, array{label: string, paths: string}>
     */
    public static function getIcons(): array {
        return [
            'none' => [
                'label' => __('بدون آیکون', 'erfansanat'),
                'paths' => '',
            ],
            'cpu' => [
                'label' => __('تجهیزات پیکسلی و برد (CPU)', 'erfansanat'),
                'paths' => '<path d="M12 20v2"/><path d="M12 2v2"/><path d="M17 20v2"/><path d="M17 2v2"/><path d="M2 12h2"/><path d="M2 17h2"/><path d="M2 7h2"/><path d="M20 12h2"/><path d="M20 17h2"/><path d="M20 7h2"/><path d="M7 20v2"/><path d="M7 2v2"/><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="8" y="8" width="8" height="8" rx="1"/>',
            ],
            'sparkles' => [
                'label' => __('ریسه‌ها و تزئینات (Sparkles)', 'erfansanat'),
                'paths' => '<path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"/><path d="M20 2v4"/><path d="M22 4h-4"/><circle cx="4" cy="20" r="2"/>',
            ],
            'trees' => [
                'label' => __('درخت نوری و المان (Trees)', 'erfansanat'),
                'paths' => '<path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"/><path d="M7 16v6"/><path d="M13 19v3"/><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5"/>',
            ],
            'waves' => [
                'label' => __('والواشر و خطی (Waves)', 'erfansanat'),
                'paths' => '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
            ],
            'layers' => [
                'label' => __('نوع سازه / لایه‌ها (Layers)', 'erfansanat'),
                'paths' => '<path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"/><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"/>',
            ],
            'map-pin' => [
                'label' => __('شهر و موقعیت (Map Pin)', 'erfansanat'),
                'paths' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
            ],
            'file-check-2' => [
                'label' => __('درباره کارخانه / تاییدیه (File Check)', 'erfansanat'),
                'paths' => '<path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m3 15 2 2 4-4"/>',
            ],
            'award' => [
                'label' => __('مجوزها و افتخارات (Award)', 'erfansanat'),
                'paths' => '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>',
            ],
            'shield-check' => [
                'label' => __('گارانتی و ضمانت (Shield Check)', 'erfansanat'),
                'paths' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
            ],
            'help-circle' => [
                'label' => __('سوالات متداول (FAQ)', 'erfansanat'),
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
            ],
            'building-2' => [
                'label' => __('سازمان و استخدام (Building)', 'erfansanat'),
                'paths' => '<path d="M10 12h4"/><path d="M10 8h4"/><path d="M14 21v-3a2 2 0 0 0-4 0v3"/><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"/><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/>',
            ],
            'phone-call' => [
                'label' => __('تماس و مشاوره (Phone Call)', 'erfansanat'),
                'paths' => '<path d="M13 2a9 9 0 0 1 9 9"/><path d="M13 6a5 5 0 0 1 5 5"/><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>',
            ],
            'shopping-bag' => [
                'label' => __('فروشگاه آنلاین (Shopping Bag)', 'erfansanat'),
                'paths' => '<path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/>',
            ],
            'folder' => [
                'label' => __('دسته‌بندی / پوشه (Folder)', 'erfansanat'),
                'paths' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
            ],
            'wrench' => [
                'label' => __('خدمات فنی و مهندسی (Wrench)', 'erfansanat'),
                'paths' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
            ],
            'star' => [
                'label' => __('برگزیده / ستاره (Star)', 'erfansanat'),
                'paths' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            ],
            'zap' => [
                'label' => __('سریع / هوشمند (Zap)', 'erfansanat'),
                'paths' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
            ],
            'grid' => [
                'label' => __('کاتالوگ / شبکه (Grid)', 'erfansanat'),
                'paths' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
            ],
        ];
    }

    /**
     * Render inline Lucide SVG icon by key.
     */
    public static function renderIcon(string $key, string $class = 'h-4 w-4'): string {
        $icons = self::getIcons();
        if ($key === '' || $key === 'none' || empty($icons[$key]['paths'])) {
            return '';
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="%s" aria-hidden="true">%s</svg>',
            esc_attr($class),
            $icons[$key]['paths']
        );
    }

    /**
     * Get normalized mega-menu metadata for a nav_menu_item post ID (or synthetic test item).
     *
     * @param int         $itemId Menu item ID.
     * @param object|null $item   Optional menu item object (supports _es_test_meta in tests).
     * @return array<string, string>
     */
    public static function getItemMeta(int $itemId, ?object $item = null): array {
        $defaults = [
            'layout'          => 'auto',
            'badge'           => '',
            'badge_color'     => 'emerald',
            'icon'            => 'none',
            'width'           => 'default',
            'sidebar_cols'    => '5_7',
            'panel_title'     => '',
            'panel_meta'      => '',
            'cta1_text'       => '',
            'cta1_url'        => '',
            'cta2_text'       => '',
            'cta2_url'        => '',
            'promo_badge'     => '',
            'promo_title'     => '',
            'promo_desc'      => '',
            'promo_stat1_val' => '',
            'promo_stat1_lbl' => '',
            'promo_stat2_val' => '',
            'promo_stat2_lbl' => '',
            'promo_cta_text'  => '',
            'promo_cta_url'   => '',
            'mobile_label'    => '',
            'subtitle'        => '',
            'grid_cols'       => 'default',
            'auto_source'     => 'manual',
        ];

        if ($item !== null && isset($item->_es_test_meta) && is_array($item->_es_test_meta)) {
            return array_merge($defaults, $item->_es_test_meta);
        }

        if ($itemId <= 0 || !function_exists('get_post_meta')) {
            return $defaults;
        }

        $metaMap = [
            'layout'          => self::META_LAYOUT,
            'badge'           => self::META_BADGE,
            'badge_color'     => self::META_BADGE_COLOR,
            'icon'            => self::META_ICON,
            'width'           => self::META_WIDTH,
            'sidebar_cols'    => self::META_SIDEBAR_COLS,
            'panel_title'     => self::META_PANEL_TITLE,
            'panel_meta'      => self::META_PANEL_META,
            'cta1_text'       => self::META_CTA1_TEXT,
            'cta1_url'        => self::META_CTA1_URL,
            'cta2_text'       => self::META_CTA2_TEXT,
            'cta2_url'        => self::META_CTA2_URL,
            'promo_badge'     => self::META_PROMO_BADGE,
            'promo_title'     => self::META_PROMO_TITLE,
            'promo_desc'      => self::META_PROMO_DESC,
            'promo_stat1_val' => self::META_PROMO_STAT1_VAL,
            'promo_stat1_lbl' => self::META_PROMO_STAT1_LBL,
            'promo_stat2_val' => self::META_PROMO_STAT2_VAL,
            'promo_stat2_lbl' => self::META_PROMO_STAT2_LBL,
            'promo_cta_text'  => self::META_PROMO_CTA_TEXT,
            'promo_cta_url'   => self::META_PROMO_CTA_URL,
            'mobile_label'    => self::META_MOBILE_LABEL,
            'subtitle'        => self::META_SUBTITLE,
            'grid_cols'       => self::META_GRID_COLS,
            'auto_source'     => self::META_AUTO_SOURCE,
        ];

        $result  = $defaults;
        $allMeta = get_post_meta($itemId);

        if (is_array($allMeta)) {
            foreach ($metaMap as $shortKey => $metaKey) {
                if (isset($allMeta[$metaKey]) && is_array($allMeta[$metaKey]) && array_key_exists(0, $allMeta[$metaKey])) {
                    $val = $allMeta[$metaKey][0];
                    if ($val !== '' && $val !== null && $val !== false) {
                        $result[$shortKey] = (string) $val;
                    }
                }
            }
            return $result;
        }

        foreach ($metaMap as $shortKey => $metaKey) {
            $val = get_post_meta($itemId, $metaKey, true);
            if ($val !== '' && $val !== null && $val !== false) {
                $result[$shortKey] = (string) $val;
            }
        }

        return $result;
    }

    /**
     * Resolve effective layout for a top-level menu item.
     *
     * @param array<string, string> $meta     Normalized item metadata.
     * @param array<int, array>     $children Direct child tree nodes.
     */
    public static function resolveEffectiveLayout(array $meta, array $children): string {
        $layout = $meta['layout'] ?? 'auto';

        if (in_array($layout, ['taxonomy_products', 'taxonomy_projects'], true)) {
            return $layout;
        }

        if (empty($children)) {
            return 'none';
        }

        if ($layout !== 'auto' && array_key_exists($layout, self::getLayouts())) {
            return $layout;
        }

        foreach ($children as $child) {
            if (!empty($child['children'])) {
                return 'tabbed_mega';
            }
            $childMeta = $child['meta'] ?? [];
            if (($childMeta['auto_source'] ?? 'manual') !== 'manual') {
                return 'tabbed_mega';
            }
        }

        return 'compact_dropdown';
    }

    /**
     * Identify whether a top-level mega menu item is governed by the global
     * `mega_products_enable` or `mega_projects_enable` Theme Options toggle.
     *
     * Handles both automatic taxonomy layouts (`taxonomy_products`/`taxonomy_projects`)
     * and standard `tabbed_mega`/custom WordPress menu items seeded or named for Products/Projects.
     *
     * @param object $item   Nav menu item object.
     * @param string $layout Effective layout resolved by resolveEffectiveLayout().
     * @return string 'products', 'projects', or ''
     */
    public static function resolveMegaToggleCategory(object $item, string $layout): string {
        if ($layout === 'taxonomy_products') {
            return 'products';
        }
        if ($layout === 'taxonomy_projects') {
            return 'projects';
        }
        if ($layout === 'none') {
            return '';
        }

        $rawTitle = (string) ($item->title ?? '');
        $title    = function_exists('mb_strtolower') ? mb_strtolower(trim($rawTitle), 'UTF-8') : strtolower(trim($rawTitle));
        $object   = (string) ($item->object ?? '');
        $objectId = (int) ($item->object_id ?? 0);
        $urlPath  = trim((string) parse_url((string) ($item->url ?? ''), PHP_URL_PATH), '/');

        if (
            str_contains($title, 'محصولات')
            || str_contains($title, 'فروشگاه')
            || str_contains($title, 'تولیدات')
            || str_ends_with($urlPath, 'shop')
            || str_ends_with($urlPath, 'products')
            || ($object === 'page' && $objectId > 0 && function_exists('wc_get_page_id') && $objectId === (int) wc_get_page_id('shop'))
        ) {
            return 'products';
        }

        if (
            str_contains($title, 'پروژه')
            || $object === 'projects'
            || str_ends_with($urlPath, 'projects')
        ) {
            return 'projects';
        }

        return '';
    }

    public const TAX_GROUPS_TRANSIENT = 'es_menu_tax_groups_v1';

    /**
     * Request-scoped caches for menu taxonomy lookups (shared between desktop & mobile walkers).
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    private static array $autoChildrenCache = [];

    /**
     * @var array<string, array<int, array<string, mixed>>>
     */
    private static array $taxonomyGroupsCache = [];

    /**
     * Clear in-memory and persistent transient caches for dynamic taxonomy mega menus.
     */
    public static function clearTaxonomyCache(): void {
        self::$autoChildrenCache   = [];
        self::$taxonomyGroupsCache = [];
        if (function_exists('delete_transient')) {
            delete_transient(self::TAX_GROUPS_TRANSIENT);
        }
    }

    /**
     * Fetch live taxonomy terms formatted as menu links (request-memoized, no term-meta bloat).
     *
     * @return array<int, array{title: string, url: string, count: int}>
     */
    public static function getAutoTaxonomyChildren(string $source, int $parentTermId = 0): array {
        if (!in_array($source, ['product_cat', 'project_type', 'city'], true) || !taxonomy_exists($source)) {
            return [];
        }

        $memoKey = $source . ':' . $parentTermId;
        if (isset(self::$autoChildrenCache[$memoKey])) {
            return self::$autoChildrenCache[$memoKey];
        }

        $args = [
            'taxonomy'               => $source,
            'hide_empty'             => true,
            'orderby'                => 'name',
            'order'                  => 'ASC',
            'update_term_meta_cache' => false,
        ];
        if ($parentTermId > 0) {
            $args['parent'] = $parentTermId;
        }

        $terms = get_terms($args);
        if (is_wp_error($terms) || !is_array($terms)) {
            return self::$autoChildrenCache[$memoKey] = [];
        }

        $items = [];
        foreach ($terms as $term) {
            if ($source === 'product_cat' && in_array($term->slug, ['uncategorized', 'دسته-بندی-نشده'], true)) {
                continue;
            }
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            $items[] = [
                'title' => $term->name,
                'url'   => $link,
                'count' => (int) $term->count,
            ];
        }

        return self::$autoChildrenCache[$memoKey] = $items;
    }

    /**
     * Build dynamic tabbed groups for taxonomy_products or taxonomy_projects layouts.
     * Single-query tree build in PHP + static & 6-hour transient caching (shared across desktop/mobile walkers).
     *
     * @return array<int, array{
     *     title: string,
     *     mobile_label: string,
     *     url: string,
     *     icon: string,
     *     grid_cols: string,
     *     subtitle: string,
     *     links: array<int, array{title: string, url: string, count: int}>
     * }>
     */
    public static function getTaxonomyGroups(string $layout, string $defaultCols = ''): array {
        $resolvedDefaultCols = in_array($defaultCols, ['2', '3'], true)
            ? $defaultCols
            : (function_exists('es_opt') ? (string) es_opt('mega_default_cols', '2') : '2');
        if (!in_array($resolvedDefaultCols, ['2', '3'], true)) {
            $resolvedDefaultCols = '2';
        }

        $cacheKey = $layout . '|' . $resolvedDefaultCols;
        if (isset(self::$taxonomyGroupsCache[$cacheKey])) {
            return self::$taxonomyGroupsCache[$cacheKey];
        }

        $canTransient = function_exists('get_transient') && function_exists('set_transient');
        if ($canTransient) {
            $diskMap = get_transient(self::TAX_GROUPS_TRANSIENT);
            if (is_array($diskMap) && isset($diskMap[$cacheKey]) && is_array($diskMap[$cacheKey])) {
                return self::$taxonomyGroupsCache[$cacheKey] = $diskMap[$cacheKey];
            }
        }

        $groups = [];

        if ($layout === 'taxonomy_projects') {
            $typeLinks   = self::getAutoTaxonomyChildren('project_type');
            $cityLinks   = self::getAutoTaxonomyChildren('city');
            $projArchive = function_exists('es_get_page_url') ? es_get_page_url('projects') : home_url('/projects/');

            $groups = [
                [
                    'title'        => __('بر اساس نوع سازه', 'erfansanat'),
                    'mobile_label' => __('بر اساس نوع سازه', 'erfansanat'),
                    'url'          => $projArchive,
                    'icon'         => 'layers',
                    'grid_cols'    => $resolvedDefaultCols,
                    'subtitle'     => __('آرشیو پروژه‌ها بر اساس نوع سازه نوری', 'erfansanat'),
                    'links'        => $typeLinks,
                ],
                [
                    'title'        => __('بر اساس شهر اجرا', 'erfansanat'),
                    'mobile_label' => __('بر اساس شهر اجرا', 'erfansanat'),
                    'url'          => $projArchive,
                    'icon'         => 'map-pin',
                    'grid_cols'    => '3',
                    'subtitle'     => __('آرشیو پروژه‌ها بر اساس شهر محل اجرا', 'erfansanat'),
                    'links'        => $cityLinks,
                ],
            ];
        } elseif ($layout === 'taxonomy_products' && taxonomy_exists('product_cat')) {
            // Single flat get_terms() query + in-PHP parent-child grouping (replaces 1 + N child queries).
            $allCats = get_terms([
                'taxonomy'               => 'product_cat',
                'hide_empty'             => true,
                'orderby'                => 'menu_order',
                'order'                  => 'ASC',
                'update_term_meta_cache' => false,
            ]);
            if (is_wp_error($allCats) || !is_array($allCats)) {
                return [];
            }

            $topCats        = [];
            $childrenByPar  = [];
            foreach ($allCats as $cat) {
                if (!($cat instanceof \WP_Term)) {
                    continue;
                }
                if (in_array($cat->slug, ['uncategorized', 'دسته-بندی-نشده'], true)) {
                    continue;
                }
                $parentId = (int) $cat->parent;
                if ($parentId === 0) {
                    $topCats[] = $cat;
                } else {
                    $childrenByPar[$parentId][] = $cat;
                }
            }

            $iconCycle = ['cpu', 'sparkles', 'trees', 'waves', 'grid'];
            $iconIdx   = 0;

            foreach ($topCats as $cat) {
                $catLink = get_term_link($cat);
                if (is_wp_error($catLink)) {
                    continue;
                }
                $childTerms = $childrenByPar[(int) $cat->term_id] ?? [];
                if (!empty($childTerms)) {
                    usort($childTerms, static fn(\WP_Term $a, \WP_Term $b): int => strcmp($a->name, $b->name));
                }
                $children = [];
                foreach ($childTerms as $childTerm) {
                    $childLink = get_term_link($childTerm);
                    if (is_wp_error($childLink)) {
                        continue;
                    }
                    $children[] = [
                        'title' => $childTerm->name,
                        'url'   => $childLink,
                        'count' => (int) $childTerm->count,
                    ];
                }
                if (empty($children)) {
                    $children = [
                        [
                            'title' => $cat->name,
                            'url'   => $catLink,
                            'count' => (int) $cat->count,
                        ],
                    ];
                }

                $groups[] = [
                    'title'        => $cat->name,
                    'mobile_label' => $cat->name,
                    'url'          => $catLink,
                    'icon'         => $iconCycle[$iconIdx % count($iconCycle)],
                    'grid_cols'    => $resolvedDefaultCols,
                    'subtitle'     => $cat->name,
                    'links'        => $children,
                ];
                $iconIdx++;
            }
        }

        self::$taxonomyGroupsCache[$cacheKey] = $groups;
        if ($canTransient && !empty($groups)) {
            $diskMap = get_transient(self::TAX_GROUPS_TRANSIENT);
            if (!is_array($diskMap)) {
                $diskMap = [];
            }
            $diskMap[$cacheKey] = $groups;
            set_transient(self::TAX_GROUPS_TRANSIENT, $diskMap, 6 * HOUR_IN_SECONDS);
        }

        return $groups;
    }

    /**
     * Render pulsing badge HTML if badge text is non-empty.
     */
    public static function renderBadge(string $text, string $color = 'emerald'): string {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $colorMap = [
            'emerald' => [
                'wrap' => 'bg-emerald-50 text-emerald-700 ring-emerald-500/20',
                'ping' => 'bg-emerald-400',
                'dot'  => 'bg-emerald-500',
            ],
            'amber' => [
                'wrap' => 'es-badge-amber bg-amber-50 text-amber-700 ring-amber-500/25',
                'ping' => 'bg-amber-400',
                'dot'  => 'bg-amber-500',
            ],
            'rose' => [
                'wrap' => 'es-badge-rose bg-rose-50 text-rose-700 ring-rose-500/25',
                'ping' => 'bg-rose-400',
                'dot'  => 'bg-rose-500',
            ],
            'sky' => [
                'wrap' => 'es-badge-sky bg-sky-50 text-sky-700 ring-sky-500/25',
                'ping' => 'bg-sky-400',
                'dot'  => 'bg-sky-500',
            ],
        ];
        $palette = $colorMap[$color] ?? $colorMap['emerald'];

        return sprintf(
            '<span class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[9.5px] font-black ring-1 %s"><span class="relative flex h-1.5 w-1.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-75 %s"></span><span class="relative inline-flex h-1.5 w-1.5 rounded-full %s"></span></span><span>%s</span></span>',
            esc_attr($palette['wrap']),
            esc_attr($palette['ping']),
            esc_attr($palette['dot']),
            esc_html($text)
        );
    }
}
