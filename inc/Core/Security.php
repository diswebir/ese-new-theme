<?php
/**
 * Optional front/login hardening driven by theme options. Defaults off.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class Security
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_filter('login_errors', [$this, 'loginErrors']);
        add_action('template_redirect', [$this, 'authorEnum'], 1);
        add_action('template_redirect', [$this, 'redirect404'], 2);
        add_filter('rest_endpoints', [$this, 'restUsers']);
    }

    public function loginErrors(string $error): string
    {
        if (!Options::bool('security.generic_login', false)) {
            return $error;
        }

        return __('ورود ناموفق بود. نام کاربری یا رمز عبور را بررسی کنید.', 'erfansanat-pro');
    }

    public function authorEnum(): void
    {
        if (!Options::bool('security.block_author_enum', false) || is_admin()) {
            return;
        }

        if (!isset($_GET['author'])) {
            return;
        }

        wp_safe_redirect(home_url('/'), 301);
        exit;
    }

    public function redirect404(): void
    {
        if (!Options::bool('ux.redirect_404', false) || is_admin() || !is_404()) {
            return;
        }

        wp_safe_redirect(home_url('/'), 302);
        exit;
    }

    /**
     * @param array<string, mixed> $endpoints
     * @return array<string, mixed>
     */
    public function restUsers(array $endpoints): array
    {
        if (!Options::bool('security.disable_rest_users', false) || is_user_logged_in()) {
            return $endpoints;
        }

        foreach (array_keys($endpoints) as $route) {
            if (!is_string($route)) {
                continue;
            }
            if ($route === '/wp/v2/users' || str_starts_with($route, '/wp/v2/users/')) {
                unset($endpoints[$route]);
            }
        }

        return $endpoints;
    }
}
