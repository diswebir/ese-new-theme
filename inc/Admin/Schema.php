<?php
/** Typed registry of controls that are consumed by the theme. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Admin;
defined('ABSPATH') || exit;
final class Schema {
	public static function sections(): array {
		return array_merge(array('home' => __('چیدمان صفحه اصلی', 'erfansanat-pro'), 'listings' => __('فهرست‌های صفحه اصلی', 'erfansanat-pro')), ReferenceFields::sections());
	}
	public static function fields(): array {
		$fields = array();
		$add = static function(string $group, string $key, string $label, string $type, $default, array $extra = array()) use (&$fields): void { $fields[$key] = array_merge(array('group' => $group, 'label' => $label, 'type' => $type, 'default' => $default), $extra); };
		$add('home', 'home_order', __('ترتیب بخش‌ها', 'erfansanat-pro'), 'order', self::home_sections());
		foreach (self::home_sections() as $section) { $add('home', 'home_show_' . $section, sprintf(__('نمایش بخش «%s»', 'erfansanat-pro'), self::home_labels()[$section]), 'boolean', true); }
		foreach (array('projects' => __('پروژه‌ها', 'erfansanat-pro'), 'product' => __('محصولات', 'erfansanat-pro'), 'post' => __('مقالات', 'erfansanat-pro')) as $type => $label) {
			$add('listings', 'home_count_' . $type, sprintf(__('تعداد %s در صفحه اصلی', 'erfansanat-pro'), $label), 'number', 6, array('min' => 1, 'max' => 24));
			$add('listings', 'home_title_' . $type, sprintf(__('عنوان بخش %s', 'erfansanat-pro'), $label), 'text', array('projects' => 'نمونه‌کارهای اجراشده در کلان‌شهرهای کشور', 'product' => 'منتخب محصولات عرفان صنعت اصفهان', 'post' => 'جدیدترین مقالات و راهنماهای تخصصی نورپردازی')[$type]);
			$add('listings', 'columns_' . $type, sprintf(__('ستون‌های گرید %s در دسکتاپ', 'erfansanat-pro'), $label), 'choice', '3', array('choices' => array('2' => '۲', '3' => '۳', '4' => '۴')));
		}
		foreach (array('show_footer' => __('نمایش فوتر سایت', 'erfansanat-pro'), 'show_back_top' => __('نمایش دکمه بازگشت به بالا', 'erfansanat-pro')) as $key => $label) { $add('ref_shell_footer', $key, $label, 'boolean', true); }
		return array_merge($fields, ReferenceFields::fields());
	}
	public static function home_sections(): array { return array_keys(self::home_labels()); }
	public static function home_labels(): array { return array('hero' => __('هیرو', 'erfansanat-pro'), 'project-types' => __('گروه‌های پروژه', 'erfansanat-pro'), 'listing_projects' => __('پروژه‌های اخیر', 'erfansanat-pro'), 'about' => __('معرفی شرکت', 'erfansanat-pro'), 'factory' => __('کارخانه', 'erfansanat-pro'), 'history' => __('تاریخچه', 'erfansanat-pro'), 'listing_product' => __('محصولات اخیر', 'erfansanat-pro'), 'catalogue' => __('کاتالوگ', 'erfansanat-pro'), 'services' => __('خدمات', 'erfansanat-pro'), 'standards' => __('استانداردها', 'erfansanat-pro'), 'support' => __('پشتیبانی', 'erfansanat-pro'), 'clients' => __('مشتریان', 'erfansanat-pro'), 'listing_post' => __('مقالات اخیر', 'erfansanat-pro'), 'page_content' => __('محتوای برگه اصلی', 'erfansanat-pro'), 'contact' => __('تماس', 'erfansanat-pro'), 'address' => __('نشانی', 'erfansanat-pro')); }
}
