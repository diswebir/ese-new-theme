<?php
/**
 * Unit & Regression Tests for Issue #17 (Option 3: Hybrid Rank Math + theme schema).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\SEO\MetaManager;
use ErfanSanat\Theme\SEO\SchemaManager;
use ErfanSanat\Theme\SEO\SeoOverrides;

$passed = 0;
$failed = 0;

function hrm_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Hybrid Rank Math + Theme Schema Tests (Issue #17) ===\n\n";

$themeDir = dirname(__DIR__);
$schemaSrc = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
$overridesSrc = (string) file_get_contents($themeDir . '/inc/SEO/SeoOverrides.php');

// ---------------------------------------------------------------------------
// 1. nodeId() always uses trailing slash
// ---------------------------------------------------------------------------
$sampleUrl = rtrim(home_url('/product/lamp'), '/');
hrm_assert(
    SchemaManager::nodeId($sampleUrl, 'product') === $sampleUrl . '/#product'
        && SchemaManager::nodeId($sampleUrl . '/', '#webpage') === $sampleUrl . '/#webpage',
    'nodeId() normalizes trailing slash and single # fragment'
);

// ---------------------------------------------------------------------------
// 2. cleanText() decodes entities, strips tags, collapses whitespace, truncates UTF-8
// ---------------------------------------------------------------------------
hrm_assert(
    SchemaManager::cleanText('  <p>درخت &amp; نوری&nbsp;<strong>هوشمند</strong></p>  ') === 'درخت & نوری هوشمند',
    'cleanText() decodes HTML5 entities, strips tags, and collapses whitespace'
);
hrm_assert(
    mb_strlen(SchemaManager::cleanText('الفبای نورپردازی شهری و صنعتی', 10), 'UTF-8') === 10,
    'cleanText() respects UTF-8 maxLen truncation'
);

// ---------------------------------------------------------------------------
// 3. Static safety & architecture checks
// ---------------------------------------------------------------------------
hrm_assert(
    str_contains($overridesSrc, "unserialize(\$trimmed, ['allowed_classes' => false])")
        && !str_contains($overridesSrc, 'maybe_unserialize('),
    'SeoOverrides decodes rank_math_robots with allowed_classes => false and never uses maybe_unserialize()'
);

hrm_assert(
    str_contains($schemaSrc, 'MetaManager::isNoindexRequest()'),
    'SchemaManager keeps literal MetaManager::isNoindexRequest() call'
);

$collectionBlockPos = strpos($schemaSrc, '// 11. CollectionPage Schema');
$collectionBlock    = $collectionBlockPos !== false ? substr($schemaSrc, $collectionBlockPos, 500) : '';
hrm_assert(
    $collectionBlock !== '' && !str_contains($collectionBlock, 'is_tag()'),
    'CollectionPage does not include is_tag()'
);

hrm_assert(
    str_contains($schemaSrc, "defined('WPSEO_VERSION')")
        && str_contains($schemaSrc, "defined('SEOPRESS_VERSION')")
        && str_contains($schemaSrc, "defined('AIOSEO_VERSION')")
        && str_contains($schemaSrc, "defined('THE_SEO_FRAMEWORK_VERSION')")
        && str_contains($schemaSrc, '!self::hasOtherExternalSeoPlugin()'),
    'hasOtherExternalSeoPlugin() guards multi-plugin setups without excluding Rank Math alone'
);

// ---------------------------------------------------------------------------
// 4. SeoOverrides::rankMathRobotsFor() handles double-serialized values safely
// ---------------------------------------------------------------------------
$doubleSerialized = serialize(serialize(['noindex', 'nofollow', '   ']));
$GLOBALS['__es_post_meta'][551]['rank_math_robots'] = $doubleSerialized;
$decodedRobots = SeoOverrides::rankMathRobotsFor('post', 551);
hrm_assert(
    $decodedRobots === ['noindex', 'nofollow'],
    'rankMathRobotsFor() safely decodes double-serialized string arrays'
);

// ---------------------------------------------------------------------------
// 5. Hybrid mode with RANK_MATH_VERSION alone
// ---------------------------------------------------------------------------
if (!defined('RANK_MATH_VERSION')) {
    define('RANK_MATH_VERSION', '1.0.220');
}
SchemaManager::resetSchemaEnabledCache();

hrm_assert(
    SchemaManager::isRankMathActive()
        && !SchemaManager::hasOtherExternalSeoPlugin()
        && SchemaManager::isThemeSchemaEnabled() === true,
    'isThemeSchemaEnabled() defaults to true when only Rank Math is active'
);

$schemaMgr = new SchemaManager();
hrm_assert(
    $schemaMgr->suppressRankMathJsonLd(['@graph' => [['@type' => 'WebSite']]]) === [],
    'suppressRankMathJsonLd() returns [] when theme schema is enabled'
);

// Filter override disables theme schema and restores Rank Math output
add_filter('erfansanat_enable_schema', static fn(): bool => false, 10, 1);
SchemaManager::resetSchemaEnabledCache();
$sampleGraph = ['@graph' => [['@type' => 'WebSite']]];
hrm_assert(
    SchemaManager::isThemeSchemaEnabled() === false
        && $schemaMgr->suppressRankMathJsonLd($sampleGraph) === $sampleGraph,
    'erfansanat_enable_schema filter can disable theme schema and pass through Rank Math JSON-LD'
);
unset($GLOBALS['__es_filters']['erfansanat_enable_schema']);
SchemaManager::resetSchemaEnabledCache();

// es_is_on('schema_enable') false disables theme schema
$prevOpt = $GLOBALS['__es_options']['schema_enable'] ?? null;
$GLOBALS['__es_options']['schema_enable'] = '0';
SchemaManager::resetSchemaEnabledCache();
if (function_exists('es_is_on') && !es_is_on('schema_enable', true)) {
    hrm_assert(
        SchemaManager::isThemeSchemaEnabled() === false,
        'isThemeSchemaEnabled() returns false when schema_enable option is off'
    );
}
if ($prevOpt === null) {
    unset($GLOBALS['__es_options']['schema_enable']);
} else {
    $GLOBALS['__es_options']['schema_enable'] = $prevOpt;
}
SchemaManager::resetSchemaEnabledCache();

// ---------------------------------------------------------------------------
// 6. isCurrentRequestNoindex() NEVER bypasses MetaManager::isNoindexRequest()
// ---------------------------------------------------------------------------
$prevOrderby = $_GET['orderby'] ?? null;
$_GET['orderby'] = 'price';
$GLOBALS['__es_post_meta'][552]['rank_math_robots'] = ['index', 'follow'];
hrm_assert(
    MetaManager::isNoindexRequest() === true && SchemaManager::isCurrentRequestNoindex() === true,
    'isCurrentRequestNoindex() never lets Rank Math index override MetaManager::isNoindexRequest()'
);
if ($prevOrderby === null) {
    unset($_GET['orderby']);
} else {
    $_GET['orderby'] = $prevOrderby;
}

// ---------------------------------------------------------------------------
// 7. SeoOverrides::rawValue() prepends Rank Math meta when RANK_MATH_VERSION is defined
// ---------------------------------------------------------------------------
$GLOBALS['__es_post_meta'][553][SeoOverrides::META_TITLE] = 'عنوان قالب';
$GLOBALS['__es_post_meta'][553]['rank_math_title']        = 'عنوان رنک مث';
hrm_assert(
    SeoOverrides::rawValue('title', 'post', 553) === 'عنوان رنک مث',
    'rawValue() prefers rank_math_title when RANK_MATH_VERSION is defined'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
