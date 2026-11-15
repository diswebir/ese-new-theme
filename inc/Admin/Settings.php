<?php
/** Native, capability-gated theme content center. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Admin;
use ErfanSanat\Theme\Contracts\Bootable;
defined('ABSPATH') || exit;
final class Settings implements Bootable {
	private const OPTION = 'erfansanat_pro_settings';
	private static ?array $cache = null;
	private static ?array $schema = null;
	public function boot(): void {
		add_action('admin_menu', array($this, 'menu'));
		add_action('admin_post_es_theme_settings', array($this, 'save'));
		add_action('admin_enqueue_scripts', array($this, 'assets'));
	}
	public static function get(string $key) {
		self::$schema ??= Schema::fields();
		if (null === self::$cache) { $data = get_option(self::OPTION, array()); self::$cache = is_array($data) ? $data : array(); }
		return self::$cache[$key] ?? self::$schema[$key]['default'] ?? '';
	}
	public static function asset(string $key): string {
		$value = (string) self::get($key);
		return str_starts_with($value, 'https://') || str_starts_with($value, 'http://') ? $value : get_theme_file_uri('/assets/reference/' . $value);
	}
	public static function link(string $key): string {
		$value = (string) self::get($key);
		return preg_match('~^(https?://|mailto:|tel:|/|#)~', $value) ? $value : \ErfanSanat\Theme\Views\Reference::url($value);
	}
	public function menu(): void { add_theme_page(__('مرکز مدیریت قالب', 'erfansanat-pro'), __('مرکز مدیریت قالب', 'erfansanat-pro'), 'edit_theme_options', 'es-theme', array($this, 'render')); }
	public function assets(): void {
		wp_enqueue_style('es-admin-center', get_theme_file_uri('/assets/css/admin-center.css'), array(), (string) filemtime(get_theme_file_path('/assets/css/admin-center.css')));
		if (isset($_GET['page']) && 'es-theme' === $_GET['page']) {
			wp_enqueue_media();
			wp_enqueue_script('es-admin-center', get_theme_file_uri('/assets/js/admin-center.js'), array('media-editor'), (string) filemtime(get_theme_file_path('/assets/js/admin-center.js')), true);
		}
	}
	private static function clean($value, array $field) {
		if ('boolean' === $field['type']) { return in_array($value, array(true, 1, '1', 'on'), true); }
		if ('order' === $field['type']) {
			$values = is_array($value) ? $value : explode(',', is_string($value) ? $value : '');
			return array_values(array_unique(array_merge(array_intersect(array_filter($values, 'is_string'), Schema::home_sections()), Schema::home_sections())));
		}
		if (!is_scalar($value)) { return $field['default']; }
		if ('number' === $field['type']) { return max($field['min'], min($field['max'], (int) $value)); }
		if ('choice' === $field['type']) { return isset($field['choices'][(string) $value]) ? (string) $value : $field['default']; }
		if (in_array($field['type'], array('url', 'asset'), true)) {
			if ('' === $value) { return $field['default']; }
			if ('asset' === $field['type'] && $value === $field['default']) { return $value; }
			$url = esc_url_raw((string) $value, array('http', 'https')); return $url ?: $field['default'];
		}
		if ('route' === $field['type']) {
			$value = sanitize_text_field((string) $value);
			if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $value)) { return esc_url_raw($value, array('http', 'https', 'tel', 'mailto')) ?: $field['default']; }
			return $value;
		}
		return sanitize_textarea_field((string) $value);
	}
	public function save(): void {
		if (!current_user_can('edit_theme_options')) { wp_die(esc_html__('دسترسی مجاز نیست.', 'erfansanat-pro')); }
		check_admin_referer('es_theme_settings');
		$mode = sanitize_key(wp_unslash($_POST['mode'] ?? 'save'));
		if ('export' === $mode) {
			nocache_headers(); header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename="erfansanat-settings.json"');
			$values = array(); foreach (Schema::fields() as $key => $field) { $values[$key] = self::get($key); }
			echo wp_json_encode(array('format' => 'erfansanat-settings-v1', 'values' => $values), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit;
		}
		$data = get_option(self::OPTION, array()); $data = is_array($data) ? $data : array();
		if ('reset' === $mode) { $data = array(); }
		elseif ('import' === $mode) {
			$raw = wp_unslash($_POST['backup'] ?? '');
			$parsed = is_string($raw) && strlen($raw) <= 2097152 ? json_decode($raw, true) : null;
			if (!is_array($parsed) || 'erfansanat-settings-v1' !== ($parsed['format'] ?? '') || !is_array($parsed['values'] ?? null)) { wp_die(esc_html__('ساختار نسخه پشتیبان معتبر نیست؛ تغییری ذخیره نشد.', 'erfansanat-pro')); }
			foreach (Schema::fields() as $key => $field) { if (array_key_exists($key, $parsed['values'])) { $data[$key] = self::clean($parsed['values'][$key], $field); } }
		} else {
			$group = sanitize_key(wp_unslash($_POST['group'] ?? 'home'));
			$values = isset($_POST['values']) && is_array($_POST['values']) ? wp_unslash($_POST['values']) : array();
			foreach (Schema::fields() as $key => $field) { if ($group === $field['group']) { $data[$key] = self::clean($values[$key] ?? ('boolean' === $field['type'] ? false : $field['default']), $field); } }
		}
		update_option(self::OPTION, $data, false); self::$cache = null;
		wp_safe_redirect(add_query_arg(array('page' => 'es-theme', 'group' => isset($group) ? $group : 'home', 'saved' => '1'), admin_url('themes.php'))); exit;
	}
	public function render(): void {
		if (!current_user_can('edit_theme_options')) { return; }
		$sections = Schema::sections(); $group = sanitize_key(wp_unslash($_GET['group'] ?? 'home')); if (!isset($sections[$group])) { $group = 'home'; }
		echo '<div class="wrap es-center"><h1>' . esc_html__('مرکز مدیریت عرفان صنعت', 'erfansanat-pro') . '</h1><p>' . esc_html(sprintf(__('%d کنترل متصل به قالب • ذخیره مستقل هر بخش • بدون تغییر داده‌های قدیمی', 'erfansanat-pro'), count(Schema::fields()))) . '</p>';
		if (isset($_GET['saved'])) { echo '<div class="notice notice-success"><p>' . esc_html__('تنظیمات ذخیره شد.', 'erfansanat-pro') . '</p></div>'; }
		echo '<div class="es-center-layout"><nav aria-label="' . esc_attr__('بخش‌های مدیریت قالب', 'erfansanat-pro') . '">';
		foreach ($sections as $key => $label) { echo '<a ' . ($group === $key ? 'aria-current="page" ' : '') . 'href="' . esc_url(add_query_arg(array('page' => 'es-theme', 'group' => $key), admin_url('themes.php'))) . '">' . esc_html($label) . '</a>'; }

		foreach (array('page' => __('برگه‌ها', 'erfansanat-pro'), 'post' => __('نوشته‌ها', 'erfansanat-pro'), 'projects' => __('پروژه‌ها و گالری‌ها', 'erfansanat-pro'), 'product' => __('محصولات و مشخصات', 'erfansanat-pro')) as $type => $label) {
			$object = get_post_type_object($type);
			if ($object && current_user_can($object->cap->edit_posts)) { echo '<a href="' . esc_url(admin_url('edit.php' . ('post' === $type ? '' : '?post_type=' . $type))) . '">' . esc_html($label) . '</a>'; }
		}
		echo '<a href="' . esc_url(admin_url('nav-menus.php')) . '">' . esc_html__('فهرست‌های سایت', 'erfansanat-pro') . '</a><a href="' . esc_url(admin_url('customize.php')) . '">' . esc_html__('لوگو و هویت سایت', 'erfansanat-pro') . '</a></nav><div><h2>' . esc_html($sections[$group]) . '</h2><label>' . esc_html__('جستجو در تنظیمات این بخش', 'erfansanat-pro') . ' <input type="search" data-es-settings-search></label><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
		$this->hidden(); echo '<input type="hidden" name="group" value="' . esc_attr($group) . '">';
		foreach (Schema::fields() as $key => $field) {
			if ($group !== $field['group']) { continue; } $value = self::get($key); $name = 'values[' . $key . ']';
			echo '<div class="es-setting" data-es-setting><label for="' . esc_attr($key) . '">' . esc_html($field['label']) . '</label>';
			if ('order' === $field['type']) {
				echo '<ol data-es-order>'; foreach ($value as $item) { echo '<li><input type="hidden" name="' . esc_attr($name) . '[]" value="' . esc_attr($item) . '"><span>' . esc_html(Schema::home_labels()[$item]) . '</span><button type="button" data-move="-1" aria-label="' . esc_attr__('انتقال به بالا', 'erfansanat-pro') . '">↑</button><button type="button" data-move="1" aria-label="' . esc_attr__('انتقال به پایین', 'erfansanat-pro') . '">↓</button></li>'; } echo '</ol>';
			} elseif ('choice' === $field['type']) { echo '<select id="' . esc_attr($key) . '" name="' . esc_attr($name) . '">'; foreach ($field['choices'] as $option => $label) { echo '<option value="' . esc_attr((string) $option) . '" ' . selected($value, $option, false) . '>' . esc_html($label) . '</option>'; } echo '</select>'; }
			elseif ('boolean' === $field['type']) { echo '<input id="' . esc_attr($key) . '" type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked($value, true, false) . '>'; }
			elseif ('number' === $field['type']) { echo '<input id="' . esc_attr($key) . '" type="number" name="' . esc_attr($name) . '" min="' . esc_attr((string) $field['min']) . '" max="' . esc_attr((string) $field['max']) . '" value="' . esc_attr((string) $value) . '">'; }
			else { echo '<textarea id="' . esc_attr($key) . '" name="' . esc_attr($name) . '" rows="2" dir="auto">' . esc_textarea((string) $value) . '</textarea>'; if ('asset' === $field['type']) { echo '<button type="button" class="button" data-es-setting-media="' . esc_attr($key) . '">' . esc_html__('انتخاب رسانه', 'erfansanat-pro') . '</button>'; } }
			echo '<button type="button" class="button-link" data-es-default="' . esc_attr($key) . '" data-value="' . esc_attr(wp_json_encode($field['default'])) . '">' . esc_html__('مقدار اولیه', 'erfansanat-pro') . '</button></div>';
		}
		submit_button(__('ذخیره این بخش', 'erfansanat-pro')); echo '</form><details><summary>' . esc_html__('پشتیبان‌گیری، بازیابی و بازنشانی', 'erfansanat-pro') . '</summary><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'; $this->hidden();
		echo '<p>' . esc_html__('پشتیبان فقط شامل تنظیمات این مرکز است، نه نوشته‌ها یا رسانه‌ها. پیش از بازیابی یا بازنشانی خروجی بگیرید.', 'erfansanat-pro') . '</p><button class="button" name="mode" value="export">' . esc_html__('خروجی JSON', 'erfansanat-pro') . '</button><p><label>' . esc_html__('محتوای فایل پشتیبان', 'erfansanat-pro') . '<textarea name="backup" rows="6" dir="ltr"></textarea></label></p><button class="button" name="mode" value="import" data-es-confirm>' . esc_html__('بازیابی پشتیبان', 'erfansanat-pro') . '</button> <button class="button" name="mode" value="reset" data-es-confirm>' . esc_html__('بازنشانی همه تنظیمات مرکز', 'erfansanat-pro') . '</button></form></details></div></div></div>';
	}
	private function hidden(): void { echo '<input type="hidden" name="action" value="es_theme_settings">'; wp_nonce_field('es_theme_settings'); }
}
