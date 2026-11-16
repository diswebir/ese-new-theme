<?php
/**
 * Category Archive & Taxonomy Meta Test.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

require_once __DIR__ . '/../inc/Admin/TaxonomyMetaboxes.php';
use ErfanSanat\Theme\Admin\TaxonomyMetaboxes;

$passed = 0;
$failed = 0;

function assertCondition(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail ? " - {$detail}" : "") . "\n";
    }
}

echo "Running TaxonomyMetaboxes & Category Archive Tests...\n";

// Test 1: decodeMeta method exists on TaxonomyMetaboxes
assertCondition(
    'TaxonomyMetaboxes::decodeMeta method exists',
    method_exists(TaxonomyMetaboxes::class, 'decodeMeta'),
    'method_exists returned false'
);

// Test 2: decodeMeta handles arrays directly
$arrInput = [['name_question' => 'Q1', 'answer_question' => 'A1']];
assertCondition(
    'decodeMeta returns array as-is',
    TaxonomyMetaboxes::decodeMeta($arrInput) === $arrInput
);

// Test 3: decodeMeta handles JSON
$jsonInput = json_encode([['name_question' => 'Q_JSON', 'answer_question' => 'A_JSON']]);
$decodedJson = TaxonomyMetaboxes::decodeMeta($jsonInput);
assertCondition(
    'decodeMeta decodes JSON strings',
    is_array($decodedJson) && isset($decodedJson[0]['name_question']) && $decodedJson[0]['name_question'] === 'Q_JSON'
);

// Test 4: decodeMeta handles serialized PHP strings
$serializedInput = serialize([
    'item-0' => ['name_question' => 'سوال تستی', 'answer_question' => 'پاسخ تستی'],
    'item-1' => ['name_question' => 'سوال دوم', 'answer_question' => 'پاسخ دوم']
]);
$decodedSerialized = TaxonomyMetaboxes::decodeMeta($serializedInput);
assertCondition(
    'decodeMeta decodes serialized PHP arrays',
    is_array($decodedSerialized) && count($decodedSerialized) === 2 && $decodedSerialized['item-0']['name_question'] === 'سوال تستی'
);

// Test 5: decodeMeta handles real db serialized FAQ from wall-washer-inear-light
$realDbFaq = 'a:5:{s:6:"item-0";a:2:{s:13:"name_question";s:111:"تفاوت اصلی والواشر و لینیرلایت در کاربرد و نحوه پخش نور چیست؟";s:15:"answer_question";s:367:" والواشر برای ایجاد پرده نوری یکنواخت و گسترده بر روی سطوح (مانند نما) استفاده می‌شود، در حالی که لینیرلایت خطوط نوری دقیق و افکت‌های حرکتی برنامه‌ریزی‌شده را ایجاد می‌کند و کنترل پیکسل به پیکسل دارد.";}s:6:"item-1";a:2:{s:13:"name_question";s:134:" آیا امکان سفارش والواشر و لینیرلایت در ابعاد و طول‌های سفارشی وجود دارد؟";s:15:"answer_question";s:378:"بله، علاوه بر ابعاد استاندارد (والواشر 50 سانتی‌متر و 1 متر؛ لینیرلایت 0.5 تا 3 متر)، امکان تولید در سایزها و ابعاد سفارشی مشتری نیز فراهم است. والواشرها قابلیت اتصال به یکدیگر برای ایجاد طول‌های دلخواه را دارند.";}s:6:"item-2";a:2:{s:13:"name_question";s:145:" در صورت خرابی یک پیکسل/LED در لینیرلایت، آیا عملکرد کل سیستم دچار اختلال می‌شود؟";s:15:"answer_question";s:309:"خیر. لینیرلایت‌های عرفان صنعت اصفهان مجهز به آی‌سی کنترلر با قابلیت "بکاپ دیتا" هستند که تضمین می‌کند در صورت خرابی یک پیکسل، عملکرد سایر پیکسل‌ها بدون اختلال ادامه یاب";}s:6:"item-3";a:2:{s:13:"name_question";s:132:"این محصولات تا چه حد در برابر آب، گردوغبار و شرایط محیطی سخت مقاوم هستند؟";s:15:"answer_question";s:349:"پاسخ: هر دو محصول والواشر و لینیرلایت دارای گواهینامه استاندارد IP68 هستند که بالاترین سطح مقاومت در برابر نفوذ کامل آب، گردوغبار و ضربه را تضمین می‌کند و برای سخت‌ترین شرایط محیطی مناسب هستند.";}s:6:"item-4";a:2:{s:13:"name_question";s:128:"چگونه می‌توان رنگ‌ها و افکت‌های نوری پویای این محصولات را کنترل کرد؟";s:15:"answer_question";s:314:" این محصولات از LEDهای فول کالر RGB با قابلیت نمایش بیش از 16 میلیون رنگ بهره می‌برند. کنترل تغییر رنگ و اجرای افکت‌های نوری پویا از طریق سیستم‌های کنترل هوشمند امکان‌پذیر است.";}}';

$decodedReal = TaxonomyMetaboxes::decodeMeta($realDbFaq);
assertCondition(
    'decodeMeta parses real category 253 FAQ payload',
    is_array($decodedReal) && count($decodedReal) === 5 && isset($decodedReal['item-0']['name_question'])
);

// Test 6: decodeMeta handles empty or invalid inputs gracefully
assertCondition(
    'decodeMeta handles empty string gracefully',
    TaxonomyMetaboxes::decodeMeta('') === []
);
assertCondition(
    'decodeMeta handles null gracefully',
    TaxonomyMetaboxes::decodeMeta(null) === null
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
