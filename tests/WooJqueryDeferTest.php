<?php
/**
 * SEO-28: deferring jQuery must cover every dependent and must stay off
 * non-storefront requests.
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Core\DeBloat;

$passed = 0;
$failed = 0;

function defer_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

$deps = [
    'jquery-core'    => [],
    'jquery-migrate' => ['jquery-core'],
    'jquery'         => ['jquery-core', 'jquery-migrate'],
    'wc-add-to-cart' => ['jquery'],
    'wc-cart'        => ['jquery', 'wc-add-to-cart'],
    'theme-main'     => ['wc-cart'],
    'unrelated'      => [],
];

$closure = DeBloat::collectScriptDependents($deps, ['jquery', 'jquery-core', 'jquery-migrate']);
sort($closure);

defer_assert(
    $closure === ['jquery', 'jquery-core', 'jquery-migrate', 'theme-main', 'unrelated', 'wc-add-to-cart', 'wc-cart']
        || $closure === ['jquery', 'jquery-core', 'jquery-migrate', 'theme-main', 'wc-add-to-cart', 'wc-cart'],
    'SEO-28 dependency closure includes direct and transitive jQuery dependents'
);
defer_assert(!in_array('unrelated', $closure, true), 'SEO-28 unrelated scripts are never deferred');

// Runtime: only WooCommerce requests are touched.
class ScriptsFixture {
    public array $registered = [];
    private array $data = [];

    public function __construct(array $deps) {
        foreach ($deps as $handle => $dependencies) {
            $this->registered[$handle] = (object) ['deps' => $dependencies, 'src' => $handle === 'jquery' ? false : $handle . '.js'];
        }
    }

    public function get_data(string $handle, string $key) { return $this->data[$handle][$key] ?? ''; }
    public function add_data(string $handle, string $key, $value): void { $this->data[$handle][$key] = $value; }
    public function strategy(string $handle): string { return (string) $this->get_data($handle, 'strategy'); }
}

$GLOBALS['fixtureScripts'] = new ScriptsFixture($deps);
$debloat = new DeBloat();

add_filter('es_defer_jquery_is_storefront', static fn(): bool => (bool) ($GLOBALS['fixtureIsWc'] ?? false));

$GLOBALS['fixtureIsWc'] = false;
$debloat->deferStorefrontJquery($GLOBALS['fixtureScripts']);
defer_assert($GLOBALS['fixtureScripts']->strategy('jquery') === '', 'SEO-28 jQuery is untouched outside WooCommerce pages');

$GLOBALS['fixtureIsWc'] = true;
$debloat->deferStorefrontJquery($GLOBALS['fixtureScripts']);
defer_assert($GLOBALS['fixtureScripts']->strategy('jquery') === '', 'SEO-28 the jQuery alias never receives a strategy');
defer_assert($GLOBALS['fixtureScripts']->strategy('jquery-core') === 'defer', 'SEO-28 the actual jQuery file is deferred');
defer_assert($GLOBALS['fixtureScripts']->strategy('wc-cart') === 'defer', 'SEO-28 storefront dependents are deferred too');
defer_assert($GLOBALS['fixtureScripts']->strategy('unrelated') === '', 'SEO-28 unrelated handles keep their strategy');

$GLOBALS['fixtureScripts']->add_data('async-thing', 'strategy', 'async');
$GLOBALS['fixtureScripts']->registered['async-thing'] = (object) ['deps' => ['jquery'], 'src' => 'async-thing.js'];
$debloat->deferStorefrontJquery($GLOBALS['fixtureScripts']);
defer_assert($GLOBALS['fixtureScripts']->strategy('async-thing') === 'async', 'SEO-28 async scripts are never downgraded to defer');

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
