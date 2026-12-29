<?php
/**
 * Test: Hero Scene Switcher Video Visibility Logic (assets/js/main.js & main.min.js)
 *
 * Verifies in a real Node JS VM with mocked DOM elements that:
 * 1. On initial load + idle warmup (Scene "0"), the hero video stays hidden (no autoplay) and cover image stays visible.
 * 2. Clicking Play on Scene "0" immediately loads/shows the video and starts playback unmuted.
 * 3. Clicking Close on Scene "0" mutes, fades the video out while keeping z-10 over the cover image, then pauses/resets/drops to z-0.
 * 4. Switching to Scene "1" (has video) keeps the video hidden without autoplay and shows Scene "1" image.
 * 5. Clicking Play on Scene "1" shows & plays Scene "1" video; closing fades it out smoothly and pauses/drops to z-0.
 * 6. Switching back to Scene "0" keeps the video hidden without autoplay and shows Scene "0" cover image.
 * 7. Switching to Scene "2" without a video keeps the video hidden and hides the Play button.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

echo "--- RUNNING HERO SCENE VIDEO VISIBILITY TEST ---\n";

$rootDir  = dirname(__DIR__);
// FE-19c: the home hero moved out of main.js into home-hero.js (front page only).
$mainJs   = $rootDir . '/assets/js/home-hero.js';
$mainMin  = $rootDir . '/assets/js/home-hero.min.js';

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
        readyState: 1,
        parentElement: null,
        classList: makeClassList(classes),
        className: classes.join(' '),
        textContent: '',
        playCalls: 0,
        pauseCalls: 0,
        loadCalls: 0,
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
        play() { el.playCalls += 1; return Promise.resolve(); },
        pause() { el.pauseCalls += 1; },
        load() { el.loadCalls += 1; }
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
    preload: 'none'
}, ['opacity-0', 'z-0', 'pointer-events-none']);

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

let nextTimerId = 1;
const pendingTimers = new Map();
function mockSetTimeout(fn, ms) {
    const id = nextTimerId++;
    pendingTimers.set(id, { fn, ms });
    return id;
}
function mockClearTimeout(id) {
    pendingTimers.delete(id);
}
function flushTimers(minMs = 0) {
    for (const [id, entry] of Array.from(pendingTimers.entries())) {
        if (entry.ms >= minMs) {
            pendingTimers.delete(id);
            entry.fn();
        }
    }
}

const windowMock = {
    addEventListener() {},
    matchMedia() { return { matches: false, addEventListener() {} }; },
    location: { href: 'https://example.test/', pathname: '/', search: '' },
    scrollY: 0,
    innerWidth: 1280,
    setTimeout: mockSetTimeout,
    clearTimeout: mockClearTimeout,
    requestIdleCallback(cb) { mockSetTimeout(cb, 200); }
};

const sandbox = {
    window: windowMock,
    document: documentMock,
    navigator: { userAgent: 'node-test' },
    console,
    setTimeout: mockSetTimeout,
    clearTimeout: mockClearTimeout,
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

// 1. Initial load + idle warmup (Scene 0): must NOT autoplay; cover image stays visible
flushTimers(0);
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Initial load must keep <video> hidden (opacity-0)');
assert.strictEqual(videoEl.classList.contains('z-0'), true, 'Initial load must keep <video> at z-0');
assert.strictEqual(videoEl.playCalls, 0, 'Initial load & idle warmup must NOT call video.play()');
assert.strictEqual(videoEl.getAttribute('src'), 'https://example.test/teaser.mp4', 'Idle warmup should attach default video src for instant play');
assert.strictEqual(img0.classList.contains('opacity-100'), true, 'Cover image img0 must stay visible on initial load');
assert.strictEqual(playBtn.classList.contains('hidden'), false, 'Play button must stay visible on Scene 0');

// 2. Click Play on Scene 0: video immediately loads, shows, unmutes, and plays
playBtn.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-100'), true, 'Clicking Play on Scene 0 must show <video>');
assert.strictEqual(videoEl.classList.contains('z-10'), true, 'Clicking Play on Scene 0 must bring <video> to z-10');
assert.strictEqual(videoEl.getAttribute('src'), 'https://example.test/teaser.mp4', 'Play on Scene 0 must use teaser src');
assert.strictEqual(videoEl.getAttribute('preload'), 'auto', 'Play on Scene 0 must upgrade preload to auto');
assert.strictEqual(videoEl.muted, false, 'Play on Scene 0 must unmute video');
assert.strictEqual(videoEl.playCalls, 1, 'Play on Scene 0 must invoke play() once');

// 3. Click Close on Scene 0: mute immediately, fade out over cover (keep z-10), then pause/reset/drop to z-0
videoEl.currentTime = 4.2;
const pausesBeforeClose0 = videoEl.pauseCalls;
closeBtn.dispatchClick();
assert.strictEqual(videoEl.muted, true, 'Closing video on Scene 0 must mute immediately');
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Closing video on Scene 0 must fade out (opacity-0)');
assert.strictEqual(videoEl.classList.contains('pointer-events-none'), true, 'Closing video on Scene 0 must disable pointer events');
assert.strictEqual(videoEl.classList.contains('z-10'), true, 'Closing video must remain z-10 during fade-out over cover image');
assert.strictEqual(videoEl.playCalls, 1, 'Closing video must NOT restart play()');
assert.strictEqual(img0.classList.contains('opacity-100'), true, 'Cover image img0 must be visible behind fading video');
flushTimers(700);
assert.strictEqual(videoEl.pauseCalls, pausesBeforeClose0 + 1, 'Close fade-out completion must call pause()');
assert.strictEqual(videoEl.currentTime, 0, 'Close fade-out completion must reset currentTime to 0');
assert.strictEqual(videoEl.classList.contains('z-0'), true, 'Close fade-out completion must move <video> back to z-0');
assert.strictEqual(videoEl.classList.contains('z-10'), false, 'Close fade-out completion must remove z-10');

// 4. Switch to Scene 1 (has video URL): video stays hidden without autoplay and Scene 1 image is visible
const playsBeforeScene1 = videoEl.playCalls;
btn1.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Scene 1 preview must keep <video> hidden (opacity-0)');
assert.strictEqual(videoEl.classList.contains('z-0'), true, 'Scene 1 preview must keep <video> at z-0');
assert.strictEqual(videoEl.playCalls, playsBeforeScene1, 'Switching to Scene 1 must NOT autoplay');
assert.strictEqual(img1.classList.contains('opacity-100'), true, 'Scene 1 image must be visible');
assert.strictEqual(playBtn.classList.contains('hidden'), false, 'Play button must stay visible on Scene 1');

// 5. Click Play while on Scene 1: fullscreen video must show & play Scene 1 video
playBtn.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-100'), true, 'Fullscreen Play on Scene 1 must show <video>');
assert.strictEqual(videoEl.classList.contains('z-10'), true, 'Fullscreen Play on Scene 1 must raise <video> to z-10');
assert.strictEqual(videoEl.getAttribute('src'), 'https://example.test/scene1.mp4', 'Play on Scene 1 must switch src to scene1.mp4');
assert.strictEqual(videoEl.playCalls, playsBeforeScene1 + 1, 'Play on Scene 1 must increment playCalls by 1');

// 6. Click Close video while on Scene 1: fade out smoothly over img1 then pause and drop to z-0
const pausesBeforeClose1 = videoEl.pauseCalls;
closeBtn.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Closing fullscreen on Scene 1 must fade out <video>');
assert.strictEqual(videoEl.classList.contains('z-10'), true, 'Closing Scene 1 must keep z-10 during fade-out');
assert.strictEqual(img1.classList.contains('opacity-100'), true, 'Scene 1 image must be visible during close fade-out');
flushTimers(700);
assert.strictEqual(videoEl.pauseCalls, pausesBeforeClose1 + 1, 'Closing Scene 1 fade-out must call pause()');
assert.strictEqual(videoEl.classList.contains('z-0'), true, 'Closing Scene 1 fade-out must move <video> to z-0');

// 7. Switch back to Scene 0: must stay hidden without autoplay; cover image visible
const playsBeforeReturn0 = videoEl.playCalls;
btn0.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Returning to Scene 0 must keep <video> hidden (no autoplay)');
assert.strictEqual(videoEl.playCalls, playsBeforeReturn0, 'Returning to Scene 0 must NOT call play()');
assert.strictEqual(img0.classList.contains('opacity-100'), true, 'Returning to Scene 0 must show cover image img0');

// 8. Switch to Scene 2 (no video): video stays hidden & Play button hides
btn2.dispatchClick();
assert.strictEqual(videoEl.classList.contains('opacity-0'), true, 'Scene 2 without video must hide <video>');
assert.strictEqual(playBtn.classList.contains('hidden'), true, 'Scene 2 without video must hide Play button');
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

foreach (['home-hero.js' => $mainJs, 'home-hero.min.js' => $mainMin] as $label => $filePath) {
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
