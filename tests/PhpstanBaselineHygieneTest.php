<?php
/**
 * Issue #27: the PHPStan baseline must not hide real defects.
 *
 * The baseline may only carry "noise" (type-certainty notes on WP stubs such
 * as isset()/?? on non-nullable properties). Entries whose identifier points
 * at a real bug — hook callbacks registered with the wrong accepted_args,
 * functions called with the wrong argument count/type, unknown classes or
 * methods, WP constants with an API replacement, action callbacks returning
 * values, and unreachable code — must be fixed in the code instead.
 *
 * phpstan itself (vendor/bin/phpstan analyse -c phpstan.neon.dist) is the
 * second half of the gate: once an entry leaves the baseline the analysis
 * must still exit 0.
 */

declare(strict_types=1);

$root     = dirname(__DIR__);
$baseline = (string) file_get_contents($root . '/phpstan-baseline.neon');
$config   = (string) file_get_contents($root . '/phpstan.neon.dist');

$passed = 0;
$failed = 0;

function pbh_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

$forbidden = [
    'phpstanWP.hookCallback.acceptedArgs'      => 'hook callbacks match their $accepted_args',
    'phpstanWP.hookCallback.actionReturnValue' => 'action callbacks return nothing',
    'phpstanWP.wpConstant.fetch'               => 'WP constants use their API helpers',
    'arguments.count'                          => 'functions are called with a valid argument count',
    'argument.type'                            => 'functions receive arguments of the documented type',
    'class.notFound'                           => 'no references to non-existent classes',
    'method.notFound'                          => 'no calls to undefined methods',
    'assign.propertyType'                      => 'typed properties receive values of their declared type',
    'deadCode.unreachable'                     => 'no unreachable statements hidden in the baseline',
];

foreach ($forbidden as $identifier => $label) {
    $count = 0;
    if (preg_match_all('/identifier:\s*' . preg_quote($identifier, '/') . '\s*\n\s*count:\s*(\d+)/', $baseline, $m)) {
        $count = array_sum(array_map('intval', $m[1]));
    }
    pbh_assert($count === 0, "#27 baseline hides no {$identifier} ({$label}) — found {$count}");
}

// Unreachable-after-wp_send_json may only be silenced narrowly (by path), never globally.
pbh_assert(
    !preg_match('/^\s*-\s*identifier:\s*deadCode\.unreachable\s*$/m', $config)
        || (bool) preg_match('/identifier:\s*deadCode\.unreachable\s*\n\s*paths?:/', $config),
    '#27 no global deadCode.unreachable ignore in phpstan.neon.dist'
);

echo "\nPhpstanBaselineHygieneTest: {$passed} passed, {$failed} FAILED\n";
exit($failed > 0 ? 1 : 0);
