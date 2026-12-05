<?php
/**
 * Visual Site Canvas Mapping Engine.
 * Maps all 15 tabs and 78+ panels of OptionsSchema into 14 interactive site pages,
 * global header/footer zones, Design Tokens sheet, and Tools modal with zero duplication.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

final class VisualCanvasMap {

    /**
     * Locate a panel index within a schema tab by panel ID or by a contained field key.
     */
    public static function findPanelIndex(array $schema, string $tabKey, string $panelId = '', string $hasField = ''): ?int {
        $panels = $schema[$tabKey]['panels'] ?? [];
        foreach ($panels as $idx => $panel) {
            if ($panelId !== '' && (($panel['id'] ?? '') === $panelId)) {
                return (int) $idx;
            }
            if ($hasField !== '' && isset($panel['fields'][$hasField])) {
                return (int) $idx;
            }
        }
        return null;
    }

    /**
     * Collect all panel references for an entire tab.
     *
     * @return array<int, array{tab: string, index: int}>
     */
    protected static function allTabPanels(array $schema, string $tabKey): array {
        $refs   = [];
        $panels = $schema[$tabKey]['panels'] ?? [];
        foreach ($panels as $idx => $_panel) {
            $refs[] = ['tab' => $tabKey, 'index' => (int) $idx];
        }
        return $refs;
    }

    /**
     * Build a single panel reference if found.
     *
     * @return array<int, array{tab: string, index: int}>
     */
    protected static function singlePanelRef(array $schema, string $tabKey, string $panelId = '', string $hasField = ''): array {
        $idx = self::findPanelIndex($schema, $tabKey, $panelId, $hasField);
        return $idx !== null ? [['tab' => $tabKey, 'index' => $idx]] : [];
    }

    /**
     * Permalink of the newest published product, used as the single-product preview.
     */
    protected static function firstPublishedProductUrl(): string {
        if (!function_exists('get_posts') || !function_exists('get_permalink')) {
            return '';
        }

        $products = get_posts([
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'numberposts'            => 1,
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);

        if (!is_array($products) || $products === []) {
            return '';
        }

        $permalink = get_permalink($products[0]);

        return is_string($permalink) ? $permalink : '';
    }

    /**
     * Resolve live frontend preview URL for a given visual page key.
     */
    public static function resolvePagePreviewUrl(string $pageKey): string {
        $home = function_exists('home_url') ? home_url('/') : '/';
        $opt  = static fn(string $k, string $def): string => function_exists('es_opt') ? (string) es_opt($k, $def) : $def;

        $raw = match ($pageKey) {
            'home'           => $home,
            'about'          => $opt('page_url_about', '/about-us/'),
            'licenses'       => $opt('page_url_licenses', '/licenses-and-honors/'),
            'faq'            => $opt('page_url_faq', '/faq/'),
            'contact'        => $opt('page_url_contact', '/contact/'),
            'services'       => $opt('page_url_services', '/services/'),
            'warranty'       => $opt('page_url_warranty', '/warranty/'),
            'recruitment'    => $opt('page_url_recruitment', '/recruitment/'),
            'arya'           => $opt('page_url_arya', '/arya/'),
            'p404'           => rtrim($home, '/') . '/404-preview-check/',
            'shop'           => $opt('page_url_shop', '/shop/'),
            // ADM-37: preview a real product, not the shop archive.
            'single-product' => self::firstPublishedProductUrl() ?: $opt('page_url_shop', '/shop/'),
            'projects'       => $opt('page_url_projects', '/projects/'),
            'blog-account'   => $opt('page_url_blog', '/blog/'),
            default          => $home,
        };

        if (function_exists('es_resolve_url')) {
            return es_resolve_url($raw, $home);
        }
        return $raw;
    }

    /**
     * Return the 14 visual pages map, each with layers, wireframe bindings, and inspector panel refs.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getPagesMap(array $schema): array {
        $homeContentMeta = [
            'hero'              => ['layout' => 'hero',           'title' => 'hero_title_l1',     'kicker' => 'hero_kicker',            'desc' => 'hero_title_l2',   'img' => 'hero_video_poster', 'btn' => 'hero_teaser_btn_text', 'fallback_img' => 'images/hero.jpg',          'fallback_title' => 'پیشرو در تولید المان‌های روشنایی شهری'],
            'projects-filter'   => ['layout' => 'filter-grid',    'title' => 'projects_filter_title', 'kicker' => 'projects_filter_kicker', 'desc' => 'projects_filter_desc', 'img' => '',            'btn' => '',                     'fallback_img' => 'images/light-tunnel.jpg',  'fallback_title' => 'پروژه‌های اجراشده در سراسر کشور'],
            'projects-grid'     => ['layout' => 'media-grid',     'title' => 'urban_title',       'kicker' => 'urban_kicker',           'desc' => 'urban_desc',      'img' => '',                  'btn' => '',                     'fallback_img' => 'images/sun-light.jpg',     'fallback_title' => 'المان‌های نوری شهری و خورشیدنما'],
            'about-intro'       => ['layout' => 'split-story',    'title' => 'story_title',       'kicker' => 'story_kicker',           'desc' => 'story_desc_p1',   'img' => 'story_image',       'btn' => '',                     'fallback_img' => 'images/factory.jpg',       'fallback_title' => '۲۵ سال تجربه مهندسی و تولید'],
            'features'          => ['layout' => 'cards-3',        'title' => 'features_title',    'kicker' => 'features_kicker',        'desc' => 'features_desc',   'img' => '',                  'btn' => '',                     'fallback_img' => '',                         'fallback_title' => 'مزایای رقابتی و بومی‌سازی سازه‌ها'],
            'timeline'          => ['layout' => 'timeline',       'title' => 'timeline_title',    'kicker' => 'timeline_kicker',        'desc' => 'timeline_desc',   'img' => '',                  'btn' => '',                     'fallback_img' => '',                         'fallback_title' => 'تایم‌لاین دستاوردها (۱۳۸۰ تا ۱۴۰۵)'],
            'products-featured' => ['layout' => 'products-row',   'title' => 'featured_title',    'kicker' => 'featured_kicker',        'desc' => 'featured_desc',   'img' => '',                  'btn' => 'featured_btn_text',    'fallback_img' => 'images/light-tree.jpg',    'fallback_title' => 'ویترین محصولات پرچمدار'],
            'products-catalog'  => ['layout' => 'catalog-banner', 'title' => 'catalog_title',     'kicker' => 'catalog_kicker',         'desc' => 'catalog_desc',    'img' => '',                  'btn' => 'catalog_btn_text',     'fallback_img' => 'images/chandelier.jpg',    'fallback_title' => 'کاتالوگ جامع محصولات'],
            'services'          => ['layout' => 'services-grid',  'title' => 'services_title',    'kicker' => 'services_kicker',        'desc' => 'services_desc',   'img' => '',                  'btn' => '',                     'fallback_img' => 'images/light-element.jpg', 'fallback_title' => 'خدمات تخصصی نورپردازی معابر'],
            'standards'         => ['layout' => 'badges-row',     'title' => 'standards_title',   'kicker' => 'standards_kicker',       'desc' => 'standards_desc',  'img' => '',                  'btn' => '',                     'fallback_img' => '',                         'fallback_title' => 'استانداردهای کیفیت و آب‌بندی IP68'],
            'warranty-support'  => ['layout' => 'support-banner', 'title' => 'warranty_title',    'kicker' => 'warranty_kicker',        'desc' => 'warranty_desc',   'img' => '',                  'btn' => '',                     'fallback_img' => '',                         'fallback_title' => 'گارانتی تعویض ۲۴ ماهه و پشتیبانی'],
            'clients'           => ['layout' => 'logos-row',      'title' => 'clients_title',     'kicker' => 'clients_kicker',         'desc' => 'clients_desc',    'img' => '',                  'btn' => '',                     'fallback_img' => '',                         'fallback_title' => 'مشتریان، شهرداری‌ها و کارفرمایان'],
            'blog-preview'      => ['layout' => 'blog-row',       'title' => 'blog_title',        'kicker' => 'blog_kicker',            'desc' => 'blog_desc',       'img' => '',                  'btn' => 'blog_btn_text',        'fallback_img' => 'images/string-lights.jpg', 'fallback_title' => 'جدیدترین مقالات و راهنماهای فنی'],
            'contact-cta'       => ['layout' => 'cta-banner',     'title' => 'consult_title',     'kicker' => 'consult_kicker',         'desc' => 'consult_desc',    'img' => '',                  'btn' => 'consult_btn_text',     'fallback_img' => 'images/light-sphere.jpg',  'fallback_title' => 'درخواست مشاوره مهندسی و استعلام سریع'],
            'branches-info'     => ['layout' => 'branches-split', 'title' => 'branches_title',    'kicker' => 'branches_kicker',        'desc' => 'branches_desc',   'img' => '',                  'btn' => '',                     'fallback_img' => '',                         'fallback_title' => 'نشانی کارخانه، دفتر مرکزی و شعب'],
        ];

        $homeBlocks = [];
        $homeOrderField = $schema['sections_order']['panels'][0]['fields']['home_sections_order'] ?? [];
        $homeToggles    = $homeOrderField['toggles'] ?? [];
        foreach (($schema['home_content']['panels'] ?? []) as $pIdx => $panel) {
            $slug = (string) ($panel['id'] ?? 'sec_' . $pIdx);
            $meta = $homeContentMeta[$slug] ?? [];
            $homeBlocks[] = [
                'id'             => $slug,
                'insp_id'        => 'page:home:' . $slug,
                'label'          => (string) ($panel['title'] ?? $slug),
                'layout'         => $meta['layout'] ?? 'cards-3',
                'toggle_key'     => (string) ($panel['depends_on_toggle'] ?? ($homeToggles[$slug] ?? '')),
                'title_key'      => $meta['title'] ?? '',
                'kicker_key'     => $meta['kicker'] ?? '',
                'desc_key'       => $meta['desc'] ?? '',
                'image_key'      => $meta['img'] ?? '',
                'btn_key'        => $meta['btn'] ?? '',
                'fallback_img'   => $meta['fallback_img'] ?? '',
                'fallback_title' => $meta['fallback_title'] ?? ($panel['title'] ?? $slug),
                'panels'         => [['tab' => 'home_content', 'index' => (int) $pIdx]],
            ];
        }

        // About Page (5 blocks)
        $aboutMeta = [
            'hero'       => ['layout' => 'hero',        'title' => 'about_hero_title',       'kicker' => 'about_hero_badge',      'desc' => 'about_hero_desc',  'img' => 'about_hero_image',     'btn' => '',                     'fallback_img' => 'images/factory.jpg'],
            'overview'   => ['layout' => 'split-story', 'title' => 'about_overview_title',   'kicker' => 'about_overview_kicker', 'desc' => 'about_overview_p1','img' => 'about_overview_image', 'btn' => '',                     'fallback_img' => 'images/factory.jpg'],
            'iso'        => ['layout' => 'badges-row',  'title' => 'about_iso_title',        'kicker' => 'about_iso_kicker',      'desc' => 'about_iso_desc',   'img' => '',                     'btn' => '',                     'fallback_img' => ''],
            'principles' => ['layout' => 'cards-3',     'title' => 'about_principles_title', 'kicker' => '',                      'desc' => 'about_banner_desc','img' => '',                     'btn' => 'about_banner_btn_text','fallback_img' => ''],
            'cta'        => ['layout' => 'cta-banner',  'title' => 'about_cta_title',        'kicker' => 'about_cta_kicker',      'desc' => 'about_cta_desc',   'img' => '',                     'btn' => 'about_cta_primary_text','fallback_img' => ''],
        ];
        $aboutBlocks  = [];
        $aboutToggles = $schema['about_page']['panels'][0]['fields']['about_sections_order']['toggles'] ?? [];
        foreach (($schema['about_page']['panels'] ?? []) as $pIdx => $panel) {
            if (($panel['id'] ?? '') === 'about_order') {
                continue;
            }
            $slug = (string) ($panel['id'] ?? 'about_' . $pIdx);
            $m    = $aboutMeta[$slug] ?? [];
            $aboutBlocks[] = [
                'id'             => $slug,
                'insp_id'        => 'page:about:' . $slug,
                'label'          => (string) ($panel['title'] ?? $slug),
                'layout'         => $m['layout'] ?? 'cards-3',
                'toggle_key'     => (string) ($panel['depends_on_toggle'] ?? ($aboutToggles[$slug] ?? '')),
                'title_key'      => $m['title'] ?? '',
                'kicker_key'     => $m['kicker'] ?? '',
                'desc_key'       => $m['desc'] ?? '',
                'image_key'      => $m['img'] ?? '',
                'btn_key'        => $m['btn'] ?? '',
                'fallback_img'   => $m['fallback_img'] ?? '',
                'fallback_title' => (string) ($panel['title'] ?? $slug),
                'panels'         => [['tab' => 'about_page', 'index' => (int) $pIdx]],
            ];
        }

        // Licenses Page (5 blocks)
        $licMeta = [
            'hero'       => ['layout' => 'hero',       'title' => 'licenses_hero_title',   'kicker' => 'licenses_hero_badge',   'desc' => 'licenses_hero_desc'],
            'highlights' => ['layout' => 'badges-row', 'title' => '',                      'kicker' => '',                      'desc' => ''],
            'grid'       => ['layout' => 'media-grid', 'title' => '',                      'kicker' => '',                      'desc' => ''],
            'tenders'    => ['layout' => 'split-story','title' => 'licenses_tender_title', 'kicker' => 'licenses_tender_badge', 'desc' => 'licenses_tender_desc', 'btn' => 'licenses_tender_btn_text'],
            'cta'        => ['layout' => 'cta-banner', 'title' => 'licenses_cta_title',    'kicker' => 'licenses_cta_kicker',   'desc' => 'licenses_cta_desc',    'btn' => 'licenses_cta_primary_text'],
        ];
        $licBlocks  = [];
        $licToggles = $schema['licenses_page']['panels'][0]['fields']['licenses_sections_order']['toggles'] ?? [];
        foreach (($schema['licenses_page']['panels'] ?? []) as $pIdx => $panel) {
            if (($panel['id'] ?? '') === 'licenses_order') {
                continue;
            }
            $slug = (string) ($panel['id'] ?? 'lic_' . $pIdx);
            $m    = $licMeta[$slug] ?? [];
            $licBlocks[] = [
                'id'             => $slug,
                'insp_id'        => 'page:licenses:' . $slug,
                'label'          => (string) ($panel['title'] ?? $slug),
                'layout'         => $m['layout'] ?? 'cards-3',
                'toggle_key'     => (string) ($panel['depends_on_toggle'] ?? ($licToggles[$slug] ?? '')),
                'title_key'      => $m['title'] ?? '',
                'kicker_key'     => $m['kicker'] ?? '',
                'desc_key'       => $m['desc'] ?? '',
                'image_key'      => '',
                'btn_key'        => $m['btn'] ?? '',
                'fallback_img'   => '',
                'fallback_title' => (string) ($panel['title'] ?? $slug),
                'panels'         => [['tab' => 'licenses_page', 'index' => (int) $pIdx]],
            ];
        }

        // FAQ Page (4 blocks)
        $faqMeta = [
            'hero'       => ['layout' => 'hero',       'title' => 'faq_page_title',     'kicker' => 'faq_page_kicker',     'desc' => 'faq_page_desc'],
            'highlights' => ['layout' => 'badges-row', 'title' => '',                   'kicker' => '',                    'desc' => ''],
            'accordions' => ['layout' => 'cards-3',    'title' => '',                   'kicker' => '',                    'desc' => ''],
            'cta'        => ['layout' => 'cta-banner', 'title' => 'faq_page_cta_title', 'kicker' => 'faq_page_cta_kicker', 'desc' => 'faq_page_cta_desc'],
        ];
        $faqBlocks  = [];
        $faqToggles = $schema['faq_page']['panels'][0]['fields']['faq_page_sections_order']['toggles'] ?? [];
        foreach (($schema['faq_page']['panels'] ?? []) as $pIdx => $panel) {
            if (($panel['id'] ?? '') === 'faq_order') {
                continue;
            }
            $slug = (string) ($panel['id'] ?? 'faq_' . $pIdx);
            $m    = $faqMeta[$slug] ?? [];
            $faqBlocks[] = [
                'id'             => $slug,
                'insp_id'        => 'page:faq:' . $slug,
                'label'          => (string) ($panel['title'] ?? $slug),
                'layout'         => $m['layout'] ?? 'cards-3',
                'toggle_key'     => (string) ($panel['depends_on_toggle'] ?? ($faqToggles[$slug] ?? '')),
                'title_key'      => $m['title'] ?? '',
                'kicker_key'     => $m['kicker'] ?? '',
                'desc_key'       => $m['desc'] ?? '',
                'image_key'      => '',
                'btn_key'        => '',
                'fallback_img'   => '',
                'fallback_title' => (string) ($panel['title'] ?? $slug),
                'panels'         => [['tab' => 'faq_page', 'index' => (int) $pIdx]],
            ];
        }

        // Helper for single-panel inner pages whose blocks share one inspector panel
        $buildSharedPageBlocks = static function (array $schema, string $tabKey, string $orderFieldKey, string $inspId, array $blockBindings = []): array {
            $idx = self::findPanelIndex($schema, $tabKey, '', $orderFieldKey);
            if ($idx === null) {
                return [];
            }
            $orderDef = $schema[$tabKey]['panels'][$idx]['fields'][$orderFieldKey] ?? [];
            $choices  = $orderDef['choices'] ?? [];
            $toggles  = $orderDef['toggles'] ?? [];
            $blocks   = [];
            $first    = true;
            foreach ($choices as $slug => $label) {
                $b = $blockBindings[$slug] ?? [];
                $blocks[] = [
                    'id'             => (string) $slug,
                    'insp_id'        => $inspId,
                    'label'          => (string) $label,
                    'layout'         => $b['layout'] ?? 'cards-3',
                    'toggle_key'     => (string) ($toggles[$slug] ?? ''),
                    'title_key'      => $b['title'] ?? '',
                    'kicker_key'     => $b['kicker'] ?? '',
                    'desc_key'       => $b['desc'] ?? '',
                    'image_key'      => $b['img'] ?? '',
                    'btn_key'        => $b['btn'] ?? '',
                    'fallback_img'   => $b['fallback_img'] ?? '',
                    'fallback_title' => (string) $label,
                    'panels'         => $first ? [['tab' => $tabKey, 'index' => $idx]] : [],
                ];
                $first = false;
            }
            return $blocks;
        };

        // WooCommerce Shop Blocks (all 6 panels of woocommerce)
        $shopPanelMeta = [
            ['id' => 'labels',   'has' => 'shop_archive_title',       'layout' => 'cards-3',      'title' => 'shop_archive_title', 'desc' => 'shop_archive_desc'],
            ['id' => 'cards',    'has' => 'product_card_style',       'layout' => 'products-row', 'title' => '',                   'desc' => ''],
            ['id' => 'cat-hero', 'has' => 'shop_hero_enabled',        'layout' => 'hero',         'title' => '',                   'desc' => '', 'toggle' => 'shop_hero_enabled', 'img' => 'shop_hero_image'],
            ['id' => 'pricing',  'has' => 'shop_short_variable_price','layout' => 'support-banner','title' => '',                  'desc' => ''],
            ['id' => 'query',    'has' => 'shop_per_page',            'layout' => 'filter-grid',  'title' => '',                   'desc' => ''],
            ['id' => 'layout',   'has' => 'shop_grid_cols',           'layout' => 'media-grid',   'title' => '',                   'desc' => ''],
        ];
        $shopBlocks = [];
        foreach ($shopPanelMeta as $sm) {
            $idx = self::findPanelIndex($schema, 'woocommerce', '', $sm['has']);
            if ($idx !== null) {
                $panel = $schema['woocommerce']['panels'][$idx];
                $shopBlocks[] = [
                    'id'             => $sm['id'],
                    'insp_id'        => 'page:shop:' . $sm['id'],
                    'label'          => (string) ($panel['title'] ?? $sm['id']),
                    'layout'         => $sm['layout'],
                    'toggle_key'     => $sm['toggle'] ?? '',
                    'title_key'      => $sm['title'],
                    'kicker_key'     => '',
                    'desc_key'       => $sm['desc'],
                    'image_key'      => $sm['img'] ?? '',
                    'btn_key'        => '',
                    'fallback_img'   => 'images/light-tree.jpg',
                    'fallback_title' => (string) ($panel['title'] ?? $sm['id']),
                    'panels'         => [['tab' => 'woocommerce', 'index' => $idx]],
                ];
            }
        }

        // Single Product anatomy blocks sharing singles[spd_btn] panel
        $spdIdx = self::findPanelIndex($schema, 'singles', '', 'spd_btn');
        $spdBlocks = [
            ['id' => 'summary',  'label' => 'گالری، خلاصه و داک بنتو',       'layout' => 'split-story', 'toggle' => 'spd_bento_dock_enabled',      'btn' => 'spd_btn', 'panels' => $spdIdx !== null ? [['tab' => 'singles', 'index' => $spdIdx]] : []],
            ['id' => 'tabs',     'label' => 'تب‌های مشخصات فنی و مستندات',  'layout' => 'cards-3',     'toggle' => 'spd_specs_tab_enabled',       'btn' => '',        'panels' => []],
            ['id' => 'projects', 'label' => 'پروژه‌های مرتبط با محصول',      'layout' => 'media-grid',  'toggle' => 'spd_related_projects_enabled','btn' => '',        'panels' => []],
            ['id' => 'faq',      'label' => 'سوالات متداول محصول',           'layout' => 'badges-row',  'toggle' => 'spd_faq_enabled',             'btn' => '',        'panels' => []],
            ['id' => 'related',  'label' => 'محصولات مشابه و جایگزین',       'layout' => 'products-row','toggle' => 'spd_related_products_enabled','btn' => '',        'panels' => []],
        ];
        $spdFormatted = [];
        foreach ($spdBlocks as $sb) {
            $spdFormatted[] = [
                'id'             => $sb['id'],
                'insp_id'        => 'page:single-product:main',
                'label'          => $sb['label'],
                'layout'         => $sb['layout'],
                'toggle_key'     => $sb['toggle'],
                'title_key'      => '',
                'kicker_key'     => '',
                'desc_key'       => '',
                'image_key'      => '',
                'btn_key'        => $sb['btn'],
                'fallback_img'   => 'images/chandelier.jpg',
                'fallback_title' => $sb['label'],
                'panels'         => $sb['panels'],
            ];
        }

        // Projects (Archive + Single Project)
        $arcPrjIdx = self::findPanelIndex($schema, 'singles', '', 'arc_prj_hero_enabled');
        $sprIdx    = self::findPanelIndex($schema, 'singles', '', 'spr_btn');
        $projectsBlocks = [];
        if ($arcPrjIdx !== null) {
            $projectsBlocks[] = [
                'id' => 'archive', 'insp_id' => 'page:projects:archive', 'label' => 'آرشیو پروژه‌ها و فیلترها',
                'layout' => 'filter-grid', 'toggle_key' => 'arc_prj_hero_enabled', 'title_key' => 'arc_prj_title',
                'kicker_key' => 'arc_prj_eyebrow', 'desc_key' => 'arc_prj_desc', 'image_key' => 'arc_prj_image', 'btn_key' => '',
                'fallback_img' => 'images/light-tunnel.jpg', 'fallback_title' => 'آرشیو پروژه‌های روشنایی شهری',
                'panels' => [['tab' => 'singles', 'index' => $arcPrjIdx]],
            ];
        }
        if ($sprIdx !== null) {
            $projectsBlocks[] = [
                'id' => 'single', 'insp_id' => 'page:projects:single', 'label' => 'صفحه تک‌پروژه و گالری',
                'layout' => 'split-story', 'toggle_key' => 'spr_gallery_enabled', 'title_key' => '',
                'kicker_key' => '', 'desc_key' => '', 'image_key' => '', 'btn_key' => 'spr_btn',
                'fallback_img' => 'images/sun-light.jpg', 'fallback_title' => 'جزئیات مهندسی تک‌پروژه',
                'panels' => [['tab' => 'singles', 'index' => $sprIdx]],
            ];
        }

        // Blog & My Account
        $blogArcIdx = self::findPanelIndex($schema, 'singles', '', 'blog_archive_hero_enabled');
        $sPostIdx   = self::findPanelIndex($schema, 'singles', '', 'single_toc_enabled');
        $sCtaIdx    = self::findPanelIndex($schema, 'pages', '', 'single_cta_enabled');
        $accIdx     = self::findPanelIndex($schema, 'singles', '', 'myaccount_title');
        $blogBlocks = [];
        if ($blogArcIdx !== null) {
            $blogBlocks[] = [
                'id' => 'blog-archive', 'insp_id' => 'page:blog:archive', 'label' => 'آرشیو وبلاگ و مقالات',
                'layout' => 'blog-row', 'toggle_key' => 'blog_archive_hero_enabled', 'title_key' => 'blog_archive_title',
                'kicker_key' => 'blog_archive_kicker', 'desc_key' => 'blog_archive_desc', 'image_key' => '', 'btn_key' => '',
                'fallback_img' => 'images/string-lights.jpg', 'fallback_title' => 'آرشیو مقالات تخصصی',
                'panels' => [['tab' => 'singles', 'index' => $blogArcIdx]],
            ];
        }
        if ($sPostIdx !== null) {
            $blogBlocks[] = [
                'id' => 'single-post', 'insp_id' => 'page:blog:single', 'label' => 'بخش‌های مقاله تکی (فهرست و اشتراک)',
                'layout' => 'cards-3', 'toggle_key' => 'single_toc_enabled', 'title_key' => 'single_related_title',
                'kicker_key' => '', 'desc_key' => '', 'image_key' => '', 'btn_key' => '',
                'fallback_img' => '', 'fallback_title' => 'ساختار مقاله تکی',
                'panels' => [['tab' => 'singles', 'index' => $sPostIdx]],
            ];
        }
        if ($sCtaIdx !== null) {
            $blogBlocks[] = [
                'id' => 'single-cta', 'insp_id' => 'page:blog:cta', 'label' => 'باکس مشاوره سایدبار مقالات',
                'layout' => 'cta-banner', 'toggle_key' => 'single_cta_enabled', 'title_key' => 'single_cta_title',
                'kicker_key' => 'single_cta_badge', 'desc_key' => 'single_cta_desc', 'image_key' => '', 'btn_key' => 'single_cta_btn_text',
                'fallback_img' => '', 'fallback_title' => 'مشاوره فنی و استعلام مقاله',
                'panels' => [['tab' => 'pages', 'index' => $sCtaIdx]],
            ];
        }
        if ($accIdx !== null) {
            $blogBlocks[] = [
                'id' => 'myaccount', 'insp_id' => 'page:blog:myaccount', 'label' => 'پیشخوان حساب کاربری مشتریان',
                'layout' => 'support-banner', 'toggle_key' => '', 'title_key' => 'myaccount_title',
                'kicker_key' => '', 'desc_key' => 'myaccount_desc', 'image_key' => '', 'btn_key' => '',
                'fallback_img' => '', 'fallback_title' => 'حساب کاربری ووکامرس',
                'panels' => [['tab' => 'singles', 'index' => $accIdx]],
            ];
        }

        // 404 Page
        $p404Idx = self::findPanelIndex($schema, 'pages', '', 'p404_badge_enabled');
        $p404Blocks = [];
        if ($p404Idx !== null) {
            $p404Blocks[] = [
                'id' => 'p404-main', 'insp_id' => 'page:p404:main', 'label' => 'بخش‌های برگه خطای ۴۰۴',
                'layout' => 'hero', 'toggle_key' => 'p404_badge_enabled', 'title_key' => 'p404_title',
                'kicker_key' => 'p404_badge_text', 'desc_key' => 'p404_desc', 'image_key' => '', 'btn_key' => '',
                'fallback_img' => '', 'fallback_title' => 'صفحه مورد نظر یافت نشد (۴۰۴)',
                'panels' => [['tab' => 'pages', 'index' => $p404Idx]],
            ];
        }

        return [
            'home' => [
                'key'         => 'home',
                'label'       => 'صفحه اصلی (۱۵ سکشن)',
                'group'       => 'صفحات اصلی و سازمانی',
                'preview_url' => self::resolvePagePreviewUrl('home'),
                'order_field' => 'home_sections_order',
                'order_insp'  => 'page:home:order',
                'order_panels'=> self::singlePanelRef($schema, 'sections_order', '', 'home_sections_order'),
                'blocks'      => $homeBlocks,
            ],
            'about' => [
                'key'         => 'about',
                'label'       => 'برگه درباره ما (۵ سکشن)',
                'group'       => 'صفحات اصلی و سازمانی',
                'preview_url' => self::resolvePagePreviewUrl('about'),
                'order_field' => 'about_sections_order',
                'order_insp'  => 'page:about:order',
                'order_panels'=> self::singlePanelRef($schema, 'about_page', 'about_order'),
                'blocks'      => $aboutBlocks,
            ],
            'licenses' => [
                'key'         => 'licenses',
                'label'       => 'مجوزها و افتخارات (۵ سکشن)',
                'group'       => 'صفحات اصلی و سازمانی',
                'preview_url' => self::resolvePagePreviewUrl('licenses'),
                'order_field' => 'licenses_sections_order',
                'order_insp'  => 'page:licenses:order',
                'order_panels'=> self::singlePanelRef($schema, 'licenses_page', 'licenses_order'),
                'blocks'      => $licBlocks,
            ],
            'faq' => [
                'key'         => 'faq',
                'label'       => 'سوالات متداول (۴ سکشن)',
                'group'       => 'صفحات اصلی و سازمانی',
                'preview_url' => self::resolvePagePreviewUrl('faq'),
                'order_field' => 'faq_page_sections_order',
                'order_insp'  => 'page:faq:order',
                'order_panels'=> self::singlePanelRef($schema, 'faq_page', 'faq_order'),
                'blocks'      => $faqBlocks,
            ],
            'contact' => [
                'key'         => 'contact',
                'label'       => 'برگه تماس با ما (۶ بخش)',
                'group'       => 'برگه‌های داخلی و لندینگ',
                'preview_url' => self::resolvePagePreviewUrl('contact'),
                'order_field' => 'contact_sections_order',
                'order_insp'  => 'page:contact:main',
                'order_panels'=> [],
                'blocks'      => $buildSharedPageBlocks($schema, 'pages', 'contact_sections_order', 'page:contact:main', [
                    'hero'       => ['layout' => 'hero',        'title' => 'contact_hero_title',       'kicker' => 'contact_hero_badge', 'desc' => 'contact_hero_desc', 'img' => 'contact_hero_image', 'fallback_img' => 'images/factory.jpg'],
                    'channels'   => ['layout' => 'cards-3',     'title' => 'contact_channels_title',   'desc' => 'contact_channels_desc'],
                    'sales-team' => ['layout' => 'media-grid',  'title' => 'contact_sales_team_title', 'desc' => 'contact_sales_team_desc'],
                    'map'        => ['layout' => 'branches-split'],
                ]),
            ],
            'services' => [
                'key'         => 'services',
                'label'       => 'برگه خدمات نورپردازی (۳ بخش)',
                'group'       => 'برگه‌های داخلی و لندینگ',
                'preview_url' => self::resolvePagePreviewUrl('services'),
                'order_field' => 'services_page_sections_order',
                'order_insp'  => 'page:services:main',
                'order_panels'=> [],
                'blocks'      => $buildSharedPageBlocks($schema, 'pages', 'services_page_sections_order', 'page:services:main', [
                    'hero' => ['layout' => 'hero', 'title' => 'services_page_title', 'kicker' => 'services_page_kicker', 'desc' => 'services_page_desc'],
                    'grid' => ['layout' => 'services-grid'],
                    'cta'  => ['layout' => 'cta-banner', 'title' => 'services_page_cta_title', 'desc' => 'services_page_cta_desc'],
                ]),
            ],
            'warranty' => [
                'key'         => 'warranty',
                'label'       => 'برگه گارانتی و خدمات (۴ بخش)',
                'group'       => 'برگه‌های داخلی و لندینگ',
                'preview_url' => self::resolvePagePreviewUrl('warranty'),
                'order_field' => 'warranty_page_sections_order',
                'order_insp'  => 'page:warranty:main',
                'order_panels'=> [],
                'blocks'      => $buildSharedPageBlocks($schema, 'pages', 'warranty_page_sections_order', 'page:warranty:main', [
                    'hero'  => ['layout' => 'hero', 'title' => 'warranty_hero_title', 'desc' => 'warranty_hero_desc'],
                    'terms' => ['layout' => 'badges-row'],
                    'cards' => ['layout' => 'cards-3'],
                    'cta'   => ['layout' => 'cta-banner', 'title' => 'warranty_page_cta_title', 'desc' => 'warranty_page_cta_desc'],
                ]),
            ],
            'recruitment' => [
                'key'         => 'recruitment',
                'label'       => 'فرصت‌های شغلی و استخدام (۳ بخش)',
                'group'       => 'برگه‌های داخلی و لندینگ',
                'preview_url' => self::resolvePagePreviewUrl('recruitment'),
                'order_field' => 'recruit_sections_order',
                'order_insp'  => 'page:recruitment:main',
                'order_panels'=> [],
                'blocks'      => $buildSharedPageBlocks($schema, 'pages', 'recruit_sections_order', 'page:recruitment:main', [
                    'hero' => ['layout' => 'hero', 'title' => 'recruit_title', 'desc' => 'recruit_desc'],
                    'jobs' => ['layout' => 'cards-3'],
                    'form' => ['layout' => 'cta-banner'],
                ]),
            ],
            'arya' => [
                'key'         => 'arya',
                'label'       => 'لندینگ درب‌بازکن آریا (۲ بخش)',
                'group'       => 'برگه‌های داخلی و لندینگ',
                'preview_url' => self::resolvePagePreviewUrl('arya'),
                'order_field' => 'arya_sections_order',
                'order_insp'  => 'page:arya:main',
                'order_panels'=> [],
                'blocks'      => $buildSharedPageBlocks($schema, 'pages', 'arya_sections_order', 'page:arya:main', [
                    'hero'     => ['layout' => 'hero', 'title' => 'arya_title', 'kicker' => 'arya_kicker', 'desc' => 'arya_desc', 'img' => 'arya_image', 'btn' => 'arya_btn_primary'],
                    'features' => ['layout' => 'cards-3'],
                ]),
            ],
            'p404' => [
                'key'         => 'p404',
                'label'       => 'برگه خطای ۴۰۴',
                'group'       => 'برگه‌های داخلی و لندینگ',
                'preview_url' => self::resolvePagePreviewUrl('p404'),
                'order_field' => '',
                'order_insp'  => '',
                'order_panels'=> [],
                'blocks'      => $p404Blocks,
            ],
            'shop' => [
                'key'         => 'shop',
                'label'       => 'فروشگاه و آرشیو محصولات',
                'group'       => 'فروشگاه، پروژه‌ها و وبلاگ',
                'preview_url' => self::resolvePagePreviewUrl('shop'),
                'order_field' => '',
                'order_insp'  => '',
                'order_panels'=> [],
                'blocks'      => $shopBlocks,
            ],
            'single-product' => [
                'key'         => 'single-product',
                'label'       => 'صفحه تک‌محصول ووکامرس',
                'group'       => 'فروشگاه، پروژه‌ها و وبلاگ',
                'preview_url' => self::resolvePagePreviewUrl('single-product'),
                'order_field' => '',
                'order_insp'  => '',
                'order_panels'=> [],
                'blocks'      => $spdFormatted,
            ],
            'projects' => [
                'key'         => 'projects',
                'label'       => 'پروژه‌های نورپردازی (آرشیو و تکی)',
                'group'       => 'فروشگاه، پروژه‌ها و وبلاگ',
                'preview_url' => self::resolvePagePreviewUrl('projects'),
                'order_field' => '',
                'order_insp'  => '',
                'order_panels'=> [],
                'blocks'      => $projectsBlocks,
            ],
            'blog-account' => [
                'key'         => 'blog-account',
                'label'       => 'وبلاگ، مقالات تکی و حساب کاربری',
                'group'       => 'فروشگاه، پروژه‌ها و وبلاگ',
                'preview_url' => self::resolvePagePreviewUrl('blog-account'),
                'order_field' => '',
                'order_insp'  => '',
                'order_panels'=> [],
                'blocks'      => $blogBlocks,
            ],
        ];
    }

    /**
     * Return global zones (Header, Footer, Design Tokens Sheet, Tools Modal) with all remaining panels.
     *
     * @return array<string, array<int, array{tab: string, index: int}>>
     */
    public static function getGlobalZonesMap(array $schema): array {
        $zones = [
            'header'            => self::allTabPanels($schema, 'header'),
            'footer'            => self::allTabPanels($schema, 'footer'),
            'tokens_brand'      => self::allTabPanels($schema, 'general'),
            'tokens_typography' => self::allTabPanels($schema, 'typography'),
            'modal_urls'        => self::singlePanelRef($schema, 'pages', 'page_urls'),
            'modal_menus'       => self::allTabPanels($schema, 'menus_mega'),
            'modal_seo'         => self::allTabPanels($schema, 'seo_scripts'),
            'modal_system'      => self::allTabPanels($schema, 'more_settings'),
        ];

        return $zones;
    }

    /**
     * Mathematically validate that 100% of OptionsSchema panels are mapped exactly once.
     *
     * @return array{missing: array<int, string>, duplicates: array<int, string>, total_schema_panels: int, claimed_panels: int}
     */
    public static function validateSchemaCoverage(array $schema): array {
        $allSchemaPanels = [];
        foreach ($schema as $tabKey => $tab) {
            foreach (($tab['panels'] ?? []) as $pIdx => $_panel) {
                $allSchemaPanels[$tabKey . ':' . $pIdx] = true;
            }
        }

        $claimed    = [];
        $duplicates = [];
        $record     = static function (array $refs) use (&$claimed, &$duplicates): void {
            foreach ($refs as $ref) {
                $uid = $ref['tab'] . ':' . $ref['index'];
                if (isset($claimed[$uid])) {
                    $duplicates[] = $uid;
                } else {
                    $claimed[$uid] = true;
                }
            }
        };

        foreach (self::getPagesMap($schema) as $page) {
            $record($page['order_panels'] ?? []);
            foreach (($page['blocks'] ?? []) as $block) {
                $record($block['panels'] ?? []);
            }
        }

        foreach (self::getGlobalZonesMap($schema) as $refs) {
            $record($refs);
        }

        $missing = array_values(array_diff(array_keys($allSchemaPanels), array_keys($claimed)));

        return [
            'missing'             => $missing,
            'duplicates'          => array_values(array_unique($duplicates)),
            'total_schema_panels' => count($allSchemaPanels),
            'claimed_panels'      => count($claimed),
        ];
    }
}
