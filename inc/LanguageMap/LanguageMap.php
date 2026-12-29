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
        $url = trim($url);
        if ($url === self::getUrl($kind, $id, $lang)) {
            return;
        }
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
     * The row that already owns this URL for the language, or null.
     */
    public static function findOwner(string $lang, string $url, ?string $exceptKey = null): ?string {
        if (!isset(self::META[$lang]) || $url === '') {
            return null;
        }
        foreach (UrlValidator::variants($url) as $candidate) {
            $owner = self::findExactOwner($lang, $candidate, $exceptKey);
            if ($owner !== null) {
                return $owner;
            }
        }
        return null;
    }

    private static function findExactOwner(string $lang, string $url, ?string $exceptKey): ?string {
        $types = array_keys(Settings::postTypes());
        if ($types !== []) {
            $ids = get_posts([
                'post_type'        => $types,
                'post_status'      => 'any',
                'meta_key'         => self::META[$lang], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- exact-match duplicate check on save only
                'meta_value'       => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- exact-match duplicate check on save only
                'fields'           => 'ids',
                'posts_per_page'   => 3,
                'no_found_rows'    => true,
                'suppress_filters' => true,
            ]);
            foreach ((array) $ids as $pid) {
                $key = self::rowKey('post', (int) $pid);
                if ($key !== $exceptKey) {
                    return $key;
                }
            }
        }
        $taxes = array_keys(Settings::taxonomies());
        if ($taxes !== []) {
            $tids = get_terms([
                'taxonomy'   => $taxes,
                'hide_empty' => false,
                'meta_key'   => self::META[$lang], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- exact-match duplicate check on save only
                'meta_value' => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- exact-match duplicate check on save only
                'fields'     => 'ids',
                'number'     => 3,
            ]);
            if (is_array($tids)) {
                foreach ($tids as $tid) {
                    $key = self::rowKey('term', (int) $tid);
                    if ($key !== $exceptKey) {
                        return $key;
                    }
                }
            }
        }
        foreach (self::staticData() as $sKey => $row) {
            $key = self::rowKey('static', (string) $sKey);
            if (is_array($row) && ($row[$lang] ?? '') === $url && $key !== $exceptKey) {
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
