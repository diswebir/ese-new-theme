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
    $pageDesc        = "کارنامه، تصاویر و مشخصات فنی پروژه‌های اجرا شده در حوزه {$rawTermTitle} توسط شرکت مهندسی عرفان صنعت اصفهان در سراسر کشور.";
    $termDescription = term_description();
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
[data-archive-drawer="true"] .ese-filter-dropdown-panel {
    position: relative;
    top: 0;
    box-shadow: none;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    margin-top: 0.5rem;
}

/* Category SEO Description Expandable Card & Fade Overlay */
.es-cat-description-card {
    position: relative;
    overflow: hidden;
}
.es-cat-desc-wrapper {
    position: relative;
    overflow: hidden;
    transition: max-height 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}
.es-cat-desc-fade {
    position: absolute !important;
    bottom: 0 !important;
    left: 0 !important;
    right: 0 !important;
    height: 140px !important;
    background: linear-gradient(
        to bottom,
        rgba(255, 255, 255, 0) 0%,
        rgba(255, 255, 255, 0.45) 25%,
        rgba(255, 255, 255, 0.85) 60%,
        rgba(255, 255, 255, 0.98) 85%,
        #ffffff 100%
    ) !important;
    pointer-events: none !important;
    z-index: 10 !important;
    transition: opacity 0.35s ease-in-out !important;
}
.es-cat-desc-btn-wrap {
    position: relative !important;
    z-index: 20 !important;
    text-align: center !important;
    margin-top: -36px !important;
    padding-top: 0 !important;
    padding-bottom: 4px !important;
    transition: all 0.35s ease-in-out !important;
}
.es-cat-desc-btn-wrap.is-expanded {
    margin-top: 1.5rem !important;
    padding-top: 1.25rem !important;
    border-top: 1px dashed #e2e8f0 !important;
}
.es-cat-desc-toggle {
    display: inline-flex !important;
    align-items: center !important;
    gap: 0.5rem !important;
    padding: 0.625rem 1.5rem !important;
    font-size: 0.8125rem !important;
    font-weight: 800 !important;
    color: #065f46 !important;
    background: #ffffff !important;
    border: 1.5px solid #a7f3d0 !important;
    border-radius: 9999px !important;
    box-shadow: 0 4px 16px -2px rgba(5, 150, 105, 0.18), 0 2px 4px -1px rgba(0, 0, 0, 0.05) !important;
    cursor: pointer !important;
    backdrop-filter: blur(8px) !important;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
}
.es-cat-desc-toggle:hover {
    background: #ecfdf5 !important;
    border-color: #34d399 !important;
    color: #047857 !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 24px -4px rgba(5, 150, 105, 0.28) !important;
}
.es-cat-desc-toggle:active {
    transform: translateY(0) scale(0.98) !important;
}
.es-cat-desc-btn-wrap.is-expanded .es-cat-desc-toggle {
    background: #f8fafc !important;
    border-color: #cbd5e1 !important;
    color: #475569 !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04) !important;
}
.es-cat-desc-btn-wrap.is-expanded .es-cat-desc-toggle:hover {
    background: #f1f5f9 !important;
    border-color: #94a3b8 !important;
    color: #1e293b !important;
}
.es-cat-desc-content h1, .es-cat-desc-content h2, .es-cat-desc-content h3 {
    color: #0f172a;
    font-weight: 900;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
}
.es-cat-desc-content h1 { font-size: 1.25rem; }
.es-cat-desc-content h2 { font-size: 1.125rem; }
.es-cat-desc-content h3 { font-size: 1rem; }
.es-cat-desc-content p {
    margin-bottom: 1rem;
    line-height: 2;
}
.es-cat-desc-content a {
    color: #059669;
    font-weight: 700;
    text-decoration: underline;
}
.es-cat-desc-content a:hover {
    color: #047857;
}
.es-cat-desc-content ul {
    list-style-type: disc;
    margin-right: 1.25rem;
    margin-bottom: 1rem;
    line-height: 1.9;
}
</style>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <?php if (!function_exists('es_is_on') || es_is_on('arc_prj_hero_enabled', true)) : ?>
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
                    $bcItems[] = ['label' => $rawTermTitle ?: $pageTitle];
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
                <?php if (!empty($pageEyebrow)) : ?>
                    <div class="mb-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 text-xs font-black text-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            <span><?php echo esc_html($pageEyebrow); ?></span>
                        </span>
                    </div>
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
    <?php endif; ?>

    <!-- Section 2: Archive & Projects Grid with Smart Dropdown Sidebar (Design 2) -->
    <section id="archive" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 lg:px-8 lg:py-16" data-projects-archive="true">
        <div class="grid items-start gap-8 lg:grid-cols-12">

            <?php if (!function_exists('es_is_on') || es_is_on('arc_prj_filters_enabled', true)) : ?>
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
            <?php endif; ?>

            <!-- Main Project Grid & Content -->
            <div class="<?php echo (!function_exists('es_is_on') || es_is_on('arc_prj_filters_enabled', true)) ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'; ?> space-y-8">

                <!-- Mobile Filter Trigger Bar (Visible only on mobile/tablet) -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs lg:hidden">
                    <span class="text-xs font-semibold text-slate-500">
                        نمایش <strong class="font-black text-slate-900" data-project-count="true"><?php echo (int) $totalProjectsCount; ?></strong> پروژه
                    </span>
                    <button type="button" data-archive-drawer-open="true" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-3.5 py-2 text-[12px] font-extrabold text-white shadow-xs transition-colors hover:bg-emerald-800 cursor-pointer">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        <span>فیلتر و دسته‌بندی</span>
                        <?php if ($hasActiveFilters) : ?>
                            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- Projects Grid -->
                <?php if (have_posts()) : ?>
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
                                        پروژه‌ای در دسته «<span class="text-emerald-700"><?php echo esc_html($rawTermTitle); ?></span>» یافت نشد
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
                                            <?php echo (int) $pType->count; ?> پروژه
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
                                        <span class="rounded-md border border-slate-200/70 bg-white px-1.5 py-0.5 text-[10px] font-black text-slate-500 transition-colors group-hover:border-emerald-400 group-hover:text-emerald-700"><?php echo (int) $topC->count; ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

                <!-- Taxonomy Description & SEO Technical Guide (Collapsible Card replacing old city box) -->
                <?php if ($currentTerm && !empty($termDescription)) : ?>
                    <div class="mt-12 rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8 es-cat-description-card" data-category-desc="true">
                        <div class="mb-6 flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 shadow-xs border border-emerald-100/60">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"></path><path d="M6 6h10"></path><path d="M6 10h10"></path></svg>
                                </span>
                                <div>
                                    <h2 class="text-base font-black text-slate-900 sm:text-lg">
                                        راهنمای جامع و مشخصات فنی <?php echo esc_html($rawTermTitle ?: $pageTitle); ?>
                                    </h2>
                                    <p class="mt-0.5 text-xs font-semibold text-slate-500">نکات کلیدی طراحی، استانداردها و تکنولوژی اجرای مستقیم</p>
                                </div>
                            </div>
                        </div>

                        <!-- Full SEO Content Container with Smooth Expand/Collapse -->
                        <div class="relative">
                            <div class="es-cat-desc-wrapper relative overflow-hidden transition-[max-height] duration-500 ease-in-out" style="max-height: 240px;">
                                <div class="es-cat-desc-content space-y-4 text-sm leading-8 text-slate-700 sm:text-[15px] sm:leading-8">
                                    <?php echo wp_kses_post($termDescription); ?>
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

            </div>
        </div>

        <!-- Mobile Floating Action Button (FAB) inside #archive -->
        <div class="fixed bottom-5 left-1/2 z-40 -translate-x-1/2 lg:hidden">
            <button type="button" data-archive-drawer-open="true" class="flex items-center gap-2.5 rounded-full border border-emerald-400/30 bg-slate-950/95 px-5 py-3.5 text-[13px] font-black text-white shadow-[0_18px_40px_-10px_rgba(0,0,0,0.55)] backdrop-blur-md transition-transform active:scale-95 cursor-pointer whitespace-nowrap">
                <svg class="h-4 w-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>فیلتر و دسته‌بندی پروژه‌ها</span>
                <span class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-extrabold text-white">
                    <span data-project-count="true"><?php echo (int) $totalProjectsCount; ?></span>
                </span>
            </button>
        </div>

        <!-- Mobile Filter Drawer / Modal inside #archive -->
        <div data-archive-drawer="true" aria-label="فیلتر و دسته‌بندی پروژه‌ها" aria-modal="true" role="dialog" class="hidden fixed inset-0 z-50 items-end justify-center p-0 sm:items-center sm:p-4 lg:hidden">
            <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity duration-300 ease-out opacity-0" data-archive-drawer-backdrop="true"></div>
            <div data-archive-drawer-panel="true" class="relative z-10 flex max-h-[86vh] w-full max-w-lg flex-col overflow-hidden rounded-t-[2rem] bg-white shadow-2xl sm:rounded-[2rem] transition-transform duration-300 ease-out transform translate-y-full sm:translate-y-6 sm:scale-95">

                <!-- Drawer Header -->
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        </span>
                        <div>
                            <h3 class="text-[15px] font-black text-slate-900">فیلتر و دسته‌بندی پروژه‌ها</h3>
                            <p class="text-[11.5px] font-semibold text-slate-500">انتخاب دسته‌بندی موضوعی یا شهر و استان اجرا</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if ($hasActiveFilters) : ?>
                            <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="inline-flex items-center gap-1 rounded-lg border border-rose-100 bg-rose-50/80 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100">
                                <span>پاکسازی</span>
                            </a>
                        <?php endif; ?>
                        <button type="button" data-archive-drawer-close="true" class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 cursor-pointer" aria-label="بستن پنجره فیلتر">
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Drawer Body -->
                <div class="flex-1 space-y-5 overflow-y-auto p-5">
                    <!-- Search -->
                    <div>
                        <label for="project-modal-search" class="mb-2 block text-[12px] font-extrabold text-slate-700">جستجو در پروژه‌ها</label>
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative">
                            <input type="hidden" name="post_type" value="projects" />
                            <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" id="project-modal-search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="نام پروژه، شهر، کارفرما..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-3.5 text-[13px] font-medium text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                        </form>
                    </div>

                    <!-- Project Types (Smart Dropdown) -->
                    <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
                        <div class="ese-filter-dropdown-wrapper border-t border-slate-100 pt-4" data-filter-wrapper="cat-mobile">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span>دسته‌بندی موضوعی</span>
                                </span>
                                <?php if ($isTypeTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] font-bold text-rose-600 hover:underline">حذف فیلتر</a>
                                <?php endif; ?>
                            </div>

                            <button type="button" class="ese-filter-btn flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 px-3 text-xs font-bold text-slate-800 transition-all hover:border-emerald-300 hover:bg-white focus:border-emerald-500 focus:outline-none shadow-2xs <?php echo ($isTypeTax && $currentTerm) ? 'border-emerald-500 bg-emerald-50/60 text-emerald-900 font-extrabold' : ''; ?>" aria-expanded="false" data-dropdown-id="cat-mobile">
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

                            <div id="cat-mobile" class="ese-filter-dropdown-panel">
                                <div class="relative mb-2">
                                    <input type="text" placeholder="جستجوی موضوع..." class="ese-filter-search-box w-full rounded-lg border border-slate-200 bg-white py-1.5 pr-7 pl-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:outline-none" />
                                    <svg class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                                <div class="ese-filter-scrollbar max-h-48 overflow-y-auto space-y-0.5">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-white'; ?>">
                                        <span>همه موضوعات</span>
                                        <span class="text-[11px] font-mono text-slate-400"><?php echo (int) (wp_count_posts('projects')->publish ?? 0); ?></span>
                                    </a>
                                    <?php foreach ($projectTypes as $pType) :
                                        $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($pType)); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo $isActive ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-white'; ?>" data-label="<?php echo esc_attr(mb_strtolower($pType->name)); ?>">
                                            <span class="truncate"><?php echo esc_html($pType->name); ?></span>
                                            <span class="text-[11px] font-mono rounded bg-white px-1.5 py-0.5 text-slate-500 shrink-0 mr-1.5"><?php echo esc_html($pType->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <?php if (!empty($topProjectTypes)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <?php foreach ($topProjectTypes as $topP) :
                                        $isTopActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $topP->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($topP)); ?>" class="rounded-lg px-2.5 py-1 text-[11px] font-bold transition-all <?php echo $isTopActive ? 'bg-emerald-700 text-white font-extrabold' : 'bg-slate-100 text-slate-600 border border-slate-200/60 hover:bg-emerald-50 hover:text-emerald-800'; ?>">
                                            <?php echo esc_html($topP->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Cities (Smart Dropdown) -->
                    <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
                        <div class="ese-filter-dropdown-wrapper border-t border-slate-100 pt-4" data-filter-wrapper="city-mobile">
                            <div class="mb-2 flex items-center justify-between text-[12px] font-extrabold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>شهر و استان</span>
                                </span>
                                <?php if ($isCityTax && $currentTerm) : ?>
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="text-[11px] font-bold text-rose-600 hover:underline">حذف فیلتر</a>
                                <?php endif; ?>
                            </div>

                            <button type="button" class="ese-filter-btn flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 px-3 text-xs font-bold text-slate-800 transition-all hover:border-emerald-300 hover:bg-white focus:border-emerald-500 focus:outline-none shadow-2xs <?php echo ($isCityTax && $currentTerm) ? 'border-emerald-500 bg-emerald-50/60 text-emerald-900 font-extrabold' : ''; ?>" aria-expanded="false" data-dropdown-id="city-mobile">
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

                            <div id="city-mobile" class="ese-filter-dropdown-panel">
                                <div class="relative mb-2">
                                    <input type="text" placeholder="جستجوی شهر..." class="ese-filter-search-box w-full rounded-lg border border-slate-200 bg-white py-1.5 pr-7 pl-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:outline-none" />
                                    <svg class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                                <div class="ese-filter-scrollbar max-h-48 overflow-y-auto space-y-0.5">
                                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-white'; ?>">
                                        <span>همه شهرها</span>
                                        <span class="text-[11px] font-mono text-slate-400"><?php echo count($cities); ?> شهر</span>
                                    </a>
                                    <?php foreach ($cities as $c) :
                                        $isCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $c->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($c)); ?>" class="ese-filter-item flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-bold <?php echo $isCityActive ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-700 hover:bg-white'; ?>" data-label="<?php echo esc_attr(mb_strtolower($c->name)); ?>">
                                            <span class="truncate">پروژه‌های <?php echo esc_html($c->name); ?></span>
                                            <span class="text-[11px] font-mono rounded bg-white px-1.5 py-0.5 text-slate-500 shrink-0 mr-1.5"><?php echo esc_html($c->count); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <?php if (!empty($topCities)) : ?>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <?php foreach ($topCities as $topC) :
                                        $isTopCityActive = ($isCityTax && $currentTerm && $currentTerm->term_id === $topC->term_id);
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($topC)); ?>" class="rounded-lg px-2.5 py-1 text-[11px] font-bold transition-all <?php echo $isTopCityActive ? 'bg-emerald-700 text-white font-extrabold' : 'bg-slate-100 text-slate-600 border border-slate-200/60 hover:bg-emerald-50 hover:text-emerald-800'; ?>">
                                            <?php echo esc_html($topC->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Drawer Footer -->
                <div class="border-t border-slate-100 p-4 bg-slate-50/70 flex items-center gap-3">
                    <button type="button" data-archive-drawer-close="true" class="flex-1 rounded-xl bg-emerald-700 py-3 text-center text-xs font-extrabold text-white shadow-md shadow-emerald-700/20 hover:bg-emerald-800 transition-colors cursor-pointer">
                        مشاهده پروژه‌ها (<span data-project-count="true"><?php echo (int) $totalProjectsCount; ?></span>)
                    </button>
                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition-colors cursor-pointer">
                        بازنشانی فیلترها
                    </a>
                </div>
            </div>
        </div>

    </section>

    <!-- Bottom CTA Section -->
    <?php if (function_exists('es_is_on') ? es_is_on('arc_prj_cta', true) : true) : ?>
        <?php get_template_part('template-parts/home/section-contact-cta'); ?>
    <?php endif; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Smart Dropdowns (Desktop Sidebar)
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

    // 2. Live search inside each dropdown and mobile drawer filter group
    const searchInputs = document.querySelectorAll('.ese-filter-search-box');
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            const container = this.closest('.ese-filter-dropdown-panel, .ese-drawer-filter-group');
            if (!container) return;

            const items = container.querySelectorAll('.ese-filter-item');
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

    // 4. Taxonomy SEO Technical Guide Expand / Collapse Toggle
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
});
</script>

<?php
endif;
get_footer();
