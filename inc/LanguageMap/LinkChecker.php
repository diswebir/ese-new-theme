<?php
/**
 * Server-side checker for English / Arabic counterpart links (#33).
 *
 * - wp_safe_remote_head, redirection 0 (a 301 and its Location are recorded), 5 s timeout;
 *   a 405/501 answer to HEAD falls back to a GET capped at 2 KB.
 * - Only URLs that pass UrlValidator (host = language base) are ever requested.
 * - Results cached 24 h per URL (transient); the admin button forces a fresh check.
 * - Batches of at most 20 per AJAX request; a daily cron re-checks a bounded slice
 *   under an atomic lock (one INSERT IGNORE on the options table, taken over after 10
 *   minutes), moving a cursor through the map; the cron always
 *   requests fresh (it never re-stamps a cached answer as a new check).
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

class LinkChecker {

    public const BATCH       = 20;
    public const TIMEOUT     = 5;
    public const CRON_HOOK   = 'es_lang_map_daily_check';
    public const CRON_MAX    = 60;
    public const CRON_BUDGET = 45;
    public const LOCK        = 'es_lm_cron_lock';
    public const CURSOR      = 'es_lang_map_cron_cursor';

    public static function init(): void {
        add_action('init', [self::class, 'maybeSchedule'], 20);
        add_action(self::CRON_HOOK, [self::class, 'cronCallback']);
    }

    public static function maybeSchedule(): void {
        $scheduled = wp_next_scheduled(self::CRON_HOOK);
        if (Settings::mapEnabled()) {
            if (!$scheduled) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK);
            }
        } elseif ($scheduled) {
            wp_clear_scheduled_hook(self::CRON_HOOK);
        }
    }

    public static function cronCallback(): void {
        (new self())->runCron();
    }

    /**
     * @return array{code: int, final: string, cached: bool}
     */
    public function check(string $url, bool $force = false): array {
        $cacheKey = 'es_lm_chk_' . md5($url);
        if (!$force) {
            $cached = get_transient($cacheKey);
            if (is_array($cached) && isset($cached['code'])) {
                return ['code' => (int) $cached['code'], 'final' => (string) ($cached['final'] ?? ''), 'cached' => true];
            }
        }
        $args = [
            'timeout'     => self::TIMEOUT,
            'redirection' => 0,
            'user-agent'  => 'ErfanSanat-LangMap/1.0; ' . home_url('/'),
        ];
        $res  = wp_safe_remote_head($url, $args);
        $code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
        if ($code === 405 || $code === 501) {
            $res  = wp_safe_remote_get($url, $args + ['limit_response_size' => 2048]);
            $code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
        }
        $final = '';
        if ($code >= 300 && $code < 400 && !is_wp_error($res)) {
            $location = wp_remote_retrieve_header($res, 'location');
            if (is_array($location)) { // a repeated header comes back as an array (A-8)
                $location = (string) end($location);
            }
            $location = trim((string) $location);
            if ($location !== '') {
                $final = self::absolute($location, $url);
            }
        }
        set_transient($cacheKey, ['code' => $code, 'final' => $final], DAY_IN_SECONDS);
        return ['code' => $code, 'final' => $final, 'cached' => false];
    }

    /**
     * Check one stored link and record the result on the row.
     *
     * @return array<string, mixed>
     */
    public function checkRow(string $kind, int|string $id, string $lang, bool $force): array {
        $url = LanguageMap::getUrl($kind, $id, $lang);
        if ($url === '') {
            return ['skipped' => 'empty'];
        }
        if (!UrlValidator::validate($lang, $url, null, false)['ok']) {
            return ['skipped' => 'invalid', 'health' => 'broken', 'code' => null, 'final' => '', 'checked' => 0];
        }
        $res  = $this->check($url, $force);
        $time = time();
        LanguageMap::recordCheck($kind, $id, $lang, $url, $res['code'], $res['final'], $time);
        return [
            'code'    => $res['code'],
            'health'  => LanguageMap::health(['code' => $res['code']]),
            'final'   => $res['final'],
            'checked' => $time,
            'cached'  => $res['cached'],
        ];
    }

    /**
     * Daily slice: up to CRON_MAX links from the cursor, within CRON_BUDGET seconds.
     *
     * @return int Number of links checked.
     */
    public function runCron(): int {
        if (!Settings::mapEnabled()) {
            return 0;
        }
        $token = self::takeLock();
        if ($token === null) {
            return 0;
        }
        $done = 0;
        try {
            // A2-8: a keyset cursor over a fixed (kind, id) order, not a position in an
            // unordered list capped at 5000 rows.
            $max    = (int) apply_filters('erfansanat_lang_map_cron_max', self::CRON_MAX);
            $max    = max(1, min($max, self::CRON_MAX * 5));
            $repo   = new RowRepository();
            $cursor = get_option(self::CURSOR, '');
            $cursor = is_string($cursor) && str_contains($cursor, '|') ? $cursor : '';
            $jobs   = $repo->cronJobs($cursor, $max);
            if (count($jobs) < $max && $cursor !== '') {
                // Reached the end: wrap to the start in the same run, without repeating a job.
                $seen = array_map(static fn(array $j): string => $j['key'] . '|' . $j['lang'], $jobs);
                foreach ($repo->cronJobs('', $max - count($jobs)) as $job) {
                    if (in_array($job['key'] . '|' . $job['lang'], $seen, true)) {
                        break;
                    }
                    $jobs[] = $job;
                }
            }
            if ($jobs === []) {
                return 0;
            }
            $deadline = time() + self::CRON_BUDGET;
            $last     = $cursor;
            foreach ($jobs as $job) {
                if (time() >= $deadline) {
                    break;
                }
                $row = LanguageMap::parseKey($job['key']);
                if ($row !== null) {
                    // force: the cron's job is the refresh; a cached answer would be re-stamped as new (A-9)
                    $this->checkRow($row[0], $row[1], $job['lang'], true);
                    $done++;
                }
                $last = $job['key'] . '|' . $job['lang'];
            }
            update_option(self::CURSOR, $last, false);
            if ($done > 0) {
                update_option(LanguageMap::LAST_CHECK, time(), false);
                LanguageMap::bump();
            }
        } finally {
            self::releaseLock($token);
        }
        return $done;
    }

    /**
     * Take the cron lock (A-7, A2-4). Core add_option() is not a lock: it reads the option
     * and then runs INSERT … ON DUPLICATE KEY UPDATE, which reports success even when a
     * racing request inserted the row first. So the lock is one INSERT IGNORE whose
     * affected-row count says whether *this* call inserted it. A lock older than 10
     * minutes belongs to a run that died; it is taken over with a compare-and-swap
     * UPDATE on the stale value, so of two runners that saw it only one wins.
     *
     * @return string|null The lock value this run owns, or null when another run holds it.
     */
    private static function takeLock(): ?string {
        global $wpdb;
        if (!is_object($wpdb) || !method_exists($wpdb, 'query')) {
            return null;
        }
        $token = time() . ':' . wp_generate_password(8, false);
        $taken = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            self::LOCK,
            $token
        ));
        if ($taken === 1) {
            self::forgetCachedLock();
            return $token;
        }
        $held = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK));
        if ($held === null || (int) $held > time() - 10 * MINUTE_IN_SECONDS) {
            return null; // held by a live run (or released between the two statements: next run)
        }
        $swapped = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
            $token,
            self::LOCK,
            (string) $held
        ));
        self::forgetCachedLock();
        return $swapped === 1 ? $token : null;
    }

    /** Release only our own lock: a run that lost it to a takeover must not free the winner's. */
    private static function releaseLock(string $token): void {
        global $wpdb;
        if (is_object($wpdb) && method_exists($wpdb, 'query')) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK, $token));
        }
        self::forgetCachedLock();
    }

    /** The raw writes bypass the options API; drop any cached copy so get_option() stays truthful. */
    private static function forgetCachedLock(): void {
        wp_cache_delete(self::LOCK, 'options');
        $not = wp_cache_get('notoptions', 'options');
        if (is_array($not) && isset($not[self::LOCK])) {
            unset($not[self::LOCK]);
            wp_cache_set('notoptions', $not, 'options');
        }
    }

    private static function absolute(string $location, string $base): string {
        if (preg_match('#^https?://#i', $location)) {
            return esc_url_raw($location);
        }
        $p = wp_parse_url($base);
        if (!is_array($p) || empty($p['host'])) {
            return '';
        }
        $origin = ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        if (str_starts_with($location, '/')) {
            return esc_url_raw($origin . $location);
        }
        $dir = preg_replace('#/[^/]*$#', '/', (string) ($p['path'] ?? '/'));
        return esc_url_raw($origin . $dir . $location);
    }
}
