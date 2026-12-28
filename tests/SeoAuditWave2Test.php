<?php
/**
 * Reza's audit, waves 2 and 3 (2026-12-28). One block per item with its GOAL.
 *
 *   W2-1  FAQPage JSON-LD is never built from hard-coded questions the page doesn't show.
 *   W2-2  Brand terms: thin brands (≤1 product, no description) are noindex and out of the sitemap.
 *   W2-3  Attachment pages 301 to their parent post (or the file itself).
 *   W2-4  robots.txt disallows the same filter parameters the theme marks noindex (one shared list).
 *   W2-5  Singular pages (product, post, project) preload their featured image, not only the home page.
 *   W2-6  Product gallery images carry width/height + srcset (rendered through es_render_image).
 *   W2-7  JPEG/PNG uploads are saved as WebP when the server can.
 *   W2-8  Images use the attachment's own alt text first; the page title is only the fallback.
 *   W2-10 Organization schema: a real logo (never the OG banner) and only Persian as available language.
 *   W3-5  /llms.txt exists.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__w2'] = ['theme_mods' => [], 'icon' => '', 'webp' => true, 'attach' => []];
function get_theme_mod(string $name, $default = false) { return $GLOBALS['__w2']['theme_mods'][$name] ?? $default; }
function get_site_icon_url(int $size = 512, string $url = '', int $blogId = 0): string { return $GLOBALS['__w2']['icon']; }
function wp_image_editor_supports(array $args = []): bool { return (bool) $GLOBALS['__w2']['webp']; }
function wp_get_attachment_image_src(int $id, $size = 'thumbnail') { return $GLOBALS['__w2']['attach'][$id] ?? false; }

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/inc/Helpers.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function w2_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function w2_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function w2_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }

add_filter('erfansanat_enable_meta', static fn(): bool => true, 999);
$M = \ErfanSanat\Theme\SEO\MetaManager::class;

echo "=== SEO audit waves 2-3 (2026-12-28) ===\n";

// -----------------------------------------------------------------------------
w2_goal('W2-1', 'No hard-coded FAQ questions end up in FAQPage JSON-LD; with no real FAQ data the schema is omitted.');
$schemaSrc = w2_src('inc/SEO/SchemaManager.php');
w2_check(!str_contains($schemaSrc, 'آیا محصولات شامل گارانتی تعویض هستند؟'), 'hard-coded fallback questions removed from SchemaManager');

// -----------------------------------------------------------------------------
w2_goal('W2-2', 'A brand with 0-1 products and no description is noindex and left out of the sitemap; categories keep their rule (any product or a description).');
$brand1 = new WP_Term(['term_id' => 1, 'taxonomy' => 'product_brand', 'count' => 1, 'description' => '']);
$brand2 = new WP_Term(['term_id' => 2, 'taxonomy' => 'product_brand', 'count' => 2, 'description' => '']);
$brandD = new WP_Term(['term_id' => 3, 'taxonomy' => 'product_brand', 'count' => 1, 'description' => 'برند تخصصی روشنایی خورشیدی.']);
$cat1   = new WP_Term(['term_id' => 4, 'taxonomy' => 'product_cat', 'count' => 1, 'description' => '']);
w2_check($M::hasIndexableTermContent($brand1) === false, 'single-product brand is thin');
w2_check($M::hasIndexableTermContent($brand2) === true, 'brand with 2 products is indexable');
w2_check($M::hasIndexableTermContent($brandD) === true, 'brand with its own description is indexable');
w2_check($M::hasIndexableTermContent($cat1) === true, 'category rule unchanged');
$mm = w2_src('inc/SEO/MetaManager.php');
w2_check((bool) preg_match("/is_tax\(\['city', 'project_type', 'product_cat', 'product_brand'\]\)/", $mm), 'thin brand pages get noindex');
w2_check((bool) preg_match("/in_array\(\\\$taxonomy, \['city', 'project_type', 'product_cat', 'product_brand'\], true\)/", $mm), 'thin brands excluded from sitemap');

// -----------------------------------------------------------------------------
w2_goal('W2-3', 'An attachment page answers 301 to the post it belongs to, or to the file itself when it has no parent.');
$hasAr = class_exists(\ErfanSanat\Theme\SEO\AttachmentRedirects::class);
w2_check($hasAr, 'AttachmentRedirects class exists');
w2_check(str_contains(w2_src('inc/Core/Theme.php'), 'AttachmentRedirects::init()'), 'booted in Theme.php');
if ($hasAr) {
    $A = \ErfanSanat\Theme\SEO\AttachmentRedirects::class;
    $mk = static function (int $id, int $parent): WP_Post {
        $p = new class extends WP_Post { public int $post_parent = 0; };
        $p->ID = $id; $p->post_parent = $parent;
        return $p;
    };
    $withParent = $mk(10, 5);
    $orphan     = $mk(11, 0);
    w2_check($A::targetFor($withParent) === get_permalink(5), 'attachment with parent → parent permalink');
    w2_check($A::targetFor($orphan) === (string) wp_get_attachment_url(11), 'orphan attachment → file URL');
    w2_check(str_contains(w2_src('inc/SEO/AttachmentRedirects.php'), 'wp_safe_redirect(') && str_contains(w2_src('inc/SEO/AttachmentRedirects.php'), ', 301'), 'uses a 301');
}

// -----------------------------------------------------------------------------
w2_goal('W2-4', 'Every query parameter the theme treats as a noindex filter is also disallowed in robots.txt (no crawl budget spent on them).');
w2_check(defined("$M::FILTER_QUERY_KEYS"), 'shared MetaManager::FILTER_QUERY_KEYS list');
if (defined("$M::FILTER_QUERY_KEYS")) {
    $robots = (new $M())->filterRobotsTxt("User-agent: *\nDisallow: /wp-admin/\n\nSitemap: https://x/wp-sitemap.xml\n", true);
    $missing = [];
    foreach ($M::FILTER_QUERY_KEYS as $key) {
        if (!str_contains($robots, 'Disallow: /*?' . $key . '=') || !str_contains($robots, 'Disallow: /*&' . $key . '=')) {
            $missing[] = $key;
        }
    }
    w2_check($missing === [], 'robots.txt covers every noindex filter key', implode(',', $missing));
    w2_check(in_array('voltage', $M::FILTER_QUERY_KEYS, true) && in_array('es_q', $M::FILTER_QUERY_KEYS, true), 'shop filter-form keys are in the list');
    w2_check(str_contains($robots, 'Disallow: /*?filter_'), 'filter_* prefix still covered');
    w2_check(str_contains($mm, 'self::FILTER_QUERY_KEYS as $key'), 'noindex check uses the same list');
}

// -----------------------------------------------------------------------------
w2_goal('W2-5', 'A product, post or project page preloads its featured image (with srcset) as the LCP image.');
$am = w2_src('inc/Core/AssetManager.php');
w2_check(str_contains($am, 'is_singular([\'product\', \'post\', \'projects\'])') && str_contains($am, 'get_post_thumbnail_id('), 'singular featured image is the preload candidate');

// -----------------------------------------------------------------------------
w2_goal('W2-6', 'Main image and thumbnails of the product gallery are rendered with width/height and srcset.');
$gal = w2_src('template-parts/product/gallery.php');
w2_check(substr_count($gal, 'es_render_image(') >= 3, 'main image + thumbnails use es_render_image (WP attachment markup)');

// -----------------------------------------------------------------------------
w2_goal('W2-7', 'JPEG/PNG uploads become WebP when the image editor supports it; otherwise uploads are untouched.');
w2_check(function_exists('es_filter_upload_output_format'), 'es_filter_upload_output_format() exists');
if (function_exists('es_filter_upload_output_format')) {
    $out = es_filter_upload_output_format([]);
    w2_check(($out['image/jpeg'] ?? '') === 'image/webp' && ($out['image/png'] ?? '') === 'image/webp', 'jpeg and png map to webp');
    $GLOBALS['__w2']['webp'] = false;
    w2_check(es_filter_upload_output_format([]) === [], 'no WebP support → untouched');
    $GLOBALS['__w2']['webp'] = true;
    w2_check(str_contains(w2_src('inc/Helpers.php'), "add_filter('image_editor_output_format', 'es_filter_upload_output_format')"), 'hooked on image_editor_output_format');
}

// -----------------------------------------------------------------------------
w2_goal('W2-8', 'When an image has its own alt text it is used; the page title is only the fallback.');
$helpers = w2_src('inc/Helpers.php');
w2_check((bool) preg_match('/_wp_attachment_image_alt.*\n.*if \(\$realAlt !== \'\'\) \{\n\s*\$merged\[\'alt\'\] = \$realAlt;/', $helpers), 'es_render_image prefers the attachment alt');

// -----------------------------------------------------------------------------
w2_goal('W2-10', 'Organization.logo is the site logo (theme logo option, custom logo or site icon), never the OG banner; availableLanguage lists Persian only.');
$S = new \ErfanSanat\Theme\SEO\SchemaManager();
update_option('ese_theme_options', ['seo_default_og_image' => '900', 'phone_contact' => '+983133800000']);
es_option('__CLEAR_CACHE__');
$GLOBALS['__w2']['attach'] = [900 => ['http://ese-new-theme.test/uploads/og-banner.jpg', 1200, 630], 901 => ['http://ese-new-theme.test/uploads/ese-logo.png', 512, 512]];
$GLOBALS['__w2']['theme_mods'] = ['custom_logo' => 901];
$org = method_exists($S, 'getOrganizationSchema') ? $S->getOrganizationSchema() : [];
w2_check(($org['logo']['url'] ?? '') === 'http://ese-new-theme.test/uploads/ese-logo.png', 'custom logo is the Organization logo', (string) ($org['logo']['url'] ?? 'none'));
w2_check(!str_contains(json_encode($org, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'og-banner'), 'OG banner never used as logo');
w2_check(($org['contactPoint']['availableLanguage'] ?? null) === ['Persian'], 'only Persian listed', json_encode($org['contactPoint']['availableLanguage'] ?? null));
update_option('ese_theme_options', []);
es_option('__CLEAR_CACHE__');

// -----------------------------------------------------------------------------
w2_goal('W3-5', '/llms.txt answers with the site name, a one-line summary and links to its main sections.');
w2_check(function_exists('es_build_llms_txt'), 'es_build_llms_txt() exists');
if (function_exists('es_build_llms_txt')) {
    $txt = es_build_llms_txt();
    w2_check(str_starts_with($txt, '# '), 'starts with an H1 site name');
    w2_check(str_contains($txt, "\n> "), 'has a summary blockquote');
    w2_check(str_contains($txt, home_url('/shop/')) && str_contains($txt, home_url('/contact/')), 'links shop and contact');
    w2_check(str_contains($helpers, "'/llms.txt'") && str_contains($helpers, "text/plain"), 'served as text/plain at /llms.txt');
}

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
