<?php
/**
 * Global Helper Functions for Erfan Sanat Theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

if (!function_exists('es_clear_options_cache')) {
    /**
     * Clear in-memory static cache for theme options.
     */
    function es_clear_options_cache(): void {
        es_option('__CLEAR_CACHE__');
    }
}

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

        if ($key === '__CLEAR_CACHE__') {
            $options = null;
            return true;
        }

        if ($options === null) {
            $savedNew = function_exists('get_option') ? get_option('ese_theme_options', null) : null;
            if ($savedNew !== null && is_array($savedNew)) {
                $options = $savedNew;
            } else {
                // Fallback and migrate from legacy key if available
                $savedOld = function_exists('get_option') ? get_option('erfansanat_theme_options', []) : [];
                $options = is_array($savedOld) ? $savedOld : [];
                if (!empty($options) && function_exists('update_option')) {
                    update_option('ese_theme_options', $options);
                }
            }

            // Auto-repair legacy corrupted values (BUG-OPT-47)
            $needsRepair = false;
            if (isset($options['logo_width']) && is_string($options['logo_width']) && str_starts_with($options['logo_width'], 'http://')) {
                $options['logo_width'] = absint(str_replace('http://', '', $options['logo_width'])) ?: 140;
                $needsRepair = true;
            }
            if (isset($options['topbar_link_text']) && is_string($options['topbar_link_text']) && str_starts_with($options['topbar_link_text'], 'http://')) {
                $options['topbar_link_text'] = str_replace('http://', '', $options['topbar_link_text']);
                $needsRepair = true;
            }
            if ($needsRepair && function_exists('update_option')) {
                update_option('ese_theme_options', $options);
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
            // If option exists in saved theme options, respect the stored value even if cleared/empty string.
            if ($val !== null) {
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

if (!function_exists('es_clean_phone')) {
    /**
     * Clean and standardize telephone number for tel: links.
     * Converts Persian and Arabic digits to ASCII digits and preserves + for international dialing.
     *
     * @param string $phone
     * @return string
     */
    function es_clean_phone(string $phone): string {
        if (empty($phone)) {
            return '';
        }
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $phone   = str_replace($persian, $latin, $phone);
        $phone   = str_replace($arabic, $latin, $phone);
        return preg_replace('/[^0-9+]/', '', $phone);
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
        $options = function_exists('get_option') ? get_option('ese_theme_options', []) : [];
        if (!is_array($options)) {
            $options = [];
        }

        $options[$key] = $value;
        $result = update_option('ese_theme_options', $options);
        es_clear_options_cache();
        return $result;
    }
}

if (!function_exists('es_fa_num')) {
    /**
     * Convert Latin or Arabic digits in string/number to Persian digits.
     *
     * @param string|int|float $input
     * @return string
     */
    function es_fa_num(string|int|float $input): string {
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $str = (string) $input;
        $str = str_replace($latin, $persian, $str);
        return str_replace($arabic, $persian, $str);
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
