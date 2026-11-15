<?php
/**
 * PSR-4 Autoloader for ErfanSanat Theme.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class Autoloader {

    /**
     * Namespace prefix for theme classes.
     */
    protected const NAMESPACE_PREFIX = 'ErfanSanat\\Theme\\';

    /**
     * Register autoloader with SPL.
     */
    public static function register(): void {
        spl_autoload_register([__CLASS__, 'autoload']);
    }

    /**
     * Autoload callback.
     *
     * @param string $class Fully-qualified class name.
     */
    public static function autoload(string $class): void {
        if (!str_starts_with($class, self::NAMESPACE_PREFIX)) {
            return;
        }

        $relativeClass = substr($class, strlen(self::NAMESPACE_PREFIX));
        $file = dirname(__DIR__) . '/' . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }
}
