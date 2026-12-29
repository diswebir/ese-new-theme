<?php
/**
 * Home Section: section-features
 *
 * Fully dynamic Features & Engineering Standards section connected to Theme Options:
 * - features_kicker, features_brand_code, features_brand_note, features_title, features_desc
 * - features_bg_image
 * - features_specs repeater
 * - features_gallery_cards repeater
 * - features_cta_text, features_cta_mobile_text, features_cta_url
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$defaultSpecs = [
    [
        'title' => 'ISO 9001:2015',
        'desc'  => __('سیستم بین‌المللی مدیریت کیفیت و تضمین استاندارد', 'erfansanat'),
        'badge' => __('تایید شده', 'erfansanat'),
        'icon'  => 'shield-check',
    ],
    [
        'title' => __('درجه حفاظت IP68', 'erfansanat'),
        'desc'  => __('تزریق مستقیم رزین پلیمری و آب‌بندی مادام‌العمر', 'erfansanat'),
        'badge' => __('ضدآب کامل', 'erfansanat'),
        'icon'  => 'droplets',
    ],
    [
        'title' => __('ایران‌کد GS1', 'erfansanat'),
        'desc'  => __('ثبت رسمی در سامانه تدارکات الکترونیکی دولت (ستاد)', 'erfansanat'),
        'badge' => __('سامانه ستاد', 'erfansanat'),
        'icon'  => 'file-badge',
    ],
];

$defaultGalleryCards = [
    [
        'kicker' => __('سازه و المان شهری', 'erfansanat'),
        'title'  => __('تونل‌های نوری پیکسلی و کمانی', 'erfansanat'),
        'alt'    => __('پروژه‌های تونل نوری عرفان صنعت', 'erfansanat'),
        'url'    => '',
        'image'  => 'images/light-tunnel.webp',
    ],
];

$rawSpecs = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('features_specs', $defaultSpecs)
    : $defaultSpecs;
$specRows = array_values(array_filter($rawSpecs, static function (array $row): bool {
    return trim((string) ($row['title'] ?? '')) !== '' || trim((string) ($row['desc'] ?? '')) !== '';
}));

$rawGalleryCards = function_exists('es_resolve_repeater_rows')
    ? es_resolve_repeater_rows('features_gallery_cards', $defaultGalleryCards)
    : $defaultGalleryCards;
$galleryCards = array_slice(array_values(array_filter($rawGalleryCards, static function (array $row): bool {
    return trim((string) ($row['title'] ?? '')) !== ''
        || trim((string) ($row['kicker'] ?? '')) !== ''
        || trim((string) ($row['image'] ?? '')) !== '';
})), 0, 1);

$featKicker      = (string) es_opt('features_kicker', __('چرا عرفان صنعت اصفهان؟', 'erfansanat'));
$featBrandCode   = trim((string) es_opt('features_brand_code', 'ESE'));
$featBrandNote   = trim((string) es_opt('features_brand_note', 'تاسیس کارخانه از سال ۱۳۷۸ خورشیدی'));
$featTitle       = (string) es_opt('features_title', __('استانداردهای مهندسی و ارزش‌آفرینی در خط تولید', 'erfansanat'));
$featDesc        = (string) es_opt('features_desc', __('کیفیت قطعات صنعتی، ایزولاسیون کامل ضدآب و خدمات متعهدانه وجه تمایز عرفان صنعت است.', 'erfansanat'));
$featBgImage     = (string) es_opt('features_bg_image', 'images/hero.webp');
$featCtaText     = trim((string) es_opt('features_cta_text', 'ارتباط مستقیم با کارخانه'));
$featCtaMobText  = trim((string) es_opt('features_cta_mobile_text', 'ارتباط مستقیم با کارخانه مرکزی'));
$featCtaRawUrl   = trim((string) es_opt('features_cta_url', '/contact/'));
$featCtaUrl      = function_exists('es_resolve_url') ? es_resolve_url($featCtaRawUrl, es_get_page_url('contact')) : es_get_page_url('contact');

$renderSpecIcon = static function (string $icon): string {
    return match ($icon) {
        'droplets'     => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-droplets" aria-hidden="true"><path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"></path><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97"></path></svg>',
        'file-badge'   => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-badge" aria-hidden="true"><path d="M12 22h6a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v3"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M5 17a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"></path><path d="m7 16.5-1.5 5.5-2-1.5-2 1.5 1.5-5.5"></path></svg>',
        'award'        => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>',
        'zap'          => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-zap" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
        'check-circle' => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-check" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>',
        default        => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>',
    };
};

$galleryCount = count($galleryCards);
$textColClass = $galleryCount > 0 ? 'lg:col-span-6' : 'lg:col-span-12';
?>
<section aria-label="<?php esc_attr_e('درباره تاسیس شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'); ?>" class="mx-auto max-w-[1300px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div class="ese-carved-card relative rounded-[2.25rem] border-0 text-white shadow-[0_24px_60px_-24px_rgba(4,120,87,0.38)] sm:rounded-[2.5rem]">
        <div class="ese-card-shadow-wrap pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="ese-card-bg-layer pointer-events-none absolute inset-0 overflow-hidden rounded-[2.25rem] bg-gradient-to-l from-[#064e3b] via-[#065f46] to-[#047857] sm:rounded-[2.5rem]">
                <?php
                if (function_exists('es_render_theme_image')) {
                    echo es_render_theme_image($featBgImage, 'images/hero.webp', 'medium_large', [
                        'alt'      => __('کارخانه دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'),
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'class'    => 'pointer-events-none absolute inset-0 h-full w-full object-cover opacity-14 mix-blend-luminosity',
                    ]);
                } else {
                    echo es_render_image(0, es_asset('images/hero.webp'), 'medium_large', [
                        'alt'      => __('کارخانه دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'),
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'class'    => 'pointer-events-none absolute inset-0 h-full w-full object-cover opacity-14 mix-blend-luminosity',
                    ]);
                }
                ?>
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_80%_20%,rgba(52,211,153,0.22),transparent_55%)]"></div>
            </div>
        </div>
        <div class="absolute -top-0.5 -right-0.5 z-20 ese-corner-notch-wrap ese-corner-notch-wrap--tr">
            <div class="relative rounded-bl-[1.75rem] bg-[#f6f8f7] px-6 py-2.5 sm:rounded-bl-[2rem] sm:px-8 sm:py-3 ese-corner-notch ese-corner-notch--tr">
                <div class="flex items-center gap-2 text-xs sm:text-sm font-black text-emerald-700">
                    <span class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                    <span><?php echo esc_html($featKicker); ?></span>
                </div>
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" class="pointer-events-none absolute top-0.5 -left-[31px] h-8 w-8 text-[#f6f8f7] ese-corner-notch__fillet ese-corner-notch__fillet--left"><path d="M 100 0 L 0 0 C 48 0, 52 100, 100 100 Z" fill="currentColor"></path></svg>
                <svg viewBox="0 0 32 32" aria-hidden="true" class="pointer-events-none absolute right-0.5 -bottom-[31px] h-8 w-8 text-[#f6f8f7] ese-corner-notch__fillet ese-corner-notch__fillet--bottom"><path d="M32 0V32C32 14.327 17.673 0 0 0H32Z" fill="currentColor"></path></svg>
            </div>
        </div>
        <div class="relative z-10 border-0 px-6 pt-15 pb-15 sm:px-10 sm:pt-16 sm:pb-16 lg:px-12">
            <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                <div class="text-right <?php echo esc_attr($textColClass); ?>">
                    <?php if ($featBrandCode !== '' || $featBrandNote !== '') : ?>
                    <div class="inline-flex flex-wrap items-center gap-2.5 rounded-2xl bg-white/10 px-3.5 py-1.5 backdrop-blur-xs">
                        <?php if ($featBrandCode !== '') : ?>
                        <span dir="ltr" class="font-mono text-lg font-black tracking-[0.14em] text-white sm:text-xl"><?php echo esc_html($featBrandCode); ?></span>
                        <?php endif; ?>
                        <?php if ($featBrandCode !== '' && $featBrandNote !== '') : ?>
                        <span class="h-3.5 w-px bg-white/25"></span>
                        <?php endif; ?>
                        <?php if ($featBrandNote !== '') : ?>
                        <span class="text-xs font-extrabold text-emerald-100 sm:text-sm"><?php echo esc_html($featBrandNote); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (trim($featTitle) !== '') : ?>
                    <h2 class="mt-4 text-xl font-black leading-snug text-white sm:text-2xl [text-wrap:balance]"><?php echo esc_html($featTitle); ?></h2>
                    <?php endif; ?>
                    <?php if (trim($featDesc) !== '') : ?>
                    <p class="mt-3 text-right text-xs leading-7 font-medium text-emerald-50/90 sm:text-[13.5px] sm:leading-7"><?php echo esc_html($featDesc); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($specRows)) : ?>
                    <div class="mt-5 grid grid-cols-1 gap-2.5 sm:gap-3">
                        <?php foreach ($specRows as $spec) :
                            $sTitle = trim((string) ($spec['title'] ?? ''));
                            $sDesc  = trim((string) ($spec['desc'] ?? ''));
                            $sBadge = trim((string) ($spec['badge'] ?? ''));
                            $sIcon  = (string) ($spec['icon'] ?? 'shield-check');
                            if ($sTitle === '' && $sDesc === '') {
                                continue;
                            }
                        ?>
                        <div class="flex items-center justify-between rounded-xl bg-white/10 px-4 py-3 backdrop-blur-xs transition-all hover:bg-white/15">
                            <div>
                                <?php if ($sTitle !== '') : ?>
                                <div class="text-xs sm:text-sm font-black text-white tabular-nums"><?php echo esc_html($sTitle); ?></div>
                                <?php endif; ?>
                                <?php if ($sDesc !== '') : ?>
                                <div class="mt-0.5 text-[11px] font-semibold text-emerald-100/90"><?php echo esc_html($sDesc); ?></div>
                                <?php endif; ?>
                            </div>
                            <?php if ($sBadge !== '') : ?>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-emerald-500/25 px-2.5 py-1 text-[11px] font-black text-emerald-200" data-feat-badge="true">
                                <?php echo $renderSpecIcon($sIcon); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed inline SVG from $renderSpecIcon() ?>
                                <span><?php echo esc_html($sBadge); ?></span>
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ($galleryCount > 0) :
                    $gCard   = $galleryCards[0];
                    $gKicker = trim((string) ($gCard['kicker'] ?? ''));
                    $gTitle  = trim((string) ($gCard['title'] ?? ''));
                    $gAlt    = trim((string) ($gCard['alt'] ?? '')) ?: ($gTitle ?: ($gKicker ?: __('گالری عرفان صنعت', 'erfansanat')));
                    $gUrl    = trim((string) ($gCard['url'] ?? ''));
                    $gHref   = ($gUrl !== '' && function_exists('es_resolve_url')) ? es_resolve_url($gUrl, '') : '';
                    $gTag    = $gHref !== '' ? 'a' : 'div';
                    $gAttr   = $gHref !== '' ? ' href="' . esc_url($gHref) . '"' : '';
                ?>
                <div class="flex items-center justify-center lg:col-span-6" data-features-showcase="true">
                    <<?php echo $gTag . $gAttr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'div') and href built with esc_url() ?> class="group relative block h-52 w-full max-w-md overflow-hidden rounded-3xl bg-emerald-950/40 no-underline shadow-xl sm:h-64 lg:h-[290px]">
                        <?php
                        if (function_exists('es_render_theme_image')) {
                            echo es_render_theme_image((string) ($gCard['image'] ?? ''), 'images/light-tunnel.webp', 'large', [
                                'alt'      => $gAlt,
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                                'class'    => 'h-full w-full object-cover transition-transform duration-500 group-hover:scale-105',
                            ]);
                        } else {
                            echo es_render_image(0, es_asset('images/light-tunnel.webp'), 'large', [
                                'alt'      => $gAlt,
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                                'class'    => 'h-full w-full object-cover transition-transform duration-500 group-hover:scale-105',
                            ]);
                        }
                        ?>
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/15 to-transparent"></div>
                        <div class="absolute right-5 bottom-4 left-5 text-right">
                            <?php if ($gKicker !== '') : ?>
                            <div class="text-xs font-bold text-emerald-300"><?php echo esc_html($gKicker); ?></div>
                            <?php endif; ?>
                            <?php if ($gTitle !== '') : ?>
                            <div class="mt-0.5 text-sm font-black text-white sm:text-base"><?php echo esc_html($gTitle); ?></div>
                            <?php endif; ?>
                        </div>
                    </<?php echo $gTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ('a'/'div') and href built with esc_url() ?>>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($featCtaMobText !== '') : ?>
            <div class="mt-5 block sm:hidden" data-features-cta="true">
                <a href="<?php echo esc_url($featCtaUrl); ?>" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3.5 text-xs font-black text-emerald-800 shadow-md transition-all hover:bg-emerald-50">
                    <span><?php echo esc_html($featCtaMobText); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4 text-emerald-700" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php if ($featCtaText !== '') : ?>
        <div class="absolute -bottom-0.5 -left-0.5 z-20 hidden sm:block ese-corner-notch-wrap ese-corner-notch-wrap--bl">
            <div class="relative rounded-tr-[1.75rem] bg-[#f6f8f7] px-6 py-2.5 sm:rounded-tr-[2rem] sm:px-8 sm:py-3 ese-corner-notch ese-corner-notch--bl">
                <a href="<?php echo esc_url($featCtaUrl); ?>" class="inline-flex items-center gap-2 text-xs font-black text-emerald-700 transition-colors hover:text-emerald-900 sm:text-sm">
                    <span><?php echo esc_html($featCtaText); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </a>
                <svg viewBox="0 0 32 32" aria-hidden="true" class="pointer-events-none absolute -top-[31px] left-0.5 h-8 w-8 text-[#f6f8f7] ese-corner-notch__fillet ese-corner-notch__fillet--top"><path d="M0 32V0C0 17.673 14.327 32 32 32H0Z" fill="currentColor"></path></svg>
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" class="pointer-events-none absolute -right-[31px] bottom-0.5 h-8 w-8 text-[#f6f8f7] ese-corner-notch__fillet ese-corner-notch__fillet--right"><path d="M 0 100 L 100 100 C 52 100, 48 0, 0 0 Z" fill="currentColor"></path></svg>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
