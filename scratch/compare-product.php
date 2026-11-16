<?php
$ref = file_get_contents('C:/laragon/www/erfanpro/product/baloti-string.html');

// Find the main product container
$start = strpos($ref, '<main');
$end = strpos($ref, '</main>');

if ($start !== false && $end !== false) {
    $main = substr($ref, $start, $end - $start + 7);
    echo "Main content length: " . strlen($main) . " bytes\n";
    
    // Check specific components
    $components = [
        'Breadcrumbs' => 'aria-label="مسیر صفحه"',
        'Hero Badges' => 'h-2 w-2 rounded-full',
        'Gallery Lightbox' => 'data-lightbox',
        'Gallery Thumbnails' => 'data-thumb',
        'Before Sale Note' => 'before-sale',
        'Setad / Gov IDs' => 'تدارکات دولتی',
        'Installation Steps' => 'مراحل نصب',
        'Downloadable Files' => 'فایل‌های فنی',
        'Consultation Modal' => 'data-modal',
        'Sticky Add to Cart/Inquiry' => 'fixed bottom',
        'Share / Bookmark' => 'اشتراک',
        'Trust Badges / Guarantees' => 'گارانتی',
    ];
    
    echo "\nComponent presence in reference:\n";
    foreach ($components as $name => $needle) {
        echo "  " . str_pad($name, 30) . ": " . (strpos($main, $needle) !== false ? "FOUND" : "NOT FOUND") . "\n";
    }
}
