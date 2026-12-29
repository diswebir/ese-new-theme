<?php
/**
 * Issue #26 (FE-17 follow-up): Persian strings kept in PHP variables and arrays
 * (labels, option defaults, menu/filter arrays) in template-parts/, woocommerce/
 * and inc/ go through gettext with the 'erfansanat' text domain.
 *
 * Rules and exclusions live in tests/i18n-scanner.php; the explicit allow-list
 * below is for literals that are data or logic, not UI text.
 */

declare(strict_types=1);
require_once __DIR__ . '/i18n-scanner.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;

function i18nlit_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

/** relative path => exact literal tokens (quotes included) that stay raw on purpose. */
$allow = [
    // Matched against the stored option value to hide the old default copy.
    'woocommerce/myaccount/my-account.php' => ["'پیگیری برخط سفارشات، پیش‌فاکتورها، استعلام‌های فنی و اسناد مهندسی'"],
    // Term names/slugs matched against existing DB terms when repairing legacy menus and terms.
    'inc/Admin/SiteBugFixer.php' => [
        "'نورپردازی میدان'",
        "'تونل نوری'",
        "'درخت نوری'",
        "'توپ نورانی | گوی نورانی'",
        "'نورپردازی پل'",
        "'نورپردازی ساختمان'",
        "'نورپردازی شهری'",
        "'المان های نورانی'",
        "'نورپردازی خیابان'",
        "'اصفهان'",
        "'اهواز'",
        "'قم'",
        "'کرمان'",
        "'تهران'",
        "'البرز'",
        "'مشهد'",
        "'بیرجند'",
        "'عراق'",
        "'خورسند'",
        "'ریسه بلوطی LED'",
        "'ریسه LED انگشتی'",
        "'لینیرلایت و والواشر'",
        "'المان های نوری حجمی'",
        "'لوستر نوری'",
        "'ریسه ال ای دی مدل سوزنی'",
        "'ریسه فندقی'",
        "'ریسه لامپ ستاره ای'",
        "'ریسه پوینت لایت پیکسل'",
        "'پوینت لایت پیکسل LED'",
        "'باکس کنترل هوشمند نورپردازی'",
        "'لامپ LED'",
    ],
    // Arabic→Persian character normalisation and آ/ا search variants.
    'inc/Ajax/SearchHandler.php' => [
        "'ی'",
        "'ک'",
        "'ه'",
        "'ا'",
        "'و'",
        "'آ'",
    ],
    // Half of the old stored default compared in es_buy_button_text().
    'inc/Helpers.php' => ["'پیش‌فاکتور'"],
];

// Scanner sanity: catches a raw literal, ignores wrapped/key/comparison/logic/slug ones.
$sample = <<<'PHP'
<?php
$a = ['label' => 'برچسب'];
$b = __('ترجمه', 'erfansanat');
$c = ['کلید' => 1];
if ($x === 'مقایسه') {}
$d = str_contains($y, 'جستجو');
$e = self::t('متن');
class K { const C = 'ثابت'; private string $p = 'پیش‌فرض'; public function f($v = 'پارامتر') {} }
$f = in_array($z, ['شهر', 'روستا'], true);
$g = '۱۲۳';
$h = ['title' => 'عنوان', 'url' => 'آدرس', 'slugs' => ['خدمات', 'درباره-ما']];
$i = 'ریسه-بلوطی';
PHP;
$sampleHits = array_map(static fn(array $h): string => $h['literal'], es_i18n_scan_source($sample));
i18nlit_assert($sampleHits === ["'برچسب'", "'عنوان'"], 'scanner flags only the raw labels in the sample (got ' . implode(', ', $sampleHits) . ')');

foreach (['template-parts', 'woocommerce', 'inc'] as $dir) {
    $found = es_i18n_scan($root, [$dir], $allow);
    $count = array_sum(array_map('count', $found));
    $where = [];
    foreach ($found as $file => $hits) {
        $where[] = $file . ':' . $hits[0]['line'] . ' (' . count($hits) . ')';
    }
    i18nlit_assert(
        $count === 0,
        "#26 {$dir}/: no Persian literal outside gettext — {$count} found" . ($where ? ': ' . implode(', ', array_slice($where, 0, 12)) : '')
    );
}

echo "\nI18nPersianLiteralsTest: {$passed} passed, {$failed} FAILED\n";
exit($failed > 0 ? 1 : 0);
