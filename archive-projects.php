<?php
/**
 * Projects Archive Template (CPT projects, project_type & city taxonomies).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$isTypeTax = is_tax('project_type');
$isCityTax = is_tax('city');
$currentTerm = ($isTypeTax || $isCityTax) ? get_queried_object() : null;

$pageEyebrow = function_exists('es_opt') ? es_opt('arc_prj_eyebrow', '') : '';
$pageTitle   = function_exists('es_opt') ? (es_opt('arc_prj_title', '') ?: es_opt('projects_archive_title', 'پروژه‌های نورپردازی شهری و آذین‌بندی میادین')) : 'پروژه‌های نورپردازی شهری و آذین‌بندی میادین';
$pageDesc    = function_exists('es_opt') ? (es_opt('arc_prj_desc', '') ?: es_opt('projects_archive_desc', 'کارنامه طراحی، ساخت و اجرای بیش از ۸۵۰ پروژه نورپردازی شهری، المان‌های نوری، تونل‌های کمانی و نماهای هوشمند در سراسر ایران و خاورمیانه')) : 'کارنامه طراحی، ساخت و اجرای بیش از ۸۵۰ پروژه نورپردازی شهری، المان‌های نوری، تونل‌های کمانی و نماهای هوشمند در سراسر ایران و خاورمیانه';

if ($currentTerm) {
    $pageTitle = single_term_title('', false);
    $pageDesc  = term_description() ?: "آرشیو پروژه‌های اجرا شده در حوزه {$pageTitle} توسط شرکت مهندسی عرفان صنعت اصفهان.";
}

// Fetch all project_type terms for filter
$projectTypes = get_terms([
    'taxonomy'   => 'project_type',
    'hide_empty' => true,
]);

// Fetch city terms for filter & bottom directory
$cities = get_terms([
    'taxonomy'   => 'city',
    'hide_empty' => true,
]);

$bgImage = function_exists('es_opt') ? es_opt('arc_prj_image', '') : '';
$colsOpt = function_exists('es_opt') ? es_opt('arc_prj_cols', '3') : '3';
$gridColsClass = match ((string) $colsOpt) {
    '2'     => 'lg:grid-cols-2',
    '4'     => 'lg:grid-cols-4',
    default => 'lg:grid-cols-3',
};
$totalProjectsCount = (int) $GLOBALS['wp_query']->found_posts;
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner & Breadcrumbs -->
    <section class="relative overflow-hidden bg-[#f8fafc] pb-8 pt-28 lg:pb-12 lg:pt-36 <?php echo !empty($bgImage) ? 'bg-cover bg-center text-white' : ''; ?>" <?php echo !empty($bgImage) ? 'style="background-image: linear-gradient(to bottom, rgba(15, 23, 42, 0.75), rgba(15, 23, 42, 0.9)), url(' . esc_url($bgImage) . ');"' : ''; ?>>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <?php if (empty($bgImage)) : ?>
                <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(16,185,129,0.08), transparent 60%)"></div>
                <div class="light-dot-grid absolute inset-0 opacity-40"></div>
                <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-200/40 blur-[110px]"></div>
                <div class="absolute -left-28 bottom-10 h-72 w-72 rounded-full bg-teal-100/50 blur-[110px]"></div>
            <?php else : ?>
                <div class="absolute inset-0 bg-slate-950/40"></div>
            <?php endif; ?>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- Top Row: Breadcrumbs & Project Count -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200/70 pb-5">
                <nav aria-label="مسیر صفحه" class="inline-flex max-w-full flex-wrap items-center gap-1.5 text-xs font-semibold text-slate-500">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 transition-colors hover:text-emerald-700">
                        <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>صفحه اصلی</span>
                    </a>
                    <span class="text-slate-300">/</span>
                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="transition-colors hover:text-emerald-700">پروژه‌ها</a>
                    <?php if ($currentTerm) : ?>
                        <span class="text-slate-300">/</span>
                        <span class="font-extrabold text-emerald-800"><?php echo esc_html($pageTitle); ?></span>
                    <?php endif; ?>
                </nav>

                <div class="inline-flex items-center gap-1.5 rounded-xl bg-white/80 border border-slate-200/80 px-3 py-1 text-xs font-bold text-slate-700 shadow-2xs backdrop-blur-xs">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span><?php echo (int) $totalProjectsCount; ?> پروژه فعال</span>
                </div>
            </div>

            <!-- Page Title & Excerpt -->
            <div class="mt-6">
                <?php if (!empty($pageEyebrow) && !$currentTerm) : ?>
                    <span class="mb-2 inline-block rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-black text-emerald-700"><?php echo esc_html($pageEyebrow); ?></span>
                <?php endif; ?>
                <h1 class="text-2xl font-black <?php echo !empty($bgImage) ? 'text-white' : 'text-slate-900'; ?> sm:text-3xl lg:text-4xl">
                    <?php echo esc_html($pageTitle); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 <?php echo !empty($bgImage) ? 'text-slate-200' : 'text-slate-600'; ?> sm:text-base">
                    <?php echo esc_html($pageDesc); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Section 2: Archive & Projects Grid with Smart Sidebar -->
    <section id="archive" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 lg:px-8 lg:py-16" data-projects-archive="true">
        <div class="grid items-start gap-8 lg:grid-cols-12">

            <!-- Sidebar Filters (Desktop) -->
            <aside aria-label="فیلتر و دسته‌بندی پروژه‌ها" class="hidden lg:col-span-4 lg:block xl:col-span-3">
                <div class="sticky top-28 space-y-5 rounded-[1.75rem] border border-slate-200/90 bg-white p-5 shadow-xs">
                    
                    <!-- Sidebar Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5" aria-hidden="true"><path d="M10 5H3"></path><path d="M12 19H3"></path><path d="M14 3v4"></path><path d="M16 17v4"></path><path d="M21 12h-9"></path><path d="M21 19h-5"></path><path d="M21 5h-7"></path><path d="M8 10v4"></path><path d="M8 12H3"></path></svg>
                            </span>
                            <div>
                                <h2 class="text-[14.5px] font-black text-slate-900">فیلترهای هوشمند</h2>
                                <p class="text-[11.5px] font-semibold text-slate-500">
                                    <span data-project-count="true"><?php echo (int) $totalProjectsCount; ?></span> پروژه موجود
                                </p>
                            </div>
                        </div>
                        <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-bold text-slate-600 transition-colors hover:bg-rose-50 hover:text-rose-700" title="بازنشانی فیلترها">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                            <span>بازنشانی</span>
                        </a>
                    </div>

                    <!-- Search Box -->
                    <div>
                        <label for="project-sidebar-search" class="mb-2 block text-[12px] font-extrabold text-slate-700">جستجو در پروژه‌ها</label>
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                            <input type="hidden" name="post_type" value="projects" />
                            <input type="text" id="project-sidebar-search" name="s" value="<?php echo get_search_query(); ?>" placeholder="نام پروژه، شهر، کارفرما..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </form>
                    </div>

                    <!-- Project Types Filter List -->
                    <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                        <div class="space-y-2 border-t border-slate-100 pt-4">
                            <span class="block text-[12px] font-extrabold text-slate-700 mb-2">دسته‌بندی موضوعی پروژه‌ها</span>
                            <div class="space-y-1 max-h-72 overflow-y-auto no-scrollbar pr-0.5">
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo (!$isTypeTax && !$isCityTax) ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                    <span>همه موضوعات</span>
                                    <span class="text-[11px] text-slate-400"><?php echo wp_count_posts('projects')->publish; ?></span>
                                </a>
                                <?php foreach ($projectTypes as $pType) :
                                    $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                                    $pLink    = get_term_link($pType);
                                ?>
                                    <a href="<?php echo esc_url($pLink); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo $isActive ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                        <span class="truncate"><?php echo esc_html($pType->name); ?></span>
                                        <span class="text-[11px] text-slate-400 shrink-0 mr-1.5"><?php echo esc_html($pType->count); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- City Filter List -->
                    <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                        <div class="space-y-2 border-t border-slate-100 pt-4">
                            <span class="block text-[12px] font-extrabold text-slate-700 mb-2">تفکیک بر اساس شهر و استان</span>
                            <div class="space-y-1 max-h-52 overflow-y-auto no-scrollbar pr-0.5">
                                <?php foreach ($cities as $c) :
                                    $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                                    $cLink        = get_term_link($c);
                                ?>
                                    <a href="<?php echo esc_url($cLink); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo $isCityActive ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                        <span class="truncate">پروژه‌های <?php echo esc_html($c->name); ?></span>
                                        <span class="text-[11px] text-slate-400 shrink-0 mr-1.5"><?php echo esc_html($c->count); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </aside>

            <!-- Main Project Grid & Content -->
            <div class="lg:col-span-8 xl:col-span-9 space-y-8">

                <!-- Mobile Filter Trigger Bar (Visible only on mobile/tablet) -->
                <div class="flex items-center justify-between gap-3 lg:hidden rounded-2xl border border-slate-200/90 bg-white p-3.5 shadow-2xs">
                    <button type="button" id="ese-open-projects-filter" class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 border border-emerald-200/90 px-4 py-2.5 text-xs font-extrabold text-emerald-800 transition-all hover:bg-emerald-100 active:scale-95 shadow-2xs">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>فیلتر و دسته‌بندی پروژه‌ها</span>
                    </button>
                    <span class="text-xs font-semibold text-slate-500">
                        نمایش <strong class="font-black text-slate-900"><?php echo (int) $totalProjectsCount; ?></strong> پروژه
                    </span>
                </div>

                <!-- Projects Grid -->
                <?php if (have_posts()) : ?>
                    <div class="grid gap-6 sm:grid-cols-2 <?php echo esc_attr($gridColsClass); ?>">
                        <?php
                        while (have_posts()) :
                            the_post();
                            get_template_part('template-parts/cards/card-project');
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
                    <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        </div>
                        <h2 class="text-base font-extrabold text-slate-800">پروژه‌ای در این بخش یافت نشد</h2>
                        <p class="mt-1 text-xs text-slate-500">لطفاً فیلترهای دیگر را انتخاب فرمایید یا به همه پروژه‌ها بازگردید.</p>
                        <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition-colors">
                            مشاهده همه پروژه‌ها
                        </a>
                    </div>
                <?php endif; ?>

                <!-- City Navigation Directory -->
                <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                    <div class="mt-12 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8">
                        <h3 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            <span>دسترسی سریع به پروژه‌های استانی و شهری:</span>
                        </h3>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($cities as $c) :
                                $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                            ?>
                                <a href="<?php echo esc_url(get_term_link($c)); ?>" class="rounded-xl border <?php echo $isCityActive ? 'border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-emerald-300 hover:bg-white'; ?> px-3.5 py-2 text-xs font-bold transition-all">
                                    <span>پروژه‌های <?php echo esc_html($c->name); ?></span>
                                    <span class="font-mono text-[11px] text-slate-400 mr-1">(<?php echo esc_html($c->count); ?>)</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </section>

    <!-- Mobile Filter Modal / Drawer -->
    <div id="ese-projects-filter-modal" class="ese-mobile-filter-drawer" aria-hidden="true">
        <!-- Backdrop -->
        <div id="ese-projects-filter-backdrop" class="ese-mobile-filter-backdrop"></div>

        <!-- Panel -->
        <div class="ese-mobile-filter-panel">
            <!-- Modal Header -->
            <div class="flex items-center justify-between border-b border-slate-100 p-4 bg-slate-50/50">
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg class="h-4 w-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    </span>
                    <h3 class="text-sm font-black text-slate-900">فیلتر و دسته‌بندی پروژه‌ها</h3>
                </div>
                <button type="button" id="ese-close-projects-filter" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors" aria-label="بستن فیلترها">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="flex-1 overflow-y-auto p-4 space-y-6">
                <!-- Search Box -->
                <div>
                    <label for="modal-project-search" class="mb-2 block text-xs font-bold text-slate-700">جستجو در پروژه‌ها</label>
                    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                        <input type="hidden" name="post_type" value="projects" />
                        <input type="text" id="modal-project-search" name="s" value="<?php echo get_search_query(); ?>" placeholder="نام پروژه، شهر، کارفرما..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-10 pl-3.5 text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </form>
                </div>

                <!-- Project Types Filter -->
                <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                    <div class="space-y-2">
                        <span class="block text-xs font-bold text-slate-700">دسته‌بندی موضوعی پروژه‌ها</span>
                        <div class="space-y-1">
                            <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo (!$isTypeTax && !$isCityTax) ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                <span>همه پروژه‌ها</span>
                                <span class="text-[11px] text-slate-400"><?php echo wp_count_posts('projects')->publish; ?></span>
                            </a>
                            <?php foreach ($projectTypes as $pType) :
                                $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                                $pLink    = get_term_link($pType);
                            ?>
                                <a href="<?php echo esc_url($pLink); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo $isActive ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                    <span class="truncate"><?php echo esc_html($pType->name); ?></span>
                                    <span class="text-[11px] text-slate-400 shrink-0 mr-1.5"><?php echo esc_html($pType->count); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Cities Filter -->
                <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                    <div class="space-y-2 border-t border-slate-100 pt-4">
                        <span class="block text-xs font-bold text-slate-700">شهر و استان</span>
                        <div class="space-y-1">
                            <?php foreach ($cities as $c) :
                                $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                                $cLink        = get_term_link($c);
                            ?>
                                <a href="<?php echo esc_url($cLink); ?>" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold transition-colors <?php echo $isCityActive ? 'border border-emerald-600 bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600 hover:bg-slate-50'; ?>">
                                    <span class="truncate">پروژه‌های <?php echo esc_html($c->name); ?></span>
                                    <span class="text-[11px] text-slate-400 shrink-0 mr-1.5"><?php echo esc_html($c->count); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Modal Footer -->
            <div class="border-t border-slate-100 p-4 bg-slate-50/70 flex items-center gap-3">
                <button type="button" id="ese-projects-filter-apply" class="flex-1 rounded-xl bg-emerald-600 py-3 text-center text-xs font-extrabold text-white shadow-md shadow-emerald-600/20 hover:bg-emerald-700 transition-colors">
                    مشاهده نتایج (<?php echo (int) $totalProjectsCount; ?>)
                </button>
                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition-colors">
                    بازنشانی
                </a>
            </div>
        </div>
    </div>

    <!-- Bottom CTA Section (BUG-INT-24) -->
    <?php if (function_exists('es_is_on') ? es_is_on('arc_prj_cta', true) : true) : ?>
        <?php get_template_part('template-parts/home/section-contact-cta'); ?>
    <?php endif; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterModal = document.getElementById('ese-projects-filter-modal');
    const openFilterBtn = document.getElementById('ese-open-projects-filter');
    const closeFilterBtn = document.getElementById('ese-close-projects-filter');
    const backdropFilter = document.getElementById('ese-projects-filter-backdrop');
    const applyFilterBtn = document.getElementById('ese-projects-filter-apply');

    if (filterModal && openFilterBtn) {
        function openFilterDrawer() {
            filterModal.classList.add('is-active');
            document.body.classList.add('ese-filter-modal-open');
        }
        function closeFilterDrawer() {
            filterModal.classList.remove('is-active');
            document.body.classList.remove('ese-filter-modal-open');
        }

        openFilterBtn.addEventListener('click', openFilterDrawer);
        if (closeFilterBtn) closeFilterBtn.addEventListener('click', closeFilterDrawer);
        if (backdropFilter) backdropFilter.addEventListener('click', closeFilterDrawer);
        if (applyFilterBtn) applyFilterBtn.addEventListener('click', closeFilterDrawer);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && filterModal.classList.contains('is-active')) {
                closeFilterDrawer();
            }
        });
    }
});
</script>

<?php
get_footer();
