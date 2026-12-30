<?php
/**
 * #33 audit round 1, A-15: the default English / Arabic base comes from the site's host,
 * not from home_url(), so WordPress installed in a sub-path (home = https://x.com/fa/)
 * still defaults to https://x.com/en/ and https://x.com/ar/, never /fa/en/.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/support-lang-map-shims.php';

$GLOBALS['lms_home'] = 'https://x.com/fa/';
function home_url(string $path = '/'): string {
    return rtrim($GLOBALS['lms_home'], '/') . '/' . ltrim($path, '/');
}

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\LanguageMap\Settings;

$passed = 0;
$failed = 0;
function lmsb_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

echo "=== #33 A-15 default language base from the host ===\n";

lmsb_check(Settings::base('en') === 'https://x.com/en/', 'A-15 home_url in a sub-path: default English base is host + /en/', Settings::base('en'));
lmsb_check(Settings::base('ar') === 'https://x.com/ar/', 'A-15 default Arabic base is host + /ar/', Settings::base('ar'));
$GLOBALS['lms_home'] = 'http://localhost:8080/';
lmsb_check(Settings::base('en') === 'http://localhost:8080/en/', 'A-15 the port is kept', Settings::base('en'));
lm_set_options(['lang_map_base_en' => 'https://en.x.com/']);
lmsb_check(Settings::base('en') === 'https://en.x.com/', 'A-15 a configured base still wins', Settings::base('en'));

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
