<?php
/**
 * Licenses Page Section: Featured Certificate Banner + Refined Classic Framed Cards Grid & Rich Modal
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$defaultItems = [
    [
        'is_featured' => 1,
        'image'       => '',
        'category'    => __('دانش‌بنیان و فناوری', 'erfansanat'),
        'code'        => 'KB-9904182',
        'title'       => __('گواهی شرکت دانش‌بنیان (معاونت علمی و فناوری ریاست جمهوری)', 'erfansanat'),
        'desc'        => __('احراز صلاحیت دانش‌بنیان در زمینه طراحی و تولید سیستم‌های کنترل هوشمند نورپردازی شهری، پوینت لایت‌های پیکسلی قابل آدرس‌دهی و المان‌های نوری مالتی‌مدیا.', 'erfansanat'),
        'full_desc'   => __('این گواهینامه پس از ارزیابی فنی خط تولید، آزمایشگاه‌های کنترل کیفیت و بررسی مدارهای طراحی‌شده بومی توسط کارگزاران معاونت علمی ریاست جمهوری صادر شده و امکان عقد قراردادهای مستقیم با دستگاه‌های اجرایی و استفاده از تسهیلات حمایتی مناقصات دانش‌بنیان را فراهم می‌سازد.', 'erfansanat'),
        'issuer'      => __('معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری', 'erfansanat'),
        'year'        => '۱۴۰۰',
        'validity'    => __('تمدید مستمر و فعال', 'erfansanat'),
        'pdf_url'     => '',
    ],
    [
        'is_featured' => 0,
        'image'       => '',
        'category'    => __('استاندارد بین‌المللی', 'erfansanat'),
        'code'        => 'QMS-2015-88412',
        'title'       => __('گواهینامه بین‌المللی سیستم مدیریت کیفیت ISO 9001:2015', 'erfansanat'),
        'desc'        => __('استقرار کامل استانداردهای کنترل کیفیت در خطوط تولید ریسه‌های LED، تزریق رزین، جوش التراسونیک و مونتاژ تابلوهای فرمان صنعتی.', 'erfansanat'),
        'full_desc'   => __('ممیزی سالانه تمامی فرآیندهای تأمین قطعه، مونتاژ SMT، تزریق رزین اپوکسی و بسته‌بندی نهایی محصولات روشنایی بر اساس الزامات ISO 9001:2015 انجام شده و ردیابی کامل شماره سریال هر محصول تا ۵ سال تضمین می‌گردد.', 'erfansanat'),
        'issuer'      => __('مؤسسه استاندارد و صدور گواهینامه‌های بین‌المللی', 'erfansanat'),
        'year'        => '۱۳۹۸',
        'validity'    => __('تمدید سالانه فعال', 'erfansanat'),
        'pdf_url'     => '',
    ],
    [
        'is_featured' => 0,
        'image'       => '',
        'category'    => __('آزمون فنی آزمایشگاهی', 'erfansanat'),
        'code'        => 'LAB-IP68-4019',
        'title'       => __('گواهی آزمون درجه حفاظت نفوذپذیری IP67 و IP68', 'erfansanat'),
        'desc'        => __('تأییدیه مقاومت کامل پوینت لایت‌های پیکسلی و ریسه‌های سوزنی و بلوطی عرفان صنعت در برابر غوطه‌وری در آب، نفوذ ریزگردها و شوک حرارتی.', 'erfansanat'),
        'full_desc'   => __('نمونه‌های تولیدی تحت آزمون‌های فشار آب مداوم، گردوغبار صنعتی و چرخه حرارتی منفی ۲۰ تا مثبت ۶۰ درجه سانتی‌گراد در آزمایشگاه همکار سازمان ملی استاندارد قرار گرفته و موفق به کسب گواهی کامل IP68 گردیده‌اند.', 'erfansanat'),
        'issuer'      => __('آزمایشگاه همکار سازمان ملی استاندارد ایران', 'erfansanat'),
        'year'        => '۱۴۰۱',
        'validity'    => __('تأییدیه آزمون تیپ', 'erfansanat'),
        'pdf_url'     => '',
    ],
    [
        'is_featured' => 0,
        'image'       => '',
        'category'    => __('شناسه رسمی و صادرات', 'erfansanat'),
        'code'        => 'GS1-62604918',
        'title'       => __('گواهی عضویت و کدگذاری بین‌المللی کالا (GS1 / ایران‌کد)', 'erfansanat'),
        'desc'        => __('ثبت رسمی تمامی محصولات تولیدی با کدهای بین‌المللی GTIN، کد ملی کالا، HS و ISIC جهت عرضه در سامانه تدارکات الکترونیکی دولت (ستاد) و صادرات.', 'erfansanat'),
        'full_desc'   => __('کلیه تجهیزات روشنایی شهری، المان‌های نوری و کنترلرها دارای شناسه یکتای ایران‌کد و بارکد بین‌المللی GS1 هستند که فرآیند استعلام بها، اسناد مناقصه و صدور فاکتور رسمی در سامانه ستاد را تسهیل می‌کند.', 'erfansanat'),
        'issuer'      => __('مرکز ملی شماره‌گذاری کالا و خدمات ایران', 'erfansanat'),
        'year'        => '۱۳۹۹',
        'validity'    => __('عضویت دائم فعال', 'erfansanat'),
        'pdf_url'     => '',
    ],
    [
        'is_featured' => 0,
        'image'       => '',
        'category'    => __('افتخارات اجرایی', 'erfansanat'),
        'code'        => 'HON-1403-ESF',
        'title'       => __('لوح تقدیر مجری برتر پروژه‌های زیباسازی و نورپردازی شهری', 'erfansanat'),
        'desc'        => __('تقدیر به‌پاس طراحی، ساخت و اجرای به موقع بیش از ۸۵۰ پروژه شاخص میدانگاهی، تونل نوری و نورپردازی پل در استان‌های اصفهان، البرز، خوزستان، خراسان و قم.', 'erfansanat'),
        'full_desc'   => __('ارائه طرح‌های سه‌بعدی اختصاصی، پایبندی به زمان‌بندی نصب پیش از اعیاد و بهره‌گیری از سازه‌های کم‌مصرف با ۲۴ ماه گارانتی تعویض موجب انتخاب عرفان صنعت به‌عنوان مجری برتر از سوی سازمان‌های زیباسازی شد.', 'erfansanat'),
        'issuer'      => __('سازمان‌های زیباسازی شهرداری‌های کشور', 'erfansanat'),
        'year'        => __('۱۴۰۲ و ۱۴۰۳', 'erfansanat'),
        'validity'    => __('لوح افتخار رسمی', 'erfansanat'),
        'pdf_url'     => '',
    ],
    [
        'is_featured' => 0,
        'image'       => '',
        'category'    => __('ثبت اختراع و طرح صنعتی', 'erfansanat'),
        'code'        => 'PAT-1400-39104',
        'title'       => __('گواهی ثبت طرح صنعتی قاب نگهدارنده ضدسرقت پیکسل (PLT)', 'erfansanat'),
        'desc'        => __('طراحی انحصاری ریل و قاب نگهدارنده PLT جهت نصب سریع، منظم و ضدسرقت پوینت لایت‌های پیکسلی در تونل‌های نوری و نماهای شهری.', 'erfansanat'),
        'full_desc'   => __('این سازه مکانیکی ثبت‌شده، زمان نصب پوینت لایت در معابر و پل‌های شهری را تا ۶۰ درصد کاهش داده و با مکانیزم قفل مخفی مانع سرقت یا جابه‌جایی چراغ‌ها در اثر باد و لرزش می‌شود.', 'erfansanat'),
        'issuer'      => __('مرکز مالکیت معنوی قوه قضائیه', 'erfansanat'),
        'year'        => '۱۴۰۰',
        'validity'    => __('مالکیت معنوی انحصاری', 'erfansanat'),
        'pdf_url'     => '',
    ],
];

$rawItems = es_opt('licenses_items', $defaultItems);
if (!is_array($rawItems) || empty($rawItems)) {
    $rawItems = $defaultItems;
}

$featuredEnabled = !function_exists('es_is_on') || es_is_on('licenses_featured_enabled', true);
$featuredBadge   = (string) es_opt('licenses_featured_badge', __('★ گواهی شاخص کارخانه', 'erfansanat'));

// Normalize items
$normalizedItems = [];
foreach (array_values($rawItems) as $item) {
    if (!is_array($item)) {
        continue;
    }
    $imgRaw = $item['image'] ?? '';
    $imgId  = (is_numeric($imgRaw) && (int) $imgRaw > 0) ? (int) $imgRaw : 0;
    $imgUrl = '';
    if ($imgId > 0) {
        $imgUrl = (string) wp_get_attachment_image_url($imgId, 'large');
        if ($imgUrl === '') {
            $imgUrl = (string) wp_get_attachment_url($imgId);
        }
    } elseif (is_string($imgRaw) && trim($imgRaw) !== '') {
        $imgUrl = function_exists('es_resolve_url') ? es_resolve_url(trim($imgRaw)) : trim($imgRaw);
    }

    $pdfRaw = trim((string) ($item['pdf_url'] ?? ''));
    $pdfUrl = $pdfRaw !== ''
        ? (function_exists('es_resolve_url') ? es_resolve_url($pdfRaw) : esc_url_raw($pdfRaw))
        : '';

    $isFeaturedRaw = $item['is_featured'] ?? 0;
    $isFeatured    = is_bool($isFeaturedRaw)
        ? $isFeaturedRaw
        : in_array(strtolower(trim((string) $isFeaturedRaw)), ['1', 'true', 'on', 'yes'], true);

    $title    = trim((string) ($item['title'] ?? ''));
    $desc     = trim((string) ($item['desc'] ?? ''));
    $fullDesc = trim((string) ($item['full_desc'] ?? ''));
    if ($title === '' && $desc === '' && $imgUrl === '') {
        continue;
    }

    $normalizedItems[] = [
        'idx'         => count($normalizedItems),
        'is_featured' => $isFeatured,
        'img_id'      => $imgId,
        'img_url'     => $imgUrl,
        'category'    => trim((string) ($item['category'] ?? '')),
        'code'        => trim((string) ($item['code'] ?? '')),
        'title'       => $title,
        'desc'        => $desc,
        'full_desc'   => $fullDesc,
        'issuer'      => trim((string) ($item['issuer'] ?? '')),
        'year'        => trim((string) ($item['year'] ?? '')),
        'validity'    => trim((string) ($item['validity'] ?? '')),
        'pdf_url'     => $pdfUrl,
    ];
}

// Pick featured item (first explicitly marked is_featured, fallback to first item)
$featuredItem = null;
$gridItems    = $normalizedItems;
if ($featuredEnabled && !empty($normalizedItems)) {
    $featuredKey = 0;
    foreach ($normalizedItems as $k => $ni) {
        if (!empty($ni['is_featured'])) {
            $featuredKey = $k;
            break;
        }
    }
    $featuredItem = $normalizedItems[$featuredKey];
    unset($gridItems[$featuredKey]);
    $gridItems = array_values($gridItems);
}

$renderCertPlaceholder = static function (string $code, string $year, bool $isModal = false): void {
    ?>
    <div class="relative flex h-full w-full flex-col items-center justify-between overflow-hidden rounded-xl bg-gradient-to-b from-white via-[#fafdfb] to-emerald-50/80 p-4 text-center">
        <div class="pointer-events-none absolute inset-2 rounded-lg border-2 border-emerald-700/20" aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-3.5 rounded-md border border-dashed border-emerald-700/20" aria-hidden="true"></div>
        <div class="relative z-10 mt-1.5 flex flex-col items-center gap-1.5">
            <span class="grid h-10 w-10 place-items-center rounded-full border border-emerald-200 bg-emerald-50 text-emerald-700 shadow-2xs" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 16.9 6.1 20l1.2-6.5L2.5 8.9l6.6-.9z"/></svg>
            </span>
            <span class="text-[9.5px] font-extrabold tracking-wide text-emerald-800/80"><?php esc_html_e('گواهینامه رسمی ESE', 'erfansanat'); ?></span>
        </div>

        <div class="relative z-10 w-full space-y-2 px-3">
            <?php if ($isModal) : ?>
                <span id="ese-license-ph-code" dir="ltr" class="inline-block rounded-lg border border-emerald-200 bg-white px-2.5 py-0.5 font-mono text-[11px] font-black text-emerald-800 shadow-2xs"></span>
            <?php elseif ($code !== '') : ?>
                <span dir="ltr" class="inline-block rounded-lg border border-emerald-200 bg-white px-2.5 py-0.5 font-mono text-[10.5px] font-black text-emerald-800 shadow-2xs"><?php echo esc_html($code); ?></span>
            <?php endif; ?>
            <div class="mx-auto h-1.5 w-4/5 rounded-full bg-slate-800/15"></div>
            <div class="mx-auto h-1.5 w-3/5 rounded-full bg-slate-800/10"></div>
            <div class="mx-auto h-1.5 w-2/3 rounded-full bg-slate-800/8"></div>
        </div>

        <div class="relative z-10 mb-1 flex w-full items-center justify-between px-3">
            <?php if ($isModal) : ?>
                <span id="ese-license-ph-year" class="rounded-full border border-emerald-100 bg-white px-2.5 py-0.5 text-[10.5px] font-extrabold text-emerald-800 shadow-2xs"></span>
            <?php elseif ($year !== '') : ?>
                <span class="rounded-full border border-emerald-100 bg-white px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800 shadow-2xs"><?php echo esc_html($year); ?></span>
            <?php else : ?>
                <span></span>
            <?php endif; ?>
            <span class="grid h-7 w-7 place-items-center rounded-full border border-emerald-600/40 bg-emerald-600/10 text-emerald-700" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </span>
        </div>
    </div>
    <?php
};

// Prepare safe modal JSON dataset
$modalDataset = [];
foreach ($normalizedItems as $ni) {
    $modalDataset[$ni['idx']] = [
        'img_url'   => $ni['img_url'],
        'category'  => $ni['category'],
        'code'      => $ni['code'],
        'title'     => $ni['title'],
        'desc'      => $ni['desc'],
        'full_desc' => $ni['full_desc'],
        'issuer'    => $ni['issuer'],
        'year'      => $ni['year'],
        'validity'  => $ni['validity'],
        'pdf_url'   => $ni['pdf_url'],
    ];
}
?>

<section id="ese-licenses-section" class="mx-auto max-w-[1300px] px-5 pt-10 lg:px-8 space-y-8">
    <!-- Featured Certificate Showcase Card (Design 5 Hero Card) -->
    <?php if ($featuredItem !== null) :
        $fLeadText = $featuredItem['full_desc'] !== '' ? $featuredItem['full_desc'] : $featuredItem['desc'];
        ?>
        <article class="overflow-hidden rounded-[2rem] border border-emerald-200/80 bg-gradient-to-br from-[#064e3b] via-[#065f46] to-[#047857] p-6 text-white shadow-lg sm:p-8 lg:p-10">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <div class="flex justify-center lg:col-span-4">
                    <button
                        type="button"
                        data-license-modal="<?php echo esc_attr((string) $featuredItem['idx']); ?>"
                        class="group relative block aspect-[3/4] w-52 sm:w-56 overflow-hidden rounded-2xl border-4 border-white/90 bg-white p-1.5 shadow-2xl transition-transform duration-300 hover:scale-[1.02] cursor-pointer"
                        aria-label="<?php echo esc_attr(sprintf(__('مشاهده سند %s', 'erfansanat'), $featuredItem['title'])); ?>"
                    >
                        <?php if ($featuredItem['img_url'] !== '') : ?>
                            <?php
                            if (function_exists('es_render_image')) {
                                echo es_render_image($featuredItem['img_id'], $featuredItem['img_url'], 'large', [
                                    'alt'      => $featuredItem['title'],
                                    'class'    => 'h-full w-full rounded-xl object-contain bg-white',
                                    'loading'  => 'eager',
                                    'decoding' => 'async',
                                ]);
                            } else {
                                ?>
                                <img src="<?php echo esc_url($featuredItem['img_url']); ?>"<?php echo es_image_size_attributes((string) $featuredItem['img_url']); ?> alt="<?php echo esc_attr($featuredItem['title']); ?>" class="h-full w-full rounded-xl object-contain bg-white" decoding="async" />
                            <?php } ?>
                        <?php else : ?>
                            <?php $renderCertPlaceholder($featuredItem['code'], $featuredItem['year']); ?>
                        <?php endif; ?>
                        <span class="absolute bottom-3 left-3 inline-flex items-center gap-1 rounded-lg bg-slate-950/85 px-2.5 py-1 text-[10.5px] font-bold text-white backdrop-blur-xs transition-colors group-hover:bg-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M11 8v6"/><path d="M8 11h6"/></svg>
                            <span><?php esc_html_e('بزرگ‌نمایی', 'erfansanat'); ?></span>
                        </span>
                    </button>
                </div>

                <div class="space-y-4 lg:col-span-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($featuredBadge !== '') : ?>
                            <span class="inline-flex items-center rounded-full bg-amber-400 px-3.5 py-1 text-xs font-black text-slate-950 shadow-xs">
                                <?php echo esc_html($featuredBadge); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($featuredItem['category'] !== '') : ?>
                            <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-emerald-50">
                                <?php echo esc_html($featuredItem['category']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($featuredItem['code'] !== '') : ?>
                            <span dir="ltr" class="inline-flex items-center rounded-lg bg-white/10 px-2.5 py-1 font-mono text-xs font-bold text-white">
                                <?php echo esc_html($featuredItem['code']); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h2 class="text-xl font-black leading-snug text-white sm:text-2xl lg:text-[1.65rem]">
                        <?php echo esc_html($featuredItem['title']); ?>
                    </h2>

                    <?php if ($fLeadText !== '') : ?>
                        <p class="text-[13px] leading-7 text-emerald-50/95 sm:text-sm sm:leading-8">
                            <?php echo esc_html($fLeadText); ?>
                        </p>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-white/15 pt-4 text-xs">
                        <div class="space-y-1">
                            <?php if ($featuredItem['issuer'] !== '') : ?>
                                <div class="text-emerald-100/90">
                                    <?php esc_html_e('صادرکننده:', 'erfansanat'); ?>
                                    <strong class="font-extrabold text-white"><?php echo esc_html($featuredItem['issuer']); ?></strong>
                                </div>
                            <?php endif; ?>
                            <div class="flex flex-wrap items-center gap-2 text-emerald-100/90">
                                <?php if ($featuredItem['year'] !== '') : ?>
                                    <span><?php esc_html_e('سال صدور:', 'erfansanat'); ?> <strong class="text-white"><?php echo esc_html($featuredItem['year']); ?></strong></span>
                                <?php endif; ?>
                                <?php if ($featuredItem['year'] !== '' && $featuredItem['validity'] !== '') : ?>
                                    <span aria-hidden="true">·</span>
                                <?php endif; ?>
                                <?php if ($featuredItem['validity'] !== '') : ?>
                                    <span><?php esc_html_e('اعتبار:', 'erfansanat'); ?> <strong class="text-amber-300"><?php echo esc_html($featuredItem['validity']); ?></strong></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                data-license-modal="<?php echo esc_attr((string) $featuredItem['idx']); ?>"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-xs font-black text-emerald-950 shadow-xs transition-colors hover:bg-emerald-50 cursor-pointer"
                            >
                                <span><?php echo esc_html($featuredItem['pdf_url'] !== '' ? __('مشاهده سند و دریافت PDF', 'erfansanat') : __('مشاهده سند و جزئیات کامل', 'erfansanat')); ?></span>
                            </button>
                            <?php if ($featuredItem['pdf_url'] !== '') : ?>
                                <a
                                    href="<?php echo esc_url($featuredItem['pdf_url']); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-4 py-3 text-xs font-extrabold text-white transition-colors hover:bg-white/20"
                                >
                                    <span><?php esc_html_e('دانلود PDF', 'erfansanat'); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </article>
    <?php endif; ?>

    <!-- Refined Classic Framed Certificate Cards Grid -->
    <?php if (!empty($gridItems)) : ?>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($gridItems as $gIdx => $item) :
                $delay = 0.04 + (($gIdx % 3) * 0.06);
                ?>
                <div data-custom="<?php echo esc_attr((string) $delay); ?>">
                    <article class="group flex h-full flex-col overflow-hidden rounded-[1.75rem] border border-slate-200/90 bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-[0_18px_38px_-16px_rgba(4,120,87,0.2)]">
                        <!-- Clean Non-Overlapping Card Top Meta Bar -->
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 bg-white px-5 py-3.5">
                            <?php if ($item['category'] !== '') : ?>
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50/80 px-3 py-1 text-[11px] font-extrabold text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-emerald-600" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                                    <span class="truncate"><?php echo esc_html($item['category']); ?></span>
                                </span>
                            <?php endif; ?>
                            <?php if ($item['code'] !== '') : ?>
                                <span dir="ltr" class="shrink-0 rounded-lg border border-slate-200/70 bg-slate-50 px-2.5 py-1 font-mono text-[10.5px] font-bold text-slate-600">
                                    <?php echo esc_html($item['code']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Clean Showcase Mat for Framed Certificate Image -->
                        <div class="relative border-b border-emerald-100/80 bg-gradient-to-b from-[#f6f8f7] via-emerald-50/35 to-[#f6f8f7] px-6 py-5">
                            <button
                                type="button"
                                data-license-modal="<?php echo esc_attr((string) $item['idx']); ?>"
                                class="relative mx-auto block aspect-[3/4] w-40 sm:w-44 overflow-hidden rounded-2xl border-[3px] border-white bg-white p-1 shadow-[0_10px_26px_-8px_rgba(15,23,42,0.16)] ring-1 ring-emerald-900/10 transition-all duration-300 group-hover:scale-[1.03] group-hover:shadow-[0_16px_32px_-10px_rgba(4,120,87,0.28)] cursor-pointer"
                                aria-label="<?php echo esc_attr(sprintf(__('بزرگ‌نمایی و جزئیات %s', 'erfansanat'), $item['title'])); ?>"
                            >
                                <?php if ($item['img_url'] !== '') : ?>
                                    <?php
                                    if (function_exists('es_render_image')) {
                                        echo es_render_image($item['img_id'], $item['img_url'], 'large', [
                                            'alt'      => $item['title'],
                                            'class'    => 'h-full w-full rounded-xl object-contain bg-white',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                        ]);
                                    } else {
                                        ?>
                                        <img src="<?php echo esc_url($item['img_url']); ?>"<?php echo es_image_size_attributes((string) $item['img_url']); ?> alt="<?php echo esc_attr($item['title']); ?>" class="h-full w-full rounded-xl object-contain bg-white" loading="lazy" decoding="async" />
                                    <?php } ?>
                                <?php else : ?>
                                    <?php $renderCertPlaceholder($item['code'], $item['year']); ?>
                                <?php endif; ?>

                                <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-emerald-950/55 opacity-0 backdrop-blur-[1px] transition-opacity duration-200 group-hover:opacity-100">
                                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-[11px] font-black text-emerald-900 shadow-sm">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M11 8v6"/><path d="M8 11h6"/></svg>
                                        <span><?php esc_html_e('مشاهده سند', 'erfansanat'); ?></span>
                                    </span>
                                </span>
                            </button>
                        </div>

                        <!-- Card Content -->
                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <h3 class="text-[15px] font-black leading-7 text-slate-950 transition-colors group-hover:text-emerald-800">
                                <?php echo esc_html($item['title']); ?>
                            </h3>

                            <?php if ($item['desc'] !== '') : ?>
                                <p class="text-[12.5px] leading-7 text-slate-600">
                                    <?php echo esc_html($item['desc']); ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($item['issuer'] !== '' || $item['year'] !== '' || $item['validity'] !== '') : ?>
                                <div class="mt-auto space-y-1.5 pt-2 text-[11.5px]">
                                    <?php if ($item['issuer'] !== '') : ?>
                                        <div class="flex items-center gap-1.5 font-semibold text-slate-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-emerald-600" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
                                            <span class="truncate" title="<?php echo esc_attr($item['issuer']); ?>"><?php echo esc_html($item['issuer']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Card Footer Action Bar -->
                        <div class="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3">
                            <span class="text-[11px] font-extrabold text-emerald-700">
                                <?php echo esc_html(implode(' · ', array_filter([$item['year'], $item['validity']]))); ?>
                            </span>
                            <button
                                type="button"
                                data-license-modal="<?php echo esc_attr((string) $item['idx']); ?>"
                                class="inline-flex items-center gap-1 rounded-xl border border-emerald-200/80 bg-white px-3 py-1.5 text-[11.5px] font-black text-emerald-800 shadow-2xs transition-colors hover:border-emerald-700 hover:bg-emerald-700 hover:text-white cursor-pointer"
                            >
                                <span><?php echo esc_html($item['pdf_url'] !== '' ? __('جزئیات و PDF', 'erfansanat') : __('جزئیات سند', 'erfansanat')); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                            </button>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Refined Certificate Lightbox & Details Modal -->
<div
    id="ese-license-lightbox"
    data-licenses-json="<?php echo esc_attr((string) wp_json_encode($modalDataset, JSON_UNESCAPED_UNICODE)); ?>"
    class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-labelledby="ese-license-lightbox-title"
>
    <div class="relative max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-[1.75rem] border border-emerald-200/70 bg-white shadow-2xl">
        <!-- Modal Header -->
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-100 bg-[#f6f8f7]/95 px-5 py-3.5 backdrop-blur-xs sm:px-7">
            <div class="flex min-w-0 flex-wrap items-center gap-2">
                <span id="ese-license-lightbox-cat" hidden class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11.5px] font-extrabold text-emerald-800"></span>
                <span id="ese-license-lightbox-code" hidden dir="ltr" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-0.5 font-mono text-[11px] font-bold text-slate-700"></span>
            </div>
            <button type="button" id="ese-license-lightbox-close" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 cursor-pointer" aria-label="<?php esc_attr_e('بستن', 'erfansanat'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="grid items-start gap-6 p-5 sm:p-7 lg:grid-cols-12 lg:gap-8">
            <!-- Certificate Visual Showcase -->
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-emerald-100 bg-gradient-to-b from-[#f6f8f7] via-emerald-50/40 to-[#f6f8f7] p-4 shadow-inner">
                    <img id="ese-license-lightbox-img" hidden src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" class="mx-auto max-h-[54vh] w-full rounded-xl border-2 border-white bg-white object-contain shadow-md" />
                    <div id="ese-license-lightbox-placeholder" hidden class="mx-auto aspect-[3/4] max-w-[260px] overflow-hidden rounded-2xl border-[3px] border-white bg-white p-1 shadow-md ring-1 ring-emerald-900/10">
                        <?php $renderCertPlaceholder('', '', true); ?>
                    </div>
                </div>
            </div>

            <!-- Certificate Details -->
            <div class="space-y-5 lg:col-span-7">
                <div class="space-y-3">
                    <h3 id="ese-license-lightbox-title" class="text-lg font-black leading-8 text-slate-950 sm:text-[1.3rem]"></h3>
                    <p id="ese-license-lightbox-desc" class="text-[13px] leading-7 text-slate-600 sm:text-sm sm:leading-8"></p>
                </div>

                <div id="ese-license-lightbox-full-wrap" hidden class="rounded-2xl border border-emerald-100 border-r-4 border-r-emerald-600 bg-emerald-50/50 p-4 text-[12.5px] leading-7 text-slate-700">
                    <div class="mb-1 text-xs font-black text-emerald-900"><?php esc_html_e('توضیحات تکمیلی و دامنه کاربرد:', 'erfansanat'); ?></div>
                    <p id="ese-license-lightbox-full"></p>
                </div>

                <div class="grid gap-3 text-xs sm:grid-cols-2">
                    <div id="ese-license-lightbox-issuer-wrap" hidden class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 sm:col-span-2">
                        <div class="text-[11px] font-semibold text-slate-500"><?php esc_html_e('مرجع صادرکننده', 'erfansanat'); ?></div>
                        <div id="ese-license-lightbox-issuer" class="mt-1 text-[13px] font-extrabold text-slate-900"></div>
                    </div>
                    <div id="ese-license-lightbox-year-wrap" hidden class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                        <div class="text-[11px] font-semibold text-slate-500"><?php esc_html_e('سال صدور', 'erfansanat'); ?></div>
                        <div id="ese-license-lightbox-year" class="mt-1 text-[13px] font-extrabold text-slate-900"></div>
                    </div>
                    <div id="ese-license-lightbox-validity-wrap" hidden class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-3.5">
                        <div class="text-[11px] font-semibold text-emerald-700"><?php esc_html_e('وضعیت اعتبار', 'erfansanat'); ?></div>
                        <div id="ese-license-lightbox-validity" class="mt-1 text-[13px] font-extrabold text-emerald-900"></div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a id="ese-license-lightbox-pdf" hidden href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-xs transition-colors hover:bg-emerald-800">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            <span><?php esc_html_e('دانلود نسخه رسمی PDF مجوز', 'erfansanat'); ?></span>
                        </a>
                        <button type="button" id="ese-license-lightbox-dismiss" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-extrabold text-slate-700 transition-colors hover:bg-slate-50 cursor-pointer">
                            <?php esc_html_e('بستن پنجره', 'erfansanat'); ?>
                        </button>
                    </div>
                    <span class="text-[11px] font-medium text-slate-500"><?php esc_html_e('کلید Esc برای بستن', 'erfansanat'); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>
