<?php
/**
 * Blog Index Template (home.php) - Native modular blog archive.
 * with 3-post auto-playing hero slider and reference pagination bar.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('archive')) :

global $wp_query;

$categories   = get_categories(['hide_empty' => true]);
$blogUrl      = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
$totalPosts   = (int) ($wp_query->found_posts ?? 0);
$faTotalPosts = function_exists('es_fa_num') ? es_fa_num($totalPosts) : (string) $totalPosts;
$currentPage  = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
$totalPages   = max(1, (int) ($wp_query->max_num_pages ?? 1));
$faCurPage    = function_exists('es_fa_num') ? es_fa_num($currentPage) : (string) $currentPage;
$faTotalPages = function_exists('es_fa_num') ? es_fa_num($totalPages) : (string) $totalPages;

// Collect up to 3 featured slides strictly on page 1 when there are extra posts for the grid below
$showBlogHero  = !function_exists('es_is_on') || es_is_on('blog_archive_hero_enabled', true);
$heroSlides    = [];
$heroSlideIds  = [];
if ($showBlogHero && !is_paged() && !empty($wp_query->posts) && is_array($wp_query->posts)) {
    foreach ($wp_query->posts as $candidate) {
        if ($candidate instanceof WP_Post) {
            $heroSlides[]   = $candidate;
            $heroSlideIds[] = (int) $candidate->ID;
            if (count($heroSlides) >= 3) {
                break;
            }
        }
    }
}
$slideCount        = count($heroSlides);
$pagePostsCount    = (isset($wp_query->posts) && is_array($wp_query->posts)) ? count($wp_query->posts) : 0;
$skipSliderInGrid  = ($slideCount > 0 && $pagePostsCount > $slideCount && !is_paged());
?>

<main id="main-content" class="min-h-screen bg-[#f8faf9]">

    <?php if ($showBlogHero && !is_paged()) : ?>
    <!-- Section 1: Hero Banner & 3-Post Auto-Slider -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 lg:pt-36">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 520px at 50% -10%, rgba(0,177,64,0.10), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
            <div class="absolute -left-40 top-1/4 h-96 w-96 rounded-full bg-emerald-200/45 blur-[110px]"></div>
            <div class="absolute -right-32 bottom-0 h-80 w-80 rounded-full bg-teal-100/65 blur-[110px]"></div>
            <div class="absolute left-[8%] top-0 h-full w-px bg-gradient-to-b from-transparent via-emerald-300/25 to-transparent"></div>
            <div class="absolute right-[12%] top-0 h-full w-px bg-gradient-to-b from-transparent via-teal-300/20 to-transparent"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <!-- Breadcrumb -->
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('وبلاگ', 'erfansanat')]]]); ?>

            <div class="grid items-center gap-12 pb-16 pt-10 lg:grid-cols-[1.05fr_0.95fr] lg:gap-14 lg:pb-20 lg:pt-12">
                <!-- Hero Right Column -->
                <div>
                    <div class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-emerald-200 bg-white py-1.5 pl-5 pr-1.5 shadow-sm">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-emerald-700 text-white shadow-[0_0_20px_rgba(0,125,45,0.35)]">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-newspaper h-4 w-4" aria-hidden="true">
                                <path d="M15 18h-5"></path>
                                <path d="M18 14h-8"></path>
                                <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0v-9a2 2 0 0 1 2-2h2"></path>
                                <rect width="8" height="4" x="10" y="6" rx="1"></rect>
                            </svg>
                        </span>
                        <span class="text-[13px] font-extrabold text-emerald-800">
                            <?php
                            $blogKicker = function_exists('es_opt') ? es_opt('blog_archive_kicker') : 'مجله تخصصی روشنایی و نورپردازی شهری';
                            echo $blogKicker !== '' ? esc_html($blogKicker) : sprintf(esc_html__('مجله فنی و آموزشی عرفان صنعت · %s مقاله', 'erfansanat'), esc_html($faTotalPosts));
                            ?>
                        </span>
                    </div>

                    <h1 class="text-[2.5rem] font-black leading-[1.25] tracking-[-0.015em] text-slate-950 sm:text-[3.3rem] lg:text-[3.8rem] lg:leading-[1.18]">
                        <?php
                        $blogTitle = function_exists('es_opt') ? es_opt('blog_archive_title') : 'وبلاگ و مقالات تخصصی عرفان صنعت';
                        if ($blogTitle !== '') :
                            echo wp_kses_post($blogTitle);
                        else :
                        ?>
                        <?php esc_html_e('اخبار و مقالات', 'erfansanat'); ?><br/>
                        <span class="bg-gradient-to-l from-emerald-800 via-emerald-600 to-teal-700 bg-clip-text text-transparent"><?php esc_html_e('نورپردازی شهری', 'erfansanat'); ?></span>
                        <?php endif; ?>
                    </h1>

                    <p class="mt-6 max-w-[34rem] text-[15.5px] font-medium leading-9 text-slate-600">
                        <?php echo esc_html(function_exists('es_opt') ? (es_opt('blog_archive_desc') ?: __('مقالات تخصصی، راهنماهای خرید، اخبار و رویدادها و دانش فنی صنعت روشنایی شهری و صنعتی؛ نوشته‌شده توسط کارشناسان فنی شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat')) : __('مقالات تخصصی، راهنماهای خرید، اخبار و رویدادها و دانش فنی صنعت روشنایی شهری و صنعتی؛ نوشته‌شده توسط کارشناسان فنی شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat')); ?>
                    </p>

                    <!-- Blog Search -->
                    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative mt-8 max-w-[30rem]">
                        <input type="hidden" name="post_type" value="post" />
                        <label for="es-blog-search" class="sr-only"><?php esc_html_e('جستجو در مقالات', 'erfansanat'); ?></label>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none absolute right-5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" aria-hidden="true">
                            <path d="m21 21-4.34-4.34"></path>
                            <circle cx="11" cy="11" r="8"></circle>
                        </svg>
                        <input id="es-blog-search" type="search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" placeholder="<?php esc_attr_e('جستجو در مقالات… (مثلاً تونل نوری، والواشر)', 'erfansanat'); ?>" class="w-full rounded-2xl border border-emerald-200 bg-white py-4 pl-5 pr-13 text-[14px] font-medium text-slate-800 shadow-[0_18px_40px_-22px_rgba(0,80,40,0.18)] outline-none transition-all placeholder:text-slate-500 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/15" />
                    </form>

                    <!-- Hero Category Pills -->
                    <?php if ((!function_exists('es_is_on') || es_is_on('blog_archive_cats_enabled', true)) && !empty($categories) && !is_wp_error($categories)) : ?>
                        <div class="mt-5 flex flex-wrap gap-2">
                            <a href="<?php echo esc_url($blogUrl); ?>" class="rounded-xl px-4 py-2.5 text-[12.5px] font-bold transition-all bg-emerald-700 text-white shadow-md shadow-emerald-700/25">
                                <?php esc_html_e('همه', 'erfansanat'); ?>
                            </a>
                            <?php foreach ($categories as $cat) : ?>
                                <a href="<?php echo esc_url(get_category_link($cat)); ?>" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-bold text-slate-600 transition-all hover:border-emerald-400 hover:text-emerald-700">
                                    <?php echo esc_html($cat->name); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Hero Left Column: 3-Post Auto-Playing Slider -->
                <?php if ($slideCount > 0) : ?>
                    <div class="relative mx-auto w-full max-w-[30rem]" data-blog-hero-slider="true" aria-roledescription="carousel" aria-label="<?php esc_attr_e('اسلایدر مقالات منتخب', 'erfansanat'); ?>">
                        <div aria-hidden="true" class="absolute left-1/2 top-1/2 h-[70%] w-[70%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-200/50 blur-[80px]"></div>

                        <div class="relative overflow-hidden rounded-[2.5rem] border border-emerald-100 bg-white p-2 shadow-[0_36px_80px_-30px_rgba(0,80,40,0.28)]">
                            <div class="relative h-[24rem] w-full overflow-hidden rounded-[2rem] bg-slate-900 sm:h-[27rem]">
                                <!-- Top-Right Badge -->
                                <span class="pointer-events-none absolute right-5 top-5 z-20 rounded-full bg-emerald-700 px-4 py-1.5 text-[11.5px] font-black text-white shadow-lg">
                                    ★ <?php esc_html_e('منتخب سردبیر', 'erfansanat'); ?>
                                </span>

                                <!-- Top-Left Prev/Next Arrows & Slide Counter -->
                                <?php if ($slideCount > 1) : ?>
                                    <div class="absolute left-4 top-4 z-20 flex items-center gap-1.5">
                                        <button type="button" data-hero-prev="true" aria-label="<?php esc_attr_e('مقاله قبلی', 'erfansanat'); ?>" class="grid h-8 w-8 place-items-center rounded-full border border-white/30 bg-white/95 text-slate-800 shadow-md backdrop-blur-md transition-colors hover:bg-emerald-600 hover:text-white cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                                        </button>
                                        <button type="button" data-hero-next="true" aria-label="<?php esc_attr_e('مقاله بعدی', 'erfansanat'); ?>" class="grid h-8 w-8 place-items-center rounded-full border border-white/30 bg-white/95 text-slate-800 shadow-md backdrop-blur-md transition-colors hover:bg-emerald-600 hover:text-white cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                                        </button>
                                    </div>
                                <?php endif; ?>

                                <!-- Slides -->
                                <?php
                                $transparentPx = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
                                foreach ($heroSlides as $sIdx => $slidePost) :
                                    $fId      = $slidePost->ID;
                                    $fTitle   = get_the_title($fId);
                                    $fUrl     = get_permalink($fId);
                                    $fImg     = get_the_post_thumbnail_url($fId, 'large') ?: es_asset('images/light-tunnel.webp');
                                    $fCats    = get_the_category($fId);
                                    $fCatName = (!empty($fCats) && !is_wp_error($fCats)) ? $fCats[0]->name : __('مجله علمی', 'erfansanat');
                                    $fPlain   = trim(wp_strip_all_tags((string) $slidePost->post_content));
                                    $fMins    = max(1, (int) ceil(mb_strlen($fPlain, 'UTF-8') / 700));
                                    $fFaMins  = function_exists('es_fa_num') ? es_fa_num($fMins) : (string) $fMins;
                                    $isActive = ($sIdx === 0);
                                    // FE-14: reserve the slide's space and give the LCP slide a srcset.
                                    $fThumbId   = (int) get_post_thumbnail_id($fId);
                                    $fSizeAttrs = '';
                                    $fSrcset    = '';
                                    $fSizes     = '';
                                    if ($fThumbId > 0 && function_exists('wp_get_attachment_image_src')) {
                                        $fSrcData = wp_get_attachment_image_src($fThumbId, 'large');
                                        if (is_array($fSrcData) && (int) ($fSrcData[1] ?? 0) > 0 && (int) ($fSrcData[2] ?? 0) > 0) {
                                            $fSizeAttrs = ' width="' . (int) $fSrcData[1] . '" height="' . (int) $fSrcData[2] . '"';
                                        }
                                        $fSrcset = function_exists('wp_get_attachment_image_srcset') ? (string) wp_get_attachment_image_srcset($fThumbId, 'large') : '';
                                        $fSizes  = function_exists('wp_get_attachment_image_sizes') ? (string) wp_get_attachment_image_sizes($fThumbId, 'large') : '';
                                    }
                                    if ($fSizeAttrs === '' && function_exists('es_image_size_attributes')) {
                                        $fSizeAttrs = es_image_size_attributes((string) $fImg);
                                    }
                                ?>
                                    <a href="<?php echo esc_url($fUrl); ?>"
                                       data-hero-slide="<?php echo esc_attr((string) $sIdx); ?>"
                                       aria-hidden="<?php echo $isActive ? 'false' : 'true'; ?>"
                                       <?php echo $isActive ? '' : 'tabindex="-1"'; ?>
                                       class="group absolute inset-0 block h-full w-full transition-opacity duration-700 <?php echo $isActive ? 'opacity-100 z-10' : 'opacity-0 pointer-events-none z-0'; ?>">
                                        <img src="<?php echo $isActive ? esc_url($fImg) : $transparentPx; ?>"<?php echo $isActive ? '' : ' data-src="' . esc_url($fImg) . '"'; ?><?php echo $fSizeAttrs; ?><?php if ($isActive && $fSrcset !== '') : ?> srcset="<?php echo esc_attr($fSrcset); ?>"<?php if ($fSizes !== '') : ?> sizes="<?php echo esc_attr($fSizes); ?>"<?php endif; ?><?php endif; ?> alt="<?php echo esc_attr($fTitle); ?>" class="h-full w-full object-cover transition-transform duration-[1.4s] group-hover:scale-105" loading="<?php echo $isActive ? 'eager' : 'lazy'; ?>" <?php echo $isActive ? 'fetchpriority="high" decoding="sync"' : 'decoding="async"'; ?> <?php echo function_exists('es_image_size_attributes') ? es_image_size_attributes((string) $fImg) : ''; ?> />
                                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-transparent"></div>

                                        <div class="absolute inset-x-0 bottom-0 p-6">
                                            <div class="mb-2.5 flex items-center gap-3 text-[11.5px] font-bold text-emerald-200">
                                                <span><?php echo esc_html($fCatName); ?></span>
                                                <span class="h-1 w-1 rounded-full bg-white/50"></span>
                                                <span class="flex items-center gap-1">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock-3 h-3 w-3" aria-hidden="true"><path d="M12 6v6h4"></path><circle cx="12" cy="12" r="10"></circle></svg>
                                                    <?php printf(esc_html__('%s دقیقه مطالعه', 'erfansanat'), esc_html($fFaMins)); ?>
                                                </span>
                                            </div>
                                            <p class="line-clamp-2 text-[19px] font-black leading-8 text-white [text-shadow:0_2px_14px_rgba(0,0,0,0.6)]">
                                                <?php echo esc_html($fTitle); ?>
                                            </p>
                                            <div class="mt-3 flex items-center justify-between gap-3">
                                                <span class="inline-flex items-center gap-2 rounded-full bg-white/95 px-4 py-2 text-[12.5px] font-extrabold text-emerald-900 shadow-sm transition-colors group-hover:bg-emerald-600 group-hover:text-white">
                                                    <?php esc_html_e('مطالعه مقاله', 'erfansanat'); ?>
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>

                                <!-- Bottom-Left Dots Indicator -->
                                <?php if ($slideCount > 1) : ?>
                                    <div class="absolute bottom-7 left-6 z-20 flex items-center gap-1.5">
                                        <?php for ($d = 0; $d < $slideCount; $d++) :
                                            $faSlideNum = function_exists('es_fa_num') ? es_fa_num($d + 1) : (string) ($d + 1);
                                        ?>
                                            <button type="button"
                                                    data-hero-dot="<?php echo esc_attr((string) $d); ?>"
                                                    aria-label="<?php echo esc_attr(sprintf(__('اسلاید %s', 'erfansanat'), $faSlideNum)); ?>"
                                                    class="h-2 rounded-full transition-all cursor-pointer <?php echo $d === 0 ? 'w-7 bg-emerald-400' : 'w-2 bg-white/50'; ?>"></button>
                                        <?php endfor; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div aria-hidden="true" class="relative z-10 -mb-px h-10 rounded-t-[2.5rem] bg-white sm:h-12"></div>
    </section>
    <?php endif; ?>

    <!-- Section 2: Articles Grid -->
    <section id="articles" class="bg-white <?php echo ($showBlogHero && !is_paged()) ? 'py-14 lg:py-16' : 'pt-28 pb-14 lg:pt-36 lg:pb-16'; ?>">
        <div class="mx-auto max-w-7xl scroll-mt-24 px-5 lg:px-8">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <?php $articlesHeadingTag = (!$showBlogHero || is_paged()) ? 'h1' : 'h2'; ?>
                    <<?php echo $articlesHeadingTag; ?> class="text-2xl font-extrabold text-slate-900"><?php esc_html_e('آخرین مقالات و اخبار', 'erfansanat'); ?></<?php echo $articlesHeadingTag; ?>>
                    <p class="mt-2 text-[13.5px] font-medium text-slate-500">
                        <span><?php echo esc_html($faTotalPosts); ?></span> <?php esc_html_e('مقاله', 'erfansanat'); ?>
                    </p>
                </div>

                <?php if (!$showBlogHero && (!function_exists('es_is_on') || es_is_on('blog_archive_cats_enabled', true)) && !empty($categories) && !is_wp_error($categories)) : ?>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="flex items-center gap-1.5 text-[12px] font-extrabold text-slate-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-layers h-4 w-4 text-emerald-700" aria-hidden="true">
                                <path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"></path>
                                <path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"></path>
                                <path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"></path>
                            </svg>
                            <span><?php esc_html_e('آرشیو دسته‌بندی‌ها:', 'erfansanat'); ?></span>
                        </span>
                        <a href="<?php echo esc_url($blogUrl); ?>" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-[12px] font-bold text-white transition-colors">
                            <?php esc_html_e('همه مطالب', 'erfansanat'); ?>
                        </a>
                        <?php foreach ($categories as $cat) : ?>
                            <a href="<?php echo esc_url(get_category_link($cat)); ?>" class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-[12px] font-bold text-slate-700 transition-colors hover:border-emerald-300 hover:bg-emerald-50/50">
                                <?php echo esc_html($cat->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Posts Grid -->
            <?php if (have_posts()) : ?>
                <?php
                $blogArchiveCardStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('blog_archive_card_style', 'post_card_style', 'classic')
                    : 'classic';
                $blogArchiveLayout = function_exists('es_opt') ? (string) es_opt('blog_archive_layout', 'grid') : 'grid';
                $blogArchiveCols   = function_exists('es_opt') ? (int) es_opt('blog_archive_columns', 3) : 3;
                $blogArchiveClasses = function_exists('es_blog_layout_classes')
                    ? es_blog_layout_classes($blogArchiveLayout, $blogArchiveCols, 'archive')
                    : 'ese-blog-layout ese-blog-layout--grid ese-blog-cols-3';
                ?>
                <div class="<?php echo esc_attr($blogArchiveClasses); ?>">
                    <?php
                    $postIdx = 0;
                    while (have_posts()) :
                        the_post();
                        if ($skipSliderInGrid && in_array((int) get_the_ID(), $heroSlideIds, true)) {
                            continue;
                        }
                        $isFeatured = ($blogArchiveLayout === 'magazine' && $postIdx === 0);
                        echo '<div class="ese-blog-item' . ($isFeatured ? ' ese-blog-item--featured' : '') . '">';
                        get_template_part('template-parts/cards/card-post', null, [
                            'style'    => $blogArchiveCardStyle,
                            'featured' => $isFeatured,
                        ]);
                        echo '</div>';
                        $postIdx++;
                    endwhile;
                    ?>
                </div>

                <!-- Reference Pagination Bar (Clean, Persian Digits, Zero Nested .nav-links Collision) -->
                <?php if ($totalPages > 1) : ?>
                    <nav aria-label="<?php esc_attr_e('صفحه‌بندی مقالات', 'erfansanat'); ?>" data-pagination-root="blog" class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/90 bg-slate-50/70 px-5 py-4">
                        <div class="text-[12.5px] font-bold text-slate-600">
                            <?php
                            printf(
                                /* translators: 1: current page, 2: total pages */
                                wp_kses_post(__('صفحه <span class="font-black text-emerald-800">%1$s</span> از <span class="font-black text-slate-900">%2$s</span>', 'erfansanat')),
                                esc_html($faCurPage),
                                esc_html($faTotalPages)
                            );
                            ?>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5" data-pagination-buttons="true">
                            <!-- Prev Button -->
                            <?php if ($currentPage > 1) : ?>
                                <a href="<?php echo esc_url(get_pagenum_link($currentPage - 1)); ?>" rel="prev" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-bold text-slate-700 transition-colors hover:border-emerald-300 hover:bg-emerald-50">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                                    <span><?php esc_html_e('قبلی', 'erfansanat'); ?></span>
                                </a>
                            <?php else : ?>
                                <span aria-disabled="true" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-bold text-slate-700 opacity-40">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                                    <span><?php esc_html_e('قبلی', 'erfansanat'); ?></span>
                                </span>
                            <?php endif; ?>

                            <!-- Numbered Page Buttons (with smart window & Persian digits) -->
                            <?php
                            $pagesToShow = [];
                            for ($p = 1; $p <= $totalPages; $p++) {
                                if ($p === 1 || $p === $totalPages || abs($p - $currentPage) <= 2) {
                                    $pagesToShow[] = $p;
                                }
                            }
                            $prevPrinted = 0;
                            foreach ($pagesToShow as $p) :
                                if ($prevPrinted > 0 && $p - $prevPrinted > 1) :
                            ?>
                                    <span class="px-1.5 text-xs font-bold text-slate-500">…</span>
                            <?php
                                endif;
                                $prevPrinted = $p;
                                $faP = function_exists('es_fa_num') ? es_fa_num($p) : (string) $p;
                                if ($p === $currentPage) :
                            ?>
                                    <span aria-current="page" class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-700 text-[13px] font-black text-white shadow-sm shadow-emerald-700/25">
                                        <?php echo esc_html($faP); ?>
                                    </span>
                                <?php else : ?>
                                    <a href="<?php echo esc_url(get_pagenum_link($p)); ?>" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 bg-white text-[13px] font-black text-slate-700 transition-all hover:border-emerald-300 hover:text-emerald-800">
                                        <?php echo esc_html($faP); ?>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>

                            <!-- Next Button -->
                            <?php if ($currentPage < $totalPages) : ?>
                                <a href="<?php echo esc_url(get_pagenum_link($currentPage + 1)); ?>" rel="next" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-bold text-slate-700 transition-colors hover:border-emerald-300 hover:bg-emerald-50">
                                    <span><?php esc_html_e('بعدی', 'erfansanat'); ?></span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                                </a>
                            <?php else : ?>
                                <span aria-disabled="true" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-bold text-slate-700 opacity-40">
                                    <span><?php esc_html_e('بعدی', 'erfansanat'); ?></span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                                </span>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>

            <?php else : ?>
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 py-16 text-center">
                    <p class="text-[14px] font-bold text-slate-500"><?php esc_html_e('هنوز مقاله‌ای در این بخش منتشر نشده است.', 'erfansanat'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </section>

</main>

<?php
endif;
get_footer();
