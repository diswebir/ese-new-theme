<?php
/**
 * Home Section: section-timeline
 * Interactive Sticky Scrollytelling History Timeline (1378 - 1405)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$timelineKicker = function_exists('es_opt') ? es_opt('timeline_kicker', 'مسیر رشد و تکامل صنعتی') : 'مسیر رشد و تکامل صنعتی';
$timelineTitle  = function_exists('es_opt') ? es_opt('timeline_title', 'تاریخچه و دستاوردهای <span class="text-emerald-700">عرفان صنعت اصفهان (۱۳۷۸ تا ۱۴۰۵)</span>') : 'تاریخچه و دستاوردهای <span class="text-emerald-700">عرفان صنعت اصفهان (۱۳۷۸ تا ۱۴۰۵)</span>';
$timelineDesc   = function_exists('es_opt') ? es_opt('timeline_desc', 'بیش از دو دهه مهندسی و بومی‌سازی؛ از تاسیس کارخانه در سال ۱۳۷۸ تا عبور از ۸۵۰ پروژه شهری و ورود به صنعت نیروگاه‌های خورشیدی با برند «سانیرما» در سال ۱۴۰۵') : 'بیش از دو دهه مهندسی و بومی‌سازی؛ از تاسیس کارخانه در سال ۱۳۷۸ تا عبور از ۸۵۰ پروژه شهری و ورود به صنعت نیروگاه‌های خورشیدی با برند «سانیرما» در سال ۱۴۰۵';

$milestones = [
    [
        'year'       => '۱۳۷۸',
        'step'       => '۱',
        'badge'      => 'فاز تاسیس صنعتی',
        'title'      => 'تاسیس مجموعه و آغاز تولید صنعتی',
        'subtitle'   => 'شروع یک حرکت مهندسی هدفمند در صنعت روشنایی اصفهان',
        'desc'       => 'شرکت عرفان صنعت اصفهان فعالیت تخصصی خود را با هدف بومی‌سازی تجهیزات روشنایی و سازه‌های نوری شهری آغاز کرد. تمرکز بر کیفیت عایق‌بندی و طول عمر بالا از همان روز نخست، پایه‌گذار اعتماد شهرداری‌های سراسر کشور به محصولات ESE شد.',
        'kpi1_label' => 'ظرفیت خط تولید',
        'kpi1_value' => 'فاز نخست صنعتی',
        'kpi2_label' => 'حوزه تخصصی',
        'kpi2_value' => 'المان‌های نوری شهری',
        'footer'     => 'با اسکرول به پایین سال بعد را ببینید',
        'img_main'   => 'images/hero.jpg',
        'img_top'    => 'images/light-tunnel.jpg',
        'img_bottom' => 'images/light-tree.jpg',
        'caption'    => 'دستاوردهای اجرایی سال ۱۳۷۸',
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۳۹۲',
        'step'       => '۲',
        'badge'      => 'استاندارد IP68',
        'title'      => 'راه‌اندازی خط تزریق مستقیم ریسه‌های IP68',
        'subtitle'   => 'تولید انبوه ریسه‌های سوزنی، بلوطی و فندقی ضدآب',
        'desc'       => 'با تجهیز کارخانه به ماشین‌آلات تمام‌اتوماتیک تزریق PVC و پلی‌کربنات، تولید ریسه‌های ال‌ای‌دی با استاندارد واقعی IP68 آغاز گردید تا مشکل نفوذ آب و سوختن لامپ‌ها در فضای باز شهری برای همیشه برطرف شود.',
        'kpi1_label' => 'درجه حفاظت',
        'kpi1_value' => 'استاندارد واقعی IP68',
        'kpi2_label' => 'تکنولوژی ساخت',
        'kpi2_value' => 'تزریق مستقیم پلیمری',
        'footer'     => 'با اسکرول به پایین سال بعد را ببینید',
        'img_main'   => 'images/light-tunnel.jpg',
        'img_top'    => 'images/hero.jpg',
        'img_bottom' => 'images/light-sphere.jpg',
        'caption'    => 'دستاوردهای اجرایی سال ۱۳۹۲',
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۳۹۷',
        'step'       => '۳',
        'badge'      => 'هوشمندسازی NRF',
        'title'      => 'تولید درختان نوری هوشمند و پوینت‌لایت پیکسلی',
        'subtitle'   => 'ورود به عرصه نورپردازی هوشمند فول‌کالر (RGB / DMX)',
        'desc'       => 'طراحی و ساخت درختان نوری هوشمند مدل دلسا و آرتام با تنه کامپوزیت نشکن و بردهای کنترل مرکزی بی‌سیم (NRF)، تحولی بزرگ در زیباسازی میادین و پارک‌های شهری ایجاد نمود.',
        'kpi1_label' => 'کنترلر مرکزی',
        'kpi1_value' => 'همگام‌سازی بی‌سیم NRF',
        'kpi2_label' => 'طول عمر مفید',
        'kpi2_value' => 'بیش از ۵۰,۰۰۰ ساعت',
        'footer'     => 'با اسکرول به پایین سال بعد را ببینید',
        'img_main'   => 'images/light-tree.jpg',
        'img_top'    => 'images/light-sphere.jpg',
        'img_bottom' => 'images/light-tunnel.jpg',
        'caption'    => 'دستاوردهای اجرایی سال ۱۳۹۷',
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۴۰۱',
        'step'       => '۴',
        'badge'      => 'گواهینامه‌های رسمی',
        'title'      => 'اخذ گواهینامه ISO 9001:2015 و کدهای GS1',
        'subtitle'   => 'تثبیت جایگاه دانش‌بنیان و تامین‌کننده رسمی سامانه ستاد',
        'desc'       => 'دریافت گواهینامه‌های بین‌المللی مدیریت کیفیت، ثبت ملی کالاها در سامانه ایران‌کد (GS1) و حضور فعال در سامانه تدارکات الکترونیکی دولت (ستاد) جهت تسهیل خریدهای سازمانی شهرداری‌ها.',
        'kpi1_label' => 'استاندارد کیفیت',
        'kpi1_value' => 'ISO 9001:2015',
        'kpi2_label' => 'شناسه کالا',
        'kpi2_value' => 'ثبت رسمی ایران‌کد GS1',
        'footer'     => 'با اسکرول به پایین سال بعد را ببینید',
        'img_main'   => 'images/light-sphere.jpg',
        'img_top'    => 'images/light-tree.jpg',
        'img_bottom' => 'images/hero.jpg',
        'caption'    => 'دستاوردهای اجرایی سال ۱۴۰۱',
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۴۰۴',
        'step'       => '۵',
        'badge'      => '+۸۵۰ پروژه شهری',
        'title'      => 'عبور از مرز ۸۵۰ پروژه موفق در ایران و عراق',
        'subtitle'   => 'توسعه سبد محصولات به بیش از ۹۰ تجهیز تخصصی نوری',
        'desc'       => 'عرفان صنعت اصفهان به عنوان مرجع نخست طراحی و تولید المان‌های نوری شهری، علاوه بر پوشش کامل کلان‌شهرهای ایران، اجرای پروژه‌های شاخص نورپردازی در شهرهای مذهبی و تجاری عراق را نیز در کارنامه خود ثبت کرد.',
        'kpi1_label' => 'پروژه‌های اجرا شده',
        'kpi1_value' => '+۸۵۰ پروژه شهری',
        'kpi2_label' => 'تنوع محصولات',
        'kpi2_value' => '+۹۰ محصول تخصصی',
        'footer'     => 'با اسکرول به پایین سال بعد را ببینید',
        'img_main'   => 'images/light-tunnel.jpg',
        'img_top'    => 'images/light-tree.jpg',
        'img_bottom' => 'images/hero.jpg',
        'caption'    => 'دستاوردهای اجرایی سال ۱۴۰۴',
        'icon'       => 'award',
        'theme'      => 'emerald',
    ],
    [
        'year'       => '۱۴۰۵',
        'step'       => '۶',
        'badge'      => 'برند سانیرما (Sunirma)',
        'title'      => 'ورود به حوزه تولید نیروگاه‌های خورشیدی با برند سانیرما',
        'subtitle'   => 'توسعه زیرساخت‌های انرژی پاک و سامانه‌های فتوولتائیک صنعتی',
        'desc'       => 'در سال ۱۴۰۵، شرکت دانش‌بنیان عرفان صنعت اصفهان با راه‌اندازی برند تخصصی «سانیرما» (Sunirma) وارد عرصه طراحی، تولید سازه‌ها و احداث نیروگاه‌های خورشیدی و سامانه‌های روشنایی سولار شد تا تجربه دو دهه مهندسی برق و سازه را در خدمت تولید انرژی تجدیدپذیر قرار دهد.',
        'kpi1_label' => 'برند تخصصی انرژی خورشیدی',
        'kpi1_value' => 'سانیرما (Sunirma)',
        'kpi2_label' => 'حوزه فعالیت جدید',
        'kpi2_value' => 'تولید و احداث نیروگاه خورشیدی',
        'footer'     => 'آخرین دستاورد (۱۴۰۵ — برند سانیرما)',
        'img_main'   => 'images/sun-light.jpg',
        'img_top'    => 'images/factory.jpg',
        'img_bottom' => 'images/hero.jpg',
        'caption'    => 'نیروگاه‌های خورشیدی برند سانیرما — ۱۴۰۵',
        'icon'       => 'sun',
        'theme'      => 'solar',
    ],
];

$totalMilestones = count($milestones);
$assetFn         = function_exists('es_asset') ? 'es_asset' : static fn(string $p): string => $p;
?>
<section id="company-history" data-history-scroll-track="true" data-history-total="<?php echo esc_attr((string) $totalMilestones); ?>" aria-label="تاریخچه شرکت دانش‌بنیان عرفان صنعت اصفهان" class="es-tl-section relative mx-auto max-w-[1300px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-4">
    <div data-history-runway="true" class="es-tl-runway">
        <div data-history-sticky="true" data-history-stage="true" class="es-tl-sticky">
            <div class="mx-auto flex max-w-2xl flex-col items-center gap-2 text-center">
                <div data-history-reveal="0">
                    <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                        <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                        <span><?php echo esc_html($timelineKicker); ?></span>
                    </div>
                </div>
                <div data-history-reveal="1">
                    <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post($timelineTitle); ?></h2>
                </div>
                <div data-history-reveal="2">
                    <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html($timelineDesc); ?></p>
                </div>
            </div>

            <div data-history-reveal="3" class="es-tl-nav-card mt-5 rounded-3xl p-3.5 sm:p-4">
                <div class="mb-3.5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2 text-xs font-extrabold text-slate-700">
                        <span class="es-tl-pulse-dot" aria-hidden="true"></span>
                        <span>مسیر تکامل صنعتی شرکت</span>
                        <span class="text-slate-300" aria-hidden="true">·</span>
                        <span data-history-step-label="true" class="font-black text-emerald-700 tabular-nums">گام ۱ از ۶ (سال ۱۳۷۸)</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="hidden text-[11px] font-bold text-slate-400 sm:inline">با اسکرول یا کلیک بین سال‌ها حرکت کنید</span>
                        <div class="h-2 w-32 overflow-hidden rounded-full bg-slate-100 sm:w-44" aria-hidden="true">
                            <div data-history-progress-bar="true" style="width:17%" class="es-tl-progress-bar h-full rounded-full"></div>
                        </div>
                    </div>
                </div>

                <div class="es-tl-rail-wrap">
                    <div class="es-tl-rail" aria-hidden="true">
                        <div data-history-rail-fill="true" class="es-tl-rail-fill" style="width:0%"></div>
                    </div>
                    <div class="es-tl-tabs grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6" role="tablist" aria-label="سال‌های شاخص تاریخچه شرکت">
                        <?php foreach ($milestones as $idx => $m) :
                            $isFirst = ($idx === 0);
                            $state   = $isFirst ? 'active' : 'upcoming';
                        ?>
                        <button
                            type="button"
                            role="tab"
                            aria-selected="<?php echo $isFirst ? 'true' : 'false'; ?>"
                            data-home2-history-btn="<?php echo esc_attr((string) $idx); ?>"
                            data-state="<?php echo esc_attr($state); ?>"
                            data-theme="<?php echo esc_attr($m['theme']); ?>"
                            class="es-tl-tab group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right cursor-pointer"
                        >
                            <div class="flex w-full items-center justify-between gap-1.5">
                                <span class="es-tl-tab-year text-sm sm:text-base font-black tabular-nums"><?php echo esc_html($m['year']); ?></span>
                                <span class="es-tl-tab-step inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums">
                                    <span class="es-tl-step-num"><?php echo esc_html($m['step']); ?></span>
                                    <svg class="es-tl-step-check" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                </span>
                            </div>
                            <span class="es-tl-tab-badge mt-1 line-clamp-1 text-[10.5px] font-bold"><?php echo esc_html($m['badge']); ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div data-history-reveal="4" class="es-tl-deck mt-4" data-dir="next">
                <?php foreach ($milestones as $idx => $m) :
                    $isFirst    = ($idx === 0);
                    $panelClass = 'es-tl-panel card-light items-center gap-6 rounded-3xl p-5 sm:p-7 lg:grid lg:grid-cols-12 lg:gap-10';
                    if ($isFirst) {
                        $panelClass .= ' is-active';
                    }
                    $isSolar = ($m['theme'] === 'solar');
                ?>
                <div
                    data-home2-history-panel="<?php echo esc_attr((string) $idx); ?>"
                    data-history-theme="<?php echo esc_attr($m['theme']); ?>"
                    class="<?php echo esc_attr($panelClass); ?>"
                >
                    <span class="es-tl-watermark tabular-nums" aria-hidden="true"><?php echo esc_html($m['year']); ?></span>

                    <div class="relative z-10 text-right lg:col-span-6">
                        <div class="es-tl-stagger es-tl-stagger-1 flex flex-wrap items-center gap-2">
                            <span class="es-tl-year-pill inline-flex items-center gap-1.5 rounded-xl px-3 py-1 text-xs font-black tabular-nums">
                                <?php if ($m['icon'] === 'sun') : ?>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sun h-4 w-4 text-amber-500" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>
                                <?php else : ?>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4 text-emerald-600" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                                <?php endif; ?>
                                <span>سال <?php echo esc_html($m['year']); ?> خورشیدی</span>
                            </span>
                            <span class="es-tl-phase-pill rounded-xl px-3 py-1 text-[11px] font-extrabold"><?php echo esc_html($m['badge']); ?></span>
                        </div>

                        <div class="es-tl-stagger es-tl-stagger-2">
                            <h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html($m['title']); ?></h3>
                            <div class="mt-1.5 text-xs font-extrabold <?php echo $isSolar ? 'text-amber-700' : 'text-emerald-700'; ?> sm:text-[13px]"><?php echo esc_html($m['subtitle']); ?></div>
                        </div>

                        <div class="es-tl-stagger es-tl-stagger-3">
                            <p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html($m['desc']); ?></p>

                            <div class="mt-5 grid grid-cols-2 gap-3">
                                <div class="es-tl-kpi rounded-2xl px-4 py-3">
                                    <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                                        <span class="es-tl-kpi-dot" aria-hidden="true"></span>
                                        <span><?php echo esc_html($m['kpi1_label']); ?></span>
                                    </div>
                                    <div class="mt-1 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html($m['kpi1_value']); ?></div>
                                </div>
                                <div class="es-tl-kpi rounded-2xl px-4 py-3">
                                    <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                                        <span class="es-tl-kpi-dot" aria-hidden="true"></span>
                                        <span><?php echo esc_html($m['kpi2_label']); ?></span>
                                    </div>
                                    <div class="mt-1 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html($m['kpi2_value']); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="es-tl-stagger es-tl-stagger-4 mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <span class="text-xs font-extrabold text-slate-500 tabular-nums">مرحله <?php echo esc_html($m['step']); ?> از ۶ · <span class="<?php echo $isSolar ? 'text-amber-700' : 'text-emerald-700'; ?>"><?php echo esc_html($m['footer']); ?></span></span>
                            <div class="flex items-center gap-2">
                                <button type="button" data-home2-history-prev="true" aria-label="سال قبل" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                    <span>قبلی</span>
                                </button>
                                <button type="button" data-home2-history-next="true" aria-label="سال بعد" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
                                    <span>بعدی</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-10 lg:col-span-6">
                        <div class="es-tl-gallery grid grid-cols-12 gap-3.5">
                            <div class="es-tl-img-main relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
                                <img src="<?php echo esc_url($assetFn($m['img_main'])); ?>" alt="<?php echo esc_attr($m['title']); ?>" width="640" height="420" class="h-full w-full object-cover" loading="lazy" decoding="async" />
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/15 to-transparent"></div>
                                <div class="es-tl-caption absolute right-3 bottom-3 rounded-xl px-3 py-1.5 text-[11px] font-bold text-white"><?php echo esc_html($m['caption']); ?></div>
                            </div>
                            <div class="col-span-5 flex flex-col gap-3.5">
                                <div class="es-tl-img-sub h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
                                    <img src="<?php echo esc_url($assetFn($m['img_top'])); ?>" alt="<?php echo esc_attr($m['title'] . ' - ' . $m['caption']); ?>" width="320" height="240" class="h-full w-full object-cover" loading="lazy" decoding="async" />
                                </div>
                                <div class="es-tl-img-sub h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
                                    <img src="<?php echo esc_url($assetFn($m['img_bottom'])); ?>" alt="<?php echo esc_attr($m['title'] . ' - ' . $m['subtitle']); ?>" width="320" height="240" class="h-full w-full object-cover" loading="lazy" decoding="async" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div data-history-scroll-cue="true" data-is-last="false" class="es-tl-scroll-cue mt-4 hidden lg:flex items-center justify-center gap-2 text-xs font-bold text-slate-400">
                <span data-history-scroll-cue-text="true">برای مشاهده سال بعدی اسکرول کنید</span>
                <span class="es-tl-cue-arrow inline-flex h-6 w-6 items-center justify-center rounded-full border border-slate-200/80 bg-white/80 text-emerald-700" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </span>
            </div>
        </div>
    </div>
</section>
