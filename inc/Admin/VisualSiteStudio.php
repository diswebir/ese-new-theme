<?php
/**
 * Visual Site Studio (es-options-v2) — Webflow/Framer-style Visual Site Map Admin Dashboard.
 * Coexists safely alongside legacy ThemeOptions (es-options) using shared ese_theme_options & AJAX handlers.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class VisualSiteStudio extends ThemeOptions {

    public const STUDIO_SLUG = 'es-options-v2';

    /**
     * Initialize Visual Site Studio admin hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerStudioHooks();
    }

    /**
     * Register submenu, asset isolation, and non-AJAX save fallback.
     */
    public function registerStudioHooks(): void {
        add_action('admin_menu', [$this, 'registerStudioSubmenu'], 20);
        add_action('admin_enqueue_scripts', [$this, 'enqueueStudioAssets'], 20);
        add_action('admin_post_es_save_options_v2', [$this, 'handleStudioNonAjaxSave']);
    }

    /**
     * Register temporary submenu under Erfan Sanat main menu.
     */
    public function registerStudioSubmenu(): void {
        add_submenu_page(
            self::MENU_SLUG,
            __('ویرایشگر بصری سایت — عرفان صنعت', 'erfansanat'),
            __('ویرایشگر بصری (آزمایشی)', 'erfansanat'),
            'manage_options',
            self::STUDIO_SLUG,
            [$this, 'renderStudioView']
        );
    }

    /**
     * Enqueue studio assets exclusively on es-options-v2 and dequeue legacy admin-options.js.
     */
    public function enqueueStudioAssets(string $hook): void {
        if (!str_contains($hook, self::STUDIO_SLUG)) {
            return;
        }

        if (function_exists('wp_dequeue_script')) {
            wp_dequeue_script('es-admin-options');
        }

        wp_enqueue_style('dashicons');
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');

        $cssRel  = 'assets/css/admin-visual-studio.css';
        $cssFile = get_theme_file_path($cssRel);
        $cssVer  = file_exists($cssFile) ? (string) filemtime($cssFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_style(
            'es-visual-studio',
            get_theme_file_uri($cssRel),
            ['es-admin-options', 'dashicons'],
            $cssVer
        );

        $jsRel  = 'assets/js/admin-visual-studio.js';
        $jsFile = get_theme_file_path($jsRel);
        $jsVer  = file_exists($jsFile) ? (string) filemtime($jsFile) : ERFAN_SANAT_VERSION;
        wp_enqueue_script(
            'es-visual-studio',
            get_theme_file_uri($jsRel),
            ['jquery', 'jquery-ui-sortable'],
            $jsVer,
            true
        );

        $schema = OptionsSchema::getSchema();
        $pages  = VisualCanvasMap::getPagesMap($schema);
        $clientPages = [];
        foreach ($pages as $pKey => $pData) {
            $clientPages[$pKey] = [
                'key'         => $pKey,
                'label'       => $pData['label'],
                'preview_url' => $pData['preview_url'],
                'order_field' => $pData['order_field'],
                'order_insp'  => $pData['order_insp'],
                'first_insp'  => !empty($pData['blocks'][0]['insp_id']) ? $pData['blocks'][0]['insp_id'] : 'global:header',
            ];
        }

        wp_localize_script('es-visual-studio', 'esVisualStudioData', [
            'pages'       => $clientPages,
            'assetsUri'   => defined('ERFAN_SANAT_ASSETS') ? ERFAN_SANAT_ASSETS : get_theme_file_uri('assets'),
            'presets'     => [
                'erfan-emerald'   => '#047857',
                'industrial-navy' => '#1d4ed8',
                'royal-teal'      => '#0f766e',
            ],
        ]);
    }

    /**
     * Handle non-AJAX POST fallback for Visual Site Studio.
     */
    public function handleStudioNonAjaxSave(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $nonce = isset($_POST['es_nonce']) ? sanitize_text_field(wp_unslash($_POST['es_nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_die(__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        $rawOptions = isset($_POST['es_options']) ? (array) wp_unslash($_POST['es_options']) : [];
        $this->processSavePayload($rawOptions);

        $page = isset($_POST['es_vs_active_page']) ? sanitize_key(wp_unslash($_POST['es_vs_active_page'])) : 'home';
        $url  = admin_url('admin.php?page=' . self::STUDIO_SLUG . '&saved=1&vs_page=' . $page);
        wp_safe_redirect($url);
        exit;
    }

    /**
     * Resolve option value with schema fallback.
     */
    protected function optVal(array $stored, string $key, mixed $default = ''): mixed {
        if (array_key_exists($key, $stored)) {
            return $stored[$key];
        }
        $fieldMap = OptionsSchema::getFieldMap();
        if (isset($fieldMap[$key]['default'])) {
            return $fieldMap[$key]['default'];
        }
        return $default;
    }

    /**
     * Check whether a toggle option is currently enabled.
     */
    protected function isToggleOn(array $stored, string $toggleKey): bool {
        if ($toggleKey === '') {
            return true;
        }
        $val = $this->optVal($stored, $toggleKey, '1');
        if (is_bool($val)) {
            return $val;
        }
        return !in_array(strtolower(trim((string) $val)), ['0', 'false', 'off', 'no'], true);
    }

    /**
     * Order a page's blocks according to its saved *_sections_order string.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function orderBlocks(array $blocks, array $stored, string $orderField): array {
        if ($orderField === '' || empty($blocks)) {
            return $blocks;
        }
        $rawOrder = (string) $this->optVal($stored, $orderField, '');
        if ($rawOrder === '') {
            return $blocks;
        }
        $slugs = array_values(array_filter(array_map('trim', explode(',', $rawOrder))));
        $byId  = [];
        foreach ($blocks as $b) {
            $byId[$b['id']] = $b;
        }
        $ordered = [];
        foreach ($slugs as $slug) {
            if (isset($byId[$slug])) {
                $ordered[] = $byId[$slug];
                unset($byId[$slug]);
            }
        }
        foreach ($byId as $rem) {
            $ordered[] = $rem;
        }
        return $ordered;
    }

    /**
     * Resolve image URL safely for wireframe previews.
     */
    protected function resolvePreviewImg(array $stored, string $imgKey, string $fallbackRel = ''): string {
        $raw = $imgKey !== '' ? (string) $this->optVal($stored, $imgKey, '') : '';
        $raw = trim($raw);
        if ($raw !== '' && !preg_match('#^(https?:)?//#i', $raw) && !str_starts_with($raw, '/') && defined('ERFAN_SANAT_DIR')) {
            $rel = str_starts_with(ltrim($raw, '/'), 'assets/') ? substr(ltrim($raw, '/'), 7) : ltrim($raw, '/');
            if (!is_file(ERFAN_SANAT_DIR . '/assets/' . $rel)) {
                $raw = '';
            }
        }
        if ($raw === '') {
            $raw = $fallbackRel;
        }
        if ($raw === '') {
            return '';
        }
        if (function_exists('es_resolve_url')) {
            return es_resolve_url($raw, '');
        }
        if (preg_match('#^(https?:)?//#i', $raw) || str_starts_with($raw, '/')) {
            return $raw;
        }
        return function_exists('es_asset') ? es_asset($raw) : $raw;
    }

    /**
     * Render a list of schema panel refs inside collapsible accordions.
     *
     * @param array<int, array{tab: string, index: int}> $refs
     */
    protected function renderPanelRefs(array $refs, array $schema, array $storedOptions, bool $openFirstOnly = true): void {
        foreach ($refs as $rIdx => $ref) {
            $panel = $schema[$ref['tab']]['panels'][$ref['index']] ?? null;
            if (!$panel) {
                continue;
            }
            $isOpen = !$openFirstOnly || $rIdx === 0 || count($refs) === 1;
            $pTitle = (string) ($panel['title'] ?? '');
            $pDesc  = (string) ($panel['desc'] ?? '');
            $pId    = (string) ($panel['id'] ?? $ref['tab'] . '_' . $ref['index']);
            ?>
            <div class="es-vs-acc<?php echo $isOpen ? '' : ' is-closed'; ?>" data-vs-acc="<?php echo esc_attr($pId); ?>">
                <button type="button" class="es-vs-acc__head" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>">
                    <span><?php echo esc_html($pTitle); ?></span>
                    <svg class="es-vs-ico es-vs-acc__chev" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="es-vs-acc__body">
                    <?php if ($pDesc !== ''): ?>
                        <p class="es-vs-acc__desc"><?php echo esc_html($pDesc); ?></p>
                    <?php endif; ?>
                    <?php
                    if ($ref['tab'] === 'menus_mega' && $pId === 'menu_locations') {
                        $this->renderMenuLocationsStatusBox();
                    }
                    if ($ref['tab'] === 'typography' && $pId === 'font_library') {
                        $this->renderFontLibraryPanel($storedOptions);
                    } elseif ($ref['tab'] === 'menus_mega' && $pId === 'menu_seeder_tools') {
                        $this->renderMenusMegaSeederPanel();
                    } else {
                        foreach (($panel['fields'] ?? []) as $fieldKey => $fieldDef) {
                            $fieldVal = array_key_exists($fieldKey, $storedOptions)
                                ? $storedOptions[$fieldKey]
                                : ($fieldDef['default'] ?? '');
                            FieldRenderer::renderField((string) $fieldKey, $fieldDef, $fieldVal, 'es_options');
                        }
                    }
                    ?>
                </div>
            </div>
            <?php
        }
    }

    /**
     * Render a stylized wireframe preview for a single page block.
     */
    protected function renderCanvasBlock(string $pageKey, array $block, array $storedOptions): void {
        $blockId     = $pageKey . ':' . $block['id'];
        $inspId      = (string) $block['insp_id'];
        $toggleKey   = (string) ($block['toggle_key'] ?? '');
        $isEnabled   = $this->isToggleOn($storedOptions, $toggleKey);
        $titleKey    = (string) ($block['title_key'] ?? '');
        $kickerKey   = (string) ($block['kicker_key'] ?? '');
        $descKey     = (string) ($block['desc_key'] ?? '');
        $btnKey      = (string) ($block['btn_key'] ?? '');
        $imageKey    = (string) ($block['image_key'] ?? '');

        $titleVal  = $titleKey !== '' ? (string) $this->optVal($storedOptions, $titleKey, $block['fallback_title']) : $block['fallback_title'];
        $kickerVal = $kickerKey !== '' ? (string) $this->optVal($storedOptions, $kickerKey, '') : '';
        $descVal   = $descKey !== '' ? (string) $this->optVal($storedOptions, $descKey, '') : '';
        $btnVal    = $btnKey !== '' ? (string) $this->optVal($storedOptions, $btnKey, '') : '';
        $imgUrl    = $this->resolvePreviewImg($storedOptions, $imageKey, (string) ($block['fallback_img'] ?? ''));
        $layout    = (string) ($block['layout'] ?? 'cards-3');
        ?>
        <div
            role="button"
            tabindex="0"
            class="es-vs-canvas-block<?php echo $isEnabled ? '' : ' is-block-disabled'; ?>"
            data-vs-canvas-block="page:<?php echo esc_attr($blockId); ?>"
            data-vs-insp-target="<?php echo esc_attr($inspId); ?>"
            data-vs-block-slug="<?php echo esc_attr($block['id']); ?>"
            <?php if ($toggleKey !== ''): ?>data-vs-toggle-key="<?php echo esc_attr($toggleKey); ?>"<?php endif; ?>
        >
            <span class="es-vs-block__chip"><?php echo esc_html($block['label']); ?></span>

            <div class="es-vs-block__disabled-bar">
                <span><?php echo esc_html($block['label']); ?> — <?php esc_html_e('غیرفعال در خروجی سایت', 'erfansanat'); ?></span>
                <?php if ($toggleKey !== ''): ?>
                    <button type="button" class="es-vs-enable-block-btn" data-toggle-key="<?php echo esc_attr($toggleKey); ?>">
                        <?php esc_html_e('فعال‌سازی سکشن', 'erfansanat'); ?>
                    </button>
                <?php endif; ?>
            </div>

            <div class="es-vs-block__active-body">
                <?php if ($layout === 'hero'): ?>
                    <div class="es-vs-wire-hero">
                        <?php if ($imgUrl !== ''): ?>
                            <img src="<?php echo esc_url($imgUrl); ?>" alt="" <?php if ($imageKey !== ''): ?>data-bind-img="<?php echo esc_attr($imageKey); ?>"<?php endif; ?> />
                        <?php endif; ?>
                        <div class="es-vs-wire-hero__overlay"></div>
                        <div class="es-vs-wire-hero__inner">
                            <?php if ($kickerKey !== ''): ?>
                                <span class="es-vs-wire-kicker" data-bind-text="<?php echo esc_attr($kickerKey); ?>"><?php echo esc_html($kickerVal); ?></span>
                            <?php endif; ?>
                            <h4 <?php if ($titleKey !== ''): ?>data-bind-text="<?php echo esc_attr($titleKey); ?>"<?php endif; ?>><?php echo esc_html($titleVal); ?></h4>
                            <?php if ($descKey !== ''): ?>
                                <p data-bind-text="<?php echo esc_attr($descKey); ?>"><?php echo esc_html(wp_trim_words($descVal, 16)); ?></p>
                            <?php endif; ?>
                            <?php if ($btnKey !== '' && $btnVal !== ''): ?>
                                <span class="es-vs-wire-btn" data-bind-text="<?php echo esc_attr($btnKey); ?>"><?php echo esc_html($btnVal); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($layout === 'split-story' || $layout === 'branches-split'): ?>
                    <div class="es-vs-wire-split">
                        <div class="es-vs-wire-split__text">
                            <?php if ($kickerKey !== ''): ?>
                                <span class="es-vs-wire-tag" data-bind-text="<?php echo esc_attr($kickerKey); ?>"><?php echo esc_html($kickerVal); ?></span>
                            <?php endif; ?>
                            <h5 <?php if ($titleKey !== ''): ?>data-bind-text="<?php echo esc_attr($titleKey); ?>"<?php endif; ?>><?php echo esc_html($titleVal); ?></h5>
                            <?php if ($descKey !== ''): ?>
                                <p data-bind-text="<?php echo esc_attr($descKey); ?>"><?php echo esc_html(wp_trim_words($descVal, 18)); ?></p>
                            <?php else: ?>
                                <div class="es-vs-skel" style="width:90%"></div>
                                <div class="es-vs-skel" style="width:68%"></div>
                            <?php endif; ?>
                        </div>
                        <div class="es-vs-wire-split__media">
                            <?php if ($imgUrl !== ''): ?>
                                <img src="<?php echo esc_url($imgUrl); ?>" alt="" <?php if ($imageKey !== ''): ?>data-bind-img="<?php echo esc_attr($imageKey); ?>"<?php endif; ?> />
                            <?php else: ?>
                                <div class="es-vs-skel-box"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif (in_array($layout, ['filter-grid', 'media-grid', 'products-row', 'services-grid', 'blog-row'], true)): ?>
                    <div class="es-vs-wire-head">
                        <div>
                            <?php if ($kickerKey !== ''): ?>
                                <span class="es-vs-wire-tag" data-bind-text="<?php echo esc_attr($kickerKey); ?>"><?php echo esc_html($kickerVal); ?></span>
                            <?php endif; ?>
                            <h5 <?php if ($titleKey !== ''): ?>data-bind-text="<?php echo esc_attr($titleKey); ?>"<?php endif; ?>><?php echo esc_html($titleVal); ?></h5>
                        </div>
                        <?php if ($btnKey !== ''): ?>
                            <span class="es-vs-wire-btn es-vs-wire-btn--outline" data-bind-text="<?php echo esc_attr($btnKey); ?>"><?php echo esc_html($btnVal ?: 'مشاهده همه'); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="es-vs-wire-grid3">
                        <?php for ($i = 0; $i < 3; $i++): ?>
                            <div class="es-vs-wire-card">
                                <?php if ($imgUrl !== ''): ?>
                                    <img src="<?php echo esc_url($imgUrl); ?>" alt="" />
                                <?php else: ?>
                                    <div class="es-vs-skel-box" style="height:44px"></div>
                                <?php endif; ?>
                                <div class="es-vs-skel" style="width:76%"></div>
                            </div>
                        <?php endfor; ?>
                    </div>
                <?php elseif (in_array($layout, ['cta-banner', 'catalog-banner', 'support-banner'], true)): ?>
                    <div class="es-vs-wire-banner">
                        <div>
                            <?php if ($kickerKey !== ''): ?>
                                <span class="es-vs-wire-tag" data-bind-text="<?php echo esc_attr($kickerKey); ?>"><?php echo esc_html($kickerVal); ?></span>
                            <?php endif; ?>
                            <h5 <?php if ($titleKey !== ''): ?>data-bind-text="<?php echo esc_attr($titleKey); ?>"<?php endif; ?>><?php echo esc_html($titleVal); ?></h5>
                            <?php if ($descKey !== ''): ?>
                                <p data-bind-text="<?php echo esc_attr($descKey); ?>"><?php echo esc_html(wp_trim_words($descVal, 15)); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($btnKey !== ''): ?>
                            <span class="es-vs-wire-btn" data-bind-text="<?php echo esc_attr($btnKey); ?>"><?php echo esc_html($btnVal ?: 'درخواست مشاوره'); ?></span>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="es-vs-wire-head">
                        <div>
                            <?php if ($kickerKey !== ''): ?>
                                <span class="es-vs-wire-tag" data-bind-text="<?php echo esc_attr($kickerKey); ?>"><?php echo esc_html($kickerVal); ?></span>
                            <?php endif; ?>
                            <h5 <?php if ($titleKey !== ''): ?>data-bind-text="<?php echo esc_attr($titleKey); ?>"<?php endif; ?>><?php echo esc_html($titleVal); ?></h5>
                        </div>
                    </div>
                    <div class="es-vs-wire-pills">
                        <div class="es-vs-skel" style="width:32%"></div>
                        <div class="es-vs-skel" style="width:32%"></div>
                        <div class="es-vs-skel" style="width:32%"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render the complete Visual Site Studio page.
     */
    public function renderStudioView(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $schema        = OptionsSchema::getSchema();
        $storedOptions = get_option(self::OPTION_NAME, []);
        if (!is_array($storedOptions)) {
            $storedOptions = [];
        }

        $pages      = VisualCanvasMap::getPagesMap($schema);
        $zones      = VisualCanvasMap::getGlobalZonesMap($schema);
        $nonce      = wp_create_nonce(self::NONCE_ACTION);

        // ADM-28: counter labels are derived from the schema, not hard-coded.
        $fieldMap          = OptionsSchema::getFieldMap();
        $schemaFieldCount  = count($fieldMap);
        $schemaPanelCount  = 0;
        foreach ($schema as $tabData) {
            $schemaPanelCount += isset($tabData['panels']) && is_array($tabData['panels']) ? count($tabData['panels']) : 0;
        }
        $headerFieldCount  = 0;
        if (isset($zones['global:header']['fields']) && is_array($zones['global:header']['fields'])) {
            $headerFieldCount = count($zones['global:header']['fields']);
        } elseif (isset($zones['header']['fields']) && is_array($zones['header']['fields'])) {
            $headerFieldCount = count($zones['header']['fields']);
        }
        $activePage = isset($_GET['vs_page']) ? sanitize_key(wp_unslash($_GET['vs_page'])) : 'home';
        if (!isset($pages[$activePage])) {
            $activePage = 'home';
        }

        $preset    = (string) $this->optVal($storedOptions, 'color_preset', 'erfan-emerald');
        $presetMap = [
            'erfan-emerald'   => '#047857',
            'industrial-navy' => '#1d4ed8',
            'royal-teal'      => '#0f766e',
        ];
        $accentHex = $preset !== 'custom' && isset($presetMap[$preset])
            ? $presetMap[$preset]
            : (sanitize_hex_color((string) $this->optVal($storedOptions, 'color_primary', '#047857')) ?: '#047857');

        $logoUrl = $this->resolvePreviewImg($storedOptions, 'logo_image', 'images/ese-logo.svg');
        ?>
        <div class="wrap es-vs-wrap" id="es-visual-studio-wrap" dir="rtl" style="--vs-accent: <?php echo esc_attr($accentHex); ?>;">
            <?php if (isset($_GET['saved'])): ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('تنظیمات با موفقیت در ویرایشگر بصری ذخیره شد.', 'erfansanat'); ?></p></div>
            <?php endif; ?>

            <form id="es-visual-studio-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="es_save_options_v2" />
                <input type="hidden" name="es_nonce" value="<?php echo esc_attr($nonce); ?>" />
                <input type="hidden" name="es_vs_active_page" id="es-vs-active-page-input" value="<?php echo esc_attr($activePage); ?>" />

                <!-- Top Studio Toolbar -->
                <header class="es-vs-topbar">
                    <div class="es-vs-topbar__right">
                        <div class="es-vs-brand">
                            <img src="<?php echo esc_url(function_exists('es_asset') ? es_asset('images/ese-logo.svg') : ''); ?>" alt="ESE" class="es-vs-brand__logo" />
                            <span class="es-vs-brand__ver">v<?php echo esc_html(defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '2.6.3'); ?></span>
                        </div>
                        <span class="es-vs-sep"></span>
                        <select id="es-vs-page-switcher" class="es-vs-page-sel" aria-label="<?php esc_attr_e('انتخاب صفحه برای ویرایش بصری', 'erfansanat'); ?>">
                            <?php
                            $grouped = [];
                            foreach ($pages as $pKey => $pData) {
                                $grouped[$pData['group']][$pKey] = $pData;
                            }
                            foreach ($grouped as $grpLabel => $grpPages):
                            ?>
                                <optgroup label="<?php echo esc_attr($grpLabel); ?>">
                                    <?php foreach ($grpPages as $pKey => $pData): ?>
                                        <option value="<?php echo esc_attr($pKey); ?>" <?php selected($activePage, $pKey); ?>>
                                            <?php echo esc_html($pData['label']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>

                        <div class="es-vs-devices" role="group" aria-label="<?php esc_attr_e('پیش‌نمایش اندازه صفحه', 'erfansanat'); ?>">
                            <button type="button" class="es-vs-dev-btn is-active" data-device="desktop" title="<?php esc_attr_e('دسکتاپ', 'erfansanat'); ?>">
                                <svg class="es-vs-ico" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            </button>
                            <button type="button" class="es-vs-dev-btn" data-device="tablet" title="<?php esc_attr_e('تبلت', 'erfansanat'); ?>">
                                <svg class="es-vs-ico" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                            </button>
                            <button type="button" class="es-vs-dev-btn" data-device="mobile" title="<?php esc_attr_e('موبایل', 'erfansanat'); ?>">
                                <svg class="es-vs-ico" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                            </button>
                        </div>

                        <button type="button" id="es-vs-cmdk-trigger" class="es-vs-btn-sm">
                            <svg class="es-vs-ico" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <span><?php esc_html_e('جستجوی سریع', 'erfansanat'); ?></span>
                            <kbd class="es-vs-kbd">Ctrl+K</kbd>
                        </button>
                    </div>

                    <div class="es-vs-topbar__left">
                        <a href="<?php echo esc_url($pages[$activePage]['preview_url']); ?>" target="_blank" rel="noopener" id="es-vs-live-link" class="es-vs-btn-sm">
                            <svg class="es-vs-ico" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            <span><?php esc_html_e('صفحه زنده', 'erfansanat'); ?></span>
                        </a>
                        <button type="button" id="es-vs-tokens-btn" class="es-vs-btn-sm">
                            <svg class="es-vs-ico" viewBox="0 0 24 24"><circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                            <span><?php esc_html_e('توکن‌های طراحی', 'erfansanat'); ?></span>
                        </button>
                        <button type="button" id="es-vs-tools-btn" class="es-vs-btn-sm">
                            <svg class="es-vs-ico" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <span><?php esc_html_e('ابزارها و سئو', 'erfansanat'); ?></span>
                        </button>
                        <span id="es-vs-dirty-status" class="es-vs-dirty-pill"><?php esc_html_e('همگام با دیتابیس', 'erfansanat'); ?></span>
                        <button type="submit" class="es-vs-save-btn">
                            <svg class="es-vs-ico" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span><?php esc_html_e('ذخیره · Ctrl+S', 'erfansanat'); ?></span>
                        </button>
                    </div>
                </header>

                <!-- 3-Zone Visual Studio Body -->
                <div class="es-vs-body">
                    <!-- Right: Layers Tree -->
                    <aside class="es-vs-layers">
                        <div class="es-vs-panel-head">
                            <span><?php esc_html_e('ساختار و لایه‌های صفحه', 'erfansanat'); ?></span>
                            <span id="es-vs-layers-count" class="es-vs-count-pill"></span>
                        </div>

                        <div class="es-vs-layers__scroll">
                            <div class="es-vs-layer-row es-vs-layer-row--pinned" role="button" tabindex="0" data-vs-select="global:header" data-vs-insp-target="global:header">
                                <span class="es-vs-layer-row__title">
                                    <svg class="es-vs-ico" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/></svg>
                                    <span><?php echo esc_html(sprintf(__('هدر و ناوبری سراسری (%s)', 'erfansanat'), number_format_i18n($headerFieldCount))); ?></span>
                                </span>
                            </div>

                            <?php foreach ($pages as $pKey => $pData):
                                $orderedBlocks = $this->orderBlocks($pData['blocks'], $storedOptions, $pData['order_field']);
                                $isCurrentPage = ($pKey === $activePage);
                                $isSortable    = ($pData['order_field'] !== '');
                            ?>
                                <div
                                    class="es-vs-page-layers<?php echo $isCurrentPage ? ' is-active' : ''; ?>"
                                    data-vs-page="<?php echo esc_attr($pKey); ?>"
                                    <?php if ($isSortable): ?>data-vs-order-field="<?php echo esc_attr($pData['order_field']); ?>"<?php endif; ?>
                                >
                                    <div class="es-vs-layers-list<?php echo $isSortable ? ' es-vs-sortable-layers' : ''; ?>">
                                        <?php foreach ($orderedBlocks as $bIdx => $block):
                                            $tKey      = (string) ($block['toggle_key'] ?? '');
                                            $isOn      = $this->isToggleOn($storedOptions, $tKey);
                                            $isDefault = ($isCurrentPage && $bIdx === 0);
                                        ?>
                                            <div
                                                role="button"
                                                tabindex="0"
                                                aria-pressed="<?php echo $isDefault ? 'true' : 'false'; ?>"
                                                class="es-vs-layer-row<?php echo $isDefault ? ' is-selected' : ''; ?><?php echo $isOn ? '' : ' is-layer-disabled'; ?>"
                                                data-vs-select="page:<?php echo esc_attr($pKey . ':' . $block['id']); ?>"
                                                data-vs-insp-target="<?php echo esc_attr($block['insp_id']); ?>"
                                                data-vs-block-slug="<?php echo esc_attr($block['id']); ?>"
                                                <?php if ($tKey !== ''): ?>data-vs-toggle-key="<?php echo esc_attr($tKey); ?>"<?php endif; ?>
                                            >
                                                <span class="es-vs-layer-row__title">
                                                    <?php if ($isSortable): ?>
                                                        <span class="es-vs-layer-drag" title="<?php esc_attr_e('کشیدن برای تغییر ترتیب', 'erfansanat'); ?>">
                                                            <svg class="es-vs-ico" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="18" r="1"/></svg>
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="es-vs-layer-row__name"><?php echo esc_html($block['label']); ?></span>
                                                </span>
                                                <span class="es-vs-layer-row__acts">
                                                    <?php if ($isSortable): ?>
                                                        <button type="button" class="es-vs-mini-btn es-vs-layer-up" title="<?php esc_attr_e('بالا', 'erfansanat'); ?>">↑</button>
                                                        <button type="button" class="es-vs-mini-btn es-vs-layer-down" title="<?php esc_attr_e('پایین', 'erfansanat'); ?>">↓</button>
                                                    <?php endif; ?>
                                                    <?php if ($tKey !== ''): ?>
                                                        <button type="button" class="es-vs-mini-btn es-vs-layer-eye" data-toggle-key="<?php echo esc_attr($tKey); ?>" title="<?php esc_attr_e('نمایش / مخفی‌سازی', 'erfansanat'); ?>">
                                                            <svg class="es-vs-ico es-vs-eye-open" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                            <svg class="es-vs-ico es-vs-eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                                        </button>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="es-vs-layer-row es-vs-layer-row--pinned" data-vs-select="global:footer" data-vs-insp-target="global:footer">
                                <span class="es-vs-layer-row__title">
                                    <svg class="es-vs-ico" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 15h18"/></svg>
                                    <span><?php esc_html_e('فوتر سازمانی (۱۱)', 'erfansanat'); ?></span>
                                </span>
                            </div>
                        </div>

                        <div class="es-vs-layers__footer">
                            <button type="button" class="es-vs-quick-link" data-open-sheet="brand">
                                <span><?php esc_html_e('برند، پالت رنگ و فونت‌ها', 'erfansanat'); ?></span>
                                <span class="es-vs-count-pill">۴۶</span>
                            </button>
                            <button type="button" class="es-vs-quick-link" data-open-tools="urls">
                                <span><?php esc_html_e('اعتبارسنج نشانی برگه‌ها', 'erfansanat'); ?></span>
                                <span class="es-vs-count-pill">۱۱</span>
                            </button>
                            <button type="button" class="es-vs-quick-link" data-open-tools="menus">
                                <span><?php esc_html_e('مگامنو، سئو و المنتور', 'erfansanat'); ?></span>
                                <span class="es-vs-count-pill">۳۶</span>
                            </button>
                        </div>
                    </aside>

                    <!-- Center: Interactive Wireframe Canvas -->
                    <main class="es-vs-canvas-viewport">
                        <div class="es-vs-canvas is-desktop" id="es-vs-canvas">
                            <!-- Global Header Wireframe -->
                            <div role="button" tabindex="0" class="es-vs-canvas-block es-vs-canvas-block--global" data-vs-canvas-block="global:header" data-vs-insp-target="global:header">
                                <span class="es-vs-block__chip"><?php esc_html_e('هدر و مگامنو (سراسری)', 'erfansanat'); ?></span>
                                <div class="es-vs-wire-topbar" data-vs-show-if="topbar_enable" <?php echo $this->isToggleOn($storedOptions, 'topbar_enable') ? '' : 'style="display:none"'; ?>>
                                    <span data-bind-text="topbar_text"><?php echo esc_html((string) $this->optVal($storedOptions, 'topbar_text', 'تولیدکننده تخصصی المان‌های روشنایی شهری')); ?></span>
                                    <span data-bind-text="topbar_link_text"><?php echo esc_html((string) $this->optVal($storedOptions, 'topbar_link_text', 'استعلام پروژه')); ?></span>
                                </div>
                                <div class="es-vs-wire-navbar">
                                    <?php if ($logoUrl !== ''): ?>
                                        <img src="<?php echo esc_url($logoUrl); ?>" alt="Logo" class="es-vs-wire-logo" data-bind-img="logo_image" />
                                    <?php endif; ?>
                                    <div class="es-vs-wire-navlinks">
                                        <span>محصولات</span><span>پروژه‌ها</span><span>خدمات</span><span>درباره ما</span><span>تماس</span>
                                    </div>
                                    <span class="es-vs-wire-btn" data-bind-text="header_cta_text"><?php echo esc_html((string) $this->optVal($storedOptions, 'header_cta_text', 'استعلام قیمت')); ?></span>
                                </div>
                            </div>

                            <!-- 14 Pages Stacks -->
                            <?php foreach ($pages as $pKey => $pData):
                                $orderedBlocks = $this->orderBlocks($pData['blocks'], $storedOptions, $pData['order_field']);
                                $isCurrentPage = ($pKey === $activePage);
                            ?>
                                <div class="es-vs-page-canvas<?php echo $isCurrentPage ? ' is-active' : ''; ?>" data-vs-page="<?php echo esc_attr($pKey); ?>">
                                    <?php foreach ($orderedBlocks as $block): ?>
                                        <?php $this->renderCanvasBlock($pKey, $block, $storedOptions); ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>

                            <!-- Global Footer Wireframe -->
                            <div role="button" tabindex="0" class="es-vs-canvas-block es-vs-canvas-block--global" data-vs-canvas-block="global:footer" data-vs-insp-target="global:footer">
                                <span class="es-vs-block__chip"><?php esc_html_e('فوتر سازمانی (سراسری)', 'erfansanat'); ?></span>
                                <div class="es-vs-wire-footer">
                                    <div>
                                        <div class="es-vs-wire-footer__title"><?php esc_html_e('درباره عرفان صنعت', 'erfansanat'); ?></div>
                                        <p data-bind-text="footer_about"><?php echo esc_html(wp_trim_words((string) $this->optVal($storedOptions, 'footer_about', ''), 12)); ?></p>
                                    </div>
                                    <div data-vs-show-if="footer_quick_links_enabled" <?php echo $this->isToggleOn($storedOptions, 'footer_quick_links_enabled') ? '' : 'style="display:none"'; ?>>
                                        <div class="es-vs-skel" style="width:75%"></div><div class="es-vs-skel" style="width:55%"></div>
                                    </div>
                                    <div data-vs-show-if="footer_cats_enabled" <?php echo $this->isToggleOn($storedOptions, 'footer_cats_enabled') ? '' : 'style="display:none"'; ?>>
                                        <div class="es-vs-skel" style="width:75%"></div><div class="es-vs-skel" style="width:55%"></div>
                                    </div>
                                    <div data-vs-show-if="footer_contact_enabled" <?php echo $this->isToggleOn($storedOptions, 'footer_contact_enabled') ? '' : 'style="display:none"'; ?>>
                                        <div class="es-vs-skel" style="width:85%"></div><div class="es-vs-skel" style="width:65%"></div>
                                    </div>
                                </div>
                                <div class="es-vs-wire-copy" data-bind-text="footer_copyright"><?php echo esc_html((string) $this->optVal($storedOptions, 'footer_copyright', '')); ?></div>
                            </div>
                        </div>
                    </main>

                    <!-- Left: Contextual Inspector (renders every unique panel group ONCE) -->
                    <aside class="es-vs-inspector">
                        <div class="es-vs-panel-head">
                            <span id="es-vs-inspector-title"><?php esc_html_e('بازرس تنظیمات', 'erfansanat'); ?></span>
                            <button type="button" id="es-vs-open-order-btn" class="es-vs-mini-btn" style="display:none;width:auto;padding:0 8px;">
                                <?php esc_html_e('چیدمان فهرستی', 'erfansanat'); ?>
                            </button>
                        </div>

                        <div class="es-vs-inspector__scroll">
                            <?php
                            $renderedInspGroups = [];

                            // 1. Global Header & Footer Inspectors
                            ?>
                            <div class="es-vs-insp-group" data-vs-insp="global:header">
                                <?php $this->renderPanelRefs($zones['header'], $schema, $storedOptions, true); ?>
                            </div>
                            <div class="es-vs-insp-group" data-vs-insp="global:footer">
                                <?php $this->renderPanelRefs($zones['footer'], $schema, $storedOptions, false); ?>
                            </div>

                            <?php
                            // 2. All 14 Page Inspectors + dedicated order panels
                            $firstDefaultInsp = !empty($pages[$activePage]['blocks'][0]['insp_id']) ? $pages[$activePage]['blocks'][0]['insp_id'] : 'global:header';
                            foreach ($pages as $pKey => $pData):
                                if ($pData['order_insp'] !== '' && !empty($pData['order_panels']) && !isset($renderedInspGroups[$pData['order_insp']])):
                                    $renderedInspGroups[$pData['order_insp']] = true;
                            ?>
                                <div class="es-vs-insp-group" data-vs-insp="<?php echo esc_attr($pData['order_insp']); ?>">
                                    <?php $this->renderPanelRefs($pData['order_panels'], $schema, $storedOptions, false); ?>
                                </div>
                            <?php
                                endif;

                                foreach ($pData['blocks'] as $block):
                                    $inspId = (string) $block['insp_id'];
                                    if (isset($renderedInspGroups[$inspId]) || empty($block['panels'])) {
                                        continue;
                                    }
                                    $renderedInspGroups[$inspId] = true;
                                    $tKey    = (string) ($block['toggle_key'] ?? '');
                                    $isOn    = $this->isToggleOn($storedOptions, $tKey);
                                    $isFirst = ($inspId === $firstDefaultInsp);
                            ?>
                                <div class="es-vs-insp-group<?php echo $isFirst ? ' is-active' : ''; ?>" data-vs-insp="<?php echo esc_attr($inspId); ?>">
                                    <?php if ($tKey !== ''): ?>
                                        <div class="es-vs-dep-banner<?php echo $isOn ? '' : ' is-off'; ?>" data-vs-dep-banner="<?php echo esc_attr($tKey); ?>">
                                            <span><?php echo $isOn ? esc_html__('این بخش در خروجی زنده فعال است.', 'erfansanat') : esc_html__('این بخش در حال حاضر مخفی است.', 'erfansanat'); ?></span>
                                            <button type="button" class="es-vs-dep-toggle-btn" data-toggle-key="<?php echo esc_attr($tKey); ?>">
                                                <?php echo $isOn ? esc_html__('مخفی کردن', 'erfansanat') : esc_html__('فعال‌سازی', 'erfansanat'); ?>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                    <?php $this->renderPanelRefs($block['panels'], $schema, $storedOptions, false); ?>
                                </div>
                            <?php
                                endforeach;
                            endforeach;
                            ?>
                        </div>
                    </aside>
                </div>

                <!-- Slide-Up Design Tokens Sheet (General + Typography + Font Studio) -->
                <div class="es-vs-sheet" id="es-vs-tokens-sheet" aria-hidden="true">
                    <div class="es-vs-sheet__head">
                        <div class="es-vs-sheet__tabs">
                            <button type="button" class="es-vs-tab-btn is-active" data-vs-sheet-tab="brand"><?php esc_html_e('هویت برند، رفتار و پالت رنگ (۲۱)', 'erfansanat'); ?></button>
                            <button type="button" class="es-vs-tab-btn" data-vs-sheet-tab="typography"><?php esc_html_e('تایپوگرافی و فونت‌استودیو (۲۵)', 'erfansanat'); ?></button>
                        </div>
                        <button type="button" class="es-vs-btn-sm es-vs-close-sheet"><?php esc_html_e('بستن', 'erfansanat'); ?></button>
                    </div>
                    <div class="es-vs-sheet__body">
                        <div class="es-vs-sheet-pane is-active" data-vs-sheet-pane="brand">
                            <div class="es-vs-presets-bar">
                                <?php
                                $presetsUi = [
                                    'erfan-emerald'   => ['label' => 'زمردی عرفان صنعت', 'c1' => '#047857', 'c2' => '#f59e0b'],
                                    'industrial-navy' => ['label' => 'سرمه‌ای صنعتی',     'c1' => '#1d4ed8', 'c2' => '#f59e0b'],
                                    'royal-teal'      => ['label' => 'فیروزه‌ای سلطنتی',  'c1' => '#0f766e', 'c2' => '#d97706'],
                                    'custom'          => ['label' => 'پالت سفارشی',       'c1' => $accentHex, 'c2' => '#0f172a'],
                                ];
                                foreach ($presetsUi as $pSlug => $pMeta):
                                ?>
                                    <button type="button" class="es-vs-preset-card<?php echo $preset === $pSlug ? ' is-active' : ''; ?>" data-preset="<?php echo esc_attr($pSlug); ?>">
                                        <span class="es-vs-preset-swatches">
                                            <span style="background:<?php echo esc_attr($pMeta['c1']); ?>"></span>
                                            <span style="background:<?php echo esc_attr($pMeta['c2']); ?>"></span>
                                        </span>
                                        <span><?php echo esc_html($pMeta['label']); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <?php $this->renderPanelRefs($zones['tokens_brand'], $schema, $storedOptions, false); ?>
                        </div>
                        <div class="es-vs-sheet-pane" data-vs-sheet-pane="typography">
                            <?php $this->renderPanelRefs($zones['tokens_typography'], $schema, $storedOptions, false); ?>
                        </div>
                    </div>
                </div>

                <!-- Tools, Page URLs, Menus & SEO Modal -->
                <div class="es-vs-modal" id="es-vs-tools-modal" aria-hidden="true">
                    <div class="es-vs-modal__dialog">
                        <div class="es-vs-modal__head">
                            <div class="es-vs-sheet__tabs">
                                <button type="button" class="es-vs-tab-btn is-active" data-vs-tool-tab="urls"><?php esc_html_e('نشانی برگه‌ها (۱۱)', 'erfansanat'); ?></button>
                                <button type="button" class="es-vs-tab-btn" data-vs-tool-tab="menus"><?php esc_html_e('منوها و مگامنو (۱۵)', 'erfansanat'); ?></button>
                                <button type="button" class="es-vs-tab-btn" data-vs-tool-tab="seo"><?php esc_html_e('سئو، سرعت و کدها (۱۸)', 'erfansanat'); ?></button>
                                <button type="button" class="es-vs-tab-btn" data-vs-tool-tab="system"><?php esc_html_e('پشتیبان‌گیری، سیستم و المنتور', 'erfansanat'); ?></button>
                            </div>
                            <button type="button" class="es-vs-btn-sm es-vs-close-modal"><?php esc_html_e('بستن', 'erfansanat'); ?></button>
                        </div>
                        <div class="es-vs-modal__body">
                            <div class="es-vs-tool-pane is-active" data-vs-tool-pane="urls">
                                <?php $this->renderPanelRefs($zones['modal_urls'], $schema, $storedOptions, false); ?>
                            </div>
                            <div class="es-vs-tool-pane" data-vs-tool-pane="menus">
                                <?php $this->renderPanelRefs($zones['modal_menus'], $schema, $storedOptions, false); ?>
                            </div>
                            <div class="es-vs-tool-pane" data-vs-tool-pane="seo">
                                <?php $this->renderPanelRefs($zones['modal_seo'], $schema, $storedOptions, false); ?>
                            </div>
                            <div class="es-vs-tool-pane" data-vs-tool-pane="system">
                                <?php $this->renderMoreSettingsTab($schema['more_settings']['panels'] ?? [], $storedOptions); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Command Palette Modal (Ctrl+K) -->
                <div class="es-vs-cmdk" id="es-vs-cmdk-modal" aria-hidden="true">
                    <div class="es-vs-cmdk__box">
                        <div class="es-vs-cmdk__input-wrap">
                            <svg class="es-vs-ico" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input type="search" id="es-vs-cmdk-input" placeholder="<?php echo esc_attr(sprintf(__('جستجو در %1$s تنظیم، %2$s پنل و %3$s صفحه...', 'erfansanat'), number_format_i18n($schemaFieldCount), number_format_i18n($schemaPanelCount), number_format_i18n(count($pages)))); ?>" autocomplete="off" />
                            <kbd class="es-vs-kbd">ESC</kbd>
                        </div>
                        <div class="es-vs-cmdk__results" id="es-vs-cmdk-results"></div>
                    </div>
                </div>
            </form>

            <div class="es-vs-toast" id="es-vs-toast" role="status" aria-live="polite"></div>
        </div>
        <?php
    }
}
