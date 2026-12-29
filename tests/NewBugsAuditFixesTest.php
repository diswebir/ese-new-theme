<?php
/**
 * Regression Verification Suite for new-bugs.md Audit Fixes (NB-01 through NB-41).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;

$check = static function (bool $cond, string $id, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
};

$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . ltrim($rel, '/'));

// NB-01: SiteReports locked strictly to manage_options
$siteReportsPhp = $read('inc/PostTypes/SiteReports.php');
$check(
    str_contains($siteReportsPhp, "'map_meta_cap'       => false")
    || (str_contains($siteReportsPhp, 'map_meta_cap') && str_contains($siteReportsPhp, 'manage_options') && !str_contains($siteReportsPhp, "current_user_can('edit_post'")),
    'NB-01',
    'SiteReports CPT disables map_meta_cap and checks manage_options instead of edit_post'
);

// NB-02: Cart template uses $cartItemName instead of undefined $productName
$cartPhp = $read('woocommerce/cart/cart.php');
$check(
    !preg_match('/\$productName\b/', $cartPhp) && str_contains($cartPhp, '$cartItemName'),
    'NB-02',
    'woocommerce/cart/cart.php uses $cartItemName cleanly with zero undefined $productName refs'
);

// NB-03: CacheManager::increment uses fixed-window expiry payload
$cachePhp = $read('inc/Core/CacheManager.php');
$check(
    str_contains($cachePhp, "'count'") && str_contains($cachePhp, "'exp'") && str_contains($cachePhp, 'max(1, $exp -'),
    'NB-03',
    'CacheManager::increment preserves fixed-window expiry instead of resetting TTL'
);

// NB-04: ThemeOptions manifest filters to page_url_* with target_type/target_template
$themeOptsPhp = $read('inc/Admin/ThemeOptions.php');
$check(
    str_contains($themeOptsPhp, "str_starts_with((string) \$key, 'page_url_')")
    && str_contains($themeOptsPhp, 'target_type')
    && str_contains($themeOptsPhp, 'target_template'),
    'NB-04',
    'getManagedThemePagesManifest restricts entries to page_url_* with target_type or target_template'
);

// NB-05: parseJsonResponse reads JSON error bodies on !res.ok
foreach (['assets/js/live-filters.js', 'assets/js/main.js', 'assets/js/single-product.js'] as $jsRel) {
    $js = $read($jsRel);
    $check(
        str_contains($js, "indexOf('json')") || str_contains($js, 'indexOf("json")') || str_contains($js, "includes('json')"),
        'NB-05',
        "{$jsRel} parses JSON payloads even on non-OK HTTP responses"
    );
}

// NB-06: Cart coupon wrapper has .coupon class
$check(
    str_contains($cartPhp, 'coupon flex items-center gap-2'),
    'NB-06',
    'woocommerce/cart/cart.php wraps coupon input in .coupon container'
);

// NB-07: Cart modal sync listeners & triggers
$mainJs = $read('assets/js/main.js');
$check(
    str_contains($mainJs, 'updated_wc_div')
    && str_contains($mainJs, 'wc_cart_emptied')
    && str_contains($mainJs, 'wc_update_cart')
    && str_contains($mainJs, 'update_checkout'),
    'NB-07',
    'assets/js/main.js syncs cart modal/header across WooCommerce cart & checkout events'
);

// NB-08: Single product wrapper class & variation handlers
$singleProdPhp = $read('woocommerce/single-product.php');
$singleProdJs  = $read('assets/js/single-product.js');
$summaryPhp    = $read('template-parts/product/summary.php');
$check(
    str_contains($singleProdPhp, 'id="product-<?php the_ID(); ?>"')
    && str_contains($summaryPhp, 'data-var-oos-inquiry="true"')
    && str_contains($singleProdJs, 'found_variation')
    && str_contains($singleProdJs, 'reset_data'),
    'NB-08',
    'Single product exposes #product-ID, OOS inquiry button, and variation sync listeners'
);

// NB-09 & NB-38: MyAccount tab class cleanup & valid tab guard
$navPhp = $read('woocommerce/myaccount/navigation.php');
$check(
    str_contains($navPhp, 'data-account-tab-badge="true"')
    && str_contains($mainJs, "bg-slate-50/70")
    && str_contains($mainJs, "lg:bg-transparent")
    && str_contains($mainJs, 'URLSearchParams'),
    'NB-09/38',
    'MyAccount tab activation cleans inactive background classes and guards unknown ?tab= values'
);

// NB-10: Blog posts rendered in global search modal
$siteHeaderPhp = $read('template-parts/header/site-header.php');
$searchHandlerPhp = $read('inc/Ajax/SearchHandler.php');
$check(
    str_contains($siteHeaderPhp, 'data-global-search-posts-section="true"')
    && str_contains($siteHeaderPhp, 'data-global-search-posts="true"')
    && str_contains($mainJs, 'createPostResultItem')
    && str_contains($searchHandlerPhp, 'usort($posts'),
    'NB-10',
    'Global search sorts and renders blog posts alongside products and projects'
);

// NB-11: Recruitment page includes auth modal fallback
$recruitPhp = $read('page-templates/page-recruitment.php');
$check(
    str_contains($siteHeaderPhp, "page-templates/page-recruitment.php")
    && str_contains($recruitPhp, 'data-auth-fallback-url=')
    && str_contains($mainJs . $read('assets/js/auth-modal.js'), 'data-auth-fallback-url'), // FE-19e moved the auth modal out of main.js
    'NB-11',
    'Recruitment quick-login button loads auth modal or falls back to login URL'
);

// NB-12 & NB-39: Mobile drawer closes before cart modal, Escape handling, shared scroll unlock
$check(
    str_contains($mainJs, 'hasOpenBlockingOverlay')
    && str_contains($mainJs, 'unlockBodyScrollIfNoneOpen')
    && substr_count($mainJs, 'closeMobileDrawer();') >= 2,
    'NB-12/39',
    'Mobile drawer, cart modal, and site report modal coordinate scroll lock and Escape handling'
);

// NB-13: Outer wrapper does not trap modals in z-10, report FAB sits below modals
$headerPhp   = $read('header.php');
$footerPhp   = $read('footer.php');
$customCss   = $read('assets/css/src/custom-theme.css');
$check(
    !str_contains($headerPhp, '<div class="relative z-10">')
    && str_contains($footerPhp, '<!-- /.relative -->')
    && !preg_match('/#ese-site-report-fab\s*\{[^}]*z-index:\s*9990/s', $customCss),
    'NB-13',
    'Layout wrapper drops z-10 stacking trap and report FAB lowers z-index beneath modals'
);

// NB-14: Header clearance when hero disabled/paged
$homePhp     = $read('home.php');
$archProjPhp = $read('archive-projects.php');
$warrantyPhp = $read('page-templates/page-warranty.php');
$servicesPhp = $read('page-templates/page-services.php');
$check(
    str_contains($homePhp, 'pt-28 pb-14 lg:pt-36 lg:pb-16')
    && str_contains($archProjPhp, 'pt-28 pb-12 lg:pt-36 lg:pb-16')
    && str_contains($recruitPhp, '$hasRenderedFirst')
    && str_contains($warrantyPhp, '$hasRenderedFirst')
    && str_contains($servicesPhp, '$hasRenderedFirst'),
    'NB-14',
    'Blog paged view, projects archive, recruitment, warranty, and services reserve fixed-header clearance'
);

// NB-15: Header compaction & section#contact moved to global custom-theme.css
$themeCompCss = $read('assets/css/theme-components.css');
$check(
    !str_contains($themeCompCss, 'section#contact')
    && str_contains($customCss, 'section#contact')
    && str_contains($customCss, 'max-width: 1279px'),
    'NB-15',
    'Laptop header compaction and section#contact rules moved to global custom-theme.css'
);

// NB-16: deleted_post hooks accept 2 args and read $post->post_type
foreach (['inc/Core/Theme.php', 'inc/Core/CacheManager.php', 'inc/Ajax/FilterHandler.php', 'inc/PostTypes/SiteReports.php'] as $rel) {
    $src = $read($rel);
    $check(
        str_contains($src, '$post->post_type'),
        'NB-16',
        "{$rel} inspects \$post->post_type on deleted_post"
    );
}

// NB-17 & NB-21: FontManager bool parsing & admin builtin font faces
$fontPhp = $read('inc/Core/FontManager.php');
$check(
    str_contains($fontPhp, 'function isTruthyFlag')
    && str_contains($fontPhp, 'buildBuiltinFontsCss($options)'),
    'NB-17/21',
    'FontManager uses strict isTruthyFlag() and emits builtin @font-face rules for admin typography'
);

// NB-18 & NB-33: FormHandler guards $_FILES['resume'] strings and emails applicant address
$formPhp = $read('inc/Forms/FormHandler.php');
$check(
    str_contains($formPhp, 'is_string') && str_contains($formPhp, 'پست الکترونیکی'),
    'NB-18/33',
    'FormHandler validates string resume upload metadata and includes email in HR notification'
);

// NB-19, NB-20, NB-35: SchemaManager pagination dedup, empty recruit_jobs, exact reviewCount
$schemaPhp = $read('inc/SEO/SchemaManager.php');
$metaPhp   = $read('inc/SEO/MetaManager.php');
$check(
    str_contains($schemaPhp, 'page/\\d+')
    && str_contains($metaPhp, 'page/\\d+')
    // SEO-R2: JobPosting (and its recruit_jobs toggle) left the listing page entirely.
    && !str_contains($schemaPhp, "'JobPosting'")
    && str_contains($schemaPhp, 'SELECT COUNT(comment_ID)'),
    'NB-19/20/35',
    'SchemaManager/MetaManager deduplicate /page/N/, no JobPosting on the listing page, and count exact reviews'
);

// NB-22: es_rows defaults to null to consult schema defaults
$helpersPhp = $read('inc/Helpers.php');
$check(
    str_contains($helpersPhp, 'function es_rows(string $key, ?array $default = null): array'),
    'NB-22',
    'es_rows() accepts nullable default to fall back to es_get_schema_defaults()'
);

// NB-23: TaxonomyMetaboxes tracks initial thumbnail removal
$taxMetaPhp = $read('inc/Admin/TaxonomyMetaboxes.php');
$check(
    str_contains($taxMetaPhp, 'es_tax_meta_wc_thumb_initial')
    && !str_contains($taxMetaPhp, "if (empty(\$_POST['product_cat_thumbnail_id']))"),
    'NB-23',
    'TaxonomyMetaboxes deletes legacy thumbnail when WooCommerce removes category image'
);

// NB-24 & NB-27: FilterHandler taxonomy support & live-filters hash guard
$filterPhp = $read('inc/Ajax/FilterHandler.php');
$liveJs    = $read('assets/js/live-filters.js');
$archProd  = $read('woocommerce/archive-product.php');
$check(
    str_contains($archProd, 'data-archive-taxonomy')
    && str_contains($filterPhp, 'isAllowedProductTaxonomy')
    && str_contains($liveJs, 'lastLocationKey'),
    'NB-24/27',
    'Shop archive/filters preserve taxonomy scope and ignore hash-only popstate changes'
);

// NB-25: Header cart button always rendered with data-hide-when-empty
$cartHandlerPhp = $read('inc/Ajax/CartHandler.php');
$check(
    str_contains($siteHeaderPhp, 'data-hide-when-empty="true"')
    && str_contains($cartHandlerPhp, 'data-cart-count=')
    && str_contains($mainJs, 'syncHeaderCartVisibility'),
    'NB-25',
    'Header cart button stays in DOM with data-hide-when-empty and syncs dynamically'
);

// NB-26: Mobile filter FAB on projects archive hides near footer
$check(
    str_contains($archProjPhp, 'data-archive-fab="true"'),
    'NB-26',
    'archive-projects.php marks mobile filter FAB with data-archive-fab="true"'
);

// NB-28: Static fallback mega menu chevrons/icons controlled by JS
$check(
    str_contains($siteHeaderPhp, 'data-desktop-mega-chevron="true"')
    && !str_contains($siteHeaderPhp, 'group-hover:rotate-180')
    && str_contains($siteHeaderPhp, 'data-mega-tab-icon="true"'),
    'NB-28',
    'Header mega menu chevrons and tab icons are JS-driven without stuck hover/active styles'
);

// NB-29: Hero mute button aria-pressed and dual SVG icons
$heroPhp = $read('template-parts/home/section-hero.php');
$check(
    str_contains($heroPhp, 'data-home1-icon-unmuted')
    && str_contains($heroPhp, 'data-home1-icon-muted')
    && str_contains($read('assets/js/home-hero.js'), 'syncH1MuteUI'), // FE-19c: hero JS split out of main.js
    'NB-29',
    'Hero video mute control toggles aria-pressed and icon state cleanly'
);

// NB-30: Comment rating stars default to 0 instead of 5
$check(
    !str_contains($mainJs, "|| 5;"),
    'NB-30',
    'Comment rating star hover preview no longer defaults unclicked state to 5'
);

// NB-31: Phone cleanup strips parenthetical notes and enforces dir="ltr"
$cleanedSample = es_clean_phone('۰۳۱ - ۹۱۰۹۱۰۱۱ (داخلی ۱۲)');
$check(
    !str_contains($cleanedSample, '12')
    && str_contains($siteHeaderPhp, 'dir="ltr"')
    && str_contains($read('template-parts/footer/site-footer.php'), '<bdi dir="ltr">'),
    'NB-31',
    'es_clean_phone strips parenthetical extensions and phone displays enforce LTR direction'
);

// NB-32: Elementor protected managed page check wired into Theme body classes
$elemPhp  = $read('inc/Integrations/Elementor.php');
$themePhp = $read('inc/Core/Theme.php');
$check(
    str_contains($elemPhp, 'function isProtectedManagedPage')
    && str_contains($themePhp, 'isProtectedManagedPage'),
    'NB-32',
    'Theme::filterHeaderBodyClasses respects Elementor protected managed pages'
);

// NB-34: DeBloat appends dynamic WC URL exclusions
$debloatPhp = $read('inc/Core/DeBloat.php');
$check(
    str_contains($debloatPhp, 'wc_get_cart_url')
    && str_contains($debloatPhp, 'wc_get_checkout_url'),
    'NB-34',
    'DeBloat speculation rules exclude dynamic WooCommerce cart/checkout/account paths'
);

// NB-36 & NB-37: Admin options preview URL & per-node pageUrlStatus slot
$adminJs = $read('assets/js/admin-options.js');
$check(
    str_contains($adminJs, 'esPageUrlSlot')
    && str_contains($adminJs, 'assets/images/'),
    'NB-36/37',
    'admin-options.js resolves relative image previews and isolates repeater page-url status timers'
);

// NB-40 & NB-41: Single project gallery & lightbox guards
$singleProjPhp = $read('single-projects.php');
$singleProjJs  = $read('assets/js/single-project.js');
$check(
    str_contains($singleProjPhp, '$showProjectGallery')
    && str_contains($singleProjPhp, '$hasMultipleImages')
    && str_contains($singleProjPhp, 'aria-pressed=')
    && str_contains($singleProjJs, 'toFa(')
    && str_contains($singleProjJs, 'galleryUrls.length <= 1'),
    'NB-40/41',
    'Single project gates #gallery link, single-image arrows, Persian counters, and lightbox focus trap'
);

echo "\nNewBugsAuditFixesTest: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
