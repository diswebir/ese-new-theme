<?php
/**
 * Language map service (#33): the single place that reads and writes the link between a
 * Persian page and its twin on the separate /en and /ar WordPress installs.
 *
 * Storage (no custom table):
 *  - posts: post meta hrefmeta_en / hrefmeta_ar (the keys projects already use)
 *  - terms: term meta hrefmeta_en / hrefmeta_ar
 *  - home, shop, blog, projects archive: option es_lang_map_static
 *  - last check per language: _es_lang_status (array) + flat _es_lang_code_{lang} for SQL
 *  - last 10 checks: _es_lang_history; dismissed suggestions: _es_lang_dismissed
 *
 * Header switcher, hreflang and the admin screen all read through this class.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

final class LanguageMap {

    public const META           = ['en' => 'hrefmeta_en', 'ar' => 'hrefmeta_ar'];
    public const STATUS_META    = '_es_lang_status';
    public const CODE_META      = '_es_lang_code_';
    public const HISTORY_META   = '_es_lang_history';
    public const DISMISSED_META = '_es_lang_dismissed';
    public const STATIC_OPTION  = 'es_lang_map_static';
    public const VERSION_OPTION = 'es_lang_map_ver';
    public const LAST_CHECK     = 'es_lang_map_last_check';
    public const HISTORY_MAX    = 10;
    public const DISMISSED_MAX  = 20;
    /** Decoded path + query length above which findOwner() skips the REGEXP and uses the owner index (A5-2). */
    public const OWNER_REGEXP_MAX = 600;
    /** REGEXP pattern size in bytes above which findOwner() uses the owner index too (A6-2). */
    public const OWNER_REGEXP_BYTES = 8000;
    /**
     * What findOwner() returns when neither its REGEXP query nor the owner index could be
     * read (A6-3): not a row key, and never "no owner". Callers refuse the URL.
     */
    public const OWNER_UNKNOWN = '?unknown';

    /** @var array{0: string, 1: int|string}|null|false false = not resolved yet */
    private static array|null|false $current = false;

    // ------------------------------------------------------------------ keys

    /**
     * 'p:12' → ['post', 12], 't:4' → ['term', 4], 's:home' → ['static', 'home'].
     *
     * @return array{0: string, 1: int|string}|null
     */
    public static function parseKey(string $key): ?array {
        if (preg_match('/^p:([1-9]\d{0,19})$/', $key, $m)) {
            return ['post', (int) $m[1]];
        }
        if (preg_match('/^t:([1-9]\d{0,19})$/', $key, $m)) {
            return ['term', (int) $m[1]];
        }
        if (preg_match('/^s:([a-z_]{1,40})$/', $key, $m)) {
            return ['static', $m[1]];
        }
        return null;
    }

    public static function rowKey(string $kind, int|string $id): string {
        return ($kind === 'post' ? 'p:' : ($kind === 'term' ? 't:' : 's:')) . $id;
    }

    /**
     * Static rows: key → [Persian label, Persian URL]. Only those that exist on this site.
     *
     * @return array<string, array{title: string, url: string}>
     */
    public static function staticRows(): array {
        $rows = [
            'home' => ['title' => __('صفحه اصلی', 'erfansanat'), 'url' => home_url('/')],
        ];
        if (function_exists('wc_get_page_id')) {
            $shopId = (int) wc_get_page_id('shop');
            $rows['shop'] = [
                'title' => __('فروشگاه', 'erfansanat'),
                'url'   => $shopId > 0 ? (string) get_permalink($shopId) : home_url('/shop/'),
            ];
        }
        $blogUrl = function_exists('es_get_blog_url') ? (string) es_get_blog_url() : '';
        if ($blogUrl === '') {
            $pfp     = (int) get_option('page_for_posts', 0);
            $blogUrl = $pfp > 0 ? (string) get_permalink($pfp) : home_url('/blog/');
        }
        $rows['blog'] = ['title' => __('وبلاگ و مقالات', 'erfansanat'), 'url' => $blogUrl];
        if (post_type_exists('projects')) {
            $archive = function_exists('get_post_type_archive_link') ? get_post_type_archive_link('projects') : '';
            $rows['archive_projects'] = [
                'title' => __('آرشیو پروژه‌ها', 'erfansanat'),
                'url'   => is_string($archive) && $archive !== '' ? $archive : home_url('/projects/'),
            ];
        }
        return $rows;
    }

    public static function exists(string $kind, int|string $id): bool {
        if ($kind === 'static') {
            return is_string($id) && isset(self::staticRows()[$id]);
        }
        if ($kind === 'post') {
            $post = (int) $id > 0 ? get_post((int) $id) : null;
            return $post instanceof \WP_Post && isset(Settings::postTypes()[$post->post_type]);
        }
        if ($kind === 'term') {
            $term = (int) $id > 0 ? get_term((int) $id) : null;
            return $term instanceof \WP_Term && isset(Settings::taxonomies()[$term->taxonomy]);
        }
        return false;
    }

    /**
     * Can the current user edit this row? edit_post / edit_term / manage_options.
     */
    public static function userCanEdit(string $kind, int|string $id): bool {
        if ($kind === 'post') {
            return current_user_can('edit_post', (int) $id);
        }
        if ($kind === 'term') {
            return current_user_can('manage_categories') || current_user_can('edit_term', (int) $id);
        }
        return current_user_can('manage_options');
    }

    public static function titleFor(string $key): string {
        $p = self::parseKey($key);
        if ($p === null) {
            return '';
        }
        [$kind, $id] = $p;
        if ($kind === 'post') {
            $post = get_post((int) $id);
            return $post instanceof \WP_Post ? (string) $post->post_title : '';
        }
        if ($kind === 'term') {
            $term = get_term((int) $id);
            return $term instanceof \WP_Term ? (string) $term->name : '';
        }
        return (string) (self::staticRows()[(string) $id]['title'] ?? '');
    }

    /**
     * The Persian URL of a row (the page itself).
     */
    public static function faUrl(string $kind, int|string $id): string {
        if ($kind === 'post') {
            return (string) get_permalink((int) $id);
        }
        if ($kind === 'term') {
            $link = get_term_link((int) $id);
            return is_string($link) ? $link : '';
        }
        return (string) (self::staticRows()[(string) $id]['url'] ?? '');
    }

    // ------------------------------------------------------------------ read / write

    public static function getUrl(string $kind, int|string $id, string $lang): string {
        if (!isset(self::META[$lang])) {
            return '';
        }
        if ($kind === 'static') {
            $row = self::staticData()[(string) $id] ?? [];
            return is_string($row[$lang] ?? null) ? $row[$lang] : '';
        }
        $val = self::metaGet($kind, (int) $id, self::META[$lang]);
        return is_string($val) ? trim($val) : '';
    }

    /**
     * Store (or, with '', remove) a counterpart URL. The caller validates first.
     * A changed URL drops the previous check result for that language.
     */
    public static function setUrl(string $kind, int|string $id, string $lang, string $url): void {
        if (!isset(self::META[$lang])) {
            return;
        }
        // Every save stores the one canonical spelling (A4-1).
        $url = trim($url) === '' ? '' : UrlValidator::canonicalUrl($url);
        $old = self::getUrl($kind, $id, $lang);
        if ($url === $old) {
            return;
        }
        self::reindexOwner($lang, self::rowKey($kind, $id), $old, $url);
        if ($kind === 'static') {
            $all = self::staticData();
            $key = (string) $id;
            $row = is_array($all[$key] ?? null) ? $all[$key] : [];
            if ($url === '') {
                unset($row[$lang]);
            } else {
                $row[$lang] = $url;
            }
            unset($row['status'][$lang]);
            $all[$key] = $row;
            self::saveStatic($all);
        } elseif ($url === '') {
            self::metaDelete($kind, (int) $id, self::META[$lang]);
        } else {
            self::metaSet($kind, (int) $id, self::META[$lang], $url);
        }
        self::clearStatus($kind, $id, $lang);
        self::bump();
    }

    /**
     * Last check of a language, or null when there is none for the URL stored now.
     *
     * @return array{code: int, final: string, checked: int, url: string}|null
     */
    public static function getStatus(string $kind, int|string $id, string $lang): ?array {
        $all = self::statusData($kind, $id);
        $st  = $all[$lang] ?? null;
        if (!is_array($st) || !isset($st['code'])) {
            return null;
        }
        $current = self::getUrl($kind, $id, $lang);
        if ($current === '' || (string) ($st['url'] ?? '') !== $current) {
            return null;
        }
        return [
            'code'    => (int) $st['code'],
            'final'   => (string) ($st['final'] ?? ''),
            'checked' => (int) ($st['checked'] ?? 0),
            'url'     => $current,
        ];
    }

    /**
     * @return list<array{t: int, l: string, code: int}>
     */
    public static function getHistory(string $kind, int|string $id): array {
        if ($kind === 'static') {
            $h = self::staticData()[(string) $id]['history'] ?? [];
        } else {
            $h = self::metaGet($kind, (int) $id, self::HISTORY_META);
        }
        return is_array($h) ? array_values(array_filter($h, 'is_array')) : [];
    }

    public static function recordCheck(string $kind, int|string $id, string $lang, string $url, int $code, string $final, ?int $time = null): void {
        if (!isset(self::META[$lang])) {
            return;
        }
        $time  = $time ?? time();
        $entry = ['code' => $code, 'final' => $final, 'checked' => $time, 'url' => $url];
        $hist  = self::getHistory($kind, $id);
        array_unshift($hist, ['t' => $time, 'l' => $lang, 'code' => $code]);
        $hist = array_slice($hist, 0, self::HISTORY_MAX);
        $matchesStored = $url !== '' && $url === self::getUrl($kind, $id, $lang);

        if ($kind === 'static') {
            $all = self::staticData();
            $row = is_array($all[(string) $id] ?? null) ? $all[(string) $id] : [];
            $row['status'][$lang] = $entry;
            $row['history']       = $hist;
            $all[(string) $id]    = $row;
            self::saveStatic($all);
            return;
        }
        $status        = self::statusData($kind, $id);
        $status[$lang] = $entry;
        self::metaSet($kind, (int) $id, self::STATUS_META, $status);
        self::metaSet($kind, (int) $id, self::HISTORY_META, $hist);
        if ($matchesStored) {
            self::metaSet($kind, (int) $id, self::CODE_META . $lang, $code);
        }
    }

    public static function clearStatus(string $kind, int|string $id, string $lang): void {
        if ($kind === 'static') {
            $all = self::staticData();
            if (isset($all[(string) $id]['status'][$lang])) {
                unset($all[(string) $id]['status'][$lang]);
                self::saveStatic($all);
            }
            return;
        }
        $status = self::statusData($kind, $id);
        if (isset($status[$lang])) {
            unset($status[$lang]);
            if ($status === []) {
                self::metaDelete($kind, (int) $id, self::STATUS_META);
            } else {
                self::metaSet($kind, (int) $id, self::STATUS_META, $status);
            }
        }
        self::metaDelete($kind, (int) $id, self::CODE_META . $lang);
    }

    /**
     * Meta hook: a hrefmeta_* value changed somewhere else (project metabox, REST, import),
     * so its stored check result belongs to the old URL.
     */
    public static function onMetaChanged(string $kind, int $objectId, string $metaKey): void {
        $lang = array_search($metaKey, self::META, true);
        if (is_string($lang) && $objectId > 0) {
            self::clearStatus($kind, $objectId, $lang);
            self::bump();
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public static function getDismissed(string $kind, int|string $id): array {
        $d = $kind === 'static'
            ? (self::staticData()[(string) $id]['dismissed'] ?? [])
            : self::metaGet($kind, (int) $id, self::DISMISSED_META);
        $out = [];
        foreach (Settings::LANGS as $lang) {
            $out[$lang] = is_array($d) && is_array($d[$lang] ?? null) ? array_values(array_map('strval', $d[$lang])) : [];
        }
        return $out;
    }

    public static function dismiss(string $kind, int|string $id, string $lang, string $url): void {
        if (!isset(self::META[$lang]) || $url === '') {
            return;
        }
        $d = self::getDismissed($kind, $id);
        if (in_array($url, $d[$lang], true)) {
            return;
        }
        array_unshift($d[$lang], $url);
        $d[$lang] = array_slice($d[$lang], 0, self::DISMISSED_MAX);
        if ($kind === 'static') {
            $all = self::staticData();
            $all[(string) $id]['dismissed'] = $d;
            self::saveStatic($all);
        } else {
            self::metaSet($kind, (int) $id, self::DISMISSED_META, $d);
        }
    }

    /**
     * ok (2xx) | redirect (3xx) | broken (4xx, 5xx, network error) | unchecked.
     *
     * @param array{code?: int}|null $status
     */
    public static function health(?array $status): string {
        if ($status === null || !isset($status['code'])) {
            return 'unchecked';
        }
        $code = (int) $status['code'];
        if ($code >= 200 && $code < 300) {
            return 'ok';
        }
        if ($code >= 300 && $code < 400) {
            return 'redirect';
        }
        return 'broken';
    }

    /**
     * Owner index preloaded for a bulk run (CSV preview / apply): "lang|normalized url" →
     * row keys. Null outside a bulk run (A2-5).
     *
     * @var array<string, list<string>>|null
     */
    private static ?array $ownerIndex = null;

    /**
     * Run $fn with every stored en/ar URL loaded once (two SQL queries), so a 5,000-row
     * CSV does not run two meta queries per cell and spelling variant (A2-5). Without
     * $wpdb, or when one of its queries fails (A6-3), the per-URL queries are used.
     *
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public static function withOwnerIndex(callable $fn) {
        $outer = self::$ownerIndex;
        self::$ownerIndex = self::loadOwnerIndex();
        try {
            return $fn();
        } finally {
            self::$ownerIndex = $outer;
        }
    }

    /**
     * The form two stored URLs are compared in, the same for findOwner() and the
     * preloaded index (A3-4, A4-1): scheme and host lowercased (they are
     * case-insensitive), the path in UrlValidator::canonicalPath() form, compared per
     * segment (so %41bc equals Abc and %d9 equals %D9, but a%2Fb stays another path than
     * a/b), the query decoded once, and no trailing slash. The path keeps its case:
     * /en/Alpha and /en/alpha are different pages on the other site, as RFC 3986 has it.
     */
    private static function ownerNorm(string $lang, string $url): string {
        [$head, $path, $rest] = self::ownerParts($url);
        return $lang . '|' . $head . $path . $rest;
    }

    /**
     * The three parts ownerNorm() joins: lowercased head, canonical path, decoded
     * query/fragment, with the trailing slashes of the whole taken off.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private static function ownerParts(string $url): array {
        $url = trim($url);
        preg_match('#^([a-z][a-z0-9+.-]*://[^/?\#]*)?([^?\#]*)(.*)$#is', $url, $m);
        $head = strtolower((string) ($m[1] ?? ''));
        $path = UrlValidator::canonicalPath((string) ($m[2] ?? ''));
        $rest = rawurldecode((string) ($m[3] ?? ''));
        if ($rest === '') {
            $path = rtrim($path, '/');
        } else {
            $rest = rtrim($rest, '/');
        }
        return [$head, $path, $rest];
    }

    /**
     * A MySQL REGEXP that matches every stored spelling whose ownerNorm() equals that of
     * $url (A4-1): each character of the path either literal or percent-encoded in
     * either hex case (an encoded / only encoded, so a%2Fb never meets a/b), the host in
     * either case, any trailing slashes (after a query also %2F, A7-1), and any whitespace
     * or control character (NUL, A9-1) around the whole (A8-1). It only uses
     * syntax that MySQL 5.7, MySQL 8 (ICU) and MariaDB (PCRE) read the same way. Hits are re-checked with ownerNorm(),
     * so a looser match can never make a wrong owner.
     */
    private static function ownerPattern(string $url): string {
        [$head, $path, $rest] = self::ownerParts($url);
        // ownerParts() trims the URL (trim() strips \0 too), so whitespace and control
        // characters stored around it (an import, a plugin write) are allowed at both ends
        // (A8-1, A9-1: [[:space:]] alone misses NUL). POSIX classes: same in Spencer, ICU, PCRE.
        $out = '^[[:space:][:cntrl:]]*';
        foreach (str_split($head) as $c) {
            $out .= ctype_alpha($c) ? '[' . strtolower($c) . strtoupper($c) . ']' : self::regexChar($c);
        }
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            $segments[] = self::regexChars(rawurldecode($segment), false);
        }
        $out .= implode('/', $segments);
        if ($rest !== '') {
            $out .= self::regexChar($rest[0]) . self::regexChars(substr($rest, 1), true);
            // ownerParts() took the query's trailing slashes off after decoding it, so a
            // stored ?q=a%2F compares as ?q=a: the tail allows encoded slashes too (A7-1).
            return $out . '(/|%2[Ff])*[[:space:][:cntrl:]]*$';
        }
        return $out . '/*[[:space:][:cntrl:]]*$';
    }

    /**
     * Each character of $s as (literal|%XX…), or only %XX… where a literal would change the
     * URL (/ ? # in the path). A % may be literal too: older values keep a bare % that
     * canonicalPath() reads as %25 (A5-1); a looser hit is re-checked with ownerNorm().
     */
    private static function regexChars(string $s, bool $inQuery): string {
        $chars = $s === '' ? [] : (mb_check_encoding($s, 'UTF-8') ? (array) preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) : str_split($s));
        $out   = '';
        foreach ($chars as $c) {
            $c   = (string) $c;
            $enc = '';
            foreach (str_split(strtoupper(bin2hex($c)), 2) as $hex) {
                $enc .= '%';
                foreach (str_split($hex) as $h) {
                    $enc .= ctype_alpha($h) ? '[' . $h . strtolower($h) . ']' : $h;
                }
            }
            $literalOk = mb_check_encoding($c, 'UTF-8') && ord($c[0]) >= 0x20 && ord($c[0]) !== 0x7F
                && ($inQuery || !in_array($c, ['/', '?', '#'], true));
            $out .= $literalOk ? '(' . self::regexChar($c) . '|' . $enc . ')' : $enc;
        }
        return $out;
    }

    private static function regexChar(string $c): string {
        return strpbrk($c, '.[]()*+?{}|^$\\') !== false && strlen($c) === 1 ? '\\' . $c : $c;
    }

    /**
     * Post statuses that can own a URL (A3-4): every registered status but trash and
     * auto-draft, the two that WP_Query's 'any' leaves out. Null when the status list is
     * not available; both paths then use 'any' / NOT IN (trash, auto-draft).
     *
     * @return list<string>|null
     */
    private static function ownerStatuses(): ?array {
        if (!function_exists('get_post_stati')) {
            return null;
        }
        $all = array_values(array_diff(array_map('strval', array_keys((array) get_post_stati())), ['trash', 'auto-draft']));
        return $all !== [] ? $all : null;
    }

    /**
     * @return array<string, list<string>>|null
     */
    private static function loadOwnerIndex(): ?array {
        global $wpdb;
        if (!is_object($wpdb) || !method_exists($wpdb, 'get_results') || !method_exists($wpdb, 'prepare')) {
            return null;
        }
        $index = [];
        $add   = static function (string $lang, string $url, string $key) use (&$index): void {
            if ($url !== '') {
                $index[self::ownerNorm($lang, $url)][] = $key;
            }
        };
        $byKey = array_flip(self::META);
        $types = array_keys(Settings::postTypes());
        if ($types !== []) {
            // The same statuses findOwner() asks get_posts() for (A3-4).
            $stati = self::ownerStatuses() ?? ['trash', 'auto-draft'];
            $args  = array_merge(array_values(self::META), $types, $stati);
            $rows  = $wpdb->get_results($wpdb->prepare(
                "SELECT m.post_id AS id, m.meta_key, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id "
                . 'WHERE m.meta_key IN (' . implode(', ', array_fill(0, count(self::META), '%s')) . ') '
                . 'AND p.post_type IN (' . implode(', ', array_fill(0, count($types), '%s')) . ') '
                . 'AND p.post_status ' . (self::ownerStatuses() === null ? 'NOT ' : '') . 'IN (' . implode(', ', array_fill(0, count($stati), '%s')) . ')',
                $args
            ), ARRAY_A);
            if (self::ownerQueryFailed()) {
                return null; // a partial index would read as "no owner" (A6-3)
            }
            foreach ((array) $rows as $r) {
                $lang = $byKey[(string) ($r['meta_key'] ?? '')] ?? null;
                if ($lang !== null) {
                    $add($lang, (string) ($r['meta_value'] ?? ''), self::rowKey('post', (int) ($r['id'] ?? 0)));
                }
            }
        }
        $taxes = array_keys(Settings::taxonomies());
        if ($taxes !== []) {
            $args = array_merge(array_values(self::META), $taxes);
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT m.term_id AS id, m.meta_key, m.meta_value FROM {$wpdb->termmeta} m INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = m.term_id "
                . 'WHERE m.meta_key IN (' . implode(', ', array_fill(0, count(self::META), '%s')) . ') '
                . 'AND tt.taxonomy IN (' . implode(', ', array_fill(0, count($taxes), '%s')) . ')',
                $args
            ), ARRAY_A);
            if (self::ownerQueryFailed()) {
                return null;
            }
            foreach ((array) $rows as $r) {
                $lang = $byKey[(string) ($r['meta_key'] ?? '')] ?? null;
                if ($lang !== null) {
                    $add($lang, (string) ($r['meta_value'] ?? ''), self::rowKey('term', (int) ($r['id'] ?? 0)));
                }
            }
        }
        foreach (self::staticData() as $sKey => $row) {
            foreach (array_keys(self::META) as $lang) {
                if (is_array($row) && is_string($row[$lang] ?? null)) {
                    $add($lang, $row[$lang], self::rowKey('static', (string) $sKey));
                }
            }
        }
        return $index;
    }

    /** Keep a preloaded index true while a bulk run writes (A2-5). */
    private static function reindexOwner(string $lang, string $key, string $old, string $new): void {
        if (self::$ownerIndex === null) {
            return;
        }
        if ($old !== '') {
            $n = self::ownerNorm($lang, $old);
            self::$ownerIndex[$n] = array_values(array_diff(self::$ownerIndex[$n] ?? [], [$key]));
        }
        if ($new !== '') {
            self::$ownerIndex[self::ownerNorm($lang, $new)][] = $key;
        }
    }

    /**
     * The row that already owns this URL for the language, or null. One query per object
     * type (A2-5), or a lookup in the preloaded index. Both paths compare with ownerNorm()
     * and skip trashed / auto-draft posts (A3-4). The query is an ownerPattern() REGEXP,
     * so it also finds older, non-canonical spellings no fixed list of variants could
     * cover (A4-1); it may match more loosely (MySQL's collation ignores case), so each
     * hit is re-checked against its stored value. When a query fails the owner index
     * answers (A5-2), and when that cannot be loaded either, OWNER_UNKNOWN is returned
     * (A6-3) so the caller refuses the URL instead of accepting a possible duplicate.
     */
    public static function findOwner(string $lang, string $url, ?string $exceptKey = null): ?string {
        if (!isset(self::META[$lang]) || $url === '') {
            return null;
        }
        if (self::$ownerIndex !== null) {
            foreach (self::$ownerIndex[self::ownerNorm($lang, $url)] ?? [] as $key) {
                if ($key !== $exceptKey) {
                    return $key;
                }
            }
            return null;
        }
        // A pattern this long can exceed the engine's limits (MySQL 8 backtrack stack,
        // MariaDB "too large"); the index answers without a REGEXP (A5-2). ownerParts()
        // already decoded the query once, so only the path is decoded here (A6-2: decoding
        // the query twice let %2541… count a third of its pattern length), and the pattern's
        // own size is capped as well.
        [, $path52, $rest52] = self::ownerParts($url);
        $pattern = self::ownerPattern($url);
        if (mb_strlen(rawurldecode($path52), 'UTF-8') + mb_strlen($rest52, 'UTF-8') > self::OWNER_REGEXP_MAX
            || strlen($pattern) > self::OWNER_REGEXP_BYTES) {
            $hit = self::findOwnerInIndex($lang, $url, $exceptKey);
            if ($hit !== false) {
                return $hit;
            }
        }
        $norm  = self::ownerNorm($lang, $url);
        $match = [['key' => self::META[$lang], 'value' => $pattern, 'compare' => 'REGEXP']];
        $types = array_keys(Settings::postTypes());
        if ($types !== []) {
            $ids = get_posts([
                'post_type'        => $types,
                'post_status'      => self::ownerStatuses() ?? 'any',
                'meta_query'       => $match, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- exact-match duplicate check on save only
                'fields'           => 'ids',
                'posts_per_page'   => 10,
                'no_found_rows'    => true,
                'suppress_filters' => true,
                // WP_Query caches the ids even when the SQL failed; a cached [] would read as
                // "no owner" with an empty last_error on the next lookup (A6-1).
                'cache_results'    => false,
            ]);
            if (self::ownerQueryFailed()) {
                // The query failed: the index decides, and when it cannot be read either the
                // answer is unknown, never "no owner" (A6-3).
                $hit = self::findOwnerInIndex($lang, $url, $exceptKey);
                return $hit !== false ? $hit : self::OWNER_UNKNOWN;
            }
            foreach ((array) $ids as $pid) {
                $key = self::rowKey('post', (int) $pid);
                if ($key !== $exceptKey && self::ownerNorm($lang, (string) get_post_meta((int) $pid, self::META[$lang], true)) === $norm) {
                    return $key;
                }
            }
        }
        $taxes = array_keys(Settings::taxonomies());
        if ($taxes !== []) {
            $tids = get_terms([
                'taxonomy'   => $taxes,
                'hide_empty' => false,
                'meta_query' => $match, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- exact-match duplicate check on save only
                'fields'        => 'ids',
                'number'        => 10,
                'cache_results' => false, // WP_Term_Query caches a failed [] too (A6-1)
            ]);
            if (self::ownerQueryFailed()) {
                // The query failed: the index decides, and when it cannot be read either the
                // answer is unknown, never "no owner" (A6-3).
                $hit = self::findOwnerInIndex($lang, $url, $exceptKey);
                return $hit !== false ? $hit : self::OWNER_UNKNOWN;
            }
            if (is_array($tids)) {
                foreach ($tids as $tid) {
                    $key = self::rowKey('term', (int) $tid);
                    if ($key !== $exceptKey && self::ownerNorm($lang, (string) get_term_meta((int) $tid, self::META[$lang], true)) === $norm) {
                        return $key;
                    }
                }
            }
        }
        foreach (self::staticData() as $sKey => $row) {
            $key = self::rowKey('static', (string) $sKey);
            if (is_array($row) && is_string($row[$lang] ?? null) && $row[$lang] !== '' && self::ownerNorm($lang, $row[$lang]) === $norm && $key !== $exceptKey) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Whether the last database query failed (A5-2). WordPress keeps the error in
     * $wpdb->last_error and get_posts() / get_terms() return nothing, which must not be
     * read as "no owner". Both owner queries run with cache_results => false (A6-1): WP's
     * query caches store the empty result of a failed query, and a later identical lookup
     * served from that cache runs no SQL, so last_error would be '' and the cached [] would
     * look like "no owner". A stale error from an earlier query only costs one index load.
     */
    private static function ownerQueryFailed(): bool {
        global $wpdb;
        return is_object($wpdb) && isset($wpdb->last_error) && (string) $wpdb->last_error !== '';
    }

    /**
     * The owner from a freshly loaded owner index (the same ownerNorm() comparison the CSV
     * import uses), or false when the index cannot be loaded: no $wpdb, or one of its
     * queries failed (A5-2, A6-3).
     */
    private static function findOwnerInIndex(string $lang, string $url, ?string $exceptKey): string|false|null {
        $index = self::loadOwnerIndex();
        if ($index === null) {
            return false;
        }
        foreach ($index[self::ownerNorm($lang, $url)] ?? [] as $key) {
            if ($key !== $exceptKey) {
                return $key;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ current request

    /**
     * The map row of the current front-end request, memoized.
     *
     * @return array{0: string, 1: int|string}|null
     */
    public static function resolveCurrent(): ?array {
        if (self::$current !== false) {
            return self::$current;
        }
        return self::$current = self::computeCurrent();
    }

    public static function resetMemo(): void {
        self::$current = false;
    }

    /**
     * @return array{0: string, 1: int|string}|null
     */
    private static function computeCurrent(): ?array {
        $static = self::staticRows();
        if (function_exists('is_front_page') && is_front_page()) {
            return ['static', 'home'];
        }
        if (function_exists('is_home') && is_home() && isset($static['blog'])) {
            return ['static', 'blog'];
        }
        if (function_exists('is_shop') && is_shop() && isset($static['shop'])) {
            return ['static', 'shop'];
        }
        $qo = function_exists('get_queried_object') ? get_queried_object() : null;
        if (is_singular() && $qo instanceof \WP_Post) {
            return isset(Settings::postTypes()[$qo->post_type]) ? ['post', (int) $qo->ID] : null;
        }
        if ($qo instanceof \WP_Term && (is_tax() || is_category() || is_tag())) {
            return isset(Settings::taxonomies()[$qo->taxonomy]) ? ['term', (int) $qo->term_id] : null;
        }
        if (isset($static['archive_projects']) && function_exists('is_post_type_archive') && is_post_type_archive('projects')) {
            return ['static', 'archive_projects'];
        }
        return null;
    }

    /**
     * Where each language link of the switcher goes for a row. A missing, invalid or
     * broken counterpart goes to that language's home (fallback = true); never a 404.
     *
     * @param array{0: string, 1: int|string}|null $row
     * @return array<string, array{url: string, fallback: bool, reason: string}>
     */
    public static function targetsFor(?array $row): array {
        $out = [];
        foreach (Settings::LANGS as $lang) {
            $home = Settings::base($lang);
            $url  = $row !== null ? self::getUrl($row[0], $row[1], $lang) : '';
            if ($url === '') {
                $out[$lang] = ['url' => $home, 'fallback' => true, 'reason' => 'missing'];
                continue;
            }
            if (!UrlValidator::validate($lang, $url, null, false)['ok']) {
                $out[$lang] = ['url' => $home, 'fallback' => true, 'reason' => 'invalid'];
                continue;
            }
            if (self::health(self::getStatus($row[0], $row[1], $lang)) === 'broken') {
                $out[$lang] = ['url' => $home, 'fallback' => true, 'reason' => 'broken'];
                continue;
            }
            $out[$lang] = ['url' => $url, 'fallback' => false, 'reason' => ''];
        }
        return $out;
    }

    /**
     * hreflang alternates for a row: only stored, valid and healthy-or-unchecked links.
     *
     * @param array{0: string, 1: int|string}|null $row
     * @return array<string, string>
     */
    public static function hreflangUrls(?array $row): array {
        $out = [];
        if ($row === null) {
            return $out;
        }
        foreach (Settings::LANGS as $lang) {
            $url = self::getUrl($row[0], $row[1], $lang);
            if ($url === '' || !UrlValidator::validate($lang, $url, null, false)['ok']) {
                continue;
            }
            if (in_array(self::health(self::getStatus($row[0], $row[1], $lang)), ['ok', 'unchecked'], true)) {
                $out[$lang] = $url;
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ cache version

    public static function version(): int {
        return (int) get_option(self::VERSION_OPTION, 1);
    }

    public static function bump(): void {
        update_option(self::VERSION_OPTION, self::version() + 1, false);
    }

    // ------------------------------------------------------------------ storage helpers

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function staticData(): array {
        $data = get_option(self::STATIC_OPTION, []);
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, array<string, mixed>> $data
     */
    private static function saveStatic(array $data): void {
        $known = self::staticRows();
        $data  = array_intersect_key($data, $known);
        update_option(self::STATIC_OPTION, $data, false);
    }

    /**
     * @return array<string, mixed>
     */
    private static function statusData(string $kind, int|string $id): array {
        if ($kind === 'static') {
            $s = self::staticData()[(string) $id]['status'] ?? [];
        } else {
            $s = self::metaGet($kind, (int) $id, self::STATUS_META);
        }
        return is_array($s) ? $s : [];
    }

    private static function metaGet(string $kind, int $id, string $key): mixed {
        if ($id <= 0) {
            return '';
        }
        return $kind === 'term' ? get_term_meta($id, $key, true) : get_post_meta($id, $key, true);
    }

    private static function metaSet(string $kind, int $id, string $key, mixed $value): void {
        if ($id <= 0) {
            return;
        }
        if ($kind === 'term') {
            update_term_meta($id, $key, $value);
        } else {
            update_post_meta($id, $key, $value);
        }
    }

    private static function metaDelete(string $kind, int $id, string $key): void {
        if ($id <= 0) {
            return;
        }
        if ($kind === 'term') {
            delete_term_meta($id, $key);
        } else {
            delete_post_meta($id, $key);
        }
    }
}
