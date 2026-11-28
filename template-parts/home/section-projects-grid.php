<?php
/**
 * Home Section: section-projects-grid
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$projQuery = new \WP_Query([
    'post_type'      => 'projects',
    'posts_per_page' => 5,
    'post_status'    => 'publish',
]);
$homeProjCardStyle = function_exists('es_resolve_card_style')
    ? es_resolve_card_style('home_projects_card_style', 'project_card_style', 'card-1')
    : 'card-1';
?>
<section aria-label="گالری نمونه‌کارها و پروژه‌های اجراشده عرفان صنعت" class="relative z-10 mx-auto max-w-[1300px] px-4 pt-2 pb-12 sm:px-6 sm:pb-16 lg:px-8">
    <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200/85 bg-white p-5 sm:flex-row sm:items-center sm:p-6">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-extrabold text-emerald-700">
                <span aria-hidden="true" class="h-3 w-1 rounded-full bg-emerald-600"></span>
                <span><?php echo esc_html(function_exists('es_opt') ? es_opt('urban_kicker', 'آرشیو تفکیکی پروژه‌های اجرایی') : 'آرشیو تفکیکی پروژه‌های اجرایی'); ?></span>
            </div>
            <h3 class="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('urban_title', 'نمونه‌کارهای اجراشده در <span class="text-emerald-700">کلان‌شهرهای کشور</span>') : 'نمونه‌کارهای اجراشده در <span class="text-emerald-700">کلان‌شهرهای کشور</span>'); ?>
            </h3>
            <?php $urbanDesc = function_exists('es_opt') ? es_opt('urban_desc', '') : ''; if (!empty($urbanDesc)) : ?>
            <p class="mt-1 text-xs font-medium text-slate-600"><?php echo esc_html($urbanDesc); ?></p>
            <?php endif; ?>
        </div>
        <div role="tablist" aria-label="دسته‌بندی نمونه‌کارها" class="inline-flex flex-nowrap items-center gap-1.5 overflow-x-auto no-scrollbar rounded-2xl border border-slate-200/85 bg-[#f6f8f7] p-1.5 max-w-full">
            <button type="button" role="tab" aria-selected="true" data-home2-port-tab="all" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap bg-emerald-700 text-white shadow-xs">
                <span><?php esc_html_e('همه سازه‌های نوری', 'erfansanat'); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums bg-white/20 text-white">۵</span>
            </button>
            <button type="button" role="tab" aria-selected="false" data-home2-port-tab="tunnel" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-600 hover:bg-white/80 hover:text-slate-900">
                <span><?php esc_html_e('تونل و درخت نوری', 'erfansanat'); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums bg-slate-200/75 text-slate-600">۵</span>
            </button>
            <button type="button" role="tab" aria-selected="false" data-home2-port-tab="urban" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-600 hover:bg-white/80 hover:text-slate-900">
                <span><?php esc_html_e('میادین و بلوار', 'erfansanat'); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums bg-slate-200/75 text-slate-600">۵</span>
            </button>
        </div>
    </div>

    <!-- Panel 1: All Projects -->
    <div data-home2-port-panel="all" class="grid mt-5 grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <?php
        if ($projQuery->have_posts()) :
            while ($projQuery->have_posts()) : $projQuery->the_post();
                get_template_part('template-parts/cards/card-project', null, ['id' => get_the_ID(), 'style' => $homeProjCardStyle]);
            endwhile;
            wp_reset_postdata();
        else :
            // Static fallbacks
            get_template_part('template-parts/cards/card-project', null, [
                'id'          => 0,
                'style'       => $homeProjCardStyle,
                'title'       => 'اجرای پروژه نیم هرم نوری اهواز',
                'type'        => 'المان‌های نورانی',
                'city'        => 'اهواز',
                'finish_time' => '۱۴۰۳',
                'image'       => es_asset('images/light-element.jpg'),
                'permalink'   => home_url('/projects/ahvaz-semi-pyramid-light/'),
            ]);
            get_template_part('template-parts/cards/card-project', null, [
                'id'          => 0,
                'style'       => $homeProjCardStyle,
                'title'       => 'نورپردازی میدان شهدای جهان اسلام اصفهان',
                'type'        => 'نورپردازی میدان',
                'city'        => 'اصفهان',
                'finish_time' => '۱۴۰۱',
                'image'       => es_asset('images/light-sphere.jpg'),
                'permalink'   => home_url('/projects/esfahan-shohada-square/'),
            ]);
            get_template_part('template-parts/cards/card-project', null, [
                'id'          => 0,
                'style'       => $homeProjCardStyle,
                'title'       => 'تونل نوری نیم‌آرک استان البرز',
                'type'        => 'تونل نوری',
                'city'        => 'استان البرز',
                'finish_time' => '۱۴۰۲',
                'image'       => es_asset('images/light-tunnel.jpg'),
                'permalink'   => home_url('/projects/half-arch-tunnel-alborz/'),
            ]);
            get_template_part('template-parts/cards/card-project', null, [
                'id'          => 0,
                'style'       => $homeProjCardStyle,
                'title'       => 'تونل نوری ۹۰ درجه استان البرز',
                'type'        => 'تونل نوری',
                'city'        => 'استان البرز',
                'finish_time' => '۱۴۰۲',
                'image'       => es_asset('images/light-tunnel.jpg'),
                'permalink'   => home_url('/projects/tunnel-90-alborz/'),
            ]);
            get_template_part('template-parts/cards/card-project', null, [
                'id'          => 0,
                'style'       => $homeProjCardStyle,
                'title'       => 'تونل قلبی شهدای خورسند',
                'type'        => 'تونل نوری',
                'city'        => 'خورسند',
                'finish_time' => '۱۴۰۳',
                'image'       => es_asset('images/light-tunnel.jpg'),
                'permalink'   => home_url('/projects/heart-tunnel-khorsand/'),
            ]);
        endif;
        ?>
    </div>

    <!-- Panel 2: Tunnel & Tree Projects -->
    <div data-home2-port-panel="tunnel" class="hidden mt-5 grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <?php
        $tunnelQuery = new \WP_Query([
            'post_type'      => 'projects',
            'posts_per_page' => 5,
            'tax_query'      => [
                [
                    'taxonomy' => 'project_type',
                    'field'    => 'slug',
                    'terms'    => ['light-tunnel', 'light-tree'],
                ],
            ],
        ]);
        if ($tunnelQuery->have_posts()) :
            while ($tunnelQuery->have_posts()) : $tunnelQuery->the_post();
                get_template_part('template-parts/cards/card-project', null, ['id' => get_the_ID(), 'style' => $homeProjCardStyle]);
            endwhile;
            wp_reset_postdata();
        else :
            get_template_part('template-parts/cards/card-project', null, [
                'id' => 0, 'style' => $homeProjCardStyle, 'title' => 'تونل نوری نیم‌آرک استان البرز', 'type' => 'تونل نوری', 'city' => 'استان البرز', 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.jpg'), 'permalink' => home_url('/projects/half-arch-tunnel-alborz/'),
            ]);
            get_template_part('template-parts/cards/card-project', null, [
                'id' => 0, 'style' => $homeProjCardStyle, 'title' => 'المان درخت نوری آرتام دو طبقه', 'type' => 'درخت نوری', 'city' => 'اصفهان', 'finish_time' => '۱۴۰۴', 'image' => es_asset('images/light-tree.jpg'), 'permalink' => home_url('/projects/artam-tree-midan/'),
            ]);
        endif;
        ?>
    </div>

    <!-- Panel 3: Urban & Square Projects -->
    <div data-home2-port-panel="urban" class="hidden mt-5 grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <?php
        $urbanQuery = new \WP_Query([
            'post_type'      => 'projects',
            'posts_per_page' => 5,
            'tax_query'      => [
                [
                    'taxonomy' => 'project_type',
                    'field'    => 'slug',
                    'terms'    => ['square-lighting', 'urban-lighting', 'luminous-elements'],
                ],
            ],
        ]);
        if ($urbanQuery->have_posts()) :
            while ($urbanQuery->have_posts()) : $urbanQuery->the_post();
                get_template_part('template-parts/cards/card-project', null, ['id' => get_the_ID(), 'style' => $homeProjCardStyle]);
            endwhile;
            wp_reset_postdata();
        else :
            get_template_part('template-parts/cards/card-project', null, [
                'id' => 0, 'style' => $homeProjCardStyle, 'title' => 'نورپردازی میدان شهدای جهان اسلام اصفهان', 'type' => 'نورپردازی میدان', 'city' => 'اصفهان', 'finish_time' => '۱۴۰۱', 'image' => es_asset('images/light-sphere.jpg'), 'permalink' => home_url('/projects/esfahan-shohada-square/'),
            ]);
        endif;
        ?>
    </div>

    <div class="mt-6 flex justify-center">
        <a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="group inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200/90 bg-white px-6 py-3 text-xs sm:text-sm font-extrabold text-slate-800 transition-colors hover:border-emerald-400 hover:text-emerald-800">
            <span><?php esc_html_e('مشاهده آرشیو کامل پروژه‌ها', 'erfansanat'); ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 text-emerald-700 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
        </a>
    </div>
</section>
