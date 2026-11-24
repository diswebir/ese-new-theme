<?php
/**
 * Blog Post Card Template Part - Aligned with static-mirror/blog.html reference.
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
$catName    = (!empty($categories) && !is_wp_error($categories)) ? $categories[0]->name : __('مجله علمی', 'erfansanat');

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

$authorId   = (int) get_post_field('post_author', $postId);
$authorName = $authorId > 0 ? get_the_author_meta('display_name', $authorId) : '';
if ($authorName === '') {
    $authorName = __('کارشناسان فنی عرفان صنعت', 'erfansanat');
}
?>

<a href="<?php echo esc_url($permalink); ?>" class="card-light group flex h-full flex-col overflow-hidden rounded-[1.5rem]">
    <div class="relative h-52 overflow-hidden bg-slate-900">
        <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" class="h-full w-full object-cover transition-transform duration-[1.1s] ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-110" />
        <span class="absolute right-4 top-4 rounded-full bg-emerald-950/80 px-3.5 py-1.5 text-[11px] font-bold text-emerald-100 backdrop-blur-md">
            <?php echo esc_html($catName); ?>
        </span>
        <?php if (is_sticky($postId)) : ?>
            <span class="absolute left-4 top-4 rounded-full bg-emerald-600 px-3 py-1.5 text-[10.5px] font-bold text-white shadow-lg">★ <?php esc_html_e('ویژه', 'erfansanat'); ?></span>
        <?php endif; ?>
        <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-emerald-950/70 to-transparent"></div>
    </div>

    <div class="flex flex-1 flex-col gap-3.5 p-6">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11.5px] font-semibold text-slate-500 tabular-nums">
            <span class="flex items-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-days h-3.5 w-3.5 text-emerald-600" aria-hidden="true">
                    <path d="M8 2v4"></path>
                    <path d="M16 2v4"></path>
                    <rect width="18" height="18" x="3" y="4" rx="2"></rect>
                    <path d="M3 10h18"></path>
                    <path d="M8 14h.01"></path>
                    <path d="M12 14h.01"></path>
                    <path d="M16 14h.01"></path>
                    <path d="M8 18h.01"></path>
                    <path d="M12 18h.01"></path>
                    <path d="M16 18h.01"></path>
                </svg>
                <?php echo esc_html($date); ?>
            </span>
            <span class="flex items-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock-3 h-3.5 w-3.5 text-emerald-600" aria-hidden="true">
                    <path d="M12 6v6h4"></path>
                    <circle cx="12" cy="12" r="10"></circle>
                </svg>
                <?php printf(esc_html__('%s دقیقه مطالعه', 'erfansanat'), esc_html($faMinutes)); ?>
            </span>
        </div>

        <h3 class="line-clamp-2 text-right text-[16.5px] font-extrabold leading-8 text-slate-900 transition-colors group-hover:text-emerald-700">
            <?php echo esc_html($title); ?>
        </h3>

        <p class="line-clamp-3 text-right text-[13px] leading-7 text-slate-600">
            <?php echo esc_html($excerpt); ?>
        </p>

        <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-4">
            <span class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-500">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round h-3.5 w-3.5 text-emerald-600" aria-hidden="true">
                    <circle cx="12" cy="8" r="5"></circle>
                    <path d="M20 21a8 8 0 0 0-16 0"></path>
                </svg>
                <?php echo esc_html($authorName); ?>
            </span>
            <span class="flex items-center gap-1.5 text-[12.5px] font-bold text-emerald-700">
                <?php esc_html_e('ادامه مطلب', 'erfansanat'); ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform duration-400 group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
            </span>
        </div>
    </div>
</a>
