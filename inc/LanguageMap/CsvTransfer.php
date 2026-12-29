<?php
/**
 * CSV export / import of the language map (#33).
 *
 * Export: admin-post download (nonce + manage_options), UTF-8 with BOM, cells that
 * start with = + - @ (or tab / CR) get a leading apostrophe against formula injection.
 * Import: preview first (new / changed / invalid / unchanged per cell), the plan is kept
 * 15 minutes for the uploading user only, then applied once — valid cells the user may
 * edit only. An empty cell means "leave as is", never "delete".
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

class CsvTransfer {

    public const COLUMNS   = ['key', 'type', 'title', 'fa_url', 'en_url', 'ar_url', 'en_status', 'ar_status'];
    public const MAX_BYTES = 2097152;
    public const MAX_ROWS  = 5000;
    public const PLAN_TTL  = 900;

    public static function init(): void {
        add_action('admin_post_es_lm_export', [new self(), 'handleExport']);
    }

    // ------------------------------------------------------------------ export

    public function handleExport(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('اجازه دسترسی به این صفحه را ندارید.', 'erfansanat'), '', ['response' => 403]);
        }
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, AjaxController::NONCE)) {
            wp_die(esc_html__('نشست منقضی شده است؛ صفحه را دوباره بارگذاری کنید.', 'erfansanat'), '', ['response' => 403]);
        }
        $keysRaw = isset($_GET['keys']) ? sanitize_text_field(wp_unslash($_GET['keys'])) : '';
        $fh      = fopen('php://temp', 'w+');
        if ($fh === false) {
            wp_die(esc_html__('ساخت فایل CSV ممکن نشد.', 'erfansanat'), '', ['response' => 500]);
        }
        fputcsv($fh, self::COLUMNS, ',', '"', '');
        $write = function (array $row) use ($fh): void {
            fputcsv($fh, array_map([self::class, 'protectCell'], self::cells($row)), ',', '"', '');
        };
        if ($keysRaw !== '') {
            foreach (array_slice(explode(',', $keysRaw), 0, AjaxController::MAX_ITEMS) as $key) {
                $row = self::rowFor(trim($key));
                if ($row !== null) {
                    $write($row);
                }
            }
        } else {
            $query = RowRepository::normalizeQuery([
                'type'   => isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : 'all',
                'status' => isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'all',
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- RowRepository::searchText() sanitizes it; sanitize_text_field() would strip the %XX of an encoded URL (A2-2)
                'q'      => isset($_GET['q']) && is_scalar($_GET['q']) ? (string) wp_unslash($_GET['q']) : '',
            ]);
            // One keyset pass (A-3): no page() + COUNT(*) per 50 rows.
            $repo = new RowRepository();
            $max  = max(1, (int) apply_filters('erfansanat_lang_map_export_max', RowRepository::EXPORT_MAX));
            $n    = $repo->eachRow($query, $write, $max);
            if ($repo->truncated) {
                // A2-7: never a file that looks complete. Import skips rows whose key starts with #.
                /* translators: %s: number of rows in the exported file */
                $note = sprintf(__('خروجی پس از %s ردیف قطع شد؛ با فیلتر نوع یا وضعیت، بقیه را جداگانه بگیرید.', 'erfansanat'), number_format_i18n($n));
                fputcsv($fh, ['#truncated', '', $note, '', '', '', '', ''], ',', '"', '');
            }
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        $this->send('erfansanat-lang-map-' . gmdate('Ymd-His') . '.csv', "\xEF\xBB\xBF" . $csv);
        $this->finish();
    }

    /**
     * @param array<string, mixed> $r
     * @return list<string>
     */
    private static function cells(array $r): array {
        return [
            (string) ($r['key'] ?? ''),
            (string) ($r['type'] ?? ''),
            (string) ($r['title'] ?? ''),
            (string) ($r['fa'] ?? ''),
            (string) ($r['en']['url'] ?? ''),
            (string) ($r['ar']['url'] ?? ''),
            (string) ($r['en']['url'] ?? '') !== '' ? (string) ($r['en']['health'] ?? '') : '',
            (string) ($r['ar']['url'] ?? '') !== '' ? (string) ($r['ar']['health'] ?? '') : '',
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function buildCsv(array $rows): string {
        $fh = fopen('php://temp', 'w+');
        if ($fh === false) {
            return '';
        }
        fputcsv($fh, self::COLUMNS, ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($fh, array_map([self::class, 'protectCell'], self::cells($r)), ',', '"', '');
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        return "\xEF\xBB\xBF" . $csv;
    }

    public static function protectCell(string $value): string {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    protected function send(string $filename, string $csv): void {
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
        header('X-Content-Type-Options: nosniff');
        echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download body, cells neutralized by protectCell()
    }

    protected function finish(): void {
        exit;
    }

    // ------------------------------------------------------------------ import

    /**
     * Read an uploaded CSV safely.
     *
     * @param array<string, mixed>|null $file A $_FILES entry.
     * @return string|\WP_Error
     */
    public static function readUpload(?array $file) {
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return new \WP_Error('upload', __('فایلی دریافت نشد.', 'erfansanat'));
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return new \WP_Error('upload', __('حجم فایل بیشتر از ۲ مگابایت است.', 'erfansanat'));
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return new \WP_Error('upload', __('فایل معتبر نیست.', 'erfansanat'));
        }
        $text = file_get_contents($tmp); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local uploaded tmp file
        if (!is_string($text) || strlen($text) > self::MAX_BYTES) {
            return new \WP_Error('upload', __('فایل خوانده نشد.', 'erfansanat'));
        }
        return $text;
    }

    /**
     * Diff a CSV against the map. Writes nothing.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public function preview(string $text, int $userId) {
        return LanguageMap::withOwnerIndex(fn() => $this->buildPreview($text, $userId));
    }

    /**
     * @return array<string, mixed>|\WP_Error
     */
    private function buildPreview(string $text, int $userId) {
        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        }
        if (function_exists('mb_check_encoding') && !mb_check_encoding($text, 'UTF-8')) {
            return new \WP_Error('csv', __('فایل باید UTF-8 باشد.', 'erfansanat'));
        }
        $fh = fopen('php://temp', 'w+');
        if ($fh === false) {
            return new \WP_Error('csv', __('فایل خوانده نشد.', 'erfansanat'));
        }
        fwrite($fh, $text);
        rewind($fh);
        $header = fgetcsv($fh, 0, ',', '"', '');
        $cols   = [];
        foreach ((array) $header as $i => $name) {
            $cols[strtolower(trim((string) $name))] = (int) $i;
        }
        if (!isset($cols['fa_url']) && !isset($cols['key'])) {
            fclose($fh);
            return new \WP_Error('csv', __('ستون fa_url یا key در فایل نیست.', 'erfansanat'));
        }

        $items   = [];
        $plan    = [];
        $summary = ['new' => 0, 'chg' => 0, 'bad' => 0, 'same' => 0];
        $seen    = [];
        $count   = 0;
        while (($cells = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            if ($cells === [null]) {
                continue;
            }
            if (++$count > self::MAX_ROWS) {
                fclose($fh);
                /* translators: %d: maximum number of CSV rows */
                return new \WP_Error('csv', sprintf(__('حداکثر %d ردیف در هر فایل.', 'erfansanat'), self::MAX_ROWS));
            }
            $get = static function (string $col) use ($cols, $cells): string {
                return isset($cols[$col]) ? self::unprotect(trim((string) ($cells[$cols[$col]] ?? ''))) : '';
            };
            if (str_starts_with($get('key'), '#')) {
                continue; // a note row such as the export's #truncated marker (A2-7)
            }
            $fa  = $get('fa_url');
            $key = self::resolveRow($get('key'), $fa);
            if ($key === null) {
                $items[] = ['key' => '', 'title' => '', 'fa' => $fa, 'lang' => '', 'old' => '', 'url' => '', 'state' => 'bad', 'why' => __('صفحه فارسی این ردیف پیدا نشد.', 'erfansanat')];
                $summary['bad']++;
                continue;
            }
            [$kind, $id] = (array) LanguageMap::parseKey($key);
            $title  = LanguageMap::titleFor($key);
            $faUrl  = LanguageMap::faUrl((string) $kind, $id);
            $canEdit = LanguageMap::userCanEdit((string) $kind, $id);
            foreach (Settings::LANGS as $lang) {
                $raw = $get($lang . '_url');
                if ($raw === '') {
                    continue;
                }
                $old  = LanguageMap::getUrl((string) $kind, $id, $lang);
                $item = ['key' => $key, 'title' => $title, 'fa' => $faUrl, 'lang' => $lang, 'old' => $old, 'url' => $raw, 'state' => 'bad', 'why' => ''];
                $check = UrlValidator::validate($lang, $raw, $key);
                if (!$canEdit) {
                    $item['why'] = __('اجازه ویرایش این ردیف را ندارید.', 'erfansanat');
                } elseif (isset($seen[$key . '|' . $lang])) {
                    $item['why'] = __('این خانه در فایل تکراری است.', 'erfansanat');
                } elseif (!$check['ok']) {
                    $item['why'] = (string) ($check['message'] ?? '');
                } elseif (in_array($check['url'], $seen, true) && array_search($check['url'], $seen, true) !== $key . '|' . $lang) {
                    $item['why'] = __('این آدرس در فایل برای ردیف دیگری هم آمده است.', 'erfansanat');
                } else {
                    $item['url']   = $check['url'];
                    $item['state'] = $check['url'] === $old ? 'same' : ($old === '' ? 'new' : 'chg');
                    $seen[$key . '|' . $lang] = $check['url'];
                    if ($item['state'] !== 'same') {
                        $plan[] = ['key' => $key, 'lang' => $lang, 'url' => $check['url']];
                    }
                }
                if ($item['state'] === 'bad') {
                    $seen[$key . '|' . $lang] = $seen[$key . '|' . $lang] ?? '';
                }
                $summary[$item['state']]++;
                $items[] = $item;
            }
        }
        fclose($fh);

        $token = (string) preg_replace('/[^a-zA-Z0-9]/', '', wp_generate_password(24, false));
        set_transient(self::planKey($token, $userId), $plan, self::PLAN_TTL);
        return ['token' => $token, 'summary' => $summary, 'rows' => $items];
    }

    /**
     * Apply a previewed plan once. Re-validates every cell.
     *
     * @return array{applied: int, rejected: int}|\WP_Error
     */
    public function apply(string $token, int $userId) {
        $token = (string) preg_replace('/[^a-zA-Z0-9]/', '', $token);
        $key   = self::planKey($token, $userId);
        $plan  = $token !== '' ? get_transient($key) : false;
        if (!is_array($plan)) {
            return new \WP_Error('token', __('پیش‌نمایش منقضی شده است؛ فایل را دوباره انتخاب کنید.', 'erfansanat'));
        }
        delete_transient($key);
        return LanguageMap::withOwnerIndex(static fn() => self::applyPlan($plan));
    }

    /**
     * @param array<int, mixed> $plan
     * @return array{applied: int, rejected: int}
     */
    private static function applyPlan(array $plan): array {
        $applied  = 0;
        $rejected = 0;
        foreach ($plan as $cell) {
            $row = LanguageMap::parseKey((string) ($cell['key'] ?? ''));
            $lang = (string) ($cell['lang'] ?? '');
            if ($row === null || !LanguageMap::exists($row[0], $row[1]) || !LanguageMap::userCanEdit($row[0], $row[1])) {
                $rejected++;
                continue;
            }
            $check = UrlValidator::validate($lang, (string) ($cell['url'] ?? ''), (string) $cell['key']);
            if (!$check['ok'] || $check['url'] === '') {
                $rejected++;
                continue;
            }
            LanguageMap::setUrl($row[0], $row[1], $lang, $check['url']);
            $applied++;
        }
        return ['applied' => $applied, 'rejected' => $rejected];
    }

    // ------------------------------------------------------------------ helpers

    private static function planKey(string $token, int $userId): string {
        return 'es_lm_imp_' . $userId . '_' . substr($token, 0, 32);
    }

    private static function unprotect(string $value): string {
        return preg_match("/^'[=+\\-@\\t\\r]/", $value) ? substr($value, 1) : $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function rowFor(string $key): ?array {
        $p = LanguageMap::parseKey($key);
        if ($p === null || !LanguageMap::exists($p[0], $p[1])) {
            return null;
        }
        $type = 'static';
        if ($p[0] === 'post') {
            $post = get_post((int) $p[1]);
            $type = $post instanceof \WP_Post ? (Settings::postTypes()[$post->post_type] ?? $post->post_type) : '';
        } elseif ($p[0] === 'term') {
            $term = get_term((int) $p[1]);
            $type = $term instanceof \WP_Term ? (Settings::taxonomies()[$term->taxonomy] ?? $term->taxonomy) : '';
        }
        return ['type' => $type, 'title' => LanguageMap::titleFor($key), 'fa' => LanguageMap::faUrl($p[0], $p[1])]
            + AjaxController::rowState($p[0], $p[1]);
    }

    /**
     * Row key from an explicit key or the Persian URL.
     */
    private static function resolveRow(string $key, string $faUrl): ?string {
        if ($key !== '') {
            $p = LanguageMap::parseKey($key);
            return $p !== null && LanguageMap::exists($p[0], $p[1]) ? $key : null;
        }
        if ($faUrl === '') {
            return null;
        }
        $norm = static fn(string $u): string => rtrim(strtolower(rawurldecode((string) preg_replace('/[?#].*$/', '', $u))), '/');
        $want = $norm($faUrl);
        foreach (LanguageMap::staticRows() as $sKey => $def) {
            if ($norm($def['url']) === $want) {
                return 's:' . $sKey;
            }
        }
        $postId = (int) url_to_postid($faUrl);
        if ($postId > 0 && LanguageMap::exists('post', $postId)) {
            return 'p:' . $postId;
        }
        $slug = basename((string) wp_parse_url($faUrl, PHP_URL_PATH));
        if ($slug !== '') {
            foreach (array_keys(Settings::taxonomies()) as $tax) {
                $term = get_term_by('slug', sanitize_title(rawurldecode($slug)), $tax);
                if ($term instanceof \WP_Term) {
                    $link = get_term_link($term);
                    if (is_string($link) && $norm($link) === $want) {
                        return 't:' . $term->term_id;
                    }
                }
            }
        }
        return null;
    }
}
