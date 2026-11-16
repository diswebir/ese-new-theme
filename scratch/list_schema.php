<?php
define('ABSPATH', true);
require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
$schema = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
echo "Total Tabs: " . count($schema) . "\n\n";
foreach ($schema as $k => $t) {
    echo "Tab [{$k}]: {$t['label']} (icon: {$t['icon']})\n";
    foreach ($t['panels'] ?? [] as $pk => $panel) {
        $fieldCount = count($panel['fields'] ?? []);
        echo "   Panel [{$pk}]: {$panel['title']} ({$fieldCount} fields)\n";
    }
}
