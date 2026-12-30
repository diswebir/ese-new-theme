<?php
/**
 * Rows of the language map table (#33): one paged SQL query over posts + terms
 * (UNION ALL, counterpart URLs and check codes read by correlated sub-selects so a
 * duplicated meta row can never duplicate a table row), plus the static rows in PHP.
 *
 * Per page: 1 rows query + 1 count query, then post/term/meta caches are primed in
 * bulk before permalinks and statuses are read — no N+1.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

class RowRepository {

    public const PER_PAGE = [10, 25, 50];
    public const STATUSES = ['all', 'ok', 'miss', 'bad', 'unk'];
    public const SORTS    = ['', 'title', 'type', 'en', 'ar', 'status'];
    public const EXPORT_CHUNK = 500;
    public const EXPORT_MAX   = 20000;

    /** @var object|null */
    private $db;

    /** Set by eachRow() when rows were left out because of the cap (A2-7). */
    public bool $truncated = false;

    /**
     * @param object|null $db A wpdb instance (injectable for tests).
     */
    public function __construct($db = null) {
        $this->db = $db ?? ($GLOBALS['wpdb'] ?? null);
    }

    /**
     * Allow-list every request value.
     *
     * @param array<string, mixed> $in
     * @return array{type: string, status: string, q: string, sort: string, dir: string, page: int, per: int}
     */
    public static function normalizeQuery(array $in): array {
        $types  = array_merge(['all', 'static'], array_values(Settings::postTypes()), array_values(Settings::taxonomies()));
        $type   = (string) ($in['type'] ?? 'all');
        $status = (string) ($in['status'] ?? 'all');
        $sort   = (string) ($in['sort'] ?? '');
        $per    = (int) ($in['per'] ?? 10);
        $q      = self::searchText((string) ($in['q'] ?? ''));
        return [
            'type'   => in_array($type, $types, true) ? $type : 'all',
            'status' => in_array($status, self::STATUSES, true) ? $status : 'all',
            'q'      => function_exists('mb_substr') ? mb_substr($q, 0, 100) : substr($q, 0, 100),
            'sort'   => in_array($sort, self::SORTS, true) ? $sort : '',
            'dir'    => ($in['dir'] ?? '') === 'desc' ? 'desc' : 'asc',
            'page'   => max(1, (int) ($in['page'] ?? 1)),
            'per'    => in_array($per, self::PER_PAGE, true) ? $per : 10,
        ];
    }

    /**
     * Search text, sanitized without sanitize_text_field(): core strips every %XX octet,
     * which erased an encoded URL to '' and listed every row (A2-2). Tags, line breaks and
     * invalid UTF-8 are still removed; the value only ever reaches SQL through
     * esc_like() + prepare().
     */
    public static function searchText(string $raw): string {
        $q = wp_strip_all_tags(wp_check_invalid_utf8($raw), true);
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $q));
    }

    /**
     * The spellings of a search under which a URL or slug may be stored (A2-2): as typed,
     * decoded, percent-encoded with uppercase hex (how en/ar URLs are stored) and with
     * lowercase hex (how WordPress keeps a Persian post_name / term slug).
     *
     * @return list<string>
     */
    public static function searchForms(string $q): array {
        if ($q === '') {
            return [];
        }
        $dec   = rawurldecode($q);
        $enc   = UrlValidator::canonicalPath($dec);
        $lower = (string) preg_replace_callback('/%[0-9A-F]{2}/', static fn(array $m): string => strtolower($m[0]), $enc);
        // A cut-off escape (%D9, %D9%8, %FF) decodes to bytes that are not UTF-8; MySQL
        // refuses the whole query for them (A3-3), so such a form is dropped.
        $forms = array_filter([$q, $dec, $enc, $lower], static fn(string $f): bool => $f !== '' && mb_check_encoding($f, 'UTF-8'));
        return array_values(array_unique($forms));
    }

    /**
     * Type key → label pairs for the segmented filter.
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array {
        $labels = [
            'page'         => __('برگه', 'erfansanat'),
            'product'      => __('محصول', 'erfansanat'),
            'cat'          => __('دسته محصول', 'erfansanat'),
            'brand'        => __('برند', 'erfansanat'),
            'project'      => __('پروژه', 'erfansanat'),
            'project_type' => __('نوع پروژه', 'erfansanat'),
            'city'         => __('شهر', 'erfansanat'),
            'post'         => __('مقاله', 'erfansanat'),
            'job'          => __('فرصت شغلی', 'erfansanat'),
            'static'       => __('صفحه ثابت', 'erfansanat'),
        ];
        foreach (Settings::postTypes() as $name => $key) {
            if (!isset($labels[$key])) {
                $obj          = get_post_type_object($name);
                $labels[$key] = $obj && isset($obj->labels->singular_name) ? (string) $obj->labels->singular_name : $name;
            }
        }
        return $labels;
    }

    /**
     * Type key → plural label for the segmented type filter («برگه‌ها، محصولات …», as in the
     * approved mockup). Row badges keep the singular typeLabels().
     *
     * @return array<string, string>
     */
    public static function typeLabelsPlural(): array {
        $labels = [
            'page'         => _x('برگه‌ها', 'language map type filter, plural', 'erfansanat'),
            'product'      => _x('محصولات', 'language map type filter, plural', 'erfansanat'),
            'cat'          => _x('دسته‌ها', 'language map type filter, plural: product categories', 'erfansanat'),
            'brand'        => _x('برندها', 'language map type filter, plural', 'erfansanat'),
            'project'      => _x('پروژه‌ها', 'language map type filter, plural', 'erfansanat'),
            'project_type' => _x('انواع پروژه', 'language map type filter, plural', 'erfansanat'),
            'city'         => _x('شهرها', 'language map type filter, plural', 'erfansanat'),
            'post'         => _x('مقالات', 'language map type filter, plural', 'erfansanat'),
            'job'          => _x('فرصت‌های شغلی', 'language map type filter, plural', 'erfansanat'),
            'static'       => _x('صفحه‌های ثابت', 'language map type filter, plural', 'erfansanat'),
        ];
        foreach (Settings::postTypes() as $name => $key) {
            if (!isset($labels[$key])) {
                $obj          = get_post_type_object($name);
                $labels[$key] = $obj && isset($obj->labels->name) ? (string) $obj->labels->name : $name;
            }
        }
        return $labels;
    }

    /**
     * @param array{type: string, status: string, q: string, sort: string, dir: string, page: int, per: int} $query
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, per: int}
     */
    public function page(array $query): array {
        $offset  = ($query['page'] - 1) * $query['per'];
        $static  = $this->staticRows($query);
        $sCount  = count($static);
        $rows    = [];
        $sqlRows = [];
        $sqlTotal = 0;

        if ($offset < $sCount) {
            $rows = array_slice($static, $offset, $query['per']);
        }
        $need = $query['per'] - count($rows);
        if ($query['type'] !== 'static' && $this->db !== null) {
            $sqlOffset = max(0, $offset - $sCount);
            [$fromSql, $whereSql] = $this->baseSql($query);
            if ($fromSql !== '') {
                if ($need > 0) {
                    $sql     = "SELECT * FROM ({$fromSql}) lm {$whereSql} " . $this->orderSql($query)
                        . $this->db->prepare(' LIMIT %d OFFSET %d', $need, $sqlOffset);
                    $sqlRows = (array) $this->db->get_results($sql, ARRAY_A);
                }
                $sqlTotal = (int) $this->db->get_var("SELECT COUNT(*) FROM ({$fromSql}) lm {$whereSql}");
            }
        }

        $this->primeCaches($sqlRows);
        foreach ($sqlRows as $r) {
            $row = $this->presentSqlRow((array) $r);
            if ($row !== null) {
                $rows[] = $row;
            }
        }

        return [
            'rows'  => $rows,
            'total' => $sCount + $sqlTotal,
            'page'  => $query['page'],
            'per'   => $query['per'],
        ];
    }

    /**
     * Every row matching the filters, for the CSV export, in one pass: static rows, then
     * the SQL rows in keyset chunks of EXPORT_CHUNK ordered by (kind, id). No COUNT and
     * no OFFSET, so the derived table is scanned once per chunk instead of once per page
     * plus once per count (A-3). Caches are primed per chunk; $each gets one row at a time.
     *
     * @param array{type: string, status: string, q: string, sort: string, dir: string, page: int, per: int} $query
     * @param callable(array<string, mixed>): void $each
     */
    public function eachRow(array $query, callable $each, int $max = self::EXPORT_MAX): int {
        $n = 0;
        $this->truncated = false;
        foreach ($this->staticRows($query) as $row) {
            $each($row);
            $n++;
        }
        if ($query['type'] === 'static' || $this->db === null) {
            return $n;
        }
        [$fromSql, $whereSql] = $this->baseSql($query);
        if ($fromSql === '') {
            return $n;
        }
        $kind = '';
        $id   = 0;
        while (true) {
            $after = $this->db->prepare('(lm.kind > %s OR (lm.kind = %s AND lm.id > %d))', $kind, $kind, $id);
            $where = $whereSql === '' ? 'WHERE ' . $after : $whereSql . ' AND ' . $after;
            $chunk = (array) $this->db->get_results(
                "SELECT * FROM ({$fromSql}) lm {$where} ORDER BY lm.kind ASC, lm.id ASC" . $this->db->prepare(' LIMIT %d', self::EXPORT_CHUNK),
                ARRAY_A
            );
            if ($chunk === []) {
                break;
            }
            $this->primeCaches($chunk);
            foreach ($chunk as $r) {
                $r    = (array) $r;
                $kind = (string) ($r['kind'] ?? '');
                $id   = (int) ($r['id'] ?? 0);
                $row  = $this->presentSqlRow($r);
                if ($row === null) {
                    continue;
                }
                if ($n >= $max) {
                    $this->truncated = true; // one more row exists: say so instead of a silent cut
                    break 2;
                }
                $each($row);
                $n++;
            }
            if (count($chunk) < self::EXPORT_CHUNK) {
                break;
            }
        }
        return $n;
    }

    /**
     * Counters for the type segment (whole map) and status chips (current type + search).
     *
     * @param array{type: string, status: string, q: string, sort: string, dir: string, page: int, per: int} $query
     * @return array{types: array<string, int>, statuses: array<string, int>}
     */
    public function counts(array $query): array {
        $types    = ['all' => 0];
        $statuses = array_fill_keys(self::STATUSES, 0);
        $static   = $this->staticRows(['type' => 'all', 'status' => 'all', 'q' => ''] + $query);
        $types['static'] = count($static);
        $types['all']    = count($static);

        // One fixed key checked against the version (A-14): a key per version left a new
        // pair of wp_options rows behind on every save without a persistent object cache.
        $ver    = LanguageMap::version();
        $stored = get_transient('es_lm_types');
        $cached = is_array($stored) && ($stored['v'] ?? null) === $ver && is_array($stored['d'] ?? null) ? $stored['d'] : null;
        if (is_array($cached)) {
            foreach ($cached as $k => $n) {
                $types[(string) $k] = (int) $n;
                $types['all'] += (int) $n;
            }
        } elseif ($this->db !== null) {
            [$fromSql] = $this->baseSql(['type' => 'all', 'status' => 'all', 'q' => ''] + $query);
            $byType = [];
            if ($fromSql !== '') {
                foreach ((array) $this->db->get_results("SELECT otype, COUNT(*) AS n FROM ({$fromSql}) lm GROUP BY otype", ARRAY_A) as $r) {
                    $key          = $this->typeKey((string) ($r['otype'] ?? ''));
                    $byType[$key] = ($byType[$key] ?? 0) + (int) ($r['n'] ?? 0);
                }
            }
            set_transient('es_lm_types', ['v' => $ver, 'd' => $byType], HOUR_IN_SECONDS);
            foreach ($byType as $k => $n) {
                $types[$k]     = $n;
                $types['all'] += $n;
            }
        }

        // status chips inside the current type + search
        $base = ['status' => 'all'] + $query;
        foreach ($this->staticRows($base) as $row) {
            $statuses['all']++;
            foreach (self::statusFlags($row) as $flag) {
                $statuses[$flag]++;
            }
        }
        if ($query['type'] !== 'static' && $this->db !== null) {
            [$fromSql, $whereSql] = $this->baseSql($base);
            if ($fromSql !== '') {
                $p   = $this->predicates();
                $sql = "SELECT COUNT(*) AS n_all, SUM({$p['ok']}) AS n_ok, SUM({$p['miss']}) AS n_miss, SUM({$p['bad']}) AS n_bad, SUM({$p['unk']}) AS n_unk FROM ({$fromSql}) lm {$whereSql}";
                $r   = (array) $this->db->get_row($sql, ARRAY_A);
                foreach (self::STATUSES as $s) {
                    $statuses[$s] += (int) ($r['n_' . $s] ?? 0);
                }
            }
        }
        return ['types' => $types, 'statuses' => $statuses];
    }

    /**
     * Coverage strip: per language, how many rows are set / ok / unchecked / bad.
     *
     * @return array{rows: int, en: array<string, int>, ar: array<string, int>}
     */
    public function coverage(): array {
        $ver    = LanguageMap::version();
        $stored = get_transient('es_lm_cov');
        if (is_array($stored) && ($stored['v'] ?? null) === $ver && is_array($stored['d'] ?? null) && isset($stored['d']['rows'])) {
            return $stored['d'];
        }
        $empty = ['set' => 0, 'ok' => 0, 'unk' => 0, 'bad' => 0];
        $cov   = ['rows' => 0, 'en' => $empty, 'ar' => $empty];
        foreach ($this->staticRows(['type' => 'all', 'status' => 'all', 'q' => '', 'sort' => '', 'dir' => 'asc', 'page' => 1, 'per' => 10]) as $row) {
            $cov['rows']++;
            foreach (Settings::LANGS as $lang) {
                if ($row[$lang]['url'] !== '') {
                    $cov[$lang]['set']++;
                    $h = $row[$lang]['health'];
                    $cov[$lang][$h === 'ok' ? 'ok' : ($h === 'unchecked' ? 'unk' : 'bad')]++;
                }
            }
        }
        if ($this->db !== null) {
            [$fromSql] = $this->baseSql(['type' => 'all', 'status' => 'all', 'q' => '', 'sort' => '', 'dir' => 'asc', 'page' => 1, 'per' => 10]);
            if ($fromSql !== '') {
                $parts = ['COUNT(*) AS n_rows'];
                foreach (Settings::LANGS as $l) {
                    $set     = "(COALESCE(lm.{$l}, '') <> '')";
                    $parts[] = "SUM({$set}) AS {$l}_set";
                    $parts[] = "SUM({$set} AND lm.code_{$l} IS NOT NULL AND lm.code_{$l} + 0 BETWEEN 200 AND 299) AS {$l}_ok";
                    $parts[] = "SUM({$set} AND lm.code_{$l} IS NULL) AS {$l}_unk";
                    $parts[] = "SUM({$set} AND lm.code_{$l} IS NOT NULL AND (lm.code_{$l} + 0 < 200 OR lm.code_{$l} + 0 >= 300)) AS {$l}_bad";
                }
                $r = (array) $this->db->get_row('SELECT ' . implode(', ', $parts) . " FROM ({$fromSql}) lm", ARRAY_A);
                $cov['rows'] += (int) ($r['n_rows'] ?? 0);
                foreach (Settings::LANGS as $l) {
                    foreach (['set', 'ok', 'unk', 'bad'] as $k) {
                        $cov[$l][$k] += (int) ($r[$l . '_' . $k] ?? 0);
                    }
                }
            }
        }
        set_transient('es_lm_cov', ['v' => $ver, 'd' => $cov], HOUR_IN_SECONDS);
        return $cov;
    }

    /**
     * Link-check jobs (row key + language) for the given rows, or for every row with a URL.
     *
     * @param list<string> $keys
     * @return list<array{key: string, lang: string}>
     */
    public function checkJobs(array $keys = []): array {
        $jobs = [];
        if ($keys !== []) {
            foreach (array_slice($keys, 0, AjaxController::MAX_ITEMS) as $key) {
                $row = LanguageMap::parseKey($key);
                if ($row === null || !LanguageMap::exists($row[0], $row[1])) {
                    continue;
                }
                foreach (Settings::LANGS as $lang) {
                    if (LanguageMap::getUrl($row[0], $row[1], $lang) !== '') {
                        $jobs[] = ['key' => $key, 'lang' => $lang];
                    }
                }
            }
            return $jobs;
        }
        foreach (array_keys(LanguageMap::staticRows()) as $sKey) {
            foreach (Settings::LANGS as $lang) {
                if (LanguageMap::getUrl('static', $sKey, $lang) !== '') {
                    $jobs[] = ['key' => 's:' . $sKey, 'lang' => $lang];
                }
            }
        }
        if ($this->db === null) {
            return $jobs;
        }
        [$fromSql] = $this->baseSql(['type' => 'all', 'status' => 'all', 'q' => '', 'sort' => '', 'dir' => 'asc', 'page' => 1, 'per' => 10]);
        if ($fromSql === '') {
            return $jobs;
        }
        $sql = "SELECT kind, id, en, ar FROM ({$fromSql}) lm WHERE COALESCE(lm.en, '') <> '' OR COALESCE(lm.ar, '') <> '' ORDER BY lm.kind ASC, lm.id ASC LIMIT 5000";
        foreach ((array) $this->db->get_results($sql, ARRAY_A) as $r) {
            $key = ($r['kind'] === 't' ? 't:' : 'p:') . (int) $r['id'];
            foreach (Settings::LANGS as $lang) {
                if ((string) ($r[$lang] ?? '') !== '') {
                    $jobs[] = ['key' => $key, 'lang' => $lang];
                }
            }
        }
        return $jobs;
    }

    /**
     * The daily cron's next slice (A2-8): up to $limit jobs strictly after the cursor job
     * ("s:home|en", "p:12|ar"; '' = from the start), in one fixed order: static rows in
     * their own order, then posts and terms by (kind, id). A keyset query reads only the
     * slice it needs, so every row is reached however large the map is.
     *
     * @return list<array{key: string, lang: string}>
     */
    public function cronJobs(string $cursor, int $limit): array {
        $limit = max(1, $limit);
        [$ck, $cl] = array_pad(explode('|', $cursor, 2), 2, '');
        $cRow   = LanguageMap::parseKey($ck);
        $langAt = array_flip(Settings::LANGS);
        $jobs   = [];
        $kind   = '';
        $id     = 0;
        $statics = array_keys(LanguageMap::staticRows());
        if ($cRow === null || $cRow[0] === 'static') {
            // An unknown or missing cursor starts at the beginning.
            $past = $cRow === null || !in_array((string) $cRow[1], array_map('strval', $statics), true) || !isset($langAt[$cl]);
            foreach ($statics as $sKey) {
                $key = 's:' . $sKey;
                foreach (Settings::LANGS as $lang) {
                    if (!$past) {
                        $past = $key === $ck && $lang === $cl;
                        continue;
                    }
                    if (LanguageMap::getUrl('static', (string) $sKey, $lang) !== '') {
                        $jobs[] = ['key' => $key, 'lang' => $lang];
                        if (count($jobs) >= $limit) {
                            return $jobs;
                        }
                    }
                }
            }
        } else {
            $kind = $cRow[0] === 'term' ? 't' : 'p';
            $id   = (int) $cRow[1];
        }
        if ($this->db === null) {
            return $jobs;
        }
        [$fromSql] = $this->baseSql(['type' => 'all', 'status' => 'all', 'q' => '', 'sort' => '', 'dir' => 'asc', 'page' => 1, 'per' => 10]);
        if ($fromSql === '') {
            return $jobs;
        }
        $where = "(COALESCE(lm.en, '') <> '' OR COALESCE(lm.ar, '') <> '')";
        if ($kind !== '') {
            // >= on the cursor row: its later languages are still due.
            $where .= ' AND ' . $this->db->prepare('(lm.kind > %s OR (lm.kind = %s AND lm.id >= %d))', $kind, $kind, $id);
        }
        $rows = (array) $this->db->get_results(
            "SELECT kind, id, en, ar FROM ({$fromSql}) lm WHERE {$where} ORDER BY lm.kind ASC, lm.id ASC" . $this->db->prepare(' LIMIT %d', $limit + 1),
            ARRAY_A
        );
        foreach ($rows as $r) {
            $r   = (array) $r;
            $key = ($r['kind'] === 't' ? 't:' : 'p:') . (int) $r['id'];
            foreach (Settings::LANGS as $lang) {
                if ((string) ($r[$lang] ?? '') === '') {
                    continue;
                }
                if ($key === $ck && isset($langAt[$cl]) && $langAt[$lang] <= $langAt[$cl]) {
                    continue;
                }
                $jobs[] = ['key' => $key, 'lang' => $lang];
                if (count($jobs) >= $limit) {
                    return $jobs;
                }
            }
        }
        return $jobs;
    }

    // ------------------------------------------------------------------ internals

    /**
     * @param array{type: string, status: string, q: string} $query
     * @return array{0: string, 1: string} [derived table SQL, outer WHERE]
     */
    private function baseSql(array $query): array {
        $db       = $this->db;
        $postTypes = [];
        foreach (Settings::postTypes() as $name => $key) {
            if ($query['type'] === 'all' || $query['type'] === $key) {
                $postTypes[] = $name;
            }
        }
        $taxes = [];
        foreach (Settings::taxonomies() as $tax => $key) {
            if ($query['type'] === 'all' || $query['type'] === $key) {
                $taxes[] = $tax;
            }
        }
        $parts = [];
        if ($postTypes !== []) {
            $in  = implode(', ', array_fill(0, count($postTypes), '%s'));
            $sub = static fn(string $key): string => "(SELECT m.meta_value FROM {$db->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = '{$key}' LIMIT 1)";
            $parts[] = $db->prepare(
                "SELECT 'p' AS kind, p.ID AS id, p.post_title AS title, p.post_type AS otype, p.post_name AS slug, "
                . $sub('hrefmeta_en') . ' AS en, ' . $sub('hrefmeta_ar') . ' AS ar, '
                . $sub('_es_lang_code_en') . ' AS code_en, ' . $sub('_es_lang_code_ar') . ' AS code_ar '
                . "FROM {$db->posts} p WHERE p.post_status = 'publish' AND p.post_type IN ({$in})",
                $postTypes
            );
        }
        if ($taxes !== []) {
            $in  = implode(', ', array_fill(0, count($taxes), '%s'));
            $sub = static fn(string $key): string => "(SELECT m.meta_value FROM {$db->termmeta} m WHERE m.term_id = t.term_id AND m.meta_key = '{$key}' LIMIT 1)";
            $parts[] = $db->prepare(
                "SELECT 't' AS kind, t.term_id AS id, t.name AS title, tt.taxonomy AS otype, t.slug AS slug, "
                . $sub('hrefmeta_en') . ' AS en, ' . $sub('hrefmeta_ar') . ' AS ar, '
                . $sub('_es_lang_code_en') . ' AS code_en, ' . $sub('_es_lang_code_ar') . ' AS code_ar '
                . "FROM {$db->terms} t INNER JOIN {$db->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy IN ({$in})",
                $taxes
            );
        }
        if ($parts === []) {
            return ['', ''];
        }
        $from  = implode(' UNION ALL ', $parts);
        $where = [];
        if ($query['q'] !== '') {
            $or   = [];
            $args = [];
            foreach (self::searchForms($query['q']) as $i => $form) {
                $like = '%' . $db->esc_like($form) . '%';
                $cols = $i === 0 ? ['title', 'slug', 'en', 'ar'] : ['slug', 'en', 'ar'];
                foreach ($cols as $col) {
                    $or[]   = "lm.{$col} LIKE %s";
                    $args[] = $like;
                }
            }
            $where[] = $db->prepare('(' . implode(' OR ', $or) . ')', $args);
        }
        if ($query['status'] !== 'all') {
            $where[] = $this->predicates()[$query['status']];
        }
        return [$from, $where === [] ? '' : 'WHERE ' . implode(' AND ', $where)];
    }

    /**
     * SQL boolean expressions over the derived table `lm`.
     *
     * @return array<string, string>
     */
    private function predicates(): array {
        $bad = static fn(string $l): string => "(COALESCE(lm.{$l}, '') <> '' AND lm.code_{$l} IS NOT NULL AND (lm.code_{$l} + 0 < 200 OR lm.code_{$l} + 0 >= 300))";
        $unk = static fn(string $l): string => "(COALESCE(lm.{$l}, '') <> '' AND lm.code_{$l} IS NULL)";
        $miss = "(COALESCE(lm.en, '') = '' OR COALESCE(lm.ar, '') = '')";
        return [
            'bad'  => '(' . $bad('en') . ' OR ' . $bad('ar') . ')',
            'unk'  => '(' . $unk('en') . ' OR ' . $unk('ar') . ')',
            'miss' => $miss,
            'ok'   => "(NOT {$miss} AND NOT " . $bad('en') . ' AND NOT ' . $bad('ar') . ' AND NOT ' . $unk('en') . ' AND NOT ' . $unk('ar') . ')',
        ];
    }

    /**
     * @param array{sort: string, dir: string} $query
     */
    private function orderSql(array $query): string {
        $dir  = $query['dir'] === 'desc' ? 'DESC' : 'ASC';
        $rank = static fn(string $l): string => "CASE WHEN COALESCE(lm.{$l}, '') = '' THEN 2 WHEN lm.code_{$l} IS NULL THEN 3 "
            . "WHEN lm.code_{$l} + 0 BETWEEN 200 AND 299 THEN 4 WHEN lm.code_{$l} + 0 BETWEEN 300 AND 399 THEN 1 ELSE 0 END";
        $p = $this->predicates();
        switch ($query['sort']) {
            case 'title':
                return "ORDER BY lm.title {$dir}, lm.id ASC";
            case 'type':
                return "ORDER BY lm.otype {$dir}, lm.title ASC";
            case 'en':
                return 'ORDER BY ' . $rank('en') . " {$dir}, lm.title ASC";
            case 'ar':
                return 'ORDER BY ' . $rank('ar') . " {$dir}, lm.title ASC";
            case 'status':
                return "ORDER BY CASE WHEN {$p['bad']} THEN 0 WHEN {$p['miss']} THEN 1 WHEN {$p['unk']} THEN 2 ELSE 3 END {$dir}, lm.title ASC";
            default:
                return 'ORDER BY lm.kind ASC, lm.otype ASC, lm.title ASC';
        }
    }

    /**
     * Static rows filtered and sorted in PHP (at most a handful).
     *
     * @param array{type: string, status: string, q: string} $query
     * @return list<array<string, mixed>>
     */
    private function staticRows(array $query): array {
        if (!in_array($query['type'], ['all', 'static'], true)) {
            return [];
        }
        $out = [];
        foreach (LanguageMap::staticRows() as $sKey => $def) {
            $row = [
                'key'   => 's:' . $sKey,
                'kind'  => 'static',
                'type'  => 'static',
                'title' => $def['title'],
                'fa'    => $def['url'],
                'slug'  => (string) wp_parse_url($def['url'], PHP_URL_PATH),
            ] + array_diff_key(AjaxController::rowState('static', $sKey), ['key' => 1]);
            $row['state'] = self::stateOf($row);
            if ($query['q'] !== '' && !self::staticMatches($row, $query['q'])) {
                continue;
            }
            if ($query['status'] !== 'all' && !in_array($query['status'], self::statusFlags($row), true)) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * A static row matches when the title or any of its URLs, read decoded as the table
     * shows them, contains the search in either spelling (A2-2).
     *
     * @param array<string, mixed> $row
     */
    private static function staticMatches(array $row, string $q): bool {
        $low = static fn(string $s): string => function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
        $urls = $row['fa'] . ' ' . $row['en']['url'] . ' ' . $row['ar']['url'];
        $hay  = $row['title'] . ' ' . $urls . ' ' . rawurldecode($urls);
        $hay  = $low($hay);
        // The same valid-UTF-8 spellings as the SQL search (A3-3): a cut-off escape is
        // matched as typed, never as a stray byte inside another row's Persian text.
        foreach (self::searchForms($q) as $needle) {
            if ($needle !== '' && str_contains($hay, $low($needle))) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>|null
     */
    private function presentSqlRow(array $r): ?array {
        $id    = (int) ($r['id'] ?? 0);
        $kind  = ($r['kind'] ?? '') === 't' ? 'term' : 'post';
        $otype = (string) ($r['otype'] ?? '');
        if ($id <= 0) {
            return null;
        }
        $row = [
            'key'   => LanguageMap::rowKey($kind, $id),
            'kind'  => $kind,
            'type'  => $this->typeKey($otype),
            'title' => (string) ($r['title'] ?? ''),
            'fa'    => LanguageMap::faUrl($kind, $id),
            'slug'  => rawurldecode((string) ($r['slug'] ?? '')),
        ] + array_diff_key(AjaxController::rowState($kind, $id), ['key' => 1]);
        $row['state'] = self::stateOf($row);
        return $row;
    }

    private function typeKey(string $otype): string {
        $posts = Settings::postTypes();
        if (isset($posts[$otype])) {
            return $posts[$otype];
        }
        return Settings::taxonomies()[$otype] ?? sanitize_key($otype);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function primeCaches(array $rows): void {
        $postIds = [];
        $termIds = [];
        foreach ($rows as $r) {
            if (($r['kind'] ?? '') === 't') {
                $termIds[] = (int) $r['id'];
            } else {
                $postIds[] = (int) ($r['id'] ?? 0);
            }
        }
        $postIds = array_values(array_filter(array_unique($postIds)));
        $termIds = array_values(array_filter(array_unique($termIds)));
        if ($postIds !== []) {
            if (function_exists('_prime_post_caches')) {
                _prime_post_caches($postIds, false, false);
            }
            if (function_exists('update_meta_cache')) {
                update_meta_cache('post', $postIds);
            }
        }
        if ($termIds !== []) {
            if (function_exists('_prime_term_caches')) {
                _prime_term_caches($termIds, false);
            }
            if (function_exists('update_meta_cache')) {
                update_meta_cache('term', $termIds);
            }
        }
    }

    /**
     * bad > miss > unk > ok.
     *
     * @param array<string, mixed> $row
     */
    public static function stateOf(array $row): string {
        $flags = self::statusFlags($row);
        foreach (['bad', 'miss', 'unk'] as $s) {
            if (in_array($s, $flags, true)) {
                return $s;
            }
        }
        return 'ok';
    }

    /**
     * Every status chip a row counts under (miss, bad, unk can overlap; ok is exclusive).
     *
     * @param array<string, mixed> $row
     * @return list<string>
     */
    public static function statusFlags(array $row): array {
        $flags = [];
        $miss  = false;
        foreach (Settings::LANGS as $lang) {
            $cell = is_array($row[$lang] ?? null) ? $row[$lang] : ['url' => '', 'health' => 'unchecked'];
            if ((string) $cell['url'] === '') {
                $miss = true;
                continue;
            }
            if (in_array($cell['health'], ['broken', 'redirect'], true)) {
                $flags[] = 'bad';
            } elseif ($cell['health'] === 'unchecked') {
                $flags[] = 'unk';
            }
        }
        if ($miss) {
            $flags[] = 'miss';
        }
        $flags = array_values(array_unique($flags));
        return $flags === [] ? ['ok'] : $flags;
    }
}
