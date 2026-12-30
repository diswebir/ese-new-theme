<?php
/**
 * Suggests English / Arabic counterparts from the other sites' sitemaps (#33).
 *
 * - Sitemaps: {base}sitemap_index.xml (Rank Math / Yoast), then {base}wp-sitemap.xml
 *   (core), then {base}sitemap.xml. Child sitemaps only on the language base; at most
 *   30 files and 10,000 URLs; 8 s timeout per file and 20 s in total per request, split
 *   evenly between the languages; no off-base redirects, 5 MB cap; cached a day (an hour
 *   on failure, 5 min while fetching, when the time budget cut the run short, or when a
 *   request the budget had given less than 8 s failed).
 * - Matching: same content type only (type read from the child sitemap's name), score =
 *   best of token Jaccard and normalized edit distance on the last path segment, keys =
 *   slug, english_titl (projects) and a simple Persian transliteration.
 * - Shown at ≥ 70 %; never saved automatically; dismissed URLs never come back.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

class SitemapSuggester {

    public const MIN_SCORE    = 0.7;
    public const HIGH_SCORE   = 0.9;
    public const MAX_FILES    = 30;
    public const MAX_URLS     = 10000;
    public const MAX_ROWS     = 50;
    public const TIMEOUT      = 8;
    public const MAX_BYTES    = 5242880;
    /** Seconds all sitemap requests of one PHP request may take together (A-2). */
    public const BUDGET       = 20;
    /** Negative cache written before fetching, so a run killed by the PHP limit is not repeated on every reload. */
    public const PENDING_TTL  = 300;

    private ?float $deadline = null;

    /** Set when load() refused a request because the budget was spent (A2-1). */
    private bool $budgetHit = false;

    /**
     * Counterpart URLs of a language grouped by row type key.
     *
     * @return array<string, list<string>>
     */
    public function fetchUrls(string $lang, bool $force = false): array {
        if (!in_array($lang, Settings::LANGS, true)) {
            return [];
        }
        $base     = Settings::base($lang);
        $cacheKey = 'es_lm_sitemap_' . $lang . '_' . substr(md5($base), 0, 10);
        if (!$force) {
            $cached = get_transient($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }
        $out   = [];
        $count = 0;
        // Each language gets its own share of the request budget (A2-1), so a slow English
        // site can never leave Arabic with no request at all.
        $this->deadline  = $this->now() + self::BUDGET / max(1, count(Settings::LANGS));
        $this->budgetHit = false;
        set_transient($cacheKey, [], self::PENDING_TTL);
        foreach (['sitemap_index.xml', 'wp-sitemap.xml', 'sitemap.xml'] as $file) {
            $xml = $this->load($base . $file, $lang);
            if ($xml === null) {
                continue;
            }
            if ($xml->getName() === 'sitemapindex') {
                $files = 0;
                foreach ($xml->sitemap as $sm) {
                    $loc = trim((string) $sm->loc);
                    if ($files >= self::MAX_FILES || $count >= self::MAX_URLS) {
                        break;
                    }
                    if ($loc === '' || !UrlValidator::validate($lang, $loc, null, false)['ok']) {
                        continue;
                    }
                    $files++;
                    $child = $this->load($loc, $lang);
                    if ($child === null || $child->getName() !== 'urlset') {
                        continue;
                    }
                    $type = self::typeFromSitemap($loc);
                    $this->collect($child, $lang, $type, $out, $count);
                }
            } elseif ($xml->getName() === 'urlset') {
                $this->collect($xml, $lang, 'other', $out, $count);
            }
            if ($out !== []) {
                break;
            }
        }
        if ($this->budgetHit) {
            // Cut short (A2-1): keep what was read only as long as the pending entry, so the
            // types it never reached are fetched again soon instead of missing for a day.
            set_transient($cacheKey, $out, self::PENDING_TTL);
            return $out;
        }
        set_transient($cacheKey, $out, $out === [] ? HOUR_IN_SECONDS : DAY_IN_SECONDS);
        return $out;
    }

    /**
     * Suggestions for the empty cells of the given table rows.
     *
     * @param list<array<string, mixed>> $rows
     * @return array<string, array<string, array{url: string, score: float}>>
     */
    public function forRows(array $rows): array {
        $out  = [];
        $maps = [];
        foreach (array_slice($rows, 0, self::MAX_ROWS) as $row) {
            $key  = (string) ($row['key'] ?? '');
            $type = (string) ($row['type'] ?? '');
            $parsed = LanguageMap::parseKey($key);
            if ($parsed === null) {
                continue;
            }
            $dismissed = null;
            foreach (Settings::LANGS as $lang) {
                if ((string) ($row[$lang]['url'] ?? '') !== '') {
                    continue;
                }
                $dismissed = $dismissed ?? LanguageMap::getDismissed($parsed[0], $parsed[1]);
                if ($key === 's:home') {
                    $home = Settings::base($lang);
                    if (!in_array($home, $dismissed[$lang], true)) {
                        $out[$key][$lang] = ['url' => $home, 'score' => 1.0];
                    }
                    continue;
                }
                $maps[$lang] = $maps[$lang] ?? $this->fetchUrls($lang);
                $pool = $type === 'static'
                    ? array_merge($maps[$lang]['page'] ?? [], $maps[$lang]['other'] ?? [])
                    : ($maps[$lang][$type] ?? []);
                if ($pool === []) {
                    continue;
                }
                $best = $this->bestMatch($this->rowKeys($row, $parsed), $pool, $dismissed[$lang]);
                if ($best !== null) {
                    $out[$key][$lang] = $best;
                }
            }
        }
        return $out;
    }

    /**
     * 0..1 — best of token Jaccard and normalized Levenshtein on normalized slugs.
     */
    public static function similarity(string $a, string $b): float {
        $a = self::normalize($a);
        $b = self::normalize($b);
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 1.0;
        }
        $ta      = array_filter(explode('-', $a));
        $tb      = array_filter(explode('-', $b));
        $union   = count(array_unique(array_merge($ta, $tb)));
        $jaccard = $union > 0 ? count(array_intersect(array_unique($ta), array_unique($tb))) / $union : 0.0;
        $a255    = substr($a, 0, 255);
        $b255    = substr($b, 0, 255);
        $maxLen  = max(strlen($a255), strlen($b255));
        $lev     = $maxLen > 0 ? 1 - (levenshtein($a255, $b255) / $maxLen) : 0.0;
        return round(max($jaccard, $lev), 3);
    }

    /**
     * Simple Persian → Latin transliteration for slug matching.
     */
    public static function transliterate(string $text): string {
        static $map = [
            'آ' => 'a', 'ا' => 'a', 'أ' => 'a', 'إ' => 'e', 'ب' => 'b', 'پ' => 'p', 'ت' => 't', 'ث' => 's', 'ج' => 'j', 'چ' => 'ch',
            'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'z', 'ر' => 'r', 'ز' => 'z', 'ژ' => 'zh', 'س' => 's', 'ش' => 'sh', 'ص' => 's',
            'ض' => 'z', 'ط' => 't', 'ظ' => 'z', 'ع' => '', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'gh', 'ک' => 'k', 'ك' => 'k', 'گ' => 'g',
            'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'و' => 'v', 'ه' => 'h', 'ة' => 'h', 'ی' => 'i', 'ي' => 'i', 'ئ' => 'i', 'ء' => '',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            "\u{200C}" => '-', ' ' => '-',
        ];
        return self::normalize(strtr($text, $map));
    }

    // ------------------------------------------------------------------ internals

    /**
     * @param list<string> $keys
     * @param list<string> $pool
     * @param list<string> $dismissed
     * @return array{url: string, score: float}|null
     */
    private function bestMatch(array $keys, array $pool, array $dismissed): ?array {
        $best = null;
        foreach ($pool as $url) {
            if (in_array($url, $dismissed, true)) {
                continue;
            }
            $seg = self::lastSegment($url);
            foreach ($keys as $k) {
                $score = self::similarity($k, $seg);
                if ($score >= self::MIN_SCORE && ($best === null || $score > $best['score'])) {
                    $best = ['url' => $url, 'score' => $score];
                }
            }
            if ($best !== null && $best['score'] >= 1.0) {
                break;
            }
        }
        return $best;
    }

    /**
     * @param array<string, mixed>            $row
     * @param array{0: string, 1: int|string} $parsed
     * @return list<string>
     */
    private function rowKeys(array $row, array $parsed): array {
        $keys = [];
        foreach ([(string) ($row['slug'] ?? ''), self::lastSegment((string) ($row['fa'] ?? ''))] as $raw) {
            $raw = rawurldecode($raw);
            if ($raw === '') {
                continue;
            }
            $keys[] = preg_match('/[\x{0600}-\x{06FF}]/u', $raw) ? self::transliterate($raw) : self::normalize($raw);
        }
        if ($parsed[0] === 'post') {
            $english = trim((string) get_post_meta((int) $parsed[1], 'english_titl', true));
            if ($english !== '') {
                $keys[] = self::normalize(sanitize_title($english));
            }
        }
        return array_values(array_unique(array_filter($keys)));
    }

    /**
     * @param array<string, list<string>> $out
     */
    private function collect(\SimpleXMLElement $set, string $lang, string $type, array &$out, int &$count): void {
        foreach ($set->url as $u) {
            if ($count >= self::MAX_URLS) {
                return;
            }
            $loc = trim((string) $u->loc);
            if ($loc === '') {
                continue;
            }
            $check = UrlValidator::validate($lang, $loc, null, false);
            if (!$check['ok']) {
                continue;
            }
            $out[$type][] = $check['url'];
            $count++;
        }
    }

    protected function now(): float {
        return microtime(true);
    }

    /**
     * GET a sitemap within the remaining budget. Redirects are not followed by the HTTP
     * API (wp_safe_remote_get only blocks private hosts, not other public ones); one
     * Location that stays on the language base is followed by hand (A-6).
     */
    private function load(string $url, string $lang, int $hops = 0): ?\SimpleXMLElement {
        $left = ($this->deadline ?? ($this->now() + self::BUDGET)) - $this->now();
        if ($left < 1) {
            $this->budgetHit = true;
            return null;
        }
        $timeout = max(1, min(self::TIMEOUT, (int) $left));
        $res     = wp_safe_remote_get($url, [
            'timeout'             => $timeout,
            'redirection'         => 0,
            'limit_response_size' => self::MAX_BYTES,
            'user-agent'          => 'ErfanSanat-LangMap/1.0; ' . home_url('/'),
        ]);
        if (is_wp_error($res)) {
            if ($timeout < self::TIMEOUT) {
                // The budget shortened this request (A3-1): the file may be fine, so the run
                // counts as cut short and its result is cached only as long as the pending entry.
                $this->budgetHit = true;
            }
            return null;
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        if (in_array($code, [301, 302, 303, 307, 308], true) && $hops === 0) {
            $loc = wp_remote_retrieve_header($res, 'location');
            $loc = trim((string) (is_array($loc) ? end($loc) : $loc));
            if ($loc !== '' && str_starts_with($loc, '/')) {
                $p   = Settings::baseParts($lang);
                $loc = $p['scheme'] . '://' . $p['host'] . ($p['port'] ? ':' . $p['port'] : '') . $loc;
            }
            $check = $loc !== '' ? UrlValidator::validate($lang, $loc, null, false) : ['ok' => false];
            return $check['ok'] ? $this->load($check['url'], $lang, 1) : null;
        }
        if ($code !== 200) {
            return null;
        }
        $body = (string) wp_remote_retrieve_body($res);
        if ($body === '' || stripos($body, '<!DOCTYPE') !== false || stripos($body, '<!ENTITY') !== false) {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        $xml  = simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        return $xml instanceof \SimpleXMLElement ? $xml : null;
    }

    /**
     * Row type key from a child sitemap name (Rank Math, Yoast or core wp-sitemap).
     */
    public static function typeFromSitemap(string $loc): string {
        $file = strtolower(basename((string) wp_parse_url($loc, PHP_URL_PATH)));
        $name = '';
        if (preg_match('/^wp-sitemap-(?:posts|taxonomies)-([a-z0-9_-]+?)-\d+\.xml$/', $file, $m)) {
            $name = $m[1];
        } elseif (preg_match('/^([a-z0-9_-]+?)-sitemap\d*\.xml$/', $file, $m)) {
            $name = $m[1];
        }
        if ($name === '') {
            return 'other';
        }
        $taxKeys = ['product_cat' => 'cat', 'product-cat' => 'cat', 'product_brand' => 'brand', 'pwb-brand' => 'brand', 'yith_product_brand' => 'brand', 'brand' => 'brand', 'project_type' => 'project_type', 'project-type' => 'project_type', 'city' => 'city'];
        if (isset($taxKeys[$name])) {
            return $taxKeys[$name];
        }
        if ($name === 'project') {
            return 'project';
        }
        return Settings::postTypeKey($name);
    }

    private static function lastSegment(string $url): string {
        $path = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
        $pos  = strrpos($path, '/');
        return rawurldecode($pos === false ? $path : substr($path, $pos + 1));
    }

    private static function normalize(string $s): string {
        $s = function_exists('mb_strtolower') ? mb_strtolower(rawurldecode($s)) : strtolower(rawurldecode($s));
        $s = (string) preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim($s, '-');
    }
}
