<?php
/**
 * Header language switcher, model 2 «قرص پرچم‌ها» (#33).
 *
 * Rendered server-side into the header through hooks in template-parts/header/site-header.php
 * (works with full-page caching); assets load only while the switcher is enabled.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

use ErfanSanat\Theme\Admin\ThemeOptions;

defined('ABSPATH') || exit;

final class Switcher {

    public const HANDLE = 'es-lang-switcher';

    public static function init(): void {
        add_action('erfansanat_header_desktop_actions', [self::class, 'renderDesktop'], 10, 1);
        add_action('erfansanat_header_mobile_actions', [self::class, 'renderMobile'], 10, 0);
        add_action('erfansanat_mobile_menu_top', [self::class, 'renderDrawer'], 10, 0);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function renderDesktop(string $position = 'end'): void {
        if (!Settings::switcherEnabled()) {
            return;
        }
        $want = Settings::switcherPosition() === 'actions_start' ? 'start' : 'end';
        if ($position !== $want) {
            return;
        }
        self::render('desktop', $position);
    }

    public static function renderMobile(): void {
        if (!Settings::switcherEnabled() || !Settings::switcherMobile()) {
            return;
        }
        self::render('mobile');
    }

    /**
     * Narrow phones (< 540px): the bar has no room next to the brand, search, account and
     * cart, so the switcher is shown at the top of the mobile menu drawer instead (B-3).
     * CSS shows exactly one of the two (bar pill ≥ 540px, drawer < 540px).
     */
    public static function renderDrawer(): void {
        if (!Settings::switcherEnabled() || !Settings::switcherMobile()) {
            return;
        }
        self::render('drawer');
    }

    public static function enqueue(): void {
        if (!Settings::switcherEnabled()) {
            return;
        }
        $ver = defined('ERFAN_SANAT_VERSION') ? (string) ERFAN_SANAT_VERSION : '1';
        $css = ThemeOptions::resolveAdminAsset('assets/css/lang-switcher.css', $ver);
        $js  = ThemeOptions::resolveAdminAsset('assets/js/lang-switcher.js', $ver);
        wp_enqueue_style(self::HANDLE, $css['uri'], [], $css['ver']);
        wp_enqueue_script(self::HANDLE, $js['uri'], [], $js['ver'], true);
    }

    /**
     * The three links of the switcher for the current request.
     *
     * @return list<array<string, mixed>>
     */
    public static function items(): array {
        $row     = LanguageMap::resolveCurrent();
        $targets = LanguageMap::targetsFor($row);
        $faUrl   = $row !== null ? LanguageMap::faUrl($row[0], $row[1]) : self::currentUrl();
        $langs   = [
            'fa' => [
                'name'  => __('فارسی', 'erfansanat'),
                /* translators: one- or two-letter label for Persian in the compact mobile language switcher. */
                'short' => _x('فا', 'short language label in mobile switcher', 'erfansanat'),
                'code'  => 'FA',
                'dir'   => 'rtl',
            ],
            'en' => ['name' => 'English', 'short' => 'EN', 'code' => 'EN', 'dir' => 'ltr'],
            'ar' => [
                'name'  => __('العربية', 'erfansanat'),
                /* translators: one-letter label for Arabic in the compact mobile language switcher. */
                'short' => _x('ع', 'short language label in mobile switcher', 'erfansanat'),
                'code'  => 'AR',
                'dir'   => 'rtl',
            ],
        ];
        $items = [];
        foreach ($langs as $lang => $def) {
            $t       = $lang === 'fa' ? ['url' => $faUrl !== '' ? $faUrl : home_url('/'), 'fallback' => false, 'reason' => ''] : $targets[$lang];
            $items[] = $def + [
                'lang'     => $lang,
                'url'      => (string) $t['url'],
                'current'  => $lang === 'fa',
                'fallback' => (bool) $t['fallback'],
                'reason'   => (string) $t['reason'],
                'flag'     => Settings::flag($lang),
            ];
        }
        return $items;
    }

    private static function render(string $variant, string $anchor = 'end'): void {
        get_template_part('template-parts/header/lang-switcher', null, [
            'variant' => $variant,
            'anchor'  => $anchor === 'start' ? 'start' : 'end',
            'items'   => self::items(),
        ]);
    }

    private static function currentUrl(): string {
        global $wp;
        $req = is_object($wp) && isset($wp->request) ? trim((string) $wp->request, '/') : '';
        return home_url($req !== '' ? '/' . $req . '/' : '/');
    }
}
