<?php
/**
 * Test Reviews Template Part Rendering.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}
require_once __DIR__ . '/../inc/Helpers.php';

function get_the_ID() { return 1001; }
function the_title() { echo 'درخت نوری آرتام'; }
function get_the_title($id = 0) { return 'درخت نوری آرتام'; }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_url($s) { return $s; }
// i18n shims: the template's strings go through the erfansanat text domain (FE-5/FE-17).
function __($s, $d = 'default') { return $s; }
function esc_html__($s, $d = 'default') { return esc_html($s); }
function esc_attr__($s, $d = 'default') { return esc_attr($s); }
function esc_html_e($s, $d = 'default') { echo esc_html($s); }
function esc_attr_e($s, $d = 'default') { echo esc_attr($s); }
function site_url($p) { return 'http://localhost' . $p; }
function wp_nonce_field($a, $n, $r) { echo '<input type="hidden" name="' . $n . '" value="mock_nonce" />'; }
function is_user_logged_in() { return false; }
function comments_open($id) { return true; }
function get_comments($args) { return []; }
function wc_get_product($id) {
    return new class {
        public function get_rating_count() { return 3; }
        public function get_average_rating() { return 4.97; }
    };
}
require_once __DIR__ . '/../inc/Helpers.php';

ob_start();
include __DIR__ . '/../template-parts/product/reviews.php';
$html = ob_get_clean();

$checks = [
    'Score badge' => str_contains($html, 'tabular-nums') && (str_contains($html, '۵.۰') || str_contains($html, '۴.۹')),
    'Reviews count badge' => str_contains($html, 'دیدگاه ثبت‌شده'),
    'Review form container' => str_contains($html, 'id="es-product-review-form"'),
    'Star rating buttons' => str_contains($html, 'es-review-star-btn'),
    'Rating input' => str_contains($html, 'id="es-review-rating-input"'),
    'Author input' => str_contains($html, 'id="author"'),
    'Org input' => str_contains($html, 'id="comment_org"'),
    'Comment textarea' => str_contains($html, 'id="comment"'),
    'Submit button' => str_contains($html, 'ثبت نظر و امتیاز'),
];

$failed = false;
foreach ($checks as $name => $ok) {
    if (!$ok) {
        echo "FAIL: {$name}\n";
        $failed = true;
    } else {
        echo "PASS: {$name}\n";
    }
}

if (!$failed) {
    echo "SUCCESS: Reviews template rendered all components correctly!\n";
    exit(0);
} else {
    exit(1);
}
