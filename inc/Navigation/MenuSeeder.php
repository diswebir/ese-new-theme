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
            'menu-item-title' => 'صفحه اصلی',
            'menu-item-url'   => home_url('/'),
        ]);

        // 2. محصولات (Tabbed Mega Menu)
        $prodParentId = self::addMenuItem($menuId, [
            'menu-item-title' => 'محصولات',
            'menu-item-url'   => $shopUrl,
        ], [
            MenuRegistry::META_LAYOUT       => 'tabbed_mega',
            MenuRegistry::META_BADGE        => 'ویژه',
            MenuRegistry::META_BADGE_COLOR  => 'emerald',
            MenuRegistry::META_WIDTH        => '780',
            MenuRegistry::META_SIDEBAR_COLS => '5_7',
            MenuRegistry::META_PANEL_TITLE  => 'دسته‌بندی تولیدات (۱۵ گروه)',
            MenuRegistry::META_CTA1_TEXT    => 'فروشگاه آنلاین (ارسال سریع)',
            MenuRegistry::META_CTA1_URL     => add_query_arg('purchasable', 'true', $shopUrl),
            MenuRegistry::META_CTA2_TEXT    => 'کاتالوگ کامل (۲۰ محصول)',
            MenuRegistry::META_CTA2_URL     => $shopUrl,
        ]);

        $productGroups = [
            [
                'title'        => 'پوینت لایت و تجهیزات پیکسلی',
                'mobile_label' => 'پیکسل و برد',
                'icon'         => 'cpu',
                'url'          => self::resolveTermUrl('product_cat', 'point-light', '/product_cat/point-light/'),
                'children'     => [
                    ['title' => 'پوینت لایت پیکسل LED (۴ و ۶ سانتی)', 'slug' => 'point-light'],
                    ['title' => 'ریسه پوینت لایت پیکسلی هوشمند', 'slug' => 'rise-point-lite-pixel'],
                    ['title' => 'باکس و برد کنترلی مرکزی (NRF / WiFi)', 'slug' => 'control-box'],
                ],
            ],
            [
                'title'        => 'ریسه‌ها و تزئینات نوری شهری',
                'mobile_label' => 'ریسه‌های LED',
                'icon'         => 'sparkles',
                'url'          => self::resolveTermUrl('product_cat', 'strings-and-lighting-decorations', '/product_cat/strings-and-lighting-decorations/'),
                'children'     => [
                    ['title' => 'ریسه ال ای دی مدل سوزنی (IP68)', 'slug' => 'needle-thread'],
                    ['title' => 'ریسه بلوطی LED (هفت‌رنگ و تک‌رنگ)', 'slug' => 'ریسه-بلوطی'],
                    ['title' => 'ریسه فندقی فول‌کالر هوشمند', 'slug' => 'hazelnut-thread'],
                    ['title' => 'ریسه LED انگشتی ضدآب', 'slug' => 'led-string-finger-model'],
                    ['title' => 'ریسه لامپ ستاره‌ای دکوراتیو', 'slug' => 'star-lamp-thread'],
                    ['title' => 'ریسه پوینت لایت پیکسلی', 'slug' => 'rise-point-lite-pixel'],
                ],
            ],
            [
                'title'        => 'درخت نوری و المان‌های حجمی',
                'mobile_label' => 'درخت و المان',
                'icon'         => 'trees',
                'url'          => self::resolveTermUrl('product_cat', 'urban-lighting-elements', '/product_cat/urban-lighting-elements/'),
                'children'     => [
                    ['title' => 'درخت نوری هوشمند (دلسا و آرتام)', 'slug' => 'light-tree'],
                    ['title' => 'المان‌های نوری شهری و گوی نورانی', 'slug' => 'urban-lighting-elements'],
                    ['title' => 'المان نوری خورشیدنما (۳۲ و ۴۸ پره)', 'slug' => 'volumetric-elements'],
                    ['title' => 'لوستر نوری فضای باز (فروغ و شمسه)', 'slug' => 'light-chandelier'],
                ],
            ],
            [
                'title'        => 'والواشر، لینیرلایت و لامپ صنعتی',
                'mobile_label' => 'والواشر و نما',
                'icon'         => 'waves',
                'url'          => self::resolveTermUrl('product_cat', 'wall-washer-inear-light', '/product_cat/wall-washer-inear-light/', 'لینیرلایت و والواشر'),
                'children'     => [
                    ['title' => 'والواشر ال ای دی نما (IP67/IP68)', 'slug' => 'wall-washer-inear-light'],
                    ['title' => 'لینیرلایت (چراغ خطی دفنی و روکار)', 'slug' => 'wall-washer-inear-light'],
                    ['title' => 'لامپ ال ای دی صنعتی و دکوراتیو', 'slug' => 'led-lamp'],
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
                MenuRegistry::META_GRID_COLS    => '2',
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
            'menu-item-title' => 'پروژه‌ها',
            'menu-item-url'   => $projectsUrl,
        ], [
            MenuRegistry::META_LAYOUT       => 'tabbed_mega',
            MenuRegistry::META_WIDTH        => '740',
            MenuRegistry::META_SIDEBAR_COLS => '4_8',
            MenuRegistry::META_PANEL_TITLE  => 'تفکیک پروژه‌ها',
            MenuRegistry::META_CTA2_TEXT    => 'همه پروژه‌ها',
            MenuRegistry::META_CTA2_URL     => $projectsUrl,
        ]);

        $projTypeGroupId = self::addMenuItem($menuId, [
            'menu-item-title'     => 'بر اساس نوع سازه',
            'menu-item-url'       => $projectsUrl,
            'menu-item-parent-id' => $projParentId,
        ], [
            MenuRegistry::META_ICON         => 'layers',
            MenuRegistry::META_MOBILE_LABEL => 'بر اساس نوع سازه',
            MenuRegistry::META_SUBTITLE     => 'آرشیو پروژه‌ها بر اساس نوع سازه نوری',
            MenuRegistry::META_GRID_COLS    => '2',
        ]);

        $projTypes = [
            ['title' => 'نورپردازی میدان', 'slug' => 'field-lighting'],
            ['title' => 'تونل نوری', 'slug' => 'تونل-نوری'],
            ['title' => 'المان‌های نورانی', 'slug' => 'luminous-elements'],
            ['title' => 'نورپردازی پل', 'slug' => 'bridge-lighting'],
            ['title' => 'نورپردازی ساختمان', 'slug' => 'lighting-building'],
            ['title' => 'نورپردازی شهری', 'slug' => 'urban-lighting'],
            ['title' => 'درخت نوری', 'slug' => 'درخت-نوری'],
            ['title' => 'گوی نورانی', 'slug' => 'ball-of-light'],
        ];
        foreach ($projTypes as $pt) {
            self::addMenuItem($menuId, [
                'menu-item-title'     => $pt['title'],
                'menu-item-url'       => self::resolveTermUrl('project_type', $pt['slug'], '/project_type/' . $pt['slug'] . '/', $pt['title']),
                'menu-item-parent-id' => $projTypeGroupId,
            ]);
        }

        $projCityGroupId = self::addMenuItem($menuId, [
            'menu-item-title'     => 'بر اساس شهر اجرا',
            'menu-item-url'       => $projectsUrl,
            'menu-item-parent-id' => $projParentId,
        ], [
            MenuRegistry::META_ICON         => 'map-pin',
            MenuRegistry::META_MOBILE_LABEL => 'بر اساس شهر اجرا',
            MenuRegistry::META_SUBTITLE     => 'آرشیو پروژه‌ها بر اساس شهر محل اجرا',
            MenuRegistry::META_GRID_COLS    => '3',
        ]);

        $cities = [
            ['title' => 'اصفهان', 'slug' => 'اصفهان'],
            ['title' => 'استان البرز', 'slug' => 'alborz'],
            ['title' => 'اهواز', 'slug' => 'اهواز'],
            ['title' => 'تهران', 'slug' => 'tehran'],
            ['title' => 'مشهد', 'slug' => 'mashhad'],
            ['title' => 'قم', 'slug' => 'قم-iran'],
            ['title' => 'کرمان', 'slug' => 'کرمان'],
            ['title' => 'بیرجند', 'slug' => 'birjand'],
            ['title' => 'گلستان', 'slug' => 'گلستان'],
            ['title' => 'عراق', 'slug' => 'iraq'],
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
            'menu-item-title' => 'خدمات',
            'menu-item-url'   => $servicesUrl,
        ], [
            MenuRegistry::META_LAYOUT      => 'compact_dropdown',
            MenuRegistry::META_WIDTH       => '340',
            MenuRegistry::META_PANEL_TITLE => 'خدمات مهندسی و اجرایی',
            MenuRegistry::META_CTA1_TEXT   => 'همه خدمات ←',
            MenuRegistry::META_CTA1_URL    => $servicesUrl,
        ]);

        $services = [
            ['title' => 'نورپردازی میدان', 'url' => self::resolveTermUrl('project_type', 'field-lighting', '/services/', 'نورپردازی میدان')],
            ['title' => 'نورپردازی خیابان و بلوار', 'url' => self::resolveTermUrl('project_type', 'street-lighting', '/services/', 'نورپردازی خیابان')],
            ['title' => 'نورپردازی پل', 'url' => self::resolveTermUrl('project_type', 'bridge-lighting', '/services/', 'نورپردازی پل')],
            ['title' => 'نورپردازی المان‌های شهری', 'url' => self::resolveTermUrl('project_type', 'luminous-elements', '/services/', 'المان های نورانی')],
            ['title' => 'نورپردازی ساختمان', 'url' => self::resolveTermUrl('project_type', 'lighting-building', '/services/', 'نورپردازی ساختمان')],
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
            'menu-item-title' => 'درباره شرکت',
            'menu-item-url'   => $aboutUrl,
        ], [
            MenuRegistry::META_LAYOUT          => 'featured_cards',
            MenuRegistry::META_WIDTH           => '740',
            MenuRegistry::META_SIDEBAR_COLS    => '5_7',
            MenuRegistry::META_PANEL_TITLE     => 'بخش‌های سازمانی، مجوزها و پشتیبانی',
            MenuRegistry::META_PANEL_META      => 'ISO 9001:2015 · GS1',
            MenuRegistry::META_PROMO_BADGE     => 'تاسیس ۱۳۸۰ · شرکت دانش‌بنیان',
            MenuRegistry::META_PROMO_TITLE     => 'شرکت دانش‌بنیان عرفان صنعت اصفهان',
            MenuRegistry::META_PROMO_DESC      => 'طراح و تولیدکننده تخصصی المان‌های نوری شهری، درختان هوشمند، ریسه‌های ضدآب IP68 و سازه‌های خورشیدی در ایران.',
            MenuRegistry::META_PROMO_STAT1_VAL => '+۸۵۰',
            MenuRegistry::META_PROMO_STAT1_LBL => 'پروژه شهری',
            MenuRegistry::META_PROMO_STAT2_VAL => '۲۴ ماه',
            MenuRegistry::META_PROMO_STAT2_LBL => 'گارانتی تعویض',
            MenuRegistry::META_PROMO_CTA_TEXT  => 'معرفی کامل کارخانه و خطوط تولید',
            MenuRegistry::META_PROMO_CTA_URL   => $aboutUrl,
        ]);

        $corpCards = [
            ['title' => 'درباره کارخانه عرفان صنعت', 'url' => $aboutUrl, 'icon' => 'file-check-2', 'sub' => 'بیش از ۲۵ سال تجربه دانش‌بنیان در صنعت روشنایی'],
            ['title' => 'مجوزها و افتخارات رسمی', 'url' => $licensesUrl, 'icon' => 'award', 'sub' => 'گواهینامه ISO 9001:2015، کد ستاد و GS1'],
            ['title' => 'شرایط گارانتی ۲۴ ماهه', 'url' => $warrantyUrl, 'icon' => 'shield-check', 'sub' => 'ضمانت تعویض کارخانه و ۵ سال خدمات پس از فروش'],
            ['title' => 'سوالات متداول (FAQ)', 'url' => $faqUrl, 'icon' => 'help-circle', 'sub' => 'پاسخ به پرسش‌های فنی، خرید آنلاین و نصب'],
            ['title' => 'فرصت‌های شغلی و استخدام', 'url' => $recruitUrl, 'icon' => 'building-2', 'sub' => 'جذب نیروی متخصص در واحدهای فنی و فروش'],
            ['title' => 'تماس با کارخانه و دفتر مرکزی', 'url' => $contactUrl, 'icon' => 'phone-call', 'sub' => 'مشاوره رایگان مهندسی و استعلام قیمت روز'],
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
            'menu-item-title' => 'وبلاگ',
            'menu-item-url'   => $blogUrl,
        ]);

        // 7. تماس با ما
        self::addMenuItem($menuId, [
            'menu-item-title' => 'تماس با ما',
            'menu-item-url'   => $contactUrl,
        ]);
    }

    /**
     * Populate Top Bar quick links menu.
     */
    protected static function populateTopbarMenu(int $menuId): void {
        $items = [
            ['title' => 'مجوزها و افتخارات', 'url' => function_exists('es_get_page_url') ? es_get_page_url('licenses') : home_url('/licenses-and-honors/')],
            ['title' => 'گارانتی ۲۴ ماهه', 'url' => function_exists('es_get_page_url') ? es_get_page_url('warranty') : home_url('/refund_returns/')],
            ['title' => 'استخدام', 'url' => function_exists('es_get_page_url') ? es_get_page_url('recruitment') : home_url('/recruitment/')],
            ['title' => 'پنل کاربری و سفارشات', 'url' => function_exists('es_get_page_url') ? es_get_page_url('myaccount') : home_url('/my-account/')],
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
