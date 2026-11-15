<?php
/** Ordered, editable classic homepage sections. @package ErfanSanatPro */
use ErfanSanat\Theme\Admin\Settings;
defined('ABSPATH') || exit;
get_header();
foreach (Settings::get('home_order') as $section) {
	if (!Settings::get('home_show_' . $section)) { continue; }
	if (str_starts_with($section, 'listing_')) {
		$type = substr($section, 8);
		get_template_part('template-parts/home-listing', null, array('type' => $type, 'title' => Settings::get('home_title_' . $type)));
	} elseif ('page_content' === $section) {
		if ('page' === get_option('show_on_front')) {
			while (have_posts()) { the_post(); if (trim(get_the_content())) { echo '<section class="es-container py-12 es-prose">'; the_content(); wp_link_pages(); echo '</section>'; } }
		}
	} else { get_template_part('template-parts/reference/' . $section); }
}
get_footer();
