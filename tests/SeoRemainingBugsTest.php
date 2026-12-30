<?php
/**
 * Comprehensive Regression Tests for Remaining SEO & Performance Fixes
 * Covers: #9/#11.1, #22, #24, #26, #29, #31, #32, #36, #37, #42, #44, #47, #51, #64, #69
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/css-fixtures.php';

$passed = 0;
$failed = 0;

function sr_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Remaining SEO & Performance Regression Tests ===\n\n";

$themeDir = dirname(__DIR__);

// #9/#11.1 SchemaManager & ProductMetaboxes guard unsaved in-memory products (ID <= 0)
$schemaMgr = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
$prodMeta  = (string) file_get_contents($themeDir . '/inc/Admin/ProductMetaboxes.php');
sr_assert(
    str_contains($schemaMgr, 'ProductMetaboxes::isSaleEnabled($productId, $product)')
    && str_contains($prodMeta, '$productId > 0'),
    '#9/#11.1 SchemaManager passes product & ProductMetaboxes::isSaleEnabled guards productId > 0'
);

// #22 & #24 Semantic Headings & No-Card-H2 Hierarchy
$cardProd = (string) file_get_contents($themeDir . '/template-parts/cards/card-product.php');
$cardProj = (string) file_get_contents($themeDir . '/template-parts/cards/card-project.php');
$secHero  = (string) file_get_contents($themeDir . '/template-parts/home/section-hero.php');
$secCli   = (string) file_get_contents($themeDir . '/template-parts/home/section-clients.php');
$secAcc   = (string) file_get_contents($themeDir . '/template-parts/faq/section-accordions.php');
sr_assert(
    !str_contains($cardProd, '<h2') && !str_contains($cardProj, '<h2')
    && str_contains($cardProd, '$prodHeadingTag') && str_contains($cardProj, '$projHeadingTag'),
    '#22 card-product.php and card-project.php avoid hardcoded <h2> and use configurable heading_tag (h3 default)'
);
sr_assert(
    str_contains($secHero, '<h3 class="text-[12.5px] font-extrabold text-slate-900')
    && str_contains($secCli, '<h3 class="')
    && str_contains($secAcc, '<h3 class="es-faq-q-heading"'),
    '#24 Hero category titles, client titles, and FAQ questions use semantic <h3> tags'
);

// #26 & #47 Valid data-custom attributes & conditional <video> & <a> scene switcher links
$secFiles = [];
foreach (['about', 'home', 'licenses'] as $secSubDir) {
    foreach (glob($themeDir . '/template-parts/' . $secSubDir . '/*.php') ?: [] as $matchedFile) {
        $secFiles[] = $matchedFile;
    }
}
$bareCustomFound = false;
foreach ($secFiles as $sf) {
    $raw = (string) file_get_contents($sf);
    if (preg_match('/\scustom="/', $raw)) {
        $bareCustomFound = true;
        break;
    }
}
$mainJs = (string) file_get_contents($themeDir . '/assets/js/main.js');
sr_assert(
    !$bareCustomFound,
    '#26 Zero non-standard bare custom="" attributes remain in template-parts/{about,home,licenses}'
);
sr_assert(
    preg_match('/<a\b[\s\S]{0,400}data-home1-scene-btn/', $secHero) === 1
    && str_contains($secHero, "if (\$resolvedHeroVideo !== '' || \$hasSceneVideo)")
    && str_contains($heroJs = (string) file_get_contents($themeDir . '/assets/js/home-hero.js'), 'data-home1-scene-btn') && str_contains($heroJs, 'e.preventDefault()'), // FE-19c: hero JS split out of main.js
    '#26/#47 Hero video is conditional and scene tabs are real crawlable <a> links with preventDefault'
);

// #29, #31, #32, #44 Dynamic content honesty, Blog deduplication, Rel prev/next, Accordion visibility
$spProd   = (string) file_get_contents($themeDir . '/woocommerce/single-product.php');
$spGal    = (string) file_get_contents($themeDir . '/template-parts/product/gallery.php');
$spSpecs  = (string) file_get_contents($themeDir . '/template-parts/product/specs-table.php');
$spFaq    = (string) file_get_contents($themeDir . '/template-parts/product/faq.php');
$spProj   = (string) file_get_contents($themeDir . '/single-projects.php');
$homePhp  = (string) file_get_contents($themeDir . '/home.php');
$themePhp = (string) file_get_contents($themeDir . '/inc/Core/Theme.php');
$secPGrid = (string) file_get_contents($themeDir . '/template-parts/home/section-projects-grid.php');
$secTime  = (string) file_get_contents($themeDir . '/template-parts/home/section-timeline.php');
$faqCss   = (string) file_get_contents($themeDir . '/assets/css/faq-page.css');

sr_assert(
    !str_contains($spProd, '/project_type/')
    && !str_contains($spSpecs, 'آلومینیوم دایکاست ۶۰۶۳')
    && !str_contains($spFaq, 'توان مصرفی و رده حفاظتی این محصول چقدر است؟')
    && !str_contains($spGal, "array('استاندارد حفاظتی IP67'")
    && str_contains($spProj, '$projectIpRating'),
    '#29 Fabricated product/project fallback strings and dead /project_type/ links removed'
);
sr_assert(
    str_contains($homePhp, '!is_paged()') && str_contains($homePhp, '$skipSliderInGrid')
    && str_contains($themePhp, 'paginate_links_output'),
    '#31/#44 home.php deduplicates featured posts against #articles and Theme.php injects rel=prev/next links'
);
sr_assert(
    str_contains($secPGrid, 'data-home2-port-item') && !str_contains($secPGrid, 'data-home2-port-panel="tunnel"')
    && preg_match('/<img[^>]*aria-hidden="true"/', $secTime) === 0
    && str_contains($secAcc, 'es-faq-panel') && str_contains($faqCss, 'grid-template-rows: 1fr'),
    '#32/#44 Home project grid uses single DOM filter, timeline images are visible to crawlers, and FAQ panels avoid display:none'
);

// #36 & #64 WebP conversion, Preload consistency, Standalone Iran Map SVG, Features & Licenses images
$webpNames = ['chandelier', 'factory', 'hero', 'light-element', 'light-sphere', 'light-tree', 'light-tunnel', 'string-lights', 'sun-light'];
$allWebpOk = true;
foreach ($webpNames as $wn) {
    $wp = $themeDir . '/assets/images/' . $wn . '.webp';
    if (!is_file($wp) || filesize($wp) > 95 * 1024) {
        $allWebpOk = false;
        break;
    }
}
$secWarr = (string) file_get_contents($themeDir . '/template-parts/home/section-warranty-support.php');
$secFeat = (string) file_get_contents($themeDir . '/template-parts/home/section-features.php');
$secGrid = (string) file_get_contents($themeDir . '/template-parts/licenses/section-grid.php');
$amPhp   = (string) file_get_contents($themeDir . '/inc/Core/AssetManager.php');

sr_assert(
    $allWebpOk
    && function_exists('es_asset') && str_contains(es_asset('images/hero.jpg'), '.webp')
    && str_contains($amPhp, 'images/hero.webp') && str_contains($amPhp, 'hero_enabled'),
    '#36 Heavy images have <95KB WebP siblings, es_asset() auto-prefers WebP, and LCP preload matches'
);
sr_assert(
    is_file($themeDir . '/assets/images/iran-map-ese.svg')
    && !str_contains($secWarr, 'viewBox="0 0 680 620"')
    && str_contains($secWarr, 'images/iran-map-ese.svg')
    && (substr_count($secFeat, 'es_render_image(') + substr_count($secFeat, 'es_render_theme_image(')) >= 2
    && !str_contains($secGrid, 'src=""'),
    '#64/#42 Iran map SVG externalized, section-features uses es_render_image(), and section-grid avoids empty src=""'
);

// #42 Zero inline <style> or <script> tags across all frontend PHP templates
$frontendFiles = glob($themeDir . '/*.php') ?: [];
$recDirs = ['template-parts', 'woocommerce', 'page-templates'];
foreach ($recDirs as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themeDir . '/' . $dir));
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $frontendFiles[] = $file->getPathname();
        }
    }
}
$inlineTagsFound = [];
foreach ($frontendFiles as $ff) {
    $raw = (string) file_get_contents($ff);
    if (preg_match('/<(style|script)\b/i', $raw)) {
        $inlineTagsFound[] = str_replace($themeDir . DIRECTORY_SEPARATOR, '', $ff);
    }
}
sr_assert(
    $inlineTagsFound === [],
    '#42 Zero inline <style> or <script> tags remain across frontend PHP templates',
    implode(', ', $inlineTagsFound)
);

// #51 Zero duplicate mobile drawer nav / filter / marquee markup loops
$siteHeader  = (string) file_get_contents($themeDir . '/template-parts/header/site-header.php');
$archProj    = (string) file_get_contents($themeDir . '/archive-projects.php');
$archProd    = (string) file_get_contents($themeDir . '/woocommerce/archive-product.php');
sr_assert(
    str_contains($siteHeader, 'data-mobile-nav-mirror="true"')
    && str_contains($archProj, 'data-es-marquee-source="true"')
    && str_contains($archProj, 'data-es-mirror-target=')
    && str_contains($archProd, 'data-es-marquee-source="true"')
    && substr_count($archProd, 'data-archive-filters="true"') === 1
    && !str_contains($archProd, 'Quick Categories Cards'),
    '#51 Header menu, archive filters, marquee ribbons, and WC quick categories eliminate duplicate links'
);

// #37 & #69 Dead JS pruned, CSS deduped, blog styles scoped, and .min assets resolved
$liveFiltersJs = (string) file_get_contents($themeDir . '/assets/js/live-filters.js');
$wcCss         = (string) es_test_storefront_css();
$cardsBlogCss  = $themeDir . '/assets/css/cards-blog.min.css';
$mainMinJs     = $themeDir . '/assets/js/main.min.js';
$isWcAssign    = preg_match('/\$isWc\s*=[^;]+;/', $amPhp, $wcMatch) === 1 ? $wcMatch[0] : '';

sr_assert(
    !str_contains($liveFiltersJs, 'function initLiveSearch')
    && !str_contains($mainJs, 'data-review-form')
    && !str_contains($mainJs, 'ese_user_orders_v1'),
    '#37 Duplicate initLiveSearch and dead prototype review/checkout JS removed'
);
sr_assert(
    !str_contains($wcCss, '/* 10. Accessibility: Screen Reader Text')
    && substr_count($wcCss, '.no-scrollbar::-webkit-scrollbar') === 1
    && is_file($cardsBlogCss) && is_file($mainMinJs)
    && str_contains($amPhp, 'resolveAsset(')
    && $isWcAssign !== '' && !str_contains($isWcAssign, "is_singular('post')"),
    '#37/#69 CSS duplicates removed, woocommerce-custom scoped off posts/search, and .min assets generated & wired'
);

// #61 Deterministic content-hash cache-busting (no volatile filemtime across servers/deploys)
$fontMgrPhp = (string) file_get_contents($themeDir . '/inc/Core/FontManager.php');
$ver1 = function_exists('es_asset_version') ? es_asset_version($themeDir . '/assets/css/styles.css') : '';
$ver2 = function_exists('es_asset_version') ? es_asset_version($themeDir . '/assets/css/styles.css') : '';
sr_assert(
    $ver1 !== '' && $ver1 === $ver2 && strlen($ver1) === 10 && ctype_xdigit($ver1)
    && !str_contains($amPhp, 'filemtime(') && !str_contains($fontMgrPhp, 'filemtime('),
    '#61 Deterministic content-hash asset versioning replaces deploy-dependent filemtime'
);

// #68 Root page-*.php files cleanly delegate to page-templates/
$aboutRoot    = (string) file_get_contents($themeDir . '/page-about.php');
$faqRoot      = (string) file_get_contents($themeDir . '/page-faq.php');
$licensesRoot = (string) file_get_contents($themeDir . '/page-licenses-and-honors.php');
sr_assert(
    str_contains($aboutRoot, "page-templates/page-about.php")
    && str_contains($faqRoot, "page-templates/page-faq.php")
    && str_contains($licensesRoot, "page-templates/page-licenses.php"),
    '#68 Root page-*.php templates delegate directly to single-source page-templates/'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
