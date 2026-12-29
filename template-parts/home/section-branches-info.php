<?php
/**
 * Home Section: section-branches-info (Design 2 — Bento Split + Live Google Maps)
 *
 * Automatically pulls company location settings, branches repeater, working hours,
 * phone, GPS coordinates, and Google Maps embed iframe from WP Admin Theme Options.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

use ErfanSanat\Theme\Admin\ThemeOptions;

$siteTitle    = function_exists('es_opt') ? (string) es_opt('site_title', __('عرفان صنعت اصفهان', 'erfansanat')) : __('عرفان صنعت اصفهان', 'erfansanat');
$kicker       = function_exists('es_opt') ? (string) es_opt('branches_kicker', __('مراجعه حضوری و بازدید از خط تولید', 'erfansanat')) : __('مراجعه حضوری و بازدید از خط تولید', 'erfansanat');
$title        = function_exists('es_opt') ? (string) es_opt('branches_title', __('نشانی کارخانه و دفتر مرکزی اصفهان', 'erfansanat')) : __('نشانی کارخانه و دفتر مرکزی اصفهان', 'erfansanat');
$branchesDesc = function_exists('es_opt') ? (string) es_opt('branches_desc', '') : '';

$defaultAddress = __('اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹', 'erfansanat');
$address        = function_exists('es_opt')
    ? (string) (es_opt('branches_address') ?: (es_opt('address_factory') ?: es_opt('contact_address_factory', $defaultAddress)))
    : $defaultAddress;

$postalCode = function_exists('es_opt') ? (string) es_opt('postal_code_factory', '۸۴۱۸۱۴۸۶۷۸') : '۸۴۱۸۱۴۸۶۷۸';
$phoneRaw   = function_exists('es_opt')
    ? (string) (es_opt('contact_phone_sales') ?: es_opt('contact_phone_factory', '۰۳۱-۹۱۰۹۱۰۱۱'))
    : '۰۳۱-۹۱۰۹۱۰۱۱';
$phoneClean = function_exists('es_clean_phone')
    ? es_clean_phone($phoneRaw)
    : preg_replace('/[^0-9+]/', '', strtr($phoneRaw, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']));

$workHours  = function_exists('es_opt') ? trim((string) es_opt('contact_working_hours', '')) : '';
$workShift  = function_exists('es_opt') ? trim((string) es_opt('contact_working_hours_shift', '')) : '';
$workSummary = implode(' · ', array_filter([$workShift, $workHours], static fn($v) => $v !== ''));

$contactFallbackUrl = function_exists('es_get_page_url') ? es_get_page_url('contact') : '/contact/';
$rawFactoryMapUrl   = function_exists('es_opt') ? (string) es_opt('factory_map_url', $contactFallbackUrl) : $contactFallbackUrl;
$visitRequestUrl    = function_exists('es_resolve_url') ? es_resolve_url($rawFactoryMapUrl, $contactFallbackUrl) : ($rawFactoryMapUrl ?: $contactFallbackUrl);

$branchRows = function_exists('es_rows') ? es_rows('branches') : [];

// Resolve Google Maps embed iframe & automatic GPS coordinates from Theme Options.
$rawMapIframe = function_exists('es_opt') ? trim((string) es_opt('contact_map_iframe', '')) : '';
$mapIframe    = '';
if ($rawMapIframe !== '') {
    $mapIframe = class_exists(ThemeOptions::class)
        ? ThemeOptions::sanitizeMapIframe($rawMapIframe)
        : '';
}

$lat = function_exists('es_opt') ? trim((string) es_opt('schema_factory_latitude', '')) : '';
$lng = function_exists('es_opt') ? trim((string) es_opt('schema_factory_longitude', '')) : '';

if (($lat === '' || $lng === '') && $mapIframe !== '') {
    if (preg_match('/!2d(-?\d+(?:\.\d+)?)!3d(-?\d+(?:\.\d+)?)/', $mapIframe, $coordMatch)) {
        $lng = $coordMatch[1];
        $lat = $coordMatch[2];
    } elseif (preg_match('/[?&](?:q|ll)=(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $mapIframe, $coordMatch)) {
        $lat = $coordMatch[1];
        $lng = $coordMatch[2];
    }
}

if ($mapIframe === '') {
    $embedQuery = ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng))
        ? ($lat . ',' . $lng)
        : $address;
    $embedSrc = 'https://maps.google.com/maps?q=' . rawurlencode($embedQuery) . '&z=15&output=embed&hl=fa';
    $mapIframe = sprintf(
        '<iframe src="%s" title="%s" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>',
        esc_url($embedSrc),
        esc_attr(sprintf(__('موقعیت %s روی نقشه گوگل', 'erfansanat'), $siteTitle))
    );
} elseif (!preg_match('/\btitle\s*=/i', $mapIframe)) {
    $mapIframe = (string) preg_replace(
        '/<iframe\b/i',
        '<iframe title="' . esc_attr(sprintf('موقعیت %s روی نقشه گوگل', $siteTitle)) . '"',
        $mapIframe,
        1
    );
}
// Normalize fixed pixel heights from pasted Google Maps embeds so the iframe fills its responsive grid box.
$mapIframe = (string) preg_replace('/\s(?:width|height)\s*=\s*(["\'])[^"\']*\1/i', '', $mapIframe);

$directionsIsExternal = true;
if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
    $directionsUrl = sprintf(
        'https://www.google.com/maps/dir/?api=1&destination=%s,%s',
        rawurlencode($lat),
        rawurlencode($lng)
    );
} elseif (preg_match('#https?://(?:www\.|maps\.)?google\.|https?://maps\.app\.goo\.gl/#i', $rawFactoryMapUrl)) {
    $directionsUrl = $rawFactoryMapUrl;
} elseif ($address !== '') {
    $directionsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
} else {
    $directionsUrl        = $visitRequestUrl;
    $directionsIsExternal = false;
}
?>
<section aria-label="<?php esc_attr_e('موقعیت کارخانه روی نقشه و پشتیبانی فنی عرفان صنعت', 'erfansanat'); ?>" class="mx-auto max-w-[1300px] px-4 pt-2 pb-16 sm:px-6 sm:pb-20 lg:px-8">
    <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-900/[0.04]">
        <div class="grid lg:grid-cols-12">
            <!-- Info & Branches Column -->
            <div class="flex flex-col justify-between p-6 sm:p-8 lg:col-span-5 lg:border-l lg:border-slate-100">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-extrabold text-emerald-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            <?php echo esc_html($kicker); ?>
                        </span>
                        <?php if ($workSummary !== '') : ?>
                            <span class="text-[11px] font-bold text-slate-500"><?php echo esc_html($workSummary); ?></span>
                        <?php endif; ?>
                    </div>

                    <h2 class="mt-3.5 text-xl font-black text-slate-900"><?php echo esc_html($title); ?></h2>
                    <?php if ($branchesDesc !== '') : ?>
                        <p class="mt-1.5 text-xs leading-6 font-medium text-slate-500"><?php echo esc_html($branchesDesc); ?></p>
                    <?php endif; ?>

                    <!-- Factory Address & Direct Contact Tile -->
                    <div class="mt-4 rounded-2xl border border-slate-100 bg-slate-50/80 p-4">
                        <div class="flex items-start gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            </span>
                            <div class="text-right">
                                <div class="text-[11px] font-bold text-slate-500"><?php esc_html_e('نشانی کارخانه دانش‌بنیان', 'erfansanat'); ?></div>
                                <p class="mt-0.5 text-xs font-extrabold leading-6 text-slate-800"><?php echo esc_html($address); ?></p>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200/70 pt-3 text-xs">
                            <div>
                                <span class="block text-[10.5px] text-slate-500"><?php esc_html_e('تلفن مستقیم کارخانه', 'erfansanat'); ?></span>
                                <?php if ($phoneClean !== '') : ?>
                                    <a href="<?php echo esc_url('tel:' . $phoneClean); ?>" class="mt-0.5 inline-block font-black text-emerald-700 tabular-nums hover:underline" dir="ltr"><?php echo esc_html($phoneRaw); ?></a>
                                <?php elseif ($phoneRaw !== '') : ?>
                                    <span class="mt-0.5 inline-block font-black text-emerald-700 tabular-nums" dir="ltr"><?php echo esc_html($phoneRaw); ?></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="block text-[10.5px] text-slate-500"><?php esc_html_e('کدپستی', 'erfansanat'); ?></span>
                                <span class="mt-0.5 inline-block font-black text-slate-800 tabular-nums"><?php echo esc_html($postalCode); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Auto Branch List (from Admin Repeater) -->
                    <div class="mt-3 space-y-2">
                        <?php
                        $branchesExplicit = function_exists('es_option') && is_array(es_option()) && array_key_exists('branches', es_option());
                        if (!empty($branchRows)) : ?>
                            <?php foreach ($branchRows as $bRow) :
                                $bName  = !empty($bRow['name']) ? (string) $bRow['name'] : sprintf(__('کارخانه دانش‌بنیان %s (ESE)', 'erfansanat'), $siteTitle);
                                $bCity  = !empty($bRow['city']) ? (string) $bRow['city'] : __('اصفهان · شهرک صنعتی برق و الکترونیک', 'erfansanat');
                                $bPhone = !empty($bRow['phone']) ? (string) $bRow['phone'] : '';
                                $bRawLink = !empty($bRow['map_url']) ? (string) $bRow['map_url'] : $visitRequestUrl;
                                $bLink  = function_exists('es_resolve_url') ? es_resolve_url($bRawLink, $visitRequestUrl) : $bRawLink;
                            ?>
                                <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3.5">
                                    <div class="min-w-0 text-right">
                                        <div class="truncate text-xs font-black text-slate-900"><?php echo esc_html($bName); ?></div>
                                        <div class="mt-0.5 text-[11px] font-semibold text-emerald-700">
                                            <?php echo esc_html($bCity); ?>
                                            <?php if ($bPhone !== '') : ?>
                                                <span class="text-slate-400"> · </span>
                                                <span class="tabular-nums" dir="ltr"><?php echo esc_html($bPhone); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <a href="<?php echo esc_url($bLink); ?>" class="shrink-0 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-extrabold text-emerald-700 shadow-sm ring-1 ring-emerald-200/70 transition-colors hover:bg-emerald-600 hover:text-white">
                                        <?php esc_html_e('جزئیات تماس', 'erfansanat'); ?>

                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php elseif (!$branchesExplicit) : ?>
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3.5">
                                <div class="min-w-0 text-right">
                                    <div class="truncate text-xs font-black text-slate-900"><?php echo esc_html(sprintf(__('کارخانه دانش‌بنیان %s (ESE)', 'erfansanat'), $siteTitle)); ?></div>
                                    <div class="mt-0.5 text-[11px] font-semibold text-emerald-700"><?php esc_html_e('اصفهان · شهرک صنعتی برق و الکترونیک', 'erfansanat'); ?></div>
                                </div>
                                <a href="<?php echo esc_url($visitRequestUrl); ?>" class="shrink-0 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-extrabold text-emerald-700 shadow-sm ring-1 ring-emerald-200/70 transition-colors hover:bg-emerald-600 hover:text-white">
                                    <?php esc_html_e('جزئیات تماس', 'erfansanat'); ?>

                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-4">
                    <a
                        href="<?php echo esc_url($directionsUrl); ?>"
                        <?php echo $directionsIsExternal ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#04150c] px-4 py-3 text-xs font-extrabold text-white transition hover:bg-emerald-700"
                    >
                        <span><?php esc_html_e('مسیریابی روی نقشه گوگل', 'erfansanat'); ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                    </a>
                    <a href="<?php echo esc_url($visitRequestUrl); ?>" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs font-extrabold text-slate-700 transition hover:border-emerald-500 hover:text-emerald-700">
                        <?php esc_html_e('ثبت درخواست بازدید', 'erfansanat'); ?>

                    </a>
                </div>
            </div>

            <!-- Interactive Google Map Facade Column (loads live iframe on click for zero initial 3P cost) -->
            <div class="relative flex min-h-[380px] flex-col bg-slate-100 p-3 sm:p-4 lg:col-span-7">
                <div
                    data-es-map-facade="true"
                    class="[&_iframe]:block [&_iframe]:h-full [&_iframe]:min-h-[360px] [&_iframe]:w-full [&_iframe]:border-0 relative flex min-h-[360px] flex-1 flex-col items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-emerald-50/90 via-white to-slate-100 shadow-inner"
                >
                    <div class="pointer-events-none absolute inset-0 light-dot-grid opacity-60" aria-hidden="true"></div>
                    <div class="relative z-10 flex max-w-md flex-col items-center px-6 py-8 text-center">
                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/25 ring-8 ring-emerald-500/15">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        </span>
                        <h3 class="mt-4 text-sm font-black text-slate-900 sm:text-base"><?php echo esc_html(sprintf(__('نقشه موقعیت %s', 'erfansanat'), $siteTitle)); ?></h3>
                        <p class="mt-1.5 text-xs leading-6 font-medium text-slate-600"><?php echo esc_html($address); ?></p>
                        <?php if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) : ?>
                            <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-white/90 px-3 py-1 text-[11px] font-bold text-emerald-800 tabular-nums" dir="ltr">
                                <?php echo esc_html($lat . ', ' . $lng); ?>
                            </span>
                        <?php endif; ?>
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                            <button
                                type="button"
                                data-es-map-load="true"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-emerald-900/15 transition hover:bg-emerald-800"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"></polygon><line x1="9" x2="9" y1="3" y2="18"></line><line x1="15" x2="15" y1="6" y2="21"></line></svg>
                                <span><?php esc_html_e('نمایش نقشه تعاملی گوگل', 'erfansanat'); ?></span>
                            </button>
                        </div>
                    </div>
                    <template data-es-map-template="true"><?php echo $mapIframe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via ThemeOptions::sanitizeMapIframe() or esc_url() fallback ?></template>
                    <noscript><?php echo $mapIframe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via ThemeOptions::sanitizeMapIframe() or esc_url() fallback ?></noscript>
                </div>
            </div>
        </div>
    </div>
</section>
