<?php
/**
 * Unified Test Bootstrap for Erfan Sanat Theme.
 *
 * Detects whether the local WordPress/MySQL database is reachable.
 * - If reachable: loads live wp-load.php and defines ES_TESTS_WP_LIVE = true.
 * - If offline: defines ES_TESTS_WP_LIVE = false and provides a faithful in-memory
 *   WordPress shim layer + loads theme functions.php so all theme classes,
 *   OptionsSchema, ThemeOptions, FieldRenderer, FontManager, SectionManager,
 *   Elementor, and templates execute genuinely without false-pass DB error HTML.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (defined('ES_TESTS_BOOTSTRAPPED')) {
    return;
}
define('ES_TESTS_BOOTSTRAPPED', true);

$themeRoot = dirname(__DIR__);
$wpRoot    = dirname(__DIR__, 4);
$wpConfig  = $wpRoot . DIRECTORY_SEPARATOR . 'wp-config.php';
$wpLoad    = $wpRoot . DIRECTORY_SEPARATOR . 'wp-load.php';

$forceOffline = getenv('ES_TESTS_FORCE_OFFLINE') === '1'
    || defined('ES_PHPSTAN_BOOTSTRAP')
    || defined('__PHPSTAN_RUNNING__')
    || str_contains((string) ($_SERVER['argv'][0] ?? ''), 'phpstan');

$isDbReachable = false;
if (!$forceOffline && is_file($wpConfig) && is_file($wpLoad)) {
    $cfgRaw = @file_get_contents($wpConfig);
    $dbHost = '127.0.0.1';
    $dbPort = 3306;
    if (is_string($cfgRaw) && preg_match("/define\s*\(\s*['\"]DB_HOST['\"]\s*,\s*['\"]([^'\"]+)['\"]\s*\)/", $cfgRaw, $m)) {
        $rawHost = $m[1];
        if (str_contains($rawHost, ':')) {
            [$h, $p] = explode(':', $rawHost, 2);
            $dbHost = $h !== '' ? $h : '127.0.0.1';
            if (is_numeric($p)) {
                $dbPort = (int) $p;
            }
        } else {
            $dbHost = $rawHost;
        }
    }
    if ($dbHost === 'localhost') {
        $dbHost = '127.0.0.1';
    }
    $sock = @fsockopen($dbHost, $dbPort, $errno, $errstr, 0.3);
    if (is_resource($sock)) {
        @fclose($sock);
        $isDbReachable = true;
    }
}

if ($isDbReachable) {
    define('ES_TESTS_WP_LIVE', true);
    require_once $wpLoad;
    return;
}

define('ES_TESTS_WP_LIVE', false);

if (!defined('ABSPATH')) {
    define('ABSPATH', $wpRoot . '/');
}
if (!defined('WPINC')) {
    define('WPINC', 'wp-includes');
}
if (!defined('WP_DEBUG')) {
    define('WP_DEBUG', true);
}
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}
if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}
if (!defined('ARRAY_A')) {
    define('ARRAY_A', 'ARRAY_A');
}
if (!defined('OBJECT')) {
    define('OBJECT', 'OBJECT');
}

// -----------------------------------------------------------------------------
// In-Memory WordPress Runtime Store
// -----------------------------------------------------------------------------
$GLOBALS['__es_filters']       = [];
$GLOBALS['__es_actions_count'] = [];
$GLOBALS['__es_options']       = [
    'template'        => 'ese-new-theme',
    'stylesheet'      => 'ese-new-theme',
    'blogname'        => 'عرفان صنعت اصفهان',
    'blogdescription' => 'تجهیزات نورپردازی شهری و صنعتی',
    'home'            => 'http://ese-new-theme.test',
    'siteurl'         => 'http://ese-new-theme.test',
];
$GLOBALS['__es_post_meta']     = [];
$GLOBALS['__es_user_meta']     = [];
$GLOBALS['__es_term_meta']     = [];
$GLOBALS['__es_transients']    = [];
$GLOBALS['__es_styles']        = [];
$GLOBALS['__es_scripts']       = [];
$GLOBALS['__es_inline_styles'] = [];
$GLOBALS['__es_current_user']  = 0;
$GLOBALS['__es_is_admin']      = false;

if (!class_exists('WP_Error')) {
    class WP_Error {
        public string $code;
        public string $message;
        public function __construct(string $code = '', string $message = '') {
            $this->code = $code;
            $this->message = $message;
        }
        public function get_error_message(): string { return $this->message; }
    }
}

if (!class_exists('WP_Post')) {
    class WP_Post {
        public int $ID = 0;
        public string $post_title = '';
        public string $post_name = '';
        public string $post_content = '';
        public string $post_type = 'post';
        public string $post_status = 'publish';
        public string $post_password = '';
        public string $post_modified_gmt = '0000-00-00 00:00:00'; // as in WordPress; set by tests (LanguageMapAjaxTest B-12)
        public function __construct(array|object $props = []) {
            $vars = is_object($props) ? get_object_vars($props) : $props;
            foreach ($vars as $k => $v) {
                $this->$k = $v;
            }
        }
    }
}

if (!class_exists('WP_Term')) {
    class WP_Term {
        public int $term_id = 0;
        public string $name = '';
        public string $slug = '';
        public string $taxonomy = '';
        public string $description = '';
        public int $parent = 0;
        public int $count = 0;
        public function __construct(array|object $props = []) {
            $vars = is_object($props) ? get_object_vars($props) : $props;
            foreach ($vars as $k => $v) {
                $this->$k = $v;
            }
        }
    }
}

if (!class_exists('WP_User')) {
    class WP_User {
        public int $ID = 1;
        public string $user_login = 'admin';
        public string $display_name = 'مدیر سیستم';
        public function __construct(int $id = 1) {
            $this->ID = $id;
            if ($id === 0) {
                $this->user_login = '';
                $this->display_name = '';
            }
        }
        public function exists(): bool { return $this->ID > 0; }
    }
}

if (!class_exists('WP_Query')) {
    class WP_Query {
        public array $posts = [];
        public int $found_posts = 0;
        public int $max_num_pages = 1;
        public bool $is_404 = false;
        public bool $is_home = false;
        public bool $is_front_page = false;
        public bool $is_singular = false;
        public function __construct($args = []) {}
        public function have_posts(): bool { return false; }
        public function the_post(): void {}
        public function reset_postdata(): void {}
    }
}

if (!class_exists('Walker_Nav_Menu')) {
    class Walker_Nav_Menu {
        /** @param string $output */
        public function start_lvl(&$output, $depth = 0, $args = null) {}
        /** @param string $output */
        public function end_lvl(&$output, $depth = 0, $args = null) {}
        /** @param string $output */
        public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0) {}
        /** @param string $output */
        public function end_el(&$output, $data_object, $depth = 0, $args = null) {}
    }
}

$GLOBALS['wp_query'] = new WP_Query();
$GLOBALS['wp']       = (object) ['request' => ''];

// -----------------------------------------------------------------------------
// Hook & Filter Registry
// -----------------------------------------------------------------------------
if (!function_exists('add_filter')) {
    function add_filter(string $hook, $callback, int $priority = 10, int $acceptedArgs = 1): bool {
        $GLOBALS['__es_filters'][$hook][$priority][] = [
            'cb'   => $callback,
            'args' => $acceptedArgs,
        ];
        return true;
    }
}
if (!function_exists('add_action')) {
    function add_action(string $hook, $callback, int $priority = 10, int $acceptedArgs = 1): bool {
        return add_filter($hook, $callback, $priority, $acceptedArgs);
    }
}
if (!function_exists('has_filter')) {
    function has_filter(string $hook, $callback = false) {
        if (empty($GLOBALS['__es_filters'][$hook])) {
            return false;
        }
        if ($callback === false) {
            return true;
        }
        foreach ($GLOBALS['__es_filters'][$hook] as $prio => $items) {
            foreach ($items as $item) {
                if ($item['cb'] === $callback) {
                    return $prio;
                }
            }
        }
        return false;
    }
}
if (!function_exists('has_action')) {
    function has_action(string $hook, $callback = false) {
        return has_filter($hook, $callback);
    }
}
if (!function_exists('remove_filter')) {
    function remove_filter(string $hook, $callback, int $priority = 10): bool {
        if (empty($GLOBALS['__es_filters'][$hook][$priority])) {
            return false;
        }
        $GLOBALS['__es_filters'][$hook][$priority] = array_values(array_filter(
            $GLOBALS['__es_filters'][$hook][$priority],
            static fn(array $item): bool => $item['cb'] !== $callback
        ));
        return true;
    }
}
if (!function_exists('remove_action')) {
    function remove_action(string $hook, $callback, int $priority = 10): bool {
        return remove_filter($hook, $callback, $priority);
    }
}
if (!function_exists('remove_all_filters')) {
    function remove_all_filters(string $hook, $priority = false): bool {
        if ($priority === false) {
            unset($GLOBALS['__es_filters'][$hook]);
        } else {
            unset($GLOBALS['__es_filters'][$hook][$priority]);
        }
        return true;
    }
}
if (!function_exists('remove_all_actions')) {
    function remove_all_actions(string $hook, $priority = false): bool {
        return remove_all_filters($hook, $priority);
    }
}
if (!function_exists('apply_filters')) {
    function apply_filters(string $hook, $value, ...$args) {
        if (empty($GLOBALS['__es_filters'][$hook])) {
            return $value;
        }
        $hooks = $GLOBALS['__es_filters'][$hook];
        ksort($hooks);
        foreach ($hooks as $items) {
            foreach ($items as $item) {
                $cb = $item['cb'];
                if (!is_callable($cb)) {
                    continue;
                }
                $allArgs = array_merge([$value], $args);
                $slice   = array_slice($allArgs, 0, max(1, (int) $item['args']));
                $value   = $cb(...$slice);
            }
        }
        return $value;
    }
}
if (!function_exists('do_action')) {
    function do_action(string $hook, ...$args): void {
        $GLOBALS['__es_actions_count'][$hook] = ($GLOBALS['__es_actions_count'][$hook] ?? 0) + 1;
        if (empty($GLOBALS['__es_filters'][$hook])) {
            return;
        }
        $hooks = $GLOBALS['__es_filters'][$hook];
        ksort($hooks);
        foreach ($hooks as $items) {
            foreach ($items as $item) {
                $cb = $item['cb'];
                if (!is_callable($cb)) {
                    continue;
                }
                $slice = array_slice($args, 0, max(0, (int) $item['args']));
                $cb(...$slice);
            }
        }
    }
}
if (!function_exists('did_action')) {
    function did_action(string $hook): int {
        return (int) ($GLOBALS['__es_actions_count'][$hook] ?? 0);
    }
}

// -----------------------------------------------------------------------------
// Options, Meta & Transients
// -----------------------------------------------------------------------------
if (!function_exists('get_option')) {
    function get_option(string $option, $default = false) {
        $pre = apply_filters("pre_option_{$option}", false, $option, $default);
        if ($pre !== false) {
            return $pre;
        }
        return array_key_exists($option, $GLOBALS['__es_options'])
            ? $GLOBALS['__es_options'][$option]
            : $default;
    }
}
if (!function_exists('update_option')) {
    function update_option(string $option, $value, $autoload = null): bool {
        $GLOBALS['__es_options'][$option] = $value;
        return true;
    }
}
if (!function_exists('add_option')) {
    /**
     * Returns false when the option exists, like core. Core add_option() is NOT atomic
     * (it reads the option, then INSERT … ON DUPLICATE KEY UPDATE, which reports success
     * even when a racing request inserted the row first), so never use it as a lock;
     * LinkChecker takes its lock with its own INSERT IGNORE (A2-4).
     */
    function add_option(string $option, $value = '', $deprecated = '', $autoload = null): bool {
        if (array_key_exists($option, $GLOBALS['__es_options'])) {
            return false;
        }
        $GLOBALS['__es_options'][$option] = $value;
        return true;
    }
}
if (!function_exists('delete_option')) {
    function delete_option(string $option): bool {
        unset($GLOBALS['__es_options'][$option]);
        return true;
    }
}
if (!function_exists('get_post_meta')) {
    function get_post_meta(int $postId, string $key = '', bool $single = false) {
        if ($key === '') {
            $raw = $GLOBALS['__es_post_meta'][$postId] ?? [];
            $out = [];
            foreach ($raw as $mKey => $mVal) {
                $out[$mKey] = [$mVal];
            }
            return $out;
        }
        $has = isset($GLOBALS['__es_post_meta'][$postId][$key]);
        if (!$has) {
            return $single ? '' : [];
        }
        $val = $GLOBALS['__es_post_meta'][$postId][$key];
        return $single ? $val : [$val];
    }
}
if (!function_exists('update_post_meta')) {
    function update_post_meta(int $postId, string $key, $value): bool {
        $GLOBALS['__es_post_meta'][$postId][$key] = $value;
        return true;
    }
}
if (!function_exists('delete_post_meta')) {
    function delete_post_meta(int $postId, string $key, $value = ''): bool {
        if (!isset($GLOBALS['__es_post_meta'][$postId][$key])) {
            return false;
        }
        unset($GLOBALS['__es_post_meta'][$postId][$key]);
        return true;
    }
}
if (!function_exists('metadata_exists')) {
    function metadata_exists(string $metaType, int $objectId, string $metaKey): bool {
        if ($metaType !== 'post') {
            return false;
        }
        return array_key_exists($metaKey, $GLOBALS['__es_post_meta'][$objectId] ?? []);
    }
}
if (!function_exists('get_post_status')) {
    function get_post_status($post = null): string {
        if ($post instanceof WP_Post) {
            return $post->post_status;
        }
        $id = (int) $post;
        return (string) ($GLOBALS['__es_post_status'][$id] ?? 'publish');
    }
}
if (!function_exists('term_exists')) {
    function term_exists($term, string $taxonomy = '', $parentTerm = null): bool {
        return in_array((int) $term, $GLOBALS['__es_terms'][$taxonomy] ?? [], true);
    }
}
if (!function_exists('get_current_screen')) {
    function get_current_screen() {
        return $GLOBALS['__es_current_screen'] ?? null;
    }
}
if (!function_exists('wp_doing_cron')) {
    function wp_doing_cron(): bool { return false; }
}
if (!function_exists('wp_is_post_revision')) {
    function wp_is_post_revision($post): bool { return false; }
}
if (!function_exists('wp_is_post_autosave')) {
    function wp_is_post_autosave($post): bool { return false; }
}
if (!function_exists('get_post_type')) {
    function get_post_type($post = null): string {
        $id = $post instanceof WP_Post ? (int) $post->ID : (int) $post;
        return (string) ($GLOBALS['__es_post_types'][$id] ?? 'product');
    }
}
if (!function_exists('set_current_screen')) {
    function set_current_screen($screen): void {
        $GLOBALS['__es_current_screen'] = is_object($screen)
            ? $screen
            : (object) ['base' => (string) $screen, 'post_type' => ''];
    }
}
if (!function_exists('get_user_meta')) {
    function get_user_meta(int $userId, string $key = '', bool $single = false) {
        if ($key === '') {
            return $GLOBALS['__es_user_meta'][$userId] ?? [];
        }
        $val = $GLOBALS['__es_user_meta'][$userId][$key] ?? null;
        return $single ? ($val ?? '') : ($val !== null ? [$val] : []);
    }
}
if (!function_exists('update_user_meta')) {
    function update_user_meta(int $userId, string $key, $value): bool {
        $GLOBALS['__es_user_meta'][$userId][$key] = $value;
        return true;
    }
}
if (!function_exists('delete_user_meta')) {
    function delete_user_meta(int $userId, string $key): bool {
        unset($GLOBALS['__es_user_meta'][$userId][$key]);
        return true;
    }
}
if (!function_exists('get_term_meta')) {
    function get_term_meta(int $termId, string $key = '', bool $single = false) {
        $val = $GLOBALS['__es_term_meta'][$termId][$key] ?? null;
        return $single ? ($val ?? '') : ($val !== null ? [$val] : []);
    }
}
if (!function_exists('get_transient')) {
    function get_transient(string $key) {
        return $GLOBALS['__es_transients'][$key] ?? false;
    }
}
if (!function_exists('set_transient')) {
    function set_transient(string $key, $value, int $expiration = 0): bool {
        $GLOBALS['__es_transients'][$key] = $value;
        $GLOBALS['__es_transient_ttl'][$key] = $expiration; // lets tests assert cache lifetimes
        return true;
    }
}
if (!function_exists('delete_transient')) {
    function delete_transient(string $key): bool {
        unset($GLOBALS['__es_transients'][$key]);
        return true;
    }
}

// -----------------------------------------------------------------------------
// Escaping, Sanitization & Formatting
// -----------------------------------------------------------------------------
if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string { return $text; }
}
if (!function_exists('_x')) {
    function _x(string $text, string $context, string $domain = 'default'): string { return $text; }
}
if (!function_exists('_e')) {
    function _e(string $text, string $domain = 'default'): void { echo $text; }
}
if (!function_exists('esc_html')) {
    function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_textarea')) {
    function esc_textarea($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_js')) {
    function esc_js($text): string { return addslashes((string) $text); }
}
if (!function_exists('esc_url')) {
    function esc_url($url): string {
        $u = trim((string) $url);
        if ($u === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $u)) {
            return '';
        }
        return htmlspecialchars($u, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url): string {
        $u = trim((string) $url);
        if ($u === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $u)) {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $u) || str_starts_with($u, '/') || str_starts_with($u, '#')) {
            return (string) filter_var($u, FILTER_SANITIZE_URL);
        }
        return 'http://' . (string) filter_var($u, FILTER_SANITIZE_URL);
    }
}
if (!function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string { return esc_html($text); }
}
if (!function_exists('esc_attr__')) {
    function esc_attr__(string $text, string $domain = 'default'): string { return esc_attr($text); }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e(string $text, string $domain = 'default'): void { echo esc_html($text); }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e(string $text, string $domain = 'default'): void { echo esc_attr($text); }
}
if (!function_exists('sanitize_key')) {
    function sanitize_key($key): string {
        return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
    }
}
if (!function_exists('sanitize_html_class')) {
    function sanitize_html_class($class, string $fallback = ''): string {
        $sanitized = (string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $class);
        return $sanitized !== '' ? $sanitized : $fallback;
    }
}
if (!function_exists('sanitize_text_field')) {
    /** Mirrors WP core _sanitize_text_fields(): strip tags, collapse whitespace, strip every %XX octet. */
    function sanitize_text_field($str): string {
        $filtered = (string) $str;
        if (str_contains($filtered, '<')) {
            $filtered = strip_tags((string) preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $filtered));
        }
        $filtered = trim((string) preg_replace('/[\r\n\t ]+/', ' ', $filtered));
        $found    = false;
        while (preg_match('/%[a-f0-9]{2}/i', $filtered, $match)) {
            $filtered = str_replace($match[0], '', $filtered);
            $found    = true;
        }
        return $found ? trim((string) preg_replace('/ +/', ' ', $filtered)) : $filtered;
    }
}
if (!function_exists('wp_check_invalid_utf8')) {
    function wp_check_invalid_utf8($text, bool $strip = false): string {
        $text = (string) $text;
        if ($text === '' || preg_match('//u', $text)) {
            return $text;
        }
        return $strip && function_exists('mb_convert_encoding') ? (string) mb_convert_encoding($text, 'UTF-8', 'UTF-8') : '';
    }
}
if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str): string { return trim(strip_tags((string) $str)); }
}
if (!function_exists('sanitize_email')) {
    function sanitize_email($email): string {
        $val = filter_var(trim((string) $email), FILTER_VALIDATE_EMAIL);
        return is_string($val) ? $val : '';
    }
}
if (!function_exists('sanitize_hex_color')) {
    function sanitize_hex_color($color): string {
        $color = trim((string) $color);
        if (preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $color)) {
            return $color;
        }
        return '';
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($val) {
        return is_array($val) ? array_map('wp_unslash', $val) : stripslashes((string) $val);
    }
}
if (!function_exists('wp_slash')) {
    function wp_slash($val) {
        return is_array($val) ? array_map('wp_slash', $val) : addslashes((string) $val);
    }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($text, bool $removeBreaks = false): string {
        $text = (string) preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text);
        $text = strip_tags($text);
        return $removeBreaks ? trim((string) preg_replace('/[\r\n\t ]+/', ' ', $text)) : trim($text);
    }
}
if (!function_exists('wp_filter_nohtml_kses')) {
    function wp_filter_nohtml_kses($data): string { return strip_tags((string) $data); }
}
if (!function_exists('wp_kses')) {
    function wp_kses($string, $allowedHtml, array $allowedProtocols = []): string {
        $string = (string) $string;
        if (is_array($allowedHtml)) {
            $tags = '';
            foreach (array_keys($allowedHtml) as $t) {
                $tags .= '<' . $t . '>';
            }
            return strip_tags($string, $tags);
        }
        return strip_tags($string);
    }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($data): string {
        $data = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', (string) $data);
        return strip_tags($data, '<p><br><span><strong><em><b><i><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6><div><img>');
    }
}
if (!function_exists('wpautop')) {
    function wpautop(string $text): string {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        $parts = preg_split('/\n\s*\n/', $text);
        $out = '';
        foreach ($parts as $p) {
            $out .= '<p>' . nl2br(trim($p), false) . "</p>\n";
        }
        return $out;
    }
}
if (!function_exists('wp_json_encode')) {
    function wp_json_encode($data, int $flags = 0, int $depth = 512) {
        return json_encode($data, $flags | JSON_UNESCAPED_UNICODE, $depth);
    }
}
if (!function_exists('wp_parse_args')) {
    function wp_parse_args($args, array $defaults = []): array {
        if (is_object($args)) {
            $parsed = get_object_vars($args);
        } elseif (is_array($args)) {
            $parsed = $args;
        } else {
            parse_str((string) $args, $parsed);
        }
        return array_merge($defaults, $parsed);
    }
}
if (!function_exists('absint')) {
    function absint($val): int { return abs((int) $val); }
}
if (!function_exists('trailingslashit')) {
    function trailingslashit(string $str): string { return rtrim($str, '/\\') . '/'; }
}
if (!function_exists('wp_trim_words')) {
    function wp_trim_words(string $text, int $numWords = 55, string $more = '&hellip;'): string {
        $words = preg_split('/\s+/u', trim(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($words) || count($words) <= $numWords) {
            return implode(' ', $words ?: []);
        }
        return implode(' ', array_slice($words, 0, $numWords)) . $more;
    }
}
if (!function_exists('strip_shortcodes')) {
    function strip_shortcodes(string $content): string {
        return (string) preg_replace('/\[[^\]]+\]/', '', $content);
    }
}
if (!function_exists('number_format_i18n')) {
    function number_format_i18n($number, int $decimals = 0): string {
        return number_format((float) $number, $decimals);
    }
}
if (!function_exists('checked')) {
    function checked($checked, $current = true, bool $display = true): string {
        $res = ((string) $checked === (string) $current) ? " checked='checked'" : '';
        if ($display) { echo $res; }
        return $res;
    }
}
if (!function_exists('selected')) {
    function selected($selected, $current = true, bool $display = true): string {
        $res = ((string) $selected === (string) $current) ? " selected='selected'" : '';
        if ($display) { echo $res; }
        return $res;
    }
}
if (!function_exists('disabled')) {
    function disabled($disabled, $current = true, bool $display = true): string {
        $res = ((string) $disabled === (string) $current) ? " disabled='disabled'" : '';
        if ($display) { echo $res; }
        return $res;
    }
}

// -----------------------------------------------------------------------------
// Theme, Paths, Assets, Templates & Auth/Context Stubs
// -----------------------------------------------------------------------------
if (!function_exists('get_template_directory')) {
    function get_template_directory(): string { return dirname(__DIR__); }
}
if (!function_exists('get_stylesheet_directory')) {
    function get_stylesheet_directory(): string { return dirname(__DIR__); }
}
if (!function_exists('get_template_directory_uri')) {
    function get_template_directory_uri(): string { return 'http://ese-new-theme.test/wp-content/themes/ese-new-theme'; }
}
if (!function_exists('get_theme_file_path')) {
    function get_theme_file_path(string $file = ''): string {
        $file = ltrim($file, '/');
        return dirname(__DIR__) . ($file !== '' ? DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file) : '');
    }
}
if (!function_exists('get_theme_file_uri')) {
    function get_theme_file_uri(string $file = ''): string {
        $file = ltrim($file, '/');
        return get_template_directory_uri() . ($file !== '' ? '/' . $file : '');
    }
}
if (!function_exists('wp_parse_url')) {
    function wp_parse_url(string $url, int $component = -1) {
        return parse_url($url, $component);
    }
}
if (!function_exists('sanitize_title')) {
    function sanitize_title(string $title, string $fallback = '', string $context = 'save'): string {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $title), '-'));
        return $slug !== '' ? $slug : $fallback;
    }
}
if (!function_exists('wp_get_nav_menus')) {
    function wp_get_nav_menus(array $args = []): array { return []; }
}
if (!function_exists('wp_get_nav_menu_object')) {
    function wp_get_nav_menu_object($menu) { return false; }
}
if (!function_exists('wp_get_nav_menu_items')) {
    function wp_get_nav_menu_items($menu, array $args = []): array { return []; }
}
if (!function_exists('home_url')) {
    function home_url(string $path = '/'): string {
        return 'http://ese-new-theme.test/' . ltrim($path, '/');
    }
}
if (!function_exists('add_query_arg')) {
    function add_query_arg($key, $val = '', string $url = ''): string {
        if (is_array($key)) {
            $url = (string) $val;
            $params = $key;
        } else {
            $params = [(string) $key => $val];
        }
        $parts = parse_url($url ?: home_url('/'));
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        foreach ($params as $k => $v) {
            if ($v === false) {
                unset($query[$k]);
            } else {
                $query[$k] = $v;
            }
        }
        $base = (isset($parts['scheme']) ? $parts['scheme'] . '://' : '')
            . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . ($parts['path'] ?? '');
        $qs = http_build_query($query);
        return $base . ($qs !== '' ? '?' . $qs : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
}
if (!function_exists('remove_query_arg')) {
    function remove_query_arg($keys, string $url = ''): string {
        $params = [];
        foreach ((array) $keys as $k) {
            $params[$k] = false;
        }
        return add_query_arg($params, $url);
    }
}
if (!function_exists('site_url')) {
    function site_url(string $path = '/'): string { return home_url($path); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string {
        return 'http://ese-new-theme.test/wp-admin/' . ltrim($path, '/');
    }
}
if (!function_exists('wp_login_url')) {
    function wp_login_url(string $redirect = ''): string {
        return home_url('/wp-login.php') . ($redirect !== '' ? '?redirect_to=' . rawurlencode($redirect) : '');
    }
}
if (!function_exists('wp_registration_url')) {
    function wp_registration_url(): string { return home_url('/wp-login.php?action=register'); }
}
if (!function_exists('wp_lostpassword_url')) {
    function wp_lostpassword_url(string $redirect = ''): string { return home_url('/wp-login.php?action=lostpassword'); }
}
if (!function_exists('wp_logout_url')) {
    function wp_logout_url(string $redirect = ''): string { return home_url('/wp-login.php?action=logout'); }
}
if (!function_exists('wp_upload_dir')) {
    function wp_upload_dir(): array {
        $base = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ese-theme-test-uploads';
        return [
            'basedir' => $base,
            'baseurl' => 'http://ese-new-theme.test/wp-content/uploads',
            'error'   => false,
        ];
    }
}
if (!function_exists('wp_mkdir_p')) {
    function wp_mkdir_p(string $target): bool {
        return is_dir($target) || @mkdir($target, 0777, true);
    }
}
if (!function_exists('wp_enqueue_style')) {
    function wp_enqueue_style(string $handle, string $src = '', array $deps = [], $ver = false, string $media = 'all'): void {
        $GLOBALS['__es_styles'][$handle] = ['src' => $src, 'deps' => $deps, 'ver' => $ver, 'media' => $media];
    }
}
if (!function_exists('wp_enqueue_script')) {
    function wp_enqueue_script(string $handle, string $src = '', array $deps = [], $ver = false, $inFooter = false): void {
        $GLOBALS['__es_scripts'][$handle] = ['src' => $src, 'deps' => $deps, 'ver' => $ver];
    }
}
if (!function_exists('wp_dequeue_script')) {
    function wp_dequeue_script(string $handle): void {
        unset($GLOBALS['__es_scripts'][$handle]);
    }
}
if (!function_exists('wp_add_inline_style')) {
    function wp_add_inline_style(string $handle, string $data): bool {
        $GLOBALS['__es_inline_styles'][$handle][] = $data;
        return true;
    }
}
if (!function_exists('wp_localize_script')) {
    function wp_localize_script(string $handle, string $objectName, array $l10n): bool { return true; }
}
if (!function_exists('wp_style_is')) {
    function wp_style_is(string $handle, string $list = 'enqueued'): bool { return isset($GLOBALS['__es_styles'][$handle]); }
}
if (!function_exists('wp_script_is')) {
    function wp_script_is(string $handle, string $list = 'enqueued'): bool { return isset($GLOBALS['__es_scripts'][$handle]); }
}
if (!function_exists('wp_enqueue_media')) {
    function wp_enqueue_media(): void {}
}
if (!function_exists('add_theme_support')) {
    function add_theme_support(string $feature, $args = null): void {}
}
if (!function_exists('add_post_type_support')) {
    function add_post_type_support(string $postType, $supports): void {}
}
if (!function_exists('register_nav_menus')) {
    function register_nav_menus(array $locations = []): void {}
}
if (!function_exists('has_nav_menu')) {
    function has_nav_menu(string $location): bool { return false; }
}
if (!function_exists('wp_nav_menu')) {
    function wp_nav_menu(array $args = []): void {}
}
if (!function_exists('register_post_type')) {
    function register_post_type(string $postType, array $args = []): void {}
}
if (!function_exists('register_taxonomy')) {
    function register_taxonomy(string $tax, $objectType, array $args = []): void {}
}
if (!function_exists('post_type_exists')) {
    function post_type_exists(string $postType): bool { return in_array($postType, ['post', 'page', 'projects'], true); }
}
if (!function_exists('taxonomy_exists')) {
    function taxonomy_exists(string $taxonomy): bool { return in_array($taxonomy, ['category', 'post_tag', 'city', 'project_type', 'product_cat', 'pa_ip-rating', 'pa_voltage'], true); }
}
if (!function_exists('is_admin')) {
    function is_admin(): bool { return (bool) $GLOBALS['__es_is_admin']; }
}
if (!function_exists('wp_doing_ajax')) {
    function wp_doing_ajax(): bool { return false; }
}
if (!function_exists('current_user_can')) {
    function current_user_can(string $cap): bool { return true; }
}
if (!function_exists('get_current_user_id')) {
    function get_current_user_id(): int { return (int) $GLOBALS['__es_current_user']; }
}
if (!function_exists('wp_set_current_user')) {
    function wp_set_current_user($id): WP_User {
        $GLOBALS['__es_current_user'] = (int) $id;
        return new WP_User((int) $id);
    }
}
if (!function_exists('wp_get_current_user')) {
    function wp_get_current_user(): WP_User { return new WP_User((int) $GLOBALS['__es_current_user']); }
}
if (!function_exists('is_user_logged_in')) {
    function is_user_logged_in(): bool { return (int) $GLOBALS['__es_current_user'] > 0; }
}
if (!function_exists('get_users')) {
    function get_users(array $args = []): array {
        if (($args['fields'] ?? '') === 'ID') {
            return [1];
        }
        return [new WP_User(1)];
    }
}
if (!function_exists('wp_create_nonce')) {
    function wp_create_nonce($action = -1): string { return 'test_nonce_' . md5((string) $action); }
}
if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($nonce, $action = -1): int {
        return ((string) $nonce === wp_create_nonce($action)) ? 1 : 0;
    }
}
if (!function_exists('wp_nonce_field')) {
    function wp_nonce_field($action = -1, string $name = '_wpnonce', bool $referer = true, bool $display = true): string {
        $out = '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(wp_create_nonce($action)) . '" />';
        if ($display) { echo $out; }
        return $out;
    }
}
if (!function_exists('determine_locale')) {
    function determine_locale(): string { return 'fa_IR'; }
}
if (!function_exists('get_locale')) {
    function get_locale(): string { return 'fa_IR'; }
}
if (!function_exists('is_rtl')) {
    function is_rtl(): bool { return true; }
}
if (!function_exists('has_site_icon')) {
    function has_site_icon(): bool { return false; }
}
if (!function_exists('is_front_page')) {
    function is_front_page(): bool { return (bool) ($GLOBALS['wp_query']->is_front_page ?? false); }
}
if (!function_exists('is_home')) {
    function is_home(): bool { return (bool) ($GLOBALS['wp_query']->is_home ?? false); }
}
if (!function_exists('is_singular')) {
    function is_singular($postTypes = ''): bool { return (bool) ($GLOBALS['wp_query']->is_singular ?? false); }
}
if (!function_exists('is_page')) {
    function is_page($page = ''): bool { return false; }
}
if (!function_exists('is_page_template')) {
    function is_page_template($template = ''): bool {
        return ($GLOBALS['__es_test_page_template'] ?? '') === $template;
    }
}
if (!function_exists('is_404')) {
    function is_404(): bool { return (bool) ($GLOBALS['wp_query']->is_404 ?? false); }
}
if (!function_exists('is_search')) {
    function is_search(): bool { return false; }
}
if (!function_exists('is_tax')) {
    function is_tax($tax = '', $term = ''): bool { return false; }
}
if (!function_exists('is_category')) {
    function is_category($cat = ''): bool { return false; }
}
if (!function_exists('is_tag')) {
    function is_tag($tag = ''): bool { return false; }
}
if (!function_exists('is_post_type_archive')) {
    function is_post_type_archive($postTypes = ''): bool { return false; }
}
if (!function_exists('is_archive')) {
    function is_archive(): bool { return false; }
}
if (!function_exists('get_the_archive_title')) {
    function get_the_archive_title(): string { return ''; }
}
if (!function_exists('get_the_archive_description')) {
    function get_the_archive_description(): string { return ''; }
}
if (!function_exists('get_the_excerpt')) {
    function get_the_excerpt($post = null): string { return ''; }
}
if (!function_exists('wp_get_document_title')) {
    function wp_get_document_title(): string { return 'عرفان صنعت اصفهان'; }
}
if (!function_exists('is_preview')) {
    function is_preview(): bool { return false; }
}
if (!function_exists('get_queried_object')) {
    function get_queried_object() { return null; }
}
if (!function_exists('get_queried_object_id')) {
    function get_queried_object_id(): int { return 0; }
}
if (!function_exists('get_the_ID')) {
    function get_the_ID(): int { return 0; }
}
if (!function_exists('wp_reset_postdata')) {
    function wp_reset_postdata(): void {}
}
if (!function_exists('get_the_content')) {
    function get_the_content($moreLinkText = null, $stripTeaser = false, $post = null) {
        $postObj = is_object($post) ? $post : null;
        return $postObj ? (string) ($postObj->post_content ?? '') : '';
    }
}
if (!function_exists('get_the_date')) {
    function get_the_date(string $format = '', $post = null): string {
        $timestamp = function_exists('get_post_time') ? (int) get_post_time('U', false, $post) : time();
        return date($format !== '' ? $format : 'Y-m-d', $timestamp ?: time());
    }
}
if (!function_exists('get_the_modified_date')) {
    function get_the_modified_date(string $format = '', $post = null): string {
        return get_the_date($format, $post);
    }
}
if (!function_exists('get_the_title')) {
    function get_the_title($post = 0): string { return 'عنوان نمونه'; }
}
if (!function_exists('the_title')) {
    function the_title(string $before = '', string $after = '', bool $display = true): string {
        $t = $before . get_the_title() . $after;
        if ($display) { echo $t; }
        return $t;
    }
}
if (!function_exists('the_title_attribute')) {
    function the_title_attribute(array $args = []): void { echo esc_attr(get_the_title()); }
}
if (!function_exists('get_permalink')) {
    function get_permalink($post = 0): string { return home_url('/'); }
}
if (!function_exists('get_post_type_archive_link')) {
    function get_post_type_archive_link(string $postType): string { return home_url('/' . $postType . '/'); }
}
if (!function_exists('get_pages')) {
    function get_pages(array $args = []): array { return []; }
}
if (!function_exists('get_post')) {
    function get_post($post = null) { return null; }
}
if (!function_exists('get_page_by_path')) {
    function get_page_by_path(string $pagePath, string $output = OBJECT, $postType = 'page') { return null; }
}
if (!function_exists('get_post_field')) {
    function get_post_field(string $field, $post = null): string { return ''; }
}
if (!function_exists('get_edit_post_link')) {
    function get_edit_post_link($id = 0, string $context = 'display'): string { return ''; }
}
if (!function_exists('get_categories')) {
    function get_categories(array $args = []): array { return []; }
}
if (!function_exists('get_term_link')) {
    function get_term_link($term, string $taxonomy = ''): WP_Error|string {
        $key = is_object($term) ? ($term->term_id ?? 0) : $term;
        return $GLOBALS['__es_term_links'][$taxonomy][$key] ?? new WP_Error('invalid_term');
    }
}
if (!function_exists('get_terms')) {
    function get_terms($args = []): array { return []; }
}
if (!function_exists('get_posts')) {
    function get_posts(array $args = []): array { return []; }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error($thing): bool { return $thing instanceof WP_Error; }
}
if (!function_exists('wp_list_pluck')) {
    function wp_list_pluck(array $list, string $field): array {
        return array_map(static fn($item) => is_array($item) ? ($item[$field] ?? null) : ($item->$field ?? null), $list);
    }
}
if (!function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url(int $id, $size = 'thumbnail'): string { return ''; }
}
if (!function_exists('wp_get_attachment_url')) {
    function wp_get_attachment_url(int $id): string { return ''; }
}
if (!function_exists('get_the_post_thumbnail_url')) {
    function get_the_post_thumbnail_url($post = null, $size = 'post-thumbnail'): string { return ''; }
}
if (!function_exists('get_template_part')) {
    function get_template_part(string $slug, ?string $name = null, array $args = []): void {
        $file = get_theme_file_path($slug . ($name ? "-{$name}" : '') . '.php');
        if (is_file($file)) {
            include $file;
        }
    }
}
if (!function_exists('locate_template')) {
    function locate_template($templateNames, bool $load = false, bool $requireOnce = true): string {
        foreach ((array) $templateNames as $name) {
            $path = get_theme_file_path((string) $name);
            if (is_file($path)) {
                return $path;
            }
        }
        return '';
    }
}
if (!function_exists('get_header')) {
    function get_header(?string $name = null): void {
        $file = get_theme_file_path('header' . ($name ? "-{$name}" : '') . '.php');
        if (is_file($file)) {
            include $file;
        }
    }
}
if (!function_exists('get_footer')) {
    function get_footer(?string $name = null): void {
        $file = get_theme_file_path('footer' . ($name ? "-{$name}" : '') . '.php');
        if (is_file($file)) {
            include $file;
        }
    }
}
if (!function_exists('language_attributes')) {
    function language_attributes(): void { echo 'dir="rtl" lang="fa-IR"'; }
}
if (!function_exists('wp_max_upload_size')) {
    function wp_max_upload_size(): int { return 64 * 1024 * 1024; }
}
if (!function_exists('size_format')) {
    function size_format($bytes, int $decimals = 0): string {
        $bytes = (float) $bytes;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, $decimals) . ' MB';
        }
        return round($bytes / 1024, $decimals) . ' KB';
    }
}
if (!function_exists('get_query_var')) {
    function get_query_var(string $query_var, mixed $default = ''): mixed {
        return $GLOBALS['wp_query']->query_vars[$query_var] ?? $default;
    }
}
if (!function_exists('get_bloginfo')) {
    function get_bloginfo(string $show = '', string $filter = 'raw'): string {
        return match ($show) {
            'version'     => '6.7.0',
            'charset'     => 'UTF-8',
            'name'        => 'عرفان صنعت اصفهان',
            'description' => 'تجهیزات نورپردازی شهری و صنعتی',
            'url', 'wpurl'=> home_url('/'),
            default       => '',
        };
    }
}
if (!function_exists('bloginfo')) {
    function bloginfo(string $show = ''): void {
        if ($show === 'charset') { echo 'UTF-8'; }
    }
}
if (!function_exists('body_class')) {
    function body_class($class = ''): void {
        $classes = is_array($class) ? $class : preg_split('/\s+/', trim((string) $class), -1, PREG_SPLIT_NO_EMPTY);
        $classes = apply_filters('body_class', $classes, []);
        echo 'class="' . esc_attr(implode(' ', array_unique($classes))) . '"';
    }
}
if (!function_exists('post_class')) {
    function post_class($class = ''): void {
        echo 'class="' . esc_attr(is_array($class) ? implode(' ', $class) : (string) $class) . '"';
    }
}
if (!function_exists('wp_head')) {
    function wp_head(): void { do_action('wp_head'); }
}
if (!function_exists('wp_body_open')) {
    function wp_body_open(): void { do_action('wp_body_open'); }
}
if (!function_exists('wp_footer')) {
    function wp_footer(): void { do_action('wp_footer'); }
}
if (!function_exists('is_product_taxonomy')) {
    function is_product_taxonomy(): bool { return false; }
}
if (!function_exists('wp_get_theme')) {
    function wp_get_theme() {
        return new class {
            public function get(string $h): string {
                return $h === 'Version' ? (defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '2.6.3') : 'Erfan Sanat';
            }
        };
    }
}

require_once $themeRoot . '/functions.php';
