<?php
/** Reference-led landing; editorial sections from main, listings from live data. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
defined('ABSPATH') || exit;
get_header();
get_template_part('template-parts/reference/hero');
get_template_part('template-parts/reference/project-types');
get_template_part('template-parts/home-listing', null, array('type' => 'projects', 'title' => __('نمونه‌کارهای اجراشده در کلان‌شهرهای کشور', 'erfansanat-pro')));
foreach (array('about', 'factory', 'history') as $section) { get_template_part('template-parts/reference/' . $section); }
get_template_part('template-parts/home-listing', null, array('type' => 'product', 'title' => __('منتخب محصولات عرفان صنعت اصفهان', 'erfansanat-pro')));
foreach (array('catalogue', 'services', 'standards', 'support', 'clients') as $section) { get_template_part('template-parts/reference/' . $section); }
get_template_part('template-parts/home-listing', null, array('type' => 'post', 'title' => __('جدیدترین مقالات و راهنماهای تخصصی نورپردازی', 'erfansanat-pro')));
// Keep the assigned homepage's editable content, including password protection.
if ('page' === get_option('show_on_front')) {
	while (have_posts()) { the_post(); if (trim(get_the_content())) { echo '<section class="es-container py-12 es-prose">'; the_content(); wp_link_pages(); echo '</section>'; } }
}
get_template_part('template-parts/reference/contact');
get_template_part('template-parts/reference/address');
get_footer();
