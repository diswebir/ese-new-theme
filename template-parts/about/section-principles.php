<?php
/**
 * About Page Section: Core Principles & Nationwide Banner
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$title = (string) es_opt('about_principles_title', __('اصول بنیادین <span class="text-emerald-700">عرفان صنعت</span>', 'erfansanat'));

$defaultItems = [
    ['icon' => 'badge-check', 'title' => __('تعهد به کیفیت', 'erfansanat'), 'desc' => __('رعایت سخت‌گیرانه استانداردهای فنی در تمام مراحل تولید', 'erfansanat')],
    ['icon' => 'target', 'title' => __('نوآوری در طراحی', 'erfansanat'), 'desc' => __('خلق المان‌های نوری منحصربه‌فرد با فناوری‌های نوین', 'erfansanat')],
    ['icon' => 'leaf', 'title' => __('استانداردهای زیست‌محیطی', 'erfansanat'), 'desc' => __('چیپ‌های LED پربازده و مصرف انرژی بهینه', 'erfansanat')],
    ['icon' => 'heart-handshake', 'title' => __('مشتری‌مداری', 'erfansanat'), 'desc' => __('از مشاوره رایگان تا ۵ سال خدمات پس از فروش', 'erfansanat')],
];
$items = es_opt('about_principles_items', $defaultItems);
if (!is_array($items) || empty($items)) {
    $items = $defaultItems;
}

$bannerTitle   = (string) es_opt('about_banner_title', __('درخشش در جای‌جای ایران و فراتر از مرزها', 'erfansanat'));
$bannerDesc    = (string) es_opt('about_banner_desc', __('درخشش محصولات عرفان صنعت در سراسر ایران، گواهی بر تعهد بی‌چون و چرای ما به کیفیت، نوآوری و زیبایی است. از کلان‌شهرهای پویا تا شهرهای کوچک و صمیمی، نور عرفان صنعت نمادی از پیشرفت، توسعه پایدار و تعهد به آینده‌ای روشن‌تر است. اعتماد شما بزرگ‌ترین سرمایه ماست و تمامی محصولات ما با ۲۴ ماه گارانتی و ۵ سال خدمات پس از فروش ارائه می‌شوند.', 'erfansanat'));
$bannerBtnText = (string) es_opt('about_banner_btn_text', __('مشاهده پروژه‌ها', 'erfansanat'));
$bannerBtnUrl  = (string) es_opt('about_banner_btn_url', '/projects/');
if ($bannerBtnUrl !== '' && strpos($bannerBtnUrl, 'http') !== 0 && strpos($bannerBtnUrl, '#') !== 0) {
    $bannerBtnUrl = home_url($bannerBtnUrl);
}

$iconsMap = [
    'badge-check'     => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-6 w-6 text-emerald-700" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    'target'          => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-target h-6 w-6 text-emerald-700" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg>',
    'leaf'            => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-leaf h-6 w-6 text-emerald-700" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"></path><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"></path></svg>',
    'heart-handshake' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-heart-handshake h-6 w-6 text-emerald-700" aria-hidden="true"><path d="M19.414 14.414C21 12.828 22 11.5 22 9.5a5.5 5.5 0 0 0-9.591-3.676.6.6 0 0 1-.818.001A5.5 5.5 0 0 0 2 9.5c0 2.3 1.5 4 3 5.5l5.535 5.362a2 2 0 0 0 2.879.052 2.12 2.12 0 0 0-.004-3 2.124 2.124 0 1 0 3-3 2.124 2.124 0 0 0 3.004 0 2 2 0 0 0 0-2.828l-1.881-1.882a2.41 2.41 0 0 0-3.409 0l-1.71 1.71a2 2 0 0 1-2.828 0 2 2 0 0 1 0-2.828l2.823-2.762"></path></svg>',
];
?>
<section class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
    <?php if ($title !== '') : ?>
        <div data-custom="0">
            <h2 class="mb-12 text-center text-2xl font-extrabold text-slate-900 lg:text-3xl">
                <?php echo wp_kses_post($title); ?>
            </h2>
        </div>
    <?php endif; ?>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach (array_values($items) as $idx => $item) :
            $iconKey = strtolower(trim((string) ($item['icon'] ?? 'badge-check')));
            $iconSvg = $iconsMap[$iconKey] ?? $iconsMap['badge-check'];
            $delay   = 0.05 + ($idx * 0.07);
            ?>
            <div data-custom="<?php echo esc_attr((string) $delay); ?>">
                <div class="card-light flex h-full flex-col gap-4 rounded-3xl p-7">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl border border-emerald-200 bg-emerald-50">
                        <?php echo $iconSvg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                    <h3 class="text-lg font-extrabold text-slate-900"><?php echo esc_html((string) ($item['title'] ?? '')); ?></h3>
                    <p class="text-[13.5px] leading-7 text-slate-600"><?php echo esc_html((string) ($item['desc'] ?? '')); ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($bannerTitle !== '' || $bannerDesc !== '') : ?>
        <div data-custom="0.15">
            <div class="mt-16 grid items-center gap-8 rounded-[2rem] border border-emerald-100 bg-emerald-50/60 p-8 lg:grid-cols-[auto_1fr_auto] lg:p-12">
                <span class="mx-auto grid h-20 w-20 place-items-center rounded-3xl bg-white shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-earth h-10 w-10 text-emerald-600" aria-hidden="true"><path d="M21.54 15H17a2 2 0 0 0-2 2v4.54"></path><path d="M7 3.34V5a3 3 0 0 0 3 3a2 2 0 0 1 2 2c0 1.1.9 2 2 2a2 2 0 0 0 2-2c0-1.1.9-2 2-2h3.17"></path><path d="M11 21.95V18a2 2 0 0 0-2-2a2 2 0 0 1-2-2v-1a2 2 0 0 0-2-2H2.05"></path><circle cx="12" cy="12" r="10"></circle></svg>
                </span>
                <div>
                    <h3 class="text-xl font-extrabold text-slate-900"><?php echo esc_html($bannerTitle); ?></h3>
                    <p class="mt-3 max-w-3xl text-[14.5px] leading-8 text-slate-600"><?php echo esc_html($bannerDesc); ?></p>
                </div>
                <?php if ($bannerBtnText !== '') : ?>
                    <a href="<?php echo esc_url($bannerBtnUrl); ?>" class="group flex shrink-0 items-center gap-2.5 self-center rounded-full bg-emerald-600 px-7 py-3.5 text-[14px] font-extrabold text-white transition-all hover:bg-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-round h-4.5 w-4.5" aria-hidden="true"><path d="M18 21a8 8 0 0 0-16 0"></path><circle cx="10" cy="8" r="5"></circle><path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3"></path></svg>
                        <?php echo esc_html($bannerBtnText); ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4 transition-transform group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
