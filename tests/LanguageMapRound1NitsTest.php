<?php
/**
 * #33 audit round 1, nits B-21..B-24 of the language map.
 *
 * GOAL: translators get context for every placeholder string and every short / ambiguous
 * label of the language map and the header switcher (B-21, carried into the .pot as «#.»
 * comments); the admin screen's sprite ids cannot collide with other plugins' ids in
 * wp-admin (B-22); the type filter uses the mockup's plural segment labels (B-23); the
 * page-size options are localised numbers, not hard-coded Persian digits (B-24).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

$passed = 0;
$failed = 0;
function lmn_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 round 1 nits (B-21..B-24) ===\n";

$root    = dirname(__DIR__);
$sources = array_merge(glob($root . '/inc/LanguageMap/*.php') ?: [], [$root . '/template-parts/header/lang-switcher.php']);

// ---- B-21: translator comments ----
$missing = [];
foreach ($sources as $file) {
    $lines = file($file) ?: [];
    foreach ($lines as $n => $line) {
        if (!preg_match('/\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e|_x|_n)\(\s*\'([^\']*)\'/u', $line, $m)) {
            continue;
        }
        if (!preg_match('/%(?:\d+\$)?[sd]/', $m[1])) {
            continue;
        }
        $ctx = $line . ($lines[$n - 1] ?? '');
        if (!str_contains($ctx, 'translators:')) {
            $missing[] = basename($file) . ':' . ($n + 1) . ' ' . $m[1];
        }
    }
}
lmn_check($missing === [], 'B-21 every placeholder string of the language map has a /* translators: */ comment right above it', count($missing) . " missing:\n  " . implode("\n  ", array_slice($missing, 0, 12)));

$sw = (string) file_get_contents($root . '/inc/LanguageMap/Switcher.php');
lmn_check((bool) preg_match("/_x\\('فا',\\s*'[^']+',\\s*'erfansanat'\\)/u", $sw) && (bool) preg_match("/_x\\('ع',\\s*'[^']+',\\s*'erfansanat'\\)/u", $sw), 'B-21 the short switcher labels «فا» / «ع» carry a translator context (_x)');
$ap = (string) file_get_contents($root . '/inc/LanguageMap/AdminPage.php');
lmn_check((bool) preg_match("/_x\\('۲۰۰',\\s*'[^']+',\\s*'erfansanat'\\)/u", $ap) && (bool) preg_match("/_x\\('\\+ افزودن لینک',\\s*'[^']+',\\s*'erfansanat'\\)/u", $ap), 'B-21 the ambiguous admin labels «۲۰۰» / «+ افزودن لینک» carry a translator context (_x)');

$tmpPot = sys_get_temp_dir() . '/lmn-' . getmypid() . '.pot';
$o    = [];
$code = 1;
if (str_contains((string) file_get_contents($root . '/scripts/make-pot.php'), '--out=')) { // never overwrite the real .pot from a test
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/scripts/make-pot.php') . ' --out=' . escapeshellarg($tmpPot) . ' 2>&1', $o, $code);
}
$pot = (string) @file_get_contents($tmpPot);
@unlink($tmpPot);
lmn_check($code === 0 && $pot !== '', 'B-21 make-pot.php can write to another path (--out=) for checks', implode("\n", $o));
lmn_check((bool) preg_match('/#\. translators: [^\n]+\n#: inc\/LanguageMap\/AdminPage\.php:\d+[^\n]*\nmsgid "%1\$s: %2\$s سالم، /u', $pot), 'B-21 the .pot carries the translator comment for langBarAria («#.» line)');
lmn_check((bool) preg_match('/#\. translators: [^\n]+\n#: [^\n]+\nmsgctxt "[^"]+"\nmsgid "فا"/u', $pot), 'B-21 the .pot carries context and comment for «فا»');
$real = (string) @file_get_contents($root . '/languages/erfansanat.pot');
lmn_check(str_contains($real, "#. translators:") && str_contains($real, 'msgctxt') && (bool) preg_match('/msgctxt "[^"]+"\nmsgid "ع"/u', $real), 'B-21 languages/erfansanat.pot is regenerated with the comments and contexts');

// ---- B-22: admin sprite ids are namespaced (wp-admin is shared with other plugins) ----
$apSrc = (string) file_get_contents($root . '/inc/LanguageMap/AdminPage.php');
$flSrc = (string) file_get_contents($root . '/inc/LanguageMap/Flags.php');
$jsSrc = (string) file_get_contents($root . '/assets/js/admin-lang-map.js');
lmn_check(!preg_match('/(?:id="|href="#)(?:i|f)-/', $apSrc), 'B-22 AdminPage.php defines and uses only es-lm-i-* / es-lm-f-* sprite ids', implode(', ', array_slice((preg_match_all('/(?:id="|href="#)(?:i|f)-[a-z-]+/', $apSrc, $mm) ? $mm[0] : []), 0, 6)));
lmn_check(str_contains($flSrc, "'<g id=\"es-lm-f-'") && str_contains($flSrc, "'es-lm-ukc'") && str_contains($flSrc, "'es-lm-ukd'"), 'B-22 Flags: sprite groups es-lm-f-xx and UK clip paths es-lm-ukc / es-lm-ukd');
lmn_check(str_contains($jsSrc, '<use href="#es-lm-\' + id') && str_contains($jsSrc, '<use href="#es-lm-f-'), 'B-22 admin JS points its <use> at the es-lm-* ids');

// ---- B-23: the type segment uses the mockup's plural labels ----
$rrSrc = (string) file_get_contents($root . '/inc/LanguageMap/RowRepository.php');
$plural = ['page' => 'برگه‌ها', 'product' => 'محصولات', 'cat' => 'دسته‌ها', 'project' => 'پروژه‌ها', 'post' => 'مقالات', 'job' => 'فرصت‌های شغلی'];
$okPl = str_contains($rrSrc, 'function typeLabelsPlural(');
foreach ($plural as $k => $v) {
    $okPl = $okPl && (bool) preg_match("/'" . $k . "'\s*=>\s*(?:__|_x)\('" . preg_quote($v, '/') . "'/u", $rrSrc);
}
lmn_check($okPl, 'B-23 RowRepository::typeLabelsPlural() carries the mockup plurals (برگه‌ها، محصولات، دسته‌ها، پروژه‌ها، مقالات، فرصت‌های شغلی)');
lmn_check(str_contains($apSrc, "'typesPlural'") && str_contains($apSrc, 'RowRepository::typeLabelsPlural()'), 'B-23 the admin config passes typesPlural to the JS');
lmn_check((bool) preg_match('/function renderFilters\(\)[\s\S]{0,300}CFG\.typesPlural/', $jsSrc), 'B-23 renderFilters() labels the segment with the plurals');

// ---- B-24: page-size options are localised numbers ----
lmn_check(!preg_match('/<option value="(?:10|25|50)"[^>]*>[۰-۹]+</u', $apSrc), 'B-24 no hard-coded Persian digits in the page-size options');
lmn_check((bool) preg_match('/number_format_i18n\(\s*\$\w+\s*\)|number_format_i18n\(10\)/', $apSrc) && (bool) preg_match('/RowRepository::PER_PAGE|\[10,\s*25,\s*50\]/', $apSrc), 'B-24 the options are printed with number_format_i18n() from the allowed page sizes');

// ---- B3-7 (audit round 3): the browser suite never writes into the theme tree ----
$uiPy = (string) file_get_contents(dirname(__DIR__) . '/tests/support/lang-map-ui/ui_test.py');
lmn_check(!preg_match("/os\.path\.join\(ROOT,\s*'\.lm-ui-http/", $uiPy) && str_contains($uiPy, 'tempfile'), 'B3-7 ui_test.py writes its http copy of the admin page to a temp dir, not the theme root');
$gi = (string) file_get_contents(dirname(__DIR__) . '/.gitignore');
lmn_check(str_contains($gi, '.lm-ui-http-*.html'), 'B3-7 .gitignore covers a leftover .lm-ui-http-*.html');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
