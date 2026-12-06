<?php
/** Regression checks for approved archive, schema, and options policies. */

declare(strict_types=1);

class WP_Term {
    public function __construct(public int $term_id, public string $description, public int $count) {}
}

function get_terms($args = []): array {
    return $GLOBALS['fixtureTerms'][$args['taxonomy'] ?? ''] ?? [];
}

function is_tax($tax = '', $term = ''): bool {
    return in_array($GLOBALS['fixtureTaxonomy'] ?? '', (array) $tax, true);
}

function get_queried_object(): ?WP_Term {
    return $GLOBALS['fixtureTerm'] ?? null;
}

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\SEO\MetaManager;
use ErfanSanat\Theme\SEO\SchemaManager;

function assertDecision(bool $condition, string $message): void {
    echo ($condition ? '[PASS] ' : '[FAIL] ') . $message . "\n";
    if (!$condition) {
        exit(1);
    }
}

$meta = new MetaManager();
foreach (['city', 'project_type', 'product_cat'] as $taxonomy) {
    $term = new WP_Term(2, '<p>&nbsp;</p>', 0);
    $GLOBALS['fixtureTaxonomy'] = $taxonomy;
    $GLOBALS['fixtureTerm'] = $term;
    $GLOBALS['fixtureTerms'][$taxonomy] = [$term, new WP_Term(3, '', 1), new WP_Term(4, 'شرح اختصاصی', 0)];
    assertDecision(isset($meta->filterRobots([])['noindex']), $taxonomy . ': empty term is noindex');
    $args = $meta->filterSitemapTermArgs(['hide_empty' => true, 'exclude' => [1]], $taxonomy);
    assertDecision($args['hide_empty'] === false && $args['exclude'] === [1, 2], $taxonomy . ': excludes only the empty term and preserves other exclusions');
    $term->count = 1;
    assertDecision(!isset($meta->filterRobots([])['noindex']), $taxonomy . ': adding a published item restores index eligibility');
    $term->count = 0;
    $term->description = 'شرح اختصاصی';
    assertDecision(!isset($meta->filterRobots([])['noindex']), $taxonomy . ': adding a description restores index eligibility');
    assertDecision($meta->filterSitemapTermArgs([], $taxonomy)['exclude'] === [], $taxonomy . ': eligible term returns to sitemap');
}

$schema = new SchemaManager();
assertDecision(!isset($schema->getOrganizationSchema()['location']), 'No guessed factory coordinates or opening hours are published');
assertDecision(es_is_on('spd_inquiry_modal_enabled', true), 'Product inquiry is enabled by default');
assertDecision(str_contains((string) es_opt('clients_title'), '۶۰'), 'Home client title uses the configured schema default');

update_option('ese_theme_options', [
    'schema_factory_latitude' => '۳۲.۶',
    'schema_factory_longitude' => '۵۱.۷',
    'schema_factory_phone' => '۰۰۹۸۳۱۳۳۸۰۱۰۰۰',
    'schema_factory_hours' => [
        ['day' => 'Saturday', 'opens' => '۰۷:۰۰', 'closes' => '۱۶:۳۰'],
        ['day' => 'Friday', 'opens' => '99:00', 'closes' => '18:00'],
    ],
    'spd_inquiry_modal_enabled' => '0',
    'clients_title' => '',
]);
es_clear_options_cache();
$org = $schema->getOrganizationSchema();
assertDecision(($org['location']['geo']['latitude'] ?? null) === 32.6 && ($org['location']['geo']['longitude'] ?? null) === 51.7, 'Factory coordinates are emitted from saved settings');
assertDecision(($org['contactPoint']['telephone'] ?? '') === '+983133801000', 'Factory phone is normalized to international format');
$hours = $org['location']['openingHoursSpecification'] ?? [];
assertDecision(count($hours) === 1 && $hours[0]['opens'] === '07:00' && $hours[0]['closes'] === '16:30', 'Only valid saved hours are emitted');
assertDecision(!es_is_on('spd_inquiry_modal_enabled', true) && es_opt('clients_title') === '', 'Explicit disabled and empty values are preserved');

$GLOBALS['__es_term_links']['product_cat']['light-tree'] = home_url('/catalog/light-tree/');
ob_start();
include dirname(__DIR__) . '/template-parts/home/section-hero.php';
$hero = (string) ob_get_clean();
assertDecision(!str_contains($hero, '/projects/half-arch-tunnel-alborz/'), 'Unpublished or missing sample project has no hero link');
assertDecision(!str_contains($hero, '/project_type/light-tunnel/'), 'Missing taxonomy gets no dead link');
assertDecision(str_contains($hero, home_url('/catalog/light-tree/')), 'Existing taxonomy uses its actual permalink');
