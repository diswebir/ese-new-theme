<?php
/**
 * WooCommerce Archive Product Template (Shop & Categories).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

// Determine current archive context
$isTaxCategory = is_tax('product_cat');
$currentTerm   = $isTaxCategory ? get_queried_object() : null;
$currentTermId = $currentTerm ? $currentTerm->term_id : 0;

$pageTitle = '';
$pageDesc  = '';

if ($isTaxCategory && $currentTerm) {
    $pageTitle = single_term_title('', false);
    $pageDesc  = term_description();
} elseif (is_shop()) {
    $pageTitle = woocommerce_page_title(false);
    $pageDesc  = the_archive_description('', false) ?: 'مجموعه تخصصی و دانش‌بنیان تجهیزات نورپردازی شهری، المان‌های معماری و سیستم‌های هوشمند کنترل نور';
} else {
    $pageTitle = get_the_archive_title();
    $pageDesc  = get_the_archive_description();
}

if (empty($pageTitle)) {
    $pageTitle = es_opt('shop_archive_title', 'فروشگاه محصولات نورپردازی شهری و صنعتی');
}
if (empty($pageDesc)) {
    $pageDesc = es_opt('shop_archive_desc', 'تولیدکننده انواع پوینت لایت، ریسه‌های نوری، والواشر و المان‌های شهری با گارانتی تعویض و خدمات مهندسی.');
}

// Category Thumbnail (supports native WooCommerce thumbnail_id and custom thumbnail meta)
$bannerImgUrl = '';
if ($isTaxCategory && $currentTermId) {
    $thumbId = get_term_meta($currentTermId, 'thumbnail_id', true);
    if (empty($thumbId)) {
        $thumbId = get_term_meta($currentTermId, 'thumbnail', true);
    }
    if (!empty($thumbId)) {
        if (is_numeric($thumbId)) {
            $bannerImgUrl = wp_get_attachment_image_url((int) $thumbId, 'full');
        } elseif (is_string($thumbId)) {
            $bannerImgUrl = $thumbId;
        }
    }
}

// Get all product categories for sidebar filter
$allCategories = get_terms([
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
]);
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner & Breadcrumbs -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-200/50 blur-[110px]"></div>
            <div class="absolute -left-28 bottom-10 h-72 w-72 rounded-full bg-teal-100/60 blur-[110px]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <!-- Breadcrumbs -->
            <nav aria-label="مسیر صفحه" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    صفحه اصلی
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">فروشگاه محصولات</a>
                </span>
                <?php if ($isTaxCategory && $currentTerm) : ?>
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php echo esc_html($pageTitle); ?></span>
                    </span>
                <?php endif; ?>
            </nav>

            <div class="mt-8 flex flex-col-reverse justify-between gap-6 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl lg:text-4xl">
                        <?php echo esc_html($pageTitle); ?>
                    </h1>
                    <p class="mt-2 text-xs font-bold text-slate-500 sm:text-sm lg:text-base">
                        <?php echo $isTaxCategory ? 'مجموعه تخصصی و دانش‌بنیان تجهیزات نورپردازی و المان‌های شهری' : 'فروشگاه تخصصی محصولات و ادوات نورپردازی شهری و صنعتی'; ?>
                    </p>
                </div>

                <?php if (!empty($bannerImgUrl)) : ?>
                    <div class="shrink-0 self-center md:self-auto">
                        <div class="ese-cat-hero-card group">
                            <img src="<?php echo esc_url($bannerImgUrl); ?>" 
                                 alt="<?php echo esc_attr($pageTitle); ?>" 
                                 loading="eager" />
                            <div class="pointer-events-none absolute inset-0 rounded-2xl ring-1 ring-inset ring-black/5"></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Section 2: Archive & Product Grid -->
    <section id="archive" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 lg:px-8 lg:py-16" data-products-archive="true">
        <div class="grid items-start gap-8 lg:grid-cols-12">

            <!-- Sidebar Filters -->
            <aside aria-label="فیلتر و دسته‌بندی محصولات" class="hidden lg:col-span-4 lg:block xl:col-span-3">
                <div class="sticky top-28 space-y-5 rounded-[1.75rem] border border-slate-200/90 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5" aria-hidden="true"><path d="M10 5H3"></path><path d="M12 19H3"></path><path d="M14 3v4"></path><path d="M16 17v4"></path><path d="M21 12h-9"></path><path d="M21 19h-5"></path><path d="M21 5h-7"></path><path d="M8 10v4"></path><path d="M8 12H3"></path></svg>
                            </span>
                            <div>
                                <h2 class="text-[14.5px] font-black text-slate-900">فیلترهای هوشمند</h2>
                                <p class="text-[11.5px] font-semibold text-slate-500">
                                    <span data-product-count="true"><?php echo (int) $GLOBALS['wp_query']->found_posts; ?></span> محصول موجود
                                </p>
                            </div>
                        </div>
                        <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-bold text-slate-600 transition-colors hover:bg-rose-50 hover:text-rose-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                            <span>بازنشانی</span>
                        </a>
                    </div>

                    <!-- Search Box -->
                    <div>
                        <label for="product-sidebar-search" class="mb-2 block text-[12px] font-extrabold text-slate-700">جستجو در نام یا کد محصول</label>
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                            <input type="hidden" name="post_type" value="product" />
                            <input type="text" id="product-sidebar-search" name="s" value="<?php echo get_search_query(); ?>" placeholder="مثلاً: ریسه، پوینت لایت..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </form>
                    </div>

                    <!-- Categories Filter List -->
                    <?php if (!empty($allCategories) && !is_wp_error($allCategories)) : ?>
                        <div class="space-y-2 border-t border-slate-100 pt-4">
                            <span class="block text-[12px] font-extrabold text-slate-700 mb-2">دسته‌بندی‌های محصولات</span>
                            <div class="space-y-1 max-h-80 overflow-y-auto no-scrollbar">
                                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo (!$isTaxCategory) ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                    <span>همه محصولات</span>
                                    <span class="text-[11px] text-slate-400"><?php echo wp_count_posts('product')->publish; ?></span>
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
            </aside>

            <!-- Main Product Grid & Content -->
            <div class="lg:col-span-8 xl:col-span-9 space-y-10">

                <?php if (have_posts()) : ?>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3">
                        <?php
                        while (have_posts()) :
                            the_post();
                            get_template_part('template-parts/cards/card-product');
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
                            'screen_reader_text' => __('صفحه‌بندی محصولات', 'erfansanat'),
                        ]);
                        ?>
                    </div>

                <?php else : ?>
                    <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mx-auto h-12 w-12 text-slate-300"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <h2 class="mt-4 text-base font-extrabold text-slate-800">محصولی در این بخش یافت نشد</h2>
                        <p class="mt-1 text-xs text-slate-500">لطفاً فیلترهای جستجو را تغییر دهید یا به صفحه اصلی فروشگاه بازگردید.</p>
                        <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800">
                            بازگشت به همه محصولات
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Category SEO Description / Technical Guide (Collapsible & SEO-Friendly) -->
                <?php if (!empty($pageDesc)) : ?>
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
                            <?php if (!empty($bannerImgUrl)) : ?>
                                <div class="shrink-0 self-end sm:self-auto">
                                    <img src="<?php echo esc_url($bannerImgUrl); ?>" alt="<?php echo esc_attr($pageTitle); ?>" class="h-12 w-12 rounded-2xl border border-emerald-100 object-cover shadow-xs sm:h-14 sm:w-14" />
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Full SEO Content Container with Smooth Expand/Collapse -->
                        <div class="relative">
                            <div class="es-cat-desc-wrapper relative overflow-hidden transition-[max-height] duration-500 ease-in-out" style="max-height: 240px;">
                                <div class="es-cat-desc-content space-y-4 text-sm leading-8 text-slate-700 sm:text-[15px] sm:leading-8">
                                    <?php echo wp_kses_post($pageDesc); ?>
                                </div>
                                <!-- Bottom fade out overlay for collapsed preview -->
                                <div class="es-cat-desc-fade pointer-events-none absolute bottom-0 inset-x-0 h-28 bg-gradient-to-t from-white via-white/85 to-transparent transition-opacity duration-300"></div>
                            </div>

                            <!-- Read More / Read Less Toggle Button -->
                            <div class="es-cat-desc-btn-wrap mt-5 pt-3 text-center border-t border-slate-100">
                                <button type="button" class="es-cat-desc-toggle inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-6 py-2.5 text-xs font-extrabold text-emerald-800 transition-all hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 active:scale-95" aria-expanded="false">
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
                if ($isTaxCategory && $currentTermId) {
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

                // Default fallback FAQs for category if none configured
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

                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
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
                                <button type="button" class="flex w-full items-center justify-between gap-4 py-2 text-right cursor-pointer es-cat-faq-btn">
                                    <span class="text-sm font-extrabold text-slate-800"><?php echo esc_html($faq['q']); ?></span>
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg transition-all <?php echo $isFirst ? 'bg-emerald-800 text-white rotate-45' : 'bg-emerald-50 text-emerald-700'; ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                                    </span>
                                </button>
                                <div class="<?php echo $isFirst ? 'block' : 'hidden'; ?> pt-2 pb-1 es-cat-faq-body">
                                    <p class="text-[13.5px] leading-7 text-slate-600">
                                        <?php echo esc_html($faq['a']); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </section>

</main>

<style>
.es-cat-desc-content img {
    max-width: 100% !important;
    height: auto !important;
    border-radius: 1rem;
    margin: 1.25rem auto;
    display: block;
    box-shadow: 0 4px 20px -4px rgba(0,0,0,0.06);
}
.es-cat-desc-content h2,
.es-cat-desc-content h3 {
    font-weight: 900;
    color: #0f172a;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
}
.es-cat-desc-content h2 { font-size: 1.15rem; }
.es-cat-desc-content h3 { font-size: 1.05rem; }
.es-cat-desc-content p {
    margin-bottom: 0.85rem;
    color: #334155;
    line-height: 2;
}
.es-cat-desc-content ul,
.es-cat-desc-content ol {
    margin: 0.85rem 1.25rem 0.85rem 0;
    list-style-type: disc;
    color: #334155;
}
.es-cat-desc-content ol { list-style-type: decimal; }
.es-cat-desc-content li {
    margin-bottom: 0.4rem;
    line-height: 1.85;
}
.es-cat-desc-content a {
    color: #047857;
    font-weight: 700;
    text-decoration: underline;
    text-underline-offset: 4px;
}
.es-cat-desc-content a:hover {
    color: #065f46;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // FAQ Accordion Handler
    const faqBtns = document.querySelectorAll('.es-cat-faq-btn');
    faqBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const item = this.closest('.es-cat-faq-item');
            const body = item.querySelector('.es-cat-faq-body');
            const icon = this.querySelector('span:last-child');
            
            const isHidden = body.classList.contains('hidden');
            if (isHidden) {
                body.classList.remove('hidden');
                body.classList.add('block');
                icon.classList.remove('bg-emerald-50', 'text-emerald-700');
                icon.classList.add('bg-emerald-800', 'text-white', 'rotate-45');
            } else {
                body.classList.add('hidden');
                body.classList.remove('block');
                icon.classList.add('bg-emerald-50', 'text-emerald-700');
                icon.classList.remove('bg-emerald-800', 'text-white', 'rotate-45');
            }
        });
    });

    // Category Description Read More / Read Less Toggle
    const descCard = document.querySelector('.es-cat-description-card');
    if (descCard) {
        const wrapper = descCard.querySelector('.es-cat-desc-wrapper');
        const content = descCard.querySelector('.es-cat-desc-content');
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
                        if (toggleText) toggleText.textContent = 'بستن و نمایش کمتر';
                        if (toggleIcon) toggleIcon.classList.add('rotate-180');
                        toggleBtn.setAttribute('aria-expanded', 'true');
                    } else {
                        wrapper.style.maxHeight = COLLAPSED_HEIGHT + 'px';
                        if (fade) fade.style.opacity = '1';
                        if (toggleText) toggleText.textContent = 'مشاهده بیشتر و مطالعه راهنما';
                        if (toggleIcon) toggleIcon.classList.remove('rotate-180');
                        toggleBtn.setAttribute('aria-expanded', 'false');
                        descCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }
        }
    }
});
</script>

<?php
get_footer();
