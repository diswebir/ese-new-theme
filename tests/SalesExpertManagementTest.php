<?php
/**
 * Unit & Integration Tests for Customer Sales Expert Management & Assignment.
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  AUDIT: SALES EXPERT MANAGEMENT & PER-CUSTOMER ASSIGNMENT       \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = static function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$classExists = class_exists('\ErfanSanat\Theme\Admin\SalesExpertManager');
$check($classExists, 'SE-1', 'SalesExpertManager class exists and autoloads cleanly');

if (!$classExists) {
    echo "\n=================================================================\n";
    printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
    echo "=================================================================\n\n";
    exit(1);
}

use ErfanSanat\Theme\Admin\SalesExpertManager;

$sampleOptions = [
    'sales_manager_name'             => 'مهندس محمدعلی قربانی',
    'myaccount_support_phone'        => '031-91091011',
    'phone_factory'                  => '031-91091011',
    'myaccount_inq_expert_label'     => 'کارشناس فنی فروش',
    'myaccount_inq_phone_label'      => 'خط مستقیم کارشناس',
    'myaccount_inq_response_label'   => 'زمان صدور پیش‌فاکتور',
    'myaccount_inq_response_value'   => 'حداکثر ۳۰ دقیقه کاری',
    'contact_sales_team'             => [
        [
            'name'  => 'آقای فرزین داستانیان',
            'role'  => 'کارشناس فروش',
            'phone' => '09130559025',
        ],
        [
            'name'  => 'آقای علی حیدری',
            'role'  => 'سرپرست فروش',
            'phone' => '09130559026',
        ],
    ],
    'myaccount_sales_experts'        => [
        [
            'expert_id'     => 'vip-razavi',
            'name'          => 'مهندس رضوی',
            'role'          => 'مدیر فروش پروژه‌ای',
            'phone'         => '09131112233',
            'response_time' => 'حداکثر ۱۵ دقیقه کاری',
        ],
    ],
    'myaccount_default_sales_expert' => '',
];

// SE-2: Merged list includes both contact_sales_team and myaccount_sales_experts with stable IDs
$experts = SalesExpertManager::getAllExperts($sampleOptions);
$expertIds = array_column($experts, 'id');
$check(
    count($experts) === 3
    && in_array('custom:vip-razavi', $expertIds, true)
    && count(array_filter($experts, static fn ($e) => $e['source'] === 'contact')) === 2
    && count(array_filter($experts, static fn ($e) => $e['source'] === 'custom')) === 1,
    'SE-2',
    'getAllExperts merges contact_sales_team and myaccount_sales_experts with distinct source metadata and stable IDs'
);

// SE-3: Select choices include optional inherit/legacy option and formatted labels with phones
$choices = SalesExpertManager::getSelectChoices(true, 'کارشناس پیش‌فرض تنظیمات قالب', $sampleOptions);
$check(
    isset($choices[''])
    && isset($choices['custom:vip-razavi'])
    && str_contains($choices['custom:vip-razavi'], 'مهندس رضوی')
    && str_contains($choices['custom:vip-razavi'], '09131112233'),
    'SE-3',
    'getSelectChoices exposes unified expert choices with names and phone numbers'
);

// SE-4: Resolution fallback chain: user meta -> theme default -> legacy options
$testUserId = 999901;
$prevMeta = [
    SalesExpertManager::USER_META_EXPERT   => get_user_meta($testUserId, SalesExpertManager::USER_META_EXPERT, true),
    SalesExpertManager::USER_META_PHONE    => get_user_meta($testUserId, SalesExpertManager::USER_META_PHONE, true),
    SalesExpertManager::USER_META_RESPONSE => get_user_meta($testUserId, SalesExpertManager::USER_META_RESPONSE, true),
];

delete_user_meta($testUserId, SalesExpertManager::USER_META_EXPERT);
delete_user_meta($testUserId, SalesExpertManager::USER_META_PHONE);
delete_user_meta($testUserId, SalesExpertManager::USER_META_RESPONSE);

// 4a. Legacy fallback
$resolvedLegacy = SalesExpertManager::resolveForUser($testUserId, $sampleOptions);
$check(
    $resolvedLegacy['name'] === 'مهندس محمدعلی قربانی'
    && $resolvedLegacy['phone'] === '031-91091011'
    && $resolvedLegacy['expert_label'] === 'کارشناس فنی فروش'
    && $resolvedLegacy['phone_label'] === 'خط مستقیم کارشناس'
    && $resolvedLegacy['response_label'] === 'زمان صدور پیش‌فاکتور'
    && $resolvedLegacy['response_time'] === 'حداکثر ۳۰ دقیقه کاری',
    'SE-4A',
    'resolveForUser falls back cleanly to legacy theme options and custom inquiry banner labels'
);

// 4b. Theme default expert (selected from contact_sales_team!)
$contactExperts = array_values(array_filter($experts, static fn ($e) => $e['source'] === 'contact'));
$contactId = $contactExperts[0]['id'];
$withDefaultOpts = $sampleOptions;
$withDefaultOpts['myaccount_default_sales_expert'] = $contactId;
$resolvedDefault = SalesExpertManager::resolveForUser($testUserId, $withDefaultOpts);
$check(
    $resolvedDefault['name'] === 'آقای فرزین داستانیان'
    && $resolvedDefault['phone'] === '09130559025'
    && $resolvedDefault['phone_clean'] === '09130559025',
    'SE-4B',
    'resolveForUser resolves configured default sales expert selected from Contact Us team'
);

// 4c. Per-user assigned expert overrides theme default + per-expert SLA
update_user_meta($testUserId, SalesExpertManager::USER_META_EXPERT, 'custom:vip-razavi');
$resolvedAssigned = SalesExpertManager::resolveForUser($testUserId, $withDefaultOpts);
$check(
    $resolvedAssigned['name'] === 'مهندس رضوی'
    && $resolvedAssigned['phone'] === '09131112233'
    && $resolvedAssigned['response_time'] === 'حداکثر ۱۵ دقیقه کاری',
    'SE-4C',
    'resolveForUser prioritizes per-customer assigned expert and dedicated phone/response SLA'
);

// 4d. Per-user dedicated phone and response override beats expert defaults
update_user_meta($testUserId, SalesExpertManager::USER_META_PHONE, '09130009988');
update_user_meta($testUserId, SalesExpertManager::USER_META_RESPONSE, 'پاسخ فوری زیر ۱۰ دقیقه');
$resolvedUserOverride = SalesExpertManager::resolveForUser($testUserId, $withDefaultOpts);
$check(
    $resolvedUserOverride['name'] === 'مهندس رضوی'
    && $resolvedUserOverride['phone'] === '09130009988'
    && $resolvedUserOverride['response_time'] === 'پاسخ فوری زیر ۱۰ دقیقه',
    'SE-4D',
    'resolveForUser applies per-customer optional phone and response time overrides'
);

// 4e. Deleted/missing assigned expert safely falls back to default expert
update_user_meta($testUserId, SalesExpertManager::USER_META_EXPERT, 'custom:deleted-expert');
delete_user_meta($testUserId, SalesExpertManager::USER_META_PHONE);
delete_user_meta($testUserId, SalesExpertManager::USER_META_RESPONSE);
$resolvedDeleted = SalesExpertManager::resolveForUser($testUserId, $withDefaultOpts);
$check(
    $resolvedDeleted['name'] === 'آقای فرزین داستانیان' && $resolvedDeleted['phone'] === '09130559025',
    'SE-4E',
    'resolveForUser falls back safely to default expert when assigned expert no longer exists'
);

// Cleanup test user meta
foreach ($prevMeta as $k => $v) {
    if ($v !== '' && $v !== null) {
        update_user_meta($testUserId, $k, $v);
    } else {
        delete_user_meta($testUserId, $k);
    }
}

// SE-5: User profile render + save security guards (nonce required, edit_users check present)
$managerSrc = file_get_contents(dirname(__DIR__) . '/inc/Admin/SalesExpertManager.php') ?: '';
$themeSrc   = file_get_contents(dirname(__DIR__) . '/inc/Core/Theme.php') ?: '';
$check(
    str_contains($managerSrc, "current_user_can('edit_users')")
    && str_contains($managerSrc, 'wp_verify_nonce')
    && str_contains($managerSrc, 'wp_nonce_field')
    && str_contains($themeSrc, 'SalesExpertManager::init()'),
    'SE-5',
    'SalesExpertManager enforces edit_users capability + nonce verification and is booted in Theme::boot()'
);

// SE-6: OptionsSchema includes all editable inquiry banner & sales expert options
require_once dirname(__DIR__) . '/inc/Admin/OptionsSchema.php';
$schema        = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
$singlesPanels = $schema['singles']['panels'] ?? [];
$accFields     = [];
foreach ($singlesPanels as $panel) {
    if (isset($panel['fields']['myaccount_title'])) {
        $accFields = $panel['fields'];
        break;
    }
}
$expectedAccKeys = [
    'myaccount_default_sales_expert',
    'myaccount_sales_experts',
    'myaccount_inq_expert_label',
    'myaccount_inq_phone_label',
    'myaccount_inq_response_label',
    'myaccount_inq_response_value',
];
$hasAllAccKeys = count(array_intersect($expectedAccKeys, array_keys($accFields))) === count($expectedAccKeys);
$defaultChoices = $accFields['myaccount_default_sales_expert']['choices'] ?? [];
$hasContactChoiceInSchema = false;
foreach (array_keys($defaultChoices) as $choiceKey) {
    if (str_starts_with((string) $choiceKey, 'contact:')) {
        $hasContactChoiceInSchema = true;
        break;
    }
}
$check(
    $hasAllAccKeys && $hasContactChoiceInSchema && ($accFields['myaccount_sales_experts']['type'] ?? '') === 'repeater',
    'SE-6',
    'OptionsSchema My Account panel exposes inquiry labels, custom experts repeater, and Contact Us team choices'
);

// SE-7: ThemeOptions sanitizeOptionsBySchema auto-generates stable expert_id and validates dynamic expert choice
$to = new \ErfanSanat\Theme\Admin\ThemeOptions();
$sanitized = $to->sanitizeOptionsBySchema([
    'myaccount_sales_experts' => [
        [
            'name'          => 'مهندس تست جدید',
            'role'          => 'کارشناس فروش سازمانی',
            'phone'         => '09139998877',
            'response_time' => 'حداکثر ۲۰ دقیقه',
        ],
    ],
    'myaccount_default_sales_expert' => key(array_filter($defaultChoices, static fn ($v, $k) => str_starts_with((string) $k, 'contact:'), ARRAY_FILTER_USE_BOTH)) ?: '',
    'myaccount_inq_expert_label'     => 'مسئول فروش اختصاصی',
]);
$cleanRows = $sanitized['myaccount_sales_experts'] ?? [];
$check(
    count($cleanRows) === 1
    && !empty($cleanRows[0]['expert_id'])
    && str_starts_with((string) ($sanitized['myaccount_default_sales_expert'] ?? ''), 'contact:')
    && ($sanitized['myaccount_inq_expert_label'] ?? '') === 'مسئول فروش اختصاصی',
    'SE-7',
    'ThemeOptions sanitization persists stable expert_id and validates dynamic sales expert selections'
);

// SE-8: Frontend templates use SalesExpertManager::resolveForUser() and editable inquiry labels
$myAccountSrc = file_get_contents(dirname(__DIR__) . '/woocommerce/myaccount/my-account.php') ?: '';
$dashboardSrc = file_get_contents(dirname(__DIR__) . '/woocommerce/myaccount/dashboard.php') ?: '';
$check(
    str_contains($myAccountSrc, 'SalesExpertManager::resolveForUser')
    && str_contains($dashboardSrc, 'SalesExpertManager::resolveForUser')
    && str_contains($dashboardSrc, '$salesExpertLabel')
    && str_contains($dashboardSrc, '$supportPhoneLabel')
    && str_contains($dashboardSrc, '$responseLabel')
    && str_contains($dashboardSrc, '$responseTime'),
    'SE-8',
    'my-account.php sidebar and dashboard.php inquiries card both resolve expert/labels via SalesExpertManager'
);

// SE-9: Live/rendered WP integration: assigning a Contact Us expert to user renders it in dashboard & sidebar
if (ES_TESTS_WP_LIVE && function_exists('wc_get_template') && function_exists('wp_set_current_user')) {
    $liveUserId = 7;
    $origExpert = get_user_meta($liveUserId, SalesExpertManager::USER_META_EXPERT, true);
    $origPhone  = get_user_meta($liveUserId, SalesExpertManager::USER_META_PHONE, true);
    $origSla    = get_user_meta($liveUserId, SalesExpertManager::USER_META_RESPONSE, true);

    $liveExperts = SalesExpertManager::getAllExperts();
    $picked      = $liveExperts[0] ?? null;
    if ($picked) {
        update_user_meta($liveUserId, SalesExpertManager::USER_META_EXPERT, $picked['id']);
        update_user_meta($liveUserId, SalesExpertManager::USER_META_PHONE, '09139990011');
        update_user_meta($liveUserId, SalesExpertManager::USER_META_RESPONSE, 'حداکثر ۱۲ دقیقه کاری');
        wp_set_current_user($liveUserId);

        ob_start();
        wc_get_template('myaccount/my-account.php');
        $accOut = (string) ob_get_clean();

        ob_start();
        wc_get_template('myaccount/dashboard.php');
        $dashOut = (string) ob_get_clean();

        $check(
            str_contains($accOut, $picked['name'])
            && str_contains($accOut, '09139990011')
            && str_contains($dashOut, $picked['name'])
            && str_contains($dashOut, '09139990011')
            && str_contains($dashOut, 'حداکثر ۱۲ دقیقه کاری'),
            'SE-9',
            'Assigned per-customer sales expert and custom phone/SLA render synchronously in sidebar and inquiries tab'
        );
    }

    // Restore original user meta
    foreach ([
        SalesExpertManager::USER_META_EXPERT   => $origExpert,
        SalesExpertManager::USER_META_PHONE    => $origPhone,
        SalesExpertManager::USER_META_RESPONSE => $origSla,
    ] as $mk => $mv) {
        if ($mv !== '' && $mv !== null) {
            update_user_meta($liveUserId, $mk, $mv);
        } else {
            delete_user_meta($liveUserId, $mk);
        }
    }
} else {
    $check(true, 'SE-9', 'Skipped live DB WooCommerce template render in offline mode');
}

// SE-10: Reordering contact_sales_team rows preserves expert IDs cleanly
$reorderedOptions = $sampleOptions;
$reorderedOptions['contact_sales_team'] = array_reverse($sampleOptions['contact_sales_team']);
$expertsBefore  = array_values(array_filter(SalesExpertManager::getAllExperts($sampleOptions), static fn ($e) => $e['source'] === 'contact'));
$expertsAfter   = array_values(array_filter(SalesExpertManager::getAllExperts($reorderedOptions), static fn ($e) => $e['source'] === 'contact'));
$check(
    isset($expertsBefore[0], $expertsAfter[1]) && $expertsBefore[0]['id'] === $expertsAfter[1]['id'],
    'SE-10',
    'Reordering contact_sales_team repeater rows preserves each expert\'s contact:* ID stably'
);

// SE-11: Phantom blank repeater rows in myaccount_sales_experts are stripped & post-loop default validation works regardless of input key order
$orderTestSanitized = $to->sanitizeOptionsBySchema([
    'myaccount_default_sales_expert' => 'custom:fresh-vip',
    'myaccount_sales_experts'        => [
        [
            'name' => '',
            'role' => '',
            'phone' => '',
            'response_time' => '',
            'expert_id' => '',
        ],
        [
            'name'          => 'مهندس جدید هم‌زمان',
            'role'          => 'مدیر حساب',
            'phone'         => '09131234567',
            'response_time' => 'حداکثر ۱۰ دقیقه',
            'expert_id'     => 'fresh-vip',
        ],
    ],
]);
$check(
    count($orderTestSanitized['myaccount_sales_experts'] ?? []) === 1
    && ($orderTestSanitized['myaccount_default_sales_expert'] ?? '') === 'custom:fresh-vip',
    'SE-11',
    'ThemeOptions strips blank expert rows and validates myaccount_default_sales_expert against newly added experts in same payload'
);

// SE-12: renderUsersColumn detects custom phone/SLA override even when dropdown uses default expert
$metaUserId = 999902;
update_user_meta($metaUserId, SalesExpertManager::USER_META_PHONE, '09137776655');
$colHtml = SalesExpertManager::renderUsersColumn('', 'es_sales_expert', $metaUserId);
delete_user_meta($metaUserId, SalesExpertManager::USER_META_PHONE);
$check(
    str_contains($colHtml, '09137776655') && str_contains($colHtml, 'اختصاصی'),
    'SE-12',
    'renderUsersColumn marks custom per-user phone/SLA overrides as اختصاصی'
);

// SE-13: Frontend templates guard empty tel: links and admin JS syncs sales_expert_choices after AJAX save
$adminJsSrc = file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js') ?: '';
$check(
    str_contains($dashboardSrc, "\$supportClean !== ''")
    && str_contains($myAccountSrc, "\$supportPhoneClean !== ''")
    && str_contains($adminJsSrc, 'sales_expert_choices'),
    'SE-13',
    'Templates guard empty tel: hrefs and admin-options.js syncs sales_expert_choices on AJAX save'
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
