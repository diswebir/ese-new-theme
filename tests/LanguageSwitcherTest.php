<?php
/**
 * #33 slice (g): header language switcher, model 2 «قرص پرچم‌ها» (flag pill).
 *
 * GOAL: three round flags in a pill; the current language is expanded with its name and
 * marked aria-current; English / Arabic link to the mapped twin of THIS page, or — when
 * it is missing or its last check failed — to that language's home with an orange dot and
 * a «صفحه اصلی» hint (never a 404 link). Every link carries hreflang, lang and dir; the
 * flags are configurable (UK/US/globe, SA/AE/globe, or none = language code); placement,
 * mobile and on/off come from the header settings; CSS/JS load only when it is on.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\LanguageMap;
use ErfanSanat\Theme\LanguageMap\Switcher;

$passed = 0;
$failed = 0;
function lsw_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 (g) language switcher (model 2) ===\n";

if (!class_exists(Switcher::class)) {
    lsw_check(false, 'Switcher class exists');
    echo "\nResult: {$passed} passed, {$failed} failed\n";
    exit(1);
}

$root = dirname(__DIR__);
$H    = 'http://ese-new-theme.test/';
function lsw_render(string $variant, string $pos = 'end'): string {
    LanguageMap::resetMemo();
    ob_start();
    if ($variant === 'mobile') {
        do_action('erfansanat_header_mobile_actions');
    } else {
        do_action('erfansanat_header_desktop_actions', $pos);
    }
    return (string) ob_get_clean();
}

lm_post(10, 'product', 'نگین', 'negin', $H . 'product/negin/');
LanguageMap::setUrl('post', 10, 'en', $H . 'en/product/negin/');
LanguageMap::setUrl('post', 10, 'ar', $H . 'ar/product/negin/');
LanguageMap::recordCheck('post', 10, 'ar', $H . 'ar/product/negin/', 404, '');
$GLOBALS['__lm']['qo'] = get_post(10);

// ---- off by default ----
lsw_check(lsw_render('desktop') === '', 'nothing renders while the map / switcher are off');
lm_set_options(['lang_map_enable' => '1']);
lsw_check(lsw_render('desktop') === '', 'the map alone does not show the switcher');
lm_set_options(['lang_switcher_enable' => '1']);

// ---- desktop markup ----
$html = lsw_render('desktop', 'end');
lsw_check(str_contains($html, '<nav') && (bool) preg_match('/<nav[^>]*class="[^"]*es-lsw[^"]*"[^>]*aria-label="زبان سایت"/u', $html), 'a <nav class="es-lsw" aria-label="زبان سایت">', $html);
lsw_check(substr_count($html, '<a ') === 3, 'three language links (فارسی, English, العربية)');
lsw_check((bool) preg_match('/<a[^>]*hreflang="fa"[^>]*aria-current="page"/u', $html) || (bool) preg_match('/<a[^>]*aria-current="page"[^>]*hreflang="fa"/u', $html), 'Persian is the current language (aria-current="page")');
lsw_check(str_contains($html, 'href="' . $H . 'product/negin/"'), 'Persian link is this page');
lsw_check(str_contains($html, 'href="' . $H . 'en/product/negin/"'), 'English links to the mapped twin of this page');
lsw_check(!str_contains($html, 'href="' . $H . 'ar/product/negin/"'), 'the Arabic twin whose last check was 404 is NOT linked');
lsw_check(str_contains($html, 'href="' . $H . 'ar/"'), 'Arabic falls back to the Arabic home instead');
lsw_check(substr_count($html, 'es-lsw__dot') === 1, 'one orange missing-translation dot (Arabic only)');
lsw_check(str_contains($html, 'صفحه اصلی'), 'the fallback link says «صفحه اصلی»');
foreach (['fa' => 'rtl', 'en' => 'ltr', 'ar' => 'rtl'] as $l => $dir) {
    lsw_check((bool) preg_match('/<a[^>]*hreflang="' . $l . '"[^>]*lang="' . $l . '"[^>]*dir="' . $dir . '"/u', $html), "{$l} link has hreflang, lang and dir={$dir}");
}
lsw_check(str_contains($html, '>English<') && str_contains($html, '>العربية<') && str_contains($html, '>فارسی<'), 'each language name in its own script');
lsw_check(str_contains($html, '<svg') && !preg_match('/[\x{1F1E6}-\x{1F1FF}]/u', $html), 'inline SVG flags, no emoji flags');
lsw_check(substr_count($html, '<svg') === 3 && str_contains($html, '#012169') && str_contains($html, '#006c35') && str_contains($html, '#239f40'), 'default flags: IR, UK, SA');
lsw_check(!preg_match('/<script\b/i', $html), 'no inline script');
lsw_check(lsw_render('desktop', 'start') === '', 'position actions_end does not render at the start hook');
// B-17 / B2-8 (decision, round 2): no reserved slot; an inactive flag's name opens as an
// overlay over the neighbouring element, growing away from the container edge.
lsw_check(!str_contains($html, 'es-lsw-slot'), 'B2-8 no reserved slot or sizer around the desktop pill (no empty space at rest)', $html);
lsw_check((bool) preg_match('/<nav[^>]*class="[^"]*es-lsw--grow-start[^"]*"[^>]*data-es-lsw="desktop"/u', $html), 'B2-8 at the end of the actions the overlay grows toward the start (over the neighbouring action)');
lsw_check((bool) preg_match('/<a[^>]*class="[^"]*is-flip[^"]*"[^>]*hreflang="en"/u', $html) && !preg_match('/<a[^>]*class="[^"]*is-flip[^"]*"[^>]*hreflang="(fa|ar)"/u', $html), 'B2-8 an item whose dir differs from the page (English on an RTL site) is marked, so the overlay opens on the same side');

// ---- flags configurable ----
lm_set_options(['lang_switcher_flag_en' => 'us', 'lang_switcher_flag_ar' => 'globe', 'lang_switcher_flag_fa' => 'none']);
$html = lsw_render('desktop');
lsw_check(str_contains($html, '#B22234') && str_contains($html, '#475569'), 'US and globe flags when chosen');
lsw_check((bool) preg_match('/es-lsw__code[^>]*>FA</u', $html) && substr_count($html, '<svg') === 2, '"none" shows the language code instead of a flag');
lm_set_options(['lang_switcher_flag_en' => 'ae']);
$html = lsw_render('desktop');
lsw_check(str_contains($html, '#012169'), 'an invalid flag choice falls back to the default (UK for English)');
lm_set_options(['lang_switcher_flag_en' => 'gb', 'lang_switcher_flag_ar' => 'sa', 'lang_switcher_flag_fa' => 'ir']);

// ---- position + mobile ----
lm_set_options(['lang_switcher_position' => 'actions_start']);
lsw_check(lsw_render('desktop', 'end') === '' && lsw_render('desktop', 'start') !== '', 'position actions_start renders at the start hook only');
lsw_check(str_contains(lsw_render('desktop', 'start'), 'es-lsw--grow-end'), 'B2-8 at the start of the actions the overlay grows toward the end (away from the nav edge)');
$mob = lsw_render('mobile');
lsw_check(str_contains($mob, 'es-lsw--sm') && substr_count($mob, '<a ') === 3, 'mobile variant (compact) renders next to the menu button');
lsw_check(str_contains($mob, 'es-lsw--grow-start'), 'B2-7 the tablet bar pill opens names as an overlay too (toward the other bar actions)');
// B-3: below ~540px the switcher moves from the bar into the mobile menu drawer
LanguageMap::resetMemo();
ob_start();
do_action('erfansanat_mobile_menu_top');
$drw = (string) ob_get_clean();
lsw_check(str_contains($drw, 'es-lsw-drawer') && str_contains($drw, 'data-es-lsw="drawer"') && substr_count($drw, '<a ') === 3, 'B-3 drawer variant renders at the top of the mobile menu', $drw);
lsw_check(str_contains($drw, '>English<') && str_contains($drw, '>العربية<') && str_contains($drw, '>فارسی<'), 'B-3 the drawer variant shows the full language names (touch, full width)');
lsw_check(str_contains($drw, 'es-lsw__dot'), 'B-3 the drawer variant keeps the missing-translation dot');
lm_set_options(['lang_switcher_mobile' => '0']);
lsw_check(lsw_render('mobile') === '', 'mobile switcher can be turned off');
ob_start();
do_action('erfansanat_mobile_menu_top');
lsw_check((string) ob_get_clean() === '', 'B-3 turning the mobile switcher off removes the drawer variant too');
lm_set_options(['lang_switcher_mobile' => '1', 'lang_switcher_position' => 'actions_end']);

// ---- unmapped page ----
$GLOBALS['__lm']['qo'] = null;
$html = lsw_render('desktop');
lsw_check(str_contains($html, 'href="' . $H . 'en/"') && str_contains($html, 'href="' . $H . 'ar/"') && substr_count($html, 'es-lsw__dot') === 2, 'a page without a map row → both language homes with dots');
$GLOBALS['__lm']['qo'] = get_post(10);

// ---- header hooks ----
$header = (string) file_get_contents($root . '/template-parts/header/site-header.php');
lsw_check(str_contains($header, "do_action('erfansanat_header_desktop_actions', 'start')") && str_contains($header, "do_action('erfansanat_header_desktop_actions', 'end')"), 'site-header.php exposes start/end desktop action hooks');
lsw_check((bool) preg_match("/do_action\('erfansanat_header_mobile_actions'\);\s*\?>\s*<button type=\"button\" data-mobile-toggle/", $header), 'mobile hook sits right before the menu button');
lsw_check((bool) preg_match('/data-mobile-drawer-header=.*?<\/div>\s*<\?php\s+do_action\(\'erfansanat_mobile_menu_top\'\);/s', $header), 'B-3 site-header.php exposes erfansanat_mobile_menu_top right after the drawer header');
$css0 = (string) @file_get_contents($root . '/assets/css/lang-switcher.css');
lsw_check((bool) preg_match('/@media\s*\(max-width:\s*539\.98px\)\s*\{[^@]*\.es-lsw--mobile\s*\{\s*display:\s*none/s', $css0), 'B-3 below 540px the bar pill is hidden (the drawer carries it)');

// ---- assets ----
$GLOBALS['__es_scripts'] = [];
$GLOBALS['__es_styles']  = [];
Switcher::enqueue();
lsw_check(isset($GLOBALS['__es_styles']['es-lang-switcher'], $GLOBALS['__es_scripts']['es-lang-switcher']), 'CSS/JS enqueued while the switcher is on');
lm_set_options(['lang_switcher_enable' => '0']);
$GLOBALS['__es_scripts'] = [];
$GLOBALS['__es_styles']  = [];
Switcher::enqueue();
lsw_check(!isset($GLOBALS['__es_styles']['es-lang-switcher']) && !isset($GLOBALS['__es_scripts']['es-lang-switcher']), 'nothing loads while it is off');

$css = (string) @file_get_contents($root . '/assets/css/lang-switcher.css');
$js  = (string) @file_get_contents($root . '/assets/js/lang-switcher.js');
lsw_check($css !== '' && is_file($root . '/assets/css/lang-switcher.min.css'), 'lang-switcher.css (+ .min) exists');
lsw_check($js !== '' && is_file($root . '/assets/js/lang-switcher.min.js'), 'lang-switcher.js (+ .min) exists');
lsw_check(str_contains($css, 'prefers-reduced-motion'), 'CSS turns motion off for prefers-reduced-motion');
lsw_check(str_contains($css, ':focus-visible') && str_contains($css, '(hover: hover)') || str_contains($css, '(hover:hover)'), 'other flags show their name on hover (hover devices) and on keyboard focus');
lsw_check(!str_contains($css, 'es-lsw-slot'), 'B2-8 no reserved-slot CSS is left');
lsw_check(!preg_match('/(?<![-\w])(margin|padding)-(left|right)\s*:|(?<![-\w])(left|right)\s*:/', $css), 'RTL-safe: logical properties only (no left/right)');
lsw_check(str_contains($js, "'ArrowLeft'") && str_contains($js, "'Home'") && str_contains($js, "'End'"), 'JS: arrow keys and Home/End move between the three links');
lsw_check(!preg_match('/console\.log/', $js), 'no console.log');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
