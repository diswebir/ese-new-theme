<?php
/**
 * Test: Hero Scene Switcher Video Visibility Logic (assets/js/main.js & main.min.js)
 *
 * Verifies in a real Node JS VM with mocked DOM elements that:
 * 1. Scene "0" with a video shows the inline video.
 * 2. Switching to Scene "1" that has a video hides the inline video until Play is clicked.
 * 3. Clicking Play on Scene "1" shows fullscreen video; closing it hides video again.
 * 4. Switching back to Scene "0" shows the inline video again.
 * 5. Switching to Scene "2" without a video keeps the inline video hidden.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

echo "--- RUNNING HERO SCENE VIDEO VISIBILITY TEST ---\n";

$rootDir  = dirname(__DIR__);
$mainJs   = $rootDir . '/assets/js/main.js';
$mainMin  = $rootDir . '/assets/js/main.min.js';

if (!is_file($mainJs) || !is_file($mainMin)) {
    echo "[FAIL] main.js or main.min.js not found.\n";
    exit(1);
}

$nodeCheckOut = [];
$nodeExit     = 0;
exec('node -v 2>&1', $nodeCheckOut, $nodeExit);
if ($nodeExit !== 0) {
    echo "[FAIL] Node.js is required to run JS runtime tests.\n";
    exit(1);
}

$runnerJs = <<<'JS'
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

const targetFile = process.argv[2];
const code = fs.readFileSync(targetFile, 'utf8');

function makeClassList(initial = []) {
    const set = new Set(initial.filter(Boolean));
    return {
        add(...cls) { cls.forEach(c => set.add(c)); },
        remove(...cls) { cls.forEach(c => set.delete(c)); },
        contains(c) { return set.has(c); },
        toString() { return Array.from(set).join(' '); }
    };
}

function makeEl(tag, attrs = {}, classes = []) {
    const listeners = {};
    const attrMap = Object.assign({}, attrs);
    const el = {
        tagName: tag.toUpperCase(),
        style: {},
        muted: true,
        currentTime: 0,
        playbackRate: 1,
        parentElement: null,
        classList: makeClassList(classes),
        className: classes.join(' '),
        textContent: '',
        getAttribute(k) { return Object.prototype.hasOwnProperty.call(attrMap, k) ? attrMap[k] : null; },
        setAttribute(k, v) { attrMap[k] = String(v); },
        removeAttribute(k) { delete attrMap[k]; },
        addEventListener(type, fn) {
            if (!listeners[type]) listeners[type] = [];
            listeners[type].push(fn);
        },
        dispatchClick() {
            const ev = { button: 0, preventDefault() {}, stopPropagation() {} };
            (listeners.click || []).forEach(fn => fn.call(el, ev));
        },
        querySelectorAll() { return []; },
        querySelector() { return null; },
        play() { return Promise.resolve(); },
        pause() {},
        load() {}
    };
    return el;
}

const tablist = makeEl('div', { role: 'tablist' });

const btn0 = makeEl('a', {
    'data-home1-scene-btn': '0',
    'data-scene-video': 'https://example.test/teaser.mp4',
    'data-scene-poster': 'https://example.test/poster0.jpg',
    'data-scene-title': 'Teaser',
    'data-scene-cta': 'About',
    'data-scene-href': '/about/'
});
btn0.parentElement = tablist;

const btn1 = makeEl('button', {
    'data-home1-scene-btn': '1',
    'data-scene-video': 'https://example.test/scene1.mp4',
    'data-scene-poster': 'https://example.test/poster1.jpg',
    'data-scene-title': 'Scene 1',
    'data-scene-cta': 'View',
    'data-scene-href': '/projects/1/'
});
btn1.parentElement = tablist;

const btn2 = makeEl('button', {
    'data-home1-scene-btn': '2',
    'data-scene-video': '',
    'data-scene-poster': 'https://example.test/poster2.jpg',
    'data-scene-title': 'Scene 2',
    'data-scene-cta': 'View',
    'data-scene-href': '/projects/2/'
});
btn2.parentElement = tablist;

const img0 = makeEl('img', { 'data-home1-scene-img': '0' }, ['opacity-100', 'z-10', 'scale-105']);
const img1 = makeEl('img', { 'data-home1-scene-img': '1', 'data-scene-src': 'https://example.test/scene1.jpg' }, ['opacity-0', 'z-0', 'scale-100']);
const img2 = makeEl('img', { 'data-home1-scene-img': '2', 'data-scene-src': 'https://example.test/scene2.jpg' }, ['opacity-0', 'z-0', 'scale-100']);

const videoEl = makeEl('video', {
    'data-home1-inline-video': 'true',
    'data-default-video': 'https://example.test/teaser.mp4',
    src: 'https://example.test/teaser.mp4'
}, ['opacity-100', 'z-10']);

const playBtn = makeEl('button', { 'data-home1-play-trigger': 'true' });
const closeBtn = makeEl('button', { 'data-home1-video-close': 'true' });
const muteBtn = makeEl('button', { 'data-home1-video-mute': 'true' });

const docListeners = {};
const documentMock = {
    readyState: 'complete',
    body: makeEl('body'),
    documentElement: makeEl('html'),
    addEventListener(type, fn) {
        if (!docListeners[type]) docListeners[type] = [];
        docListeners[type].push(fn);
    },
    querySelector(sel) {
        switch (sel) {
            case '[data-home1-inline-video="true"]': return videoEl;
            case '[data-home1-play-trigger="true"]': return playBtn;
            case '[data-home1-video-close="true"]': return closeBtn;
            case '[data-home1-video-mute="true"]': return muteBtn;
            default: return null;
        }
    },
    querySelectorAll(sel) {
        switch (sel) {
            case '[data-home1-scene-btn]': return [btn0, btn1, btn2];
            case '[data-home1-scene-img]': return [img0, img1, img2];
            default: return [];
        }
    },
    getElementById() { return null; }
};

const windowMock = {
    addEventListener() {},
    matchMedia() { return { matches: false, addEventListener() {} }; },
    location: { href: 'https://example.test/', pathname: '/', search: '' },
    scrollY: 0,
    innerWidth: 1280
};

const sandbox = {
    window: windowMock,
    document: documentMock,
    navigator: { userAgent: 'node-test' },
    console,
    setTimeout,
    clearTimeout,
    setInterval,
    clearInterval,
    requestAnimationFrame: (cb) => cb(),
    IntersectionObserver: function () { return { observe() {}, disconnect() {} }; },
    CustomEvent: function (t) { this.type = t; },
    Event: function (t) { this.type = t; },
    URL,
    FormData: function () { this.append = () => {}; }
};
sandbox.window.document = documentMock;
sandbox.globalThis = sandbox;

vm.runInNewContext(code, sandbox, { filename: targetFile });

// 1. Switch to Scene 1 (has video URL, not fullscreen): video must hide so Scene 1 image is visible
btn1.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Scene 1 inline preview must hide <video> (opacity-0)');
assert.strictEqual(videoEl.classList.contains('opacity-100'), false, 'Scene 1 inline preview must remove opacity-100 from <video>');
assert.strictEqual(img1.classList.contains('opacity-100'), true, 'Scene 1 image must be visible');

// 2. Click Play while on Scene 1: fullscreen video must show
playBtn.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-100'), true, 'Fullscreen Play on Scene 1 must show <video>');
assert.strictEqual(videoEl.classList.contains('opacity-0'), false, 'Fullscreen Play on Scene 1 must remove opacity-0');

// 3. Click Close video while on Scene 1: must hide video again and return to Scene 1 image
closeBtn.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Closing fullscreen on Scene 1 must hide <video> again');
assert.strictEqual(videoEl.classList.contains('opacity-100'), false, 'Closing fullscreen on Scene 1 must remove opacity-100');

// 4. Switch back to Scene 0: teaser video must show again
btn0.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-100'), true, 'Returning to Scene 0 must show teaser <video>');
assert.strictEqual(videoEl.classList.contains('opacity-0'), false, 'Returning to Scene 0 must remove opacity-0');

// 5. Switch to Scene 2 (no video): video must hide
btn2.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Scene 2 without video must hide <video>');
assert.strictEqual(img2.classList.contains('opacity-100'), true, 'Scene 2 image must be visible');

console.log('OK:' + targetFile);
JS;

$tmpScript = tempnam(sys_get_temp_dir(), 'ese_hero_vid_');
if ($tmpScript === false) {
    echo "[FAIL] Could not create temp JS runner.\n";
    exit(1);
}
$tmpJsPath = $tmpScript . '.cjs';
@rename($tmpScript, $tmpJsPath);
file_put_contents($tmpJsPath, $runnerJs);

$failures = 0;

foreach (['main.js' => $mainJs, 'main.min.js' => $mainMin] as $label => $filePath) {
    $src = (string) file_get_contents($filePath);
    if (str_contains($src, 'h1IsFullVideo||Boolean(h1ActiveVideoUrl)') || str_contains($src, 'h1IsFullVideo || Boolean(h1ActiveVideoUrl)')) {
        echo "[FAIL] {$label} still contains redundant '|| Boolean(h1ActiveVideoUrl)' tautology.\n";
        $failures++;
    }

    $out  = [];
    $code = 0;
    exec('node ' . escapeshellarg($tmpJsPath) . ' ' . escapeshellarg($filePath) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        echo "[FAIL] {$label} runtime behavior check failed:\n" . implode("\n", $out) . "\n";
        $failures++;
    } else {
        echo "[PASS] {$label} runtime scene/video visibility verified.\n";
    }
}

@unlink($tmpJsPath);

if ($failures > 0) {
    exit(1);
}

echo "[PASS] HeroSceneVideoVisibilityTest passed.\n";
exit(0);
