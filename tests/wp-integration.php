<?php
/** Run against a disposable, already-installed local WordPress, never production. */
declare(strict_types=1);
set_exception_handler(static function (Throwable $error): void {
	fwrite(STDERR, '::error::' . str_replace(array("\r", "\n"), ' ', $error->getMessage() . ' at ' . $error->getFile() . ':' . $error->getLine()) . "\n");
	exit(1);
});
$root = getenv('ERFANSANAT_WP_TEST_ROOT');
if (!$root || !is_file($root . '/wp-load.php')) { fwrite(STDERR, "Set ERFANSANAT_WP_TEST_ROOT to a disposable local WordPress installation.\n"); exit(1); }
$_SERVER['HTTP_HOST'] = 'audit.test'; $_SERVER['SERVER_NAME'] = 'audit.test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/'; $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require $root . '/wp-load.php';
if ('local' !== wp_get_environment_type() || 'erfansanat-pro' !== get_stylesheet()) { throw new RuntimeException('Requires local environment and the activated erfansanat-pro theme.'); }
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
use ErfanSanat\Theme\Meta\Sanitizer;
use ErfanSanat\Theme\Core\HreflangManager;
use ErfanSanat\Theme\Search\FilterState;
use ErfanSanat\Theme\Views\Content;
use ErfanSanat\Theme\Views\Reference;
$assertions = 0;
function verify(bool $condition, string $message): void {
	global $assertions;
	if (!$condition) { throw new RuntimeException($message); }
	++$assertions; echo 'PASS: ' . $message . "\n";
}
$post_id = wp_insert_post(array('post_type' => 'projects', 'post_status' => 'publish', 'post_title' => 'Integration fixture — deleted after test'));
try {
	verify(!is_wp_error($post_id) && $post_id > 0, 'Projects register without legacy plugins');
	$original = 'C:\\factory\\drawing — O\'Reilly';
	MetaStore::save_field($post_id, array('key' => Keys::PROJECT_FINISH_TIME, 'type' => 'text'), wp_slash($original));
	verify($original === get_post_meta($post_id, Keys::PROJECT_FINISH_TIME, true), 'Text survives the sanitizer and WordPress meta API without double-unslashing');
	$rows = array('item-9' => array(Keys::SUB_FEATURE => 'IP68'), 'item-20' => array(Keys::SUB_FEATURE => ''), 'broken');
	MetaStore::save_field($post_id, array('key' => Keys::REPEATER_PRODUCT_FEATURE, 'type' => 'repeater', 'subfields' => array(array('key' => Keys::SUB_FEATURE, 'type' => 'text'))), $rows);
	verify(array('item-0' => array(Keys::SUB_FEATURE => 'IP68')) === get_post_meta($post_id, Keys::REPEATER_PRODUCT_FEATURE, true), 'Repeater preserves item-N associative storage and drops malformed/empty rows');
	verify(array(2, 7) === Sanitizer::ids(array(2, array(999), 7, 7, false)), 'Malformed nested IDs cannot silently turn into object ID 1');
	verify(array() === Content::related($post_id, Keys::PROJECT_RELATED_PRODUCTS, 'projects')->posts, 'Empty relationships never fall back to listing all posts');
	update_post_meta($post_id, Keys::REPEATER_FAQ, array('item-0' => 'bad', 'item-1' => array(Keys::SUB_QUESTION => array('bad'), Keys::SUB_ANSWER => '')));
	ob_start(); get_template_part('template-parts/faq', null, array('id' => $post_id)); $faq = ob_get_clean();
	verify('' === trim($faq), 'Malformed FAQ renders without warnings or empty accordions');
	update_post_meta($post_id, Keys::HREFLANG_EN, 'https://example.test/en/project/');
	update_post_meta($post_id, Keys::HREFLANG_AR, array('bad'));
	verify(array('en' => 'https://example.test/en/project/') === HreflangManager::get_links_for_post($post_id), 'Hreflang skips malformed legacy values');
	$state = FilterState::normalize(array('search' => '<b>نور</b>', 'filter_city' => array(7), 'order' => 'SQL', 'price_from' => '-10', 'price_to' => 'NaN'));
	verify('نور' === $state['search'] && 0 === $state['filter_city'] && 'date' === $state['order'] && '0' === $state['price_from'] && '' === $state['price_to'], 'GET/AJAX filter state is bounded and type-safe');
	$url = get_theme_file_uri('/assets/css/theme.css') . '?ver=regression';
	verify(str_contains(apply_filters('style_loader_src', $url, 'erfansanat-pro-theme'), 'ver=regression'), 'Asset revision stays in URL so old cached CSS is invalidated');
	verify(!str_contains(Reference::url('projects/unknown-project.html'), '.html'), 'Reference detail routes fall back to real WordPress archives');
	verify(Content::gallery($post_id) === array(), 'Missing project attachments produce an empty gallery, not broken images');
	$menu = wp_create_nav_menu('Local integration menu ' . wp_generate_uuid4());
	try {
		$parent = wp_update_nav_menu_item($menu, 0, array('menu-item-title' => 'Parent', 'menu-item-url' => home_url('/'), 'menu-item-status' => 'publish'));
		wp_update_nav_menu_item($menu, 0, array('menu-item-title' => 'Child', 'menu-item-url' => home_url('/'), 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish'));
		$markup = '';
		for ($i = 0; $i < 2; ++$i) { $markup .= wp_nav_menu(array('menu' => $menu, 'echo' => false, 'walker' => new \ErfanSanat\Theme\Views\MenuWalker())); }
		preg_match_all('/\bid="([^"]+)"/', $markup, $ids);
		preg_match_all('/aria-controls="([^"]+)"/', $markup, $controls);
		verify(count($ids[1]) === count(array_unique($ids[1])), 'Desktop/mobile rendering of the same menu has unique DOM IDs');
		verify(count($controls[1]) === 2 && !array_diff($controls[1], $ids[1]), 'Every submenu disclosure controls an existing unique panel');
	} finally { wp_delete_nav_menu($menu); }


	$settings_schema = \ErfanSanat\Theme\Admin\Schema::fields();
	verify(count($settings_schema) > 80, 'Admin schema exposes more than 80 real controls');
	$clean = new ReflectionMethod(\ErfanSanat\Theme\Admin\Settings::class, 'clean');
	verify(24 === $clean->invoke(null, 900, $settings_schema['home_count_post']), 'Admin numeric controls enforce upper bounds');
	verify('3' === $clean->invoke(null, '999', $settings_schema['columns_post']), 'Admin choices reject arbitrary values');
	verify('javascript:alert(1)' !== $clean->invoke(null, 'javascript:alert(1)', $settings_schema['ref_contact_address_1']), 'Unsafe route protocols are not preserved');
	verify('contact.html' === $clean->invoke(null, 'contact.html', $settings_schema['ref_address_9']), 'Reference relative routes survive backup restoration');
	$order = $clean->invoke(null, array('contact', 'contact', 'invalid'), $settings_schema['home_order']);
	verify('contact' === $order[0] && count($order) === count(\ErfanSanat\Theme\Admin\Schema::home_sections()), 'Section order is deduplicated, allowlisted and complete');
	verify($clean->invoke(null, array('nested'), $settings_schema['home_title_post']) === $settings_schema['home_title_post']['default'], 'Malformed imported content falls back safely');


	require_once ABSPATH . 'wp-admin/includes/template.php';
	$previous_user = get_current_user_id();
	wp_set_current_user((int) get_user_by('login', 'audit')->ID);
	$_GET['group'] = 'ref_hero';
	ob_start(); (new \ErfanSanat\Theme\Admin\Settings())->render(); $center = ob_get_clean();
	verify(str_contains($center, 'data-es-setting-media') && str_contains($center, '_wpnonce'), 'Admin center renders media controls and a signed settings form');
	wp_set_current_user(0);
	ob_start(); (new \ErfanSanat\Theme\Admin\Settings())->render(); $denied = ob_get_clean();
	verify('' === $denied, 'Admin center does not render for unauthenticated users');
	wp_set_current_user($previous_user); unset($_GET['group']);

	global $wp_version; echo 'WordPress ' . $wp_version . ' / PHP ' . PHP_VERSION . ' / ' . $assertions . " assertions\n";
} finally {
	wp_delete_post($post_id, true);
}
