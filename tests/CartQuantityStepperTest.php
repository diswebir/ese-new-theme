<?php
/**
 * TDD Test Suite: Cart Quantity Stepper (+ / -) & Hidden Input Rendering
 *
 * Verifies:
 * 1. woocommerce/global/quantity-input.php omits stepper buttons when $type === 'hidden'.
 * 2. Quantity stepper click logic lives in assets/js/main.js (loaded on /cart/ and globally)
 *    without duplicate listeners in assets/js/single-product.js.
 * 3. Stepper JS runtime behavior handles + / -, min=0 (cart items), max clamping, and events.
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

if (!function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e(string $text, string $domain = 'default'): void {
        echo esc_attr($text);
    }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags(string $text): string {
        return strip_tags($text);
    }
}
if (!function_exists('do_action')) {
    function do_action(string $hook_name, mixed ...$arg): void {
    }
}

$passed = 0;
$failed = 0;

function ese_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$label}\n";
        $passed++;
    } else {
        echo " [FAIL] {$label}\n";
        $failed++;
    }
}

/**
 * Render woocommerce/global/quantity-input.php with given template variables.
 *
 * @param array<string, mixed> $vars
 */
function render_quantity_template(string $templatePath, array $vars): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include $templatePath;
    return (string) ob_get_clean();
}

echo "\n=== TDD: Cart Quantity Stepper & Hidden Input ===\n\n";

$themeDir         = dirname(__DIR__);
$qtyTemplatePath  = $themeDir . '/woocommerce/global/quantity-input.php';
$mainJsPath       = $themeDir . '/assets/js/main.js';
$mainMinJsPath    = $themeDir . '/assets/js/main.min.js';
$singleProdJsPath = $themeDir . '/assets/js/single-product.js';

// 1. Standard number input renders stepper + buttons
$normalHtml = render_quantity_template($qtyTemplatePath, [
    'args'         => ['product_name' => 'چراغ خیابانی'],
    'type'         => 'number',
    'readonly'     => false,
    'classes'      => ['h-10 w-16'],
    'input_id'     => 'qty_1',
    'input_name'   => 'cart[abc][qty]',
    'input_value'  => 2,
    'min_value'    => 0,
    'max_value'    => 10,
    'step'         => 1,
    'placeholder'  => '',
    'inputmode'    => 'numeric',
    'autocomplete' => 'off',
]);

ese_assert(
    str_contains($normalHtml, 'ese-quantity-stepper')
    && str_contains($normalHtml, 'ese-qty-minus')
    && str_contains($normalHtml, 'ese-qty-plus')
    && str_contains($normalHtml, 'type="number"'),
    'Normal number quantity input renders .ese-quantity-stepper with minus and plus buttons'
);

// 2. Hidden / sold-individually input MUST NOT render visible stepper buttons
$hiddenHtml = render_quantity_template($qtyTemplatePath, [
    'args'         => ['product_name' => 'محصول تک‌فروش'],
    'type'         => 'hidden',
    'readonly'     => false,
    'classes'      => [],
    'input_id'     => 'qty_hidden',
    'input_name'   => 'cart[xyz][qty]',
    'input_value'  => 1,
    'min_value'    => 1,
    'max_value'    => 1,
    'step'         => 1,
    'placeholder'  => '',
    'inputmode'    => 'numeric',
    'autocomplete' => 'off',
]);

ese_assert(
    str_contains($hiddenHtml, 'type="hidden"')
    && !str_contains($hiddenHtml, 'ese-qty-minus')
    && !str_contains($hiddenHtml, 'ese-qty-plus')
    && str_contains($hiddenHtml, 'class="quantity hidden"'),
    'Hidden quantity input renders <input type="hidden"> inside .quantity.hidden without +/- buttons'
);

// 3. Stepper handler lives in globally-loaded main.js (not isolated to single-product.js)
$mainJs       = (string) file_get_contents($mainJsPath);
$singleProdJs = (string) file_get_contents($singleProdJsPath);

ese_assert(
    str_contains($mainJs, 'ese-qty-plus') && str_contains($mainJs, 'ese-qty-minus'),
    'assets/js/main.js contains global .ese-qty-plus / .ese-qty-minus click handler for /cart/ and PDP'
);

ese_assert(
    !str_contains($singleProdJs, 'ese-qty-plus') && !str_contains($singleProdJs, 'ese-qty-minus'),
    'assets/js/single-product.js does not duplicate the global stepper click handler'
);

// 4. Execute main.js and main.min.js inside Node.js DOM harness to test actual runtime stepper behavior
$nodeHarness = <<<'JS'
const fs = require('fs');
const vm = require('vm');

function testBundle(filePath) {
    const code = fs.readFileSync(filePath, 'utf8');
    const clickListeners = [];

    function makeNode(attrs = {}, classes = []) {
        return {
            attrs,
            classList: {
                contains: (c) => classes.includes(c),
                add: (...cs) => cs.forEach((c) => { if (!classes.includes(c)) classes.push(c); }),
                remove: (...cs) => cs.forEach((c) => { const i = classes.indexOf(c); if (i >= 0) classes.splice(i, 1); }),
                toggle: (c, f) => {
                    const has = classes.includes(c);
                    const want = f === undefined ? !has : Boolean(f);
                    if (want && !has) classes.push(c);
                    if (!want && has) classes.splice(classes.indexOf(c), 1);
                },
            },
            style: {},
            events: [],
            value: attrs.value ?? '1',
            disabled: false,
            getAttribute(k) { return Object.prototype.hasOwnProperty.call(this.attrs, k) ? this.attrs[k] : null; },
            setAttribute(k, v) { this.attrs[k] = String(v); },
            hasAttribute(k) { return Object.prototype.hasOwnProperty.call(this.attrs, k); },
            addEventListener() {},
            dispatchEvent(ev) { this.events.push(ev.type); },
            querySelector() { return null; },
            querySelectorAll() { return []; },
            closest() { return null; },
        };
    }

    const inputEl = makeNode({ min: '0', max: '5', step: '1', value: '2' }, ['qty', 'ese-qty-input']);
    const stepperEl = makeNode({}, ['quantity', 'ese-quantity-stepper']);
    stepperEl.querySelector = (sel) => (sel.includes('ese-qty-input') || sel.includes('input.qty')) ? inputEl : null;

    const plusBtn = makeNode({}, ['ese-qty-btn', 'ese-qty-plus']);
    plusBtn.closest = (sel) => sel === '.ese-qty-plus' ? plusBtn : (sel === '.ese-quantity-stepper' ? stepperEl : null);

    const minusBtn = makeNode({}, ['ese-qty-btn', 'ese-qty-minus']);
    minusBtn.closest = (sel) => sel === '.ese-qty-minus' ? minusBtn : (sel === '.ese-quantity-stepper' ? stepperEl : null);

    const noopList = Object.assign([], { forEach: () => {} });
    const doc = {
        readyState: 'complete',
        body: makeNode(),
        documentElement: makeNode(),
        addEventListener(type, fn) { if (type === 'click') clickListeners.push(fn); },
        querySelector() { return null; },
        querySelectorAll() { return noopList; },
        getElementById() { return null; },
        createElement() { return makeNode(); },
    };

    const jQueryTriggered = [];
    function jQueryStub(target) {
        return {
            on() { return this; },
            trigger(evName) { jQueryTriggered.push({ target, evName }); return this; },
        };
    }

    const sandbox = {
        window: {
            addEventListener() {},
            matchMedia: () => ({ matches: false }),
            jQuery: jQueryStub,
        },
        document: doc,
        Event: class Event { constructor(type, opts) { this.type = type; this.opts = opts; } },
        IntersectionObserver: class { observe() {} disconnect() {} },
        MutationObserver: class { observe() {} disconnect() {} },
        setTimeout,
        clearTimeout,
        console,
        navigator: { userAgent: 'node' },
        getComputedStyle: () => ({}),
    };
    sandbox.window.document = doc;
    vm.runInNewContext(code, sandbox, { filename: filePath });

    const fireClick = (target) => {
        let prevented = false;
        clickListeners.forEach((fn) => fn({ target, preventDefault: () => { prevented = true; } }));
        return prevented;
    };

    // 2 -> 3 on plus
    fireClick(plusBtn);
    if (String(inputEl.value) !== '3') {
        throw new Error(`${filePath}: expected 2 -> 3 on plus, got ${inputEl.value}`);
    }
    if (!inputEl.events.includes('input') || !inputEl.events.includes('change')) {
        throw new Error(`${filePath}: expected input and change events on plus`);
    }

    // Clamp at max=5
    fireClick(plusBtn);
    fireClick(plusBtn);
    fireClick(plusBtn);
    if (String(inputEl.value) !== '5') {
        throw new Error(`${filePath}: expected clamp at max=5, got ${inputEl.value}`);
    }

    // Decrement down to min=0 (cart allows 0)
    inputEl.value = '1';
    fireClick(minusBtn);
    if (String(inputEl.value) !== '0') {
        throw new Error(`${filePath}: expected 1 -> 0 on minus with min=0, got ${inputEl.value}`);
    }

    // From 0, clicking plus must go 0 -> 1 (not 1 -> 2!)
    fireClick(plusBtn);
    if (String(inputEl.value) !== '1') {
        throw new Error(`${filePath}: expected 0 -> 1 on plus, got ${inputEl.value}`);
    }

    // Clamp at min=0 on minus
    fireClick(minusBtn);
    fireClick(minusBtn);
    if (String(inputEl.value) !== '0') {
        throw new Error(`${filePath}: expected clamp at min=0, got ${inputEl.value}`);
    }

    if (jQueryTriggered.length === 0) {
        throw new Error(`${filePath}: expected jQuery change trigger for WooCommerce cart compatibility`);
    }
}

for (const path of process.argv.slice(2)) {
    testBundle(path);
}
console.log('NODE_STEPPER_OK');
JS;

$tmpHarness = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ese_qty_' . uniqid('', true) . '.cjs';
file_put_contents($tmpHarness, $nodeHarness);
try {
    $cmd = 'node ' . escapeshellarg($tmpHarness) . ' ' . escapeshellarg($mainJsPath) . ' ' . escapeshellarg($mainMinJsPath) . ' 2>&1';
    $nodeOut = [];
    $nodeCode = 0;
    exec($cmd, $nodeOut, $nodeCode);
    $nodeOutStr = implode("\n", $nodeOut);
} finally {
    @unlink($tmpHarness);
}

ese_assert(
    $nodeCode === 0 && str_contains($nodeOutStr, 'NODE_STEPPER_OK'),
    'Node.js DOM harness verifies main.js & main.min.js stepper runtime behavior' . ($nodeCode !== 0 ? " ({$nodeOutStr})" : '')
);

echo "\n=== Result: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
