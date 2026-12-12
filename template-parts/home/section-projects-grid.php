<?php
/**
 * Home Section: section-projects-grid
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$projQuery = new \WP_Query([
    'post_type'      => 'projects',
    'posts_per_page' => 10,
    'post_status'    => 'publish',
    'no_found_rows'  => true,
]);
$homeProjCardStyle = function_exists('es_resolve_card_style')
    ? es_resolve_card_style('home_projects_card_style', 'project_card_style', 'card-1')
    : 'card-1';
$toFaDigits = static fn (int $n): string => function_exists('es_fa_num') ? es_fa_num((string) $n) : (string) $n;

$tunnelSlugs = ['light-tunnel', 'تونل-نوری', 'تونل-کمانی', 'تونل-نوری-قلبی', 'تونل-نیم-ارک', 'light-tree', 'درخت-نوری'];
$urbanSlugs  = ['square-lighting', 'field-lighting', 'urban-lighting', 'luminous-elements', 'street-lighting', 'bridge-lighting'];

$portfolioItems = [];
if ($projQuery->have_posts()) {
    $allFetched = [];
    while ($projQuery->have_posts()) {
        $projQuery->the_post();
        $pid   = (int) get_the_ID();
        $terms = function_exists('get_the_terms') ? get_the_terms($pid, 'project_type') : [];
        $slugs = (!empty($terms) && !is_wp_error($terms)) ? wp_list_pluck($terms, 'slug') : [];
        $cats  = ['all'];
        if (array_intersect($slugs, $tunnelSlugs)) {
            $cats[] = 'tunnel';
        }
        if (array_intersect($slugs, $urbanSlugs)) {
            $cats[] = 'urban';
        }
        if (count($cats) === 1) {
            $cats[] = 'urban';
        }
        $allFetched[] = [
            'id'   => $pid,
            'cats' => $cats,
        ];
    }
    wp_reset_postdata();

    // Pick up to 5 balanced unique projects (preserving both tunnel and urban representation without repeating cards)
    $selectedIds = [];
    foreach ($allFetched as $row) {
        if (in_array('tunnel', $row['cats'], true) && count($portfolioItems) < 3) {
            $portfolioItems[] = $row;
            $selectedIds[]    = $row['id'];
        }
    }
    foreach ($allFetched as $row) {
        if (!in_array($row['id'], $selectedIds, true) && in_array('urban', $row['cats'], true) && count($portfolioItems) < 5) {
            $portfolioItems[] = $row;
            $selectedIds[]    = $row['id'];
        }
    }
    foreach ($allFetched as $row) {
        if (!in_array($row['id'], $selectedIds, true) && count($portfolioItems) < 5) {
            $portfolioItems[] = $row;
            $selectedIds[]    = $row['id'];
        }
    }
} else {
    $portfolioItems = [
        [
            'id' => 0, 'cats' => ['all', 'urban'], 'title' => 'اجرای پروژه نیم هرم نوری اهواز', 'type' => 'المان‌های نورانی', 'city' => 'اهواز', 'finish_time' => '۱۴۰۳', 'image' => es_asset('images/light-element.webp'), 'permalink' => home_url('/projects/ahvaz-semi-pyramid-light/'),
        ],
        [
            'id' => 0, 'cats' => ['all', 'urban'], 'title' => 'نورپردازی میدان شهدای جهان اسلام اصفهان', 'type' => 'نورپردازی میدان', 'city' => 'اصفهان', 'finish_time' => '۱۴۰۱', 'image' => es_asset('images/light-sphere.webp'), 'permalink' => home_url('/projects/esfahan-shohada-square/'),
        ],
        [
            'id' => 0, 'cats' => ['all', 'tunnel'], 'title' => 'تونل نوری نیم‌آرک استان البرز', 'type' => 'تونل نوری', 'city' => 'استان البرز', 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.webp'), 'permalink' => home_url('/projects/half-arch-tunnel-alborz/'),
        ],
        [
            'id' => 0, 'cats' => ['all', 'tunnel'], 'title' => 'تونل نوری ۹۰ درجه استان البرز', 'type' => 'تونل نوری', 'city' => 'استان البرز', 'finish_time' => '۱۴۰۲', 'image' => es_asset('images/light-tunnel.webp'), 'permalink' => home_url('/projects/tunnel-90-alborz/'),
        ],
        [
            'id' => 0, 'cats' => ['all', 'tunnel'], 'title' => 'المان درخت نوری آرتام دو طبقه', 'type' => 'درخت نوری', 'city' => 'اصفهان', 'finish_time' => '۱۴۰۴', 'image' => es_asset('images/light-tree.webp'), 'permalink' => home_url('/projects/artam-tree-midan/'),
        ],
    ];
}

$countAll    = count($portfolioItems);
$countTunnel = 0;
$countUrban  = 0;
foreach ($portfolioItems as $pItem) {
    if (in_array('tunnel', $pItem['cats'], true)) {
        $countTunnel++;
    }
    if (in_array('urban', $pItem['cats'], true)) {
        $countUrban++;
    }
}
?>
<section aria-label="گالری نمونه‌کارها و پروژه‌های اجراشده عرفان صنعت" class="relative z-10 mx-auto max-w-[1300px] px-4 pt-2 pb-12 sm:px-6 sm:pb-16 lg:px-8">
    <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200/85 bg-white p-5 sm:flex-row sm:items-center sm:p-6">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-extrabold text-emerald-700">
                <span aria-hidden="true" class="h-3 w-1 rounded-full bg-emerald-600"></span>
                <span><?php echo esc_html(function_exists('es_opt') ? es_opt('urban_kicker') : 'المان‌های نمادین میادین'); ?></span>
            </div>
            <h2 class="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('urban_title') : 'طراحی و ساخت المان‌های نوری حجمی، خورشیدنما و درختان نوری هوشمند'); ?>
            </h2>
            <?php $urbanDesc = function_exists('es_opt') ? es_opt('urban_desc') : 'المان‌های نوری عرفان صنعت با مقاومت در برابر شرایط سخت اقلیمی، باد شدید و بارندگی با رنگ پودری الکترواستاتیک کوره ساخته می‌شوند.'; if (!empty($urbanDesc)) : ?>
            <p class="mt-1 text-xs font-medium text-slate-600"><?php echo esc_html($urbanDesc); ?></p>
            <?php endif; ?>
        </div>
        <div role="tablist" aria-label="دسته‌بندی نمونه‌کارها" class="inline-flex flex-nowrap items-center gap-1.5 overflow-x-auto no-scrollbar rounded-2xl border border-slate-200/85 bg-[#f6f8f7] p-1.5 max-w-full">
            <button type="button" role="tab" aria-selected="true" data-home2-port-tab="all" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap bg-emerald-700 text-white shadow-xs">
                <span><?php esc_html_e('همه سازه‌های نوری', 'erfansanat'); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums bg-white/20 text-white"><?php echo esc_html($toFaDigits($countAll)); ?></span>
            </button>
            <button type="button" role="tab" aria-selected="false" data-home2-port-tab="tunnel" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-600 hover:bg-white/80 hover:text-slate-900">
                <span><?php esc_html_e('تونل و درخت نوری', 'erfansanat'); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums bg-slate-200/75 text-slate-600"><?php echo esc_html($toFaDigits($countTunnel)); ?></span>
            </button>
            <button type="button" role="tab" aria-selected="false" data-home2-port-tab="urban" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-600 hover:bg-white/80 hover:text-slate-900">
                <span><?php esc_html_e('میادین و بلوار', 'erfansanat'); ?></span>
                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums bg-slate-200/75 text-slate-600"><?php echo esc_html($toFaDigits($countUrban)); ?></span>
            </button>
        </div>
    </div>

    <!-- Single Deduplicated Filterable Projects Grid (No hidden duplicate panels) -->
    <div data-home2-port-grid="true" class="grid mt-5 grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <?php
        global $post;
        $prevPost = $post ?? null;
        foreach ($portfolioItems as $pItem) :
            $catAttr = implode(' ', $pItem['cats']);
            echo '<div data-home2-port-item="' . esc_attr($catAttr) . '" class="flex flex-col [&>*]:h-full">';
            if ((int) $pItem['id'] > 0) {
                $itemPost = get_post((int) $pItem['id']);
                if ($itemPost instanceof \WP_Post) {
                    $post = $itemPost;
                    setup_postdata($post);
                    get_template_part('template-parts/cards/card-project', null, [
                        'id'    => (int) $pItem['id'],
                        'style' => $homeProjCardStyle,
                    ]);
                }
            } else {
                $pItem['style'] = $homeProjCardStyle;
                get_template_part('template-parts/cards/card-project', null, $pItem);
            }
            echo '</div>';
        endforeach;
        if ($prevPost instanceof \WP_Post) {
            $post = $prevPost;
            setup_postdata($post);
        } else {
            wp_reset_postdata();
        }
        ?>
    </div>

    <div class="mt-6 flex justify-center">
        <a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="group inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200/90 bg-white px-6 py-3 text-xs sm:text-sm font-extrabold text-slate-800 transition-colors hover:border-emerald-400 hover:text-emerald-800">
            <span><?php esc_html_e('مشاهده آرشیو کامل پروژه‌ها', 'erfansanat'); ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 text-emerald-700 transition-transform group-hover:-translate-y-0.5 group-hover:-translate-x-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
        </a>
    </div>
</section>
