<?php
/** Project archive and taxonomy listings. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
defined('ABSPATH') || exit;
$state = \ErfanSanat\Theme\Search\FilterState::current();
get_header(); ?>
<section class="es-container py-12" data-es-catalog="projects">
<header class="es-archive-hero"><p class="es-eyebrow"><?php esc_html_e('نمونه‌کارهای اجراشده', 'erfansanat-pro'); ?></p><h1 class="es-archive-title"><?php echo is_tax() ? esc_html(single_term_title('', false)) : esc_html__('پروژه‌های عرفان صنعت', 'erfansanat-pro'); ?></h1><div class="es-prose mt-4"><?php echo wp_kses_post(get_the_archive_description()); ?></div></header>
<div class="es-archive-layout"><aside class="es-filter-sidebar"><form method="get" action="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="es-filter-bar" data-es-filters>
<?php wp_nonce_field('erfansanat_filters', 'es_filter_nonce', false); ?><input type="hidden" name="post_type" value="projects">
<label class="flex-1"><?php esc_html_e('جستجوی پروژه', 'erfansanat-pro'); ?><input class="es-input w-full" name="search" type="search" value="<?php echo esc_attr($state['search']); ?>"></label>
<?php foreach (array('project_type' => __('نوع پروژه', 'erfansanat-pro'), 'city' => __('محل پروژه', 'erfansanat-pro')) as $taxonomy => $label) : ?>
<label class="flex-1"><?php echo esc_html($label); ?><select class="es-input w-full" name="filter_<?php echo esc_attr($taxonomy); ?>"><option value=""><?php esc_html_e('همه', 'erfansanat-pro'); ?></option><?php foreach (Content::terms($taxonomy) as $term) : ?><option value="<?php echo esc_attr((string) $term->term_id); ?>" <?php selected($state['filter_' . $taxonomy] ?: (is_tax($taxonomy) ? get_queried_object_id() : 0), $term->term_id); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?><button class="es-btn es-btn-primary" type="submit"><?php esc_html_e('اعمال فیلتر', 'erfansanat-pro'); ?></button>
</form></aside><div>
<p class="my-4 text-sm" role="status" data-es-status></p>
<div data-es-catalog-results><?php get_template_part('template-parts/results'); ?></div>
</div></div></section>
<?php get_footer();
