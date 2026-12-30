<?php
/**
 * The Template for displaying all single products
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product.php.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     1.6.4
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Default WooCommerce wrappers & breadcrumb are unhooked in Theme::unhookSingleProductSummary().

get_header('shop');

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('single')) :

while (have_posts()) :
    the_post();

    // Same guard as WC's content-single-product.php: a protected product shows only the password form.
    if (post_password_required()) {
        echo '<main id="main-content" class="mx-auto max-w-[1300px] px-5 py-12 lg:px-8">' . get_the_password_form() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        continue;
    }

    $productId    = get_the_ID();
    $product      = function_exists('wc_get_product') ? wc_get_product($productId) : null;
    $englishTitle = get_post_meta($productId, 'english_titl', true);
    $subtitle     = get_post_meta($productId, 'zireonvan', true);
    $heroLead     = get_post_meta($productId, 'hero_lead', true);
    $beforeSale   = get_post_meta($productId, 'before-sale-c', true);
    $catalogFile  = get_post_meta($productId, 'product-catalog-file', true);
    $installFile  = get_post_meta($productId, 'product-install-guide', true);
    $catalogUrl   = '';
    $installUrl   = '';

    if (!empty($catalogFile)) {
        if (is_numeric($catalogFile)) {
            $catalogUrl = wp_get_attachment_url((int) $catalogFile);
        } elseif (is_string($catalogFile)) {
            $catalogUrl = $catalogFile;
        }
    }

    if (!empty($installFile)) {
        if (is_numeric($installFile)) {
            $installUrl = wp_get_attachment_url((int) $installFile);
        } elseif (is_string($installFile)) {
            $installUrl = $installFile;
        }
    }
    // Fallback: installation guide shares catalog file if no separate file uploaded
    if (empty($installUrl)) {
        $installUrl = $catalogUrl;
    }

    // Categories for breadcrumb
    $terms = get_the_terms($productId, 'product_cat');
    $primaryCat = (!empty($terms) && !is_wp_error($terms)) ? $terms[0] : null;

    // Usages (supports ProductMetaboxes 'add-new-usage' and legacy 'name_karbord' / 'usage' / 'title')
    $rawUsages = get_post_meta($productId, 'usage_product', true);
    $usages    = [];
    if (!empty($rawUsages)) {
        $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawUsages);
        if (is_array($decoded)) {
            foreach ($decoded as $u) {
                if (is_string($u) && !empty(trim($u))) {
                    $usages[] = trim($u);
                } elseif (is_array($u)) {
                    $val = $u['add-new-usage'] ?? ($u['name_karbord'] ?? ($u['usage'] ?? ($u['title'] ?? '')));
                    if (!empty($val)) {
                        $usages[] = trim((string) $val);
                    }
                }
            }
        }
    }
    $prodIpLabel = '';
    if ($product) {
        $prodIpRaw = $product->get_attribute('pa_ip-rating') ?: $product->get_attribute('pa_ip') ?: get_post_meta($productId, 'ip_rating', true);
        if (!empty($prodIpRaw)) {
            $prodIpLabel = trim(wp_strip_all_tags((string) $prodIpRaw));
        }
    }
    if ($prodIpLabel === '') {
        $prodIpLabel = function_exists('es_opt') ? (es_opt('badge_ip68_text', '') ?: __('استاندارد IP کارخانه‌ای', 'erfansanat')) : __('استاندارد IP کارخانه‌ای', 'erfansanat');
    }

    // Fetch project categories / types for applications section (prioritize product's usage_countr term IDs)
    $projectTypes = [];
    if (taxonomy_exists('project_type')) {
        $rawUsageTax = get_post_meta($productId, 'usage_countr', true);
        $usageTermIds = [];
        if (!empty($rawUsageTax)) {
            $decodedTax = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawUsageTax);
            if (is_string($decodedTax)) {
                $decodedTax = array_filter(array_map('trim', explode(',', $decodedTax)));
            }
            if (is_array($decodedTax)) {
                $usageTermIds = array_values(array_filter(array_map('absint', $decodedTax)));
            }
        }

        $termQueryArgs = [
            'taxonomy'   => 'project_type',
            'hide_empty' => true,
            'number'     => 6,
        ];
        if (!empty($usageTermIds)) {
            $termQueryArgs['include'] = $usageTermIds;
            $termQueryArgs['orderby'] = 'include';
        }
        $pTypeTerms = get_terms($termQueryArgs);
        if (!empty($pTypeTerms) && !is_wp_error($pTypeTerms)) {
            foreach ($pTypeTerms as $t) {
                if ((int) ($t->count ?? 0) <= 0) {
                    continue;
                }
                $tLink = get_term_link($t);
                if (!is_wp_error($tLink)) {
                    $projectTypes[] = [
                        'name' => __('پروژه‌های ', 'erfansanat') . $t->name,
                        'link' => $tLink,
                    ];
                }
            }
        }
    }

    $showContentTab = !function_exists('es_is_on') || es_is_on('spd_content', true);
    $showSpecsTab   = !function_exists('es_is_on') || es_is_on('spd_specs_tab_enabled', true);
    $showInstallTab = !function_exists('es_is_on') || es_is_on('spd_install_tab_enabled', true);
    $showDocsTab    = !function_exists('es_is_on') || es_is_on('spd_docs_tab_enabled', true);
    $showReviewsTab = !function_exists('es_is_on') || es_is_on('spd_reviews_tab_enabled', true);

    $enabledTabs = array_keys(array_filter([
        'desc'    => $showContentTab,
        'specs'   => $showSpecsTab,
        'install' => $showInstallTab,
        'docs'    => $showDocsTab,
        'reviews' => $showReviewsTab,
    ]));
    $firstActiveTab = $enabledTabs[0] ?? '';

    $tabUi = static function (string $tabKey) use ($firstActiveTab): array {
        $isActive = ($firstActiveTab === $tabKey);
        return [
            'selected'    => $isActive ? 'true' : 'false',
            'btn_class'   => $isActive
                ? 'bg-emerald-800 text-white shadow-sm'
                : 'text-slate-600 hover:bg-emerald-100/60 hover:text-emerald-900',
            'icon_class'  => $isActive ? 'text-white' : 'text-emerald-700',
            'panel_class' => $isActive ? 'block' : 'hidden',
        ];
    };

    do_action('woocommerce_before_main_content');
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Architectural Hero Banner & Breadcrumbs -->
    <?php
    $heroLeadText = trim((string) $heroLead);
    if ($heroLeadText === '') {
        $heroLeadText = trim((string) $subtitle);
    }
    $heroUsesShortDesc = false;
    if ($heroLeadText === '' && $product && $product->get_short_description()) {
        $heroLeadText      = wp_trim_words(wp_strip_all_tags($product->get_short_description()), 24, '...');
        $heroUsesShortDesc = true;
    }
    $productSku = $product ? trim((string) $product->get_sku()) : '';
    $isInStock  = $product ? $product->is_in_stock() : true;
    $catLinkUrl = ($primaryCat && !is_wp_error(get_term_link($primaryCat))) ? get_term_link($primaryCat) : '';
    ?>
    <section class="es-prod-hero">
        <div aria-hidden="true" class="es-shop-hero__mesh-grid"></div>
        <div aria-hidden="true" class="es-shop-hero__glow"></div>

        <div class="es-prod-hero__container">
            <!-- Top Row: Breadcrumbs + SKU / Availability Status -->
            <div class="es-prod-hero__topbar">
                <div class="es-prod-hero__bc">
                    <?php
                    $shopUrl = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
                    $bcItems = [
                        ['label' => __('فروشگاه محصولات', 'erfansanat'), 'url' => $shopUrl],
                    ];
                    if ($primaryCat) {
                        $catAncestors = function_exists('get_ancestors')
                            ? array_reverse(get_ancestors((int) $primaryCat->term_id, 'product_cat', 'taxonomy'))
                            : [];
                        foreach ($catAncestors as $ancestorId) {
                            $ancTerm = get_term((int) $ancestorId, 'product_cat');
                            if ($ancTerm && !is_wp_error($ancTerm)) {
                                $ancLink = get_term_link($ancTerm);
                                if (!is_wp_error($ancLink)) {
                                    $bcItems[] = ['label' => $ancTerm->name, 'url' => $ancLink];
                                }
                            }
                        }
                        if (!empty($catLinkUrl)) {
                            $bcItems[] = ['label' => $primaryCat->name, 'url' => $catLinkUrl];
                        }
                    }
                    $bcItems[] = ['label' => get_the_title()];
                    get_template_part('template-parts/common/breadcrumb', null, ['items' => $bcItems]);
                    ?>
                </div>

                <div class="es-prod-hero__status<?php echo $isInStock ? '' : ' is-order'; ?>">
                    <span class="es-prod-hero__status-dot" aria-hidden="true"></span>
                    <?php if (!empty($productSku)) : ?>
                        <span><?php esc_html_e('کد کالا:', 'erfansanat'); ?></span>
                        <strong dir="ltr" class="font-mono"><?php echo esc_html($productSku); ?></strong>
                        <span class="es-prod-hero__status-sep" aria-hidden="true">·</span>
                    <?php endif; ?>
                    <span><?php echo esc_html($isInStock ? __('تولید مستقیم · آماده ارسال', 'erfansanat') : __('ساخت سفارشی در خط تولید', 'erfansanat')); ?></span>
                </div>
            </div>

            <!-- Main Two-Column Architectural Split -->
            <div class="es-prod-hero__split">
                <!-- Right Column: Category Kicker + H1 + English Title + Custom Hero Lead -->
                <div class="es-prod-hero__identity">
                    <?php if ($primaryCat) : ?>
                        <?php if (!empty($catLinkUrl)) : ?>
                            <a href="<?php echo esc_url($catLinkUrl); ?>" class="es-hero-back-pill" title="<?php echo esc_attr(sprintf(__('بازگشت به دسته‌بندی %s', 'erfansanat'), $primaryCat->name)); ?>">
                                <span class="es-hero-back-pill__ico" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 14 20 9 15 4"/><path d="M4 20v-7a4 4 0 0 1 4-4h12"/></svg>
                                </span>
                                <span class="es-hero-back-pill__prefix"><?php esc_html_e('بازگشت به دسته:', 'erfansanat'); ?></span>
                                <span class="es-hero-back-pill__target"><?php echo esc_html($primaryCat->name); ?></span>
                            </a>
                        <?php else : ?>
                            <div class="es-prod-hero__kicker">
                                <span class="es-prod-hero__kicker-line" aria-hidden="true"></span>
                                <span><?php echo esc_html($primaryCat->name); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <h1 class="es-prod-hero__title"><?php the_title(); ?></h1>

                    <?php if (!empty($englishTitle)) : ?>
                        <div class="es-prod-hero__en-row">
                            <span class="es-prod-hero__en-badge" dir="ltr"><?php echo esc_html($englishTitle); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($heroLeadText)) : ?>
                        <p class="es-prod-hero__lead"><?php echo esc_html($heroLeadText); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Left Column: Elevated Engineering & Factory Highlights Card -->
                <div class="es-prod-hero__card">
                    <div class="es-prod-hero__card-head">
                        <span class="es-prod-hero__card-title">
                            <span class="es-prod-hero__card-pulse" aria-hidden="true"></span>
                            <?php esc_html_e('مشخصات و استانداردهای خط تولید', 'erfansanat'); ?>

                        </span>
                        <span class="es-prod-hero__card-iso" dir="ltr">ISO 9001:2015</span>
                    </div>

                    <div class="es-prod-hero__specs">
                        <div class="es-prod-hero__spec">
                            <span class="es-prod-hero__spec-ico" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                            </span>
                            <span class="es-prod-hero__spec-label"><?php esc_html_e('استاندارد عایق', 'erfansanat'); ?></span>
                            <strong class="es-prod-hero__spec-val"><?php echo esc_html($prodIpLabel); ?></strong>
                        </div>

                        <div class="es-prod-hero__spec">
                            <span class="es-prod-hero__spec-ico" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                            </span>
                            <span class="es-prod-hero__spec-label"><?php esc_html_e('ضمانت کارخانه', 'erfansanat'); ?></span>
                            <strong class="es-prod-hero__spec-val"><?php esc_html_e('۲۴ ماه تعویض', 'erfansanat'); ?></strong>
                        </div>

                        <div class="es-prod-hero__spec">
                            <span class="es-prod-hero__spec-ico" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                            </span>
                            <span class="es-prod-hero__spec-label"><?php esc_html_e('تأمین و ارسال', 'erfansanat'); ?></span>
                            <strong class="es-prod-hero__spec-val"><?php esc_html_e('سراسر کشور', 'erfansanat'); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Product Presentation (Gallery & Summary) -->
    <section id="product-<?php the_ID(); ?>" <?php
        $productSectionClass = 'mx-auto max-w-[1300px] px-5 py-8 sm:py-10 lg:px-8 lg:py-12';
        if (function_exists('wc_product_class')) {
            wc_product_class($productSectionClass, $product);
        } else {
            echo 'class="product ' . esc_attr($productSectionClass) . '"';
        }
        ?>>
        <?php do_action('woocommerce_before_single_product'); ?>
        <?php do_action('woocommerce_before_single_product_summary'); ?>
        <div class="es-prod-main-grid grid gap-6 lg:grid-cols-12">
            <div class="es-prod-gallery-col lg:col-span-7">
                <?php get_template_part('template-parts/product/gallery'); ?>
            </div>
            <?php get_template_part('template-parts/product/summary'); ?>
        </div>
        <?php do_action('woocommerce_after_single_product_summary'); ?>
    </section>

    <!-- Section 3: Product Details & Specifications Tabs -->
    <?php if ($firstActiveTab !== '') : ?>
    <section id="product-details" data-prod-tabs-container="true" class="mx-auto max-w-[1300px] scroll-mt-28 px-5 pb-14 lg:px-8">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
            <!-- Tabs Navigation -->
            <div role="tablist" aria-label="<?php esc_attr_e('جزئیات محصول', 'erfansanat'); ?>" class="flex gap-2 overflow-x-auto no-scrollbar border-b border-slate-100 bg-slate-50/70 p-3 sm:flex-wrap sm:px-6">
                <!-- Tab 1: معرفی و کاربردها -->
                <?php if ($showContentTab) : $ui = $tabUi('desc'); ?>
                <button type="button" role="tab" aria-selected="<?php echo esc_attr($ui['selected']); ?>" aria-controls="tab-panel-desc" data-prod-tab-btn="desc" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo esc_attr($ui['btn_class']); ?>" data-tab-target="desc">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-prod-tab-icon="true" class="h-4 w-4 <?php echo esc_attr($ui['icon_class']); ?>" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg>
                    <span><?php echo esc_html(function_exists('es_opt') ? es_opt('spd_content_title') : __('توضیحات و کاربردهای محصول', 'erfansanat')); ?></span>
                </button>
                <?php endif; ?>

                <!-- Tab 2: مشخصات فنی و شناسه‌ها -->
                <?php if ($showSpecsTab) : $ui = $tabUi('specs'); ?>
                <button type="button" role="tab" aria-selected="<?php echo esc_attr($ui['selected']); ?>" aria-controls="tab-panel-specs" data-prod-tab-btn="specs" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo esc_attr($ui['btn_class']); ?>" data-tab-target="specs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-prod-tab-icon="true" class="h-4 w-4 <?php echo esc_attr($ui['icon_class']); ?>" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>
                    <span><?php echo esc_html(function_exists('es_opt') ? (es_opt('spd_specs', '') ?: es_opt('specs_tab_title', __('مشخصات فنی و شناسه‌ها', 'erfansanat'))) : __('مشخصات فنی و شناسه‌ها', 'erfansanat')); ?></span>
                </button>
                <?php endif; ?>

                <!-- Tab 3: نصب و نگهداری -->
                <?php if ($showInstallTab) : $ui = $tabUi('install'); ?>
                <button type="button" role="tab" aria-selected="<?php echo esc_attr($ui['selected']); ?>" aria-controls="tab-panel-install" data-prod-tab-btn="install" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo esc_attr($ui['btn_class']); ?>" data-tab-target="install">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-prod-tab-icon="true" class="h-4 w-4 <?php echo esc_attr($ui['icon_class']); ?>" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path></svg>
                    <span><?php esc_html_e('نصب و نگهداری', 'erfansanat'); ?></span>
                </button>
                <?php endif; ?>

                <!-- Tab 4: کاتالوگ و فایل‌ها -->
                <?php if ($showDocsTab) : $ui = $tabUi('docs'); ?>
                <button type="button" role="tab" aria-selected="<?php echo esc_attr($ui['selected']); ?>" aria-controls="tab-panel-docs" data-prod-tab-btn="docs" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo esc_attr($ui['btn_class']); ?>" data-tab-target="docs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-prod-tab-icon="true" class="h-4 w-4 <?php echo esc_attr($ui['icon_class']); ?>" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>
                    <span><?php esc_html_e('کاتالوگ و فایل‌ها', 'erfansanat'); ?></span>
                </button>
                <?php endif; ?>

                <!-- Tab 5: نظرات کاربران -->
                <?php if ($showReviewsTab) : $ui = $tabUi('reviews'); ?>
                <button type="button" role="tab" aria-selected="<?php echo esc_attr($ui['selected']); ?>" aria-controls="tab-panel-reviews" data-prod-tab-btn="reviews" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap <?php echo esc_attr($ui['btn_class']); ?>" data-tab-target="reviews">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-prod-tab-icon="true" class="h-4 w-4 <?php echo esc_attr($ui['icon_class']); ?>" aria-hidden="true"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"></path></svg>
                    <span><?php esc_html_e('نظرات کاربران', 'erfansanat'); ?></span>
                </button>
                <?php endif; ?>
            </div>

            <!-- Tabs Panels -->
            <div class="p-6 sm:p-8 lg:p-10">
                <!-- Panel 1: Description & Usages -->
                <?php if ($showContentTab) : ?>
                <div id="tab-panel-desc" data-prod-tab-panel="desc" class="es-tab-panel <?php echo esc_attr($tabUi('desc')['panel_class']); ?>">
                    <div class="space-y-8">
                        <!-- 1. Full-Width Product Description -->
                        <div class="space-y-6">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight"><?php esc_html_e('معرفی تخصصی', 'erfansanat'); ?> <?php the_title(); ?></h2>
                                <?php if (!empty($englishTitle)) : ?>
                                    <span dir="ltr" class="rounded-lg bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-500"><?php echo esc_html($englishTitle); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="ese-product-prose text-[15px] sm:text-[15.5px] leading-9 sm:leading-[2.3] text-slate-600">
                                <?php
                                $content = get_the_content();
                                if (!empty(trim($content))) {
                                    the_content();
                                } elseif (!$heroUsesShortDesc && $product && trim(wp_strip_all_tags((string) $product->get_short_description())) !== '') {
                                    echo '<p>' . esc_html(wp_strip_all_tags((string) $product->get_short_description())) . '</p>';
                                }
                                ?>
                            </div>

                            <?php if (!empty($beforeSale)) : ?>
                                <div class="rounded-2xl border border-amber-200/90 bg-amber-50/70 p-5">
                                    <div class="flex items-center gap-2 text-xs font-black text-amber-950">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-amber-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                                        <span><?php esc_html_e('راهنما و نکات قبل از ثبت سفارش:', 'erfansanat'); ?></span>
                                    </div>
                                    <p class="mt-1.5 text-[12.5px] leading-7 text-amber-900/90">
                                        <?php echo esc_html($beforeSale); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- 2. Full-Width Usages & Project Applications Section Underneath Description -->
                        <?php if (!empty($usages)) : ?>
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-5 sm:p-6">
                                <h3 class="mb-3.5 flex items-center gap-2 text-sm sm:text-base font-extrabold text-slate-900">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 text-emerald-700" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                                    <span><?php esc_html_e('موارد مصرف و زمینه‌های کاربرد:', 'erfansanat'); ?></span>
                                </h3>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($usages as $usageItem) : ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200/70 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-2xs">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                            <span><?php echo esc_html($usageItem); ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($projectTypes)) : ?>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-6 sm:p-7">
                            <h3 class="mb-4 flex items-center gap-2 text-base font-extrabold text-slate-900">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true">
                                    <path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"></path>
                                    <path d="M8 10v4"></path>
                                    <path d="M12 10v2"></path>
                                    <path d="M16 10v6"></path>
                                </svg>
                                <span><?php esc_html_e('کاربرد این محصول در انواع پروژه‌های نورپردازی شهری:', 'erfansanat'); ?></span>
                            </h3>
                            <div class="flex flex-wrap gap-2.5">
                                <?php foreach ($projectTypes as $pt) : ?>
                                    <a href="<?php echo esc_url($pt['link']); ?>" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200/90 bg-white px-4 py-2.5 text-xs sm:text-[13px] font-extrabold text-emerald-950 shadow-2xs transition-all hover:border-emerald-500 hover:bg-emerald-700 hover:text-white">
                                        <span><?php echo esc_html($pt['name']); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true">
                                            <path d="M7 17V7h10"></path>
                                            <path d="M17 17 7 7"></path>
                                        </svg>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Panel 2: Specifications Table -->
                <?php if ($showSpecsTab) : ?>
                <div id="tab-panel-specs" data-prod-tab-panel="specs" class="es-tab-panel <?php echo esc_attr($tabUi('specs')['panel_class']); ?>">
                    <?php get_template_part('template-parts/product/specs-table'); ?>
                </div>
                <?php endif; ?>

                <!-- Panel 3: Installation & Maintenance -->
                <?php if ($showInstallTab) : ?>
                <div id="tab-panel-install" data-prod-tab-panel="install" class="es-tab-panel <?php echo esc_attr($tabUi('install')['panel_class']); ?>">
                    <div class="space-y-8">
                        <div>
                            <h2 class="mb-4 flex items-center gap-2 text-lg font-extrabold text-slate-900">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path></svg>
                                <span><?php esc_html_e('مراحل نصب و راه‌اندازی', 'erfansanat'); ?></span>
                            </h2>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="flex items-start gap-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-700 text-xs font-extrabold text-white"><?php esc_html_e('۱', 'erfansanat'); ?></span>
                                    <p class="text-[13.5px] leading-7 text-slate-700"><?php esc_html_e('مسیر عبور و موقعیت قرارگیری محصول را روی سازه، پل، تیر یا بدنه المان مشخص و ایمن‌سازی کنید.', 'erfansanat'); ?></p>
                                </div>
                                <div class="flex items-start gap-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-700 text-xs font-extrabold text-white"><?php esc_html_e('۲', 'erfansanat'); ?></span>
                                    <p class="text-[13.5px] leading-7 text-slate-700"><?php esc_html_e('محصول را با بست‌ها و پایه‌های مخصوص ضد UV صنعتی بدون کشش یا فشار بیش از حد به کابل‌ها و بدنه مهار نمایید.', 'erfansanat'); ?></p>
                                </div>
                                <div class="flex items-start gap-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-700 text-xs font-extrabold text-white"><?php esc_html_e('۳', 'erfansanat'); ?></span>
                                    <p class="text-[13.5px] leading-7 text-slate-700"><?php esc_html_e('سوکت‌های تغذیه و دیتا را مطابق کاتالوگ فنی و با حفظ درجه آب‌بندی محصول در جعبه تقسیم استاندارد دارای ارت متصل فرمایید.', 'erfansanat'); ?></p>
                                </div>
                                <div class="flex items-start gap-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-700 text-xs font-extrabold text-white"><?php esc_html_e('۴', 'erfansanat'); ?></span>
                                    <p class="text-[13.5px] leading-7 text-slate-700"><?php esc_html_e('پیش از راه‌اندازی و برق‌دار کردن نهایی سیستم، مدار کنترل مرکزی و کلید حفاظت جان (RCD) را تست بفرمایید.', 'erfansanat'); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-6 md:grid-cols-2">
                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-6">
                                <h3 class="mb-3 flex items-center gap-2 text-sm font-extrabold text-slate-900">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 text-emerald-700" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                                    <span><?php esc_html_e('نگهداری و سرویس دوره‌ای', 'erfansanat'); ?></span>
                                </h3>
                                <ul class="space-y-2.5 text-[13px] leading-7 text-slate-700">
                                    <li class="flex items-start gap-2">
                                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                                        <span><?php esc_html_e('هر ۶ ماه یکبار اتصالات و کانکتورها را از نظر رطوبت و سلامت درزبندی بررسی کنید.', 'erfansanat'); ?></span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                                        <span><?php esc_html_e('سطح حباب‌ها و قاب نوری را با پارچه نرم و بدون مواد شوینده اسیدی یا ساینده تمیز کنید.', 'erfansanat'); ?></span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600"></span>
                                        <span><?php esc_html_e('ولتاژ ورودی و راندمان سیستم را به صورت دوره‌ای توسط تکنسین فنی کنترل نمایید.', 'erfansanat'); ?></span>
                                    </li>
                                </ul>
                            </div>

                            <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-6">
                                <h3 class="mb-3 flex items-center gap-2 text-sm font-extrabold text-amber-950">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 text-amber-600" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="M12 8v4"></path><path d="M12 16h.01"></path></svg>
                                    <span><?php esc_html_e('نکات ایمنی ضروری', 'erfansanat'); ?></span>
                                </h3>
                                <ul class="space-y-2.5 text-[13px] leading-7 text-slate-700">
                                    <li class="flex items-start gap-2">
                                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                        <span><?php esc_html_e('قبل از هرگونه اقدام روی سیستم یا کابل‌کشی، برق مدار را کاملاً قطع کنید.', 'erfansanat'); ?></span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                        <span><?php esc_html_e('در سازه‌های فلزی، حتماً سیستم ارت استاندارد و محافظ جان (RCD) را اجرا نمایید.', 'erfansanat'); ?></span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                        <span><?php esc_html_e('از اضافه بار بر روی خروجی ترانس‌ها و اتصال سری بیش از حد مجاز خودداری فرمایید.', 'erfansanat'); ?></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Panel 4: Catalog & Technical Downloads -->
                <?php if ($showDocsTab) : ?>
                <div id="tab-panel-docs" data-prod-tab-panel="docs" class="es-tab-panel <?php echo esc_attr($tabUi('docs')['panel_class']); ?>">
                    <div>
                        <h2 class="mb-5 text-lg font-extrabold text-slate-900"><?php esc_html_e('فایل‌های فنی، کاتالوگ و نقشه‌های اجرایی', 'erfansanat'); ?></h2>
                        <div class="grid gap-4 md:grid-cols-3">
                            <!-- Catalog Card -->
                            <a href="<?php echo esc_url($catalogUrl ?: es_get_page_url('contact')); ?>" <?php echo !empty($catalogUrl) ? 'target="_blank" rel="noopener noreferrer" download' : ''; ?> class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/60 p-5 transition-all hover:border-emerald-400 hover:bg-white hover:shadow-md">
                                <div>
                                    <div class="mb-4 flex items-center justify-between">
                                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>
                                        </span>
                                        <span class="rounded-md bg-slate-200/80 px-2.5 py-1 text-[10px] font-black text-slate-700">PDF</span>
                                    </div>
                                    <div class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-800"><?php esc_html_e('کاتالوگ فنی', 'erfansanat'); ?> <?php the_title(); ?></div>
                                    <div class="mt-1 text-xs text-slate-500"><?php esc_html_e('مشخصات کامل، استانداردها و رنگ‌بندی — PDF', 'erfansanat'); ?></div>
                                </div>
                                <div class="mt-5 flex items-center gap-1.5 text-xs font-extrabold text-emerald-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 15V3"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path></svg>
                                    <span><?php echo esc_html(!empty($catalogUrl) ? (function_exists('es_opt') ? (es_opt('pdf_catalog_text') ?: __('دریافت فایل کاتالوگ', 'erfansanat')) : __('دریافت فایل کاتالوگ', 'erfansanat')) : __('درخواست کاتالوگ فنی', 'erfansanat')); ?></span>
                                </div>
                            </a>

                            <!-- DWG Execution Drawings Card -->
                            <a href="<?php echo esc_url(es_get_page_url('contact')); ?>" class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/60 p-5 transition-all hover:border-emerald-400 hover:bg-white hover:shadow-md">
                                <div>
                                    <div class="mb-4 flex items-center justify-between">
                                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="m5 12-3 3 3 3"></path><path d="m9 18 3-3-3-3"></path></svg>
                                        </span>
                                        <span class="rounded-md bg-slate-200/80 px-2.5 py-1 text-[10px] font-black text-slate-700">DWG</span>
                                    </div>
                                    <div class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-800"><?php esc_html_e('نقشه ابعاد و جزئیات اجرایی CAD', 'erfansanat'); ?></div>
                                    <div class="mt-1 text-xs text-slate-500"><?php esc_html_e('ویژه دفاتر فنی مهندسی و مشاوران — DWG', 'erfansanat'); ?></div>
                                </div>
                                <div class="mt-5 flex items-center gap-1.5 text-xs font-extrabold text-emerald-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 15V3"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path></svg>
                                    <span><?php esc_html_e('درخواست فایل DWG', 'erfansanat'); ?></span>
                                </div>
                            </a>

                            <!-- Installation Guide PDF Card -->
                            <a href="<?php echo esc_url($installUrl ?: es_get_page_url('contact')); ?>" <?php echo !empty($installUrl) ? 'target="_blank" rel="noopener noreferrer" download' : ''; ?> class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/60 p-5 transition-all hover:border-emerald-400 hover:bg-white hover:shadow-md">
                                <div>
                                    <div class="mb-4 flex items-center justify-between">
                                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>
                                        </span>
                                        <span class="rounded-md bg-slate-200/80 px-2.5 py-1 text-[10px] font-black text-slate-700">PDF</span>
                                    </div>
                                    <div class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-800"><?php esc_html_e('دستورالعمل جامع نصب و راه‌اندازی', 'erfansanat'); ?></div>
                                    <div class="mt-1 text-xs text-slate-500"><?php esc_html_e('فایل PDF راهنمای گام‌به‌گام و نکات ایمنی', 'erfansanat'); ?></div>
                                </div>
                                <div class="mt-5 flex items-center gap-1.5 text-xs font-extrabold text-emerald-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 15V3"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path></svg>
                                    <span><?php echo esc_html(!empty($installUrl) ? __('دریافت راهنمای نصب', 'erfansanat') : __('درخواست راهنمای نصب', 'erfansanat')); ?></span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Panel 5: Reviews -->
                <?php if ($showReviewsTab) : ?>
                <div id="tab-panel-reviews" data-prod-tab-panel="reviews" class="es-tab-panel <?php echo esc_attr($tabUi('reviews')['panel_class']); ?>">
                    <?php get_template_part('template-parts/product/reviews'); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Section 4: Related Projects -->
    <?php
    $relatedProjectIds = get_post_meta($productId, 'project-ids', true);
    if (empty($relatedProjectIds)) {
        $relatedProjectIds = get_post_meta($productId, 'mortabet_mahsole_2', true);
    }
    $projQueryArgs = [
        'post_type'      => 'projects',
        'posts_per_page' => 3,
        'post_status'    => 'publish',
        'no_found_rows'  => true,
    ];
    if (!empty($relatedProjectIds)) {
        $projIds = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($relatedProjectIds);
        if (is_string($projIds)) {
            $projIds = array_filter(array_map('trim', explode(',', $projIds)));
        }
        if (is_array($projIds) && !empty($projIds)) {
            $projIds = array_values(array_filter(array_map('absint', $projIds)));
            if (!empty($projIds)) {
                $projQueryArgs['post__in'] = $projIds;
                $projQueryArgs['orderby']  = 'post__in';
            }
        }
    }
    // SEO-29: run the query only when the section is actually rendered.
    $relatedProjectsEnabled = !function_exists('es_is_on') || es_is_on('spd_related_projects_enabled', true);
    $projectsQuery          = $relatedProjectsEnabled ? new \WP_Query($projQueryArgs) : null;

    if ($projectsQuery instanceof \WP_Query && $projectsQuery->have_posts()) :
    ?>
        <section class="mx-auto max-w-[1300px] px-5 pb-14 lg:px-8">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl">
                        <?php esc_html_e('پروژه‌های اجراشده با', 'erfansanat'); ?> <?php the_title(); ?>
                    </h2>
                    <p class="mt-1 text-xs text-slate-500"><?php esc_html_e('نمونه پروژه‌های اجرا شده در شهرداری‌ها و سازمان‌های سراسر کشور', 'erfansanat'); ?></p>
                </div>
                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center gap-1.5 text-xs font-black text-emerald-700 transition-colors hover:text-emerald-800">
                    <span><?php esc_html_e('مشاهده تمام پروژه‌ها', 'erfansanat'); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                </a>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                $spProjStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('sp_projects_card_style', 'project_card_style', 'card-1')
                    : 'card-1';
                while ($projectsQuery->have_posts()) :
                    $projectsQuery->the_post();
                    get_template_part('template-parts/cards/card-project', null, ['style' => $spProjStyle]);
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Section 5: FAQ Accordion -->
    <?php if (!function_exists('es_is_on') || es_is_on('spd_faq_enabled', true)) : ?>
        <?php get_template_part('template-parts/product/faq'); ?>
    <?php endif; ?>

    <!-- Section 6: Related Products -->
    <?php
    if (!function_exists('es_is_on') || es_is_on('spd_related_products_enabled', true)) :
    $relCatIds = wp_get_post_terms($productId, 'product_cat', ['fields' => 'ids']);
    $relArgs = [
        'post_type'      => 'product',
        'posts_per_page' => 3,
        'post__not_in'   => [$productId],
        'post_status'    => 'publish',
    ];
    $relTaxQuery = [];
    if (!empty($relCatIds) && !is_wp_error($relCatIds)) {
        $relTaxQuery[] = [
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $relCatIds,
        ];
    }
    if (function_exists('wc_get_product_visibility_term_ids')) {
        $visIds = wc_get_product_visibility_term_ids();
        if (!empty($visIds['exclude-from-catalog'])) {
            $relTaxQuery[] = [
                'taxonomy' => 'product_visibility',
                'field'    => 'term_taxonomy_id',
                'terms'    => [(int) $visIds['exclude-from-catalog']],
                'operator' => 'NOT IN',
            ];
        }
        $hideOutOfStock = (function_exists('es_is_on') && es_is_on('shop_hide_out_of_stock', false))
            || ('yes' === get_option('woocommerce_hide_out_of_stock_items'));
        if ($hideOutOfStock && !empty($visIds['outofstock'])) {
            $relTaxQuery[] = [
                'taxonomy' => 'product_visibility',
                'field'    => 'term_taxonomy_id',
                'terms'    => [(int) $visIds['outofstock']],
                'operator' => 'NOT IN',
            ];
        }
    }
    if (!empty($relTaxQuery)) {
        if (count($relTaxQuery) > 1) {
            $relTaxQuery['relation'] = 'AND';
        }
        $relArgs['tax_query'] = $relTaxQuery;
    }
    $relatedProductsQuery = new \WP_Query($relArgs);

    if ($relatedProductsQuery->have_posts()) :
    ?>
        <section class="border-t border-slate-200/80 bg-white py-14">
            <div class="mx-auto max-w-[1300px] px-5 lg:px-8">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl"><?php echo esc_html(function_exists('es_opt') ? es_opt('sp_related_title') : __('محصولات مرتبط و مشابه', 'erfansanat')); ?></h2>
                        <p class="mt-1 text-xs text-slate-500"><?php esc_html_e('پیشنهادات فنی مهندسی متناسب با پروژه شما', 'erfansanat'); ?></p>
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <?php
                    $spRelatedStyle = function_exists('es_resolve_card_style')
                        ? es_resolve_card_style('sp_related_products_card_style', 'product_card_style', 'style-1')
                        : 'style-1';
                    while ($relatedProductsQuery->have_posts()) :
                        $relatedProductsQuery->the_post();
                        get_template_part('template-parts/cards/card-product', null, ['style' => $spRelatedStyle]);
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>
        </section>
    <?php
    endif;
    endif;
    ?>

    <?php do_action('woocommerce_after_single_product'); ?>

    <?php
    if (is_user_logged_in() && (!function_exists('es_is_on') || es_is_on('spd_inquiry_modal_enabled', true))) {
        get_template_part('template-parts/product/inquiry-modal');
    }
    ?>

</main>

<?php
do_action('woocommerce_after_main_content');
endwhile;

endif;

get_footer();
