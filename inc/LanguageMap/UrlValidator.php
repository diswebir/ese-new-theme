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
        if (stripos(trailingslashit(rawurldecode($path)), rawurldecode($basePath)) !== 0) {
            $label = $lang === 'en' ? __('انگلیسی', 'erfansanat') : __('عربی', 'erfansanat');
            /* translators: 1: required path prefix such as /en/, 2: language name in Persian */
            return self::fail('prefix', sprintf(__('مسیر باید با %1$s شروع شود؛ این خانه %2$s است.', 'erfansanat'), $basePath, $label));
        }

        $url = $scheme . '://' . $host . ($port ? ':' . $port : '') . $path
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
     * @return array{ok: bool, url: string, code: string, message: string}
     */
    private static function fail(string $code, string $message): array {
        return ['ok' => false, 'url' => '', 'code' => $code, 'message' => $message];
    }
}
