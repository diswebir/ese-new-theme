<?php
/**
 * Full security review, verified findings (2026-12-29). One block per item with its GOAL.
 *
 *   SEC-1  Theme updates install only a package whose SHA-256 checksum was verified:
 *          a release without a .sha256 asset is refused, and the package is never taken
 *          from an arbitrary .zip asset or the source zipball.
 *   SEC-2  Résumé uploads are stored under a random, unguessable filename; the applicant's
 *          original name is kept only in submission meta (for display / download name).
 *          A failed .htaccess write in the résumé folder is logged, and index.php is present.
 *
 * Self-contained shims (no bootstrap) so both classes run for real in CLI.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

// ABSPATH points at a scratch WP root so FormHandler's require of wp-admin/includes/file.php resolves.
$__sec_root = sys_get_temp_dir() . '/es_sec_' . bin2hex(random_bytes(4));
@mkdir($__sec_root . '/wp-admin/includes', 0777, true);
@mkdir($__sec_root . '/uploads', 0777, true);
file_put_contents($__sec_root . '/wp-admin/includes/file.php', "<?php\n");
define('ABSPATH', $__sec_root . '/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);

$GLOBALS['__sec'] = ['options' => [], 'transients' => [], 'meta' => [], 'filters' => [], 'json' => null];

class WP_Error {
    public function __construct(public string $code = '', public string $message = '') {}
    public function get_error_code(): string { return $this->code; }
    public function get_error_message(): string { return $this->message; }
}
class SecJsonSent extends \RuntimeException {}

function is_wp_error($t): bool { return $t instanceof WP_Error; }
function __($t, $d = 'default') { return $t; }
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function add_action(...$a): void {}
function add_filter(string $hook, $cb, int $p = 10, int $n = 1): bool { $GLOBALS['__sec']['filters'][$hook][] = $cb; return true; }
function remove_filter(string $hook, $cb, int $p = 10): bool { $GLOBALS['__sec']['filters'][$hook] = []; return true; }
function get_option($k, $d = false) { return $GLOBALS['__sec']['options'][$k] ?? $d; }
function update_option($k, $v, $a = null): bool { $GLOBALS['__sec']['options'][$k] = $v; return true; }
function delete_option($k): bool { unset($GLOBALS['__sec']['options'][$k]); return true; }
function get_transient($k) { return $GLOBALS['__sec']['transients'][$k] ?? false; }
function set_transient($k, $v, $e = 0): bool { $GLOBALS['__sec']['transients'][$k] = $v; return true; }
function delete_transient($k): bool { unset($GLOBALS['__sec']['transients'][$k]); return true; }
function get_stylesheet(): string { return 'ese-new-theme'; }
function get_template(): string { return 'ese-new-theme'; }
function is_admin(): bool { return true; }
function wp_remote_get($url, $args = []) { return ['code' => 404, 'body' => '']; }
function wp_remote_retrieve_response_code($r) { return $r['code'] ?? 0; }
function wp_remote_retrieve_body($r) { return $r['body'] ?? ''; }
function download_url(string $url, int $timeout = 300) {
    $tmp = tempnam(sys_get_temp_dir(), 'es_pkg_');
    file_put_contents($tmp, 'package-bytes');
    return $tmp;
}
// Forms
function is_user_logged_in(): bool { return true; }
function get_current_user_id(): int { return 5; }
function wp_unslash($v) { return $v; }
function sanitize_text_field($v) { return trim((string) $v); }
function sanitize_textarea_field($v) { return trim((string) $v); }
function sanitize_email($v) { return trim((string) $v); }
function sanitize_file_name($v) { return preg_replace('/[^\p{L}\p{N}._-]+/u', '-', (string) $v); }
function wp_verify_nonce($n, $a) { return $n === 'ok'; }
function wp_check_filetype_and_ext($file, $name, $mimes) {
    $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    return isset($mimes[$ext]) ? ['ext' => $ext, 'type' => $mimes[$ext], 'proper_filename' => false] : ['ext' => false, 'type' => false];
}
function trailingslashit($s) { return rtrim((string) $s, '/\\') . '/'; }
function wp_mkdir_p($d): bool { return is_dir($d) || @mkdir($d, 0777, true); }
function wp_upload_dir() {
    $dirs = ['basedir' => ABSPATH . 'uploads', 'baseurl' => 'https://example.test/wp-content/uploads', 'path' => ABSPATH . 'uploads', 'url' => 'https://example.test/wp-content/uploads', 'subdir' => '', 'error' => false];
    foreach ($GLOBALS['__sec']['filters']['upload_dir'] ?? [] as $cb) { $dirs = $cb($dirs); }
    return $dirs;
}
function wp_basename($p) { return basename((string) $p); }
function wp_unique_filename($dir, $name) { return $name; }
/** Mirrors core: target name comes from unique_filename_callback when given, else the sanitized client name. */
function wp_handle_upload(array $file, array $overrides) {
    $dirs = wp_upload_dir();
    $name = sanitize_file_name($file['name']);
    if (!empty($overrides['unique_filename_callback']) && is_callable($overrides['unique_filename_callback'])) {
        $ext  = '.' . strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $name = (string) call_user_func($overrides['unique_filename_callback'], $dirs['path'], $name, $ext);
    }
    wp_mkdir_p($dirs['path']);
    $target = trailingslashit($dirs['path']) . $name;
    copy($file['tmp_name'], $target);
    return ['file' => $target, 'url' => trailingslashit($dirs['url']) . $name, 'type' => 'application/pdf'];
}
function wp_generate_password(int $len = 12, bool $special = true, bool $extra = false): string {
    $c = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $o = '';
    for ($i = 0; $i < $len; $i++) { $o .= $c[random_int(0, strlen($c) - 1)]; }
    return $o;
}
function current_time($f) { return date((string) $f); }
function wp_insert_post(array $p) { return 321; }
function update_post_meta($id, $k, $v) { $GLOBALS['__sec']['meta'][$id][$k] = $v; return true; }
function wp_send_json_error($d = null, $s = null) { $GLOBALS['__sec']['json'] = ['ok' => false, 'data' => $d]; throw new SecJsonSent('error'); }
function wp_send_json_success($d = null, $s = null) { $GLOBALS['__sec']['json'] = ['ok' => true, 'data' => $d]; throw new SecJsonSent('success'); }
function wp_json_encode($d) { $GLOBALS['__sec']['json'] = ['ok' => (bool) ($d['success'] ?? false), 'data' => $d['data'] ?? null]; throw new SecJsonSent('flush'); }

require_once dirname(__DIR__) . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

use ErfanSanat\Theme\Core\ThemeUpdater;
use ErfanSanat\Theme\Forms\FormHandler;

$passed = 0;
$failed = 0;
function sec_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function sec_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function sec_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }

echo "=== Full review: security findings (2026-12-29) ===\n";

// -----------------------------------------------------------------------------
sec_goal('SEC-1', 'An update is installed only after its SHA-256 checksum is verified; no .sha256 → refused; no zipball / arbitrary-zip package.');

$base = 'https://github.com/diswebir/ese-new-theme/releases/download/v2.8.0/';
$zip  = ['name' => 'erfansanat-theme-2.8.0.zip', 'url' => '', 'browser_download_url' => $base . 'erfansanat-theme-2.8.0.zip'];
$sha  = ['name' => 'erfansanat-theme-2.8.0.zip.sha256', 'url' => '', 'browser_download_url' => $base . 'erfansanat-theme-2.8.0.zip.sha256'];
$rel  = ['tag_name' => 'v2.8.0', 'draft' => false, 'prerelease' => false, 'zipball_url' => 'https://api.github.com/repos/diswebir/ese-new-theme/zipball/v2.8.0'];

$p = ThemeUpdater::parseReleasePayload($rel + ['assets' => [$zip, $sha]], false);
sec_check(($p['package'] ?? '') === $base . 'erfansanat-theme-2.8.0.zip' && ($p['sha256_url'] ?? '') !== '', 'release with expected zip + .sha256 still parses');

$p = ThemeUpdater::parseReleasePayload($rel + ['assets' => []], false);
sec_check($p === null || ($p['package'] ?? '') !== $rel['zipball_url'], 'source zipball is never used as the package', var_export($p['package'] ?? null, true));

$other = ['name' => 'something-else.zip', 'url' => '', 'browser_download_url' => $base . 'something-else.zip'];
$p = ThemeUpdater::parseReleasePayload($rel + ['assets' => [$other, $sha]], false);
sec_check($p === null || ($p['package'] ?? '') !== $base . 'something-else.zip', 'an arbitrary .zip asset is never used as the package', var_export($p['package'] ?? null, true));

// #29.4: the source zipball is no longer a managed package URL, and only the exact
// erfansanat-theme-{ver}.zip.sha256 asset is taken as the checksum.
sec_check(!ThemeUpdater::isManagedPackageUrl('https://api.github.com/repos/diswebir/ese-new-theme/zipball/v2.8.0'), '#29.4 zipball URL is not a managed package URL');
sec_check(ThemeUpdater::isManagedPackageUrl($base . 'erfansanat-theme-2.8.0.zip'), '#29.4 release download URL still managed');
$otherSha = ['name' => 'other.sha256', 'url' => '', 'browser_download_url' => $base . 'other.sha256'];
$p = ThemeUpdater::parseReleasePayload($rel + ['assets' => [$zip, $otherSha]], false);
sec_check($p === null || ($p['sha256_url'] ?? '') === '', '#29.4 a release with only other.sha256 has no checksum (install refused)', var_export($p['sha256_url'] ?? null, true));
$p = ThemeUpdater::parseReleasePayload($rel + ['assets' => [$zip, $otherSha, $sha]], false);
sec_check(($p['sha256_url'] ?? '') === $base . 'erfansanat-theme-2.8.0.zip.sha256', '#29.4 exact .zip.sha256 wins even when listed after another .sha256', var_export($p['sha256_url'] ?? null, true));

// Release cached as verified but without a checksum asset → download handler must refuse.
$GLOBALS['__sec']['transients'][ThemeUpdater::CACHE_TRANSIENT] = [
    'ok' => true, 'error' => '', 'status_code' => 200, 'checked_at' => time(),
    'release' => ['version' => '2.8.0', 'package' => $base . 'erfansanat-theme-2.8.0.zip', 'sha256_url' => ''],
];
$updater = new ThemeUpdater();
$reply   = $updater->handlePrivatePackageDownload(false, $base . 'erfansanat-theme-2.8.0.zip', new stdClass());
$isErr   = $reply instanceof WP_Error;
sec_check($isErr, 'release without .sha256 → install refused with WP_Error', 'got ' . (is_string($reply) ? 'temp file path (would install unverified)' : gettype($reply)));
sec_check($isErr && preg_match('/\p{Arabic}/u', $reply->get_error_message()) === 1, 'refusal message is Persian');
sec_check($isErr && str_contains(sec_src('inc/Core/ThemeUpdater.php'), "__('" . $reply->get_error_message() . "', 'erfansanat')"), 'refusal message is translatable (__ with erfansanat domain)');
if (is_string($reply) && is_file($reply)) { @unlink($reply); }

// -----------------------------------------------------------------------------
sec_goal('SEC-2', 'Résumé is saved under a random 32-char name (+ext); original name only in meta; index.php present; failed .htaccess write is logged.');

$tmpUpload = tempnam(sys_get_temp_dir(), 'es_cv_');
file_put_contents($tmpUpload, '%PDF-1.4 test');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR']    = '10.0.0.9';
$_POST  = [FormHandler::NONCE_FIELD => 'ok', 'name' => 'علی', 'phone' => '09120000000', 'position' => 'جوشکار'];
$_FILES = ['resume' => ['name' => 'رزومه علی.pdf', 'tmp_name' => $tmpUpload, 'error' => 0, 'size' => 20, 'type' => 'application/pdf']];

try {
    (new FormHandler())->handleRecruitmentSubmit();
} catch (SecJsonSent $e) {
    // response captured in $GLOBALS['__sec']['json']
}
$meta       = $GLOBALS['__sec']['meta'][321] ?? [];
$storedPath = (string) ($meta['_es_resume_path'] ?? '');
$storedBase = basename($storedPath);
sec_check($storedPath !== '' && is_file($storedPath), 'résumé stored', json_encode($GLOBALS['__sec']['json'], JSON_UNESCAPED_UNICODE));
sec_check((bool) preg_match('/^[A-Za-z0-9]{32}\.pdf$/', $storedBase), 'stored filename is random 32 chars + .pdf', $storedBase);
sec_check(!str_contains($storedBase, 'رزومه'), 'stored filename does not contain the original name', $storedBase);
sec_check(($meta['_es_resume_name'] ?? '') === sanitize_file_name('رزومه علی.pdf'), 'original (sanitized) name kept in _es_resume_name meta', (string) ($meta['_es_resume_name'] ?? ''));
$resumeDir = ABSPATH . 'uploads/' . FormHandler::RESUME_SUBDIR;
sec_check(is_file($resumeDir . '/index.php'), 'index.php guard present in résumé folder');

// Download proxy still resolves the random-named file and offers the original name.
$smSrc = sec_src('inc/Admin/SubmissionsManager.php');
sec_check((bool) preg_match("/function handleDownloadResume.*?_es_resume_name.*?Content-Disposition/s", $smSrc), 'download proxy names the file after the original name from meta');

// SEC-2 follow-up (#28): a Persian original name is sent RFC 6266/5987 style —
// an ASCII-only filename="" fallback plus filename*=UTF-8''<percent-encoded>.
sec_check((bool) preg_match("/function handleDownloadResume.*?filename\\*=UTF-8''.*?rawurlencode/s", $smSrc), '#28 download header carries filename*=UTF-8\'\' with rawurlencode (source)');
$cd = method_exists(\ErfanSanat\Theme\Admin\SubmissionsManager::class, 'contentDispositionHeader')
    ? (string) \ErfanSanat\Theme\Admin\SubmissionsManager::contentDispositionHeader('رزومه-علی.pdf')
    : '';
sec_check(str_contains($cd, "filename*=UTF-8''" . rawurlencode('رزومه-علی.pdf')), '#28 Persian name → filename*=UTF-8\'\'<rawurlencode(name)>', $cd === '' ? 'helper missing' : $cd);
sec_check((bool) preg_match('/filename="([\x20-\x7E]+)"/', $cd, $mm) && !str_contains($mm[1], '"') && str_ends_with($mm[1], '.pdf'), '#28 plain filename="" fallback is printable ASCII and keeps .pdf', $cd);
$cdAscii = $cd === '' ? '' : (string) \ErfanSanat\Theme\Admin\SubmissionsManager::contentDispositionHeader('cv-ali.pdf');
sec_check(str_contains($cdAscii, 'filename="cv-ali.pdf"'), '#28 ASCII name is kept as-is in the fallback', $cdAscii);

// Failed .htaccess write is logged, not silently ignored.
$roDir = ABSPATH . 'uploads-ro';
@mkdir($roDir . '/' . FormHandler::RESUME_SUBDIR, 0777, true);
chmod($roDir . '/' . FormHandler::RESUME_SUBDIR, 0555);
$logFile = ABSPATH . 'php-error.log';
ini_set('error_log', $logFile);
$GLOBALS['__sec']['filters']['upload_dir'] = [static function (array $d) use ($roDir): array { $d['basedir'] = $roDir; return $d; }];
$m = new ReflectionMethod(FormHandler::class, 'ensureProtectedResumeDir');
$m->setAccessible(true);
$m->invoke(new FormHandler());
$GLOBALS['__sec']['filters']['upload_dir'] = [];
chmod($roDir . '/' . FormHandler::RESUME_SUBDIR, 0777);
$log = is_file($logFile) ? (string) file_get_contents($logFile) : '';
sec_check(str_contains($log, '.htaccess'), 'failed .htaccess write is logged', $log === '' ? 'nothing logged' : $log);

// Cleanup scratch tree.
exec('rm -rf ' . escapeshellarg($__sec_root));

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
