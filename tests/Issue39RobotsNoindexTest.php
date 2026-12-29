<?php
/**
 * Issue #39: robots.txt Disallow vs noindex on shop filter parameters.
 *
 * GOAL 1: filter/sort/search parameter URLs carry noindex,follow and are NOT disallowed in
 *         robots.txt (a Disallow would hide the noindex from crawlers). Fixed by 2497cf7 (SEO-R5).
 * GOAL 2: a malformed (array) filter value such as ?s[]= or ?orderby[]=x is handled
 *         explicitly and stays noindex (a junk duplicate view must never become indexable),
 *         while an empty scalar (?s=) still does not trigger noindex.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\SEO\MetaManager;

$passed = 0;
$failed = 0;

function i39_assert(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) { $passed++; echo " [PASS] {$label}\n"; } else { $failed++; echo " [FAIL] {$label}\n"; }
}

echo "=== Issue #39: robots.txt / noindex on filter parameters ===\n\n";

// GOAL 1: no robots.txt Disallow for noindex parameters.
i39_assert(!method_exists(MetaManager::class, 'filterRobotsTxt'), 'MetaManager has no robots.txt Disallow filter (SEO-R5)');
$src = (string) file_get_contents(dirname(__DIR__) . '/inc/SEO/MetaManager.php');
i39_assert(!str_contains($src, "'robots_txt'") && !str_contains($src, 'Disallow:'), 'MetaManager source registers no robots_txt hook and writes no Disallow line');
$hasRobotsHook = false;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/inc', FilesystemIterator::SKIP_DOTS)) as $f) {
    if ($f->getExtension() === 'php' && str_contains((string) file_get_contents($f->getPathname()), "'robots_txt'")) { $hasRobotsHook = true; }
}
i39_assert(!$hasRobotsHook, 'no theme class hooks robots_txt to Disallow parameter URLs');

// GOAL 2: noindex evaluation per $_GET shape.
$orig = $_GET;
$cases = [
    'no params -> indexable'             => [[], false],
    '?s= (empty scalar) -> indexable'    => [['s' => ''], false],
    '?orderby=price -> noindex'          => [['orderby' => 'price'], true],
    '?s[]= (array) -> noindex'           => [['s' => ['']], true],
    '?orderby[]=x (array) -> noindex'    => [['orderby' => ['x']], true],
    '?filter_color=red (prefix) -> noindex' => [['filter_color' => 'red'], true],
];
foreach ($cases as $label => [$get, $expected]) {
    $_GET = $get;
    $warn = null;
    set_error_handler(static function (int $no, string $msg) use (&$warn): bool { $warn = $msg; return true; });
    $actual = MetaManager::isNoindexRequest();
    restore_error_handler();
    i39_assert($actual === $expected && $warn === null, $label . ($warn !== null ? " (warning: {$warn})" : ''));
}
$_GET = $orig;

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
