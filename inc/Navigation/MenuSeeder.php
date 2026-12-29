<?php
/**
 * Idempotent Default Mega Menu & Top Bar Seeder + Locations Status Inspector.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class MenuSeeder {

    public const MAIN_MENU_NAME   = 'مگامنوی اصلی عرفان صنعت';
    public const MAIN_MENU_SLUG   = 'es-main-mega-menu';
    public const TOPBAR_MENU_NAME = 'منوی سریع نوار بالایی';
    public const TOPBAR_MENU_SLUG = 'es-topbar-quick-menu';

    /**
     * Resolve taxonomy term link safely with slug fallback.
     */
    protected static function resolveTermUrl(string $taxonomy, string $slug, string $fallbackPath, string $fallbackName = ''): string {
        if (function_exists('es_get_term_url')) {
            $resolved = es_get_term_url($taxonomy, $slug, $fallbackName);
            if ($resolved !== '') {
                return $resolved;
            }
        }
        if (function_exists('get_term_by') && function_exists('get_term_link')) {
            $term = get_term_by('slug', $slug, $taxonomy);
            if ($term && !is_wp_error($term)) {
                $link = get_term_link($term);
                if (!is_wp_error($link) && is_string($link)) {
                    return $link;
                }
            }
        }
        return home_url($fallbackPath);
    }

    /**
     * Create a single nav menu item with optional ErfanSanat mega-menu post meta.
     */
    protected static function addMenuItem(int $menuId, array $itemData, array $meta = []): int {
        $itemId = wp_update_nav_menu_item($menuId, 0, array_merge([
            'menu-item-status' => 'publish',
            'menu-item-type'   => 'custom',
        ], $itemData));

        if (!is_wp_error($itemId) && $itemId > 0 && !empty($meta)) {
            foreach ($meta as $mKey => $mVal) {
                if ($mVal !== '' && $mVal !== null) {
                    update_post_meta((int) $itemId, $mKey, $mVal);
                }
            }
        }

        return is_wp_error($itemId) ? 0 : (int) $itemId;
    }

    /**
     * Find an existing menu by exact name or slug, or create a fresh one.
     *
     * @return array{menu_id: int, existed: bool, item_count: int}
     */
    protected static function getOrCreateMenu(string $name, string $slug): array {
        $existing = wp_get_nav_menu_object($slug);
        if (!$existing) {
            $existing = wp_get_nav_menu_object($name);
        }

        if ($existing && !is_wp_error($existing)) {
            $items = wp_get_nav_menu_items($existing->term_id);
            return [
                'menu_id'    => (int) $existing->term_id,
                'existed'    => true,
                'item_count' => is_array($items) ? count($items) : 0,
            ];
        }

        $createdId = wp_create_nav_menu($name);
        if (is_wp_error($createdId)) {
            return ['menu_id' => 0, 'existed' => false, 'item_count' => 0];
        }

        return ['menu_id' => (int) $createdId, 'existed' => false, 'item_count' => 0];
    }

    /**
     * Delete all items inside a specific menu (only used when $overwriteExisting === true).
     */
    protected static function clearMenuItems(int $menuId): void {
        $items = wp_get_nav_menu_items($menuId, ['post_status' => 'any']);
        if (is_array($items)) {
            foreach ($items as $item) {
                wp_delete_post((int) $item->ID, true);
            }
        }
    }

    /**
     * Seed the default 4-mega-menu main navigation + Top Bar quick menu.
     * Preserves all unrelated existing WP menus.
     *
     * @param bool $overwriteExisting If true, rebuilds items inside the seeded menus.
     * @param bool $activateWpMenu    If true, switches header_nav_source option to 'wp_menu'.
     * @return array<string, mixed>
     */
    public static function seedDefaultMenus(bool $overwriteExisting = false, bool $activateWpMenu = true): array {
        $mainInfo   = self::getOrCreateMenu(self::MAIN_MENU_NAME, self::MAIN_MENU_SLUG);
        $topbarInfo = self::getOrCreateMenu(self::TOPBAR_MENU_NAME, self::TOPBAR_MENU_SLUG);

        $mainId   = $mainInfo['menu_id'];
        $topbarId = $topbarInfo['menu_id'];
        $seededMain   = false;
        $seededTopbar = false;

        if ($mainId > 0 && ($overwriteExisting || $mainInfo['item_count'] === 0)) {
            if ($overwriteExisting && $mainInfo['item_count'] > 0) {
                self::clearMenuItems($mainId);
            }
            self::populateMainMegaMenu($mainId);
            $seededMain = true;
        }

        if ($topbarId > 0 && ($overwriteExisting || $topbarInfo['item_count'] === 0)) {
            if ($overwriteExisting && $topbarInfo['item_count'] > 0) {
                self::clearMenuItems($topbarId);
            }
            self::populateTopbarMenu($topbarId);
            $seededTopbar = true;
        }

        // Assign theme locations safely without removing other existing location assignments
        $locations = get_theme_mod('nav_menu_locations', []);
        if (!is_array($locations)) {
            $locations = [];
        }
        if ($mainId > 0) {
            $locations['main-mega-menu'] = $mainId;
        }
        if ($topbarId > 0) {
            $locations['topbar-menu'] = $topbarId;
        }
        set_theme_mod('nav_menu_locations', $locations);

        if ($activateWpMenu) {
            $opts = get_option('ese_theme_options', []);
            if (!is_array($opts)) {
                $opts = [];
            }
            $opts['header_nav_source'] = 'wp_menu';
            update_option('ese_theme_options', $opts);
            if (function_exists('es_clear_options_cache')) {
                es_clear_options_cache();
            }
        }

        return [
            'main_menu_id'    => $mainId,
            'topbar_menu_id'  => $topbarId,
            'seeded_main'     => $seededMain,
            'seeded_topbar'   => $seededTopbar,
            'main_edit_url'   => $mainId > 0 ? admin_url('nav-menus.php?action=edit&menu=' . $mainId) : admin_url('nav-menus.php'),
            'topbar_edit_url' => $topbarId > 0 ? admin_url('nav-menus.php?action=edit&menu=' . $topbarId) : admin_url('nav-menus.php'),
        ];
    }

    /**
     * Populate the Main Mega Menu with exact 4 mega-menu sections and standard links.
     */
    protected static function populateMainMegaMenu(int $menuId): void {
        $shopUrl     = function_exists('es_get_page_url') ? es_get_page_url('shop') : home_url('/shop/');
        $projectsUrl = function_exists('es_get_page_url') ? es_get_page_url('projects') : home_url('/projects/');
        $servicesUrl = function_exists('es_get_page_url') ? es_get_page_url('services') : home_url('/services/');
        $aboutUrl    = function_exists('es_get_page_url') ? es_get_page_url('about') : home_url('/about/');
        $licensesUrl = function_exists('es_get_page_url') ? es_get_page_url('licenses') : home_url('/licenses-and-honors/');
        $warrantyUrl = function_exists('es_get_page_url') ? es_get_page_url('warranty') : home_url('/refund_returns/');
        $faqUrl      = function_exists('es_get_page_url') ? es_get_page_url('faq') : home_url('/faq/');
        $recruitUrl  = function_exists('es_get_page_url') ? es_get_page_url('recruitment') : home_url('/recruitment/');
        $blogUrl     = function_exists('es_get_page_url') ? es_get_page_url('blog') : home_url('/blog/');
        $contactUrl  = function_exists('es_get_page_url') ? es_get_page_url('contact') : home_url('/contact/');

        // 1. صفحه اصلی
        self::addMenuItem($menuId, [
            'menu-item-title' => __('صفحه اصلی', 'erfansanat'),
            'menu-item-url'   => home_url('/'),
        ]);

        // 2. محصولات (Tabbed Mega Menu)
        $prodParentId = self::addMenuItem($menuId, [
            'menu-item-title' => __('محصولات', 'erfansanat'),
            'menu-item-url'   => $shopUrl,
        ], [
            MenuRegistry::META_LAYOUT       => 'tabbed_mega',
            MenuRegistry::META_BADGE        => __('ویژه', 'erfansanat'),
            MenuRegistry::META_BADGE_COLOR  => 'emerald',
            MenuRegistry::META_WIDTH        => '780',
            MenuRegistry::META_SIDEBAR_COLS => '5_7',
            MenuRegistry::META_PANEL_TITLE  => __('دسته‌بندی تولیدات (۱۵ گروه)', 'erfansanat'),
            MenuRegistry::META_CTA1_TEXT    => __('فروشگاه آنلاین (ارسال سریع)', 'erfansanat'),
            MenuRegistry::META_CTA1_URL     => add_query_arg('purchasable', 'true', $shopUrl),
            MenuRegistry::META_CTA2_TEXT    => __('کاتالوگ کامل (۲۰ محصول)', 'erfansanat'),
            MenuRegistry::META_CTA2_URL     => $shopUrl,
        ]);

        $productGroups = [
            [
                'title'        => __('پوینت لایت و تجهیزات پیکسلی', 'erfansanat'),
                'mobile_label' => __('پیکسل و برد', 'erfansanat'),
                'icon'         => 'cpu',
                'url'          => self::resolveTermUrl('product_cat', 'point-light', '/product_cat/point-light/'),
                'children'     => [
                    ['title' => __('پوینت لایت پیکسل LED (۴ و ۶ سانتی)', 'erfansanat'), 'slug' => 'point-light'],
                    ['title' => __('ریسه پوینت لایت پیکسلی هوشمند', 'erfansanat'), 'slug' => 'rise-point-lite-pixel'],
                    ['title' => __('باکس و برد کنترلی مرکزی (NRF / WiFi)', 'erfansanat'), 'slug' => 'control-box'],
                ],
            ],
            [
                'title'        => __('ریسه‌ها و تزئینات نوری شهری', 'erfansanat'),
                'mobile_label' => __('ریسه‌های LED', 'erfansanat'),
                'icon'         => 'sparkles',
                'url'          => self::resolveTermUrl('product_cat', 'strings-and-lighting-decorations', '/product_cat/strings-and-lighting-decorations/'),
                'children'     => [
                    ['title' => __('ریسه ال ای دی مدل سوزنی (IP68)', 'erfansanat'), 'slug' => 'needle-thread'],
                    ['title' => __('ریسه بلوطی LED (هفت‌رنگ و تک‌رنگ)', 'erfansanat'), 'slug' => 'ریسه-بلوطی'],
                    ['title' => __('ریسه فندقی فول‌کالر هوشمند', 'erfansanat'), 'slug' => 'hazelnut-thread'],
                    ['title' => __('ریسه LED انگشتی ضدآب', 'erfansanat'), 'slug' => 'led-string-finger-model'],
                    ['title' => __('ریسه لامپ ستاره‌ای دکوراتیو', 'erfansanat'), 'slug' => 'star-lamp-thread'],
                    ['title' => __('ریسه پوینت لایت پیکسلی', 'erfansanat'), 'slug' => 'rise-point-lite-pixel'],
                ],
            ],
            [
                'title'        => __('درخت نوری و المان‌های حجمی', 'erfansanat'),
                'mobile_label' => __('درخت و المان', 'erfansanat'),
                'icon'         => 'trees',
                'url'          => self::resolveTermUrl('product_cat', 'urban-lighting-elements', '/product_cat/urban-lighting-elements/'),
                'children'     => [
                    ['title' => __('درخت نوری هوشمند (دلسا و آرتام)', 'erfansanat'), 'slug' => 'light-tree'],
                    ['title' => __('المان‌های نوری شهری و گوی نورانی', 'erfansanat'), 'slug' => 'urban-lighting-elements'],
                    ['title' => __('المان نوری خورشیدنما (۳۲ و ۴۸ پره)', 'erfansanat'), 'slug' => 'volumetric-elements'],
                    ['title' => __('لوستر نوری فضای باز (فروغ و شمسه)', 'erfansanat'), 'slug' => 'light-chandelier'],
                ],
            ],
            [
                'title'        => __('والواشر، لینیرلایت و لامپ صنعتی', 'erfansanat'),
                'mobile_label' => __('والواشر و نما', 'erfansanat'),
                'icon'         => 'waves',
                'url'          => self::resolveTermUrl('product_cat', 'wall-washer-inear-light', '/product_cat/wall-washer-inear-light/', __('لینیرلایت و والواشر', 'erfansanat')),
                'children'     => [
                    ['title' => __('والواشر ال ای دی نما (IP67/IP68)', 'erfansanat'), 'slug' => 'wall-washer-inear-light'],
                    ['title' => __('لینیرلایت (چراغ خطی دفنی و روکار)', 'erfansanat'), 'slug' => 'wall-washer-inear-light'],
                    ['title' => __('لامپ ال ای دی صنعتی و دکوراتیو', 'erfansanat'), 'slug' => 'led-lamp'],
                ],
            ],
        ];

        foreach ($productGroups as $group) {
            $groupId = self::addMenuItem($menuId, [
                'menu-item-title'     => $group['title'],
                'menu-item-url'       => $group['url'],
                'menu-item-parent-id' => $prodParentId,
            ], [
                MenuRegistry::META_ICON         => $group['icon'],
                MenuRegistry::META_MOBILE_LABEL => $group['mobile_label'],
            ]);

            foreach ($group['children'] as $child) {
                self::addMenuItem($menuId, [
                    'menu-item-title'     => $child['title'],
                    'menu-item-url'       => self::resolveTermUrl('product_cat', $child['slug'], '/product_cat/' . $child['slug'] . '/', $child['title']),
                    'menu-item-parent-id' => $groupId,
                ]);
            }
        }

        // 3. پروژه‌ها (Tabbed Mega Menu 4:8)
        $projParentId = self::addMenuItem($menuId, [
            'menu-item-title' => __('پروژه‌ها', 'erfansanat'),
            'menu-item-url'   => $projectsUrl,
        ], [
            MenuRegistry::META_LAYOUT       => 'tabbed_mega',
            MenuRegistry::META_WIDTH        => '740',
            MenuRegistry::META_SIDEBAR_COLS => '4_8',
            MenuRegistry::META_PANEL_TITLE  => __('تفکیک پروژه‌ها', 'erfansanat'),
            MenuRegistry::META_CTA2_TEXT    => __('همه پروژه‌ها', 'erfansanat'),
            MenuRegistry::META_CTA2_URL     => $projectsUrl,
        ]);

        $projTypeGroupId = self::addMenuItem($menuId, [
            'menu-item-title'     => __('بر اساس نوع سازه', 'erfansanat'),
            'menu-item-url'       => $projectsUrl,
            'menu-item-parent-id' => $projParentId,
        ], [
            MenuRegistry::META_ICON         => 'layers',
            MenuRegistry::META_MOBILE_LABEL => __('بر اساس نوع سازه', 'erfansanat'),
            MenuRegistry::META_SUBTITLE     => __('آرشیو پروژه‌ها بر اساس نوع سازه نوری', 'erfansanat'),
        ]);

        $projTypes = [
            ['title' => __('نورپردازی میدان', 'erfansanat'), 'slug' => 'field-lighting'],
            ['title' => __('تونل نوری', 'erfansanat'), 'slug' => 'تونل-نوری'],
            ['title' => __('المان‌های نورانی', 'erfansanat'), 'slug' => 'luminous-elements'],
            ['title' => __('نورپردازی پل', 'erfansanat'), 'slug' => 'bridge-lighting'],
            ['title' => __('نورپردازی ساختمان', 'erfansanat'), 'slug' => 'lighting-building'],
            ['title' => __('نورپردازی شهری', 'erfansanat'), 'slug' => 'urban-lighting'],
            ['title' => __('درخت نوری', 'erfansanat'), 'slug' => 'درخت-نوری'],
            ['title' => __('گوی نورانی', 'erfansanat'), 'slug' => 'ball-of-light'],
        ];
        foreach ($projTypes as $pt) {
            self::addMenuItem($menuId, [
                'menu-item-title'     => $pt['title'],
                'menu-item-url'       => self::resolveTermUrl('project_type', $pt['slug'], '/project_type/' . $pt['slug'] . '/', $pt['title']),
                'menu-item-parent-id' => $projTypeGroupId,
            ]);
        }

        $projCityGroupId = self::addMenuItem($menuId, [
            'menu-item-title'     => __('بر اساس شهر اجرا', 'erfansanat'),
            'menu-item-url'       => $projectsUrl,
            'menu-item-parent-id' => $projParentId,
        ], [
            MenuRegistry::META_ICON         => 'map-pin',
            MenuRegistry::META_MOBILE_LABEL => __('بر اساس شهر اجرا', 'erfansanat'),
            MenuRegistry::META_SUBTITLE     => __('آرشیو پروژه‌ها بر اساس شهر محل اجرا', 'erfansanat'),
            MenuRegistry::META_GRID_COLS    => '3',
        ]);

        $cities = [
            ['title' => __('اصفهان', 'erfansanat'), 'slug' => 'اصفهان'],
            ['title' => __('استان البرز', 'erfansanat'), 'slug' => 'alborz'],
            ['title' => __('اهواز', 'erfansanat'), 'slug' => 'اهواز'],
            ['title' => __('تهران', 'erfansanat'), 'slug' => 'tehran'],
            ['title' => __('مشهد', 'erfansanat'), 'slug' => 'mashhad'],
            ['title' => __('قم', 'erfansanat'), 'slug' => 'قم-iran'],
            ['title' => __('کرمان', 'erfansanat'), 'slug' => 'کرمان'],
            ['title' => __('بیرجند', 'erfansanat'), 'slug' => 'birjand'],
            ['title' => __('گلستان', 'erfansanat'), 'slug' => 'گلستان'],
            ['title' => __('عراق', 'erfansanat'), 'slug' => 'iraq'],
        ];
        foreach ($cities as $c) {
            self::addMenuItem($menuId, [
                'menu-item-title'     => $c['title'],
                'menu-item-url'       => self::resolveTermUrl('city', $c['slug'], '/city/' . $c['slug'] . '/', $c['title']),
                'menu-item-parent-id' => $projCityGroupId,
            ]);
        }

        // 4. خدمات (Compact Dropdown)
        $srvParentId = self::addMenuItem($menuId, [
            'menu-item-title' => __('خدمات', 'erfansanat'),
            'menu-item-url'   => $servicesUrl,
        ], [
            MenuRegistry::META_LAYOUT      => 'compact_dropdown',
            MenuRegistry::META_WIDTH       => '340',
            MenuRegistry::META_PANEL_TITLE => __('خدمات مهندسی و اجرایی', 'erfansanat'),
            MenuRegistry::META_CTA1_TEXT   => __('همه خدمات ←', 'erfansanat'),
            MenuRegistry::META_CTA1_URL    => $servicesUrl,
        ]);

        $services = [
            ['title' => __('نورپردازی میدان', 'erfansanat'), 'url' => self::resolveTermUrl('project_type', 'field-lighting', '/services/', __('نورپردازی میدان', 'erfansanat'))],
            ['title' => __('نورپردازی خیابان و بلوار', 'erfansanat'), 'url' => self::resolveTermUrl('project_type', 'street-lighting', '/services/', __('نورپردازی خیابان', 'erfansanat'))],
            ['title' => __('نورپردازی پل', 'erfansanat'), 'url' => self::resolveTermUrl('project_type', 'bridge-lighting', '/services/', __('نورپردازی پل', 'erfansanat'))],
            ['title' => __('نورپردازی المان‌های شهری', 'erfansanat'), 'url' => self::resolveTermUrl('project_type', 'luminous-elements', '/services/', __('المان های نورانی', 'erfansanat'))],
            ['title' => __('نورپردازی ساختمان', 'erfansanat'), 'url' => self::resolveTermUrl('project_type', 'lighting-building', '/services/', __('نورپردازی ساختمان', 'erfansanat'))],
        ];
        foreach ($services as $srv) {
            self::addMenuItem($menuId, [
                'menu-item-title'     => $srv['title'],
                'menu-item-url'       => $srv['url'],
                'menu-item-parent-id' => $srvParentId,
            ]);
        }

        // 5. درباره شرکت (Featured Cards Mega Menu)
        $corpParentId = self::addMenuItem($menuId, [
            'menu-item-title' => __('درباره شرکت', 'erfansanat'),
            'menu-item-url'   => $aboutUrl,
        ], [
            MenuRegistry::META_LAYOUT          => 'featured_cards',
            MenuRegistry::META_WIDTH           => '740',
            MenuRegistry::META_SIDEBAR_COLS    => '5_7',
            MenuRegistry::META_PANEL_TITLE     => __('بخش‌های سازمانی، مجوزها و پشتیبانی', 'erfansanat'),
            MenuRegistry::META_PANEL_META      => 'ISO 9001:2015 · GS1',
            MenuRegistry::META_PROMO_BADGE     => __('تاسیس ۱۳۸۰ · شرکت دانش‌بنیان', 'erfansanat'),
            MenuRegistry::META_PROMO_TITLE     => __('شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'),
            MenuRegistry::META_PROMO_DESC      => __('طراح و تولیدکننده تخصصی المان‌های نوری شهری، درختان هوشمند، ریسه‌های ضدآب IP68 و سازه‌های خورشیدی در ایران.', 'erfansanat'),
            MenuRegistry::META_PROMO_STAT1_VAL => '+۸۵۰',
            MenuRegistry::META_PROMO_STAT1_LBL => __('پروژه شهری', 'erfansanat'),
            MenuRegistry::META_PROMO_STAT2_VAL => __('۲۴ ماه', 'erfansanat'),
            MenuRegistry::META_PROMO_STAT2_LBL => __('گارانتی تعویض', 'erfansanat'),
            MenuRegistry::META_PROMO_CTA_TEXT  => __('معرفی کامل کارخانه و خطوط تولید', 'erfansanat'),
            MenuRegistry::META_PROMO_CTA_URL   => $aboutUrl,
        ]);

        $corpCards = [
            ['title' => __('درباره کارخانه عرفان صنعت', 'erfansanat'), 'url' => $aboutUrl, 'icon' => 'file-check-2', 'sub' => __('بیش از ۲۵ سال تجربه دانش‌بنیان در صنعت روشنایی', 'erfansanat')],
            ['title' => __('مجوزها و افتخارات رسمی', 'erfansanat'), 'url' => $licensesUrl, 'icon' => 'award', 'sub' => __('گواهینامه ISO 9001:2015، کد ستاد و GS1', 'erfansanat')],
            ['title' => __('شرایط گارانتی ۲۴ ماهه', 'erfansanat'), 'url' => $warrantyUrl, 'icon' => 'shield-check', 'sub' => __('ضمانت تعویض کارخانه و ۵ سال خدمات پس از فروش', 'erfansanat')],
            ['title' => __('سوالات متداول (FAQ)', 'erfansanat'), 'url' => $faqUrl, 'icon' => 'help-circle', 'sub' => __('پاسخ به پرسش‌های فنی، خرید آنلاین و نصب', 'erfansanat')],
            ['title' => __('فرصت‌های شغلی و استخدام', 'erfansanat'), 'url' => $recruitUrl, 'icon' => 'building-2', 'sub' => __('جذب نیروی متخصص در واحدهای فنی و فروش', 'erfansanat')],
            ['title' => __('تماس با کارخانه و دفتر مرکزی', 'erfansanat'), 'url' => $contactUrl, 'icon' => 'phone-call', 'sub' => __('مشاوره رایگان مهندسی و استعلام قیمت روز', 'erfansanat')],
        ];
        foreach ($corpCards as $card) {
            self::addMenuItem($menuId, [
                'menu-item-title'     => $card['title'],
                'menu-item-url'       => $card['url'],
                'menu-item-parent-id' => $corpParentId,
            ], [
                MenuRegistry::META_ICON     => $card['icon'],
                MenuRegistry::META_SUBTITLE => $card['sub'],
            ]);
        }

        // 6. وبلاگ
        self::addMenuItem($menuId, [
            'menu-item-title' => __('وبلاگ', 'erfansanat'),
            'menu-item-url'   => $blogUrl,
        ]);

        // 7. تماس با ما
        self::addMenuItem($menuId, [
            'menu-item-title' => __('تماس با ما', 'erfansanat'),
            'menu-item-url'   => $contactUrl,
        ]);
    }

    /**
     * Populate Top Bar quick links menu.
     */
    protected static function populateTopbarMenu(int $menuId): void {
        $items = [
            ['title' => __('مجوزها و افتخارات', 'erfansanat'), 'url' => function_exists('es_get_page_url') ? es_get_page_url('licenses') : home_url('/licenses-and-honors/')],
            ['title' => __('گارانتی ۲۴ ماهه', 'erfansanat'), 'url' => function_exists('es_get_page_url') ? es_get_page_url('warranty') : home_url('/refund_returns/')],
            ['title' => __('استخدام', 'erfansanat'), 'url' => function_exists('es_get_page_url') ? es_get_page_url('recruitment') : home_url('/recruitment/')],
            ['title' => __('پنل کاربری و سفارشات', 'erfansanat'), 'url' => function_exists('es_get_page_url') ? es_get_page_url('myaccount') : home_url('/my-account/')],
        ];
        foreach ($items as $it) {
            self::addMenuItem($menuId, [
                'menu-item-title' => $it['title'],
                'menu-item-url'   => $it['url'],
            ]);
        }
    }

    /**
     * Get live status of registered theme nav menu locations for Theme Options UI.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getLocationsStatus(): array {
        $registered = function_exists('get_registered_nav_menus') ? get_registered_nav_menus() : [];
        $assigned   = function_exists('get_nav_menu_locations') ? get_nav_menu_locations() : [];

        $targetKeys = ['main-mega-menu', 'mobile-menu', 'topbar-menu', 'footer-products-menu'];
        $status     = [];

        foreach ($targetKeys as $locKey) {
            if (!isset($registered[$locKey])) {
                continue;
            }
            $menuId    = isset($assigned[$locKey]) ? (int) $assigned[$locKey] : 0;
            $menuObj   = $menuId > 0 ? wp_get_nav_menu_object($menuId) : false;
            $itemCount = 0;
            if ($menuObj && !is_wp_error($menuObj)) {
                $items = wp_get_nav_menu_items($menuObj->term_id);
                $itemCount = is_array($items) ? count($items) : 0;
            } else {
                $menuId = 0;
            }

            $status[$locKey] = [
                'key'        => $locKey,
                'label'      => (string) $registered[$locKey],
                'assigned'   => $menuId > 0,
                'menu_id'    => $menuId,
                'menu_name'  => ($menuObj && !is_wp_error($menuObj)) ? $menuObj->name : '',
                'item_count' => $itemCount,
                'edit_url'   => $menuId > 0 ? admin_url('nav-menus.php?action=edit&menu=' . $menuId) : admin_url('nav-menus.php?action=locations'),
            ];
        }

        return $status;
    }
}
