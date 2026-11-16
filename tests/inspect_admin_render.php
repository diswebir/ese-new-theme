<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$themeOptions = new \ErfanSanat\Theme\Admin\ThemeOptions();

ob_start();
$themeOptions->renderDashboardView();
$out = ob_get_clean();

$pos = strpos($out, 'es-segmented-bar');
if ($pos !== false) {
    echo substr($out, $pos - 100, 1500);
} else {
    echo "Not found";
}
