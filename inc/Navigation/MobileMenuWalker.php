<?php
/**
 * Mobile Off-Canvas Menu Walker with Accordions.
 *
 * @package ErfanSanat\Theme\Navigation
 */

namespace ErfanSanat\Theme\Navigation;

defined('ABSPATH') || exit;

class MobileMenuWalker extends \Walker_Nav_Menu {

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
            $panelKey = $this->currentParentId > 0 ? "menu-item-{$this->currentParentId}" : 'menu';
            $output .= "\n{$indent}<div data-mobile-acc-panel=\"{$panelKey}\" class=\"hidden flex-col gap-2 border-t border-slate-100 bg-slate-50/50 p-2.5 space-y-1\">\n";
        } else {
            $output .= "\n{$indent}<div class=\"space-y-1 pr-3\">\n";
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
        $output .= "{$indent}</div>\n";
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
                $output .= "\n{$indent}<div class=\"overflow-hidden rounded-xl border border-slate-200/80 bg-white mb-2\">\n";
                $output .= "{$indent}\t<button type=\"button\" data-mobile-acc-btn=\"menu-item-{$item->ID}\" aria-expanded=\"false\" class=\"flex w-full items-center justify-between px-3.5 py-3 text-right cursor-pointer hover:bg-slate-50\">\n";
                $output .= "{$indent}\t\t<span class=\"text-xs font-black text-slate-900\">" . esc_html($item->title) . "</span>\n";
                $output .= "{$indent}\t\t<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-chevron-down h-4 w-4 text-slate-500 transition-transform duration-200\" aria-hidden=\"true\" data-mobile-acc-icon=\"true\"><path d=\"m6 9 6 6 6-6\"></path></svg>\n";
                $output .= "{$indent}\t</button>\n";
            } else {
                $activeClass = $isCurrent ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-slate-200/80 bg-white text-slate-900 hover:bg-slate-50';
                $output .= "\n{$indent}<a href=\"" . esc_url($item->url) . "\" class=\"flex items-center justify-between rounded-xl border px-3.5 py-3 text-xs font-black transition-colors mb-2 {$activeClass}\">\n";
                $output .= "{$indent}\t<span>" . esc_html($item->title) . "</span>\n";
                $output .= "{$indent}\t<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-arrow-left h-3.5 w-3.5 text-emerald-700\" aria-hidden=\"true\"><path d=\"m12 19-7-7 7-7\"></path><path d=\"M19 12H5\"></path></svg>\n";
                $output .= "{$indent}</a>\n";
            }
        } else {
            $output .= "{$indent}<a href=\"" . esc_url($item->url) . "\" class=\"flex items-center justify-between rounded-lg bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 hover:text-emerald-800\">\n";
            $output .= "{$indent}\t<span class=\"truncate\">" . esc_html($item->title) . "</span>\n";
            $output .= "{$indent}\t<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300\" aria-hidden=\"true\"><path d=\"m12 19-7-7 7-7\"></path><path d=\"M19 12H5\"></path></svg>\n";
            $output .= "{$indent}</a>\n";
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
        if ($depth === 0 && $hasChildren) {
            $output .= "</div>\n";
        }
    }
}
