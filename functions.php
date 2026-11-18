<?php
/**
 * Erfan Sanat Pro — classic theme bootstrap.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

define('ERFAN_SANAT_PRO_VERSION', '1.3.0');
define('ERFAN_SANAT_PRO_FILE', __FILE__);
define('ERFAN_SANAT_PRO_DIR', trailingslashit(get_template_directory()));
define('ERFAN_SANAT_PRO_URI', trailingslashit(get_template_directory_uri()));
define('ERFAN_SANAT_PRO_TEXTDOMAIN', 'erfansanat-pro');

require ERFAN_SANAT_PRO_DIR . 'inc/Autoloader.php';

ErfanSanatPro\Autoloader::register();
ErfanSanatPro\Bootstrap::init();

/**
 * Read a nested theme option (dot path).
 */
function esp_option(string $path, mixed $default = null): mixed
{
    return ErfanSanatPro\Support\Options::get($path, $default);
}

function esp_bool(string $path, bool $default = false): bool
{
    return ErfanSanatPro\Support\Options::bool($path, $default);
}

function esp_int(string $path, int $default = 0): int
{
    return ErfanSanatPro\Support\Options::int($path, $default);
}

function esp_string(string $path, string $default = ''): string
{
    return ErfanSanatPro\Support\Options::string($path, $default);
}

/**
 * Paginated post content (<!--nextpage-->).
 */
function esp_link_pages(): void
{
    wp_link_pages([
        'before' => '<nav class="esp-page-links"><span class="esp-page-links__label">' . esc_html__('صفحات:', 'erfansanat-pro') . '</span> ',
        'after'  => '</nav>',
    ]);
}
