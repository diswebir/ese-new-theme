<?php
/**
 * Single Post Template (Blog Article).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('single')) :

while (have_posts()) :
    the_post();

    $postId = get_the_ID();

    // Increment view counter: number2-viewc (skip preview/admin)
    $currentViews = (int) get_post_meta($postId, 'number2-viewc', true);
    if (!is_admin() && !is_preview()) {
        $currentViews++;
        update_post_meta($postId, 'number2-viewc', $currentViews);
    }

    if (function_exists('es_is_built_with_elementor') && es_is_built_with_elementor((int) $postId)) :
        $esTopClearance = (!function_exists('is_page_template') || (!is_page_template('elementor_header_footer') && !is_page_template('elementor_canvas')))
            && (!function_exists('es_elementor_has_location') || !es_elementor_has_location('header'))
            && (!function_exists('es_opt') || es_opt('header_sticky_mode', 'fixed') !== 'static')
            ? ' pt-20 md:pt-28'
            : '';
        ?>
        <main id="main-content" class="min-h-screen<?php echo esc_attr($esTopClearance); ?>">
            <?php the_content(); ?>
            <?php if (comments_open() || get_comments_number()) : ?>
                <div class="mx-auto max-w-5xl px-5 py-10 lg:px-8">
                    <?php comments_template(); ?>
                </div>
            <?php endif; ?>
        </main>
        <?php
        continue;
    endif;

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
    $blogUrl      = function_exists('es_get_page_url') ? es_get_page_url('blog') : (function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/'));
    $phoneFactory = function_exists('es_opt') ? (string) es_opt('phone_factory', '031-91091011') : '031-91091011';
    $phoneClean   = function_exists('es_clean_phone') ? es_clean_phone($phoneFactory) : '03191091011';
    $postDate     = function_exists('es_persian_date') ? es_persian_date(get_post_time('U', true, $postId)) : get_the_date('j F Y');
    $faReadMin    = function_exists('es_fa_num') ? es_fa_num($readingMin) : (string) $readingMin;
    $faViews      = function_exists('es_fa_num') ? es_fa_num($currentViews) : (string) $currentViews;
    $heroExcerpt  = has_excerpt($postId)
        ? wp_strip_all_tags((string) get_the_excerpt($postId))
        : wp_trim_words(wp_strip_all_tags((string) $contentRaw), 26, '...');
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <style>
        .ese-single-hero-desktop-only { display: none; }
        @media (min-width: 1024px) {
            .ese-single-hero {
                background-color: #ffffff !important;
                border-bottom: 1px solid rgba(226, 232, 240, 0.75);
                padding-top: 7.5rem !important;
                padding-bottom: 4rem !important;
            }
            .ese-single-hero-mobile-only { display: none !important; }
            .ese-single-hero-desktop-only { display: block; }
            .ese-single-hero-container {
                max-width: 1300px !important;
                padding-left: 2rem !important;
                padding-right: 2rem !important;
            }
            .ese-single-hero-grid {
                display: grid !important;
                grid-template-columns: repeat(12, minmax(0, 1fr));
                align-items: center;
                gap: 3rem;
                margin-top: 1.75rem !important;
            }
            .ese-single-hero-content { grid-column: span 7 / span 7; }
            .ese-single-hero-content.is-full { grid-column: span 10 / span 10; }
            .ese-single-hero-media { grid-column: span 5 / span 5; margin-top: 0 !important; }
            .ese-single-hero-title {
                font-size: 2.35rem !important;
                line-height: 1.34 !important;
                letter-spacing: -0.015em;
                color: #020617 !important;
                margin-top: 1rem;
            }
            .ese-single-hero-excerpt {
                display: block !important;
                margin-top: 1rem;
                max-width: 36rem;
                font-size: 15px;
                line-height: 2;
                font-weight: 500;
                color: #64748b;
            }
            .ese-single-hero-meta-desktop {
                display: flex !important;
                flex-wrap: wrap;
                align-items: center;
                gap: 1.25rem;
                margin-top: 1.75rem;
                padding-top: 1.25rem;
                border-top: 1px solid rgba(226, 232, 240, 0.85);
                font-size: 0.75rem;
                font-weight: 700;
                color: #64748b;
            }
            .ese-single-hero-img-frame {
                border-radius: 1rem !important;
                border: 1px solid rgba(226, 232, 240, 0.9) !important;
                background: rgba(255, 255, 255, 0.88);
                padding: 0.375rem;
                box-shadow: 0 24px 55px -28px rgba(15, 23, 42, 0.22) !important;
            }
            .ese-single-hero-img-frame img {
                aspect-ratio: 16 / 11;
                max-height: none !important;
                width: 100%;
                height: auto;
                object-fit: cover;
                border-radius: 0.75rem;
            }
            .ese-single-body-grid {
                display: grid !important;
                grid-template-columns: minmax(0, 1fr) 22.5rem;
                gap: 2rem !important;
            }
            .ese-single-body-grid > article,
            .ese-single-body-grid > aside {
                grid-column: auto !important;
            }
            .ese-single-body-grid .es-single-cta-card {
                width: 100% !important;
                margin-inline-start: 0 !important;
            }
            .ese-single-body-grid .ese-prose {
                font-size: 1.03125rem;
                line-height: 2.2;
            }
        }
    </style>

    <!-- Section 1: Article Header & Breadcrumbs -->
    <section class="ese-single-hero relative overflow-hidden bg-[#f6f8f7] pt-20 pb-10">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <!-- Mobile background (unchanged) -->
            <div class="ese-single-hero-mobile-only absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="ese-single-hero-mobile-only light-dot-grid absolute inset-0 opacity-50"></div>

            <!-- Desktop localized fading square grid + subtle emerald glow -->
            <div class="ese-single-hero-desktop-only absolute inset-0" style="background-image:linear-gradient(to right, rgba(5,150,105,0.075) 1px, transparent 1px), linear-gradient(to bottom, rgba(5,150,105,0.075) 1px, transparent 1px); background-size:38px 38px; -webkit-mask-image:radial-gradient(ellipse 52% 68% at 74% 18%, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.28) 45%, transparent 78%); mask-image:radial-gradient(ellipse 52% 68% at 74% 18%, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.28) 45%, transparent 78%);"></div>
            <div class="ese-single-hero-desktop-only absolute inset-0" style="background-image:radial-gradient(620px 320px at 78% 0%, rgba(16,185,129,0.09), transparent 65%)"></div>
        </div>

        <div class="ese-single-hero-container relative z-10 mx-auto max-w-4xl px-5">
            <!-- Breadcrumbs (standard across all pages) -->
            <?php
            $bcItems = [
                ['label' => __('وبلاگ و مقالات', 'erfansanat'), 'url' => $blogUrl],
            ];
            if ($primaryCat) {
                $catLink = get_category_link($primaryCat);
                if (!is_wp_error($catLink)) {
                    $bcItems[] = ['label' => $primaryCat->name, 'url' => $catLink];
                }
            }
            $bcItems[] = ['label' => $postTitle];
            get_template_part('template-parts/common/breadcrumb', null, ['items' => $bcItems]);
            ?>

            <!-- Desktop Split Hero / Mobile Stacked Hero -->
            <div class="ese-single-hero-grid mt-6">
                <!-- Right Column on Desktop (Title, Excerpt & Desktop Meta) -->
                <div class="ese-single-hero-content <?php echo has_post_thumbnail() ? '' : 'is-full'; ?>">
                    <h1 class="ese-single-hero-title text-2xl font-black leading-tight text-slate-900 sm:text-3xl">
                        <?php the_title(); ?>
                    </h1>

                    <?php if ($heroExcerpt !== '') : ?>
                        <p class="ese-single-hero-desktop-only ese-single-hero-excerpt">
                            <?php echo esc_html($heroExcerpt); ?>
                        </p>
                    <?php endif; ?>

                    <!-- Desktop Clean Single-Row Meta Bar -->
                    <div class="ese-single-hero-desktop-only ese-single-hero-meta-desktop">
                        <span class="inline-flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <span><?php echo esc_html($postDate); ?></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span><?php printf(esc_html__('زمان مطالعه: %s دقیقه', 'erfansanat'), esc_html($faReadMin)); ?></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 tabular-nums">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <span><?php printf(esc_html__('%s بازدید', 'erfansanat'), esc_html($faViews)); ?></span>
                        </span>
                    </div>
                </div>

                <!-- Featured Image (Left Column on Desktop, Stacked on Mobile) -->
                <?php if (has_post_thumbnail()) : ?>
                    <div class="ese-single-hero-media mt-7">
                        <div class="ese-single-hero-img-frame overflow-hidden rounded-3xl border border-slate-200/80 shadow-md">
                            <?php the_post_thumbnail('full', ['class' => 'w-full object-cover max-h-[480px]']); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mobile Article Meta Bar (unchanged on mobile, hidden on desktop) -->
            <div class="ese-single-hero-mobile-only mt-5 grid grid-cols-2 gap-2.5 rounded-2xl border border-emerald-100/90 bg-white/95 p-3 shadow-xs backdrop-blur-sm sm:grid-cols-4 sm:p-3.5">
                <?php if ($primaryCat) : ?>
                    <span class="inline-flex items-center justify-center rounded-xl border border-emerald-200/80 bg-emerald-50 px-3 py-2 text-center text-xs font-extrabold text-emerald-800">
                        <?php echo esc_html($primaryCat->name); ?>
                    </span>
                <?php endif; ?>

                <span class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-[11.5px] font-bold text-slate-600 sm:text-xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <span class="truncate"><?php echo esc_html($postDate); ?></span>
                </span>

                <span class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-[11.5px] font-bold text-slate-600 sm:text-xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span class="truncate"><?php printf(esc_html__('زمان مطالعه: %s دقیقه', 'erfansanat'), esc_html($faReadMin)); ?></span>
                </span>

                <span class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-[11.5px] font-bold text-slate-600 tabular-nums sm:text-xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    <span class="truncate"><?php printf(esc_html__('%s بازدید', 'erfansanat'), esc_html($faViews)); ?></span>
                </span>
            </div>
        </div>
    </section>

    <!-- Section 2: Article Body, TOC & Sidebar -->
    <section class="mx-auto max-w-[1300px] px-5 py-12 lg:px-8 lg:py-16">
        <div class="ese-single-body-grid grid gap-10 lg:grid-cols-12">

            <!-- Main Content Column (Col 8) -->
            <article class="space-y-8 lg:col-span-8">

                <!-- Table of Contents (TOC) -->
                <?php if ((!function_exists('es_is_on') || es_is_on('single_toc_enabled', true)) && !empty($tocItems)) : ?>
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

                <?php if (!function_exists('es_is_on') || es_is_on('single_share_enabled', true)) : ?>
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
                <?php endif; ?>

                <!-- Comments -->
                <?php
                if (comments_open() || get_comments_number()) {
                    comments_template();
                }
                ?>

            </article>

            <!-- Sidebar (Col 4) -->
            <?php
            $ctaEnabled = function_exists('es_is_on') ? es_is_on('single_cta_enabled', true) : true;
            if ($ctaEnabled) :
                $ctaBadge      = function_exists('es_opt') ? (string) es_opt('single_cta_badge', 'پشتیبانی مهندسی و فروش') : 'پشتیبانی مهندسی و فروش';
                $ctaTitle      = function_exists('es_opt') ? (string) es_opt('single_cta_title', 'نیاز به مشاوره تخصصی نورپردازی دارید؟') : 'نیاز به مشاوره تخصصی نورپردازی دارید؟';
                $ctaDesc       = function_exists('es_opt') ? (string) es_opt('single_cta_desc', 'کارشناسان فنی عرفان صنعت آماده محاسبه لوکس نوری، انتخاب تجهیزات مناسب و ارائه پیش‌فاکتور رسمی برای پروژه شما هستند.') : 'کارشناسان فنی عرفان صنعت آماده محاسبه لوکس نوری، انتخاب تجهیزات مناسب و ارائه پیش‌فاکتور رسمی برای پروژه شما هستند.';
                $ctaHighlights = function_exists('es_opt') ? (string) es_opt('single_cta_highlights', "طراحی و مشاوره فنی رایگان پیش از خرید\nضمانت ۲۴ ماهه تعویض و خدمات پس از فروش\nارسال مستقیم از کارخانه به سراسر کشور") : "طراحی و مشاوره فنی رایگان پیش از خرید\nضمانت ۲۴ ماهه تعویض و خدمات پس از فروش\nارسال مستقیم از کارخانه به سراسر کشور";
                $ctaPhoneRaw   = function_exists('es_opt') ? trim((string) es_opt('single_cta_phone', '')) : '';
                $ctaPhoneShow  = $ctaPhoneRaw !== '' ? $ctaPhoneRaw : $phoneFactory;
                $ctaPhoneClean = function_exists('es_clean_phone') ? es_clean_phone($ctaPhoneShow) : $phoneClean;
                $ctaPhoneLabel = function_exists('es_opt') ? (string) es_opt('single_cta_phone_label', 'تماس مستقیم:') : 'تماس مستقیم:';
                $ctaBtnText    = function_exists('es_opt') ? (string) es_opt('single_cta_btn_text', 'ثبت درخواست مشاوره رایگان') : 'ثبت درخواست مشاوره رایگان';
                $ctaBtnUrlRaw  = function_exists('es_opt') ? trim((string) es_opt('single_cta_btn_url', '/contact/')) : '/contact/';
                if ($ctaBtnUrlRaw === '' || $ctaBtnUrlRaw === '/contact/') {
                    $ctaBtnUrl = es_get_page_url('contact');
                } else {
                    $ctaBtnUrl = function_exists('es_resolve_url') ? es_resolve_url($ctaBtnUrlRaw, es_get_page_url('contact')) : $ctaBtnUrlRaw;
                }
                $highlightLines = array_values(array_filter(array_map('trim', (array) preg_split('/\r\n|\r|\n/', $ctaHighlights))));
            ?>
            <aside class="space-y-6 lg:col-span-4">
                <div class="sticky top-28 space-y-6">
                    <!-- Technical Consultation Box -->
                    <div class="es-single-cta-card relative overflow-hidden rounded-[2rem] border border-emerald-200/80 bg-white shadow-[0_28px_60px_-28px_rgba(0,80,40,0.22)]" style="background-color: var(--es-card-bg, #ffffff);">
                        <div aria-hidden="true" class="es-cta-gradient-bar"></div>
                        <div class="p-6 space-y-5">
                            <?php if ($ctaBadge !== '') : ?>
                                <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-extrabold text-emerald-800">
                                    <span class="relative flex h-2 w-2">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-75"></span>
                                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-600"></span>
                                    </span>
                                    <span><?php echo esc_html($ctaBadge); ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="space-y-2">
                                <h2 class="text-[17px] font-black leading-8 text-slate-900">
                                    <?php echo esc_html($ctaTitle); ?>
                                </h2>
                                <?php if ($ctaDesc !== '') : ?>
                                    <p class="text-[13px] leading-7 text-slate-600">
                                        <?php echo esc_html($ctaDesc); ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($highlightLines)) : ?>
                                <ul class="flex flex-col gap-2.5 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                                    <?php foreach ($highlightLines as $hlLine) : ?>
                                        <li class="flex items-start gap-2.5 text-xs font-semibold leading-6 text-slate-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="mt-1 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true">
                                                <path d="M20 6 9 17l-5-5"></path>
                                            </svg>
                                            <span><?php echo esc_html($hlLine); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <div class="flex flex-col gap-2.5 pt-1">
                                <?php if ($ctaPhoneClean !== '') : ?>
                                    <a href="tel:<?php echo esc_attr($ctaPhoneClean); ?>" class="flex w-full items-center justify-center gap-2 rounded-full bg-emerald-700 px-5 py-3.5 text-sm font-black text-white shadow-[0_16px_40px_-12px_rgba(0,125,45,0.45)] transition-all hover:bg-emerald-800">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0" aria-hidden="true">
                                            <path d="M13 2a9 9 0 0 1 9 9"></path>
                                            <path d="M13 6a5 5 0 0 1 5 5"></path>
                                            <path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path>
                                        </svg>
                                        <?php if ($ctaPhoneLabel !== '') : ?>
                                            <span><?php echo esc_html($ctaPhoneLabel); ?></span>
                                        <?php endif; ?>
                                        <span dir="ltr"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($ctaPhoneShow) : $ctaPhoneShow); ?></span>
                                    </a>
                                <?php endif; ?>

                                <?php if ($ctaBtnText !== '') : ?>
                                    <a href="<?php echo esc_url($ctaBtnUrl); ?>" class="flex w-full items-center justify-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-5 py-3 text-[13px] font-extrabold text-emerald-800 transition-colors hover:bg-emerald-100">
                                        <span><?php echo esc_html($ctaBtnText); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0" aria-hidden="true">
                                            <path d="M7 17V7h10"></path>
                                            <path d="M17 17 7 7"></path>
                                        </svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
            <?php endif; ?>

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

    if ((!function_exists('es_is_on') || es_is_on('single_related_enabled', true)) && $relPosts->have_posts()) :
    ?>
        <section class="border-t border-emerald-100 bg-white py-14 lg:py-16">
            <div class="mx-auto max-w-7xl px-5 lg:px-8">
                <div class="mb-8 flex items-center justify-between">
                    <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl"><?php echo esc_html(function_exists('es_opt') ? es_opt('single_related_title', __('مقالات مرتبط و پیشنهادی', 'erfansanat')) : __('مقالات مرتبط و پیشنهادی', 'erfansanat')); ?></h2>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <?php
                    $singleRelPostStyle = function_exists('es_resolve_card_style')
                        ? es_resolve_card_style('single_related_post_card_style', 'post_card_style', 'classic')
                        : 'classic';
                    while ($relPosts->have_posts()) :
                        $relPosts->the_post();
                        get_template_part('template-parts/cards/card-post', null, ['style' => $singleRelPostStyle]);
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

endif;

get_footer();
