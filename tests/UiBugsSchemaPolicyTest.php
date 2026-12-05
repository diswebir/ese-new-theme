<?php
/**
 * UI bug schema policies that affect machine-readable public output.
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\SEO\SchemaManager;

$schema = (new SchemaManager())->getWebsiteSchema();
$hasSearchAction = isset($schema['potentialAction'])
    && (($schema['potentialAction']['@type'] ?? '') === 'SearchAction');

if ($hasSearchAction) {
    echo "[FAIL] SEO-33: WebSite schema must not emit the retired Google Sitelinks Search Box SearchAction.\n";
    exit(1);
}

echo "[PASS] SEO-33: WebSite schema omits the retired SearchAction.\n";
exit(0);
