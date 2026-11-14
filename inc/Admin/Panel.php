<?php
/**
 * Theme settings panel (RTL, tabbed, schema-driven).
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
    }

    public function render(): void
    {
        if (!current_user_can('edit_theme_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat-pro'));
        }

        $tabKey = $this->currentTab() ?: 'dashboard';
        $tabs   = PanelSchema::tabs();
        $tab    = $tabs[$tabKey] ?? $tabs['dashboard'];
        $saved  = isset($_GET['updated']) && $_GET['updated'] === '1';
        $reset  = isset($_GET['reset']) && $_GET['reset'] === '1';

        echo '<div class="wrap esp-wrap">';
        echo '<div class="esp-panel" dir="rtl">';

        echo '<header class="esp-panel__top">';
        echo '<div class="esp-panel__brand">';
        echo '<span class="esp-panel__mark" aria-hidden="true"></span>';
        echo '<div>';
        echo '<div class="esp-panel__name">' . esc_html__('عرفان صنعت پرو', 'erfansanat-pro') . '</div>';
        echo '<div class="esp-panel__meta">' . esc_html(sprintf(
            /* translators: %s theme version */
            __('پنل قالب · نسخه %s', 'erfansanat-pro'),
            ERFAN_SANAT_PRO_VERSION
        )) . '</div>';
        echo '</div></div>';

        if ($tabKey !== 'dashboard') {
            echo '<div class="esp-panel__actions">';
            echo '<button type="submit" form="esp-panel-form" class="esp-btn esp-btn--ghost" name="esp_reset" value="1" onclick="return confirm(\'' . esc_js(__('این بخش به پیش‌فرض برگردد؟', 'erfansanat-pro')) . '\');">';
            echo esc_html__('بازنشانی بخش', 'erfansanat-pro');
            echo '</button>';
            echo '<button type="submit" form="esp-panel-form" class="esp-btn esp-btn--gold">';
            echo esc_html__('ذخیره تغییرات', 'erfansanat-pro');
            echo '</button>';
            echo '</div>';
        }
        echo '</header>';

        echo '<div class="esp-panel__layout">';
        echo '<nav class="esp-panel__nav" aria-label="' . esc_attr__('بخش‌های قالب', 'erfansanat-pro') . '">';
        foreach ($tabs as $key => $item) {
            $url    = admin_url('admin.php?page=' . $item['slug']);
            $active = $key === $tabKey ? ' is-active' : '';
            printf(
                '<a class="esp-panel__nav-item%s" href="%s"><span class="dashicons %s"></span><span>%s</span></a>',
                esc_attr($active),
                esc_url($url),
                esc_attr((string) $item['icon']),
                esc_html((string) $item['menu'])
            );
        }
        echo '</nav>';

        echo '<div class="esp-panel__content">';

        if ($saved) {
            echo '<div class="esp-notice esp-notice--ok">' . esc_html__('تنظیمات ذخیره شد.', 'erfansanat-pro') . '</div>';
        }
        if ($reset) {
            echo '<div class="esp-notice esp-notice--ok">' . esc_html__('این بخش به مقادیر پیش‌فرض برگشت.', 'erfansanat-pro') . '</div>';
        }

        echo '<header class="esp-panel__pagehead">';
        echo '<h1>' . esc_html((string) $tab['title']) . '</h1>';
        echo '</header>';

        if ($tabKey === 'dashboard') {
            $this->renderDashboard();
        } else {
            $this->renderForm($tabKey, (string) $tab['slug']);
        }

        echo '</div></div></div></div>';
    }

    private function renderForm(string $tabKey, string $slug): void
    {
        echo '<form id="esp-panel-form" class="esp-panel__form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="esp_save_panel" />';
        echo '<input type="hidden" name="esp_tab" value="' . esc_attr($tabKey) . '" />';
        echo '<input type="hidden" name="esp_page" value="' . esc_attr($slug) . '" />';
        wp_nonce_field('esp_save_panel', 'esp_panel_nonce');

        Fields::setContext('post');

        foreach (PanelSchema::sections($tabKey) as $section) {
            echo '<section class="esp-card">';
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
        }

        echo '<div class="esp-panel__form-foot">';
        echo '<button type="submit" class="esp-btn esp-btn--gold">' . esc_html__('ذخیره تغییرات', 'erfansanat-pro') . '</button>';
        echo '</div>';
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
        unset($args['key'], $args['type'], $args['label'], $args['subfields'], $args['choices']);

        if (!empty($field['class'])) {
            $args['class'] = (string) $field['class'];
        }

        match ($type) {
            'toggle' => Fields::trueFalse($name, $label, $value === true || $value === 'true' || $value === '1' ? 'true' : 'false', $args),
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

    private function renderDashboard(): void
    {
        $products = wp_count_posts('product');
        $projects = wp_count_posts(ProjectsCPT::POST_TYPE);
        $posts    = wp_count_posts('post');

        $productCount = isset($products->publish) ? (int) $products->publish : 0;
        $projectCount = isset($projects->publish) ? (int) $projects->publish : 0;
        $postCount    = isset($posts->publish) ? (int) $posts->publish : 0;
        $woo          = class_exists('WooCommerce');

        echo '<div class="esp-stats">';
        $this->statCard(__('محصولات', 'erfansanat-pro'), (string) $productCount, admin_url('edit.php?post_type=product'));
        $this->statCard(__('پروژه‌ها', 'erfansanat-pro'), (string) $projectCount, admin_url('edit.php?post_type=projects'));
        $this->statCard(__('مقالات', 'erfansanat-pro'), (string) $postCount, admin_url('edit.php'));
        $this->statCard(
            __('ووکامرس', 'erfansanat-pro'),
            $woo ? __('فعال', 'erfansanat-pro') : __('غیرفعال', 'erfansanat-pro'),
            $woo ? admin_url('admin.php?page=wc-settings') : ''
        );
        echo '</div>';

        echo '<div class="esp-grid esp-grid--2">';

        echo '<section class="esp-card"><header class="esp-card__head"><h2>' . esc_html__('وضعیت ماژول‌ها', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('هر ماژول از همین پنل روشن یا خاموش می‌شود.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body"><ul class="esp-status">';
        $this->statusRow(__('Hreflang', 'erfansanat-pro'), Options::bool('hreflang.enable', true), 'esp-panel-seo');
        $this->statusRow(__('شمارنده بازدید', 'erfansanat-pro'), Options::bool('views.enable', true), 'esp-panel-seo');
        $this->statusRow(__('جستجوی هدر', 'erfansanat-pro'), Options::bool('header.show_search', true), 'esp-panel-chrome');
        $this->statusRow(__('نمونه رنگ متغیر', 'erfansanat-pro'), Options::bool('shop.swatches_enable', true), 'esp-panel-shop');
        $this->statusRow(__('حالت کاتالوگ', 'erfansanat-pro'), Options::bool('shop.catalog_mode', false), 'esp-panel-shop');
        $this->statusRow(__('فیلتر پروژه‌ها', 'erfansanat-pro'), Options::bool('projects.show_filters', true), 'esp-panel-projects');
        $this->statusRow(__('حذف ایموجی', 'erfansanat-pro'), Options::bool('optimizer.emoji', true), 'esp-panel-optimizer');
        echo '</ul></div></section>';

        echo '<section class="esp-card"><header class="esp-card__head"><h2>' . esc_html__('میان‌برها', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('ویرایش محتوا و موقعیت‌های قالب.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body"><div class="esp-shortcuts">';
        $this->shortcut(admin_url('nav-menus.php'), __('فهرست‌ها', 'erfansanat-pro'), __('مگا‌منو، موبایل، لندینگ', 'erfansanat-pro'));
        $this->shortcut(admin_url('customize.php'), __('سفارشی‌ساز', 'erfansanat-pro'), __('لوگوی وردپرس و هویت سایت', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit.php?post_type=product'), __('محصولات', 'erfansanat-pro'), __('متاباکس شناسه، FAQ، گالری', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit.php?post_type=projects'), __('پروژه‌ها', 'erfansanat-pro'), __('نوع پروژه و محل', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit-tags.php?taxonomy=product_cat&post_type=product'), __('دسته‌بندی محصولات', 'erfansanat-pro'), __('تصویر و FAQ دسته', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit-tags.php?taxonomy=project_type&post_type=projects'), __('انواع پروژه', 'erfansanat-pro'), __('تاکسونومی سلسله‌مراتبی', 'erfansanat-pro'));
        $this->shortcut(admin_url('edit-tags.php?taxonomy=city&post_type=projects'), __('محل پروژه‌ها', 'erfansanat-pro'), __('تاکسونومی شهر', 'erfansanat-pro'));
        $this->shortcut(admin_url('widgets.php'), __('ابزارک‌ها', 'erfansanat-pro'), __('سایدبار کلاسیک', 'erfansanat-pro'));
        echo '</div></div></section>';

        echo '</div>';

        echo '<section class="esp-card"><header class="esp-card__head"><h2>' . esc_html__('نقشه قابلیت‌ها', 'erfansanat-pro') . '</h2>';
        echo '<p>' . esc_html__('هر قابلیت قالب یک صفحه ویرایش در این پنل دارد.', 'erfansanat-pro') . '</p></header>';
        echo '<div class="esp-card__body"><div class="esp-map">';
        $map = [
            'esp-panel-brand'      => __('لوگو، نام برند، تماس، شبکه‌های اجتماعی، نقشه', 'erfansanat-pro'),
            'esp-panel-chrome'     => __('هدر چسبان، مگامنو، جستجو، سبد، CTA، فوتر، اینماد', 'erfansanat-pro'),
            'esp-panel-home'       => __('هیرو Swiper، درباره، محصولات، پروژه‌ها، آمار، CTA، برندها', 'erfansanat-pro'),
            'esp-panel-shop'       => __('کاتالوگ، تعداد، تب‌ها، شناسه‌ها، گالری، quantity، swatches', 'erfansanat-pro'),
            'esp-panel-projects'   => __('آرشیو، فیلتر نوع/شهر، محصولات مرتبط پروژه', 'erfansanat-pro'),
            'esp-panel-seo'        => __('hreflang سه‌زبانه و شمارنده‌های number-viewc', 'erfansanat-pro'),
            'esp-panel-appearance' => __('پالت طلایی صنعتی و فونت', 'erfansanat-pro'),
            'esp-panel-optimizer'  => __('emoji، embed، migrate، REST head، dashicons', 'erfansanat-pro'),
            'esp-panel-scripts'    => __('GTM و کدهای head/body/footer', 'erfansanat-pro'),
        ];
        $tabIndex = PanelSchema::tabs();
        foreach ($map as $page => $desc) {
            $tabId = str_replace('esp-panel-', '', $page);
            $label = isset($tabIndex[$tabId]['menu']) ? (string) $tabIndex[$tabId]['menu'] : $page;
            echo '<a class="esp-map__item" href="' . esc_url(admin_url('admin.php?page=' . $page)) . '">';
            echo '<strong>' . esc_html($label) . '</strong>';
            echo '<span>' . esc_html($desc) . '</span></a>';
        }
        echo '</div></div></section>';
    }

    private function statCard(string $label, string $value, string $url): void
    {
        $tag = $url !== '' ? 'a' : 'div';
        $href = $url !== '' ? ' href="' . esc_url($url) . '"' : '';
        echo '<' . $tag . ' class="esp-stat"' . $href . '>';
        echo '<span class="esp-stat__value">' . esc_html($value) . '</span>';
        echo '<span class="esp-stat__label">' . esc_html($label) . '</span>';
        echo '</' . $tag . '>';
    }

    private function statusRow(string $label, bool $on, string $page): void
    {
        echo '<li>';
        echo '<a href="' . esc_url(admin_url('admin.php?page=' . $page)) . '">' . esc_html($label) . '</a>';
        echo '<span class="esp-pill' . ($on ? ' is-on' : '') . '">' . esc_html($on ? __('روشن', 'erfansanat-pro') : __('خاموش', 'erfansanat-pro')) . '</span>';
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
        $tabs   = PanelSchema::tabs();

        if (!isset($tabs[$tabKey]) || $tabKey === 'dashboard') {
            wp_safe_redirect(admin_url('admin.php?page=esp-panel'));
            exit;
        }

        $all    = Options::all();
        $posted = isset($_POST['esp']) && is_array($_POST['esp']) ? wp_unslash($_POST['esp']) : [];

        if (!empty($_POST['esp_reset'])) {
            $defaults = Options::defaults();
            foreach (PanelSchema::sections($tabKey) as $section) {
                foreach ($section['fields'] as $field) {
                    $this->setPath($all, (string) $field['key'], $this->pathValue($defaults, (string) $field['key']));
                }
            }
            Options::save($all);
            wp_safe_redirect(admin_url('admin.php?page=' . $page . '&reset=1'));
            exit;
        }

        foreach (PanelSchema::sections($tabKey) as $section) {
            foreach ($section['fields'] as $field) {
                $key   = (string) $field['key'];
                $type  = (string) $field['type'];
                $raw   = $this->pathValue($posted, $key);
                $clean = $this->sanitizeField($type, $raw, $field, $key);
                $this->setPath($all, $key, $clean);
            }
        }

        Options::save($all);

        wp_safe_redirect(admin_url('admin.php?page=' . $page . '&updated=1'));
        exit;
    }

    /**
     * @param array<string, mixed> $field
     */
    private function sanitizeField(string $type, mixed $raw, array $field, string $key = ''): mixed
    {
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
            'number' => (int) $raw,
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
                $key  = $sub['key'];
                $type = $sub['type'] ?? 'text';
                $val  = $row[$key] ?? '';
                $val  = is_array($val) ? '' : (string) $val;

                $sanitized = match ($type) {
                    'url' => esc_url_raw($val),
                    'media' => absint($val),
                    'textarea' => sanitize_textarea_field($val),
                    default => sanitize_text_field($val),
                };

                $item[$key] = $sanitized;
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
        return is_string($hex) && $hex !== '' ? $hex : '#c4a35a';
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
}
