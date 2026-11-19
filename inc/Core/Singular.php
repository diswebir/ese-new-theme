<?php
/**
 * Live single product / project — Tailwind classes from the locked skin.
 *
 * CPT is the source of truth. Slug-specific HTML fragments are not used here.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;
use ErfanSanatPro\WooCommerce\Commerce;
use ErfanSanatPro\WooCommerce\ProductDisplay;

defined('ABSPATH') || exit;

final class Singular
{
    public static function printProduct(): bool
    {
        if (!function_exists('is_product') || !is_product()) {
            return false;
        }

        $post = get_queried_object();
        if (!$post instanceof \WP_Post) {
            return false;
        }

        $GLOBALS['post'] = $post;
        setup_postdata($post);

        if (post_password_required($post)) {
            echo '<main id="primary" class="bg-slate-50/50 pb-16 pt-28"><div class="mx-auto max-w-xl px-5">';
            echo get_the_password_form($post); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</div></main>';
            wp_reset_postdata();

            return true;
        }

        $id      = (int) $post->ID;
        $product = function_exists('wc_get_product') ? wc_get_product($id) : null;
        $title   = get_the_title($id);
        $sub     = Options::bool('shop.show_subtitle', true) ? (string) Meta::get($id, 'zireonvan') : '';
        if ($sub === '' && has_excerpt($id)) {
            $sub = (string) get_the_excerpt($id);
        }
        $en   = Options::bool('shop.show_english_title', true) ? (string) Meta::get($id, 'english_titl') : '';
        $sku  = ($product instanceof \WC_Product) ? (string) $product->get_sku() : '';
        $code = (string) Meta::get($id, 'product_id');
        if ($code === '') {
            $code = $sku;
        }
        $cats = get_the_terms($id, 'product_cat');
        $cat  = ($cats && !is_wp_error($cats) && isset($cats[0]) && $cats[0] instanceof \WP_Term) ? $cats[0] : null;
        $images = self::productImages($id, $product);
        $urls   = $images['urls'];
        $imgIds = $images['ids'];
        $phone = Options::string('contact.phone');
        $inquiry = self::inquiryUrl($id);
        $catalog = Options::bool('shop.show_catalog_btn', true) ? (string) Meta::get($id, 'product-catalog-file') : '';
        $sale    = Options::bool('shop.sale_badge', true) && ProductDisplay::isSale($product, $id);

        echo '<main id="primary" class="bg-slate-50/50 pb-28 lg:pb-0" data-esp-singular="product" data-product-id="' . esc_attr((string) $id) . '">';

        $crumbs = [
            [
                'href'  => function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/'),
                'label' => __('فروشگاه محصولات', 'erfansanat-pro'),
            ],
        ];
        if ($cat instanceof \WP_Term) {
            $link = get_term_link($cat);
            $crumbs[] = [
                'href'  => is_wp_error($link) ? '' : (string) $link,
                'label' => $cat->name,
            ];
        }
        $crumbs[] = ['href' => '', 'label' => $title];
        self::hero($title, $sub, $cat instanceof \WP_Term ? $cat->name : __('محصول', 'erfansanat-pro'), $crumbs);

        echo '<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12"><div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">';
        echo '<div class="space-y-4 lg:col-span-7">';
        self::gallery($urls, $title, $cat instanceof \WP_Term ? $cat->name : '', $imgIds);
        echo '</div>';

        echo '<div class="lg:col-span-5 lg:sticky lg:top-28">';
        echo '<div class="overflow-hidden rounded-3xl border border-emerald-200/80 bg-white shadow-[0_20px_50px_-24px_rgba(5,150,105,0.16)]">';
        echo '<div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-emerald-50/60 px-5 py-3.5 sm:px-6">';
        echo '<div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-4 ring-emerald-500/20"></span>';
        echo '<span class="text-xs font-extrabold text-emerald-950">' . esc_html__('تولید سفارشی کارخانه', 'erfansanat-pro') . '</span></div>';
        if ($sale) {
            echo '<span class="rounded-md bg-emerald-600 px-2 py-0.5 text-[11px] font-bold text-white">' . esc_html(Options::string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro'))) . '</span>';
        } elseif (Options::bool('shop.show_sku', true) && $code !== '') {
            echo '<span dir="ltr" class="rounded-md bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-slate-600 ring-1 ring-slate-200/80">' . esc_html($code) . '</span>';
        }
        echo '</div><div class="space-y-5 p-5 sm:p-6">';
        $purchase = $product instanceof \WC_Product && Commerce::isPurchase($id);
        echo '<div>';
        if ($purchase && $product instanceof \WC_Product && !Options::bool('shop.catalog_mode', false)) {
            echo '<div class="text-2xl font-black text-emerald-800">' . wp_kses_post($product->get_price_html()) . '</div>';
        } else {
            echo '<div class="text-2xl font-black text-emerald-800">' . esc_html(Options::string('shop.inquiry_text', __('استعلام قیمت روز', 'erfansanat-pro'))) . '</div>';
        }
        $before = (string) Meta::get($id, 'before-sale-c');
        if ($before !== '') {
            echo '<p class="mt-1 text-xs font-bold text-slate-400 line-through">' . esc_html($before) . '</p>';
        }
        if ($en !== '') {
            echo '<p dir="ltr" class="mt-1 text-[11.5px] font-bold text-slate-500">' . esc_html($en) . '</p>';
        }
        if (ViewCounter::showOnFront()) {
            echo '<p class="mt-1 text-[11px] font-bold text-slate-400">' . esc_html(Storefront::fa((string) ViewCounter::total($id))) . ' ' . esc_html__('بازدید', 'erfansanat-pro') . '</p>';
        }
        echo '</div>';

        if (Options::bool('shop.show_specs', true)) {
            self::specPreview($id);
        }
        if (Options::bool('shop.show_ids', true)) {
            self::idGrid($id, $sku);
        }

        $ctaLabel = Options::string('shop.inquiry_text', __('استعلام قیمت روز', 'erfansanat-pro'));
        if ($ctaLabel === '' || $ctaLabel === 'استعلام قیمت') {
            $ctaLabel = __('درخواست پیش‌فاکتور رسمی و استعلام قیمت', 'erfansanat-pro');
        }

        echo '<div id="esp-product-cart" class="space-y-2.5 pt-1">';
        if ($purchase && $product instanceof \WC_Product) {
            if (method_exists($product, 'is_type') && ($product->is_type('variable') || $product->is_type('grouped'))) {
                woocommerce_template_single_add_to_cart();
            } else {
                Commerce::printAddToCart($product);
            }
        } else {
            echo '<a href="' . esc_url($inquiry) . '" class="group relative inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white shadow-[0_12px_28px_-8px_rgba(0,154,56,0.48)] ring-1 ring-emerald-500/40">' . esc_html($ctaLabel) . '</a>';
        }
        echo '<div class="grid grid-cols-2 gap-2.5">';
        if ($phone !== '') {
            echo '<a href="' . esc_url(self::telHref($phone)) . '" class="flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-2.5 text-xs font-extrabold text-emerald-900">' . esc_html($phone) . '</a>';
        }
        if ($catalog !== '') {
            echo '<a href="' . esc_url($catalog) . '" target="_blank" rel="noopener" class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-extrabold text-slate-700">' . esc_html__('دانلود کاتالوگ', 'erfansanat-pro') . '</a>';
        } elseif (Commerce::usesCart()) {
            $cart = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/cart/');
            echo '<a href="' . esc_url($cart) . '" class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-extrabold text-slate-700">' . esc_html__('مشاهده سبد خرید', 'erfansanat-pro') . '</a>';
        }
        echo '</div></div>';

        $warranty = Options::string('shop.warranty_text');
        $ship     = Options::string('shop.shipping_note');
        if ($warranty !== '' || $ship !== '') {
            echo '<div class="space-y-1 border-t border-slate-100 pt-4 text-[12px] font-semibold text-slate-500">';
            if ($warranty !== '') {
                echo '<p>' . esc_html($warranty) . '</p>';
            }
            if ($ship !== '') {
                echo '<p>' . esc_html($ship) . '</p>';
            }
            echo '</div>';
        }

        echo '</div></div></div></div></section>';

        self::productTabs($id, $title, $en, $sku);
        if (Options::bool('shop.show_faq', true)) {
            self::faqSection($id, $title);
        }
        self::relatedProjects($id, $title);
        self::relatedProducts($id);
        self::mobileBar($inquiry);

        echo '</main>';
        wp_reset_postdata();

        return true;
    }

    public static function printProject(): bool
    {
        if (!is_singular('projects')) {
            return false;
        }

        $post = get_queried_object();
        if (!$post instanceof \WP_Post) {
            return false;
        }

        $GLOBALS['post'] = $post;
        setup_postdata($post);

        if (post_password_required($post)) {
            echo '<main id="primary" class="bg-slate-50/50 pb-16 pt-28"><div class="mx-auto max-w-xl px-5">';
            echo get_the_password_form($post); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</div></main>';
            wp_reset_postdata();

            return true;
        }

        $id      = (int) $post->ID;
        $title   = get_the_title($id);
        $excerpt = has_excerpt($id) ? (string) get_the_excerpt($id) : wp_trim_words(wp_strip_all_tags((string) $post->post_content), 28);
        $finish  = Options::bool('projects.show_finish_time', true) ? (string) Meta::get($id, 'finish-pro-time') : '';
        $types   = get_the_terms($id, 'project_type');
        $cities  = get_the_terms($id, 'city');
        $type    = ($types && !is_wp_error($types) && isset($types[0]) && $types[0] instanceof \WP_Term) ? $types[0] : null;
        $city    = ($cities && !is_wp_error($cities) && isset($cities[0]) && $cities[0] instanceof \WP_Term) ? $cities[0] : null;
        $showType = Options::bool('projects.show_type', true);
        $showCity = Options::bool('projects.show_city', true);
        $badge    = trim(
            ($showType && $type instanceof \WP_Term ? $type->name : '')
            . ($showType && $showCity && $type instanceof \WP_Term && $city instanceof \WP_Term ? ' · ' : '')
            . ($showCity && $city instanceof \WP_Term ? $city->name : '')
        );

        $urls = [];
        if (Options::bool('projects.show_gallery', true)) {
            foreach (Front::galleryIds($id, ['second-image', 'three-image', 'foure-image', 'five-image', 'six-image']) as $imgId) {
                $src = self::imageUrl((int) $imgId, 'esp-project-hero');
                if ($src !== '') {
                    $urls[] = $src;
                }
            }
        } else {
            $thumb = (int) get_post_thumbnail_id($id);
            $src   = $thumb > 0 ? self::imageUrl($thumb, 'esp-project-hero') : '';
            if ($src !== '') {
                $urls[] = $src;
            }
        }

        $phone  = Options::string('contact.phone');
        $mobile = Options::string('contact.mobile');
        if ($mobile === '') {
            $mobile = Options::string('contact.sales_phone');
        }
        $contact = home_url('/contact/');

        $crumbs = [
            ['href' => (string) (get_post_type_archive_link('projects') ?: home_url('/projects/')), 'label' => __('پروژه‌ها', 'erfansanat-pro')],
        ];
        if ($type instanceof \WP_Term) {
            $link = get_term_link($type);
            $crumbs[] = ['href' => is_wp_error($link) ? '' : (string) $link, 'label' => $type->name];
        }
        $crumbs[] = ['href' => '', 'label' => $title];

        echo '<main id="primary" class="bg-slate-50/50" data-esp-singular="project">';
        self::hero($title, $excerpt, $badge !== '' ? $badge : __('پروژه', 'erfansanat-pro'), $crumbs);

        echo '<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12"><div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">';
        echo '<div class="space-y-4 lg:col-span-7">';
        self::gallery($urls, $title, $type instanceof \WP_Term ? $type->name : '');
        echo '</div><div class="lg:col-span-5 lg:sticky lg:top-28">';
        echo '<div class="overflow-hidden rounded-3xl border border-emerald-200/80 bg-white shadow-[0_20px_50px_-24px_rgba(5,150,105,0.16)]">';
        echo '<div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-emerald-50/60 px-5 py-3.5 sm:px-6">';
        echo '<div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-4 ring-emerald-500/20"></span>';
        echo '<span class="text-xs font-extrabold text-emerald-950">' . esc_html__('پروژه تحویل‌شده', 'erfansanat-pro') . '</span></div>';
        if ($finish !== '') {
            echo '<span class="inline-flex items-center gap-1 rounded-md bg-white px-2 py-0.5 text-[11px] font-bold text-emerald-800 ring-1 ring-emerald-200/80">' . esc_html($finish) . '</span>';
        }
        echo '</div><div class="space-y-5 p-5 sm:p-6">';
        echo '<div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-500">';
        if ($showType && $type instanceof \WP_Term) {
            $link = get_term_link($type);
            echo '<a class="text-emerald-700 hover:underline" href="' . esc_url(is_wp_error($link) ? '' : (string) $link) . '">' . esc_html($type->name) . '</a>';
        }
        if ($showCity && $city instanceof \WP_Term) {
            $link = get_term_link($city);
            echo '<span aria-hidden="true">·</span><a class="text-slate-600 hover:underline" href="' . esc_url(is_wp_error($link) ? '' : (string) $link) . '">' . esc_html($city->name) . '</a>';
        }
        if (ViewCounter::showOnFront()) {
            echo '<span>' . esc_html(Storefront::fa((string) ViewCounter::total($id))) . ' ' . esc_html__('بازدید', 'erfansanat-pro') . '</span>';
        }
        echo '</div>';
        echo '<h2 class="text-lg font-black leading-8 text-slate-900">' . esc_html($title) . '</h2>';

        echo '<div class="grid grid-cols-3 gap-1.5 sm:gap-2">';
        self::statCell(__('محل اجرا', 'erfansanat-pro'), $city instanceof \WP_Term ? $city->name : '—');
        self::statCell(__('نوع', 'erfansanat-pro'), $type instanceof \WP_Term ? $type->name : '—');
        self::statCell(__('اتمام', 'erfansanat-pro'), $finish !== '' ? $finish : '—');
        echo '</div>';

        echo '<div class="space-y-2.5 border-t border-slate-100 pt-4">';
        if ($phone !== '') {
            echo '<a href="' . esc_url(self::telHref($phone)) . '" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-4 text-sm font-black text-white">' . esc_html(sprintf(__('مشاوره پروژه مشابه (%s)', 'erfansanat-pro'), $phone)) . '</a>';
        }
        echo '<div class="grid grid-cols-2 gap-2.5">';
        if ($mobile !== '') {
            echo '<a href="' . esc_url(self::telHref($mobile)) . '" class="flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-2.5 text-xs font-extrabold text-emerald-900">' . esc_html__('ارتباط با مدیر پروژه', 'erfansanat-pro') . '</a>';
        }
        echo '<a href="' . esc_url($contact) . '" class="flex items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-extrabold text-slate-700">' . esc_html__('درخواست بازدید و طرح', 'erfansanat-pro') . '</a>';
        echo '</div></div></div></div></div></div></section>';

        echo '<section id="project-details" data-prod-tabs-container="true" class="mx-auto max-w-6xl scroll-mt-28 px-4 pb-14 sm:px-6 lg:px-8">';
        echo '<div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">';
        echo '<div class="flex gap-2 overflow-x-auto border-b border-slate-100 bg-slate-50/70 p-3 sm:px-6">';
        echo '<button type="button" data-prod-tab-btn="desc" class="flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-extrabold bg-emerald-800 text-white shadow-sm">' . esc_html__('معرفی پروژه', 'erfansanat-pro') . '</button>';
        echo '<button type="button" data-prod-tab-btn="specs" class="flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-extrabold text-slate-600 hover:bg-emerald-100/60 hover:text-emerald-900">' . esc_html__('شناسنامه اجرایی', 'erfansanat-pro') . '</button>';
        echo '</div><div class="p-6 sm:p-8 lg:p-10">';
        echo '<div data-prod-tab-panel="desc" class="block">';
        echo '<h2 class="text-xl font-extrabold text-slate-900">' . esc_html($title) . '</h2>';
        echo '<div class="mt-4 space-y-4 text-[14.5px] leading-9 text-slate-600">';
        echo apply_filters('the_content', (string) $post->post_content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div></div>';
        echo '<div data-prod-tab-panel="specs" class="hidden"><div class="overflow-hidden rounded-2xl border border-slate-200">';
        self::specRow(__('نوع پروژه', 'erfansanat-pro'), $type instanceof \WP_Term ? $type->name : '—', 0);
        self::specRow(__('محل اجرا', 'erfansanat-pro'), $city instanceof \WP_Term ? $city->name : '—', 1);
        self::specRow(__('زمان اتمام', 'erfansanat-pro'), $finish !== '' ? $finish : '—', 2);
        echo '</div></div></div></div></section>';

        self::usedProducts($id);
        self::otherProjects($id, $type instanceof \WP_Term ? $type->term_id : 0);
        echo '</main>';
        wp_reset_postdata();

        return true;
    }

    /**
     * @param array<int, array{href:string,label:string}|null> $crumbs
     */
    public static function hero(string $title, string $lede, string $badge, array $crumbs): void
    {
        echo '<section class="relative overflow-hidden border-b border-emerald-100 bg-[#f6f8f7] pb-10 pt-28 lg:pb-12 lg:pt-34">';
        echo '<div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">';
        echo '<nav aria-label="' . esc_attr__('مسیر صفحه', 'erfansanat-pro') . '" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold border border-emerald-100 bg-white text-slate-500">';
        echo '<a href="' . esc_url(home_url('/')) . '" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 hover:text-emerald-700">' . esc_html__('صفحه اصلی', 'erfansanat-pro') . '</a>';
        foreach ($crumbs as $crumb) {
            if (!is_array($crumb) || $crumb['label'] === '') {
                continue;
            }
            echo '<span class="flex min-w-0 items-center gap-1.5">';
            echo '<span class="text-slate-300" aria-hidden="true">/</span>';
            if ($crumb['href'] !== '') {
                echo '<a href="' . esc_url($crumb['href']) . '" class="truncate rounded-lg px-1.5 py-0.5 hover:text-emerald-700">' . esc_html($crumb['label']) . '</a>';
            } else {
                echo '<span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800">' . esc_html($crumb['label']) . '</span>';
            }
            echo '</span>';
        }
        echo '</nav>';
        echo '<div class="pt-6">';
        if ($badge !== '') {
            echo '<div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-1.5 text-[12px] font-extrabold text-emerald-800"><span class="h-2 w-2 rounded-full bg-emerald-600"></span><span>' . esc_html($badge) . '</span></div>';
        }
        echo '<h1 class="text-[2rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.5rem] lg:text-[2.9rem] lg:leading-[1.24]">' . esc_html($title) . '</h1>';
        if ($lede !== '') {
            echo '<p class="mt-4 max-w-3xl border-r-2 border-emerald-500/60 pr-4 text-[14.5px] font-medium leading-8 text-slate-600 lg:text-[15.5px]">' . esc_html($lede) . '</p>';
        }
        echo '</div></div></section>';
    }

    /**
     * @param array<int, string> $urls
     * @param array<int, int>    $ids
     */
    private static function gallery(array $urls, string $alt, string $badge, array $ids = []): void
    {
        if ($urls === []) {
            echo '<div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-100 grid h-[16rem] sm:h-[24rem] place-items-center text-sm text-slate-500">' . esc_html__('بدون تصویر', 'erfansanat-pro') . '</div>';

            return;
        }

        $n    = count($urls);
        $main = $urls[0];
        echo '<div data-gallery-root="true" class="space-y-3.5">';
        echo '<div class="group relative overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-900 shadow-sm">';
        echo '<img src="' . esc_url($main) . '" alt="' . esc_attr($alt) . '" data-gallery-main-img="true" class="h-[16rem] xs:h-[19rem] sm:h-[24rem] lg:h-[27rem] w-full cursor-zoom-in object-cover" />';
        if ($badge !== '') {
            echo '<span class="absolute right-3.5 top-3.5 rounded-xl border border-white/25 bg-emerald-950/75 px-3 py-1 text-[10.5px] font-extrabold text-emerald-100">' . esc_html($badge) . '</span>';
        }
        echo '<div class="absolute bottom-3 left-3 right-3 flex items-center justify-between">';
        echo '<div class="flex items-center gap-1.5">';
        echo '<button type="button" data-gallery-prev="true" aria-label="' . esc_attr__('تصویر قبلی', 'erfansanat-pro') . '" class="grid h-8 w-8 place-items-center rounded-xl border border-white/25 bg-slate-900/75 text-white">‹</button>';
        echo '<button type="button" data-gallery-next="true" aria-label="' . esc_attr__('تصویر بعدی', 'erfansanat-pro') . '" class="grid h-8 w-8 place-items-center rounded-xl border border-white/25 bg-slate-900/75 text-white">›</button>';
        echo '<span data-gallery-counter="true" class="rounded-xl border border-white/20 bg-slate-900/75 px-2.5 py-1 text-[10.5px] font-bold text-white">' . esc_html(Storefront::fa('1') . ' / ' . Storefront::fa((string) $n)) . '</span>';
        echo '</div>';
        echo '<button type="button" data-gallery-expand="true" class="inline-flex items-center gap-1 rounded-xl border border-white/25 bg-white/90 px-3 py-1 text-[10.5px] font-extrabold text-slate-900">' . esc_html__('بزرگ‌نمایی', 'erfansanat-pro') . '</button>';
        echo '</div></div>';

        echo '<div class="grid grid-cols-4 gap-1.5 sm:grid-cols-5 sm:gap-2.5">';
        foreach ($urls as $i => $url) {
            $on = $i === 0
                ? ' border-emerald-500 shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]'
                : ' border-transparent opacity-65 hover:opacity-100';
            $aid = isset($ids[$i]) ? (int) $ids[$i] : 0;
            echo '<button type="button" data-gallery-thumb="' . esc_attr((string) $i) . '" data-gallery-src="' . esc_url($url) . '"' . ($aid > 0 ? ' data-attachment-id="' . esc_attr((string) $aid) . '"' : '') . ' class="relative h-16 sm:h-20 overflow-hidden rounded-xl border-2' . $on . '">';
            echo '<img src="' . esc_url($url) . '" alt="" loading="lazy" class="h-full w-full object-cover" />';
            echo '<span data-gallery-thumb-ring="true" class="pointer-events-none absolute inset-0 rounded-lg ring-2 ring-inset ring-emerald-500' . ($i === 0 ? ' block' : ' hidden') . '"></span>';
            echo '</button>';
        }
        echo '</div>';

        echo '<div data-gallery-lightbox="true" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/90 p-4">';
        echo '<button type="button" data-gallery-lightbox-close="true" aria-label="' . esc_attr__('بستن گالری', 'erfansanat-pro') . '" class="absolute right-5 top-5 grid h-11 w-11 place-items-center rounded-full border border-white/20 bg-white/10 text-white">×</button>';
        echo '<button type="button" data-gallery-lightbox-prev="true" aria-label="' . esc_attr__('قبلی', 'erfansanat-pro') . '" class="absolute right-5 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-full border border-white/20 bg-white/10 text-white">‹</button>';
        echo '<button type="button" data-gallery-lightbox-next="true" aria-label="' . esc_attr__('بعدی', 'erfansanat-pro') . '" class="absolute left-5 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-full border border-white/20 bg-white/10 text-white">›</button>';
        echo '<img src="' . esc_url($main) . '" alt="' . esc_attr($alt) . '" data-gallery-lightbox-img="true" class="max-h-[84vh] max-w-[90vw] rounded-2xl object-contain" />';
        echo '<div class="absolute bottom-6 left-1/2 flex -translate-x-1/2 items-center gap-2">';
        foreach ($urls as $i => $_url) {
            $dot = $i === 0 ? ' w-7 bg-emerald-400' : ' w-2 bg-white/40 hover:bg-white/70';
            echo '<button type="button" data-gallery-lightbox-dot="' . esc_attr((string) $i) . '" aria-label="' . esc_attr(sprintf(__('تصویر %s', 'erfansanat-pro'), (string) ($i + 1))) . '" class="h-2 rounded-full transition-all' . $dot . '"></button>';
        }
        echo '</div></div></div>';
    }

    private static function specPreview(int $id): void
    {
        $specs = Meta::getRepeater($id, 'product-feature2_copy');
        if ($specs === []) {
            return;
        }
        echo '<div class="border-t border-slate-100 pt-4"><div class="mb-2.5 text-xs font-extrabold text-slate-800">' . esc_html__('چکیده مشخصات', 'erfansanat-pro') . '</div>';
        echo '<div class="grid grid-cols-3 gap-2">';
        $n = 0;
        foreach ($specs as $row) {
            if ($n >= 3) {
                break;
            }
            $k = (string) ($row['add-new-feature'] ?? '');
            $v = (string) ($row['vaule_of_variable'] ?? '');
            if ($k === '' && $v === '') {
                continue;
            }
            echo '<div class="rounded-xl border border-slate-100 bg-slate-50/80 px-2.5 py-2 text-center">';
            echo '<div class="truncate text-[10px] font-semibold text-slate-400">' . esc_html($k) . '</div>';
            echo '<div class="mt-0.5 truncate text-[11.5px] font-extrabold text-slate-800">' . esc_html($v) . '</div></div>';
            $n++;
        }
        echo '</div></div>';
    }

    private static function idGrid(int $id, string $sku = ''): void
    {
        $rows = [
            'product_id'    => __('شناسه فنی', 'erfansanat-pro'),
            'gs1_id'        => __('GS1', 'erfansanat-pro'),
            'national_code' => __('شناسه ملی', 'erfansanat-pro'),
            'hs_id'         => __('HS', 'erfansanat-pro'),
            'isic_id'       => __('ISIC', 'erfansanat-pro'),
            'cpc_id'        => __('CPC', 'erfansanat-pro'),
        ];
        $html = '';
        foreach ($rows as $key => $label) {
            $val = (string) Meta::get($id, $key);
            if ($val === '' && $key === 'product_id') {
                $val = $sku;
            }
            if ($val === '') {
                continue;
            }
            $html .= '<div class="rounded-xl border border-emerald-100 bg-white p-3.5"><span class="block text-[11px] font-bold text-slate-500">' . esc_html($label) . '</span><span dir="ltr" class="mt-1 block font-mono text-sm font-black text-slate-900">' . esc_html($val) . '</span></div>';
        }
        if ($html === '') {
            return;
        }
        echo '<div class="grid gap-3 sm:grid-cols-2">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    private static function productTabs(int $id, string $title, string $en, string $sku): void
    {
        $content = (string) get_post_field('post_content', $id);
        $specs   = Options::bool('shop.show_specs', true) ? Meta::getRepeater($id, 'product-feature2_copy') : [];
        $feats   = Options::bool('shop.show_features', true) ? Meta::getRepeater($id, 'product-feature') : [];

        echo '<section id="product-details" data-prod-tabs-container="true" class="mx-auto max-w-6xl scroll-mt-28 px-5 pb-14 lg:px-8">';
        echo '<div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">';
        echo '<div class="flex gap-2 overflow-x-auto border-b border-slate-100 bg-slate-50/70 p-3 sm:px-6">';
        echo '<button type="button" data-prod-tab-btn="desc" class="flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-extrabold bg-emerald-800 text-white shadow-sm">' . esc_html__('معرفی و کاربردها', 'erfansanat-pro') . '</button>';
        echo '<button type="button" data-prod-tab-btn="specs" class="flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-extrabold text-slate-600 hover:bg-emerald-100/60 hover:text-emerald-900">' . esc_html__('مشخصات فنی و شناسه‌ها', 'erfansanat-pro') . '</button>';
        echo '<button type="button" data-prod-tab-btn="reviews" class="flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-extrabold text-slate-600 hover:bg-emerald-100/60 hover:text-emerald-900">' . esc_html__('نظرات کاربران', 'erfansanat-pro') . '</button>';
        echo '</div><div class="p-6 sm:p-8 lg:p-10">';

        echo '<div data-prod-tab-panel="desc" class="block">';
        echo '<div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-xl font-extrabold text-slate-900">' . esc_html($title) . '</h2>';
        if ($en !== '') {
            echo '<span dir="ltr" class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-bold text-slate-500">' . esc_html($en) . '</span>';
        }
        echo '</div>';
        echo '<div class="mt-4 space-y-4 text-[14.5px] leading-9 text-slate-600">';
        if (trim($content) !== '') {
            echo apply_filters('the_content', $content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</div>';
        if ($feats !== []) {
            echo '<div class="mt-6 grid gap-3 sm:grid-cols-2">';
            foreach ($feats as $row) {
                $text = (string) ($row['add-new-feature'] ?? '');
                if ($text === '') {
                    continue;
                }
                echo '<div class="flex items-start gap-2.5 rounded-xl border border-slate-200/60 bg-white px-3.5 py-2.5 text-[13px] font-semibold text-slate-700">' . esc_html($text) . '</div>';
            }
            echo '</div>';
        }
        if (Options::bool('shop.show_usage', true)) {
            $usage = Meta::getRepeater($id, 'usage_product');
            $terms = Meta::toIdArray(Meta::get($id, 'usage_countr', 'post', []));
            if ($usage !== [] || $terms !== []) {
                echo '<div class="mt-6 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-6"><h3 class="mb-4 text-base font-extrabold text-slate-900">' . esc_html__('کاربردهای اصلی', 'erfansanat-pro') . '</h3><div class="flex flex-wrap gap-2">';
                foreach ($terms as $termId) {
                    $term = get_term($termId, 'project_type');
                    if (!$term instanceof \WP_Term) {
                        continue;
                    }
                    $link = get_term_link($term);
                    echo '<a class="rounded-xl border border-emerald-200/80 bg-white px-3.5 py-2 text-xs font-bold text-emerald-950" href="' . esc_url(is_wp_error($link) ? '' : (string) $link) . '">' . esc_html($term->name) . '</a>';
                }
                foreach ($usage as $row) {
                    $text = (string) ($row['add-new-usage'] ?? '');
                    if ($text === '') {
                        continue;
                    }
                    echo '<span class="rounded-xl border border-emerald-200/80 bg-white px-3.5 py-2 text-xs font-bold text-emerald-950">' . esc_html($text) . '</span>';
                }
                echo '</div></div>';
            }
        }
        echo '</div>';

        echo '<div data-prod-tab-panel="specs" class="hidden">';
        if ($specs !== []) {
            echo '<div class="overflow-hidden rounded-2xl border border-slate-200">';
            $i = 0;
            foreach ($specs as $row) {
                $k = (string) ($row['add-new-feature'] ?? '');
                $v = (string) ($row['vaule_of_variable'] ?? '');
                if ($k === '' && $v === '') {
                    continue;
                }
                self::specRow($k, $v, $i);
                $i++;
            }
            echo '</div>';
        }
        echo '<div class="mt-8">';
        self::idGrid($id, $sku);
        echo '</div></div>';

        echo '<div data-prod-tab-panel="reviews" class="hidden">';
        self::reviewList($id);
        self::reviewForm($id);
        echo '</div>';

        echo '</div></div></section>';
    }

    private static function specRow(string $label, string $value, int $i): void
    {
        $bg = $i % 2 === 0 ? 'bg-slate-50/70' : 'bg-white';
        echo '<div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4 ' . $bg . ' border-b border-slate-100">';
        echo '<div class="text-xs font-bold text-slate-500">' . esc_html($label) . '</div>';
        echo '<div class="text-sm font-extrabold text-slate-900 sm:col-span-2">' . esc_html($value) . '</div></div>';
    }

    private static function reviewList(int $id): void
    {
        $comments = get_comments([
            'post_id' => $id,
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => 20,
        ]);
        if (!is_array($comments) || $comments === []) {
            $comments = get_comments([
                'post_id' => $id,
                'status'  => 'approve',
                'number'  => 20,
            ]);
        }
        if (!is_array($comments) || $comments === []) {
            return;
        }

        echo '<div data-reviews-list="true" class="mb-6 space-y-3">';
        foreach ($comments as $comment) {
            if (!$comment instanceof \WP_Comment) {
                continue;
            }
            $rating = (int) get_comment_meta((int) $comment->comment_ID, 'rating', true);
            echo '<div class="rounded-2xl border border-slate-200/80 bg-white p-4">';
            echo '<div class="flex items-center justify-between gap-3">';
            echo '<div class="text-sm font-black text-slate-900">' . esc_html($comment->comment_author) . '</div>';
            if ($rating > 0) {
                echo '<div class="text-[11px] font-extrabold text-amber-600">' . esc_html(Storefront::fa((string) $rating) . ' / ۵') . '</div>';
            }
            echo '</div>';
            echo '<p class="mt-2 text-[13px] leading-7 text-slate-600">' . esc_html(wp_strip_all_tags((string) $comment->comment_content)) . '</p>';
            echo '</div>';
        }
        echo '</div>';
    }

    private static function reviewForm(int $id): void
    {
        $nonce = wp_create_nonce('esp_front');
        echo '<form data-review-form="true" method="post" class="rounded-3xl border border-emerald-200/80 bg-emerald-50/35 p-5 sm:p-6">';
        echo '<input type="hidden" name="action" value="esp_review" />';
        echo '<input type="hidden" name="nonce" value="' . esc_attr($nonce) . '" />';
        echo '<input type="hidden" name="post_id" value="' . esc_attr((string) $id) . '" />';
        echo '<input type="text" name="website" class="esp-hp" tabindex="-1" autocomplete="off" aria-hidden="true" />';
        echo '<p data-review-success="true" class="mb-3 hidden rounded-xl bg-emerald-100 px-3 py-2 text-xs font-extrabold text-emerald-900">' . esc_html__('دیدگاه شما ثبت شد و پس از بررسی نمایش داده می‌شود.', 'erfansanat-pro') . '</p>';
        echo '<h3 class="text-base font-black text-slate-900">' . esc_html__('ثبت نظر و امتیاز شما', 'erfansanat-pro') . '</h3>';
        echo '<input type="hidden" data-review-rating-input="true" name="rating" value="5" />';
        echo '<div class="mt-4 space-y-3">';
        echo '<div><label for="esp-review-name" class="mb-1 block text-xs font-extrabold text-slate-700">' . esc_html__('نام و نام خانوادگی', 'erfansanat-pro') . ' *</label>';
        echo '<input type="text" required name="author" id="esp-review-name" data-review-name="true" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold" /></div>';
        echo '<div><label class="mb-1 block text-xs font-extrabold text-slate-700">' . esc_html__('مجموعه یا شهر', 'erfansanat-pro') . '</label>';
        echo '<input type="text" name="org" data-review-org="true" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold" /></div>';
        echo '<div><label for="esp-review-comment" class="mb-1 block text-xs font-extrabold text-slate-700">' . esc_html__('متن دیدگاه شما', 'erfansanat-pro') . ' *</label>';
        echo '<textarea required name="comment" id="esp-review-comment" data-review-comment="true" rows="3" class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-xs"></textarea></div>';
        echo '<button type="submit" class="inline-flex w-full items-center justify-center rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-3.5 text-sm font-black text-white">' . esc_html__('ثبت نظر و امتیاز', 'erfansanat-pro') . '</button>';
        echo '</div></form>';
    }

    private static function faqSection(int $id, string $title): void
    {
        $faq = Meta::getRepeater($id, 'faq');
        if ($faq === []) {
            return;
        }
        echo '<section class="mx-auto max-w-4xl px-5 pb-14 lg:px-8"><div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">';
        echo '<h2 class="text-lg font-extrabold text-slate-900">' . esc_html(sprintf(__('سوالات متداول درباره %s', 'erfansanat-pro'), $title)) . '</h2>';
        echo '<div data-faq-list="true" class="mt-6 divide-y divide-slate-100">';
        $i = 0;
        foreach ($faq as $row) {
            $q = (string) ($row['name_question'] ?? '');
            $a = (string) ($row['answer_question'] ?? '');
            if ($q === '') {
                continue;
            }
            echo '<div class="py-3.5 first:pt-0 last:pb-0">';
            echo '<button type="button" data-faq-toggle="' . esc_attr((string) $i) . '" class="flex w-full items-center justify-between gap-4 py-2 text-right">';
            echo '<span class="text-sm font-extrabold text-slate-800">' . esc_html($q) . '</span>';
            echo '<span data-faq-icon="' . esc_attr((string) $i) . '" class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700">+</span>';
            echo '</button>';
            echo '<div data-faq-body="' . esc_attr((string) $i) . '" class="' . ($i === 0 ? 'block' : 'hidden') . ' pt-2 pb-1"><p class="text-[13.5px] leading-7 text-slate-600">' . wp_kses_post($a) . '</p></div></div>';
            $i++;
        }
        echo '</div></div></section>';
    }

    private static function relatedProjects(int $id, string $title): void
    {
        if (!Options::bool('shop.show_related_projects', true)) {
            return;
        }
        $ids = Meta::toIdArray(Meta::get($id, 'project-ids', 'post', []));
        if ($ids === []) {
            return;
        }
        $limit = max(1, Options::int('shop.related_projects_count', 4));
        echo '<section class="mx-auto max-w-6xl px-5 pb-14 lg:px-8">';
        echo '<h2 class="mb-7 text-2xl font-extrabold text-slate-900">' . esc_html(sprintf(__('پروژه‌های اجراشده با %s', 'erfansanat-pro'), $title)) . '</h2>';
        echo '<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">';
        $shown = 0;
        foreach ($ids as $pid) {
            if ($shown >= $limit) {
                break;
            }
            $item = get_post($pid);
            if (!$item instanceof \WP_Post || $item->post_status !== 'publish') {
                continue;
            }
            get_template_part('template-parts/card', 'project', ['id' => $pid]);
            $shown++;
        }
        echo '</div></section>';
    }

    private static function relatedProducts(int $id): void
    {
        if (!function_exists('wc_get_related_products')) {
            return;
        }
        $ids = wc_get_related_products($id, max(1, Options::int('shop.related_count', 4)));
        if ($ids === []) {
            return;
        }
        echo '<section class="border-t border-slate-200/80 bg-white py-14"><div class="mx-auto max-w-6xl px-5 lg:px-8">';
        echo '<h2 class="mb-8 text-2xl font-extrabold text-slate-900">' . esc_html(Options::string('shop.related_title', __('محصولات مشابه و مکمل', 'erfansanat-pro'))) . '</h2>';
        echo '<div class="grid gap-6 md:grid-cols-3">';
        foreach ($ids as $pid) {
            get_template_part('template-parts/card', 'product', ['id' => (int) $pid]);
        }
        echo '</div></div></section>';
    }

    private static function usedProducts(int $id): void
    {
        if (!Options::bool('projects.show_related_products', true)) {
            return;
        }
        $ids = Meta::toIdArray(Meta::get($id, 'mortabet_mahsole_2', 'post', []));
        if ($ids === []) {
            return;
        }
        $limit = max(1, Options::int('projects.related_count', 4));
        echo '<section id="used-products" class="mx-auto max-w-6xl scroll-mt-28 px-5 pb-14 lg:px-8">';
        echo '<h2 class="mb-7 text-2xl font-extrabold text-slate-900">' . esc_html(Options::string('projects.related_title', __('محصولات و تجهیزات استفاده‌شده', 'erfansanat-pro'))) . '</h2>';
        echo '<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">';
        $shown = 0;
        foreach ($ids as $pid) {
            if ($shown >= $limit) {
                break;
            }
            $item = get_post($pid);
            if (!$item instanceof \WP_Post || $item->post_status !== 'publish') {
                continue;
            }
            get_template_part('template-parts/card', 'product', ['id' => $pid]);
            $shown++;
        }
        echo '</div></section>';
    }

    private static function otherProjects(int $id, int $typeId): void
    {
        $args = [
            'post_type'              => 'projects',
            'post_status'            => 'publish',
            'posts_per_page'         => 3,
            'post__not_in'           => [$id],
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
        ];
        if ($typeId > 0) {
            $args['tax_query'] = [
                [
                    'taxonomy' => 'project_type',
                    'field'    => 'term_id',
                    'terms'    => $typeId,
                ],
            ];
        }
        $q = new \WP_Query($args);
        if (!$q->have_posts()) {
            wp_reset_postdata();

            return;
        }
        echo '<section class="border-t border-slate-200/80 bg-white py-14"><div class="mx-auto max-w-6xl px-5 lg:px-8">';
        echo '<h2 class="mb-8 text-2xl font-extrabold text-slate-900">' . esc_html__('سایر پروژه‌های شاخص', 'erfansanat-pro') . '</h2>';
        echo '<div class="grid gap-6 md:grid-cols-3">';
        foreach ($q->posts as $item) {
            if ($item instanceof \WP_Post) {
                get_template_part('template-parts/card', 'project', ['id' => (int) $item->ID]);
            }
        }
        echo '</div></div></section>';
        wp_reset_postdata();
    }

    private static function mobileBar(string $inquiry): void
    {
        $id = (int) get_the_ID();
        $purchase = $id > 0 && Commerce::isPurchase($id);
        $sticky = Options::bool('shop.sticky_cart', false);
        $class  = 'fixed inset-x-0 bottom-0 z-40 flex items-center justify-between gap-3 border-t border-emerald-100 bg-white/95 px-4 py-3';
        if (!$sticky) {
            $class .= ' lg:hidden';
        }
        echo '<div class="' . esc_attr($class) . '">';
        if ($purchase) {
            echo '<div class="text-sm font-black text-emerald-800">' . esc_html__('خرید آنلاین', 'erfansanat-pro') . '</div>';
            echo '<a href="#esp-product-cart" class="inline-flex items-center rounded-xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-2.5 text-xs font-black text-white">' . esc_html__('افزودن به سبد', 'erfansanat-pro') . '</a>';
        } else {
            echo '<div class="text-sm font-black text-emerald-800">' . esc_html(Options::string('shop.inquiry_text', __('استعلام قیمت روز', 'erfansanat-pro'))) . '</div>';
            echo '<a href="' . esc_url($inquiry) . '" class="inline-flex items-center rounded-xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-5 py-2.5 text-xs font-black text-white">' . esc_html__('درخواست پیش‌فاکتور', 'erfansanat-pro') . '</a>';
        }
        echo '</div>';
    }

    private static function statCell(string $label, string $value): void
    {
        echo '<div class="rounded-xl border border-slate-100 bg-slate-50/80 px-1.5 py-2 sm:px-2.5 text-center">';
        echo '<div class="truncate text-[9.5px] font-semibold text-slate-400">' . esc_html($label) . '</div>';
        echo '<div class="mt-0.5 truncate text-[11px] font-extrabold text-slate-800">' . esc_html($value) . '</div></div>';
    }

    /**
     * @return array{urls: array<int, string>, ids: array<int, int>}
     */
    private static function productImages(int $id, mixed $product): array
    {
        $ids = [];
        if ($product instanceof \WC_Product) {
            $main = (int) $product->get_image_id();
            if ($main > 0) {
                $ids[] = $main;
            }
            foreach ($product->get_gallery_image_ids() as $gid) {
                $ids[] = (int) $gid;
            }
        }
        foreach (Meta::toIdArray(Meta::get($id, 'galerry_produ')) as $gid) {
            $ids[] = $gid;
        }
        $ids  = array_values(array_unique(array_filter($ids)));
        $urls = [];
        $kept = [];
        foreach ($ids as $imgId) {
            $src = self::imageUrl($imgId, 'esp-product-gallery');
            if ($src !== '') {
                $urls[] = $src;
                $kept[] = $imgId;
            }
        }

        return ['urls' => $urls, 'ids' => $kept];
    }

    private static function imageUrl(int $id, string $size): string
    {
        foreach ([$size, 'large', 'full'] as $try) {
            $src = wp_get_attachment_image_url($id, $try);
            if (is_string($src) && $src !== '') {
                return $src;
            }
        }

        return '';
    }

    private static function inquiryUrl(int $id): string
    {
        return Commerce::inquiryUrl($id);
    }

    private static function telHref(string $phone): string
    {
        $en = strtr($phone, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $digits = preg_replace('/\D+/', '', $en);

        return 'tel:' . (is_string($digits) && $digits !== '' ? $digits : $phone);
    }
}
