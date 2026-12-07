<?php
/**
 * Regression Tests: SubmissionsManager tel: links & inq_status filter preservation.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\SubmissionsManager;

$passCount = 0;
$failCount = 0;

function esSubAssert(bool $cond, string $label, string $detail = ''): void {
    global $passCount, $failCount;
    if ($cond) {
        echo " [PASS] {$label}\n";
        $passCount++;
    } else {
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
        $failCount++;
    }
}

echo "=== SubmissionsManager tel: & inq_status Filter Tests ===\n\n";

$manager    = new SubmissionsManager();
$returnUrlM = new ReflectionMethod(SubmissionsManager::class, 'getActionReturnUrl');
$returnUrlM->setAccessible(true);

// 1. getActionReturnUrl preserves valid return_inq_status for inquiry tab
$_POST = [
    'return_type'       => 'inquiry',
    'return_paged'      => '2',
    'return_inq_status' => 'quoted',
];
$urlQuoted = (string) $returnUrlM->invoke($manager, 'updated');
esSubAssert(
    str_contains($urlQuoted, 'type=inquiry')
    && str_contains($urlQuoted, 'paged=2')
    && str_contains($urlQuoted, 'inq_status=quoted'),
    'getActionReturnUrl preserves return_inq_status=quoted on inquiry tab',
    "Got: {$urlQuoted}"
);

// 2. getActionReturnUrl drops invalid return_inq_status
$_POST = [
    'return_type'       => 'inquiry',
    'return_paged'      => '1',
    'return_inq_status' => 'bogus_status',
];
$urlBogus = (string) $returnUrlM->invoke($manager, 'updated');
esSubAssert(
    !str_contains($urlBogus, 'inq_status='),
    'getActionReturnUrl ignores unknown inq_status values',
    "Got: {$urlBogus}"
);

// 3. getActionReturnUrl drops return_inq_status on non-inquiry tabs
$_POST = [
    'return_type'       => 'contact',
    'return_inq_status' => 'quoted',
];
$urlContact = (string) $returnUrlM->invoke($manager, 'deleted');
esSubAssert(
    str_contains($urlContact, 'type=contact') && !str_contains($urlContact, 'inq_status='),
    'getActionReturnUrl omits inq_status on non-inquiry tabs',
    "Got: {$urlContact}"
);
$_POST = [];

// 4. Shared meta_query builder filters inquiry CSV & table consistently by inq_status
$hasMetaHelper = method_exists($manager, 'buildSubmissionsMetaQuery');
esSubAssert($hasMetaHelper, 'SubmissionsManager::buildSubmissionsMetaQuery exists');
if ($hasMetaHelper) {
    $mqMethod = new ReflectionMethod(SubmissionsManager::class, 'buildSubmissionsMetaQuery');
    $mqMethod->setAccessible(true);
    $mq = $mqMethod->invoke($manager, 'inquiry', 'in_progress');
    $hasFormFilter = false;
    $hasInqFilter  = false;
    foreach ($mq as $clause) {
        if (is_array($clause) && ($clause['key'] ?? '') === '_es_form_type' && ($clause['value'] ?? '') === 'inquiry') {
            $hasFormFilter = true;
        }
        if (is_array($clause) && ($clause['key'] ?? '') === '_es_inquiry_status' && ($clause['value'] ?? '') === 'in_progress') {
            $hasInqFilter = true;
        }
    }
    esSubAssert(
        ($mq['relation'] ?? '') === 'AND' && $hasFormFilter && $hasInqFilter,
        'buildSubmissionsMetaQuery combines _es_form_type and _es_inquiry_status with AND'
    );
}

// 5. Inspect SubmissionsManager source for template/CSV/JS fixes
$src = file_get_contents(dirname(__DIR__) . '/inc/Admin/SubmissionsManager.php') ?: '';

esSubAssert(
    str_contains($src, '$phoneClean !== \'\'') && !str_contains($src, '<a href="tel:<?php echo esc_attr(function_exists(\'es_clean_phone\')'),
    'Admin table cell guards against empty tel: href when phone has no digits'
);

esSubAssert(
    str_contains($src, 'return_inq_status') && str_contains($src, "'&inq_status='"),
    'Row action forms and CSV export URL preserve inq_status'
);

esSubAssert(
    str_contains($src, '[۰-۹]') || str_contains($src, '\\u06f0'),
    'JS modal normalizes Persian digits before stripping non-tel characters'
);

esSubAssert(
    !str_contains($src, "phoneEl.href = payload.phone ? ('tel:' + payload.phone.replace(/[^0-9+]/g, '')) : '#'"),
    'JS modal no longer emits broken tel: href for dash or Persian digits'
);

echo "\nTotal Passed: {$passCount}, Failed: {$failCount}\n";
exit($failCount === 0 ? 0 : 1);
