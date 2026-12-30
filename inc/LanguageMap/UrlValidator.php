<?php
/**
 * Validates an English / Arabic counterpart URL against that language's base URL (#33).
 *
 * The server is the authority; the admin JS mirrors these rules only for live feedback.
 * Because a URL must sit on the language base host, the link checker can never be used
 * to make the server request an arbitrary host.
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

final class UrlValidator {

    /**
     * @return array{ok: bool, url: string, code?: string, message?: string, owner?: string}
     */
    public static function validate(string $lang, string $raw, ?string $selfKey = null, bool $checkDuplicate = true): array {
        $raw = trim($raw);
        if ($raw === '') {
            return ['ok' => true, 'url' => ''];
        }
        if (!in_array($lang, Settings::LANGS, true)) {
            return self::fail('invalid_url', __('زبان نامعتبر است.', 'erfansanat'));
        }

        $parts = wp_parse_url($raw);
        if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            /* translators: %s: example URL such as https://example.com/en/... */
            return self::fail('invalid_url', sprintf(__('آدرس کامل لازم است؛ مثل %s', 'erfansanat'), Settings::base($lang) . '…'));
        }
        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return self::fail('scheme', __('آدرس باید با https:// شروع شود.', 'erfansanat'));
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return self::fail('invalid_url', __('آدرس نباید نام کاربری یا رمز داشته باشد.', 'erfansanat'));
        }

        $base = Settings::baseParts($lang);
        $host = strtolower((string) $parts['host']);
        $port = (int) ($parts['port'] ?? 0);
        if ($host !== $base['host'] || $port !== $base['port']) {
            /* translators: %s: expected host name */
            return self::fail('host', sprintf(__('دامنه باید %s باشد.', 'erfansanat'), $base['host'] . ($base['port'] ? ':' . $base['port'] : '')));
        }
        if ($scheme !== $base['scheme']) {
            /* translators: %s: expected URL scheme, e.g. https:// */
            return self::fail('scheme', sprintf(__('آدرس باید با %s شروع شود.', 'erfansanat'), $base['scheme'] . '://'));
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }
        $basePath = $base['path'];
        $decoded  = rawurldecode($path);
        // A dot segment (/en/../wp-login.php) passes a string prefix test but resolves outside the base.
        if (preg_match('#(^|/)\.\.?(/|$)#', $decoded) || stripos(trailingslashit($decoded), rawurldecode($basePath)) !== 0) {
            $label = $lang === 'en' ? __('انگلیسی', 'erfansanat') : __('عربی', 'erfansanat');
            /* translators: 1: required path prefix such as /en/, 2: language name in Persian */
            return self::fail('prefix', sprintf(__('مسیر باید با %1$s شروع شود؛ این خانه %2$s است.', 'erfansanat'), $basePath, $label));
        }

        $url = $scheme . '://' . $host . ($port ? ':' . $port : '') . self::canonicalPath($path)
            . (isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '');
        $url = esc_url_raw($url);
        if ($url === '') {
            return self::fail('invalid_url', __('آدرس معتبر نیست.', 'erfansanat'));
        }

        if ($checkDuplicate) {
            $owner = LanguageMap::findOwner($lang, $url, $selfKey);
            if ($owner !== null) {
                $title = LanguageMap::titleFor($owner);
                /* translators: %s: title of the page that already uses this URL */
                $res = self::fail('duplicate', sprintf(__('این آدرس قبلاً برای «%s» ثبت شده.', 'erfansanat'), $title));
                $res['owner'] = $owner;
                return $res;
            }
        }

        return ['ok' => true, 'url' => $url];
    }

    /**
     * One stored form per path, so the same page pasted decoded (browser bar, inline
     * editor) or percent-encoded (sitemap, CSV) is the same string: each segment is
     * decoded once and re-encoded with rawurlencode (uppercase hex), keeping the
     * RFC 3986 sub-delims that are legal in a path segment readable.
     */
    public static function canonicalPath(string $path): string {
        static $keep = ['%3A' => ':', '%40' => '@', '%21' => '!', '%24' => '$', '%2A' => '*', '%28' => '(', '%29' => ')', '%2B' => '+', '%2C' => ',', '%3B' => ';', '%3D' => '='];
        $segments = explode('/', $path);
        foreach ($segments as $i => $segment) {
            $segments[$i] = strtr(rawurlencode(rawurldecode($segment)), $keep);
        }
        return implode('/', $segments);
    }

    /**
     * The spellings under which an already stored copy of $url may sit: as given, the
     * canonical (uppercase-hex) form, the lowercase-hex form, the decoded form (legacy
     * metabox values), each with the host lowercased, and each with or without the
     * trailing slash. Used by the duplicate check only, which re-checks every hit
     * (A3-4), so a loose spelling here can never make a wrong owner.
     *
     * @return list<string>
     */
    public static function variants(string $url): array {
        $forms = [$url];
        if (preg_match('#^([a-z][a-z0-9+.-]*://[^/?\#]*)([^?\#]*)(.*)$#is', $url, $m)) {
            $head    = strtolower($m[1]);
            $encoded = self::canonicalPath($m[2]);
            $lower   = (string) preg_replace_callback('/%[0-9A-F]{2}/', static fn(array $h): string => strtolower($h[0]), $encoded);
            array_push($forms, $head . $m[2] . $m[3], $head . $encoded . $m[3], $head . $lower . $m[3]);
        }
        $out = [];
        foreach (array_unique(array_merge($forms, array_map('rawurldecode', $forms))) as $u) {
            $out[] = $u;
            $out[] = str_ends_with($u, '/') ? rtrim($u, '/') : $u . '/';
        }
        return array_values(array_unique(array_filter($out, static fn(string $u): bool => $u !== '' && $u !== '/')));
    }

    /**
     * @return array{ok: bool, url: string, code: string, message: string}
     */
    private static function fail(string $code, string $message): array {
        return ['ok' => false, 'url' => '', 'code' => $code, 'message' => $message];
    }
}
