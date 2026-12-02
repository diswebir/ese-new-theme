<?php
/**
 * Single Project Template (CPT projects).
 * Faithfully matches the reference design (projects/<slug>.html / artam-tree-midan.html).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('single')) :

while (have_posts()) :
    the_post();

    $projectId = get_the_ID();

    // Increment view counter (skip Elementor edit/preview/admin)
    $currentViews = (int) get_post_meta($projectId, 'number2-viewc', true);
    if ($currentViews === 0) {
        $currentViews = (int) get_post_meta($projectId, 'number-viewc', true);
    }
    if (!is_admin() && !is_preview() && (!function_exists('es_is_elementor_edit_or_preview') || !es_is_elementor_edit_or_preview())) {
        update_post_meta($projectId, 'number2-viewc', $currentViews + 1);
    }

    if (function_exists('es_is_built_with_elementor') && es_is_built_with_elementor((int) $projectId)) :
        $esTopClearance = (!function_exists('is_page_template') || (!is_page_template('elementor_header_footer') && !is_page_template('elementor_canvas')))
            && (!function_exists('es_elementor_has_location') || !es_elementor_has_location('header'))
            && (!function_exists('es_opt') || es_opt('header_sticky_mode', 'fixed') !== 'static')
            ? ' pt-20 md:pt-28'
            : '';
        ?>
        <main id="main-content" class="min-h-screen<?php echo esc_attr($esTopClearance); ?>">
            <?php the_content(); ?>
        </main>
        <?php
        continue;
    endif;

    // Taxonomies
    $cityTerms = get_the_terms($projectId, 'city');
    $cityObj   = (!empty($cityTerms) && !is_wp_error($cityTerms)) ? $cityTerms[0] : null;
    $cityName  = $cityObj ? $cityObj->name : 'اصفهان';

    $typeTerms = get_the_terms($projectId, 'project_type');
    $typeObj   = (!empty($typeTerms) && !is_wp_error($typeTerms)) ? $typeTerms[0] : null;
    $typeName  = $typeObj ? $typeObj->name : 'المان نوری';

    // Metadata
    $finishYear = get_post_meta($projectId, 'finish-pro-time', true);
    if (empty($finishYear)) {
        $finishYear = get_the_date('Y');
    }

    $client = get_post_meta($projectId, 'project_client', true);
    if (empty($client)) {
        $client = get_post_meta($projectId, 'client', true) ?: 'سازمان زیباسازی و شهرداری';
    }

    $duration = get_post_meta($projectId, 'project_duration', true);
    if (empty($duration)) {
        $duration = get_post_meta($projectId, 'duration', true) ?: '۲ الی ۳ هفته';
    }

    // Lead excerpt
    $leadText = trim((string) get_the_excerpt());
    if (empty($leadText)) {
        $leadText = wp_trim_words(strip_shortcodes(get_the_content()), 32, '...');
    }
    if (empty($leadText)) {
        $leadText = sprintf(
            __('پروژه نورپردازی و طراحی المان اختصاصی %s در %s توسط تیم مهندسی شرکت دانش‌بنیان عرفان صنعت اصفهان با بالاترین استانداردهای صنعتی و کیفی به اجرا درآمد.', 'erfansanat'),
            get_the_title(),
            $cityName
        );
    }

    // Collect gallery images
    $galleryUrls = [];
    $thumbId = get_post_thumbnail_id($projectId);
    if ($thumbId) {
        $thumbUrl = wp_get_attachment_image_url($thumbId, 'full');
        if ($thumbUrl) {
            $galleryUrls[] = $thumbUrl;
        }
    }

    $galleryKeys = ['second-image', 'three-image', 'foure-image', 'five-image', 'six-image'];
    foreach ($galleryKeys as $key) {
        $val = get_post_meta($projectId, $key, true);
        if (!empty($val)) {
            if (is_numeric($val)) {
                $url = wp_get_attachment_image_url((int) $val, 'full');
                if ($url && !in_array($url, $galleryUrls, true)) {
                    $galleryUrls[] = $url;
                }
            } elseif (is_string($val) && filter_var($val, FILTER_VALIDATE_URL) && !in_array($val, $galleryUrls, true)) {
                $galleryUrls[] = $val;
            }
        }
    }

    if (empty($galleryUrls)) {
        $galleryUrls[] = es_asset('images/project-banner.jpg');
    }
    $mainImgUrl = $galleryUrls[0];

    // Used Products (mortabet_mahsole_2)
    $rawUsedProds = get_post_meta($projectId, 'mortabet_mahsole_2', true);
    $usedProdIds  = [];
    if (!empty($rawUsedProds)) {
        if (class_exists('\ErfanSanat\Theme\Admin\ProductMetaboxes') && method_exists('\ErfanSanat\Theme\Admin\ProductMetaboxes', 'decodeMeta')) {
            $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawUsedProds);
        } else {
            $decoded = is_array($rawUsedProds) ? $rawUsedProds : array_filter(array_map('trim', explode(',', (string) $rawUsedProds)));
        }
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (is_numeric($item) && (int) $item > 0) {
                    $usedProdIds[] = (int) $item;
                } elseif (is_array($item) && isset($item['id']) && (int) $item['id'] > 0) {
                    $usedProdIds[] = (int) $item['id'];
                }
            }
        }
    }
    $usedProdCount = count($usedProdIds);

    // Video meta & options
    $projectVideo = get_post_meta($projectId, 'project_video', true);
    if (empty($projectVideo)) {
        $projectVideo = get_post_meta($projectId, 'video_embed', true);
    }
    $videoEnabled = function_exists('es_is_on') ? es_is_on('spr_video_on', true) : true;
    $videoTitle   = function_exists('es_opt') ? es_opt('spr_video_title', 'مستند ویدیویی اجرای پروژه در شب') : 'مستند ویدیویی اجرای پروژه در شب';

    // Phone & Consultation
    $phoneSales        = function_exists('es_opt') ? es_opt('phone_sales', '031-91091011') : '031-91091011';
    $phoneClean        = function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : preg_replace('/[^0-9+]/', '', $phoneSales);
    $inquiryBtnText    = function_exists('es_opt') ? (es_opt('spr_btn', '') ?: es_opt('project_inquiry_cta', 'مشاوره و استعلام پروژه مشابه')) : 'مشاوره و استعلام پروژه مشابه';
    $specsTableTitle   = function_exists('es_opt') ? es_opt('spr_specs', 'شناسنامه و مشخصات فنی پروژه') : 'شناسنامه و مشخصات فنی پروژه';
    $usedProductsTitle = function_exists('es_opt') ? es_opt('used_products_title', 'محصولات استفاده‌شده در این پروژه') : 'محصولات استفاده‌شده در این پروژه';
?>

<main id="main-content" class="min-h-screen bg-[#f6f8f7] text-slate-800">

    <!-- Section 1: Hero Banner & Breadcrumbs (2-Column Reference Layout) -->
    <section class="relative bg-[#f6f8f7] pb-0 pt-28 lg:pt-32">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="light-dot-grid absolute inset-0 opacity-40"></div>
            <div class="absolute -right-32 -top-24 h-80 w-80 rounded-full bg-emerald-200/45 blur-[110px]"></div>
            <div class="absolute -left-24 top-1/2 h-64 w-64 rounded-full bg-teal-100/40 blur-[100px]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <!-- Breadcrumbs -->
            <?php
            $bcItems = [
                ['label' => __('پروژه‌ها', 'erfansanat'), 'url' => es_get_page_url('projects')],
            ];
            if ($typeObj) {
                $tLink = get_term_link($typeObj);
                if (!is_wp_error($tLink)) {
                    $bcItems[] = ['label' => $typeObj->name, 'url' => $tLink];
                }
            }
            if ($cityObj) {
                $cLink = get_term_link($cityObj);
                if (!is_wp_error($cLink)) {
                    $bcItems[] = ['label' => $cityObj->name, 'url' => $cLink];
                }
            }
            $bcItems[] = ['label' => get_the_title()];
            get_template_part('template-parts/common/breadcrumb', null, ['items' => $bcItems]);
            ?>

            <!-- 2-Column Hero Grid -->
            <div class="grid items-center gap-10 pb-10 pt-8 lg:grid-cols-[1fr_1.05fr] lg:gap-14 lg:pb-12">
                <!-- Col 1: Project Info & CTAs -->
                <div>
                    <div>
                        <a href="<?php echo $typeObj ? esc_url(get_term_link($typeObj)) : '#'; ?>" class="inline-flex items-center gap-2 rounded-full bg-emerald-700 px-4 py-1.5 text-[12.5px] font-black text-white shadow-[0_0_28px_rgba(0,125,45,0.35)] transition-transform hover:scale-105" title="<?php echo esc_attr($typeName); ?>">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-200"></span>
                            <?php echo esc_html($typeName); ?>
                        </a>
                    </div>

                    <h1 class="mt-5 text-[2.15rem] font-black leading-[1.32] tracking-tight text-slate-950 sm:text-[2.5rem] lg:text-[2.75rem]">
                        <?php the_title(); ?>
                    </h1>

                    <p class="mt-4 text-[14.5px] leading-8 text-slate-600 sm:text-[15px] sm:leading-8">
                        <?php echo esc_html($leadText); ?>
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-white px-3.5 py-1 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-emerald-600"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            <span><?php echo esc_html($cityName); ?></span>
                        </span>

                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1 font-mono text-[11.5px] font-bold text-slate-500 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-slate-400"><rect width="18" height="18" x="3" y="4" rx="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                            <span>سال <?php echo esc_html($finishYear); ?></span>
                        </span>

                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1 font-mono text-[11.5px] font-bold text-slate-500 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 text-slate-400"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <span><?php echo (int) $currentViews; ?> بازدید</span>
                        </span>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs sm:text-[13px] font-black text-white shadow-md shadow-emerald-700/25 transition-all hover:from-emerald-800 hover:to-emerald-800 hover:shadow-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            <span><?php echo esc_html($inquiryBtnText); ?></span>
                        </a>

                        <a href="#gallery" class="group inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 text-xs sm:text-[13px] font-extrabold text-slate-700 shadow-2xs transition-all duration-200 hover:border-emerald-400 hover:bg-emerald-50/40 hover:text-emerald-800 hover:shadow-xs hover:-translate-y-0.5 active:translate-y-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-600 transition-transform duration-200 group-hover:scale-110"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"></rect><circle cx="9" cy="9" r="2"></circle><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path></svg>
                            <span><?php esc_html_e('مشاهده گالری و تصاویر', 'erfansanat'); ?></span>
                        </a>
                    </div>
                </div>

                <!-- Col 2: Framed Hero Image with Badge -->
                <div>
                    <div class="group relative overflow-hidden rounded-[2rem] border border-emerald-100/90 bg-slate-900 shadow-[0_20px_50px_-20px_rgba(5,150,105,0.3)]">
                        <div class="aspect-[16/11] w-full overflow-hidden">
                            <img src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105" />
                        </div>
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-transparent"></div>
                        <span class="absolute bottom-4 right-4 rounded-full bg-white/95 px-4 py-1.5 text-[11px] font-black text-emerald-800 shadow-md backdrop-blur">
                            <?php esc_html_e('نمای اجراشده', 'erfansanat'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!function_exists('es_is_on') || es_is_on('spr_stats_enabled', true)) : ?>
        <!-- 4-Column Metric Stat Strip below Hero -->
        <div class="relative z-20 py-8">
            <div class="mx-auto max-w-7xl px-5 lg:px-8">
                <div class="grid grid-cols-2 gap-px overflow-hidden rounded-3xl border border-emerald-100 bg-emerald-100 shadow-[0_24px_50px_-24px_rgba(0,80,40,0.25)] lg:grid-cols-4">
                    <!-- Stat 1: Location -->
                    <div class="flex items-center gap-3.5 bg-white px-5 py-5">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md shadow-emerald-700/25">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="text-[11px] font-bold text-slate-400"><?php esc_html_e('موقعیت پروژه', 'erfansanat'); ?></span>
                            <span class="truncate text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($cityName); ?></span>
                        </span>
                    </div>

                    <!-- Stat 2: Client -->
                    <div class="flex items-center gap-3.5 bg-white px-5 py-5">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md shadow-emerald-700/25">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path><path d="M10 6h4"></path><path d="M10 10h4"></path><path d="M10 14h4"></path><path d="M10 18h4"></path></svg>
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="text-[11px] font-bold text-slate-400"><?php esc_html_e('کارفرما', 'erfansanat'); ?></span>
                            <span class="truncate text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($client); ?></span>
                        </span>
                    </div>

                    <!-- Stat 3: Duration / Type -->
                    <div class="flex items-center gap-3.5 bg-white px-5 py-5">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md shadow-emerald-700/25">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="text-[11px] font-bold text-slate-400"><?php esc_html_e('نوع پروژه و سازه', 'erfansanat'); ?></span>
                            <span class="truncate text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($typeName); ?></span>
                        </span>
                    </div>

                    <!-- Stat 4: Year of Operation -->
                    <div class="flex items-center gap-3.5 bg-white px-5 py-5">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 text-white shadow-md shadow-emerald-700/25">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M8 2v4"></path><path d="M16 2v4"></path><rect width="18" height="18" x="3" y="4" rx="2"></rect><path d="M3 10h18"></path></svg>
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="text-[11px] font-bold text-slate-400"><?php esc_html_e('سال بهره‌برداری', 'erfansanat'); ?></span>
                            <span class="truncate text-[13.5px] font-extrabold text-slate-800">سال <?php echo esc_html($finishYear); ?></span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Section 2: Main Layout (8/4 Grid) -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-start">

            <!-- ================= Col 8: Main Content ================= -->
            <div class="space-y-10 lg:col-span-8">

                <?php if (!function_exists('es_is_on') || es_is_on('spr_gallery_enabled', true)) : ?>
                <!-- 1. Gallery Slider with Expand & Thumbnails (#gallery) -->
                <div id="gallery" class="scroll-mt-28">
                    <div class="group relative overflow-hidden rounded-[1.75rem] border border-emerald-100 shadow-lg bg-slate-900">
                        <img id="es-proj-main-img" src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-72 w-full cursor-zoom-in object-cover sm:h-96 lg:h-[28rem] transition-transform duration-500 hover:scale-105" />
                        
                        <span class="pointer-events-none absolute right-5 top-5 rounded-full bg-emerald-950/80 px-4 py-2 text-[12px] font-bold text-emerald-100 backdrop-blur-md">
                            <?php echo esc_html($typeName); ?>
                        </span>

                        <?php if (!function_exists('es_is_on') || es_is_on('spr_lightbox_on', true)) : ?>
                        <button type="button" id="ese-open-lightbox-btn" class="absolute left-5 top-5 grid h-10 w-10 place-items-center rounded-full border border-white/30 bg-emerald-950/70 text-white backdrop-blur-md transition-all hover:bg-emerald-600 cursor-pointer" aria-label="<?php esc_attr_e('نمایش بزرگ‌تر', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="m15 15 6 6m0-6-6 6M9 9 3 3m0 6 6-6"></path><path d="M21 16v5h-5"></path><path d="M21 8V3h-5"></path><path d="M3 16v5h5"></path><path d="M3 8V3h5"></path></svg>
                        </button>
                        <?php endif; ?>

                        <button type="button" id="ese-slider-prev" class="absolute right-4 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full border border-white/25 bg-emerald-950/60 text-white opacity-0 backdrop-blur-md transition-all hover:bg-emerald-600 group-hover:opacity-100 cursor-pointer" aria-label="<?php esc_attr_e('تصویر قبلی', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="m9 18 6-6-6-6"></path></svg>
                        </button>

                        <button type="button" id="ese-slider-next" class="absolute left-4 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full border border-white/25 bg-emerald-950/60 text-white opacity-0 backdrop-blur-md transition-all hover:bg-emerald-600 group-hover:opacity-100 cursor-pointer" aria-label="<?php esc_attr_e('تصویر بعدی', 'erfansanat'); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="m15 18-6-6 6-6"></path></svg>
                        </button>

                        <span id="ese-slider-counter" class="pointer-events-none absolute bottom-4 left-5 rounded-full bg-emerald-950/75 px-3.5 py-1.5 text-[11.5px] font-bold text-white backdrop-blur-md tabular-nums">
                            ۱ / <?php echo count($galleryUrls); ?>
                        </span>
                    </div>

                    <?php if (count($galleryUrls) > 1) : ?>
                        <div class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5 lg:grid-cols-6">
                            <?php foreach ($galleryUrls as $idx => $gUrl) : ?>
                                <button type="button" class="relative h-16 sm:h-20 overflow-hidden rounded-xl border-2 transition-all duration-300 cursor-pointer es-proj-thumb-btn <?php echo ($idx === 0) ? 'border-emerald-500 shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]' : 'border-transparent opacity-65 hover:opacity-100'; ?>" data-img-url="<?php echo esc_url($gUrl); ?>" data-index="<?php echo (int) $idx; ?>" aria-label="تصویر <?php echo ($idx + 1); ?>">
                                    <img src="<?php echo esc_url($gUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover" loading="lazy" />
                                    <?php if ($idx === 0) : ?>
                                        <span class="absolute inset-0 ring-1 ring-inset ring-emerald-400/50"></span>
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- 2. Project Description Card -->
                <div class="rounded-3xl border border-emerald-100 bg-white p-7 shadow-xs lg:p-9">
                    <h2 class="mb-6 flex items-center gap-3 text-2xl font-extrabold text-slate-900">
                        <span class="h-7 w-1.5 rounded-full bg-gradient-to-b from-emerald-500 to-emerald-700"></span>
                        <?php esc_html_e('معرفی و شرح اجرای پروژه', 'erfansanat'); ?>
                    </h2>
                    <div class="ese-project-prose space-y-4 text-[15px] leading-9 text-slate-700 lg:text-[15.5px] lg:leading-[2.3]">
                        <?php
                        $content = get_the_content();
                        if (!empty(trim($content))) {
                            the_content();
                        } else {
                            echo '<p>' . sprintf(
                                esc_html__('پروژه %s با استفاده از مدرن‌ترین تجهیزات نورپردازی پیکسلی و استانداردهای عایق‌بندی تزریق مستقیم در %s نصب و راه‌اندازی شد. کلیه مراحل از طراحی کانسپت سه‌بعدی تا محاسبات سازه، برنامه‌نویسی افکت‌ها و تحویل نهایی توسط متخصصین شرکت عرفان صنعت اصفهان به انجام رسیده است.', 'erfansanat'),
                                esc_html(get_the_title()),
                                esc_html($cityName)
                            ) . '</p>';
                            echo '<p>' . esc_html__('این سازه با کنترل هوشمند آنلاین، قابلیت اجرای ده‌ها سناریوی حرکتی فول‌کالر، هماهنگی با موسیقی و تقویم مناسبتی را دارا بوده و به یکی از نمادهای درخشان شهری بدل شده است.', 'erfansanat') . '</p>';
                        }
                        ?>
                    </div>
                </div>

                <?php if (!function_exists('es_is_on') || es_is_on('spr_specs_enabled', true)) : ?>
                <!-- 3. Technical Specifications Card -->
                <div class="overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-xs">
                    <div class="border-b border-emerald-100 bg-emerald-50/70 px-7 py-5">
                        <h3 class="flex items-center gap-2.5 text-lg font-extrabold text-slate-900">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="m9 15 2 2 4-4"></path></svg>
                            <span><?php echo esc_html($specsTableTitle); ?></span>
                        </h3>
                        <p class="mt-1 text-[12.5px] text-slate-500">
                            <?php esc_html_e('اطلاعات ثبتی، مشخصات اجرایی و استانداردهای فنی پیاده‌سازی‌شده', 'erfansanat'); ?>
                        </p>
                    </div>

                    <div class="grid divide-y divide-slate-100 sm:grid-cols-2 sm:divide-y-0 sm:divide-x sm:divide-x-reverse">
                        <div class="divide-y divide-slate-100">
                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('محل اجرای پروژه', 'erfansanat'); ?></span>
                                    <span class="text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($cityName); ?></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('کارفرما / سازمان سفارش‌دهنده', 'erfansanat'); ?></span>
                                    <span class="text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($client); ?></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('دسته‌بندی و نوع سازه', 'erfansanat'); ?></span>
                                    <span class="text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($typeName); ?></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('سال تحویل نهایی', 'erfansanat'); ?></span>
                                    <span class="font-mono text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($finishYear); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path><path d="m9 12 2 2 4-4"></path></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('استاندارد محافظت فیزیکی', 'erfansanat'); ?></span>
                                    <span class="font-mono text-[13.5px] font-extrabold text-emerald-800">IP68 (مقاوم در برابر آب و گردوغبار)</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('مدت زمان اجرای پروژه', 'erfansanat'); ?></span>
                                    <span class="text-[13.5px] font-extrabold text-slate-800"><?php echo esc_html($duration); ?></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"></rect><rect width="8" height="8" x="8" y="8" rx="1"></rect></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('سیستم کنترل و پردازش', 'erfansanat'); ?></span>
                                    <span class="text-[13.5px] font-extrabold text-slate-800">کنترل آنلاین سناریومحور با نرم‌افزار اختصاصی</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20h20"></path><path d="m5 20 5-15h4l5 15"></path></svg>
                                </span>
                                <div>
                                    <span class="block text-[11.5px] font-bold text-slate-400"><?php esc_html_e('مجری و طراح صنعتی', 'erfansanat'); ?></span>
                                    <span class="text-[13.5px] font-extrabold text-emerald-800">عرفان صنعت اصفهان (ESE)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!function_exists('es_is_on') || es_is_on('spr_highlights_enabled', true)) : ?>
                <!-- 4. Key Highlights & Achievements Card -->
                <div class="rounded-3xl border border-emerald-100 bg-emerald-50/50 p-7 lg:p-8">
                    <h3 class="mb-5 flex items-center gap-2.5 text-lg font-extrabold text-slate-900">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-600"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"></path></svg>
                        <span><?php esc_html_e('ویژگی‌های برجسته و دستاوردهای پروژه', 'erfansanat'); ?></span>
                    </h3>
                    <ul class="grid gap-3.5 sm:grid-cols-2">
                        <li class="flex items-start gap-3 rounded-xl bg-white p-4 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-1 h-5 w-5 shrink-0 text-emerald-600"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                            <span class="text-[13.5px] font-bold leading-7 text-slate-800"><?php esc_html_e('پیکسل‌های ضدآب با عایق‌بندی تزریق مستقیم پلیمری IP68', 'erfansanat'); ?></span>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl bg-white p-4 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-1 h-5 w-5 shrink-0 text-emerald-600"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                            <span class="text-[13.5px] font-bold leading-7 text-slate-800"><?php esc_html_e('قابلیت کنترل و زمان‌بندی هوشمند از طریق اپلیکیشن موبایل و سرور', 'erfansanat'); ?></span>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl bg-white p-4 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-1 h-5 w-5 shrink-0 text-emerald-600"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                            <span class="text-[13.5px] font-bold leading-7 text-slate-800"><?php esc_html_e('پایداری کامل سازه فلزی در برابر وزش باد شدید و تنش‌های ارتعاشی', 'erfansanat'); ?></span>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl bg-white p-4 shadow-2xs">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-1 h-5 w-5 shrink-0 text-emerald-600"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                            <span class="text-[13.5px] font-bold leading-7 text-slate-800"><?php esc_html_e('۲۴ ماه گارانتی بی‌قیدوشرط تعویض قطعات و ۵ سال خدمات پشتیبانی', 'erfansanat'); ?></span>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- 5. Video Showcase (if video exists and renders safely) -->
                <?php
                $renderedProjectVideo = ($videoEnabled && !empty($projectVideo) && function_exists('es_render_project_video'))
                    ? es_render_project_video((string) $projectVideo, (string) $mainImgUrl, (string) $videoTitle)
                    : '';
                if ($renderedProjectVideo !== '') :
                ?>
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-9 shadow-xs space-y-5">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><polygon points="6 3 20 12 6 21 6 3"></polygon></svg>
                            </span>
                            <div>
                                <h2 class="text-xl font-black text-slate-900"><?php echo esc_html($videoTitle); ?></h2>
                                <p class="text-xs text-slate-500 mt-0.5"><?php esc_html_e('مشاهده جلوه‌های بصری، پویایی نور و عملکرد زنده پروژه در شب', 'erfansanat'); ?></p>
                            </div>
                        </div>

                        <div class="relative aspect-video w-full overflow-hidden rounded-2xl bg-slate-950 shadow-md">
                            <?php
                            // Safely render video via es_render_project_video() (supports raw <iframe>, aparat.com, YouTube/Vimeo oEmbed, and direct MP4/WebM/OGG)
                            echo $renderedProjectVideo;
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 6. Used WooCommerce Products (mortabet_mahsole_2) -->
                <?php if ((!function_exists('es_is_on') || es_is_on('spr_used_products_enabled', true)) && !empty($usedProdIds)) :
                    $usedProdsQuery = new \WP_Query([
                        'post_type'      => 'product',
                        'post__in'       => $usedProdIds,
                        'posts_per_page' => -1,
                        'orderby'        => 'post__in',
                    ]);

                    if ($usedProdsQuery->have_posts()) :
                ?>
                    <div id="used-products" class="scroll-mt-28 space-y-6">
                        <div class="flex items-center justify-between">
                            <h3 class="flex items-center gap-2.5 text-xl font-extrabold text-slate-900">
                                <span class="h-6 w-1 rounded-full bg-emerald-600"></span>
                                <?php echo esc_html($usedProductsTitle); ?>
                            </h3>
                            <span class="text-xs font-bold text-slate-400"><?php printf(esc_html__('%d محصول برگزیده', 'erfansanat'), $usedProdCount); ?></span>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <?php
                            $sprUsedProdStyle = function_exists('es_resolve_card_style')
                                ? es_resolve_card_style('spr_used_products_card_style', 'product_card_style', 'style-1')
                                : 'style-1';
                            while ($usedProdsQuery->have_posts()) :
                                $usedProdsQuery->the_post();
                                get_template_part('template-parts/cards/card-product', null, ['style' => $sprUsedProdStyle]);
                            endwhile;
                            wp_reset_postdata();
                            ?>
                        </div>
                    </div>
                <?php
                    endif;
                endif;
                ?>

                <!-- Comments Section -->
                <?php
                if (comments_open() || get_comments_number()) {
                    comments_template();
                }
                ?>

            </div>

            <!-- ================= Col 4: Sticky Aside / Sidebar ================= -->
            <aside class="space-y-4 lg:col-span-4 lg:sticky lg:top-28">

                <!-- 1. Summary Card (Enhanced UI) -->
                <div class="relative overflow-hidden rounded-3xl border border-emerald-100/90 bg-white p-5 shadow-sm">
                    <div class="pointer-events-none absolute -left-10 -top-10 h-28 w-28 rounded-full bg-emerald-50/80 blur-2xl"></div>

                    <div class="relative mb-3.5 flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-xl border border-emerald-200/60 bg-emerald-50 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" x2="8" y1="13" y2="13"></line><line x1="16" x2="8" y1="17" y2="17"></line><line x1="10" x2="8" y1="9" y2="9"></line></svg>
                            </span>
                            <h4 class="text-[15.5px] font-black text-slate-900">
                                <?php esc_html_e('خلاصه پروژه', 'erfansanat'); ?>
                            </h4>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-extrabold text-emerald-700 ring-1 ring-inset ring-emerald-500/20">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            <?php esc_html_e('تکمیل‌شده', 'erfansanat'); ?>
                        </span>
                    </div>

                    <div class="relative space-y-2 text-[13px]">
                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50/80 px-3.5 py-2 transition-colors hover:bg-emerald-50/40">
                            <span class="flex items-center gap-2 text-slate-500 font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-600/80"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path></svg>
                                <?php esc_html_e('کارفرما:', 'erfansanat'); ?>
                            </span>
                            <span class="truncate font-extrabold text-slate-900"><?php echo esc_html($client); ?></span>
                        </div>

                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50/80 px-3.5 py-2 transition-colors hover:bg-emerald-50/40">
                            <span class="flex items-center gap-2 text-slate-500 font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-600/80"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                <?php esc_html_e('موقعیت:', 'erfansanat'); ?>
                            </span>
                            <span class="font-extrabold text-slate-900"><?php echo esc_html($cityName); ?></span>
                        </div>

                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50/80 px-3.5 py-2 transition-colors hover:bg-emerald-50/40">
                            <span class="flex items-center gap-2 text-slate-500 font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-600/80"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                <?php esc_html_e('زمان اجرا:', 'erfansanat'); ?>
                            </span>
                            <span class="font-extrabold text-slate-900"><?php echo esc_html($duration); ?></span>
                        </div>

                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50/80 px-3.5 py-2 transition-colors hover:bg-emerald-50/40">
                            <span class="flex items-center gap-2 text-slate-500 font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-600/80"><rect width="18" height="18" x="3" y="4" rx="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                                <?php esc_html_e('سال بهره‌برداری:', 'erfansanat'); ?>
                            </span>
                            <span class="rounded-lg border border-emerald-200/60 bg-emerald-50 px-2.5 py-0.5 font-mono text-[12.5px] font-black text-emerald-800">سال <?php echo esc_html($finishYear); ?></span>
                        </div>

                        <?php if ($usedProdCount > 0) : ?>
                            <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50/80 px-3.5 py-2 transition-colors hover:bg-emerald-50/40">
                                <span class="flex items-center gap-2 text-slate-500 font-medium">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-600/80"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                    <?php esc_html_e('تعداد تجهیزات:', 'erfansanat'); ?>
                                </span>
                                <span class="font-extrabold text-slate-900"><?php echo esc_html(sprintf(__('%d دسته محصول', 'erfansanat'), $usedProdCount)); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. Dark CTA Card: پروژه مشابهی در ذهن دارید؟ (Enhanced UI) -->
                <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-emerald-950 p-5 sm:p-6 text-center text-white shadow-xl">
                    <div class="pointer-events-none absolute -top-14 left-1/2 h-40 w-40 -translate-x-1/2 rounded-full bg-emerald-400/20 blur-[70px]"></div>

                    <div class="relative mb-2.5 inline-flex items-center gap-2 rounded-full border border-emerald-300/40 bg-emerald-300/10 px-3 py-1 text-[11px] font-bold text-emerald-200">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></span>
                        <span><?php esc_html_e('مشاوره و طراحی رایگان', 'erfansanat'); ?></span>
                    </div>

                    <h4 class="relative text-lg font-black tracking-tight text-white">
                        <?php esc_html_e('پروژه مشابهی در ذهن دارید؟', 'erfansanat'); ?>
                    </h4>
                    <p class="relative mt-2 text-[13px] leading-6 text-white/80">
                        <?php esc_html_e('کارشناسان فنی عرفان صنعت آماده مشاوره رایگان، بازدید از محل پروژه و ارائه طرح سه‌بعدی اختصاصی هستند.', 'erfansanat'); ?>
                    </p>

                    <div class="relative mt-4 flex flex-col gap-2.5">
                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="group flex items-center justify-center gap-2.5 rounded-2xl bg-white px-5 py-3 text-[13.5px] font-black text-emerald-950 shadow-md transition-all hover:-translate-y-0.5 hover:bg-emerald-50">
                            <span class="grid h-7 w-7 place-items-center rounded-xl bg-emerald-100 text-emerald-700 transition-transform group-hover:scale-110">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            </span>
                            <span>تماس مستقیم: <span dir="ltr" class="font-mono tracking-wide"><?php echo esc_html($phoneSales); ?></span></span>
                        </a>

                        <a href="<?php echo esc_url(es_get_page_url('contact')); ?>" class="flex items-center justify-center gap-2 rounded-2xl border border-emerald-300/40 bg-emerald-300/10 px-5 py-2.5 text-[13px] font-bold text-white backdrop-blur-xs transition-all hover:bg-emerald-300/20">
                            <span><?php esc_html_e('فرم استعلام و برآورد هزینه', 'erfansanat'); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-emerald-300"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    </div>
                </div>

                <!-- 3. Single-Row Auto-Sliding Compact Feature Box (5 Features) -->
                <?php
                $sidebarFeatures = [
                    [
                        'title' => __('۲۴ ماه گارانتی', 'erfansanat'),
                        'desc'  => __('تعویض قطعات و پایداری عملکرد', 'erfansanat'),
                        'icon'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path><path d="m9 12 2 2 4-4"></path>',
                    ],
                    [
                        'title' => __('استاندارد IP68', 'erfansanat'),
                        'desc'  => __('مقاومت کامل در برابر بارندگی و رطوبت', 'erfansanat'),
                        'icon'  => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>',
                    ],
                    [
                        'title' => __('۵ سال خدمات', 'erfansanat'),
                        'desc'  => __('پشتیبانی فنی و تأمین دائمی قطعات', 'erfansanat'),
                        'icon'  => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>',
                    ],
                    [
                        'title' => __('طراحی سه‌بعدی اختصاصی', 'erfansanat'),
                        'desc'  => __('شبیه‌سازی دقیق نورپردازی پیش از اجرا', 'erfansanat'),
                        'icon'  => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line>',
                    ],
                    [
                        'title' => __('کنترل هوشمند سناریومحور', 'erfansanat'),
                        'desc'  => __('برنامه‌ریزی افکت‌ها و تقویم مناسبتی', 'erfansanat'),
                        'icon'  => '<rect width="18" height="18" x="3" y="3" rx="2"></rect><rect width="8" height="8" x="8" y="8" rx="1"></rect>',
                    ],
                ];
                ?>
                <div id="ese-sidebar-feature-slider" class="relative overflow-hidden rounded-2xl border border-emerald-100/90 bg-white px-4 py-3 shadow-sm" aria-live="polite">
                    <div class="relative h-12 overflow-hidden">
                        <?php foreach ($sidebarFeatures as $fIdx => $feat) : ?>
                            <div class="ese-feature-slide absolute inset-0 flex items-center justify-between gap-3 transition-all duration-300 ease-out <?php echo $fIdx === 0 ? 'opacity-100 translate-y-0 z-10' : 'opacity-0 translate-y-4 pointer-events-none z-0'; ?>" data-feature-index="<?php echo (int) $fIdx; ?>">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-emerald-200/60 bg-gradient-to-br from-emerald-50 to-emerald-100 text-emerald-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><?php echo $feat['icon']; ?></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <span class="block truncate text-[13px] font-black text-slate-800"><?php echo esc_html($feat['title']); ?></span>
                                        <span class="block truncate text-[11px] font-medium text-slate-500 mt-0.5"><?php echo esc_html($feat['desc']); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Compact Slider Dots Indicator -->
                    <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
                        <span class="text-[10px] font-bold text-slate-400"><?php esc_html_e('تضمین کیفیت عرفان صنعت', 'erfansanat'); ?></span>
                        <div class="flex items-center gap-1.5">
                            <?php foreach ($sidebarFeatures as $fIdx => $feat) : ?>
                                <button type="button" class="ese-feature-dot h-1.5 rounded-full transition-all duration-300 cursor-pointer <?php echo $fIdx === 0 ? 'w-4 bg-emerald-600' : 'w-1.5 bg-slate-300'; ?>" data-target-index="<?php echo (int) $fIdx; ?>" aria-label="<?php echo esc_attr($feat['title']); ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </aside>

        </div>

        <!-- ================= Bottom: Other Related Projects ================= -->
        <?php
        $otherProjsQuery = new \WP_Query([
            'post_type'      => 'projects',
            'posts_per_page' => 3,
            'post__not_in'   => [$projectId],
            'post_status'    => 'publish',
        ]);

        if ((!function_exists('es_is_on') || es_is_on('spr_related_enabled', true)) && $otherProjsQuery->have_posts()) :
        ?>
            <div class="mt-20 border-t border-slate-200/80 pt-16">
                <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                    <h3 class="text-2xl font-extrabold text-slate-900">
                        <?php esc_html_e('پروژه‌های مرتبط دیگر', 'erfansanat'); ?>
                    </h3>
                    <a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="group flex items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-800">
                        <span><?php esc_html_e('مشاهده آرشیو کامل پروژه‌ها', 'erfansanat'); ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 transition-transform group-hover:-translate-x-1"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    </a>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <?php
                    $sprRelatedProjStyle = function_exists('es_resolve_card_style')
                        ? es_resolve_card_style('spr_related_projects_card_style', 'project_card_style', 'card-1')
                        : 'card-1';
                    while ($otherProjsQuery->have_posts()) :
                        $otherProjsQuery->the_post();
                        get_template_part('template-parts/cards/card-project', null, ['style' => $sprRelatedProjStyle]);
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>
        <?php endif; ?>

    </section>

    <?php if (!function_exists('es_is_on') || es_is_on('spr_lightbox_on', true)) : ?>
    <!-- ================= Lightbox Modal ================= -->
    <div id="ese-lightbox" class="fixed inset-0 z-[100] hidden items-center justify-center" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('نمایش تصویر پروژه', 'erfansanat'); ?>">
        <div class="absolute inset-0 bg-slate-950/95 backdrop-blur-md ese-lightbox-overlay cursor-pointer"></div>
        <button type="button" class="absolute top-5 end-5 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-lightbox-close" aria-label="<?php esc_attr_e('بستن', 'erfansanat'); ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <button type="button" class="absolute top-1/2 start-4 -translate-y-1/2 z-20 flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-lightbox-prev" aria-label="<?php esc_attr_e('قبلی', 'erfansanat'); ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="m9 18 6-6-6-6"/></svg>
        </button>
        <button type="button" class="absolute top-1/2 end-4 -translate-y-1/2 z-20 flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-lightbox-next" aria-label="<?php esc_attr_e('بعدی', 'erfansanat'); ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div class="relative z-10 max-h-[85vh] max-w-[90vw] p-2">
            <img id="ese-lightbox-img" src="" alt="<?php the_title_attribute(); ?>" class="ese-lightbox-stage-img max-h-[85vh] max-w-full rounded-2xl object-contain shadow-2xl" />
        </div>
        <div class="absolute bottom-5 inset-x-0 z-20 text-center font-mono text-sm font-bold text-white/80 ese-lightbox-counter"></div>
    </div>
    <?php endif; ?>

    <!-- Gallery & Slider Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const galleryUrls = <?php echo json_encode(array_values($galleryUrls)); ?>;
        let currentIndex = 0;

        const mainImg = document.getElementById('es-proj-main-img');
        const sliderCounter = document.getElementById('ese-slider-counter');
        const sliderPrev = document.getElementById('ese-slider-prev');
        const sliderNext = document.getElementById('ese-slider-next');
        const expandBtn = document.getElementById('ese-open-lightbox-btn');
        const thumbBtns = document.querySelectorAll('.es-proj-thumb-btn');

        const lightbox = document.getElementById('ese-lightbox');
        const lightboxImg = document.getElementById('ese-lightbox-img');
        const lightboxCounter = document.querySelector('.ese-lightbox-counter');
        const closeBtn = document.querySelector('.ese-lightbox-close');
        const overlay = document.querySelector('.ese-lightbox-overlay');
        const prevBtn = document.querySelector('.ese-lightbox-prev');
        const nextBtn = document.querySelector('.ese-lightbox-next');

        function animateImageSwap(imgEl, nextSrc, dir) {
            if (!imgEl || !nextSrc) return;
            var shift = dir > 0 ? '-26px' : (dir < 0 ? '26px' : '0px');
            var enterShift = dir > 0 ? '26px' : (dir < 0 ? '-26px' : '0px');
            var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduceMotion) {
                imgEl.src = nextSrc;
                return;
            }
            imgEl.style.transition = 'opacity 170ms cubic-bezier(0.4, 0, 1, 1), transform 170ms cubic-bezier(0.4, 0, 1, 1), filter 170ms ease';
            imgEl.style.opacity = '0';
            imgEl.style.transform = 'translateX(' + shift + ') scale(0.96)';
            imgEl.style.filter = 'blur(4px)';

            clearTimeout(imgEl._esSwapTimer);
            imgEl._esSwapTimer = setTimeout(function () {
                imgEl.src = nextSrc;
                imgEl.style.transition = 'none';
                imgEl.style.transform = 'translateX(' + enterShift + ') scale(0.96)';
                imgEl.style.filter = 'blur(4px)';
                void imgEl.offsetWidth;
                imgEl.style.transition = 'opacity 320ms cubic-bezier(0.22, 1, 0.36, 1), transform 340ms cubic-bezier(0.22, 1, 0.36, 1), filter 320ms ease';
                imgEl.style.opacity = '1';
                imgEl.style.transform = 'translateX(0) scale(1)';
                imgEl.style.filter = 'blur(0px)';
            }, 150);
        }

        function updateMainImage(index, dir) {
            if (!galleryUrls.length) return;
            currentIndex = (index + galleryUrls.length) % galleryUrls.length;
            if (mainImg) {
                if (typeof dir === 'number' && dir !== 0) {
                    animateImageSwap(mainImg, galleryUrls[currentIndex], dir);
                } else {
                    mainImg.src = galleryUrls[currentIndex];
                }
            }
            if (sliderCounter) sliderCounter.textContent = (currentIndex + 1) + ' / ' + galleryUrls.length;

            thumbBtns.forEach((btn, idx) => {
                if (idx === currentIndex) {
                    btn.classList.add('border-emerald-500', 'shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]');
                    btn.classList.remove('border-transparent', 'opacity-65');
                } else {
                    btn.classList.remove('border-emerald-500', 'shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]');
                    btn.classList.add('border-transparent', 'opacity-65');
                }
            });
        }

        function updateLightbox(index, dir) {
            if (!galleryUrls.length) return;
            currentIndex = (index + galleryUrls.length) % galleryUrls.length;
            if (lightboxImg) {
                if (typeof dir === 'number' && dir !== 0) {
                    animateImageSwap(lightboxImg, galleryUrls[currentIndex], dir);
                } else {
                    lightboxImg.style.opacity = '1';
                    lightboxImg.style.transform = 'translateX(0) scale(1)';
                    lightboxImg.style.filter = 'blur(0px)';
                    lightboxImg.src = galleryUrls[currentIndex];
                }
            }
            if (lightboxCounter) lightboxCounter.textContent = (currentIndex + 1) + ' از ' + galleryUrls.length;
            updateMainImage(currentIndex, 0);
        }

        function openLightbox(index) {
            if (!lightbox) return;
            updateLightbox(index, 0);
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            if (!lightbox) return;
            lightbox.classList.remove('flex');
            lightbox.classList.add('hidden');
            document.body.style.overflow = '';
        }

        if (sliderPrev) {
            sliderPrev.addEventListener('click', (e) => {
                e.stopPropagation();
                updateMainImage(currentIndex - 1, -1);
            });
        }
        if (sliderNext) {
            sliderNext.addEventListener('click', (e) => {
                e.stopPropagation();
                updateMainImage(currentIndex + 1, 1);
            });
        }

        if (mainImg) {
            mainImg.addEventListener('click', function() {
                openLightbox(currentIndex);
            });
        }

        if (expandBtn) {
            expandBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                openLightbox(currentIndex);
            });
        }

        thumbBtns.forEach((btn, idx) => {
            btn.addEventListener('click', function() {
                var dir = idx > currentIndex ? 1 : (idx < currentIndex ? -1 : 0);
                updateMainImage(idx, dir);
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
        if (overlay) overlay.addEventListener('click', closeLightbox);
        if (prevBtn) prevBtn.addEventListener('click', () => updateLightbox(currentIndex - 1, -1));
        if (nextBtn) nextBtn.addEventListener('click', () => updateLightbox(currentIndex + 1, 1));

        document.addEventListener('keydown', function(e) {
            if (!lightbox || lightbox.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowRight' || e.key === 'ArrowUp') updateLightbox(currentIndex - 1, -1);
            if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') updateLightbox(currentIndex + 1, 1);
        });

        // Sidebar Single-Row Auto-Sliding Features (5 items)
        const featureSlider = document.getElementById('ese-sidebar-feature-slider');
        if (featureSlider) {
            const featureSlides = featureSlider.querySelectorAll('.ese-feature-slide');
            const featureDots = featureSlider.querySelectorAll('.ese-feature-dot');
            let currentFeatureIdx = 0;
            let featureTimer = null;

            function showFeatureSlide(idx) {
                if (!featureSlides.length) return;
                currentFeatureIdx = (idx + featureSlides.length) % featureSlides.length;

                featureSlides.forEach((slide, i) => {
                    if (i === currentFeatureIdx) {
                        slide.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none', 'z-0');
                        slide.classList.add('opacity-100', 'translate-y-0', 'z-10');
                    } else {
                        slide.classList.remove('opacity-100', 'translate-y-0', 'z-10');
                        slide.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none', 'z-0');
                    }
                });

                featureDots.forEach((dot, i) => {
                    if (i === currentFeatureIdx) {
                        dot.classList.remove('w-1.5', 'bg-slate-300');
                        dot.classList.add('w-4', 'bg-emerald-600');
                    } else {
                        dot.classList.remove('w-4', 'bg-emerald-600');
                        dot.classList.add('w-1.5', 'bg-slate-300');
                    }
                });
            }

            function startFeatureAutoSlide() {
                stopFeatureAutoSlide();
                featureTimer = setInterval(() => {
                    showFeatureSlide(currentFeatureIdx + 1);
                }, 3500);
            }

            function stopFeatureAutoSlide() {
                if (featureTimer) {
                    clearInterval(featureTimer);
                    featureTimer = null;
                }
            }

            featureDots.forEach((dot) => {
                dot.addEventListener('click', function() {
                    const targetIdx = parseInt(this.getAttribute('data-target-index') || '0', 10);
                    showFeatureSlide(targetIdx);
                    startFeatureAutoSlide();
                });
            });

            featureSlider.addEventListener('mouseenter', stopFeatureAutoSlide);
            featureSlider.addEventListener('mouseleave', startFeatureAutoSlide);

            startFeatureAutoSlide();
        }
    });
    </script>

</main>

<?php
endwhile;

endif;

get_footer();
