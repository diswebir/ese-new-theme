<?php
/**
 * Home Section: Products Comprehensive Catalog Banner (Emerald Editorial + S-Curve Museum Card).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$shopPageUrl = function_exists('es_get_page_url') ? es_get_page_url('shop') : home_url('/shop/');

$catalogKicker    = (string) (function_exists('es_opt') ? es_opt('catalog_kicker') : 'دانلود مستندات فنی · کدهای سامانه ستاد و GS1');
$catalogTitle     = (string) (function_exists('es_opt') ? es_opt('catalog_title') : 'کاتالوگ جامع محصولات و تجهیزات نورپردازی');
$catalogDesc      = (string) (function_exists('es_opt') ? es_opt('catalog_desc') : 'شامل جدول مشخصات فنی، نقشه‌های شبیه‌سازی فوتومتریک و کد سفارش کلیه ادوات نوری برای پیمانکاران و پروژه‌های کلان شهری.');
$catalogBtnText   = (string) (function_exists('es_opt') ? es_opt('catalog_btn_text') : 'دانلود فایل کاتالوگ جامع (PDF)');
$catalogRawUrl    = (string) (function_exists('es_opt') ? es_opt('catalog_file_url', '') : '');
$catalogNoteText  = (string) (function_exists('es_opt') ? es_opt('catalog_note_text') : 'شامل +۱۲۵ محصول تخصصی · آماده ارائه به شهرداری‌ها');
$catalogCardImg   = (string) (function_exists('es_opt') ? es_opt('catalog_card_image', '') : '');
$catalogNotchText = (string) (function_exists('es_opt') ? es_opt('catalog_card_notch_text') : 'نسخه ۱۴۰۴ · ESE');
$catalogCardTitle = (string) (function_exists('es_opt') ? es_opt('catalog_card_title') : 'کاتالوگ فنی و اجرایی');
$catalogCardSub   = (string) (function_exists('es_opt') ? es_opt('catalog_card_subtitle') : 'محصولات نورپردازی شهری');
$catalogCardUrl   = (string) (function_exists('es_opt') ? es_opt('catalog_card_url', '') : '');

$catalogKicker    = trim($catalogKicker) !== '' ? $catalogKicker : __('دانلود مستندات فنی · کدهای سامانه ستاد و GS1', 'erfansanat');
$catalogTitle     = trim($catalogTitle) !== '' ? $catalogTitle : __('کاتالوگ جامع محصولات و تجهیزات نورپردازی', 'erfansanat');
$catalogDesc      = trim($catalogDesc) !== '' ? $catalogDesc : __('شامل جدول مشخصات فنی، نقشه‌های شبیه‌سازی فوتومتریک و کد سفارش کلیه ادوات نوری برای پیمانکاران و پروژه‌های کلان شهری.', 'erfansanat');
$catalogBtnText   = trim($catalogBtnText) !== '' ? $catalogBtnText : __('دانلود فایل کاتالوگ جامع (PDF)', 'erfansanat');
$catalogNoteText  = trim($catalogNoteText) !== '' ? $catalogNoteText : __('شامل +۱۲۵ محصول تخصصی · آماده ارائه به شهرداری‌ها', 'erfansanat');
$catalogNotchText = trim($catalogNotchText) !== '' ? $catalogNotchText : __('نسخه ۱۴۰۴ · ESE', 'erfansanat');
$catalogCardTitle = trim($catalogCardTitle) !== '' ? $catalogCardTitle : __('کاتالوگ فنی و اجرایی', 'erfansanat');
$catalogCardSub   = trim($catalogCardSub) !== '' ? $catalogCardSub : __('محصولات نورپردازی شهری', 'erfansanat');

$resolvedFileUrl = '';
if (trim($catalogRawUrl) !== '') {
    $resolvedFileUrl = function_exists('es_resolve_url') ? es_resolve_url($catalogRawUrl, '') : trim($catalogRawUrl);
}
$hasCatalogFile = ($resolvedFileUrl !== '');
$downloadHref   = $hasCatalogFile ? $resolvedFileUrl : $shopPageUrl;

$resolvedCardUrl = '';
if (trim($catalogCardUrl) !== '') {
    $resolvedCardUrl = function_exists('es_resolve_url') ? es_resolve_url($catalogCardUrl, '') : trim($catalogCardUrl);
}
$cardHref = $resolvedCardUrl !== '' ? $resolvedCardUrl : $shopPageUrl;

$cardImgUrl = '';
if (trim($catalogCardImg) !== '') {
    if (is_numeric($catalogCardImg)) {
        $cardImgUrl = (string) wp_get_attachment_image_url((int) $catalogCardImg, 'large');
    } else {
        $cardImgUrl = function_exists('es_resolve_url') ? es_resolve_url($catalogCardImg, '') : trim($catalogCardImg);
    }
}
if ($cardImgUrl === '') {
    $cardImgUrl = function_exists('es_asset') ? es_asset('images/light-tree.jpg') : '';
}
?>
<section aria-label="<?php esc_attr_e('دانلود کاتالوگ جامع محصولات عرفان صنعت', 'erfansanat'); ?>" class="mx-auto max-w-[1300px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div class="es-home-catalog-banner">
        <div class="es-home-catalog-banner__grid" aria-hidden="true"></div>
        <div class="es-home-catalog-banner__glow" aria-hidden="true"></div>

        <div class="es-home-catalog-banner__inner">
            <div class="es-home-catalog-banner__content">
                <div class="es-home-catalog-banner__kicker">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <span><?php echo esc_html($catalogKicker); ?></span>
                </div>

                <h2 class="es-home-catalog-banner__title">
                    <?php echo esc_html($catalogTitle); ?>
                </h2>

                <p class="es-home-catalog-banner__desc">
                    <?php echo esc_html($catalogDesc); ?>
                </p>

                <div class="es-home-catalog-banner__actions">
                    <a
                        href="<?php echo esc_url($downloadHref); ?>"
                        class="es-home-catalog-banner__btn"
                        <?php echo $hasCatalogFile ? 'target="_blank" rel="noopener noreferrer" download' : ''; ?>
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg>
                        <span><?php echo esc_html($catalogBtnText); ?></span>
                    </a>

                    <?php if ($catalogNoteText !== '') : ?>
                        <span class="es-home-catalog-banner__note">
                            <?php echo esc_html($catalogNoteText); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="es-home-catalog-banner__visual">
                <a href="<?php echo esc_url($cardHref); ?>" class="es-home-catalog-card">
                    <div class="es-home-catalog-card__viewport">
                        <img
                            src="<?php echo esc_url($cardImgUrl); ?>"
                            alt="<?php echo esc_attr($catalogCardTitle); ?>"
                            loading="lazy"
                            decoding="async"
                        />

                        <?php if ($catalogNotchText !== '') : ?>
                            <div class="es-home-catalog-card__notch-dock">
                                <div class="es-home-catalog-card__notch-pill">
                                    <svg viewBox="0 0 36 26" preserveAspectRatio="none" aria-hidden="true" class="es-home-catalog-card__fillet es-home-catalog-card__fillet--left">
                                        <path fill="#ffffff" d="M 36 0 C 18.72 0, 17.28 26, 0 26 L 36 26 Z"></path>
                                    </svg>
                                    <svg viewBox="0 0 36 26" preserveAspectRatio="none" aria-hidden="true" class="es-home-catalog-card__fillet es-home-catalog-card__fillet--right">
                                        <path fill="#ffffff" d="M 0 0 C 17.28 0, 18.72 26, 36 26 L 0 26 Z"></path>
                                    </svg>
                                    <span><?php echo esc_html($catalogNotchText); ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="es-home-catalog-card__cap">
                        <div>
                            <strong class="es-home-catalog-card__cap-title"><?php echo esc_html($catalogCardTitle); ?></strong>
                            <span class="es-home-catalog-card__cap-sub"><?php echo esc_html($catalogCardSub); ?></span>
                        </div>
                        <span class="es-home-catalog-card__cap-go" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17V7h10"/><path d="M17 17 7 7"/></svg>
                        </span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>
