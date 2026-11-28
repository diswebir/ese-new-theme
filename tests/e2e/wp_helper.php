<?php
/**
 * WordPress & Elementor E2E Test Harness Helper (PHP 8.4 CLI).
 *
 * Parses DB credentials dynamically from wp-config.php (no hardcoded credentials).
 * Provides read-only preflight, DB/plugin snapshot & restore, atomic plugin directory
 * toggling, ephemeral fixture & admin provisioning/cleanup, and Theme Builder/Theme Options swaps.
 *
 * @package ErfanSanat\Theme\Tests\E2E
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

/**
 * Locate wp-config.php by walking upward from __DIR__.
 */
function findWpRoot(): string
{
    $dir = __DIR__;
    for ($i = 0; $i < 10; $i++) {
        if (is_file($dir . DIRECTORY_SEPARATOR . 'wp-config.php')) {
            return $dir;
        }
        $parent = dirname($dir);
        if ($parent === $dir) {
            break;
        }
        $dir = $parent;
    }
    failJson('Could not locate wp-config.php from ' . __DIR__);
}

/**
 * Parse DB_* constants and $table_prefix from wp-config.php dynamically.
 *
 * @return array{db_name:string,db_user:string,db_password:string,db_host:string,db_charset:string,table_prefix:string}
 */
function parseWpConfig(string $wpRoot): array
{
    $cfgPath = $wpRoot . DIRECTORY_SEPARATOR . 'wp-config.php';
    $raw = @file_get_contents($cfgPath);
    if ($raw === false) {
        failJson("Failed to read wp-config.php at {$cfgPath}");
    }

    $extractDefine = static function (string $name) use ($raw): string {
        $pattern = "/define\s*\(\s*['\"]" . preg_quote($name, '/') . "['\"]\s*,\s*(['\"])((?:\\\\.|(?!\\1).)*)\\1/s";
        if (!preg_match($pattern, $raw, $m)) {
            failJson("Could not parse {$name} from wp-config.php");
        }
        return stripcslashes($m[2]);
    };

    $prefix = 'wp_';
    if (preg_match('/\$table_prefix\s*=\s*([\'"])([^\'"]+)\1\s*;/', $raw, $pm)) {
        $prefix = $pm[2];
    }

    return [
        'db_name'      => $extractDefine('DB_NAME'),
        'db_user'      => $extractDefine('DB_USER'),
        'db_password'  => $extractDefine('DB_PASSWORD'),
        'db_host'      => $extractDefine('DB_HOST'),
        'db_charset'   => $extractDefine('DB_CHARSET'),
        'table_prefix' => $prefix,
    ];
}

/**
 * Create mysqli connection from parsed wp-config.php credentials.
 */
function connectDb(array $cfg): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $host = $cfg['db_host'];
    $port = 3306;
    $socket = null;

    if (str_contains($host, ':')) {
        [$h, $p] = explode(':', $host, 2);
        $host = $h !== '' ? $h : 'localhost';
        if (is_numeric($p)) {
            $port = (int) $p;
        } else {
            $socket = $p;
        }
    }

    try {
        $db = new mysqli($host, $cfg['db_user'], $cfg['db_password'], $cfg['db_name'], $port, $socket);
        $charset = $cfg['db_charset'] !== '' ? $cfg['db_charset'] : 'utf8mb4';
        $db->set_charset($charset);
        return $db;
    } catch (Throwable $e) {
        failJson('Database connection failed: ' . $e->getMessage());
    }
}

/**
 * Output JSON and exit with code.
 */
function outJson(array $payload, int $exitCode = 0): never
{
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
    exit($exitCode);
}

/**
 * Output error JSON and exit(1).
 */
function failJson(string $message, array $extra = []): never
{
    outJson(array_merge(['ok' => false, 'error' => $message], $extra), 1);
}

/**
 * Parse CLI arguments: subcommand + --key=val flags.
 *
 * @return array{cmd:string,args:array<string,string|bool>}
 */
function parseCliArgs(array $argv): array
{
    $cmd = $argv[1] ?? '';
    if ($cmd === '') {
        failJson('Missing subcommand');
    }
    $args = [];
    for ($i = 2; $i < count($argv); $i++) {
        $arg = $argv[$i];
        if (!str_starts_with($arg, '--')) {
            continue;
        }
        $body = substr($arg, 2);
        if (str_contains($body, '=')) {
            [$k, $v] = explode('=', $body, 2);
            $args[$k] = $v;
        } else {
            $args[$body] = true;
        }
    }
    return ['cmd' => $cmd, 'args' => $args];
}

function getOptionRow(mysqli $db, string $prefix, string $name): ?array
{
    $stmt = $db->prepare("SELECT option_value, autoload FROM `{$prefix}options` WHERE option_name = ? LIMIT 1");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function setOptionValue(mysqli $db, string $prefix, string $name, string $value, string $autoload = 'yes'): void
{
    $existing = getOptionRow($db, $prefix, $name);
    if ($existing !== null) {
        $stmt = $db->prepare("UPDATE `{$prefix}options` SET option_value = ? WHERE option_name = ?");
        $stmt->bind_param('ss', $value, $name);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $db->prepare("INSERT INTO `{$prefix}options` (option_name, option_value, autoload) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $value, $autoload);
        $stmt->execute();
        $stmt->close();
    }
}

function deleteOptionRow(mysqli $db, string $prefix, string $name): void
{
    $stmt = $db->prepare("DELETE FROM `{$prefix}options` WHERE option_name = ?");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->close();
}

function getPluginsDir(string $wpRoot): string
{
    return $wpRoot . DIRECTORY_SEPARATOR . 'wp-content' . DIRECTORY_SEPARATOR . 'plugins';
}

function getPluginState(string $pluginsDir): array
{
    return [
        'has_0_3'           => is_file($pluginsDir . DIRECTORY_SEPARATOR . '0 (3)' . DIRECTORY_SEPARATOR . 'elementor.php'),
        'has_0_4'           => is_file($pluginsDir . DIRECTORY_SEPARATOR . '0 (4)' . DIRECTORY_SEPARATOR . 'elementor-pro.php'),
        'has_elementor'     => is_dir($pluginsDir . DIRECTORY_SEPARATOR . 'elementor'),
        'has_elementor_pro' => is_dir($pluginsDir . DIRECTORY_SEPARATOR . 'elementor-pro'),
    ];
}

function atomicRenamePluginDir(string $pluginsDir, string $fromName, string $toName): void
{
    $from = $pluginsDir . DIRECTORY_SEPARATOR . $fromName;
    $to   = $pluginsDir . DIRECTORY_SEPARATOR . $toName;

    if (!is_dir($from) && is_dir($to)) {
        // Already in target state
        return;
    }
    if (!is_dir($from)) {
        failJson("Source plugin directory missing: {$from}");
    }
    if (file_exists($to)) {
        failJson("Collision: destination plugin directory already exists: {$to}");
    }
    if (!@rename($from, $to)) {
        failJson("Failed to rename {$from} -> {$to}");
    }
}

function getActivePluginsArray(mysqli $db, string $prefix): array
{
    $row = getOptionRow($db, $prefix, 'active_plugins');
    if ($row === null) {
        return [];
    }
    $arr = @unserialize($row['option_value'], ['allowed_classes' => false]);
    return is_array($arr) ? $arr : [];
}

function saveActivePluginsArray(mysqli $db, string $prefix, array $plugins): void
{
    setOptionValue($db, $prefix, 'active_plugins', serialize($plugins), 'yes');
}

function getLegacyEditModes(mysqli $db, string $prefix, array $postIds = [8146, 8574, 14919, 14920, 14921]): array
{
    $out = [];
    $stmt = $db->prepare("SELECT meta_value FROM `{$prefix}postmeta` WHERE post_id = ? AND meta_key = '_elementor_edit_mode' LIMIT 1");
    foreach ($postIds as $pid) {
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $out[(string) $pid] = $res ? (string) $res['meta_value'] : null;
    }
    $stmt->close();
    return $out;
}

function flushOpcacheIfAvailable(): void
{
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
}

function cmdPreflight(string $wpRoot, array $cfg, mysqli $db): never
{
    $prefix     = $cfg['table_prefix'];
    $pluginsDir = getPluginsDir($wpRoot);
    $pState     = getPluginState($pluginsDir);
    $active     = getActivePluginsArray($db, $prefix);
    $errors     = [];

    if (!$pState['has_0_3']) {
        $errors[] = 'Missing baseline plugin directory: wp-content/plugins/0 (3)/elementor.php';
    }
    if (!$pState['has_0_4']) {
        $errors[] = 'Missing baseline plugin directory: wp-content/plugins/0 (4)/elementor-pro.php';
    }
    if ($pState['has_elementor']) {
        $errors[] = 'Unexpected active directory present: wp-content/plugins/elementor';
    }
    if ($pState['has_elementor_pro']) {
        $errors[] = 'Unexpected active directory present: wp-content/plugins/elementor-pro';
    }
    if (in_array('elementor/elementor.php', $active, true)) {
        $errors[] = 'elementor/elementor.php is unexpectedly active in wp_options.active_plugins';
    }
    if (in_array('elementor-pro/elementor-pro.php', $active, true)) {
        $errors[] = 'elementor-pro/elementor-pro.php is unexpectedly active in wp_options.active_plugins';
    }

    $tpl = getOptionRow($db, $prefix, 'template');
    $sty = getOptionRow($db, $prefix, 'stylesheet');
    if (($tpl['option_value'] ?? '') !== 'ese-new-theme' || ($sty['option_value'] ?? '') !== 'ese-new-theme') {
        $errors[] = 'Active theme is not ese-new-theme';
    }

    $kitCssPath = $wpRoot . '/wp-content/uploads/elementor/css/post-6.css';
    $legacyModes = getLegacyEditModes($db, $prefix);

    outJson([
        'ok'           => empty($errors),
        'errors'       => $errors,
        'wp_root'      => $wpRoot,
        'db_name'      => $cfg['db_name'],
        'table_prefix' => $prefix,
        'active_plugins' => $active,
        'plugin_dirs'  => $pState,
        'kit_css_exists' => is_file($kitCssPath),
        'legacy_edit_modes' => $legacyModes,
    ], empty($errors) ? 0 : 1);
}

function cmdSnapshot(string $wpRoot, array $cfg, mysqli $db, array $args): never
{
    $outPath = (string) ($args['out'] ?? '');
    if ($outPath === '') {
        failJson('snapshot requires --out=<file>');
    }

    $prefix     = $cfg['table_prefix'];
    $pluginsDir = getPluginsDir($wpRoot);

    $optionNames = [
        'active_plugins',
        'elementor_pro_theme_builder_conditions',
        'elementor_cpt_support',
        'elementor_active_kit',
        'ese_theme_options',
        'show_on_front',
        'page_on_front',
        'elementor_pro_theme_builder_conditions_cache',
    ];

    $options = [];
    foreach ($optionNames as $name) {
        $row = getOptionRow($db, $prefix, $name);
        $options[$name] = $row !== null
            ? ['exists' => true, 'value' => $row['option_value'], 'autoload' => $row['autoload']]
            : ['exists' => false, 'value' => null, 'autoload' => 'yes'];
    }

    $postCountRow = $db->query("SELECT COUNT(*) AS c FROM `{$prefix}posts`")->fetch_assoc();
    $userCountRow = $db->query("SELECT COUNT(*) AS c FROM `{$prefix}users`")->fetch_assoc();

    $cssDir = $wpRoot . DIRECTORY_SEPARATOR . 'wp-content' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'elementor' . DIRECTORY_SEPARATOR . 'css';
    $preCss = [];
    if (is_dir($cssDir)) {
        foreach (scandir($cssDir) ?: [] as $f) {
            if ($f !== '.' && $f !== '..') {
                $preCss[] = $f;
            }
        }
    }

    $snapshot = [
        'created_at_utc'    => gmdate('c'),
        'wp_root'           => $wpRoot,
        'plugin_dirs'       => getPluginState($pluginsDir),
        'options'           => $options,
        'legacy_edit_modes' => getLegacyEditModes($db, $prefix),
        'counts'            => [
            'posts' => (int) ($postCountRow['c'] ?? 0),
            'users' => (int) ($userCountRow['c'] ?? 0),
        ],
        'preexisting_css'   => $preCss,
    ];

    $dir = dirname($outPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    if (@file_put_contents($outPath, json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) === false) {
        failJson("Failed to write snapshot to {$outPath}");
    }

    outJson(['ok' => true, 'snapshot' => $outPath, 'counts' => $snapshot['counts']]);
}

function cmdRestore(string $wpRoot, array $cfg, mysqli $db, array $args): never
{
    $inPath = (string) ($args['in'] ?? '');
    if ($inPath === '' || !is_file($inPath)) {
        failJson('restore requires valid --in=<file>');
    }

    $raw = file_get_contents($inPath);
    $snap = json_decode($raw ?: '', true);
    if (!is_array($snap) || !isset($snap['options'])) {
        failJson('Invalid snapshot JSON');
    }

    $prefix     = $cfg['table_prefix'];
    $pluginsDir = getPluginsDir($wpRoot);

    // Restore Kit CSS backup if left behind from T2-F1-04
    $kitCss = $wpRoot . DIRECTORY_SEPARATOR . 'wp-content' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'elementor' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'post-6.css';
    $kitBak = $kitCss . '.e2e-bak';
    if (is_file($kitBak) && !is_file($kitCss)) {
        @rename($kitBak, $kitCss);
    } elseif (is_file($kitBak) && is_file($kitCss)) {
        @unlink($kitBak);
    }

    // Restore plugin directories first to match snapshot
    $pSnap = $snap['plugin_dirs'] ?? [];
    if (!empty($pSnap['has_0_4']) && is_dir($pluginsDir . DIRECTORY_SEPARATOR . 'elementor-pro')) {
        atomicRenamePluginDir($pluginsDir, 'elementor-pro', '0 (4)');
    }
    if (!empty($pSnap['has_0_3']) && is_dir($pluginsDir . DIRECTORY_SEPARATOR . 'elementor')) {
        atomicRenamePluginDir($pluginsDir, 'elementor', '0 (3)');
    }

    // Restore wp_options exactly
    foreach ($snap['options'] as $name => $meta) {
        if (!empty($meta['exists'])) {
            setOptionValue($db, $prefix, $name, (string) $meta['value'], (string) ($meta['autoload'] ?? 'yes'));
        } else {
            deleteOptionRow($db, $prefix, $name);
        }
    }

    // Clear Elementor Pro TB transient cache if present
    $db->query("DELETE FROM `{$prefix}options` WHERE option_name LIKE '_transient%elementor%'");

    flushOpcacheIfAvailable();

    // Verify restored state
    $curState = getPluginState($pluginsDir);
    $curActive = getActivePluginsArray($db, $prefix);
    $snapActive = @unserialize((string) ($snap['options']['active_plugins']['value'] ?? 'a:0:{}'), ['allowed_classes' => false]);

    $ok = ($curState['has_0_3'] === ($pSnap['has_0_3'] ?? true))
        && ($curState['has_0_4'] === ($pSnap['has_0_4'] ?? true))
        && !$curState['has_elementor']
        && !$curState['has_elementor_pro']
        && ($curActive === $snapActive);

    outJson([
        'ok'             => $ok,
        'plugin_dirs'    => $curState,
        'active_plugins' => $curActive,
    ], $ok ? 0 : 1);
}

function cmdActivateElementor(string $wpRoot, array $cfg, mysqli $db): never
{
    $prefix     = $cfg['table_prefix'];
    $pluginsDir = getPluginsDir($wpRoot);

    atomicRenamePluginDir($pluginsDir, '0 (3)', 'elementor');

    $active = getActivePluginsArray($db, $prefix);
    if (!in_array('elementor/elementor.php', $active, true)) {
        $active[] = 'elementor/elementor.php';
        saveActivePluginsArray($db, $prefix, $active);
    }
    flushOpcacheIfAvailable();

    outJson(['ok' => true, 'active_plugins' => $active, 'plugin_dirs' => getPluginState($pluginsDir)]);
}

function cmdActivateElementorPro(string $wpRoot, array $cfg, mysqli $db): never
{
    $prefix     = $cfg['table_prefix'];
    $pluginsDir = getPluginsDir($wpRoot);

    atomicRenamePluginDir($pluginsDir, '0 (3)', 'elementor');
    atomicRenamePluginDir($pluginsDir, '0 (4)', 'elementor-pro');

    $active = getActivePluginsArray($db, $prefix);
    if (!in_array('elementor/elementor.php', $active, true)) {
        $active[] = 'elementor/elementor.php';
    }
    if (!in_array('elementor-pro/elementor-pro.php', $active, true)) {
        $active[] = 'elementor-pro/elementor-pro.php';
    }
    saveActivePluginsArray($db, $prefix, $active);
    flushOpcacheIfAvailable();

    outJson(['ok' => true, 'active_plugins' => $active, 'plugin_dirs' => getPluginState($pluginsDir)]);
}

function cmdDeactivateAll(string $wpRoot, array $cfg, mysqli $db): never
{
    $prefix     = $cfg['table_prefix'];
    $pluginsDir = getPluginsDir($wpRoot);

    $active = getActivePluginsArray($db, $prefix);
    $filtered = array_filter($active, static fn($p) => $p !== 'elementor/elementor.php' && $p !== 'elementor-pro/elementor-pro.php');
    saveActivePluginsArray($db, $prefix, $filtered);

    if (is_dir($pluginsDir . DIRECTORY_SEPARATOR . 'elementor-pro')) {
        atomicRenamePluginDir($pluginsDir, 'elementor-pro', '0 (4)');
    }
    if (is_dir($pluginsDir . DIRECTORY_SEPARATOR . 'elementor')) {
        atomicRenamePluginDir($pluginsDir, 'elementor', '0 (3)');
    }
    flushOpcacheIfAvailable();

    outJson(['ok' => true, 'active_plugins' => $filtered, 'plugin_dirs' => getPluginState($pluginsDir)]);
}

/**
 * Bootstrap WordPress (used only during --mode=full fixture seeding/cleanup).
 */
function bootstrapWordPress(string $wpRoot): void
{
    if (!defined('ABSPATH')) {
        $_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'ese-new-theme.test';
        $_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
        $_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? '80';
        require_once $wpRoot . DIRECTORY_SEPARATOR . 'wp-load.php';
    }
}

function elId(): string
{
    return substr(bin2hex(random_bytes(4)), 0, 7);
}

function makeWidget(string $widgetType, array $settings = []): array
{
    return [
        'id'         => elId(),
        'elType'     => 'widget',
        'widgetType' => $widgetType,
        'settings'   => $settings,
        'elements'   => [],
    ];
}

function makeContainer(array $elements, array $settings = []): array
{
    return [
        'id'       => elId(),
        'elType'   => 'container',
        'settings' => array_merge(['content_width' => 'boxed'], $settings),
        'elements' => $elements,
    ];
}

function cmdSeedFixtures(string $wpRoot, array $args): never
{
    $statePath = (string) ($args['state'] ?? '');
    if ($statePath === '') {
        failJson('seed-fixtures requires --state=<file>');
    }

    bootstrapWordPress($wpRoot);

    $createdPosts = [];
    $createdUsers = [];
    $nonceSuffix  = substr(bin2hex(random_bytes(3)), 0, 6);

    $insertElPost = static function (array $postArgs, array $elData, string $pageTpl = 'default', array $extraMeta = []) use (&$createdPosts): array {
        $id = wp_insert_post(array_merge([
            'post_status' => 'publish',
            'post_type'   => 'page',
            'post_author' => 1,
        ], $postArgs), true);

        if (is_wp_error($id)) {
            failJson('wp_insert_post failed: ' . $id->get_error_message());
        }
        $createdPosts[] = (int) $id;

        update_post_meta($id, '_wp_page_template', $pageTpl);
        update_post_meta($id, '_elementor_edit_mode', 'builder');
        $isLibrary = (($postArgs['post_type'] ?? 'page') === 'elementor_library');
        update_post_meta($id, '_elementor_template_type', $isLibrary ? ($extraMeta['_elementor_template_type'] ?? 'section') : 'wp-page');
        update_post_meta($id, '_elementor_version', defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '4.1.4');
        update_post_meta($id, '_elementor_data', wp_slash(json_encode($elData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));

        foreach ($extraMeta as $mk => $mv) {
            update_post_meta($id, $mk, $mv);
        }

        if (class_exists('\Elementor\Plugin') && isset(\Elementor\Plugin::$instance->files_manager)) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }

        return [
            'id'  => (int) $id,
            'url' => (string) get_permalink($id),
        ];
    };

    $richEditorHtml = '<p>این یک متن آزمایشی فارسی برای بررسی ایزوله‌سازی استایل‌های قالب و المنتور است. <a href="https://ese-new-theme.test/shop/">لینک نمونه</a></p>'
        . '<ul><li>مورد اول فهرست غیرمرتب<ul><li>زیرمورد تو در تو اول</li><li>زیرمورد تو در تو دوم</li></ul></li><li>مورد دوم فهرست غیرمرتب</li></ul>'
        . '<ol><li>گام اول فهرست شماره‌دار<ol><li>زیرگام اول</li><li>زیرگام دوم</li></ol></li><li>گام دوم فهرست شماره‌دار</li></ol>'
        . '<blockquote>نقل قول آزمایشی جهت بررسی عدم نشت استایل ese-prose به داخل ویجت المنتور.</blockquote>'
        . '<table><thead><tr><th>ستون ۱</th><th>ستون ۲</th></tr></thead><tbody><tr><td>مقدار الف</td><td>مقدار ب</td></tr></tbody></table>';

    $longPersianHeading = 'طراحی، مهندسی و اجرای پروژه‌های نورپردازی شهری هوشمند، المان‌های نوری معابر، درختان نوری و سیستم‌های کنترل مرکزی روشنایی در سراسر کشور';

    $sampleImg = [
        'url' => home_url('/wp-content/themes/ese-new-theme/assets/images/logo.png'),
        'id'  => '',
    ];

    $svgIconListSettings = [
        'icon_list' => [
            [
                '_id' => elId(),
                'text' => 'آیکون لیست آزمایشی یک',
                'selected_icon' => ['value' => 'fas fa-check-circle', 'library' => 'fa-solid'],
            ],
            [
                '_id' => elId(),
                'text' => 'آیکون لیست آزمایشی دو',
                'selected_icon' => ['value' => 'fas fa-lightbulb', 'library' => 'fa-solid'],
            ],
        ],
    ];

    // 1. Default template Elementor Page
    $defaultData = [
        makeContainer([
            makeWidget('heading', ['title' => 'برگه آزمایشی المنتور پیش‌فرض', 'header_size' => 'h1']),
            makeWidget('text-editor', ['editor' => $richEditorHtml]),
            makeWidget('image', ['image' => $sampleImg]),
            makeWidget('button', ['text' => 'دکمه آزمایشی المنتور', 'link' => ['url' => '#test']]),
            makeWidget('icon', ['selected_icon' => ['value' => 'fas fa-star', 'library' => 'fa-solid']]),
            makeWidget('icon-list', $svgIconListSettings),
            makeWidget('shortcode', ['shortcode' => '[products limit="2" columns="2"]']),
        ]),
    ];
    $pageDefault = $insertElPost([
        'post_title' => "E2E Default Page {$nonceSuffix}",
        'post_name'  => "e2e-default-{$nonceSuffix}",
    ], $defaultData, 'default');

    // 2. Full Width (elementor_header_footer) with Sticky, RTL Long Heading, Nested Lists, LTR SKU, SVG, WC Shortcode
    $fullwidthData = [
        makeContainer([
            makeWidget('heading', ['title' => $longPersianHeading, 'header_size' => 'h1', 'css_classes' => 'e2e-hero-heading']),
            makeWidget('text-editor', ['editor' => '<p>کد فنی: <span dir="ltr" class="tabular-nums">ESE-2025-RTL-9988</span> | تماس: <span dir="ltr">+98-31-91091011</span></p>' . $richEditorHtml]),
            makeWidget('button', ['text' => 'مشاهده محصولات', 'link' => ['url' => home_url('/shop/')]]),
            makeWidget('icon-list', $svgIconListSettings),
            makeWidget('icon', ['selected_icon' => ['value' => 'fas fa-bolt', 'library' => 'fa-solid']]),
        ], ['content_width' => 'full', 'css_classes' => 'e2e-first-section']),
        makeContainer([
            makeContainer([
                makeWidget('heading', ['title' => 'نوار چسبنده آزمایشی المنتور', 'header_size' => 'h2']),
                makeWidget('text-editor', ['editor' => '<p>این باکس باید هنگام اسکرول چسبنده بماند.</p>']),
            ], [
                'css_classes' => 'e2e-sticky-box',
                'sticky'      => 'top',
                'sticky_on'   => ['desktop', 'tablet', 'mobile'],
                'sticky_offset' => 80,
                'custom_css'  => 'selector { position: sticky; top: 96px; z-index: 20; background: #ecfdf5; padding: 16px; border-radius: 12px; }',
            ]),
            makeContainer([
                makeWidget('shortcode', ['shortcode' => '[products limit="2" columns="2"]']),
                makeWidget('text-editor', ['editor' => str_repeat('<p>محتوای بلند جهت آزمایش اسکرول و چسبندگی المنتور در نمای دسکتاپ و موبایل.</p>', 14)]),
            ], ['min_height' => ['unit' => 'px', 'size' => 1400]]),
        ], ['content_width' => 'boxed', 'flex_direction' => 'row', 'min_height' => ['unit' => 'px', 'size' => 1600]]),
    ];
    $pageFullwidth = $insertElPost([
        'post_title' => "E2E FullWidth Page {$nonceSuffix}",
        'post_name'  => "e2e-fullwidth-{$nonceSuffix}",
    ], $fullwidthData, 'elementor_header_footer');

    // 3. Canvas (elementor_canvas) with Dark Background #0f172a, Nested Lists, Sticky Bar, Long Heading
    $canvasData = [
        makeContainer([
            makeWidget('heading', ['title' => $longPersianHeading, 'header_size' => 'h1', 'title_color' => '#ffffff']),
            makeContainer([
                makeWidget('text-editor', ['editor' => '<p style="color:#e2e8f0">نوار چسبنده بوم خالی</p>']),
            ], [
                'css_classes' => 'e2e-canvas-sticky',
                'custom_css'  => 'selector { position: sticky; top: 12px; background: #1e293b; color: #fff; padding: 12px; }',
            ]),
            makeWidget('text-editor', ['editor' => '<div style="color:#f8fafc">' . $richEditorHtml . '</div>']),
            makeWidget('button', ['text' => 'دکمه تبلیغاتی بوم', 'link' => ['url' => '#promo']]),
        ], [
            'content_width' => 'full',
            'min_height'    => ['unit' => 'px', 'size' => 1600],
            'background_background' => 'classic',
            'background_color'      => '#0f172a',
            'css_classes'           => 'e2e-canvas-root',
            'custom_css'            => 'selector { background-color: #0f172a; color: #f8fafc; padding: 32px; }',
        ]),
    ];
    $pageCanvas = $insertElPost([
        'post_title' => "E2E Canvas Page {$nonceSuffix}",
        'post_name'  => "e2e-canvas-{$nonceSuffix}",
    ], $canvasData, 'elementor_canvas');

    // 4. Non-Elementor Page (for h1.entry-title verification) + Elementor Hide Title Page
    $nonElId = wp_insert_post([
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
        'post_title'   => "E2E Non-Elementor Entry Title {$nonceSuffix}",
        'post_name'    => "e2e-non-el-{$nonceSuffix}",
        'post_content' => '<p>محتوای ساده بدون المنتور برای بررسی عنوان برگه.</p>',
    ], true);
    if (is_wp_error($nonElId)) {
        failJson('Failed creating non-Elementor page: ' . $nonElId->get_error_message());
    }
    $createdPosts[] = (int) $nonElId;
    $pageNonEl = ['id' => (int) $nonElId, 'url' => (string) get_permalink($nonElId)];

    $pageHideTitle = $insertElPost([
        'post_title' => "E2E Hide Title Page {$nonceSuffix}",
        'post_name'  => "e2e-hide-title-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'عنوان داخل ویجت المنتور', 'header_size' => 'h2']),
        ]),
    ], 'default', [
        '_elementor_page_settings' => ['hide_title' => 'yes'],
    ]);

    // 5. Hybrid Elementor + Gutenberg Block page
    $pageHybrid = $insertElPost([
        'post_title'   => "E2E Hybrid Block Page {$nonceSuffix}",
        'post_name'    => "e2e-hybrid-{$nonceSuffix}",
        'post_content' => "<!-- wp:paragraph --><p>پاراگراف گوتنبرگ</p><!-- /wp:paragraph --><!-- wp:quote --><blockquote class=\"wp-block-quote\"><p>نقل‌قول بلوکی</p></blockquote><!-- /wp:quote -->",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'صفحه ترکیبی المنتور و گوتنبرگ', 'header_size' => 'h1']),
            makeWidget('text-editor', ['editor' => '<p>متن المنتور در کنار بلوک گوتنبرگ</p>']),
        ]),
    ], 'default');

    // 6. Elementor Single Blog Post
    $postEl = $insertElPost([
        'post_type'  => 'post',
        'post_title' => "E2E Elementor Post {$nonceSuffix}",
        'post_name'  => "e2e-post-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'سرفصل اول مقاله المنتوری', 'header_size' => 'h2']),
            makeWidget('text-editor', ['editor' => '<p>محتوای مقاله ساخته شده با المنتور بدون نوار فهرست اجباری قالب.</p>']),
        ]),
    ], 'default');

    // 7. Elementor Single Projects CPT item
    $projectEl = $insertElPost([
        'post_type'  => 'projects',
        'post_title' => "E2E Elementor Project {$nonceSuffix}",
        'post_name'  => "e2e-project-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'پروژه آزمایشی ساخته شده با المنتور', 'header_size' => 'h1']),
            makeWidget('text-editor', ['editor' => '<p>پشتیبانی کامل از پست تایپ پروژه‌ها در المنتور.</p>']),
        ]),
    ], 'default');

    // 8. Ephemeral Theme Builder Templates (elementor_library)
    $tbHeader = $insertElPost([
        'post_type'  => 'elementor_library',
        'post_title' => "E2E TB Header {$nonceSuffix}",
        'post_name'  => "e2e-tb-header-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'هدر آزمایشی بیلدر المنتور پرو', 'header_size' => 'h2']),
            makeWidget('button', ['text' => 'خانه', 'link' => ['url' => home_url('/')]]),
        ], ['css_classes' => 'e2e-tb-header-inner']),
    ], 'default', ['_elementor_template_type' => 'header']);

    $tbFooter = $insertElPost([
        'post_type'  => 'elementor_library',
        'post_title' => "E2E TB Footer {$nonceSuffix}",
        'post_name'  => "e2e-tb-footer-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('text-editor', ['editor' => '<p>فوتر آزمایشی بیلدر المنتور پرو</p>']),
        ], ['css_classes' => 'e2e-tb-footer-inner']),
    ], 'default', ['_elementor_template_type' => 'footer']);

    $tbSingle = $insertElPost([
        'post_type'  => 'elementor_library',
        'post_title' => "E2E TB Single {$nonceSuffix}",
        'post_name'  => "e2e-tb-single-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'قالب سینگل آزمایشی المنتور پرو', 'header_size' => 'h1']),
            makeWidget('theme-post-content', []),
        ], ['css_classes' => 'e2e-tb-single-inner']),
    ], 'default', ['_elementor_template_type' => 'single-post']);

    $tbArchive = $insertElPost([
        'post_type'  => 'elementor_library',
        'post_title' => "E2E TB Archive {$nonceSuffix}",
        'post_name'  => "e2e-tb-archive-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'قالب آرشیو آزمایشی المنتور پرو', 'header_size' => 'h1']),
            makeWidget('text-editor', ['editor' => '<p>نمای آرشیو آزمایشی</p>']),
        ], ['css_classes' => 'e2e-tb-archive-inner']),
    ], 'default', ['_elementor_template_type' => 'archive']);

    $tb404 = $insertElPost([
        'post_type'  => 'elementor_library',
        'post_title' => "E2E TB 404 {$nonceSuffix}",
        'post_name'  => "e2e-tb-404-{$nonceSuffix}",
    ], [
        makeContainer([
            makeWidget('heading', ['title' => 'صفحه ۴۰۴ آزمایشی المنتور پرو', 'header_size' => 'h1']),
            makeWidget('button', ['text' => 'بازگشت به صفحه اصلی', 'link' => ['url' => home_url('/')]]),
        ], ['css_classes' => 'e2e-tb-404-inner']),
    ], 'default', ['_elementor_template_type' => 'error-404']);

    // 9. Ephemeral Administrator User
    $adminUser = "e2e_admin_{$nonceSuffix}";
    $adminPass = 'E2E!' . bin2hex(random_bytes(8)) . 'aA1';
    $adminId   = wp_insert_user([
        'user_login' => $adminUser,
        'user_pass'  => $adminPass,
        'user_email' => "{$adminUser}@example.test",
        'role'       => 'administrator',
    ]);
    if (is_wp_error($adminId)) {
        failJson('wp_insert_user failed: ' . $adminId->get_error_message());
    }
    $createdUsers[] = (int) $adminId;

    flush_rewrite_rules(false);

    $state = [
        'created_at_utc' => gmdate('c'),
        'created_posts'  => $createdPosts,
        'created_users'  => $createdUsers,
        'admin'          => [
            'id'       => (int) $adminId,
            'username' => $adminUser,
            'password' => $adminPass,
        ],
        'fixtures' => [
            'page_default'    => $pageDefault,
            'page_fullwidth'  => $pageFullwidth,
            'page_canvas'     => $pageCanvas,
            'page_non_el'     => $pageNonEl,
            'page_hide_title' => $pageHideTitle,
            'page_hybrid'     => $pageHybrid,
            'post_el'         => $postEl,
            'project_el'      => $projectEl,
            'tb_header'       => $tbHeader,
            'tb_footer'       => $tbFooter,
            'tb_single'       => $tbSingle,
            'tb_archive'      => $tbArchive,
            'tb_404'          => $tb404,
        ],
    ];

    $dir = dirname($statePath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    file_put_contents($statePath, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

    outJson(['ok' => true, 'state_file' => $statePath, 'created_posts' => count($createdPosts), 'fixtures' => $state['fixtures']]);
}

function cmdCleanupFixtures(string $wpRoot, array $cfg, mysqli $db, array $args): never
{
    $statePath = (string) ($args['state'] ?? '');
    if ($statePath === '' || !is_file($statePath)) {
        outJson(['ok' => true, 'note' => 'No fixture state file to clean']);
    }

    $state = json_decode((string) file_get_contents($statePath), true);
    if (!is_array($state)) {
        failJson('Invalid fixture state JSON');
    }

    $prefix = $cfg['table_prefix'];
    $postIds = array_map('intval', $state['created_posts'] ?? []);
    $userIds = array_map('intval', $state['created_users'] ?? []);

    $deletedPosts = 0;
    $deletedCss   = 0;

    // Delete ONLY ephemeral post-<id>.css files (never thumbs or pre-existing files like post-6/503/560)
    $protectedIds = [6, 503, 560];
    $cssDir = $wpRoot . DIRECTORY_SEPARATOR . 'wp-content' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'elementor' . DIRECTORY_SEPARATOR . 'css';
    foreach ($postIds as $pid) {
        if ($pid <= 0 || in_array($pid, $protectedIds, true)) {
            continue;
        }
        $cssFile = $cssDir . DIRECTORY_SEPARATOR . "post-{$pid}.css";
        if (is_file($cssFile) && @unlink($cssFile)) {
            $deletedCss++;
        }
    }

    // Try WP API if plugins/theme currently load cleanly, fallback to direct SQL
    $loadedWp = false;
    try {
        bootstrapWordPress($wpRoot);
        $loadedWp = function_exists('wp_delete_post');
    } catch (Throwable) {
        $loadedWp = false;
    }

    if ($loadedWp) {
        require_once $wpRoot . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user.php';
        foreach ($postIds as $pid) {
            if ($pid > 0 && wp_delete_post($pid, true)) {
                $deletedPosts++;
            }
        }
        foreach ($userIds as $uid) {
            if ($uid > 0) {
                wp_delete_user($uid);
            }
        }
    } else {
        foreach ($postIds as $pid) {
            if ($pid <= 0) {
                continue;
            }
            $db->query("DELETE FROM `{$prefix}postmeta` WHERE post_id = {$pid}");
            $db->query("DELETE FROM `{$prefix}term_relationships` WHERE object_id = {$pid}");
            $db->query("DELETE FROM `{$prefix}posts` WHERE ID = {$pid}");
            $deletedPosts++;
        }
        foreach ($userIds as $uid) {
            if ($uid <= 0) {
                continue;
            }
            $db->query("DELETE FROM `{$prefix}usermeta` WHERE user_id = {$uid}");
            $db->query("DELETE FROM `{$prefix}users` WHERE ID = {$uid}");
        }
    }

    outJson([
        'ok'            => true,
        'deleted_posts' => $deletedPosts,
        'deleted_users' => count($userIds),
        'deleted_css'   => $deletedCss,
    ]);
}

function cmdSetTbConditions(array $cfg, mysqli $db, array $args): never
{
    $mode = (string) ($args['mode'] ?? '');
    $prefix = $cfg['table_prefix'];

    if ($mode === 'empty') {
        setOptionValue($db, $prefix, 'elementor_pro_theme_builder_conditions', serialize([]), 'yes');
        $db->query("DELETE FROM `{$prefix}options` WHERE option_name LIKE '_transient%elementor%'");
        outJson(['ok' => true, 'mode' => 'empty']);
    }

    if ($mode === 'snapshot') {
        $snapPath = (string) ($args['snapshot'] ?? '');
        if ($snapPath === '' || !is_file($snapPath)) {
            failJson('set-tb-conditions --mode=snapshot requires --snapshot=<file>');
        }
        $snap = json_decode((string) file_get_contents($snapPath), true);
        $meta = $snap['options']['elementor_pro_theme_builder_conditions'] ?? null;
        if (is_array($meta) && !empty($meta['exists'])) {
            setOptionValue($db, $prefix, 'elementor_pro_theme_builder_conditions', (string) $meta['value'], (string) ($meta['autoload'] ?? 'yes'));
        }
        $db->query("DELETE FROM `{$prefix}options` WHERE option_name LIKE '_transient%elementor%'");
        outJson(['ok' => true, 'mode' => 'snapshot']);
    }

    if ($mode === 'ephemeral' || $mode === 'ephemeral_footer_only') {
        $statePath = (string) ($args['state'] ?? '');
        if ($statePath === '' || !is_file($statePath)) {
            failJson("set-tb-conditions --mode={$mode} requires --state=<file>");
        }
        $state = json_decode((string) file_get_contents($statePath), true);
        $fx = $state['fixtures'] ?? [];

        $conds = [];
        if ($mode === 'ephemeral' && !empty($fx['tb_header']['id'])) {
            $conds['header'] = [(int) $fx['tb_header']['id'] => ['include/general']];
        }
        if (!empty($fx['tb_footer']['id'])) {
            $conds['footer'] = [(int) $fx['tb_footer']['id'] => ['include/general']];
        }
        if ($mode === 'ephemeral') {
            $conds['single'] = [];
            if (!empty($fx['tb_single']['id'])) {
                $conds['single'][(int) $fx['tb_single']['id']] = ['include/singular/post'];
            }
            if (!empty($fx['tb_404']['id'])) {
                $conds['single'][(int) $fx['tb_404']['id']] = ['include/singular/not_found404'];
            }
            if (!empty($fx['tb_archive']['id'])) {
                $conds['archive'] = [
                    (int) $fx['tb_archive']['id'] => [
                        'include/archive/post_archive',
                        'include/archive/category',
                        'include/archive/projects_archive',
                        'include/archive/search',
                    ],
                ];
            }
        }

        setOptionValue($db, $prefix, 'elementor_pro_theme_builder_conditions', serialize($conds), 'yes');
        $db->query("DELETE FROM `{$prefix}options` WHERE option_name LIKE '_transient%elementor%'");
        outJson(['ok' => true, 'mode' => $mode, 'conditions' => $conds]);
    }

    failJson('Unknown set-tb-conditions --mode; use ephemeral|ephemeral_footer_only|empty|snapshot');
}

function cmdSetThemeOption(array $cfg, mysqli $db, array $args): never
{
    $key = (string) ($args['key'] ?? '');
    if ($key === '' || !array_key_exists('value', $args)) {
        failJson('set-theme-option requires --key=<k> --value=<v>');
    }
    $val = $args['value'];
    $prefix = $cfg['table_prefix'];
    $row = getOptionRow($db, $prefix, 'ese_theme_options');
    $opts = ($row !== null) ? @unserialize($row['option_value'], ['allowed_classes' => false]) : [];
    if (!is_array($opts)) {
        $opts = [];
    }
    $opts[$key] = $val;
    setOptionValue($db, $prefix, 'ese_theme_options', serialize($opts), 'yes');
    outJson(['ok' => true, 'key' => $key, 'value' => $val]);
}

function cmdHideKitCss(string $wpRoot, array $args): never
{
    $action = (string) ($args['action'] ?? '');
    $kitCss = $wpRoot . DIRECTORY_SEPARATOR . 'wp-content' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'elementor' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'post-6.css';
    $kitBak = $kitCss . '.e2e-bak';

    if ($action === 'backup') {
        if (is_file($kitCss)) {
            if (!@rename($kitCss, $kitBak)) {
                failJson("Failed to move {$kitCss} to {$kitBak}");
            }
        }
        outJson(['ok' => true, 'action' => 'backup', 'css_exists' => is_file($kitCss)]);
    } elseif ($action === 'restore') {
        if (is_file($kitBak)) {
            if (is_file($kitCss)) {
                @unlink($kitCss);
            }
            @rename($kitBak, $kitCss);
        }
        outJson(['ok' => true, 'action' => 'restore', 'css_exists' => is_file($kitCss)]);
    }

    failJson('hide-kit-css requires --action=backup|restore');
}

function cmdVerifyDbIntact(array $cfg, mysqli $db, array $args): never
{
    $snapPath = (string) ($args['snapshot'] ?? '');
    if ($snapPath === '' || !is_file($snapPath)) {
        failJson('verify-db-intact requires --snapshot=<file>');
    }

    $snap = json_decode((string) file_get_contents($snapPath), true);
    if (!is_array($snap)) {
        failJson('Invalid snapshot JSON');
    }

    $prefix = $cfg['table_prefix'];
    $curLegacy = getLegacyEditModes($db, $prefix);
    $snapLegacy = $snap['legacy_edit_modes'] ?? [];
    $errors = [];

    foreach ($snapLegacy as $pid => $val) {
        if (($curLegacy[$pid] ?? null) !== $val) {
            $errors[] = "Legacy _elementor_edit_mode changed on post {$pid}: expected " . var_export($val, true) . ', got ' . var_export($curLegacy[$pid] ?? null, true);
        }
    }

    $tbSnap = $snap['options']['elementor_pro_theme_builder_conditions'] ?? null;
    $tbCur  = getOptionRow($db, $prefix, 'elementor_pro_theme_builder_conditions');
    if (is_array($tbSnap) && !empty($tbSnap['exists'])) {
        if ($tbCur === null || $tbCur['option_value'] === '') {
            $errors[] = 'elementor_pro_theme_builder_conditions was deleted or emptied';
        }
    }

    outJson([
        'ok'               => empty($errors),
        'errors'           => $errors,
        'legacy_edit_modes'=> $curLegacy,
    ], empty($errors) ? 0 : 1);
}

// ── Main Dispatch ─────────────────────────────────────────────────────────────

$wpRoot = findWpRoot();
$cfg    = parseWpConfig($wpRoot);
$db     = connectDb($cfg);
$cli    = parseCliArgs($argv);

switch ($cli['cmd']) {
    case 'preflight':
        cmdPreflight($wpRoot, $cfg, $db);
    case 'snapshot':
        cmdSnapshot($wpRoot, $cfg, $db, $cli['args']);
    case 'restore':
        cmdRestore($wpRoot, $cfg, $db, $cli['args']);
    case 'activate-elementor':
        cmdActivateElementor($wpRoot, $cfg, $db);
    case 'activate-elementor-pro':
        cmdActivateElementorPro($wpRoot, $cfg, $db);
    case 'deactivate-all':
        cmdDeactivateAll($wpRoot, $cfg, $db);
    case 'seed-fixtures':
        cmdSeedFixtures($wpRoot, $cli['args']);
    case 'cleanup-fixtures':
        cmdCleanupFixtures($wpRoot, $cfg, $db, $cli['args']);
    case 'set-tb-conditions':
        cmdSetTbConditions($cfg, $db, $cli['args']);
    case 'set-theme-option':
        cmdSetThemeOption($cfg, $db, $cli['args']);
    case 'hide-kit-css':
        cmdHideKitCss($wpRoot, $cli['args']);
    case 'verify-db-intact':
        cmdVerifyDbIntact($cfg, $db, $cli['args']);
    default:
        failJson('Unknown subcommand: ' . $cli['cmd']);
}
