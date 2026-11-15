<?php
/** Useful public navigation before menu locations have been assigned. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Views;
defined('ABSPATH') || exit;
final class Navigation {
	public static function fallback(array $args): void {
		echo '<ul class="' . esc_attr($args['menu_class'] ?? 'es-menu') . '">';
		foreach (array('index' => __('صفحه اصلی', 'erfansanat-pro'), 'shop' => __('محصولات', 'erfansanat-pro'), 'projects' => __('پروژه‌ها', 'erfansanat-pro'), 'services' => __('خدمات', 'erfansanat-pro'), 'about' => __('درباره ما', 'erfansanat-pro'), 'blog' => __('وبلاگ', 'erfansanat-pro'), 'contact' => __('تماس با ما', 'erfansanat-pro')) as $path => $title) {
			$active = ('index' === $path && is_front_page()) || ('projects' === $path && (is_post_type_archive('projects') || is_singular('projects') || is_tax(array('city', 'project_type')))) || is_page($path);
			echo '<li class="menu-item' . ($active ? ' current-menu-item' : '') . '"><a href="' . esc_url(Reference::url($path)) . '">' . esc_html($title) . '</a></li>';
		}
		echo '</ul>';
	}
}
