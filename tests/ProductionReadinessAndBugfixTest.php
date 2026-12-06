<?php
/**
 * Production Readiness & Browser Audit Bugfix Tests
 *
 * Covers Tasks 1-8 from implementation_plan.md:
 * 1. OptionsSchema default arya_image exists in assets/images/ (no 404 in wp-admin)
 * 2. live-filters.js debounce has .cancel() and restoreInitialServerState() cancels + syncs URL
 * 3. woocommerce-custom.css gives RTL padding-inline-start & ::before offset to .woocommerce-error
 * 4. specs-table.php and SchemaManager.php reject literal '0' / placeholder identifier meta
 * 5. single-product.js and main.js sync aria-selected on product tabs
 * 6. FieldRenderer.php adds aria-label="حذف ردیف" to both existing and <template> repeater delete buttons;
 *    admin-options.css & admin-visual-studio.css guard narrow status bar and save pill overflow
 * 7. sidebar.php exists, DeBloat.php guards legacy print_emoji_styles on WP 6.4+, Theme.php sets priority 1 on after_setup_theme
 * 8. .distignore & scripts/build-release-zip.py exclude .pi/, seobug-antigravity.md, and seobugs.md
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/css-fixtures.php';

$passed = 0;
$failed = 0;

function pr_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Production Readiness & Bugfix Tests ===\n\n";

$themeDir = dirname(__DIR__);

// Task 1: arya_image default exists on disk (no 404)
$schemaSrc = (string) file_get_contents($themeDir . '/inc/Admin/OptionsSchema.php');
preg_match("/'arya_image'\s*=>\s*\[[^\]]*'default'\s*=>\s*'([^']*)'/", $schemaSrc, $aryaMatch);
$aryaDefault = $aryaMatch[1] ?? '';
pr_assert(
    !str_contains($schemaSrc, 'arya-opener.jpg') && $aryaDefault !== '' && file_exists($themeDir . '/assets/' . ltrim($aryaDefault, '/')),
    'Task 1: OptionsSchema arya_image default references existing image in assets/',
    'default=' . $aryaDefault
);

// Task 2: live-filters.js debounce has per-call timer, .cancel(), and restoreInitialServerState calls cancel + replaceState
$liveFiltersSrc = (string) file_get_contents($themeDir . '/assets/js/live-filters.js');
pr_assert(
    str_contains($liveFiltersSrc, 'debounced.cancel') && !preg_match('/^\s*let\s+debounceTimer\s*;/m', $liveFiltersSrc),
    'Task 2a: live-filters.js debounce() isolates timer and exposes .cancel()'
);
pr_assert(
    preg_match('/function restoreInitialServerState\(\)\s*\{[\s\S]*?debouncedFetch\.cancel\(\)[\s\S]*?history\.replaceState/', $liveFiltersSrc) === 1,
    'Task 2b: restoreInitialServerState() cancels pending debouncedFetch and cleans URL via history.replaceState'
);

// Task 3: woocommerce-custom.css fixes RTL alert icon overlap
$wcCssSrc = (string) es_test_storefront_css();
pr_assert(
    str_contains($wcCssSrc, 'padding-inline-start: 3rem') && str_contains($wcCssSrc, '.woocommerce-error:not(.elementor-widget-woocommerce-notices *)::before'),
    'Task 3: woocommerce-custom.css adds padding-inline-start and ::before positioning for RTL alert notices'
);

// Task 4: specs-table.php & SchemaManager.php reject literal '0' product identifiers
$specsSrc  = (string) file_get_contents($themeDir . '/template-parts/product/specs-table.php');
$schemaMgr = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
pr_assert(
    str_contains($specsSrc, "'0'") && preg_match('/function\s|\$cleanMeta\s*=/', $specsSrc) === 1,
    'Task 4a: specs-table.php filters out literal 0 / placeholder values from product identifiers'
);
pr_assert(
    preg_match('/\$gs1Raw[\s\S]{0,160}\x270\x27/', $schemaMgr) === 1,
    'Task 4b: SchemaManager.php filters out literal 0 from gtin/mpn schema fields'
);

// Task 5: single-product.js & main.js sync aria-selected on tabs
$spJs   = (string) file_get_contents($themeDir . '/assets/js/single-product.js');
$mainJs = (string) file_get_contents($themeDir . '/assets/js/main.js');
pr_assert(
    str_contains($spJs, "b.setAttribute('aria-selected', 'false')") && str_contains($spJs, "this.setAttribute('aria-selected', 'true')"),
    'Task 5a: single-product.js toggles aria-selected on PDP tab buttons'
);
pr_assert(
    str_contains($mainJs, 'btn.setAttribute("aria-selected", isAct ? "true" : "false")'),
    'Task 5b: main.js toggles aria-selected on fallback product tab buttons'
);

// Task 6: FieldRenderer aria-label on delete buttons + Admin CSS layout guards
$fieldRendererSrc = (string) file_get_contents($themeDir . '/inc/Admin/FieldRenderer.php');
// The label is translated now, so assert the translated call appears twice.
pr_assert(
    substr_count($fieldRendererSrc, "self::tr( 'حذف ردیف' )") >= 2,
    'Task 6a: FieldRenderer.php labels both server and template row delete buttons',
    'count=' . substr_count($fieldRendererSrc, "self::tr( 'حذف ردیف' )")
);
if (class_exists('\ErfanSanat\Theme\Admin\FieldRenderer')) {
    $refPrev = new ReflectionMethod(\ErfanSanat\Theme\Admin\FieldRenderer::class, 'resolvePreviewUrl');
    $refPrev->setAccessible(true);
    pr_assert(
        $refPrev->invoke(null, 'images/arya-opener.jpg') === '' && str_contains((string) $refPrev->invoke(null, 'images/light-sphere.jpg'), 'light-sphere.'),
        'Task 1b: FieldRenderer::resolvePreviewUrl returns empty for missing arya-opener.jpg and resolves light-sphere.*'
    );
    ob_start();
    \ErfanSanat\Theme\Admin\FieldRenderer::renderField('verify_rep', [
        'type'    => 'repeater',
        'label'   => 'Test',
        'fields'  => ['t' => ['type' => 'text', 'label' => 'T']],
        'default' => [['t' => 'a']],
    ], [['t' => 'a']], 'es_options');
    $renderedRepHtml = (string) ob_get_clean();
    pr_assert(
        substr_count($renderedRepHtml, 'aria-label="حذف ردیف"') === 2,
        'Task 6d: FieldRenderer::renderField() emits aria-label="حذف ردیف" on both existing row and <template> clone',
        'count=' . substr_count($renderedRepHtml, 'aria-label="حذف ردیف"')
    );
}
$adminOptsCss = (string) file_get_contents($themeDir . '/assets/css/admin-options.css');
$adminVsCss   = (string) file_get_contents($themeDir . '/assets/css/admin-visual-studio.css');
pr_assert(
    str_contains($adminOptsCss, 'white-space: nowrap;') && preg_match('/\.es-save-bar__status\s*\{[^}]*white-space:\s*nowrap/s', $adminOptsCss) === 1,
    'Task 6b: admin-options.css prevents vertical wrapping on .es-save-bar__status'
);
pr_assert(
    preg_match('/\.es-vs-save-btn\s*\{[^}]*flex-shrink:\s*0/s', $adminVsCss) === 1 && preg_match('/\.es-vs-save-btn\s*\{[^}]*box-sizing:\s*border-box/s', $adminVsCss) === 1,
    'Task 6c: admin-visual-studio.css adds flex-shrink: 0 and box-sizing: border-box to .es-vs-save-btn'
);

// Task 7: sidebar.php, DeBloat.php WP 6.4+ emoji unhook (modern + legacy + admin_init), Theme.php priority 1
pr_assert(
    is_file($themeDir . '/sidebar.php') && str_contains((string) file_get_contents($themeDir . '/sidebar.php'), 'ABSPATH'),
    'Task 7a: root sidebar.php template exists to prevent WP _deprecated_file notices'
);
$debloatSrc = (string) file_get_contents($themeDir . '/inc/Core/DeBloat.php');
pr_assert(
    str_contains($debloatSrc, "remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles')")
    && str_contains($debloatSrc, "remove_action('wp_print_styles', 'print_emoji_styles')")
    && str_contains($debloatSrc, "remove_action('admin_print_styles', 'print_emoji_styles')")
    && str_contains($debloatSrc, "add_action('admin_init', [\$this, 'unhookEmojiHooks']"),
    'Task 7b: DeBloat.php unhooks both wp_enqueue_emoji_styles and legacy print_emoji_styles on frontend and admin_init'
);
add_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
add_action('wp_print_styles', 'print_emoji_styles');
$debloat = new \ErfanSanat\Theme\Core\DeBloat();
$debloat->disableEmojis();
$frontendCleared = has_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles') === false
    && has_action('wp_print_styles', 'print_emoji_styles') === false
    && has_action('admin_init', [$debloat, 'unhookEmojiHooks']) !== false;
add_action('admin_enqueue_scripts', 'wp_enqueue_emoji_styles');
add_action('admin_print_styles', 'print_emoji_styles');
$debloat->unhookEmojiHooks();
remove_action('admin_init', [$debloat, 'unhookEmojiHooks'], 1);
pr_assert(
    $frontendCleared
    && has_action('admin_enqueue_scripts', 'wp_enqueue_emoji_styles') === false
    && has_action('admin_print_styles', 'print_emoji_styles') === false,
    'Task 7b-runtime: DeBloat::disableEmojis() clears both modern and legacy emoji style hooks on frontend and admin'
);
$themePhpSrc = (string) file_get_contents($themeDir . '/inc/Core/Theme.php');
pr_assert(
    str_contains($themePhpSrc, "add_action('after_setup_theme', [\$this, 'setupTheme'], 1);"),
    'Task 7c: Theme.php hooks setupTheme (load_theme_textdomain) at priority 1 on after_setup_theme'
);

// Task 8: Production packaging exclusions
$distignoreSrc = (string) file_get_contents($themeDir . '/.distignore');
$zipScriptSrc  = (string) file_get_contents($themeDir . '/scripts/build-release-zip.py');
pr_assert(
    str_contains($distignoreSrc, '.pi/') && str_contains($distignoreSrc, 'seobug-antigravity.md') && str_contains($distignoreSrc, 'seobugs.md'),
    'Task 8a: .distignore excludes .pi/, seobug-antigravity.md, and seobugs.md'
);
pr_assert(
    str_contains($zipScriptSrc, '".pi"') && str_contains($zipScriptSrc, '"seobug-antigravity.md"') && str_contains($zipScriptSrc, '"seobugs.md"'),
    'Task 8b: build-release-zip.py hard-excludes .pi, seobug-antigravity.md, and seobugs.md'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
