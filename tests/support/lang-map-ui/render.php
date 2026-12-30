<?php
/**
 * Renders the language-map admin screen or the site header (with the switcher) into a
 * standalone HTML file for the browser tests (#33 UI). CLI only.
 *
 *   php render.php admin  <out.html> [enabled=1]
 *   php render.php header <out.html> [switcher=1] [position=actions_end|actions_start]
 *
 * Assets are linked with file:// URLs (not inlined) so relative font URLs resolve as in
 * production. The admin page is wrapped in WordPress core's forms-rtl.min.css (vendored
 * copy, GPL-2.0-or-later, from WordPress core wp-admin/css) so conflicts with core form
 * styles show up, plus a fake admin bar and menu.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$mode = $argv[1] ?? 'admin';
$out  = $argv[2] ?? '/tmp/lm-ui.html';
$flag = ($argv[3] ?? '1') === '1';
$root = dirname(__DIR__, 3);

require $root . '/tests/support-lang-map-shims.php';
if (!function_exists('admin_url')) {
    function admin_url($path = '', $scheme = 'admin') { return 'http://ese-new-theme.test/wp-admin/' . ltrim((string) $path, '/'); }
}
require $root . '/tests/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\AdminPage;
use ErfanSanat\Theme\LanguageMap\LanguageMap;

$file = static fn(string $rel): string => 'file://' . $root . '/' . ltrim($rel, '/');

if ($mode === 'admin') {
    $GLOBALS['__lm']['caps'] = ['manage_options' => true];
    lm_set_options(['lang_map_enable' => $flag ? '1' : '0']);
    ob_start();
    (new AdminPage())->render();
    $html = (string) ob_get_clean();
    $cfg            = AdminPage::clientConfig();
    $cfg['ajaxUrl'] = 'http://ese-new-theme.test/wp-admin/admin-ajax.php';
    $doc = '<!doctype html><html dir="rtl" lang="fa-IR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<link rel="stylesheet" href="' . $file('tests/support/lang-map-ui/wp-forms-rtl.min.css') . '">'
        . '<style>body{--wp-admin-theme-color:#2271b1;background:#f0f0f1;margin:0;padding-top:32px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Tahoma,sans-serif;font-size:13px}'
        . '#fakebar{position:fixed;top:0;inset-inline:0;height:32px;background:#1d2327;z-index:99}#fakemenu{position:fixed;top:32px;bottom:0;right:0;width:160px;background:#1d2327}'
        . '#wpcontent{margin-right:160px;padding-right:20px;padding-left:20px}'
        . '@media(max-width:782px){body{padding-top:46px}#fakebar{height:46px}#fakemenu{display:none}#wpcontent{margin-right:0;padding-right:10px;padding-left:10px}}</style>'
        . str_replace(get_template_directory_uri() . '/', $file(''), method_exists(AdminPage::class, 'fontPreloadTag') ? AdminPage::fontPreloadTag() : '')
        . '<link rel="stylesheet" href="' . $file('assets/css/admin-lang-map.css') . '"></head>'
        . '<body class="wp-admin rtl wp-core-ui"><div id="fakebar"></div><div id="fakemenu"></div><div id="wpwrap"><div id="wpcontent"><div id="wpbody"><div id="wpbody-content">'
        . $html . '</div></div></div></div>'
        . '<script>window.esLangMap=' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';</script>'
        . '<script src="' . $file('assets/js/admin-lang-map.js') . '"></script></body></html>';
    file_put_contents($out, $doc);
    exit(0);
}

// header with the switcher on a product page: en mapped, ar mapped but 404 (fallback)
$H = 'http://ese-new-theme.test/';
lm_post(10, 'product', 'چراغ پارکی مدل نگین', 'negin', $H . 'product/negin/');
LanguageMap::setUrl('post', 10, 'en', $H . 'en/product/negin/');
LanguageMap::setUrl('post', 10, 'ar', $H . 'ar/product/negin/');
LanguageMap::recordCheck('post', 10, 'ar', $H . 'ar/product/negin/', 404, '');
$GLOBALS['__lm']['qo'] = get_post(10);
lm_set_options(['lang_map_enable' => '1', 'lang_switcher_enable' => $flag ? '1' : '0', 'lang_switcher_mobile' => '1', 'lang_switcher_position' => ($argv[4] ?? '') === 'actions_start' ? 'actions_start' : 'actions_end']);
ob_start();
include $root . '/template-parts/header/site-header.php';
$frag = (string) ob_get_clean();
$doc  = '<!doctype html><html lang="fa-IR" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<link rel="stylesheet" href="' . $file('assets/css/styles.css') . '">'
    . '<link rel="stylesheet" href="' . $file('assets/css/theme-components.css') . '">'
    . '<link rel="stylesheet" href="' . $file('assets/css/lang-switcher.css') . '">'
    . '<style>@font-face{font-family:Vazirmatn;src:url(' . $file('assets/fonts/vazirmatn-arabic.woff2') . ')}@font-face{font-family:Vazirmatn;src:url(' . $file('assets/fonts/vazirmatn-latin.woff2') . ');unicode-range:U+0000-00FF}'
    . 'body{font-family:Vazirmatn,sans-serif;margin:0;background:#fff}</style></head><body class="rtl">'
    . $frag . '<main style="height:600px;background:#f8fafc;padding:40px">محتوا</main>'
    . '<script src="' . $file('assets/js/lang-switcher.js') . '"></script></body></html>';
file_put_contents($out, $doc);
exit(0);
