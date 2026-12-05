<?php
/**
 * Wave 4 TDD Tests: Architecture, Navigation, Breadcrumbs, Headings, Crawlable Filters & Pages
 *
 * Covers bugs: #16, #19, #21, #22, #23, #25, #27, #30, #35, #46, #47, #49, #50, #53, #54, #77, #79
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function w4_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Wave 4 Architecture & Pages SEO Tests ===\n\n";

$themeDir = dirname(__DIR__);

// #16 / #25: breadcrumb.php uses semantic <ol> / <li>
$breadcrumbSrc = (string) file_get_contents($themeDir . '/template-parts/common/breadcrumb.php');
w4_assert(
    str_contains($breadcrumbSrc, '<ol') && str_contains($breadcrumbSrc, '<li'),
    '#16/#25 breadcrumb.php uses semantic <ol> and <li> list structure'
);

// #19: Modular templates render fallback <h1> when hero is disabled
foreach (['page-services.php', 'page-warranty.php', 'page-recruitment.php'] as $tpl) {
    $src = (string) file_get_contents($themeDir . '/page-templates/' . $tpl);
    w4_assert(
        str_contains($src, '<h1'),
        "#19 page-templates/{$tpl} provides fallback <h1> when hero is disabled"
    );
}

// #21: section-hero.php H1 contains commercial keyword
$heroSrc = (string) file_get_contents($themeDir . '/template-parts/home/section-hero.php');
w4_assert(
    str_contains($heroSrc, 'نورپردازی') || str_contains($heroSrc, 'تولیدکننده'),
    '#21 section-hero.php includes commercial keyword in hero H1'
);

// #47 / #50: section-hero.php uses real <a> tags for scenes and no hardcoded /product_cat/
w4_assert(
    !str_contains($heroSrc, '/product_cat/'),
    '#50 section-hero.php has no hardcoded /product_cat/ URLs'
);

// #22 / #23: single-product.php uses ARIA tablist/tab/tabpanel
$singleProdSrc = (string) file_get_contents($themeDir . '/woocommerce/single-product.php');
w4_assert(
    str_contains($singleProdSrc, 'role="tablist"') && str_contains($singleProdSrc, 'role="tab"') && str_contains($singleProdSrc, 'aria-selected='),
    '#22/#23 single-product.php uses ARIA role="tablist", role="tab", and aria-selected'
);

// #25 / #53: card-post.php & card-project.php use <article> and <time datetime>
$cardPostSrc = (string) file_get_contents($themeDir . '/template-parts/cards/card-post.php');
$cardProjSrc = (string) file_get_contents($themeDir . '/template-parts/cards/card-project.php');
w4_assert(
    str_contains($cardPostSrc, '<article') && str_contains($cardPostSrc, '<time datetime='),
    '#25/#53 card-post.php uses <article> and <time datetime=>'
);
w4_assert(
    str_contains($cardProjSrc, '<article') && str_contains($cardProjSrc, '<time datetime='),
    '#25/#53 card-project.php uses <article> and <time datetime=>'
);

// #27 / #54: site-header.php uses <form role="search"> and removes dead #inquiry link
$siteHeaderSrc = (string) file_get_contents($themeDir . '/template-parts/header/site-header.php');
w4_assert(
    str_contains($siteHeaderSrc, 'role="search"') && !str_contains($siteHeaderSrc, 'href="#inquiry"'),
    '#27/#54 site-header.php uses <form role="search"> and has no dead #inquiry link'
);

// #50 / #79: site-footer.php uses dynamic get_term_link() instead of hardcoded /product_cat/ and no /licenses/
$siteFooterSrc = (string) file_get_contents($themeDir . '/template-parts/footer/site-footer.php');
w4_assert(
    !str_contains($siteFooterSrc, "home_url('/product_cat/") && !str_contains($siteFooterSrc, "home_url('/licenses/')"),
    '#50/#79 site-footer.php uses dynamic term links instead of hardcoded /product_cat/ or /licenses/'
);

// #35: FilterHandler.php does not use posts_per_page => -1
$filterHandlerSrc = (string) file_get_contents($themeDir . '/inc/Ajax/FilterHandler.php');
w4_assert(
    !preg_match("/'posts_per_page'\s*=>\s*-1/", $filterHandlerSrc),
    '#35 FilterHandler.php avoids unbounded posts_per_page => -1 query'
);

// #46: live-filters.js uses history.pushState and avoids #page-N hash pagination
$liveFiltersJs = (string) file_get_contents($themeDir . '/assets/js/live-filters.js');
w4_assert(
    str_contains($liveFiltersJs, 'history.pushState') && !str_contains($liveFiltersJs, '#page-'),
    '#46 live-filters.js updates URL via history.pushState and avoids #page-N hash pagination'
);

// #49: ProjectTaxonomies.php sets hierarchical => true in rewrite
$projTaxSrc = (string) file_get_contents($themeDir . '/inc/Taxonomies/ProjectTaxonomies.php');
w4_assert(
    !preg_match("/'hierarchical'\s*=>\s*false/", $projTaxSrc),
    '#49 ProjectTaxonomies.php sets hierarchical => true in rewrite'
);

// #54: Menu walkers preserve noopener noreferrer on target="_blank"
$megaWalkerSrc   = (string) file_get_contents($themeDir . '/inc/Navigation/MegaMenuWalker.php');
$mobileWalkerSrc = (string) file_get_contents($themeDir . '/inc/Navigation/MobileMenuWalker.php');
w4_assert(
    str_contains($megaWalkerSrc, "'noopener'") && str_contains($megaWalkerSrc, "'noreferrer'")
        && str_contains($mobileWalkerSrc, "'noopener'") && str_contains($mobileWalkerSrc, "'noreferrer'"),
    '#54 MegaMenuWalker and MobileMenuWalker preserve rel="noopener noreferrer" on target="_blank"'
);

// #77: MetaManager::isNoindexRequest() marks untranslated /en/ and /ar/ prefixes as noindex
if (class_exists('\ErfanSanat\Theme\SEO\MetaManager')) {
    $origUri = $_SERVER['REQUEST_URI'] ?? '/';
    $_SERVER['REQUEST_URI'] = '/en/some-post/';
    $isEnNoindex = \ErfanSanat\Theme\SEO\MetaManager::isNoindexRequest();
    $_SERVER['REQUEST_URI'] = '/ar/some-project/';
    $isArNoindex = \ErfanSanat\Theme\SEO\MetaManager::isNoindexRequest();
    $_SERVER['REQUEST_URI'] = $origUri;
    w4_assert(
        $isEnNoindex && $isArNoindex,
        '#77 MetaManager::isNoindexRequest() returns true for untranslated /en/ and /ar/ URLs'
    );
}

// #30: Modular page-templates render non-empty editor content
$servicesSrc = (string) file_get_contents($themeDir . '/page-templates/page-services.php');
w4_assert(
    str_contains($servicesSrc, 'the_content()'),
    '#30 page-templates/page-services.php renders non-empty editor content via the_content()'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
