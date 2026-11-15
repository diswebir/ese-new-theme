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
            $savedNew = function_exists('get_option') ? get_option('ese_theme_options', []) : [];
            $savedOld = function_exists('get_option') ? get_option('erfansanat_theme_options', []) : [];
            if (!is_array($savedNew)) {
                $savedNew = [];
            }
            if (!is_array($savedOld)) {
                $savedOld = [];
            }
            $options = array_merge($savedOld, $savedNew);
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
            if ($val !== null && $val !== '') {
                return $val;
            }
        }

        // Schema default fallback if default not explicitly given
        if ($default === null && class_exists('\ErfanSanat\Theme\Admin\OptionsSchema')) {
            $schemaDefaults = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
            if (isset($schemaDefaults[$key])) {
                return $schemaDefaults[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('es_opt')) {
    /**
     * Alias for es_option.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function es_opt(string $key = '', mixed $default = null): mixed {
        return es_option($key, $default);
    }
}

if (!function_exists('es_is_on')) {
    /**
     * Check if a toggle option is enabled (true/1).
     *
     * @param string $key
     * @param bool $default
     * @return bool
     */
    function es_is_on(string $key, bool $default = true): bool {
        $val = es_opt($key, null);
        if ($val === null) {
            return $default;
        }
        return !empty($val) && (string) $val !== '0';
    }
}

if (!function_exists('es_rows')) {
    /**
     * Get repeater option rows as array.
     *
     * @param string $key
     * @param array $default
     * @return array
     */
    function es_rows(string $key, array $default = []): array {
        $val = es_opt($key, $default);
        if (is_string($val)) {
            $decoded = json_decode($val, true);
            $val = is_array($decoded) ? $decoded : [];
        }
        return is_array($val) ? $val : $default;
    }
}

if (!function_exists('es_row')) {
    /**
     * Get a field value from a repeater row.
     *
     * @param array $row
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function es_row(array $row, string $key, mixed $default = ''): mixed {
        return isset($row[$key]) && $row[$key] !== '' ? $row[$key] : $default;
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
