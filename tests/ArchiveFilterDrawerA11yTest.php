<?php
/**
 * Issue #42 (W4-2 follow-up): the mobile filter drawer that borrows the sidebar filter panel.
 *
 * Runs assets/js/archive-ui.js and archive-ui.min.js in Node against a small fake DOM and checks:
 *   1. resize to desktop (matchMedia min-width:1024px) closes the drawer and hands the panel back to the sidebar;
 *   2. a drawer opened without a click (class "hidden" removed by code) still receives the panel;
 *   3. focus moves into the drawer on open, Tab/Shift+Tab are trapped inside it, and focus returns to the opener on close;
 *   4. aria-expanded on the openers and aria-hidden on the drawer follow the open/closed state.
 *
 * Usage: php tests/ArchiveFilterDrawerA11yTest.php
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

$root    = dirname(__DIR__);
$passed  = 0;
$failed  = 0;

function afd_check(bool $ok, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== #42 Archive filter drawer: resize, programmatic open, focus, ARIA ===\n";

$harness = <<<'JS'
const fs = require('fs');
const vm = require('vm');

function run(filePath) {
    const code = fs.readFileSync(filePath, 'utf8');
    const docListeners = { capture: {}, bubble: {} };
    const observers = [];
    const mqls = {};
    const doc = { readyState: 'loading', activeElement: null };

    function matchSimple(el, sel) {
        if (!el || el.nodeType !== 1) return false;
        let m;
        let rest = sel.trim();
        const notRe = /:not\(([^)]*)\)/g;
        const nots = [];
        rest = rest.replace(notRe, (_, inner) => { nots.push(inner); return ''; });
        if (/:/.test(rest)) return false;
        const tagM = rest.match(/^[a-z][a-z0-9]*/i);
        if (tagM) { if (el.tagName !== tagM[0].toUpperCase()) return false; rest = rest.slice(tagM[0].length); }
        const re = /\.([\w-]+)|\[([\w-]+)(?:="([^"]*)")?\]/g;
        while ((m = re.exec(rest)) !== null) {
            if (m[1] !== undefined) { if (!el.classes.includes(m[1])) return false; }
            else if (m[3] !== undefined) { if (el.getAttribute(m[2]) !== m[3]) return false; }
            else if (!el.hasAttribute(m[2])) return false;
        }
        return nots.every((n) => !matchSimple(el, n));
    }
    function matches(el, selector) { return selector.split(',').some((s) => matchSimple(el, s)); }

    class Node_ {
        constructor(tag, attrs = {}, classes = []) {
            this.nodeType = 1; this.tagName = tag.toUpperCase(); this.attrs = Object.assign({}, attrs);
            this.classes = classes.slice(); this.childNodes = []; this.parentNode = null; this.style = {};
            this.listeners = {}; this.disabled = false; this.type = attrs.type || '';
            const self = this;
            this.classList = {
                contains: (c) => self.classes.includes(c),
                add: (...cs) => { cs.forEach((c) => { if (!self.classes.includes(c)) self.classes.push(c); }); self._mut(); },
                remove: (...cs) => { cs.forEach((c) => { const i = self.classes.indexOf(c); if (i >= 0) self.classes.splice(i, 1); }); self._mut(); },
                toggle: (c, f) => { const has = self.classes.includes(c); const want = f === undefined ? !has : !!f; if (want && !has) self.classes.push(c); if (!want && has) self.classes.splice(self.classes.indexOf(c), 1); self._mut(); return want; },
            };
        }
        _mut() { observers.forEach((o) => { if (o.target === this) o.pending = true; }); }
        get children() { return this.childNodes.filter((n) => n.nodeType === 1); }
        get firstElementChild() { return this.children[0] || null; }
        get nextSibling() { if (!this.parentNode) return null; const s = this.parentNode.childNodes; return s[s.indexOf(this) + 1] || null; }
        getAttribute(k) { return Object.prototype.hasOwnProperty.call(this.attrs, k) ? this.attrs[k] : null; }
        setAttribute(k, v) { this.attrs[k] = String(v); if (k === 'class') { this.classes = String(v).split(/\s+/).filter(Boolean); this._mut(); } }
        removeAttribute(k) { delete this.attrs[k]; }
        hasAttribute(k) { return Object.prototype.hasOwnProperty.call(this.attrs, k); }
        _detach() { if (this.parentNode) { const s = this.parentNode.childNodes; s.splice(s.indexOf(this), 1); this.parentNode = null; } }
        appendChild(n) { n._detach(); n.parentNode = this; this.childNodes.push(n); return n; }
        insertBefore(n, ref) { n._detach(); n.parentNode = this; const i = ref ? this.childNodes.indexOf(ref) : -1; if (i < 0) this.childNodes.push(n); else this.childNodes.splice(i, 0, n); return n; }
        removeChild(n) { n._detach(); return n; }
        contains(n) { for (let c = n; c; c = c.parentNode) if (c === this) return true; return false; }
        closest(sel) { for (let c = this; c && c.nodeType === 1; c = c.parentNode) if (matches(c, sel)) return c; return null; }
        _all() { const out = []; const walk = (n) => n.childNodes.forEach((c) => { if (c.nodeType === 1) { out.push(c); walk(c); } }); walk(this); return out; }
        querySelectorAll(sel) { return this._all().filter((n) => matches(n, sel)); }
        querySelector(sel) { return this.querySelectorAll(sel)[0] || null; }
        addEventListener(t, fn) { (this.listeners[t] = this.listeners[t] || []).push(fn); }
        removeEventListener(t, fn) { const l = this.listeners[t] || []; const i = l.indexOf(fn); if (i >= 0) l.splice(i, 1); }
        focus() { doc.activeElement = this; }
        blur() { if (doc.activeElement === this) doc.activeElement = doc.body; }
        getClientRects() { for (let c = this; c && c.nodeType === 1; c = c.parentNode) if (c.classes.includes('hidden')) return []; return [{}]; }
        getBoundingClientRect() { return { top: 0, left: 0, width: 10, height: 10, bottom: 10, right: 10 }; }
        get offsetParent() { return this.getClientRects().length ? doc.body : null; }
        get scrollHeight() { return 0; }
    }
    const el = (tag, attrs, classes, kids = []) => { const n = new Node_(tag, attrs, classes); kids.forEach((k) => n.appendChild(k)); return n; };

    const body = el('body');
    doc.body = body; doc.documentElement = el('html'); doc.activeElement = body;
    const search = el('input', { type: 'text' });
    const priceBtn = el('button', { type: 'button' });
    const panel = el('div', { 'data-archive-filters': 'true' }, ['space-y-5'], [search, priceBtn]);
    const aside = el('aside', {}, ['hidden', 'lg:block'], [panel]);
    const opener = el('button', { type: 'button', 'data-archive-drawer-open': 'true' });
    const fab = el('button', { type: 'button', 'data-archive-drawer-open': 'true' });
    const closeX = el('button', { type: 'button', 'data-archive-drawer-close': 'true', 'aria-label': 'close' });
    const slot = el('div', { 'data-archive-drawer-body': 'true' });
    const apply = el('button', { type: 'button', 'data-archive-drawer-close': 'true' });
    const backdrop = el('div', { 'data-archive-drawer-backdrop': 'true' }, ['opacity-0']);
    const dpanel = el('div', { 'data-archive-drawer-panel': 'true' }, ['translate-y-full'], [el('div', {}, [], [closeX]), slot, el('div', {}, [], [apply])]);
    const drawer = el('div', { 'data-archive-drawer': 'true', role: 'dialog', 'aria-modal': 'true' }, ['hidden', 'fixed', 'lg:hidden'], [backdrop, dpanel]);
    [opener, aside, fab, drawer].forEach((n) => body.appendChild(n));

    Object.assign(doc, {
        addEventListener(t, fn, opts) { const cap = opts === true || (opts && opts.capture); const b = cap ? docListeners.capture : docListeners.bubble; (b[t] = b[t] || []).push(fn); },
        removeEventListener() {},
        querySelector: (s) => body.querySelector(s),
        querySelectorAll: (s) => body.querySelectorAll(s),
        getElementById: () => null,
        createElement: (t) => el(t),
        createComment: (t) => ({ nodeType: 8, data: t, parentNode: null, _detach: Node_.prototype._detach }),
    });

    function flush() {
        for (let guard = 0; guard < 10; guard++) {
            const due = observers.filter((o) => o.pending);
            if (!due.length) return;
            due.forEach((o) => { o.pending = false; o.cb([{ type: 'attributes', attributeName: 'class', target: o.target }], o); });
        }
    }
    function event(type, target, extra = {}) {
        let stopped = false; let prevented = false;
        const ev = Object.assign({ type, target, currentTarget: null, preventDefault() { prevented = true; this.defaultPrevented = true; }, stopPropagation() { stopped = true; }, defaultPrevented: false }, extra);
        (docListeners.capture[type] || []).slice().forEach((fn) => fn.call(doc, ev));
        for (let c = target; c && c.nodeType === 1 && !stopped; c = c.parentNode) {
            ev.currentTarget = c;
            (c.listeners[type] || []).slice().forEach((fn) => fn.call(c, ev));
        }
        if (!stopped) (docListeners.bubble[type] || []).slice().forEach((fn) => fn.call(doc, ev));
        flush();
        return { prevented };
    }
    const click = (t) => event('click', t);
    const key = (k, shift = false) => event('keydown', doc.activeElement || body, { key: k, shiftKey: shift });

    function mql(q) {
        if (!mqls[q]) {
            const o = { media: q, matches: false, listeners: [], addEventListener(t, fn) { if (t === 'change') this.listeners.push(fn); }, removeEventListener() {}, addListener(fn) { this.listeners.push(fn); }, removeListener() {} };
            mqls[q] = o;
        }
        return mqls[q];
    }
    const desktop = () => Object.keys(mqls).filter((q) => /min-width:\s*1024px/.test(q)).map((q) => mqls[q]);
    const win = {
        addEventListener() {}, removeEventListener() {}, matchMedia: mql, innerWidth: 375, erfanSanatI18n: {},
        requestAnimationFrame: (fn) => { fn(); return 1; },
    };
    const sandbox = {
        window: win, document: doc, console, setTimeout, clearTimeout, setInterval, clearInterval,
        requestAnimationFrame: win.requestAnimationFrame,
        MutationObserver: class { constructor(cb) { this.cb = cb; } observe(target) { observers.push({ cb: this.cb, target, pending: false }); } disconnect() {} },
        IntersectionObserver: class { observe() {} unobserve() {} disconnect() {} },
        navigator: { userAgent: 'node' }, getComputedStyle: () => ({}), Set, Array, Object,
    };
    win.document = doc;
    vm.runInNewContext(code, sandbox, { filename: filePath });
    doc.readyState = 'complete';
    (docListeners.bubble.DOMContentLoaded || []).slice().forEach((fn) => fn.call(doc, { type: 'DOMContentLoaded' }));
    flush();

    const results = [];
    const check = (ok, label) => results.push((ok ? 'OK ' : 'NO ') + label);
    const wait = (ms) => new Promise((r) => setTimeout(r, ms));
    const isOpen = () => !drawer.classes.includes('hidden');

    return (async () => {
        // ARIA initial state
        check(opener.getAttribute('aria-expanded') === 'false' && fab.getAttribute('aria-expanded') === 'false', 'aria: openers start aria-expanded=false');
        check(drawer.getAttribute('aria-hidden') === 'true', 'aria: closed drawer has aria-hidden=true');

        // 3 + 4: open with the toolbar button
        opener.focus();
        click(opener);
        check(isOpen() && panel.parentNode === slot, 'open by click: drawer visible and panel moved into its body');
        check(opener.getAttribute('aria-expanded') === 'true' && fab.getAttribute('aria-expanded') === 'true', 'aria: openers aria-expanded=true while open');
        check(drawer.getAttribute('aria-hidden') !== 'true', 'aria: open drawer is not aria-hidden');
        check(drawer.contains(doc.activeElement), 'focus: moves into the drawer on open');

        // Focus trap
        apply.focus();
        const tab = key('Tab');
        check(tab.prevented && doc.activeElement === closeX, 'focus trap: Tab on the last control wraps to the first');
        closeX.focus();
        const stab = key('Tab', true);
        check(stab.prevented && doc.activeElement === apply, 'focus trap: Shift+Tab on the first control wraps to the last');

        // Close and restore
        click(closeX);
        await wait(350);
        flush();
        check(!isOpen() && panel.parentNode === aside, 'close: drawer hidden and panel back in the sidebar');
        check(doc.activeElement === opener, 'focus: returns to the opener on close');
        check(opener.getAttribute('aria-expanded') === 'false' && drawer.getAttribute('aria-hidden') === 'true', 'aria: reset after close');

        // 2: programmatic open (no click)
        drawer.classList.remove('hidden');
        drawer.classList.add('flex');
        flush();
        check(panel.parentNode === slot, 'programmatic open: panel moved in without a click');
        check(opener.getAttribute('aria-expanded') === 'true' && drawer.getAttribute('aria-hidden') !== 'true', 'aria: follows programmatic open');
        drawer.classList.add('hidden');
        drawer.classList.remove('flex');
        flush();
        check(panel.parentNode === aside, 'programmatic close: panel handed back');

        // 1: resize to desktop while open
        fab.focus();
        click(fab);
        check(panel.parentNode === slot, 'resize: precondition — panel in the open drawer');
        const mqs = desktop();
        check(mqs.length > 0 && mqs.every((m) => m.listeners.length > 0), 'resize: listens to matchMedia(min-width: 1024px) changes');
        mqs.forEach((m) => { m.matches = true; m.listeners.slice().forEach((fn) => fn({ matches: true, media: m.media })); });
        flush();
        check(panel.parentNode === aside, 'resize to desktop: panel back in the sidebar <aside> at once');
        await wait(350);
        flush();
        check(!isOpen() && body.style.overflow === '', 'resize to desktop: drawer closed and page scroll unlocked');
        return results;
    })();
}

(async () => {
    let bad = 0;
    for (const p of process.argv.slice(2)) {
        let res;
        try { res = await run(p); } catch (e) { res = ['NO crashed: ' + (e && e.stack || e)]; }
        res.forEach((r) => { console.log(p.split('/').pop() + ' :: ' + r); if (r.startsWith('NO')) bad++; });
    }
    process.exit(bad ? 1 : 0);
})();
JS;

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ese_drawer_' . uniqid('', true) . '.cjs';
file_put_contents($tmp, $harness);
$files = [$root . '/assets/js/archive-ui.js', $root . '/assets/js/archive-ui.min.js'];
$out   = [];
$code  = 0;
exec('node ' . escapeshellarg($tmp) . ' ' . implode(' ', array_map('escapeshellarg', $files)) . ' 2>&1', $out, $code);
@unlink($tmp);

if ($out === []) {
    afd_check(false, 'node harness produced output', 'exit ' . $code);
}
foreach ($out as $line) {
    if (preg_match('/^(\S+) :: (OK|NO) (.*)$/', $line, $m)) {
        afd_check($m[2] === 'OK', $m[1] . ': ' . $m[3]);
    } else {
        echo "  {$line}\n";
    }
}
afd_check($code === 0 || $failed > 0, 'node harness exit code', (string) $code);

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
