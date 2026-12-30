<?php
/**
 * Issue #45: featured-image preload size, empty brands and SVG logos in Organization schema.
 *
 *   45.1a The singular featured-image preload uses the same size (url + srcset + sizes) as the <img>
 *         the product / post / project templates render, so the browser downloads one file.
 *   45.1b collectPreloadResources() does not fatal when get_queried_object_id() / get_post_thumbnail_id()
 *         are unavailable (function_exists guards).
 *   45.2  A product_brand with no products (count 0) is never indexable, whatever its description says.
 *   45.3  Organization.logo drops an SVG even when the URL has a #fragment (or ?query#fragment);
 *         getOrganizationSchema() does not fatal without wp_get_attachment_image_src() / apply_filters().
 *
 * Usage: php tests/Issue45PreloadBrandSchemaTest.php
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__i45'] = ['qid' => 0, 'thumb' => [], 'calls' => [], 'attach' => [], 'theme_mods' => [], 'icon' => '', 'singular' => false];
function is_singular($postTypes = ''): bool { return (bool) $GLOBALS['__i45']['singular']; }
function get_queried_object_id(): int { return (int) $GLOBALS['__i45']['qid']; }
function get_post_thumbnail_id($post = null): int { return (int) ($GLOBALS['__i45']['thumb'][(int) $post] ?? 0); }
function wp_get_attachment_image_url(int $id, $size = 'thumbnail'): string { $GLOBALS['__i45']['calls'][] = ['url', $size]; return "https://ese.test/uploads/img-{$id}-{$size}.jpg"; }
function wp_get_attachment_image_srcset(int $id, $size = 'medium'): string { $GLOBALS['__i45']['calls'][] = ['srcset', $size]; return "https://ese.test/uploads/img-{$id}-{$size}.jpg 1024w"; }
function wp_get_attachment_image_sizes(int $id, $size = 'medium'): string { $GLOBALS['__i45']['calls'][] = ['sizes', $size]; return "(max-width: 1024px) 100vw, 1024px|{$size}"; }
function wp_get_attachment_image_src(int $id, $size = 'thumbnail') { return $GLOBALS['__i45']['attach'][$id] ?? false; }
function get_theme_mod(string $name, $default = false) { return $GLOBALS['__i45']['theme_mods'][$name] ?? $default; }
function get_site_icon_url(int $size = 512, string $url = '', int $blogId = 0): string { return $GLOBALS['__i45']['icon']; }

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/inc/Helpers.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function i45_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function i45_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }
/** Runs a PHP snippet in a fresh process (no test shims) and returns [exit code, output]. */
function i45_isolated(string $code): array {
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ese_i45_' . uniqid('', true) . '.php';
    file_put_contents($tmp, $code);
    $out = [];
    $rc  = 0;
    exec(escapeshellarg(PHP_BINARY ?: 'php') . ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
    @unlink($tmp);
    return [$rc, implode("\n", $out)];
}

echo "=== #45 preload size, empty brands, SVG logo ===\n";

// -----------------------------------------------------------------------------
echo "\n45.1a featured-image preload matches the size the templates render\n";
$GLOBALS['__i45']['singular'] = true;
$GLOBALS['__i45']['qid']      = 77;
$GLOBALS['__i45']['thumb']    = [77 => 501];
$res = \ErfanSanat\Theme\Core\AssetManager::collectPreloadResources(true);
$lcp = $res['lcp_image'] ?? null;
$sizesUsed = array_values(array_unique(array_column($GLOBALS['__i45']['calls'], 1)));
i45_check(is_array($lcp) && $lcp['url'] !== '', 'singular page preloads its featured image', json_encode($lcp));
i45_check(count($sizesUsed) === 1, 'url, srcset and sizes are read at one size', implode(',', $sizesUsed));
$preloadSize = (string) ($sizesUsed[0] ?? '');
$templates = [
    'single.php'                         => '/wp_get_attachment_image\(\s*\(int\) get_post_thumbnail_id\(\),\s*\'([a-z0-9_]+)\'/',
    'single-projects.php'                => '/es_render_image\(\s*\$mainImgId,\s*\$mainImgUrl,\s*\'([a-z0-9_]+)\',\s*\[[^\]]*\'fetchpriority\' => \'high\'/s',
    'template-parts/product/gallery.php' => '/es_render_image\(\(int\) \$mainImgId, \(string\) \$mainImgUrl, \'([a-z0-9_]+)\', \[[^\]]*\'fetchpriority\' => \'high\'/s',
];
foreach ($templates as $file => $re) {
    $m = [];
    preg_match($re, i45_src($file), $m);
    i45_check(($m[1] ?? '') !== '' && $m[1] === $preloadSize, "{$file} renders the LCP featured image at the preload size", ($m[1] ?? 'not found') . ' vs ' . $preloadSize);
}
$helpers = i45_src('inc/Helpers.php');
i45_check((bool) preg_match('/function es_render_image\(.*?wp_get_attachment_image\(\$attachmentId, \$size, false, \$merged\)/s', $helpers), 'es_render_image renders through wp_get_attachment_image (same srcset/sizes as the preload)');
$GLOBALS['__i45']['singular'] = false;
\ErfanSanat\Theme\Core\AssetManager::collectPreloadResources(true);

// -----------------------------------------------------------------------------
echo "\n45.1b preload survives missing get_queried_object_id()/get_post_thumbnail_id()\n";
$assetFile = var_export($root . '/inc/Core/AssetManager.php', true);
[$rc, $out] = i45_isolated(<<<PHP
<?php
define('ABSPATH', '/tmp/');
function is_front_page() { return false; }
function is_singular(\$t = '') { return true; }
function es_is_on(\$k, \$d = false) { return \$k !== 'perf_preload_fonts'; } // theme helper; fonts are not under test
require {$assetFile};
\$r = \\ErfanSanat\\Theme\\Core\\AssetManager::collectPreloadResources(true);
echo (\$r['lcp_image'] === null ? 'NULL_LCP' : 'HAS_LCP'), "\\n";
PHP);
i45_check($rc === 0 && str_contains($out, 'NULL_LCP'), 'no fatal, no featured preload without those WP functions', $out);

// -----------------------------------------------------------------------------
echo "\n45.2 a brand with no products stays noindex whatever its description\n";
$M = \ErfanSanat\Theme\SEO\MetaManager::class;
$brandEmpty1 = new WP_Term(['term_id' => 11, 'taxonomy' => 'product_brand', 'count' => 0, 'description' => 'x']);
$brandEmptyL = new WP_Term(['term_id' => 12, 'taxonomy' => 'product_brand', 'count' => 0, 'description' => 'برند تخصصی روشنایی خورشیدی با توضیح کامل.']);
$brandOneD   = new WP_Term(['term_id' => 13, 'taxonomy' => 'product_brand', 'count' => 1, 'description' => 'برند تخصصی روشنایی خورشیدی.']);
$catEmptyD   = new WP_Term(['term_id' => 14, 'taxonomy' => 'product_cat', 'count' => 0, 'description' => 'دسته با توضیح.']);
i45_check($M::hasIndexableTermContent($brandEmpty1) === false, 'count 0 brand with a 1-char description is not indexable');
i45_check($M::hasIndexableTermContent($brandEmptyL) === false, 'count 0 brand with a real description is not indexable');
i45_check($M::hasIndexableTermContent($brandOneD) === true, 'brand with a product and its own description stays indexable (W2-2)');
i45_check($M::hasIndexableTermContent($catEmptyD) === true, 'category rule unchanged (description counts)');

// -----------------------------------------------------------------------------
echo "\n45.3 Organization.logo never carries an SVG, #fragment or not\n";
$S = new \ErfanSanat\Theme\SEO\SchemaManager();
$orgLogo = static function (array $opts, array $attach = [], array $mods = []) use ($S): string {
    update_option('ese_theme_options', $opts + ['phone_contact' => '+983133800000']);
    es_option('__CLEAR_CACHE__');
    $GLOBALS['__i45']['attach']     = $attach;
    $GLOBALS['__i45']['theme_mods'] = $mods;
    $org = $S->getOrganizationSchema();
    return (string) ($org['logo']['url'] ?? '');
};
$l1 = $orgLogo(['logo_image' => '910'], [910 => ['https://ese.test/uploads/brand-mark.svg#mark', 512, 512]]);
i45_check($l1 === '', 'theme logo attachment brand-mark.svg#mark is dropped', $l1);
$l2 = $orgLogo([], [911 => ['https://ese.test/uploads/brand-mark.svg?v=2#mark', 512, 512]], ['custom_logo' => 911]);
i45_check($l2 === '', 'custom logo brand-mark.svg?v=2#mark is dropped', $l2);
$l3 = $orgLogo(['logo_image' => 'https://ese.test/uploads/brand-mark.svg#mark']);
i45_check($l3 === '', 'theme logo URL brand-mark.svg#mark is dropped', $l3);
$l4 = $orgLogo([], [912 => ['https://ese.test/uploads/brand-mark.png?v=2#mark', 512, 512]], ['custom_logo' => 912]);
i45_check($l4 === 'https://ese.test/uploads/brand-mark.png?v=2#mark', 'a raster logo with query/fragment is still used', $l4);
update_option('ese_theme_options', []);
es_option('__CLEAR_CACHE__');

$schemaFile = var_export($root . '/inc/SEO/SchemaManager.php', true);
$metaFile   = var_export($root . '/inc/SEO/MetaManager.php', true);
[$rc, $out] = i45_isolated(<<<PHP
<?php
define('ABSPATH', '/tmp/');
function es_option(\$k, \$d = '') { return \$k === 'logo_image' ? '910' : \$d; }
function es_opt(\$k, \$d = '') { return \$k === 'phone_sales' ? '+983133800000' : \$d; }
function es_clean_phone(\$p) { return (string) \$p; }
function es_ascii_digits(\$s) { return (string) \$s; }
function es_rows(\$k) { return []; }
function es_resolve_url(\$u, \$f = '') { return \$u; }
function __(\$s, \$d = '') { return \$s; }
function home_url(\$p = '') { return 'https://ese.test' . \$p; }
function get_bloginfo(\$k = '') { return 'ESE'; }
function wp_strip_all_tags(\$t, \$b = false) { return strip_tags((string) \$t); } // not under test
require {$metaFile};
require {$schemaFile};
\$o = (new \\ErfanSanat\\Theme\\SEO\\SchemaManager())->getOrganizationSchema();
echo isset(\$o['@type']) ? 'ORG_OK' : 'ORG_MISSING', "\\n";
PHP);
i45_check($rc === 0 && str_contains($out, 'ORG_OK'), 'getOrganizationSchema() does not fatal without wp_get_attachment_image_src()/apply_filters()', $out);

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
