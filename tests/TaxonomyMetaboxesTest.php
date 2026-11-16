<?php
/**
 * TaxonomyMetaboxes Fatal Error & Rendering Test (BUG-WOO-33).
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

// Mock WordPress functions if not defined
if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string {
        return $text;
    }
}
if (!function_exists('esc_html')) {
    function esc_html(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_textarea')) {
    function esc_textarea(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url(string $url): string {
        return $url;
    }
}
if (!function_exists('esc_js')) {
    function esc_js(string $text): string {
        return addslashes($text);
    }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e(string $text, string $domain = 'default'): void {
        echo esc_html($text);
    }
}
if (!function_exists('wp_nonce_field')) {
    function wp_nonce_field(string $action, string $name): void {
        echo "<input type=\"hidden\" name=\"{$name}\" value=\"nonce_{$action}\" />";
    }
}
if (!function_exists('get_term_meta')) {
    function get_term_meta(int $term_id, string $key = '', bool $single = false): mixed {
        global $mock_term_meta;
        return $mock_term_meta[$term_id][$key] ?? '';
    }
}
if (!function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url(int $id, string $size = 'thumbnail'): string {
        return "https://example.com/img_{$id}.jpg";
    }
}

// Mock WP_Term class if not defined
if (!class_exists('WP_Term')) {
    class WP_Term {
        public int $term_id;
        public string $name;
        public function __construct(int $term_id = 0, string $name = '') {
            $this->term_id = $term_id;
            $this->name = $name;
        }
    }
}

require_once __DIR__ . '/../inc/Admin/TaxonomyMetaboxes.php';
use ErfanSanat\Theme\Admin\TaxonomyMetaboxes;

$passed = 0;
$failed = 0;

function assertCondition(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail ? " - {$detail}" : "") . "\n";
    }
}

echo "Running TaxonomyMetaboxes Rendering & TypeError Tests...\n";

// Create a mock term
$mockTerm = new WP_Term(253, 'والواشر و لینیر لایت');

// Test 1: Real DB payload with associative string keys ('item-0', 'item-1', ...)
$realDbFaq = serialize([
    'item-0' => ['name_question' => 'سوال تستی ۱', 'answer_question' => 'پاسخ تستی ۱'],
    'item-1' => ['name_question' => 'سوال تستی ۲', 'answer_question' => 'پاسخ تستی ۲'],
    'item-2' => ['name_question' => 'سوال تستی ۳', 'answer_question' => 'پاسخ تستی ۳'],
]);

global $mock_term_meta;
$mock_term_meta[253] = [
    'thumbnail' => 123,
    'faq'       => $realDbFaq,
];

$taxMetaboxes = new TaxonomyMetaboxes();

// Attempt rendering edit fields without throwing TypeError
$errorThrown = null;
$output = '';

try {
    ob_start();
    // In WP, renderEditFields accepts \WP_Term, but here we test using mock object
    $taxMetaboxes->renderEditFields($mockTerm);
    $output = ob_get_clean();
} catch (\Throwable $e) {
    if (ob_get_level() > 0) ob_end_clean();
    $errorThrown = $e;
}

assertCondition(
    'renderEditFields does not throw TypeError on string keys (item-0 + 1)',
    $errorThrown === null,
    $errorThrown ? get_class($errorThrown) . ': ' . $errorThrown->getMessage() : ''
);

assertCondition(
    'renderEditFields renders sequential Persian question labels (پرسش 1, پرسش 2, پرسش 3)',
    str_contains($output, 'پرسش 1') && str_contains($output, 'پرسش 2') && str_contains($output, 'پرسش 3'),
    'Output did not contain expected questions counter'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
