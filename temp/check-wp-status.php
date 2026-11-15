<?php
/**
 * Check live WordPress environment and theme activation status (Fresh Process).
 */

$_SERVER['SERVER_NAME'] = 'ese-new-theme.test';
$_SERVER['HTTP_HOST']   = 'ese-new-theme.test';
$_SERVER['REQUEST_URI'] = '/';

define('WP_USE_THEMES', false);
require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "=========================================================\n";
echo "=== LIVE WORDPRESS ENVIRONMENT CHECK (FRESH)         ===\n";
echo "=========================================================\n\n";

echo "Site URL: " . get_option('siteurl') . "\n";
echo "Home URL: " . get_option('home') . "\n";
echo "Active Stylesheet / Theme: " . get_option('stylesheet') . "\n";
echo "Active Template: " . get_option('template') . "\n";
echo "Current Theme Name: " . wp_get_theme()->get('Name') . "\n";
echo "Current Theme Directory: " . get_template_directory() . "\n";

if (function_exists('es_asset') && function_exists('es_option')) {
    echo "[OK] Theme helper functions es_asset() and es_option() are active!\n";
} else {
    echo "[ERROR] Theme helper functions NOT found!\n";
}

// Test render homepage
echo "\n--- Live Rendering Test (Homepage) ---\n";
ob_start();
require get_template_directory() . '/front-page.php';
$html = ob_get_clean();
echo "Homepage rendered output length: " . strlen($html) . " bytes\n";
if (strlen($html) > 1000) {
    echo "[OK] Homepage rendered successfully without fatal errors!\n";
} else {
    echo "[FAIL] Homepage output seems too short!\n";
}

// Check for any PHP errors in HTML
if (str_contains($html, 'Fatal error') || str_contains($html, 'Parse error') || str_contains($html, 'Critical error')) {
    echo "[ERROR] Found critical/fatal errors in rendered output!\n";
} else {
    echo "[OK] ZERO Fatal / Parse errors in rendered HTML output!\n";
}
