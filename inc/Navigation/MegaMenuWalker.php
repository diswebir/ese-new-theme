<?php
/**
 * Dynamic Desktop Mega Menu Walker.
 * Supports tabbed_mega, featured_cards, compact_dropdown, columns_grid,
 * and live taxonomy_products / taxonomy_projects layouts with full visual parity.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class MegaMenuWalker extends \Walker_Nav_Menu {

    /**
     * ID of the current parent menu item (kept for Walker_Nav_Menu subclass compatibility).
     *
     * @var int
     */
    protected int $currentParentId = 0;

    /**
     * Starts the list before the elements are added (subclass compatibility).
     *
     * @param string   $output Used to append additional content.
     * @param int      $depth  Depth of menu item.
     * @param \stdClass $args   An object of wp_nav_menu() arguments.
     */
    public function start_lvl(&$output, $depth = 0, $args = null): void {
        $indent = str_repeat("\t", $depth);
        if ($depth === 0) {
            $panelKey = $this->currentParentId > 0 ? "item-{$this->currentParentId}" : 'menu';
            $output .= "\n{$indent}<div class=\"absolute inset-x-4 top-full z-50 mx-auto max-w-[780px] pt-2.5\" data-desktop-mega-panel=\"{$panelKey}\">\n";
            $output .= "{$indent}\t<div class=\"overflow-hidden rounded-3xl border border-slate-200/90 bg-white p-4 shadow-xl\">\n";
            $output .= "{$indent}\t\t<ul class=\"grid grid-cols-2 gap-2\">\n";
        } else {
            $output .= "\n{$indent}<ul class=\"space-y-1.5 pt-2\">\n";
        }
    }

    /**
     * Starts the element output (subclass compatibility).
     */
    public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0): void {
        $item = $data_object;
        $hasChildren = in_array('menu-item-has-children', $item->classes ?? [], true);
        if ($depth === 0 && $hasChildren) {
            $this->currentParentId = (int) $item->ID;
            $output .= "<div class=\"group static\" data-mega-menu=\"true\"><button type=\"button\" data-desktop-mega-trigger=\"item-" . esc_attr((string) $this->currentParentId) . "\" aria-expanded=\"false\">" . esc_html($item->title) . "</button>\n";
        } else {
            $output .= "<a href=\"" . esc_url((string) ($item->url ?? '#')) . "\">" . esc_html((string) ($item->title ?? '')) . "</a>\n";
        }
    }

    /**
     * Build nested tree from flat WP menu items and render all top-level items.
     *
     * @param array<int, object> $elements  Menu item objects.
     * @param int                $max_depth Max depth to traverse.
     * @param mixed              ...$args   wp_nav_menu arguments.
     * @return string
     */
    public function walk($elements, $max_depth, ...$args): string {
        if (!is_array($elements) || empty($elements)) {
            return '';
        }

        $tree   = $this->buildTree($elements);
        $output = '';

        $opts = [
            'default_width'     => function_exists('es_opt') ? (string) es_opt('mega_default_width', '780') : '780',
            'default_cols'      => function_exists('es_opt') ? (string) es_opt('mega_default_cols', '2') : '2',
            'animation'         => function_exists('es_opt') ? (string) es_opt('mega_animation', 'slide_fade') : 'slide_fade',
            'show_icons'        => function_exists('es_is_on') ? es_is_on('mega_show_icons', true) : true,
            'show_descriptions' => function_exists('es_is_on') ? es_is_on('mega_show_descriptions', true) : true,
            'show_tab_counts'   => function_exists('es_is_on') ? es_is_on('mega_show_tab_counts', false) : false,
            'parent_click'      => function_exists('es_opt') ? (string) es_opt('menu_parent_click_behavior', 'toggle') : 'toggle',
            'mega_products'     => function_exists('es_is_on') ? es_is_on('mega_products_enable', true) : true,
            'mega_projects'     => function_exists('es_is_on') ? es_is_on('mega_projects_enable', true) : true,
        ];

        foreach ($tree as $node) {
            $output .= $this->renderTopLevelNode($node, $opts);
        }

        return $output;
    }

    /**
     * Organize flat nav menu items into a parent-child tree.
     *
     * @param array<int, object> $elements
     * @return array<int, array<string, mixed>>
     */
    protected function buildTree(array $elements): array {
        $nodes = [];
        foreach ($elements as $el) {
            $id = (int) ($el->ID ?? 0);
            if ($id <= 0) {
                continue;
            }
            $nodes[$id] = [
                'item'     => $el,
                'meta'     => MenuRegistry::getItemMeta($id, $el),
                'children' => [],
            ];
        }

        $roots = [];
        foreach ($nodes as $id => &$node) {
            $parentId = (int) ($node['item']->menu_item_parent ?? 0);
            if ($parentId > 0 && isset($nodes[$parentId])) {
                $nodes[$parentId]['children'][] = &$node;
            } else {
                $roots[] = &$node;
            }
        }
        unset($node);

        return $roots;
    }

    /**
     * Determine whether a menu item is currently active.
     */
    protected function isItemActive(object $item): bool {
        $classes = is_array($item->classes ?? null) ? $item->classes : [];
        if (
            !empty($item->current)
            || in_array('current-menu-item', $classes, true)
            || in_array('current_page_item', $classes, true)
            || in_array('current-menu-ancestor', $classes, true)
            || in_array('current-menu-parent', $classes, true)
        ) {
            return true;
        }
        if (function_exists('is_front_page') && is_front_page()) {
            $itemPath = trim((string) wp_parse_url((string) ($item->url ?? ''), PHP_URL_PATH), '/');
            $homePath = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
            if ($itemPath === $homePath && !str_contains((string) ($item->url ?? ''), '#')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Normalize animation option to one of slide_fade, scale_fade, or instant.
     */
    public static function normalizeAnimation(string $animation): string {
        return in_array($animation, ['slide_fade', 'scale_fade', 'instant'], true) ? $animation : 'slide_fade';
    }

    /**
     * Resolve panel width CSS class statically for walker & fallback markup.
     */
    public static function resolveWidthClass(string $itemWidth, string $defaultWidth): string {
        $w = ($itemWidth !== '' && $itemWidth !== 'default') ? $itemWidth : $defaultWidth;
        return match ($w) {
            '740' => 'max-w-[740px] es-mega-w-740',
            '860' => 'es-mega-w-860',
            '960' => 'es-mega-w-960',
            '340' => 'w-[340px] es-mega-w-340',
            default => 'max-w-[780px] es-mega-w-780',
        };
    }

    /**
     * Resolve panel animation CSS classes statically for walker & fallback markup.
     */
    public static function resolveAnimClasses(string $animation): string {
        $mode = self::normalizeAnimation($animation);
        if ($mode === 'scale_fade') {
            return 'es-mega-anim-scale invisible opacity-0';
        }
        if ($mode === 'instant') {
            return 'es-mega-anim-instant invisible opacity-0';
        }
        return 'es-mega-anim-slide invisible opacity-0';
    }

    /**
     * Resolve panel width CSS class.
     */
    protected function getWidthClass(string $itemWidth, string $defaultWidth): string {
        return self::resolveWidthClass($itemWidth, $defaultWidth);
    }

    /**
     * Resolve panel animation classes.
     */
    protected function getAnimClasses(string $animation): string {
        return self::resolveAnimClasses($animation);
    }

    /**
     * Render a single top-level item.
     */
    protected function renderTopLevelNode(array $node, array $opts): string {
        $item     = $node['item'];
        $meta     = $node['meta'];
        $children = $node['children'];
        $itemId   = (int) $item->ID;
        $title    = (string) ($item->title ?? '');
        $url      = (string) ($item->url ?? '#');
        $isActive = $this->isItemActive($item);

        $layout     = MenuRegistry::resolveEffectiveLayout($meta, $children);
        $toggleType = MenuRegistry::resolveMegaToggleCategory($item, $layout);

        // Respect global mega_products_enable / mega_projects_enable toggles across both taxonomy_* and WP mega menus
        if ($toggleType === 'products' && !$opts['mega_products']) {
            $layout = 'none';
        } elseif ($toggleType === 'projects' && !$opts['mega_projects']) {
            $layout = 'none';
        }

        // Per-item pulsing badge configured directly in Appearance -> Menus (_es_menu_badge)
        $badgeHtml = MenuRegistry::renderBadge($meta['badge'], $meta['badge_color']);
        $iconHtml  = ($opts['show_icons'] && $meta['icon'] !== 'none')
            ? MenuRegistry::renderIcon($meta['icon'], 'h-3.5 w-3.5 shrink-0 text-emerald-700')
            : '';

        $panelKey  = 'item-' . $itemId;
        $panelHtml = '';
        if ($layout !== 'none') {
            $panelHtml = match ($layout) {
                'tabbed_mega', 'taxonomy_products', 'taxonomy_projects' => $this->renderTabbedMegaPanel($panelKey, $node, $layout, $opts),
                'featured_cards' => $this->renderFeaturedCardsPanel($panelKey, $node, $opts),
                'compact_dropdown' => $this->renderCompactDropdownPanel($panelKey, $node, $opts),
                'columns_grid' => $this->renderColumnsGridPanel($panelKey, $node, $opts),
                default => '',
            };
            if ($panelHtml === '') {
                $layout = 'none';
            }
        }

        if ($layout === 'none') {
            $activeClass = $isActive
                ? 'bg-emerald-50 text-emerald-800'
                : 'text-slate-700 hover:bg-slate-50 hover:text-emerald-700';

            $targetAttr = !empty($item->target) ? ' target="' . esc_attr((string) $item->target) . '"' : '';
            $relParts   = !empty($item->xfn) ? preg_split('/\s+/', trim((string) $item->xfn)) : [];
            if (!empty($item->target) && strtolower((string) $item->target) === '_blank') {
                $relParts = array_unique(array_merge($relParts ?: [], ['noopener', 'noreferrer']));
            }
            $relAttr = !empty($relParts) ? ' rel="' . esc_attr(implode(' ', $relParts)) . '"' : '';

            return sprintf(
                '<a href="%s"%s%s class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap %s">%s<span>%s</span>%s</a>',
                esc_url($url),
                $targetAttr,
                $relAttr,
                esc_attr($activeClass),
                $iconHtml,
                esc_html($title),
                $badgeHtml
            );
        }

        $isCompact  = ($layout === 'compact_dropdown');
        $wrapClass  = $isCompact ? 'group relative' : 'group static';
        $extraAttrs = '';
        if ($toggleType === 'products') {
            $extraAttrs .= ' data-mega-menu-products="true"';
        } elseif ($toggleType === 'projects') {
            $extraAttrs .= ' data-mega-menu-projects="true"';
        }
        if (in_array($layout, ['tabbed_mega', 'taxonomy_products', 'taxonomy_projects'], true)) {
            $extraAttrs .= ' data-mega-tabs-scope="' . esc_attr($panelKey) . '"';
        }

        $triggerActive = $isActive
            ? 'bg-emerald-50 text-emerald-800'
            : 'text-slate-700 hover:bg-slate-50 hover:text-emerald-700';

        $chevron = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down h-3.5 w-3.5 transition-transform duration-200 text-slate-400" data-desktop-mega-chevron="true" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>';

        $canNavigate = ($opts['parent_click'] === 'navigate' && $url !== '' && $url !== '#');
        if ($canNavigate) {
            $triggerHtml = sprintf(
                '<a href="%s" data-desktop-mega-trigger="%s" data-mega-parent-click="navigate" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap %s">%s<span>%s</span>%s%s</a>',
                esc_url($url),
                esc_attr($panelKey),
                esc_attr($triggerActive),
                $iconHtml,
                esc_html($title),
                $badgeHtml,
                $chevron
            );
        } else {
            $triggerHtml = sprintf(
                '<button type="button" data-desktop-mega-trigger="%s" data-mega-parent-click="toggle" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap %s">%s<span>%s</span>%s%s</button>',
                esc_attr($panelKey),
                esc_attr($triggerActive),
                $iconHtml,
                esc_html($title),
                $badgeHtml,
                $chevron
            );
        }

        return sprintf(
            '<div class="%s" data-mega-menu="true" data-mega-layout="%s"%s>%s%s</div>',
            esc_attr($wrapClass),
            esc_attr($layout),
            $extraAttrs,
            $triggerHtml,
            $panelHtml
        );
    }

    /**
     * Render Tabbed Mega Menu (Products & Projects style).
     */
    protected function renderTabbedMegaPanel(string $panelKey, array $node, string $layout, array $opts): string {
        $meta = $node['meta'];
        $item = $node['item'];

        // Build groups either from taxonomy or manual depth-1 children
        if (in_array($layout, ['taxonomy_products', 'taxonomy_projects'], true)) {
            $groups = MenuRegistry::getTaxonomyGroups($layout, $opts['default_cols']);
        } else {
            $groups = [];
            foreach ($node['children'] as $childNode) {
                $cItem = $childNode['item'];
                $cMeta = $childNode['meta'];
                $autoSource = $cMeta['auto_source'] ?? 'manual';

                if ($autoSource !== 'manual') {
                    $links = MenuRegistry::getAutoTaxonomyChildren($autoSource);
                } else {
                    $links = [];
                    foreach ($childNode['children'] as $grandNode) {
                        $gItem = $grandNode['item'];
                        $links[] = [
                            'title' => (string) ($gItem->title ?? ''),
                            'url'   => (string) ($gItem->url ?? '#'),
                            'count' => 0,
                        ];
                    }
                    if (empty($links)) {
                        $links[] = [
                            'title' => (string) ($cItem->title ?? ''),
                            'url'   => (string) ($cItem->url ?? '#'),
                            'count' => 0,
                        ];
                    }
                }

                $grpGridCols = in_array($cMeta['grid_cols'] ?? '', ['2', '3'], true) ? $cMeta['grid_cols'] : $opts['default_cols'];

                $groups[] = [
                    'title'        => (string) ($cItem->title ?? ''),
                    'mobile_label' => $cMeta['mobile_label'] ?: (string) ($cItem->title ?? ''),
                    'url'          => (string) ($cItem->url ?? '#'),
                    'icon'         => $cMeta['icon'] ?? 'none',
                    'grid_cols'    => $grpGridCols,
                    'subtitle'     => $cMeta['subtitle'] ?: (string) ($cItem->title ?? ''),
                    'links'        => $links,
                ];
            }
        }

        if (empty($groups)) {
            return '';
        }

        $widthClass = $this->getWidthClass($meta['width'], $opts['default_width']);
        $animMode   = self::normalizeAnimation($opts['animation']);
        $animClass  = $this->getAnimClasses($animMode);
        $is48       = ($meta['sidebar_cols'] === '4_8' || $layout === 'taxonomy_projects');
        $sideSpan   = $is48 ? 'col-span-4 flex flex-col justify-between' : 'col-span-5';
        $mainSpan   = $is48 ? 'col-span-8' : 'col-span-7 flex flex-col justify-between';
        $panelTitle = $meta['panel_title'] !== '' ? $meta['panel_title'] : (string) ($item->title ?? '');

        $arrowLeft  = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';
        $chevLeft   = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>';
        $arrowUpL   = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>';

        $tabsHtml   = '';
        $panelsHtml = '';

        foreach ($groups as $idx => $grp) {
            $isFirst   = ($idx === 0);
            $tabBtnCls = $isFirst
                ? 'bg-white text-emerald-950 shadow-2xs ring-1 ring-emerald-200'
                : 'text-slate-700 hover:bg-white/70';

            $iconWrapCls = $isFirst ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-700';
            $iconSvg = ($opts['show_icons'] && ($grp['icon'] ?? 'none') !== 'none')
                ? '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors ' . esc_attr($iconWrapCls) . '" data-mega-tab-icon="true">' . MenuRegistry::renderIcon((string) $grp['icon'], 'h-4 w-4') . '</span>'
                : '';

            $countBadge = $opts['show_tab_counts']
                ? '<span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-500 tabular-nums">' . count($grp['links']) . '</span>'
                : '';

            $tabsHtml .= sprintf(
                '<button type="button" data-mega-tab="%d" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer %s">%s<span class="min-w-0 flex-1 truncate text-xs font-extrabold">%s</span>%s%s</button>',
                $idx,
                esc_attr($tabBtnCls),
                $iconSvg,
                esc_html($grp['title']),
                $countBadge,
                $chevLeft
            );

            $panelVisCls = $isFirst ? 'block' : 'hidden';
            $cols        = ($grp['grid_cols'] === '3') ? 'grid-cols-3 es-mega-cols-3' : 'grid-cols-2 es-mega-cols-2';
            $linksHtml   = '';
            foreach ($grp['links'] as $lnk) {
                $linksHtml .= sprintf(
                    '<a href="%s" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate">%s</span>%s</a>',
                    esc_url($lnk['url']),
                    esc_html($lnk['title']),
                    $arrowLeft
                );
            }

            $headingText = $grp['subtitle'] !== '' ? $grp['subtitle'] : $grp['title'];
            $panelsHtml .= sprintf(
                '<div data-mega-tab-panel="%d" class="%s"><div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5"><a href="%s" class="text-xs font-black text-slate-900 hover:text-emerald-700">%s</a><a href="%s" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 hover:text-emerald-800"><span>%s</span>%s</a></div><div class="grid %s gap-1.5">%s</div></div>',
                $idx,
                esc_attr($panelVisCls),
                esc_url($grp['url']),
                esc_html($headingText),
                esc_url($grp['url']),
                esc_html__('مشاهده همه', 'erfansanat'),
                $arrowUpL,
                esc_attr($cols),
                $linksHtml
            );
        }

        // Sidebar CTA for 4_8 layout
        $sidebarCtaHtml = '';
        if ($is48 && $meta['cta2_text'] !== '') {
            $cta2Url = $meta['cta2_url'] !== '' ? $meta['cta2_url'] : (string) ($item->url ?? '#');
            $sidebarCtaHtml = sprintf(
                '<a href="%s" class="mt-3 flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[11.5px] font-extrabold text-white hover:bg-emerald-800"><span>%s</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></a>',
                esc_url($cta2Url),
                esc_html($meta['cta2_text'])
            );
        }

        // Footer CTA bar for 5_7 layout
        $footerHtml = '';
        if (!$is48 && ($meta['cta1_text'] !== '' || $meta['cta2_text'] !== '')) {
            $cta1Html = '';
            if ($meta['cta1_text'] !== '') {
                $cta1Html = sprintf(
                    '<a href="%s" class="inline-flex items-center gap-1.5 font-extrabold text-emerald-800 hover:text-emerald-950">%s<span>%s</span></a>',
                    esc_url($meta['cta1_url'] !== '' ? $meta['cta1_url'] : '#'),
                    MenuRegistry::renderIcon('shopping-bag', 'h-3.5 w-3.5 text-emerald-600'),
                    esc_html($meta['cta1_text'])
                );
            }
            $cta2Html = '';
            if ($meta['cta2_text'] !== '') {
                $cta2Html = sprintf(
                    '<a href="%s" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-3 py-1.5 font-extrabold text-white hover:bg-emerald-800"><span>%s</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></a>',
                    esc_url($meta['cta2_url'] !== '' ? $meta['cta2_url'] : (string) ($item->url ?? '#')),
                    esc_html($meta['cta2_text'])
                );
            }
            $footerHtml = '<div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px]">' . $cta1Html . $cta2Html . '</div>';
        }

        return sprintf(
            '<div data-desktop-mega-panel="%s" data-mega-anim="%s" class="absolute inset-x-4 top-full z-50 mx-auto %s pt-2.5 lg:inset-x-8 %s"><div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="grid grid-cols-12"><div class="%s border-l border-slate-100 bg-slate-50/70 p-3.5"><div><div class="mb-2 px-2 text-[10.5px] font-extrabold text-slate-500">%s</div><div class="space-y-1">%s</div></div>%s</div><div class="%s p-4">%s%s</div></div></div></div>',
            esc_attr($panelKey),
            esc_attr($animMode),
            esc_attr($widthClass),
            esc_attr($animClass),
            esc_attr($sideSpan),
            esc_html($panelTitle),
            $tabsHtml,
            $sidebarCtaHtml,
            esc_attr($mainSpan),
            $panelsHtml,
            $footerHtml
        );
    }

    /**
     * Render Featured Cards Mega Menu (Corporate / About style).
     */
    protected function renderFeaturedCardsPanel(string $panelKey, array $node, array $opts): string {
        $meta       = $node['meta'];
        $item       = $node['item'];
        $panelWidth = ($meta['width'] !== 'default' && $meta['width'] !== '740') ? $meta['width'] : '860';
        $widthClass = $this->getWidthClass($panelWidth, $opts['default_width']);
        $animMode   = self::normalizeAnimation($opts['animation']);
        $animClass  = $this->getAnimClasses($animMode);

        $promoBadge = $meta['promo_badge'] !== '' ? $meta['promo_badge'] : __('معرفی سازمان', 'erfansanat');
        $promoTitle = $meta['promo_title'] !== '' ? $meta['promo_title'] : (string) ($item->title ?? '');
        $promoDesc  = $meta['promo_desc'];
        $promoCtaTx = $meta['promo_cta_text'] !== '' ? $meta['promo_cta_text'] : __('مشاهده بیشتر', 'erfansanat');
        $promoCtaUr = $meta['promo_cta_url'] !== '' ? $meta['promo_cta_url'] : (string) ($item->url ?? '#');

        $statsHtml = '';
        if ($meta['promo_stat1_val'] !== '' || $meta['promo_stat2_val'] !== '') {
            $s1 = $meta['promo_stat1_val'] !== ''
                ? sprintf('<div class="rounded-xl border border-emerald-100 bg-white/90 px-2.5 py-2 text-center"><div class="text-xs font-black text-emerald-800 tabular-nums">%s</div><div class="text-[10px] font-bold text-slate-500">%s</div></div>', esc_html($meta['promo_stat1_val']), esc_html($meta['promo_stat1_lbl']))
                : '';
            $s2 = $meta['promo_stat2_val'] !== ''
                ? sprintf('<div class="rounded-xl border border-emerald-100 bg-white/90 px-2.5 py-2 text-center"><div class="text-xs font-black text-emerald-800 tabular-nums">%s</div><div class="text-[10px] font-bold text-slate-500">%s</div></div>', esc_html($meta['promo_stat2_val']), esc_html($meta['promo_stat2_lbl']))
                : '';
            $statsHtml = '<div class="mt-4 grid grid-cols-2 gap-2">' . $s1 . $s2 . '</div>';
        }

        $cardsHtml = '';
        foreach ($node['children'] as $childNode) {
            $cItem = $childNode['item'];
            $cMeta = $childNode['meta'];
            $iconBoxHtml = '';
            if (!empty($opts['show_icons'])) {
                $icon = ($cMeta['icon'] ?? 'none') !== 'none'
                    ? MenuRegistry::renderIcon($cMeta['icon'], 'h-4 w-4')
                    : MenuRegistry::renderIcon('file-check-2', 'h-4 w-4');
                $iconBoxHtml = '<span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white">' . $icon . '</span>';
            }
            $sub   = $cMeta['subtitle'] !== '' ? $cMeta['subtitle'] : (string) ($cItem->description ?? '');
            $subHtml = ($opts['show_descriptions'] && $sub !== '')
                ? '<div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">' . esc_html($sub) . '</div>'
                : '';

            $cardsHtml .= sprintf(
                '<a href="%s" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs">%s<div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800">%s</div>%s</div></a>',
                esc_url((string) ($cItem->url ?? '#')),
                $iconBoxHtml,
                esc_html((string) ($cItem->title ?? '')),
                $subHtml
            );
        }

        $panelTitle = $meta['panel_title'] !== '' ? $meta['panel_title'] : (string) ($item->title ?? '');
        $panelMeta  = $meta['panel_meta'] !== '' ? '<span class="font-mono text-[10px] font-bold text-emerald-700">' . esc_html($meta['panel_meta']) . '</span>' : '';

        return sprintf(
            '<div data-desktop-mega-panel="%s" data-mega-anim="%s" class="absolute inset-x-4 top-full z-50 mx-auto %s pt-2.5 lg:inset-x-8 %s"><div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="grid grid-cols-12"><div class="col-span-4 flex flex-col justify-between border-l border-slate-100 bg-gradient-to-b from-emerald-50/75 via-emerald-50/30 to-slate-50/60 p-4"><div><div class="inline-flex items-center gap-2 rounded-xl border border-emerald-200/80 bg-white px-2.5 py-1 text-[10.5px] font-black text-emerald-800 shadow-2xs"><span class="h-2 w-2 rounded-full bg-emerald-600"></span><span>%s</span></div><div class="mt-3.5 text-sm font-black text-slate-900">%s</div>%s%s</div><div class="mt-4 border-t border-emerald-100/80 pt-3"><a href="%s" class="inline-flex w-full items-center justify-between rounded-xl bg-emerald-700 px-3 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800"><span>%s</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></a></div></div><div class="col-span-8 flex flex-col justify-between p-5"><div><div class="mb-3 flex items-center justify-between border-b border-slate-100 px-1 pb-2.5"><span class="text-[11px] font-black text-slate-500">%s</span>%s</div><div class="grid grid-cols-2 gap-2.5">%s</div></div></div></div></div></div>',
            esc_attr($panelKey),
            esc_attr($animMode),
            esc_attr($widthClass),
            esc_attr($animClass),
            esc_html($promoBadge),
            esc_html($promoTitle),
            $promoDesc !== '' ? '<p class="mt-1.5 text-[11.5px] leading-6 font-medium text-slate-600">' . esc_html($promoDesc) . '</p>' : '',
            $statsHtml,
            esc_url($promoCtaUr),
            esc_html($promoCtaTx),
            esc_html($panelTitle),
            $panelMeta,
            $cardsHtml
        );
    }

    /**
     * Render Compact Dropdown (Services style, 340px).
     */
    protected function renderCompactDropdownPanel(string $panelKey, array $node, array $opts): string {
        $meta       = $node['meta'];
        $item       = $node['item'];
        $animMode   = self::normalizeAnimation($opts['animation']);
        $animClass  = $this->getAnimClasses($animMode);
        $panelTitle = $meta['panel_title'] !== '' ? $meta['panel_title'] : (string) ($item->title ?? '');

        $ctaHtml = '';
        if ($meta['cta1_text'] !== '') {
            $ctaHtml = sprintf(
                '<a href="%s" class="text-[11px] font-extrabold text-emerald-700 hover:underline">%s</a>',
                esc_url($meta['cta1_url'] !== '' ? $meta['cta1_url'] : (string) ($item->url ?? '#')),
                esc_html($meta['cta1_text'])
            );
        }

        $arrowLeft = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300 group-hover/srv:text-emerald-700" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';
        $linksHtml = '';
        foreach ($node['children'] as $childNode) {
            $cItem = $childNode['item'];
            $cMeta = $childNode['meta'];
            $icon  = ($opts['show_icons'] && ($cMeta['icon'] ?? 'none') !== 'none')
                ? MenuRegistry::renderIcon($cMeta['icon'], 'h-3.5 w-3.5 shrink-0 text-emerald-700')
                : '';

            $linksHtml .= sprintf(
                '<a href="%s" class="group/srv flex items-center justify-between rounded-xl px-3 py-2 text-xs font-extrabold text-slate-700 transition-colors hover:bg-emerald-50/70 hover:text-emerald-900"><span class="inline-flex items-center gap-2 truncate">%s<span class="truncate">%s</span></span>%s</a>',
                esc_url((string) ($cItem->url ?? '#')),
                $icon,
                esc_html((string) ($cItem->title ?? '')),
                $arrowLeft
            );
        }

        return sprintf(
            '<div data-desktop-mega-panel="%s" data-mega-anim="%s" class="absolute right-0 top-full z-50 w-[340px] pt-[22px] %s" style="padding-top: 22px;"><div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-2 shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="mb-1 flex items-center justify-between px-2.5 py-1.5"><span class="text-[11px] font-black text-slate-500">%s</span>%s</div><div class="space-y-1">%s</div></div></div>',
            esc_attr($panelKey),
            esc_attr($animMode),
            esc_attr($animClass),
            esc_html($panelTitle),
            $ctaHtml,
            $linksHtml
        );
    }

    /**
     * Render Classic Multi-Column Grid Mega Menu.
     */
    protected function renderColumnsGridPanel(string $panelKey, array $node, array $opts): string {
        $meta       = $node['meta'];
        $widthClass = $this->getWidthClass($meta['width'], $opts['default_width']);
        $animMode   = self::normalizeAnimation($opts['animation']);
        $animClass  = $this->getAnimClasses($animMode);
        $colCount   = min(4, max(2, count($node['children'])));
        $gridCls    = $colCount >= 3 ? 'grid-cols-3 es-mega-cols-3' : 'grid-cols-2 es-mega-cols-2';

        $colsHtml = '';
        foreach ($node['children'] as $childNode) {
            $cItem = $childNode['item'];
            $cMeta = $childNode['meta'];
            $icon  = ($opts['show_icons'] && ($cMeta['icon'] ?? 'none') !== 'none')
                ? MenuRegistry::renderIcon($cMeta['icon'], 'h-3.5 w-3.5 text-emerald-700')
                : '';
            $links = '';
            foreach ($childNode['children'] as $grandNode) {
                $gItem = $grandNode['item'];
                $links .= sprintf(
                    '<a href="%s" class="block rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-emerald-50 hover:text-emerald-800">%s</a>',
                    esc_url((string) ($gItem->url ?? '#')),
                    esc_html((string) ($gItem->title ?? ''))
                );
            }
            $colsHtml .= sprintf(
                '<div class="space-y-2"><a href="%s" class="flex items-center gap-1.5 border-b border-slate-100 pb-2 text-xs font-black text-slate-900 hover:text-emerald-700">%s<span>%s</span></a><div class="space-y-1">%s</div></div>',
                esc_url((string) ($cItem->url ?? '#')),
                $icon,
                esc_html((string) ($cItem->title ?? '')),
                $links
            );
        }

        return sprintf(
            '<div data-desktop-mega-panel="%s" data-mega-anim="%s" class="absolute inset-x-4 top-full z-50 mx-auto %s pt-2.5 lg:inset-x-8 %s"><div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white p-5 shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="grid %s gap-5">%s</div></div></div>',
            esc_attr($panelKey),
            esc_attr($animMode),
            esc_attr($widthClass),
            esc_attr($animClass),
            esc_attr($gridCls),
            $colsHtml
        );
    }
}
