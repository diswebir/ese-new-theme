<?php
/** Real WordPress template smoke tests. Fixtures exist only in an explicit local install. */
declare(strict_types=1);
$root = getenv('ERFANSANAT_WP_TEST_ROOT');
if (!$root || !is_file($root . '/wp-load.php')) { throw new RuntimeException('Set ERFANSANAT_WP_TEST_ROOT to a disposable local WordPress.'); }
define('WP_USE_THEMES', true);
$_SERVER['HTTP_HOST'] = 'audit.test'; $_SERVER['SERVER_NAME'] = 'audit.test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/'; $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require $root . '/wp-load.php';
if ('local' !== wp_get_environment_type() || 'erfansanat-pro' !== get_stylesheet()) { throw new RuntimeException('Requires local environment and activated theme.'); }
global $wp_locale;
$wp_locale->text_direction = 'rtl';
remove_action('template_redirect', 'redirect_canonical');
remove_action('template_redirect', 'wp_redirect_admin_locations', 1000);
$mode = $argv[1] ?? 'home';
$fixture = 0;
try {
	$query = array();
	if (in_array($mode, array('project', 'page'), true)) {
		$type = 'project' === $mode ? 'projects' : 'page';
		$fixture = wp_insert_post(array('post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Audit render fixture', 'post_content' => '<p>Local integration content</p>'));
		$query = 'page' === $mode ? array('page_id' => $fixture) : array('post_type' => $type, 'p' => $fixture);
	} elseif ('archive' === $mode) { $query = array('post_type' => 'projects'); }
	elseif ('search' === $mode) { $query = array('s' => 'nonexistent-audit-result'); }
	elseif ('404' === $mode) { $query = array('p' => 999999999); }
	wp($query);
	ob_start();
	require ABSPATH . 'wp-includes/template-loader.php';
	$html = (string) ob_get_clean();
	if (!str_contains($html, '<main') || !str_contains($html, '<h1') || preg_match('/(?:Fatal error|Warning|Deprecated):/', $html)) { throw new RuntimeException('Template failed: ' . $mode . "\n" . $html); }
	if ('home' === $mode && !str_contains($html, 'data-home1-hero-frame')) { throw new RuntimeException('Home did not render the reference hero'); }
	if ('project' === $mode && !str_contains($html, 'شناسنامه پروژه')) { throw new RuntimeException('Project did not select the project template'); }
	if ($fixture && !str_contains($html, 'Audit render fixture')) { throw new RuntimeException('Fixture title absent'); }
	if ($output = getenv('ERFANSANAT_RENDER_OUTPUT')) { file_put_contents($output, $html); }
	echo 'PASS: real WordPress render — ' . $mode . ' (' . strlen($html) . " bytes)\n";
} finally {
	if ($fixture) { wp_delete_post($fixture, true); }
}
