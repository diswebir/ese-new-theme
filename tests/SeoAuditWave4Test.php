<?php
/**
 * Reza's audit, remaining items (2026-12-28). One block per item with its GOAL.
 *
 *   W4-1  Breadcrumb: the visible trail and BreadcrumbList JSON-LD come from one source
 *         (BreadcrumbTrail) and name the same pages in the same order; the primary
 *         (Rank Math / Yoast) or deepest category is used, never an arbitrary first one.
 *   W4-2  Shop filters exist once in the HTML: the mobile drawer borrows the sidebar's
 *         filter panel instead of rendering a second copy (no duplicated category links).
 *   W4-3  Product short description is not repeated on the product page (hero + body),
 *         and product cards don't share one generic sentence when a product has none.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__w4'] = ['product' => false, 'terms' => [], 'ancestors' => [], 'term_by_id' => [], 'titles' => [], 'meta' => []];
function is_product(): bool { return (bool) $GLOBALS['__w4']['product']; }
function get_the_terms($post, string $taxonomy) { return $GLOBALS['__w4']['terms'][$taxonomy] ?? false; }
function get_ancestors(int $id, string $type = '', string $rt = ''): array { return $GLOBALS['__w4']['ancestors'][$id] ?? []; }
function get_term($term, string $taxonomy = '') { return $GLOBALS['__w4']['term_by_id'][(int) $term] ?? null; }
function get_term_link($term, string $taxonomy = '') { return 'http://ese-new-theme.test/cat/' . (is_object($term) ? $term->slug : $term) . '/'; }
function get_the_title($post = 0): string { return $GLOBALS['__w4']['titles'][(int) (is_object($post) ? $post->ID : $post)] ?? ''; }
function get_the_ID(): int { return 77; }
function get_permalink($post = 0): string { return 'http://ese-new-theme.test/product/' . ((int) $post ?: 77) . '/'; }
function get_post_meta(int $postId, string $key = '', bool $single = false) { return $GLOBALS['__w4']['meta'][$postId][$key] ?? ''; }

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/inc/Helpers.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function w4_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function w4_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function w4_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }
function w4_term(int $id, string $name, string $slug): WP_Term { return new WP_Term(['term_id' => $id, 'name' => $name, 'slug' => $slug, 'taxonomy' => 'product_cat']); }

echo "=== SEO audit remaining items (2026-12-28) ===\n";

// -----------------------------------------------------------------------------
w4_goal('W4-1', 'Visible breadcrumb and BreadcrumbList JSON-LD list the same names and links, built from BreadcrumbTrail; product trail uses the primary/deepest category with its parents.');
$hasTrail = class_exists(\ErfanSanat\Theme\SEO\BreadcrumbTrail::class);
w4_check($hasTrail, 'BreadcrumbTrail class exists');
if ($hasTrail) {
    $parent = w4_term(10, 'ریسه', 'riseh');
    $child  = w4_term(11, 'ریسه بلوطی', 'riseh-bolooti');
    $other  = w4_term(12, 'پرفروش‌ها', 'best');
    $GLOBALS['__w4'] = [
        'product' => true,
        'terms' => ['product_cat' => [$other, $child]],
        'ancestors' => [11 => [10]],
        'term_by_id' => [10 => $parent],
        'titles' => [77 => 'ریسه بلوطی ۵ متری'],
        'meta' => [],
    ];
    $q = new WP_Query(); $q->is_singular = true; $GLOBALS['wp_query'] = $q;

    $trail = \ErfanSanat\Theme\SEO\BreadcrumbTrail::forCurrentRequest();
    $labels = array_column($trail, 'label');
    w4_check($labels === ['فروشگاه محصولات', 'ریسه', 'ریسه بلوطی', 'ریسه بلوطی ۵ متری'], 'deepest category with its parent', implode(' > ', $labels));

    $GLOBALS['__w4']['meta'][77]['rank_math_primary_product_cat'] = 12;
    $labels = array_column(\ErfanSanat\Theme\SEO\BreadcrumbTrail::forCurrentRequest(), 'label');
    w4_check($labels === ['فروشگاه محصولات', 'پرفروش‌ها', 'ریسه بلوطی ۵ متری'], 'Rank Math primary category wins', implode(' > ', $labels));
    $GLOBALS['__w4']['meta'][77] = [];

    // Visible breadcrumb ignores stale items passed by a template and renders the shared trail.
    $args = ['items' => [['label' => 'غلط', 'url' => 'http://x/']]];
    ob_start();
    include $root . '/template-parts/common/breadcrumb.php';
    $html = (string) ob_get_clean();
    preg_match_all('#<(?:a|span)[^>]*class="es-breadcrumb__(?:link|current)"[^>]*>([^<]+)<#u', $html, $m);
    $visible = array_map('trim', $m[1]);

    $schema = (new \ErfanSanat\Theme\SEO\SchemaManager())->getBreadcrumbSchema();
    $schemaNames = array_slice(array_column((array) ($schema['itemListElement'] ?? []), 'name'), 1);
    w4_check($visible !== [] && $visible === $schemaNames, 'visible names == schema names', implode(' > ', $visible) . ' | ' . implode(' > ', $schemaNames));

    preg_match_all('#<a href="([^"]+)" class="es-breadcrumb__link"#', $html, $hm);
    $schemaUrls = array_slice(array_column((array) ($schema['itemListElement'] ?? []), 'item'), 1, -1);
    w4_check($hm[1] === $schemaUrls, 'visible links == schema links', implode(' ', $hm[1]) . ' | ' . implode(' ', $schemaUrls));
    w4_check(!str_contains($html, 'غلط'), 'template-passed items no longer override the shared trail');
    w4_check(str_contains(w4_src('inc/SEO/SchemaManager.php'), 'BreadcrumbTrail::forCurrentRequest()'), 'schema is built from BreadcrumbTrail');
}

// -----------------------------------------------------------------------------
w4_goal('W4-2', 'One copy of the shop filters in the HTML: the drawer has an empty body that the sidebar filter panel moves into on mobile.');
$arc = w4_src('woocommerce/archive-product.php');
w4_check(substr_count($arc, 'data-archive-filters="true"') === 1, 'one filter panel marked data-archive-filters');
w4_check(str_contains($arc, 'data-archive-drawer-body="true"'), 'drawer has a body slot');
w4_check(!str_contains($arc, 'es-shop-mobile-price-range') && !str_contains($arc, 'product-modal-search'), 'second copy of the controls removed');
w4_check(substr_count($arc, '$isActiveMobile') === 0, 'category links rendered once');
$js = w4_src('assets/js/archive-ui.js');
w4_check(str_contains($js, 'data-archive-drawer-body') && str_contains($js, 'data-archive-filters'), 'archive-ui.js moves the panel into the drawer and back');
w4_check(is_file($root . '/assets/js/archive-ui.min.js') && str_contains((string) file_get_contents($root . '/assets/js/archive-ui.min.js'), 'data-archive-drawer-body'), 'minified bundle rebuilt');

// -----------------------------------------------------------------------------
w4_goal('W4-3', 'On the product page the short description appears once (hero or body, not both); cards with no text of their own show no generic sentence.');
$sp = w4_src('woocommerce/single-product.php');
w4_check(str_contains($sp, '$heroUsesShortDesc') && (bool) preg_match('/elseif \(!\$heroUsesShortDesc && \$product/', $sp), 'body repeats the short description only when the hero did not');
$card = w4_src('template-parts/cards/card-product.php');
w4_check(!str_contains($card, 'آب‌بندی التراسونیک و گارانتی تعویض ۲۴ ماهه'), 'generic card sentence removed');
w4_check((bool) preg_match('/if \(\$cardShowExcerpt && \$excerpt !== \'\'\) : \?>\s*<p class="ese-card--1__desc/', $card), 'card hides an empty excerpt');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
