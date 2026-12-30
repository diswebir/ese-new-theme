<?php
/**
 * Test Suite for Admin Submenu & Legacy Slug Redirect
 * (BUG-MENU-01: Ghost empty submenu item under erfansanat menu)
 *
 * @package ErfanSanat\Theme\Tests
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

// Global stubs for WordPress functions
global $mock_admin_menus, $mock_admin_submenus, $mock_redirect_target, $mock_redirect_status;
$mock_admin_menus = [];
$mock_admin_submenus = [];
$mock_redirect_target = null;
$mock_redirect_status = null;

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return (string) $text;
    }
}

if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr_e')) {
    function esc_attr_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('add_menu_page')) {
    function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '', $position = null) {
        global $mock_admin_menus;
        $mock_admin_menus[$menu_slug] = [
            'page_title' => $page_title,
            'menu_title' => $menu_title,
            'capability' => $capability,
            'menu_slug'  => $menu_slug,
            'callback'   => $callback,
            'icon_url'   => $icon_url,
            'position'   => $position,
        ];
    }
}

if (!function_exists('add_submenu_page')) {
    function add_submenu_page($parent_slug, $page_title, $menu_title, $capability, $menu_slug, $callback = '', $position = null) {
        global $mock_admin_submenus;
        $mock_admin_submenus[] = [
            'parent_slug' => $parent_slug,
            'page_title'  => $page_title,
            'menu_title'  => $menu_title,
            'capability'  => $capability,
            'menu_slug'   => $menu_slug,
            'callback'    => $callback,
            'position'    => $position,
        ];
    }
}

if (!function_exists('admin_url')) {
    function admin_url($path = '', $scheme = 'admin') {
        return 'http://ese-new-theme.test/wp-admin/' . ltrim($path, '/');
    }
}

if (!function_exists('add_query_arg')) {
    function add_query_arg(...$args) {
        if (count($args) === 2 && is_array($args[0]) && is_string($args[1])) {
            $params = $args[0];
            $url = $args[1];
            $query = http_build_query($params);
            $sep = str_contains($url, '?') ? '&' : '?';
            return $url . $sep . $query;
        }
        return $args[count($args) - 1] ?? '';
    }
}

if (!function_exists('wp_safe_redirect')) {
    function wp_safe_redirect($location, $status = 302) {
        global $mock_redirect_target, $mock_redirect_status;
        $mock_redirect_target = $location;
        $mock_redirect_status = $status;
        return true;
    }
}

if (!function_exists('add_action')) {
    function add_action($tag, $callback_to_add, $priority = 10, $accepted_args = 1) {}
}

if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        $key = strtolower((string) $key);
        return preg_replace('/[^a-z0-9_\-]/', '', $key);
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('wp_unslash')) {
    function wp_unslash($value) {
        return is_string($value) ? stripslashes($value) : $value;
    }
}

require_once __DIR__ . '/../inc/Admin/ThemeOptions.php';

use ErfanSanat\Theme\Admin\ThemeOptions;

class AdminMenuSubmenuTest {
    protected int $passed = 0;
    protected int $failed = 0;

    protected function assert(bool $condition, string $code, string $message): void {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$code}: {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$code}: {$message}\n";
        }
    }

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  AUDIT: ADMIN SUBMENU & GHOST ITEM (BUG-MENU-01 to BUG-MENU-03) \n";
        echo "=================================================================\n\n";

        $this->testBugMenu01NoEmptyTitleSubmenuUnderThemeMenu();
        $this->testBugMenu02LegacyDashboardSlugNotParentedToEsOptions();
        $this->testBugMenu03LegacyDashboardRedirectsToCanonicalEsOptions();
        $this->testBugMenu04NoExperimentalVisualStudioSubmenu();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    /**
     * BUG-MENU-01: Ensure no submenu item under 'es-options' has an empty menu_title.
     */
    protected function testBugMenu01NoEmptyTitleSubmenuUnderThemeMenu(): void {
        global $mock_admin_menus, $mock_admin_submenus;
        $mock_admin_menus = [];
        $mock_admin_submenus = [];

        $themeOptions = new ThemeOptions();
        $themeOptions->registerAdminMenu();

        $emptyTitleSubmenus = array_filter($mock_admin_submenus, function($item) {
            return $item['parent_slug'] === ThemeOptions::MENU_SLUG && trim((string)$item['menu_title']) === '';
        });

        $this->assert(
            empty($emptyTitleSubmenus),
            'BUG-MENU-01',
            'No submenu under es-options has an empty string as menu_title (ghost link eliminated)'
        );
    }

    /**
     * BUG-MENU-02: Ensure 'erfansanat-dashboard' is registered with an empty parent (hidden from sidebar menu).
     */
    protected function testBugMenu02LegacyDashboardSlugNotParentedToEsOptions(): void {
        global $mock_admin_submenus;

        $legacyItems = array_filter($mock_admin_submenus, function($item) {
            return $item['menu_slug'] === 'erfansanat-dashboard';
        });

        $isProperlyHidden = false;
        foreach ($legacyItems as $item) {
            if ($item['parent_slug'] === '') {
                $isProperlyHidden = true;
                break;
            }
        }

        $this->assert(
            $isProperlyHidden,
            'BUG-MENU-02',
            'erfansanat-dashboard is registered with an empty parent so it does not appear in admin submenu'
        );
    }

    /**
     * BUG-MENU-03: Ensure accessing legacy erfansanat-dashboard redirects 301 to es-options.
     */
    protected function testBugMenu03LegacyDashboardRedirectsToCanonicalEsOptions(): void {
        global $mock_redirect_target, $mock_redirect_status, $pagenow;
        $mock_redirect_target = null;
        $mock_redirect_status = null;
        $pagenow = 'admin.php';

        $_GET = ['page' => 'erfansanat-dashboard', 'tab' => 'header'];

        $themeOptions = new ThemeOptions();
        if (method_exists($themeOptions, 'handleLegacyDashboardRedirect')) {
            // Call redirect handler via output buffer / exception protection if exit
            try {
                $themeOptions->handleLegacyDashboardRedirect(false); // pass false for doExit
            } catch (\Throwable $e) {}
        }

        $hasExpectedRedirect = ($mock_redirect_status === 301)
            && is_string($mock_redirect_target)
            && str_contains($mock_redirect_target, 'page=es-options')
            && str_contains($mock_redirect_target, 'tab=header');

        $this->assert(
            $hasExpectedRedirect,
            'BUG-MENU-03',
            'Legacy erfansanat-dashboard slug cleanly 301-redirects to page=es-options preserving tab parameter'
        );
    }

    /**
     * BUG-MENU-04: Ensure experimental Visual Site Studio (es-options-v2) is completely removed.
     */
    protected function testBugMenu04NoExperimentalVisualStudioSubmenu(): void {
        global $mock_admin_submenus;

        $studioItems = array_filter($mock_admin_submenus, static function (array $item): bool {
            return ($item['menu_slug'] ?? '') === 'es-options-v2';
        });

        $themePhp = (string) file_get_contents(__DIR__ . '/../inc/Core/Theme.php');
        $classesAbsent = !class_exists('\ErfanSanat\Theme\Admin\VisualSiteStudio')
            && !class_exists('\ErfanSanat\Theme\Admin\VisualCanvasMap')
            && !file_exists(__DIR__ . '/../inc/Admin/VisualSiteStudio.php')
            && !file_exists(__DIR__ . '/../inc/Admin/VisualCanvasMap.php')
            && !str_contains($themePhp, 'VisualSiteStudio');

        $this->assert(
            empty($studioItems) && $classesAbsent,
            'BUG-MENU-04',
            'Experimental Visual Site Studio (es-options-v2) is removed from menus and core boot'
        );
    }
}

$test = new AdminMenuSubmenuTest();
$test->run();
