<?php
/**
 * Theme settings panel (RTL, grouped, searchable).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Admin;

use ErfanSanatPro\CPT\ProjectsCPT;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Panel
{
    public const MODIFIED_KEY = 'esp_theme_options_modified';

    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_post_esp_save_panel', [$this, 'handleSave']);
        add_action('admin_post_esp_export_panel', [$this, 'handleExport']);
        add_action('admin_post_esp_import_panel', [$this, 'handleImport']);
        add_action('admin_bar_menu', [$this, 'adminBar'], 80);
        add_filter('admin_body_class', [$this, 'bodyClass']);
    }

    public function registerMenu(): void
    {
        add_menu_page(
            __('تنظیمات عرفان صنعت', 'erfansanat-pro'),
            __('عرفان صنعت', 'erfansanat-pro'),
            'edit_theme_options',
            'esp-panel',
            [$this, 'render'],
            'dashicons-lightbulb',
            3
        );

        foreach (PanelSchema::tabs() as $tab) {
            add_submenu_page(
                'esp-panel',
                $tab['title'],
                $tab['menu'],
                'edit_theme_options',
                $tab['slug'],
                [$this, 'render']
            );
        }
    }

    public function bodyClass(string $classes): string
    {
        if ($this->currentTab() !== '') {
            $classes .= ' esp-panel-screen';
        }

        return $classes;
    }

    public function adminBar(\WP_Admin_Bar $bar): void
    {
        if (!current_user_can('edit_theme_options')) {
            return;
        }

        $bar->add_node([
            'id'    => 'esp-panel',
            'title' => __('عرفان صنعت', 'erfansanat-pro'),
            'href'  => admin_url('admin.php?page=esp-panel'),
        ]);

        foreach (PanelSchema::tabs() as $tab) {
            $bar->add_node([
                'id'     => 'esp-panel-' . $tab['slug'],
                'parent' => 'esp-panel',
                'title'  => $tab['menu'],
                'href'   => admin_url('admin.php?page=' . $tab['slug']),
            ]);
        }
    }

    public function render(): void
    {
        if (!current_user_can('edit_theme_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat-pro'));
        }

        $tabKey  = $this->currentTab() ?: 'dashboard';
        $tabs    = PanelSchema::tabs();
        $tab     = $tabs[$tabKey] ?? $tabs['dashboard'];
        $saved   = isset($_GET['updated']) && $_GET['updated'] === '1';
        $reset   = isset($_GET['reset']) && $_GET['reset'] === '1';
        $isDash  = $tabKey === 'dashboard';
        $modified = (int) get_option(self::MODIFIED_KEY, 0);

        echo '<div class="wrap esp-wrap">';
        echo '<div class="esp-panel" dir="rtl">';

        echo '<header class="esp-panel__top">';
        echo '<div class="esp-panel__brand">';
        echo '<span class="esp-panel__mark" aria-hidden="true"></span>';
        echo '<div>';
        echo '<div class="esp-panel__name">' . esc_html__('عرفان صنعت پرو', 'erfansanat-pro') . '</div>';
        echo '<div class="esp-panel__meta" data-esp-saved-meta>';
        if ($modified > 0) {
            echo esc_html(sprintf(
                /* translators: %s human time diff */
                __('آخرین ذخیره %s پیش', 'erfansanat-pro'),
                human_time_diff($modified)
            ));
        } else {
            echo esc_html__('هنوز ذخیره‌ای انجام نشده', 'erfansanat-pro');
        }
        echo '</div></div></div>';

        echo '<div class="esp-panel__search-wrap">';
        echo '<span class="dashicons dashicons-search" aria-hidden="true"></span>';
        echo '<input type="search" class="esp-panel__search" placeholder="' . esc_attr__('جستجو در تنظیمات؛ مثلاً لوگو، واتساپ، اسلایدر…', 'erfansanat-pro') . '" autocomplete="off" />';
        echo '<div class="esp-panel__search-results" hidden></div>';
        echo '</div>';

        $secId = $isDash ? '' : $this->currentSectionId($tabKey);

        echo '<div class="esp-panel__actions">';
        echo '<a class="esp-btn esp-btn--ghost" href="' . esc_url(home_url('/')) . '" target="_blank" rel="noopener">' . esc_html__('مشاهده سایت', 'erfansanat-pro') . '</a>';
        if (!$isDash && $secId !== 'backup') {
            echo '<button type="button" class="esp-btn esp-btn--ghost" data-esp-reset-open>' . esc_html__('بازنشانی بخش', 'erfansanat-pro') . '</button>';
            echo '<button type="submit" form="esp-panel-form" class="esp-btn esp-btn--gold" data-esp-save>' . esc_html__('ذخیره تغییرات', 'erfansanat-pro') . '</button>';
        }
        echo '</div></header>';

        echo '<div class="esp-panel__layout">';
        echo '<nav class="esp-panel__nav" aria-label="' . esc_attr__('بخش‌های قالب', 'erfansanat-pro') . '">';

        $clusters = PanelSchema::clusters();
        foreach ($clusters as $clusterKey => $clusterLabel) {
            $items = array_filter($tabs, static fn(array $item): bool => ($item['cluster'] ?? '') === $clusterKey);
            if ($items === []) {
                continue;
            }
            echo '<p class="esp-panel__nav-label">' . esc_html($clusterLabel) . '</p>';
            foreach ($items as $key => $item) {
                if ($key === 'dashboard') {
                    $url    = admin_url('admin.php?page=' . $item['slug']);
                    $active = $key === $tabKey;
                    printf(
                        '<a class="esp-panel__nav-item%s" href="%s"%s data-esp-nav="%s"><span class="dashicons %s" aria-hidden="true"></span><span class="esp-panel__nav-text"><strong>%s</strong></span></a>',
                        $active ? ' is-active' : '',
                        esc_url($url),
                        $active ? ' aria-current="page"' : '',
                        esc_attr($key),
                        esc_attr((string) $item['icon']),
                        esc_html((string) $item['menu'])
                    );
                    continue;
                }

                $sections = PanelSchema::sections($key);
                $open     = $key === $tabKey;
                echo '<details class="esp-nav-acc"' . ($open ? ' open' : '') . '>';
                echo '<summary class="esp-nav-acc__sum' . ($open ? ' is-current' : '') . '">';
                echo '<span class="dashicons ' . esc_attr((string) $item['icon']) . '" aria-hidden="true"></span>';
                echo '<span class="esp-panel__nav-text"><strong>' . esc_html((string) $item['menu']) . '</strong></span>';
                echo '<span class="dashicons dashicons-arrow-down-alt2 esp-nav-acc__chev" aria-hidden="true"></span>';
                echo '</summary>';
                echo '<div class="esp-nav-acc__subs">';
                foreach ($sections as $section) {
                    $sid  = (string) ($section['id'] ?? '');
                    $url  = admin_url('admin.php?page=' . $item['slug'] . ($sid !== '' ? '&sec=' . rawurlencode($sid) : ''));
                    $on   = $open && $sid === $secId;
                    printf(
                        '<a class="esp-nav-sub%s" href="%s"%s data-esp-nav="%s" data-esp-sec="%s">%s</a>',
                        $on ? ' is-active' : '',
                        esc_url($url),
                        $on ? ' aria-current="page"' : '',
                        esc_attr($key),
                        esc_attr($sid),
                        esc_html((string) $section['title'])
                    );
                }
                echo '</div></details>';
            }
        }
        echo '</nav>';

        echo '<div class="esp-panel__content">';

        echo '<div class="esp-toast" data-esp-toast hidden></div>';

        echo '<header class="esp-panel__pagehead">';
        $section  = $isDash ? null : PanelSchema::section($tabKey, $secId);
        $secTitle = is_array($section) ? (string) ($section['title'] ?? '') : '';
        $lede     = is_array($section) ? (string) ($section['description'] ?? '') : (string) ($tab['subtitle'] ?? '');
        echo '<p class="esp-kicker">' . esc_html((string) ($tab['menu'] ?? __('تنظیمات قالب', 'erfansanat-pro'))) . '</p>';
        echo '<h1>' . esc_html($secTitle !== '' ? $secTitle : (string) $tab['title']) . '</h1>';
        if ($lede !== '') {
            echo '<p class="esp-lede">' . esc_html($lede) . '</p>';
        }
        echo '</header>';

        if ($isDash) {
            $this->renderDashboard();
        } else {
            $this->renderForm($tabKey, (string) $tab['slug'], $secId);
        }

        echo '</div></div>';

        if (!$isDash && $secId !== 'backup') {
            echo '<footer class="esp-panel__dock">';
            echo '<span class="esp-panel__dock-status" data-esp-dirty-label>' . esc_html__('همه تغییرات ذخیره شده‌اند', 'erfansanat-pro') . '</span>';
            echo '<span class="esp-panel__dock-hint">' . esc_html__('Ctrl / ⌘ + S برای ذخیره سریع', 'erfansanat-pro') . '</span>';
            echo '<button type="submit" form="esp-panel-form" class="esp-btn esp-btn--gold" data-esp-save>' . esc_html__('ذخیره تغییرات', 'erfansanat-pro') . '</button>';
            echo '</footer>';
        }

        echo '<div class="esp-modal" data-esp-reset-modal hidden>';
        echo '<div class="esp-modal__card" role="dialog" aria-modal="true" aria-labelledby="esp-reset-title">';
        echo '<h3 id="esp-reset-title">' . esc_html__('بازنشانی این بخش؟', 'erfansanat-pro') . '</h3>';
        echo '<p>' . esc_html__('فقط فیلدهای همین صفحه به پیش‌فرض قالب برمی‌گردند. بقیه تنظیمات دست نمی‌خورند.', 'erfansanat-pro') . '</p>';
        echo '<div class="esp-modal__actions">';
        echo '<button type="button" class="esp-btn esp-btn--light" data-esp-reset-cancel>' . esc_html__('انصراف', 'erfansanat-pro') . '</button>';
        echo '<button type="submit" form="esp-panel-form" class="esp-btn esp-btn--danger" name="esp_reset" value="1">' . esc_html__('بازنشانی', 'erfansanat-pro') . '</button>';
        echo '</div></div></div>';

        if ($saved) {
            echo '<div data-esp-flash="saved" hidden></div>';
        }
        if ($reset) {
            echo '<div data-esp-flash="reset" hidden></div>';
        }

        echo '</div></div>';
    }

    private function renderForm(string $tabKey, string $slug, string $secId = ''): void
    {
        $section = PanelSchema::section($tabKey, $secId);
        if ($section === null) {
            return;
        }

        $secId = (string) ($section['id'] ?? $secId);

        if ($secId === 'backup') {
            $this->renderBackup();
            return;
        }

        echo '<form id="esp-panel-form" class="esp-panel__form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="esp_save_panel" />';
        echo '<input type="hidden" name="esp_tab" value="' . esc_attr($tabKey) . '" />';
        echo '<input type="hidden" name="esp_page" value="' . esc_attr($slug) . '" />';
        echo '<input type="hidden" name="esp_sec" value="' . esc_attr($secId) . '" />';
        wp_nonce_field('esp_save_panel', 'esp_panel_nonce');

        Fields::setContext('post');

        if ($tabKey === 'appearance' && $secId === 'colors') {
            $this->renderAppearancePreview();
        }

        echo '<section class="esp-card" id="esp-sec-' . esc_attr($secId) . '">';
        echo '<header class="esp-card__head">';
        echo '<h2>' . esc_html((string) $section['title']) . '</h2>';
        if (!empty($section['description'])) {
            echo '<p>' . esc_html((string) $section['description']) . '</p>';
        }
        echo '</header><div class="esp-card__body"><div class="esp-grid esp-grid--2">';

        foreach ($section['fields'] as $field) {
            $this->renderField($field);
        }

        echo '</div></div></section>';
        echo '</form>';
    }

    /**
     * @param array<string, mixed> $field
     */
    private function renderField(array $field): void
    {
        $key   = (string) $field['key'];
        $type  = (string) $field['type'];
        $label = (string) $field['label'];
        $name  = $this->fieldName($key);
        $value = Options::get($key);
        $args  = $field;
        unset($args['key'], $args['type'], $args['label'], $args['subfields'], $args['choices'], $args['depends']);

        $args['search'] = trim($label . ' ' . (string) ($field['help'] ?? '') . ' ' . $key);

        if (!empty($field['depends'])) {
            $args['depends'] = $this->fieldName((string) $field['depends']);
        }

        if ($type === 'toggle') {
            $args['layout']   = 'row';
            $args['on_label'] = '';
            $args['class']    = trim(($args['class'] ?? '') . ' esp-field--row');
        }

        match ($type) {
            'toggle' => Fields::trueFalse($name, $label, $this->boolString($value), $args),
            'textarea' => Fields::textarea($name, $label, $value, $args),
            'url' => Fields::url($name, $label, $value, $args),
            'number' => Fields::number($name, $label, $value, $args),
            'media' => Fields::media($name, $label, $value, $args),
            'gallery' => Fields::gallery($name, $label, $value, $args),
            'color' => Fields::color($name, $label, $value, $args),
            'code' => Fields::code($name, $label, $value, $args),
            'select' => Fields::select($name, $label, $value, (array) ($field['choices'] ?? []), $args),
            'repeater' => Fields::repeater(
                $name,
                $label,
                Meta::normalizeRepeater($value),
                (array) ($field['subfields'] ?? []),
                $args
            ),
            default => Fields::text($name, $label, $value, $args),
        };
    }

    private function boolString(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return in_array((string) $value, ['true', '1', 'yes', 'on'], true) ? 'true' : 'false';
    }

    private function renderAppearancePreview(): void
    {
        echo '<section class="esp-card esp-preview-card">';
        echo '<header class="esp-card__head"><h2>' . esc_html__('پیش‌نمایش زنده', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('با تغییر رنگ‌ها، این کارت همان لحظه به‌روز می‌شود. برای اعمال روی سایت ذخیره کنید.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body">';
        echo '<div class="esp-theme-preview" data-esp-theme-preview>';
        echo '<div class="esp-theme-preview__bar">';
        echo '<span>' . esc_html(Options::string('brand.site_name_fa') !== '' ? Options::string('brand.site_name_fa') : __('عرفان صنعت', 'erfansanat-pro')) . '</span>';
        echo '<em>' . esc_html(Options::string('header.cta_text', __('درخواست مشاوره', 'erfansanat-pro'))) . '</em>';
        echo '</div>';
        echo '<div class="esp-theme-preview__page">';
        echo '<strong>' . esc_html__('روشنایی صنعتی، دقیق و ماندگار', 'erfansanat-pro') . '</strong>';
        echo '<p>' . esc_html__('نمونه متن بدنه با رنگ ثانویه. دکمه‌ها از زمردی اصلی استفاده می‌کنند.', 'erfansanat-pro') . '</p>';
        echo '<span class="esp-theme-preview__btn">' . esc_html__('مشاهده محصولات', 'erfansanat-pro') . '</span>';
        echo '</div></div></div></section>';
    }

    private function renderDashboard(): void
    {
        $products = wp_count_posts('product');
        $projects = wp_count_posts(ProjectsCPT::POST_TYPE);
        $posts    = wp_count_posts('post');
        $woo      = class_exists('WooCommerce');

        echo '<div class="esp-stats">';
        $this->statCard(__('محصول', 'erfansanat-pro'), (string) ((int) ($products->publish ?? 0)), admin_url('edit.php?post_type=product'), __('منتشرشده', 'erfansanat-pro'));
        $this->statCard(__('پروژه', 'erfansanat-pro'), (string) ((int) ($projects->publish ?? 0)), admin_url('edit.php?post_type=projects'), __('منتشرشده', 'erfansanat-pro'));
        $this->statCard(__('مقاله', 'erfansanat-pro'), (string) ((int) ($posts->publish ?? 0)), admin_url('edit.php'), __('بلاگ', 'erfansanat-pro'));
        $this->statCard(
            __('فروشگاه', 'erfansanat-pro'),
            $woo ? __('فعال', 'erfansanat-pro') : __('خاموش', 'erfansanat-pro'),
            $woo ? admin_url('admin.php?page=wc-admin') : '',
            'WooCommerce'
        );
        echo '</div>';

        $checks = $this->setupChecks();
        $total  = count($checks);
        $done   = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
        $pct    = $total > 0 ? (int) round(($done / $total) * 100) : 100;

        echo '<section class="esp-card">';
        echo '<header class="esp-card__head">';
        echo '<h2>' . esc_html__('راه‌اندازی سایت', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html(sprintf(
            /* translators: 1 done, 2 total */
            __('%1$d از %2$d مورد ضروری انجام شده. موارد باقی‌مانده را به ترتیب ببندید.', 'erfansanat-pro'),
            $done,
            $total
        )) . '</p></header>';
        echo '<div class="esp-card__body">';
        echo '<div class="esp-progress" aria-hidden="true"><span style="width:' . esc_attr((string) $pct) . '%"></span></div>';
        echo '<p class="esp-progress__label">' . esc_html($pct . '%') . '</p>';
        echo '<ul class="esp-checks">';
        foreach ($checks as $check) {
            echo '<li class="' . ($check['ok'] ? 'is-done' : '') . '">';
            echo '<span class="esp-checks__mark" aria-hidden="true"></span>';
            echo '<div><strong>' . esc_html($check['label']) . '</strong>';
            echo '<span>' . esc_html($check['hint']) . '</span></div>';
            echo '<a href="' . esc_url($check['url']) . '">' . esc_html($check['ok'] ? __('ویرایش', 'erfansanat-pro') : __('انجام', 'erfansanat-pro')) . '</a>';
            echo '</li>';
        }
        echo '</ul></div></section>';

        echo '<div class="esp-grid esp-grid--2">';
        echo '<section class="esp-card"><header class="esp-card__head"><h2>' . esc_html__('وضعیت ماژول‌ها', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('برای تغییر، روی هر ردیف کلیک کنید.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body"><ul class="esp-status">';
        $this->statusRow(__('زبان‌های جایگزین (hreflang)', 'erfansanat-pro'), Options::bool('hreflang.enable', true), 'esp-panel-seo');
        $this->statusRow(__('شمارنده بازدید', 'erfansanat-pro'), Options::bool('views.enable', true), 'esp-panel-seo');
        $this->statusRow(__('جستجوی زنده', 'erfansanat-pro'), Options::bool('search.ajax', true), 'esp-panel-pages');
        $this->statusRow(__('حالت کاتالوگ', 'erfansanat-pro'), Options::bool('shop.catalog_mode', false), 'esp-panel-shop', true);
        $this->statusRow(__('فیلتر پروژه‌ها', 'erfansanat-pro'), Options::bool('projects.show_filters', true), 'esp-panel-projects');
        $this->statusRow(__('اسلایدر صفحه اصلی', 'erfansanat-pro'), Options::bool('home.hero_enable', true), 'esp-panel-home');
        $this->statusRow(__('واتساپ شناور', 'erfansanat-pro'), Options::bool('ux.whatsapp_float', true), 'esp-panel-chrome');
        $this->statusRow(__('نوار پایین موبایل', 'erfansanat-pro'), Options::bool('ux.bottom_nav', true), 'esp-panel-chrome');
        $this->statusRow(__('JSON-LD سازمان', 'erfansanat-pro'), Options::bool('seo.jsonld', true), 'esp-panel-seo');
        $this->statusRow(__('حالت تعمیر', 'erfansanat-pro'), Options::bool('maintenance.enable', false), 'esp-panel-tools', true);
        $this->statusRow(__('نوار اعلان', 'erfansanat-pro'), Options::bool('announcement.enable', false), 'esp-panel-chrome', true);
        $this->statusRow(__('رضایت کوکی', 'erfansanat-pro'), Options::bool('legal.cookie_enable', false), 'esp-panel-pages');
        $this->statusRow(__('دانش‌بنیان', 'erfansanat-pro'), Options::bool('company.knowledge_based', true), 'esp-panel-company');
        echo '</ul></div></section>';

        echo '<section class="esp-card"><header class="esp-card__head"><h2>' . esc_html__('کارهای روزمره', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('ویرایش محتوا، بدون گشتن در منوی وردپرس.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body"><div class="esp-shortcuts">';
        $this->shortcut(admin_url('post-new.php?post_type=product'), __('افزودن محصول', 'erfansanat-pro'), __('شناسه، گالری، FAQ', 'erfansanat-pro'));
        $this->shortcut(admin_url('post-new.php?post_type=projects'), __('افزودن پروژه', 'erfansanat-pro'), __('تصاویر و محصول مرتبط', 'erfansanat-pro'));
        $this->shortcut(admin_url('nav-menus.php'), __('فهرست‌های سایت', 'erfansanat-pro'), __('مگامنو، موبایل، لندینگ', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit-tags.php?taxonomy=product_cat&post_type=product'), __('دسته‌بندی محصولات', 'erfansanat-pro'), __('تصویر و سوالات دسته', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit-tags.php?taxonomy=project_type&post_type=projects'), __('انواع پروژه', 'erfansanat-pro'), __('فیلتر آرشیو پروژه‌ها', 'erfansanat-pro'));
        $this->shortcut(admin_url('widgets.php'), __('ابزارک فوتر', 'erfansanat-pro'), __('ستون‌های فوتر و سایدبار', 'erfansanat-pro'));
        $this->shortcut(admin_url('admin.php?page=esp-panel-company'), __('اطلاعات حقوقی شرکت', 'erfansanat-pro'), __('شناسه ملی، دانش‌بنیان، کارخانه', 'erfansanat-pro'));
        $this->shortcut(admin_url('admin.php?page=esp-panel-tools'), __('خروجی تنظیمات', 'erfansanat-pro'), __('دانلود JSON یا حالت تعمیر', 'erfansanat-pro'));
        echo '</div></div></section>';
        echo '</div>';

        $this->renderCoverage();
    }

    private function renderCoverage(): void
    {
        echo '<section class="esp-card">';
        echo '<header class="esp-card__head"><h2>' . esc_html__('پوشش تنظیمات قالب', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('هر قابلیت فرانت یک کنترل در همین پنل دارد. برای ویرایش روی ردیف کلیک کنید.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body"><ul class="esp-status">';

        foreach (PanelSchema::tabs() as $key => $tab) {
            if ($key === 'dashboard') {
                continue;
            }

            $count = 0;
            foreach (PanelSchema::sections($key) as $section) {
                $count += count($section['fields'] ?? []);
            }

            echo '<li>';
            echo '<a href="' . esc_url(admin_url('admin.php?page=' . $tab['slug'])) . '">' . esc_html((string) $tab['menu']) . '</a>';
            echo '<span class="esp-pill is-on">' . esc_html(sprintf(
                /* translators: %d field count */
                _n('%d فیلد', '%d فیلد', $count, 'erfansanat-pro'),
                $count
            )) . '</span>';
            echo '</li>';
        }

        echo '</ul></div></section>';
    }

    /**
     * @return array<int, array{ok:bool,label:string,hint:string,url:string}>
     */
    private function setupChecks(): array
    {
        $hero = Meta::normalizeRepeater(Options::get('home.hero', []));
        $menu = has_nav_menu('main-mega-menu');

        return [
            [
                'ok'    => Options::int('brand.logo') > 0,
                'label' => __('لوگوی سایت', 'erfansanat-pro'),
                'hint'  => __('در هدر و نتایج گوگل دیده می‌شود.', 'erfansanat-pro'),
                'url'   => admin_url('admin.php?page=esp-panel-brand'),
            ],
            [
                'ok'    => Options::string('contact.phone') !== '' || Options::string('contact.mobile') !== '',
                'label' => __('شماره تماس', 'erfansanat-pro'),
                'hint'  => __('برای هدر، فوتر و دکمه تماس.', 'erfansanat-pro'),
                'url'   => admin_url('admin.php?page=esp-panel-brand'),
            ],
            [
                'ok'    => Options::string('contact.address') !== '',
                'label' => __('آدرس مجموعه', 'erfansanat-pro'),
                'hint'  => __('در فوتر و صفحه تماس.', 'erfansanat-pro'),
                'url'   => admin_url('admin.php?page=esp-panel-brand'),
            ],
            [
                'ok'    => $menu,
                'label' => __('منوی اصلی', 'erfansanat-pro'),
                'hint'  => __('یک فهرست به موقعیت «منوی اصلی مگا منو» وصل کنید.', 'erfansanat-pro'),
                'url'   => admin_url('nav-menus.php'),
            ],
            [
                'ok'    => $hero !== [] || !Options::bool('home.hero_enable', true),
                'label' => __('اسلاید صفحه اصلی', 'erfansanat-pro'),
                'hint'  => __('حداقل یک اسلاید با تصویر و عنوان.', 'erfansanat-pro'),
                'url'   => admin_url('admin.php?page=esp-panel-home'),
            ],
            [
                'ok'    => Options::string('header.cta_url') !== '',
                'label' => __('لینک دکمه مشاوره', 'erfansanat-pro'),
                'hint'  => __('دکمه زمردی هدر به کجا برود؟', 'erfansanat-pro'),
                'url'   => admin_url('admin.php?page=esp-panel-chrome'),
            ],
        ];
    }

    private function statCard(string $label, string $value, string $url, string $hint = ''): void
    {
        $tag  = $url !== '' ? 'a' : 'div';
        $href = $url !== '' ? ' href="' . esc_url($url) . '"' : '';
        echo '<' . $tag . ' class="esp-stat"' . $href . '>';
        echo '<span class="esp-stat__value">' . esc_html($value) . '</span>';
        echo '<span class="esp-stat__label">' . esc_html($label) . '</span>';
        if ($hint !== '') {
            echo '<span class="esp-stat__hint">' . esc_html($hint) . '</span>';
        }
        echo '</' . $tag . '>';
    }

    private function statusRow(string $label, bool $on, string $page, bool $warnOn = false): void
    {
        $pillClass = 'esp-pill';
        if ($on && $warnOn) {
            $pillClass .= ' is-warn';
        } elseif ($on) {
            $pillClass .= ' is-on';
        }

        echo '<li>';
        echo '<a href="' . esc_url(admin_url('admin.php?page=' . $page)) . '">' . esc_html($label) . '</a>';
        echo '<span class="' . esc_attr($pillClass) . '">' . esc_html($on ? __('روشن', 'erfansanat-pro') : __('خاموش', 'erfansanat-pro')) . '</span>';
        echo '</li>';
    }

    private function shortcut(string $url, string $title, string $desc): void
    {
        echo '<a class="esp-shortcut" href="' . esc_url($url) . '">';
        echo '<strong>' . esc_html($title) . '</strong>';
        echo '<span>' . esc_html($desc) . '</span>';
        echo '</a>';
    }

    public function handleSave(): void
    {
        if (!current_user_can('edit_theme_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat-pro'));
        }

        check_admin_referer('esp_save_panel', 'esp_panel_nonce');

        $tabKey = sanitize_key((string) ($_POST['esp_tab'] ?? ''));
        $page   = sanitize_key((string) ($_POST['esp_page'] ?? 'esp-panel'));
        $sec    = sanitize_key((string) ($_POST['esp_sec'] ?? ''));
        $tabs   = PanelSchema::tabs();

        if (!isset($tabs[$tabKey]) || $tabKey === 'dashboard') {
            wp_safe_redirect(admin_url('admin.php?page=esp-panel'));
            exit;
        }

        $section = PanelSchema::section($tabKey, $sec);
        if ($section === null) {
            wp_safe_redirect(admin_url('admin.php?page=' . $page));
            exit;
        }

        $sec     = (string) ($section['id'] ?? $sec);
        $all     = Options::all();
        $posted  = isset($_POST['esp']) && is_array($_POST['esp']) ? wp_unslash($_POST['esp']) : [];
        $fields  = is_array($section['fields'] ?? null) ? $section['fields'] : [];
        $redirect = admin_url('admin.php?page=' . $page);
        if ($sec !== '') {
            $redirect = add_query_arg('sec', $sec, $redirect);
        }

        if (!empty($_POST['esp_reset'])) {
            $defaults = Options::defaults();
            foreach ($fields as $field) {
                $this->setPath($all, (string) $field['key'], $this->pathValue($defaults, (string) $field['key']));
            }
            Options::save($all);
            update_option(self::MODIFIED_KEY, time(), false);
            wp_safe_redirect(add_query_arg('reset', '1', $redirect));
            exit;
        }

        foreach ($fields as $field) {
            $key   = (string) $field['key'];
            $type  = (string) $field['type'];
            $raw   = $this->pathValue($posted, $key);
            $clean = $this->sanitizeField($type, $raw, $field, $key);
            $this->setPath($all, $key, $clean);
        }

        Options::save($all);
        update_option(self::MODIFIED_KEY, time(), false);

        wp_safe_redirect(add_query_arg('updated', '1', $redirect));
        exit;
    }

    /**
     * @param array<string, mixed> $field
     */
    private function sanitizeField(string $type, mixed $raw, array $field, string $key = ''): mixed
    {
        if (in_array($key, ['mail.from_email', 'contact.form_to', 'pages.recruitment_email'], true)) {
            $email = sanitize_email(is_scalar($raw) ? (string) $raw : '');

            return $email;
        }

        if ($key === 'contact.map_embed') {
            $html = is_scalar($raw) ? (string) $raw : '';

            return wp_kses($html, [
                'iframe' => [
                    'src'             => true,
                    'width'           => true,
                    'height'          => true,
                    'style'           => true,
                    'loading'         => true,
                    'referrerpolicy'  => true,
                    'allowfullscreen' => true,
                    'frameborder'     => true,
                    'allow'           => true,
                    'title'           => true,
                    'class'           => true,
                ],
            ]);
        }

        return match ($type) {
            'toggle' => is_string($raw)
                ? in_array($raw, ['true', '1', 'yes', 'on'], true)
                : (bool) $raw,
            'number' => $this->sanitizeNumber($raw, $field),
            'media' => absint($raw),
            'url' => esc_url_raw(is_scalar($raw) ? (string) $raw : ''),
            'color' => $this->sanitizeColor(is_scalar($raw) ? (string) $raw : ''),
            'gallery' => implode(',', Meta::toIdArray($raw)),
            'code' => is_scalar($raw) ? (string) $raw : '',
            'textarea' => sanitize_textarea_field(is_scalar($raw) ? (string) $raw : ''),
            'select' => $this->sanitizeSelect(is_scalar($raw) ? (string) $raw : '', $field),
            'repeater' => $this->sanitizeRepeater(is_array($raw) ? $raw : [], (array) ($field['subfields'] ?? [])),
            default => sanitize_text_field(is_scalar($raw) ? (string) $raw : ''),
        };
    }

    /**
     * @param array<string, mixed> $field
     */
    private function sanitizeNumber(mixed $raw, array $field): int
    {
        $n = (int) $raw;
        if (isset($field['min'])) {
            $n = max((int) $field['min'], $n);
        }
        if (isset($field['max'])) {
            $n = min((int) $field['max'], $n);
        }

        return $n;
    }

    /**
     * @param array<string, mixed> $field
     */
    private function sanitizeSelect(string $value, array $field): string
    {
        $choices = array_map('strval', array_keys((array) ($field['choices'] ?? [])));
        return in_array($value, $choices, true) ? $value : (string) ($choices[0] ?? '');
    }

    /**
     * @param array<mixed> $raw
     * @param array<int, array<string, string>> $subfields
     * @return array<string, array<string, mixed>>
     */
    private function sanitizeRepeater(array $raw, array $subfields): array
    {
        $clean = [];
        $i     = 0;

        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item     = [];
            $allEmpty = true;

            foreach ($subfields as $sub) {
                $subKey = $sub['key'];
                $type   = $sub['type'] ?? 'text';
                $val    = $row[$subKey] ?? '';
                $val    = is_array($val) ? '' : (string) $val;

                $sanitized = match ($type) {
                    'url' => esc_url_raw($val),
                    'media' => absint($val),
                    'textarea' => sanitize_textarea_field($val),
                    default => sanitize_text_field($val),
                };

                $item[$subKey] = $sanitized;
                if ((is_string($sanitized) && trim($sanitized) !== '') || (is_int($sanitized) && $sanitized > 0)) {
                    $allEmpty = false;
                }
            }

            if ($allEmpty) {
                continue;
            }

            $clean['item-' . $i] = $item;
            $i++;
        }

        return $clean;
    }

    private function sanitizeColor(string $value): string
    {
        $hex = sanitize_hex_color($value);
        return is_string($hex) && $hex !== '' ? $hex : '#00b140';
    }

    private function renderBackup(): void
    {
        echo '<section class="esp-card">';
        echo '<header class="esp-card__head"><h2>' . esc_html__('خروجی و ورود تنظیمات', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('کل کلیدهای پنل در یک فایل JSON. ورود، تنظیمات فعلی را با فایل ادغام می‌کند.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body">';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="esp-backup-export">';
        echo '<input type="hidden" name="action" value="esp_export_panel" />';
        wp_nonce_field('esp_export_panel', 'esp_export_nonce');
        echo '<button type="submit" class="esp-btn esp-btn--ghost">' . esc_html__('دانلود JSON تنظیمات', 'erfansanat-pro') . '</button>';
        echo '</form>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" enctype="multipart/form-data" class="esp-backup-import" style="margin-top:16px">';
        echo '<input type="hidden" name="action" value="esp_import_panel" />';
        wp_nonce_field('esp_import_panel', 'esp_import_nonce');
        echo '<input type="file" name="esp_import_file" accept="application/json,.json" required /> ';
        echo '<button type="submit" class="esp-btn esp-btn--gold">' . esc_html__('ورود و ادغام', 'erfansanat-pro') . '</button>';
        echo '</form>';
        echo '</div></section>';
    }

    public function handleExport(): void
    {
        if (!current_user_can('edit_theme_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat-pro'));
        }
        check_admin_referer('esp_export_panel', 'esp_export_nonce');

        $payload = [
            'theme'   => 'erfansanat-pro',
            'version' => ERFAN_SANAT_PRO_VERSION,
            'saved'   => time(),
            'options' => Options::all(),
        ];
        $json = wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (!is_string($json) || $json === '') {
            wp_die(esc_html__('خروجی ساخته نشد.', 'erfansanat-pro'));
        }

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="erfansanat-pro-settings.json"');
        echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    public function handleImport(): void
    {
        if (!current_user_can('edit_theme_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat-pro'));
        }
        check_admin_referer('esp_import_panel', 'esp_import_nonce');

        $file = $_FILES['esp_import_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            wp_safe_redirect(admin_url('admin.php?page=esp-panel-tools'));
            exit;
        }

        $raw  = (string) file_get_contents((string) $file['tmp_name']);
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            wp_safe_redirect(admin_url('admin.php?page=esp-panel-tools'));
            exit;
        }

        $incoming = $data['options'] ?? $data;
        if (!is_array($incoming)) {
            wp_safe_redirect(admin_url('admin.php?page=esp-panel-tools'));
            exit;
        }

        Options::save(Options::merge(Options::all(), $incoming));
        update_option(self::MODIFIED_KEY, time(), false);
        wp_safe_redirect(admin_url('admin.php?page=esp-panel-tools&updated=1'));
        exit;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function pathValue(array $source, string $path): mixed
    {
        $cur = $source;
        foreach (explode('.', $path) as $part) {
            if (!is_array($cur) || !array_key_exists($part, $cur)) {
                return null;
            }
            $cur = $cur[$part];
        }

        return $cur;
    }

    /**
     * @param array<string, mixed> $all
     */
    private function setPath(array &$all, string $path, mixed $value): void
    {
        $parts = explode('.', $path);
        $cur   = &$all;
        $last  = array_pop($parts);

        foreach ($parts as $part) {
            if (!isset($cur[$part]) || !is_array($cur[$part])) {
                $cur[$part] = [];
            }
            $cur = &$cur[$part];
        }

        $cur[$last] = $value;
    }

    private function fieldName(string $key): string
    {
        $parts = explode('.', $key);
        $name  = 'esp';
        foreach ($parts as $part) {
            $name .= '[' . $part . ']';
        }

        return $name;
    }

    private function currentTab(): string
    {
        $page = isset($_GET['page']) ? sanitize_key((string) wp_unslash($_GET['page'])) : '';
        if ($page === '' || !str_starts_with($page, 'esp-panel')) {
            return '';
        }

        foreach (PanelSchema::tabs() as $key => $tab) {
            if ($tab['slug'] === $page) {
                return $key;
            }
        }

        return '';
    }

    private function currentSectionId(string $tabKey): string
    {
        $ids = [];
        foreach (PanelSchema::sections($tabKey) as $section) {
            $id = (string) ($section['id'] ?? '');
            if ($id !== '') {
                $ids[] = $id;
            }
        }
        if ($ids === []) {
            return '';
        }

        $sec = isset($_GET['sec']) ? sanitize_key((string) wp_unslash($_GET['sec'])) : '';
        if ($sec !== '' && in_array($sec, $ids, true)) {
            return $sec;
        }

        return $ids[0];
    }
}
