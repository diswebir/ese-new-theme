<?php
/**
 * PSR-4 autoloader for the ErfanSanatPro namespace.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro;

defined('ABSPATH') || exit;

final class Autoloader
{
    private const PREFIX = 'ErfanSanatPro\\';

    public static function register(): void
    {
        spl_autoload_register([self::class, 'load']);
    }

    public static function load(string $class): void
    {
        if (!str_starts_with($class, self::PREFIX)) {
            return;
        }

        $relative = str_replace('\\', '/', substr($class, strlen(self::PREFIX)));
        $file     = ERFAN_SANAT_PRO_DIR . 'inc/' . $relative . '.php';

        if (is_readable($file)) {
            require $file;
        }
    }
}
