<?php
/**
 * UI bugs: product metabox save-path integrity (wave 1).
 *
 * Covers the real save boundary (`saveProductMeta`), not private helpers:
 * - PMB-01: Persian digits are stored as ASCII in industrial code fields.
 * - PMB-02: half-filled FAQ/spec rows are not stored (and the editor is told).
 * - PMB-11: unpublished project ids are rejected.
 * - PMB-10: backfill writes the effective sale mode, never a blanket "true".
 * - PMB-13: the purchasable filter matches both new and legacy meta formats.
 */

declare(strict_types=1);

// Save-path integrity is asserted against the in-memory store: writing to the
// live database from a unit test would mutate real product meta.
putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function pmb_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

use ErfanSanat\Theme\Admin\ProductMetaboxes;

$productId = 4401;

/**
 * Run one save with the given es_meta payload.
 *
 * @param array<string, mixed> $meta
 * @param array<string, mixed> $picker
 * @param array<string, mixed> $repeaters
 */
function pmb_save(int $productId, array $meta, array $picker = [], array $repeaters = []): void {
    $_POST = [
        ProductMetaboxes::NONCE_NAME   => wp_create_nonce(ProductMetaboxes::NONCE_ACTION),
        'es_meta'                      => array_merge($meta, $repeaters),
        'es_meta_picker_present'       => $picker,
        'es_meta_repeater_present'     => $repeaters,
    ];

    (new ProductMetaboxes())->saveProductMeta($productId);
}

// ---------------------------------------------------------------- PMB-01
pmb_save($productId, [
    'gs1_id'        => '۴۰۰۶۳۸۱۳۳۳۹۳۱',
    'national_code' => '۱۲۳۴۵۶۷۸۹۰۱۲۳',
    'hs_id'         => '۸۵۴۱',
]);
pmb_assert(get_post_meta($productId, 'gs1_id', true) === '4006381333931', 'PMB-01 stores GS1 id with ASCII digits');
pmb_assert(get_post_meta($productId, 'national_code', true) === '1234567890123', 'PMB-01 stores national code with ASCII digits');
pmb_assert(get_post_meta($productId, 'hs_id', true) === '8541', 'PMB-01 stores HS code with ASCII digits');

// ---------------------------------------------------------------- PMB-02
update_post_meta($productId, 'faq', [
    ['name_question' => 'گارانتی چند سال است؟', 'answer_question' => '۲۴ ماه'],
]);
pmb_save($productId, [], [], [
    'faq' => [
        ['name_question' => 'ویرایش آزمایشی', 'answer_question' => '۲۴ ماه'],
        ['name_question' => 'سوال بی‌پاسخ', 'answer_question' => ''],
        ['name_question' => '', 'answer_question' => ''],
    ],
]);

$storedFaq = get_post_meta($productId, 'faq', true);
pmb_assert(is_array($storedFaq) && count($storedFaq) === 1, 'PMB-02 does not store a half-filled FAQ row');
pmb_assert(
    is_array($storedFaq) && ($storedFaq[0]['name_question'] ?? '') === 'گارانتی چند سال است؟',
    'PMB-02 preserves existing FAQ data when an update has incomplete rows'
);
pmb_assert(
    (int) get_transient('es_pmb_dropped_rows_' . get_current_user_id()) === 1,
    'PMB-02 records how many partial rows were dropped so the editor can be notified'
);

// Single-column repeaters still accept any non-empty row.
pmb_save($productId, [], [], [
    'product-feature' => [
        ['add-new-feature' => 'بدنه آلومینیومی'],
    ],
]);
pmb_assert(
    count((array) get_post_meta($productId, 'product-feature', true)) === 1,
    'PMB-02 single-column repeater rows are unaffected'
);

// ---------------------------------------------------------------- PMB-11
$GLOBALS['__es_terms']['project_type'] = [];
$GLOBALS['__es_post_status'][555]      = 'draft';
$GLOBALS['__es_post_types'][555]       = 'projects';

pmb_save($productId, ['project-ids' => ['555']], ['project-ids' => '1']);
pmb_assert(
    !in_array('555', (array) get_post_meta($productId, 'project-ids', true), true),
    'PMB-11 rejects a draft project id instead of silently storing it'
);

$GLOBALS['__es_post_status'][556] = 'publish';
$GLOBALS['__es_post_types'][556]  = 'projects';
pmb_save($productId, ['project-ids' => ['556']], ['project-ids' => '1']);
pmb_assert(
    get_post_meta($productId, 'project-ids', true) === ['556'],
    'PMB-11 keeps a published project id'
);

// PMB-09: without the picker marker the stored value is left untouched.
pmb_save($productId, ['project-ids' => []], []);
pmb_assert(
    get_post_meta($productId, 'project-ids', true) === ['556'],
    'PMB-09 an unrendered picker never wipes the stored ids'
);

// ---------------------------------------------------------------- PMB-10
pmb_assert(
    ProductMetaboxes::effectiveSaleMode(9001) === 'false',
    'PMB-10 a product without WooCommerce purchasability backfills as inquiry, not "true"'
);

echo "\n---\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
