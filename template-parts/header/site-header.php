<?php
/**
 * Site Header and Navigation Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$cartCount  = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
$isLoggedIn = is_user_logged_in();

// Header Options Configuration (Layout)
$stickyMode    = function_exists('es_opt') ? es_opt('header_sticky_mode', 'fixed') : 'fixed';
$containerW    = function_exists('es_opt') ? es_opt('header_container_width', '1300') : '1300';
$density       = function_exists('es_opt') ? es_opt('header_density', 'normal') : 'normal';
$bgStyle       = function_exists('es_opt') ? es_opt('header_bg_style', 'glass') : 'glass';
$borderShadow  = function_exists('es_opt') ? es_opt('header_border_shadow', 'border_bottom') : 'border_bottom';

// Top Bar Options
$topbarEnable      = function_exists('es_is_on') ? es_is_on('topbar_enable', true) : true;
$topbarMobile      = function_exists('es_is_on') ? es_is_on('topbar_mobile_enable', false) : false;
$topbarTheme       = function_exists('es_opt') ? es_opt('topbar_theme', 'emerald_soft') : 'emerald_soft';
$topbarBadge       = function_exists('es_opt') ? es_opt('topbar_badge', __('تولید ملی • دانش‌بنیان', 'erfansanat')) : __('تولید ملی • دانش‌بنیان', 'erfansanat');
$topbarText        = function_exists('es_opt') ? es_opt('topbar_text', __('طراحی و تولید انواع المان‌های نوری شهری، درخت نوری هوشمند و پروژکتورهای صنعتی با ۲۴ ماه گارانتی طلایی تعویض', 'erfansanat')) : __('طراحی و تولید انواع المان‌های نوری شهری، درخت نوری هوشمند و پروژکتورهای صنعتی با ۲۴ ماه گارانتی طلایی تعویض', 'erfansanat');
$topbarCtaEnable   = function_exists('es_is_on') ? es_is_on('topbar_cta_enable', true) : true;
$topbarLinkText    = function_exists('es_opt') ? es_opt('topbar_link_text', __('استعلام آنلاین', 'erfansanat')) : __('استعلام آنلاین', 'erfansanat');
$topbarLinkUrl     = function_exists('es_opt') ? es_opt('topbar_link_url', function_exists('es_get_page_url') ? es_get_page_url('contact') : home_url('/contact/')) : home_url('/contact/');
$topbarLinksEnable = function_exists('es_is_on') ? es_is_on('topbar_links_enable', true) : true;
$topbarLinksSource = function_exists('es_opt') ? (string) es_opt('topbar_links_source', 'custom') : 'custom';
$defaultTopbarLinks = [
    ['enabled' => 1, 'title' => __('مجوزها و افتخارات', 'erfansanat'), 'url' => 'licenses', 'highlight' => 0, 'new_tab' => 0],
    ['enabled' => 1, 'title' => __('گارانتی ۲۴ ماهه', 'erfansanat'), 'url' => 'warranty', 'highlight' => 0, 'new_tab' => 0],
    ['enabled' => 1, 'title' => __('استخدام', 'erfansanat'), 'url' => 'recruitment', 'highlight' => 0, 'new_tab' => 0],
    ['enabled' => 1, 'title' => __('پنل کاربری و سفارشات', 'erfansanat'), 'url' => 'myaccount', 'highlight' => 1, 'new_tab' => 0],
];
if (function_exists('es_resolve_repeater_rows')) {
    $topbarCustomLinks = es_resolve_repeater_rows('topbar_custom_links', $defaultTopbarLinks);
} else {
    $topbarCustomLinks = function_exists('es_opt') ? es_opt('topbar_custom_links', $defaultTopbarLinks) : $defaultTopbarLinks;
    if (is_string($topbarCustomLinks)) {
        $decodedLinks      = json_decode($topbarCustomLinks, true);
        $topbarCustomLinks = is_array($decodedLinks) ? $decodedLinks : [];
    }
    if (!is_array($topbarCustomLinks)) {
        $topbarCustomLinks = $defaultTopbarLinks;
    }
}

// Actions & Header Buttons Configuration (Desktop vs Mobile)
$actionsOrderRaw      = function_exists('es_opt') ? es_opt('header_actions_order', 'search,account,cart,cta,phone') : 'search,account,cart,cta,phone';
$actionsOrder         = is_array($actionsOrderRaw) ? $actionsOrderRaw : array_filter(array_map('trim', explode(',', (string) $actionsOrderRaw)));
$showSearch           = function_exists('es_is_on') ? es_is_on('header_show_search_button', true) : true;
$showCart             = function_exists('es_is_on') ? es_is_on('header_show_cart_button', true) : true;
$hideEmptyCart        = function_exists('es_is_on') ? es_is_on('header_cart_hide_empty', false) : false;
$showAccount          = function_exists('es_is_on') ? es_is_on('header_show_account_button', true) : true;
$accountStyle         = function_exists('es_opt') ? es_opt('header_account_style', 'icon_text') : 'icon_text';
$accountAction        = function_exists('es_opt') ? es_opt('header_account_action', 'direct_link') : 'direct_link';
$showCta              = function_exists('es_is_on') ? es_is_on('header_show_cta_button', true) : true;
$ctaText              = function_exists('es_opt') ? es_opt('header_cta_text', __('مشاوره و استعلام پروژه', 'erfansanat')) : __('مشاوره و استعلام پروژه', 'erfansanat');
$ctaDefaultUrl        = function_exists('es_get_page_url') ? es_get_page_url('contact') : '/contact/';
$ctaUrl               = function_exists('es_opt') ? trim((string) es_opt('header_cta_url', '')) : '';
if ($ctaUrl === '' || $ctaUrl === '/contact-us/') {
    $ctaUrl = $ctaDefaultUrl;
}
$ctaStyle             = function_exists('es_opt') ? es_opt('header_cta_style', 'emerald_pill') : 'emerald_pill';
$ctaBgColor           = function_exists('es_opt') ? es_opt('header_cta_bg_color', '#007337') : '#007337';
$ctaTextColor         = function_exists('es_opt') ? es_opt('header_cta_text_color', '#ffffff') : '#ffffff';
$ctaIconColor         = function_exists('es_opt') ? es_opt('header_cta_icon_color', '#ffffff') : '#ffffff';
$showPhone            = function_exists('es_is_on') ? es_is_on('header_show_phone_button', true) : true;
$mobHeaderActionsRaw  = function_exists('es_opt') ? es_opt('header_mobile_actions_order', 'search,account,cart,cta,phone') : 'search,account,cart,cta,phone';
$mobHeaderActions     = is_array($mobHeaderActionsRaw) ? $mobHeaderActionsRaw : array_filter(array_map('trim', explode(',', (string) $mobHeaderActionsRaw)));
$mobHeaderShowSearch  = function_exists('es_is_on') ? es_is_on('header_mobile_show_search', true) : true;
$mobHeaderShowAccount = function_exists('es_is_on') ? es_is_on('header_mobile_show_account', true) : true;
$mobHeaderShowCart    = function_exists('es_is_on') ? es_is_on('header_mobile_show_cart', true) : true;
$mobHeaderShowCta     = function_exists('es_is_on') ? es_is_on('header_mobile_show_cta', false) : false;
$mobHeaderShowPhone   = function_exists('es_is_on') ? es_is_on('header_mobile_show_phone', false) : false;

// Phone Number Dynamic Resolution
$phoneSource     = function_exists('es_opt') ? es_opt('header_phone_source', 'sales') : 'sales';
$phoneSales      = function_exists('es_opt') ? es_opt('phone_sales', '۰۹۱۳۷۹۷۶۹۱۵') : '۰۹۱۳۷۹۷۶۹۱۵';
$phoneFactory    = function_exists('es_opt') ? es_opt('phone_factory', '۰۳۱ - ۹۱۰۹۱۰۱۱') : '۰۳۱ - ۹۱۰۹۱۰۱۱';
$phoneHeader     = ($phoneSource === 'factory') ? $phoneFactory : $phoneSales;
$phoneClean      = function_exists('es_clean_phone') ? es_clean_phone($phoneHeader) : preg_replace('/[^\d+]/', '', (string) preg_replace('/\([^)]*\)/u', '', $phoneHeader));

// Search Configuration
$searchMode       = function_exists('es_opt') ? es_opt('header_search_mode', 'inline') : 'inline';
$searchPlaceholder= function_exists('es_opt') ? es_opt('search_placeholder', __('جستجوی محصول، پروژه شهری، کاتالوگ...', 'erfansanat')) : __('جستجوی محصول، پروژه شهری، کاتالوگ...', 'erfansanat');
$searchScope      = function_exists('es_opt') ? es_opt('header_search_scope', 'all') : 'all';

// Mega Menu & Navigation Configuration
$navSource         = function_exists('es_opt') ? es_opt('header_nav_source', 'mega_catalog') : 'mega_catalog';
$megaProducts      = function_exists('es_is_on') ? es_is_on('mega_products_enable', true) : true;
$megaProjects      = function_exists('es_is_on') ? es_is_on('mega_projects_enable', true) : true;
$desktopTrigger    = function_exists('es_opt') ? (string) es_opt('menu_desktop_trigger', 'hover_click') : 'hover_click';
$megaBackdropOn    = function_exists('es_is_on') ? es_is_on('mega_backdrop_enable', false) : false;
$menuAutoFallback  = function_exists('es_is_on') ? es_is_on('menu_auto_fallback', true) : true;
$mobNavSource      = function_exists('es_opt') ? (string) es_opt('menu_mobile_source', 'sync_desktop') : 'sync_desktop';
$mobAccordionMode  = function_exists('es_opt') ? (string) es_opt('menu_mobile_accordion_mode', 'single') : 'single';
$mobShowTabs       = function_exists('es_is_on') ? es_is_on('menu_mobile_show_tabs', true) : true;
$mobShowParentCta  = function_exists('es_is_on') ? es_is_on('menu_mobile_show_parent_cta', true) : true;
$topbarMenuOn      = function_exists('es_is_on') ? es_is_on('menu_topbar_enable', true) : true;
$isHomePage        = function_exists('is_front_page') ? is_front_page() : false;

// Mobile Drawer Configuration
$mobHeaderType        = function_exists('es_opt') ? es_opt('mobile_drawer_header_type', 'logo_title') : 'logo_title';
$mobCompactTitle      = function_exists('es_opt') ? trim((string) es_opt('mobile_drawer_compact_title', 'منوی ناوبری و دسترسی')) : __('منوی ناوبری و دسترسی', 'erfansanat');
if ($mobCompactTitle === '') {
    $mobCompactTitle = __('منوی ناوبری و دسترسی', 'erfansanat');
}
$drawerSide           = function_exists('es_opt') ? es_opt('mobile_drawer_side', 'right') : 'right';
$mobShowSearch        = function_exists('es_is_on') ? es_is_on('mobile_menu_show_search', true) : true;
$mobSearchPlaceholder = function_exists('es_opt') ? trim((string) es_opt('mobile_menu_search_placeholder', 'جستجو در محصولات و پروژه‌ها...')) : __('جستجو در محصولات و پروژه‌ها...', 'erfansanat');
if ($mobSearchPlaceholder === '') {
    $mobSearchPlaceholder = __('جستجو در محصولات و پروژه‌ها...', 'erfansanat');
}
$mobShowCartBtn       = function_exists('es_is_on') ? es_is_on('mobile_menu_show_cart_btn', true) : true;
$mobCartBtnText       = function_exists('es_opt') ? trim((string) es_opt('mobile_menu_cart_btn_text', 'سبد خرید')) : __('سبد خرید', 'erfansanat');
if ($mobCartBtnText === '') {
    $mobCartBtnText = __('سبد خرید', 'erfansanat');
}
$mobShowAccountBtn    = function_exists('es_is_on') ? es_is_on('mobile_menu_show_account_btn', true) : true;
$mobAccountBtnText    = function_exists('es_opt') ? trim((string) es_opt('mobile_menu_account_btn_text', 'پنل کاربری')) : __('پنل کاربری', 'erfansanat');
if ($mobAccountBtnText === '') {
    $mobAccountBtnText = __('پنل کاربری', 'erfansanat');
}
$mobShowCall          = function_exists('es_is_on') ? es_is_on('mobile_menu_show_call_btns', true) : true;
$mobCallSource        = function_exists('es_opt') ? (string) es_opt('mobile_menu_call_source', 'factory') : 'factory';
$mobCallLabel         = function_exists('es_opt') ? trim((string) es_opt('mobile_menu_call_label', 'تماس با کارخانه:')) : __('تماس با کارخانه:', 'erfansanat');
if ($mobCallLabel === '') {
    $mobCallLabel = __('تماس با کارخانه:', 'erfansanat');
}
$mobCallCustomUrlRaw  = function_exists('es_opt') ? trim((string) es_opt('mobile_menu_call_custom_url', '/contact/')) : '/contact/';
$mobCustomButtonsRaw  = function_exists('es_opt') ? es_opt('mobile_menu_custom_buttons', []) : [];
if (is_string($mobCustomButtonsRaw)) {
    $decodedMobBtns      = json_decode($mobCustomButtonsRaw, true);
    $mobCustomButtonsRaw = is_array($decodedMobBtns) ? $decodedMobBtns : [];
}
if (!is_array($mobCustomButtonsRaw)) {
    $mobCustomButtonsRaw = [];
}
$mobShowSocials       = function_exists('es_is_on') ? es_is_on('mobile_menu_show_socials', true) : true;
$mobDrawerClass       = ($drawerSide === 'left') ? 'fixed inset-y-0 left-0 z-[95] flex h-dvh max-h-dvh w-[88vw] max-w-[380px] flex-col border-r border-emerald-100 bg-white shadow-2xl' : 'fixed inset-y-0 right-0 z-[95] flex h-dvh max-h-dvh w-[88vw] max-w-[380px] flex-col border-l border-emerald-100 bg-white shadow-2xl';
$resolveHeaderLinkUrl = static function (string $rawUrl): string {
    $trimmed = trim($rawUrl);
    if ($trimmed !== '' && preg_match('/^[a-z0-9_-]+$/i', $trimmed) && function_exists('es_get_page_url')) {
        return es_get_page_url($trimmed);
    }
    return function_exists('es_resolve_url') ? es_resolve_url($trimmed, '#') : ($trimmed !== '' ? $trimmed : '#');
};

// Compute Topbar Classes & Theme Contrast
$topbarThemeClass = 'border-emerald-100/70 bg-emerald-50/55 text-slate-600';
if ($topbarTheme === 'emerald_dark') {
    $topbarThemeClass = 'border-emerald-800 bg-emerald-900 text-emerald-100';
} elseif ($topbarTheme === 'slate_dark') {
    $topbarThemeClass = 'border-slate-800 bg-slate-900 text-slate-200';
} elseif ($topbarTheme === 'white_bordered') {
    $topbarThemeClass = 'border-slate-200 bg-white text-slate-700';
}
$topbarVisClass = $topbarMobile ? 'border-b text-[11px] block' : 'border-b text-[11px] hidden md:block';

$topbarIsDark = in_array($topbarTheme, ['emerald_dark', 'slate_dark'], true);
$topbarBtnClass = $topbarIsDark
    ? 'rounded-lg bg-white/15 px-2.5 py-0.5 font-black text-white transition-colors hover:bg-white/25'
    : 'rounded-lg bg-emerald-700/10 px-2.5 py-0.5 font-black text-emerald-800 transition-colors hover:bg-emerald-700 hover:text-white';
$topbarLinkHover = $topbarIsDark ? 'hover:text-white text-emerald-100/90' : 'hover:text-emerald-700';
$topbarUserLink  = $topbarIsDark ? 'text-white font-extrabold hover:text-emerald-200' : 'text-emerald-800 font-extrabold hover:text-emerald-950';

// Header Positioning & Surface Classes
$stickyClass = ($stickyMode === 'static') ? 'relative z-50' : 'fixed inset-x-0 top-0 z-50';
$bgClass = 'bg-white/95 backdrop-blur-md';
if ($bgStyle === 'solid_white') {
    $bgClass = 'bg-white';
} elseif ($bgStyle === 'transparent_home' && is_front_page()) {
    $bgClass = 'bg-transparent backdrop-blur-none';
}

$borderClass = 'border-b border-slate-200/70';
if ($borderShadow === 'drop_shadow') {
    $borderClass = 'shadow-md shadow-slate-900/5';
} elseif ($borderShadow === 'none') {
    $borderClass = 'border-transparent';
}

// Container Width & Density
$containerClass = 'max-w-[1300px]';
if ((string) $containerW === '1440') {
    $containerClass = 'max-w-[1440px]';
} elseif ((string) $containerW === 'full') {
    $containerClass = 'max-w-full px-4 lg:px-8';
}

$densityClass = 'py-2.5';
if ($density === 'compact') {
    $densityClass = 'py-1.5';
} elseif ($density === 'spacious') {
    $densityClass = 'py-3.5';
}

$headerClasses = trim("{$stickyClass} transition-all duration-300 {$borderClass} {$bgClass}");

// Brand & logo variables must be resolved outside $topbarEnable so header and mobile drawer work when topbar is off.
$resolveBrandMediaUrl = static function (mixed $raw): string {
    $val = trim((string) $raw);
    if ($val === '') {
        return '';
    }
    if (is_numeric($val) && function_exists('wp_get_attachment_image_url')) {
        $att = wp_get_attachment_image_url((int) $val, 'medium');
        return is_string($att) ? $att : '';
    }
    return function_exists('es_resolve_url') ? (string) es_resolve_url($val, '') : $val;
};
$siteLogo     = function_exists('es_opt') ? $resolveBrandMediaUrl(es_opt('logo_image', '')) : '';
$siteLogoMob  = function_exists('es_opt') ? $resolveBrandMediaUrl(es_opt('logo_image_mobile', '')) : '';
if ($siteLogoMob === '') {
    $siteLogoMob = $siteLogo;
}
$logoW        = function_exists('es_opt') ? max(28, (int) es_opt('logo_width', 140) ?: 140) : 140;
$logoWMob     = function_exists('es_opt') ? max(28, (int) es_opt('logo_width_mobile', 56) ?: 56) : 56;
$mobLogoAlign = function_exists('es_opt') ? trim((string) es_opt('logo_align_mobile', 'right')) : 'right';
if (!in_array($mobLogoAlign, ['right', 'center', 'left'], true)) {
    $mobLogoAlign = 'right';
}
$showLogoText = function_exists('es_is_on') ? es_is_on('logo_show_text', true) : true;
$siteTitle    = function_exists('es_opt') ? trim((string) es_opt('site_title', 'عرفان صنعت اصفهان')) : __('عرفان صنعت اصفهان', 'erfansanat');
if ($siteTitle === '') {
    $siteTitle = __('عرفان صنعت اصفهان', 'erfansanat');
}
$siteTagline  = function_exists('es_opt') ? trim((string) es_opt('site_tagline', 'شرکت دانش‌بنیان نورپردازی شهری و صنعتی')) : __('شرکت دانش‌بنیان نورپردازی شهری و صنعتی', 'erfansanat');
if ($siteTagline === '') {
    $siteTagline = __('شرکت دانش‌بنیان نورپردازی شهری و صنعتی', 'erfansanat');
}
$logoText     = function_exists('es_opt') ? trim((string) es_opt('logo_text', 'ESE')) : 'ESE';
if ($logoText === '') {
    $logoText = 'ESE';
}
$hasAnyImage     = ($siteLogo !== '' || $siteLogoMob !== '');
$renderBrandText = !$hasAnyImage || $showLogoText;
$logoCssVars     = sprintf('--es-logo-w:%dpx; --es-logo-w-mobile:%dpx;', $logoW, $logoWMob);
?>
<header data-navbar-header="true"
        data-header-is-home="<?php echo $isHomePage ? '1' : '0'; ?>"
        data-header-sticky="<?php echo esc_attr($stickyMode); ?>"
        data-header-bg="<?php echo esc_attr($bgStyle); ?>"
        data-header-border="<?php echo esc_attr($borderShadow); ?>"
        data-header-search-mode="<?php echo esc_attr($searchMode); ?>"
        class="<?php echo esc_attr($headerClasses); ?>"><svg xmlns="http://www.w3.org/2000/svg" class="hidden" aria-hidden="true" data-es-svg-sprite="header"><defs><symbol id="es-ico-arrow-left" viewBox="0 0 24 24"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></symbol><symbol id="es-ico-search" viewBox="0 0 24 24"><path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle></symbol><symbol id="es-ico-chevron-left" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"></path></symbol><symbol id="es-ico-chevron-down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"></path></symbol><symbol id="es-ico-arrow-up-left" viewBox="0 0 24 24"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></symbol><symbol id="es-ico-shopping-bag" viewBox="0 0 24 24"><path d="M16 10a4 4 0 0 1-8 0"></path><path d="M3.103 6.034h17.794"></path><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path></symbol><symbol id="es-ico-user" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></symbol><symbol id="es-ico-x" viewBox="0 0 24 24"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></symbol></defs></svg><?php if ($topbarEnable) : ?>
<div data-topbar="true" data-topbar-mobile="<?php echo $topbarMobile ? 'true' : 'false'; ?>" class="<?php echo esc_attr($topbarVisClass . ' ' . $topbarThemeClass); ?>"><div class="mx-auto flex <?php echo esc_attr($containerClass); ?> items-center justify-between px-5 py-1.5 lg:px-8"><div class="flex items-center gap-2.5 font-medium"><?php if (!empty($topbarBadge)) : ?><span class="rounded-full bg-emerald-700 px-2 py-0.5 text-[10px] font-black text-white"><?php echo esc_html($topbarBadge); ?></span><?php endif; ?><span class="font-extrabold"><?php echo esc_html($topbarText); ?></span></div><?php
$showTopbarCta    = $topbarCtaEnable && !empty($topbarLinkText);
$topbarQuickItems = [];
if ($topbarLinksEnable) {
    if ($topbarLinksSource === 'wp_menu') {
        if (has_nav_menu('topbar-menu')) {
            $tbLocations = get_nav_menu_locations();
            $tbMenuId    = isset($tbLocations['topbar-menu']) ? (int) $tbLocations['topbar-menu'] : 0;
            $tbItems     = $tbMenuId > 0 ? wp_get_nav_menu_items($tbMenuId) : [];
            if (is_array($tbItems) && !empty($tbItems)) {
                $tbTopItems = array_values(array_filter($tbItems, static fn($it) => (int) ($it->menu_item_parent ?? 0) === 0));
                $tbCount    = count($tbTopItems);
                foreach ($tbTopItems as $tbIdx => $tbItem) {
                    $tbItemClasses = is_array($tbItem->classes ?? null) ? $tbItem->classes : [];
                    $isHighlighted = in_array('highlight', $tbItemClasses, true)
                        || in_array('es-highlight', $tbItemClasses, true)
                        || ($tbIdx === $tbCount - 1);
                    $topbarQuickItems[] = [
                        'title'     => (string) $tbItem->title,
                        'url'       => (string) $tbItem->url,
                        'highlight' => $isHighlighted,
                        'new_tab'   => (($tbItem->target ?? '') === '_blank'),
                    ];
                }
            }
        }
    } else {
        foreach ($topbarCustomLinks as $tbRow) {
            if (!is_array($tbRow)) {
                continue;
            }
            $rowEnabledRaw = strtolower(trim((string) ($tbRow['enabled'] ?? '1')));
            if (in_array($rowEnabledRaw, ['0', 'false', 'off', 'no'], true)) {
                continue;
            }
            $rowTitle = trim((string) ($tbRow['title'] ?? ''));
            if ($rowTitle === '') {
                continue;
            }
            $resolvedUrl = $resolveHeaderLinkUrl((string) ($tbRow['url'] ?? ''));
            $rowHighlightRaw = strtolower(trim((string) ($tbRow['highlight'] ?? '0')));
            $rowNewTabRaw    = strtolower(trim((string) ($tbRow['new_tab'] ?? '0')));
            $topbarQuickItems[] = [
                'title'     => $rowTitle,
                'url'       => $resolvedUrl,
                'highlight' => !in_array($rowHighlightRaw, ['', '0', 'false', 'off', 'no'], true),
                'new_tab'   => !in_array($rowNewTabRaw, ['', '0', 'false', 'off', 'no'], true),
            ];
        }
    }
}
if ($showTopbarCta || !empty($topbarQuickItems)) :
?><div data-topbar-actions="true" class="hidden lg:flex items-center gap-3.5"><?php
    if ($showTopbarCta) :
        $resolvedTopbarCtaUrl = function_exists('es_resolve_url') ? es_resolve_url((string) $topbarLinkUrl, $topbarLinkUrl) : $topbarLinkUrl;
        ?><a href="<?php echo esc_url($resolvedTopbarCtaUrl); ?>" class="<?php echo esc_attr($topbarBtnClass); ?>"><?php echo esc_html($topbarLinkText); ?></a><?php
        if (!empty($topbarQuickItems)) :
            ?><span class="text-slate-300">·</span><?php
        endif;
    endif;
    $tbQuickCount = count($topbarQuickItems);
    foreach ($topbarQuickItems as $tbIdx => $tbQuickItem) :
        $tbCls = !empty($tbQuickItem['highlight']) ? $topbarUserLink : ('font-bold transition-colors ' . $topbarLinkHover);
        $tbTargetAttr = !empty($tbQuickItem['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        ?><a href="<?php echo esc_url($tbQuickItem['url']); ?>" class="<?php echo esc_attr($tbCls); ?>"<?php echo $tbTargetAttr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed target/rel attribute literal ?>><?php echo esc_html($tbQuickItem['title']); ?></a><?php
        if ($tbIdx < $tbQuickCount - 1) :
            ?><span class="text-slate-300">·</span><?php
        endif;
    endforeach;
?></div><?php endif; ?></div></div>
<?php endif; ?><div data-header-row="true" data-navbar-row-wrap="true" data-mobile-logo-align="<?php echo esc_attr($mobLogoAlign); ?>" class="relative mx-auto flex <?php echo esc_attr($containerClass . ' ' . $densityClass); ?> items-center justify-between gap-2 px-3 sm:gap-3 sm:px-5 lg:px-8"><a href="<?php echo esc_url(home_url('/')); ?>" data-header-brand="true" class="group flex min-w-0 shrink items-center gap-2 whitespace-nowrap sm:gap-2.5 lg:shrink-0" style="<?php echo esc_attr($logoCssVars); ?>">
<?php
$siteLogoSizeAttrs    = ($siteLogo !== '' && function_exists('es_image_size_attributes')) ? es_image_size_attributes($siteLogo) : '';
$siteLogoMobSizeAttrs = ($siteLogoMob !== '' && $siteLogoMob !== $siteLogo && function_exists('es_image_size_attributes')) ? es_image_size_attributes($siteLogoMob) : $siteLogoSizeAttrs;
if ($siteLogo !== '' && $siteLogo === $siteLogoMob) : ?>
    <img src="<?php echo esc_url($siteLogo); ?>" alt="<?php echo esc_attr($siteTitle); ?>" decoding="async"<?php echo $siteLogoSizeAttrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- es_image_size_attributes() output (integer width/height only) ?> class="es-header-logo-img h-auto shrink-0 object-contain" />
<?php elseif ($siteLogo !== '' || $siteLogoMob !== '') : ?>
    <?php if ($siteLogoMob !== '') : ?>
        <img src="<?php echo esc_url($siteLogoMob); ?>" alt="<?php echo esc_attr($siteTitle); ?>" decoding="async"<?php echo $siteLogoMobSizeAttrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- es_image_size_attributes() output (integer width/height only) ?> class="es-header-logo-img es-header-logo-img--mobile h-auto shrink-0 object-contain" />
    <?php endif; ?>
    <?php if ($siteLogo !== '') : ?>
        <img src="<?php echo esc_url($siteLogo); ?>" alt="<?php echo esc_attr($siteTitle); ?>" decoding="async"<?php echo $siteLogoSizeAttrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- es_image_size_attributes() output (integer width/height only) ?> class="es-header-logo-img es-header-logo-img--desktop h-auto shrink-0 object-contain" />
    <?php else : ?>
        <div class="hidden lg:grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-emerald-200 bg-emerald-50/90 text-sm font-black tracking-tighter text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white"><?php echo esc_html($logoText); ?></div>
    <?php endif; ?>
<?php else : ?>
    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200 bg-emerald-50/90 text-xs font-black tracking-tighter text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white sm:h-10 sm:w-10 sm:text-sm"><?php echo esc_html($logoText); ?></div>
<?php endif; ?>
<?php if ($renderBrandText) : ?>
    <div class="es-header-brand-text min-w-0 leading-tight">
        <div class="truncate text-[13px] font-black tracking-tight text-slate-900 sm:text-[15px]"><?php echo esc_html($siteTitle); ?></div>
        <div class="truncate text-[9.5px] font-semibold text-slate-500 sm:text-[10px] max-[359px]:hidden"><?php echo esc_html($siteTagline); ?></div>
    </div>
<?php endif; ?>
</a><nav aria-label="<?php esc_attr_e('منوی اصلی', 'erfansanat'); ?>" data-header-nav-source="<?php echo esc_attr($navSource); ?>" data-mega-trigger-mode="<?php echo esc_attr($desktopTrigger); ?>" data-mega-backdrop="<?php echo $megaBackdropOn ? 'true' : 'false'; ?>" class="hidden items-center gap-1 lg:flex">
<?php
$desktopLocation = has_nav_menu('main-mega-menu') ? 'main-mega-menu' : (has_nav_menu('primary') ? 'primary' : '');
if ($navSource === 'wp_menu' && $desktopLocation !== '') :
    $desktopMenuArgs = [
        'theme_location' => $desktopLocation,
        'container'      => false,
        'items_wrap'     => '%3$s',
        'walker'         => class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker') ? new \ErfanSanat\Theme\Navigation\MegaMenuWalker() : null,
        'fallback_cb'    => false,
    ];
    if (class_exists('\ErfanSanat\Theme\Core\CacheManager')) {
        echo \ErfanSanat\Theme\Core\CacheManager::renderCachedDesktopMenu($desktopMenuArgs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    } else {
        wp_nav_menu($desktopMenuArgs);
    }
elseif ($navSource !== 'wp_menu' || $menuAutoFallback) :
    $homeStaticCls   = $isHomePage ? 'bg-emerald-50 text-emerald-800' : 'text-slate-700 hover:bg-slate-50 hover:text-emerald-700';
    $fbDefaultCols   = function_exists('es_opt') ? (string) es_opt('mega_default_cols', '2') : '2';
    $fbColsClass     = ($fbDefaultCols === '3') ? 'grid-cols-3 es-mega-cols-3' : 'grid-cols-2 es-mega-cols-2';
    $fbDefaultWidth  = function_exists('es_opt') ? (string) es_opt('mega_default_width', '780') : '780';
    $fbAnimationRaw  = function_exists('es_opt') ? (string) es_opt('mega_animation', 'slide_fade') : 'slide_fade';
    $fbAnimMode      = class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker')
        ? \ErfanSanat\Theme\Navigation\MegaMenuWalker::normalizeAnimation($fbAnimationRaw)
        : (in_array($fbAnimationRaw, ['slide_fade', 'scale_fade', 'instant'], true) ? $fbAnimationRaw : 'slide_fade');
    $fbAnimClass     = class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker')
        ? \ErfanSanat\Theme\Navigation\MegaMenuWalker::resolveAnimClasses($fbAnimMode)
        : 'es-mega-anim-slide invisible opacity-0';
    $fbWidthProd     = class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker')
        ? \ErfanSanat\Theme\Navigation\MegaMenuWalker::resolveWidthClass('default', $fbDefaultWidth)
        : 'max-w-[780px] es-mega-w-780';
    $fbWidthProj     = class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker')
        ? \ErfanSanat\Theme\Navigation\MegaMenuWalker::resolveWidthClass('740', $fbDefaultWidth)
        : 'max-w-[740px] es-mega-w-740';
    $fbWidthCorp     = class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker')
        ? \ErfanSanat\Theme\Navigation\MegaMenuWalker::resolveWidthClass('860', $fbDefaultWidth)
        : 'es-mega-w-860';
    $esTermUrl = static function (string $taxonomy, string $slug, string $fallbackName = ''): string {
        if (function_exists('es_get_term_url')) {
            return es_get_term_url($taxonomy, $slug, $fallbackName);
        }
        $prefix = $taxonomy === 'product_cat' ? 'product-category' : $taxonomy;
        return home_url('/' . $prefix . '/' . rawurlencode($slug) . '/');
    };
?>
<a href="<?php echo esc_url(home_url('/')); ?>" class="rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap <?php echo esc_attr($homeStaticCls); ?>"><?php esc_html_e('صفحه اصلی', 'erfansanat'); ?></a><?php if ($megaProducts) : ?>
<div class="group static" data-mega-menu-products="true"><button type="button" data-desktop-mega-trigger="products" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><span><?php esc_html_e('محصولات', 'erfansanat'); ?></span><span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-1.5 py-0.5 text-[9.5px] font-black text-emerald-700 ring-1 ring-emerald-500/20"><span class="relative flex h-1.5 w-1.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span></span><span><?php esc_html_e('ویژه', 'erfansanat'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-desktop-mega-chevron="true" class="lucide lucide-chevron-down h-3.5 w-3.5 transition-transform duration-200 text-slate-400" aria-hidden="true"><use href="#es-ico-chevron-down"></use></svg></button><div data-desktop-mega-panel="products" data-mega-anim="<?php echo esc_attr($fbAnimMode); ?>" class="absolute inset-x-4 top-full z-50 mx-auto <?php echo esc_attr($fbWidthProd); ?> pt-2.5 lg:inset-x-8 <?php echo esc_attr($fbAnimClass); ?>"><div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="grid grid-cols-12"><div class="col-span-5 border-l border-slate-100 bg-slate-50/70 p-3.5"><div class="mb-2 px-2 text-[10.5px] font-extrabold text-slate-500"><?php esc_html_e('دسته‌بندی تولیدات (۱۵ گروه)', 'erfansanat'); ?></div><div class="space-y-1"><button type="button" data-mega-prod-tab="0" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer bg-white text-emerald-950 shadow-2xs ring-1 ring-emerald-200"><span data-mega-tab-icon="true" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors bg-emerald-700 text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cpu h-4 w-4" aria-hidden="true"><path d="M12 20v2"></path><path d="M12 2v2"></path><path d="M17 20v2"></path><path d="M17 2v2"></path><path d="M2 12h2"></path><path d="M2 17h2"></path><path d="M2 7h2"></path><path d="M20 12h2"></path><path d="M20 17h2"></path><path d="M20 7h2"></path><path d="M7 20v2"></path><path d="M7 2v2"></path><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="8" y="8" width="8" height="8" rx="1"></rect></svg></span><span class="min-w-0 flex-1 truncate text-xs font-extrabold"><?php esc_html_e('پوینت لایت و تجهیزات پیکسلی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 shrink-0 text-emerald-700" aria-hidden="true"><use href="#es-ico-chevron-left"></use></svg></button><button type="button" data-mega-prod-tab="1" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer text-slate-700 hover:bg-white/70"><span data-mega-tab-icon="true" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors bg-emerald-50 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-4 w-4" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg></span><span class="min-w-0 flex-1 truncate text-xs font-extrabold"><?php esc_html_e('ریسه‌ها و تزئینات نوری شهری', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><use href="#es-ico-chevron-left"></use></svg></button><button type="button" data-mega-prod-tab="2" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer text-slate-700 hover:bg-white/70"><span data-mega-tab-icon="true" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors bg-emerald-50 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trees h-4 w-4" aria-hidden="true"><path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"></path><path d="M7 16v6"></path><path d="M13 19v3"></path><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5"></path></svg></span><span class="min-w-0 flex-1 truncate text-xs font-extrabold"><?php esc_html_e('درخت نوری و المان‌های حجمی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><use href="#es-ico-chevron-left"></use></svg></button><button type="button" data-mega-prod-tab="3" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer text-slate-700 hover:bg-white/70"><span data-mega-tab-icon="true" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors bg-emerald-50 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-waves h-4 w-4" aria-hidden="true"><path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path></svg></span><span class="min-w-0 flex-1 truncate text-xs font-extrabold"><?php esc_html_e('والواشر، لینیرلایت و لامپ صنعتی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><use href="#es-ico-chevron-left"></use></svg></button></div></div><div class="col-span-7 flex flex-col justify-between p-4"><div data-mega-prod-panel="0" class="block"><div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'point-light', __('پوینت لایت پیکسل LED', 'erfansanat'))); ?>" class="text-xs font-black text-slate-900 hover:text-emerald-700"><?php esc_html_e('پوینت لایت و تجهیزات پیکسلی', 'erfansanat'); ?></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'point-light', __('پوینت لایت پیکسل LED', 'erfansanat'))); ?>" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 hover:text-emerald-800"><span><?php esc_html_e('مشاهده همه', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5" aria-hidden="true"><use href="#es-ico-arrow-up-left"></use></svg></a></div><div class="grid <?php echo esc_attr($fbColsClass); ?> gap-1.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'point-light', __('پوینت لایت پیکسل LED', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('پوینت لایت پیکسل LED (۴ و ۶ سانتی)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'rise-point-lite-pixel', __('ریسه پوینت لایت پیکسل', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه پوینت لایت پیکسلی هوشمند', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'control-box', __('باکس کنترل هوشمند نورپردازی', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('باکس و برد کنترلی مرکزی (NRF / WiFi)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div><div data-mega-prod-panel="1" class="hidden"><div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'strings-and-lighting-decorations', __('ریسه و تزئینات نورپردازی شهری', 'erfansanat'))); ?>" class="text-xs font-black text-slate-900 hover:text-emerald-700"><?php esc_html_e('ریسه‌ها و تزئینات نوری شهری', 'erfansanat'); ?></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'strings-and-lighting-decorations', __('ریسه و تزئینات نورپردازی شهری', 'erfansanat'))); ?>" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 hover:text-emerald-800"><span><?php esc_html_e('مشاهده همه', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5" aria-hidden="true"><use href="#es-ico-arrow-up-left"></use></svg></a></div><div class="grid <?php echo esc_attr($fbColsClass); ?> gap-1.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'needle-thread', __('ریسه ال ای دی مدل سوزنی', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه ال ای دی مدل سوزنی (IP68)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'ریسه-بلوطی', __('ریسه بلوطی LED', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه بلوطی LED (هفت‌رنگ و تک‌رنگ)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'hazelnut-thread', __('ریسه فندقی', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه فندقی فول‌کالر هوشمند', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'led-string-finger-model', __('ریسه LED انگشتی', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه LED انگشتی ضدآب', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'star-lamp-thread', __('ریسه لامپ ستاره ای', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه لامپ ستاره‌ای دکوراتیو', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'rise-point-lite-pixel', __('ریسه پوینت لایت پیکسل', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('ریسه پوینت لایت پیکسلی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div><div data-mega-prod-panel="2" class="hidden"><div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'urban-lighting-elements', __('المان های نورپردازی شهری', 'erfansanat'))); ?>" class="text-xs font-black text-slate-900 hover:text-emerald-700"><?php esc_html_e('درخت نوری و المان‌های حجمی', 'erfansanat'); ?></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'urban-lighting-elements', __('المان های نورپردازی شهری', 'erfansanat'))); ?>" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 hover:text-emerald-800"><span><?php esc_html_e('مشاهده همه', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5" aria-hidden="true"><use href="#es-ico-arrow-up-left"></use></svg></a></div><div class="grid <?php echo esc_attr($fbColsClass); ?> gap-1.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'light-tree', __('درخت نوری', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('درخت نوری هوشمند (دلسا و آرتام)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'urban-lighting-elements', __('المان های نورپردازی شهری', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('المان‌های نوری شهری و گوی نورانی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'volumetric-elements', __('المان های نوری حجمی', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('المان نوری خورشیدنما (۳۲ و ۴۸ پره)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'light-chandelier', __('لوستر نوری', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('لوستر نوری فضای باز (فروغ و شمسه)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div><div data-mega-prod-panel="3" class="hidden"><div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'wall-washer-inear-light', __('لینیرلایت و والواشر', 'erfansanat'))); ?>" class="text-xs font-black text-slate-900 hover:text-emerald-700"><?php esc_html_e('والواشر، لینیرلایت و لامپ صنعتی', 'erfansanat'); ?></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'wall-washer-inear-light', __('لینیرلایت و والواشر', 'erfansanat'))); ?>" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 hover:text-emerald-800"><span><?php esc_html_e('مشاهده همه', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-3.5 w-3.5" aria-hidden="true"><use href="#es-ico-arrow-up-left"></use></svg></a></div><div class="grid <?php echo esc_attr($fbColsClass); ?> gap-1.5"><a href="<?php echo esc_url($esTermUrl('product_cat', 'wall-washer-inear-light', __('لینیرلایت و والواشر', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('والواشر ال ای دی نما (IP67/IP68)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'wall-washer-inear-light', __('لینیرلایت و والواشر', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('لینیرلایت (چراغ خطی دفنی و روکار)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('product_cat', 'led-lamp', __('لامپ LED', 'erfansanat'))); ?>" class="group/cat flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('لامپ ال ای دی صنعتی و دکوراتیو', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 transition-transform group-hover/cat:-translate-x-0.5 group-hover/cat:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div><div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px]"><a href="<?php echo esc_url(add_query_arg('purchasable', 'true', es_get_page_url('shop'))); ?>" class="inline-flex items-center gap-1.5 font-extrabold text-emerald-800 hover:text-emerald-950"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-3.5 w-3.5 text-emerald-600" aria-hidden="true"><use href="#es-ico-shopping-bag"></use></svg><span><?php esc_html_e('فروشگاه آنلاین (ارسال سریع)', 'erfansanat'); ?></span></a><a href="<?php echo esc_url(es_get_page_url('shop')); ?>" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-3 py-1.5 font-extrabold text-white hover:bg-emerald-800"><span><?php esc_html_e('کاتالوگ کامل (۲۰ محصول)', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div></div></div></div></div>
<?php else : ?>
<a href="<?php echo esc_url(es_get_page_url('shop')); ?>" class="rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><?php esc_html_e('محصولات', 'erfansanat'); ?></a>
<?php endif; ?>
<?php if ($megaProjects) : ?>
<div class="group static" data-mega-menu-projects="true"><button type="button" data-desktop-mega-trigger="projects" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><span><?php esc_html_e('پروژه‌ها', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-desktop-mega-chevron="true" class="lucide lucide-chevron-down h-3.5 w-3.5 transition-transform duration-200 text-slate-400" aria-hidden="true"><use href="#es-ico-chevron-down"></use></svg></button><div data-desktop-mega-panel="projects" data-mega-anim="<?php echo esc_attr($fbAnimMode); ?>" class="absolute inset-x-4 top-full z-50 mx-auto <?php echo esc_attr($fbWidthProj); ?> pt-2.5 lg:inset-x-8 <?php echo esc_attr($fbAnimClass); ?>"><div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="grid grid-cols-12"><div class="col-span-4 flex flex-col justify-between border-l border-slate-100 bg-slate-50/70 p-3.5"><div><div class="mb-2 px-1 text-[10.5px] font-extrabold text-slate-500"><?php esc_html_e('تفکیک پروژه‌ها', 'erfansanat'); ?></div><div class="space-y-1"><button type="button" data-mega-proj-tab="type" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer bg-white text-emerald-950 shadow-2xs ring-1 ring-emerald-200"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-layers h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"></path><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"></path><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"></path></svg><span class="flex-1 text-xs font-extrabold"><?php esc_html_e('بر اساس نوع سازه', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 text-emerald-700" aria-hidden="true"><use href="#es-ico-chevron-left"></use></svg></button><button type="button" data-mega-proj-tab="city" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-right transition-all cursor-pointer text-slate-700 hover:bg-white/70"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg><span class="flex-1 text-xs font-extrabold"><?php esc_html_e('بر اساس شهر اجرا', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-3.5 w-3.5 text-slate-300" aria-hidden="true"><use href="#es-ico-chevron-left"></use></svg></button></div></div><a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="mt-3 flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[11.5px] font-extrabold text-white hover:bg-emerald-800"><span><?php esc_html_e('همه پروژه‌ها', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div><div class="col-span-8 p-4"><div data-mega-proj-panel="type" class="block"><div class="mb-2.5 text-xs font-black text-slate-900"><?php esc_html_e('آرشیو پروژه‌ها بر اساس نوع سازه نوری', 'erfansanat'); ?></div><div class="grid <?php echo esc_attr($fbColsClass); ?> gap-1.5"><a href="<?php echo esc_url($esTermUrl('project_type', 'field-lighting', __('نورپردازی میدان', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('نورپردازی میدان', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'تونل-نوری', __('تونل نوری', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('تونل نوری', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'luminous-elements', __('المان های نورانی', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('المان‌های نورانی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'bridge-lighting', __('نورپردازی پل', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('نورپردازی پل', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'lighting-building', __('نورپردازی ساختمان', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('نورپردازی ساختمان', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'urban-lighting', __('نورپردازی شهری', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('نورپردازی شهری', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'درخت-نوری', __('درخت نوری', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('درخت نوری', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('project_type', 'ball-of-light', __('گوی نورانی', 'erfansanat'))); ?>" class="group/pt flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('گوی نورانی', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pt:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div><div data-mega-proj-panel="city" class="hidden"><div class="mb-2.5 text-xs font-black text-slate-900"><?php esc_html_e('آرشیو پروژه‌ها بر اساس شهر محل اجرا', 'erfansanat'); ?></div><div class="grid grid-cols-3 gap-1.5"><a href="<?php echo esc_url($esTermUrl('city', __('اصفهان', 'erfansanat'), __('اصفهان', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('اصفهان', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', 'alborz', __('البرز', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('استان البرز', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', __('اهواز', 'erfansanat'), __('اهواز', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('اهواز', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', 'tehran', __('تهران', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('تهران', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', 'mashhad', __('مشهد', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('مشهد', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', 'قم-iran', __('قم', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('قم', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', __('کرمان', 'erfansanat'), __('کرمان', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('کرمان', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', 'birjand', __('بیرجند', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('بیرجند', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url(home_url('/city/khorsand/')); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('خورسند', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url($esTermUrl('city', 'iraq', __('عراق', 'erfansanat'))); ?>" class="group/pc flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-950"><span class="truncate"><?php esc_html_e('عراق', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3 w-3 shrink-0 text-slate-300 group-hover/pc:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div></div></div></div></div></div>
<?php else : ?>
<a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><?php esc_html_e('پروژه‌ها', 'erfansanat'); ?></a>
<?php endif; ?>
<div class="group relative"><button type="button" data-desktop-mega-trigger="services" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><span><?php esc_html_e('خدمات', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-desktop-mega-chevron="true" class="lucide lucide-chevron-down h-3.5 w-3.5 transition-transform duration-200 text-slate-400" aria-hidden="true"><use href="#es-ico-chevron-down"></use></svg></button><div data-desktop-mega-panel="services" data-mega-anim="<?php echo esc_attr($fbAnimMode); ?>" class="absolute right-0 top-full z-50 w-[340px] pt-[22px] <?php echo esc_attr($fbAnimClass); ?>" style="padding-top: 22px;"><div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-2 shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="mb-1 flex items-center justify-between px-2.5 py-1.5"><span class="text-[11px] font-black text-slate-500"><?php esc_html_e('خدمات مهندسی و اجرایی', 'erfansanat'); ?></span><a href="<?php echo esc_url(es_get_page_url('services')); ?>" class="text-[11px] font-extrabold text-emerald-700 hover:underline"><?php esc_html_e('همه خدمات ←', 'erfansanat'); ?></a></div><div class="space-y-1"><a href="<?php echo esc_url(home_url('/services/square-lighting/')); ?>" class="group/srv flex items-center justify-between rounded-xl px-3 py-2 text-xs font-extrabold text-slate-700 transition-colors hover:bg-emerald-50/70 hover:text-emerald-900"><span class="truncate"><?php esc_html_e('نورپردازی میدان', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300 group-hover/srv:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url(home_url('/services/street-lighting/')); ?>" class="group/srv flex items-center justify-between rounded-xl px-3 py-2 text-xs font-extrabold text-slate-700 transition-colors hover:bg-emerald-50/70 hover:text-emerald-900"><span class="truncate"><?php esc_html_e('نورپردازی خیابان و بلوار', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300 group-hover/srv:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url(home_url('/services/bridge-lighting/')); ?>" class="group/srv flex items-center justify-between rounded-xl px-3 py-2 text-xs font-extrabold text-slate-700 transition-colors hover:bg-emerald-50/70 hover:text-emerald-900"><span class="truncate"><?php esc_html_e('نورپردازی پل', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300 group-hover/srv:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url(home_url('/services/element-lighting/')); ?>" class="group/srv flex items-center justify-between rounded-xl px-3 py-2 text-xs font-extrabold text-slate-700 transition-colors hover:bg-emerald-50/70 hover:text-emerald-900"><span class="truncate"><?php esc_html_e('نورپردازی المان‌های شهری', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300 group-hover/srv:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a><a href="<?php echo esc_url(home_url('/services/building-lighting/')); ?>" class="group/srv flex items-center justify-between rounded-xl px-3 py-2 text-xs font-extrabold text-slate-700 transition-colors hover:bg-emerald-50/70 hover:text-emerald-900"><span class="truncate"><?php esc_html_e('نورپردازی ساختمان', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300 group-hover/srv:text-emerald-700" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div></div></div><div class="group static" data-mega-menu-corporate="true"><button type="button" data-desktop-mega-trigger="corporate" aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[13px] font-extrabold transition-all cursor-pointer whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><span><?php esc_html_e('درباره شرکت', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-desktop-mega-chevron="true" class="lucide lucide-chevron-down h-3.5 w-3.5 transition-transform duration-200 text-slate-400" aria-hidden="true"><use href="#es-ico-chevron-down"></use></svg></button><div data-desktop-mega-panel="corporate" data-mega-anim="<?php echo esc_attr($fbAnimMode); ?>" class="absolute inset-x-4 top-full z-50 mx-auto <?php echo esc_attr($fbWidthCorp); ?> pt-2.5 lg:inset-x-8 <?php echo esc_attr($fbAnimClass); ?>"><div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)]"><div class="grid grid-cols-12"><div class="col-span-4 flex flex-col justify-between border-l border-slate-100 bg-gradient-to-b from-emerald-50/75 via-emerald-50/30 to-slate-50/60 p-4"><div><div class="inline-flex items-center gap-2 rounded-xl border border-emerald-200/80 bg-white px-2.5 py-1 text-[10.5px] font-black text-emerald-800 shadow-2xs"><span class="h-2 w-2 rounded-full bg-emerald-600"></span><span><?php esc_html_e('تاسیس ۱۳۸۰ · شرکت دانش‌بنیان', 'erfansanat'); ?></span></div><div class="mt-3.5 text-sm font-black text-slate-900"><?php esc_html_e('شرکت دانش‌بنیان عرفان صنعت اصفهان', 'erfansanat'); ?></div><p class="mt-1.5 text-[11.5px] leading-6 font-medium text-slate-600"><?php esc_html_e('طراح و تولیدکننده تخصصی المان‌های نوری شهری، درختان هوشمند، ریسه‌های ضدآب IP68 و سازه‌های خورشیدی در ایران.', 'erfansanat'); ?></p><div class="mt-4 grid grid-cols-2 gap-2"><div class="rounded-xl border border-emerald-100 bg-white/90 px-2.5 py-2 text-center"><div class="text-xs font-black text-emerald-800 tabular-nums"><?php esc_html_e('+۸۵۰', 'erfansanat'); ?></div><div class="text-[10px] font-bold text-slate-500"><?php esc_html_e('پروژه شهری', 'erfansanat'); ?></div></div><div class="rounded-xl border border-emerald-100 bg-white/90 px-2.5 py-2 text-center"><div class="text-xs font-black text-emerald-800 tabular-nums"><?php esc_html_e('۲۴ ماه', 'erfansanat'); ?></div><div class="text-[10px] font-bold text-slate-500"><?php esc_html_e('گارانتی تعویض', 'erfansanat'); ?></div></div></div></div><div class="mt-4 border-t border-emerald-100/80 pt-3"><a href="<?php echo esc_url(es_get_page_url('about')); ?>" class="inline-flex w-full items-center justify-between rounded-xl bg-emerald-700 px-3 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800"><span><?php esc_html_e('معرفی کامل کارخانه و خطوط تولید', 'erfansanat'); ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5 shrink-0" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg></a></div></div><div class="col-span-8 flex flex-col justify-between p-5"><div><div class="mb-3 flex items-center justify-between border-b border-slate-100 px-1 pb-2.5"><span class="text-[11px] font-black text-slate-500"><?php esc_html_e('بخش‌های سازمانی، مجوزها و پشتیبانی', 'erfansanat'); ?></span><span class="font-mono text-[10px] font-bold text-emerald-700">ISO 9001:2015 · GS1</span></div><div class="grid grid-cols-2 gap-2.5"><a href="<?php echo esc_url(es_get_page_url('about')); ?>" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-check2 lucide-file-check-2 h-4 w-4" aria-hidden="true"><path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="m3 15 2 2 4-4"></path></svg></span><div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800"><?php esc_html_e('درباره کارخانه عرفان صنعت', 'erfansanat'); ?></div><div class="mt-0.5 line-clamp-1 text-[10px] font-medium text-slate-500"><?php esc_html_e('بیش از ۲۵ سال تجربه دانش‌بنیان در صنعت روشنایی', 'erfansanat'); ?></div></div></a><a href="<?php echo esc_url(es_get_page_url('licenses')); ?>" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg></span><div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800"><?php esc_html_e('مجوزها و افتخارات رسمی', 'erfansanat'); ?></div><div class="mt-0.5 line-clamp-1 text-[10px] font-medium text-slate-500"><?php esc_html_e('گواهینامه ISO 9001:2015، کد ستاد و GS1', 'erfansanat'); ?></div></div></a><a href="<?php echo esc_url(es_get_page_url('warranty')); ?>" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4 w-4" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg></span><div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800"><?php esc_html_e('شرایط گارانتی ۲۴ ماهه', 'erfansanat'); ?></div><div class="mt-0.5 line-clamp-1 text-[10px] font-medium text-slate-500"><?php esc_html_e('ضمانت تعویض کارخانه و ۵ سال خدمات پس از فروش', 'erfansanat'); ?></div></div></a><a href="<?php echo esc_url(es_get_page_url('faq')); ?>" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-question-mark h-4 w-4" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg></span><div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800"><?php esc_html_e('سوالات متداول (FAQ)', 'erfansanat'); ?></div><div class="mt-0.5 line-clamp-1 text-[10px] font-medium text-slate-500"><?php esc_html_e('پاسخ به پرسش‌های فنی، خرید آنلاین و نصب', 'erfansanat'); ?></div></div></a><a href="<?php echo esc_url(es_get_page_url('recruitment')); ?>" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-building2 lucide-building-2 h-4 w-4" aria-hidden="true"><path d="M10 12h4"></path><path d="M10 8h4"></path><path d="M14 21v-3a2 2 0 0 0-4 0v3"></path><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"></path><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"></path></svg></span><div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800"><?php esc_html_e('فرصت‌های شغلی و استخدام', 'erfansanat'); ?></div><div class="mt-0.5 line-clamp-1 text-[10px] font-medium text-slate-500"><?php esc_html_e('جذب نیروی متخصص در واحدهای فنی و فروش', 'erfansanat'); ?></div></div></a><a href="<?php echo esc_url(es_get_page_url('contact')); ?>" class="group/corp flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 text-slate-800 transition-all duration-150 hover:border-emerald-300/80 hover:bg-white hover:shadow-xs"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200/70 bg-white text-emerald-700 shadow-2xs transition-colors duration-150 group-hover/corp:border-emerald-700 group-hover/corp:bg-emerald-700 group-hover/corp:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg></span><div class="min-w-0 flex-1 text-right"><div class="text-[12px] font-extrabold leading-5 text-slate-800 transition-colors group-hover/corp:text-emerald-800"><?php esc_html_e('تماس با کارخانه و دفتر مرکزی', 'erfansanat'); ?></div><div class="mt-0.5 line-clamp-1 text-[10px] font-medium text-slate-500"><?php esc_html_e('مشاوره رایگان مهندسی و استعلام قیمت روز', 'erfansanat'); ?></div></div></a></div></div></div></div></div></div></div><a href="<?php echo esc_url(es_get_page_url('blog')); ?>" class="rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><?php esc_html_e('وبلاگ', 'erfansanat'); ?></a><a href="<?php echo esc_url(es_get_page_url('contact')); ?>" class="rounded-xl px-3 py-2 text-[13px] font-extrabold transition-colors whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700"><?php esc_html_e('تماس با ما', 'erfansanat'); ?></a>
<?php endif; ?>
</nav><div data-header-actions="true" class="contents lg:flex lg:shrink-0 lg:items-center lg:gap-2"><div data-header-utility-actions="true" class="flex shrink-0 items-center gap-1 min-[380px]:gap-1.5 sm:gap-2">
<?php
$inlineScopePostType = ($searchScope === 'products') ? 'product' : (($searchScope === 'projects') ? 'projects' : '');
$inlineSearchValue   = function_exists('get_search_query') ? (string) get_search_query(false) : '';
$ctaStyleClass       = 'ese-cta-emerald-gradient';
$ctaInlineStyle      = '';
$ctaIconStyle        = '';
if ($ctaStyle === 'emerald_pill') {
    $ctaStyleClass = 'ese-cta-emerald-pill';
} elseif ($ctaStyle === 'dark') {
    $ctaStyleClass = 'bg-slate-900 text-white shadow-sm hover:bg-slate-800 border border-slate-800';
} elseif ($ctaStyle === 'outline') {
    $ctaStyleClass = 'border-2 border-emerald-600 text-emerald-800 bg-transparent hover:bg-emerald-50';
} elseif ($ctaStyle === 'custom') {
    $ctaStyleClass  = 'border border-transparent shadow-sm hover:opacity-95';
    $ctaInlineStyle = sprintf('background-color: %s; color: %s;', esc_attr($ctaBgColor), esc_attr($ctaTextColor));
    $ctaIconStyle   = sprintf('color: %s;', esc_attr($ctaIconColor));
}
$accountLabel = $isLoggedIn ? __('حساب من', 'erfansanat') : __('ورود / ثبت‌نام', 'erfansanat');
$accountUrl   = es_get_page_url('myaccount');

$renderHeaderAction = static function (string $actionKey, string $context) use (
    $searchMode,
    $searchScope,
    $searchPlaceholder,
    $inlineScopePostType,
    $inlineSearchValue,
    $cartCount,
    $hideEmptyCart,
    $accountStyle,
    $accountAction,
    $accountLabel,
    $accountUrl,
    $isLoggedIn,
    $ctaUrl,
    $ctaStyle,
    $ctaStyleClass,
    $ctaInlineStyle,
    $ctaIconStyle,
    $ctaText,
    $phoneClean,
    $phoneHeader
): void {
    $isMobile = ($context === 'mobile');
    if ($actionKey === 'search') :
        if ($searchMode === 'inline') :
            if ($isMobile) :
?>
<button type="button" data-inline-mobile-search-toggle="true" data-search-mode="inline" aria-label="<?php esc_attr_e('جستجو در محصولات و پروژه‌ها', 'erfansanat'); ?>" aria-expanded="false" class="grid h-9 w-9 sm:h-10 sm:w-10 place-items-center rounded-xl border transition-all cursor-pointer border-slate-200 bg-slate-50/80 text-slate-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none h-4 w-4" aria-hidden="true"><use href="#es-ico-search"></use></svg></button>
<?php
            else :
?>
<form role="search"
      method="get"
      action="<?php echo esc_url(home_url('/')); ?>"
      data-search-mode="inline"
      data-inline-search-form="true"
      class="relative flex items-center h-10 w-56 focus-within:w-72 rounded-xl border border-slate-200 bg-slate-50/90 focus-within:border-emerald-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-500/15 transition-all duration-200 overflow-hidden">
    <label for="es-header-inline-search" class="sr-only"><?php esc_html_e('جستجو در محصولات و پروژه‌ها', 'erfansanat'); ?></label>
    <input id="es-header-inline-search"
           type="search"
           name="s"
           value="<?php echo esc_attr($inlineSearchValue); ?>"
           placeholder="<?php echo esc_attr($searchPlaceholder); ?>"
           class="w-full min-w-0 appearance-none border-0 bg-transparent pr-3 pl-9 py-1.5 text-xs font-bold text-slate-800 placeholder:text-slate-500 outline-none shadow-none focus:ring-0"
           autocomplete="off" />
    <?php if ($inlineScopePostType !== '') : ?>
        <input type="hidden" name="post_type" value="<?php echo esc_attr($inlineScopePostType); ?>" />
    <?php endif; ?>
    <button type="submit"
            aria-label="<?php esc_attr_e('جستجو در محصولات و پروژه‌ها', 'erfansanat'); ?>"
            class="absolute left-1 inline-flex h-8 w-8 items-center justify-center rounded-lg text-emerald-700 hover:bg-emerald-50 transition-colors cursor-pointer">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none h-4 w-4" aria-hidden="true"><use href="#es-ico-search"></use></svg>
    </button>
</form>
<?php
            endif;
        else :
?>
<button type="button" data-search-modal-open="true" data-search-mode="modal" aria-label="<?php esc_attr_e('جستجو در محصولات و پروژه‌ها', 'erfansanat'); ?>" aria-expanded="false" class="grid h-9 w-9 sm:h-10 sm:w-10 place-items-center rounded-xl border transition-all cursor-pointer border-slate-200 bg-slate-50/80 text-slate-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none h-4 w-4" aria-hidden="true"><use href="#es-ico-search"></use></svg></button>
<?php
        endif;
    elseif ($actionKey === 'cart') :
        $cartDisplayCls = ($hideEmptyCart && $cartCount <= 0) ? 'hidden' : 'inline-flex';
?>
<button type="button" data-cart-modal-open="true" aria-label="<?php esc_attr_e('سبد خرید و پیش‌فاکتور', 'erfansanat'); ?>"<?php echo $hideEmptyCart ? ' data-hide-when-empty="true"' : ''; ?> class="relative <?php echo esc_attr($cartDisplayCls); ?> h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50/70 text-emerald-900 transition-colors hover:bg-emerald-100 cursor-pointer whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-4 w-4 sm:h-4.5 sm:w-4.5 shrink-0 text-emerald-700" aria-hidden="true"><use href="#es-ico-shopping-bag"></use></svg><span data-header-cart-badge="true" data-cart-count="<?php echo (int) $cartCount; ?>" class="absolute -top-1.5 -right-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-emerald-700 px-1 text-[10.5px] font-black text-white shadow-xs ring-2 ring-white tabular-nums"><?php echo function_exists('es_to_persian_digits') ? es_to_persian_digits($cartCount) : $cartCount; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed data attribute literal ?></span></button>
<?php
    elseif ($actionKey === 'account') :
        if ($isMobile) :
?>
<a href="<?php echo esc_url($accountUrl); ?>" <?php if ($accountAction === 'modal_login' && ! $isLoggedIn) : ?>data-account-action="modal_login" data-auth-modal-open="true"<?php endif; ?> aria-label="<?php echo esc_attr($accountLabel); ?>" title="<?php echo esc_attr($accountLabel); ?>" class="grid h-9 w-9 sm:h-10 sm:w-10 place-items-center rounded-xl border border-slate-200 bg-slate-50/80 text-slate-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 transition-all cursor-pointer whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-4 w-4 sm:h-4.5 sm:w-4.5 text-emerald-700 shrink-0" aria-hidden="true"><use href="#es-ico-user"></use></svg></a>
<?php
        else :
            $accountClasses = 'grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-slate-50/80 text-slate-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800';
            if ($accountStyle === 'icon_text') {
                $accountClasses = 'inline-flex h-10 w-auto px-3 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50/80 text-xs font-bold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800';
            } elseif ($accountStyle === 'capsule') {
                $accountClasses = 'inline-flex h-10 w-auto px-3.5 items-center justify-center gap-2 rounded-full border border-emerald-200 bg-emerald-50/80 text-xs font-black text-emerald-900 shadow-2xs hover:bg-emerald-100';
            }
?>
<a href="<?php echo esc_url($accountUrl); ?>" <?php if ($accountAction === 'modal_login' && ! $isLoggedIn) : ?>data-account-action="modal_login" data-auth-modal-open="true"<?php endif; ?> data-account-style="<?php echo esc_attr($accountStyle); ?>" aria-label="<?php echo esc_attr($accountLabel); ?>" title="<?php echo esc_attr($accountLabel); ?>" class="<?php echo esc_attr($accountClasses); ?> transition-all cursor-pointer whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-4.5 w-4.5 text-emerald-700 shrink-0" aria-hidden="true"><use href="#es-ico-user"></use></svg><?php if ($accountStyle !== 'icon_only') : ?><span class="text-[11.5px] font-bold"><?php echo esc_html($accountLabel); ?></span><?php endif; ?></a>
<?php
        endif;
    elseif ($actionKey === 'cta') :
        if ($isMobile) :
?>
<a href="<?php echo esc_url($ctaUrl); ?>" data-cta-style="<?php echo esc_attr($ctaStyle); ?>" <?php if (!empty($ctaInlineStyle)) : ?>style="<?php echo esc_attr($ctaInlineStyle); ?>"<?php endif; ?> aria-label="<?php echo esc_attr($ctaText); ?>" title="<?php echo esc_attr($ctaText); ?>" class="inline-flex h-9 sm:h-10 items-center justify-center gap-1 rounded-xl <?php echo esc_attr($ctaStyleClass); ?> px-2.5 sm:px-3 text-[11px] sm:text-xs font-black transition-all whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-3.5 w-3.5 shrink-0 text-emerald-200" <?php if (!empty($ctaIconStyle)) : ?>style="<?php echo esc_attr($ctaIconStyle); ?>"<?php endif; ?> aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg><span class="hidden min-[420px]:inline"><?php echo esc_html($ctaText); ?></span></a>
<?php
        else :
?>
<a href="<?php echo esc_url($ctaUrl); ?>" data-cta-style="<?php echo esc_attr($ctaStyle); ?>" <?php if (!empty($ctaInlineStyle)) : ?>style="<?php echo esc_attr($ctaInlineStyle); ?>"<?php endif; ?> class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl <?php echo esc_attr($ctaStyleClass); ?> px-4 text-xs font-black transition-all whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-3.5 w-3.5 shrink-0 text-emerald-200" <?php if (!empty($ctaIconStyle)) : ?>style="<?php echo esc_attr($ctaIconStyle); ?>"<?php endif; ?> aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg><span><?php echo esc_html($ctaText); ?></span></a>
<?php
        endif;
    elseif ($actionKey === 'phone' && $phoneClean !== '') :
        if ($isMobile) :
?>
<a href="tel:<?php echo esc_attr($phoneClean); ?>" aria-label="<?php echo esc_attr($phoneHeader); ?>" title="<?php echo esc_attr($phoneHeader); ?>" class="inline-flex h-9 sm:h-10 items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-2.5 sm:px-3 text-[11px] sm:text-xs font-black text-emerald-800 transition-colors hover:bg-emerald-100 whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-3.5 w-3.5 text-emerald-700" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg><span dir="ltr" class="hidden sm:inline"><?php echo esc_html($phoneHeader); ?></span></a>
<?php
        else :
?>
<a href="tel:<?php echo esc_attr($phoneClean); ?>" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3 text-xs font-black text-emerald-800 transition-colors hover:bg-emerald-100 whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-3.5 w-3.5 text-emerald-700" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg><span dir="ltr"><?php echo esc_html($phoneHeader); ?></span></a>
<?php
        endif;
    endif;
};

$desktopVisibility = [
    'search'  => $showSearch,
    'cart'    => $showCart,
    'account' => $showAccount,
    'cta'     => $showCta,
    'phone'   => $showPhone,
];
$mobileVisibility = [
    'search'  => $mobHeaderShowSearch,
    'cart'    => $mobHeaderShowCart,
    'account' => $mobHeaderShowAccount,
    'cta'     => $mobHeaderShowCta,
    'phone'   => $mobHeaderShowPhone,
];
?>
<div data-desktop-header-actions="true" class="hidden lg:flex lg:items-center lg:gap-2">
<?php
do_action('erfansanat_header_desktop_actions', 'start');
foreach ($actionsOrder as $actionKey) :
    if (!empty($desktopVisibility[$actionKey])) :
        $renderHeaderAction($actionKey, 'desktop');
    endif;
endforeach;
do_action('erfansanat_header_desktop_actions', 'end');
?>
</div>
<div data-mobile-header-actions="true" class="flex items-center gap-1 min-[380px]:gap-1.5 sm:gap-2 lg:hidden">
<?php
foreach ($mobHeaderActions as $mobActionKey) :
    if (!empty($mobileVisibility[$mobActionKey])) :
        $renderHeaderAction($mobActionKey, 'mobile');
    endif;
endforeach;
?>
</div>
<?php do_action('erfansanat_header_mobile_actions'); ?>
<button type="button" data-mobile-toggle="true" class="inline-flex h-9 w-9 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/80 text-xs font-extrabold text-emerald-900 shadow-2xs transition-colors hover:bg-emerald-100 min-[400px]:w-auto min-[400px]:px-2.5 sm:h-10 sm:px-3 lg:hidden cursor-pointer" aria-label="<?php esc_attr_e('باز کردن منوی موبایل', 'erfansanat'); ?>" data-label-open="<?php esc_attr_e('باز کردن منوی موبایل', 'erfansanat'); ?>" data-label-close="<?php esc_attr_e('بستن منوی موبایل', 'erfansanat'); ?>" aria-expanded="false"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu h-4.5 w-4.5 text-emerald-700 sm:h-5 sm:w-5" aria-hidden="true"><path d="M4 5h16"></path><path d="M4 12h16"></path><path d="M4 19h16"></path></svg><span class="hidden text-[11.5px] font-black min-[400px]:inline sm:text-[12px]"><?php esc_html_e('منو', 'erfansanat'); ?></span></button></div></div></div>
<?php if ($searchMode === 'inline') : ?>
<div data-inline-mobile-search-bar="true" class="hidden lg:hidden border-t border-slate-100 bg-white/95 px-3 py-2">
    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative flex items-center rounded-xl border border-emerald-200 bg-slate-50 focus-within:border-emerald-500 focus-within:bg-white overflow-hidden">
        <label for="es-header-mobile-inline-search" class="sr-only"><?php esc_html_e('جستجو در سایت', 'erfansanat'); ?></label>
        <input id="es-header-mobile-inline-search"
               type="search"
               name="s"
               data-inline-mobile-search-input="true"
               value="<?php echo esc_attr($inlineSearchValue); ?>"
               placeholder="<?php echo esc_attr($searchPlaceholder); ?>"
               class="w-full min-w-0 appearance-none border-0 bg-transparent pr-3 pl-10 py-2 text-xs font-bold text-slate-800 placeholder:text-slate-500 outline-none focus:ring-0"
               autocomplete="off" />
        <?php if ($inlineScopePostType !== '') : ?>
            <input type="hidden" name="post_type" value="<?php echo esc_attr($inlineScopePostType); ?>" />
        <?php endif; ?>
        <button type="submit" aria-label="<?php esc_attr_e('جستجو', 'erfansanat'); ?>" class="absolute left-1 inline-flex h-8 w-8 items-center justify-center rounded-lg text-emerald-700 hover:bg-emerald-50 cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none h-4 w-4" aria-hidden="true"><use href="#es-ico-search"></use></svg>
        </button>
    </form>
</div>
<?php else : ?>
<div data-search-modal="true" class="hidden">
    <!-- Floating Mega-Menu Container: Matches header content max-w-[1300px], gap from header pt-2/3, rounded-2xl/3xl, glassmorphic shadow -->
    <div data-search-container="true" data-search-scope="<?php echo esc_attr($searchScope); ?>" class="absolute inset-x-2 top-full z-50 mx-auto max-w-[1300px] pt-2 transition-all duration-200 sm:inset-x-4 sm:pt-3 lg:inset-x-8">
        <div class="flex flex-col rounded-2xl border border-slate-200/90 bg-white/98 p-3 shadow-[0_24px_60px_-18px_rgba(15,23,42,0.22)] backdrop-blur-xl sm:rounded-3xl sm:p-5" style="max-height: calc(100dvh - 5rem);">
            <!-- Search Input Box -->
            <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative flex shrink-0 items-center overflow-hidden rounded-xl border border-emerald-200 bg-slate-50 focus-within:border-emerald-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-500/20 transition-all sm:rounded-2xl">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none absolute right-3 h-4 w-4 text-emerald-600 sm:right-4 sm:h-5 sm:w-5" aria-hidden="true"><use href="#es-ico-search"></use></svg>
                <label for="es-global-search-input" class="sr-only"><?php esc_html_e('جستجو', 'erfansanat'); ?></label>
                <input id="es-global-search-input" name="s" type="search" data-global-search-input="true" placeholder="<?php echo esc_attr(function_exists('es_opt') ? es_opt('search_placeholder') : ''); ?>" class="w-full bg-transparent py-2.5 pl-10 pr-10 text-xs font-bold text-slate-900 outline-none sm:py-3.5 sm:pl-12 sm:pr-12 sm:text-sm" value="" autocomplete="off"/>
                <?php if ($searchScope === 'products') : ?>
                    <input type="hidden" name="post_type" value="product" />
                <?php elseif ($searchScope === 'projects') : ?>
                    <input type="hidden" name="post_type" value="projects" />
                <?php endif; ?>
                <button type="button" data-search-modal-close="true" class="absolute left-2.5 grid h-7 w-7 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer sm:left-3 sm:h-8 sm:w-8" aria-label="<?php esc_attr_e('بستن جستجو', 'erfansanat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4 sm:h-4.5 sm:w-4.5" aria-hidden="true"><use href="#es-ico-x"></use></svg>
                </button>
                <!-- Vibrant sliding progress bar (4px h-1 with emerald/teal gradient and glow) -->
                <div data-search-progress-bar="true" class="pointer-events-none absolute bottom-0 inset-x-0 h-1 bg-slate-100 overflow-hidden hidden shadow-[0_0_12px_rgba(16,185,129,0.6)]">
                    <div class="h-full w-full bg-gradient-to-r from-emerald-500 via-teal-300 to-emerald-600 animate-pulse"></div>
                </div>
            </form>

            <?php
            $popularEnabled = function_exists('es_is_on') ? es_is_on('search_popular_tags_enable', true) : true;
            $popularTitle   = function_exists('es_opt') ? es_opt('search_popular_title', __('جستجوهای پرطرفدار:', 'erfansanat')) : __('جستجوهای پرطرفدار:', 'erfansanat');
            $popularRaw     = function_exists('es_opt') ? es_opt('search_popular_tags', __("درخت نوری آرتام\nچراغ خیابانی\nوالواشر\nپوینت لایت\nریسه نوری", 'erfansanat')) : __("درخت نوری آرتام\nچراغ خیابانی\nوالواشر\nپوینت لایت\nریسه نوری", 'erfansanat');

            $popularTags = [];
            if (is_array($popularRaw)) {
                $popularTags = $popularRaw;
            } elseif (is_string($popularRaw) && trim($popularRaw) !== '') {
                $rawParts = preg_split('/[\r\n,،]+/u', $popularRaw);
                if (!empty($rawParts)) {
                    foreach ($rawParts as $part) {
                        $trimmed = trim($part);
                        if ($trimmed !== '' && !in_array($trimmed, $popularTags, true)) {
                            $popularTags[] = $trimmed;
                        }
                    }
                }
            }

            if ($popularEnabled && !empty($popularTags)) :
            ?>
            <!-- Initial State: Quick Suggestions / Popular Tags (displayed when opened before typing) -->
            <div data-search-suggestions="true" class="mt-2.5 flex shrink-0 flex-wrap items-center gap-1.5 border-t border-slate-100 pt-2.5 sm:mt-3.5 sm:gap-2 sm:pt-3">
                <span class="text-[11px] font-extrabold text-slate-500"><?php echo esc_html($popularTitle ?: __('جستجوهای پرطرفدار:', 'erfansanat')); ?></span>
                <?php foreach ($popularTags as $tag) : ?>
                    <button type="button" data-search-tag="<?php echo esc_attr($tag); ?>" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-bold text-slate-700 transition-colors hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 sm:px-2.5 sm:text-xs cursor-pointer"><?php echo esc_html($tag); ?></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Live Search Hint & State (active while typing) -->
            <div data-search-hint="true" class="mt-2 shrink-0 hidden text-xs font-semibold text-slate-500 sm:mt-3">
                <?php esc_html_e('برای جستجوی زنده، حداقل ۳ حرف تایپ کنید...', 'erfansanat'); ?>
            </div>

            <!-- Dynamic Search Results Wrapper: Scrollable, responsive layout with strictly NO horizontal scroll -->
            <?php
            $showProductsCol = ($searchScope === 'all' || $searchScope === 'products');
            $showProjectsCol = ($searchScope === 'all' || $searchScope === 'projects');
            $gridColsClass   = ($searchScope === 'all') ? 'md:grid-cols-2' : 'grid-cols-1';
            ?>
            <div data-search-results-wrapper="true" class="mt-3 hidden min-w-0 flex-1 overflow-y-auto overflow-x-hidden overscroll-contain px-0.5 sm:px-1 grid gap-4 sm:gap-6 <?php echo esc_attr($gridColsClass); ?>" style="max-height: calc(100dvh - 11.5rem); -webkit-overflow-scrolling: touch;">
                <?php if ($showProductsCol) : ?>
                <div class="min-w-0 w-full overflow-hidden">
                    <div class="mb-2 flex items-center justify-between text-xs font-extrabold text-slate-500">
                        <span><?php esc_html_e('محصولات مرتبط', 'erfansanat'); ?></span>
                        <a href="<?php echo esc_url(es_get_page_url('shop')); ?>" class="text-emerald-700 hover:underline"><?php esc_html_e('همه محصولات ←', 'erfansanat'); ?></a>
                    </div>
                    <div data-global-search-products="true" class="space-y-2 min-w-0 w-full">
                        <!-- Populated dynamically via AJAX -->
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($showProjectsCol) : ?>
                <div class="min-w-0 w-full overflow-hidden">
                    <div class="mb-2 flex items-center justify-between text-xs font-extrabold text-slate-500">
                        <span><?php esc_html_e('پروژه‌های اجراشده', 'erfansanat'); ?></span>
                        <a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="text-emerald-700 hover:underline"><?php esc_html_e('همه پروژه‌ها ←', 'erfansanat'); ?></a>
                    </div>
                    <div data-global-search-projects="true" class="space-y-2 min-w-0 w-full">
                        <!-- Populated dynamically via AJAX -->
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($searchScope === 'all') : ?>
                <div data-global-search-posts-section="true" class="hidden min-w-0 w-full overflow-hidden md:col-span-2 border-t border-slate-100 pt-3">
                    <div class="mb-2 flex items-center justify-between text-xs font-extrabold text-slate-500">
                        <span><?php esc_html_e('مقالات مرتبط', 'erfansanat'); ?></span>
                        <a href="<?php echo esc_url(es_get_page_url('blog')); ?>" class="text-emerald-700 hover:underline"><?php esc_html_e('همه مقالات ←', 'erfansanat'); ?></a>
                    </div>
                    <div data-global-search-posts="true" class="grid gap-2 sm:grid-cols-2 min-w-0 w-full">
                        <!-- Populated dynamically via AJAX -->
                    </div>
                </div>
                <?php endif; ?>
                <div data-search-no-results="true" class="hidden col-span-1 md:col-span-2 py-8 text-center text-xs font-black text-slate-500 rounded-2xl border border-dashed border-slate-200 bg-slate-50">
                    <?php esc_html_e('هیچ نتیجه‌ای متناسب با جستجوی شما یافت نشد.', 'erfansanat'); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</header>
<?php if ($megaBackdropOn) : ?>
<div data-mega-backdrop-overlay="true" class="fixed inset-0 z-40 hidden bg-slate-950/25 backdrop-blur-[1px] transition-opacity duration-200" aria-hidden="true"></div>
<?php endif; ?>
<?php if ($searchMode !== 'inline') : ?>
<!-- Global Search Backdrop: Positioned outside header so it overlays the entire webpage at z-40 without blurring the header -->
<div data-search-backdrop="true" class="fixed inset-0 z-40 hidden bg-slate-950/40 backdrop-blur-xs transition-opacity duration-200 cursor-pointer" aria-hidden="true"></div>
<?php endif; ?>
<div data-mobile-menu="true" class="fixed inset-0 z-[90] lg:hidden hidden" aria-hidden="true"><div data-mobile-backdrop="true" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity"></div><aside data-mobile-sidebar="true" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('منوی موبایل', 'erfansanat'); ?>" class="<?php echo esc_attr($mobDrawerClass); ?>"><div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5" data-mobile-drawer-header="<?php echo esc_attr($mobHeaderType); ?>">
<?php if ($mobHeaderType === 'compact') : ?>
    <div class="flex min-w-0 flex-1 items-center gap-2">
        <div class="grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-emerald-200 bg-emerald-50 text-xs font-black text-emerald-800"><?php echo esc_html(function_exists('es_opt') ? es_opt('logo_text', 'ESE') : 'ESE'); ?></div>
        <span class="truncate text-xs font-black text-slate-800"><?php echo esc_html($mobCompactTitle); ?></span>
    </div>
<?php else : ?>
    <a href="<?php echo esc_url(home_url('/')); ?>" class="flex min-w-0 flex-1 items-center gap-2.5">
<?php
    $logoMob = $siteLogoMob !== '' ? $siteLogoMob : $siteLogo;
    if (!empty($logoMob)) :
?>
        <img src="<?php echo esc_url($logoMob); ?>" alt="<?php echo esc_attr(function_exists('es_opt') ? es_opt('site_title', __('عرفان صنعت اصفهان', 'erfansanat')) : __('عرفان صنعت اصفهان', 'erfansanat')); ?>" loading="lazy" decoding="async"<?php echo $siteLogoMobSizeAttrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- es_image_size_attributes() output (integer width/height only) ?> class="h-8 max-h-8 w-auto max-w-[96px] shrink-0 object-contain" />
<?php else : ?>
        <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-black text-emerald-800"><?php echo esc_html(function_exists('es_opt') ? es_opt('logo_text', 'ESE') : 'ESE'); ?></div>
<?php endif; ?>
        <div class="min-w-0 flex-1 leading-tight">
            <div class="truncate text-[13px] font-black text-slate-900"><?php echo esc_html(function_exists('es_opt') ? es_opt('site_title', __('عرفان صنعت اصفهان', 'erfansanat')) : __('عرفان صنعت اصفهان', 'erfansanat')); ?></div>
            <div class="truncate text-[10px] font-semibold text-emerald-700"><?php echo esc_html(function_exists('es_opt') ? es_opt('site_tagline', __('شرکت دانش‌بنیان نورپردازی شهری', 'erfansanat')) : __('شرکت دانش‌بنیان نورپردازی شهری', 'erfansanat')); ?></div>
        </div>
    </a>
<?php endif; ?>
    <button type="button" data-mobile-close="true" aria-label="<?php esc_attr_e('بستن منو', 'erfansanat'); ?>" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 cursor-pointer"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4.5 w-4.5" aria-hidden="true"><use href="#es-ico-x"></use></svg></button>
</div><?php do_action('erfansanat_mobile_menu_top'); ?><?php if ($mobShowSearch) : ?>
<div class="shrink-0 border-b border-slate-100 px-4 py-2.5">
    <?php if ($searchMode === 'inline') :
        $inlineScopePostType = ($searchScope === 'products') ? 'product' : (($searchScope === 'projects') ? 'projects' : '');
        $inlineSearchValue   = function_exists('get_search_query') ? (string) get_search_query(false) : '';
    ?>
    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" data-mobile-inline-search="true" class="relative flex w-full items-center rounded-xl border border-slate-200 bg-slate-50 focus-within:border-emerald-500 focus-within:bg-white overflow-hidden">
        <label for="es-drawer-inline-search" class="sr-only"><?php echo esc_html($mobSearchPlaceholder); ?></label>
        <input id="es-drawer-inline-search" type="search" name="s" value="<?php echo esc_attr($inlineSearchValue); ?>" placeholder="<?php echo esc_attr($mobSearchPlaceholder); ?>" class="w-full min-w-0 appearance-none border-0 bg-transparent pr-3.5 pl-10 py-2.5 text-xs font-bold text-slate-700 placeholder:text-slate-500 outline-none focus:ring-0" autocomplete="off" />
        <?php if ($inlineScopePostType !== '') : ?>
            <input type="hidden" name="post_type" value="<?php echo esc_attr($inlineScopePostType); ?>" />
        <?php endif; ?>
        <button type="submit" aria-label="<?php esc_attr_e('جستجو', 'erfansanat'); ?>" class="absolute left-1 inline-flex h-8 w-8 items-center justify-center rounded-lg text-emerald-700 hover:bg-emerald-50 cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none h-4 w-4" aria-hidden="true"><use href="#es-ico-search"></use></svg>
        </button>
    </form>
    <?php else : ?>
    <button type="button" data-search-modal-open="true" class="flex w-full items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-600 hover:border-emerald-300 cursor-pointer"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none h-4 w-4 text-emerald-600" aria-hidden="true"><use href="#es-ico-search"></use></svg><span><?php echo esc_html($mobSearchPlaceholder); ?></span></button>
    <?php endif; ?>
</div>
<?php endif; ?><div class="flex-1 space-y-2.5 overflow-y-auto overscroll-contain px-3.5 py-3.5" data-mobile-accordion-mode="<?php echo esc_attr($mobAccordionMode); ?>" data-mobile-show-tabs="<?php echo $mobShowTabs ? '1' : '0'; ?>" data-mobile-show-parent-cta="<?php echo $mobShowParentCta ? '1' : '0'; ?>">
<?php
if ($navSource === 'wp_menu' && $mobNavSource === 'separate_mobile' && has_nav_menu('mobile-menu')) :
    wp_nav_menu([
        'theme_location' => 'mobile-menu',
        'container'      => false,
        'items_wrap'     => '%3$s',
        'walker'         => class_exists('\ErfanSanat\Theme\Navigation\MobileMenuWalker') ? new \ErfanSanat\Theme\Navigation\MobileMenuWalker() : null,
        'fallback_cb'    => false,
    ]);
else :
?>
<div data-mobile-nav-mirror="true" class="space-y-2.5"></div>
<?php endif; ?></div><?php
$mobCustomButtons = [];
foreach ($mobCustomButtonsRaw as $mcRow) {
    if (!is_array($mcRow)) {
        continue;
    }
    $mcEnabledRaw = strtolower(trim((string) ($mcRow['enabled'] ?? '1')));
    if (in_array($mcEnabledRaw, ['0', 'false', 'off', 'no'], true)) {
        continue;
    }
    $mcTitle = trim((string) ($mcRow['title'] ?? ''));
    if ($mcTitle === '') {
        continue;
    }
    $mcStyle = (string) ($mcRow['style'] ?? 'outline');
    if (!in_array($mcStyle, ['outline', 'emerald_soft', 'emerald_solid'], true)) {
        $mcStyle = 'outline';
    }
    $mcNewTabRaw = strtolower(trim((string) ($mcRow['new_tab'] ?? '0')));
    $mobCustomButtons[] = [
        'title'   => $mcTitle,
        'url'     => $resolveHeaderLinkUrl((string) ($mcRow['url'] ?? '')),
        'style'   => $mcStyle,
        'new_tab' => !in_array($mcNewTabRaw, ['', '0', 'false', 'off', 'no'], true),
    ];
}
$tg = ($mobShowSocials && function_exists('es_opt')) ? es_opt('social_telegram', 'https://t.me/erfansanat') : '';
$ig = ($mobShowSocials && function_exists('es_opt')) ? es_opt('social_instagram', 'https://instagram.com/erfansanat') : '';
$ap = ($mobShowSocials && function_exists('es_opt')) ? es_opt('social_aparat', 'https://aparat.com/erfansanat') : '';
$hasDrawerSocials = $mobShowSocials && (!empty($tg) || !empty($ig) || !empty($ap));
if ($mobShowCartBtn || $mobShowAccountBtn || !empty($mobCustomButtons) || $mobShowCall || $hasDrawerSocials) :
?><div data-mobile-drawer-footer="true" class="shrink-0 space-y-2 border-t border-slate-100 bg-slate-50 p-3.5"><?php
if ($mobShowCartBtn || $mobShowAccountBtn) :
    $mobQuickColsCls = ($mobShowCartBtn && $mobShowAccountBtn) ? 'grid-cols-2' : 'grid-cols-1';
?><div data-mobile-drawer-quick-actions="true" class="grid <?php echo esc_attr($mobQuickColsCls); ?> gap-2"><?php if ($mobShowCartBtn) : ?><button type="button" data-cart-modal-open="true" data-mobile-drawer-cart="true" class="flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-white py-2.5 text-xs font-black text-emerald-900 shadow-2xs cursor-pointer whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-bag h-4 w-4 text-emerald-700" aria-hidden="true"><use href="#es-ico-shopping-bag"></use></svg><span><?php echo esc_html($mobCartBtnText); ?></span></button><?php endif; ?><?php if ($mobShowAccountBtn) : ?><a href="<?php echo esc_url(es_get_page_url('myaccount')); ?>" data-mobile-drawer-account="true" <?php if ($accountAction === 'modal_login' && ! $isLoggedIn) : ?>data-account-action="modal_login" data-auth-modal-open="true"<?php endif; ?> class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white py-2.5 text-xs font-black text-slate-800 shadow-2xs whitespace-nowrap"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-4 w-4 text-emerald-700" aria-hidden="true"><use href="#es-ico-user"></use></svg><span><?php echo esc_html($mobAccountBtnText); ?></span></a><?php endif; ?></div><?php
endif;
if (!empty($mobCustomButtons)) :
?><div data-mobile-drawer-custom-buttons="true" class="space-y-1.5"><?php
    foreach ($mobCustomButtons as $mcBtn) :
        $mcBtnCls = match ($mcBtn['style']) {
            'emerald_solid' => 'bg-emerald-700 text-white border-emerald-700 hover:bg-emerald-800',
            'emerald_soft'  => 'border-emerald-200 bg-emerald-50/90 text-emerald-900 hover:bg-emerald-100',
            default         => 'border-slate-200 bg-white text-slate-800 hover:border-emerald-300 hover:text-emerald-900',
        };
        $mcTarget = $mcBtn['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
        ?><a href="<?php echo esc_url($mcBtn['url']); ?>" class="flex w-full items-center justify-center gap-1.5 rounded-xl border py-2.5 px-3 text-xs font-black shadow-2xs transition-colors <?php echo esc_attr($mcBtnCls); ?>"<?php echo $mcTarget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed target/rel attribute literal ?>><span><?php echo esc_html($mcBtn['title']); ?></span></a><?php
    endforeach;
?></div><?php
endif;
if ($mobShowCall) :
    if ($mobCallSource === 'custom_link') :
        $mobCallHref = $resolveHeaderLinkUrl($mobCallCustomUrlRaw !== '' ? $mobCallCustomUrlRaw : '/contact/');
?>
<a href="<?php echo esc_url($mobCallHref); ?>" data-mobile-drawer-call="true" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 py-2.5 text-xs font-black text-white shadow-sm hover:bg-emerald-800"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4" aria-hidden="true"><use href="#es-ico-arrow-left"></use></svg><span><?php echo esc_html($mobCallLabel); ?></span></a>
<?php
    else :
        $mobCallPhone      = ($mobCallSource === 'sales') ? $phoneSales : $phoneFactory;
        $mobCallPhoneClean = function_exists('es_clean_phone') ? es_clean_phone($mobCallPhone) : preg_replace('/[^\d+]/', '', (string) preg_replace('/\([^)]*\)/u', '', $mobCallPhone));
        if ($mobCallPhoneClean !== '') :
?>
<a href="tel:<?php echo esc_attr($mobCallPhoneClean); ?>" data-mobile-drawer-call="true" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 py-2.5 text-xs font-black text-white shadow-sm hover:bg-emerald-800"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg><span><?php echo esc_html($mobCallLabel); ?> <bdi dir="ltr"><?php echo esc_html($mobCallPhone); ?></bdi></span></a>
<?php
        endif;
    endif;
endif;
if ($hasDrawerSocials) :
?>
<div data-mobile-drawer-socials="true" class="flex items-center justify-center gap-2.5 pt-2 border-t border-slate-100">
    <?php if (!empty($tg)) : ?>
        <a href="<?php echo esc_url($tg); ?>" target="_blank" rel="noopener noreferrer" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 transition-colors" title="<?php esc_attr_e('تلگرام', 'erfansanat'); ?>">
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 0 0-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.52 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg>
        </a>
    <?php endif; ?>
    <?php if (!empty($ig)) : ?>
        <a href="<?php echo esc_url($ig); ?>" target="_blank" rel="noopener noreferrer" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 transition-colors" title="<?php esc_attr_e('اینستاگرام', 'erfansanat'); ?>">
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
        </a>
    <?php endif; ?>
    <?php if (!empty($ap)) : ?>
        <a href="<?php echo esc_url($ap); ?>" target="_blank" rel="noopener noreferrer" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 transition-colors" title="<?php esc_attr_e('آپارات', 'erfansanat'); ?>">
            <span class="text-[10px] font-black text-rose-600"><?php esc_html_e('آپارات', 'erfansanat'); ?></span>
        </a>
    <?php endif; ?>
</div>
<?php
endif;
?></div><?php endif; ?></aside></div>

<?php get_template_part('template-parts/header/cart-modal'); ?>
<?php
$needAuthModal = ! $isLoggedIn && (
    $accountAction === 'modal_login'
    || ( function_exists('is_product') && is_product() )
    || ( function_exists('is_page_template') && is_page_template('page-templates/page-recruitment.php') )
    || ( function_exists('is_page') && is_page('recruitment') )
);
if ( $needAuthModal ) {
    get_template_part('template-parts/header/auth-modal');
}
?>
