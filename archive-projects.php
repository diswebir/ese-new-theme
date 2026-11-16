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

// Fetch all project_type terms for filter tabs
$projectTypes = get_terms([
    'taxonomy'   => 'project_type',
    'hide_empty' => true,
]);

// Fetch city terms for bottom directory
$cities = get_terms([
    'taxonomy'   => 'city',
    'hide_empty' => true,
]);

// Archive Projects Options (BUG-INT-23)
$bgImage = function_exists('es_opt') ? es_opt('arc_prj_image', '') : '';
$colsOpt = function_exists('es_opt') ? es_opt('arc_prj_cols', '3') : '3';
$gridColsClass = match ((string) $colsOpt) {
    '2'     => 'lg:grid-cols-2',
    '4'     => 'lg:grid-cols-4',
    default => 'lg:grid-cols-3',
};
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner & Breadcrumbs -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36 <?php echo !empty($bgImage) ? 'bg-cover bg-center text-white' : ''; ?>" <?php echo !empty($bgImage) ? 'style="background-image: linear-gradient(to bottom, rgba(15, 23, 42, 0.75), rgba(15, 23, 42, 0.9)), url(' . esc_url($bgImage) . ');"' : ''; ?>>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <?php if (empty($bgImage)) : ?>
                <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
                <div class="light-dot-grid absolute inset-0 opacity-50"></div>
                <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-200/50 blur-[110px]"></div>
                <div class="absolute -left-28 bottom-10 h-72 w-72 rounded-full bg-teal-100/60 blur-[110px]"></div>
            <?php else : ?>
                <div class="absolute inset-0 bg-slate-950/40"></div>
            <?php endif; ?>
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
                    <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">پروژه‌ها</a>
                </span>
                <?php if ($currentTerm) : ?>
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php echo esc_html($pageTitle); ?></span>
                    </span>
                <?php endif; ?>
            </nav>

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

    <!-- Section 2: Projects Grid & Type Filter Tabs -->
    <section id="archive" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">

        <!-- Type Filter Pills -->
        <?php if (!empty($projectTypes) && !is_wp_error($projectTypes)) : ?>
            <div class="mb-10 flex gap-2 overflow-x-auto no-scrollbar pb-2 sm:flex-wrap">
                <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>" class="flex shrink-0 items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-extrabold transition-all <?php echo (!$isTypeTax && !$isCityTax) ? 'bg-emerald-700 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/50'; ?>">
                    <span>همه پروژه‌ها</span>
                    <span class="rounded-md bg-white/20 px-1.5 py-0.5 text-[10px] font-bold"><?php echo wp_count_posts('projects')->publish; ?></span>
                </a>
                <?php foreach ($projectTypes as $pType) :
                    $isActive = ($isTypeTax && $currentTerm && $currentTerm->term_id === $pType->term_id);
                ?>
                    <a href="<?php echo esc_url(get_term_link($pType)); ?>" class="flex shrink-0 items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-extrabold transition-all <?php echo $isActive ? 'bg-emerald-700 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/50'; ?>">
                        <span><?php echo esc_html($pType->name); ?></span>
                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-500"><?php echo esc_html($pType->count); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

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
                <h2 class="text-base font-extrabold text-slate-800">پروژه‌ای در این بخش یافت نشد</h2>
                <p class="mt-1 text-xs text-slate-500">لطفاً فیلترهای دیگر را انتخاب فرمایید.</p>
            </div>
        <?php endif; ?>

        <!-- City Navigation Directory -->
        <?php if (!empty($cities) && !is_wp_error($cities)) : ?>
            <div class="mt-16 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8">
                <h3 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span>آرشیو پروژه‌ها بر اساس شهر و استان:</span>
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

    </section>

    <!-- Bottom CTA Section (BUG-INT-24) -->
    <?php if (function_exists('es_is_on') ? es_is_on('arc_prj_cta', true) : true) : ?>
        <?php get_template_part('template-parts/home/section-contact-cta'); ?>
    <?php endif; ?>

</main>

<?php
get_footer();
