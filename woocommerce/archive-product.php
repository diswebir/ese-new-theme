<?php
/**
 * The Template for displaying product archives, including the main shop page which is a post type archive.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

defined('ABSPATH') || exit;

// Neutralize default WooCommerce wrappers & duplicate UI outputs on this custom archive template
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10);
remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
remove_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

get_header('shop');

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('archive')) :

/**
 * Hook: woocommerce_before_main_content.
 */
do_action('woocommerce_before_main_content');

// Determine current archive context
$isTaxCategory = is_tax('product_cat');
$currentTerm   = $isTaxCategory ? get_queried_object() : null;
$currentTermId = $currentTerm ? $currentTerm->term_id : 0;

// Shop / Archive Titles
$customTitle = function_exists('es_opt') ? es_opt('shop_archive_title', '') : '';
$customDesc  = function_exists('es_opt') ? es_opt('shop_archive_desc', '') : '';

$pageTitle = '';
$pageDesc  = '';

if ($isTaxCategory && $currentTerm) {
    $pageTitle = single_term_title('', false);
    $pageDesc  = term_description();
} elseif (function_exists('is_shop') && is_shop()) {
    $pageTitle = !empty($customTitle) ? $customTitle : (function_exists('woocommerce_page_title') ? woocommerce_page_title(false) : 'فروشگاه محصولات');
    $pageDesc  = !empty($customDesc) ? $customDesc : get_the_archive_description();
} else {
    $pageTitle = get_the_archive_title();
    $pageDesc  = get_the_archive_description();
}

if (empty($pageTitle)) {
    $pageTitle = 'فروشگاه محصولات';
}
if (empty($pageDesc)) {
    $pageDesc = 'مجموعه‌ای کامل از تجهیزات نورپردازی پیشرفته؛ از پوینت لایت پیکسل، ریسه‌های بلوطی، فندقی و سوزنی IP68 تا درختان نوری هوشمند، خورشیدنماها و باکس کنترل مرکزی';
}

// Hero Title Splitting for gradient effect in shop page
$titleMain      = 'فروشگاه محصولات';
$titleHighlight = 'نورپردازی شهری و صنعتی';

if ($isTaxCategory && $currentTerm) {
    $titleMain      = $pageTitle;
    $titleHighlight = '';
} else {
    if (!empty($customTitle)) {
        $parts = preg_split('/\s*\|\s*|\s*-\s*/u', $customTitle, 2);
        if (count($parts) === 2) {
            $titleMain      = trim($parts[0]);
            $titleHighlight = trim($parts[1]);
        } else {
            $titleMain = $customTitle;
            $titleHighlight = '';
        }
    }
}

// Category / Hero Image
$heroImgUrl = '';
if ($isTaxCategory && $currentTermId) {
    $thumbId = get_term_meta($currentTermId, 'thumbnail_id', true) ?: get_term_meta($currentTermId, 'thumbnail', true);
    if (!empty($thumbId)) {
        $heroImgUrl = is_numeric($thumbId) ? wp_get_attachment_image_url((int)$thumbId, 'full') : $thumbId;
    }
    if (empty($heroImgUrl) && $currentTerm && $currentTerm->parent > 0) {
        $parentThumbId = get_term_meta($currentTerm->parent, 'thumbnail_id', true) ?: get_term_meta($currentTerm->parent, 'thumbnail', true);
        if (!empty($parentThumbId)) {
            $heroImgUrl = is_numeric($parentThumbId) ? wp_get_attachment_image_url((int)$parentThumbId, 'full') : $parentThumbId;
        }
    }
} else {
    $optHeroImg = function_exists('es_opt') ? es_opt('shop_hero_image') : '';
    if (!empty($optHeroImg)) {
        $heroImgUrl = is_numeric($optHeroImg) ? wp_get_attachment_image_url((int)$optHeroImg, 'full') : $optHeroImg;
    }
}
if (empty($heroImgUrl)) {
    $heroImgUrl = function_exists('es_asset') ? es_asset('images/light-tree.jpg') : '';
}

// Child categories for category ribbon
$childCategories = [];
if ($isTaxCategory && $currentTermId) {
    $childCategories = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => $currentTermId,
        'hide_empty' => false,
    ]);
}

// Product count
$productCount = 0;
if ($isTaxCategory && $currentTerm) {
    $productCount = (int) $currentTerm->count;
} else {
    $productCount = (int) ($GLOBALS['wp_query']->found_posts ?? 0);
}

// Contact Info
$contactPhone      = function_exists('es_opt') ? (es_opt('general_contact_phone') ?: es_opt('footer_contact_phone', '031-91091011')) : '031-91091011';
$contactPhoneClean = preg_replace('/[^0-9+]/', '', $contactPhone);
$contactEmail      = function_exists('es_opt') ? es_opt('general_contact_email', 'info@erfansanat.com') : 'info@erfansanat.com';
$showSubcats       = function_exists('es_opt') ? (es_opt('shop_show_subcategories', '1') !== '0') : true;

// Excerpt for Hero Header
$headerExcerpt = $pageDesc;
if (!empty($pageDesc)) {
    $cleanDesc = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($pageDesc)));
    $headerExcerpt = mb_strlen($cleanDesc, 'UTF-8') > 240 ? mb_substr($cleanDesc, 0, 235, 'UTF-8') . '...' : $cleanDesc;
}

// Shop layout & behavior Theme Options
$hideEmptyCats   = function_exists('es_is_on') ? es_is_on('shop_hide_empty_cats', true) : true;
$shopGridCols    = function_exists('es_opt') ? (string) es_opt('shop_grid_cols', '3') : '3';
$shopSidebarMode = function_exists('es_opt') ? (string) es_opt('shop_sidebar_mode', 'right') : 'right';
$shopPerPage     = function_exists('es_opt') ? max(3, min(48, (int) es_opt('shop_per_page', 9))) : 9;
$showSeoGuide    = function_exists('es_is_on') ? es_is_on('shop_show_seo_guide', true) : true;
$showContactCta  = function_exists('es_is_on') ? es_is_on('shop_show_contact_cta', true) : true;

$gridColsClass = match ($shopGridCols) {
    '2'     => 'sm:grid-cols-2',
    '4'     => 'sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4',
    default => 'sm:grid-cols-2 xl:grid-cols-3',
};
$sidebarOrderClass = $shopSidebarMode === 'left' ? 'lg:order-2' : '';
$mainColClass      = $shopSidebarMode === 'hidden'
    ? 'lg:col-span-12 space-y-8'
    : ($shopSidebarMode === 'left' ? 'lg:col-span-8 xl:col-span-9 lg:order-1 space-y-8' : 'lg:col-span-8 xl:col-span-9 space-y-8');

// Categories list for sidebar
$allCategories = get_terms([
    'taxonomy'   => 'product_cat',
    'hide_empty' => $hideEmptyCats,
    'orderby'    => 'count',
    'order'      => 'DESC',
]);

// Dynamic max price from published products for price slider
global $wpdb;
$rawMaxPrice = (int) $wpdb->get_var("
    SELECT MAX(CAST(pm.meta_value AS UNSIGNED))
    FROM {$wpdb->postmeta} pm
    INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
    WHERE pm.meta_key = '_price'
      AND p.post_type = 'product'
      AND p.post_status = 'publish'
      AND pm.meta_value != ''
");
$sliderMinPrice  = 500000;
$sliderStepPrice = 500000;
$sliderMaxPrice  = $rawMaxPrice > $sliderMinPrice ? (int) (ceil($rawMaxPrice / $sliderStepPrice) * $sliderStepPrice) : 15000000;
$sliderMaxLabel  = $sliderMaxPrice >= 1000000000
    ? number_format($sliderMaxPrice / 1000000000, 1) . ' میلیارد تومان'
    : number_format($sliderMaxPrice / 1000000, 0) . ' میلیون تومان';
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <?php if (!function_exists('es_is_on') || es_is_on('shop_hero_enabled', true)) : ?>
    <!-- Section 1: Hero Banner & Breadcrumbs (Reference Exact Design) -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36">
        <?php
        /**
         * Hook: woocommerce_shop_loop_header.
         */
        do_action('woocommerce_shop_loop_header');
        ?>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-200/50 blur-[110px]"></div>
            <div class="absolute -left-28 bottom-10 h-72 w-72 rounded-full bg-teal-100/60 blur-[110px]"></div>
            <div class="absolute left-[10%] top-0 h-full w-px bg-gradient-to-b from-transparent via-emerald-300/25 to-transparent"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <!-- Breadcrumbs -->
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <nav aria-label="مسیر صفحه" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </span>
                        <span>صفحه اصلی</span>
                    </a>
                    
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <?php if ($isTaxCategory && $currentTerm) : ?>
                            <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="rounded-lg px-2 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">فروشگاه محصولات</a>
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php echo esc_html($pageTitle); ?></span>
                        <?php else : ?>
                            <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800">فروشگاه محصولات</span>
                        <?php endif; ?>
                    </span>
                </nav>

                <div class="inline-flex items-center gap-2 rounded-2xl border border-emerald-100 bg-white/90 px-3.5 py-2 text-xs font-bold text-slate-700 shadow-2xs backdrop-blur-xs">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                    </span>
                    <span><strong><?php echo (int) $productCount; ?></strong> کالا در کاتالوگ فعال</span>
                </div>
            </div>

            <!-- Hero Two Columns Layout -->
            <div class="grid items-center gap-12 pb-8 pt-2 lg:grid-cols-[1.02fr_0.98fr] lg:gap-14 lg:pb-12">
                <!-- Text Column (Right in RTL) -->
                <div>
                    <div class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-emerald-200 bg-white py-1.5 pl-5 pr-1.5 shadow-sm">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-emerald-600 text-white shadow-md shadow-emerald-600/25">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2m1-1h6m4 0h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14M17 18a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm-10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
                        </span>
                        <span class="text-[13px] font-extrabold text-emerald-800">
                            <?php echo $isTaxCategory ? ('آرشیو تخصصی ' . esc_html($pageTitle)) : 'فروشگاه رسمی تولیدات کارخانه عرفان صنعت'; ?>
                        </span>
                    </div>

                    <h1 class="text-[2.3rem] font-black leading-[1.28] tracking-[-0.015em] text-slate-950 sm:text-[3rem] lg:text-[3.4rem] lg:leading-[1.22]">
                        <?php echo esc_html($titleMain); ?>
                        <?php if (!empty($titleHighlight)) : ?>
                            <br/>
                            <span class="bg-gradient-to-l from-emerald-800 via-emerald-600 to-teal-700 bg-clip-text text-transparent">
                                <?php echo esc_html($titleHighlight); ?>
                            </span>
                        <?php endif; ?>
                    </h1>

                    <p class="mt-6 max-w-[36rem] text-[15.5px] font-medium leading-9 text-slate-600 lg:text-[16px]">
                        <?php echo esc_html($headerExcerpt); ?>
                    </p>

                    <!-- 4 Feature Badges -->
                    <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="group flex items-center gap-2.5 rounded-2xl border border-emerald-100 bg-white px-3 py-2.5 shadow-xs transition-all hover:border-emerald-200 hover:shadow-xs">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-100 group-hover:text-emerald-800">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </span>
                            <span class="text-[11.5px] font-extrabold leading-4 text-slate-700"><?php echo esc_html(function_exists('es_opt') ? (es_opt('badge_ip68_text', '') ?: 'استاندارد IP67 / IP68') : 'استاندارد IP67 / IP68'); ?></span>
                        </div>
                        <div class="group flex items-center gap-2.5 rounded-2xl border border-emerald-100 bg-white px-3 py-2.5 shadow-xs transition-all hover:border-emerald-200 hover:shadow-xs">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-100 group-hover:text-emerald-800">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <span class="text-[11.5px] font-extrabold leading-4 text-slate-700">دارای کد GS1 و ستاد</span>
                        </div>
                        <div class="group flex items-center gap-2.5 rounded-2xl border border-emerald-100 bg-white px-3 py-2.5 shadow-xs transition-all hover:border-emerald-200 hover:shadow-xs">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-100 group-hover:text-emerald-800">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <span class="text-[11.5px] font-extrabold leading-4 text-slate-700"><?php echo esc_html(function_exists('es_opt') ? (es_opt('badge_warranty_text', '') ?: '۲۴ ماه گارانتی تعویض') : '۲۴ ماه گارانتی تعویض'); ?></span>
                        </div>
                        <div class="group flex items-center gap-2.5 rounded-2xl border border-emerald-100 bg-white px-3 py-2.5 shadow-xs transition-all hover:border-emerald-200 hover:shadow-xs">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-100 group-hover:text-emerald-800">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <span class="text-[11.5px] font-extrabold leading-4 text-slate-700">۵ سال خدمات پس از فروش</span>
                        </div>
                    </div>

                    <!-- Category Ribbon if this is a taxonomy archive -->
                    <?php if ($showSubcats && !empty($childCategories) && !is_wp_error($childCategories)) : ?>
                        <div class="mt-8 border-t border-slate-200/70 pt-6">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="flex items-center gap-2 text-xs font-black text-slate-700 shrink-0">
                                    <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                    <span>زیردسته‌های این شاخه:</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <?php foreach ($childCategories as $childCat) : ?>
                                        <a href="<?php echo esc_url(get_term_link($childCat)); ?>" class="ese-cat-subcat-chip">
                                            <span><?php echo esc_html($childCat->name); ?></span>
                                            <?php if ($childCat->count > 0) : ?>
                                                <span class="ese-cat-subcat-badge"><?php echo (int) $childCat->count; ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Visual Card Column (Left in RTL) -->
                <div class="relative mx-auto w-full max-w-[30rem] pb-4">
                    <div aria-hidden="true" class="absolute left-1/2 top-1/2 h-[70%] w-[70%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-200/50 blur-[80px]"></div>
                    <div class="relative overflow-hidden rounded-[2.5rem] border-2 border-white/80 shadow-[0_32px_70px_-28px_rgba(0,80,40,0.28)] ese-cat-hero-card">
                        <img src="<?php echo esc_url($heroImgUrl); ?>" alt="<?php echo esc_attr($pageTitle); ?>" class="h-[22rem] w-full object-cover sm:h-[25rem] lg:h-[28rem]" />
                        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/45 via-transparent to-transparent"></div>
                        <?php if (!function_exists('es_is_on') || es_is_on('shop_show_inquiry_btn', true)) : ?>
                        <div class="absolute bottom-5 inset-x-3.5 sm:bottom-6 sm:inset-x-4 flex items-center justify-between gap-3 rounded-2xl border border-white/60 bg-white/90 px-3.5 py-2.5 sm:px-4 sm:py-3 backdrop-blur-md shadow-lg">
                            <div class="flex flex-col min-w-0">
                                <span class="text-[10.5px] sm:text-[11px] font-bold text-slate-500 truncate">پیشنهاد ویژه کارخانه</span>
                                <span class="text-[13px] sm:text-[14px] font-black text-slate-900 truncate">استعلام قیمت روز + مشاوره رایگان</span>
                            </div>
                            <a href="tel:<?php echo esc_attr($contactPhoneClean); ?>" class="shrink-0 rounded-xl bg-emerald-700 px-3 py-1.5 sm:px-3.5 sm:py-2 text-[12px] sm:text-[12.5px] font-black text-white shadow-lg transition-colors hover:bg-emerald-800">
                                <?php echo esc_html(function_exists('es_opt') ? (es_opt('shop_inquiry_btn_text', '') ?: 'تماس بگیرید') : 'تماس بگیرید'); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    <span class="absolute -top-4 right-4 sm:right-6 lg:right-8 z-20 flex items-center gap-2 rounded-2xl border border-emerald-100 bg-white px-3.5 py-2 sm:px-4 sm:py-2.5 shadow-xl">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-70"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                        </span>
                        <span class="text-[12px] sm:text-[12.5px] font-extrabold text-slate-900">موجود در انبار کارخانه</span>
                    </span>
                    <span class="absolute -bottom-2 left-4 sm:left-6 lg:left-5 xl:left-6 z-20 flex items-center gap-2.5 rounded-2xl bg-emerald-800 px-3.5 py-2.5 sm:px-4 sm:py-3 text-white border-2 border-white/90 shadow-[0_20px_40px_-16px_rgba(0,80,40,0.5)]">
                        <svg class="h-5 w-5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span class="flex flex-col leading-tight whitespace-nowrap">
                            <span class="text-[12.5px] sm:text-[13px] font-black">۲۴ ماه گارانتی</span>
                            <span class="text-[10px] sm:text-[10.5px] font-medium text-emerald-200">۵ سال خدمات پس از فروش</span>
                        </span>
                    </span>
                </div>
            </div>
        </div>

        <div aria-hidden="true" class="relative z-10 -mb-px h-10 rounded-t-[2.5rem] bg-white sm:h-12"></div>
    </section>
    <?php endif; ?>

    <!-- Section 2: Archive & Product Grid (Reference Exact Structure) -->
    <section id="archive" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 lg:px-8 lg:py-16" data-products-archive="true">
        <div class="grid items-start gap-8 lg:grid-cols-12">

            <?php if ($shopSidebarMode !== 'hidden') : ?>
            <!-- Sidebar Filters (Desktop) -->
            <aside aria-label="فیلتر و دسته‌بندی محصولات" class="hidden lg:col-span-4 lg:block xl:col-span-3 <?php echo esc_attr($sidebarOrderClass); ?>">
                <div class="sticky top-28 space-y-5 rounded-[1.75rem] border border-slate-200/90 bg-white p-5 shadow-[0_18px_45px_-28px_rgba(15,23,42,0.10)]">
                    
                    <!-- Sidebar Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            </span>
                            <div>
                                <h2 class="text-[14.5px] font-black text-slate-900">فیلترهای هوشمند فروشگاه</h2>
                                <p class="text-[11.5px] font-semibold text-slate-500">
                                    <span data-product-count="true"><?php echo (int) $productCount; ?></span> محصول منطبق
                                </p>
                            </div>
                        </div>

                        <!-- Clear Filters Button -->
                        <button type="button" data-product-clear-filters="true" class="hidden items-center gap-1.5 rounded-xl border border-rose-100 bg-rose-50/80 px-2.5 py-1.5 text-[11px] font-extrabold text-rose-700 transition-all duration-200 hover:border-rose-200 hover:bg-rose-100 hover:text-rose-800 active:scale-95 cursor-pointer shadow-2xs" title="پاکسازی همه فیلترها">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>پاکسازی فیلترها</span>
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div>
                        <label for="product-sidebar-search" class="mb-2 block text-[12px] font-extrabold text-slate-700">جستجو در نام یا کد محصول</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" id="product-sidebar-search" data-product-search="true" placeholder="نام محصول، کد GS1 یا ویژگی..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-[13px] font-medium text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        </div>
                    </div>

                    <!-- Purchase Mode Filter -->
                    <div class="border-t border-slate-100 pt-4">
                        <div class="mb-2.5 flex items-center gap-2 text-[12px] font-extrabold text-slate-800">
                            <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                            <span>وضعیت خرید و استعلام</span>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-100 p-1 border border-slate-200/60">
                            <button type="button" data-product-purchase-mode="all" class="es-segmented-pill is-active rounded-lg py-2 text-[11.5px] font-extrabold transition-all duration-200 ease-out cursor-pointer bg-emerald-700 text-white shadow-xs">همه</button>
                            <button type="button" data-product-purchase-mode="online" class="es-segmented-pill rounded-lg py-2 text-[11.5px] font-extrabold transition-all duration-200 ease-out cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/60">خرید آنلاین</button>
                            <button type="button" data-product-purchase-mode="inquiry" class="es-segmented-pill rounded-lg py-2 text-[11.5px] font-extrabold transition-all duration-200 ease-out cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/60">استعلامی</button>
                        </div>
                    </div>

                    <!-- Price Slider -->
                    <div class="border-t border-slate-100 pt-4">
                        <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-800">
                            <span>سقف بودجه (فیلتر قیمت)</span>
                            <span data-product-price-label="true" class="text-[11.5px] font-bold text-emerald-700">همه قیمت‌ها</span>
                        </div>
                        <input type="range" dir="ltr" min="<?php echo (int) $sliderMinPrice; ?>" max="<?php echo (int) $sliderMaxPrice; ?>" step="<?php echo (int) $sliderStepPrice; ?>" value="<?php echo (int) $sliderMaxPrice; ?>" data-product-price-range="true" class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-emerald-100 accent-emerald-700" />
                        <div dir="ltr" class="mt-1 flex justify-between text-[10.5px] font-semibold text-slate-400">
                            <span>۵۰۰ هزار تومان</span>
                            <span><?php echo esc_html($sliderMaxLabel); ?></span>
                        </div>
                    </div>

                    <!-- IP and Voltage Filters (2 Columns) -->
                    <div class="grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4">
                        <div>
                            <label class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">درجه حفاظت (IP)</label>
                            <select data-product-ip-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
                                <option value="all" selected>همه استانداردها</option>
                                <option value="IP68">IP68 (ضد غوطه‌وری)</option>
                                <option value="IP67">IP67 (ضدآب کامل)</option>
                                <option value="IP65">IP65 (فضای باز)</option>
                                <option value="IP44">IP44 (نیمه‌پوشیده)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">ولتاژ ورودی</label>
                            <select data-product-voltage-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
                                <option value="all" selected>همه ولتاژها</option>
                                <option value="24V">۲۴ ولت DC (ایمن)</option>
                                <option value="12V">۱۲ ولت DC</option>
                                <option value="220V">۲۲۰ ولت شهری</option>
                            </select>
                        </div>
                    </div>

                    <!-- Categories Filter -->
                    <?php if (!empty($allCategories) && !is_wp_error($allCategories)) : ?>
                        <div class="border-t border-slate-100 pt-4">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-800">
                                <span>دسته‌بندی محصولات</span>
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="text-[11px] font-bold text-emerald-700 hover:underline">مشاهده همه</a>
                            </div>
                            <nav aria-label="دسته‌بندی‌های محصولات" class="space-y-1">
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-[12.5px] font-bold transition-all <?php echo (!$isTaxCategory) ? 'bg-emerald-50 text-emerald-900 border border-emerald-200/80 shadow-2xs font-extrabold' : 'text-slate-700 hover:bg-emerald-50/70 hover:text-emerald-800'; ?>">
                                    <span class="flex items-center gap-2">
                                        <span class="h-2 w-2 shrink-0 rounded-full <?php echo (!$isTaxCategory) ? 'bg-emerald-600' : 'bg-emerald-500/70'; ?>"></span>
                                        <span>همه محصولات</span>
                                    </span>
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-extrabold <?php echo (!$isTaxCategory) ? 'bg-emerald-200/70 text-emerald-900' : 'bg-slate-100 text-slate-500'; ?>"><?php echo (int) (wp_count_posts('product')->publish ?? 0); ?></span>
                                </a>
                                <?php
                                $catIdx = 0;
                                foreach ($allCategories as $cat) :
                                    $catIdx++;
                                    $isActive = ($isTaxCategory && $currentTermId === $cat->term_id);
                                    $catLink  = get_term_link($cat);
                                    $isExtra  = ($catIdx > 8 && !$isActive);
                                ?>
                                    <a href="<?php echo esc_url($catLink); ?>" <?php echo $isExtra ? 'data-extra-cat="true"' : ''; ?> class="<?php echo $isExtra ? 'hidden ' : ''; ?>flex items-center justify-between rounded-xl px-3.5 py-2 text-[12.5px] font-bold transition-all <?php echo $isActive ? 'bg-emerald-50 text-emerald-900 border border-emerald-200/80 shadow-2xs font-extrabold' : 'text-slate-700 hover:bg-emerald-50/70 hover:text-emerald-800'; ?>">
                                        <span class="flex items-center gap-2">
                                            <span class="h-2 w-2 shrink-0 rounded-full <?php echo $isActive ? 'bg-emerald-600' : 'bg-emerald-500/70'; ?>"></span>
                                            <span class="leading-5"><?php echo esc_html($cat->name); ?></span>
                                        </span>
                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-extrabold <?php echo $isActive ? 'bg-emerald-200/70 text-emerald-900' : 'bg-slate-100 text-slate-500'; ?>"><?php echo esc_html($cat->count); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                            <?php if (count($allCategories) > 8) : ?>
                                <button type="button" data-toggle-extra-cats="true" class="mt-2.5 flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 py-2 text-[11.5px] font-extrabold text-emerald-700 transition-colors hover:bg-emerald-50 cursor-pointer">
                                    <span>نمایش همه دسته‌بندی‌ها (<?php echo count($allCategories); ?>)</span>
                                    <svg class="h-3.5 w-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Factory Guarantee Callout Box -->
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                        <div class="mb-2.5 text-[12px] font-extrabold text-emerald-950">ضمانت خرید مستقیم از کارخانه</div>
                        <ul class="space-y-2 text-[11.5px] font-bold text-slate-700">
                            <li class="flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>۲۴ ماه گارانتی تعویض بی‌قید و شرط</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>۵ سال خدمات پس از فروش و تأمین قطعات</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>عرضه رسمی در سامانه ستاد دولت</span>
                            </li>
                        </ul>
                        <a href="tel:<?php echo esc_attr($contactPhoneClean); ?>" class="mt-3.5 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 px-3.5 py-2.5 text-[12px] font-black text-white transition-colors hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span dir="ltr" class="tabular-nums font-mono"><?php echo esc_html($contactPhone); ?></span>
                        </a>
                    </div>
                </div>
            </aside>
            <?php endif; ?>

            <!-- Main Product Grid & Content -->
            <div class="<?php echo esc_attr($mainColClass); ?>">

                <!-- Products Toolbar (Reference Exact Structure) -->
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 shadow-2xs sm:px-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[13.5px] font-black text-slate-900">
                            <?php echo $isTaxCategory ? ('محصولات دسته ' . esc_html($pageTitle)) : 'همه محصولات تولیدی عرفان صنعت'; ?>
                        </span>
                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11.5px] font-extrabold text-emerald-800">
                            <span data-product-count="true"><?php echo (int) $productCount; ?></span> محصول
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5">
                            <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                            <label for="product-sort-select" class="text-[11.5px] font-bold text-slate-500">مرتب‌سازی:</label>
                            <select id="product-sort-select" data-product-sort="true" class="bg-transparent text-[12px] font-extrabold text-slate-800 focus:outline-none cursor-pointer">
                                <option value="default" selected>پیش‌فرض کارخانه</option>
                                <option value="popular">پربازدیدترین</option>
                                <option value="rating">بالاترین امتیاز</option>
                                <option value="price-asc">ارزان‌ترین</option>
                                <option value="price-desc">گران‌ترین</option>
                            </select>
                        </div>

                        <!-- Mobile Filter Button Trigger -->
                        <button type="button" data-archive-drawer-open="true" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-3.5 py-2 text-[12px] font-extrabold text-white shadow-xs transition-colors hover:bg-emerald-800 lg:hidden cursor-pointer">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            <span>فیلتر و دسته‌بندی</span>
                        </button>
                    </div>
                </div>

                <?php
                /**
                 * Hook: woocommerce_before_shop_loop.
                 */
                do_action('woocommerce_before_shop_loop');
                ?>

                <?php if (have_posts()) : ?>
                    <!-- Product Grid (card-light) -->
                    <div class="grid gap-6 <?php echo esc_attr($gridColsClass); ?>" data-product-grid="true">
                        <?php
                        $shopCardStyle = function_exists('es_resolve_card_style')
                            ? es_resolve_card_style('shop_archive_product_card_style', 'product_card_style', 'shop')
                            : 'shop';
                        $cardIndex = 0;
                        while (have_posts()) :
                            the_post();
                            $cardIndex++;
                            $delay = sprintf('%.2f', 0.02 + (($cardIndex % 6) * 0.03));

                            /**
                             * Hook: woocommerce_shop_loop.
                             */
                            do_action('woocommerce_shop_loop');

                            get_template_part('template-parts/cards/card-product', null, [
                                'style' => $shopCardStyle,
                                'delay' => $delay,
                            ]);
                        endwhile;
                        ?>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-12 flex justify-center" data-pagination-root="true" data-per-page="<?php echo (int) $shopPerPage; ?>">
                        <?php
                        the_posts_pagination([
                            'mid_size'           => 2,
                            'prev_text'          => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline"><polyline points="9 18 15 12 9 6"></polyline></svg> <span>قبلی</span>',
                            'next_text'          => '<span>بعدی</span> <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline"><polyline points="15 18 9 12 15 6"></polyline></svg>',
                            'screen_reader_text' => __('صفحه‌بندی محصولات', 'erfansanat'),
                        ]);
                        ?>
                    </div>

                    <!-- Client-Side Empty Results State (shown by main.js when filters match nothing) -->
                    <div class="hidden py-6 sm:py-10" data-product-empty="true">
                        <div class="mx-auto max-w-xl rounded-3xl border border-slate-200/90 bg-white p-8 text-center shadow-xs sm:p-12 relative overflow-hidden">
                            <div class="pointer-events-none absolute -top-20 left-1/2 -translate-x-1/2 h-44 w-44 rounded-full bg-emerald-50/80 blur-2xl"></div>
                            <div class="relative mx-auto mb-5 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50 shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </div>
                            <h2 class="relative text-lg font-black text-slate-900 sm:text-xl">
                                <?php esc_html_e('محصولی با این مشخصات یافت نشد', 'erfansanat'); ?>
                            </h2>
                            <p class="relative mt-2 text-xs font-semibold leading-relaxed text-slate-500 sm:text-sm">
                                <?php esc_html_e('عبارت جستجو را تغییر دهید یا فیلترهای فعال را پاک کنید تا محصولات نمایش داده شوند.', 'erfansanat'); ?>
                            </p>
                            <div class="relative mt-6 flex flex-wrap items-center justify-center gap-3">
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-xs transition-all hover:bg-emerald-800 hover:shadow-md">
                                    <span><?php esc_html_e('مشاهده همه محصولات', 'erfansanat'); ?></span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 rotate-180" aria-hidden="true">
                                        <path d="m9 18 6-6-6-6"></path>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>

                    <?php
                    /**
                     * Hook: woocommerce_after_shop_loop.
                     */
                    do_action('woocommerce_after_shop_loop');
                    ?>

                <?php else : ?>
                    <div class="py-6 sm:py-10">
                        <div class="mx-auto max-w-xl rounded-3xl border border-slate-200/90 bg-white p-8 text-center shadow-xs sm:p-12 relative overflow-hidden">
                            <?php
                            /**
                             * Hook: woocommerce_no_products_found.
                             */
                            do_action('woocommerce_no_products_found');
                            ?>
                            <div class="pointer-events-none absolute -top-20 left-1/2 -translate-x-1/2 h-44 w-44 rounded-full bg-emerald-50/80 blur-2xl"></div>
                            <div class="relative mx-auto mb-5 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50 shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7" aria-hidden="true">
                                    <path d="m7.5 4.27 9 5.15"></path>
                                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                                    <path d="m3.3 7 8.7 5 8.7-5"></path>
                                    <path d="M12 22V12"></path>
                                </svg>
                            </div>
                            <h2 class="relative text-lg font-black text-slate-900 sm:text-xl">
                                <?php esc_html_e('محصولی در این بخش یافت نشد', 'erfansanat'); ?>
                            </h2>
                            <p class="relative mt-2 text-xs font-semibold leading-relaxed text-slate-500 sm:text-sm">
                                <?php esc_html_e('در حال حاضر هیچ محصولی تحت این فیلتر یا دسته‌بندی موجود نیست. لطفاً فیلترهای دیگر را انتخاب فرمایید یا به فروشگاه بازگردید.', 'erfansanat'); ?>
                            </p>
                            <div class="relative mt-6 flex flex-wrap items-center justify-center gap-3">
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-xs transition-all hover:bg-emerald-800 hover:shadow-md">
                                    <span><?php esc_html_e('مشاهده همه محصولات', 'erfansanat'); ?></span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 rotate-180" aria-hidden="true">
                                        <path d="m9 18 6-6-6-6"></path>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- Section 2 Bottom: SEO Guide Article & FAQs (Reference Exact Design or Category SEO) -->
        <div class="mt-16 lg:mt-20">
            <?php if ($isTaxCategory && !empty($pageDesc)) : ?>
                <!-- Category SEO Technical Guide (Collapsible & SEO-Friendly) -->
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8 es-cat-description-card" data-category-desc="true">
                    <div class="mb-6 flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 shadow-xs border border-emerald-100/60">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"></path><path d="M6 6h10"></path><path d="M6 10h10"></path></svg>
                            </span>
                            <div>
                                <h2 class="text-base font-black text-slate-900 sm:text-lg">
                                    راهنمای جامع و مشخصات فنی <?php echo esc_html($pageTitle); ?>
                                </h2>
                                <p class="mt-0.5 text-xs font-semibold text-slate-500">نکات کلیدی خرید، استانداردها و تکنولوژی تولید مستقیم</p>
                            </div>
                        </div>
                    </div>

                    <!-- Full SEO Content Container with Smooth Expand/Collapse -->
                    <div class="relative">
                        <div class="es-cat-desc-wrapper relative overflow-hidden transition-[max-height] duration-500 ease-in-out" style="max-height: 240px;">
                            <div class="es-cat-desc-content space-y-4 text-sm leading-8 text-slate-700 sm:text-[15px] sm:leading-8">
                                <?php echo wp_kses_post($pageDesc); ?>
                            </div>
                            <!-- Bottom fade out overlay for collapsed preview -->
                            <div class="es-cat-desc-fade pointer-events-none absolute bottom-0 inset-x-0 transition-opacity duration-300"></div>
                        </div>

                        <!-- Read More / Read Less Toggle Button -->
                        <div class="es-cat-desc-btn-wrap text-center">
                            <button type="button" class="es-cat-desc-toggle" aria-expanded="false">
                                <span class="es-cat-desc-toggle-text">مشاهده بیشتر و مطالعه راهنما</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="es-cat-desc-icon h-4 w-4 transition-transform duration-300"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Category FAQ Accordion from Term Meta -->
                <?php
                $catFaqItems = [];
                if ($currentTermId) {
                    $rawCatFaq = get_term_meta($currentTermId, 'faq', true);
                    if (!empty($rawCatFaq)) {
                        $decodedFaq = \ErfanSanat\Theme\Admin\TaxonomyMetaboxes::decodeMeta($rawCatFaq);
                        if (is_array($decodedFaq)) {
                            foreach ($decodedFaq as $f) {
                                if (is_array($f)) {
                                    $q = $f['name_question'] ?? ($f['question'] ?? '');
                                    $a = $f['answer_question'] ?? ($f['answer'] ?? '');
                                    if (!empty($q) && !empty($a)) {
                                        $catFaqItems[] = ['q' => $q, 'a' => $a];
                                    }
                                }
                            }
                        }
                    }
                }
                if (empty($catFaqItems)) {
                    $catFaqItems = [
                        [
                            'q' => 'آیا امکان سفارش در تیراژ بالا برای شهرداری‌ها و سازمان‌ها وجود دارد؟',
                            'a' => 'بله؛ شرکت عرفان صنعت اصفهان به عنوان تولیدکننده مستقیم، آمادگی تامین پروژه‌های کلان شهری، میادین و بلوارها را با فاکتور رسمی و تخفیف تیراژ دارد.',
                        ],
                        [
                            'q' => 'استاندارد مقاومت محیطی و گارانتی این محصولات چگونه است؟',
                            'a' => 'کلیه محصولات دارای درجه حفاظت IP67 یا IP68 و مقاوم در برابر سرما، گرما، باران و اشعه خورشید بوده و دارای ۲۴ ماه ضمانت تعویض ESE می‌باشند.',
                        ],
                    ];
                }
                ?>

                <div class="mt-8 rounded-[2rem] border border-emerald-100/90 bg-white p-6 shadow-xs sm:p-8">
                    <div class="mb-6 flex items-center gap-2.5">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">
                                سوالات متداول درباره <?php echo esc_html($pageTitle); ?>
                            </h3>
                            <p class="text-xs text-slate-500">پاسخ‌های فنی و پشتیبانی تولیدکننده</p>
                        </div>
                    </div>

                    <div data-faq-list="true" class="divide-y divide-slate-100">
                        <?php foreach ($catFaqItems as $idx => $faq) :
                            $isFirst = ($idx === 0);
                        ?>
                            <div class="py-3.5 first:pt-0 last:pb-0 es-cat-faq-item">
                                <button type="button" class="flex w-full items-center justify-between gap-4 py-2 text-right cursor-pointer es-cat-faq-btn" aria-expanded="false">
                                    <span class="text-sm font-extrabold text-slate-800"><?php echo esc_html($faq['q']); ?></span>
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-600 transition-transform">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                                <div class="hidden pt-2 text-xs leading-6 text-slate-600 es-cat-faq-answer">
                                    <?php echo esc_html($faq['a']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($showSeoGuide) : ?>
                <!-- Section 2 Bottom: SEO Guide Article & FAQs (Reference Exact Design for Shop) -->
                <article aria-labelledby="products-seo-guide" class="rounded-[2rem] border border-emerald-100/90 bg-white p-6 shadow-[0_24px_60px_-28px_rgba(0,80,40,0.10)] sm:p-8 lg:p-11">
                    <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                        
                        <!-- Right Column: SEO Guide Text -->
                        <div class="space-y-5 lg:col-span-7">
                            <div class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-1.5 text-[12px] font-extrabold text-emerald-800">
                                <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <span>راهنمای تخصصی خرید تجهیزات نورپردازی شهری</span>
                            </div>

                            <h2 id="products-seo-guide" class="text-xl font-black leading-[1.45] text-slate-950 sm:text-2xl">
                                راهنمای جامع خرید تجهیزات نورپردازی شهری و المان‌های نوری عرفان صنعت
                            </h2>

                            <p class="text-[14px] font-bold leading-7 text-emerald-800 sm:text-[14.5px]">
                                تولید مستقیم در کارخانه دانش‌بنیان عرفان صنعت اصفهان با استاندارد <span dir="ltr" class="inline-block font-mono">IP67 / IP68</span> و ۲۴ ماه گارانتی تعویض
                            </p>

                            <div class="space-y-4 text-[14.5px] leading-9 text-slate-600 sm:text-[15px]">
                                <p>
                                    انتخاب و خرید تجهیزات نورپردازی شهری نیازمند بررسی دقیق استانداردهای مهندسی، کیفیت قطعات الکترونیکی و مقاومت سازه‌ای در برابر شرایط جوی مختلف است. شرکت دانش‌بنیان عرفان صنعت اصفهان با بیش از دو دهه تجربه و استقرار خطوط تولید پیشرفته، مجموعه‌ای کامل از درختان نوری هوشمند، خورشیدنماهای شهری، لوسترهای نوری، ریسه‌های LED فندقی، بلوطی، سوزنی، انگشتی و ستاره‌ای، پوینت لایت‌های پیکسلی، والواشرها و باکس‌های کنترل هوشمند را بدون واسطه عرضه می‌کند.
                                </p>
                                <p>
                                    تمامی محصولات تولیدی این مجموعه با بهره‌گیری از چیپ‌های اورجینال اپیستار <span dir="ltr" class="inline-block font-medium">(Epistar)</span>، فرآیند آب‌بندی التراسونیک، تزریق رزین صنعتی پلی‌اورتان و سازه‌های فلزی با پوشش رنگ الکترواستاتیک کوره‌ای ساخته می‌شوند تا در اقلیم‌های مرطوب شمالی، شرجی جنوبی، کویری و کوهستانی سردسیر بدون افت کیفیت نور کار کنند.
                                </p>
                            </div>
                        </div>

                        <!-- Left Column: Factory Advantages Box -->
                        <div class="flex flex-col justify-between gap-6 lg:col-span-5">
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-6">
                                <h3 class="mb-4 flex items-center gap-2 text-[15px] font-extrabold text-slate-900 sm:text-base">
                                    <svg class="h-5 w-5 shrink-0 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                                    <span>مزایای استعلام قیمت و خرید مستقیم از کارخانه عرفان صنعت</span>
                                </h3>

                                <ul class="space-y-3.5">
                                    <li class="flex items-start gap-2.5 text-[13.5px] font-medium leading-7 text-slate-700">
                                        <svg class="mt-1 h-4.5 w-4.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>حذف کامل واسطه‌ها و خرید با قیمت مصوب کارخانه همراه با صدور پیش‌فاکتور رسمی ویژه شهرداری‌ها و سامانه ستاد</span>
                                    </li>
                                    <li class="flex items-start gap-2.5 text-[13.5px] font-medium leading-7 text-slate-700">
                                        <svg class="mt-1 h-4.5 w-4.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>۲۴ ماه گارانتی تعویض بی‌قید و شرط و ۵ سال خدمات پس از فروش و تأمین قطعات اصلی در سراسر کشور</span>
                                    </li>
                                    <li class="flex items-start gap-2.5 text-[13.5px] font-medium leading-7 text-slate-700">
                                        <svg class="mt-1 h-4.5 w-4.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>مشاوره فنی رایگان و شبیه‌سازی نوری پیش از خرید برای پروژه‌های شهری و میادین</span>
                                    </li>
                                    <li class="flex items-start gap-2.5 text-[13.5px] font-medium leading-7 text-slate-700">
                                        <svg class="mt-1 h-4.5 w-4.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>امکان سفارشی‌سازی ارتفاع، رنگ بدنه، برنامه‌های نوری هوشمند و تراکم پیکسل در کارخانه</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Categories Links -->
                    <?php if (!empty($allCategories) && !is_wp_error($allCategories)) : ?>
                        <div class="mt-10 border-t border-slate-100 pt-8">
                            <h3 class="mb-4 text-[14px] font-extrabold text-slate-900">دسترسی سریع به آرشیو دسته‌بندی‌های محصولات:</h3>
                            <div class="flex flex-wrap items-center gap-2">
                                <?php foreach ($allCategories as $catItem) : ?>
                                    <a href="<?php echo esc_url(get_term_link($catItem)); ?>" class="group inline-flex items-center gap-1.5 rounded-xl border border-slate-200/90 bg-slate-50/80 px-3 py-1.5 text-xs font-bold text-slate-700 shadow-2xs transition-all hover:bg-emerald-600 hover:text-white hover:border-emerald-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-1">
                                        <span><?php echo esc_html($catItem->name); ?></span>
                                        <svg class="h-3 w-3 text-slate-400 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Technical FAQs Accordion -->
                    <div class="mt-10 border-t border-slate-100 pt-8">
                        <h3 class="mb-6 flex items-center gap-2 text-base font-extrabold text-slate-900">
                            <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg>
                            <span>سوالات متداول درباره خرید محصولات عرفان صنعت</span>
                        </h3>

                        <div class="space-y-3" data-faq-accordion="true">
                            <?php
                            $shopFaqs = [
                                [
                                    'q' => 'حداقل تیراژ سفارش و نحوه ارسال به سراسر کشور چگونه است؟',
                                    'a' => 'برای سفارش‌های عمده و سازمانی شهرداری‌ها هیچ محدودیتی در تیراژ وجود ندارد. ارسال تجهیزات از مبدا کارخانه در اصفهان از طریق باربری‌های مجاز، تیپاکس و شرکت‌های حمل‌ونقل اختصاصی به تمامی استان‌ها و شهرستان‌های کشور در کوتاه‌ترین زمان ممکن انجام می‌شود.',
                                ],
                                [
                                    'q' => 'تفاوت محصولات «قابل خرید آنلاین» با محصولات «نیازمند استعلام» در فروشگاه چیست؟',
                                    'a' => 'تجهیزات تیپ و سری‌تولید کارخانه (مانند ریسه‌های بلوطی، فندقی، سوزنی، پوینت لایت، والواشر، باکس کنترل و لامپ LED) دارای قیمت مصوب بوده و مستقیماً قابل سفارش آنلاین هستند. در مقابل، سازه‌های بزرگ شهری (مانند درختان نوری، خورشیدنماها و لوسترها) به دلیل سفارشی‌سازی ارتفاع، رنگ سازه و تراکم پیکسل، پس از مشاوره فنی قیمت‌گذاری می‌شوند.',
                                ],
                                [
                                    'q' => 'چرا ریسه‌ها و پوینت لایت‌های عرفان صنعت در بارندگی دچار اتصالی نمی‌شوند؟',
                                    'a' => 'تمامی ریسه‌های بلوطی و فندقی عرفان صنعت با حباب پلی‌کربنات Anti-UV تولید شده و محل اتصال حباب به سرپیچ توسط «جوش التراسونیک» یکپارچه می‌شود؛ سپس داخل سرپیچ با «رزین صنعتی پلی‌اورتان» پر می‌گردد. این فرآیند دوجداره، گواهی واقعی IP67 و IP68 را تضمین می‌کند.',
                                ],
                                [
                                    'q' => 'برای پارک‌ها و فضاهایی که مردم به المان دسترسی دارند چه ولتاژی پیشنهاد می‌شود؟',
                                    'a' => 'مطابق استانداردهای ایمنی برق شهری، برای تمامی درختان نوری پارکی (مانند مدل دلسا)، ریسه‌بندی تنه درختان و تونل‌های نوری پیاده‌راه، از ولتاژ ایمن ۱۲ یا ۲۴ ولت DC استفاده می‌شود تا خطر برق‌گرفتگی به صفر برسد.',
                                ],
                            ];

                            foreach ($shopFaqs as $idx => $faq) :
                                $isFirst = ($idx === 0);
                            ?>
                                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-50/40 es-shop-faq-card transition-colors hover:border-slate-300">
                                    <button type="button" 
                                        id="shop-faq-btn-<?php echo (int) $idx; ?>" 
                                        aria-controls="shop-faq-panel-<?php echo (int) $idx; ?>" 
                                        aria-expanded="<?php echo $isFirst ? 'true' : 'false'; ?>" 
                                        class="group flex w-full items-center justify-between gap-3 px-5 py-4 text-right cursor-pointer es-shop-faq-btn text-slate-900 hover:text-emerald-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-inset">
                                        <span class="min-w-0 flex-1 text-right text-[13.5px] font-extrabold leading-6 text-slate-900 group-hover:text-emerald-800 transition-colors"><?php echo esc_html($faq['q']); ?></span>
                                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg transition-all duration-300 <?php echo $isFirst ? 'bg-emerald-700 text-white rotate-45 shadow-2xs' : 'bg-emerald-100 text-emerald-800 group-hover:bg-emerald-200'; ?>">
                                            <svg class="h-3.5 w-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        </span>
                                    </button>
                                    <div id="shop-faq-panel-<?php echo (int) $idx; ?>" 
                                        role="region" 
                                        aria-labelledby="shop-faq-btn-<?php echo (int) $idx; ?>" 
                                        class="es-shop-faq-body overflow-hidden transition-[max-height,opacity] duration-300 ease-in-out <?php echo $isFirst ? 'opacity-100' : 'max-h-0 opacity-0'; ?>" 
                                        style="<?php echo $isFirst ? '' : 'max-height: 0px;'; ?>">
                                        <div class="border-t border-slate-200/60 bg-white px-5 py-4 text-[13px] leading-7 text-slate-600">
                                            <?php echo esc_html($faq['a']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </article>
            <?php endif; ?>
        </div>
        </div>

        <!-- Mobile Floating Action Button (FAB) inside #archive -->
        <div data-archive-fab="true" class="fixed bottom-5 left-1/2 z-40 -translate-x-1/2 lg:hidden transition-all duration-300">
            <button type="button" data-archive-drawer-open="true" class="flex items-center gap-2.5 rounded-full border border-emerald-400/30 bg-slate-950/95 px-5 py-3.5 text-[13px] font-black text-white shadow-[0_18px_40px_-10px_rgba(0,0,0,0.55)] backdrop-blur-md transition-transform active:scale-95 cursor-pointer whitespace-nowrap">
                <svg class="h-4 w-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>فیلتر و دسته‌بندی محصولات</span>
                <span class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-extrabold text-white">
                    <span data-product-count="true"><?php echo (int) $productCount; ?></span>
                </span>
            </button>
        </div>

        <!-- Mobile Filter Drawer / Modal inside #archive -->
        <div data-archive-drawer="true" aria-label="فیلتر و دسته‌بندی محصولات" aria-modal="true" role="dialog" class="hidden fixed inset-0 z-50 items-end justify-center p-0 sm:items-center sm:p-4 lg:hidden">
            <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity duration-300 ease-out opacity-0" data-archive-drawer-backdrop="true"></div>
            <div data-archive-drawer-panel="true" class="relative z-10 flex max-h-[86vh] w-full max-w-lg flex-col overflow-hidden rounded-t-[2rem] bg-white shadow-2xl sm:rounded-[2rem] transition-transform duration-300 ease-out transform translate-y-full sm:translate-y-6 sm:scale-95">
                
                <!-- Drawer Header -->
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        </span>
                        <div>
                            <h3 class="text-[15px] font-black text-slate-900">فیلتر و دسته‌بندی محصولات</h3>
                            <p class="text-[11.5px] font-semibold text-slate-500">انتخاب دسته‌بندی تخصصی، استاندارد IP یا وضعیت خرید</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" data-product-clear-filters="true" class="hidden items-center gap-1 rounded-lg border border-rose-100 bg-rose-50/80 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            <span>پاکسازی</span>
                        </button>
                        <button type="button" data-archive-drawer-close="true" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 cursor-pointer" aria-label="بستن پنجره فیلتر">
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Drawer Body -->
                <div class="flex-1 space-y-5 overflow-y-auto p-5">
                    <!-- Search -->
                    <div>
                        <label for="product-modal-search" class="mb-2 block text-[12px] font-extrabold text-slate-700">جستجو در نام یا کد محصول</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" id="product-modal-search" data-product-search="true" placeholder="نام محصول، کد GS1 یا ویژگی..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-[13px] font-medium text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        </div>
                    </div>

                    <!-- Purchase Mode -->
                    <div>
                        <span class="mb-2 block text-[12px] font-extrabold text-slate-700">وضعیت سفارش کالا</span>
                        <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-100 p-1 border border-slate-200/60">
                            <button type="button" data-product-purchase-mode="all" class="es-segmented-pill is-active rounded-lg py-2 text-[11.5px] font-extrabold transition-all duration-200 ease-out cursor-pointer bg-emerald-700 text-white shadow-xs">همه</button>
                            <button type="button" data-product-purchase-mode="online" class="es-segmented-pill rounded-lg py-2 text-[11.5px] font-extrabold transition-all duration-200 ease-out cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/60">خرید آنلاین</button>
                            <button type="button" data-product-purchase-mode="inquiry" class="es-segmented-pill rounded-lg py-2 text-[11.5px] font-extrabold transition-all duration-200 ease-out cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/60">استعلامی</button>
                        </div>
                    </div>

                    <!-- Price Slider -->
                    <div>
                        <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                            <span>سقف بودجه</span>
                            <span data-product-price-label="true" class="text-[11.5px] font-bold text-emerald-700">همه قیمت‌ها</span>
                        </div>
                        <input type="range" dir="ltr" min="<?php echo (int) $sliderMinPrice; ?>" max="<?php echo (int) $sliderMaxPrice; ?>" step="<?php echo (int) $sliderStepPrice; ?>" value="<?php echo (int) $sliderMaxPrice; ?>" data-product-price-range="true" class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-emerald-100 accent-emerald-700" />
                        <div dir="ltr" class="mt-1 flex justify-between text-[10.5px] font-semibold text-slate-400">
                            <span>۵۰۰ هزار تومان</span>
                            <span><?php echo esc_html($sliderMaxLabel); ?></span>
                        </div>
                    </div>

                    <!-- IP and Voltage Filters -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">درجه حفاظت (IP)</label>
                            <select data-product-ip-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
                                <option value="all" selected>همه استانداردها</option>
                                <option value="IP68">IP68 (ضد غوطه‌وری)</option>
                                <option value="IP67">IP67 (ضدآب کامل)</option>
                                <option value="IP65">IP65 (فضای باز)</option>
                                <option value="IP44">IP44 (نیمه‌پوشیده)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">ولتاژ ورودی</label>
                            <select data-product-voltage-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
                                <option value="all" selected>همه ولتاژها</option>
                                <option value="24V">۲۴ ولت DC</option>
                                <option value="12V">۱۲ ولت DC</option>
                                <option value="220V">۲۲۰ ولت شهری</option>
                            </select>
                        </div>
                    </div>

                    <!-- Categories -->
                    <?php if (!empty($allCategories) && !is_wp_error($allCategories)) : ?>
                        <div class="border-t border-slate-100 pt-4">
                            <span class="mb-2 block text-[12px] font-extrabold text-slate-700">دسته‌بندی‌ها</span>
                            <div class="space-y-1 max-h-60 overflow-y-auto pr-1">
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo (!$isTaxCategory) ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                    <span>همه محصولات</span>
                                    <span class="text-[11px] text-slate-400"><?php echo (int) (wp_count_posts('product')->publish ?? 0); ?></span>
                                </a>
                                <?php foreach ($allCategories as $cat) :
                                    $isActive = ($isTaxCategory && $currentTermId === $cat->term_id);
                                    $catLink  = get_term_link($cat);
                                ?>
                                    <a href="<?php echo esc_url($catLink); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo $isActive ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                        <span><?php echo esc_html($cat->name); ?></span>
                                        <span class="text-[11px] text-slate-400"><?php echo esc_html($cat->count); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Drawer Footer -->
                <div class="border-t border-slate-100 p-4 bg-slate-50/70 flex items-center gap-3">
                    <button type="button" data-archive-drawer-close="true" class="flex-1 rounded-xl bg-emerald-700 py-3 text-center text-xs font-extrabold text-white shadow-md shadow-emerald-700/20 hover:bg-emerald-800 transition-colors cursor-pointer">
                        مشاهده کالاها (<span data-product-count="true"><?php echo (int) $productCount; ?></span>)
                    </button>
                    <button type="button" data-product-clear-filters="true" class="rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer">
                        بازنشانی فیلترها
                    </button>
                </div>
            </div>
        </div>

    </section>

    <?php if ($showContactCta) : ?>
    <!-- Section 3: Contact & Inquiry CTA (Reference Exact Section #contact) -->
    <section id="contact" class="relative scroll-mt-24 px-3.5 pt-10 pb-6 sm:px-6 sm:pt-14 sm:pb-8 lg:px-8">
        <div class="mx-auto max-w-[1300px] overflow-hidden rounded-3xl border border-slate-200/85 bg-white p-5 shadow-xs sm:p-10 lg:p-12">
            <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                
                <!-- Right Side: CTA Text & Actions -->
                <div class="flex flex-col items-start gap-4 lg:col-span-7">
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                            <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                            <span>مشاوره مهندسی و استعلام قیمت مستقیم از کارخانه</span>
                        </div>
                    </div>

                    <div>
                        <h2 class="text-2xl font-black leading-[1.35] tracking-tight text-slate-900 sm:text-3xl lg:text-[2.25rem]">
                            روشنایی و هویت بصری متمایز را به
                            <span class="text-emerald-700">شهر خود</span>
                            دعوت کنید
                        </h2>
                    </div>

                    <div>
                        <p class="max-w-xl text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">
                            واحد مهندسی فروش عرفان صنعت اصفهان آماده ارائه مشاوره تخصصی، طراحی سه‌بعدی المان‌های نوری، صدور پیش‌فاکتور رسمی سامانه تدارکات الکترونیکی دولت (ستاد) و ارسال مستقیم به سراسر کشور است.
                        </p>
                    </div>

                    <div class="flex w-full flex-col gap-3 pt-2 sm:w-auto sm:flex-row sm:items-center">
                        <a href="tel:<?php echo esc_attr($contactPhoneClean); ?>" class="group inline-flex w-full sm:w-auto items-center justify-center gap-2.5 rounded-xl bg-emerald-700 px-5 py-3 text-xs sm:text-sm font-black text-white shadow-xs transition-all hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span class="whitespace-nowrap">تماس مستقیم با کارشناسان فروش</span>
                            <svg class="h-4 w-4 shrink-0 transition-transform group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17V7h10M17 17 7 7"/></svg>
                        </a>
                        <a href="<?php echo esc_url(home_url('/contact/')); ?>" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl border border-slate-200 bg-[#f6f8f7] px-5 py-3 text-xs sm:text-sm font-extrabold text-slate-800 shadow-2xs transition-all hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="whitespace-nowrap">درخواست پیش‌فاکتور رسمی ستاد</span>
                        </a>
                    </div>
                </div>

                <!-- Left Side: Contact Information Cards -->
                <div class="flex flex-col gap-3 lg:col-span-5">
                    <div>
                        <div class="flex items-center gap-3.5 sm:gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-3.5 sm:p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                            <span class="grid h-10 w-10 sm:h-11 sm:w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11.5px] font-semibold text-slate-500">تماس مستقیم با واحد فروش و مهندسی</div>
                                <a href="tel:<?php echo esc_attr($contactPhoneClean); ?>" dir="ltr" class="mt-0.5 inline-block max-w-full truncate text-sm sm:text-base font-black font-mono tabular-nums text-slate-900 transition-colors hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-1 rounded-sm">
                                    <?php echo esc_html($contactPhone); ?>
                                </a>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500">۱۰ خط ویژه کارخانه</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center gap-3.5 sm:gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-3.5 sm:p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                            <span class="grid h-10 w-10 sm:h-11 sm:w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11.5px] font-semibold text-slate-500">پست الکترونیک سازمانی</div>
                                <a href="mailto:<?php echo esc_attr($contactEmail); ?>" dir="ltr" class="mt-0.5 inline-block max-w-full truncate text-sm sm:text-base font-black font-mono tabular-nums text-slate-900 transition-colors hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-1 rounded-sm">
                                    <?php echo esc_html($contactEmail); ?>
                                </a>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500">دریافت استعلام فنی و پیش‌فاکتور رسمی</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center gap-3.5 sm:gap-4 rounded-2xl border border-slate-200/80 bg-[#f6f8f7]/70 p-3.5 sm:p-4 transition-colors hover:border-emerald-300 hover:bg-white">
                            <span class="grid h-10 w-10 sm:h-11 sm:w-11 shrink-0 place-items-center rounded-xl border border-emerald-100 bg-white text-emerald-700 shadow-2xs">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11.5px] font-semibold text-slate-500">ساعات پاسخگویی کارخانه</div>
                                <div class="mt-0.5 text-sm sm:text-base font-black text-slate-900 tabular-nums">شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰</div>
                                <div class="mt-0.5 text-[11px] font-medium text-slate-500">پشتیبانی تلفنی پروژه‌ها در تمام ایام هفته</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
    <?php endif; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 0. Category Description Expand / Collapse Toggle
    const descCard = document.querySelector('.es-cat-description-card');
    if (descCard) {
        const content = descCard.querySelector('.es-cat-desc-content');
        const wrapper = descCard.querySelector('.es-cat-desc-wrapper');
        const fade = descCard.querySelector('.es-cat-desc-fade');
        const toggleBtn = descCard.querySelector('.es-cat-desc-toggle');
        const toggleText = descCard.querySelector('.es-cat-desc-toggle-text');
        const toggleIcon = descCard.querySelector('.es-cat-desc-icon');
        const btnWrap = descCard.querySelector('.es-cat-desc-btn-wrap');

        const COLLAPSED_HEIGHT = 240;

        if (content && wrapper && toggleBtn) {
            // Check if scrollHeight is actually bigger than collapsed height
            if (content.scrollHeight <= COLLAPSED_HEIGHT + 40) {
                wrapper.style.maxHeight = 'none';
                if (fade) fade.style.display = 'none';
                if (btnWrap) btnWrap.style.display = 'none';
            } else {
                let isExpanded = false;
                toggleBtn.addEventListener('click', function() {
                    isExpanded = !isExpanded;
                    if (isExpanded) {
                        wrapper.style.maxHeight = (content.scrollHeight + 80) + 'px';
                        if (fade) fade.style.opacity = '0';
                        if (btnWrap) btnWrap.classList.add('is-expanded');
                        if (toggleText) toggleText.textContent = 'بستن و نمایش کمتر';
                        if (toggleIcon) toggleIcon.classList.add('rotate-180');
                        toggleBtn.setAttribute('aria-expanded', 'true');
                    } else {
                        wrapper.style.maxHeight = COLLAPSED_HEIGHT + 'px';
                        if (fade) fade.style.opacity = '1';
                        if (btnWrap) btnWrap.classList.remove('is-expanded');
                        if (toggleText) toggleText.textContent = 'مشاهده بیشتر و مطالعه راهنما';
                        if (toggleIcon) toggleIcon.classList.remove('rotate-180');
                        toggleBtn.setAttribute('aria-expanded', 'false');
                        descCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            }
        }
    }

    // Category FAQ items accordion toggle
    const catFaqItems = document.querySelectorAll('.es-cat-faq-item');
    catFaqItems.forEach(function(item) {
        const btn = item.querySelector('.es-cat-faq-btn');
        const ans = item.querySelector('.es-cat-faq-answer');
        const icon = btn ? btn.querySelector('svg') : null;
        if (!btn || !ans) return;

        btn.addEventListener('click', function() {
            const isOpen = !ans.classList.contains('hidden');
            if (isOpen) {
                ans.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                if (icon) icon.classList.remove('rotate-180');
            } else {
                ans.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
                if (icon) icon.classList.add('rotate-180');
            }
        });
    });

    // 1. FAQ Accordion Handler in SEO Section
    const faqCards = document.querySelectorAll('.es-shop-faq-card');
    faqCards.forEach(function(card) {
        const btn = card.querySelector('.es-shop-faq-btn');
        const body = card.querySelector('.es-shop-faq-body');
        const iconWrap = btn ? btn.querySelector('span:last-child') : null;
        if (!btn || !body) return;

        // If initially expanded, set maxHeight to its natural scrollHeight
        if (btn.getAttribute('aria-expanded') === 'true') {
            body.style.maxHeight = body.scrollHeight + 'px';
        }

        btn.addEventListener('click', function() {
            const isExpanded = btn.getAttribute('aria-expanded') === 'true';
            if (!isExpanded) {
                // Smooth Expand
                btn.setAttribute('aria-expanded', 'true');
                body.classList.remove('max-h-0', 'opacity-0');
                body.classList.add('opacity-100');
                body.style.maxHeight = body.scrollHeight + 'px';
                if (iconWrap) {
                    iconWrap.classList.remove('bg-emerald-100', 'text-emerald-800', 'group-hover:bg-emerald-200');
                    iconWrap.classList.add('bg-emerald-700', 'text-white', 'rotate-45', 'shadow-2xs');
                }
            } else {
                // Smooth Collapse
                btn.setAttribute('aria-expanded', 'false');
                body.style.maxHeight = body.scrollHeight + 'px';
                body.offsetHeight; // trigger reflow
                body.style.maxHeight = '0px';
                body.classList.remove('opacity-100');
                body.classList.add('max-h-0', 'opacity-0');
                if (iconWrap) {
                    iconWrap.classList.add('bg-emerald-100', 'text-emerald-800', 'group-hover:bg-emerald-200');
                    iconWrap.classList.remove('bg-emerald-700', 'text-white', 'rotate-45', 'shadow-2xs');
                }
            }
        });
    });

    // 2. Interactive Client-Side Filter Bridge for Buttons, Sliders & Selects
    const archiveRoot = document.querySelector('[data-products-archive="true"]');
    if (archiveRoot) {
        archiveRoot.setAttribute('data-filters-ready', 'true');
        const searchInputs   = archiveRoot.querySelectorAll('[data-product-search="true"]');
        const purchaseBtns   = archiveRoot.querySelectorAll('[data-product-purchase-mode]');
        const priceSliders   = archiveRoot.querySelectorAll('[data-product-price-range="true"]');
        const priceLabels    = archiveRoot.querySelectorAll('[data-product-price-label="true"]');
        const ipSelects      = archiveRoot.querySelectorAll('[data-product-ip-filter="true"]');
        const voltageSelects = archiveRoot.querySelectorAll('[data-product-voltage-filter="true"]');
        const sortSelect     = archiveRoot.querySelector('[data-product-sort="true"]');
        const clearBtns      = archiveRoot.querySelectorAll('[data-product-clear-filters="true"]');
        const productItems   = archiveRoot.querySelectorAll('[data-product-item="true"]');
        const countBadges    = archiveRoot.querySelectorAll('[data-product-count="true"]');
        const emptyState     = archiveRoot.querySelector('[data-product-empty="true"]');
        const productGrid    = archiveRoot.querySelector('[data-product-grid="true"]');

        let currentSearch       = '';
        let currentPurchaseMode = 'all';
        let currentMaxPrice     = 15000000;
        let currentIp           = 'all';
        let currentVoltage      = 'all';
        let currentSort         = 'default';

        function formatPriceText(val) {
            if (val >= 15000000) return 'همه قیمت‌ها';
            const million = val / 1000000;
            const formatted = Number.isInteger(million) ? million : million.toFixed(1);
            return 'تا ' + formatted + ' میلیون تومان';
        }

        function checkClearFiltersButton() {
            const hasActiveFilter = (
                currentSearch.trim() !== '' ||
                currentPurchaseMode !== 'all' ||
                currentMaxPrice < 15000000 ||
                currentIp !== 'all' ||
                currentVoltage !== 'all'
            );

            clearBtns.forEach(function(btn) {
                if (hasActiveFilter) {
                    btn.classList.remove('hidden');
                    btn.classList.add('inline-flex');
                } else {
                    btn.classList.add('hidden');
                    btn.classList.remove('inline-flex');
                }
            });
        }

        function applyFilters() {
            let visibleCount = 0;
            const q = currentSearch.trim().toLowerCase();

            // Sort products if requested
            if (productGrid && currentSort !== 'default') {
                const itemsArr = Array.prototype.slice.call(productItems);
                itemsArr.sort(function(a, b) {
                    if (currentSort === 'price-asc') {
                        const pA = parseInt(a.getAttribute('data-product-price') || '999999999', 10) || 999999999;
                        const pB = parseInt(b.getAttribute('data-product-price') || '999999999', 10) || 999999999;
                        return pA - pB;
                    }
                    if (currentSort === 'price-desc') {
                        const pA = parseInt(a.getAttribute('data-product-price') || '0', 10) || 0;
                        const pB = parseInt(b.getAttribute('data-product-price') || '0', 10) || 0;
                        return pB - pA;
                    }
                    if (currentSort === 'rating') {
                        const rA = parseFloat(a.getAttribute('data-product-rating') || '0');
                        const rB = parseFloat(b.getAttribute('data-product-rating') || '0');
                        return rB - rA;
                    }
                    if (currentSort === 'popular') {
                        const vA = parseInt(a.getAttribute('data-product-views') || '0', 10);
                        const vB = parseInt(b.getAttribute('data-product-views') || '0', 10);
                        return vB - vA;
                    }
                    return 0;
                });
                itemsArr.forEach(function(item) {
                    productGrid.appendChild(item);
                });
            }

            productItems.forEach(function(item) {
                const isPurch = item.getAttribute('data-product-purchasable') === 'true';
                const price = parseInt(item.getAttribute('data-product-price') || '0', 10) || 0;
                const ip = (item.getAttribute('data-product-ip') || '').toUpperCase();
                const voltage = (item.getAttribute('data-product-voltage') || '').toUpperCase();
                const searchData = (item.getAttribute('data-product-search-text') || '').toLowerCase();

                // 1. Purchase Mode
                let matchPurch = true;
                if (currentPurchaseMode === 'online') matchPurch = isPurch;
                else if (currentPurchaseMode === 'inquiry') matchPurch = !isPurch;

                // 2. Price
                let matchPrice = true;
                if (currentMaxPrice < 15000000) {
                    matchPrice = isPurch && (price <= currentMaxPrice);
                }

                // 3. IP
                let matchIp = true;
                if (currentIp !== 'all') {
                    matchIp = ip.indexOf(currentIp.toUpperCase()) !== -1;
                }

                // 4. Voltage
                let matchVoltage = true;
                if (currentVoltage !== 'all') {
                    matchVoltage = voltage.indexOf(currentVoltage.toUpperCase()) !== -1;
                }

                // 5. Search
                let matchSearch = true;
                if (q) {
                    matchSearch = searchData.indexOf(q) !== -1;
                }

                if (matchPurch && matchPrice && matchIp && matchVoltage && matchSearch) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });

            countBadges.forEach(function(badge) {
                badge.textContent = visibleCount;
            });

            if (emptyState) {
                if (visibleCount === 0) {
                    emptyState.classList.remove('hidden');
                    if (productGrid) productGrid.classList.add('hidden');
                } else {
                    emptyState.classList.add('hidden');
                    if (productGrid) productGrid.classList.remove('hidden');
                }
            }

            checkClearFiltersButton();
        }

        function updatePurchaseActiveState(mode) {
            currentPurchaseMode = mode;
            purchaseBtns.forEach(function(btn) {
                const bMode = btn.getAttribute('data-product-purchase-mode');
                if (bMode === mode) {
                    btn.classList.add('is-active', 'bg-emerald-700', 'text-white', 'shadow-xs');
                    btn.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-white/60');
                } else {
                    btn.classList.remove('is-active', 'bg-emerald-700', 'text-white', 'shadow-xs');
                    btn.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-white/60');
                }
            });
            applyFilters();
        }

        function resetAllFilters() {
            currentSearch       = '';
            currentPurchaseMode = 'all';
            currentMaxPrice     = 15000000;
            currentIp           = 'all';
            currentVoltage      = 'all';

            searchInputs.forEach(function(input) { input.value = ''; });
            priceSliders.forEach(function(slider) { slider.value = '15000000'; });
            priceLabels.forEach(function(label) { label.textContent = 'همه قیمت‌ها'; });
            ipSelects.forEach(function(select) { select.value = 'all'; });
            voltageSelects.forEach(function(select) { select.value = 'all'; });

            updatePurchaseActiveState('all');
        }

        // Attach listeners
        purchaseBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                const mode = this.getAttribute('data-product-purchase-mode') || 'all';
                updatePurchaseActiveState(mode);
            });
        });

        searchInputs.forEach(function(input) {
            input.addEventListener('input', function() {
                currentSearch = this.value || '';
                searchInputs.forEach(function(other) {
                    if (other !== input) other.value = currentSearch;
                });
                applyFilters();
            });
        });

        priceSliders.forEach(function(slider) {
            slider.addEventListener('input', function() {
                const val = parseInt(this.value || '15000000', 10);
                currentMaxPrice = val;
                priceSliders.forEach(function(other) {
                    if (other !== slider) other.value = String(val);
                });
                const labelText = formatPriceText(val);
                priceLabels.forEach(function(label) {
                    label.textContent = labelText;
                });
                applyFilters();
            });
        });

        ipSelects.forEach(function(select) {
            select.addEventListener('change', function() {
                currentIp = this.value || 'all';
                ipSelects.forEach(function(other) {
                    if (other !== select) other.value = currentIp;
                });
                applyFilters();
            });
        });

        voltageSelects.forEach(function(select) {
            select.addEventListener('change', function() {
                currentVoltage = this.value || 'all';
                voltageSelects.forEach(function(other) {
                    if (other !== select) other.value = currentVoltage;
                });
                applyFilters();
            });
        });

        if (sortSelect) {
            sortSelect.addEventListener('change', function() {
                currentSort = this.value || 'default';
                applyFilters();
            });
        }

        clearBtns.forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                resetAllFilters();
            });
        });
    }

    // 3. Mobile Drawer Open / Close / Backdrop with Smooth Transition
    const openBtns = document.querySelectorAll('[data-archive-drawer-open="true"]');
    const closeBtns = document.querySelectorAll('[data-archive-drawer-close="true"]');
    const drawer = document.querySelector('[data-archive-drawer="true"]');
    const backdrop = document.querySelector('[data-archive-drawer-backdrop="true"]');
    const panel = document.querySelector('[data-archive-drawer-panel="true"]');

    if (drawer) {
        drawer.setAttribute('data-drawer-ready', 'true');
    }

    let isDrawerClosing = false;

    function openDrawer() {
        if (!drawer) return;
        isDrawerClosing = false;
        drawer.classList.remove('hidden');
        drawer.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        // Trigger transition next animation frame
        requestAnimationFrame(function() {
            if (backdrop) {
                backdrop.classList.remove('opacity-0');
                backdrop.classList.add('opacity-100');
            }
            if (panel) {
                panel.classList.remove('translate-y-full', 'sm:translate-y-6', 'sm:scale-95');
                panel.classList.add('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
            }
        });
    }

    function closeDrawer() {
        if (!drawer || isDrawerClosing) return;
        isDrawerClosing = true;

        if (backdrop) {
            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0');
        }
        if (panel) {
            panel.classList.remove('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
            panel.classList.add('translate-y-full', 'sm:translate-y-6', 'sm:scale-95');
        }

        setTimeout(function() {
            if (isDrawerClosing) {
                drawer.classList.add('hidden');
                drawer.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                isDrawerClosing = false;
            }
        }, 300);
    }

    openBtns.forEach(function(btn) {
        btn.addEventListener('click', openDrawer);
    });

    closeBtns.forEach(function(btn) {
        btn.addEventListener('click', closeDrawer);
    });

    if (backdrop) {
        backdrop.addEventListener('click', closeDrawer);
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
            closeDrawer();
        }
    });

    // 4. Sidebar Extra Categories Toggle
    const toggleCatsBtn = document.querySelector('[data-toggle-extra-cats="true"]');
    if (toggleCatsBtn) {
        toggleCatsBtn.addEventListener('click', function() {
            const extraCats = document.querySelectorAll('[data-extra-cat="true"]');
            const isExpanded = toggleCatsBtn.getAttribute('data-expanded') === 'true';
            extraCats.forEach(function(el) {
                el.classList.toggle('hidden', isExpanded);
            });
            toggleCatsBtn.setAttribute('data-expanded', isExpanded ? 'false' : 'true');
            const span = toggleCatsBtn.querySelector('span');
            const svg = toggleCatsBtn.querySelector('svg');
            if (span) span.textContent = isExpanded ? 'نمایش همه دسته‌بندی‌ها (' + (extraCats.length + 8) + ')' : 'نمایش کمتر';
            if (svg) svg.classList.toggle('rotate-180', !isExpanded);
        });
    }

    // 5. Auto-hide Mobile FAB when #contact or footer is visible
    const mobileFab = document.querySelector('[data-archive-fab="true"]');
    if (mobileFab && 'IntersectionObserver' in window) {
        const targets = [document.getElementById('contact'), document.querySelector('footer')].filter(Boolean);
        if (targets.length) {
            const visibleSet = new Set();
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) visibleSet.add(entry.target);
                    else visibleSet.delete(entry.target);
                });
                const shouldHide = visibleSet.size > 0;
                mobileFab.classList.toggle('opacity-0', shouldHide);
                mobileFab.classList.toggle('pointer-events-none', shouldHide);
                mobileFab.classList.toggle('translate-y-4', shouldHide);
            }, { threshold: 0.05 });
            targets.forEach(function(t) { observer.observe(t); });
        }
    }
});
</script>

<?php
/**
 * Hook: woocommerce_after_main_content.
 */
do_action('woocommerce_after_main_content');

/**
 * Hook: woocommerce_sidebar.
 */
do_action('woocommerce_sidebar');

endif;

get_footer('shop');
