<?php
/**
 * Admin AJAX endpoints of the language map screen (#33).
 *
 * Every endpoint: logged-in only (no nopriv), nonce `es_lang_map`, manage_options to use
 * the screen, and the row's own capability (edit_post / manage_categories /
 * manage_options) for every write. Input is unslashed, then sanitized or allow-listed.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

class AjaxController {

    public const NONCE     = 'es_lang_map';
    public const MAX_ITEMS = 500;

    public static function init(): void {
        $self = new self();
        add_action('wp_ajax_es_lm_save', [$self, 'save']);
        add_action('wp_ajax_es_lm_bulk', [$self, 'bulk']);
        add_action('wp_ajax_es_lm_dismiss', [$self, 'dismiss']);
        add_action('wp_ajax_es_lm_list', [$self, 'listRows']);
        add_action('wp_ajax_es_lm_row', [$self, 'rowDetails']);
        add_action('wp_ajax_es_lm_check_queue', [$self, 'checkQueue']);
        add_action('wp_ajax_es_lm_check', [$self, 'check']);
        add_action('wp_ajax_es_lm_import_preview', [$self, 'importPreview']);
        add_action('wp_ajax_es_lm_import_apply', [$self, 'importApply']);
    }

    // ------------------------------------------------------------------ endpoints

    public function save(): void {
        $this->guard();
        [$kind, $id, $key] = $this->rowFromRequest('key');
        $lang = $this->langFromRequest();
        $raw  = $this->rawUrl('url');
        if (!LanguageMap::userCanEdit($kind, $id)) {
            $this->error('forbidden', __('اجازه ویرایش این ردیف را ندارید.', 'erfansanat'), 403);
        }
        $check = UrlValidator::validate($lang, $raw, $key);
        if (!$check['ok']) {
            $this->error((string) ($check['code'] ?? 'invalid_url'), (string) ($check['message'] ?? ''), 400);
        }
        $previous = LanguageMap::getUrl($kind, $id, $lang);
        LanguageMap::setUrl($kind, $id, $lang, $check['url']);
        wp_send_json_success([
            'row'      => self::rowState($kind, $id),
            'previous' => $previous,
        ]);
    }

    /**
     * op=clear (keys[], optional lang) or op=set (items[{key, lang, url}]: accept
     * suggestions, undo). Rows the user may not edit are skipped and reported.
     */
    public function bulk(): void {
        $this->guard();
        $op = sanitize_key($this->str('op'));
        if (!in_array($op, ['clear', 'set'], true)) {
            $this->error('bad_op', __('عملیات نامعتبر است.', 'erfansanat'), 400);
        }
        $done     = [];
        $rejected = [];
        $previous = [];

        if ($op === 'clear') {
            $keys  = $this->list('keys');
            $langs = in_array($this->str('lang'), Settings::LANGS, true) ? [$this->str('lang')] : Settings::LANGS;
            foreach ($keys as $rawKey) {
                $key = is_scalar($rawKey) ? sanitize_text_field((string) $rawKey) : '';
                $row = $this->resolveWritable($key, $rejected);
                if ($row === null) {
                    continue;
                }
                foreach ($langs as $lang) {
                    $previous[$key][$lang] = LanguageMap::getUrl($row[0], $row[1], $lang);
                    LanguageMap::setUrl($row[0], $row[1], $lang, '');
                }
                $done[] = $key;
            }
        } else {
            foreach ($this->list('items') as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $key  = sanitize_text_field(self::field($item, 'key'));
                $lang = self::field($item, 'lang');
                $row  = $this->resolveWritable($key, $rejected);
                if ($row === null) {
                    continue;
                }
                if (!in_array($lang, Settings::LANGS, true)) {
                    $rejected[] = ['key' => $key, 'lang' => $lang, 'code' => 'bad_lang', 'message' => __('زبان نامعتبر است.', 'erfansanat')];
                    continue;
                }
                // An array url is crafted input, not an empty cell (which undo legitimately sends).
                $check = isset($item['url']) && !is_scalar($item['url'])
                    ? ['ok' => false, 'code' => 'invalid_url', 'message' => __('آدرس معتبر نیست.', 'erfansanat')]
                    : UrlValidator::validate($lang, trim(self::field($item, 'url')), $key);
                if (!$check['ok']) {
                    $rejected[] = ['key' => $key, 'lang' => $lang, 'code' => (string) ($check['code'] ?? ''), 'message' => (string) ($check['message'] ?? '')];
                    continue;
                }
                $previous[$key][$lang] = LanguageMap::getUrl($row[0], $row[1], $lang);
                LanguageMap::setUrl($row[0], $row[1], $lang, $check['url']);
                $done[] = $key;
            }
        }

        $rows = [];
        foreach (array_unique($done) as $key) {
            $p = LanguageMap::parseKey($key);
            if ($p !== null) {
                $rows[] = self::rowState($p[0], $p[1]);
            }
        }
        wp_send_json_success([
            'done'     => count($done),
            'rows'     => $rows,
            'rejected' => $rejected,
            'previous' => $previous,
        ]);
    }

    public function dismiss(): void {
        $this->guard();
        [$kind, $id] = $this->rowFromRequest('key');
        $lang = $this->langFromRequest();
        if (!LanguageMap::userCanEdit($kind, $id)) {
            $this->error('forbidden', __('اجازه ویرایش این ردیف را ندارید.', 'erfansanat'), 403);
        }
        $check = UrlValidator::validate($lang, $this->rawUrl('url'), null, false);
        if (!$check['ok'] || $check['url'] === '') {
            $this->error('invalid_url', __('آدرس معتبر نیست.', 'erfansanat'), 400);
        }
        LanguageMap::dismiss($kind, $id, $lang, $check['url']);
        wp_send_json_success(['key' => LanguageMap::rowKey($kind, $id), 'lang' => $lang]);
    }

    public function listRows(): void {
        $this->guard();
        $query = RowRepository::normalizeQuery([
            'type'   => $this->str('type'),
            'status' => $this->str('status'),
            'q'      => $this->rawUrl('q'), // RowRepository::searchText() sanitizes it (A2-2)
            'sort'   => $this->str('sort'),
            'dir'    => $this->str('dir'),
            'page'   => $this->str('page'),
            'per'    => $this->str('per'),
        ]);
        $repo   = new RowRepository();
        $result = $repo->page($query);
        $result['suggestions'] = $this->str('sug') === '1'
            ? (new SitemapSuggester())->forRows($result['rows'])
            : [];
        $result['counts']      = $repo->counts($query);
        $result['coverage']    = $repo->coverage();
        $result['lastCheck']   = (int) get_option(LanguageMap::LAST_CHECK, 0);
        wp_send_json_success($result);
    }

    public function rowDetails(): void {
        $this->guard();
        [$kind, $id, $key] = $this->rowFromRequest('key');
        $state = self::rowState($kind, $id);
        $thumb = '';
        $edit  = '';
        if ($kind === 'post') {
            $thumb = (string) (get_the_post_thumbnail_url((int) $id, 'medium') ?: '');
            $edit  = (string) (get_edit_post_link((int) $id, 'raw') ?: '');
        } elseif ($kind === 'term' && function_exists('get_edit_term_link')) {
            $edit = (string) (get_edit_term_link((int) $id) ?: '');
        }
        $hreflang = ['fa' => LanguageMap::faUrl($kind, $id)] + LanguageMap::hreflangUrls([$kind, $id]);
        $type     = 'static';
        $modified = 0;
        if ($kind === 'post') {
            $post     = get_post((int) $id);
            $type     = $post instanceof \WP_Post ? (Settings::postTypes()[$post->post_type] ?? $post->post_type) : '';
            $gmt      = $post instanceof \WP_Post ? (string) $post->post_modified_gmt : '';
            $modified = $gmt !== '' && !str_starts_with($gmt, '0000') ? (int) strtotime($gmt . ' UTC') : 0;
        } elseif ($kind === 'term') {
            $term = get_term((int) $id);
            $type = $term instanceof \WP_Term ? (Settings::taxonomies()[$term->taxonomy] ?? $term->taxonomy) : '';
        }
        wp_send_json_success([
            'key'      => $key,
            'type'     => $type,
            'id'       => $kind === 'static' ? null : (int) $id,
            'modified' => $modified,
            'title'    => LanguageMap::titleFor($key),
            'fa'       => LanguageMap::faUrl($kind, $id),
            'thumb'    => $thumb,
            'edit'     => $edit,
            'state'    => $state,
            'history'  => LanguageMap::getHistory($kind, $id),
            'hreflang' => $hreflang,
        ]);
    }

    public function checkQueue(): void {
        $this->guard();
        $keys = array_values(array_filter(array_map(
            static fn($k): string => is_scalar($k) ? sanitize_text_field((string) $k) : '',
            $this->list('keys')
        )));
        wp_send_json_success(['jobs' => (new RowRepository())->checkJobs($keys)]);
    }

    public function check(): void {
        $this->guard();
        $jobs = $this->list('jobs');
        if (count($jobs) > LinkChecker::BATCH) {
            $this->error('too_many', __('در هر درخواست حداکثر ۲۰ لینک بررسی می‌شود.', 'erfansanat'), 400);
        }
        $force   = $this->str('force') === '1';
        $checker = new LinkChecker();
        $results = [];
        foreach ($jobs as $job) {
            if (!is_array($job)) {
                continue;
            }
            $key  = sanitize_text_field(self::field($job, 'key'));
            $lang = self::field($job, 'lang');
            $row  = LanguageMap::parseKey($key);
            if ($row === null || !in_array($lang, Settings::LANGS, true) || !LanguageMap::exists($row[0], $row[1])) {
                $results[] = ['key' => $key, 'lang' => $lang, 'skipped' => 'bad_job'];
                continue;
            }
            if (!LanguageMap::userCanEdit($row[0], $row[1])) {
                $results[] = ['key' => $key, 'lang' => $lang, 'skipped' => 'forbidden'];
                continue;
            }
            $res       = $checker->checkRow($row[0], $row[1], $lang, $force);
            $results[] = ['key' => $key, 'lang' => $lang] + $res;
        }
        update_option(LanguageMap::LAST_CHECK, time(), false);
        LanguageMap::bump();
        wp_send_json_success(['results' => $results, 'lastCheck' => time()]);
    }

    public function importPreview(): void {
        $this->guard();
        $file = isset($_FILES['file']) && is_array($_FILES['file']) ? $_FILES['file'] : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- guard() verified the nonce; upload array; only tmp_name/size/error are read and validated in CsvTransfer::readUpload()
        $text = CsvTransfer::readUpload($file);
        if (is_wp_error($text)) {
            $this->error('bad_file', $text->get_error_message(), 400);
        }
        $preview = (new CsvTransfer())->preview((string) $text, get_current_user_id());
        if (is_wp_error($preview)) {
            $this->error('bad_csv', $preview->get_error_message(), 400);
        }
        wp_send_json_success($preview);
    }

    public function importApply(): void {
        $this->guard();
        $token = preg_replace('/[^a-zA-Z0-9]/', '', $this->str('token'));
        $res   = (new CsvTransfer())->apply((string) $token, get_current_user_id());
        if (is_wp_error($res)) {
            $this->error('bad_token', $res->get_error_message(), 400);
        }
        wp_send_json_success($res);
    }

    // ------------------------------------------------------------------ shared

    /**
     * Per-language state of a row for the client.
     *
     * @return array<string, mixed>
     */
    public static function rowState(string $kind, int|string $id): array {
        $out = ['key' => LanguageMap::rowKey($kind, $id)];
        foreach (Settings::LANGS as $lang) {
            $st         = LanguageMap::getStatus($kind, $id, $lang);
            $out[$lang] = [
                'url'     => LanguageMap::getUrl($kind, $id, $lang),
                'health'  => LanguageMap::health($st),
                'code'    => $st['code'] ?? null,
                'final'   => $st['final'] ?? '',
                'checked' => $st['checked'] ?? 0,
            ];
        }
        return $out;
    }

    protected function guard(): void {
        // wp_verify_nonce() casts the nonce to a string, so ?nonce[]= would raise a PHP
        // warning before it is refused (A2-6): a non-scalar nonce is refused up front.
        $raw = $_REQUEST['nonce'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only its type is read; check_ajax_referer() verifies it next
        if (!is_scalar($raw) || !check_ajax_referer(self::NONCE, 'nonce', false)) {
            $this->error('bad_nonce', __('نشست منقضی شده است؛ صفحه را دوباره بارگذاری کنید.', 'erfansanat'), 403);
        }
        if (!current_user_can('manage_options')) {
            $this->error('forbidden', __('اجازه دسترسی به نقشه زبان‌ها را ندارید.', 'erfansanat'), 403);
        }
    }

    /**
     * @return array{0: string, 1: int|string, 2: string}
     */
    private function rowFromRequest(string $param): array {
        $key = $this->str($param);
        $row = LanguageMap::parseKey($key);
        if ($row === null) {
            $this->error('bad_key', __('ردیف نامعتبر است.', 'erfansanat'), 400);
        }
        if (!LanguageMap::exists($row[0], $row[1])) {
            $this->error('not_found', __('این ردیف پیدا نشد.', 'erfansanat'), 404);
        }
        return [$row[0], $row[1], $key];
    }

    private function langFromRequest(): string {
        $lang = $this->str('lang');
        if (!in_array($lang, Settings::LANGS, true)) {
            $this->error('bad_lang', __('زبان نامعتبر است.', 'erfansanat'), 400);
        }
        return $lang;
    }

    /**
     * @param list<array<string, string>> $rejected
     * @return array{0: string, 1: int|string}|null
     */
    private function resolveWritable(string $key, array &$rejected): ?array {
        $row = LanguageMap::parseKey($key);
        if ($row === null) {
            $rejected[] = ['key' => $key, 'code' => 'bad_key', 'message' => __('ردیف نامعتبر است.', 'erfansanat')];
            return null;
        }
        if (!LanguageMap::exists($row[0], $row[1])) {
            $rejected[] = ['key' => $key, 'code' => 'not_found', 'message' => __('این ردیف پیدا نشد.', 'erfansanat')];
            return null;
        }
        if (!LanguageMap::userCanEdit($row[0], $row[1])) {
            $rejected[] = ['key' => $key, 'code' => 'forbidden', 'message' => __('اجازه ویرایش این ردیف را ندارید.', 'erfansanat')];
            return null;
        }
        return $row;
    }

    protected function str(string $name): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- guard() (check_ajax_referer) runs first; the value is sanitized on the next line
        $val = isset($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
        return is_scalar($val) ? trim(sanitize_text_field((string) $val)) : '';
    }

    /**
     * A scalar field of a decoded items/jobs entry; '' for an array or object, so crafted
     * JSON is rejected by the normal checks instead of raising "Array to string" (A2-6).
     *
     * @param array<mixed> $entry
     */
    private static function field(array $entry, string $name): string {
        $val = $entry[$name] ?? '';
        return is_scalar($val) ? (string) $val : '';
    }

    /**
     * A URL field. Not sanitize_text_field(): core strips every %XX octet, which cuts a
     * percent-encoded Arabic/Persian slug down to the language base. UrlValidator
     * (wp_parse_url + esc_url_raw + the base/host/prefix rules) is the sanitizer.
     */
    protected function rawUrl(string $name): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- guard() verified the nonce; UrlValidator::validate() sanitizes the URL
        $val = isset($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
        return is_scalar($val) ? trim(wp_check_invalid_utf8((string) $val)) : '';
    }

    /**
     * @return array<int, mixed>
     */
    protected function list(string $name): array {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- guard() verified the nonce; every element is sanitized where it is used
        $val = isset($_POST[$name]) ? wp_unslash($_POST[$name]) : [];
        if (is_string($val) && $val !== '' && ($val[0] === '[' || $val[0] === '{')) {
            $decoded = json_decode($val, true);
            $val     = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($val)) {
            return [];
        }
        if (count($val) > self::MAX_ITEMS) {
            $this->error('too_many', __('تعداد ردیف‌ها در یک درخواست زیاد است.', 'erfansanat'), 400);
        }
        return array_values($val);
    }

    /**
     * @return never
     */
    protected function error(string $code, string $message, int $status): void {
        wp_send_json_error(['code' => $code, 'message' => $message], $status);
    }
}
