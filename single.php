<?php
/**
 * Single Post Template (Blog Article).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

while (have_posts()) :
    the_post();

    $postId = get_the_ID();

    // Increment view counter: number2-viewc (skip preview/admin)
    $currentViews = (int) get_post_meta($postId, 'number2-viewc', true);
    if (!is_admin() && !is_preview()) {
        $currentViews++;
        update_post_meta($postId, 'number2-viewc', $currentViews);
    }

    // Categories
    $categories = get_the_category();
    $primaryCat = !empty($categories) ? $categories[0] : null;

    // Reading time calculation
    $contentRaw = get_the_content();
    $charCount  = mb_strlen(wp_strip_all_tags($contentRaw), 'UTF-8');
    $readingMin = max(1, (int) ceil($charCount / 700));

    // Dynamic Table of Contents (TOC) extraction with attribute-safe merging
    $filteredContent = str_replace(']]>', ']]&gt;', apply_filters('the_content', $contentRaw));
    $tocResult       = function_exists('es_process_article_toc')
        ? es_process_article_toc((string) $filteredContent)
        : ['content' => (string) $filteredContent, 'toc' => []];
    $tocItems         = $tocResult['toc'];
    $processedContent = $tocResult['content'];

    $postUrl      = get_permalink();
    $postTitle    = get_the_title();
    $blogUrl      = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
    $phoneFactory = function_exists('es_opt') ? (string) es_opt('phone_factory', '031-91091011') : '031-91091011';
    $phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneFactory) : '03191091011';
    $postDate     = function_exists('es_persian_date') ? es_persian_date(get_post_time('U', true, $postId)) : get_the_date('j F Y');
    $faReadMin    = function_exists('es_fa_num') ? es_fa_num($readingMin) : (string) $readingMin;
    $faViews      = function_exists('es_fa_num') ? es_fa_num($currentViews) : (string) $currentViews;
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Article Header & Breadcrumbs -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-10 lg:pt-36 lg:pb-14">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-4xl px-5 lg:px-8">
            <!-- Breadcrumbs -->
            <nav aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat'); ?>" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    <?php esc_html_e('صفحه اصلی', 'erfansanat'); ?>
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <a href="<?php echo esc_url($blogUrl); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700"><?php esc_html_e('وبلاگ و مقالات', 'erfansanat'); ?></a>
                </span>
                <?php if ($primaryCat) : ?>
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        <a href="<?php echo esc_url(get_category_link($primaryCat)); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700"><?php echo esc_html($primaryCat->name); ?></a>
                    </span>
                <?php endif; ?>
            </nav>

            <div class="mt-6 space-y-4">
                <div class="flex flex-wrap items-center gap-3 text-xs font-bold text-slate-500">
                    <?php if ($primaryCat) : ?>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 font-extrabold text-emerald-800">
                            <?php echo esc_html($primaryCat->name); ?>
                        </span>
                    <?php endif; ?>
                    <span><?php echo esc_html($postDate); ?></span>
                    <span aria-hidden="true">•</span>
                    <span><?php printf(esc_html__('زمان مطالعه: %s دقیقه', 'erfansanat'), esc_html($faReadMin)); ?></span>
                    <span aria-hidden="true">•</span>
                    <span class="tabular-nums"><?php printf(esc_html__('%s بازدید', 'erfansanat'), esc_html($faViews)); ?></span>
                </div>

                <h1 class="text-2xl font-black leading-tight text-slate-900 sm:text-3xl lg:text-[2.35rem]">
                    <?php the_title(); ?>
                </h1>
            </div>

            <!-- Featured Image -->
            <?php if (has_post_thumbnail()) : ?>
                <div class="mt-8 overflow-hidden rounded-3xl border border-slate-200/80 shadow-md">
                    <?php the_post_thumbnail('full', ['class' => 'w-full object-cover max-h-[480px]']); ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Section 2: Article Body, TOC & Sidebar -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12">

            <!-- Main Content Column (Col 8) -->
            <article class="space-y-8 lg:col-span-8">

                <!-- Table of Contents (TOC) -->
                <?php if (!empty($tocItems)) : ?>
                    <nav aria-label="<?php esc_attr_e('فهرست سرفصل‌های مقاله', 'erfansanat'); ?>" class="rounded-3xl border border-emerald-100 bg-white p-6 shadow-xs">
                        <div class="flex items-center gap-2 text-sm font-black text-slate-900 mb-4 pb-3 border-b border-slate-100">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                            <span><?php esc_html_e('سرفصل‌های این مقاله (فهرست عناوین)', 'erfansanat'); ?></span>
                        </div>
                        <ul class="space-y-2 text-xs font-bold leading-6">
                            <?php foreach ($tocItems as $item) : ?>
                                <li class="<?php echo ($item['level'] === 3) ? 'mr-4 text-slate-600' : 'text-slate-800'; ?>">
                                    <a href="#<?php echo esc_attr($item['slug']); ?>" class="hover:text-emerald-700 transition-colors flex items-center gap-1.5">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full <?php echo ($item['level'] === 3) ? 'bg-slate-300' : 'bg-emerald-600'; ?>" aria-hidden="true"></span>
                                        <span><?php echo esc_html($item['title']); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                <?php endif; ?>

                <!-- Article Body -->
                <div class="ese-prose max-w-none">
                    <?php echo $processedContent; ?>
                </div>

                <?php
                wp_link_pages([
                    'before'      => '<nav class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5 text-xs font-bold text-slate-600" aria-label="' . esc_attr__('صفحه‌بندی مقاله', 'erfansanat') . '"><span class="text-slate-400">' . esc_html__('صفحات:', 'erfansanat') . '</span>',
                    'after'       => '</nav>',
                    'link_before' => '<span class="rounded-lg border border-slate-200 bg-white px-3 py-1 hover:border-emerald-400 hover:text-emerald-700">',
                    'link_after'  => '</span>',
                ]);
                ?>

                <!-- Share Buttons (اشتراک‌گذاری) -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <span class="text-xs font-black text-slate-800 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                        <span><?php esc_html_e('اشتراک‌گذاری این مقاله:', 'erfansanat'); ?></span>
                    </span>

                    <div class="flex items-center gap-2">
                        <!-- WhatsApp -->
                        <a href="https://api.whatsapp.com/send?text=<?php echo rawurlencode($postTitle . ' ' . $postUrl); ?>" target="_blank" rel="noopener noreferrer" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 bg-slate-50 text-emerald-600 hover:border-emerald-300 hover:bg-emerald-50 transition-colors" title="<?php esc_attr_e('اشتراک‌گذاری در واتساپ', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('اشتراک‌گذاری در واتساپ', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                        </a>

                        <!-- Telegram -->
                        <a href="https://t.me/share/url?url=<?php echo rawurlencode($postUrl); ?>&text=<?php echo rawurlencode($postTitle); ?>" target="_blank" rel="noopener noreferrer" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 bg-slate-50 text-sky-600 hover:border-sky-300 hover:bg-sky-50 transition-colors" title="<?php esc_attr_e('اشتراک‌گذاری در تلگرام', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('اشتراک‌گذاری در تلگرام', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        </a>

                        <!-- Copy Link -->
                        <button type="button" data-copy-url="<?php echo esc_url($postUrl); ?>" data-copied-label="<?php esc_attr_e('کپی شد!', 'erfansanat'); ?>" class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 hover:border-emerald-300 hover:bg-white cursor-pointer transition-colors" aria-label="<?php esc_attr_e('کپی لینک مقاله', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path></svg>
                            <span data-copy-label="true"><?php esc_html_e('کپی لینک', 'erfansanat'); ?></span>
                        </button>
                    </div>
                </div>

                <!-- Comments -->
                <?php
                if (comments_open() || get_comments_number()) {
                    comments_template();
                }
                ?>

            </article>

            <!-- Sidebar (Col 4) -->
            <aside class="space-y-6 lg:col-span-4">
                <div class="sticky top-28 space-y-6">
                    <!-- Technical Consultation Box -->
                    <div class="rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-800 to-emerald-950 p-6 text-white shadow-md space-y-4">
                        <div class="space-y-1">
                            <span class="text-xs font-bold text-emerald-300"><?php esc_html_e('واحد فنی مهندسی', 'erfansanat'); ?></span>
                            <h2 class="text-base font-black"><?php esc_html_e('مشاوره فنی رایگان پروژه', 'erfansanat'); ?></h2>
                        </div>
                        <p class="text-xs leading-6 text-emerald-100/90">
                            <?php esc_html_e('جهت محاسبه تعداد تجهیزات نوری، نوع درایور و براورد هزینه اجرای پروژه خود با مهندسان ما تماس بگیرید.', 'erfansanat'); ?>
                        </p>
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" dir="ltr" class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-white py-3 text-xs font-black text-emerald-900 transition-colors hover:bg-emerald-50">
                            <span><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($phoneFactory) : $phoneFactory); ?></span>
                        </a>
                    </div>
                </div>
            </aside>

        </div>
    </section>

    <!-- Section 3: Related Posts -->
    <?php
    $catIds = wp_get_post_categories($postId);
    $relPosts = new \WP_Query([
        'category__in'        => $catIds,
        'post__not_in'        => [$postId],
        'posts_per_page'      => 3,
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);

    if ($relPosts->have_posts()) :
    ?>
        <section class="border-t border-emerald-100 bg-white py-14 lg:py-16">
            <div class="mx-auto max-w-7xl px-5 lg:px-8">
                <div class="mb-8 flex items-center justify-between">
                    <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl"><?php esc_html_e('مقالات مرتبط و پیشنهادی', 'erfansanat'); ?></h2>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <?php
                    while ($relPosts->have_posts()) :
                        $relPosts->the_post();
                        get_template_part('template-parts/cards/card-post');
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('button[data-copy-url]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var url = btn.getAttribute('data-copy-url') || window.location.href;
            var label = btn.querySelector('[data-copy-label="true"]');
            var copiedText = btn.getAttribute('data-copied-label') || 'کپی شد!';
            var origText = label ? label.textContent : '';

            function showFeedback() {
                if (!label) return;
                label.textContent = copiedText;
                btn.classList.add('border-emerald-400', 'text-emerald-700');
                setTimeout(function() {
                    label.textContent = origText;
                    btn.classList.remove('border-emerald-400', 'text-emerald-700');
                }, 2000);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(showFeedback).catch(function() {
                    fallbackCopy(url);
                });
            } else {
                fallbackCopy(url);
            }

            function fallbackCopy(text) {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    showFeedback();
                } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    });
});
</script>

<?php
endwhile;

get_footer();
