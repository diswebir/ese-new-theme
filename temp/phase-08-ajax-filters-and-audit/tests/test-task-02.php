<?php
/**
 * Test Runner for Task 8.2: سیستم مدیریت فرم‌های اختصاصی در ادمین (تماس، استعلام، استخدام چندمرحله‌ای)
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__, 5) . '/');
}

$themeDir = dirname(__DIR__, 3);
echo "[TEST START] Running tests for phase-08 task-02 in {$themeDir}...\n";
$passed = true;
$errors = [];

$formHandlerFile = $themeDir . '/inc/Forms/FormHandler.php';
$submissionsMgrFile = $themeDir . '/inc/Admin/SubmissionsManager.php';

$requiredFiles = [$formHandlerFile, $submissionsMgrFile];

// Check 1: فایل‌ها وجود داشته و بدون خطای نحو باشند
echo "- Checking condition 1 (Files existence and PHP syntax)... ";
$missing = [];
$syntaxErrors = [];

foreach ($requiredFiles as $f) {
    if (!file_exists($f)) {
        $missing[] = basename($f);
    } elseif (pathinfo($f, PATHINFO_EXTENSION) === 'php') {
        $cmd = 'php -l ' . escapeshellarg($f) . ' 2>&1';
        $out = shell_exec($cmd);
        if (!str_contains($out, 'No syntax errors detected')) {
            $syntaxErrors[] = basename($f) . ": {$out}";
        }
    }
}

if (!empty($missing)) {
    $passed = false;
    $errors[] = "Missing files: " . implode(', ', $missing);
    echo "FAIL\n";
} elseif (!empty($syntaxErrors)) {
    $passed = false;
    $errors[] = "Syntax errors: " . implode('; ', $syntaxErrors);
    echo "FAIL\n";
} else {
    echo "OK\n";
}

// Check 2: ثبت امن فرم تماس و استخدام چندمرحله‌ای همراه با آپلود امن فایل
echo "- Checking condition 2 (Form handler actions, file upload and sanitization)... ";
if (file_exists($formHandlerFile)) {
    $handlerContent = file_get_contents($formHandlerFile);
    $hasContactAction     = str_contains($handlerContent, 'es_submit_contact');
    $hasRecruitmentAction = str_contains($handlerContent, 'es_submit_recruitment');
    $hasFileUpload        = str_contains($handlerContent, 'wp_handle_upload');
    $hasSanitize          = str_contains($handlerContent, 'sanitize_text_field');

    if ($hasContactAction && $hasRecruitmentAction && $hasFileUpload && $hasSanitize) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "FormHandler missing required actions (es_submit_contact, es_submit_recruitment), wp_handle_upload, or sanitization.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "FormHandler.php missing.";
    echo "FAIL\n";
}

// Check 3: محافظت با توکن امنیتی Nonce و فیلد مخفی ضداسپم Honeypot و ارسال ایمیل
echo "- Checking condition 3 (Nonce, Honeypot and wp_mail notification)... ";
if (file_exists($formHandlerFile)) {
    $handlerContent = file_get_contents($formHandlerFile);
    $hasNonce    = str_contains($handlerContent, 'wp_verify_nonce') || str_contains($handlerContent, 'check_ajax_referer');
    $hasHoneypot = str_contains($handlerContent, 'hp') || str_contains($handlerContent, 'honeypot');
    $hasMail     = str_contains($handlerContent, 'wp_mail');

    if ($hasNonce && $hasHoneypot && $hasMail) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "FormHandler missing Nonce check, Honeypot verification, or wp_mail notification.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "FormHandler.php missing.";
    echo "FAIL\n";
}

// Check 4: منوی اختصاصی در پیشخوان ادمین برای مشاهده، مدیریت و دانلود رزومه‌ها
echo "- Checking condition 4 (Admin submissions manager menu and UI)... ";
if (file_exists($submissionsMgrFile)) {
    $mgrContent = file_get_contents($submissionsMgrFile);
    $hasMenuPage     = str_contains($mgrContent, 'add_menu_page');
    $hasListOrRender = str_contains($mgrContent, 'render') || str_contains($mgrContent, 'Submissions');
    $hasDownload     = str_contains($mgrContent, 'resume') || str_contains($mgrContent, 'download');

    if ($hasMenuPage && $hasListOrRender && $hasDownload) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "SubmissionsManager missing add_menu_page, render UI, or resume handling.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "SubmissionsManager.php missing.";
    echo "FAIL\n";
}

// Check 5: بارگذاری در Theme.php
echo "- Checking condition 5 (Booting in Theme.php)... ";
$themeFile = $themeDir . '/inc/Core/Theme.php';
$themeContent = file_get_contents($themeFile);
$bootsForms = str_contains($themeContent, 'FormHandler::init');
$bootsAdminSubmissions = str_contains($themeContent, 'SubmissionsManager::init');

if ($bootsForms && $bootsAdminSubmissions) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "Theme.php does not boot FormHandler::init() or SubmissionsManager::init().";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] All conditions satisfied for task-02 in Phase 8!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] The following errors occurred:\n";
    foreach ($errors as $err) {
        echo "- {$err}\n";
    }
    exit(1);
}
