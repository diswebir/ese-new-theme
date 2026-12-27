<?php
/**
 * Test Suite: Comprehensive End-to-End Verification of All 41 Header Theme Options
 * 
 * Verifies 100% of header options across the 6 subpanels:
 *  - Subpanel 1: topbar   (7 options)
 *  - Subpanel 2: layout   (5 options)
 *  - Subpanel 3: actions  (14 options)
 *  - Subpanel 4: search   (6 options)
 *  - Subpanel 5: mega     (4 options)
 *  - Subpanel 6: mobile   (5 options)
 * 
 * Execution:
 *   php tests/HeaderOptionsFullE2ETest.php
 */

declare(strict_types=1);

// Bootstrap WordPress Environment
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

// Test Runner Infrastructure
$passed = 0;
$failed = 0;

function assertCondition(bool $condition, string $gateId, string $description): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$gateId}: {$description}\n";
    } else {
        $failed++;
        echo " [FAIL] {$gateId}: {$description}\n";
    }
}

/**
 * Render site-header.php template part with mocked theme options.
 */
function renderHeaderWithMock(array $mockOptions): string {
    add_filter('pre_option_ese_theme_options', fn() => $mockOptions);
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }
    
    ob_start();
    require dirname(__DIR__) . '/template-parts/header/site-header.php';
    $output = ob_get_clean();
    
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }
    
    return $output;
}

echo "\n=================================================================\n";
echo "  COMPREHENSIVE E2E VERIFICATION: ALL 41 HEADER OPTIONS          \n";
echo "=================================================================\n\n";

// ─────────────────────────────────────────────────────────────
// SECTION 1: SCHEMA STRUCTURE & INVENTORY INTEGRITY (41 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "--- SECTION 1: Schema Structure & Inventory Integrity ---\n";

$schema = OptionsSchema::getSchema();
assertCondition(isset($schema['header']), 'GATE-SCH-01', 'Header tab is registered in OptionsSchema');

$headerPanels = $schema['header']['panels'] ?? [];
assertCondition(count($headerPanels) === 6, 'GATE-SCH-02', 'Header tab has exactly 6 subpanels');

$expectedSubpanels = ['topbar', 'layout', 'actions', 'search', 'mega', 'mobile'];
$actualSubpanels = array_column($headerPanels, 'id');
assertCondition(empty(array_diff($expectedSubpanels, $actualSubpanels)), 'GATE-SCH-03', 'Subpanel IDs match topbar, layout, actions, search, mega, mobile');

$expectedOptions = [
    // Subpanel: topbar (7)
    'topbar_enable', 'topbar_theme', 'topbar_badge', 'topbar_text', 'topbar_link_text', 'topbar_link_url', 'topbar_mobile_enable',
    // Subpanel: layout (5)
    'header_sticky_mode', 'header_container_width', 'header_density', 'header_bg_style', 'header_border_shadow',
    // Subpanel: actions (15)
    'header_actions_order', 'header_mobile_actions_order', 'header_account_style', 'header_account_action', 'header_cart_hide_empty', 'header_cta_text', 'header_cta_url', 'header_cta_style', 'header_cta_bg_color', 'header_cta_text_color', 'header_cta_icon_color', 'header_show_phone_button', 'header_phone_source', 'phone_sales', 'phone_factory',
    // Subpanel: search (6)
    'header_search_mode', 'search_placeholder', 'header_search_scope', 'search_popular_tags_enable', 'search_popular_title', 'search_popular_tags',
    // Subpanel: mega (3 — badges moved exclusively to WP Nav Menus item settings)
    'header_nav_source', 'mega_products_enable', 'mega_projects_enable',
    // Subpanel: mobile (15)
    'mobile_drawer_header_type', 'mobile_drawer_side', 'mobile_drawer_compact_title', 'mobile_menu_show_search', 'mobile_menu_search_placeholder', 'mobile_menu_show_cart_btn', 'mobile_menu_cart_btn_text', 'mobile_menu_show_account_btn', 'mobile_menu_account_btn_text', 'mobile_menu_show_call_btns', 'mobile_menu_call_source', 'mobile_menu_call_label', 'mobile_menu_call_custom_url', 'mobile_menu_custom_buttons', 'mobile_menu_show_socials',
];

assertCondition(count($expectedOptions) === 51, 'GATE-SCH-04', 'Total expected options list equals exactly 51');

$allSchemaFields = [];
foreach ($headerPanels as $panel) {
    if (!empty($panel['fields'])) {
        foreach ($panel['fields'] as $key => $field) {
            $allSchemaFields[$key] = $field;
        }
    }
}

$missingKeys = array_diff($expectedOptions, array_keys($allSchemaFields));
assertCondition(empty($missingKeys), 'GATE-SCH-05', 'All 38 options exist in OptionsSchema. Missing: ' . implode(', ', $missingKeys));

$defaults = OptionsSchema::getDefaults();
$missingDefaults = [];
foreach ($expectedOptions as $optKey) {
    if (!array_key_exists($optKey, $defaults)) {
        $missingDefaults[] = $optKey;
    }
}
assertCondition(empty($missingDefaults), 'GATE-SCH-06', 'All 38 options have default values defined in getDefaults()');


// ─────────────────────────────────────────────────────────────
// SECTION 2: SUBPANEL 1 - TOPBAR (7 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 2: Subpanel 1 - Topbar End-to-End Rendering ---\n";

// 1. topbar_enable
$htmlTopbarOff = renderHeaderWithMock(['topbar_enable' => 0]);
assertCondition(!str_contains($htmlTopbarOff, 'topbarThemeClass') && !str_contains($htmlTopbarOff, 'تولید ملی • دانش‌بنیان'), 'GATE-TOP-01', 'topbar_enable=0 hides the entire topbar');

$htmlTopbarOn = renderHeaderWithMock(['topbar_enable' => 1]);
assertCondition(str_contains($htmlTopbarOn, 'تولید ملی • دانش‌بنیان'), 'GATE-TOP-02', 'topbar_enable=1 displays the topbar');

// 2. topbar_mobile_enable
$htmlMobOff = renderHeaderWithMock(['topbar_mobile_enable' => 0]);
assertCondition(str_contains($htmlMobOff, 'hidden md:block'), 'GATE-TOP-03', 'topbar_mobile_enable=0 hides on small viewports with hidden md:block');

$htmlMobOn = renderHeaderWithMock(['topbar_mobile_enable' => 1]);
assertCondition(str_contains($htmlMobOn, 'flex'), 'GATE-TOP-04', 'topbar_mobile_enable=1 enables responsive mobile display');

// 3. topbar_theme
$htmlEmeraldDark = renderHeaderWithMock(['topbar_theme' => 'emerald_dark']);
assertCondition(str_contains($htmlEmeraldDark, 'border-emerald-800') && str_contains($htmlEmeraldDark, 'bg-emerald-900'), 'GATE-TOP-05', 'topbar_theme=emerald_dark applies border-emerald-800 bg-emerald-900');

$htmlSlateDark = renderHeaderWithMock(['topbar_theme' => 'slate_dark']);
assertCondition(str_contains($htmlSlateDark, 'border-slate-800') && str_contains($htmlSlateDark, 'bg-slate-900'), 'GATE-TOP-06', 'topbar_theme=slate_dark applies border-slate-800 bg-slate-900');

$htmlWhiteBordered = renderHeaderWithMock(['topbar_theme' => 'white_bordered']);
assertCondition(str_contains($htmlWhiteBordered, 'border-slate-200') && str_contains($htmlWhiteBordered, 'bg-white'), 'GATE-TOP-07', 'topbar_theme=white_bordered applies border-slate-200 bg-white');

// 4. topbar_badge, topbar_text, topbar_link_text, topbar_link_url
$htmlCustomTopbar = renderHeaderWithMock([
    'topbar_badge'     => 'پیشنهاد شگفت‌انگیز',
    'topbar_text'      => 'تخفیف ویژه نورپردازی پروژه‌های شهری و المان‌ها',
    'topbar_link_text' => 'مشاهده کاتالوگ نوروزی',
    'topbar_link_url'  => 'https://example.com/catalog',
]);
assertCondition(str_contains($htmlCustomTopbar, 'پیشنهاد شگفت‌انگیز'), 'GATE-TOP-08', 'topbar_badge renders custom badge text');
assertCondition(str_contains($htmlCustomTopbar, 'تخفیف ویژه نورپردازی پروژه‌های شهری و المان‌ها'), 'GATE-TOP-09', 'topbar_text renders custom announcement text');
assertCondition(str_contains($htmlCustomTopbar, 'مشاهده کاتالوگ نوروزی'), 'GATE-TOP-10', 'topbar_link_text renders custom link text');
assertCondition(str_contains($htmlCustomTopbar, 'https://example.com/catalog'), 'GATE-TOP-11', 'topbar_link_url sets custom href attribute');


// ─────────────────────────────────────────────────────────────
// SECTION 3: SUBPANEL 2 - LAYOUT (5 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 3: Subpanel 2 - Layout End-to-End Rendering ---\n";

// 1. header_sticky_mode
$htmlStickyFixed = renderHeaderWithMock(['header_sticky_mode' => 'fixed']);
assertCondition(str_contains($htmlStickyFixed, 'fixed inset-x-0 top-0') && str_contains($htmlStickyFixed, 'data-header-sticky="fixed"'), 'GATE-LAY-01', 'header_sticky_mode=fixed applies fixed positioning classes');

$htmlStickySmart = renderHeaderWithMock(['header_sticky_mode' => 'smart_hide']);
assertCondition(str_contains($htmlStickySmart, 'data-header-sticky="smart_hide"'), 'GATE-LAY-02', 'header_sticky_mode=smart_hide sets data attribute for smart scroll toggle');

$htmlStickyStatic = renderHeaderWithMock(['header_sticky_mode' => 'static']);
assertCondition(str_contains($htmlStickyStatic, 'relative z-50') && str_contains($htmlStickyStatic, 'data-header-sticky="static"'), 'GATE-LAY-03', 'header_sticky_mode=static applies relative positioning');

// 2. header_container_width
$htmlWidth1300 = renderHeaderWithMock(['header_container_width' => '1300']);
assertCondition(str_contains($htmlWidth1300, 'max-w-[1300px]'), 'GATE-LAY-04', 'header_container_width=1300 applies max-w-[1300px]');

$htmlWidth1440 = renderHeaderWithMock(['header_container_width' => '1440']);
assertCondition(str_contains($htmlWidth1440, 'max-w-[1440px]'), 'GATE-LAY-05', 'header_container_width=1440 applies max-w-[1440px] (resolving integer/string comparison)');

$htmlWidthFull = renderHeaderWithMock(['header_container_width' => 'full']);
assertCondition(str_contains($htmlWidthFull, 'max-w-full'), 'GATE-LAY-06', 'header_container_width=full applies max-w-full');

// 3. header_density
$htmlDenseNormal = renderHeaderWithMock(['header_density' => 'normal']);
assertCondition(str_contains($htmlDenseNormal, 'py-2.5'), 'GATE-LAY-07', 'header_density=normal applies py-2.5');

$htmlDenseCompact = renderHeaderWithMock(['header_density' => 'compact']);
assertCondition(str_contains($htmlDenseCompact, 'py-1.5'), 'GATE-LAY-08', 'header_density=compact applies py-1.5');

$htmlDenseSpacious = renderHeaderWithMock(['header_density' => 'spacious']);
assertCondition(str_contains($htmlDenseSpacious, 'py-3.5'), 'GATE-LAY-09', 'header_density=spacious applies py-3.5');

// 4. header_bg_style
$htmlBgGlass = renderHeaderWithMock(['header_bg_style' => 'glass']);
assertCondition(str_contains($htmlBgGlass, 'bg-white/95') && str_contains($htmlBgGlass, 'backdrop-blur-md'), 'GATE-LAY-10', 'header_bg_style=glass applies glassmorphism classes');

$htmlBgSolid = renderHeaderWithMock(['header_bg_style' => 'solid_white']);
assertCondition(str_contains($htmlBgSolid, 'bg-white') && str_contains($htmlBgSolid, 'data-header-bg="solid_white"'), 'GATE-LAY-11', 'header_bg_style=solid_white applies solid white');

$htmlBgTransparent = renderHeaderWithMock(['header_bg_style' => 'transparent_home']);
assertCondition(str_contains($htmlBgTransparent, 'data-header-bg="transparent_home"'), 'GATE-LAY-12', 'header_bg_style=transparent_home sets data-header-bg attribute');

// 5. header_border_shadow
$htmlBorderBottom = renderHeaderWithMock(['header_border_shadow' => 'border_bottom']);
assertCondition(str_contains($htmlBorderBottom, 'border-b border-slate-200/70'), 'GATE-LAY-13', 'header_border_shadow=border_bottom applies bottom border');

$htmlDropShadow = renderHeaderWithMock(['header_border_shadow' => 'drop_shadow']);
assertCondition(str_contains($htmlDropShadow, 'shadow-md shadow-slate-900/5'), 'GATE-LAY-14', 'header_border_shadow=drop_shadow applies drop shadow');

$htmlBorderNone = renderHeaderWithMock(['header_border_shadow' => 'none']);
assertCondition(str_contains($htmlBorderNone, 'border-transparent') && str_contains($htmlBorderNone, 'data-header-border="none"'), 'GATE-LAY-15', 'header_border_shadow=none removes border/shadow');


// ─────────────────────────────────────────────────────────────
// SECTION 4: SUBPANEL 3 - ACTIONS & BUTTONS (11 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 4: Subpanel 3 - Actions & Buttons End-to-End Rendering ---\n";

// 1. header_actions_order
$htmlReordered = renderHeaderWithMock(['header_actions_order' => 'phone,cart,account,search']);
$posPhone   = strpos($htmlReordered, 'href="tel:');
$posCart    = strpos($htmlReordered, 'data-cart-modal-open="true"');
$posAccount = strpos($htmlReordered, 'aria-label="ورود / ثبت‌نام"');
$posSearch  = strpos($htmlReordered, 'data-search-mode="inline"');
assertCondition($posPhone !== false && $posCart !== false && $posAccount !== false && $posSearch !== false &&
                $posPhone < $posCart && $posCart < $posAccount && $posAccount < $posSearch,
                'GATE-ACT-01', 'header_actions_order re-orders buttons dynamically in DOM');

// 2. header_account_style
$htmlAccountIconText = renderHeaderWithMock(['header_account_style' => 'icon_text']);
assertCondition(str_contains($htmlAccountIconText, 'data-account-style="icon_text"') && str_contains($htmlAccountIconText, 'ورود / ثبت‌نام'), 'GATE-ACT-02', 'header_account_style=icon_text outputs icon + text label');

$htmlAccountIconOnly = renderHeaderWithMock(['header_account_style' => 'icon_only']);
assertCondition(str_contains($htmlAccountIconOnly, 'data-account-style="icon_only"') && !str_contains($htmlAccountIconOnly, '<span class="text-[11.5px] font-bold">'), 'GATE-ACT-03', 'header_account_style=icon_only outputs only icon button');

$htmlAccountCapsule = renderHeaderWithMock(['header_account_style' => 'capsule']);
assertCondition(str_contains($htmlAccountCapsule, 'rounded-full') && str_contains($htmlAccountCapsule, 'data-account-style="capsule"'), 'GATE-ACT-04', 'header_account_style=capsule outputs pill-style rounded-full button');

// 3. header_account_action
$htmlAccDirect = renderHeaderWithMock(['header_account_action' => 'direct_link']);
assertCondition(!str_contains($htmlAccDirect, 'data-account-action="modal_login"'), 'GATE-ACT-05', 'header_account_action=direct_link has no modal trigger');

$htmlAccModal = renderHeaderWithMock(['header_account_action' => 'modal_login']);
assertCondition(str_contains($htmlAccModal, 'data-account-action="modal_login"'), 'GATE-ACT-06', 'header_account_action=modal_login adds modal login trigger');

// 4. header_cart_hide_empty
$htmlCartVisible = renderHeaderWithMock(['header_cart_hide_empty' => 0]);
assertCondition(str_contains($htmlCartVisible, 'data-cart-modal-open="true"'), 'GATE-ACT-07', 'header_cart_hide_empty=0 renders cart button even when cart is empty');

$htmlCartHidden = renderHeaderWithMock(['header_cart_hide_empty' => 1]);
$cartHiddenBtnMatch = preg_match('/<button[^>]*data-cart-modal-open="true"[^>]*>/s', $htmlCartHidden, $mCartHidden) === 1
    && str_contains($mCartHidden[0], 'data-hide-when-empty="true"')
    && str_contains($mCartHidden[0], 'hidden')
    && !str_contains($mCartHidden[0], 'inline-flex')
    && str_contains($htmlCartHidden, 'data-header-cart-badge="true"');
assertCondition($cartHiddenBtnMatch, 'GATE-ACT-08', 'header_cart_hide_empty=1 hides cart button via CSS when cartCount is 0 while keeping badge hook for AJAX/cache hydration');

// 5. header_cta_text & header_cta_url
$htmlCtaCustom = renderHeaderWithMock([
    'header_cta_text' => 'درخواست استعلام قیمت فوری',
    'header_cta_url'  => '/inquiry-now/',
]);
assertCondition(str_contains($htmlCtaCustom, 'درخواست استعلام قیمت فوری'), 'GATE-ACT-09', 'header_cta_text outputs custom CTA label');
assertCondition(str_contains($htmlCtaCustom, '/inquiry-now/'), 'GATE-ACT-10', 'header_cta_url outputs custom CTA URL');

// 6. header_cta_style
$htmlCtaEmerald = renderHeaderWithMock(['header_cta_style' => 'emerald_gradient']);
assertCondition(str_contains($htmlCtaEmerald, 'ese-cta-emerald-gradient') && str_contains($htmlCtaEmerald, 'data-cta-style="emerald_gradient"'), 'GATE-ACT-11', 'header_cta_style=emerald_gradient applies polished high-contrast emerald gradient');

$htmlCtaDark = renderHeaderWithMock(['header_cta_style' => 'dark']);
assertCondition(str_contains($htmlCtaDark, 'bg-slate-900') && str_contains($htmlCtaDark, 'data-cta-style="dark"'), 'GATE-ACT-12', 'header_cta_style=dark applies dark metallic slate-900');

$htmlCtaOutline = renderHeaderWithMock(['header_cta_style' => 'outline']);
assertCondition(str_contains($htmlCtaOutline, 'border-2 border-emerald-600') && str_contains($htmlCtaOutline, 'data-cta-style="outline"'), 'GATE-ACT-13', 'header_cta_style=outline applies bordered transparent style');

// 6b. header_cta_style=custom with color palette (bg, text, icon)
$htmlCtaCustomPalette = renderHeaderWithMock([
    'header_cta_style'      => 'custom',
    'header_cta_bg_color'   => '#dc2626',
    'header_cta_text_color' => '#ffffff',
    'header_cta_icon_color' => '#fef08a',
]);
assertCondition(
    str_contains($htmlCtaCustomPalette, 'data-cta-style="custom"') &&
    str_contains($htmlCtaCustomPalette, '#dc2626') &&
    str_contains($htmlCtaCustomPalette, '#ffffff') &&
    str_contains($htmlCtaCustomPalette, '#fef08a'),
    'GATE-ACT-13B',
    'header_cta_style=custom applies custom bg, text, and icon colors from palette'
);

// 7. header_show_phone_button, header_phone_source, phone_sales, phone_factory
$htmlPhoneSales = renderHeaderWithMock([
    'header_show_phone_button' => 1,
    'header_phone_source'      => 'sales',
    'phone_sales'              => '۰۹۱۳۷۹۷۶۹۱۵',
]);
assertCondition(str_contains($htmlPhoneSales, '۰۹۱۳۷۹۷۶۹۱۵') && str_contains($htmlPhoneSales, 'tel:09137976915'), 'GATE-ACT-14', 'header_phone_source=sales renders sales manager phone');

$htmlPhoneFactory = renderHeaderWithMock([
    'header_show_phone_button' => 1,
    'header_phone_source'      => 'factory',
    'phone_factory'            => '۰۳۱ - ۹۱۰۹۱۰۱۱',
]);
assertCondition(str_contains($htmlPhoneFactory, '۰۳۱ - ۹۱۰۹۱۰۱۱'), 'GATE-ACT-15', 'header_phone_source=factory renders factory phone');

$htmlPhoneOff = renderHeaderWithMock(['header_show_phone_button' => 0]);
assertCondition(!str_contains($htmlPhoneOff, 'href="tel:09137976915"'), 'GATE-ACT-16', 'header_show_phone_button=0 hides desktop phone button');

// 8. Independent mobile header action icons & order (e.g., hide account in mobile header while keeping it on desktop)
$htmlMobHeaderCustom = renderHeaderWithMock([
    'header_show_account_button'  => 1,
    'header_mobile_actions_order' => 'cart,phone,search,cta,account',
    'header_mobile_show_account'  => 0,
    'header_mobile_show_cart'     => 1,
    'header_mobile_show_search'   => 1,
    'header_mobile_show_phone'    => 1,
    'header_mobile_show_cta'      => 0,
]);
$deskStartPos = strpos($htmlMobHeaderCustom, 'data-desktop-header-actions="true"');
$mobStartPos  = strpos($htmlMobHeaderCustom, 'data-mobile-header-actions="true"');
$mobEndPos    = strpos($htmlMobHeaderCustom, 'data-mobile-toggle="true"');
$deskBlock    = ($deskStartPos !== false && $mobStartPos !== false) ? substr($htmlMobHeaderCustom, $deskStartPos, $mobStartPos - $deskStartPos) : '';
$mobBlock     = ($mobStartPos !== false && $mobEndPos !== false) ? substr($htmlMobHeaderCustom, $mobStartPos, $mobEndPos - $mobStartPos) : '';
$mobCartPos   = strpos($mobBlock, 'data-cart-modal-open="true"');
$mobPhonePos  = strpos($mobBlock, 'tel:09137976915');
$mobSearchPos = strpos($mobBlock, 'data-inline-mobile-search-toggle="true"');
assertCondition(
    str_contains($deskBlock, 'lucide-user')
    && !str_contains($mobBlock, 'lucide-user')
    && $mobCartPos !== false
    && $mobPhonePos !== false
    && $mobSearchPos !== false
    && $mobCartPos < $mobPhonePos
    && $mobPhonePos < $mobSearchPos
    && !str_contains($mobBlock, 'data-cta-style='),
    'GATE-ACT-17',
    'Mobile header actions independently hide account icon, show mobile phone, and reorder mobile buttons separately from desktop'
);


// ─────────────────────────────────────────────────────────────
// SECTION 5: SUBPANEL 4 - SEARCH ENGINE (6 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 5: Subpanel 4 - Search Engine End-to-End Rendering ---\n";

// 1. header_search_mode
$htmlSearchInline = renderHeaderWithMock(['header_search_mode' => 'inline', 'header_search_scope' => 'products']);
assertCondition(
    str_contains($htmlSearchInline, 'data-search-mode="inline"')
    && str_contains($htmlSearchInline, 'data-inline-search-form="true"')
    && str_contains($htmlSearchInline, 'name="s"')
    && str_contains($htmlSearchInline, 'name="post_type" value="product"')
    && !str_contains($htmlSearchInline, 'data-search-modal="true"')
    && !str_contains($htmlSearchInline, 'data-search-backdrop="true"')
    && !str_contains($htmlSearchInline, 'data-search-modal-open="true"'),
    'GATE-SRC-01',
    'header_search_mode=inline renders active inline header search form without modal or AJAX search modal DOM'
);

$htmlSearchModal = renderHeaderWithMock(['header_search_mode' => 'modal']);
assertCondition(
    str_contains($htmlSearchModal, 'data-search-mode="modal"')
    && str_contains($htmlSearchModal, 'data-search-modal="true"')
    && str_contains($htmlSearchModal, 'data-search-modal-open="true"'),
    'GATE-SRC-02',
    'header_search_mode=modal renders compact icon modal button and floating search modal'
);

// 2. search_placeholder
$htmlSearchPlaceholder = renderHeaderWithMock(['header_search_mode' => 'inline', 'search_placeholder' => 'جستجوی انواع ریسه و المان نوری...']);
assertCondition(str_contains($htmlSearchPlaceholder, 'جستجوی انواع ریسه و المان نوری...'), 'GATE-SRC-03', 'search_placeholder sets custom input placeholder');

// 3. header_search_scope
$htmlScopeAll = renderHeaderWithMock(['header_search_mode' => 'modal', 'header_search_scope' => 'all']);
assertCondition(str_contains($htmlScopeAll, 'data-search-scope="all"') && str_contains($htmlScopeAll, 'data-global-search-products="true"') && str_contains($htmlScopeAll, 'data-global-search-projects="true"'), 'GATE-SRC-04', 'header_search_scope=all displays both products and projects columns');

$htmlScopeProducts = renderHeaderWithMock(['header_search_mode' => 'modal', 'header_search_scope' => 'products']);
assertCondition(str_contains($htmlScopeProducts, 'data-search-scope="products"') && str_contains($htmlScopeProducts, 'data-global-search-products="true"') && !str_contains($htmlScopeProducts, 'data-global-search-projects="true"'), 'GATE-SRC-05', 'header_search_scope=products displays only products column');

$htmlScopeProjects = renderHeaderWithMock(['header_search_mode' => 'modal', 'header_search_scope' => 'projects']);
assertCondition(str_contains($htmlScopeProjects, 'data-search-scope="projects"') && !str_contains($htmlScopeProjects, 'data-global-search-products="true"') && str_contains($htmlScopeProjects, 'data-global-search-projects="true"'), 'GATE-SRC-06', 'header_search_scope=projects displays only projects column');

// 4. search_popular_tags_enable, search_popular_title, search_popular_tags
$htmlPopularTags = renderHeaderWithMock([
    'header_search_mode'         => 'modal',
    'search_popular_tags_enable' => 1,
    'search_popular_title'       => 'عبارت‌های داغ امروز:',
    'search_popular_tags'        => "پروژکتور رشد گیاه\nوالواشر RGBW\nگوی نورانی میدان",
]);
assertCondition(str_contains($htmlPopularTags, 'عبارت‌های داغ امروز:'), 'GATE-SRC-07', 'search_popular_title renders custom title');
assertCondition(str_contains($htmlPopularTags, 'data-search-tag="پروژکتور رشد گیاه"'), 'GATE-SRC-08', 'search_popular_tags parses and renders custom tags');

$htmlPopularDisabled = renderHeaderWithMock(['header_search_mode' => 'modal', 'search_popular_tags_enable' => 0]);
assertCondition(!str_contains($htmlPopularDisabled, 'data-search-suggestions="true"'), 'GATE-SRC-09', 'search_popular_tags_enable=0 hides quick suggestions section');


// ─────────────────────────────────────────────────────────────
// SECTION 6: SUBPANEL 5 - MEGA MENU & NAVIGATION (4 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 6: Subpanel 5 - Mega Menu & Navigation End-to-End Rendering ---\n";

// 1. header_nav_source
$htmlNavMega = renderHeaderWithMock(['header_nav_source' => 'mega_catalog']);
assertCondition(str_contains($htmlNavMega, 'data-header-nav-source="mega_catalog"'), 'GATE-MEG-01', 'header_nav_source=mega_catalog sets data attribute and smart mega catalog');

$htmlNavWp = renderHeaderWithMock(['header_nav_source' => 'wp_menu']);
assertCondition(str_contains($htmlNavWp, 'data-header-nav-source="wp_menu"'), 'GATE-MEG-02', 'header_nav_source=wp_menu activates WordPress custom menu pathway');

// 2. WP Menu per-item badge (_es_menu_badge / _es_menu_badge_color) & removal of dead nav_badge_text option
assertCondition(!isset($allSchemaFields['nav_badge_text']), 'GATE-MEG-03', 'Dead nav_badge_text option is removed from Theme Options Mega subpanel');
if (class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker') && class_exists('\ErfanSanat\Theme\Navigation\MobileMenuWalker')) {
    update_post_meta(91020, '_es_menu_badge', 'فروش ویژه');
    update_post_meta(91020, '_es_menu_badge_color', 'rose');
    update_post_meta(91021, '_es_menu_badge', '');
    $badgeTestItems = [
        (object) [
            'ID' => 91020, 'menu_item_parent' => 0, 'title' => 'تست نشانگر',
            'url' => 'http://ese-new-theme.test/shop/', 'object' => 'custom', 'object_id' => 91020,
            'target' => '', 'xfn' => '', 'classes' => [], 'current' => false,
        ],
        (object) [
            'ID' => 91021, 'menu_item_parent' => 0, 'title' => 'بدون نشانگر',
            'url' => 'http://ese-new-theme.test/blog/', 'object' => 'custom', 'object_id' => 91021,
            'target' => '', 'xfn' => '', 'classes' => [], 'current' => false,
        ],
    ];
    $deskBadgeHtml = (new \ErfanSanat\Theme\Navigation\MegaMenuWalker())->walk($badgeTestItems, 0);
    $mobBadgeHtml  = (new \ErfanSanat\Theme\Navigation\MobileMenuWalker())->walk($badgeTestItems, 0);
    assertCondition(
        str_contains($deskBadgeHtml, 'فروش ویژه')
        && str_contains($deskBadgeHtml, 'es-badge-rose')
        && str_contains($deskBadgeHtml, 'animate-ping')
        && str_contains($mobBadgeHtml, 'فروش ویژه')
        && str_contains($mobBadgeHtml, 'es-badge-rose')
        && !str_contains($deskBadgeHtml, 'جدید')
        && substr_count($deskBadgeHtml, 'animate-ping') === 1
        && substr_count($mobBadgeHtml, 'animate-ping') === 1,
        'GATE-MEG-04',
        'WP Nav Menu per-item _es_menu_badge and _es_menu_badge_color render in desktop and mobile walkers while empty badge omits element'
    );
}

// 3. mega_products_enable
$htmlMegaProdOn = renderHeaderWithMock(['mega_products_enable' => 1]);
assertCondition(str_contains($htmlMegaProdOn, 'data-mega-menu-products="true"'), 'GATE-MEG-05', 'mega_products_enable=1 renders desktop products mega menu container');

$htmlMegaProdOff = renderHeaderWithMock(['mega_products_enable' => 0]);
assertCondition(!str_contains($htmlMegaProdOff, 'data-mega-menu-products="true"') && str_contains($htmlMegaProdOff, 'shop'), 'GATE-MEG-06', 'mega_products_enable=0 replaces products mega menu with standard link');

// 4. mega_projects_enable
$htmlMegaProjOn = renderHeaderWithMock(['mega_projects_enable' => 1]);
assertCondition(str_contains($htmlMegaProjOn, 'data-mega-menu-projects="true"'), 'GATE-MEG-07', 'mega_projects_enable=1 renders desktop projects mega menu container');

$htmlMegaProjOff = renderHeaderWithMock(['mega_projects_enable' => 0]);
assertCondition(!str_contains($htmlMegaProjOff, 'data-mega-menu-projects="true"') && str_contains($htmlMegaProjOff, 'projects'), 'GATE-MEG-08', 'mega_projects_enable=0 replaces projects mega menu with standard link');

// 5. WP Menu (tabbed_mega) Products & Projects global toggle enforcement
if (class_exists('\ErfanSanat\Theme\Navigation\MegaMenuWalker') && class_exists('\ErfanSanat\Theme\Navigation\MobileMenuWalker')) {
    $mkMenuItem = static function (int $id, int $parent, string $title, string $url, array $meta = []): object {
        foreach ($meta as $mk => $mv) {
            update_post_meta($id, $mk, $mv);
        }
        return (object) [
            'ID'               => $id,
            'menu_item_parent' => $parent,
            'title'            => $title,
            'url'              => $url,
            'object'           => 'custom',
            'object_id'        => $id,
            'target'           => '',
            'xfn'              => '',
            'classes'          => [],
            'current'          => false,
        ];
    };
    $wpMenuItems = [
        $mkMenuItem(91001, 0, 'محصولات', 'http://ese-new-theme.test/shop/', ['_es_menu_layout' => 'tabbed_mega']),
        $mkMenuItem(91002, 91001, 'پوینت لایت', 'http://ese-new-theme.test/product-category/point-light/'),
        $mkMenuItem(91003, 91002, 'پوینت لایت ۴ سانتی', 'http://ese-new-theme.test/product-category/point-light/'),
        $mkMenuItem(91004, 0, 'پروژه‌ها', 'http://ese-new-theme.test/projects/', ['_es_menu_layout' => 'tabbed_mega']),
        $mkMenuItem(91005, 91004, 'بر اساس نوع سازه', 'http://ese-new-theme.test/projects/'),
        $mkMenuItem(91006, 91005, 'نورپردازی میدان', 'http://ese-new-theme.test/project_type/field-lighting/'),
        $mkMenuItem(91007, 0, 'درباره شرکت', 'http://ese-new-theme.test/about/', ['_es_menu_layout' => 'featured_cards']),
        $mkMenuItem(91008, 91007, 'معرفی کارخانه', 'http://ese-new-theme.test/about/'),
    ];

    $desktopWalker = new \ErfanSanat\Theme\Navigation\MegaMenuWalker();
    $mobileWalker  = new \ErfanSanat\Theme\Navigation\MobileMenuWalker();

    add_filter('pre_option_ese_theme_options', static fn(): array => ['mega_products_enable' => '1', 'mega_projects_enable' => '1']);
    es_option('__CLEAR_CACHE__');
    $deskOn = $desktopWalker->walk($wpMenuItems, 0);
    $mobOn  = $mobileWalker->walk($wpMenuItems, 0);
    remove_all_filters('pre_option_ese_theme_options');

    add_filter('pre_option_ese_theme_options', static fn(): array => ['mega_products_enable' => '0', 'mega_projects_enable' => '0']);
    es_option('__CLEAR_CACHE__');
    $deskOff = $desktopWalker->walk($wpMenuItems, 0);
    $mobOff  = $mobileWalker->walk($wpMenuItems, 0);
    remove_all_filters('pre_option_ese_theme_options');
    es_option('__CLEAR_CACHE__');

    assertCondition(
        str_contains($deskOn, 'data-mega-menu-products="true"')
        && str_contains($deskOn, 'data-mega-menu-projects="true"')
        && !str_contains($deskOff, 'data-mega-menu-products="true"')
        && !str_contains($deskOff, 'data-mega-menu-projects="true"')
        && str_contains($deskOff, 'href="http://ese-new-theme.test/shop/"')
        && str_contains($deskOff, 'href="http://ese-new-theme.test/projects/"')
        && str_contains($deskOff, 'معرفی کارخانه'),
        'GATE-MEG-09',
        'MegaMenuWalker respects mega_products_enable=0 and mega_projects_enable=0 on tabbed_mega WordPress menus while keeping other mega items intact'
    );

    assertCondition(
        str_contains($mobOn, 'data-mobile-acc-btn="menu-item-91001"')
        && str_contains($mobOn, 'data-mobile-acc-btn="menu-item-91004"')
        && !str_contains($mobOff, 'data-mobile-acc-btn="menu-item-91001"')
        && !str_contains($mobOff, 'data-mobile-acc-btn="menu-item-91004"')
        && str_contains($mobOff, 'data-mobile-acc-btn="menu-item-91007"'),
        'GATE-MEG-10',
        'MobileMenuWalker respects mega_products_enable=0 and mega_projects_enable=0 on tabbed_mega WordPress menus while preserving other accordions'
    );

    // 6. mega_default_cols & mega_animation across MegaMenuWalker and static mega_catalog fallback
    $wpColItems = [
        $mkMenuItem(91011, 0, 'تولیدات', 'http://ese-new-theme.test/shop/', ['_es_menu_layout' => 'tabbed_mega']),
        $mkMenuItem(91012, 91011, 'تب پیش‌فرض', 'http://ese-new-theme.test/product-category/point-light/'),
        $mkMenuItem(91013, 91012, 'زیرلینک ۱', 'http://ese-new-theme.test/product-category/point-light/'),
        $mkMenuItem(91014, 91011, 'تب ۲ ستونه اجباری', 'http://ese-new-theme.test/product-category/control-box/', ['_es_menu_grid_cols' => '2']),
        $mkMenuItem(91015, 91014, 'زیرلینک ۲', 'http://ese-new-theme.test/product-category/control-box/'),
    ];

    add_filter('pre_option_ese_theme_options', static fn(): array => [
        'mega_products_enable' => '1',
        'mega_projects_enable' => '1',
        'mega_default_cols'    => '3',
        'mega_animation'       => 'scale_fade',
    ]);
    es_option('__CLEAR_CACHE__');
    $deskCols3Scale = $desktopWalker->walk($wpColItems, 0);

    add_filter('pre_option_ese_theme_options', static fn(): array => [
        'mega_products_enable' => '1',
        'mega_projects_enable' => '1',
        'mega_default_cols'    => '2',
        'mega_animation'       => 'instant',
    ]);
    es_option('__CLEAR_CACHE__');
    $deskCols2Instant = $desktopWalker->walk($wpColItems, 0);
    remove_all_filters('pre_option_ese_theme_options');
    es_option('__CLEAR_CACHE__');

    $htmlFallbackScaleCols3 = renderHeaderWithMock([
        'header_nav_source'    => 'mega_catalog',
        'mega_products_enable' => 1,
        'mega_projects_enable' => 1,
        'mega_default_cols'    => '3',
        'mega_animation'       => 'scale_fade',
    ]);
    $htmlFallbackSlide = renderHeaderWithMock([
        'header_nav_source'    => 'mega_catalog',
        'mega_products_enable' => 1,
        'mega_projects_enable' => 1,
        'mega_default_cols'    => '2',
        'mega_animation'       => 'slide_fade',
    ]);

    assertCondition(
        str_contains($deskCols3Scale, 'grid grid-cols-3 es-mega-cols-3')
        && str_contains($deskCols3Scale, 'grid grid-cols-2 es-mega-cols-2')
        && !str_contains($deskCols2Instant, 'grid-cols-3')
        && str_contains($htmlFallbackScaleCols3, 'grid grid-cols-3 es-mega-cols-3')
        && str_contains($htmlFallbackSlide, 'grid grid-cols-2 es-mega-cols-2'),
        'GATE-MEG-11',
        'mega_default_cols switches inherited mega menu tabs between 2 and 3 columns while preserving explicit item overrides and fallback catalog'
    );

    $stylesCss = (string) file_get_contents(__DIR__ . '/../assets/css/styles.css');
    $mainJs    = (string) file_get_contents(__DIR__ . '/../assets/js/main.js');
    assertCondition(
        str_contains($deskCols3Scale, 'data-mega-anim="scale_fade"')
        && str_contains($deskCols3Scale, 'es-mega-anim-scale')
        && str_contains($deskCols2Instant, 'data-mega-anim="instant"')
        && str_contains($deskCols2Instant, 'es-mega-anim-instant')
        && str_contains($htmlFallbackSlide, 'data-mega-anim="slide_fade"')
        && str_contains($htmlFallbackSlide, 'es-mega-anim-slide')
        && str_contains($stylesCss, 'es-mega-anim-slide.es-mega-open')
        && str_contains($stylesCss, 'es-mega-anim-scale.es-mega-open')
        && str_contains($stylesCss, 'es-mega-anim-instant.es-mega-open')
        && str_contains($mainJs, 'es-mega-anim-slide')
        && str_contains($mainJs, 'hasCustomAnim'),
        'GATE-MEG-12',
        'mega_animation renders distinct slide_fade, scale_fade, and instant classes backed by compiled CSS transitions and non-conflicting JS state'
    );
}


// ─────────────────────────────────────────────────────────────
// SECTION 7: SUBPANEL 6 - MOBILE DRAWER (5 OPTIONS)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 7: Subpanel 6 - Mobile Drawer End-to-End Rendering ---\n";

// 1. mobile_drawer_header_type
$htmlMobHeaderLogo = renderHeaderWithMock(['mobile_drawer_header_type' => 'logo_title']);
assertCondition(str_contains($htmlMobHeaderLogo, 'data-mobile-drawer-header="logo_title"'), 'GATE-MOB-01', 'mobile_drawer_header_type=logo_title renders logo and title');

$htmlMobHeaderCompact = renderHeaderWithMock(['mobile_drawer_header_type' => 'compact']);
assertCondition(str_contains($htmlMobHeaderCompact, 'data-mobile-drawer-header="compact"') && str_contains($htmlMobHeaderCompact, 'منوی ناوبری و دسترسی'), 'GATE-MOB-02', 'mobile_drawer_header_type=compact renders compact title and close button');

// 2. mobile_drawer_side
$htmlDrawerRight = renderHeaderWithMock(['mobile_drawer_side' => 'right']);
assertCondition(str_contains($htmlDrawerRight, 'right-0') && str_contains($htmlDrawerRight, 'border-l'), 'GATE-MOB-03', 'mobile_drawer_side=right anchors drawer to right edge (RTL)');

$htmlDrawerLeft = renderHeaderWithMock(['mobile_drawer_side' => 'left']);
assertCondition(str_contains($htmlDrawerLeft, 'left-0') && str_contains($htmlDrawerLeft, 'border-r'), 'GATE-MOB-04', 'mobile_drawer_side=left anchors drawer to left edge (LTR)');

// 3. mobile_menu_show_search
$htmlMobSearchOn = renderHeaderWithMock(['mobile_menu_show_search' => 1, 'header_search_mode' => 'modal']);
$htmlMobSearchInline = renderHeaderWithMock(['mobile_menu_show_search' => 1, 'header_search_mode' => 'inline']);
assertCondition(
    str_contains($htmlMobSearchOn, 'data-search-modal-open="true"')
    && str_contains($htmlMobSearchInline, 'data-mobile-inline-search="true"'),
    'GATE-MOB-05',
    'mobile_menu_show_search=1 renders modal trigger in modal mode and direct form in inline mode'
);

$htmlMobSearchOff = renderHeaderWithMock(['mobile_menu_show_search' => 0, 'header_search_mode' => 'modal']);
assertCondition(!str_contains($htmlMobSearchOff, 'جستجو در محصولات و پروژه‌ها...'), 'GATE-MOB-06', 'mobile_menu_show_search=0 removes search field from mobile drawer');

// 4. mobile_menu_show_call_btns
$htmlMobCallOn = renderHeaderWithMock(['mobile_menu_show_call_btns' => 1]);
assertCondition(str_contains($htmlMobCallOn, 'تماس با کارخانه:'), 'GATE-MOB-07', 'mobile_menu_show_call_btns=1 renders call button in mobile drawer footer');

$htmlMobCallOff = renderHeaderWithMock(['mobile_menu_show_call_btns' => 0]);
assertCondition(!str_contains($htmlMobCallOff, 'تماس با کارخانه:'), 'GATE-MOB-08', 'mobile_menu_show_call_btns=0 removes call button from mobile drawer footer');

// 5. mobile_menu_show_socials
$htmlMobSocialsOn = renderHeaderWithMock([
    'mobile_menu_show_socials' => 1,
    'social_telegram'          => 'https://t.me/erfansanat_lighting',
    'social_instagram'         => 'https://instagram.com/erfansanat_lighting',
]);
assertCondition(str_contains($htmlMobSocialsOn, 't.me/erfansanat_lighting') && str_contains($htmlMobSocialsOn, 'instagram.com/erfansanat_lighting'), 'GATE-MOB-09', 'mobile_menu_show_socials=1 renders social media icons in mobile drawer');

$htmlMobSocialsOff = renderHeaderWithMock(['mobile_menu_show_socials' => 0]);
assertCondition(!str_contains($htmlMobSocialsOff, 't.me/erfansanat'), 'GATE-MOB-10', 'mobile_menu_show_socials=0 hides social links in mobile drawer');

// 6. Editable compact header title & drawer search placeholder
$htmlMobDrawerCustomText = renderHeaderWithMock([
    'mobile_drawer_header_type'      => 'compact',
    'mobile_drawer_compact_title'    => 'دسترسی سریع کارخانه',
    'mobile_menu_show_search'        => 1,
    'mobile_menu_search_placeholder' => 'نام محصول یا کد فنی...',
    'header_search_mode'             => 'modal',
]);
assertCondition(
    str_contains($htmlMobDrawerCustomText, 'دسترسی سریع کارخانه')
    && str_contains($htmlMobDrawerCustomText, 'نام محصول یا کد فنی...'),
    'GATE-MOB-11',
    'mobile_drawer_compact_title and mobile_menu_search_placeholder customize drawer header and search text'
);

// 7. Drawer quick buttons visibility, labels & single-button grid adaptation
$htmlMobQuickCustom = renderHeaderWithMock([
    'mobile_menu_show_cart_btn'    => 0,
    'mobile_menu_show_account_btn' => 1,
    'mobile_menu_account_btn_text' => 'ورود مشتریان',
]);
assertCondition(
    !str_contains($htmlMobQuickCustom, 'data-mobile-drawer-cart="true"')
    && str_contains($htmlMobQuickCustom, 'data-mobile-drawer-account="true"')
    && str_contains($htmlMobQuickCustom, 'ورود مشتریان')
    && str_contains($htmlMobQuickCustom, 'data-mobile-drawer-quick-actions="true" class="grid grid-cols-1 gap-2"'),
    'GATE-MOB-12',
    'Drawer quick buttons can toggle cart/account independently with custom labels and single-column layout'
);

// 8. Drawer custom footer buttons repeater & primary CTA source/custom link
$htmlMobFooterCustom = renderHeaderWithMock([
    'mobile_menu_show_call_btns'  => 1,
    'mobile_menu_call_source'     => 'custom_link',
    'mobile_menu_call_label'      => 'ثبت سفارش پروژه',
    'mobile_menu_call_custom_url' => '/project-request/',
    'mobile_menu_custom_buttons'  => [
        ['enabled' => 1, 'title' => 'دانلود کاتالوگ PDF', 'url' => '/catalog/', 'style' => 'emerald_soft', 'new_tab' => 1],
        ['enabled' => 0, 'title' => 'دکمه مخفی', 'url' => '/hidden/', 'style' => 'outline', 'new_tab' => 0],
    ],
]);
assertCondition(
    str_contains($htmlMobFooterCustom, 'ثبت سفارش پروژه')
    && str_contains($htmlMobFooterCustom, '/project-request/')
    && str_contains($htmlMobFooterCustom, 'data-mobile-drawer-custom-buttons="true"')
    && str_contains($htmlMobFooterCustom, 'دانلود کاتالوگ PDF')
    && str_contains($htmlMobFooterCustom, '/catalog/')
    && str_contains($htmlMobFooterCustom, 'target="_blank"')
    && !str_contains($htmlMobFooterCustom, 'دکمه مخفی'),
    'GATE-MOB-13',
    'Mobile drawer call button supports custom link/label and mobile_menu_custom_buttons renders enabled custom buttons'
);


// ─────────────────────────────────────────────────────────────
// SECTION 8: ASSETS & INFRASTRUCTURE INTEGRITY (CSS, JS, WALKER)
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 8: Stylesheet, JavaScript & Walker Integrity ---\n";

$cssContent = file_get_contents(dirname(__DIR__) . '/assets/css/styles.css');
assertCondition(str_contains($cssContent, '.max-w-\[1440px\]'), 'GATE-AST-01', 'styles.css defines .max-w-[1440px]');
assertCondition(str_contains($cssContent, '.py-1\.5') && str_contains($cssContent, '.py-2\.5') && str_contains($cssContent, '.py-3\.5'), 'GATE-AST-02', 'styles.css defines density utilities .py-1.5, .py-2.5, .py-3.5');
assertCondition(str_contains($cssContent, '.border-slate-800'), 'GATE-AST-03', 'styles.css defines .border-slate-800');
assertCondition(str_contains($cssContent, '.backdrop-blur-none'), 'GATE-AST-04', 'styles.css defines .backdrop-blur-none');
assertCondition(str_contains($cssContent, '.shadow-slate-900\/5'), 'GATE-AST-05', 'styles.css defines .shadow-slate-900/5');
assertCondition(str_contains($cssContent, '.-translate-y-full'), 'GATE-AST-06', 'styles.css defines .-translate-y-full for smart hide');
assertCondition(str_contains($cssContent, '.lg\:px-10'), 'GATE-AST-07', 'styles.css defines .lg:px-10 for full container width');

$jsContent = file_get_contents(dirname(__DIR__) . '/assets/js/main.js');
assertCondition(str_contains($jsContent, 'smart_hide') && str_contains($jsContent, '-translate-y-full'), 'GATE-AST-08', 'main.js implements smart_hide scroll translation');
assertCondition(str_contains($jsContent, 'transparent_home') && str_contains($jsContent, 'bg-white/95'), 'GATE-AST-09', 'main.js implements transparent_home background restoration on scroll');
assertCondition(str_contains($jsContent, 'borderStyle') && str_contains($jsContent, 'drop_shadow'), 'GATE-AST-10', 'main.js dynamically respects borderStyle options on scroll');
assertCondition(str_contains($jsContent, 'data-search-scope'), 'GATE-AST-11', 'main.js transmits search scope parameter to SearchHandler AJAX');

$walkerContent = file_get_contents(dirname(__DIR__) . '/inc/Navigation/MobileMenuWalker.php');
assertCondition(str_contains($walkerContent, 'data-mobile-acc-panel="menu-item-{$panelKey}"') || str_contains($walkerContent, '$panelKey = $this->currentParentId > 0 ? "menu-item-{$this->currentParentId}" : \'menu\';'), 'GATE-AST-12', 'MobileMenuWalker correctly matches panel ID to data-mobile-acc-btn');
assertCondition(
    str_contains($jsContent, 'data-mega-tab')
    && str_contains($jsContent, 'data-mega-prod-tab')
    && str_contains($jsContent, 'data-mega-proj-tab')
    && str_contains($jsContent, 'featured_cards')
    && str_contains($jsContent, 'columns_grid')
    && str_contains($jsContent, 'data-mobile-tabs-scope'),
    'GATE-AST-13',
    'main.js hydrates mobile drawer submenus cleanly into tabs, cards, columns, and compact groups instead of flat dumping links'
);
$siteHeaderRaw = file_get_contents(dirname(__DIR__) . '/template-parts/header/site-header.php');
assertCondition(
    str_contains($siteHeaderRaw, 'data-mobile-show-tabs=')
    && str_contains($siteHeaderRaw, 'data-mobile-show-parent-cta=')
    && str_contains($walkerContent, 'data-mobile-acc-item="true"')
    && str_contains($walkerContent, 'border-slate-200/70'),
    'GATE-AST-14',
    'site-header.php exposes mobile tab/CTA options and MobileMenuWalker renders structured bordered submenu cards'
);


// ─────────────────────────────────────────────────────────────
// SECTION 9: SEARCH HANDLER SCOPE FILTERING
// ─────────────────────────────────────────────────────────────
echo "\n--- SECTION 9: SearchHandler Backend Scope Filtering ---\n";

$searchHandlerFile = file_get_contents(dirname(__DIR__) . '/inc/Ajax/SearchHandler.php');
assertCondition(str_contains($searchHandlerFile, '$scope = isset($_REQUEST[\'scope\'])') || str_contains($searchHandlerFile, '$scopeRaw = isset($_POST[\'scope\'])'), 'GATE-SRH-01', 'SearchHandler reads requested scope or option default');
assertCondition(str_contains($searchHandlerFile, '$includeProducts = ($scope === \'all\' || $scope === \'products\');'), 'GATE-SRH-02', 'SearchHandler gates products query by scope');
assertCondition(str_contains($searchHandlerFile, '$includeProjects = ($scope === \'all\' || $scope === \'projects\');'), 'GATE-SRH-03', 'SearchHandler gates projects query by scope');
assertCondition(str_contains($searchHandlerFile, '\'scope\'    => $scope,'), 'GATE-SRH-04', 'SearchHandler returns active scope in JSON response');


// ─────────────────────────────────────────────────────────────
// FINAL RESULTS SUMMARY
// ─────────────────────────────────────────────────────────────
echo "\n=================================================================\n";
echo "  TEST SUMMARY: {$passed} Passed, {$failed} Failed\n";
echo "=================================================================\n\n";

exit($failed > 0 ? 1 : 0);
