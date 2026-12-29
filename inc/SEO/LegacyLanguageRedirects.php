<?php
/**
 * The old erfansanat.com served English and Arabic copies under /en/ and /ar/.
 * The new site is Persian only, and WordPress' 404 guesser was sending those
 * URLs to unrelated pages (/en/ -> /energy-efficient-urban-lighting/).
 *
 * Until a real multilingual setup exists, every /en/... or /ar/... URL that does
 * not resolve gets a 301 to the same path without the prefix (its Persian twin),
 * which keeps the link equity of the old translated pages.
 *
 * @package ErfanSanat\Theme\SEO
 */

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class LegacyLanguageRedirects {

    public static function init(): void {
        $instance = new self();
        add_filter('do_redirect_guess_404_permalink', [$instance, 'filterGuess'], 10, 1);
        add_action('template_redirect', [$instance, 'maybeRedirect'], 1, 0);
    }

    /**
     * Path without the /en or /ar prefix, or null when the path has no such prefix.
     */
    public static function strippedPath(string $requestUri): ?string {
        $path = (string) parse_url($requestUri, PHP_URL_PATH);
        if (!preg_match('#^/(?:en|ar)(/.*)?$#i', $path, $m)) {
            return null;
        }
        $rest = $m[1] ?? '/';
        return $rest === '' ? '/' : $rest;
    }

    private static function enabled(): bool {
        return !MetaManager::isMultilingualActive()
            && (bool) apply_filters('erfansanat_legacy_language_redirects', true);
    }

    public function filterGuess(bool $doGuess): bool {
        if (!self::enabled()) {
            return $doGuess;
        }
        return self::strippedPath((string) ($_SERVER['REQUEST_URI'] ?? '')) === null ? $doGuess : false; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path only matched against legacy language prefixes, redirect target rebuilt with home_url()
    }

    public function maybeRedirect(): void {
        if (!self::enabled() || !function_exists('is_404') || !is_404()) {
            return;
        }
        $target = self::strippedPath((string) ($_SERVER['REQUEST_URI'] ?? '')); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path only matched against legacy language prefixes, redirect target rebuilt with home_url()
        if ($target === null) {
            return;
        }
        wp_safe_redirect(home_url($target), 301, 'Erfan Sanat legacy language');
        exit;
    }
}
