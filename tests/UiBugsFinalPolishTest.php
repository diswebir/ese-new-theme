<?php
/**
 * Regression tests for the final 8 partial items in uibugs.md:
 * SEO-20, SEO-22, ADM-12, ADM-46, MBX-03, WIR-09, HKS-03 + .zcode exclusion.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$failures = [];
$assert = static function (bool $cond, string $msg) use (&$failures): void {
    if (!$cond) {
        $failures[] = $msg;
    }
};

$root = dirname(__DIR__);

// 1. SEO-22: Multi-width hero WebP variants exist & preload + hero template emit matching srcset/sizes
$assert(is_file($root . '/assets/images/hero-640w.webp'), 'SEO-22: hero-640w.webp must exist');
$assert(is_file($root . '/assets/images/hero.webp'), 'SEO-22: hero.webp must exist');
$assert(is_file($root . '/assets/images/hero-1280w.webp'), 'SEO-22: hero-1280w.webp must exist');

$assetManagerSrc = (string) file_get_contents($root . '/inc/Core/AssetManager.php');
$heroSectionSrc  = (string) file_get_contents($root . '/template-parts/home/section-hero.php');
$assert(str_contains($assetManagerSrc, 'hero-640w.webp') && str_contains($assetManagerSrc, 'hero-1280w.webp'), 'SEO-22: AssetManager preload must reference multi-width hero WebP variants');
$assert(str_contains($heroSectionSrc, 'hero-640w.webp') && str_contains($heroSectionSrc, 'hero-1280w.webp'), 'SEO-22: section-hero.php must reference multi-width hero WebP variants');

// 2. SEO-20: Contact and About hero sections use es_render_image with fetchpriority=high
$contactSrc   = (string) file_get_contents($root . '/page-templates/contact.php');
$aboutHeroSrc = (string) file_get_contents($root . '/template-parts/about/section-hero.php');
$assert(str_contains($contactSrc, 'es_render_image($heroImgId, $heroImg'), 'SEO-20: contact.php hero must use es_render_image');
$assert(str_contains($aboutHeroSrc, 'es_render_image($heroImageId, $heroImageUrl'), 'SEO-20: about/section-hero.php must use es_render_image');

// 3. ADM-12: FieldRenderer range & color inputs carry aria-labelledby
$fieldRendererSrc = (string) file_get_contents($root . '/inc/Admin/FieldRenderer.php');
$assert(preg_match('/class="es-range__slider"[^>]*aria-labelledby="%s-label"/', $fieldRendererSrc) === 1, 'ADM-12: range slider must have aria-labelledby');
$assert(preg_match('/class="es-color__picker"[^>]*aria-labelledby="%s-label"/', $fieldRendererSrc) === 1, 'ADM-12: color picker must have aria-labelledby');
$assert(preg_match('/class="es-color__text"[^>]*aria-labelledby="%s-label"/', $fieldRendererSrc) === 1, 'ADM-12: color text input must have aria-labelledby');

// 4. ADM-46: Visual Studio overlay focus trap & aria-hidden sync
$vsJsSrc = (string) file_get_contents($root . '/assets/js/admin-visual-studio.js');
$assert(str_contains($vsJsSrc, 'getActiveOverlay') && str_contains($vsJsSrc, "e.key === 'Tab'"), 'ADM-46: admin-visual-studio.js must implement Tab focus trap for active overlay');
$assert(str_contains($vsJsSrc, 'document.contains(lastFocused)'), 'ADM-46: restoreFocus must validate lastFocused is still in DOM');

// 5. MBX-03: ProjectMetaboxes CSS externalized & zero inline styles
$projMbxPhp = (string) file_get_contents($root . '/inc/Admin/ProjectMetaboxes.php');
$projMbxJs  = (string) file_get_contents($root . '/assets/js/admin-project-metabox.js');
$assert(is_file($root . '/assets/css/admin-project-metabox.css'), 'MBX-03: assets/css/admin-project-metabox.css must exist');
$assert(str_contains($projMbxPhp, "wp_enqueue_style('es-admin-project-metabox'"), 'MBX-03: ProjectMetaboxes must enqueue es-admin-project-metabox CSS');
$assert(!str_contains($projMbxPhp, 'style="'), 'MBX-03: ProjectMetaboxes.php must not contain inline style="..." attributes');
$assert(!str_contains($projMbxJs, 'style.cssText') && !str_contains($projMbxJs, 'style.display'), 'MBX-03: admin-project-metabox.js must use CSS classes instead of inline style mutations');

// 6. WIR-09: Phone fallbacks aligned with OptionsSchema defaults
$assert(!str_contains($contactSrc, "es_opt('phone_support', '۰۹۱۳۰۵۵۹۰۲۶')"), 'WIR-09: contact.php phone_support fallback must match OptionsSchema');
foreach (['page-templates/page-landing-arya.php', 'page-templates/page-services.php', 'single-projects.php'] as $relPath) {
    $src = (string) file_get_contents($root . '/' . $relPath);
    $assert(!str_contains($src, "'phone_sales', '031-91091011'"), "WIR-09: {$relPath} phone_sales fallback must not use landline default");
}

// 7. HKS-03 & .zcode exclusion
$distignoreSrc = (string) file_get_contents($root . '/.distignore');
$releasePySrc  = (string) file_get_contents($root . '/scripts/build-release-zip.py');
$assert(str_contains($distignoreSrc, '.zcode/'), '.distignore must exclude .zcode/');
$assert(str_contains($releasePySrc, '--clean-old') && str_contains($releasePySrc, 'clean_old_zips'), 'HKS-03: build-release-zip.py must support --clean-old cleanup');
$assert(str_contains($releasePySrc, '".zcode"'), 'build-release-zip.py must hard-exclude .zcode');

if (!empty($failures)) {
    fwrite(STDERR, "UiBugsFinalPolishTest FAILED:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}

echo "UiBugsFinalPolishTest PASSED\n";
