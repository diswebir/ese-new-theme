<?php
/**
 * Regression Tests for Admin/Elementor/Nav Second-Round Bugs (ADM-01 .. ADM-18).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$failures = [];
$passed   = 0;

$assert = static function (bool $condition, string $label) use (&$failures, &$passed): void {
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failures[] = $label;
        echo "[FAIL] {$label}\n";
    }
};

// ---------------------------------------------------------------------------
// ADM-01: NavMenuMetaBox shared fields class & JS syncDepthVisibility
// ---------------------------------------------------------------------------
$navBoxPhp = (string) file_get_contents(__DIR__ . '/../inc/Navigation/NavMenuMetaBox.php');
$navBoxJs  = (string) file_get_contents(__DIR__ . '/../assets/js/admin-nav-menus.js');

$assert(
    str_contains($navBoxPhp, 'es-menu-shared-fields'),
    'ADM-01: NavMenuMetaBox renders es-menu-shared-fields container for icon/badge'
);
$assert(
    str_contains($navBoxJs, '.es-menu-shared-fields')
    && str_contains($navBoxJs, "\$shared.find(':input').prop('disabled', !touched)"),
    'ADM-01: admin-nav-menus.js re-enables shared fields when meta box is touched'
);

// ---------------------------------------------------------------------------
// ADM-02: admin-product-metabox.js restores detached <option>s on submit & uses option ref
// ---------------------------------------------------------------------------
$pmbJs = (string) file_get_contents(__DIR__ . '/../assets/js/admin-product-metabox.js');
$assert(
    str_contains($pmbJs, '_esPmbOptions')
    && str_contains($pmbJs, "form.addEventListener('submit'")
    && str_contains($pmbJs, 'option.selected = false')
    && !str_contains($pmbJs, 'list.options[i].selected = false'),
    'ADM-02: admin-product-metabox.js restores detached options on form submit and deselects via option reference'
);

// ---------------------------------------------------------------------------
// ADM-03: ThemeOptions preserves <span>/<strong> in allow_html fields
// ---------------------------------------------------------------------------
$schemaFlat = \ErfanSanat\Theme\Admin\OptionsSchema::getFieldMap();
$themeOpts  = new \ErfanSanat\Theme\Admin\ThemeOptions();
$sanMethod  = new ReflectionMethod($themeOpts, 'sanitizeFieldBySchema');
$sanMethod->setAccessible(true);

$htmlFields = [
    'arya_title',
    'services_page_title',
    'about_overview_title',
    'about_overview_p1',
    'about_iso_title',
    'about_principles_title',
    'about_cta_title',
    'licenses_hero_title',
    'warranty_hero_title',
];
$allPreserved = true;
foreach ($htmlFields as $hk) {
    $def = $schemaFlat[$hk] ?? null;
    if (!is_array($def) || empty($def['allow_html'])) {
        $allPreserved = false;
        break;
    }
    $sample = 'متن <span class="text-emerald-700">تست</span> و <strong class="text-slate-900">مهم</strong><script>alert(1)</script>';
    $clean  = $sanMethod->invoke($themeOpts, $hk, $sample, $def, []);
    if (!is_string($clean) || !str_contains($clean, '<span') || !str_contains($clean, '<strong') || str_contains($clean, '<script')) {
        $allPreserved = false;
        break;
    }
}
$assert(
    $allPreserved,
    'ADM-03: All 9 HTML-allowed fields preserve <span>/<strong> and strip <script>'
);

// ---------------------------------------------------------------------------
// ADM-04: Elementor::filterBodyClasses ignores elementor_canvas on protected managed pages
// ---------------------------------------------------------------------------
$elementorPhp = (string) file_get_contents(__DIR__ . '/../inc/Integrations/Elementor.php');
$assert(
    str_contains($elementorPhp, "es_is_on('elementor_protect_managed_pages', true)")
    && preg_match('/function\s+filterBodyClasses\b.*?getManagedPageContext\(\)/s', $elementorPhp) === 1,
    'ADM-04: Elementor::filterBodyClasses checks getManagedPageContext() when elementor_protect_managed_pages is enabled'
);

// ---------------------------------------------------------------------------
// ADM-05: ThemeOptions::sanitizeFieldBySchema handles 'media' type
// ---------------------------------------------------------------------------
$mediaDef   = $schemaFlat['about_hero_image'] ?? ['type' => 'media'];
$mediaClean = $sanMethod->invoke($themeOpts, 'about_hero_image', 'javascript:alert(1)', $mediaDef, []);
$assert(
    $mediaClean === '',
    'ADM-05: media field type routes through sanitizeMediaValue() and rejects javascript: URL'
);
$mediaValid = $sanMethod->invoke($themeOpts, 'about_hero_image', 'images/about/hero.jpg', $mediaDef, []);
$assert(
    $mediaValid === 'images/about/hero.jpg',
    'ADM-05: media field type preserves valid relative theme path'
);

// ---------------------------------------------------------------------------
// ADM-06: ElementorDiagnosticsFixer slashes post_content & checks wp_update_post result
// ---------------------------------------------------------------------------
$diagPhp = (string) file_get_contents(__DIR__ . '/../inc/Admin/ElementorDiagnosticsFixer.php');
$assert(
    substr_count($diagPhp, 'wp_slash(') >= 3
    && substr_count($diagPhp, 'is_wp_error($res)') >= 3,
    'ADM-06: ElementorDiagnosticsFixer uses wp_slash() and checks is_wp_error() on wp_update_post()'
);

// ---------------------------------------------------------------------------
// ADM-07: SubmissionsManager parses _es_responded_at with wp_timezone() & formats AJAX response
// ---------------------------------------------------------------------------
$subMgrPhp = (string) file_get_contents(__DIR__ . '/../inc/Admin/SubmissionsManager.php');
$assert(
    str_contains($subMgrPhp, 'parseLocalMysqlTimestamp(')
    && str_contains($subMgrPhp, '$respondedAtFormatted = $this->formatPersianDateTime($this->parseLocalMysqlTimestamp($result[\'responded_at\']))'),
    'ADM-07: SubmissionsManager parses local MySQL datetime with wp_timezone() and returns formatted responded_at in AJAX'
);

// ---------------------------------------------------------------------------
// ADM-08: ProjectMetaboxes clears legacy fallback keys when saving/clearing
// ---------------------------------------------------------------------------
$projMbxPhp = (string) file_get_contents(__DIR__ . '/../inc/Admin/ProjectMetaboxes.php');
$assert(
    str_contains($projMbxPhp, "delete_post_meta(\$postId, 'video_embed')")
    && str_contains($projMbxPhp, "delete_post_meta(\$postId, 'client')")
    && str_contains($projMbxPhp, "delete_post_meta(\$postId, 'duration')"),
    'ADM-08: ProjectMetaboxes removes legacy video_embed, client, and duration keys on save'
);

// ---------------------------------------------------------------------------
// ADM-09: TaxonomyMetaboxes syncs #product_cat_thumbnail_id & deletes thumbnail_id when dirty
// ---------------------------------------------------------------------------
$taxMbxPhp = (string) file_get_contents(__DIR__ . '/../inc/Admin/TaxonomyMetaboxes.php');
$assert(
    str_contains($taxMbxPhp, "document.getElementById('product_cat_thumbnail_id')")
    && str_contains($taxMbxPhp, "delete_term_meta(\$termId, 'thumbnail_id');")
    && !str_contains($taxMbxPhp, "if (empty(\$_POST['product_cat_thumbnail_id']))"),
    'ADM-09: TaxonomyMetaboxes syncs #product_cat_thumbnail_id in JS and deletes thumbnail_id when dirty'
);

// ---------------------------------------------------------------------------
// ADM-10: ThemeOptions::outputFrontendThemeVars() checks transient first & keys by Elementor state
// ---------------------------------------------------------------------------
set_transient('es_theme_tokens_css_v2_el0', '.cached-el0{color:red}', DAY_IN_SECONDS);
ob_start();
$themeOpts->outputFrontendThemeVars();
$cachedOut = (string) ob_get_clean();
delete_transient('es_theme_tokens_css_v2_el0');

$assert(
    str_contains($cachedOut, '.cached-el0{color:red}')
    && !str_contains($cachedOut, ':root'),
    'ADM-10: outputFrontendThemeVars() returns cached transient CSS early without rebuilding tokens'
);

// ---------------------------------------------------------------------------
// ADM-11: ThemeOptions renders unique panel IDs and role="tabpanel" in more_settings
// ---------------------------------------------------------------------------
if (function_exists('wp_set_current_user') && function_exists('get_users')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}
ob_start();
$themeOpts->renderDashboardView();
$adminHtml = (string) ob_get_clean();

preg_match_all('/\sid="(panel-[^"]+|es-elementor-diagnostics)"/', $adminHtml, $panelIdMatches);
$panelIdsAll = $panelIdMatches[1] ?? [];
$panelIdDups = array_filter(array_count_values($panelIdsAll), static fn(int $c): bool => $c > 1);
$assert(
    count($panelIdsAll) > 0 && empty($panelIdDups),
    'ADM-11: All rendered subpanel DOM IDs are unique (dups: ' . implode(', ', array_keys($panelIdDups)) . ')'
);
$assert(
    str_contains($adminHtml, 'id="panel-more_settings-panel-backup-restore" role="tabpanel"')
    && str_contains($adminHtml, 'id="panel-more_settings-panel-reset-maintenance" role="tabpanel"')
    && str_contains($adminHtml, 'id="es-elementor-diagnostics" role="tabpanel"'),
    'ADM-11: more_settings subpanels have matching id and role="tabpanel"'
);

// ---------------------------------------------------------------------------
// ADM-12: MegaMenuWalker & MobileMenuWalker fall back to <a> when panel is empty
// ---------------------------------------------------------------------------
$megaWalkerPhp   = (string) file_get_contents(__DIR__ . '/../inc/Navigation/MegaMenuWalker.php');
$mobileWalkerPhp = (string) file_get_contents(__DIR__ . '/../inc/Navigation/MobileMenuWalker.php');
$assert(
    str_contains($megaWalkerPhp, "if (\$panelHtml === '') {\n                \$layout = 'none';")
    || str_contains($megaWalkerPhp, "if (\$panelHtml === '') {\r\n                \$layout = 'none';"),
    'ADM-12: MegaMenuWalker falls back to standard link when mega panel HTML is empty'
);
$assert(
    str_contains($mobileWalkerPhp, "if (\$panelBody === '') {\n                \$layout = 'none';")
    || str_contains($mobileWalkerPhp, "if (\$panelBody === '') {\r\n                \$layout = 'none';"),
    'ADM-12: MobileMenuWalker falls back to standard link when mobile accordion body is empty'
);

// ---------------------------------------------------------------------------
// ADM-13: admin-product-metabox.js refreshes row indices/buttons on removedNodes
// ---------------------------------------------------------------------------
$pmbJsLatest = (string) file_get_contents(__DIR__ . '/../assets/js/admin-product-metabox.js');
$assert(
    str_contains($pmbJsLatest, 'record.removedNodes') && str_contains($pmbJsLatest, 'refreshRows(host)'),
    'ADM-13: admin-product-metabox.js calls refreshRows(host) when repeater rows are removed'
);

// ---------------------------------------------------------------------------
// ADM-14: admin-product-metabox.js dispatches input event on media select/clear
// ---------------------------------------------------------------------------
$pmbJs14 = (string) file_get_contents(__DIR__ . '/../assets/js/admin-product-metabox.js');
$assert(
    substr_count($pmbJs14, "input.dispatchEvent(new Event('input', { bubbles: true }))") >= 2,
    'ADM-14: admin-product-metabox.js dispatches bubbling input event on media select and clear'
);

// ---------------------------------------------------------------------------
// ADM-15: admin-options.js resolves relative theme media URLs & skips unchanged blur
// ---------------------------------------------------------------------------
$adminOptsJs  = (string) file_get_contents(__DIR__ . '/../assets/js/admin-options.js');
$themeOptsPhp = (string) file_get_contents(__DIR__ . '/../inc/Admin/ThemeOptions.php');
$assert(
    str_contains($themeOptsPhp, 'esAdminOptionsData')
    && str_contains($adminOptsJs, 'resolveMediaPreviewUrl(')
    && str_contains($adminOptsJs, "e.type === 'blur'"),
    'ADM-15: admin-options.js resolves relative theme paths via esAdminOptionsData.themeUri and skips unchanged blur'
);

// ---------------------------------------------------------------------------
// ADM-16: FieldRenderer renders keyboard move buttons for sortable items without a toggle
// ---------------------------------------------------------------------------
$headerOrderDef = $schemaFlat['header_actions_order'] ?? [];
ob_start();
\ErfanSanat\Theme\Admin\FieldRenderer::renderSortable('header_actions_order', $headerOrderDef, 'phone,cart,search,account,cta');
$sortableHtml = (string) ob_get_clean();
$assert(
    preg_match('/<li[^>]*data-slug="phone"[^>]*>.*?es-sortable__move--up.*?es-sortable__move--down.*?<\/li>/s', $sortableHtml) === 1,
    'ADM-16: FieldRenderer renders up/down keyboard move buttons for phone item in header_actions_order'
);

// ---------------------------------------------------------------------------
// ADM-17: MegaMenuWalker::renderFeaturedCardsPanel omits icon box when show_icons is false
// ---------------------------------------------------------------------------
$megaWalkerPhp17 = (string) file_get_contents(__DIR__ . '/../inc/Navigation/MegaMenuWalker.php');
$assert(
    str_contains($megaWalkerPhp17, "if (!empty(\$opts['show_icons'])) {")
    && str_contains($megaWalkerPhp17, '$iconBoxHtml'),
    'ADM-17: MegaMenuWalker omits featured_cards icon box when show_icons is false'
);

// ---------------------------------------------------------------------------
// ADM-18: ProductMetaboxes uses span+aria-labelledby instead of orphan label on picker-terms
// ---------------------------------------------------------------------------
$pmbPhp = (string) file_get_contents(__DIR__ . '/../inc/Admin/ProductMetaboxes.php');
$assert(
    str_contains($pmbPhp, "in_array(\$control, ['segmented', 'picker-terms'], true)")
    && str_contains($pmbPhp, '<fieldset class="es-pmb-checkgrid" aria-labelledby="%s-label">'),
    'ADM-18: ProductMetaboxes renders span label and aria-labelledby on picker-terms fieldset'
);

echo "\nTotal: {$passed} passed, " . count($failures) . " failed.\n";
if (!empty($failures)) {
    exit(1);
}
