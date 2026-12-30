<?php
/**
 * Shared self-contained WordPress shims for running FormHandler::handleInquirySubmit()
 * for real in CLI (used by the issue #40 / #44 suites). Not a test file itself.
 *
 * Captured state lives in $GLOBALS['__inq']: 'logged_in' toggles is_user_logged_in(),
 * 'json' holds the last JSON reply (ok, status, data), 'post' the last wp_insert_post() args.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', sys_get_temp_dir() . '/');
}
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

$GLOBALS['__inq'] = ['logged_in' => false, 'json' => null, 'post' => null, 'transients' => [], 'home' => 'https://erfansanat.test'];

class InqJsonSent extends \RuntimeException {}
class WP_Error {}
class WP_User { public string $user_email = 'user@example.test'; }

function __($t, $d = 'default') { return $t; }
function add_action(...$a): void {}
function is_wp_error($t): bool { return $t instanceof WP_Error; }
function wp_unslash($v) { return $v; }
function sanitize_text_field($v) { return trim(strip_tags((string) $v)); }
function sanitize_textarea_field($v) { return trim((string) $v); }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $v)); }
function sanitize_email($v) { return trim((string) $v); }
function absint($v): int { return abs((int) $v); }
function is_email($v) { return filter_var((string) $v, FILTER_VALIDATE_EMAIL) ? $v : false; }
function esc_url_raw($u) {
    $u = trim((string) $u);
    return preg_match('#^https?://#i', $u) ? $u : '';
}
function home_url($path = '') { return $GLOBALS['__inq']['home'] . (string) $path; }
function wp_parse_url($url, $component = -1) { return parse_url((string) $url, $component); }
function get_permalink($id) { return $GLOBALS['__inq']['home'] . '/product/p-' . (int) $id . '/'; }
function wp_verify_nonce($n, $a) { return $n === 'ok'; }
function get_transient($k) { return $GLOBALS['__inq']['transients'][$k] ?? false; }
function set_transient($k, $v, $e = 0): bool { $GLOBALS['__inq']['transients'][$k] = $v; return true; }
function is_user_logged_in(): bool { return (bool) $GLOBALS['__inq']['logged_in']; }
function get_current_user_id(): int { return $GLOBALS['__inq']['logged_in'] ? 7 : 0; }
function wp_get_current_user() { return new WP_User(); }
function current_time($f) { return date((string) $f); }
function wp_insert_post(array $p) { $GLOBALS['__inq']['post'] = $p; return 555; }
function get_option($k, $d = false) { return $d; }
function wp_send_json_error($d = null, $s = null) { $GLOBALS['__inq']['json'] = ['ok' => false, 'status' => $s, 'data' => $d]; throw new InqJsonSent('error'); }
function wp_send_json_success($d = null, $s = null) { $GLOBALS['__inq']['json'] = ['ok' => true, 'status' => $s, 'data' => $d]; throw new InqJsonSent('success'); }
function wp_json_encode($d) { $GLOBALS['__inq']['json'] = ['ok' => (bool) ($d['success'] ?? false), 'status' => 200, 'data' => $d['data'] ?? null]; throw new InqJsonSent('flush'); }

require_once dirname(__DIR__) . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

/**
 * Submit an inquiry with the given POST fields and return the captured reply.
 *
 * @param array<string, mixed> $post
 * @return array{ok: bool, status: mixed, data: mixed, meta: array<string, mixed>}
 */
function inq_submit(array $post, bool $loggedIn): array {
    $GLOBALS['__inq']['logged_in']  = $loggedIn;
    $GLOBALS['__inq']['json']       = null;
    $GLOBALS['__inq']['post']       = null;
    $GLOBALS['__inq']['transients'] = [];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REMOTE_ADDR']    = '10.0.0.' . random_int(1, 250);
    $_POST = $post + ['nonce' => 'ok'];
    try {
        (new \ErfanSanat\Theme\Forms\FormHandler())->handleInquirySubmit();
    } catch (InqJsonSent $e) {
        // reply captured
    }
    $json = $GLOBALS['__inq']['json'] ?? ['ok' => false, 'status' => null, 'data' => null];
    $json['meta'] = (array) ($GLOBALS['__inq']['post']['meta_input'] ?? []);
    return $json;
}
