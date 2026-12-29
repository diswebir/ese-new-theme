<?php
/**
 * Regression Tests for Projects Archive Filter Sidebar UI (Option B + Non-Sticky)
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    require_once __DIR__ . '/bootstrap.php';
}

$passed = 0;
$failed = 0;

function prj_filter_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}\n";
    }
}

echo "=== Running Projects Archive Filter UI Tests ===\n\n";

$themeDir       = dirname(__DIR__);
$archivePrjPhp  = (string) file_get_contents($themeDir . '/archive-projects.php');
$componentsCss  = (string) file_get_contents($themeDir . '/assets/css/theme-components.css');
$archiveUiJs    = (string) file_get_contents($themeDir . '/assets/js/archive-ui.js');
$assetManager   = (string) file_get_contents($themeDir . '/inc/Core/AssetManager.php');

// 1. Desktop sidebar is non-sticky
prj_filter_assert(
    !str_contains($archivePrjPhp, 'es-archive-sticky-aside')
        && !str_contains($archivePrjPhp, 'lg:sticky')
        && str_contains($archivePrjPhp, '<aside aria-label="<?php esc_attr_e(\'فیلتر و دسته‌بندی پروژه‌ها\', \'erfansanat\'); ?>" class="hidden lg:col-span-4 lg:block xl:col-span-3">'),
    'Desktop projects filter aside is non-sticky and omits es-archive-sticky-aside'
);

// 2. Desktop and mobile filter cards render Option B inline searchable structure + mirror attributes
prj_filter_assert(
    substr_count($archivePrjPhp, 'class="ese-filter-inline-card"') >= 4
        && substr_count($archivePrjPhp, 'class="ese-filter-search-clear"') >= 4
        && substr_count($archivePrjPhp, 'data-es-filter-empty="true"') >= 4
        && str_contains($archivePrjPhp, 'data-es-mirror-source="proj-types"')
        && str_contains($archivePrjPhp, 'data-es-mirror-source="proj-cities"')
        && str_contains($archivePrjPhp, 'data-es-mirror-target="proj-types"')
        && str_contains($archivePrjPhp, 'data-es-mirror-target="proj-cities"'),
    'archive-projects.php renders Option B inline searchable cards, clear buttons, and empty states for categories and cities'
);

// 3. Shared filter CSS lives in theme-components.css (enqueued for $isProjects in AssetManager)
prj_filter_assert(
    str_contains($assetManager, '$isProjects')
        && str_contains($assetManager, 'erfansanat-components')
        && str_contains($componentsCss, '.ese-filter-inline-card')
        && str_contains($componentsCss, '.ese-filter-search-wrap')
        && str_contains($componentsCss, '.ese-filter-search-box')
        && str_contains($componentsCss, '.ese-filter-search-clear.is-visible')
        && str_contains($componentsCss, '.ese-filter-empty.is-visible')
        && str_contains($componentsCss, '.ese-filter-scrollbar::-webkit-scrollbar'),
    'theme-components.css defines complete Option B inline filter card, search field, and scrollbar styles for project archives'
);

// 4. archive-ui.js supports inline card live search, Persian/Arabic normalization, clear button, and empty message
prj_filter_assert(
    str_contains($archiveUiJs, '.ese-filter-inline-card')
        && str_contains($archiveUiJs, 'normalizeFilterText')
        && str_contains($archiveUiJs, '.ese-filter-search-clear')
        && str_contains($archiveUiJs, '[data-es-filter-empty="true"]'),
    'archive-ui.js filters inline cards with Arabic/Persian normalization, clear button, and empty state toggle'
);

echo "\n=== Result: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
