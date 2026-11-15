<?php
/**
 * Global Helper Functions for Erfan Sanat Theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

if (!function_exists('es_option')) {
    /**
     * Get theme option with static in-memory caching and dot notation support.
     *
     * @param string $key Option key (supports dot notation, e.g., 'header.logo').
     * @param mixed $default Default fallback value if option is not set.
     * @return mixed
     */
    function es_option(string $key = '', mixed $default = null): mixed {
        static $options = null;

        if ($options === null) {
            $options = get_option('erfansanat_theme_options', []);
            if (!is_array($options)) {
                $options = [];
            }
        }

        if (empty($key)) {
            return $options;
        }

        // Support dot notation for nested options
        if (str_contains($key, '.')) {
            $segments = explode('.', $key);
            $current = $options;

            foreach ($segments as $segment) {
                if (is_array($current) && array_key_exists($segment, $current)) {
                    $current = $current[$segment];
                } else {
                    return $default;
                }
            }

            return ($current !== null && $current !== '') ? $current : $default;
        }

        if (array_key_exists($key, $options)) {
            $val = $options[$key];
            return ($val !== null && $val !== '') ? $val : $default;
        }

        return $default;
    }
}

if (!function_exists('es_set_option')) {
    /**
     * Programmatically update a theme option.
     *
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    function es_set_option(string $key, mixed $value): bool {
        $options = get_option('erfansanat_theme_options', []);
        if (!is_array($options)) {
            $options = [];
        }

        $options[$key] = $value;
        return update_option('erfansanat_theme_options', $options);
    }
}

if (!function_exists('es_asset')) {
    /**
     * Return asset URL with version query string based on file modification time.
     *
     * @param string $path Relative path within assets directory (e.g., 'images/hero.jpg').
     * @return string
     */
    function es_asset(string $path): string {
        $cleanPath = ltrim($path, '/');
        $fullPath = ERFAN_SANAT_DIR . '/assets/' . $cleanPath;
        $url = ERFAN_SANAT_ASSETS . '/' . $cleanPath;

        if (file_exists($fullPath)) {
            $version = (string) filemtime($fullPath);
            return add_query_arg('v', $version, $url);
        }

        return $url;
    }
}
