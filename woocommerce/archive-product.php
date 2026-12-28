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
$isProductCat  = is_tax('product_cat');
$isTaxCategory = $isProductCat || (function_exists('is_product_tag') && is_product_tag()) || (function_exists('is_product_taxonomy') && is_product_taxonomy());
$currentTerm   = $isTaxCategory ? get_queried_object() : null;
$currentTermId = ($currentTerm && isset($currentTerm->term_id)) ? (int) $currentTerm->term_id : 0;

// Shop / Archive Titles
$customTitle = function_exists('es_opt') ? es_opt('shop_archive_title') : 'فروشگاه تجهیزات نورپردازی شهری و صنعتی';
$customDesc  = function_exists('es_opt') ? es_opt('shop_archive_desc') : 'خرید آنلاین انواع ریسه ال‌ای‌دی، پوینت لایت، درختان نوری و کنترلرهای صنعتی با ارسال به سراسر کشور.';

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
if (empty($pageDesc) && !$isTaxCategory) {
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

// Category / Hero Image (auto-resolved & 1:1 center-cropped)
$heroImgUrl = '';
if ($isTaxCategory && $currentTermId) {
    if (function_exists('es_get_product_cat_image_url')) {
        $heroImgUrl = es_get_product_cat_image_url($currentTermId, '', 640);
    }
    if (empty($heroImgUrl) && $currentTerm && $currentTerm->parent > 0 && function_exists('es_get_product_cat_image_url')) {
        $heroImgUrl = es_get_product_cat_image_url((int) $currentTerm->parent, '', 640);
    }
} else {
    $optHeroImg = function_exists('es_opt') ? es_opt('shop_hero_image') : '';
    if (!empty($optHeroImg)) {
        $heroImgUrl = is_numeric($optHeroImg) && function_exists('es_get_square_image_url')
            ? es_get_square_image_url((int) $optHeroImg, 640)
            : (is_numeric($optHeroImg) ? (string) wp_get_attachment_image_url((int) $optHeroImg, 'large') : (string) $optHeroImg);
    }
}
if (empty($heroImgUrl)) {
    // SEO-23: the WebP variant is a fraction of the 506KB JPEG fallback.
    $heroImgUrl = function_exists('es_asset') ? es_asset('images/light-tree.webp') : '';
}

// Child categories for category ribbon
$childCategories = [];
if ($isProductCat && $currentTermId) {
    $childCategories = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => $currentTermId,
        'hide_empty' => false,
    ]);
}

// Use the result count so filtered category pages show the matching total.
$productCount = (int) ($GLOBALS['wp_query']->found_posts ?? 0);

// Contact Info (WIR-02: wired to the real schema keys, not non-existent ones)
$contactPhone      = function_exists('es_opt') ? (es_opt('phone_factory', '') ?: '۰۳۱-۹۱۰۹۱۰۱۱') : '۰۳۱-۹۱۰۹۱۰۱۱';
$contactPhoneClean = function_exists('es_clean_phone')
    ? es_clean_phone((string) $contactPhone)
    : preg_replace('/[^0-9+]/', '', strtr((string) $contactPhone, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
$contactEmail      = function_exists('es_opt') ? (es_opt('email_contact', '') ?: 'info@erfansanat.com') : 'info@erfansanat.com';
$showSubcats       = function_exists('es_opt') ? (es_opt('shop_show_subcategories', '1') !== '0') : true;

// Excerpt for Hero Header (word-boundary clean trim, never cuts mid-word)
$headerExcerpt = $pageDesc;
if (!empty($pageDesc)) {
    $cleanDesc = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($pageDesc)));
    if (mb_strlen($cleanDesc, 'UTF-8') > 195) {
        $cut = mb_substr($cleanDesc, 0, 195, 'UTF-8');
        $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > 120) {
            $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
        }
        $headerExcerpt = rtrim($cut, " \t\n\r\0\x0B،؛.") . '…';
    } else {
        $headerExcerpt = $cleanDesc;
    }
}

// Shop layout & behavior Theme Options
$hideEmptyCats     = function_exists('es_is_on') ? es_is_on('shop_hide_empty_cats', true) : true;
$hidePrices        = function_exists('es_is_on') && es_is_on('shop_hide_prices', false);
$isCatalogMode     = function_exists('es_is_on') && es_is_on('shop_catalog_mode', false);
$hideOutOfStock    = function_exists('es_is_on') && es_is_on('shop_hide_out_of_stock', false);
$hidePriceControls = ($hidePrices || $isCatalogMode);
$shopGridCols      = function_exists('es_opt') ? (string) es_opt('shop_grid_cols', '3') : '3';
$shopSidebarMode   = function_exists('es_opt') ? (string) es_opt('shop_sidebar_mode', 'right') : 'right';
$shopPerPage       = function_exists('es_opt') ? max(3, min(48, (int) es_opt('shop_per_page', 9))) : 9;
$showSeoGuide      = (function_exists('es_is_on') ? es_is_on('shop_show_seo_guide', true) : true) && function_exists('is_shop') && is_shop();
$showContactCta    = function_exists('es_is_on') ? es_is_on('shop_show_contact_cta', true) : true;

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

// Dynamic max price from published products for price slider (cached in transient)
$rawMaxPrice = 0;
if (!$hidePriceControls) {
    $rawMaxPrice = get_transient('es_shop_max_price_v1');
    if ($rawMaxPrice === false) {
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
        set_transient('es_shop_max_price_v1', $rawMaxPrice, 12 * HOUR_IN_SECONDS);
    }
    $rawMaxPrice = (int) $rawMaxPrice;
}
$sliderMinPrice  = 500000;
$sliderStepPrice = 500000;
$sliderMaxPrice  = $rawMaxPrice > $sliderMinPrice ? (int) (ceil($rawMaxPrice / $sliderStepPrice) * $sliderStepPrice) : 15000000;
$sliderMaxLabel  = $sliderMaxPrice >= 1000000000
    ? number_format($sliderMaxPrice / 1000000000, 1) . ' میلیارد تومان'
    : number_format($sliderMaxPrice / 1000000, 0) . ' میلیون تومان';
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <?php if (!function_exists('es_is_on') || es_is_on('shop_hero_enabled', true)) : ?>
    <?php
    $bcItems = [];
    if ($isTaxCategory && $currentTerm) {
        $shopBaseUrl = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
        $bcItems[]   = ['label' => __('فروشگاه محصولات', 'erfansanat'), 'url' => $shopBaseUrl];
        $bcItems[]   = ['label' => $pageTitle];
    } else {
        $bcItems[] = ['label' => __('فروشگاه محصولات', 'erfansanat')];
    }

    $productCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $productCount) : (string) (int) $productCount;
    $phoneDisplay   = function_exists('es_fa_num') ? es_fa_num($contactPhone) : $contactPhone;
    $heroKicker     = $isTaxCategory ? ('آرشیو تخصصی ' . $pageTitle) : __('تولید مستقیم کارخانه · بدون واسطه', 'erfansanat');
    $heroBackUrl    = '';
    $heroBackPrefix = '';
    $heroBackTarget = '';
    if ($isTaxCategory && $currentTerm) {
        $shopFallbackUrl = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
        if ($isProductCat && !empty($currentTerm->parent)) {
            $parentCat = get_term((int) $currentTerm->parent, 'product_cat');
            if ($parentCat instanceof WP_Term && !is_wp_error($parentCat)) {
                $parentCatLink = get_term_link($parentCat);
                if (!is_wp_error($parentCatLink)) {
                    $heroBackUrl    = (string) $parentCatLink;
                    $heroBackPrefix = __('بازگشت به دسته:', 'erfansanat');
                    $heroBackTarget = $parentCat->name;
                }
            }
        }
        if ($heroBackUrl === '') {
            $heroBackUrl    = (string) $shopFallbackUrl;
            $heroBackPrefix = __('بازگشت به:', 'erfansanat');
            $heroBackTarget = __('فروشگاه محصولات', 'erfansanat');
        }
    }
    $ipSpecText     = (function_exists('es_opt') ? trim((string) es_opt('badge_ip68_text')) : '') ?: __('استاندارد عایق IP68', 'erfansanat');
    $warrantySpec   = (function_exists('es_opt') ? trim((string) es_opt('badge_warranty_text')) : '') ?: __('۲۴ ماه گارانتی تعویض', 'erfansanat');
    $inquiryBtnText = (function_exists('es_opt') ? trim((string) es_opt('shop_inquiry_btn_text')) : '') ?: __('استعلام قیمت', 'erfansanat');
    $frameCaption   = $isTaxCategory ? ('مجموعه محصولات ' . $pageTitle) : __('تجهیزات نصب‌شده در پروژه‌های شهری', 'erfansanat');

    // Catalog Download Button Options (Admin Theme Options)
    $showCatalogBtn = !function_exists('es_is_on') || es_is_on('shop_show_catalog_btn', true);
    $catalogBtnText = (function_exists('es_opt') ? trim((string) es_opt('shop_catalog_btn_text')) : '') ?: __('دانلود کاتالوگ', 'erfansanat');
    $catalogRawUrl  = function_exists('es_opt') ? trim((string) es_opt('shop_catalog_file_url', '')) : '';
    if ($catalogRawUrl === '' && function_exists('es_opt')) {
        $catalogRawUrl = trim((string) es_opt('catalog_file_url', ''));
    }
    $catalogResolvedUrl = ($catalogRawUrl !== '' && function_exists('es_resolve_url'))
        ? es_resolve_url($catalogRawUrl, '')
        : $catalogRawUrl;
    $hasCatalogPdf = ($catalogResolvedUrl !== '');
    $catalogHref   = $hasCatalogPdf ? $catalogResolvedUrl : '#archive';

    // Slider autoplay speed from Theme Options (ms)
    $sliderSpeedMs = function_exists('es_opt') ? max(1500, min(15000, (int) es_opt('shop_hero_slider_speed', 4000))) : 4000;

    // Dynamic Hero Slider:
    // - On /shop/: main product categories (parent => 0)
    // - On category with subcategories: its subcategories
    // - On category without subcategories: products of that category (CTA: "مشاهده محصول")
    $heroSlides    = [];
    $sliderMode    = 'categories';
    $sliderCtaText = __('مشاهده محصولات', 'erfansanat');

    if ($isTaxCategory && $currentTerm) {
        $hasSubcatsForSlider = !empty($childCategories) && !is_wp_error($childCategories);

        if ($hasSubcatsForSlider) {
            $sliderMode = 'subcategories';
            $subForSlider = array_values($childCategories);
            usort($subForSlider, static function ($a, $b) {
                return (int) ($b->count ?? 0) <=> (int) ($a->count ?? 0);
            });
            $subForSlider = array_slice($subForSlider, 0, 6);

            foreach ($subForSlider as $subCat) {
                if (!($subCat instanceof WP_Term)) {
                    continue;
                }
                $subLink = get_term_link($subCat);
                if (is_wp_error($subLink)) {
                    $subLink = '#archive';
                }
                $subImg = function_exists('es_get_product_cat_image_url')
                    ? es_get_product_cat_image_url((int) $subCat->term_id, $heroImgUrl, 640)
                    : $heroImgUrl;
                $subCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $subCat->count) : (string) (int) $subCat->count;
                $heroSlides[] = [
                    'id'         => (int) $subCat->term_id,
                    'title'      => $subCat->name,
                    'url'        => $subLink,
                    'image'      => $subImg,
                    'year_label' => $subCat->count > 0
                        ? sprintf(__('%s محصول در این زیردسته', 'erfansanat'), $subCountFa)
                        : $currentTerm->name,
                ];
            }
        } else {
            $sliderMode    = 'products';
            $sliderCtaText = __('مشاهده محصول', 'erfansanat');

            $heroTaxonomy    = ($currentTerm && !empty($currentTerm->taxonomy)) ? (string) $currentTerm->taxonomy : 'product_cat';
            $catProdTaxQuery = [[
                'taxonomy'         => $heroTaxonomy,
                'field'            => 'term_id',
                'terms'            => [$currentTermId],
                'include_children' => ($heroTaxonomy === 'product_cat'),
            ]];
            if (function_exists('wc_get_product_visibility_term_ids')) {
                $visIds = wc_get_product_visibility_term_ids();
                if (!empty($visIds['exclude-from-catalog'])) {
                    $catProdTaxQuery['relation'] = 'AND';
                    $catProdTaxQuery[]           = [
                        'taxonomy' => 'product_visibility',
                        'field'    => 'term_taxonomy_id',
                        'terms'    => [(int) $visIds['exclude-from-catalog']],
                        'operator' => 'NOT IN',
                    ];
                }
            }
            $catProdArgs = [
                'post_type'              => 'product',
                'post_status'            => 'publish',
                'posts_per_page'         => 6,
                'no_found_rows'          => true,
                'ignore_sticky_posts'    => true,
                'update_post_term_cache' => false,
                'tax_query'              => $catProdTaxQuery,
            ];
            if ($hideOutOfStock) {
                $catProdArgs['meta_query'] = [[
                    'key'     => '_stock_status',
                    'value'   => 'outofstock',
                    'compare' => '!=',
                ]];
            }
            $catProducts = get_posts($catProdArgs);

            if (!empty($catProducts)) {
                foreach ($catProducts as $catProd) {
                    $pid     = (int) ($catProd->ID ?? 0);
                    if ($pid <= 0) {
                        continue;
                    }
                    $pThumbId = (int) get_post_thumbnail_id($pid);
                    $pImg     = ($pThumbId > 0 && function_exists('es_get_square_image_url'))
                        ? es_get_square_image_url($pThumbId, 640)
                        : ($pThumbId > 0 ? (string) wp_get_attachment_image_url($pThumbId, 'large') : '');
                    if ($pImg === '') {
                        $pImg = $heroImgUrl;
                    }

                    $pSubLabel = $currentTerm->name;
                    if (!$hidePriceControls && function_exists('wc_get_product')) {
                        $wcProd = wc_get_product($pid);
                        if ($wcProd && class_exists('\ErfanSanat\Theme\WooCommerce\ShopManager')
                            && \ErfanSanat\Theme\WooCommerce\ShopManager::shouldExposeProductPrice($pid, $wcProd)
                        ) {
                            $pSubLabel = \ErfanSanat\Theme\WooCommerce\ShopManager::formatCompactProductPrice(
                                $pid,
                                $wcProd,
                                $currentTerm->name
                            );
                        }
                    }

                    $heroSlides[] = [
                        'id'         => $pid,
                        'title'      => trim((string) get_the_title($pid)),
                        'url'        => (string) get_permalink($pid),
                        'image'      => $pImg,
                        'year_label' => $pSubLabel,
                    ];
                }
            }
        }
    } else {
        $mainCats = get_terms([
            'taxonomy'   => 'product_cat',
            'parent'     => 0,
            'hide_empty' => true,
            'number'     => 6,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ]);
        if (!is_wp_error($mainCats) && !empty($mainCats)) {
            foreach ($mainCats as $mainCat) {
                if (!($mainCat instanceof WP_Term)) {
                    continue;
                }
                $catLink = get_term_link($mainCat);
                if (is_wp_error($catLink)) {
                    $catLink = '#archive';
                }
                $catImg = function_exists('es_get_product_cat_image_url')
                    ? es_get_product_cat_image_url((int) $mainCat->term_id, $heroImgUrl, 640)
                    : $heroImgUrl;
                $catCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $mainCat->count) : (string) (int) $mainCat->count;
                $heroSlides[] = [
                    'id'         => (int) $mainCat->term_id,
                    'title'      => $mainCat->name,
                    'url'        => $catLink,
                    'image'      => $catImg,
                    'year_label' => $mainCat->count > 0
                        ? sprintf(__('%s محصول در این دسته‌بندی', 'erfansanat'), $catCountFa)
                        : __('دسته‌بندی اصلی محصولات', 'erfansanat'),
                ];
            }
        }
    }

    if (empty($heroSlides)) {
        $sliderCtaText = __('مشاهده محصولات', 'erfansanat');
        $heroSlides = [[
            'id'         => 0,
            'title'      => $frameCaption,
            'url'        => '#archive',
            'image'      => $heroImgUrl,
            'year_label' => __('خط تولید صنعتی اصفهان · تأسیس ۱۳۷۸', 'erfansanat'),
        ]];
    }

    $sliderRegionLabel = $sliderMode === 'products'
        ? __('محصولات این دسته‌بندی', 'erfansanat')
        : ($sliderMode === 'subcategories' ? __('زیردسته‌های این دسته‌بندی', 'erfansanat') : __('دسته‌بندی‌های اصلی محصولات عرفان صنعت', 'erfansanat'));
    $sliderPrevLabel = $sliderMode === 'products' ? __('محصول قبلی', 'erfansanat') : __('دسته‌بندی قبلی', 'erfansanat');
    $sliderNextLabel = $sliderMode === 'products' ? __('محصول بعدی', 'erfansanat') : __('دسته‌بندی بعدی', 'erfansanat');
    $sliderDotsLabel = $sliderMode === 'products' ? __('اسلایدهای محصولات دسته‌بندی', 'erfansanat') : __('اسلایدهای دسته‌بندی‌های محصولات', 'erfansanat');

    $slideCount = count($heroSlides);
    $firstSlide = $heroSlides[0];
    ?>
    <!-- Section 1: Minimal Corporate Architectural Split Hero (Design 4) -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36 es-shop-hero">
        <?php
        /**
         * Hook: woocommerce_shop_loop_header.
         */
        do_action('woocommerce_shop_loop_header');
        ?>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="es-shop-hero__mesh-grid"></div>
            <div class="es-shop-hero__glow"></div>
        </div>

        <div class="es-shop-hero__container">
            <div class="es-shop-hero__topbar">
                <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => $bcItems]); ?>

                <?php if (function_exists('es_is_on') && es_is_on('shop_hero_show_status', false)) : ?>
                    <div class="es-shop-hero__status">
                        <span class="es-shop-hero__status-dot" aria-hidden="true"></span>
                        <span><strong><?php echo esc_html($productCountFa); ?></strong> <?php esc_html_e('محصول موجود و آماده تحویل', 'erfansanat'); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="es-shop-hero__split">
                <!-- Text Column (Right in RTL) -->
                <div>
                    <?php if ($isTaxCategory && !empty($heroBackUrl)) : ?>
                        <a href="<?php echo esc_url($heroBackUrl); ?>" class="es-hero-back-pill" title="<?php echo esc_attr($heroBackPrefix . ' ' . $heroBackTarget); ?>">
                            <span class="es-hero-back-pill__ico" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 14 20 9 15 4"/><path d="M4 20v-7a4 4 0 0 1 4-4h12"/></svg>
                            </span>
                            <span class="es-hero-back-pill__prefix"><?php echo esc_html($heroBackPrefix); ?></span>
                            <span class="es-hero-back-pill__target"><?php echo esc_html($heroBackTarget); ?></span>
                        </a>
                    <?php else : ?>
                        <div class="es-shop-hero__kicker"><?php echo esc_html($heroKicker); ?></div>
                    <?php endif; ?>

                    <h1 class="es-shop-hero__title">
                        <?php echo esc_html($titleMain); ?>
                        <?php if (!empty($titleHighlight)) : ?>
                            <span class="es-shop-hero__title-accent"><?php echo esc_html($titleHighlight); ?></span>
                        <?php endif; ?>
                    </h1>

                    <p class="es-shop-hero__lead">
                        <?php echo esc_html($headerExcerpt); ?>
                    </p>

                    <div class="es-shop-hero__specs">
                        <span class="es-shop-hero__spec">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span><?php echo esc_html($ipSpecText); ?></span>
                        </span>
                        <span class="es-shop-hero__spec">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                            <span><?php esc_html_e('کد GS1 و سامانه ستاد', 'erfansanat'); ?></span>
                        </span>
                        <span class="es-shop-hero__spec">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span><?php echo esc_html($warrantySpec); ?></span>
                        </span>
                    </div>

                    <div class="es-shop-hero__actions">
                        <a href="#archive" class="es-shop-hero__btn-primary">
                            <span><?php esc_html_e('مشاهده محصولات', 'erfansanat'); ?></span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                        </a>
                        <?php if (!function_exists('es_is_on') || es_is_on('shop_show_inquiry_btn', true)) : ?>
                            <a href="tel:<?php echo esc_attr($contactPhoneClean); ?>" class="es-shop-hero__btn-secondary">
                                <span><?php echo esc_html($inquiryBtnText); ?>:</span>
                                <span dir="ltr" class="es-tabular-nums es-shop-hero__phone"><?php echo esc_html($phoneDisplay); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($showSubcats && !empty($childCategories) && !is_wp_error($childCategories)) :
                        $subcatList        = array_values($childCategories);
                        $hasSubcatMarquee  = count($subcatList) > 3;
                        $repeatTimes       = $hasSubcatMarquee ? max(1, (int) ceil(8 / count($subcatList))) : 1;
                        $marqueeHalfItems  = [];
                        if ($hasSubcatMarquee) {
                            for ($r = 0; $r < $repeatTimes; $r++) {
                                $marqueeHalfItems = array_merge($marqueeHalfItems, $subcatList);
                            }
                        }
                        $marqueeDuration   = max(42, count($marqueeHalfItems) * 6);
                    ?>
                        <div class="es-shop-hero__subcats">
                            <div class="ese-cat-subcat-head">
                                <div class="flex items-center gap-2 text-xs font-black text-slate-700">
                                    <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                    <span><?php esc_html_e('زیردسته‌ها:', 'erfansanat'); ?></span>
                                </div>
                            </div>

                            <?php if ($hasSubcatMarquee) : ?>
                                <div class="ese-cat-subcat-marquee" dir="ltr" data-es-marquee-repeat="<?php echo (int) $repeatTimes; ?>">
                                    <div class="ese-cat-subcat-marquee-track" style="--es-marquee-duration: <?php echo (int) $marqueeDuration; ?>s;">
                                        <div class="ese-cat-subcat-marquee-group" data-es-marquee-source="true">
                                            <?php foreach ($subcatList as $childCat) :
                                                $childLink = get_term_link($childCat);
                                                if (is_wp_error($childLink)) {
                                                    continue;
                                                }
                                                $childCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $childCat->count) : (string) (int) $childCat->count;
                                            ?>
                                                <a href="<?php echo esc_url($childLink); ?>" class="ese-cat-subcat-chip" dir="rtl">
                                                    <span><?php echo esc_html($childCat->name); ?></span>
                                                    <?php if ($childCat->count > 0) : ?>
                                                        <span class="ese-cat-subcat-badge"><?php echo esc_html($childCountFa); ?></span>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="ese-cat-subcat-static">
                                    <?php foreach ($subcatList as $childCat) :
                                        $childLink = get_term_link($childCat);
                                        if (is_wp_error($childLink)) {
                                            continue;
                                        }
                                        $childCountFa = function_exists('es_fa_num') ? es_fa_num((string) (int) $childCat->count) : (string) (int) $childCat->count;
                                    ?>
                                        <a href="<?php echo esc_url($childLink); ?>" class="ese-cat-subcat-chip">
                                            <span><?php echo esc_html($childCat->name); ?></span>
                                            <?php if ($childCat->count > 0) : ?>
                                                <span class="ese-cat-subcat-badge"><?php echo esc_html($childCountFa); ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Clean Museum Category / Product Slider Frame Column (Left in RTL) -->
                <div>
                    <div class="es-shop-hero__frame ese-cat-hero-card" data-es-shop-slider="true" data-autoplay-ms="<?php echo (int) $sliderSpeedMs; ?>" role="region" aria-roledescription="اسلایدر" aria-label="<?php echo esc_attr($sliderRegionLabel); ?>">
                        <div class="es-shop-hero__img-wrap es-shop-slider__viewport">
                            <?php
                            $shopTransparentPx = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
                            foreach ($heroSlides as $sIdx => $slide) :
                                $isActiveSlide = ($sIdx === 0);
                            ?>
                                <a
                                    href="<?php echo esc_url($slide['url']); ?>"
                                    class="es-shop-slider__slide<?php echo $isActiveSlide ? ' is-active' : ''; ?>"
                                    data-es-slider-slide="<?php echo (int) $sIdx; ?>"
                                    data-slide-title="<?php echo esc_attr($slide['title']); ?>"
                                    data-slide-year="<?php echo esc_attr($slide['year_label']); ?>"
                                    data-slide-url="<?php echo esc_attr($slide['url']); ?>"
                                    <?php echo $isActiveSlide ? '' : 'aria-hidden="true" tabindex="-1"'; ?>
                                >
                                    <img
                                        src="<?php echo $isActiveSlide ? esc_url($slide['image']) : $shopTransparentPx; ?>"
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

                            <?php if ($slideCount > 1) : ?>
                                <button type="button" class="es-shop-slider__arrow es-shop-slider__arrow--prev" data-es-slider-prev="true" aria-label="<?php echo esc_attr($sliderPrevLabel); ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                </button>
                                <button type="button" class="es-shop-slider__arrow es-shop-slider__arrow--next" data-es-slider-next="true" aria-label="<?php echo esc_attr($sliderNextLabel); ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                                </button>

                                <div class="es-shop-hero__dots-dock">
                                    <div class="es-shop-hero__dots" role="tablist" aria-label="<?php echo esc_attr($sliderDotsLabel); ?>">
                                        <svg viewBox="0 0 40 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--left">
                                            <path class="es-shop-hero__dots-fillet-fill" d="M 40 0.5 L 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5 L 0 26 L 40 26 Z"></path>
                                            <path class="es-shop-hero__dots-fillet-stroke" d="M 40 0.5 L 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
                                        </svg>
                                        <svg viewBox="0 0 40 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--right">
                                            <path class="es-shop-hero__dots-fillet-fill" d="M 0 0.5 L 4 0.5 C 21.28 0.5, 22.72 25.5, 40 25.5 L 40 26 L 0 26 Z"></path>
                                            <path class="es-shop-hero__dots-fillet-stroke" d="M 0 0.5 L 4 0.5 C 21.28 0.5, 22.72 25.5, 40 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
                                        </svg>
                                        <?php foreach ($heroSlides as $dIdx => $slide) :
                                            $isActiveDot = ($dIdx === 0);
                                            $dotNumFa    = function_exists('es_fa_num') ? es_fa_num((string) ($dIdx + 1)) : (string) ($dIdx + 1);
                                        ?>
                                            <button
                                                type="button"
                                                class="es-shop-hero__dot<?php echo $isActiveDot ? ' is-active' : ''; ?>"
                                                data-es-slider-dot="<?php echo (int) $dIdx; ?>"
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
                                <a href="<?php echo esc_url($firstSlide['url']); ?>" class="es-shop-hero__cap-title" data-es-slider-title="true">
                                    <?php echo esc_html($firstSlide['title']); ?>
                                </a>
                                <div class="es-shop-hero__cap-sub" data-es-slider-year="true">
                                    <?php echo esc_html($firstSlide['year_label']); ?>
                                </div>
                            </div>

                            <a
                                href="<?php echo esc_url($firstSlide['url']); ?>"
                                class="es-shop-hero__catalog-btn"
                                data-es-slider-cta="true"
                            >
                                <span><?php echo esc_html($sliderCtaText); ?></span>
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

    <?php
    $shopFilterUrl = $isTaxCategory && $currentTerm ? get_term_link($currentTerm) : wc_get_page_permalink('shop');
    $shopFilterUrl = is_wp_error($shopFilterUrl) ? wc_get_page_permalink('shop') : $shopFilterUrl;
    $shopFilterQuery = wp_parse_url($shopFilterUrl, PHP_URL_QUERY);
    $shopFilterValue = static fn(string $key, string $default = ''): string => isset($_GET[$key]) && is_scalar($_GET[$key]) ? sanitize_text_field(wp_unslash((string) $_GET[$key])) : $default;
    $archiveTaxonomy = (!$isProductCat && $isTaxCategory && $currentTerm && !empty($currentTerm->taxonomy)) ? (string) $currentTerm->taxonomy : '';
    $archiveTerm     = (!$isProductCat && $isTaxCategory && $currentTerm && !empty($currentTerm->slug)) ? (string) $currentTerm->slug : '';
    ?>
    <!-- Section 2: Archive & Product Grid (Reference Exact Structure) -->
    <section
        id="archive"
        class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 lg:px-8 lg:py-16"
        data-products-archive="true"
        data-filters-ready="true"
        data-archive-category="<?php echo ($isProductCat && $currentTerm) ? esc_attr((string) $currentTerm->slug) : ''; ?>"
        data-archive-taxonomy="<?php echo esc_attr($archiveTaxonomy); ?>"
        data-archive-term="<?php echo esc_attr($archiveTerm); ?>"
        data-shop-filter-url="<?php echo esc_url($shopFilterUrl); ?>"
        data-per-page="<?php echo (int) $shopPerPage; ?>"
        data-slider-max="<?php echo (int) $sliderMaxPrice; ?>"
        data-total-count="<?php echo (int) $productCount; ?>"
    >
        <?php if (function_exists('es_is_on') && !es_is_on('shop_hero_enabled', true)) : ?>
            <h1 class="sr-only"><?php echo esc_html($pageTitle); ?></h1>
        <?php endif; ?>
        <?php if ($isTaxCategory || is_shop()) : ?>
        <noscript>
            <form id="es-shop-filter-form" method="get" data-shop-filter-form action="<?php echo esc_url($shopFilterUrl); ?>#archive" class="mb-5 flex flex-wrap items-end gap-3">
                <?php if (is_string($shopFilterQuery) && $shopFilterQuery !== '') : ?>
                    <?php parse_str($shopFilterQuery, $routingArgs); ?>
                    <?php foreach ($routingArgs as $key => $value) : ?>
                        <?php if (is_scalar($value)) : ?><input type="hidden" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr((string) $value); ?>" /><?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <label><?php esc_html_e('جست‌وجوی محصول', 'erfansanat'); ?> <input type="search" name="es_q" value="<?php echo esc_attr($shopFilterValue('es_q')); ?>" /></label>
                <?php if (!$hidePriceControls) : ?>
                <label><?php esc_html_e('سقف قیمت', 'erfansanat'); ?> <input type="number" min="0" name="max_price" value="<?php echo esc_attr($shopFilterValue('max_price')); ?>" /></label>
                <?php endif; ?>
                <label><?php esc_html_e('درجه حفاظت', 'erfansanat'); ?> <select name="ip">
                    <option value=""><?php esc_html_e('همه', 'erfansanat'); ?></option>
                    <?php foreach (['IP68', 'IP67', 'IP65', 'IP44'] as $value) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected(strtoupper($shopFilterValue('ip')), $value); ?>><?php echo esc_html($value); ?></option><?php endforeach; ?>
                </select></label>
                <label><?php esc_html_e('ولتاژ', 'erfansanat'); ?> <select name="voltage">
                    <option value=""><?php esc_html_e('همه', 'erfansanat'); ?></option>
                    <?php foreach (['24V', '12V', '220V'] as $value) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected(strtoupper($shopFilterValue('voltage')), $value); ?>><?php echo esc_html($value); ?></option><?php endforeach; ?>
                </select></label>
                <?php
                $noJsSortChoices = [
                    ''        => __('پیش‌فرض', 'erfansanat'),
                    'popular' => __('پربازدیدترین', 'erfansanat'),
                    'rating'  => __('بالاترین امتیاز', 'erfansanat'),
                ];
                if (!$hidePriceControls) {
                    $noJsSortChoices['price-asc']  = __('ارزان‌ترین', 'erfansanat');
                    $noJsSortChoices['price-desc'] = __('گران‌ترین', 'erfansanat');
                }
                ?>
                <label><?php esc_html_e('مرتب‌سازی', 'erfansanat'); ?> <select name="es_sort">
                    <?php foreach ($noJsSortChoices as $value => $label) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected($shopFilterValue('es_sort'), $value); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
                </select></label>
                <label><?php esc_html_e('وضعیت خرید', 'erfansanat'); ?> <select name="purchase_mode">
                    <option value=""><?php esc_html_e('همه', 'erfansanat'); ?></option>
                    <option value="online" <?php selected($shopFilterValue('purchase_mode'), 'online'); ?>><?php esc_html_e('خرید آنلاین', 'erfansanat'); ?></option>
                    <option value="inquiry" <?php selected($shopFilterValue('purchase_mode'), 'inquiry'); ?>><?php esc_html_e('استعلامی', 'erfansanat'); ?></option>
                </select></label>
                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-white"><?php esc_html_e('اعمال فیلترها', 'erfansanat'); ?></button>
            </form>
        </noscript>
        <?php endif; ?>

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

                    <?php if (!$hidePriceControls) : ?>
                    <!-- Price Slider -->
                    <div class="border-t border-slate-100 pt-4">
                        <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-800">
                            <label for="es-shop-price-range">سقف بودجه (فیلتر قیمت)</label>
                            <span data-product-price-label="true" class="text-[11.5px] font-bold text-emerald-700">همه قیمت‌ها</span>
                        </div>
                        <input id="es-shop-price-range" type="range" dir="ltr" min="<?php echo (int) $sliderMinPrice; ?>" max="<?php echo (int) $sliderMaxPrice; ?>" step="<?php echo (int) $sliderStepPrice; ?>" value="<?php echo (int) $sliderMaxPrice; ?>" data-product-price-range="true" aria-label="سقف بودجه (فیلتر قیمت)" class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-emerald-100 accent-emerald-700" />
                        <div dir="ltr" class="mt-1 flex justify-between text-[10.5px] font-semibold text-slate-400">
                            <span>۵۰۰ هزار تومان</span>
                            <span><?php echo esc_html($sliderMaxLabel); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- IP and Voltage Filters (2 Columns) -->
                    <div class="grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4">
                        <div>
                            <label for="es-shop-ip-filter" class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">درجه حفاظت (IP)</label>
                            <select id="es-shop-ip-filter" data-product-ip-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
                                <option value="all" selected>همه استانداردها</option>
                                <option value="IP68">IP68 (ضد غوطه‌وری)</option>
                                <option value="IP67">IP67 (ضدآب کامل)</option>
                                <option value="IP65">IP65 (فضای باز)</option>
                                <option value="IP44">IP44 (نیمه‌پوشیده)</option>
                            </select>
                        </div>
                        <div>
                            <label for="es-shop-voltage-filter" class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">ولتاژ ورودی</label>
                            <select id="es-shop-voltage-filter" data-product-voltage-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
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
                            <nav aria-label="دسته‌بندی‌های محصولات" class="space-y-1" data-es-mirror-source="shop-cats">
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
                                    $isActive = ($isProductCat && $currentTermId === $cat->term_id);
                                    $catLink  = get_term_link($cat);
                                    if (is_wp_error($catLink)) {
                                        continue;
                                    }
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

                    <div class="flex w-full flex-nowrap items-center justify-between gap-2 sm:w-auto">
                        <div class="flex min-w-0 flex-1 items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 sm:flex-initial sm:px-3">
                            <svg class="h-3.5 w-3.5 shrink-0 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                            <label for="product-sort-select" class="sr-only shrink-0 text-[11.5px] font-bold text-slate-500 sm:not-sr-only">مرتب‌سازی:</label>
                            <select id="product-sort-select" data-product-sort="true" class="min-w-0 flex-1 bg-transparent text-[11.5px] font-extrabold text-slate-800 focus:outline-none sm:flex-initial sm:text-[12px] cursor-pointer">
                                <option value="default" selected>پیش‌فرض کارخانه</option>
                                <option value="popular">پربازدیدترین</option>
                                <option value="rating">بالاترین امتیاز</option>
                                <?php if (!$hidePriceControls) : ?>
                                <option value="price-asc">ارزان‌ترین</option>
                                <option value="price-desc">گران‌ترین</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- Mobile Filter Button Trigger -->
                        <button type="button" data-archive-drawer-open="true" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl bg-emerald-700 px-3 py-1.5 text-[11.5px] font-extrabold text-white shadow-xs transition-colors hover:bg-emerald-800 sm:gap-2 sm:px-3.5 sm:py-2 sm:text-[12px] lg:hidden cursor-pointer">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            <span class="sm:hidden">فیلترها</span>
                            <span class="hidden sm:inline">فیلتر و دسته‌بندی</span>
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
                    <h2 class="sr-only"><?php esc_html_e('فهرست محصولات فروشگاه', 'erfansanat'); ?></h2>
                    <!-- Product Grid (card-light) -->
                    <div class="grid gap-6 <?php echo esc_attr($gridColsClass); ?>" data-product-grid="true">
                        <?php
                        $shopCardStyle = function_exists('es_resolve_card_style')
                            ? es_resolve_card_style('shop_archive_product_card_style', 'product_card_style', 'style-1')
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
                    <div class="mt-12 flex justify-center" data-products-pagination="true" data-per-page="<?php echo (int) $shopPerPage; ?>">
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
                    <div class="hidden grid gap-6 <?php echo esc_attr($gridColsClass); ?>" data-product-grid="true"></div>
                    <div class="hidden mt-12 flex justify-center" data-products-pagination="true" data-per-page="<?php echo (int) $shopPerPage; ?>"></div>
                    <div class="py-6 sm:py-10" data-product-empty="true">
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

        <!-- Section 2 Bottom: SEO Guide Article & FAQs (only on page 1 to avoid paginated duplicate content) -->
        <?php if (!is_paged()) : ?>
        <div class="mt-16 lg:mt-20">
            <?php if ($isTaxCategory) : ?>
                <?php if (!empty($pageDesc)) : ?>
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

                <?php endif; ?>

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
                if (!empty($catFaqItems)) :
                    $catFaqCountFa = function_exists('es_fa_num') ? es_fa_num((string) count($catFaqItems)) : (string) count($catFaqItems); ?>
                <div class="mt-8 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8 lg:p-10">
                    <!-- Section Header with badge and count -->
                    <div class="mb-8 flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-emerald-100 bg-emerald-50 text-emerald-700 shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg>
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-block h-2 w-2 rounded-full bg-emerald-600"></span>
                                    <span class="text-xs font-black tracking-wide text-emerald-800"><?php esc_html_e('راهنمای خریداران و کارفرمایان', 'erfansanat'); ?></span>
                                </div>
                                <h2 class="mt-1 text-xl font-black text-slate-900 sm:text-2xl">
                                    سوالات متداول درباره <?php echo esc_html($pageTitle); ?>
                                </h2>
                                <p class="mt-1 text-xs text-slate-500 sm:text-[13px]"><?php esc_html_e('پاسخ به پرتکرارترین پرسش‌های فنی، شرایط استعلام و ضمانت کارخانه', 'erfansanat'); ?></p>
                            </div>
                        </div>
                        <div class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50/70 px-3.5 py-1.5 text-xs font-bold text-emerald-900">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4c0-1.1.9-2 2-2h12a2 2 0 0 1 2 2v5Z"></path><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"></path></svg>
                            <span><?php echo esc_html($catFaqCountFa); ?> <?php esc_html_e('سوال پاسخ داده شده', 'erfansanat'); ?></span>
                        </div>
                    </div>

                    <!-- FAQ Items Accordion -->
                    <div data-faq-list="true" class="divide-y divide-slate-100">
                        <?php foreach ($catFaqItems as $idx => $faq) :
                            $isFirst = ($idx === 0);
                        ?>
                            <div class="py-4.5 sm:py-5 first:pt-0 last:pb-0 es-faq-item">
                                <button type="button"
                                        data-faq-toggle="<?php echo esc_attr($idx); ?>"
                                        aria-expanded="<?php echo $isFirst ? 'true' : 'false'; ?>"
                                        aria-controls="es-cat-faq-ans-<?php echo esc_attr($idx); ?>"
                                        class="group flex w-full items-center justify-between gap-4 py-2 text-right cursor-pointer select-none es-faq-btn">
                                    <span class="text-[15px] font-extrabold text-slate-800 transition-colors group-hover:text-emerald-700 sm:text-base">
                                        <?php echo esc_html($faq['q']); ?>
                                    </span>
                                    <span data-faq-icon="<?php echo esc_attr($idx); ?>"
                                          class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition-all duration-200 <?php echo $isFirst ? 'bg-emerald-800 text-white rotate-45 shadow-sm' : 'bg-emerald-50 text-emerald-700 group-hover:bg-emerald-100 group-hover:text-emerald-800'; ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                                    </span>
                                </button>
                                <div id="es-cat-faq-ans-<?php echo esc_attr($idx); ?>"
                                     data-faq-body="<?php echo esc_attr($idx); ?>"
                                     class="<?php echo $isFirst ? 'block' : 'hidden'; ?> pt-3 pb-2 es-faq-body">
                                    <div class="es-faq-ans-box rounded-2xl bg-emerald-50/50 px-5 py-4 text-slate-700 sm:px-6 sm:py-4.5">
                                        <p class="text-[14px] leading-8 sm:text-[15px] sm:leading-8 text-slate-700">
                                            <?php echo esc_html($faq['a']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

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
        <?php endif; ?>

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
                            <p class="text-[15px] font-black text-slate-900">فیلتر و دسته‌بندی محصولات</p>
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

                    <?php if (!$hidePriceControls) : ?>
                    <!-- Price Slider -->
                    <div>
                        <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                            <label for="es-shop-mobile-price-range">سقف بودجه</label>
                            <span data-product-price-label="true" class="text-[11.5px] font-bold text-emerald-700">همه قیمت‌ها</span>
                        </div>
                        <input id="es-shop-mobile-price-range" type="range" dir="ltr" min="<?php echo (int) $sliderMinPrice; ?>" max="<?php echo (int) $sliderMaxPrice; ?>" step="<?php echo (int) $sliderStepPrice; ?>" value="<?php echo (int) $sliderMaxPrice; ?>" data-product-price-range="true" aria-label="سقف بودجه" class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-emerald-100 accent-emerald-700" />
                        <div dir="ltr" class="mt-1 flex justify-between text-[10.5px] font-semibold text-slate-400">
                            <span>۵۰۰ هزار تومان</span>
                            <span><?php echo esc_html($sliderMaxLabel); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- IP and Voltage Filters -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="es-shop-mobile-ip-filter" class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">درجه حفاظت (IP)</label>
                            <select id="es-shop-mobile-ip-filter" data-product-ip-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
                                <option value="all" selected>همه استانداردها</option>
                                <option value="IP68">IP68 (ضد غوطه‌وری)</option>
                                <option value="IP67">IP67 (ضدآب کامل)</option>
                                <option value="IP65">IP65 (فضای باز)</option>
                                <option value="IP44">IP44 (نیمه‌پوشیده)</option>
                            </select>
                        </div>
                        <div>
                            <label for="es-shop-mobile-voltage-filter" class="mb-1.5 block text-[11.5px] font-extrabold text-slate-700">ولتاژ ورودی</label>
                            <select id="es-shop-mobile-voltage-filter" data-product-voltage-filter="true" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-[12px] font-bold text-slate-700 focus:border-emerald-500 focus:outline-none">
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
                            <div class="space-y-1 max-h-60 overflow-y-auto pr-1"<?php echo ($shopSidebarMode !== 'hidden') ? ' data-es-mirror-target="shop-cats"' : ''; ?>>
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo (!$isTaxCategory) ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                    <span>همه محصولات</span>
                                    <span class="text-[11px] text-slate-400"><?php echo (int) (wp_count_posts('product')->publish ?? 0); ?></span>
                                </a>
                                <?php if ($shopSidebarMode === 'hidden') : ?>
                                    <?php foreach ($allCategories as $cat) :
                                        $isActiveMobile = ($isProductCat && $currentTermId === $cat->term_id);
                                        $catLinkMobile  = get_term_link($cat);
                                        if (is_wp_error($catLinkMobile)) {
                                            continue;
                                        }
                                    ?>
                                        <a href="<?php echo esc_url($catLinkMobile); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo $isActiveMobile ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                            <span><?php echo esc_html($cat->name); ?></span>
                                            <span class="text-[11px] text-slate-400"><?php echo esc_html($cat->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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
    <section id="contact" class="relative scroll-mt-24 px-5 pt-8 pb-6 sm:pt-10 sm:pb-8 lg:px-8">
        <div class="mx-auto max-w-7xl overflow-hidden rounded-3xl border border-slate-200/85 bg-white p-5 shadow-xs sm:p-7 lg:p-8">
            <div class="grid items-center gap-6 lg:grid-cols-12 lg:gap-8">
                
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
                                <div class="mt-0.5 text-sm sm:text-base font-black text-slate-900 tabular-nums"><?php echo esc_html(function_exists('es_opt') ? (string) es_opt('working_hours', 'شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰') : 'شنبه تا پنجشنبه · ۷:۰۰ الی ۱۶:۳۰'); ?></div>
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
