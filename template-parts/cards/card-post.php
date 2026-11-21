<?php
/**
 * Blog Post Card Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$postId    = $args['id'] ?? get_the_ID();
$title     = $args['title'] ?? get_the_title($postId);
$permalink = $args['permalink'] ?? get_permalink($postId);
$imgUrl    = $args['image'] ?? (get_the_post_thumbnail_url($postId, 'medium_large') ?: es_asset('images/light-tunnel.jpg'));

// Category
$categories = get_the_category($postId);
$catName = (!empty($categories) && !is_wp_error($categories)) ? $categories[0]->name : __('مجله علمی', 'erfansanat');

// Date & reading time (Persian/UTF-8 safe)
$date        = function_exists('es_persian_date') ? es_persian_date(get_post_time('U', true, $postId)) : get_the_date('j F Y', $postId);
$content     = (string) get_post_field('post_content', $postId);
$plainText   = trim(wp_strip_all_tags($content));
$charCount   = mb_strlen($plainText, 'UTF-8');
$readMinutes = max(1, (int) ceil($charCount / 700));
$faMinutes   = function_exists('es_fa_num') ? es_fa_num($readMinutes) : (string) $readMinutes;

$excerpt = $args['excerpt'] ?? get_the_excerpt($postId);
if (empty($excerpt)) {
    $excerpt = wp_trim_words(wp_strip_all_tags($content), 25, '...');
}
?>

<a href="<?php echo esc_url($permalink); ?>" class="card-light group flex h-full flex-col justify-between rounded-2xl p-3.5">
    <div>
        <div class="relative aspect-[4/3] w-full overflow-hidden rounded-xl bg-slate-900">
            <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
        </div>
        <div class="mt-3 flex items-center gap-2 text-[11px] font-bold text-slate-500 tabular-nums">
            <span class="text-emerald-700"><?php echo esc_html($catName); ?></span>
            <span aria-hidden="true">·</span>
            <span><?php echo esc_html($date); ?></span>
            <span aria-hidden="true">·</span>
            <span><?php printf(esc_html__('%s دقیقه مطالعه', 'erfansanat'), esc_html($faMinutes)); ?></span>
        </div>
        <h3 class="mt-1.5 line-clamp-2 text-right text-sm leading-6 font-extrabold text-slate-900 transition-colors group-hover:text-emerald-700">
            <?php echo esc_html($title); ?>
        </h3>
        <p class="mt-1.5 line-clamp-2 text-right text-xs leading-6 font-medium text-slate-500">
            <?php echo esc_html($excerpt); ?>
        </p>
    </div>
    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs font-extrabold text-emerald-700">
        <span><?php esc_html_e('مطالعه مقاله', 'erfansanat'); ?></span>
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
    </div>
</a>
