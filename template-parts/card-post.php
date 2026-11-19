<?php
/**
 * Post card — static-mirror card-light skin.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$permalink = (string) get_permalink($id);
$title     = get_the_title($id);
$imgClass  = 'h-full w-full object-cover transition-transform duration-[1.1s] ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-110';
$thumb     = \ErfanSanatPro\Core\Ux::thumbnail($id, 'esp-card', $imgClass, $title);
if ($thumb === '') {
    $fallback = ERFAN_SANAT_PRO_URI . 'assets/images/light-element.jpg';
    $thumb    = '<img src="' . esc_url($fallback) . '" alt="' . esc_attr($title) . '" class="' . esc_attr($imgClass) . '" loading="lazy" />';
}

$catName = '';
if (esp_bool('blog.show_category', true)) {
    $cats = get_the_category($id);
    if (isset($cats[0]) && $cats[0] instanceof WP_Term) {
        $catName = $cats[0]->name;
    }
}

$excerpt = '';
if (esp_bool('blog.show_excerpt', true)) {
    $raw     = (string) (get_post_field('post_excerpt', $id) ?: get_post_field('post_content', $id));
    $excerpt = wp_trim_words(wp_strip_all_tags($raw), max(8, min(80, esp_int('blog.excerpt_length', 28))));
}

$mins = 0;
if (esp_bool('blog.reading_time', false)) {
    $words = preg_split('/\s+/u', wp_strip_all_tags((string) get_post_field('post_content', $id))) ?: [];
    $mins  = max(1, (int) ceil(count($words) / 200));
}
?>
<article class="block" data-blog-item="true">
    <a href="<?php echo esc_url($permalink); ?>" class="card-light group flex h-full flex-col overflow-hidden rounded-[1.5rem]">
        <div class="relative h-52 overflow-hidden">
            <?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php if ($catName !== '') : ?>
                <span class="absolute right-4 top-4 rounded-full bg-emerald-950/80 px-3.5 py-1.5 text-[11px] font-bold text-emerald-100 backdrop-blur-md"><?php echo esc_html($catName); ?></span>
            <?php endif; ?>
            <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-emerald-950/70 to-transparent"></div>
        </div>
        <div class="flex flex-1 flex-col gap-3.5 p-6">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11.5px] font-semibold text-slate-500">
                <?php if (esp_bool('blog.show_date', true)) : ?>
                    <time datetime="<?php echo esc_attr(get_the_date('c', $id)); ?>"><?php echo esc_html(get_the_date('', $id)); ?></time>
                <?php endif; ?>
                <?php if ($mins > 0) : ?>
                    <span><?php echo esc_html(sprintf(
                        /* translators: %d minutes */
                        _n('%d دقیقه مطالعه', '%d دقیقه مطالعه', $mins, 'erfansanat-pro'),
                        $mins
                    )); ?></span>
                <?php endif; ?>
                <?php if (esp_bool('blog.show_comments', false)) : ?>
                    <span><?php echo esc_html((string) get_comments_number($id)); ?></span>
                <?php endif; ?>
            </div>
            <h3 class="text-[16.5px] font-extrabold leading-8 text-slate-900 transition-colors group-hover:text-emerald-700"><?php echo esc_html($title); ?></h3>
            <?php if ($excerpt !== '') : ?>
                <p class="line-clamp-3 text-[13px] leading-7 text-slate-600"><?php echo esc_html($excerpt); ?></p>
            <?php endif; ?>
            <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-4">
                <?php if (esp_bool('blog.show_author', false)) : ?>
                    <span class="text-[11.5px] font-semibold text-slate-500"><?php echo esc_html(get_the_author_meta('display_name', (int) get_post_field('post_author', $id))); ?></span>
                <?php else : ?>
                    <span class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('ادامه مطلب', 'erfansanat-pro'); ?></span>
                <?php endif; ?>
                <span class="text-[12.5px] font-bold text-emerald-700"><?php esc_html_e('مطالعه مقاله', 'erfansanat-pro'); ?></span>
            </div>
        </div>
    </a>
</article>
