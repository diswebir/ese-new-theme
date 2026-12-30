<?php
/**
 * Dynamic Mobile Off-Canvas Menu Walker.
 * Mirrors Desktop Mega Menu layouts into responsive accordions & scoped inner tabs.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class MobileMenuWalker extends \Walker_Nav_Menu {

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
            $panelKey = $this->currentParentId > 0 ? "menu-item-{$this->currentParentId}" : 'menu';
            $output .= "\n{$indent}<div data-mobile-acc-panel=\"{$panelKey}\" class=\"hidden flex-col gap-2 border-t border-slate-100 bg-slate-50/50 p-2.5 space-y-1\">\n";
        } else {
            $output .= "\n{$indent}<div class=\"space-y-1 pr-3\">\n";
        }
    }

    /**
     * Build nested tree from flat WP menu items and render mobile drawer navigation.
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
            'show_tabs'         => function_exists('es_is_on') ? es_is_on('menu_mobile_show_tabs', true) : true,
            'show_parent_cta'   => function_exists('es_is_on') ? es_is_on('menu_mobile_show_parent_cta', true) : true,
            'show_icons'        => function_exists('es_is_on') ? es_is_on('mega_show_icons', true) : true,
            'show_descriptions' => function_exists('es_is_on') ? es_is_on('mega_show_descriptions', true) : true,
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
     * Render a single top-level item in the mobile drawer.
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
        if ($toggleType === 'products' && !$opts['mega_products']) {
            $layout = 'none';
        } elseif ($toggleType === 'projects' && !$opts['mega_projects']) {
            $layout = 'none';
        }

        $badgeHtml = MenuRegistry::renderBadge($meta['badge'], $meta['badge_color']);

        $panelBody = '';
        if ($layout !== 'none') {
            $panelBody = match ($layout) {
                'tabbed_mega', 'taxonomy_products', 'taxonomy_projects' => $this->renderTabbedMobilePanel($itemId, $node, $layout, $opts),
                'featured_cards' => $this->renderFeaturedMobilePanel($node, $opts),
                'columns_grid' => $this->renderColumnsMobilePanel($node, $opts),
                default => $this->renderCompactMobilePanel($node, $opts),
            };
            if ($panelBody === '') {
                $layout = 'none';
            }
        }

        if ($layout === 'none') {
            $activeClass = $isActive
                ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                : 'border-slate-200/80 bg-white text-slate-900 hover:bg-slate-50';
            $arrowCls = $isActive ? 'text-emerald-700' : 'text-slate-400';

            $targetAttr = !empty($item->target) ? ' target="' . esc_attr((string) $item->target) . '"' : '';
            $relParts   = !empty($item->xfn) ? preg_split('/\s+/', trim((string) $item->xfn)) : [];
            if (!empty($item->target) && strtolower((string) $item->target) === '_blank') {
                $relParts = array_unique(array_merge($relParts ?: [], ['noopener', 'noreferrer']));
            }
            $relAttr = !empty($relParts) ? ' rel="' . esc_attr(implode(' ', $relParts)) . '"' : '';

            return sprintf(
                '<a href="%s"%s%s class="flex items-center justify-between rounded-xl border px-3.5 py-3 text-xs font-black transition-colors %s"><span class="inline-flex items-center gap-2">%s%s</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 %s" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></a>',
                esc_url($url),
                $targetAttr,
                $relAttr,
                esc_attr($activeClass),
                esc_html($title),
                $badgeHtml,
                esc_attr($arrowCls)
            );
        }

        $accKey   = 'menu-item-' . $itemId;
        $chevDown = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down h-4 w-4 text-slate-500 transition-transform duration-200" aria-hidden="true" data-mobile-acc-icon="true"><path d="m6 9 6 6 6-6"></path></svg>';

        $btnHtml = sprintf(
            '<button type="button" data-mobile-acc-btn="%s" aria-expanded="false" class="flex w-full items-center justify-between px-3.5 py-3 text-right cursor-pointer hover:bg-slate-50"><span class="inline-flex items-center gap-2 text-xs font-black text-slate-900">%s%s</span>%s</button>',
            esc_attr($accKey),
            esc_html($title),
            $badgeHtml,
            $chevDown
        );

        return sprintf(
            '<div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white transition-colors" data-mobile-acc-item="true">%s<div data-mobile-acc-panel="%s" class="hidden flex-col gap-2.5 border-t border-slate-100 bg-slate-50/75 p-2.5">%s</div></div>',
            $btnHtml,
            esc_attr($accKey),
            $panelBody
        );
    }

    /**
     * Render Tabbed Mega Menu inside Mobile Accordion (with scoped inner tabs).
     */
    protected function renderTabbedMobilePanel(int $itemId, array $node, string $layout, array $opts): string {
        $meta = $node['meta'];
        $item = $node['item'];

        if (in_array($layout, ['taxonomy_products', 'taxonomy_projects'], true)) {
            $groups = MenuRegistry::getTaxonomyGroups($layout);
        } else {
            $groups = [];
            foreach ($node['children'] as $childNode) {
                $cItem      = $childNode['item'];
                $cMeta      = $childNode['meta'];
                $autoSource = $cMeta['auto_source'] ?? 'manual';

                if ($autoSource !== 'manual') {
                    $links = MenuRegistry::getAutoTaxonomyChildren($autoSource);
                } else {
                    $links = [];
                    foreach ($childNode['children'] as $grandNode) {
                        $gItem   = $grandNode['item'];
                        $links[] = [
                            'title' => (string) ($gItem->title ?? ''),
                            'url'   => (string) ($gItem->url ?? '#'),
                        ];
                    }
                    if (empty($links)) {
                        $links[] = [
                            'title' => (string) ($cItem->title ?? ''),
                            'url'   => (string) ($cItem->url ?? '#'),
                        ];
                    }
                }

                $groups[] = [
                    'title'        => (string) ($cItem->title ?? ''),
                    'mobile_label' => $cMeta['mobile_label'] ?: (string) ($cItem->title ?? ''),
                    'url'          => (string) ($cItem->url ?? '#'),
                    'grid_cols'    => $cMeta['grid_cols'] ?: '2',
                    'links'        => $links,
                ];
            }
        }

        if (empty($groups)) {
            return '';
        }

        $arrowLeft = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';
        $html      = '';

        if ($opts['show_tabs'] && count($groups) > 1) {
            $scopeKey   = 'mobile-item-' . $itemId;
            $tabsHtml   = '';
            $panelsHtml = '';
            $groupCount = count($groups);
            $isTwoTabs  = ($groupCount === 2);

            foreach ($groups as $idx => $grp) {
                $isFirst = ($idx === 0);
                $tabCls  = $isFirst
                    ? 'border-emerald-600 bg-emerald-700 text-white shadow-2xs hover:bg-emerald-800 hover:text-white'
                    : ($isTwoTabs ? 'border-transparent bg-transparent text-slate-600 hover:text-slate-900' : 'border-slate-200/90 bg-white text-slate-700 hover:border-emerald-200 hover:text-emerald-900');
                if (!$isTwoTabs && $isFirst && $groupCount % 2 === 1) {
                    $tabCls .= ' col-span-2';
                }

                $tabsHtml .= sprintf(
                    '<button type="button" data-mobile-mega-tab="%d" class="truncate rounded-lg border px-2.5 py-2 text-center text-[11px] font-extrabold transition-all cursor-pointer %s">%s</button>',
                    $idx,
                    esc_attr($tabCls),
                    esc_html($grp['mobile_label'])
                );

                $isGrid2   = ($grp['grid_cols'] === '3' || $layout === 'taxonomy_projects');
                $pnlVisCls = $isFirst ? ($isGrid2 ? 'grid grid-cols-2 gap-1.5' : 'space-y-1.5 block') : 'hidden';
                $linksHtml = '';
                foreach ($grp['links'] as $lnk) {
                    if ($isGrid2) {
                        $linksHtml .= sprintf(
                            '<a href="%s" class="truncate rounded-lg border border-slate-200/70 bg-white px-2.5 py-2 text-[11px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800">%s</a>',
                            esc_url($lnk['url']),
                            esc_html($lnk['title'])
                        );
                    } else {
                        $linksHtml .= sprintf(
                            '<a href="%s" class="flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800"><span class="truncate">%s</span>%s</a>',
                            esc_url($lnk['url']),
                            esc_html($lnk['title']),
                            $arrowLeft
                        );
                    }
                }

                $subHeaderHtml = '';
                if (count($grp['links']) > 1 && !empty($grp['url']) && $grp['url'] !== '#') {
                    $subHeaderHtml = sprintf(
                        '<div class="col-span-full flex items-center justify-between px-1 pb-0.5 text-[10.5px]"><span class="font-bold text-slate-500">%s</span><a href="%s" class="font-black text-emerald-700 hover:text-emerald-800">%s ←</a></div>',
                        esc_html($grp['title']),
                        esc_url($grp['url']),
                        esc_html__('مشاهده همه', 'erfansanat')
                    );
                }

                $panelsHtml .= sprintf(
                    '<div data-mobile-mega-panel="%d" data-mobile-panel-grid="%s" class="%s">%s%s</div>',
                    $idx,
                    $isGrid2 ? 'grid' : 'list',
                    esc_attr($pnlVisCls),
                    $subHeaderHtml,
                    $linksHtml
                );
            }

            $tabsWrapCls = $isTwoTabs
                ? 'grid grid-cols-2 gap-1 rounded-xl border border-slate-200/80 bg-white p-1'
                : 'grid grid-cols-2 gap-1.5';

            $html .= sprintf(
                '<div data-mobile-tabs-scope="%s" class="space-y-2.5"><div class="%s">%s</div>%s</div>',
                esc_attr($scopeKey),
                esc_attr($tabsWrapCls),
                $tabsHtml,
                $panelsHtml
            );
        } else {
            foreach ($groups as $grp) {
                $html .= '<div class="space-y-1.5"><div class="flex items-center justify-between px-1 pt-0.5 text-[11px] font-black text-emerald-800"><span>' . esc_html($grp['title']) . '</span></div>';
                foreach ($grp['links'] as $lnk) {
                    $html .= sprintf(
                        '<a href="%s" class="flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800"><span class="truncate">%s</span>%s</a>',
                        esc_url($lnk['url']),
                        esc_html($lnk['title']),
                        $arrowLeft
                    );
                }
                $html .= '</div>';
            }
        }

        if ($opts['show_parent_cta']) {
            $ctaText = $meta['cta2_text'] !== '' ? $meta['cta2_text'] : sprintf(__('مشاهده همه %s', 'erfansanat'), (string) ($item->title ?? ''));
            $ctaUrl  = $meta['cta2_url'] !== '' ? $meta['cta2_url'] : (string) ($item->url ?? '#');
            $html   .= sprintf(
                '<a href="%s" class="flex w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-700 py-2 text-xs font-black text-white"><span>%s</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></a>',
                esc_url($ctaUrl),
                esc_html($ctaText)
            );
        }

        return $html;
    }

    /**
     * Render Featured Cards inside Mobile Accordion.
     */
    protected function renderFeaturedMobilePanel(array $node, array $opts): string {
        $html      = '<div class="space-y-1.5">';
        $arrowLeft = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';

        foreach ($node['children'] as $childNode) {
            $cItem = $childNode['item'];
            $cMeta = $childNode['meta'];
            $icon  = ($opts['show_icons'] && ($cMeta['icon'] ?? 'none') !== 'none')
                ? '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-emerald-100 bg-emerald-50/80 text-emerald-700">' . MenuRegistry::renderIcon($cMeta['icon'], 'h-3.5 w-3.5') . '</span>'
                : '';
            $sub   = $cMeta['subtitle'] !== '' ? $cMeta['subtitle'] : (string) ($cItem->description ?? '');
            $subHtml = ($opts['show_descriptions'] && $sub !== '')
                ? '<span class="mt-0.5 block truncate text-[10px] font-medium text-slate-500">' . esc_html($sub) . '</span>'
                : '';

            $html .= sprintf(
                '<a href="%s" class="flex items-center justify-between gap-2.5 rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800"><span class="flex min-w-0 items-center gap-2.5">%s<span class="min-w-0"><span class="block truncate font-extrabold text-slate-800">%s</span>%s</span></span>%s</a>',
                esc_url((string) ($cItem->url ?? '#')),
                $icon,
                esc_html((string) ($cItem->title ?? '')),
                $subHtml,
                $arrowLeft
            );
        }
        $html .= '</div>';

        $meta = $node['meta'];
        if ($opts['show_parent_cta'] && $meta['promo_cta_text'] !== '') {
            $ctaUrl = $meta['promo_cta_url'] !== '' ? $meta['promo_cta_url'] : (string) ($node['item']->url ?? '#');
            $html  .= sprintf(
                '<a href="%s" class="flex w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-700 py-2 text-xs font-black text-white"><span>%s</span></a>',
                esc_url($ctaUrl),
                esc_html($meta['promo_cta_text'])
            );
        }

        return $html;
    }

    /**
     * Render Compact Dropdown inside Mobile Accordion.
     */
    protected function renderCompactMobilePanel(array $node, array $opts): string {
        $html      = '<div class="space-y-1.5">';
        $arrowLeft = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';

        foreach ($node['children'] as $childNode) {
            $cItem = $childNode['item'];
            $cMeta = $childNode['meta'];
            $icon  = ($opts['show_icons'] && ($cMeta['icon'] ?? 'none') !== 'none')
                ? '<span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">' . MenuRegistry::renderIcon($cMeta['icon'], 'h-3.5 w-3.5') . '</span>'
                : '';

            $html .= sprintf(
                '<a href="%s" class="flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800"><span class="inline-flex items-center gap-2 truncate">%s<span class="truncate">%s</span></span>%s</a>',
                esc_url((string) ($cItem->url ?? '#')),
                $icon,
                esc_html((string) ($cItem->title ?? '')),
                $arrowLeft
            );
        }
        $html .= '</div>';

        $meta = $node['meta'];
        if ($opts['show_parent_cta'] && $meta['cta1_text'] !== '') {
            $ctaUrl = $meta['cta1_url'] !== '' ? $meta['cta1_url'] : (string) ($node['item']->url ?? '#');
            $html  .= sprintf(
                '<a href="%s" class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-emerald-200 bg-white py-2 text-xs font-black text-emerald-800"><span>%s</span></a>',
                esc_url($ctaUrl),
                esc_html($meta['cta1_text'])
            );
        }

        return $html;
    }

    /**
     * Render Columns Grid inside Mobile Accordion.
     */
    protected function renderColumnsMobilePanel(array $node, array $opts): string {
        $html      = '';
        $arrowLeft = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';

        foreach ($node['children'] as $childNode) {
            $cItem = $childNode['item'];
            $html .= '<div class="space-y-1.5"><a href="' . esc_url((string) ($cItem->url ?? '#')) . '" class="block border-b border-emerald-100 px-1 pb-1 text-[11px] font-black text-emerald-800">' . esc_html((string) ($cItem->title ?? '')) . '</a>';
            foreach ($childNode['children'] as $grandNode) {
                $gItem = $grandNode['item'];
                $html .= sprintf(
                    '<a href="%s" class="flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800"><span class="truncate">%s</span>%s</a>',
                    esc_url((string) ($gItem->url ?? '#')),
                    esc_html((string) ($gItem->title ?? '')),
                    $arrowLeft
                );
            }
            $html .= '</div>';
        }
        return $html;
    }
}
