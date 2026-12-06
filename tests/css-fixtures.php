<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * Shared fixtures for stylesheet assertions.
 *
 * The storefront styles are split across two files (SEO-26), so tests that
 * assert a rule exists must read both, in the same order the theme enqueues them.
 */

if (!function_exists('es_test_storefront_css')) {
    function es_test_storefront_css(): string {
        $root = dirname(__DIR__) . '/assets/css/';
        $css  = '';
        foreach (['theme-components.css', 'woocommerce-custom.css'] as $file) {
            if (is_file($root . $file)) {
                $css .= (string) file_get_contents($root . $file);
            }
        }
        return $css;
    }
}

if (!function_exists('es_test_css_selectors')) {
    /**
     * Crude selector inventory: enough to prove a split lost nothing.
     *
     * @return array<int, string>
     */
    function es_test_css_selectors(string $css): array {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
        $out = [];
        if (preg_match_all('/([^{}@;]+)\{/', $css, $m)) {
            foreach ($m[1] as $block) {
                $block = trim($block);
                if ($block === '' || str_starts_with($block, '@')) {
                    continue;
                }
                foreach (explode(',', $block) as $sel) {
                    $sel = trim((string) preg_replace('/\s+/', ' ', $sel));
                    if ($sel !== '') {
                        $out[] = $sel;
                    }
                }
            }
        }
        return $out;
    }
}
