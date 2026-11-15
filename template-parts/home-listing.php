<?php
/** Reference spacing and real, visibility-aware content. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
use ErfanSanat\Theme\Views\Reference;
defined('ABSPATH') || exit;
$type = $args['type'] ?? 'post';
if (!post_type_exists($type)) { return; }
$query = Content::latest($type, (int) \ErfanSanat\Theme\Admin\Settings::get('home_count_' . $type));
if (!$query->have_posts()) { return; }
?>
<section class="es-container py-12 sm:py-16" id="<?php echo esc_attr(array('product' => 'products', 'post' => 'blog-preview', 'projects' => 'portfolio')[$type]); ?>">
<div class="mb-8 flex flex-wrap items-end justify-between gap-4"><div><p class="es-eyebrow"><?php esc_html_e('شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat-pro'); ?></p><h2 class="es-section-title"><?php echo esc_html($args['title']); ?></h2></div><a class="es-text-link" href="<?php echo esc_url(Reference::url(array('product' => 'shop', 'post' => 'blog', 'projects' => 'projects')[$type])); ?>"><?php esc_html_e('مشاهده آرشیو', 'erfansanat-pro'); ?> ←</a></div>
<div class="grid gap-5 sm:grid-cols-2 <?php echo esc_attr('lg:grid-cols-' . \ErfanSanat\Theme\Admin\Settings::get('columns_' . $type)); ?>"><?php while ($query->have_posts()) { $query->the_post(); get_template_part('template-parts/card'); } ?></div>
</section>
<?php wp_reset_postdata();
