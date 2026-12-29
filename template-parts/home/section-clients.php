<?php
/**
 * Home Section: section-clients
 *
 * Fully dynamic Clients, Municipalities & Partner Organizations connected to Theme Options:
 * - clients_kicker, clients_title, clients_desc
 * - clients_cols_desktop (3..6)
 * - clients_items repeater (num, icon, title, subtitle, optional url)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$cliKicker = function_exists('es_opt') ? trim((string) es_opt('clients_kicker', 'مورد اعتماد مدیران شهری')) : __('مورد اعتماد مدیران شهری', 'erfansanat');
$cliTitle  = function_exists('es_opt') ? trim((string) es_opt('clients_title', 'همکاری افتخارآمیز با بیش از ۶۰ شهرداری و سازمان دولتی')) : __('همکاری افتخارآمیز با بیش از ۶۰ شهرداری و سازمان دولتی', 'erfansanat');
$cliDesc   = function_exists('es_opt') ? trim((string) es_opt('clients_desc', 'عرفان صنعت اصفهان افتخار تجهیز نورپردازی شاخص‌ترین میادین و پل‌های میهن عزیزمان را در کارنامه دارد.')) : __('عرفان صنعت اصفهان افتخار تجهیز نورپردازی شاخص‌ترین میادین و پل‌های میهن عزیزمان را در کارنامه دارد.', 'erfansanat');
$cliCols   = function_exists('es_opt') ? (string) es_opt('clients_cols_desktop', '6') : '6';

$defaultClients = [
    ['num' => '۰۱', 'icon' => 'landmark', 'logo' => '', 'title' => __('شهرداری اصفهان', 'erfansanat'), 'subtitle' => __('پروژه‌های تونل و المان نوری', 'erfansanat'), 'url' => ''],
    ['num' => '۰۲', 'icon' => 'trees', 'logo' => '', 'title' => __('شهرداری شیراز', 'erfansanat'), 'subtitle' => __('نورپردازی بلوار و بوستان‌ها', 'erfansanat'), 'url' => ''],
    ['num' => '۰۳', 'icon' => 'sparkles', 'logo' => '', 'title' => __('شهرداری مشهد', 'erfansanat'), 'subtitle' => __('درختان نوری و ریسه IP68', 'erfansanat'), 'url' => ''],
    ['num' => '۰۴', 'icon' => 'building-2', 'logo' => '', 'title' => __('شهرداری کرج', 'erfansanat'), 'subtitle' => __('تامین تجهیزات روشنایی', 'erfansanat'), 'url' => ''],
    ['num' => '۰۵', 'icon' => 'waves', 'logo' => '', 'title' => __('شهرداری اهواز', 'erfansanat'), 'subtitle' => __('پروژه‌های ساحلی و پل‌ها', 'erfansanat'), 'url' => ''],
    ['num' => '۰۶', 'icon' => 'sun', 'logo' => '', 'title' => __('شهرداری یزد', 'erfansanat'), 'subtitle' => __('المان‌های نوری بافت تاریخی', 'erfansanat'), 'url' => ''],
    ['num' => '۰۷', 'icon' => 'shield-check', 'logo' => '', 'title' => __('شهرداری تبریز', 'erfansanat'), 'subtitle' => __('سازه‌های نوری مقاوم به سرما', 'erfansanat'), 'url' => ''],
    ['num' => '۰۸', 'icon' => 'file-badge-2', 'logo' => '', 'title' => __('سامانه ستاد دولت', 'erfansanat'), 'subtitle' => __('تامین‌کننده رسمی ثبت‌شده', 'erfansanat'), 'url' => ''],
    ['num' => '۰۹', 'icon' => 'barcode', 'logo' => '', 'title' => __('مرکز ملی ایران‌کد', 'erfansanat'), 'subtitle' => __('دارای کد ملی کالا GS1', 'erfansanat'), 'url' => ''],
    ['num' => '۱۰', 'icon' => 'columns-3', 'logo' => '', 'title' => __('شهرداری ورامین', 'erfansanat'), 'subtitle' => __('لوسترهای ستون و بلوار', 'erfansanat'), 'url' => ''],
    ['num' => '۱۱', 'icon' => 'compass', 'logo' => '', 'title' => __('شهرداری ارومیه', 'erfansanat'), 'subtitle' => __('نورپردازی پارک‌ها و معابر', 'erfansanat'), 'url' => ''],
    ['num' => '۱۲', 'icon' => 'palette', 'logo' => '', 'title' => __('سازمان زیباسازی', 'erfansanat'), 'subtitle' => __('طراحی و ساخت المان حجمی', 'erfansanat'), 'url' => ''],
];

$rawClients = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('clients_items', $defaultClients)
    : $defaultClients;
$clientItems = array_values(array_filter($rawClients, static function (array $row): bool {
    return trim((string) ($row['title'] ?? '')) !== '' || trim((string) ($row['subtitle'] ?? '')) !== '';
}));

$renderClientLogo = static function (string $rawLogo, string $alt): string {
    $src = trim($rawLogo);
    if ($src === '' || preg_match('/^(javascript|vbscript|data):/i', $src)) {
        return '';
    }
    $altText = $alt !== '' ? $alt : __('لوگو سازمان همکار', 'erfansanat');
    if (ctype_digit($src) && (int) $src > 0) {
        $attId = (int) $src;
        if (function_exists('es_render_image')) {
            return es_render_image($attId, '', 'thumbnail', [
                'alt'      => $altText,
                'loading'  => 'lazy',
                'decoding' => 'async',
                'class'    => 'h-full w-full object-contain',
            ]);
        }
        $attUrl = function_exists('wp_get_attachment_image_url')
            ? (string) wp_get_attachment_image_url($attId, 'thumbnail')
            : '';
        if ($attUrl === '') {
            return '';
        }
        $src = $attUrl;
    } else {
        if (function_exists('es_resolve_url')) {
            $src = es_resolve_url($src, '');
        }
        if ($src === '' || preg_match('/^(javascript|vbscript|data):/i', $src)) {
            return '';
        }
    }
    return '<img src="' . esc_url($src) . '" alt="' . esc_attr($altText) . '" width="40" height="40" loading="lazy" decoding="async" class="h-full w-full object-contain" />';
};

$renderClientIcon = static function (string $icon): string {
    return match ($icon) {
        'trees'        => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trees h-4.5 w-4.5" aria-hidden="true"><path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"></path><path d="M7 16v6"></path><path d="M13 19v3"></path><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-4 4.3a1 1 0 0 0 .8 1.7h.2l-3 3.3a1 1 0 0 0 .7 1.7H10l-3 3.3a1 1 0 0 0 .7 1.7H12Z"></path></svg>',
        'sparkles'     => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-4.5 w-4.5" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg>',
        'building-2'   => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-building-2 h-4.5 w-4.5" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path><path d="M10 6h4"></path><path d="M10 10h4"></path><path d="M10 14h4"></path><path d="M10 18h4"></path></svg>',
        'waves'        => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-waves h-4.5 w-4.5" aria-hidden="true"><path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path></svg>',
        'sun'          => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sun h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>',
        'shield-check' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4.5 w-4.5" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>',
        'file-badge-2' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-badge-2 h-4.5 w-4.5" aria-hidden="true"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M12 18v-4"></path><path d="m9 15 3-3 3 3"></path></svg>',
        'barcode'      => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-barcode h-4.5 w-4.5" aria-hidden="true"><path d="M3 5v14"></path><path d="M8 5v14"></path><path d="M12 5v14"></path><path d="M17 5v14"></path><path d="M21 5v14"></path></svg>',
        'columns-3'    => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-columns-3 h-4.5 w-4.5" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"></rect><path d="M9 3v18"></path><path d="M15 3v18"></path></svg>',
        'compass'      => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-compass h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>',
        'palette'      => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-palette h-4.5 w-4.5" aria-hidden="true"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path></svg>',
        'award'        => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4.5 w-4.5" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>',
        default        => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-landmark h-4.5 w-4.5" aria-hidden="true"><path d="M10 18v-7"></path><path d="M11.12 2.198a2 2 0 0 1 1.76.006l7.866 3.847c.476.233.31.949-.22.949H3.474c-.53 0-.695-.716-.22-.949z"></path><path d="M14 18v-7"></path><path d="M18 18v-7"></path><path d="M3 22h18"></path><path d="M6 18v-7"></path></svg>',
    };
};

$lgColsClass = match ($cliCols) {
    '3'     => 'lg:grid-cols-3',
    '4'     => 'lg:grid-cols-4',
    '5'     => 'lg:grid-cols-5',
    default => 'lg:grid-cols-6',
};
?>
<section aria-label="<?php esc_attr_e('مشتریان و سازمان‌های همکار عرفان صنعت', 'erfansanat'); ?>" class="mx-auto max-w-[1300px] px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
    <?php if ($cliKicker !== '' || $cliTitle !== '' || $cliDesc !== '') : ?>
    <div class="mx-auto flex max-w-2xl flex-col items-center gap-3 text-center">
        <?php if ($cliKicker !== '') : ?>
        <div data-custom="0">
            <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                <span><?php echo esc_html($cliKicker); ?></span>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($cliTitle !== '') : ?>
        <div data-custom="0.06">
            <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post($cliTitle); ?></h2>
        </div>
        <?php endif; ?>
        <?php if ($cliDesc !== '') : ?>
        <div data-custom="0.12">
            <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html($cliDesc); ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($clientItems)) : ?>
    <div class="mt-8 sm:mt-10 grid grid-cols-2 gap-3.5 sm:grid-cols-3 <?php echo esc_attr($lgColsClass); ?>" data-clients-grid="true">
        <?php foreach ($clientItems as $idx => $item) :
            $rawNum = trim((string) ($item['num'] ?? ''));
            $cNum   = $rawNum !== ''
                ? $rawNum
                : (function_exists('es_fa_num') ? es_fa_num(sprintf('%02d', $idx + 1)) : sprintf('%02d', $idx + 1));
            $cIcon  = trim((string) ($item['icon'] ?? 'landmark'));
            $cLogo  = trim((string) ($item['logo'] ?? ''));
            $cTitle = trim((string) ($item['title'] ?? ''));
            $cSub   = trim((string) ($item['subtitle'] ?? ''));
            $cUrl   = trim((string) ($item['url'] ?? ''));
            $cHref  = ($cUrl !== '' && function_exists('es_resolve_url')) ? es_resolve_url($cUrl, '') : '';
            $tag    = $cHref !== '' ? 'a' : 'div';
            $hrefAt = $cHref !== '' ? ' href="' . esc_url($cHref) . '"' : '';
            $logoHtml = $cLogo !== '' ? $renderClientLogo($cLogo, $cTitle) : '';
        ?>
        <<?php echo $tag . $hrefAt; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'div') and href built with esc_url() ?> class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right no-underline transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <?php if ($logoHtml !== '') : ?>
                <span data-client-logo="true" class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200/80 bg-white p-1.5 shadow-2xs">
                    <?php echo $logoHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- logo markup built by $renderClientLogo() with esc_url()/esc_attr() ?>
                </span>
                <?php else : ?>
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <?php echo $renderClientIcon($cIcon); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG from $renderClientIcon() ?>
                </span>
                <?php endif; ?>
                <span class="font-mono text-[11px] font-bold text-slate-500 tabular-nums"><?php echo esc_html($cNum); ?></span>
            </div>
            <div class="mt-3">
                <?php if ($cTitle !== '') : ?>
                <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900"><?php echo esc_html($cTitle); ?></h3>
                <?php endif; ?>
                <?php if ($cSub !== '') : ?>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500"><?php echo esc_html($cSub); ?></div>
                <?php endif; ?>
            </div>
        </<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'div') and href built with esc_url() ?>>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
