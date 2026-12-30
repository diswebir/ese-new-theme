<?php
/**
 * Controllable WordPress shims shared by the language-map tests (#33).
 *
 * Load BEFORE tests/bootstrap.php so these win over its fallbacks. Every test
 * runs in its own PHP process, so the globals below start clean per file.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__lm'] = [
    'posts'      => [],   // id => WP_Post (created after bootstrap via lm_post())
    'terms'      => [],   // id => WP_Term
    'permalinks' => [],   // post id => url
    'term_links' => [],   // term id => url
    'caps'       => [],   // 'cap' or 'cap:id' => bool ; missing => false
    'qo'         => null, // queried object
    'is_shop'    => false,
    'json'       => null,
    'http'       => [],   // url => ['code' => int, 'location' => string, 'body' => string] | 'error'
    'http_log'   => [],
    'post_types' => ['post', 'page', 'product', 'projects'],
    'taxonomies' => ['product_cat', 'product_brand', 'project_type', 'city'],
    'meta_hooks' => [],
    'files'      => [],
    'cron'       => [],
    'now'        => 1767000000,
];

final class LmJsonSent extends \RuntimeException {}

function lm_cap(string $cap, int $id = 0): bool {
    $caps = $GLOBALS['__lm']['caps'];
    if ($id > 0 && array_key_exists($cap . ':' . $id, $caps)) {
        return (bool) $caps[$cap . ':' . $id];
    }
    return (bool) ($caps[$cap] ?? false);
}

function current_user_can(string $cap, ...$args): bool { return lm_cap($cap, (int) ($args[0] ?? 0)); }
function check_ajax_referer($action = -1, $queryArg = false, $stop = true) {
    $nonce = (string) ($_POST[$queryArg ?: '_ajax_nonce'] ?? $_REQUEST[$queryArg ?: '_ajax_nonce'] ?? '');
    return wp_verify_nonce($nonce, $action) ? 1 : false;
}
function wp_send_json_error($data = null, $status = null, $flags = 0): void {
    $GLOBALS['__lm']['json'] = ['ok' => false, 'data' => $data, 'status' => $status];
    throw new LmJsonSent('error');
}
function wp_send_json_success($data = null, $status = null, $flags = 0): void {
    $GLOBALS['__lm']['json'] = ['ok' => true, 'data' => $data, 'status' => $status];
    throw new LmJsonSent('success');
}
function wp_die($message = '', $title = '', $args = []): void { throw new LmJsonSent('die:' . (is_scalar($message) ? (string) $message : '')); }

function get_post($post = null, $output = OBJECT, $filter = 'raw') {
    $id = is_object($post) ? (int) $post->ID : (int) $post;
    return $GLOBALS['__lm']['posts'][$id] ?? null;
}
function get_term($term, $taxonomy = '', $output = OBJECT, $filter = 'raw') {
    $id = is_object($term) ? (int) $term->term_id : (int) $term;
    return $GLOBALS['__lm']['terms'][$id] ?? null;
}
function get_post_type($post = null) {
    $p = get_post($post);
    return $p ? $p->post_type : false;
}
function get_permalink($post = 0, $leavename = false) {
    $id = is_object($post) ? (int) $post->ID : (int) $post;
    return $GLOBALS['__lm']['permalinks'][$id] ?? ('http://ese-new-theme.test/?p=' . $id);
}
function get_term_link($term, $taxonomy = '') {
    $id = is_object($term) ? (int) $term->term_id : (int) $term;
    return $GLOBALS['__lm']['term_links'][$id] ?? new WP_Error('invalid_term', 'no link');
}
function get_post_types($args = [], $output = 'names', $operator = 'and'): array {
    $names = $GLOBALS['__lm']['post_types'];
    return array_combine($names, $names);
}
function post_type_exists(string $postType): bool { return in_array($postType, $GLOBALS['__lm']['post_types'], true); }
function taxonomy_exists(string $taxonomy): bool { return in_array($taxonomy, $GLOBALS['__lm']['taxonomies'], true); }
function get_post_type_object($postType) {
    return in_array($postType, $GLOBALS['__lm']['post_types'], true)
        ? (object) ['name' => $postType, 'labels' => (object) ['name' => $postType, 'singular_name' => $postType], 'has_archive' => $postType === 'projects']
        : null;
}
function get_taxonomy($taxonomy) {
    return taxonomy_exists($taxonomy) ? (object) ['name' => $taxonomy, 'labels' => (object) ['name' => $taxonomy, 'singular_name' => $taxonomy]] : false;
}
function get_queried_object() { return $GLOBALS['__lm']['qo']; }
function get_queried_object_id(): int {
    $qo = $GLOBALS['__lm']['qo'];
    if ($qo instanceof WP_Post) { return (int) $qo->ID; }
    if ($qo instanceof WP_Term) { return (int) $qo->term_id; }
    return 0;
}
function get_the_ID() { return get_queried_object_id(); }
function is_search(): bool { return !empty($GLOBALS['__lm']['search']); }
if (!function_exists('__return_false')) {
    function __return_false(): bool { return false; }
}
if (!function_exists('__return_true')) {
    function __return_true(): bool { return true; }
}
function is_shop(): bool { return (bool) $GLOBALS['__lm']['is_shop']; }
function wc_get_page_id(string $page): int { return $page === 'shop' ? 50 : 0; }
function is_tax($taxonomy = '', $term = ''): bool {
    $qo = $GLOBALS['__lm']['qo'];
    if (!$qo instanceof WP_Term) { return false; }
    return $taxonomy === '' || in_array($qo->taxonomy, (array) $taxonomy, true);
}
function is_category($category = ''): bool { $qo = $GLOBALS['__lm']['qo']; return $qo instanceof WP_Term && $qo->taxonomy === 'category'; }
function is_tag($tag = ''): bool { $qo = $GLOBALS['__lm']['qo']; return $qo instanceof WP_Term && $qo->taxonomy === 'post_tag'; }
if (!function_exists('get_post_stati')) {
    function get_post_stati($args = [], $output = 'names', $operator = 'and'): array {
        $all = ['publish', 'future', 'draft', 'pending', 'private', 'trash', 'auto-draft', 'inherit'];
        return array_combine($all, $all);
    }
}
if (!function_exists('post_password_required')) {
    function post_password_required($post = null): bool {
        $post = $post === null ? ($GLOBALS['__lm']['qo'] ?? null) : (is_object($post) ? $post : get_post((int) $post));
        return $post instanceof WP_Post && (string) ($post->post_password ?? '') !== '';
    }
}
function is_singular($postTypes = ''): bool { return $GLOBALS['__lm']['qo'] instanceof WP_Post; }
function is_post_type_archive($postTypes = ''): bool { $a = (string) ($GLOBALS['__lm']['pta'] ?? ''); return $a !== '' && ($postTypes === '' || in_array($a, (array) $postTypes, true)); }

function lm_meta_hook(string $type, string $action, int $id, string $key, $value): void {
    $GLOBALS['__lm']['meta_hooks'][] = "{$action}_{$type}_meta:{$id}:{$key}";
    do_action("{$action}_{$type}_meta", 0, $id, $key, $value);
}
function update_post_meta(int $postId, string $key, $value, $prev = ''): bool {
    $existed = array_key_exists($key, $GLOBALS['__es_post_meta'][$postId] ?? []);
    if ($existed && $GLOBALS['__es_post_meta'][$postId][$key] === $value) {
        return false;
    }
    $GLOBALS['__es_post_meta'][$postId][$key] = $value;
    lm_meta_hook('post', $existed ? 'updated' : 'added', $postId, $key, $value);
    return true;
}
function delete_post_meta(int $postId, string $key, $value = ''): bool {
    if (!array_key_exists($key, $GLOBALS['__es_post_meta'][$postId] ?? [])) {
        return false;
    }
    unset($GLOBALS['__es_post_meta'][$postId][$key]);
    lm_meta_hook('post', 'deleted', $postId, $key, $value);
    return true;
}
function get_term_meta(int $termId, string $key = '', bool $single = false) {
    $val = $GLOBALS['__es_term_meta'][$termId][$key] ?? null;
    return $single ? ($val ?? '') : ($val !== null ? [$val] : []);
}
function update_term_meta(int $termId, string $key, $value, $prev = '') {
    $existed = array_key_exists($key, $GLOBALS['__es_term_meta'][$termId] ?? []);
    if ($existed && $GLOBALS['__es_term_meta'][$termId][$key] === $value) {
        return false;
    }
    $GLOBALS['__es_term_meta'][$termId][$key] = $value;
    lm_meta_hook('term', $existed ? 'updated' : 'added', $termId, $key, $value);
    return true;
}
function delete_term_meta(int $termId, string $key, $value = ''): bool {
    if (!array_key_exists($key, $GLOBALS['__es_term_meta'][$termId] ?? [])) {
        return false;
    }
    unset($GLOBALS['__es_term_meta'][$termId][$key]);
    lm_meta_hook('term', 'deleted', $termId, $key, $value);
    return true;
}
/** One meta_query clause (=, IN or REGEXP), like WP_Meta_Query / MySQL for these args. */
function lm_meta_clause(array $c, array $store, int $id): bool {
    $v = $store[$id][$c['key']] ?? null;
    if ($v === null) {
        return false;
    }
    if (strtoupper((string) ($c['compare'] ?? '=')) === 'REGEXP') {
        // A pattern above the engine's limit errors out: $wpdb keeps last_error, the query finds nothing (A5-2).
        $max = (int) ($GLOBALS['__lm']['regexp_max'] ?? 0);
        if ($max > 0 && strlen((string) $c['value']) > $max) {
            if (isset($GLOBALS['wpdb']) && is_object($GLOBALS['wpdb']) && property_exists($GLOBALS['wpdb'], 'last_error')) {
                $GLOBALS['wpdb']->last_error = 'regular expression is too large';
            }
            return false;
        }
        // MySQL's REGEXP follows the column collation: case-insensitive under *_ci.
        return preg_match("\x01" . (string) $c['value'] . "\x01u" . (!empty($GLOBALS['__lm']['meta_ci']) ? 'i' : ''), (string) $v) === 1;
    }
    $want = array_map('strval', (array) ($c['value'] ?? []));
    $v    = (string) $v;
    if (!empty($GLOBALS['__lm']['meta_ci'])) {
        $want = array_map('mb_strtolower', $want);
        $v    = mb_strtolower($v);
    }
    return strtoupper((string) ($c['compare'] ?? '=')) === 'IN' ? in_array($v, $want, true) : $v === ($want[0] ?? '');
}
/** meta_key/meta_value or a meta_query (clauses joined by its relation), like WP_Meta_Query for these args. */
function lm_meta_match(array $args, array $store, int $id): bool {
    if (isset($args['meta_query']) && is_array($args['meta_query']) && $args['meta_query'] !== []) {
        $q  = $args['meta_query'];
        $or = strtoupper((string) ($q['relation'] ?? 'AND')) === 'OR';
        unset($q['relation']);
        foreach ($q as $c) {
            $hit = is_array($c) && isset($c['key']) && lm_meta_clause($c, $store, $id);
            if ($or && $hit) {
                return true;
            }
            if (!$or && !$hit) {
                return false;
            }
        }
        return !$or;
    }
    if (isset($args['meta_key'])) {
        $v = $store[$id][$args['meta_key']] ?? null;
        return !($v === null || (isset($args['meta_value']) && (string) $v !== (string) $args['meta_value']));
    }
    return true;
}
function get_posts(array $args = []): array {
    $GLOBALS['__lm']['n_get_posts'] = ($GLOBALS['__lm']['n_get_posts'] ?? 0) + 1;
    $GLOBALS['__lm']['args_get_posts'] = $args; // the last call's args (A6-1)
    $out = [];
    $status = $args['post_status'] ?? 'publish';
    foreach ($GLOBALS['__lm']['posts'] as $id => $p) {
        $st = (string) ($p->post_status ?? 'publish');
        // 'any' leaves out the statuses registered with exclude_from_search: trash, auto-draft.
        if ($status === 'any' ? in_array($st, ['trash', 'auto-draft'], true) : !in_array($st, (array) $status, true)) {
            continue;
        }
        if (!lm_meta_match($args, $GLOBALS['__es_post_meta'] ?? [], (int) $id)) {
            continue;
        }
        $out[] = ($args['fields'] ?? '') === 'ids' ? $id : $p;
    }
    return $out;
}
function get_terms($args = []) {
    $GLOBALS['__lm']['n_get_terms'] = ($GLOBALS['__lm']['n_get_terms'] ?? 0) + 1;
    $GLOBALS['__lm']['args_get_terms'] = $args; // the last call's args (A6-1)
    $out = [];
    foreach ($GLOBALS['__lm']['terms'] as $id => $t) {
        if (!empty($args['taxonomy']) && !in_array($t->taxonomy, (array) $args['taxonomy'], true)) {
            continue;
        }
        if (!lm_meta_match($args, $GLOBALS['__es_term_meta'] ?? [], (int) $id)) {
            continue;
        }
        $out[] = ($args['fields'] ?? '') === 'ids' ? $id : $t;
    }
    return $out;
}
function time_now_lm(): int { return (int) $GLOBALS['__lm']['now']; }

function lm_http(string $url, array $args, string $method) {
    $GLOBALS['__lm']['http_log'][] = [$method, $url, $args];
    if (isset($GLOBALS['__lm']['on_http']) && is_callable($GLOBALS['__lm']['on_http'])) {
        ($GLOBALS['__lm']['on_http'])($url, $args, $method);
    }
    $r = $GLOBALS['__lm']['http'][$url] ?? ['code' => 404];
    if ($r === 'error') {
        return new WP_Error('http_request_failed', 'timeout');
    }
    $loc = $r['location'] ?? '';
    return ['response' => ['code' => (int) $r['code']], 'headers' => ['location' => is_array($loc) ? $loc : (string) $loc], 'body' => (string) ($r['body'] ?? '')];
}
function wp_safe_remote_head($url, $args = []) { return lm_http((string) $url, (array) $args, 'HEAD'); }
function wp_safe_remote_get($url, $args = []) { return lm_http((string) $url, (array) $args, 'GET'); }
function wp_remote_retrieve_response_code($response) { return is_array($response) ? (int) ($response['response']['code'] ?? 0) : ''; }
// Like WP_HTTP_Requests_Response: a header sent more than once comes back as an array.
function wp_remote_retrieve_header($response, $header) { return is_array($response) ? ($response['headers'][strtolower((string) $header)] ?? '') : ''; }
function wp_remote_retrieve_body($response) { return is_array($response) ? (string) ($response['body'] ?? '') : ''; }
function wp_next_scheduled($hook, $args = []) { return $GLOBALS['__lm']['cron'][$hook] ?? false; }
function wp_schedule_event($timestamp, $recurrence, $hook, $args = [], $wpError = false) { $GLOBALS['__lm']['cron'][$hook] = $timestamp; return true; }
function wp_clear_scheduled_hook($hook, $args = [], $wpError = false) { unset($GLOBALS['__lm']['cron'][$hook]); return 1; }
function wp_cache_get($key, $group = '', $force = false, &$found = null) { $found = isset($GLOBALS['__lm']['cache'][$group][$key]); return $GLOBALS['__lm']['cache'][$group][$key] ?? false; }
function wp_cache_set($key, $data, $group = '', $expire = 0) { $GLOBALS['__lm']['cache'][$group][$key] = $data; return true; }
function wp_cache_delete($key, $group = '') { unset($GLOBALS['__lm']['cache'][$group][$key]); return true; }
function url_to_postid(string $url): int {
    foreach ($GLOBALS['__lm']['permalinks'] as $id => $link) {
        if (rtrim($link, '/') === rtrim($url, '/')) {
            return (int) $id;
        }
    }
    return 0;
}
function get_edit_post_link($id = 0, $context = 'display') { return 'http://ese-new-theme.test/wp-admin/post.php?post=' . (int) $id . '&action=edit'; }
function get_edit_term_link($term, $taxonomy = '', $objectType = '') { return 'http://ese-new-theme.test/wp-admin/term.php?tag_ID=' . (int) (is_object($term) ? $term->term_id : $term); }
function wp_generate_password($length = 12, $special = true, $extra = false) { return substr(str_repeat('abcdef0123456789', 4), 0, (int) $length); }

/** Helpers for the tests themselves (called after bootstrap). */
function lm_post(int $id, string $type, string $title, string $slug, string $permalink): WP_Post {
    $p = new WP_Post(['ID' => $id, 'post_type' => $type, 'post_title' => $title, 'post_name' => $slug, 'post_status' => 'publish']);
    $GLOBALS['__lm']['posts'][$id] = $p;
    $GLOBALS['__lm']['permalinks'][$id] = $permalink;
    return $p;
}
function lm_term(int $id, string $tax, string $name, string $slug, string $link): WP_Term {
    $t = new WP_Term(['term_id' => $id, 'taxonomy' => $tax, 'name' => $name, 'slug' => $slug]);
    $GLOBALS['__lm']['terms'][$id] = $t;
    $GLOBALS['__lm']['term_links'][$id] = $link;
    return $t;
}
function lm_set_options(array $opts): void {
    $current = get_option('ese_theme_options', []);
    update_option('ese_theme_options', array_merge(is_array($current) ? $current : [], $opts));
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }
}
function lm_query(array $flags): void {
    $q = new WP_Query();
    foreach ($flags as $k => $v) {
        $q->{$k} = $v;
    }
    $GLOBALS['wp_query'] = $q;
}
