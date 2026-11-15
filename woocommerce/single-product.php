<?php
/**
 * Single Product Template.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

while (have_posts()) :
    the_post();

    $productId    = get_the_ID();
    $product      = function_exists('wc_get_product') ? wc_get_product($productId) : null;
    $englishTitle = get_post_meta($productId, 'english_titl', true);
    $subtitle     = get_post_meta($productId, 'zireonvan', true);
    $beforeSale   = get_post_meta($productId, 'before-sale-c', true);

    // Categories for breadcrumb
    $terms = get_the_terms($productId, 'product_cat');
    $primaryCat = (!empty($terms) && !is_wp_error($terms)) ? $terms[0] : null;

    // Usages
    $rawUsages = get_post_meta($productId, 'usage_product', true);
    $usages    = [];
    if (!empty($rawUsages)) {
        $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawUsages);
        if (is_array($decoded)) {
            foreach ($decoded as $u) {
                if (is_string($u) && !empty(trim($u))) {
                    $usages[] = trim($u);
                } elseif (is_array($u)) {
                    $val = $u['name_karbord'] ?? ($u['usage'] ?? ($u['title'] ?? ''));
                    if (!empty($val)) $usages[] = trim($val);
                }
            }
        }
    }
    if (empty($usages)) {
        $usages = ['آذین‌بندی درختان و بلوارها', 'نورپردازی پل‌ها و تقاطع‌ها', 'تونل‌های نوری و سازه‌های شهری'];
    }
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner & Breadcrumbs -->
    <section class="relative overflow-hidden border-b border-emerald-100 bg-[#f6f8f7] pb-10 pt-28 lg:pb-12 lg:pt-34">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(900px 420px at 80% 0%, rgba(0,177,64,0.09), transparent 62%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-45"></div>
            <div class="absolute -left-24 top-10 h-64 w-64 rounded-full bg-emerald-200/40 blur-[100px]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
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
                <?php if ($primaryCat) : ?>
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        <a href="<?php echo esc_url(get_term_link($primaryCat)); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700"><?php echo esc_html($primaryCat->name); ?></a>
                    </span>
                <?php endif; ?>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php the_title(); ?></span>
                </span>
            </nav>

            <div class="pt-6">
                <?php if ($primaryCat) : ?>
                    <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-1.5 text-[12px] font-extrabold text-emerald-800 shadow-2xs">
                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                        <span><?php echo esc_html($primaryCat->name); ?></span>
                    </div>
                <?php endif; ?>
                <h1 class="text-[2rem] font-black leading-[1.3] tracking-[-0.015em] text-slate-950 sm:text-[2.5rem] lg:text-[2.9rem] lg:leading-[1.24]">
                    <?php the_title(); ?>
                </h1>
                <?php if (!empty($subtitle)) : ?>
                    <p class="mt-4 max-w-3xl border-r-2 border-emerald-500/60 pr-4 text-[14.5px] font-medium leading-8 text-slate-600 lg:text-[15.5px]">
                        <?php echo esc_html($subtitle); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Section 2: Product Presentation (Gallery & Summary) -->
    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
        <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="space-y-4 lg:col-span-7">
                <?php get_template_part('template-parts/product/gallery'); ?>
            </div>
            <?php get_template_part('template-parts/product/summary'); ?>
        </div>
    </section>

    <!-- Section 3: Product Details & Specifications Tabs -->
    <section id="product-details" data-prod-tabs-container="true" class="mx-auto max-w-6xl scroll-mt-28 px-5 pb-14 lg:px-8">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
            <!-- Tabs Navigation -->
            <div class="flex gap-2 overflow-x-auto no-scrollbar border-b border-slate-100 bg-slate-50/70 p-3 sm:flex-wrap sm:px-6">
                <button type="button" data-prod-tab-btn="desc" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap bg-emerald-800 text-white shadow-sm" data-tab-target="desc">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg>
                    <span>معرفی و کاربردها</span>
                </button>
                <button type="button" data-prod-tab-btn="specs" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-600 hover:bg-emerald-100/60 hover:text-emerald-900" data-tab-target="specs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>
                    <span><?php echo esc_html(es_opt('specs_tab_title', 'مشخصات فنی و شناسه‌ها')); ?></span>
                </button>
                <button type="button" data-prod-tab-btn="reviews" class="es-pdp-tab-btn flex shrink-0 items-center gap-2 rounded-2xl px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-600 hover:bg-emerald-100/60 hover:text-emerald-900" data-tab-target="reviews">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"></path></svg>
                    <span>نظرات کاربران</span>
                </button>
            </div>

            <!-- Tabs Panels -->
            <div class="p-6 sm:p-8 lg:p-10">
                <!-- Panel 1: Description & Usages -->
                <div id="tab-panel-desc" data-prod-tab-panel="desc" class="es-tab-panel block">
                    <div class="grid gap-10 lg:grid-cols-12">
                        <div class="space-y-6 lg:col-span-7">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-xl font-extrabold text-slate-900">معرفی تخصصی <?php the_title(); ?></h2>
                                    <?php if (!empty($englishTitle)) : ?>
                                        <span dir="ltr" class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-bold text-slate-500"><?php echo esc_html($englishTitle); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-4 space-y-4 text-[14.5px] leading-9 text-slate-600">
                                    <?php
                                    $content = get_the_content();
                                    if (!empty(trim($content))) {
                                        the_content();
                                    } else {
                                        echo '<p>تولید شده با بالاترین استانداردهای صنعتی و متریال ضد ضربه و ضد آب، مناسب برای پروژه‌های نورپردازی شهری و آذین‌بندی میادین و بلوارها.</p>';
                                    }
                                    ?>
                                </div>
                            </div>

                            <?php if (!empty($beforeSale)) : ?>
                                <div class="rounded-2xl border border-amber-200/90 bg-amber-50/70 p-5">
                                    <div class="flex items-center gap-2 text-xs font-black text-amber-950">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-amber-600" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                                        <span>راهنما و نکات قبل از ثبت سفارش:</span>
                                    </div>
                                    <p class="mt-1.5 text-[12.5px] leading-7 text-amber-900/90">
                                        <?php echo esc_html($beforeSale); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-6 lg:col-span-5">
                            <!-- Usages -->
                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-6">
                                <h3 class="mb-4 flex items-center gap-2 text-base font-extrabold text-slate-900">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"></path><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"></path><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"></path></svg>
                                    <span>کاربردهای اصلی در پروژه‌ها</span>
                                </h3>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($usages as $usage) : ?>
                                        <span class="rounded-xl border border-emerald-200/80 bg-white px-3.5 py-2 text-xs font-bold text-emerald-950 shadow-2xs">
                                            <?php echo esc_html($usage); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel 2: Specifications Table -->
                <div id="tab-panel-specs" data-prod-tab-panel="specs" class="es-tab-panel hidden">
                    <?php get_template_part('template-parts/product/specs-table'); ?>
                </div>

                <!-- Panel 3: Reviews -->
                <div id="tab-panel-reviews" data-prod-tab-panel="reviews" class="es-tab-panel hidden">
                    <div class="space-y-6">
                        <h3 class="text-lg font-black text-slate-900">دیدگاه‌ها و نظرات کاربران</h3>
                        <?php
                        if (comments_open() || get_comments_number()) {
                            comments_template();
                        } else {
                            echo '<p class="text-xs text-slate-500">ارسال دیدگاه برای این محصول غیرفعال است یا تا کنون نظری ثبت نشده است.</p>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Tab Switching Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabBtns = document.querySelectorAll('.es-pdp-tab-btn');
        const panels  = document.querySelectorAll('.es-tab-panel');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const target = this.dataset.tabTarget;

                tabBtns.forEach(b => {
                    b.classList.remove('bg-emerald-800', 'text-white', 'shadow-sm');
                    b.classList.add('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');
                });
                this.classList.add('bg-emerald-800', 'text-white', 'shadow-sm');
                this.classList.remove('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');

                panels.forEach(p => {
                    p.classList.add('hidden');
                    p.classList.remove('block');
                });
                const activePanel = document.getElementById('tab-panel-' + target);
                if (activePanel) {
                    activePanel.classList.remove('hidden');
                    activePanel.classList.add('block');
                }
            });
        });
    });
    </script>

    <!-- Section 4: Related Projects -->
    <?php
    $relatedProjectIds = get_post_meta($productId, 'mortabet_mahsole_2', true);
    $projQueryArgs = [
        'post_type'      => 'projects',
        'posts_per_page' => 3,
        'post_status'    => 'publish',
    ];
    if (!empty($relatedProjectIds)) {
        $projIds = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($relatedProjectIds);
        if (is_array($projIds) && !empty($projIds)) {
            $projQueryArgs['post__in'] = $projIds;
            $projQueryArgs['orderby'] = 'post__in';
        }
    }
    $projectsQuery = new \WP_Query($projQueryArgs);

    if ($projectsQuery->have_posts()) :
    ?>
        <section class="mx-auto max-w-6xl px-5 pb-14 lg:px-8">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl">
                        پروژه‌های اجراشده با <?php the_title(); ?>
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">نمونه پروژه‌های اجرا شده در شهرداری‌ها و سازمان‌های سراسر کشور</p>
                </div>
                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center gap-1.5 text-xs font-black text-emerald-700 transition-colors hover:text-emerald-800">
                    <span>مشاهده تمام پروژه‌ها</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                </a>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                while ($projectsQuery->have_posts()) :
                    $projectsQuery->the_post();
                    get_template_part('template-parts/cards/card-project');
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Section 5: FAQ Accordion -->
    <?php get_template_part('template-parts/product/faq'); ?>

    <!-- Section 6: Related Products -->
    <?php
    $relCatIds = wp_get_post_terms($productId, 'product_cat', ['fields' => 'ids']);
    $relArgs = [
        'post_type'      => 'product',
        'posts_per_page' => 3,
        'post__not_in'   => [$productId],
        'post_status'    => 'publish',
    ];
    if (!empty($relCatIds) && !is_wp_error($relCatIds)) {
        $relArgs['tax_query'] = [
            [
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $relCatIds,
            ],
        ];
    }
    $relatedProductsQuery = new \WP_Query($relArgs);

    if ($relatedProductsQuery->have_posts()) :
    ?>
        <section class="border-t border-slate-200/80 bg-white py-14">
            <div class="mx-auto max-w-6xl px-5 lg:px-8">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900 sm:text-2xl">محصولات مشابه و مکمل</h2>
                        <p class="mt-1 text-xs text-slate-500">پیشنهادات فنی مهندسی متناسب با پروژه شما</p>
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <?php
                    while ($relatedProductsQuery->have_posts()) :
                        $relatedProductsQuery->the_post();
                        get_template_part('template-parts/cards/card-product');
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php
endwhile;

get_footer();
