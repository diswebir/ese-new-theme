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
$hasActiveFilters = ($currentTerm !== null || !empty(get_search_query()));
?>

<style>
/* Scoped styles for smart filter dropdowns */
.ese-filter-dropdown-wrapper {
    position: relative;
}
.ese-filter-dropdown-panel {
    display: none;
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 6px);
    z-index: 50;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 1rem;
    box-shadow: 0 15px 35px -5px rgba(15, 23, 42, 0.12), 0 5px 15px -3px rgba(15, 23, 42, 0.06);
    padding: 0.625rem;
}
.ese-filter-dropdown-panel.is-open {
    display: block;
    animation: eseFilterFadeDown 0.15s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes eseFilterFadeDown {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}
.ese-filter-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.ese-filter-scrollbar::-webkit-scrollbar-track {
    background: #f8fafc;
    border-radius: 4px;
}
.ese-filter-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.ese-filter-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.ese-filter-btn-arrow {
    transition: transform 0.2s ease;
}
.ese-filter-btn.is-active .ese-filter-btn-arrow {
    transform: rotate(180deg);
}
@media (max-width: 1023px) {
    .ese-mobile-filter-drawer .ese-filter-dropdown-panel {
        position: relative;
        top: 0;
        box-shadow: none;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        margin-top: 0.5rem;
    }
}
</style>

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
                <?php
                $bcItems = [];
                if ($currentTerm) {
                    $bcItems[] = ['label' => 'پروژه‌ها', 'url' => get_post_type_archive_link('projects')];
                    $bcItems[] = ['label' => $pageTitle];
                } else {
                    $bcItems[] = ['label' => 'پروژه‌ها'];
                }
                get_template_part('template-parts/common/breadcrumb', null, ['items' => $bcItems]);
                ?>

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

    <!-- Section 2: Archive & Projects Grid with Smart Dropdown Sidebar (Design 2) -->
    <section id="archive" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 lg:px-8 lg:py-16" data-projects-archive="true">
        <div class="grid items-start gap-8 lg:grid-cols-12">

            <!-- Sidebar Filters (Desktop - Design 2) -->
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
                        <?php if ($hasActiveFilters) : ?>
                            <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition-colors hover:bg-rose-100" title="پاک‌کردن تمام فیلترها">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                <span>بازنشانی</span>
                            </a>
                        <?php else : ?>
                            <span class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-500">پیش‌فرض</span>
                        <?php endif; ?>
                    </div>

                    <!-- Search Box -->
                    <div>
                        <label for="project-sidebar-search" class="mb-2 block text-[12px] font-extrabold text-slate-700">جستجو در پروژه‌ها</label>
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                            <input type="hidden" name="post_type" value="projects" />
                            <input type="text" id="project-sidebar-search" name="s" value="<?php echo get_search_query(); ?>" placeholder="نام پروژه، شهر، کارفرما..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all" />
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </form>
                    </div>

                    <!-- Filter 1: Project Types (Category) Dropdown + Quick Chips -->
                    <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                        <div class="ese-filter-dropdown-wrapper border-t border-slate-100 pt-4" data-filter-wrapper="cat-desktop">
                            <div class="mb-1.5 flex items-center justify-between text-[11.5px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span>دسته‌بندی موضوعی</span>
                                </span>
                                <?php if ($isTypeTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[10.5px] font-bold text-rose-600 hover:underline">حذف فیلتر</a>
                                <?php endif; ?>
                            </div>

                            <!-- Dropdown Trigger Button -->
                            <button type="button" class="ese-filter-btn flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 px-3 text-xs font-bold text-slate-800 transition-all hover:border-emerald-300 hover:bg-white focus:border-emerald-500 focus:outline-none shadow-2xs <?php echo ($isTypeTax && $currentTerm) ? 'border-emerald-500 bg-emerald-50/60 text-emerald-900 font-extrabold' : ''; ?>" aria-expanded="false" data-dropdown-id="cat-desktop">
                                <span class="truncate flex items-center gap-1.5">
                                    <?php if ($isTypeTax && $currentTerm) : ?>
                                        <span class="h-2 w-2 rounded-full bg-emerald-500 shrink-0"></span>
                                        <span class="truncate"><?php echo esc_html($currentTerm->name); ?></span>
                                        <span class="text-[10px] text-emerald-700 font-mono">(<?php echo (int) $currentTerm->count; ?>)</span>
                                    <?php else : ?>
                                        <span class="text-slate-500">انتخاب موضوع:</span>
                                        <span class="font-extrabold text-slate-800">همه موضوعات</span>
                                    <?php endif; ?>
                                </span>
                                <svg class="ese-filter-btn-arrow h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <!-- Dropdown Menu -->
                            <div id="cat-desktop" class="ese-filter-dropdown-panel">
                                <!-- Fast search in dropdown -->
                                <div class="relative mb-2">
                                    <input type="text" placeholder="جستجوی دسته..." class="ese-filter-search-box w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pr-7 pl-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                                    <svg class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>

                                <div class="ese-filter-scrollbar max-h-52 overflow-y-auto space-y-0.5 pr-0.5">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-slate-50'; ?>">
                                        <span>همه موضوعات پروژه‌ها</span>
                                        <span class="text-[11px] font-mono text-slate-400"><?php echo wp_count_posts('projects')->publish; ?></span>
                                    </a>
                                    <?php foreach ($projectTypes as $pType) :
                                        $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($pType)); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo $isActive ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-slate-50 hover:text-emerald-700'; ?>" data-label="<?php echo esc_attr(mb_strtolower($pType->name)); ?>">
                                            <span class="truncate"><?php echo esc_html($pType->name); ?></span>
                                            <span class="text-[11px] font-mono rounded bg-slate-100 px-1.5 py-0.5 text-slate-500 shrink-0 mr-1.5"><?php echo esc_html($pType->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Quick Chips for top categories -->
                            <?php if (!empty($topProjectTypes)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <?php foreach ($topProjectTypes as $topP) :
                                        $isTopActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $topP->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($topP)); ?>" class="rounded-lg px-2 py-1 text-[11px] font-bold transition-all <?php echo $isTopActive ? 'bg-emerald-600 text-white shadow-2xs font-extrabold' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50 hover:text-emerald-800 border border-slate-200/60'; ?>" title="<?php echo esc_attr($topP->name); ?>">
                                            <?php echo esc_html($topP->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Filter 2: City Dropdown + Quick Chips -->
                    <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                        <div class="ese-filter-dropdown-wrapper border-t border-slate-100 pt-4" data-filter-wrapper="city-desktop">
                            <div class="mb-1.5 flex items-center justify-between text-[11.5px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>شهر و استان اجرا</span>
                                </span>
                                <?php if ($isCityTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[10.5px] font-bold text-rose-600 hover:underline">حذف فیلتر</a>
                                <?php endif; ?>
                            </div>

                            <!-- Dropdown Trigger Button -->
                            <button type="button" class="ese-filter-btn flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 px-3 text-xs font-bold text-slate-800 transition-all hover:border-emerald-300 hover:bg-white focus:border-emerald-500 focus:outline-none shadow-2xs <?php echo ($isCityTax && $currentTerm) ? 'border-emerald-500 bg-emerald-50/60 text-emerald-900 font-extrabold' : ''; ?>" aria-expanded="false" data-dropdown-id="city-desktop">
                                <span class="truncate flex items-center gap-1.5">
                                    <?php if ($isCityTax && $currentTerm) : ?>
                                        <span class="h-2 w-2 rounded-full bg-emerald-500 shrink-0"></span>
                                        <span class="truncate">پروژه‌های <?php echo esc_html($currentTerm->name); ?></span>
                                        <span class="text-[10px] text-emerald-700 font-mono">(<?php echo (int) $currentTerm->count; ?>)</span>
                                    <?php else : ?>
                                        <span class="text-slate-500">انتخاب شهر:</span>
                                        <span class="font-extrabold text-slate-800">همه استان‌ها و شهرها</span>
                                    <?php endif; ?>
                                </span>
                                <svg class="ese-filter-btn-arrow h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <!-- Dropdown Menu -->
                            <div id="city-desktop" class="ese-filter-dropdown-panel">
                                <!-- Fast search in dropdown -->
                                <div class="relative mb-2">
                                    <input type="text" placeholder="جستجوی شهر یا استان..." class="ese-filter-search-box w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pr-7 pl-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                                    <svg class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>

                                <div class="ese-filter-scrollbar max-h-52 overflow-y-auto space-y-0.5 pr-0.5">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-slate-50'; ?>">
                                        <span>همه استان‌ها و شهرها</span>
                                        <span class="text-[11px] font-mono text-slate-400"><?php echo count($cities); ?> شهر</span>
                                    </a>
                                    <?php foreach ($cities as $c) :
                                        $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($c)); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold transition-colors <?php echo $isCityActive ? 'bg-emerald-50 text-emerald-800 font-extrabold border border-emerald-200' : 'text-slate-700 hover:bg-slate-50 hover:text-emerald-700'; ?>" data-label="<?php echo esc_attr(mb_strtolower($c->name)); ?>">
                                            <span class="truncate">پروژه‌های <?php echo esc_html($c->name); ?></span>
                                            <span class="text-[11px] font-mono rounded bg-slate-100 px-1.5 py-0.5 text-slate-500 shrink-0 mr-1.5"><?php echo esc_html($c->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Quick Chips for top cities -->
                            <?php if (!empty($topCities)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <?php foreach ($topCities as $topC) :
                                        $isTopCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $topC->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($topC)); ?>" class="rounded-lg px-2 py-1 text-[11px] font-bold transition-all <?php echo $isTopCityActive ? 'bg-emerald-600 text-white shadow-2xs font-extrabold' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50 hover:text-emerald-800 border border-slate-200/60'; ?>" title="پروژه‌های <?php echo esc_attr($topC->name); ?>">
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
                                <span class="font-bold text-emerald-900">فیلتر فعال:</span>
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] font-bold text-rose-600 hover:underline">حذف</a>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <?php if ($currentTerm) : ?>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-emerald-300 px-2 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                        <?php echo esc_html($currentTerm->name); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (get_search_query()) : ?>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-emerald-300 px-2 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                        جستجو: <?php echo esc_html(get_search_query()); ?>
                                    </span>
                                <?php endif; ?>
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
                        <?php if ($hasActiveFilters) : ?>
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                        <?php endif; ?>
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

    <!-- Mobile Filter Modal / Drawer (Design 2 Streamlined) -->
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

                <!-- Mobile Project Types Dropdown -->
                <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                    <div class="ese-filter-dropdown-wrapper space-y-2" data-filter-wrapper="cat-mobile">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                            <span>دسته‌بندی موضوعی</span>
                            <?php if ($isTypeTax && $currentTerm) : ?>
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] text-rose-600 font-bold">حذف</a>
                            <?php endif; ?>
                        </div>

                        <!-- Dropdown Trigger Button -->
                        <button type="button" class="ese-filter-btn flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:outline-none <?php echo ($isTypeTax && $currentTerm) ? 'border-emerald-500 bg-emerald-50 text-emerald-900 font-extrabold' : ''; ?>" aria-expanded="false" data-dropdown-id="cat-mobile">
                            <span class="truncate">
                                <?php if ($isTypeTax && $currentTerm) : ?>
                                    <?php echo esc_html($currentTerm->name); ?> (<?php echo (int) $currentTerm->count; ?>)
                                <?php else : ?>
                                    همه موضوعات پروژه‌ها
                                <?php endif; ?>
                            </span>
                            <svg class="ese-filter-btn-arrow h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="cat-mobile" class="ese-filter-dropdown-panel">
                            <div class="relative mb-2">
                                <input type="text" placeholder="جستجوی دسته..." class="ese-filter-search-box w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pr-7 pl-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:outline-none" />
                                <svg class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <div class="ese-filter-scrollbar max-h-48 overflow-y-auto space-y-0.5">
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-slate-50'; ?>">
                                    <span>همه موضوعات</span>
                                    <span class="text-[11px] font-mono text-slate-400"><?php echo wp_count_posts('projects')->publish; ?></span>
                                </a>
                                <?php foreach ($projectTypes as $pType) :
                                    $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                                ?>
                                    <a href="<?php echo esc_url(get_term_link($pType)); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo $isActive ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-slate-50'; ?>" data-label="<?php echo esc_attr(mb_strtolower($pType->name)); ?>">
                                        <span class="truncate"><?php echo esc_html($pType->name); ?></span>
                                        <span class="text-[11px] font-mono rounded bg-slate-100 px-1.5 py-0.5 text-slate-500 shrink-0 mr-1.5"><?php echo esc_html($pType->count); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Top Quick Chips (Mobile) -->
                        <?php if (!empty($topProjectTypes)) : ?>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <?php foreach ($topProjectTypes as $topP) :
                                    $isTopActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $topP->term_id);
                                ?>
                                    <a href="<?php echo esc_url(get_term_link($topP)); ?>" class="rounded-lg px-2 py-1 text-[11px] font-bold transition-all <?php echo $isTopActive ? 'bg-emerald-600 text-white font-extrabold' : 'bg-slate-100 text-slate-600 border border-slate-200/60'; ?>">
                                        <?php echo esc_html($topP->name); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Mobile Cities Dropdown -->
                <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                    <div class="ese-filter-dropdown-wrapper space-y-2 border-t border-slate-100 pt-4" data-filter-wrapper="city-mobile">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                            <span>شهر و استان</span>
                            <?php if ($isCityTax && $currentTerm) : ?>
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] text-rose-600 font-bold">حذف</a>
                            <?php endif; ?>
                        </div>

                        <!-- Dropdown Trigger Button -->
                        <button type="button" class="ese-filter-btn flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:outline-none <?php echo ($isCityTax && $currentTerm) ? 'border-emerald-500 bg-emerald-50 text-emerald-900 font-extrabold' : ''; ?>" aria-expanded="false" data-dropdown-id="city-mobile">
                            <span class="truncate">
                                <?php if ($isCityTax && $currentTerm) : ?>
                                    پروژه‌های <?php echo esc_html($currentTerm->name); ?> (<?php echo (int) $currentTerm->count; ?>)
                                <?php else : ?>
                                    همه استان‌ها و شهرها
                                <?php endif; ?>
                            </span>
                            <svg class="ese-filter-btn-arrow h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="city-mobile" class="ese-filter-dropdown-panel">
                            <div class="relative mb-2">
                                <input type="text" placeholder="جستجوی شهر..." class="ese-filter-search-box w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pr-7 pl-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:outline-none" />
                                <svg class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <div class="ese-filter-scrollbar max-h-48 overflow-y-auto space-y-0.5">
                                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-slate-50'; ?>">
                                    <span>همه شهرها</span>
                                    <span class="text-[11px] font-mono text-slate-400"><?php echo count($cities); ?> شهر</span>
                                </a>
                                <?php foreach ($cities as $c) :
                                    $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                                ?>
                                    <a href="<?php echo esc_url(get_term_link($c)); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo $isCityActive ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-slate-50'; ?>" data-label="<?php echo esc_attr(mb_strtolower($c->name)); ?>">
                                        <span class="truncate">پروژه‌های <?php echo esc_html($c->name); ?></span>
                                        <span class="text-[11px] font-mono rounded bg-slate-100 px-1.5 py-0.5 text-slate-500 shrink-0 mr-1.5"><?php echo esc_html($c->count); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Top Quick Chips (Mobile) -->
                        <?php if (!empty($topCities)) : ?>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <?php foreach ($topCities as $topC) :
                                    $isTopCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $topC->term_id);
                                ?>
                                    <a href="<?php echo esc_url(get_term_link($topC)); ?>" class="rounded-lg px-2 py-1 text-[11px] font-bold transition-all <?php echo $isTopCityActive ? 'bg-emerald-600 text-white font-extrabold' : 'bg-slate-100 text-slate-600 border border-slate-200/60'; ?>">
                                        <?php echo esc_html($topC->name); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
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

    <!-- Bottom CTA Section -->
    <?php if (function_exists('es_is_on') ? es_is_on('arc_prj_cta', true) : true) : ?>
        <?php get_template_part('template-parts/home/section-contact-cta'); ?>
    <?php endif; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Filter Drawer Open/Close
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

    // 2. Smart Dropdowns (Design 2)
    const dropdownBtns = document.querySelectorAll('.ese-filter-btn');
    const dropdownPanels = document.querySelectorAll('.ese-filter-dropdown-panel');

    function closeAllDropdowns() {
        dropdownPanels.forEach(panel => panel.classList.remove('is-open'));
        dropdownBtns.forEach(btn => {
            btn.classList.remove('is-active');
            btn.setAttribute('aria-expanded', 'false');
        });
    }

    dropdownBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const targetId = this.getAttribute('data-dropdown-id');
            const targetPanel = document.getElementById(targetId);
            if (!targetPanel) return;

            const isOpen = targetPanel.classList.contains('is-open');
            closeAllDropdowns();

            if (!isOpen) {
                targetPanel.classList.add('is-open');
                this.classList.add('is-active');
                this.setAttribute('aria-expanded', 'true');
                
                // Focus search box automatically
                const searchInput = targetPanel.querySelector('.ese-filter-search-box');
                if (searchInput) {
                    setTimeout(() => searchInput.focus(), 60);
                }
            }
        });
    });

    // Close on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.ese-filter-dropdown-wrapper')) {
            closeAllDropdowns();
        }
    });

    // Escape closes dropdowns
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllDropdowns();
        }
    });

    // Prevent clicks inside panel from closing panel
    dropdownPanels.forEach(panel => {
        panel.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });

    // 3. Live search inside each dropdown
    const searchInputs = document.querySelectorAll('.ese-filter-search-box');
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            const panel = this.closest('.ese-filter-dropdown-panel');
            if (!panel) return;

            const items = panel.querySelectorAll('.ese-filter-item');
            items.forEach(item => {
                const label = item.getAttribute('data-label') || item.textContent.toLowerCase();
                if (!query || label.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
});
</script>

<?php
get_footer();
