<?php
/**
 * Regression Tests for Second Audit Core/Security Bugs (CORE-01 .. CORE-22).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

$assertCore = static function (bool $cond, string $id, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
};

$rootDir = dirname(__DIR__);

// -----------------------------------------------------------------------------
// CORE-01: FormHandler::handleInquirySubmit() enforces auth & city for product_id > 0
// -----------------------------------------------------------------------------
$formHandlerSrc = file_get_contents($rootDir . '/inc/Forms/FormHandler.php') ?: '';
$assertCore(
    str_contains($formHandlerSrc, '$requiresAuthAndCity = ($productId > 0 || $inquirySource === \'product_modal\');')
    && str_contains($formHandlerSrc, 'if ($requiresAuthAndCity && !is_user_logged_in())')
    && str_contains($formHandlerSrc, 'if ($requiresAuthAndCity && empty($city))'),
    'CORE-01',
    'FormHandler::handleInquirySubmit() enforces login and city whenever product_id > 0 or inquiry_source === product_modal'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
