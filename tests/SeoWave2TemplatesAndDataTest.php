<?php
/**
 * Wave 2 Templates, Headings, Semantic HTML, Fake/Duplicate Data & E-E-A-T TDD Suite.
 * Covers: #8, #18, #20, #23, #25, #26, #27, #28, #34, #35-maxprice, #48, #52-hideempty, #55, #65, #67, #74, #75, #76, #54-noopener.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function w2_assert(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}\n";
    }
}

echo "=== Running Wave 2 Templates & Data SEO Tests ===\n\n";

$root = dirname(__DIR__);
$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . ltrim($rel, '/'));

// 1. Theme.php (#65, #67, #75, #76)
$themeSrc = $read('inc/Core/Theme.php');
w2_assert(
    str_contains($themeSrc, "'es-hero'") && str_contains($themeSrc, "'es-card'") && str_contains($themeSrc, "'es-thumb'"),
    '#65 Theme.php registers es-hero, es-card, es-thumb image sizes'
);
w2_assert(
    str_contains($themeSrc, "add_theme_support('responsive-embeds')"),
    '#67 Theme.php enables responsive-embeds'
);
w2_assert(
    str_contains($themeSrc, 'get_the_archive_title_prefix'),
    '#76 Theme.php strips archive title prefixes via get_the_archive_title_prefix'
);
w2_assert(
    method_exists(\ErfanSanat\Theme\Core\Theme::class, 'demoteContentH1'),
    '#75 Theme::demoteContentH1() method exists'
);
if (method_exists(\ErfanSanat\Theme\Core\Theme::class, 'demoteContentH1')) {
    $themeObj = \ErfanSanat\Theme\Core\Theme::instance();
    $demoted  = $themeObj->demoteContentH1('<h1 class="x">Title</h1><p>Body</p>');
    w2_assert(
        $demoted === '<h2 class="x">Title</h2><p>Body</p>',
        '#75 Theme::demoteContentH1() converts <h1> inside content to <h2>'
    );
}

// 2. Projects CPT (#48)
$projectsSrc = $read('inc/PostTypes/Projects.php');
w2_assert(
    str_contains($projectsSrc, "'excerpt'"),
    '#48 Projects CPT supports excerpt'
);

// 3. MenuRegistry (#52)
$menuRegSrc = $read('inc/Navigation/MenuRegistry.php');
w2_assert(
    !str_contains($menuRegSrc, "'hide_empty' => false"),
    '#52 MenuRegistry sets hide_empty => true (no links to empty taxonomy archives)'
);

// 4. specs-table.php (#8, #23)
$specsSrc = $read('template-parts/product/specs-table.php');
w2_assert(
    !str_contains($specsSrc, '6260491807090') && !str_contains($specsSrc, '2901140800203'),
    '#8 specs-table.php has NO hardcoded fake GTIN/IranCode fallback'
);
w2_assert(
    str_contains($specsSrc, '<table') && str_contains($specsSrc, '<th scope="row"'),
    '#23 specs-table.php uses semantic <table> with <th scope="row">'
);

// 5. cart-empty.php (#18)
$cartEmptySrc = $read('woocommerce/cart/cart-empty.php');
w2_assert(
    !preg_match('/<h1\b/i', $cartEmptySrc) && preg_match('/<h2\b/i', $cartEmptySrc),
    '#18 cart-empty.php uses <h2> instead of duplicate <h1>'
);

// 6. archive-product.php (#26, #28, #35-maxprice, #74)
$arcProdSrc = $read('woocommerce/archive-product.php');
w2_assert(
    str_contains($arcProdSrc, 'is_product_tag()') && str_contains($arcProdSrc, 'is_product_taxonomy()'),
    '#74 archive-product.php handles product_tag and product_brand H1 dynamically'
);
w2_assert(
    str_contains($arcProdSrc, '!is_paged()'),
    '#28 archive-product.php guards SEO guide & FAQ with !is_paged()'
);
w2_assert(
    str_contains($arcProdSrc, 'es_shop_max_price_v1'),
    '#35 archive-product.php caches MAX(_price) in transient es_shop_max_price_v1'
);

// 7. archive-projects.php, archive.php, category.php (#28, #75)
$arcProjSrc = $read('archive-projects.php');
$arcSrc     = $read('archive.php');
$catSrc     = $read('category.php');
w2_assert(str_contains($arcProjSrc, '!is_paged()'), '#28 archive-projects.php guards SEO description with !is_paged()');
w2_assert(str_contains($arcProjSrc, 'demoteContentH1'), '#75 archive-projects.php demotes <h1> inside termDescription');
w2_assert(str_contains($arcSrc, '!is_paged()'), '#28 archive.php guards description with !is_paged()');
w2_assert(str_contains($catSrc, '!is_paged()') && str_contains($catSrc, 'aria-current="page"'), '#28 category.php guards description with !is_paged() and sets aria-current="page"');

// 8. single.php & single-projects.php (#25, #34)
$singleSrc     = $read('single.php');
$singleProjSrc = $read('single-projects.php');
w2_assert(
    !str_contains($singleSrc, 'update_post_meta($postId') && !str_contains($singleProjSrc, 'update_post_meta($projectId'),
    '#34 single.php and single-projects.php do NOT write update_post_meta on GET view'
);
w2_assert(
    str_contains($singleSrc, '<time datetime=') && str_contains($singleProjSrc, '<time datetime='),
    '#25 single.php and single-projects.php use <time datetime=...>'
);

// 9. comments.php & reviews.php (#55)
$commentsSrc = $read('comments.php');
$reviewsSrc  = $read('template-parts/product/reviews.php');
w2_assert(
    !str_contains($commentsSrc, 'name="rating" value="5"') && !str_contains($reviewsSrc, 'name="rating" value="5"'),
    '#55 comments.php and reviews.php do NOT pre-select 5-star rating'
);
w2_assert(
    str_contains($reviewsSrc, 'wc_review_is_from_verified_owner'),
    '#55 reviews.php checks wc_review_is_from_verified_owner before showing verified buyer label'
);

// 10. Hidden modal headings (#20)
foreach (['template-parts/header/cart-modal.php', 'template-parts/header/auth-modal.php', 'template-parts/product/inquiry-modal.php'] as $mFile) {
    $mSrc = $read($mFile);
    w2_assert(
        !preg_match('/<h[23]\b/i', $mSrc),
        "#20 {$mFile} has no <h2>/<h3> tags inside hidden modal"
    );
}

// 11. card-product.php & FilterHandler.php (#26, #55)
$cardProdSrc = $read('template-parts/cards/card-product.php');
$filterSrc   = $read('inc/Ajax/FilterHandler.php');
w2_assert(
    !str_contains($cardProdSrc, '$avgRating = $kksr > 0 ? $kksr : 4.9;') && !str_contains($cardProdSrc, '1500 + (($productId * 37) % 3500)'),
    '#55 card-product.php does NOT fabricate 4.9 rating or fake views'
);
w2_assert(
    !str_contains($filterSrc, '$avgRating = $kksr > 0 ? $kksr : 4.9;') && !str_contains($filterSrc, '1500 + (($productId * 37) % 3500)'),
    '#55 FilterHandler.php does NOT fabricate 4.9 rating or fake views'
);
w2_assert(
    !preg_match('/\scustom="/', $cardProdSrc) && str_contains($cardProdSrc, 'data-custom='),
    '#26 card-product.php uses data-custom= instead of invalid custom='
);

// 12. E-E-A-T stats consistency (#55 / Section 12)
$featSrc     = $read('template-parts/home/section-features.php');
$timelineSrc = $read('template-parts/home/section-timeline.php');
$aboutInSrc  = $read('template-parts/home/section-about-intro.php');
w2_assert(
    !str_contains($featSrc, '۱۳۸۰') && str_contains($featSrc, '۱۳۷۸'),
    '#55 section-features.php uses official founding year ۱۳۷۸'
);
w2_assert(
    !str_contains($timelineSrc, '۱۳۸۰') && str_contains($timelineSrc, '۱۳۷۸'),
    '#55 section-timeline.php uses official founding year ۱۳۷۸'
);
w2_assert(
    !str_contains($aboutInSrc, '۱۰۰+') && !str_contains($aboutInSrc, '۱۲۵+') && str_contains($aboutInSrc, '۱۴۰+') && str_contains($aboutInSrc, '۹۰+'),
    '#55 section-about-intro.php uses official stats ۱۴۰+ and ۹۰+'
);

// 13. single-product.php rel="noopener noreferrer" (#54)
$singleProdSrc = $read('woocommerce/single-product.php');
w2_assert(
    str_contains($singleProdSrc, 'target="_blank" rel="noopener noreferrer"'),
    '#54 single-product.php includes rel="noopener noreferrer" on target="_blank" download links'
);

// 14. form-login.php (#27)
$loginSrc = $read('woocommerce/myaccount/form-login.php');
w2_assert(
    !str_contains($loginSrc, "esc_html_e('Login', 'woocommerce')") && !str_contains($loginSrc, "esc_html_e('Register', 'woocommerce')"),
    '#27 form-login.php replaces English sr-only Login/Register headings'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
