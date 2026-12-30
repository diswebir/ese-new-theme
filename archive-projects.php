<?php
/**
 * Projects Archive Template (CPT projects, project_type & city taxonomies).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('archive')) :

$isTypeTax = is_tax('project_type');
$isCityTax = is_tax('city');
$currentTerm = ($isTypeTax || $isCityTax) ? get_queried_object() : null;

$pageEyebrow = function_exists('es_opt') ? es_opt('arc_prj_eyebrow', '') : '';
$pageTitle   = function_exists('es_opt') ? (es_opt('arc_prj_title', '') ?: es_opt('projects_archive_title', 'پروژه‌های نورپردازی شهری و آذین‌بندی میادین')) : 'پروژه‌های نورپردازی شهری و آذین‌بندی میادین';
$pageDesc    = function_exists('es_opt') ? (es_opt('arc_prj_desc', '') ?: es_opt('projects_archive_desc', 'کارنامه طراحی، ساخت و اجرای بیش از ۸۵۰ پروژه نورپردازی شهری، المان‌های نوری، تونل‌های کمانی و نماهای هوشمند در سراسر ایران و خاورمیانه')) : 'کارنامه طراحی، ساخت و اجرای بیش از ۸۵۰ پروژه نورپردازی شهری، المان‌های نوری، تونل‌های کمانی و نماهای هوشمند در سراسر ایران و خاورمیانه';

$termDescription = '';
$rawTermTitle    = '';
if ($currentTerm) {
    $rawTermTitle    = single_term_title('', false);
    $pageTitle       = $isCityTax ? "پروژه‌های {$rawTermTitle}" : $rawTermTitle;
    $pageEyebrow     = $isCityTax ? 'تفکیک استانی و شهری پروژه‌ها' : 'دسته‌بندی موضوعی پروژه‌ها';
    $termDescription = term_description();
    $pageDesc        = $termDescription;
}

// Fetch all project_type terms ordered by count DESC
$projectTypes = get_terms([
    'taxonomy'   => 'project_type',
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
]);
$topProjectTypes = (!empty($projectTypes) && !is_wp_error($projectTypes)) ? array_slice($projectTypes, 0, 4) : [];

// Fetch city terms ordered by count DESC
$cities = get_terms([
    'taxonomy'   => 'city',
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
]);
$topCities = (!empty($cities) && !is_wp_error($cities)) ? array_slice($cities, 0, 4) : [];

$bgImage = function_exists('es_opt') ? es_opt('arc_prj_image', '') : '';
$colsOpt = function_exists('es_opt') ? es_opt('arc_prj_cols', '3') : '3';
$gridColsClass = match ((string) $colsOpt) {
    '2'     => 'lg:grid-cols-2',
    '4'     => 'lg:grid-cols-4',
    default => 'lg:grid-cols-3',
};
$totalProjectsCount = (int) $GLOBALS['wp_query']->found_posts;
$hasActiveFilters = ($currentTerm !== null || !empty(get_search_query(false)));
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <?php $showPrjHero = !function_exists('es_is_on') || es_is_on('arc_prj_hero_enabled', true); ?>
    <?php if ($showPrjHero) :
        $prjCountFa        = function_exists('es_fa_num') ? es_fa_num((string) (int) $totalProjectsCount) : (string) (int) $totalProjectsCount;
        $prjContactPhone   = function_exists('es_opt') ? (es_opt('phone_factory', '') ?: '031-91091011') : '031-91091011';
        $prjPhoneForTel    = preg_replace('/\([^)]*\)/u', '', (string) $prjContactPhone);
        $prjPhoneClean     = function_exists('es_clean_phone')
            ? es_clean_phone((string) $prjPhoneForTel)
            : (string) preg_replace('/[^0-9+]/', '', (string) $prjPhoneForTel);
        $prjPhoneDisplay   = function_exists('es_fa_num') ? es_fa_num($prjContactPhone) : $prjContactPhone;
        $prjHeroKicker     = !empty($pageEyebrow) ? $pageEyebrow : __('کارنامه مهندسی و اجرایی عرفان صنعت', 'erfansanat');
        $prjSliderSpeedMs  = function_exists('es_opt') ? max(1500, min(15000, (int) es_opt('shop_hero_slider_speed', 4000))) : 4000;
        $prjFallbackImg    = function_exists('es_asset') ? es_asset('images/light-tunnel.jpg') : '';
        if (!empty($bgImage)) {
            $prjFallbackImg = is_numeric($bgImage) && function_exists('es_get_square_image_url')
                ? es_get_square_image_url((int) $bgImage, 640)
                : (is_numeric($bgImage) ? (string) wp_get_attachment_image_url((int) $bgImage, 'large') : (string) $bgImage);
        }

        // Clean word-boundary excerpt
        $prjCleanDesc = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($pageDesc)));
        if (mb_strlen($prjCleanDesc, 'UTF-8') > 195) {
            $cut = mb_substr($prjCleanDesc, 0, 195, 'UTF-8');
            $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
            if ($lastSpace !== false && $lastSpace > 120) {
                $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
            }
            $prjHeaderExcerpt = rtrim($cut, " \t\n\r\0\x0B،؛.") . '…';
        } else {
            $prjHeaderExcerpt = $prjCleanDesc;
        }

        // Build 1:1 Project Slider Slides (term-scoped on project_type / city, or latest projects)
        $prjQueryArgs = [
            'post_type'              => 'projects',
            'post_status'            => 'publish',
            'posts_per_page'         => 6,
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_term_cache' => false,
        ];
        if ($currentTerm && !empty($currentTerm->taxonomy) && !empty($currentTerm->term_id)) {
            $prjQueryArgs['tax_query'] = [[
                'taxonomy'         => $currentTerm->taxonomy,
                'field'            => 'term_id',
                'terms'            => [(int) $currentTerm->term_id],
                'include_children' => true,
            ]];
        }
        $prjPosts = get_posts($prjQueryArgs);
        $prjHeroSlides = [];
        if (!empty($prjPosts)) {
            foreach ($prjPosts as $proj) {
                $pid = (int) ($proj->ID ?? 0);
                if ($pid <= 0) {
                    continue;
                }
                $pThumbId = (int) get_post_thumbnail_id($pid);
                if ($pThumbId <= 0) {
                    $altMeta = get_post_meta($pid, 'second-image', true);
                    if (is_numeric($altMeta) && (int) $altMeta > 0) {
                        $pThumbId = (int) $altMeta;
                    }
                }
                $pImg = ($pThumbId > 0 && function_exists('es_get_square_image_url'))
                    ? es_get_square_image_url($pThumbId, 640)
                    : ($pThumbId > 0 ? (string) wp_get_attachment_image_url($pThumbId, 'large') : '');
                if ($pImg === '') {
                    $pImg = $prjFallbackImg;
                }

                $rawFinish = (string) get_post_meta($pid, 'finish-pro-time', true);
                $gy        = (int) get_post_time('Y', false, $pid);
                $gm        = (int) get_post_time('n', false, $pid);
                $gd        = (int) get_post_time('j', false, $pid);
                $yearLabel = function_exists('es_extract_production_year')
                    ? es_extract_production_year($rawFinish, $gy, $gm, $gd)
                    : __('پروژه اجراشده عرفان صنعت', 'erfansanat');

                $prjHeroSlides[] = [
                    'id'         => $pid,
                    'title'      => trim((string) get_the_title($pid)),
                    'url'        => (string) get_permalink($pid),
                    'image'      => $pImg,
                    'year_label' => $yearLabel,
                ];
            }
        }
        if (empty($prjHeroSlides) && function_exists('es_get_recent_project_slides')) {
            $prjHeroSlides = es_get_recent_project_slides(6, $prjFallbackImg);
        }
        if (empty($prjHeroSlides)) {
            $prjHeroSlides = [[
                'id'         => 0,
                'title'      => $pageTitle,
                'url'        => '#archive',
                'image'      => $prjFallbackImg,
                'year_label' => __('کارنامه اجرایی عرفان صنعت اصفهان', 'erfansanat'),
            ]];
        }
        $prjSlideCount = count($prjHeroSlides);
        $prjFirstSlide = $prjHeroSlides[0];

        $bcItems = [];
        if ($currentTerm) {
            $bcItems[] = ['label' => __('پروژه‌ها', 'erfansanat'), 'url' => get_post_type_archive_link('projects')];
            $bcItems[] = ['label' => $rawTermTitle ?: $pageTitle];
        } else {
            $bcItems[] = ['label' => __('پروژه‌ها', 'erfansanat')];
        }
    ?>
    <!-- Section 1: Minimal Corporate Architectural Split Hero (Matches Shop Hero Design) -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36 es-shop-hero">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="es-shop-hero__mesh-grid"></div>
            <div class="es-shop-hero__glow"></div>
        </div>

        <div class="es-shop-hero__container">
            <div class="es-shop-hero__topbar">
                <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => $bcItems]); ?>

                <div class="es-shop-hero__status">
                    <span class="es-shop-hero__status-dot" aria-hidden="true"></span>
                    <span><strong><?php echo esc_html($prjCountFa); ?></strong> <?php esc_html_e('پروژه اجراشده در کارنامه', 'erfansanat'); ?></span>
                </div>
            </div>

            <div class="es-shop-hero__split">
                <!-- Text Column (Right in RTL) -->
                <div>
                    <div class="es-shop-hero__kicker"><?php echo esc_html($prjHeroKicker); ?></div>

                    <h1 class="es-shop-hero__title">
                        <?php echo esc_html($pageTitle); ?>
                    </h1>

                    <p class="es-shop-hero__lead">
                        <?php echo esc_html($prjHeaderExcerpt); ?>
                    </p>

                    <div class="es-shop-hero__specs">
                        <span class="es-shop-hero__spec">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span><?php esc_html_e('مقاوم در شرایط جوی IP68', 'erfansanat'); ?></span>
                        </span>
                        <span class="es-shop-hero__spec">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                            <span><?php esc_html_e('طراحی سه‌بعدی و اجرای کامل', 'erfansanat'); ?></span>
                        </span>
                        <span class="es-shop-hero__spec">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span><?php esc_html_e('پوشش سراسری کشور', 'erfansanat'); ?></span>
                        </span>
                    </div>

                    <div class="es-shop-hero__actions">
                        <a href="#archive" class="es-shop-hero__btn-primary">
                            <span><?php esc_html_e('مرور پروژه‌های اجرایی', 'erfansanat'); ?></span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                        </a>

                        <?php if (!empty($prjPhoneClean)) : ?>
                            <a href="tel:<?php echo esc_attr($prjPhoneClean); ?>" class="es-shop-hero__btn-secondary">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <span><?php esc_html_e('مشاوره اجرای پروژه:', 'erfansanat'); ?></span>
                                <span dir="ltr" class="es-shop-hero__phone"><?php echo esc_html($prjPhoneDisplay); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php
                    $prjRibbonTerms = !empty($projectTypes) && !is_wp_error($projectTypes) ? array_values($projectTypes) : [];
                    if (!empty($prjRibbonTerms)) :
                        $hasPrjMarquee = count($prjRibbonTerms) > 3;
                        $prjRepeat     = $hasPrjMarquee ? max(1, (int) ceil(8 / count($prjRibbonTerms))) : 1;
                        $prjHalfItems  = [];
                        if ($hasPrjMarquee) {
                            for ($r = 0; $r < $prjRepeat; $r++) {
                                $prjHalfItems = array_merge($prjHalfItems, $prjRibbonTerms);
                            }
                        }
                        $prjMarqueeDur = max(42, count($prjHalfItems) * 6);
                    ?>
                        <div class="es-shop-hero__subcats">
                            <div class="ese-cat-subcat-head">
                                <div class="flex items-center gap-2 text-xs font-black text-slate-700">
                                    <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                    <span><?php esc_html_e('انواع پروژه‌ها:', 'erfansanat'); ?></span>
                                </div>
                            </div>

                            <?php if ($hasPrjMarquee) : ?>
                                <div class="ese-cat-subcat-marquee" dir="ltr" data-es-marquee-repeat="<?php echo (int) $prjRepeat; ?>">
                                    <div class="ese-cat-subcat-marquee-track" style="--es-marquee-duration: <?php echo (int) $prjMarqueeDur; ?>s;">
                                        <div class="ese-cat-subcat-marquee-group" data-es-marquee-source="true">
                                            <?php foreach ($prjRibbonTerms as $pt) :
                                                $ptLink = get_term_link($pt);
                                                if (is_wp_error($ptLink)) {
                                                    continue;
                                                }
                                                $ptCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $pt->count) : (string) (int) $pt->count;
                                            ?>
                                                <a href="<?php echo esc_url($ptLink); ?>" class="ese-cat-subcat-chip" dir="rtl">
                                                    <span><?php echo esc_html($pt->name); ?></span>
                                                    <?php if ($pt->count > 0) : ?>
                                                        <span class="ese-cat-subcat-badge"><?php echo esc_html($ptCountFa); ?></span>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="ese-cat-subcat-static">
                                    <?php foreach ($prjRibbonTerms as $pt) :
                                        $ptLink = get_term_link($pt);
                                        if (is_wp_error($ptLink)) {
                                            continue;
                                        }
                                        $ptCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $pt->count) : (string) (int) $pt->count;
                                    ?>
                                        <a href="<?php echo esc_url($ptLink); ?>" class="ese-cat-subcat-chip">
                                            <span><?php echo esc_html($pt->name); ?></span>
                                            <?php if ($pt->count > 0) : ?>
                                                <span class="ese-cat-subcat-badge"><?php echo esc_html($ptCountFa); ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Clean Museum Project Slider Frame Column (Left in RTL) -->
                <div>
                    <div class="es-shop-hero__frame ese-cat-hero-card" data-es-shop-slider="true" data-autoplay-ms="<?php echo (int) $prjSliderSpeedMs; ?>" role="region" aria-roledescription="<?php esc_attr_e('اسلایدر', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('نمونه پروژه‌های اجراشده عرفان صنعت', 'erfansanat'); ?>">
                        <div class="es-shop-hero__img-wrap es-shop-slider__viewport">
                            <?php
                            $prjTransparentPx = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
                            foreach ($prjHeroSlides as $sIdx => $slide) :
                                $isActiveSlide = ($sIdx === 0);
                            ?>
                                <a
                                    href="<?php echo esc_url($slide['url']); ?>"
                                    class="es-shop-slider__slide<?php echo $isActiveSlide ? ' is-active' : ''; ?>"
                                    id="es-shop-slide-<?php echo (int) $sIdx; ?>"
                                    data-es-slider-slide="<?php echo (int) $sIdx; ?>"
                                    data-slide-title="<?php echo esc_attr($slide['title']); ?>"
                                    data-slide-year="<?php echo esc_attr($slide['year_label']); ?>"
                                    data-slide-url="<?php echo esc_attr($slide['url']); ?>"
                                    <?php echo $isActiveSlide ? '' : 'aria-hidden="true" tabindex="-1"'; ?>
                                >
                                    <img
                                        src="<?php echo $isActiveSlide ? esc_url($slide['image']) : $prjTransparentPx; ?>"
                                        <?php echo $isActiveSlide ? '' : 'data-src="' . esc_url($slide['image']) . '"'; ?>
                                        alt="<?php echo esc_attr($slide['title']); ?>"
                                        class="es-shop-hero__img es-shop-slider__img"
                                        loading="<?php echo $isActiveSlide ? 'eager' : 'lazy'; ?>"
                                        <?php echo $isActiveSlide ? 'fetchpriority="high"' : ''; ?>
                                        decoding="<?php echo $isActiveSlide ? 'sync' : 'async'; ?>"
                                        <?php echo function_exists('es_image_size_attributes') ? es_image_size_attributes((string) $slide['image']) : ''; ?>
                                    />
                                </a>
                            <?php endforeach; ?>

                            <?php if ($prjSlideCount > 1) : ?>
                                <button type="button" class="es-shop-slider__arrow es-shop-slider__arrow--prev" data-es-slider-prev="true" aria-label="<?php esc_attr_e('پروژه قبلی', 'erfansanat'); ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                </button>
                                <button type="button" class="es-shop-slider__arrow es-shop-slider__arrow--next" data-es-slider-next="true" aria-label="<?php esc_attr_e('پروژه بعدی', 'erfansanat'); ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                                </button>

                                <div class="es-shop-hero__dots-dock">
                                    <div class="es-shop-hero__dots" role="tablist" aria-label="<?php esc_attr_e('اسلایدهای پروژه‌های اجراشده', 'erfansanat'); ?>">
                                        <svg viewBox="0 0 40 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--left">
                                            <path class="es-shop-hero__dots-fillet-fill" d="M 40 0.5 L 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5 L 0 26 L 40 26 Z"></path>
                                            <path class="es-shop-hero__dots-fillet-stroke" d="M 40 0.5 L 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
                                        </svg>
                                        <svg viewBox="0 0 40 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--right">
                                            <path class="es-shop-hero__dots-fillet-fill" d="M 0 0.5 L 4 0.5 C 21.28 0.5, 22.72 25.5, 40 25.5 L 40 26 L 0 26 Z"></path>
                                            <path class="es-shop-hero__dots-fillet-stroke" d="M 0 0.5 L 4 0.5 C 21.28 0.5, 22.72 25.5, 40 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
                                        </svg>
                                        <?php foreach ($prjHeroSlides as $dIdx => $slide) :
                                            $isActiveDot = ($dIdx === 0);
                                            $dotNumFa    = function_exists('es_fa_num') ? es_fa_num((string) ($dIdx + 1)) : (string) ($dIdx + 1);
                                        ?>
                                            <button
                                                type="button"
                                                class="es-shop-hero__dot<?php echo $isActiveDot ? ' is-active' : ''; ?>"
                                                data-es-slider-dot="<?php echo (int) $dIdx; ?>"
                                                aria-controls="es-shop-slide-<?php echo (int) $dIdx; ?>"
                                                role="tab"
                                                aria-selected="<?php echo $isActiveDot ? 'true' : 'false'; ?>"
                                                aria-label="<?php echo esc_attr(sprintf(__('اسلاید %s: %s', 'erfansanat'), $dotNumFa, $slide['title'])); ?>"
                                            ><span aria-hidden="true"></span></button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="es-shop-hero__cap">
                            <div class="es-shop-hero__cap-info" data-es-slider-cap-info="true">
                                <a href="<?php echo esc_url($prjFirstSlide['url']); ?>" class="es-shop-hero__cap-title" data-es-slider-title="true">
                                    <?php echo esc_html($prjFirstSlide['title']); ?>
                                </a>
                                <div class="es-shop-hero__cap-sub" data-es-slider-year="true">
                                    <?php echo esc_html($prjFirstSlide['year_label']); ?>
                                </div>
                            </div>

                            <a
                                href="<?php echo esc_url($prjFirstSlide['url']); ?>"
                                class="es-shop-hero__catalog-btn"
                                data-es-slider-cta="true"
                            >
                                <span><?php esc_html_e('مشاهده پروژه', 'erfansanat'); ?></span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div aria-hidden="true" class="es-shop-hero__divider"></div>
    </section>
    <?php endif; ?>

    <!-- Section 2: Archive & Projects Grid with Smart Dropdown Sidebar (Design 2) -->
    <?php $filtersEnabled = !function_exists('es_is_on') || es_is_on('arc_prj_filters_enabled', true); ?>
    <section id="archive" class="mx-auto max-w-7xl scroll-mt-24 px-5 lg:px-8 <?php echo $showPrjHero ? 'py-12 lg:py-16' : 'pt-28 pb-12 lg:pt-36 lg:pb-16'; ?>" data-projects-archive="true">
        <div class="grid items-start gap-8 lg:grid-cols-12">

            <?php if ($filtersEnabled) : ?>
            <!-- Sidebar Filters (Desktop - Inline Searchable Cards, Non-Sticky) -->
            <aside aria-label="<?php esc_attr_e('فیلتر و دسته‌بندی پروژه‌ها', 'erfansanat'); ?>" class="hidden lg:col-span-4 lg:block xl:col-span-3">
                <div class="space-y-5 rounded-[1.75rem] border border-slate-200/90 bg-white p-5 shadow-xs">
                    
                    <!-- Sidebar Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5" aria-hidden="true"><path d="M10 5H3"></path><path d="M12 19H3"></path><path d="M14 3v4"></path><path d="M16 17v4"></path><path d="M21 12h-9"></path><path d="M21 19h-5"></path><path d="M21 5h-7"></path><path d="M8 10v4"></path><path d="M8 12H3"></path></svg>
                            </span>
                            <div>
                                <h2 class="text-[14.5px] font-black text-slate-900"><?php esc_html_e('فیلترهای هوشمند', 'erfansanat'); ?></h2>
                                <p class="text-[11.5px] font-semibold text-slate-500">
                                    <span data-project-count="true"><?php echo esc_html(es_fa_num((int) $totalProjectsCount)); ?></span> <?php esc_html_e('پروژه موجود', 'erfansanat'); ?>

                                </p>
                            </div>
                        </div>
                        <?php if ($hasActiveFilters) : ?>
                            <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition-colors hover:bg-rose-100" title="<?php esc_attr_e('پاک‌کردن تمام فیلترها', 'erfansanat'); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                <span><?php esc_html_e('بازنشانی', 'erfansanat'); ?></span>
                            </a>
                        <?php else : ?>
                            <span class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-500"><?php esc_html_e('پیش‌فرض', 'erfansanat'); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Search Box -->
                    <div>
                        <label for="project-sidebar-search" class="mb-2 block text-[12px] font-extrabold text-slate-700"><?php esc_html_e('جستجو در پروژه‌ها', 'erfansanat'); ?></label>
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                            <input type="hidden" name="post_type" value="projects" />
                            <input type="text" id="project-sidebar-search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" placeholder="<?php esc_attr_e('نام پروژه، شهر، کارفرما...', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-xs font-bold text-slate-800 placeholder-slate-500 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all" />
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </form>
                    </div>

                    <!-- Filter 1: Project Types (Category) Inline Searchable Card + Quick Chips -->
                    <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                        <div class="border-t border-slate-100 pt-4" data-filter-wrapper="cat-desktop">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span><?php esc_html_e('دسته‌بندی موضوعی', 'erfansanat'); ?></span>
                                </span>
                                <?php if ($isTypeTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[10.5px] font-bold text-rose-600 hover:underline"><?php esc_html_e('حذف فیلتر', 'erfansanat'); ?></a>
                                <?php endif; ?>
                            </div>

                            <!-- Inline Searchable Card (Option B) -->
                            <div id="cat-desktop" class="ese-filter-inline-card">
                                <div class="ese-filter-inline-card__search">
                                    <div class="ese-filter-search-wrap">
                                        <svg class="ese-filter-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <input type="text" placeholder="<?php esc_attr_e('جستجو در دسته‌بندی‌ها...', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('جستجو در دسته‌بندی‌های پروژه', 'erfansanat'); ?>" class="ese-filter-search-box" />
                                        <button type="button" class="ese-filter-search-clear" data-es-clear-filter-search="true" aria-label="<?php esc_attr_e('پاک کردن جستجو', 'erfansanat'); ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="ese-filter-scrollbar ese-filter-inline-list space-y-1" data-es-mirror-source="proj-types">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-white hover:text-emerald-700 border border-transparent'; ?>" data-label="<?php echo esc_attr(mb_strtolower(__('همه موضوعات پروژه‌ها', 'erfansanat'))); ?>">
                                        <span class="truncate"><?php esc_html_e('همه موضوعات پروژه‌ها', 'erfansanat'); ?></span>
                                        <span class="ese-filter-item__count shrink-0 mr-1.5"><?php echo esc_html(es_fa_num((int) (wp_count_posts('projects')->publish ?? 0))); ?></span>
                                    </a>
                                    <?php foreach ($projectTypes as $pType) :
                                        $pTypeLink = get_term_link($pType);
                                        if (is_wp_error($pTypeLink)) {
                                            continue;
                                        }
                                        $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                                    ?>
                                        <a href="<?php echo esc_url($pTypeLink); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo $isActive ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-white hover:text-emerald-700 border border-transparent'; ?>" data-label="<?php echo esc_attr(mb_strtolower($pType->name)); ?>">
                                            <span class="truncate"><?php echo esc_html($pType->name); ?></span>
                                            <span class="ese-filter-item__count shrink-0 mr-1.5"><?php echo esc_html($pType->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                                <div class="ese-filter-empty" data-es-filter-empty="true"><?php esc_html_e('دسته‌بندی با این عبارت یافت نشد.', 'erfansanat'); ?></div>
                            </div>

                            <!-- Quick Chips for top categories -->
                            <?php if (!empty($topProjectTypes)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5" data-es-mirror-source="proj-top-types">
                                    <?php foreach ($topProjectTypes as $topP) :
                                        $topPLink = get_term_link($topP);
                                        if (is_wp_error($topPLink)) {
                                            continue;
                                        }
                                        $isTopActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $topP->term_id);
                                    ?>
                                        <a href="<?php echo esc_url($topPLink); ?>" class="rounded-lg px-2 py-1 text-[11px] font-bold transition-all <?php echo $isTopActive ? 'bg-emerald-600 text-white shadow-2xs font-extrabold' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50 hover:text-emerald-800 border border-slate-200/60'; ?>" title="<?php echo esc_attr($topP->name); ?>">
                                            <?php echo esc_html($topP->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Filter 2: City Inline Searchable Card + Quick Chips -->
                    <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                        <div class="border-t border-slate-100 pt-4" data-filter-wrapper="city-desktop">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span><?php esc_html_e('شهر و استان اجرا', 'erfansanat'); ?></span>
                                </span>
                                <?php if ($isCityTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[10.5px] font-bold text-rose-600 hover:underline"><?php esc_html_e('حذف فیلتر', 'erfansanat'); ?></a>
                                <?php endif; ?>
                            </div>

                            <!-- Inline Searchable Card (Option B) -->
                            <div id="city-desktop" class="ese-filter-inline-card">
                                <div class="ese-filter-inline-card__search">
                                    <div class="ese-filter-search-wrap">
                                        <svg class="ese-filter-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <input type="text" placeholder="<?php esc_attr_e('جستجو در شهر و استان...', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('جستجو در شهر و استان', 'erfansanat'); ?>" class="ese-filter-search-box" />
                                        <button type="button" class="ese-filter-search-clear" data-es-clear-filter-search="true" aria-label="<?php esc_attr_e('پاک کردن جستجو', 'erfansanat'); ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="ese-filter-scrollbar ese-filter-inline-list space-y-1" data-es-mirror-source="proj-cities">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-white hover:text-emerald-700 border border-transparent'; ?>" data-label="<?php echo esc_attr(mb_strtolower(__('همه استان‌ها و شهرها', 'erfansanat'))); ?>">
                                        <span class="truncate"><?php esc_html_e('همه استان‌ها و شهرها', 'erfansanat'); ?></span>
                                        <span class="ese-filter-item__count shrink-0 mr-1.5"><?php echo count($cities); ?> <?php esc_html_e('شهر', 'erfansanat'); ?></span>
                                    </a>
                                    <?php foreach ($cities as $c) :
                                        $cityLink = get_term_link($c);
                                        if (is_wp_error($cityLink)) {
                                            continue;
                                        }
                                        $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                                    ?>
                                        <a href="<?php echo esc_url($cityLink); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo $isCityActive ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-white hover:text-emerald-700 border border-transparent'; ?>" data-label="<?php echo esc_attr(mb_strtolower($c->name)); ?>">
                                            <span class="truncate"><?php esc_html_e('پروژه‌های', 'erfansanat'); ?> <?php echo esc_html($c->name); ?></span>
                                            <span class="ese-filter-item__count shrink-0 mr-1.5"><?php echo esc_html($c->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                                <div class="ese-filter-empty" data-es-filter-empty="true"><?php esc_html_e('شهر یا استانی با این نام یافت نشد.', 'erfansanat'); ?></div>
                            </div>

                            <!-- Quick Chips for top cities -->
                            <?php if (!empty($topCities)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5" data-es-mirror-source="proj-top-cities">
                                    <?php foreach ($topCities as $topC) :
                                        $topCLink = get_term_link($topC);
                                        if (is_wp_error($topCLink)) {
                                            continue;
                                        }
                                        $isTopCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $topC->term_id);
                                    ?>
                                        <a href="<?php echo esc_url($topCLink); ?>" class="rounded-lg px-2 py-1 text-[11px] font-bold transition-all <?php echo $isTopCityActive ? 'bg-emerald-600 text-white shadow-2xs font-extrabold' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50 hover:text-emerald-800 border border-slate-200/60'; ?>" title="<?php /* translators: %s: city name. */ echo esc_attr(sprintf(__('پروژه‌های %s', 'erfansanat'), $topC->name)); ?>">
                                            <?php echo esc_html($topC->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Active Filter Pill (When a filter is active) -->
                    <?php if ($hasActiveFilters) : ?>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="font-bold text-emerald-900"><?php esc_html_e('فیلتر فعال:', 'erfansanat'); ?></span>
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] font-bold text-rose-600 hover:underline"><?php esc_html_e('حذف', 'erfansanat'); ?></a>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <?php if ($currentTerm) : ?>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-emerald-300 px-2 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                        <?php echo esc_html($currentTerm->name); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (get_search_query(false)) : ?>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-emerald-300 px-2 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                        <?php esc_html_e('جستجو:', 'erfansanat'); ?> <?php echo esc_html(get_search_query(false)); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </aside>
            <?php endif; ?>

            <!-- Main Project Grid & Content -->
            <div class="<?php echo $filtersEnabled ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'; ?> space-y-8">

                <?php if ($filtersEnabled) : ?>
                <!-- Mobile Filter Trigger Bar (Visible only on mobile/tablet) -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs lg:hidden">
                    <span class="text-xs font-semibold text-slate-500">
                        <?php esc_html_e('نمایش', 'erfansanat'); ?> <strong class="font-black text-slate-900" data-project-count="true"><?php echo esc_html(es_fa_num((int) $totalProjectsCount)); ?></strong> <?php esc_html_e('پروژه', 'erfansanat'); ?>

                    </span>
                    <button type="button" data-archive-drawer-open="true" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-3.5 py-2 text-[12px] font-extrabold text-white shadow-xs transition-colors hover:bg-emerald-800 cursor-pointer">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        <span><?php esc_html_e('فیلتر و دسته‌بندی', 'erfansanat'); ?></span>
                        <?php if ($hasActiveFilters) : ?>
                            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                        <?php endif; ?>
                    </button>
                </div>
                <?php endif; ?>

                <?php if (!$showPrjHero) : ?>
                    <h1 class="mb-6 text-2xl font-extrabold text-slate-900"><?php echo esc_html($pageTitle); ?></h1>
                <?php endif; ?>

                <!-- Projects Grid -->
                <?php if (have_posts()) : ?>
                    <?php if ($showPrjHero) : ?>
                        <h2 class="sr-only"><?php esc_html_e('فهرست پروژه‌های اجراشده', 'erfansanat'); ?></h2>
                    <?php endif; ?>
                    <div class="grid gap-6 sm:grid-cols-2 <?php echo esc_attr($gridColsClass); ?>">
                        <?php
                        $projArchiveStyle = function_exists('es_resolve_card_style')
                            ? es_resolve_card_style('projects_archive_card_style', 'project_card_style', 'card-1')
                            : 'card-1';
                        while (have_posts()) :
                            the_post();
                            get_template_part('template-parts/cards/card-project', null, ['style' => $projArchiveStyle]);
                        endwhile;
                        ?>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-12 flex justify-center">
                        <?php
                        the_posts_pagination([
                            'mid_size'           => 2,
                            'prev_text'          => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline"><polyline points="9 18 15 12 9 6"></polyline></svg> <span>قبلی</span>',
                            'next_text'          => '<span>بعدی</span> <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline"><polyline points="15 18 9 12 15 6"></polyline></svg>',
                            'screen_reader_text' => __('صفحه‌بندی پروژه‌ها', 'erfansanat'),
                        ]);
                        ?>
                    </div>

                <?php else : ?>
                    <div class="w-full space-y-6">

                        <!-- Hero Empty Banner -->
                        <div class="relative w-full overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                            <!-- Decorative background -->
                            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                                <div class="absolute inset-0" style="background-image:radial-gradient(900px 400px at 50% -10%, rgba(16,185,129,0.07), transparent 60%)"></div>
                                <div class="absolute -right-24 -top-20 h-72 w-72 rounded-full bg-emerald-200/40 blur-[90px]"></div>
                                <div class="absolute -left-28 bottom-0 h-64 w-64 rounded-full bg-teal-100/50 blur-[90px]"></div>
                            </div>

                            <div class="relative z-10 flex flex-col items-center justify-center px-6 py-14 text-center sm:py-16 lg:py-20">
                                <!-- Icon -->
                                <div class="mb-6 inline-flex h-20 w-20 items-center justify-center rounded-2xl border border-emerald-200/60 bg-emerald-50 text-emerald-600 shadow-xs">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 8 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>
                                        <path d="M12 11v6"/><path d="M9 14h6"/>
                                    </svg>
                                </div>

                                <!-- Title -->
                                <h2 class="text-2xl font-black text-slate-900 sm:text-3xl">
                                    <?php if ($currentTerm) : ?>
                                        <?php esc_html_e('پروژه‌ای در دسته «', 'erfansanat'); ?><span class="text-emerald-700"><?php echo esc_html($rawTermTitle); ?></span><?php esc_html_e('» یافت نشد', 'erfansanat'); ?>

                                    <?php else : ?>
                                        <?php esc_html_e('پروژه‌ای در این بخش یافت نشد', 'erfansanat'); ?>
                                    <?php endif; ?>
                                </h2>
                                <p class="mt-3 max-w-lg text-sm font-semibold leading-7 text-slate-500 sm:text-base">
                                    <?php esc_html_e('در حال حاضر هیچ پروژه‌ای تحت این فیلتر یا دسته‌بندی ثبت نشده است. فیلترهای دیگر را امتحان کنید یا به آرشیو کامل پروژه‌ها بازگردید.', 'erfansanat'); ?>
                                </p>

                                <!-- Action Buttons -->
                                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>"
                                       class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-black text-white shadow-sm transition-all hover:bg-emerald-800 hover:shadow-md">
                                        <span><?php esc_html_e('مشاهده همه پروژه‌ها', 'erfansanat'); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 rotate-180" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                    </a>
                                    <?php if ($hasActiveFilters) : ?>
                                        <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>"
                                           class="inline-flex items-center gap-2 rounded-xl border border-rose-100 bg-rose-50 px-5 py-3 text-sm font-extrabold text-rose-700 transition-colors hover:border-rose-200 hover:bg-rose-50">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                            <span><?php esc_html_e('حذف فیلترهای فعال', 'erfansanat'); ?></span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Suggested Project Types -->
                        <?php if (!empty($topProjectTypes) && count($topProjectTypes) >= 2) : ?>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                </span>
                                <h3 class="text-sm font-black text-slate-900"><?php esc_html_e('پیشنهاد: سایر دسته‌بندی‌های پروژه', 'erfansanat'); ?></h3>
                            </div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <?php foreach ($topProjectTypes as $pType) :
                                    $isCurrentActive = ($currentTerm && $currentTerm->term_id === $pType->term_id);
                                    if ($isCurrentActive) continue;
                                    $termLink = get_term_link($pType);
                                    if (is_wp_error($termLink)) continue;
                                ?>
                                    <a href="<?php echo esc_url($termLink); ?>"
                                       class="group flex flex-col items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50/60 px-3 py-4 text-center text-xs font-bold text-slate-700 transition-all hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-800 hover:shadow-sm">
                                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200/70 bg-white shadow-2xs transition-colors group-hover:border-emerald-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                        </span>
                                        <span class="leading-tight"><?php echo esc_html($pType->name); ?></span>
                                        <span class="rounded-md border border-slate-200/70 bg-white px-2 py-0.5 text-[10px] font-black text-slate-500 transition-colors group-hover:border-emerald-400 group-hover:text-emerald-700">
                                            <?php echo esc_html(es_fa_num((int) $pType->count)); ?> <?php esc_html_e('پروژه', 'erfansanat'); ?>

                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Suggested Cities -->
                        <?php if (!empty($topCities)) : ?>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </span>
                                <h3 class="text-sm font-black text-slate-900"><?php esc_html_e('پروژه‌ها را بر اساس استان و شهر ببینید', 'erfansanat'); ?></h3>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($topCities as $topC) :
                                    $termLink = get_term_link($topC);
                                    if (is_wp_error($termLink)) continue;
                                ?>
                                    <a href="<?php echo esc_url($termLink); ?>"
                                       class="group inline-flex items-center gap-1.5 rounded-xl border border-slate-200/80 bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700 transition-all hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-emerald-600" aria-hidden="true"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <?php echo esc_html($topC->name); ?>
                                        <span class="rounded-md border border-slate-200/70 bg-white px-1.5 py-0.5 text-[10px] font-black text-slate-500 transition-colors group-hover:border-emerald-400 group-hover:text-emerald-700"><?php echo esc_html(es_fa_num((int) $topC->count)); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

                <!-- Taxonomy Description & SEO Technical Guide (Collapsible Card replacing old city box) -->
                <?php if ($currentTerm && !empty($termDescription) && !is_paged()) : ?>
                    <div class="mt-12 rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8 es-cat-description-card" data-category-desc="true">
                        <div class="mb-6 flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 shadow-xs border border-emerald-100/60">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"></path><path d="M6 6h10"></path><path d="M6 10h10"></path></svg>
                                </span>
                                <div>
                                    <h2 class="text-base font-black text-slate-900 sm:text-lg">
                                        <?php esc_html_e('راهنمای جامع و مشخصات فنی', 'erfansanat'); ?> <?php echo esc_html($rawTermTitle ?: $pageTitle); ?>
                                    </h2>
                                    <p class="mt-0.5 text-xs font-semibold text-slate-500"><?php esc_html_e('نکات کلیدی طراحی، استانداردها و تکنولوژی اجرای مستقیم', 'erfansanat'); ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Full SEO Content Container with Smooth Expand/Collapse -->
                        <div class="relative">
                            <div class="es-cat-desc-wrapper relative overflow-hidden transition-[max-height] duration-500 ease-in-out" style="max-height: 240px;">
                                <div class="es-cat-desc-content space-y-4 text-sm leading-8 text-slate-700 sm:text-[15px] sm:leading-8">
                                    <?php
                                    $safeTermDesc = \ErfanSanat\Theme\Core\Theme::instance()->demoteContentH1((string) $termDescription);
                                    echo wp_kses_post($safeTermDesc);
                                    ?>
                                </div>
                                <!-- Bottom fade out overlay for collapsed preview -->
                                <div class="es-cat-desc-fade pointer-events-none absolute bottom-0 inset-x-0 transition-opacity duration-300"></div>
                            </div>

                            <!-- Read More / Read Less Toggle Button -->
                            <div class="es-cat-desc-btn-wrap text-center">
                                <button type="button" class="es-cat-desc-toggle" aria-expanded="false">
                                    <span class="es-cat-desc-toggle-text"><?php esc_html_e('مشاهده بیشتر و مطالعه راهنما', 'erfansanat'); ?></span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="es-cat-desc-icon h-4 w-4 transition-transform duration-300"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <?php if ($filtersEnabled) : ?>
        <!-- Mobile Floating Action Button (FAB) inside #archive -->
        <div data-archive-fab="true" class="fixed bottom-5 left-1/2 z-40 -translate-x-1/2 transition-all duration-300 lg:hidden">
            <button type="button" data-archive-drawer-open="true" class="flex items-center gap-2.5 rounded-full border border-emerald-400/30 bg-slate-950/95 px-5 py-3.5 text-[13px] font-black text-white shadow-[0_18px_40px_-10px_rgba(0,0,0,0.55)] backdrop-blur-md transition-transform active:scale-95 cursor-pointer whitespace-nowrap">
                <svg class="h-4 w-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span><?php esc_html_e('فیلتر و دسته‌بندی پروژه‌ها', 'erfansanat'); ?></span>
                <span class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-extrabold text-white">
                    <span data-project-count="true"><?php echo esc_html(es_fa_num((int) $totalProjectsCount)); ?></span>
                </span>
            </button>
        </div>

        <!-- Mobile Filter Drawer / Modal inside #archive -->
        <div data-archive-drawer="true" aria-label="<?php esc_attr_e('فیلتر و دسته‌بندی پروژه‌ها', 'erfansanat'); ?>" aria-modal="true" role="dialog" class="hidden fixed inset-0 z-50 items-end justify-center p-0 sm:items-center sm:p-4 lg:hidden">
            <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity duration-300 ease-out opacity-0" data-archive-drawer-backdrop="true"></div>
            <div data-archive-drawer-panel="true" class="relative z-10 flex max-h-[86vh] w-full max-w-lg flex-col overflow-hidden rounded-t-[2rem] bg-white shadow-2xl sm:rounded-[2rem] transition-transform duration-300 ease-out transform translate-y-full sm:translate-y-6 sm:scale-95">

                <!-- Drawer Header -->
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        </span>
                        <div>
                            <p class="text-[15px] font-black text-slate-900"><?php esc_html_e('فیلتر و دسته‌بندی پروژه‌ها', 'erfansanat'); ?></p>
                            <p class="text-[11.5px] font-semibold text-slate-500"><?php esc_html_e('انتخاب دسته‌بندی موضوعی یا شهر و استان اجرا', 'erfansanat'); ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if ($hasActiveFilters) : ?>
                            <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="inline-flex items-center gap-1 rounded-lg border border-rose-100 bg-rose-50/80 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100">
                                <span><?php esc_html_e('پاکسازی', 'erfansanat'); ?></span>
                            </a>
                        <?php endif; ?>
                        <button type="button" data-archive-drawer-close="true" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 cursor-pointer" aria-label="<?php esc_attr_e('بستن پنجره فیلتر', 'erfansanat'); ?>">
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Drawer Body -->
                <div class="flex-1 space-y-5 overflow-y-auto p-5">
                    <!-- Search -->
                    <div>
                        <label for="project-modal-search" class="mb-2 block text-[12px] font-extrabold text-slate-700"><?php esc_html_e('جستجو در پروژه‌ها', 'erfansanat'); ?></label>
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                            <input type="hidden" name="post_type" value="projects" />
                            <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" id="project-modal-search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" placeholder="<?php esc_attr_e('نام پروژه، شهر، کارفرما...', 'erfansanat'); ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-[13px] font-medium text-slate-800 placeholder:text-slate-500 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        </form>
                    </div>

                    <!-- Project Types (Inline Searchable Card) -->
                    <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                        <div class="border-t border-slate-100 pt-4" data-filter-wrapper="cat-mobile">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span><?php esc_html_e('دسته‌بندی موضوعی', 'erfansanat'); ?></span>
                                </span>
                                <?php if ($isTypeTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] font-bold text-rose-600 hover:underline"><?php esc_html_e('حذف فیلتر', 'erfansanat'); ?></a>
                                <?php endif; ?>
                            </div>

                            <div id="cat-mobile" class="ese-filter-inline-card">
                                <div class="ese-filter-inline-card__search">
                                    <div class="ese-filter-search-wrap">
                                        <svg class="ese-filter-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <input type="text" placeholder="<?php esc_attr_e('جستجو در دسته‌بندی‌ها...', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('جستجو در دسته‌بندی‌های پروژه (موبایل)', 'erfansanat'); ?>" class="ese-filter-search-box" />
                                        <button type="button" class="ese-filter-search-clear" data-es-clear-filter-search="true" aria-label="<?php esc_attr_e('پاک کردن جستجو', 'erfansanat'); ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="ese-filter-scrollbar ese-filter-inline-list ese-filter-inline-list--mobile space-y-1" data-es-mirror-target="proj-types">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-white border border-transparent'; ?>">
                                        <span><?php esc_html_e('همه موضوعات', 'erfansanat'); ?></span>
                                        <span class="ese-filter-item__count shrink-0 mr-1.5"><?php echo esc_html(es_fa_num((int) (wp_count_posts('projects')->publish ?? 0))); ?></span>
                                    </a>
                                </div>
                                <div class="ese-filter-empty" data-es-filter-empty="true"><?php esc_html_e('دسته‌بندی با این عبارت یافت نشد.', 'erfansanat'); ?></div>
                            </div>

                            <?php if (!empty($topProjectTypes)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5" data-es-mirror-target="proj-top-types"></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Cities (Inline Searchable Card) -->
                    <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                        <div class="border-t border-slate-100 pt-4" data-filter-wrapper="city-mobile">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span><?php esc_html_e('شهر و استان', 'erfansanat'); ?></span>
                                </span>
                                <?php if ($isCityTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] font-bold text-rose-600 hover:underline"><?php esc_html_e('حذف فیلتر', 'erfansanat'); ?></a>
                                <?php endif; ?>
                            </div>

                            <div id="city-mobile" class="ese-filter-inline-card">
                                <div class="ese-filter-inline-card__search">
                                    <div class="ese-filter-search-wrap">
                                        <svg class="ese-filter-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <input type="text" placeholder="<?php esc_attr_e('جستجو در شهر و استان...', 'erfansanat'); ?>" aria-label="<?php esc_attr_e('جستجو در شهر و استان (موبایل)', 'erfansanat'); ?>" class="ese-filter-search-box" />
                                        <button type="button" class="ese-filter-search-clear" data-es-clear-filter-search="true" aria-label="<?php esc_attr_e('پاک کردن جستجو', 'erfansanat'); ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="ese-filter-scrollbar ese-filter-inline-list ese-filter-inline-list--mobile space-y-1" data-es-mirror-target="proj-cities">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-white border border-transparent'; ?>">
                                        <span><?php esc_html_e('همه شهرها', 'erfansanat'); ?></span>
                                        <span class="ese-filter-item__count shrink-0 mr-1.5"><?php echo count($cities); ?> <?php esc_html_e('شهر', 'erfansanat'); ?></span>
                                    </a>
                                </div>
                                <div class="ese-filter-empty" data-es-filter-empty="true"><?php esc_html_e('شهر یا استانی با این نام یافت نشد.', 'erfansanat'); ?></div>
                            </div>

                            <?php if (!empty($topCities)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5" data-es-mirror-target="proj-top-cities"></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Drawer Footer -->
                <div class="border-t border-slate-100 p-4 bg-slate-50/70 flex items-center gap-3">
                    <button type="button" data-archive-drawer-close="true" class="flex-1 rounded-xl bg-emerald-700 py-3 text-center text-xs font-extrabold text-white shadow-md shadow-emerald-700/20 hover:bg-emerald-800 transition-colors cursor-pointer">
                        <?php esc_html_e('مشاهده پروژه‌ها (', 'erfansanat'); ?><span data-project-count="true"><?php echo esc_html(es_fa_num((int) $totalProjectsCount)); ?></span>)
                    </button>
                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer">
                        <?php esc_html_e('بازنشانی فیلترها', 'erfansanat'); ?>

                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </section>

    <!-- Bottom CTA Section -->
    <?php if (function_exists('es_is_on') ? es_is_on('arc_prj_cta', true) : true) : ?>
        <?php get_template_part('template-parts/home/section-contact-cta'); ?>
    <?php endif; ?>

</main>

<?php
endif;
get_footer();
