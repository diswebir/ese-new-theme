<?php
/**
 * Mega Menu Walker for Desktop Header.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class MegaMenuWalker extends \Walker_Nav_Menu {

    /**
     * ID of the current parent menu item with children.
     *
     * @var int
     */
    protected int $currentParentId = 0;

    /**
     * Starts the list before the elements are added.
     *
     * @param string   $output Used to append additional content (passed by reference).
     * @param int      $depth  Depth of menu item.
     * @param stdClass $args   An object of wp_nav_menu() arguments.
     */
    public function start_lvl(&$output, $depth = 0, $args = null): void {
        $indent = str_repeat("\t", $depth);
        if ($depth === 0) {
            $panelKey = $this->currentParentId > 0 ? "item-{$this->currentParentId}" : 'menu';
            $output .= "\n{$indent}<div class=\"absolute inset-x-4 top-full z-50 mx-auto max-w-[780px] pt-2.5 transition-all duration-200 lg:inset-x-8 invisible translate-y-1 opacity-0 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100\" data-desktop-mega-panel=\"{$panelKey}\">\n";
            $output .= "{$indent}\t<div class=\"overflow-hidden rounded-3xl border border-slate-200/90 bg-white p-4 shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]\">\n";
            $output .= "{$indent}\t\t<ul class=\"grid grid-cols-2 gap-2\">\n";
        } else {
            $output .= "\n{$indent}<ul class=\"space-y-1.5 pt-2\">\n";
        }
    }

    /**
     * Ends the list of after the elements are added.
     *
     * @param string   $output Used to append additional content (passed by reference).
     * @param int      $depth  Depth of menu item.
     * @param stdClass $args   An object of wp_nav_menu() arguments.
     */
    public function end_lvl(&$output, $depth = 0, $args = null): void {
        $indent = str_repeat("\t", $depth);
        if ($depth === 0) {
            $output .= "{$indent}\t\t</ul>\n";
            $output .= "{$indent}\t</div>\n";
            $output .= "{$indent}</div>\n";
        } else {
            $output .= "{$indent}</ul>\n";
        }
    }

    /**
     * Starts the element output.
     *
     * @param string   $output            Used to append additional content (passed by reference).
     * @param WP_Post  $data_object       Menu item data object.
     * @param int      $depth              Depth of menu item.
     * @param stdClass $args               An object of wp_nav_menu() arguments.
     * @param int      $current_object_id Optional. ID of the current menu item. Default 0.
     */
    public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0): void {
        $indent = ($depth) ? str_repeat("\t", $depth) : '';
        $item = $data_object;

        $hasChildren = in_array('menu-item-has-children', $item->classes ?? [], true);
        $isCurrent   = in_array('current-menu-item', $item->classes ?? [], true) || in_array('current_page_item', $item->classes ?? [], true);

        if ($depth === 0) {
            if ($hasChildren) {
                $this->currentParentId = (int) $item->ID;
                $output .= "\n{$indent}<div class=\"group static\" data-mega-menu=\"true\">\n";
                $output .= "{$indent}\t<button type=\"button\" data-desktop-mega-trigger=\"item-{$item->ID}\" aria-expanded=\"false\" class=\"inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700\">\n";
                $output .= "{$indent}\t\t<span>" . esc_html($item->title) . "</span>\n";
                $output .= "{$indent}\t\t<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-chevron-down h-3.5 w-3.5 transition-transform duration-200 group-hover:rotate-180 text-slate-400\" aria-hidden=\"true\"><path d=\"m6 9 6 6 6-6\"></path></svg>\n";
                $output .= "{$indent}\t</button>\n";
            } else {
                $activeClass = $isCurrent ? 'bg-emerald-50 text-emerald-800' : 'text-slate-700 hover:bg-slate-50 hover:text-emerald-700';
                $output .= "\n{$indent}<a href=\"" . esc_url($item->url) . "\" class=\"rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap {$activeClass}\">\n";
                $output .= "{$indent}\t" . esc_html($item->title) . "\n";
                $output .= "{$indent}</a>\n";
            }
        } else {
            $output .= "{$indent}<li class=\"min-w-0\">\n";
            $output .= "{$indent}\t<a href=\"" . esc_url($item->url) . "\" class=\"group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950\">\n";
            $output .= "{$indent}\t\t<span class=\"truncate\">" . esc_html($item->title) . "</span>\n";
            $output .= "{$indent}\t\t<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700\" aria-hidden=\"true\"><path d=\"m12 19-7-7 7-7\"></path><path d=\"M19 12H5\"></path></svg>\n";
            $output .= "{$indent}\t</a>\n";
        }
    }

    /**
     * Ends the element output.
     *
     * @param string   $output      Used to append additional content (passed by reference).
     * @param WP_Post  $data_object Menu item data object.
     * @param int      $depth        Depth of menu item.
     * @param stdClass $args         An object of wp_nav_menu() arguments.
     */
    public function end_el(&$output, $data_object, $depth = 0, $args = null): void {
        $hasChildren = in_array('menu-item-has-children', $data_object->classes ?? [], true);
        if ($depth === 0) {
            if ($hasChildren) {
                $output .= "</div>\n";
            }
        } else {
            $output .= "</li>\n";
        }
    }
}
