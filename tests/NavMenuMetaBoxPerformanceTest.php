<?php
/**
 * Regression Tests for Mega Menu Save Performance & JS Serialization Optimization.
 *
 * @package ErfanSanat\Theme\Tests
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

global $mock_post_meta, $mock_meta_calls;
$mock_post_meta  = [];
$mock_meta_calls = [
    'get'    => 0,
    'update' => [],
    'delete' => [],
];

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return (string) $text;
    }
}

if (!function_exists('current_user_can')) {
    function current_user_can($capability) {
        return true;
    }
}

if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($nonce, $action = -1) {
        return $nonce === 'valid-nonce';
    }
}

if (!function_exists('wp_unslash')) {
    function wp_unslash($value) {
        if (is_array($value)) {
            return array_map('wp_unslash', $value);
        }
        return is_string($value) ? stripslashes($value) : $value;
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        $key = strtolower((string) $key);
        return preg_replace('/[^a-z0-9_\-]/', '', $key);
    }
}

if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url) {
        return trim((string) $url);
    }
}

if (!function_exists('add_action')) {
    function add_action($tag, $callback, $priority = 10, $accepted_args = 1) {}
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        global $mock_post_meta, $mock_meta_calls;
        $mock_meta_calls['get']++;
        $itemMeta = $mock_post_meta[$post_id] ?? [];

        if ($key === '') {
            $all = [];
            foreach ($itemMeta as $k => $v) {
                $all[$k] = [$v];
            }
            return $all;
        }

        if (!array_key_exists($key, $itemMeta)) {
            return $single ? '' : [];
        }

        return $single ? $itemMeta[$key] : [$itemMeta[$key]];
    }
}

if (!function_exists('update_post_meta')) {
    function update_post_meta($post_id, $meta_key, $meta_value) {
        global $mock_post_meta, $mock_meta_calls;
        $mock_meta_calls['update'][] = [$post_id, $meta_key, $meta_value];
        if (!isset($mock_post_meta[$post_id])) {
            $mock_post_meta[$post_id] = [];
        }
        $mock_post_meta[$post_id][$meta_key] = $meta_value;
        return true;
    }
}

if (!function_exists('delete_post_meta')) {
    function delete_post_meta($post_id, $meta_key) {
        global $mock_post_meta, $mock_meta_calls;
        $mock_meta_calls['delete'][] = [$post_id, $meta_key];
        unset($mock_post_meta[$post_id][$meta_key]);
        return true;
    }
}

require_once __DIR__ . '/../inc/Navigation/MenuRegistry.php';
require_once __DIR__ . '/../inc/Navigation/NavMenuMetaBox.php';

use ErfanSanat\Theme\Navigation\MenuRegistry;
use ErfanSanat\Theme\Navigation\NavMenuMetaBox;

class NavMenuMetaBoxPerformanceTest {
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

    protected function buildDefaultPayload(): array {
        return [
            MenuRegistry::META_LAYOUT          => 'auto',
            MenuRegistry::META_BADGE           => '',
            MenuRegistry::META_BADGE_COLOR     => 'emerald',
            MenuRegistry::META_ICON            => 'none',
            MenuRegistry::META_WIDTH           => 'default',
            MenuRegistry::META_SIDEBAR_COLS    => '5_7',
            MenuRegistry::META_PANEL_TITLE     => '',
            MenuRegistry::META_PANEL_META      => '',
            MenuRegistry::META_CTA1_TEXT       => '',
            MenuRegistry::META_CTA1_URL        => '',
            MenuRegistry::META_CTA2_TEXT       => '',
            MenuRegistry::META_CTA2_URL        => '',
            MenuRegistry::META_PROMO_BADGE     => '',
            MenuRegistry::META_PROMO_TITLE     => '',
            MenuRegistry::META_PROMO_DESC      => '',
            MenuRegistry::META_PROMO_STAT1_VAL => '',
            MenuRegistry::META_PROMO_STAT1_LBL => '',
            MenuRegistry::META_PROMO_STAT2_VAL => '',
            MenuRegistry::META_PROMO_STAT2_LBL => '',
            MenuRegistry::META_PROMO_CTA_TEXT  => '',
            MenuRegistry::META_PROMO_CTA_URL   => '',
            MenuRegistry::META_MOBILE_LABEL    => '',
            MenuRegistry::META_SUBTITLE        => '',
            MenuRegistry::META_GRID_COLS       => 'default',
            MenuRegistry::META_AUTO_SOURCE     => 'manual',
        ];
    }

    protected function resetCounters(): void {
        global $mock_meta_calls;
        $mock_meta_calls = [
            'get'    => 0,
            'update' => [],
            'delete' => [],
        ];
    }

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  MEGA MENU SAVE PERFORMANCE & JS OPTIMIZATION TESTS             \n";
        echo "=================================================================\n\n";

        $this->testDefaultEmptySaveSkipsDbWrites();
        $this->testUnchangedExistingMetaSkipsDbWrites();
        $this->testSingleChangedKeyUpdatesOnlyThatKey();
        $this->testResettingExistingKeyDeletesOnlyThatKey();
        $this->testGetItemMetaUsesSingleGetPostMetaCall();
        $this->testAdminNavMenusJsOptimizations();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    protected function testDefaultEmptySaveSkipsDbWrites(): void {
        global $mock_post_meta, $mock_meta_calls;
        $itemId = 101;
        $mock_post_meta = [$itemId => []];
        $this->resetCounters();

        $_POST = [
            NavMenuMetaBox::NONCE_FIELD => 'valid-nonce',
            'es_menu_meta' => [$itemId => $this->buildDefaultPayload()],
        ];

        $box = new NavMenuMetaBox();
        $box->saveFields(1, $itemId, []);

        $this->assert(
            count($mock_meta_calls['delete']) === 0 && count($mock_meta_calls['update']) === 0,
            'PERF-01',
            'Default/empty save with no existing meta triggers 0 delete_post_meta and 0 update_post_meta calls (got delete=' . count($mock_meta_calls['delete']) . ', update=' . count($mock_meta_calls['update']) . ')'
        );
    }

    protected function testUnchangedExistingMetaSkipsDbWrites(): void {
        global $mock_post_meta, $mock_meta_calls;
        $itemId = 102;
        $mock_post_meta = [
            $itemId => [
                MenuRegistry::META_LAYOUT => 'tabbed_mega',
                MenuRegistry::META_BADGE  => 'ویژه',
            ],
        ];
        $this->resetCounters();

        $payload = $this->buildDefaultPayload();
        $payload[MenuRegistry::META_LAYOUT] = 'tabbed_mega';
        $payload[MenuRegistry::META_BADGE]  = 'ویژه';

        $_POST = [
            NavMenuMetaBox::NONCE_FIELD => 'valid-nonce',
            'es_menu_meta' => [$itemId => $payload],
        ];

        $box = new NavMenuMetaBox();
        $box->saveFields(1, $itemId, []);

        $this->assert(
            count($mock_meta_calls['update']) === 0 && count($mock_meta_calls['delete']) === 0,
            'PERF-02',
            'Unchanged existing meta triggers 0 update_post_meta and 0 delete_post_meta calls (got delete=' . count($mock_meta_calls['delete']) . ', update=' . count($mock_meta_calls['update']) . ')'
        );
    }

    protected function testSingleChangedKeyUpdatesOnlyThatKey(): void {
        global $mock_post_meta, $mock_meta_calls;
        $itemId = 103;
        $mock_post_meta = [
            $itemId => [
                MenuRegistry::META_LAYOUT => 'tabbed_mega',
                MenuRegistry::META_BADGE  => 'ویژه',
            ],
        ];
        $this->resetCounters();

        $payload = $this->buildDefaultPayload();
        $payload[MenuRegistry::META_LAYOUT] = 'tabbed_mega';
        $payload[MenuRegistry::META_BADGE]  = 'جدید';

        $_POST = [
            NavMenuMetaBox::NONCE_FIELD => 'valid-nonce',
            'es_menu_meta' => [$itemId => $payload],
        ];

        $box = new NavMenuMetaBox();
        $box->saveFields(1, $itemId, []);

        $updatedKeys = array_map(static fn($call) => $call[1], $mock_meta_calls['update']);
        $this->assert(
            $updatedKeys === [MenuRegistry::META_BADGE] && count($mock_meta_calls['delete']) === 0,
            'PERF-03',
            'Changing only _es_menu_badge triggers exactly 1 update_post_meta for _es_menu_badge and 0 deletes'
        );
    }

    protected function testResettingExistingKeyDeletesOnlyThatKey(): void {
        global $mock_post_meta, $mock_meta_calls;
        $itemId = 104;
        $mock_post_meta = [
            $itemId => [
                MenuRegistry::META_LAYOUT => 'tabbed_mega',
                MenuRegistry::META_BADGE  => 'ویژه',
            ],
        ];
        $this->resetCounters();

        $payload = $this->buildDefaultPayload();

        $_POST = [
            NavMenuMetaBox::NONCE_FIELD => 'valid-nonce',
            'es_menu_meta' => [$itemId => $payload],
        ];

        $box = new NavMenuMetaBox();
        $box->saveFields(1, $itemId, []);

        $deletedKeys = array_map(static fn($call) => $call[1], $mock_meta_calls['delete']);
        sort($deletedKeys);
        $expected = [MenuRegistry::META_BADGE, MenuRegistry::META_LAYOUT];
        sort($expected);

        $this->assert(
            $deletedKeys === $expected && count($mock_meta_calls['update']) === 0,
            'PERF-04',
            'Resetting _es_menu_layout and _es_menu_badge triggers exactly 2 delete_post_meta calls and 0 updates'
        );
    }

    protected function testGetItemMetaUsesSingleGetPostMetaCall(): void {
        global $mock_post_meta, $mock_meta_calls;
        $itemId = 105;
        $mock_post_meta = [
            $itemId => [
                MenuRegistry::META_LAYOUT => 'featured_cards',
                MenuRegistry::META_ICON   => 'cpu',
            ],
        ];
        $this->resetCounters();

        $meta = MenuRegistry::getItemMeta($itemId);
        $this->assert(
            $mock_meta_calls['get'] === 1 && $meta['layout'] === 'featured_cards' && $meta['icon'] === 'cpu',
            'PERF-05',
            'MenuRegistry::getItemMeta() reads all meta in 1 get_post_meta($id) call (got ' . $mock_meta_calls['get'] . ' calls)'
        );
    }

    protected function testAdminNavMenusJsOptimizations(): void {
        $jsPath = __DIR__ . '/../assets/js/admin-nav-menus.js';
        $js = file_exists($jsPath) ? (string) file_get_contents($jsPath) : '';

        $hasTouchedGuard = str_contains($js, 'data-es-touched') && str_contains($js, 'disabled');
        $hasRafCoalesce  = str_contains($js, 'requestAnimationFrame');
        $hasDepthSkip    = str_contains($js, 'data-es-depth');

        $this->assert(
            $hasTouchedGuard && $hasRafCoalesce && $hasDepthSkip,
            'PERF-06',
            'assets/js/admin-nav-menus.js disables untouched meta-box inputs, coalesces MutationObserver with requestAnimationFrame, and tracks data-es-depth'
        );
    }
}

$test = new NavMenuMetaBoxPerformanceTest();
$test->run();
