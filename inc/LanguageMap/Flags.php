<?php
/**
 * Inline SVG flags from the approved mockup (#33). No emoji flags: Windows does not
 * render them. Flags are decorative; the language name always sits next to them.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

final class Flags {

    public const CODES = ['ir', 'gb', 'us', 'sa', 'ae', 'globe'];

    private static int $seq = 0;

    /**
     * Inner drawing of a 60×40 flag. $id makes clipPath ids unique per instance.
     */
    public static function body(string $code, string $id = ''): string {
        // namespaced: the admin sprite shares wp-admin with other plugins' ids (B-22)
        $uk  = 'es-lm-ukc' . $id;
        $ukd = 'es-lm-ukd' . $id;
        switch ($code) {
            case 'ir':
                return '<rect width="60" height="40" fill="#fff"/><rect width="60" height="13.4" fill="#239f40"/><rect y="26.6" width="60" height="13.4" fill="#da0000"/>'
                    . '<path d="M0 12.6H60M0 27.4H60" stroke="#fff" stroke-width=".9" stroke-dasharray="1.3 1.1" opacity=".9"/>'
                    . '<g fill="none" stroke="#da0000" stroke-width="1.35" stroke-linecap="round"><path d="M30 14.2V25.6"/><path d="M28 15.3c-2.6 1.9-2.6 6.6 0 8.6M32 15.3c2.6 1.9 2.6 6.6 0 8.6"/><path d="M26.2 14.8c-4 2.3-4 8.6 0 10.9M33.8 14.8c4 2.3 4 8.6 0 10.9"/><path d="M28.3 25.6h3.4"/></g>';
            case 'gb':
                return '<defs><clipPath id="' . $uk . '"><rect width="60" height="40"/></clipPath><clipPath id="' . $ukd . '"><path d="M30 20h30v20zv20H0zH0V0zV0h30z"/></clipPath></defs>'
                    . '<g clip-path="url(#' . $uk . ')"><rect width="60" height="40" fill="#012169"/><path d="M0 0L60 40M60 0L0 40" stroke="#fff" stroke-width="8"/>'
                    . '<path d="M0 0L60 40M60 0L0 40" stroke="#C8102E" stroke-width="4.4" clip-path="url(#' . $ukd . ')"/>'
                    . '<path d="M30 0V40M0 20H60" stroke="#fff" stroke-width="13"/><path d="M30 0V40M0 20H60" stroke="#C8102E" stroke-width="7.8"/></g>';
            case 'us':
                return '<rect width="60" height="40" fill="#fff"/><path d="M0 1.54h60M0 7.7h60M0 13.85h60M0 20h60M0 26.15h60M0 32.3h60M0 38.46h60" stroke="#B22234" stroke-width="3.08"/><rect width="26" height="21.5" fill="#3C3B6E"/>';
            case 'sa':
                return '<rect width="60" height="40" fill="#006c35"/><g fill="none" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M16 16.5c2-2.6 3.6 1.6 5.6-.6s3.4 1.8 5.6-.4 3.2 1.6 5.4-.4 3.4 1.6 5.4-.3 3 1.4 4.4-.4"/><path d="M19.5 15.6V11M25 15.5V10.4M30.6 15.4V11.2M36 15.6V10.6M41 15.8V11.4"/>'
                    . '<path d="M22 12.4c1 .9 1.8.9 2.4 0M33 12.2c.9.9 1.7.9 2.3 0"/></g><path d="M15 25.3l3.6-1.3H41v2.6H18.6z" fill="#fff"/>'
                    . '<path d="M41 22.6v4.8" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/><path d="M41.5 25.3h4.2" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>';
            case 'ae':
                return '<rect width="60" height="40" fill="#fff"/><rect width="60" height="13.4" fill="#00732f"/><rect y="26.6" width="60" height="13.4" fill="#000"/><rect width="16" height="40" fill="#ff0000"/>';
            case 'globe':
                return '<rect width="60" height="40" fill="#e2e8f0"/><g fill="none" stroke="#475569" stroke-width="1.6"><circle cx="30" cy="20" r="11"/><path d="M19 20h22M30 9c3.5 3 5 6.7 5 11s-1.5 8-5 11c-3.5-3-5-6.7-5-11s1.5-8 5-11z"/></g>';
            default:
                return '';
        }
    }

    /**
     * A standalone inline <svg> (for the front-end switcher). Empty for "none"/unknown.
     */
    public static function inline(string $code): string {
        if (!in_array($code, self::CODES, true)) {
            return '';
        }
        self::$seq++;
        return '<svg viewBox="0 0 60 40" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">'
            . self::body($code, (string) self::$seq) . '</svg>';
    }

    /**
     * <g id="es-lm-f-xx"> definitions for an admin <use href="#es-lm-f-xx"> sprite.
     */
    public static function spriteDefs(): string {
        $out = '';
        foreach (self::CODES as $code) {
            $out .= '<g id="es-lm-f-' . $code . '">' . self::body($code, '-s') . '</g>';
        }
        return $out;
    }
}
