<?php
/**
 * Site Footer Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$optWithFallback = static function (string $primaryKey, string $fallbackKey = '', string $default = ''): string {
    $primary = trim((string) es_option($primaryKey, ''));
    if ($primary !== '') {
        return $primary;
    }
    if ($fallbackKey !== '') {
        $fallback = trim((string) es_option($fallbackKey, $default));
        if ($fallback !== '') {
            return $fallback;
        }
    }
    return $default;
};

$isRowFlag = static function (array $row, string $key, bool $default = false): bool {
    if (!array_key_exists($key, $row) || $row[$key] === '' || $row[$key] === null) {
        return $default;
    }
    if (is_bool($row[$key])) {
        return $row[$key];
    }
    $norm = strtolower(trim((string) $row[$key]));
    return !in_array($norm, ['0', 'false', 'off', 'no'], true);
};

$collectFooterLinks = static function (array $rows, callable $resolveUrl) use ($isRowFlag): array {
    $items = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !$isRowFlag($row, 'enabled', true)) {
            continue;
        }
        $title = trim((string) ($row['title'] ?? ''));
        if ($title === '') {
            continue;
        }
        $items[] = [
            'title'   => $title,
            'url'     => (string) $resolveUrl(trim((string) ($row['url'] ?? ''))),
            'new_tab' => $isRowFlag($row, 'new_tab', false),
        ];
    }
    return $items;
};

$footerLogoRaw = trim((string) es_option('footer_logo_image', ''));
$footerLogoUrl = '';
if ($footerLogoRaw !== '') {
    if (is_numeric($footerLogoRaw) && function_exists('wp_get_attachment_image_url')) {
        $footerLogoUrl = (string) wp_get_attachment_image_url((int) $footerLogoRaw, 'medium');
    } else {
        $footerLogoUrl = function_exists('es_resolve_url') ? es_resolve_url($footerLogoRaw, '') : $footerLogoRaw;
    }
}

$footerLogoText     = $optWithFallback('footer_logo_text', 'logo_text', 'ESE');
$footerBrandTitle   = $optWithFallback('footer_brand_title', 'site_title', __('عرفان صنعت اصفهان', 'erfansanat'));
$footerBrandTagline = $optWithFallback('footer_brand_tagline', 'site_tagline', __('شرکت دانش‌بنیان نورپردازی شهری و صنعتی', 'erfansanat'));
$footerAbout        = (string) es_option('footer_about', __('طراح و تولیدکننده تجهیزات نورپردازی پیشرفته، المان‌های نوری تزئینی، درختان نوری هوشمند، خورشیدنماها، ریسه‌های LED (بلوطی، فندقی، سوزنی IP68) و پوینت لایت پیکسل با ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش.', 'erfansanat'));
$footerCopyright    = (string) es_option('footer_copyright', __('© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.', 'erfansanat'));

$address = $optWithFallback('footer_address', 'address_factory', __('اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹', 'erfansanat'));
if ($address === '') {
    $address = trim((string) es_option('address_office', ''));
}

$phoneFactory     = $optWithFallback('footer_phone_factory', 'phone_factory', __('۰۳۱ - ۹۱۰۹۱۰۱۱ (۱۰ خط ویژه)', 'erfansanat'));
$phoneSales       = $optWithFallback('footer_phone_sales', 'phone_sales', '۰۹۱۳۷۹۷۶۹۱۵');
$salesLabel       = trim((string) es_option('footer_sales_label', 'مدیر فروش'));
$salesManagerName = trim((string) es_option('sales_manager_name', 'آقای محمدعلی قربانی'));
$email            = $optWithFallback('footer_email', 'email_contact', 'info@erfansanat.com');
$workingHours     = trim((string) es_option('working_hours', 'شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر'));
$backToTopText    = (string) es_option('footer_back_to_top_text', __('بازگشت به بالا', 'erfansanat'));

$showBadges     = !function_exists('es_is_on') || es_is_on('footer_badges_enabled', true);
$showQuickLinks = !function_exists('es_is_on') || es_is_on('footer_quick_links_enabled', true);
$showCats       = !function_exists('es_is_on') || es_is_on('footer_cats_enabled', true);
$showContact    = !function_exists('es_is_on') || es_is_on('footer_contact_enabled', true);
$showBackToTop  = (!function_exists('es_is_on') || es_is_on('back_to_top', true))
    && (!function_exists('es_is_on') || es_is_on('footer_back_to_top_enabled', true));

$defaultBadges = function_exists('es_default_footer_badges')
    ? es_default_footer_badges()
    : [];
$badgeRows = function_exists('es_rows') ? es_rows('footer_badges', $defaultBadges) : $defaultBadges;
$visibleBadges = [];
foreach ($badgeRows as $badgeRow) {
    if (!is_array($badgeRow) || !$isRowFlag($badgeRow, 'enabled', true)) {
        continue;
    }
    $badgeLabel = trim((string) ($badgeRow['label'] ?? ''));
    if ($badgeLabel !== '') {
        $visibleBadges[] = $badgeLabel;
    }
}

$quickLinksTitle = (string) es_option('footer_quick_links_title', __('دسترسی سریع', 'erfansanat'));
$defaultQuickLinks = function_exists('es_default_footer_quick_links')
    ? es_default_footer_quick_links()
    : [];
$quickLinkRows = function_exists('es_rows') ? es_rows('footer_quick_links', $defaultQuickLinks) : $defaultQuickLinks;
$visibleQuickLinks = $collectFooterLinks($quickLinkRows, static function (string $rawUrl): string {
    if ($rawUrl !== '' && preg_match('/^[a-z0-9_-]+$/i', $rawUrl) && function_exists('es_get_page_url')) {
        return es_get_page_url($rawUrl);
    }
    return function_exists('es_resolve_url') ? es_resolve_url($rawUrl, '#') : ($rawUrl !== '' ? $rawUrl : '#');
});

$catsTitle = (string) es_option('footer_cats_title', __('دسته‌بندی محصولات', 'erfansanat'));
$defaultCats = function_exists('es_default_footer_categories')
    ? es_default_footer_categories()
    : [];
$catRows = function_exists('es_rows') ? es_rows('footer_cats_links', $defaultCats) : $defaultCats;
$shopFallbackUrl = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
$visibleCats = $collectFooterLinks($catRows, static function (string $rawCatUrl) use ($shopFallbackUrl): string {
    $isSlugRef = $rawCatUrl !== ''
        && !str_contains($rawCatUrl, '/')
        && !str_starts_with($rawCatUrl, '#')
        && !preg_match('#^(https?:|tel:|mailto:)#i', $rawCatUrl);

    if ($isSlugRef) {
        if (function_exists('es_get_term_url')) {
            $resolvedTermUrl = es_get_term_url('product_cat', $rawCatUrl);
            if ($resolvedTermUrl !== '') {
                return $resolvedTermUrl;
            }
        }
        if (function_exists('get_term_link')) {
            $termLink = get_term_link($rawCatUrl, 'product_cat');
            if (!is_wp_error($termLink) && is_string($termLink)) {
                return $termLink;
            }
        }
        return $shopFallbackUrl;
    }

    $resolved = function_exists('es_resolve_url') ? es_resolve_url($rawCatUrl, $shopFallbackUrl) : $rawCatUrl;
    return $resolved !== '' ? $resolved : $shopFallbackUrl;
});

$contactTitle = (string) es_option('footer_contact_title', __('اطلاعات تماس کارخانه', 'erfansanat'));
$salesPrefix  = ($salesLabel !== '' && $salesManagerName !== '')
    ? sprintf('%s (%s)', $salesLabel, $salesManagerName)
    : ($salesLabel !== '' ? $salesLabel : $salesManagerName);
$salesLineText = $salesPrefix !== '' ? sprintf('%s: %s', $salesPrefix, $phoneSales) : $phoneSales;
?>

<footer class="relative overflow-hidden border-t border-emerald-100 bg-white">
    <h2 class="sr-only"><?php esc_html_e('لینک‌ها و اطلاعات تماس فوتر', 'erfansanat'); ?></h2>
    <!-- Background grid & ambient glow -->
    <?php if (!function_exists('es_is_on') || es_is_on('grid_overlay', true)) : ?>
    <div class="pointer-events-none absolute inset-0 light-dot-grid grid-Floor opacity-55"></div>
    <?php endif; ?>
    <?php if (!function_exists('es_is_on') || es_is_on('ambient_blobs', true)) :
        $footerRadialGpu = !function_exists('es_is_on') || es_is_on('perf_gpu_footer_radial', true);
    ?>
        <?php if ($footerRadialGpu) : ?>
        <div data-es-ambient-blobs="true" data-es-gpu-footer="radial" class="es-ambient-blob es-ambient-blob--2 pointer-events-none absolute -top-40 right-1/3 h-80 w-80 rounded-full" style="background-image:radial-gradient(circle, rgba(52, 211, 153, 0.16) 0%, transparent 70%);"></div>
        <?php else : ?>
        <div data-es-ambient-blobs="true" data-es-gpu-footer="blur" class="es-ambient-blob es-ambient-blob--2 pointer-events-none absolute -top-40 right-1/3 h-80 w-80 rounded-full bg-emerald-400/15 blur-[130px]"></div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="relative mx-auto max-w-[1300px] px-5 pt-20 pb-10 lg:px-8">
        <div class="grid gap-10 pb-14 md:grid-cols-2 lg:grid-cols-12">
            <!-- Company Info Column -->
            <div class="space-y-4 lg:col-span-4">
                <div class="flex items-center gap-3">
                    <?php if ($footerLogoUrl !== '') :
                        $footerLogoSizeAttrs = function_exists('es_image_size_attributes') ? es_image_size_attributes($footerLogoUrl) : '';
                    ?>
                        <img src="<?php echo esc_url($footerLogoUrl); ?>" alt="<?php echo esc_attr($footerBrandTitle); ?>" loading="lazy" decoding="async"<?php echo $footerLogoSizeAttrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- es_image_size_attributes() output (integer width/height only) ?> class="h-11 w-auto max-w-[140px] shrink-0 rounded-xl object-contain" />
                    <?php else : ?>
                        <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-emerald-200 bg-emerald-50">
                            <span class="text-sm font-black text-emerald-700"><?php echo esc_html($footerLogoText); ?></span>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="text-base font-extrabold text-slate-900"><?php echo esc_html($footerBrandTitle); ?></div>
                        <div class="text-xs text-emerald-700"><?php echo esc_html($footerBrandTagline); ?></div>
                    </div>
                </div>
                <?php if (trim($footerAbout) !== '') : ?>
                <p class="text-[13px] leading-7 text-slate-600">
                    <?php echo esc_html($footerAbout); ?>
                </p>
                <?php endif; ?>
                <?php if ($showBadges && !empty($visibleBadges)) : ?>
                <div class="flex flex-wrap gap-2 pt-1 text-[11px] font-bold text-emerald-800">
                    <?php foreach ($visibleBadges as $badgeLabel) : ?>
                    <span class="rounded-full bg-emerald-50 px-3 py-1"><?php echo esc_html($badgeLabel); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($showQuickLinks) : ?>
            <!-- Quick Access Column -->
            <div class="lg:col-span-2">
                <h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php echo esc_html($quickLinksTitle); ?></h3>
                <?php if (!empty($visibleQuickLinks)) : ?>
                <ul class="space-y-2.5 text-[13px] text-slate-600">
                    <?php foreach ($visibleQuickLinks as $qLink) : ?>
                    <li><a href="<?php echo esc_url($qLink['url']); ?>" class="transition-colors hover:text-emerald-700"<?php echo $qLink['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($qLink['title']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($showCats) : ?>
            <!-- Product Categories Column -->
            <div class="lg:col-span-3">
                <h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php echo esc_html($catsTitle); ?></h3>
                <?php if (!empty($visibleCats)) : ?>
                <ul class="space-y-2.5 text-[13px] text-slate-600">
                    <?php foreach ($visibleCats as $cLink) : ?>
                    <li><a href="<?php echo esc_url($cLink['url']); ?>" class="transition-colors hover:text-emerald-700"<?php echo $cLink['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($cLink['title']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($showContact) : ?>
            <!-- Contact Information Column -->
            <div class="space-y-3 text-[13px] text-slate-600 lg:col-span-3">
                <h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php echo esc_html($contactTitle); ?></h3>
                <?php if ($address !== '') : ?>
                <div class="flex items-start gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin mt-1 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span class="leading-6"><?php echo esc_html($address); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($phoneFactory !== '') :
                    $phoneFactoryForTel = (string) preg_replace('/\([^)]*\)/u', '', $phoneFactory);
                    $phoneFactoryHref   = function_exists('es_clean_phone') ? es_clean_phone($phoneFactoryForTel) : preg_replace('/[^0-9+]/', '', $phoneFactoryForTel);
                    $phoneFactoryDisplay = preg_match('/^([0-9۰-۹٠-٩+\s\-–—]+)(.*)$/u', trim($phoneFactory), $pfm)
                        ? '<bdi dir="ltr">' . esc_html(trim($pfm[1])) . '</bdi>' . ($pfm[2] !== '' ? ' ' . esc_html(trim($pfm[2])) : '')
                        : esc_html($phoneFactory);
                ?>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                    <?php if ($phoneFactoryHref !== '') : ?>
                        <a href="tel:<?php echo esc_attr((string) $phoneFactoryHref); ?>" class="font-bold text-slate-800 hover:text-emerald-700"><?php echo $phoneFactoryDisplay; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above with esc_html() inside a fixed <bdi> wrapper ?></a>
                    <?php else : ?>
                        <span class="font-bold text-slate-800"><?php echo $phoneFactoryDisplay; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above with esc_html() inside a fixed <bdi> wrapper ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($phoneSales !== '') :
                    $phoneSalesForTel = (string) preg_replace('/\([^)]*\)/u', '', $phoneSales);
                    $phoneSalesHref   = function_exists('es_clean_phone') ? es_clean_phone($phoneSalesForTel) : preg_replace('/[^0-9+]/', '', $phoneSalesForTel);
                ?>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                    <?php if ($phoneSalesHref !== '') : ?>
                        <a href="tel:<?php echo esc_attr((string) $phoneSalesHref); ?>" class="hover:text-emerald-700"><?php echo esc_html($salesLineText); ?></a>
                    <?php else : ?>
                        <span><?php echo esc_html($salesLineText); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($email !== '') : ?>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path><rect x="2" y="4" width="20" height="16" rx="2"></rect></svg>
                    <a href="mailto:<?php echo esc_attr($email); ?>" class="hover:text-emerald-700"><?php echo esc_html($email); ?></a>
                </div>
                <?php endif; ?>
                <?php if ($workingHours !== '') : ?>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M12 6v6l4 2"></path><circle cx="12" cy="12" r="10"></circle></svg>
                    <span><?php echo esc_html($workingHours); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Bottom Copyright Row -->
        <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row">
            <div><?php echo esc_html($footerCopyright); ?></div>
            <?php if ($showBackToTop) : ?>
            <button type="button" data-scroll-top="true" class="flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-emerald-800 transition-colors hover:bg-emerald-100 cursor-pointer">
                <span><?php echo esc_html($backToTopText); ?></span>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up h-3.5 w-3.5" aria-hidden="true"><path d="m5 12 7-7 7 7"></path><path d="M12 19V5"></path></svg>
            </button>
            <?php endif; ?>
        </div>
    </div>
</footer>
