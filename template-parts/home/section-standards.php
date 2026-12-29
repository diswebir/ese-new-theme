<?php
/**
 * Home Section: section-standards
 *
 * Fully dynamic Quality Standards & Project Execution Process connected to Theme Options:
 * - standards_kicker, standards_title, standards_desc
 * - standards_cards repeater
 * - standards_process_enable, standards_process_title, standards_process_highlight, standards_process_subtitle
 * - standards_process_steps repeater
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$stdKicker  = function_exists('es_opt') ? trim((string) es_opt('standards_kicker', 'کنترل کیفیت تضمین‌شده')) : __('کنترل کیفیت تضمین‌شده', 'erfansanat');
$stdTitle   = function_exists('es_opt') ? trim((string) es_opt('standards_title', 'گواهینامه‌های ملی و استانداردهای بین‌المللی IP68')) : __('گواهینامه‌های ملی و استانداردهای بین‌المللی IP68', 'erfansanat');
$stdDesc    = function_exists('es_opt') ? trim((string) es_opt('standards_desc', 'تمام تجهیزات تولیدی در آزمایشگاه مجهز کارخانه تحت تست نفوذ آب، گرد و غبار و شوک حرارتی قرار می‌گیرند.')) : __('تمام تجهیزات تولیدی در آزمایشگاه مجهز کارخانه تحت تست نفوذ آب، گرد و غبار و شوک حرارتی قرار می‌گیرند.', 'erfansanat');

$defaultStandardCards = [
    [
        'code'  => 'ISO 9001:2015',
        'icon'  => 'badge-check',
        'title' => __('مدیریت کیفیت بین‌المللی', 'erfansanat'),
        'desc'  => __('کنترل کیفیت دقیق در تمامی مراحل قالب‌سازی، تزریق پلیمر و مونتاژ بردهای الکترونیکی', 'erfansanat'),
    ],
    [
        'code'  => 'IP67 / IP68',
        'icon'  => 'cloud-rain',
        'title' => __('عایق‌بندی تزریق مستقیم', 'erfansanat'),
        'desc'  => __('مقاومت کامل در برابر نفوذ آب، رطوبت شدید، گرد و غبار و تابش مستقیم UV خورشید', 'erfansanat'),
    ],
    [
        'code'  => 'NRF + WiFi',
        'icon'  => 'radio-tower',
        'title' => __('کنترل و همگام‌سازی هوشمند', 'erfansanat'),
        'desc'  => __('مدیریت بی‌سیم افکت‌های نوری و طیف ۱۶ میلیون رنگ بدون نیاز به سیم‌کشی دیتا بین المان‌ها', 'erfansanat'),
    ],
    [
        'code'  => __('۲۴ ماه گارانتی', 'erfansanat'),
        'icon'  => 'shield-check',
        'title' => __('گارانتی تعویض + ۵ سال خدمات', 'erfansanat'),
        'desc'  => __('ضمانت رسمی تعویض کارخانه و تامین پایدار قطعات یدکی برای شهرداری‌ها و پیمانکاران', 'erfansanat'),
    ],
];

$rawStdCards = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('standards_cards', $defaultStandardCards)
    : $defaultStandardCards;
$stdCards = array_values(array_filter($rawStdCards, static function (array $row): bool {
    return trim((string) ($row['title'] ?? '')) !== ''
        || trim((string) ($row['code'] ?? '')) !== ''
        || trim((string) ($row['desc'] ?? '')) !== '';
}));

$processEnable    = function_exists('es_is_on') ? es_is_on('standards_process_enable', true) : true;
$processTitle     = function_exists('es_opt') ? trim((string) es_opt('standards_process_title', 'فرآیند اجرای پروژه در عرفان صنعت؛')) : __('فرآیند اجرای پروژه در عرفان صنعت؛', 'erfansanat');
$processHighlight = function_exists('es_opt') ? trim((string) es_opt('standards_process_highlight', 'از ایده تا درخشش در شهر')) : __('از ایده تا درخشش در شهر', 'erfansanat');
$processSubtitle  = function_exists('es_opt') ? trim((string) es_opt('standards_process_subtitle', '۵ گام استاندارد مهندسی و اجرایی')) : __('۵ گام استاندارد مهندسی و اجرایی', 'erfansanat');

$defaultProcessSteps = [
    ['step' => __('گام ۱', 'erfansanat'), 'icon' => 'search', 'title' => __('مشاوره و نیازسنجی', 'erfansanat'), 'desc' => __('بررسی ابعاد و اقلیم پروژه', 'erfansanat')],
    ['step' => __('گام ۲', 'erfansanat'), 'icon' => 'pencil-ruler', 'title' => __('طراحی سه‌بعدی اختصاصی', 'erfansanat'), 'desc' => __('شبیه‌سازی قبل از ساخت', 'erfansanat')],
    ['step' => __('گام ۳', 'erfansanat'), 'icon' => 'wrench', 'title' => __('تولید صنعتی در کارخانه', 'erfansanat'), 'desc' => __('متریال پلی‌کربنات و IP68', 'erfansanat')],
    ['step' => __('گام ۴', 'erfansanat'), 'icon' => 'hard-hat', 'title' => __('نصب و اجرای ایمن', 'erfansanat'), 'desc' => __('توسط تیم فنی مجرب', 'erfansanat')],
    ['step' => __('گام ۵', 'erfansanat'), 'icon' => 'lightbulb', 'title' => __('پشتیبانی و گارانتی', 'erfansanat'), 'desc' => __('۲۴ ماه ضمانت تعویض', 'erfansanat')],
];

$rawSteps = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('standards_process_steps', $defaultProcessSteps)
    : $defaultProcessSteps;
$processSteps = array_values(array_filter($rawSteps, static function (array $row): bool {
    return trim((string) ($row['title'] ?? '')) !== ''
        || trim((string) ($row['desc'] ?? '')) !== ''
        || trim((string) ($row['step'] ?? '')) !== '';
}));

$renderStdIcon = static function (string $icon, string $sizeCls = 'h-5.5 w-5.5'): string {
    return match ($icon) {
        'cloud-rain'   => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cloud-rain ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path><path d="M16 14v6"></path><path d="M8 14v6"></path><path d="M12 16v6"></path></svg>',
        'radio-tower'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-radio-tower ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M4.9 16.1C1 12.2 1 5.8 4.9 1.9"></path><path d="M7.8 4.7a6.14 6.14 0 0 0-.8 7.5"></path><circle cx="12" cy="9" r="2"></circle><path d="M16.2 4.8c2 2 2.26 5.11.8 7.47"></path><path d="M19.1 1.9a9.96 9.96 0 0 1 0 14.1"></path><path d="M9.5 18h5"></path><path d="m8 22 4-11 4 11"></path></svg>',
        'shield-check' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>',
        'award'        => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>',
        'droplets'     => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-droplets ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"></path><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97"></path></svg>',
        'zap'          => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-zap ' . esc_attr($sizeCls) . '" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
        'check-circle' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-check ' . esc_attr($sizeCls) . '" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>',
        'search'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle></svg>',
        'pencil-ruler' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-pencil-ruler ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M13 7 8.7 2.7a2.41 2.41 0 0 0-3.4 0L2.7 5.3a2.41 2.41 0 0 0 0 3.4L7 13"></path><path d="m8 6 2-2"></path><path d="m18 16 2-2"></path><path d="m17 11 4.3 4.3c.94.94.94 2.46 0 3.4l-2.6 2.6c-.94.94-2.46.94-3.4 0L11 17"></path><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"></path><path d="m15 5 4 4"></path></svg>',
        'wrench'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-wrench ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path></svg>',
        'hard-hat'     => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-hard-hat ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"></path><path d="M14 6a6 6 0 0 1 6 6v3"></path><path d="M4 15v-3a6 6 0 0 1 6-6"></path><rect x="2" y="15" width="20" height="4" rx="1"></rect></svg>',
        'lightbulb'    => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lightbulb ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"></path><path d="M9 18h6"></path><path d="M10 22h4"></path></svg>',
        default        => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check ' . esc_attr($sizeCls) . '" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    };
};

$cardCount    = count($stdCards);
$cardGridCols = match ($cardCount) {
    1       => 'sm:grid-cols-1 lg:grid-cols-1',
    2       => 'sm:grid-cols-2 lg:grid-cols-2',
    3       => 'sm:grid-cols-2 lg:grid-cols-3',
    default => 'sm:grid-cols-2 lg:grid-cols-4',
};

$stepCount    = count($processSteps);
$stepGridCols = match ($stepCount) {
    1       => 'sm:grid-cols-1 lg:grid-cols-1',
    2       => 'sm:grid-cols-2 lg:grid-cols-2',
    3       => 'sm:grid-cols-2 lg:grid-cols-3',
    4       => 'sm:grid-cols-2 lg:grid-cols-4',
    default => 'sm:grid-cols-2 lg:grid-cols-5',
};
$toFaNum = static fn (int $n): string => function_exists('es_fa_num') ? es_fa_num((string) $n) : (string) $n;
?>
<section aria-label="<?php esc_attr_e('استانداردها و فرآیند اجرای پروژه عرفان صنعت', 'erfansanat'); ?>" class="relative z-10 py-12 sm:py-16 lg:py-20">
    <div class="mx-auto max-w-[1300px] px-4 sm:px-6 lg:px-8">
        <?php if ($stdKicker !== '' || $stdTitle !== '' || $stdDesc !== '') : ?>
        <div class="mx-auto flex max-w-2xl flex-col items-center gap-3 text-center">
            <?php if ($stdKicker !== '') : ?>
            <div data-custom="0">
                <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                    <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                    <span><?php echo esc_html($stdKicker); ?></span>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($stdTitle !== '') : ?>
            <div data-custom="0.06">
                <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post($stdTitle); ?></h2>
            </div>
            <?php endif; ?>
            <?php if ($stdDesc !== '') : ?>
            <div data-custom="0.12">
                <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html($stdDesc); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($cardCount > 0) : ?>
        <div class="mt-8 sm:mt-10 grid gap-4 <?php echo esc_attr($cardGridCols); ?>" data-standards-cards="true">
            <?php foreach ($stdCards as $cIdx => $card) :
                $cCode  = trim((string) ($card['code'] ?? ''));
                $cIcon  = trim((string) ($card['icon'] ?? 'badge-check'));
                $cTitle = trim((string) ($card['title'] ?? ''));
                $cDesc  = trim((string) ($card['desc'] ?? ''));
                $delay  = number_format(0.05 * ($cIdx + 1), 2);
            ?>
            <div data-custom="<?php echo esc_attr($delay); ?>">
                <div class="card-light flex h-full flex-col justify-between rounded-2xl p-5 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="grid h-11 w-11 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                                <?php echo $renderStdIcon($cIcon, 'h-5.5 w-5.5'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG from $renderStdIcon() ?>
                            </span>
                            <?php if ($cCode !== '') : ?>
                            <span class="font-mono text-xs font-extrabold text-emerald-700 tabular-nums"><?php echo esc_html($cCode); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($cTitle !== '') : ?>
                        <h3 class="mt-4 text-base font-black text-slate-900"><?php echo esc_html($cTitle); ?></h3>
                        <?php endif; ?>
                        <?php if ($cDesc !== '') : ?>
                        <p class="mt-2 text-xs sm:text-[13px] font-medium leading-6 text-slate-600"><?php echo esc_html($cDesc); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($processEnable && ($stepCount > 0 || $processTitle !== '' || $processHighlight !== '')) : ?>
        <div class="mt-8 sm:mt-10" data-custom="0.14" data-standards-process="true">
            <div class="rounded-3xl border border-slate-200/85 bg-white p-6 sm:p-8 lg:p-10">
                <?php if ($processTitle !== '' || $processHighlight !== '' || $processSubtitle !== '') : ?>
                <div class="flex flex-col items-center justify-between gap-2 border-b border-slate-100 pb-6 sm:flex-row">
                    <?php if ($processTitle !== '' || $processHighlight !== '') : ?>
                    <h3 class="text-base sm:text-lg font-black text-slate-900">
                        <?php if ($processTitle !== '') : ?>
                            <?php echo esc_html($processTitle); ?>
                        <?php endif; ?>
                        <?php if ($processHighlight !== '') : ?>
                            <span class="text-emerald-700"><?php echo esc_html($processHighlight); ?></span>
                        <?php endif; ?>
                    </h3>
                    <?php endif; ?>
                    <?php if ($processSubtitle !== '') : ?>
                    <span class="text-xs font-bold text-slate-500"><?php echo esc_html($processSubtitle); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($stepCount > 0) : ?>
                <div class="mt-6 grid grid-cols-1 gap-4 <?php echo esc_attr($stepGridCols); ?>">
                    <?php foreach ($processSteps as $sIdx => $pStep) :
                        $sLabel = trim((string) ($pStep['step'] ?? '')) ?: (__('گام ', 'erfansanat') . $toFaNum($sIdx + 1));
                        $sIcon  = trim((string) ($pStep['icon'] ?? 'search'));
                        $sTitle = trim((string) ($pStep['title'] ?? ''));
                        $sDesc  = trim((string) ($pStep['desc'] ?? ''));
                    ?>
                    <div class="flex items-center gap-3.5 rounded-2xl border border-slate-100 bg-[#f6f8f7]/80 p-3.5 lg:flex-col lg:items-start lg:p-4">
                        <div class="flex w-full items-center justify-between">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-emerald-700 shadow-2xs">
                                <?php echo $renderStdIcon($sIcon, 'h-5 w-5'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG from $renderStdIcon() ?>
                            </span>
                            <span class="text-xs font-black text-emerald-700/70 tabular-nums"><?php echo esc_html($sLabel); ?></span>
                        </div>
                        <div>
                            <?php if ($sTitle !== '') : ?>
                            <div class="text-xs sm:text-[13px] font-extrabold text-slate-900"><?php echo esc_html($sTitle); ?></div>
                            <?php endif; ?>
                            <?php if ($sDesc !== '') : ?>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500"><?php echo esc_html($sDesc); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
