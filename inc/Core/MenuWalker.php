<?php
/**
 * Tailwind-class walker for the live header / mobile drawer.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

defined('ABSPATH') || exit;

final class MenuWalker extends \Walker_Nav_Menu
{
    private static function variant(mixed $args): string
    {
        if (is_object($args) && isset($args->esp_variant)) {
            return (string) $args->esp_variant;
        }
        if (is_array($args) && isset($args['esp_variant'])) {
            return (string) $args['esp_variant'];
        }

        return 'desktop';
    }

    /**
     * @param mixed $args
     */
    public function start_lvl(&$output, $depth = 0, $args = null): void
    {
        unset($depth);
        if (self::variant($args) === 'mobile') {
            $output .= '<div class="mt-1 space-y-1 pr-1">';

            return;
        }

        $output .= '<div class="esp-drop invisible absolute top-[calc(100%-2px)] right-0 z-50 min-w-[15rem] rounded-2xl border border-emerald-100 bg-white p-2 opacity-0 shadow-xl transition group-hover:visible group-hover:opacity-100">';
    }

    /**
     * @param mixed $args
     */
    public function end_lvl(&$output, $depth = 0, $args = null): void
    {
        unset($depth, $args);
        $output .= '</div>';
    }

    /**
     * @param \WP_Post $data_object
     * @param mixed    $args
     */
    public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0): void
    {
        unset($current_object_id);
        $item   = $data_object;
        $title  = apply_filters('the_title', $item->title, $item->ID);
        $url    = isset($item->url) ? (string) $item->url : '';
        $classes = is_array($item->classes) ? $item->classes : [];
        $hasKids = in_array('menu-item-has-children', $classes, true);
        $current = in_array('current-menu-item', $classes, true)
            || in_array('current-menu-ancestor', $classes, true);
        $variant = self::variant($args);

        $atts = '';
        if (!empty($item->target)) {
            $atts .= ' target="' . esc_attr((string) $item->target) . '"';
            if ((string) $item->target === '_blank') {
                $atts .= ' rel="noopener"';
            }
        }
        if (!empty($item->attr_title)) {
            $atts .= ' title="' . esc_attr((string) $item->attr_title) . '"';
        }

        if ($variant === 'mobile') {
            $cls = $current
                ? 'flex items-center justify-between rounded-xl border px-3.5 py-3 text-xs font-black transition-colors border-emerald-200 bg-emerald-50 text-emerald-900'
                : 'flex items-center justify-between rounded-xl border px-3.5 py-3 text-xs font-black transition-colors border-slate-200/80 bg-white text-slate-900 hover:bg-slate-50';
            if ($depth > 0) {
                $cls = 'flex items-center justify-between rounded-lg bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 hover:text-emerald-800';
            }
            $output .= '<a href="' . esc_url($url) . '" class="' . esc_attr($cls) . '"' . $atts . '><span>' . esc_html($title) . '</span></a>';

            return;
        }

        if ($depth === 0 && $hasKids) {
            $cls = $current
                ? 'inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap bg-emerald-50 text-emerald-800'
                : 'inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700';
            $output .= '<div class="group relative">';
            $output .= '<a href="' . esc_url($url) . '" class="' . esc_attr($cls) . '"' . $atts . '><span>' . esc_html($title) . '</span></a>';

            return;
        }

        if ($depth === 0) {
            $cls = $current
                ? 'rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap bg-emerald-50 text-emerald-800'
                : 'rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700';
            $output .= '<a href="' . esc_url($url) . '" class="' . esc_attr($cls) . '"' . $atts . '>' . esc_html($title) . '</a>';

            return;
        }

        $output .= '<a href="' . esc_url($url) . '" class="block rounded-xl px-3 py-2 text-[13px] font-bold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"' . $atts . '>' . esc_html($title) . '</a>';
    }

    /**
     * @param \WP_Post $data_object
     * @param mixed    $args
     */
    public function end_el(&$output, $data_object, $depth = 0, $args = null): void
    {
        $classes = is_array($data_object->classes) ? $data_object->classes : [];
        if ($depth === 0 && in_array('menu-item-has-children', $classes, true) && self::variant($args) !== 'mobile') {
            $output .= '</div>';
        }
    }
}
