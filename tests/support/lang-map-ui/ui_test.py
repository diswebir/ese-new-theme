"""Browser tests for the language-map admin screen and header switcher (#33 UI).

Run through tests/LanguageMapUiBrowserTest.php (php tests/run-all.php). Usage:
    python3 ui_test.py <admin.html> <header.html> [<admin-off.html>]
Env: LM_UI_ONLY=B-1,B-4 runs only those cases; LM_UI_SHOTS=<dir> saves screenshots.
Prints one [PASS]/[FAIL] line per assertion, like the PHP suites.
"""
import importlib
import json
import os
import sys
import time

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import fake_ajax as fake  # noqa: E402
from playwright.sync_api import sync_playwright  # noqa: E402

ADMIN = 'file://' + os.path.abspath(sys.argv[1])
HEADER = 'file://' + os.path.abspath(sys.argv[2])
# the header with the switcher at the start of the desktop actions (lang_switcher_position = actions_start)
HEADER_START = 'file://' + os.path.abspath(os.environ.get('LM_UI_HEADER_START') or sys.argv[2])
ONLY = [x.strip() for x in os.environ.get('LM_UI_ONLY', '').split(',') if x.strip()]
SHOTS = os.environ.get('LM_UI_SHOTS', '')
RES = {'p': 0, 'f': 0}
CASES = []


def check(ok, label, detail=''):
    if ok:
        RES['p'] += 1
        print(' [PASS] ' + label)
    else:
        RES['f'] += 1
        print(' [FAIL] ' + label + ((' — ' + str(detail)) if detail != '' else ''))


def case(cid):
    def deco(fn):
        CASES.append((cid, fn))
        return fn
    return deco


def shot(p, name, **kw):
    if SHOTS:
        os.makedirs(SHOTS, exist_ok=True)
        p.screenshot(path=os.path.join(SHOTS, name), **kw)


def fresh(b, w=1440, h=900, url=None, **ctx):
    importlib.reload(fake)
    c = b.new_context(viewport={'width': w, 'height': h}, **ctx)
    p = c.new_page()
    p.set_default_timeout(5000)
    p.errs = []
    p.on('pageerror', lambda e: p.errs.append(str(e)))
    fake.install(p)
    p.goto(url or ADMIN)
    if not url:
        p.wait_for_selector('#rows tr[data-key]', timeout=5000)
    p.wait_for_timeout(150)
    return c, p


def saves():
    return fake.STATE['calls'].count('es_lm_save')


def active(p):
    return p.evaluate("""() => { const a = document.activeElement; if (!a) return null;
        return {tag: a.tagName, id: a.id, key: a.getAttribute('data-key') || (a.closest('tr') && a.closest('tr').getAttribute('data-key')),
                l: a.getAttribute('data-l'), cls: a.className && a.className.baseVal === undefined ? a.className : '', act: a.getAttribute('data-act')}; }""")


ROW5 = '#rows tr:nth-child(5)'


# ------------------------------------------------------------------ B-1 / B-19
@case('B-1')
def t_b1(b):
    for mode in ('nonce', 'net'):
        c, p = fresh(b)
        p.click(ROW5 + ' td.c-ar [data-act=edit]')
        p.keyboard.type('http://ese-new-theme.test/ar/certificates/')
        fake.STATE['fail'] = mode
        fake.STATE['fail_actions'] = ['es_lm_save']
        p.keyboard.press('Enter')
        p.wait_for_timeout(3000)
        n = saves()
        check(n == 1, f'B-1 [{mode}] a failed save is sent once, not retried in a loop', f'{n} es_lm_save in 3 s')
        msg = p.inner_text('#edMsg') if p.locator('#edMsg').count() else ''
        check(msg.strip() != '', f'B-1 [{mode}] the error shows under the field', repr(msg))
        p.click('#q')
        p.wait_for_timeout(1500)
        a = active(p)
        check(a and a['id'] == 'q', f'B-1 [{mode}] focus stays where the user puts it (search box)', a)
        check(saves() == 1, f'B-1 [{mode}] leaving the failed editor does not auto-retry', f'{saves()} saves')
        if mode == 'nonce':
            shot(p, 'admin-save-error-d.png')
        c.close()


@case('B-19')
def t_b19(b):
    c, p = fresh(b)
    p.click('#rows tr:nth-child(4) .t-link')
    p.wait_for_selector('#drBody [data-final]', timeout=3000)
    fake.STATE['fail'] = 'nonce'
    fake.STATE['fail_actions'] = ['es_lm_save']
    p.click('#drBody [data-final]')
    p.wait_for_timeout(900)
    is_open = p.evaluate("document.getElementById('drawer').open")
    check(is_open, 'B-19 a failed «use final URL» keeps the drawer open')
    txt = p.inner_text('#drawer') if is_open else ''
    check('نشست' in txt, 'B-19 and shows the error inside the drawer', txt[-200:])
    c.close()


# ------------------------------------------------------------------ B-4
@case('B-4')
def t_b4(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w)
        key5 = p.get_attribute(ROW5, 'data-key')
        p.click(ROW5 + ' td.c-ar [data-act=edit]')
        p.keyboard.type('http://ese-new-theme.test/ar/certificates/')
        p.keyboard.press('Enter')
        p.wait_for_timeout(2000)
        a = active(p)
        check(a and a['key'] == key5 and a['l'] == 'ar' and a['act'] == 'edit', f'B-4 [{tag}] after Enter-save (and the reload + flash) focus is back on the same cell', a)
        c.close()
    c, p = fresh(b)
    key3 = p.get_attribute('#rows tr:nth-child(3)', 'data-key')
    p.focus('#rows tr:nth-child(3) [data-act=accept]')
    p.keyboard.press('Enter')
    p.wait_for_timeout(2000)
    a = active(p)
    check(a and a['key'] == key3 and a['l'] == 'ar', 'B-4 after «پذیرش» focus is on the accepted cell', a)
    key4 = p.get_attribute('#rows tr:nth-child(4)', 'data-key')
    p.focus('#rows tr:nth-child(4) .t-link')
    p.keyboard.press('Enter')
    p.wait_for_selector('#drBody [data-final]', timeout=3000)
    p.focus('#drBody [data-final]')
    p.keyboard.press('Enter')
    p.wait_for_timeout(2000)
    a = active(p)
    check(a and a['key'] == key4 and 't-link' in (a['cls'] or ''), 'B-4 after «جایگزینی با آدرس نهایی» focus returns to the row title', a)
    for btn in ('#bulkNone', '#bulkClear'):
        p.check('#rows tr:nth-child(2) [data-act=sel]')
        p.wait_for_timeout(100)
        p.focus(btn)
        p.keyboard.press('Enter')
        p.wait_for_timeout(1500)
        a = active(p)
        check(a and a['id'] == 'chkAll', f'B-4 after {btn} hides the bulk bar focus moves to «select all»', a)
    p.check('#rows tr:nth-child(2) [data-act=sel]')
    p.wait_for_timeout(100)
    p.keyboard.press('Escape')
    p.wait_for_timeout(300)
    a = active(p)
    check(a and a['id'] == 'chkAll', 'B-4 Esc clears the selection and focus moves to «select all»', a)
    c.close()


# ------------------------------------------------------------------ B-5
@case('B-5')
def t_b5(b):
    for trial in range(3):
        c, p = fresh(b)
        fake.STATE['delay'] = 0.8
        p.click('#q')
        p.keyboard.type('چراغ')
        p.wait_for_timeout(350)
        p.keyboard.type(' پار', delay=150)
        p.wait_for_timeout(100)
        p.keyboard.type('کی', delay=150)
        p.wait_for_timeout(3000)
        v = p.input_value('#q')
        check(v == 'چراغ پارکی', f'B-5 trial {trial + 1}: the search box keeps exactly what was typed under 0.8 s latency', repr(v))
        if trial == 0:
            p.wait_for_timeout(2500)
            n = p.locator('#rows tr[data-key]').count()
            check(n >= 1, 'B-5 and the rows filter to «چراغ پارکی»', n)
        c.close()


# ------------------------------------------------------------------ B-6
@case('B-6')
def t_b6(b):
    c, p = fresh(b)
    fake.STATE['delay'] = 0.4
    p.evaluate("() => { const b = document.getElementById('btnCheck'); b.click(); b.click(); }")
    p.wait_for_selector('#prog:not([hidden])', timeout=3000)
    seen = []
    for _ in range(6):
        p.wait_for_timeout(60)
        # one evaluate, so the pair is read at a single moment (B2-19 resets the button with the toast)
        seen.append(tuple(p.evaluate("() => [!document.getElementById('prog').hidden, document.getElementById('btnCheck').disabled]")))
        if not seen[-1][0]:
            break
    done_while_running = p.evaluate("() => /\u062a\u0645\u0627\u0645/.test(document.getElementById('toasts').innerText) && !document.getElementById('prog').hidden")
    check(all(d for v, d in seen if v) and not done_while_running, 'B-6 while the progress bar shows the button stays disabled and no «done» toast appears', seen)
    p.wait_for_timeout(5000)
    calls = fake.STATE['calls']
    check(calls.count('es_lm_check_queue') == 1, 'B-6 a double click on «بررسی لینک‌ها» starts one run', calls.count('es_lm_check_queue'))
    toasts = p.inner_text('#toasts')
    check(toasts.count('\n') <= 1 and p.inner_text('#btnCheck').strip() != '', 'B-6 one «done» toast, and the button is back to its label', repr(toasts))
    check(not p.is_disabled('#btnCheck'), 'B-6 the button is enabled again after the run')
    c.close()
    for sel, setup in (('#acceptHigh', None), ('#bulkSug', 'sel'), ('#bulkClear', 'sel')):
        c, p = fresh(b)
        if setup == 'sel':
            p.check('#rows tr:nth-child(7) [data-act=sel]')
            p.wait_for_timeout(100)
        fake.STATE['delay'] = 0.4
        fake.STATE['calls'].clear()
        p.evaluate("(s) => { const b = document.querySelector(s); b.click(); b.click(); }", sel)
        p.wait_for_timeout(2500)
        n = fake.STATE['calls'].count('es_lm_bulk')
        check(n == 1, f'B-6 a double click on {sel} sends one es_lm_bulk', n)
        c.close()
    c, p = fresh(b)
    p.click('#btnImport')
    p.set_input_files('#impFile', files=[{'name': 'x.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_selector('#impDiff:not([hidden])', timeout=3000)
    fake.STATE['delay'] = 0.4
    p.evaluate("() => { const b = document.getElementById('impApply'); b.click(); b.click(); }")
    p.wait_for_timeout(1500)
    n = fake.STATE['calls'].count('es_lm_import_apply')
    check(n == 1, 'B-6 a double click on «اعمال» applies the import once', n)
    c.close()


# ------------------------------------------------------------------ B-7 / B-20
@case('B-7')
def t_b7(b):
    importlib.reload(fake)
    c = b.new_context(viewport={'width': 1440, 'height': 900})
    p = c.new_page()
    fake.install(p)
    fake.STATE['fail'] = 'net'
    p.goto(ADMIN)
    p.wait_for_timeout(1000)
    err_vis = p.locator('#loadError').count() and p.is_visible('#loadError')
    check(bool(err_vis) and not p.is_visible('#emptyState'), 'B-7 a failed list load shows an error state, not «no rows match these filters»')
    shot(p, 'admin-neterror-d.png')
    allt = p.inner_text('.es-lm') + p.inner_text('#toasts')
    check('Failed to fetch' not in allt and 'TypeError' not in allt, 'B-7 a network failure is reported in Persian, never the browser\'s English TypeError', allt[-300:])
    alert = p.locator('[role=alert]').all_inner_texts()
    check(any(t.strip() for t in alert), 'B-7 the error is announced in a role=alert region', alert)
    fake.STATE['fail'] = None
    if err_vis:
        p.click('#loadRetry')
        p.wait_for_timeout(800)
    check(p.locator('#rows tr[data-key]').count() > 0 and not p.is_visible('#loadError'), 'B-7 «تلاش دوباره» reloads the table')
    fake.STATE['fail'] = 'net'
    fake.STATE['fail_actions'] = ['es_lm_dismiss']
    p.click('#rows tr:nth-child(3) [data-act=dismiss]')
    p.wait_for_timeout(600)
    icon = p.evaluate("() => { const t = document.querySelector('.toast.is-error use'); return t ? t.getAttribute('href') : null; }")
    check(icon is not None and 'warn' in icon, 'B-7 error toasts use the warning icon, not the success check', icon)
    in_alert = p.evaluate("() => !!document.querySelector('[role=alert] .toast.is-error')")
    check(in_alert, 'B-7 and sit in the assertive role=alert region')
    fake.STATE['fail_actions'] = None
    fake.STATE['fail'] = 'html'
    p.click('#statusChips [data-status=bad]')
    p.wait_for_timeout(800)
    t = p.inner_text('#toasts') + ' '.join(p.locator('[role=alert]').all_inner_texts())
    check('Fatal' not in t and t.strip() != '', 'B-7 an HTML 500 answer shows the Persian network message', t[-200:])
    c.close()


@case('B-20')
def t_b20(b):
    c, p = fresh(b)
    p.click('#btnImport')
    p.set_input_files('#impFile', files=[{'name': 'x.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_selector('#impDiff:not([hidden])', timeout=3000)
    fake.STATE['fail'] = 'nonce'
    fake.STATE['fail_actions'] = ['es_lm_import_apply']
    p.click('#impApply')
    p.wait_for_timeout(800)
    check(p.is_visible('#impDrop'), 'B-20 after a failed apply the file picker is back, so a new file can be chosen')
    check('نشست' in p.inner_text('#impMsg'), 'B-20 and the error message is kept', p.inner_text('#impMsg'))
    check(p.is_disabled('#impApply'), 'B-20 «اعمال» stays disabled until a new preview exists')
    fake.STATE['fail'] = None
    p.set_input_files('#impFile', files=[{'name': 'y.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_timeout(800)
    check(not p.is_disabled('#impApply'), 'B-20 a new file gives a new preview without closing the dialog')
    c.close()


# ------------------------------------------------------------------ B-2
@case('B-2')
def t_b2(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w)
        r2 = '#rows tr:nth-child(2)'
        u = p.inner_text(r2 + ' td.c-en .lc-url .u').strip()
        check(u == '/en/about-us/', f'B-2 [{tag}] an EN cell shows only the path on the language host', repr(u))
        lab = p.get_attribute(r2 + ' td.c-en .lc-url', 'aria-label') or ''
        check('http://ese-new-theme.test/en/about-us/' in lab, f'B-2 [{tag}] the full URL stays in the accessible name', lab)
        tip = p.get_attribute(r2 + ' td.c-en .lc-url', 'data-tip') or ''
        check('http://ese-new-theme.test/en/about-us/' in tip, f'B-2 [{tag}] and in the hover tip', tip)
        slug = p.inner_text(r2 + ' .slug').strip()
        check(slug == '/about-us/', f'B-2 [{tag}] the Persian slug under the title is the path', repr(slug))
        sg = p.inner_text('#rows tr:nth-child(3) td.c-ar .sug .u').strip()
        check(sg == '/ar/contact/', f'B-2 [{tag}] a suggestion shows the path', repr(sg))
        shot(p, f'admin-{tag}.png', full_page=True)
        p.click('#rows tr:nth-child(2) .t-link')
        p.wait_for_selector('#drBody .uu', timeout=3000)
        uu = p.locator('#drBody .uu').all_inner_texts()
        check(any(x.strip() == '/en/about-us/' for x in uu), f'B-2 [{tag}] drawer URLs show paths', uu)
        c.close()
    c, p = fresh(b, 420)
    p.click('#btnImport')
    p.set_input_files('#impFile', files=[{'name': 'x.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_selector('#impDiff:not([hidden])', timeout=3000)
    t = p.inner_text('#impDiff')
    check('/ar/store/' in t and 'http://ese-new-theme.test/ar/store/' not in t, 'B-2 the import diff shows paths', t[:300])
    c.close()


# ------------------------------------------------------------------ B-12
@case('B-12')
def t_b12(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w, permissions=['clipboard-read', 'clipboard-write'])
        key4 = p.get_attribute('#rows tr:nth-child(4)', 'data-key')
        p.click('#rows tr:nth-child(4) .t-link')
        p.wait_for_selector('#drBody .urlrow', timeout=3000)
        hs = [x.strip() for x in p.locator('#drBody h3').all_inner_texts()]
        for h in ('آدرس در سه زبان', 'پیش‌نمایش hreflang در head این صفحه', 'تاریخچه بررسی'):
            check(h in hs, f'B-12 [{tag}] drawer section heading «{h}»', hs)
        check(p.locator('#drBody .type').count() == 1, f'B-12 [{tag}] type badge above the title')
        meta = p.inner_text('#drBody .dr-meta')
        check('شناسه' in meta and 'ویرایش' in meta, f'B-12 [{tag}] id and last-edited meta', meta)
        check(p.locator('#drBody [data-copy]').count() == 3, f'B-12 [{tag}] a copy button per stored URL', p.locator('#drBody [data-copy]').count())
        check(p.locator('#drBody [data-dedit]').count() == 2, f'B-12 [{tag}] an edit button for en and ar')
        ws = p.evaluate("getComputedStyle(document.querySelector('#drBody pre.code')).whiteSpace")
        check(ws == 'pre-wrap', f'B-12 [{tag}] the hreflang preview wraps', ws)
        pre = p.inner_text('#drBody pre.code')
        check('<!-- ar:' in pre and 'omitted' in pre, f'B-12 [{tag}] omitted languages get a comment line', pre)
        check('es-lm-btn--primary' in (p.get_attribute('#drOpen', 'class') or ''), f'B-12 [{tag}] «باز کردن در سایت» is the primary action')
        shot(p, f'admin-drawer-{tag}.png')
        if tag == 'd':
            p.click('#drBody [data-copy]')
            p.wait_for_timeout(300)
            clip = p.evaluate('navigator.clipboard.readText()')
            check(clip.startswith('http://ese-new-theme.test/'), 'B-12 copy puts the full URL on the clipboard', clip)
            p.click('#drBody [data-dedit="en"]')
            p.wait_for_timeout(400)
            closed = not p.evaluate("document.getElementById('drawer').open")
            ed = p.locator(f'#rows tr[data-key="{key4}"] td.c-en [data-editor]').count()
            check(closed and ed == 1, 'B-12 edit closes the drawer and opens that cell\'s editor', (closed, ed))
        c.close()


# ------------------------------------------------------------------ B-13
def imp_open(p):
    p.click('#btnImport')
    p.set_input_files('#impFile', files=[{'name': 'x.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_selector('#impDiff:not([hidden])', timeout=3000)


@case('B-13')
def t_b13(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w)
        imp_open(p)
        ths = p.locator('#impDiff thead th[scope=col]').all_inner_texts()
        check([t.strip() for t in ths] == ['صفحه فارسی', 'زبان', 'فعلی', 'تازه', 'نتیجه'] or (tag == 'm' and len(ths) >= 4), f'B-13 [{tag}] the diff has labelled column headers in the mockup order', ths)
        chips = p.locator('#impDiff .dsum button[aria-pressed]')
        check(chips.count() == 5, f'B-13 [{tag}] the summary chips are toggle buttons (همه + 4 states)', chips.count())
        check(p.locator('#impDiff .dsum span[aria-pressed]').count() == 0, f'B-13 [{tag}] no aria-pressed on a non-button')
        check(not p.is_visible('#importDlg .fmt'), f'B-13 [{tag}] the format help is hidden in step 2')
        if tag == 'm':
            chg = p.locator('#impDiff tbody tr', has=p.locator('.tag.chg'))
            olds = chg.locator('del:visible')
            check(olds.count() == 1 and olds.first.is_visible(), 'B-13 [m] a change row still shows the old value on mobile')
            wb = p.evaluate("getComputedStyle(document.querySelector('#impDiff .u')).wordBreak")
            check(wb != 'break-all', 'B-13 [m] URLs wrap with overflow-wrap:anywhere, not break-all', wb)
            shot(p, 'admin-import2-m.png')
        else:
            shot(p, 'admin-import2-d.png')
            p.click('#impDiff .dsum button:has(.d.bad)')
            p.wait_for_timeout(200)
            rows = p.locator('#impDiff tbody tr:visible').count()
            check(rows == 1, 'B-13 [d] the «نامعتبر» chip filters the diff to invalid rows', rows)
            check(p.get_attribute('#impDiff .dsum button:has(.d.bad)', 'aria-pressed') == 'true', 'B-13 [d] the pressed chip says so')
            check(p.locator('#impBack').count() == 1 and p.is_visible('#impBack'), 'B-13 [d] a «بازگشت» button is shown in step 2')
            if p.locator('#impBack').count():
                p.click('#impBack')
                p.wait_for_timeout(200)
                check(p.is_visible('#impDrop') and not p.is_visible('#impDiff'), 'B-13 [d] «بازگشت» returns to step 1')
        c.close()


# ------------------------------------------------------------------ B-15 / B-16
@case('B-15')
def t_b15(b):
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-ar [data-act=edit]')
    p.keyboard.type('http://ese-new-theme.test/ar/certificates/')
    p.keyboard.press('Enter')
    p.wait_for_timeout(1500)
    ub = p.locator('#toasts .undo')
    check(ub.count() == 1 and (ub.first.get_attribute('aria-keyshortcuts') or '') != '', 'B-15 the undo button announces its keyboard shortcut', ub.count())
    p.keyboard.press('Control+z')
    p.wait_for_timeout(1200)
    check(saves() == 2, 'B-15 Ctrl+Z while the undo toast is visible undoes the save', saves())
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://ese-new-theme.test/en/certificates/')
    p.keyboard.press('Enter')
    p.wait_for_timeout(1000)
    p.focus('#toasts .undo')
    p.wait_for_timeout(7500)
    check(p.locator('#toasts .undo').count() == 1, 'B-15 an undo toast stays while it has focus (no 6 s timeout)')
    p.focus('#q')
    p.click('#rows tr:nth-child(2) .t-link')
    p.wait_for_selector('#drBody [data-copy]')
    c.grant_permissions(['clipboard-read', 'clipboard-write'])
    p.click('#drBody [data-copy]')
    p.wait_for_timeout(300)
    inside = p.evaluate("() => !!document.querySelector('dialog[open] .toast')")
    check(inside, 'B-15 while a dialog is open toasts are shown inside it (not under the backdrop)')
    c.close()


@case('B-16')
def t_b16(b):
    c, p = fresh(b)
    p.focus('#rows tr:nth-child(1) td.c-en [data-act=edit]')
    p.keyboard.press('Tab')
    p.wait_for_timeout(200)
    a = p.evaluate("() => ({cls: document.activeElement.className, d: document.activeElement.getAttribute('aria-describedby'), tip: document.getElementById('tip').textContent, hid: document.getElementById('tip').hidden})")
    check('chip' in a['cls'] and a['d'] == 'tip' and a['tip'] and not a['hid'], 'B-16 a focused status chip is described by the visible tip', a)
    p.keyboard.press('Tab')
    p.wait_for_timeout(100)
    d = p.evaluate("() => document.querySelector('#rows tr:nth-child(1) td.c-en .chip').getAttribute('aria-describedby')")
    check(d is None, 'B-16 the description is removed from the chip when its tip hides', d)
    m = p.evaluate("() => [...document.querySelectorAll('.sug .m')].filter(x => x.hasAttribute('tabindex') && !x.getAttribute('role')).length")
    check(m == 0, 'B-16 no focusable element without a role (the similarity %)', m)
    lab = p.get_attribute('#rows tr:nth-child(3) [data-act=accept]', 'aria-label') or ''
    check('٪' in lab or '%' in lab, 'B-16 the accept button names the similarity', lab)
    c.close()


# ------------------------------------------------------------------ B-9 / B-14
CONTRAST_JS = """(sel) => {
  const el = document.querySelector(sel); if (!el) return null;
  const rgb = (c) => (c.match(/[\\d.]+/g) || []).map(Number);
  const lum = ([r, g, b]) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
  let bg = null, n = el;
  while (n && n.nodeType === 1) { const c = rgb(getComputedStyle(n).backgroundColor); if (c.length >= 3 && (c.length < 4 || c[3] > 0.5)) { bg = c; break; } n = n.parentElement; }
  bg = bg || [255, 255, 255];
  const fg = rgb(getComputedStyle(el).color);
  const a = lum(fg), b = lum(bg);
  return Math.round(((Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05)) * 100) / 100;
}"""


@case('B-9')
def t_b9(b):
    c, p = fresh(b, forced_colors='active')
    p.focus('#q')
    p.keyboard.press('Shift+Tab')
    for sel in ('#btnImport', '#btnCheck', '#rows tr:nth-child(1) .t-link', '#rows tr:nth-child(2) td.c-en .lc-url'):
        p.focus(sel)
        p.keyboard.press('Shift+Tab')
        p.keyboard.press('Tab')
        st = p.evaluate("() => { const s = getComputedStyle(document.activeElement); return [s.outlineStyle, s.outlineWidth]; }")
        check(st[0] != 'none' and st[1] != '0px', f'B-9 forced colors: focused {sel} shows an outline', st)
    shot(p, 'admin-forced-colors-focus-d.png')
    c.close()
    c, p = fresh(b, url=HEADER, forced_colors='active')
    p.add_style_tag(content='nav[aria-label="منوی اصلی"]{display:none!important}')
    p.focus('[data-es-lsw=desktop] a[hreflang=en]')
    p.keyboard.press('ArrowRight')
    p.keyboard.press('ArrowLeft')
    st = p.evaluate("() => { const s = getComputedStyle(document.activeElement); return [s.outlineStyle, s.outlineWidth, document.activeElement.getAttribute('hreflang')]; }")
    check(st[0] != 'none' and st[1] != '0px', 'B-9 forced colors: a focused switcher link shows an outline', st)
    c.close()


@case('B-14')
def t_b14(b):
    c, p = fresh(b)
    r = p.evaluate(CONTRAST_JS, '#typeSeg button[aria-pressed=false] .c')
    check(r is not None and r >= 4.5, 'B-14 type segment count badges reach 4.5:1', r)
    p.check('#rows tr:nth-child(2) [data-act=sel]')
    p.wait_for_timeout(150)
    r = p.evaluate(CONTRAST_JS, '#rows tr.is-sel .slug')
    check(r is not None and r >= 4.5, 'B-14 the slug of a selected row reaches 4.5:1', r)
    c.close()


# ------------------------------------------------------------------ B-10 / B-11
@case('B-10')
def t_b10(b):
    c, p = fresh(b)
    p.evaluate('document.fonts.ready')
    p.wait_for_timeout(300)
    ok = p.evaluate("() => [...document.fonts].some(f => f.family.replace(/\"/g, '') === 'Vazirmatn' && f.status === 'loaded')")
    check(ok, 'B-10 the screen loads Vazirmatn itself (not only on the theme options screen)')
    c.close()


@case('B-11')
def t_b11(b):
    c, p = fresh(b)
    before = p.evaluate("getComputedStyle(document.getElementById('sugToggle'), '::before').content")
    check(before in ('none', 'normal', '""'), 'B-11 WP core forms.css draws no checkmark inside the «پیشنهاد خودکار» switch', before)
    sel = p.evaluate("() => { const s = getComputedStyle(document.getElementById('pgSize')); return [s.backgroundImage, s.height]; }")
    check(sel[0] != 'none' and abs(float(sel[1].replace('px', '')) - 30) <= 2, 'B-11 the page-size select keeps a chevron at 30 px', sel)
    p.check('#rows tr:nth-child(2) [data-act=sel]')
    p.wait_for_timeout(100)
    bg = p.evaluate("getComputedStyle(document.querySelector('#rows tr:nth-child(2) [data-act=sel]')).backgroundColor")
    check(bg == 'rgb(4, 120, 87)', 'B-11 a checked row checkbox is the screen\'s green, not WP blue', bg)
    shot(p, 'admin-wpforms-d.png', clip={'x': 160, 'y': 300, 'width': 1280, 'height': 420})
    c.close()


# ------------------------------------------------------------------ B-18
@case('B-18')
def t_b18(b):
    importlib.reload(fake)
    c = b.new_context(viewport={'width': 1440, 'height': 900})
    p = c.new_page()
    p.add_init_script("window.__cls = 0; new PerformanceObserver(l => { for (const e of l.getEntries()) { if (!e.hadRecentInput) window.__cls += e.value; } }).observe({type: 'layout-shift', buffered: true});")
    fake.install(p)
    fake.STATE['delay'] = 0.6
    p.goto(ADMIN)
    p.wait_for_selector('#rows tr[data-key]', timeout=5000)
    p.wait_for_timeout(500)
    cls = p.evaluate('window.__cls')
    check(cls < 0.05, 'B-18 layout shift while the first list loads stays under 0.05', round(cls, 3))
    c.close()


# ------------------------------------------------------------------ B2-6: CLS over http with a late font
ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', '..'))


def _serve_theme(font_delay):
    """Serves the theme root over local http; .woff2 answers after font_delay seconds.
    Pages registered in srv.pages (name -> file outside the theme) are served at /<name>."""
    import functools
    import http.server
    import threading

    class H(http.server.SimpleHTTPRequestHandler):
        def do_GET(self):
            extra = self.server.pages.get(self.path.split('?')[0].lstrip('/'))
            if extra:
                body = open(extra, 'rb').read()
                self.send_response(200)
                self.send_header('Content-Type', 'text/html; charset=utf-8')
                self.send_header('Content-Length', str(len(body)))
                self.end_headers()
                self.wfile.write(body)
                return None
            if self.path.split('?')[0].endswith('.woff2'):
                time.sleep(font_delay)
            return super().do_GET()

        def log_message(self, *a):
            pass

    srv = http.server.ThreadingHTTPServer(('127.0.0.1', 0), functools.partial(H, directory=ROOT))
    srv.pages = {}
    threading.Thread(target=srv.serve_forever, daemon=True).start()
    return srv


def _admin_over_http(srv):
    """The admin page with its theme URLs pointed at srv, written to a temp dir (never the theme tree, B3-7)."""
    import tempfile
    port = srv.server_address[1]
    html = open(os.path.abspath(sys.argv[1]), encoding='utf-8').read().replace('file://' + ROOT, 'http://127.0.0.1:%d' % port)
    fd, out = tempfile.mkstemp(prefix='lm-ui-http-', suffix='.html')
    with os.fdopen(fd, 'w', encoding='utf-8') as f:
        f.write(html)
    srv.pages[os.path.basename(out)] = out
    return out


CLS_JS = ("window.__cls = 0; window.__sh = []; new PerformanceObserver(l => { for (const e of l.getEntries()) { if (!e.hadRecentInput) {"
          " window.__cls += e.value; window.__sh.push(Math.round(e.startTime) + 'ms ' + e.value.toFixed(3) + ' ' + e.sources.map(s => s.node && (s.node.id || s.node.className || s.node.nodeName)).join(',')); } } })"
          ".observe({type: 'layout-shift', buffered: true});")


@case('B2-6')
def t_b2_6(b):
    srv = _serve_theme(0.8)
    port = srv.server_address[1]
    page = _admin_over_http(srv)
    url = 'http://127.0.0.1:%d/%s' % (port, os.path.basename(page))
    try:
        # the screen preloads the arabic subset it uses (served from the theme's own assets/fonts)
        pre = open(page, encoding='utf-8').read()
        check('rel="preload"' in pre and 'vazirmatn-arabic.woff2' in pre and 'as="font"' in pre and 'crossorigin' in pre,
              'B2-6 the admin screen preloads the Vazirmatn arabic subset (as=font, crossorigin)')
        for w in (1440, 420):
            importlib.reload(fake)
            c = b.new_context(viewport={'width': w, 'height': 900})
            p = c.new_page()
            p.add_init_script(CLS_JS)
            fake.install(p)
            fake.STATE['delay'] = 0.6
            p.goto(url)
            p.wait_for_selector('#rows tr[data-key]', timeout=8000)
            p.wait_for_timeout(1500)  # past the late font
            cls, sh = p.evaluate('[window.__cls, window.__sh]')
            check(cls < 0.05, 'B2-6 at %d: CLS with a 0.6 s list and the font 0.8 s late stays under 0.05' % w, '%.3f %s' % (cls, sh))
            c.close()
    finally:
        srv.shutdown()
        os.unlink(page)


# ------------------------------------------------------------------ switcher: B-3 / B-8 / B-17
HIDE_NAV = 'nav[aria-label="منوی اصلی"]{display:none!important}'
BRAND_JS = """() => { const t = document.querySelector('[data-header-brand] .es-header-brand-text .truncate');
  const vis = (s) => { const e = document.querySelector(s); return !!e && getComputedStyle(e).display !== 'none' && e.getBoundingClientRect().width > 0; };
  const inDrawer = document.querySelector('[data-mobile-menu] [data-es-lsw]');
  return {sw: t.scrollWidth, cw: t.clientWidth, bar: vis('[data-mobile-header-actions] ~ [data-es-lsw=mobile], [data-es-lsw=mobile]'),
          drawer: !!inDrawer, drawerShown: !!inDrawer && getComputedStyle(inDrawer.closest('.es-lsw-drawer') || inDrawer).display !== 'none'}; }"""


@case('B-3')
def t_b3(b):
    for w in (360, 390, 420, 480):
        c, p = fresh(b, w, 700, url=HEADER, is_mobile=True, has_touch=True)
        r = p.evaluate(BRAND_JS)
        check(r['sw'] <= r['cw'] + 1, f'B-3 [{w}px] the brand name is not truncated with the switcher on', r)
        check(r['bar'] or (r['drawer'] and r['drawerShown']), f'B-3 [{w}px] the switcher is still reachable (bar or mobile menu)', r)
        shot(p, f'switcher-m{w}.png', clip={'x': 0, 'y': 0, 'width': w, 'height': 120})
        c.close()
    c, p = fresh(b, 360, 700, url=HEADER, is_mobile=True, has_touch=True)
    p.evaluate("() => { const m = document.querySelector('[data-mobile-menu]'); m.classList.remove('hidden'); m.setAttribute('aria-hidden', 'false'); }")
    p.wait_for_timeout(100)
    d = p.evaluate("""() => { const n = document.querySelector('[data-mobile-menu] [data-es-lsw=drawer]'); const a = document.querySelector('[data-mobile-sidebar]');
      if (!n) return null; const r = n.getBoundingClientRect(), s = a.getBoundingClientRect(), h = document.querySelector('[data-mobile-drawer-header]').getBoundingClientRect();
      return {w: Math.round(r.width), aw: Math.round(s.width), top: Math.round(r.top), hb: Math.round(h.bottom), names: [...n.querySelectorAll('.es-lsw__name')].map(e => e.getBoundingClientRect().width > 0)}; }""")
    check(d and d['w'] >= d['aw'] - 40 and d['top'] >= d['hb'] - 1 and d['top'] - d['hb'] < 40 and all(d['names']),
          'B-3 [360px] the drawer switcher sits right under the drawer header, full width, all names shown', d)
    shot(p, 'switcher-drawer-m360.png', clip={'x': 0, 'y': 0, 'width': 360, 'height': 260})
    c.close()
    c, p = fresh(b, 768, 700, url=HEADER, is_mobile=True, has_touch=True)
    r = p.evaluate(BRAND_JS)
    check(r['bar'] and r['sw'] <= r['cw'] + 1, 'B-3 [768px] tablet keeps the pill in the bar next to the full brand name', r)
    c.close()


@case('B-8')
def t_b8(b):
    c, p = fresh(b, url=HEADER)
    p.add_style_tag(content=HIDE_NAV)
    snap = p.locator('[data-es-lsw=desktop]').aria_snapshot()
    ar = [ln for ln in snap.splitlines() if 'العربية' in ln]
    check(ar and 'صفحه اصلی' in ar[0] and 'موجود نیست' in ar[0] or (ar and 'صفحه اصلی' in ar[0] and 'خراب' in ar[0]), 'B-8 the fallback link\'s accessible name says why and that it goes to the home page', snap)
    hid = p.evaluate("() => [...document.querySelectorAll('[data-es-lsw=desktop] .es-lsw__hint, [data-es-lsw=desktop] .es-lsw__tip')].every(h => h.getAttribute('aria-hidden') === 'true')")
    check(hid, 'B-8 the visual hint is aria-hidden (no double reading)')
    ring = p.evaluate("getComputedStyle(document.querySelector('[data-es-lsw=desktop] .es-lsw__dot')).boxShadow")
    check('180, 83, 9' in ring, 'B-8 the orange dot has a dark ring for 3:1 against the pill', ring)
    c.close()


ROW_XS = """(sel) => { const row = document.querySelector(sel);
  const kids = [...row.children].filter(e => getComputedStyle(e).display !== 'none');
  const nav = row.querySelector('[data-es-lsw]');
  const others = kids.filter(e => e !== nav && !e.contains(nav)).map(e => Math.round(e.getBoundingClientRect().x));
  const items = [...nav.querySelectorAll('.es-lsw__item')].map(e => Math.round(e.getBoundingClientRect().x));
  const r = nav.getBoundingClientRect();
  return {others, items, nav: [Math.round(r.x), Math.round(r.width)], brand: Math.round(document.querySelector('[data-header-brand]').getBoundingClientRect().x)}; }"""
OVERLAY_JS = """([sel, lang]) => { const a = document.querySelector(sel + ' a[hreflang=' + lang + ']'); const n = a.querySelector('.es-lsw__name');
  const r = n.getBoundingClientRect(), cs = getComputedStyle(n), ia = getComputedStyle(a);
  const bg = (cs.backgroundColor.match(/[\\d.]+/g) || []).map(Number);
  return {w: Math.round(r.width), x: Math.round(r.x), op: cs.opacity, vis: cs.visibility, pos: cs.position, solid: bg.length === 3 || (bg.length === 4 && bg[3] === 1),
          shadow: cs.boxShadow !== 'none', z: parseInt(ia.zIndex, 10) || 0}; }"""


@case('B-17')
def t_b17(b):
    # Decision (Reza, round 2): the overlay model. No reserved space; an inactive flag's name
    # opens absolutely positioned over the neighbouring element, so nothing in the row moves.
    for url, tag, sel in ((HEADER, 'end', '[data-desktop-header-actions]'), (HEADER_START, 'start', '[data-desktop-header-actions]')):
        c, p = fresh(b, url=url)
        p.add_style_tag(content=HIDE_NAV)
        nav = '[data-es-lsw=desktop]'
        before = p.evaluate(ROW_XS, sel)
        shot(p, 'switcher-d.png' if tag == 'end' else 'switcher-d-at-start.png', clip={'x': 0, 'y': 0, 'width': 1440, 'height': 140})
        check(len(before['others']) >= 3, f'B-17 [{tag}] the header row has other actions to compare against', before)
        for lang, label in (('en', 'English'), ('ar', 'العربية')):
            p.hover(nav + ' a[hreflang=%s]' % lang)
            p.wait_for_timeout(350)
            after = p.evaluate(ROW_XS, sel)
            ov = p.evaluate(OVERLAY_JS, [nav, lang])
            check(before == after, f'B-17 [{tag}] hovering {label} moves nothing in the row (actions, pill items, brand)', (before, after))
            check(ov['w'] > 40 and ov['op'] == '1' and ov['vis'] == 'visible', f'B-17 [{tag}] the hovered flag still shows «{label}» (approved design trait)', ov)
            check(ov['pos'] == 'absolute' and ov['solid'] and ov['shadow'] and ov['z'] >= 2, f'B-17 [{tag}] as an overlay: absolute, solid background, shadow, above its neighbours', ov)
            shot(p, f'switcher-hover-{lang}-d' + ('' if tag == 'end' else '-at-start') + '.png', clip={'x': 0, 'y': 0, 'width': 1440, 'height': 140})
        p.mouse.move(700, 500)
        p.focus(nav + ' a[hreflang=fa]')
        p.keyboard.press('ArrowLeft')
        p.wait_for_timeout(350)
        after2 = p.evaluate(ROW_XS, sel)
        check(before == after2, f'B-17 [{tag}] keyboard focus on a flag moves nothing either', (before, after2))
        check(p.evaluate(OVERLAY_JS, [nav, 'en'])['w'] > 40, f'B-17 [{tag}] the focused flag shows its name')
        if tag == 'end':
            shot(p, 'switcher-focus-d.png', clip={'x': 0, 'y': 0, 'width': 1440, 'height': 140})
        c.close()


@case('B2-8')
def t_b2_8(b):
    # No dead space at rest: the pill's box is its real width and it sits flush with the row.
    for url, tag in ((HEADER, 'end'), (HEADER_START, 'start')):
        c, p = fresh(b, url=url)
        p.add_style_tag(content=HIDE_NAV)
        r = p.evaluate("""() => { const row = document.querySelector('[data-desktop-header-actions]'); const nav = row.querySelector('[data-es-lsw=desktop]');
          const kid = [...row.children].find(e => e === nav || e.contains(nav)); const k = kid.getBoundingClientRect(), n = nav.getBoundingClientRect(), rr = row.getBoundingClientRect();
          const w = [...nav.children].reduce((s, a) => s + a.getBoundingClientRect().width, 0);
          return {kid: Math.round(k.width), nav: Math.round(n.width), items: Math.round(w), left: Math.round(n.left - rr.left), right: Math.round(rr.right - n.right)}; }""")
        check(abs(r['kid'] - r['nav']) <= 1, f'B2-8 [{tag}] the switcher\'s box in the actions row is the pill itself (no reserved slot)', r)
        check(r['nav'] - r['items'] <= 12, f'B2-8 [{tag}] the pill at rest is only as wide as its flags (no empty space)', r)
        edge = r['left'] if tag == 'end' else r['right']
        check(abs(edge) <= 1, f'B2-8 [{tag}] the pill sits flush with the row edge (lines up with the top bar)', r)
        c.close()


@case('B2-7')
def t_b2_7(b):
    # Tablet bar pill (540-1023) with a mouse or trackpad (hover:hover) and with the keyboard.
    for w in (600, 800, 1000):
        c, p = fresh(b, w, 700, url=HEADER)
        nav = '[data-es-lsw=mobile]'
        sel = 'header [data-es-lsw=mobile]'
        xs = """() => { const nav = document.querySelector('[data-es-lsw=mobile]'); const bar = nav.parentElement;
          return [...bar.querySelectorAll('[data-mobile-header-actions] > *, [data-mobile-toggle], [data-header-brand], [data-es-lsw=mobile] .es-lsw__item')]
            .filter(e => e.getBoundingClientRect().width > 0).map(e => Math.round(e.getBoundingClientRect().x)); }"""
        before = p.evaluate(xs)
        for lang in ('en', 'ar'):
            p.hover(nav + ' a[hreflang=%s]' % lang)
            p.wait_for_timeout(350)
            after = p.evaluate(xs)
            ov = p.evaluate(OVERLAY_JS, [nav, lang])
            check(before == after, f'B2-7 [{w}px] hovering {lang} in the bar pill moves no other bar item', (before, after))
            check(ov['op'] == '1' and ov['pos'] == 'absolute' and ov['solid'], f'B2-7 [{w}px] and its name opens as an overlay', ov)
            if w == 600:
                shot(p, f'switcher-tablet-hover-{lang}-600.png', clip={'x': 0, 'y': 0, 'width': 600, 'height': 110})
        p.mouse.move(10, 600)
        p.focus(nav + ' a[hreflang=fa]')
        p.keyboard.press('ArrowLeft')
        p.wait_for_timeout(350)
        check(before == p.evaluate(xs), f'B2-7 [{w}px] keyboard focus in the bar pill moves nothing either', (before, p.evaluate(xs)))
        c.close()


@case('B2-17')
def t_b2_17(b):
    # Touch: sighted users must be able to learn what the orange dot means.
    for w in (360, 420):
        c, p = fresh(b, w, 700, url=HEADER, is_mobile=True, has_touch=True)
        p.evaluate("() => { const m = document.querySelector('[data-mobile-menu]'); m.classList.remove('hidden'); m.setAttribute('aria-hidden', 'false'); }")
        p.wait_for_timeout(150)
        r = p.evaluate("""() => { const n = document.querySelector('.es-lsw-drawer .es-lsw__legend');
          const vis = (e) => !!e && getComputedStyle(e).opacity !== '0' && getComputedStyle(e).visibility !== 'hidden' && e.getBoundingClientRect().height > 0;
          const items = [...document.querySelectorAll('[data-es-lsw=drawer] .es-lsw__item')].map(i => [i.scrollWidth, i.clientWidth]);
          return {text: vis(n) ? n.textContent : '', hidden: n ? n.getAttribute('aria-hidden') : null, items}; }""")
        check('صفحه اصلی' in r['text'] and 'العربية' in r['text'], f'B2-17 [{w}px] the drawer shows what the dot on العربية means as visible text (a legend line)', r)
        check(r['hidden'] == 'true', f'B2-17 [{w}px] that visible text is aria-hidden (the link name already carries it)', r)
        check(all(sw <= cw + 1 for sw, cw in r['items']), f'B2-17 [{w}px] and no drawer item overflows', r)
        shot(p, f'switcher-drawer-note-m{w}.png', clip={'x': 0, 'y': 0, 'width': w, 'height': 260})
        c.close()
    c, p = fresh(b, 768, 700, url=HEADER, is_mobile=True, has_touch=True)
    hits = []
    p.route('http://ese-new-theme.test/**', lambda r: (hits.append(r.request.url), r.fulfill(status=200, body='<html><body>ok</body></html>', content_type='text/html')))
    p.tap('[data-es-lsw=mobile] a[hreflang=ar]')
    p.wait_for_timeout(400)
    st = p.evaluate("() => { const h = document.querySelector('[data-es-lsw=mobile] a[hreflang=ar] .es-lsw__hint'); return h ? [getComputedStyle(h).opacity, getComputedStyle(h).visibility] : null; }")
    check(not hits and st == ['1', 'visible'], 'B2-17 [768 touch] the first tap on a fallback flag in the bar shows what the dot means instead of leaving', (hits, st))
    shot(p, 'switcher-tablet-tap-ar-768.png', clip={'x': 0, 'y': 0, 'width': 768, 'height': 110})
    p.tap('[data-es-lsw=mobile] a[hreflang=ar]')
    p.wait_for_timeout(600)
    check(any(h.rstrip('/').endswith('/ar') for h in hits), 'B2-17 [768 touch] a second tap follows the link', hits)
    c.close()
    c, p = fresh(b, 768, 700, url=HEADER, is_mobile=True, has_touch=True)
    hits = []
    p.route('http://ese-new-theme.test/**', lambda r: (hits.append(r.request.url), r.fulfill(status=200, body='ok', content_type='text/html')))
    p.tap('[data-es-lsw=mobile] a[hreflang=en]')
    p.wait_for_timeout(600)
    check(len(hits) == 1, 'B2-17 [768 touch] a flag with a real twin page still navigates on the first tap', hits)
    c.close()


@case('B2-18')
def t_b2_18(b):
    c, p = fresh(b, url=HEADER, forced_colors='active')
    p.add_style_tag(content=HIDE_NAV)
    r = p.evaluate("""() => { const d = document.querySelector('[data-es-lsw=desktop] .es-lsw__dot'); const n = d.closest('nav');
      const cs = getComputedStyle(d); return {dot: cs.backgroundColor, pill: getComputedStyle(n).backgroundColor, w: d.getBoundingClientRect().width}; }""")
    check(r['dot'] != r['pill'] and r['dot'] not in ('rgba(0, 0, 0, 0)', 'transparent') and r['w'] >= 8, 'B2-18 forced colors: the fallback dot keeps a colour distinct from the pill', r)
    shot(p, 'switcher-forced-colors-d.png', clip={'x': 0, 'y': 0, 'width': 1440, 'height': 140})
    c.close()


@case('B2-23')
def t_b2_23(b):
    c, p = fresh(b, url=HEADER)
    p.add_style_tag(content=HIDE_NAV)
    snap = p.locator('[data-es-lsw=desktop]').aria_snapshot()
    ar = [ln for ln in snap.splitlines() if 'لینک' in ln]
    check(ar and 'العربية،' in ar[0] and 'العربية ،' not in ar[0], 'B2-23 the fallback link\'s name reads «العربية، …» with no space before the comma', snap)
    en = [ln for ln in snap.splitlines() if 'English' in ln]
    check(bool(en), 'B2-23 every link keeps its language name in its accessible name', snap)
    c.close()


# ------------------------------------------------------------------ round 2 (admin)
@case('B2-1')
def t_b2_1(b):
    c, p = fresh(b)
    k5 = p.get_attribute(ROW5, 'data-key')
    k7 = p.get_attribute('#rows tr:nth-child(7)', 'data-key')
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://ese-new-theme.test/en/certificates/')
    p.click('#rows tr:nth-child(7) td.c-en [data-act=edit]')
    p.wait_for_timeout(1200)
    check(saves() == 1, 'B2-1 typing a URL and clicking another cell saves the first cell (not silently dropped)', fake.STATE['calls'])
    en5 = fake.ROWS[k5]['en']['url']
    check(en5.endswith('/en/certificates/'), 'B2-1 the saved value is the typed one', en5)
    ed = p.evaluate("() => { const i = document.querySelector('[data-editor]'); return i ? i.closest('tr').getAttribute('data-key') + ':' + (i.closest('td.c-en') ? 'en' : 'ar') : null; }")
    check(ed == k7 + ':en', 'B2-1 and the clicked cell\'s editor opens', ed)
    c.close()
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-ar [data-act=edit]')
    p.keyboard.type('http://ese-new-theme.test/ar/certificates/')
    p.click('#typeSeg button[data-type=cat]')
    p.wait_for_timeout(1200)
    check(saves() == 1, 'B2-1 clicking a type segment while editing saves the edit first', fake.STATE['calls'])
    c.close()
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://other.example/en/x/')
    p.click('#rows tr:nth-child(7) td.c-en [data-act=edit]')
    p.wait_for_timeout(600)
    r = p.evaluate("() => { const i = document.querySelector('[data-editor]'); return i ? [i.closest('tr').getAttribute('data-key'), i.getAttribute('aria-invalid'), document.activeElement === i] : null; }")
    check(saves() == 0 and r and r[0] == k5 and r[1] == 'true', 'B2-1 an invalid value keeps its editor open with the error instead of opening the next one', (saves(), r))
    c.close()



@case('B2-2')
def t_b2_2(b):
    # B-4 residual: a save that makes the row leave the active filter must not drop focus to <body>.
    c, p = fresh(b)
    p.click('#statusChips [data-status=miss]')
    p.wait_for_timeout(700)
    idx = p.evaluate("""() => [...document.querySelectorAll('#rows tr[data-key]')].findIndex(tr =>
        tr.querySelector('td.c-en .chip') && !tr.querySelector('td.c-ar .chip') && tr.querySelector('td.c-ar [data-act=edit]'))""")
    check(idx >= 0, 'B2-2 setup: a «ناقص» row with only its Arabic link missing', idx)
    row = '#rows tr:nth-child(%d)' % (idx + 1)
    key = p.get_attribute(row, 'data-key')
    p.click(row + ' td.c-ar [data-act=edit]')
    p.keyboard.type('http://ese-new-theme.test/ar/filled/')
    p.keyboard.press('Enter')
    p.wait_for_timeout(2200)
    a = active(p)
    gone = p.locator('#rows tr[data-key="%s"]' % key).count() == 0
    nk = p.evaluate("(i) => { const r = document.querySelectorAll('#rows tr[data-key]'); const t = r[Math.min(i, r.length - 1)]; return t ? t.getAttribute('data-key') : null; }", idx)
    check(gone and a and a['tag'] != 'BODY' and a['key'] == nk and a['l'] == 'ar', 'B2-2 filling the last link in «ناقص»: the row leaves and focus goes to the same cell of the row now in its place', (gone, a, nk))
    c.close()
    c, p = fresh(b)
    p.click('#statusChips [data-status=bad]')
    p.wait_for_timeout(700)
    idx = p.evaluate("() => [...document.querySelectorAll('#rows tr[data-key]')].findIndex(tr => /shop/.test(tr.querySelector('.slug').textContent))")
    row = '#rows tr:nth-child(%d)' % (idx + 1)
    p.click(row + ' .t-link')
    p.wait_for_selector('#drBody [data-final]', timeout=3000)
    p.focus('#drBody [data-final]')
    p.keyboard.press('Enter')
    p.wait_for_timeout(2200)
    a = active(p)
    check(a and a['tag'] != 'BODY' and 't-link' in (a['cls'] or ''), 'B2-2 «جایگزینی با آدرس نهایی» in the «خراب» filter: focus goes to the next row\'s title, not <body>', a)
    c.close()
    c, p = fresh(b)
    p.click('#statusChips [data-status=bad]')
    p.wait_for_timeout(500)
    p.fill('#q', 'فروشگاه')
    p.wait_for_timeout(900)
    p.click('#rows tr:nth-child(1) .t-link')
    p.wait_for_selector('#drBody [data-final]', timeout=3000)
    p.focus('#drBody [data-final]')
    p.keyboard.press('Enter')
    p.wait_for_timeout(2200)
    a = active(p)
    check(a and a['id'] == 'clearFilters', 'B2-2 when the list is left empty focus goes to «پاک کردن فیلترها»', a)
    c.close()


@case('B2-13')
def t_b2_13(b):
    c, p = fresh(b)
    imp_open(p)
    fake.STATE['fail'] = 'nonce'
    fake.STATE['fail_actions'] = ['es_lm_import_apply']
    p.focus('#impApply')
    p.keyboard.press('Enter')
    p.wait_for_timeout(800)
    a = active(p)
    check(a and a['id'] == 'impFile', 'B2-13 after a failed import apply focus moves to the file picker, not <body>', a)
    al = p.evaluate("() => { const a = document.querySelector('#importDlg [role=alert]'); return a ? a.textContent : null; }")
    check(al and 'نشست' in al, 'B2-13 and the error message is announced (in the dialog\'s role=alert region)', al)
    c.close()



FOCUS_JS = """() => { const a = document.activeElement; const s = getComputedStyle(a);
  const oc = (s.outlineColor.match(/[\\d.]+/g) || []).map(Number);
  const outline = s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) >= 1 && !(oc.length === 4 && oc[3] === 0);
  return {id: a.id, tag: a.tagName, cls: String(a.className || ''), shadow: s.boxShadow, ok: outline || (s.boxShadow !== 'none' && s.boxShadow !== '')}; }"""


@case('B2-3')
def t_b2_3(b):
    c, p = fresh(b)
    for sel in ('#sugToggle', '#pgSize', '#rows tr:nth-child(2) [data-act=sel]'):
        p.focus(sel)
        p.keyboard.press('Shift+Tab')
        p.keyboard.press('Tab')
        f = p.evaluate(FOCUS_JS)
        check('4, 120, 87' in f['shadow'], f'B2-3 keyboard focus on {sel} draws the screen\'s green focus ring', f)
        if SHOTS and sel != '#rows tr:nth-child(2) [data-act=sel]':
            os.makedirs(SHOTS, exist_ok=True)
            p.locator('.es-lm-tb2' if sel == '#sugToggle' else '.es-lm-pg').screenshot(path=os.path.join(SHOTS, 'admin-focus-%s-d.png' % sel.strip('#').lower()))
    p.focus('#btnImport')
    missing = []
    for _ in range(45):
        p.keyboard.press('Tab')
        f = p.evaluate(FOCUS_JS)
        if not f['ok']:
            missing.append(f)
    check(not missing, 'B2-3 every tab stop on the screen shows a focus indicator (box-shadow or an opaque outline)', missing[:4])
    c.close()


@case('B2-5')
def t_b2_5(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w)
        for sel in ('.es-lm-crumb', '.es-lm-head p', '.es-lm-howto p'):
            r = p.evaluate(CONTRAST_JS, sel)
            check(r is not None and r >= 4.5, f'B2-5 [{tag}] {sel} on the WP admin background reaches 4.5:1', r)
        c.close()


BORDER_JS = """(sel) => { const el = document.querySelector(sel); if (!el) return null;
  const rgb = (c) => (c.match(/[\\d.]+/g) || []).map(Number);
  const lum = ([r, g, b]) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
  let bg = null, n = el.parentElement;
  while (n && n.nodeType === 1) { const c = rgb(getComputedStyle(n).backgroundColor); if (c.length >= 3 && (c.length < 4 || c[3] > 0.5)) { bg = c; break; } n = n.parentElement; }
  bg = bg || [255, 255, 255];
  const a = lum(rgb(getComputedStyle(el).borderTopColor)), b = lum(bg);
  return Math.round(((Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05)) * 100) / 100; }"""


@case('B2-24')
def t_b2_24(b):
    c, p = fresh(b)
    for sel in ('#q', '#pgSize', '#rows .lc-url.add'):
        r = p.evaluate(BORDER_JS, sel)
        check(r is not None and r >= 3, f'B2-24 the border of {sel} reaches 3:1 against what is around it (WCAG 1.4.11)', r)
    c.close()



@case('B2-4')
def t_b2_4(b):
    c, p = fresh(b)
    p.click('#acceptHigh')
    p.wait_for_selector('#toasts .undo', timeout=3000)
    p.wait_for_timeout(500)
    fake.STATE['fail'] = 'net'
    fake.STATE['calls'].clear()
    p.click('#toasts .undo')
    p.wait_for_timeout(900)
    errs = p.locator('#toastsAlert .toast.is-error').count()
    check(errs >= 1, 'B2-4 a failed undo of a bulk accept says so in a red alert toast', p.inner_text('#toasts'))
    check(not p.errs, 'B2-4 and leaves no unhandled promise rejection', p.errs)
    check('es_lm_list' in fake.STATE['calls'], 'B2-4 and reloads the table to the server truth', fake.STATE['calls'])
    c.close()
    c, p = fresh(b)
    p.check('#rows tr:nth-child(2) [data-act=sel]')
    p.wait_for_timeout(100)
    p.click('#bulkClear')
    p.wait_for_selector('#toasts .undo', timeout=3000)
    p.wait_for_timeout(300)
    fake.STATE['fail'] = 'nonce'
    p.focus('#q')
    p.keyboard.press('Escape')
    p.click('body', position={'x': 5, 'y': 600})
    p.keyboard.press('Control+z')
    p.wait_for_timeout(900)
    t = p.inner_text('#toastsAlert')
    check('نشست' in t, 'B2-4 a failed undo of «پاک کردن لینک‌ها» (Ctrl+Z, expired nonce) is reported', t)
    check(not p.errs, 'B2-4 without an unhandled rejection', p.errs)
    c.close()


@case('B2-14')
def t_b2_14(b):
    c, p = fresh(b)
    fake.STATE['delay'] = 0.3
    p.evaluate("() => { const b = document.querySelector('#rows tr:nth-child(3) [data-act=accept]'); b.click(); b.click(); }")
    p.wait_for_timeout(1800)
    check(saves() == 1, 'B2-14 a double click on a row\'s «پذیرش» saves once', saves())
    n = p.locator('#toastsPolite .toast .undo').count()
    check(n == 1, 'B2-14 and shows one undo toast', n)
    c.close()
    c, p = fresh(b)
    fake.STATE['delay'] = 0.3
    p.evaluate("() => { const b = document.querySelector('#rows tr:nth-child(3) [data-act=dismiss]'); b.click(); b.click(); }")
    p.wait_for_timeout(1500)
    n = fake.STATE['calls'].count('es_lm_dismiss')
    check(n == 1, 'B2-14 a double click on «رد» dismisses once', n)
    c.close()



@case('B2-12')
def t_b2_12(b):
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://ese-new-theme.test/en/certificates/')
    fake.STATE['fail'] = 'nonce'
    fake.STATE['fail_actions'] = ['es_lm_save']
    p.click('.es-lm-head h1')
    p.wait_for_timeout(1000)
    t = p.inner_text('#toastsAlert')
    check('نشست' in t, 'B2-12 a save that fails after the user left the field is announced in the alert region', repr(t))
    check(saves() == 1, 'B2-12 and is still not retried by itself', saves())
    c.close()


@case('B2-16')
def t_b2_16(b):
    c, p = fresh(b)
    fake.STATE['fail'] = 'nonce'
    fake.STATE['fail_actions'] = ['es_lm_dismiss']
    p.click('#rows tr:nth-child(3) [data-act=dismiss]')
    p.wait_for_selector('#toastsAlert .toast.is-error', timeout=3000)
    p.wait_for_timeout(6500)
    check(p.locator('#toastsAlert .toast.is-error').count() == 1, 'B2-16 an error toast does not disappear on its own after a few seconds')
    cb = p.locator('#toastsAlert .toast.is-error button.close')
    check(cb.count() == 1 and (cb.first.get_attribute('aria-label') or '') != '', 'B2-16 it has a labelled close button')
    shot(p, 'admin-error-toast-d.png')
    if cb.count():
        cb.first.click()
        p.wait_for_timeout(200)
    check(p.locator('#toastsAlert .toast.is-error').count() == 0, 'B2-16 the close button removes it')
    p.click('#rows tr:nth-child(3) [data-act=dismiss]')
    p.wait_for_selector('#toastsAlert .toast.is-error', timeout=3000)
    if p.locator('#toastsAlert .toast.is-error button.close').count():
        p.focus('#toastsAlert .toast.is-error button.close')
    p.keyboard.press('Escape')
    p.wait_for_timeout(200)
    check(p.locator('#toastsAlert .toast.is-error').count() == 0, 'B2-16 Esc removes it too')
    c.close()



BIDI_JS = """([sel, needle]) => { const out = [];
  for (const b of document.querySelectorAll(sel + ' bdi[dir=ltr]')) {
    if (!b.textContent.includes(needle)) continue;
    const segs = [...b.querySelectorAll('.nobr')].map(s => s.getClientRects().length);
    out.push({text: b.textContent, rects: b.getClientRects().length, segs});
  }
  return out; }"""


@case('B2-9')
def t_b2_9(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w)
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.type('http://other.example/en/x/')
        p.wait_for_timeout(200)
        r = p.evaluate(BIDI_JS, ['#edMsg', 'ese-new-theme.test'])
        check(r and r[0]['rects'] == 1 and r[0]['text'] == 'ese-new-theme.test', f'B2-9 [{tag}] the editor\'s host error isolates the host as one LTR run on one line', r)
        if SHOTS:
            p.locator(ROW5).screenshot(path=os.path.join(SHOTS, f'admin-edit-invalid-{tag}.png'))
        p.keyboard.press('Escape')
        imp_open(p)
        r = p.evaluate(BIDI_JS, ['#impDiff .why', 'ese-new-theme.test'])
        check(r and r[0]['rects'] == 1, f'B2-9 [{tag}] the import «نامعتبر» reason keeps the host on one LTR line', r)
        shot(p, f'admin-import2-{tag}.png')
        c.close()
    c, p = fresh(b)
    p.hover('#rows tr:nth-child(4) td.c-ar .chip')
    p.wait_for_timeout(300)
    r = p.evaluate(BIDI_JS, ['#tip', 'theme.test/en/store'])
    check(r and r[0]['text'].startswith('http://ese-new-theme.test/en/store') and all(x == 1 for x in r[0]['segs']), 'B2-9 the redirect tooltip isolates the target URL (LTR, never broken inside a segment such as «ese-new-»)', r)
    if SHOTS:
        bb = p.locator('#tip').bounding_box()
        if bb:
            p.screenshot(path=os.path.join(SHOTS, 'admin-tip-redirect-d.png'), clip={'x': max(0, bb['x'] - 40), 'y': max(0, bb['y'] - 60), 'width': bb['width'] + 80, 'height': bb['height'] + 120})
    c.close()



@case('B2-10')
def t_b2_10(b):
    for w, tag in ((1440, 'd'), (420, 'm')):
        c, p = fresh(b, w)
        p.click('#rows tr:nth-child(2) .t-link')
        p.wait_for_selector('#drBody .hist li', timeout=3000)
        r = p.evaluate("""() => [...document.querySelectorAll('#drBody .hist li')].map(li => {
            const tops = [...li.children].map(ch => Math.round(ch.getBoundingClientRect().top + ch.getBoundingClientRect().height / 2));
            return {h: Math.round(li.getBoundingClientRect().height), spread: Math.max(...tops) - Math.min(...tops), tnum: !!li.querySelector('time.tnum')}; })""")
        check(r and all(x['h'] <= 44 and x['spread'] <= 6 for x in r), f'B2-10 [{tag}] each drawer history row is one line (flag, name, time, status)', r)
        check(r and all(x['tnum'] for x in r), f'B2-10 [{tag}] the time uses tabular digits', r)
        c.close()


@case('B2-11')
def t_b2_11(b):
    c, p = fresh(b)
    imp_open(p)
    r = p.evaluate("""() => { const tr = [...document.querySelectorAll('#impDiff tbody tr')];
      const same = tr.find(t => t.dataset.state === 'same'), nw = tr.find(t => t.dataset.state === 'new');
      return {sameDel: same.querySelectorAll('del').length, sameOld: same.querySelector('td.c-old').textContent.trim(), newOld: nw.querySelector('td.c-old').textContent.trim()}; }""")
    check(r['sameDel'] == 0 and r['sameOld'].endswith('/en/about-us/'), 'B2-11 an unchanged («بدون تغییر») row shows its current URL as plain text, not struck out', r)
    check(r['newOld'] == 'خالی', 'B2-11 an empty current value reads «خالی» as in the mockup', r)
    c.close()


@case('B2-21')
def t_b2_21(b):
    c, p = fresh(b)
    js = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', '..', 'assets', 'js', 'admin-lang-map.js'), encoding='utf-8').read()
    check("'no link'" not in js, 'B2-21 no hard-coded English «no link» in the admin JS')
    p.click('#rows tr:nth-child(3) .t-link')
    p.wait_for_selector('#drBody pre.code', timeout=3000)
    pre = p.inner_text('#drBody pre.code')
    want = p.evaluate('window.esLangMap.strings.hlNoLink || ""')
    check(want != '' and ('ar: ' + want) in pre, 'B2-21 the hreflang preview says why a language is omitted with a translated reason', (want, pre))
    c.close()



@case('B2-15')
def t_b2_15(b):
    importlib.reload(fake)
    c = b.new_context(viewport={'width': 1440, 'height': 900})
    c.add_init_script("Object.defineProperty(Navigator.prototype, 'clipboard', {get: () => undefined, configurable: true});")
    p = c.new_page()
    p.errs = []
    p.on('pageerror', lambda e: p.errs.append(str(e)))
    fake.install(p)
    p.goto(ADMIN)
    p.wait_for_selector('#rows tr[data-key]', timeout=5000)
    p.click('#rows tr:nth-child(2) .t-link')
    p.wait_for_selector('#drBody [data-copy]', timeout=3000)
    p.click('#drBody [data-copy]')
    p.wait_for_timeout(400)
    t = p.evaluate("() => [...document.querySelectorAll('.toast')].map(x => x.textContent).join(' | ')")
    check(t.strip() != '', 'B2-15 without the Clipboard API «کپی» still answers (copied via a fallback, or a clear error)', t)
    check(not p.errs, 'B2-15 and throws nothing', p.errs)
    c.close()


@case('B2-22')
def t_b2_22(b):
    for plat, want in (('MacIntel', '⌘Z'), ('Win32', 'Ctrl+Z')):
        importlib.reload(fake)
        c = b.new_context(viewport={'width': 1440, 'height': 900})
        c.add_init_script("Object.defineProperty(Navigator.prototype, 'platform', {get: () => '%s', configurable: true});" % plat)
        p = c.new_page()
        fake.install(p)
        p.goto(ADMIN)
        p.wait_for_selector('#rows tr[data-key]', timeout=5000)
        p.click(ROW5 + ' td.c-ar [data-act=edit]')
        p.keyboard.type('http://ese-new-theme.test/ar/certificates/')
        p.keyboard.press('Enter')
        p.wait_for_selector('#toasts kbd', timeout=3000)
        k = p.inner_text('#toasts kbd').strip()
        check(k == want, f'B2-22 [{plat}] the undo hint shows {want}', k)
        c.close()



@case('B2-19')
def t_b2_19(b):
    c, p = fresh(b)
    fake.STATE['delay'] = 2.0
    fake.STATE['delay_actions'] = ['es_lm_list']
    label = p.evaluate('window.esLangMap.strings.checkBtn')
    p.click('#btnCheck')
    seen = None
    for _ in range(120):
        p.wait_for_timeout(50)
        if p.evaluate("() => /\\u062a\\u0645\\u0627\\u0645/.test(document.getElementById('toasts').innerText)"):
            seen = p.evaluate("() => [document.querySelector('#btnCheck span').textContent, document.getElementById('btnCheck').disabled]")
            break
    check(seen is not None and seen[0] == label and not seen[1], 'B2-19 when the check ends the button is back to «بررسی لینک‌ها» at the same moment as the «done» toast (not after the reload)', (seen, label))
    c.close()


@case('B2-25')
def t_b2_25(b):
    c, p = fresh(b)
    cdp = c.new_cdp_session(p)
    p.focus('#q')
    fake.STATE['calls'].clear()
    for t in ('چ', 'چر', 'چرا'):
        cdp.send('Input.imeSetComposition', {'text': t, 'selectionStart': len(t), 'selectionEnd': len(t)})
        p.wait_for_timeout(400)
    during = fake.STATE['calls'].count('es_lm_list')
    check(during == 0, 'B2-25 no search request while an IME composition is in progress', during)
    cdp.send('Input.insertText', {'text': 'چراغ'})
    p.wait_for_timeout(800)
    after = fake.STATE['calls'].count('es_lm_list')
    check(after == 1 and p.input_value('#q') == 'چراغ', 'B2-25 one search when the composition is committed', (after, p.input_value('#q')))
    c.close()


@case('B-22')
def t_b22(b):
    c, p = fresh(b)
    r = p.evaluate("""() => { const ids = [...document.querySelectorAll('.es-lm-sprite [id]')].map(e => e.id);
      const uses = [...document.querySelectorAll('.es-lm use')].map(u => u.getAttribute('href'));
      return {bad: ids.filter(i => !i.startsWith('es-lm-')), n: ids.length, dangling: [...new Set(uses.filter(h => !document.getElementById(h.slice(1))))], nuse: uses.length}; }""")
    check(r['n'] > 10 and not r['bad'], 'B-22 every sprite id on the admin screen starts with es-lm-', r)
    check(r['nuse'] > 10 and not r['dangling'], 'B-22 every <use> on the screen (server and JS rendered) points at an existing sprite id', r)
    c.close()


@case('B-23')
def t_b23(b):
    c, p = fresh(b)
    r = p.evaluate("""() => [...document.querySelectorAll('#typeSeg button')].map(x => x.childNodes[0].textContent.trim())""")
    check('محصولات' in r and 'برگه‌ها' in r and 'محصول' not in r and 'برگه' not in r, 'B-23 the type segment reads in plural as in the mockup', r)
    c.close()


# ------------------------------------------------------------------ round 3
@case('B3-1')
def t_b3_1(b):
    # hover:none: only a finger tap gets the «what does the dot mean» stop; keyboard and AT activation navigate at once.
    for how in ('enter', 'click0'):
        c, p = fresh(b, 768, 700, url=HEADER, is_mobile=True, has_touch=True)
        hits = []
        p.route('http://ese-new-theme.test/**', lambda r: (hits.append(r.request.url), r.fulfill(status=200, body='ok', content_type='text/html')))
        if how == 'enter':
            p.focus('[data-es-lsw=mobile] a[hreflang=ar]')
            p.keyboard.press('Enter')
        else:
            p.evaluate("() => document.querySelector('[data-es-lsw=mobile] a[hreflang=ar]').click()")
        p.wait_for_timeout(600)
        label = 'keyboard Enter' if how == 'enter' else 'a screen-reader activation (click with detail 0)'
        check(any(h.rstrip('/').endswith('/ar') for h in hits), f'B3-1 [768 hover:none] {label} on a fallback flag follows the link at once', hits)
        c.close()



@case('B3-2')
def t_b3_2(b):
    # Closing an error toast (button or Esc) never drops focus to <body>.
    for how in ('button', 'esc'):
        c, p = fresh(b)
        fake.STATE['fail'] = 'nonce'
        fake.STATE['fail_actions'] = ['es_lm_dismiss']
        p.click('#rows tr:nth-child(3) [data-act=dismiss]')
        p.wait_for_selector('#toastsAlert .toast.is-error', timeout=3000)
        before = active(p)
        p.focus('#toastsAlert .toast.is-error button.close')
        if how == 'button':
            p.keyboard.press('Enter')
        else:
            p.keyboard.press('Escape')
        p.wait_for_timeout(200)
        a = active(p)
        gone = p.locator('#toastsAlert .toast.is-error').count() == 0
        check(gone and a and a['tag'] != 'BODY' and a == before, f'B3-2 closing an error toast ({how}) returns focus to where it was before the toast', (before, a))
        c.close()



TOASTS_JS = """() => { const box = document.getElementById('toasts'); const r = box.getBoundingClientRect(); const cs = getComputedStyle(box);
  return {n: box.querySelectorAll('.toast').length, err: box.querySelectorAll('#toastsAlert .toast').length, h: r.height, vh: innerHeight,
          oy: cs.overflowY, sh: box.scrollHeight, ch: box.clientHeight, texts: [...box.querySelectorAll('.toast span')].map(x => x.textContent)}; }"""


@case('B3-3')
def t_b3_3(b):
    # Persistent error toasts never pile up over the table on a phone.
    c, p = fresh(b, 420, 800)
    fake.STATE['fail_actions'] = ['es_lm_dismiss']
    fake.STATE['fail'] = 'nonce'
    for _ in range(4):
        p.click('#rows tr:nth-child(3) [data-act=dismiss]', force=True)
        p.wait_for_timeout(350)
    r = p.evaluate(TOASTS_JS)
    check(r['err'] == 1, 'B3-3 [420] the same error four times shows one toast, not four', r)
    for mode in ('net', 'html'):
        fake.STATE['fail'] = mode
        p.click('#rows tr:nth-child(3) [data-act=dismiss]', force=True)
        p.wait_for_timeout(350)
    r = p.evaluate(TOASTS_JS)
    shot(p, 'admin-error-toasts-m420.png')
    check(r['err'] == 2 and len(set(r['texts'])) == len(r['texts']) and r['n'] <= 3, 'B3-3 [420] each different error stays once (no duplicates, at most three toasts)', r)
    check(r['h'] <= 0.4 * r['vh'] + 1 and r['oy'] in ('auto', 'scroll'), 'B3-3 [420] the toast stack takes at most 40% of the screen height and scrolls beyond that', r)
    c.close()



@case('B3-4')
def t_b3_4(b):
    # An open edit survives a row-checkbox click and is saved before any action re-renders the table.
    url = 'http://ese-new-theme.test/en/certificates/'
    for then in ('search', 'bulkClear', 'bulkCheck', 'chkAll', 'accept'):
        c, p = fresh(b)
        k5 = p.get_attribute(ROW5, 'data-key')
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.type(url)
        p.click('#rows tr:nth-child(7) [data-act=sel]')
        p.wait_for_timeout(300)
        if then == 'search':
            if p.is_visible('#bulkNone'):
                p.click('#bulkNone')
            p.fill('#q', 'چراغ')
            p.wait_for_timeout(900)
        elif then == 'chkAll':
            p.click('#chkAll')
            p.wait_for_timeout(700)
        elif then == 'accept':
            p.click('#rows tr:nth-child(3) [data-act=accept]')
            p.wait_for_timeout(1200)
        else:
            p.click('#' + then)
            p.wait_for_timeout(1500)
        en5 = fake.ROWS[k5]['en']['url']
        ed = p.evaluate("() => { const i = document.querySelector('[data-editor]'); return i ? i.value : null; }")
        check(en5.endswith('/en/certificates/') or ed == url, f'B3-4 an edit open when a row checkbox is clicked is not lost by «{then}» (saved, or still open with the typed value)', (en5, ed, fake.STATE['calls']))
        c.close()
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://other.example/x/')
    p.click('#rows tr:nth-child(7) [data-act=sel]')
    p.wait_for_timeout(400)
    r = p.evaluate("() => { const i = document.querySelector('[data-editor]'); return i ? [i.value, i.getAttribute('aria-invalid')] : null; }")
    check(r and r[0] == 'http://other.example/x/' and r[1] == 'true', 'B3-4 an invalid edit stays open with its error after a checkbox click', r)
    c.close()



@case('B4-1')
def t_b4_1(b):
    # Moving to the search box with an invalid edit open never pulls focus back into the editor.
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://other.example/x/')
    p.click('#rows tr:nth-child(7) [data-act=sel]')
    p.wait_for_timeout(400)
    p.click('#q')
    p.keyboard.type('abc')
    p.wait_for_timeout(900)
    r = p.evaluate("""() => { const i = document.querySelector('[data-editor]'); const m = document.getElementById('edMsg');
      return {ed: i ? i.value : null, inv: i ? i.getAttribute('aria-invalid') : null, err: !!(m && m.className === 'err'), q: document.getElementById('q').value, act: document.activeElement.id}; }""")
    check(r['q'] == 'abc' and r['act'] == 'q', 'B4-1 typing in the search box with an invalid edit open goes to the search box (focus stays there)', r)
    check(r['ed'] == 'http://other.example/x/' and r['inv'] == 'true' and r['err'], 'B4-1 the invalid edit keeps its value and shows its error, untouched by the typing', r)
    c.close()


def _err_toasts(p, msgs):
    fake.STATE['fail'] = 'msg'
    fake.STATE['fail_actions'] = ['es_lm_dismiss']
    for m in msgs:
        fake.STATE['fail_msg'] = m
        p.evaluate("document.querySelector('#rows tr:nth-child(3) [data-act=dismiss]').click()")
        p.wait_for_timeout(450)


@case('B4-2')
def t_b4_2(b):
    # When the toast stack overflows (landscape phone), the newest toast is in view.
    c, p = fresh(b, 800, 360)
    _err_toasts(p, [f'پیام خطای شماره {i + 1}: این یک پیام طولانی برای آزمودن شکستن خط در صفحه کوچک موبایل است و باید کامل خوانده شود.' for i in range(3)])
    r = p.evaluate("""() => { const box = document.getElementById('toasts'); const all = box.querySelectorAll('.toast'); const last = all[all.length - 1];
      const b = box.getBoundingClientRect(), t = last.getBoundingClientRect();
      return {n: all.length, sh: box.scrollHeight, ch: box.clientHeight, st: box.scrollTop, inView: t.top >= b.top - 1 && t.bottom <= b.bottom + 1,
              newest: last.textContent.includes('شماره 3')}; }""")
    shot(p, 'admin-toasts-overflow-800x360.png')
    check(r['sh'] > r['ch'], 'B4-2 [800x360] three long errors overflow the 40vh stack (the case under test)', r)
    check(r['newest'] and r['inView'], 'B4-2 [800x360] the newest toast is scrolled fully into view', r)
    c.close()


@case('B4-3')
def t_b4_3(b):
    # The three-toast cap never removes the toast the user is on, and focus never drops to <body>.
    c, p = fresh(b, 420, 800)
    _err_toasts(p, ['خطای اول'])
    p.focus('#toastsAlert .toast button.close')
    _err_toasts(p, ['خطای دوم', 'خطای سوم', 'خطای چهارم'])
    r = p.evaluate("""() => { const a = document.activeElement; const t = a && a.closest('.toast');
      return {n: document.querySelectorAll('#toasts .toast').length, tag: a ? a.tagName : null, inToast: !!t, msg: t ? t.getAttribute('data-msg') : null}; }""")
    check(r['n'] <= 3, 'B4-3 at most three toasts after four errors', r)
    check(r['tag'] != 'BODY' and r['inToast'] and 'خطای اول' in (r['msg'] or ''), 'B4-3 the focused toast survives the cap and keeps focus', r)
    p.keyboard.press('Enter')
    p.wait_for_timeout(200)
    a = active(p)
    check(a and a['tag'] != 'BODY', 'B4-3 closing it afterwards still returns focus (not <body>)', a)
    c.close()


def _titles(p):
    return p.evaluate("() => Array.from(document.querySelectorAll('#rows .t-link')).map(x => x.textContent.trim())")


def _held_search(p, word='پارک'):
    # An invalid edit open, then the user moves to the search box and types: the search waits (B4-1).
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://other.example/x/')
    p.click('#q')
    p.keyboard.type(word)
    p.wait_for_timeout(800)


@case('B5-1')
def t_b5_1(b):
    # A search held back by an invalid edit runs once the edit is saved (Enter) or cancelled (Esc).
    word = 'پارک'
    want = sorted(r['title'] for r in fake.ROWS.values() if word in r['title'] or word in r['fa'])[:10]
    for how in ('Enter', 'Escape'):
        c, p = fresh(b)
        _held_search(p, word)
        before = saves()
        p.click('[data-editor]')
        if how == 'Enter':
            p.keyboard.press('Control+A')
            p.keyboard.type('http://ese-new-theme.test/en/certificates/')
        p.keyboard.press(how)
        p.wait_for_timeout(1300)
        got = sorted(_titles(p))
        q = p.input_value('#q')
        check(q == word and got == want and saves() - before == (1 if how == 'Enter' else 0),
              f'B5-1 after the held edit is settled by {how}, the typed search is applied (box and table agree)', (q, got, want, saves() - before))
        check(not p.errs, f'B5-1 {how}: no page errors', p.errs)
        c.close()


@case('B5-2')
def t_b5_2(b):
    # The newest toast is in view in an overflowing stack whichever live region it is in.
    long_ = 'پیام خطای شماره {}: این یک پیام طولانی برای آزمودن شکستن خط در صفحه کوچک موبایل است و باید کامل خوانده شود.'
    vis = """(needle) => { const box = document.getElementById('toasts'); const b = box.getBoundingClientRect();
      const t = [...box.querySelectorAll('.toast')].find(x => (x.getAttribute('data-msg') || '').includes(needle));
      if (!t) return {found: false, n: box.querySelectorAll('.toast').length};
      const r = t.getBoundingClientRect(); return {found: true, sh: box.scrollHeight, ch: box.clientHeight, inView: r.top >= b.top - 1 && r.bottom <= b.bottom + 1}; }"""

    def save5(p):
        fake.STATE['fail'] = None
        fake.STATE['fail_actions'] = None
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.press('Control+A')
        p.keyboard.type('http://ese-new-theme.test/en/certificates/')
        p.keyboard.press('Enter')
        p.wait_for_timeout(800)
        p.focus('#rows tr:nth-child(2) .t-link')

    # errors first, then a successful save: the newest is the polite undo toast
    c, p = fresh(b, 800, 360)
    _err_toasts(p, [long_.format(1), long_.format(2)])
    save5(p)
    r = p.evaluate("""() => { const box = document.getElementById('toasts'); const b = box.getBoundingClientRect(); const t = box.querySelector('#toastsPolite .toast:last-child');
      if (!t) return {found: false}; const r = t.getBoundingClientRect(); return {found: true, sh: box.scrollHeight, ch: box.clientHeight, inView: r.top >= b.top - 1 && r.bottom <= b.bottom + 1, undo: !!t.querySelector('.undo')}; }""")
    shot(p, 'admin-toasts-mixed-polite-newest-800x360.png')
    check(r.get('found') and r['sh'] > r['ch'] and r['inView'] and r['undo'], 'B5-2 [800x360] errors then a save: the newest (undo) toast is fully in view', r)
    c.close()
    # a save first, then errors: the newest is the last error
    c, p = fresh(b, 800, 360)
    save5(p)
    _err_toasts(p, [long_.format(1), long_.format(2)])
    r = p.evaluate(vis, 'شماره 2')
    check(r.get('found') and r['sh'] > r['ch'] and r['inView'], 'B5-2 [800x360] a save then errors: the newest error toast is fully in view', r)
    c.close()


@case('B5-3')
def t_b5_3(b):
    # While the search is held, the error is written once and the search box says why it waits.
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.type('http://other.example/x/')
    p.evaluate("() => { window.__mut = 0; new MutationObserver(m => { window.__mut += m.length; }).observe(document.getElementById('edMsg'), {childList: true, subtree: true, characterData: true, attributes: true}); }")
    p.click('#q')
    for ch in 'پارک':
        p.keyboard.type(ch)
        p.wait_for_timeout(400)
    mut = p.evaluate('window.__mut')
    check(mut <= 1, 'B5-3 typing four paused keys in the held search rewrites the edit error at most once', mut)
    hint = """() => { const q = document.getElementById('q'); const ids = (q.getAttribute('aria-describedby') || '').split(/\\s+/).filter(Boolean);
      const els = ids.map(i => document.getElementById(i)).filter(Boolean); const vis = els.filter(e => !e.hidden && e.getClientRects().length > 0);
      return {ids: ids, text: vis.map(e => e.textContent.trim()).join(' | ')}; }"""
    h = p.evaluate(hint)
    check(h['text'] != '', 'B5-3 while the search is held, the search box is described by a visible hint', h)
    p.click('[data-editor]')
    p.keyboard.press('Escape')
    p.wait_for_timeout(600)
    h2 = p.evaluate(hint)
    check(h2['text'] == '', 'B5-3 once the edit is cancelled, the hint is gone from the search box', h2)
    c.close()
    # the hint also goes when the edit is fixed and saved
    c, p = fresh(b)
    _held_search(p)
    p.click('[data-editor]')
    p.keyboard.press('Control+A')
    p.keyboard.type('http://ese-new-theme.test/en/certificates/')
    p.keyboard.press('Enter')
    p.wait_for_timeout(1000)
    h3 = p.evaluate(hint)
    check(h3['text'] == '', 'B5-3 once the edit is fixed and saved, the hint is gone from the search box', h3)
    c.close()


# ------------------------------------------------------------------ round 6: one pending search
WORD = 'پارک'
FIXED = 'http://ese-new-theme.test/en/certificates/'
ROW5_KEY = 'p:1235'
ROW5_TITLE = 'گواهینامه\u200cها و استانداردها'
EDIT_STATE = """() => { const ed = document.querySelector('[data-editor]'); const a = document.activeElement; const tr = ed && ed.closest('tr');
  return {editor: !!ed, edKey: tr ? tr.getAttribute('data-key') : null, edVal: ed ? ed.value : null, inv: ed ? ed.getAttribute('aria-invalid') : null,
          msg: (document.getElementById('edMsg') || {}).textContent || '', act: a ? a.tagName + (a.id ? '#' + a.id : '') : null,
          actKey: a && a.closest('tr') ? a.closest('tr').getAttribute('data-key') : null, actL: a ? a.getAttribute('data-l') : null,
          toasts: [...document.querySelectorAll('#toasts .toast')].map(t => ({text: t.textContent, err: t.classList.contains('is-error')})),
          q: document.getElementById('q').value, hint: !document.getElementById('qHeld').hidden}; }"""


def _match(word):
    return sorted(r['title'] for r in fake.ROWS.values() if word in r['title'] or word in r['fa'])


def _fix_held(p, word=WORD):
    # Held search (invalid edit + typed search), then the user goes back and fixes the edit.
    _held_search(p, word)
    p.click('[data-editor]')
    p.keyboard.press('Control+A')
    p.keyboard.type(FIXED)


def _agrees(p, word=WORD):
    # The box, the last list request and the table say the same search.
    titles = _titles(p)
    lists = fake.STATE['lists']
    return p.input_value('#q') == word and bool(lists) and lists[-1] == word and all(t in _match(word) for t in titles), {'q': p.input_value('#q'), 'lists': lists[-3:], 'titles': titles}


@case('B6-1')
def t_b6_1(b):
    # A held search survives the edit being fixed and the user then acting on the list (B6-1).
    acts = {
        'status chip': "#statusChips button[aria-pressed=false]",
        'type segment': "#typeSeg button[data-type=page]",
        'pagination': "#pgBtns button[data-pg='2']",
        'sort': "#lmTable thead th[data-sort] .sortb",
        'another cell': "#rows tr:nth-child(2) td.c-en [data-act=edit]",
    }
    for name, sel in acts.items():
        c, p = fresh(b)
        _fix_held(p)
        before = saves()
        p.click(sel)
        p.wait_for_timeout(1400)
        ok, det = _agrees(p)
        st = p.evaluate(EDIT_STATE)
        check(ok and saves() - before == 1, f'B6-1 fix the held edit, then {name}: the edit is saved once and the typed search is applied (box, request, table agree)', (det, saves() - before))
        check(not st['editor'] or st['edKey'] in [r['key'] for r in fake.ROWS.values() if WORD in r['title'] or WORD in r['fa']],
              f'B6-1 {name}: no editor is left on a row outside the search', st)
        check(not p.errs, f'B6-1 {name}: no page errors', p.errs)
        c.close()
    # page size too
    c, p = fresh(b)
    _fix_held(p)
    p.select_option('#pgSize', '25')
    p.wait_for_timeout(1400)
    ok, det = _agrees(p)
    check(ok, 'B6-1 fix the held edit, then page size: the typed search is applied', det)
    c.close()
    # typed text is never dropped silently: no edit at all, type and click a chip before the debounce
    c, p = fresh(b)
    p.click('#q')
    p.keyboard.type(WORD)
    p.click("#statusChips button[aria-pressed=false]")
    p.wait_for_timeout(1200)
    ok, det = _agrees(p)
    check(ok, 'B6-1 a chip clicked before the search debounce fires applies the typed search too', det)
    c.close()


@case('B6-2')
def t_b6_2(b):
    # Focus after a held search settles: the edited row's cell if still listed, else the search box (B6-2).
    for how in ('Escape', 'Tab', 'Enter'):
        for word, stays in ((WORD, False), ('استاندارد', True)):
            c, p = fresh(b)
            if how == 'Escape':
                _held_search(p, word)
                p.click('[data-editor]')
            else:
                _fix_held(p, word)
            p.keyboard.press(how)
            p.wait_for_timeout(1400)
            st = p.evaluate(EDIT_STATE)
            ok, det = _agrees(p, word)
            # Tab goes where the user sent it when that is still there (the same row's next cell).
            want = (st['actKey'] == ROW5_KEY and (st['actL'] == 'en' or how == 'Tab')) if stays else st['act'] == 'INPUT#q'
            check(ok and st['act'] != 'BODY' and want, f'B6-2 {how} settles the held edit, row {"stays" if stays else "leaves"}: focus on {"its cell" if stays else "#q"}, never <body>', (st, det))
            c.close()
    # control: Esc without a typed search keeps focus on the cell (B2 behaviour)
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.press('Escape')
    p.wait_for_timeout(500)
    st = p.evaluate(EDIT_STATE)
    check(st['actKey'] == ROW5_KEY and st['actL'] == 'en', 'B6-2 control: Esc with no held search returns focus to the cell', st)
    c.close()


@case('B6-3')
def t_b6_3(b):
    # A save that fails while a search is held is never invisible and never comes back later (B6-3).
    for delay in (0, 0.4):
        c, p = fresh(b)
        _fix_held(p)
        fake.STATE.update({'fail': 'msg', 'fail_actions': ['es_lm_save'], 'fail_msg': 'ذخیره ناموفق بود', 'delay': delay, 'delay_actions': ['es_lm_save']})
        p.keyboard.press('Enter')
        p.wait_for_timeout(1400 + int(delay * 1000))
        st = p.evaluate(EDIT_STATE)
        shown = (st['editor'] and st['edKey'] == ROW5_KEY and st['inv'] == 'true' and 'ذخیره ناموفق بود' in st['msg']) \
            or any(t['err'] and 'ذخیره ناموفق بود' in t['text'] for t in st['toasts'])
        check(shown and st['act'] != 'BODY', f'B6-3 [delay {delay}] Enter, save fails: the error is shown (inline editor or alert toast), focus not on <body>', st)
        check(st['editor'] and st['edVal'] == FIXED, f'B6-3 [delay {delay}] the user\'s value stays in the reopened editor (row still listed: the search waited)', st)
        check(p.evaluate("() => document.querySelectorAll('#rows tr[data-key]').length") > 3 and fake.STATE['lists'].count(WORD) == 0,
              f'B6-3 [delay {delay}] the held search did not run before the save failed', fake.STATE['lists'])
        fake.STATE.update({'fail': None, 'fail_actions': None, 'delay': 0})
        p.keyboard.press('Escape')
        p.wait_for_timeout(1300)
        st = p.evaluate(EDIT_STATE)
        ok, det = _agrees(p)
        check(ok and not st['editor'] and st['act'] == 'INPUT#q', f'B6-3 [delay {delay}] Esc on the failed editor: the search runs, no editor, focus on #q', (st, det))
        p.keyboard.press('Control+A')
        p.keyboard.press('Backspace')
        p.wait_for_timeout(1000)
        st = p.evaluate(EDIT_STATE)
        check(not st['editor'] and st['act'] == 'INPUT#q', f'B6-3 [delay {delay}] clearing the search later never reopens a stale editor or steals focus', st)
        c.close()
    # a failure whose row has left the list (the user moved on with a chip that filters it out)
    c, p = fresh(b)
    _fix_held(p)
    fake.STATE.update({'fail': 'msg', 'fail_actions': ['es_lm_save'], 'fail_msg': 'ذخیره ناموفق بود'})
    p.click("#statusChips button[aria-pressed=false]")
    p.wait_for_timeout(1400)
    st = p.evaluate(EDIT_STATE)
    errs = [t['text'] for t in st['toasts'] if t['err']]
    check(any('ذخیره ناموفق بود' in t and ROW5_TITLE in t and 'certificates' in t for t in errs), 'B6-3 a failed save of a row no longer listed is an alert toast with the row title and the user\'s value', st)
    check(not st['editor'] and st['act'] != 'BODY', 'B6-3 no stale editor is opened for it, focus not on <body>', st)
    fake.STATE.update({'fail': None, 'fail_actions': None})
    p.click('#q')
    p.keyboard.press('Control+A')
    p.keyboard.press('Backspace')
    p.wait_for_timeout(1000)
    st = p.evaluate(EDIT_STATE)
    check(not st['editor'] and st['act'] == 'INPUT#q', 'B6-3 clearing the search afterwards never reopens that editor', st)
    c.close()
    # the failure toast offers «ویرایش دوباره» when the row is listed, reopening the editor with the value
    c, p = fresh(b)
    p.click(ROW5 + ' td.c-en [data-act=edit]')
    p.keyboard.press('Control+A')
    p.keyboard.type(FIXED)
    fake.STATE.update({'fail': 'msg', 'fail_actions': ['es_lm_save'], 'fail_msg': 'ذخیره ناموفق بود'})
    p.click('#rows tr:nth-child(2) [data-act=drawer]')
    p.wait_for_timeout(900)
    p.keyboard.press('Escape')
    p.wait_for_timeout(400)
    fake.STATE.update({'fail': None, 'fail_actions': None})
    re = p.locator('#toastsAlert .toast button.undo')
    has = re.count() > 0 and 'ویرایش دوباره' in (re.first.text_content() or '')
    check(has, 'B6-3 the failure toast of a listed row offers «ویرایش دوباره»', p.evaluate(EDIT_STATE))
    if has:
        re.first.click()
        p.wait_for_timeout(400)
        st = p.evaluate(EDIT_STATE)
        check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['act'] == 'INPUT', 'B6-3 «ویرایش دوباره» reopens the row\'s editor with the user\'s value, focused', st)
    c.close()


@case('B6-4')
def t_b6_4(b):
    # The undo toast names the row even when the held search removes it from the list (B6-4).
    for how in ('Enter', 'Tab', 'chip'):
        c, p = fresh(b)
        _fix_held(p)
        if how == 'chip':
            p.click("#statusChips button[aria-pressed=false]")
        else:
            p.keyboard.press(how)
        p.wait_for_timeout(1400)
        st = p.evaluate(EDIT_STATE)
        pol = [t['text'] for t in st['toasts'] if not t['err']]
        check(any(ROW5_TITLE in t for t in pol), f'B6-4 {how}: the save toast names the row («{ROW5_TITLE}»), not «»', pol)
        c.close()


@case('B6-5')
def t_b6_5(b):
    # The new toast is fully in view when it lands above the visible part of an already-scrolled stack (B6-5).
    long_ = 'پیام خطای شماره {}: این یک پیام طولانی برای آزمودن شکستن خط در صفحه کوچک موبایل است و باید کامل خوانده شود.'
    for motion in ('no-preference', 'reduce'):
        c, p = fresh(b, 800, 360, reduced_motion=motion)
        _err_toasts(p, [long_.format(i + 1) for i in range(3)])
        st0 = p.evaluate("() => document.getElementById('toasts').scrollTop")
        fake.STATE['fail'] = None
        fake.STATE['fail_actions'] = None
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.press('Control+A')
        p.keyboard.type(FIXED)
        p.keyboard.press('Enter')
        p.wait_for_timeout(900)
        p.focus('#rows tr:nth-child(2) .t-link')
        r = p.evaluate("""() => { const box = document.getElementById('toasts'); const b = box.getBoundingClientRect(); const t = box.querySelector('#toastsPolite .toast:last-child');
          if (!t) return {found: false}; const r = t.getBoundingClientRect();
          return {found: true, st: box.scrollTop, top: Math.round(r.top - b.top), bottom: Math.round(b.bottom - r.bottom), inView: r.top >= b.top - 1 && r.bottom <= b.bottom + 1}; }""")
        shot(p, f'admin-toasts-scrolled-stack-{motion}-800x360.png')
        check(st0 > 0 and r.get('found') and r['inView'], f'B6-5 [{motion}] from a scrolled stack (scrollTop {st0}), the new undo toast lands fully in view', r)
        c.close()



# ------------------------------------------------------------------ round 7
# Slow saves are a delay inside the page's fetch (the route handler would block the test's own
# clicks), so the user can act while a save is in flight. Every es_lm_save the page sends is kept.
SLOW_SAVE_JS = """(ms) => { if (!window.__lmSlow) { const of = window.fetch; window.__lmSlow = {ms: 0}; window.__lmSaves = [];
  window.fetch = async function (u, o) {
    if (o && o.body instanceof FormData && o.body.get('action') === 'es_lm_save') { window.__lmSaves.push(o.body.get('url')); if (window.__lmSlow.ms) { await new Promise(r => setTimeout(r, window.__lmSlow.ms)); } }
    return of.apply(this, arguments); }; } window.__lmSlow.ms = ms; }"""
# Samples document.activeElement every 10 ms: [ms, 'BODY' | '#id' | 'TAG@rows[...]' | 'TAG[status/type/pg/act]'].
FOCUS_TL_JS = """() => { clearInterval(window.__tlI); window.__tl = []; const t0 = performance.now(); const f = () => { const a = document.activeElement;
  const d = !a || a === document.body ? 'BODY' : (a.id ? '#' + a.id : a.tagName + (a.closest('#rows') ? '@rows' : '') + '[' + (a.getAttribute('data-status') || a.getAttribute('data-type') || a.getAttribute('data-pg') || a.getAttribute('data-act') || '') + ']');
  const l = window.__tl; if (!l.length || l[l.length - 1][1] !== d) { l.push([Math.round(performance.now() - t0), d]); } }; f(); window.__tlI = setInterval(f, 10); }"""
FIX_ROW5 = "#rows tr[data-key='p:1235'] td.c-en [data-act=edit]"


def _undo_save(p):
    # Press the undo of the newest save toast (the polite one with «بازگردانی»).
    u = p.locator('#toastsPolite .toast button.undo')
    if not u.count():
        return False
    u.last.click()
    p.wait_for_timeout(900)
    return True


@case('B7-1')
def t_b7_1(b):
    # A second Enter while the save is in flight never sends a second save, and undo restores the original (B7-1).
    for variant in ('held search', 'no search'):
        c, p = fresh(b)
        orig = fake.ROWS[ROW5_KEY]['en']['url']
        if variant == 'held search':
            _fix_held(p)
        else:
            p.click(ROW5 + ' td.c-en [data-act=edit]')
            p.keyboard.press('Control+A')
            p.keyboard.type(FIXED)
        before = saves()
        p.keyboard.press('Enter')
        p.keyboard.press('Enter')
        p.wait_for_timeout(1500)
        check(saves() - before == 1 and fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, f'B7-1 [{variant}] Enter, Enter: exactly one es_lm_save', (saves() - before, fake.ROWS[ROW5_KEY]['en']['url']))
        undone = _undo_save(p)
        check(undone and fake.ROWS[ROW5_KEY]['en']['url'] == orig, f'B7-1 [{variant}] then «بازگردانی» restores the original value', (undone, orig, fake.ROWS[ROW5_KEY]['en']['url']))
        check(not p.errs, f'B7-1 [{variant}] no page errors', p.errs)
        c.close()
    # a slow save (1.5 s): the editor is closed at once, typing and Enter during the save send nothing
    c, p = fresh(b)
    p.evaluate(SLOW_SAVE_JS, 1500)
    orig = fake.ROWS[ROW5_KEY]['en']['url']
    _fix_held(p, 'استاندارد')
    p.keyboard.press('Enter')
    p.wait_for_timeout(200)
    mid = p.evaluate(EDIT_STATE)
    check(not mid['editor'] and mid['act'] != 'BODY', 'B7-1 [slow] after Enter the editor is closed at once while the save runs, focus not on <body>', mid)
    p.keyboard.type('x')
    p.keyboard.press('Enter')
    p.wait_for_timeout(2600)
    sent = p.evaluate('window.__lmSaves')
    check(sent == [FIXED] and fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, 'B7-1 [slow] typing and Enter during the save send no second save', sent)
    p.keyboard.press('Escape')
    p.wait_for_timeout(300)
    p.evaluate(SLOW_SAVE_JS, 0)  # the undo's own save answers at once
    undone = _undo_save(p)
    check(undone and fake.ROWS[ROW5_KEY]['en']['url'] == orig, 'B7-1 [slow] «بازگردانی» restores the original value', (undone, fake.ROWS[ROW5_KEY]['en']['url']))
    c.close()



def _failed_editor(p, word=None):
    # A save that fails on Enter leaves the inline failed editor (with a held search when word is given).
    fake.STATE.update({'fail': 'msg', 'fail_actions': ['es_lm_save'], 'fail_msg': 'ذخیره ناموفق بود'})
    if word:
        _fix_held(p, word)
    else:
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.press('Control+A')
        p.keyboard.type(FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(700)
    fake.STATE.update({'fail': None, 'fail_actions': None})
    return p.evaluate(EDIT_STATE)


@case('B7-2')
def t_b7_2(b):
    # A failed inline editor and a held search, then a click on another cell: focus goes back into
    # the failed editor (its value kept) with its error said, never to <body> (B7-2).
    c, p = fresh(b)
    st0 = _failed_editor(p, 'استاندارد')
    check(st0['editor'] and st0['inv'] == 'true' and st0['edVal'] == FIXED, 'B7-2 setup: the save failed and the inline editor holds the value', st0)
    p.evaluate(FOCUS_TL_JS)
    p.click('#rows tr:nth-child(2) td.c-ar [data-act=edit]')
    p.wait_for_timeout(1000)
    st = p.evaluate(EDIT_STATE)
    tl = p.evaluate('window.__tl')
    check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['act'] == 'INPUT', 'B7-2 the failed editor keeps its value and takes focus back', st)
    check(not any(d == 'BODY' for _, d in tl), 'B7-2 focus is never on <body> after the click', tl)
    check(any(t['err'] and 'ذخیره ناموفق بود' in t['text'] for t in st['toasts']), 'B7-2 the reason is announced (an alert with the save error)', st['toasts'])
    check(fake.STATE['lists'].count('استاندارد') == 0, 'B7-2 the held search still waits for the failed edit', fake.STATE['lists'])
    c.close()



def _tl_ok(tl, want):
    # After the press: never <body>, never a table cell, and the last sample is the pressed control.
    bad = [x for x in tl if x[1] == 'BODY' or '@rows' in x[1]]
    return not bad and bool(tl) and want(tl[-1][1]), bad


@case('B7-3')
def t_b7_3(b):
    # Focus on a status chip, type segment or page button survives the re-renders that follow a
    # save: the flush render, the list reload and the 1400 ms highlight clear (B7-3).
    ctl = {
        'status chip': ("#statusChips button[data-status=miss]", lambda d: d == 'BUTTON[miss]'),
        'type segment': ("#typeSeg button[data-type=product]", lambda d: d == 'BUTTON[product]'),
        'page button': ("#pgBtns button[data-pg='2']", lambda d: d.startswith('BUTTON[') and d[7:-1].isdigit()),
    }
    for name, (sel, want) in ctl.items():
        for how in ('mouse', 'keyboard'):
            for delay in (0, 1000):
                c, p = fresh(b)
                p.evaluate(SLOW_SAVE_JS, delay)
                _fix_held(p)
                p.evaluate(FOCUS_TL_JS)
                if how == 'mouse':
                    p.click(sel)
                else:
                    p.focus(sel)
                    p.keyboard.press('Enter')
                p.wait_for_timeout(2000 + delay)
                tl = p.evaluate('window.__tl')
                ok, bad = _tl_ok(tl[1:], want)
                check(ok and saves() == 1, f'B7-3 held edit fixed, then {name} by {how}, save {delay} ms: focus stays on the control (never <body>, never the table)', (bad, tl))
                c.close()
    # control: no held search, a save, then a chip within the 1400 ms highlight
    for name, (sel, want) in ctl.items():
        c, p = fresh(b)
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.press('Control+A')
        p.keyboard.type(FIXED)
        p.keyboard.press('Enter')
        p.wait_for_timeout(300)
        p.evaluate(FOCUS_TL_JS)
        p.click(sel)
        p.wait_for_timeout(1900)
        tl = p.evaluate('window.__tl')
        ok, bad = _tl_ok(tl[1:], want)
        check(ok, f'B7-3 a save, then {name} during the highlight: the highlight clear does not drop focus', (bad, tl))
        c.close()
    # the page-size select keeps focus too
    c, p = fresh(b)
    _fix_held(p)
    p.focus('#pgSize')
    p.evaluate(FOCUS_TL_JS)
    p.select_option('#pgSize', '25')
    p.wait_for_timeout(1900)
    tl = p.evaluate('window.__tl')
    ok, bad = _tl_ok(tl, lambda d: d == '#pgSize')
    check(ok, 'B7-3 held edit fixed, then the page size: focus stays on the select', (bad, tl))
    c.close()



@case('B7-4')
def t_b7_4(b):
    # A page button pressed right after a held search applies that search from page 1 (B7-4).
    word = 'ا'
    for path in ('save', 'no save'):
        c, p = fresh(b)
        if path == 'save':
            _fix_held(p, word)
        else:
            p.click(ROW5 + ' td.c-en [data-act=edit]')
            p.keyboard.type('http://other.example/x/')
            p.click('#q')
            p.keyboard.type(word)
            p.wait_for_timeout(800)
            p.click('[data-editor]')
            p.keyboard.press('Control+A')
            p.keyboard.press('Backspace')  # back to its original (empty) value: nothing to save
        p.click("#pgBtns button[data-pg='3']")
        p.wait_for_timeout(1500)
        last = fake.STATE['pages'][-1] if fake.STATE['pages'] else None
        cur = p.evaluate("() => (document.querySelector('#pgBtns [aria-current=page]') || {}).textContent")
        check(last == (word, 1) and cur == '۱', f'B7-4 [{path}] page 3 pressed right after the held search: the search is shown from page 1', (fake.STATE['pages'][-3:], cur))
        c.close()
    # control: with the search already applied, a page button goes to that page
    c, p = fresh(b)
    p.click('#q')
    p.keyboard.type(word)
    p.wait_for_timeout(900)
    p.click("#pgBtns button[data-pg='3']")
    p.wait_for_timeout(900)
    check(fake.STATE['pages'][-1] == (word, 3), 'B7-4 control: an applied search, then page 3 → page 3', fake.STATE['pages'][-3:])
    c.close()



MOUNTS_JS = """() => { window.__mounts = 0; new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => {
  if (n.nodeType === 1 && (n.matches('[data-editor]') || n.querySelector('[data-editor]'))) window.__mounts++; }))).observe(document.getElementById('rows'), {childList: true, subtree: true}); }"""


@case('B7-5')
def t_b7_5(b):
    # A held edit put back to its original value, then a click on another cell: the search runs
    # first and that editor opens only if its row is still listed, never mounted and dropped (B7-5).
    for word, stays in ((WORD, False), ('درباره', True)):
        c, p = fresh(b)
        p.click(ROW5 + ' td.c-en [data-act=edit]')
        p.keyboard.type('http://other.example/x/')
        p.click('#q')
        p.keyboard.type(word)
        p.wait_for_timeout(800)
        p.click('[data-editor]')
        p.keyboard.press('Control+A')
        p.keyboard.press('Backspace')
        p.evaluate(MOUNTS_JS)
        key2 = p.get_attribute('#rows tr:nth-child(2)', 'data-key')
        p.click('#rows tr:nth-child(2) td.c-ar [data-act=edit]')
        p.wait_for_timeout(1200)
        st = p.evaluate(EDIT_STATE)
        mounts = p.evaluate('window.__mounts')
        ok, det = _agrees(p, word)
        if stays:
            check(ok and st['editor'] and st['edKey'] == key2 and st['act'] == 'INPUT' and mounts == 1, f'B7-5 [row stays in «{word}»] the search runs, then the clicked cell\'s editor opens once, focused', (st, mounts, det))
        else:
            check(ok and not st['editor'] and mounts == 0 and st['act'] == 'INPUT#q', f'B7-5 [row leaves «{word}»] the search runs, no editor is ever mounted for that row, focus on #q', (st, mounts, det))
        c.close()



@case('B7-6')
def t_b7_6(b):
    # A failed inline editor (no search), then a click on another cell: the failed value is never
    # thrown away silently. The failed editor keeps it and takes focus; Esc discards it (B7-6).
    c, p = fresh(b)
    st0 = _failed_editor(p)
    check(st0['editor'] and st0['inv'] == 'true', 'B7-6 setup: the save failed and the inline editor is open', st0)
    p.click('#rows tr:nth-child(2) td.c-ar [data-act=edit]')
    p.wait_for_timeout(600)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['act'] == 'INPUT', 'B7-6 the failed editor keeps the value and takes focus back', st)
    check(any(t['err'] and 'ذخیره ناموفق بود' in t['text'] for t in st['toasts']), 'B7-6 the reason is announced (an alert with the save error)', st['toasts'])
    p.keyboard.press('Escape')
    p.wait_for_timeout(400)
    key2 = p.get_attribute('#rows tr:nth-child(2)', 'data-key')
    p.click('#rows tr:nth-child(2) td.c-ar [data-act=edit]')
    p.wait_for_timeout(500)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == key2 and st['act'] == 'INPUT', 'B7-6 after Esc (an explicit cancel) the other cell opens normally', st)
    check(saves() == 1, 'B7-6 nothing was saved again on the way', saves())
    c.close()


ROW5_TITLE = 'گواهینامه‌ها و استانداردها'
ROW2_AR = "#rows tr[data-key='p:1214'] td.c-ar [data-act=edit]"
TYPED_AR = 'http://ese-new-theme.test/ar/zzz-typed/'
REEDIT_JS = """() => [...document.querySelectorAll('#toasts .toast.is-error')].map(t => ({text: t.textContent, btn: (t.querySelector('button.undo') || {}).textContent || ''}))"""


def _slow_fail(p, ms=1200):
    # Every es_lm_save waits ms and then fails with «ذخیره ناموفق بود».
    p.evaluate(SLOW_SAVE_JS, ms)
    fake.STATE.update({'fail': 'msg', 'fail_actions': ['es_lm_save'], 'fail_msg': 'ذخیره ناموفق بود'})


def _no_fail(p):
    fake.STATE.update({'fail': None, 'fail_actions': None})
    p.evaluate(SLOW_SAVE_JS, 0)


@case('B8-1')
def t_b8_1(b):
    # A failing commit save never replaces an editor the user opened while it ran: that editor
    # keeps its value and focus, and the failure is an alert naming row 5 and its value with
    # «ویرایش دوباره» (B8-1).
    for how in ('Enter', 'Tab'):
        c, p = fresh(b)
        _slow_fail(p)
        p.click(FIX_ROW5)
        p.keyboard.press('Control+A')
        p.keyboard.type(FIXED)
        if how == 'Enter':
            p.keyboard.press('Enter')
            p.wait_for_timeout(150)
            p.click(ROW2_AR)
        else:
            p.keyboard.press('Tab')  # the blur commits it
            p.wait_for_timeout(300)
            p.focus(ROW2_AR)
            p.keyboard.press('Enter')
        p.wait_for_timeout(100)
        p.keyboard.type(TYPED_AR)
        mid = p.evaluate(EDIT_STATE)
        check(mid['editor'] and mid['edKey'] == 'p:1214' and mid['edVal'] == TYPED_AR, f'B8-1 [{how}] setup: during the slow save another row\'s editor is open and typed into', mid)
        p.wait_for_timeout(1700)
        st = p.evaluate(EDIT_STATE)
        check(st['editor'] and st['edKey'] == 'p:1214' and st['edVal'] == TYPED_AR and st['act'] == 'INPUT' and st['actKey'] == 'p:1214',
              f'B8-1 [{how}] after the save fails the open editor still has the typed value and focus', st)
        p.keyboard.type('z')
        v = p.evaluate("() => (document.querySelector('[data-editor]') || {}).value")
        check(v == TYPED_AR + 'z', f'B8-1 [{how}] further typing still goes into that editor', v)
        al = p.evaluate(REEDIT_JS)
        hit = [t for t in al if ROW5_TITLE in t['text'] and FIXED in t['text'] and t['btn'] == 'ویرایش دوباره']
        check(bool(hit), f'B8-1 [{how}] an alert names row 5 and the value that failed, with «ویرایش دوباره»', al)
        _no_fail(p)
        if hit:
            p.locator('#toastsAlert .toast.is-error button.undo').last.click()
            p.wait_for_timeout(1200)
            st2 = p.evaluate(EDIT_STATE)
            check(st2['editor'] and st2['edKey'] == ROW5_KEY and st2['edVal'] == FIXED, f'B8-1 [{how}] «ویرایش دوباره» reopens row 5 with the value that failed', st2)
            check(fake.ROWS['p:1214']['ar']['url'] == TYPED_AR + 'z', f'B8-1 [{how}] and the other editor\'s value was saved, not dropped', fake.ROWS['p:1214']['ar']['url'])
        check(not p.errs, f'B8-1 [{how}] no page errors', p.errs)
        c.close()
    # Enter on the same cell while its save runs: no editor opens until the save settles, focus stays
    # on the cell, and the failed value comes back in the inline editor (nothing typed is lost).
    c, p = fresh(b)
    _slow_fail(p)
    p.click(FIX_ROW5)
    p.keyboard.press('Control+A')
    p.keyboard.type(FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    mid = p.evaluate(EDIT_STATE)
    check(not mid['editor'] and mid['actKey'] == ROW5_KEY and mid['actL'] == 'en', 'B8-1 [same cell] Enter on the cell while its save runs opens no editor; focus stays on the cell', mid)
    p.wait_for_timeout(1500)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['inv'] == 'true' and st['act'] == 'INPUT',
          'B8-1 [same cell] after the failure the inline editor holds the value that failed, focused', st)
    check(len(p.evaluate('window.__lmSaves')) == 1, 'B8-1 [same cell] one save only', p.evaluate('window.__lmSaves'))
    c.close()
    # control: the same with a save that succeeds, then Enter opens the editor on the saved value
    c, p = fresh(b)
    p.evaluate(SLOW_SAVE_JS, 1200)
    p.click(FIX_ROW5)
    p.keyboard.press('Control+A')
    p.keyboard.type(FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    p.keyboard.press('Enter')
    p.wait_for_timeout(1800)
    st = p.evaluate(EDIT_STATE)
    check(not st['editor'] and fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, 'B8-1 [same cell, save ok] nothing opened during the save; the value is saved', st)
    p.focus(FIX_ROW5)
    p.keyboard.press('Enter')
    p.wait_for_timeout(300)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['act'] == 'INPUT', 'B8-1 [same cell, save ok] after the save Enter opens the editor on the saved value', st)
    c.close()


# Per-save control keyed by "lang:url": {delay: ms, fail: message, hang: true (never answers, ignores abort),
# late: ms (the server applies the save at once, its answer arrives ms later), srvLate: ms (real browser
# abort: fetch rejects with AbortError as soon as the save times out, the server applies it ms after it
# was sent and its answer is dropped)} (rounds 9, 10, 11).
CTL_JS = """() => { if (window.__ctl) { return; } window.__ctl = {}; window.__ctlSaves = []; const of = window.fetch;
  window.fetch = async function (u, o) {
    if (o && o.body instanceof FormData && o.body.get('action') === 'es_lm_save') {
      const k = o.body.get('lang') + ':' + o.body.get('url'); window.__ctlSaves.push(k); const c = window.__ctl[k] || {};
      if (c.hang) { return new Promise(() => {}); }
      if (c.late) { const r = await of.apply(this, arguments); await new Promise(res => setTimeout(res, c.late)); return r; }
      if (c.srvLate) { const args = [u, Object.assign({}, o, { signal: undefined })]; const sig = o.signal;
        const srv = new Promise(res => setTimeout(() => { window.__srvApplied = (window.__srvApplied || 0) + 1; res(of.apply(window, args)); }, c.srvLate));
        return new Promise((res, rej) => { if (sig) { sig.addEventListener('abort', () => { window.__aborted = (window.__aborted || 0) + 1; rej(new DOMException('aborted', 'AbortError')); }); } srv.then(res, rej); }); }
      if (c.delay) { await new Promise(r => setTimeout(r, c.delay)); }
      if (c.fail) { return new Response(JSON.stringify({success: false, data: {message: c.fail}}), {status: 200, headers: {'Content-Type': 'application/json'}}); }
    }
    return of.apply(this, arguments); }; }"""
B_URL = 'http://ese-new-theme.test/ar/b-value/'


def _ctl(p, key, **kw):
    p.evaluate(CTL_JS)
    p.evaluate('([k, v]) => { window.__ctl[k] = v; }', [key, kw])


def _type_cell(p, sel, val):
    p.click(sel)
    p.keyboard.press('Control+A')
    p.keyboard.type(val)


def _reedit_btn(p, title):
    return p.locator('#toastsAlert .toast.is-error', has_text=title).locator('button.undo')


@case('B9-1')
def t_b9_1(b):
    # «ویرایش دوباره» never discards another cell's open failed editor: it focuses that editor and
    # says its error again, and the button stays until the failed edit is settled (B9-1).
    c, p = fresh(b)
    _ctl(p, 'en:' + FIXED, delay=1500, fail='A-fail')
    _ctl(p, 'ar:' + B_URL, delay=600, fail='B-fail')
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    _type_cell(p, ROW2_AR, B_URL)
    p.keyboard.press('Enter')
    p.wait_for_timeout(2000)
    st0 = p.evaluate(EDIT_STATE)
    btn = _reedit_btn(p, ROW5_TITLE)
    check(st0['editor'] and st0['edKey'] == 'p:1214' and st0['edVal'] == B_URL and st0['inv'] == 'true' and btn.count() == 1,
          'B9-1 setup: row 2\'s save failed inline, then row 5\'s failed as an alert with «ویرایش دوباره»', (st0, btn.count()))
    btn.click()
    p.wait_for_timeout(500)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == 'p:1214' and st['edVal'] == B_URL and st['act'] == 'INPUT' and st['actKey'] == 'p:1214',
          'B9-1 «ویرایش دوباره» keeps row 2\'s failed editor with its value and focuses it', st)
    check(any(t['err'] and 'B-fail' in t['text'] for t in st['toasts']), 'B9-1 the failed editor\'s error is said again', st['toasts'])
    check(_reedit_btn(p, ROW5_TITLE).count() == 1, 'B9-1 row 5\'s alert still offers «ویرایش دوباره»', st['toasts'])
    p.keyboard.press('Escape')
    p.wait_for_timeout(400)
    if _reedit_btn(p, ROW5_TITLE).count():
        _reedit_btn(p, ROW5_TITLE).click()
        p.wait_for_timeout(500)
    st2 = p.evaluate(EDIT_STATE)
    check(st2['editor'] and st2['edKey'] == ROW5_KEY and st2['edVal'] == FIXED and st2['act'] == 'INPUT',
          'B9-1 after Esc on row 2, «ویرایش دوباره» reopens row 5 with the value that failed', st2)
    check(not p.errs, 'B9-1 no page errors', p.errs)
    c.close()


@case('B9-2')
def t_b9_2(b):
    # «ویرایش دوباره» while another editor holds an invalid value: that editor stays open with its
    # text, invalid and focused, and the button stays (blocked, not "row gone") (B9-2).
    bad = 'http://other.example/zz/'
    c, p = fresh(b)
    _ctl(p, 'en:' + FIXED, delay=1000, fail='A-fail')
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    _type_cell(p, ROW2_AR, bad)
    p.wait_for_timeout(1300)
    st0 = p.evaluate(EDIT_STATE)
    btn = _reedit_btn(p, ROW5_TITLE)
    check(st0['editor'] and st0['edKey'] == 'p:1214' and st0['edVal'] == bad and btn.count() == 1,
          'B9-2 setup: row 2\'s editor holds an invalid value; row 5\'s save failed as an alert with «ویرایش دوباره»', (st0, btn.count()))
    btn.click()
    p.wait_for_timeout(500)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == 'p:1214' and st['edVal'] == bad and st['inv'] == 'true' and st['act'] == 'INPUT',
          'B9-2 the invalid editor stays open with its text, marked invalid and focused', st)
    check(_reedit_btn(p, ROW5_TITLE).count() == 1, 'B9-2 the «ویرایش دوباره» button stays', st['toasts'])
    p.keyboard.press('Escape')
    p.wait_for_timeout(400)
    if _reedit_btn(p, ROW5_TITLE).count():
        _reedit_btn(p, ROW5_TITLE).click()
        p.wait_for_timeout(500)
    st2 = p.evaluate(EDIT_STATE)
    check(st2['editor'] and st2['edKey'] == ROW5_KEY and st2['edVal'] == FIXED and st2['act'] == 'INPUT',
          'B9-2 after Esc, «ویرایش دوباره» reopens row 5 with the value that failed', st2)
    check(not p.errs, 'B9-2 no page errors', p.errs)
    c.close()


@case('B9-3')
def t_b9_3(b):
    # A commit save that never answers times out (CFG.saveTimeout, 30 s by default): the network
    # error comes back inline with the value, the cell is editable again, and a press on the cell
    # while it saves says it is saving instead of doing nothing (B9-3).
    c, p = fresh(b)
    p.evaluate('() => { window.esLangMap.saveTimeout = 1500; }')
    _ctl(p, 'en:' + FIXED, hang=True)
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(200)
    p.keyboard.press('Enter')
    p.wait_for_timeout(200)
    mid = p.evaluate(EDIT_STATE)
    pol = p.evaluate("() => document.getElementById('toastsPolite').textContent")
    check(not mid['editor'] and mid['actKey'] == ROW5_KEY and 'در حال ذخیره' in pol, 'B9-3 Enter on the saving cell opens nothing and says it is saving', (mid, pol))
    p.click('#q')
    p.keyboard.type('گواهی')
    p.wait_for_timeout(1600)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['inv'] == 'true' and 'ارتباط با سرور' in st['msg'],
          'B9-3 after the timeout the failed editor holds the value with the network error', st)
    check('abort' not in (st['msg'] + json.dumps(st['toasts'], ensure_ascii=False)).lower(), 'B9-3 no raw AbortError text is shown', st)
    if p.locator('[data-editor]').count():
        p.click('[data-editor]')
    p.keyboard.press('Escape')
    p.wait_for_timeout(800)
    check('گواهی' in fake.STATE['lists'], 'B9-3 the search typed during the save runs once the failed edit is settled', fake.STATE['lists'])
    p.evaluate('() => { window.__ctl = {}; }')
    p.focus(FIX_ROW5)
    p.keyboard.press('Enter')
    p.wait_for_timeout(300)
    st2 = p.evaluate(EDIT_STATE)
    check(st2['editor'] and st2['edKey'] == ROW5_KEY and st2['act'] == 'INPUT', 'B9-3 the cell is editable again', st2)
    check(not p.errs, 'B9-3 no page errors', p.errs)
    c.close()


@case('B9-4')
def t_b9_4(b):
    # An Enter-committed save fails while a status chip took focus: the failure is said in the
    # alert region, since the reopened editor does not keep focus (B9-4).
    c, p = fresh(b)
    _ctl(p, 'en:' + FIXED, delay=1200, fail='A-fail')
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    p.click("[data-focus-key='st:miss']")
    p.wait_for_timeout(1900)
    st = p.evaluate(EDIT_STATE)
    al = p.evaluate("() => document.getElementById('toastsAlert').textContent")
    check('A-fail' in al, 'B9-4 the failed save is announced in the alert region', (al, st))
    check(st['editor'] and st['edVal'] == FIXED, 'B9-4 the failed editor still holds the value', st)
    check(not p.errs, 'B9-4 no page errors', p.errs)
    c.close()
    # control: no chip, the failed editor keeps focus and its inline message is enough (no extra alert)
    c, p = fresh(b)
    _ctl(p, 'en:' + FIXED, delay=600, fail='A-fail')
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(1300)
    st = p.evaluate(EDIT_STATE)
    al = p.evaluate("() => document.getElementById('toastsAlert').textContent")
    check(st['editor'] and st['act'] == 'INPUT' and 'A-fail' not in al, 'B9-4 control: focus in the failed editor, no extra alert', (al, st))
    c.close()


ROW3_EN = "#rows tr:nth-child(3) td.c-en [data-act=edit]"
A2_URL = 'http://ese-new-theme.test/en/newer-typed/'


@case('B10-1')
def t_b10_1(b):
    # «ویرایش دوباره» from an older alert on the SAME cell whose newer save failed inline: the open
    # editor is kept (never flushed, never replaced by the alert's older value) and focused, its
    # error said again, no save is sent, and leaving it never writes the older value (B10-1).
    for var, extra in (('T4b', ''), ('T4c', 'x')):
        c, p = fresh(b)
        orig = fake.ROWS[ROW5_KEY]['en']['url']
        _ctl(p, 'en:' + FIXED, delay=300, fail='A-fail')
        _ctl(p, 'en:' + A2_URL, delay=300, fail='A2-fail')
        _type_cell(p, FIX_ROW5, FIXED)
        p.click(ROW3_EN)
        p.keyboard.press('Escape')
        p.wait_for_timeout(900)
        _type_cell(p, FIX_ROW5, A2_URL)
        p.keyboard.press('Enter')
        p.wait_for_timeout(900)
        if extra:
            p.keyboard.type(extra)
        newer = A2_URL + extra
        st0 = p.evaluate(EDIT_STATE)
        btn = _reedit_btn(p, ROW5_TITLE)
        check(st0['editor'] and st0['edKey'] == ROW5_KEY and st0['edVal'] == newer and btn.count() >= 1,
              f'B10-1 [{var}] setup: an alert for row 5 with «ویرایش دوباره», and row 5\'s newer save failed inline', (st0, btn.count()))
        _ctl(p, 'en:' + FIXED)
        _ctl(p, 'en:' + A2_URL)
        _ctl(p, 'en:' + newer)
        n0 = len(p.evaluate('window.__ctlSaves'))
        if btn.count():
            btn.first.click()
        p.wait_for_timeout(500)
        st = p.evaluate(EDIT_STATE)
        check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == newer and st['act'] == 'INPUT' and st['actKey'] == ROW5_KEY,
              f'B10-1 [{var}] «ویرایش دوباره» keeps the open editor with the newer value and focuses it', st)
        check(p.evaluate('window.__ctlSaves').__len__() == n0, f'B10-1 [{var}] «ویرایش دوباره» sends no save', p.evaluate('window.__ctlSaves'))
        if not extra:
            check(any(t['err'] and 'A2-fail' in t['text'] for t in st['toasts']), f'B10-1 [{var}] the failed editor\'s error is said again', st['toasts'])
        p.click('#q')
        p.wait_for_timeout(1200)
        later = p.evaluate('window.__ctlSaves')[n0:]
        srv = fake.ROWS[ROW5_KEY]['en']['url']
        check(('en:' + FIXED) not in later and srv != FIXED, f'B10-1 [{var}] clicking the search box never writes the alert\'s older value', (later, srv))
        check(srv == (newer if extra else orig), f'B10-1 [{var}] the server holds the newer value (or nothing new for an untouched failed editor)', (srv, newer, orig))
        check(not p.errs, f'B10-1 [{var}] no page errors', p.errs)
        c.close()


SAVED_TIP_JS = """(k) => { const b = document.querySelector("#rows tr[data-key='" + k + "'] td.c-en .lc > button.lc-url[data-act=edit]"); return b ? b.getAttribute('data-tip') : null; }"""


@case('B10-2')
def t_b10_2(b):
    # A save that times out but which the server still applies: the message says it may have been
    # saved, the list is reloaded quietly (Esc shows the server's value), and a retry keeps the
    # pre-edit value for undo, so undo restores the original (B10-2).
    c, p = fresh(b)
    p.evaluate('() => { window.esLangMap.saveTimeout = 1500; }')
    _ctl(p, 'en:' + FIXED, late=2500)
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(1800)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edVal'] == FIXED and 'ذخیره انجام شده باشد' in st['msg'] and 'ارتباط با سرور' in st['msg'],
          'B10-2 after the timeout the failed editor says the save may have been applied', st)
    p.wait_for_timeout(1800)
    p.keyboard.press('Escape')
    p.wait_for_timeout(600)
    tip = p.evaluate(SAVED_TIP_JS, ROW5_KEY)
    check(fake.ROWS[ROW5_KEY]['en']['url'] == FIXED and tip == FIXED, 'B10-2 the list was reloaded: after Esc the cell shows the value the server applied', (tip, fake.ROWS[ROW5_KEY]['en']['url']))
    check(not p.errs, 'B10-2 [esc] no page errors', p.errs)
    c.close()
    # retry + undo restores the original value, not the one the timed-out save applied
    c, p = fresh(b)
    orig = fake.ROWS[ROW5_KEY]['en']['url']
    p.evaluate('() => { window.esLangMap.saveTimeout = 1500; }')
    _ctl(p, 'en:' + FIXED, late=2500)
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(3600)
    _ctl(p, 'en:' + FIXED)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['act'] == 'INPUT' and st['edVal'] == FIXED, 'B10-2 setup: the failed editor holds the value with focus', st)
    p.keyboard.press('Enter')
    p.wait_for_timeout(1500)
    und = p.locator('#toastsPolite .toast button.undo')
    check(und.count() == 1 and fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, 'B10-2 the retry saves and offers undo', (und.count(), fake.ROWS[ROW5_KEY]['en']['url']))
    if und.count():
        und.first.click()
        p.wait_for_timeout(1500)
    check(fake.ROWS[ROW5_KEY]['en']['url'] == orig, 'B10-2 undo after the retry restores the original value', (fake.ROWS[ROW5_KEY]['en']['url'], orig))
    check(not p.errs, 'B10-2 [retry] no page errors', p.errs)
    c.close()


B10_FOCUS_TL_JS = """() => { window.__ftl = []; let last = null; const tick = () => { const a = document.activeElement;
  const d = !a || a === document.body ? 'BODY' : (a.matches('[data-editor]') ? 'EDITOR' : a.tagName + (a.getAttribute('data-focus-key') ? '[' + a.getAttribute('data-focus-key') + ']' : ''));
  if (d !== last) { last = d; window.__ftl.push(d); } }; tick(); window.__ftlT = setInterval(tick, 4);
  document.addEventListener('focusin', tick, true); }"""


@case('B10-3')
def t_b10_3(b):
    # An Enter-committed save fails while a status chip took focus: focus never jumps into the
    # failed editor and back to the chip (a screen reader would announce the field, then the chip);
    # the failure is still said in the alert region (B10-3).
    c, p = fresh(b)
    _ctl(p, 'en:' + FIXED, delay=1200, fail='A-fail')
    _type_cell(p, FIX_ROW5, FIXED)
    p.keyboard.press('Enter')
    p.wait_for_timeout(150)
    p.click("[data-focus-key='st:miss']")
    p.evaluate(B10_FOCUS_TL_JS)
    p.wait_for_timeout(1900)
    tl = p.evaluate('window.__ftl')
    al = p.evaluate("() => document.getElementById('toastsAlert').textContent")
    check('EDITOR' not in tl, 'B10-3 after the chip press focus never visits the failed editor', tl)
    check('A-fail' in al, 'B10-3 the failed save is still announced in the alert region', al)
    check(not p.errs, 'B10-3 no page errors', p.errs)
    c.close()


CARET_JS = """(s) => { const e = document.querySelector(s); return e ? [e.value, e.selectionStart, document.activeElement === e] : null; }"""


def _type_mid(p, chars, gap):
    seq = []
    for ch in chars:
        p.keyboard.type(ch)
        p.wait_for_timeout(gap)
        seq.append(p.evaluate(CARET_JS, '[data-editor]'))
    return seq


@case('B11-3')
def t_b11_3(b):
    # A quiet reload (after a timed-out save, its settle, or a successful save) while the user
    # types mid-string never moves the caret: each key lands where the caret was, in a failed
    # editor and in a plain one, so the saved URL is never garbled (B11-3).
    for var in ('failed', 'other', 'success'):
        c, p = fresh(b)
        if var == 'success':
            _ctl(p, 'en:' + FIXED, delay=1500)
        else:
            p.evaluate('() => { window.esLangMap.saveTimeout = 1500; }')
            _ctl(p, 'en:' + FIXED, late=2500)
        _type_cell(p, FIX_ROW5, FIXED)
        if var == 'failed':
            p.keyboard.press('Enter')
            p.wait_for_timeout(1700)
            p.click('[data-editor]')
            base, at, chars = FIXED, 4, 'WXYZabcd'
        else:
            p.click(ROW2_AR)
            p.wait_for_timeout(200)
            p.keyboard.press('Control+A')
            p.keyboard.type(B_URL)
            base, at, chars = B_URL, 10, 'abcdefghijkl'
        p.keyboard.press('Home')
        for _ in range(at):
            p.keyboard.press('ArrowRight')
        n0 = len(fake.STATE['lists'])
        seq = _type_mid(p, chars, 250)
        reloads = len(fake.STATE['lists']) - n0
        want = base[:at] + chars + base[at:]
        carets = [x[1] if x else None for x in seq]
        check(reloads >= 1, f'B11-3 [{var}] setup: a quiet list reload ran while the user typed', reloads)
        check(seq[-1] is not None and seq[-1][0] == want and seq[-1][2], f'B11-3 [{var}] every key is inserted at the caret across the reload', (seq[-1], want))
        check(carets == [at + i + 1 for i in range(len(chars))], f'B11-3 [{var}] the caret advances by one per key, never jumps to the end', carets)
        check(not p.errs, f'B11-3 [{var}] no page errors', p.errs)
        c.close()


@case('B11-2')
def t_b11_2(b):
    # A click-away (flush) save that times out while the server still applies it: «ویرایش دوباره»
    # reopens the editor with the pre-edit value kept for undo, so Enter saves once, says «ذخیره شد»
    # with undo, and undo restores the original value (B11-2, like the Enter path of B10-2).
    c, p = fresh(b)
    orig = fake.ROWS[ROW5_KEY]['en']['url']
    p.evaluate('() => { window.esLangMap.saveTimeout = 1500; }')
    _ctl(p, 'en:' + FIXED, late=2500)
    _type_cell(p, FIX_ROW5, FIXED)
    p.click(ROW3_EN)
    p.keyboard.press('Escape')
    p.wait_for_timeout(3300)
    _ctl(p, 'en:' + FIXED)
    btn = _reedit_btn(p, ROW5_TITLE)
    check(btn.count() == 1 and fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, 'B11-2 setup: the timed-out flush save left an alert with «ویرایش دوباره»; the server applied it', (btn.count(), fake.ROWS[ROW5_KEY]['en']['url']))
    if btn.count():
        btn.first.click()
        p.wait_for_timeout(400)
    st = p.evaluate(EDIT_STATE)
    check(st['editor'] and st['edKey'] == ROW5_KEY and st['edVal'] == FIXED and st['act'] == 'INPUT', 'B11-2 «ویرایش دوباره» opens the editor with the value, focused', st)
    n0 = len(p.evaluate('window.__ctlSaves'))
    p.keyboard.press('Enter')
    p.wait_for_timeout(1500)
    later = p.evaluate('window.__ctlSaves')[n0:]
    pol = p.evaluate("() => document.getElementById('toastsPolite').textContent")
    und = p.locator('#toastsPolite .toast button.undo')
    check(later == ['en:' + FIXED], 'B11-2 Enter sends exactly one save', later)
    check('ذخیره شد' in pol and und.count() == 1, 'B11-2 the save says «ذخیره شد» and offers undo', (pol, und.count()))
    if und.count():
        und.first.click()
        p.wait_for_timeout(1500)
    check(fake.ROWS[ROW5_KEY]['en']['url'] == orig, 'B11-2 undo restores the value from before the timed-out edit', (fake.ROWS[ROW5_KEY]['en']['url'], orig))
    check(not p.errs, 'B11-2 no page errors', p.errs)
    c.close()


@case('B11-1')
def t_b11_1(b):
    # A timed-out save the server applies after the browser aborted it (srvLate): follow-up quiet
    # reloads on timers (CFG.timeoutReloads, a test hook; 5 s and 15 s by default) show the applied
    # value without any user action, and the click-away retry's undo restores the original (B11-1).
    for var in ('flush', 'enter'):
        c, p = fresh(b)
        orig = fake.ROWS[ROW5_KEY]['en']['url']
        p.evaluate('() => { window.esLangMap.saveTimeout = 1500; window.esLangMap.timeoutReloads = [1500, 3000]; }')
        _ctl(p, 'en:' + FIXED, srvLate=2500)
        _type_cell(p, FIX_ROW5, FIXED)
        if var == 'flush':
            p.click(ROW3_EN)
            p.keyboard.press('Escape')
        else:
            p.keyboard.press('Enter')
        p.wait_for_timeout(3900)
        ab = p.evaluate('[window.__srvApplied || 0, window.__aborted || 0]')
        check(ab == [1, 1] and fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, f'B11-1 [{var}] setup: the save was aborted at the timeout and the server applied it later', (ab, fake.ROWS[ROW5_KEY]['en']['url']))
        if var == 'enter':
            p.keyboard.press('Escape')
            p.wait_for_timeout(400)
        tip = p.evaluate(SAVED_TIP_JS, ROW5_KEY)
        check(tip == FIXED, f'B11-1 [{var}] the row shows the value the server applied without any user action', (tip, FIXED))
        if var == 'flush':
            _ctl(p, 'en:' + FIXED)
            btn = _reedit_btn(p, ROW5_TITLE)
            if btn.count():
                btn.first.click()
                p.wait_for_timeout(300)
                p.keyboard.press('Enter')
                p.wait_for_timeout(1500)
            und = p.locator('#toastsPolite .toast button.undo')
            check(und.count() == 1, 'B11-1 [flush] «ویرایش دوباره» + Enter saves and offers undo', und.count())
            if und.count():
                und.first.click()
                p.wait_for_timeout(1500)
            check(fake.ROWS[ROW5_KEY]['en']['url'] == orig, 'B11-1 [flush] undo after the retry restores the original value', (fake.ROWS[ROW5_KEY]['en']['url'], orig))
        check(not p.errs, f'B11-1 [{var}] no page errors', p.errs)
        c.close()


@case('B12-1')
def t_b12_1(b):
    # A retry of a timed-out save that sets the cell back to its pre-edit value is always sent:
    # the row's value is stale (the server may already hold the timed-out value), so the no-change
    # shortcut never drops it. Click-away (T.reEdit) and Enter (inline failed editor) paths;
    # timeoutReloads shortened via the test hook (B12-1).
    for var in ('flush', 'enter'):
        c, p = fresh(b)
        orig = fake.ROWS[ROW5_KEY]['en']['url'] or ''
        p.evaluate('() => { window.esLangMap.saveTimeout = 1500; window.esLangMap.timeoutReloads = [3000, 4500]; }')
        _ctl(p, 'en:' + FIXED, srvLate=1800)
        _type_cell(p, FIX_ROW5, FIXED)
        if var == 'flush':
            p.click(ROW3_EN)
            p.keyboard.press('Escape')
        else:
            p.keyboard.press('Enter')
        p.wait_for_timeout(1950)
        check(fake.ROWS[ROW5_KEY]['en']['url'] == FIXED, f'B12-1 [{var}] setup: the server applied the timed-out save before the retry', fake.ROWS[ROW5_KEY]['en']['url'])
        if var == 'flush':
            btn = _reedit_btn(p, ROW5_TITLE)
            if btn.count():
                btn.first.click()
                p.wait_for_timeout(300)
        st = p.evaluate(EDIT_STATE)
        check(st['editor'] and st['edKey'] == ROW5_KEY and st['act'] == 'INPUT', f'B12-1 [{var}] setup: the re-edit editor is open with focus', st)
        n0 = len(p.evaluate('window.__ctlSaves'))
        p.keyboard.press('Control+A')
        p.keyboard.press('Backspace')
        if orig:
            p.keyboard.type(orig)
        p.keyboard.press('Enter')
        p.wait_for_timeout(1200)
        later = p.evaluate('window.__ctlSaves')[n0:]
        pol = p.evaluate("() => document.getElementById('toastsPolite').textContent")
        check(later == ['en:' + orig], f'B12-1 [{var}] Enter back to the original value sends exactly one save', later)
        check(('حذف شد' if not orig else 'ذخیره شد') in pol, f'B12-1 [{var}] the save is confirmed in a toast', pol)
        p.wait_for_timeout(3600)
        tip = p.evaluate(SAVED_TIP_JS, ROW5_KEY)
        check((fake.ROWS[ROW5_KEY]['en']['url'] or '') == orig, f'B12-1 [{var}] the server ends at the original value', (fake.ROWS[ROW5_KEY]['en']['url'], orig))
        check((tip or '') == orig, f'B12-1 [{var}] after the timer reloads the row shows the original value', (tip, orig))
        check(not p.errs, f'B12-1 [{var}] no page errors', p.errs)
        c.close()
    # A8b: the timed-out save reaches the server only after the retry: the retry is still sent once,
    # and the timer reloads then show what the server really holds.
    c, p = fresh(b)
    orig = fake.ROWS[ROW5_KEY]['en']['url'] or ''
    p.evaluate('() => { window.esLangMap.saveTimeout = 1500; window.esLangMap.timeoutReloads = [1500, 4500]; }')
    _ctl(p, 'en:' + FIXED, srvLate=3500)
    _type_cell(p, FIX_ROW5, FIXED)
    p.click(ROW3_EN)
    p.keyboard.press('Escape')
    p.wait_for_timeout(1700)
    btn = _reedit_btn(p, ROW5_TITLE)
    if btn.count():
        btn.first.click()
        p.wait_for_timeout(300)
    n0 = len(p.evaluate('window.__ctlSaves'))
    p.keyboard.press('Control+A')
    p.keyboard.press('Backspace')
    if orig:
        p.keyboard.type(orig)
    p.keyboard.press('Enter')
    p.wait_for_timeout(600)
    later = p.evaluate('window.__ctlSaves')[n0:]
    check(later == ['en:' + orig], 'B12-1 [A8b] Enter back to the original value sends exactly one save', later)
    p.wait_for_timeout(5000)
    tip = p.evaluate(SAVED_TIP_JS, ROW5_KEY)
    srv = fake.ROWS[ROW5_KEY]['en']['url'] or ''
    check((tip or '') == srv, 'B12-1 [A8b] after the late apply the row shows what the server holds', (tip, srv))
    check(not p.errs, 'B12-1 [A8b] no page errors', p.errs)
    c.close()


@case('B12-2')
def t_b12_2(b):
    # A quiet (timer) reload that lands while an IME composes in the editor waits for the
    # composition to end: the composed word is inserted once, never duplicated, and focus and
    # caret stay in the editor (B12-2; CDP Input.imeSetComposition).
    c, p = fresh(b)
    p.evaluate('() => { window.esLangMap.saveTimeout = 1500; window.esLangMap.timeoutReloads = [1500, 2200]; }')
    _ctl(p, 'en:' + FIXED, srvLate=2000)
    cdp = c.new_cdp_session(p)
    _type_cell(p, FIX_ROW5, FIXED)
    p.click(ROW3_EN)
    p.keyboard.press('Escape')
    prefix = 'http://ese-new-theme.test/ar/'
    p.click(ROW2_AR)
    p.wait_for_timeout(200)
    p.keyboard.press('Control+A')
    p.keyboard.type(prefix)
    n0 = len(fake.STATE['lists'])
    word = 'سلام-دنیا'
    for i in range(1, len(word) + 1):
        cdp.send('Input.imeSetComposition', {'text': word[:i], 'selectionStart': i, 'selectionEnd': i})
        p.wait_for_timeout(250)
    cdp.send('Input.insertText', {'text': word})
    p.wait_for_timeout(400)
    reloads = len(fake.STATE['lists']) - n0
    fin = p.evaluate(CARET_JS, '[data-editor]')
    check(reloads >= 1, 'B12-2 setup: a quiet list reload ran during the composition', reloads)
    check(fin is not None and fin[0] == prefix + word, 'B12-2 the composed word is inserted once', (fin, prefix + word))
    check(fin is not None and fin[2] and fin[1] == len(prefix + word), 'B12-2 focus and caret stay in the editor after the word', fin)
    p.keyboard.type('/')
    fin2 = p.evaluate(CARET_JS, '[data-editor]')
    check(fin2 is not None and fin2[0] == prefix + word + '/', 'B12-2 typing after the composition continues at the caret', fin2)
    check(not p.errs, 'B12-2 no page errors', p.errs)
    c.close()


COVER_JS = """([nav, lang]) => { const n = document.querySelector(nav); const name = n.querySelector('a[hreflang=' + lang + '] .es-lsw__name').getBoundingClientRect();
  const out = []; for (const a of n.querySelectorAll('.es-lsw__item')) { if (a.getAttribute('hreflang') === lang) continue;
    const f = (a.querySelector('.es-lsw__flag') || a.querySelector('.es-lsw__code')).getBoundingClientRect();
    const ov = Math.min(name.right, f.right) - Math.max(name.left, f.left), oh = Math.min(name.bottom, f.bottom) - Math.max(name.top, f.top);
    if (ov > 1 && oh > 1) out.push(a.getAttribute('hreflang') + ':' + Math.round(ov)); }
  return {covered: out, inView: name.left >= 0 && name.right <= innerWidth, x: [...n.querySelectorAll('.es-lsw__item')].map(a => Math.round(a.getBoundingClientRect().x))}; }"""


@case('B3-5')
def t_b3_5(b):
    # The name capsule of a hovered or focused flag never hides another flag of the same pill.
    for url, tag, w, nav in ((HEADER, 'end 1440', 1440, '[data-es-lsw=desktop]'), (HEADER_START, 'start 1440', 1440, '[data-es-lsw=desktop]'),
                             (HEADER, 'bar 768', 768, '[data-es-lsw=mobile]'), (HEADER, 'end 1024', 1024, '[data-es-lsw=desktop]')):
        c, p = fresh(b, w, 700, url=url)
        p.add_style_tag(content=HIDE_NAV)
        if not p.is_visible(nav):
            c.close()
            continue
        rest = p.evaluate(COVER_JS, [nav, 'en'])['x']
        for lang in ('en', 'ar'):
            p.hover(nav + ' a[hreflang=%s]' % lang)
            p.wait_for_timeout(350)
            r = p.evaluate(COVER_JS, [nav, lang])
            check(not r['covered'] and r['inView'] and r['x'] == rest, f'B3-5 [{tag}] hovering {lang}: its name hides no other flag of the pill, stays on screen, moves nothing', r)
            box = p.locator(nav).bounding_box()
            shot(p, f'switcher-hover-{lang}-{tag.replace(" ", "-")}.png', clip={'x': max(0, box['x'] - 140), 'y': max(0, box['y'] - 8), 'width': min(w - max(0, box['x'] - 140), box['width'] + 280), 'height': box['height'] + 46})
        p.mouse.move(5, 650)
        p.wait_for_timeout(300)
        p.focus(nav + ' a[hreflang=en]')
        p.keyboard.press('ArrowLeft')
        p.wait_for_timeout(350)
        foc = p.evaluate("() => document.activeElement.getAttribute('hreflang')")
        r = p.evaluate(COVER_JS, [nav, foc])
        check(not r['covered'], f'B3-5 [{tag}] keyboard focus on {foc}: its name hides no other flag', r)
        c.close()



IMP_LIVE_JS = """() => { const d = document.getElementById('importDlg'); const a = d.querySelector('[role=alert]'); const st = d.querySelector('[role=status], [aria-live=polite]');
  const m = document.getElementById('impMsg');
  return {alert: a ? {id: a.id, text: a.textContent} : null, status: st ? {id: st.id, text: st.textContent} : null, msgRole: m.getAttribute('role'), msg: m.textContent}; }"""


@case('B3-6')
def t_b3_6(b):
    # The import's live regions are in the DOM before anything is said; only their text changes.
    c, p = fresh(b)
    p.click('#btnImport')
    p.wait_for_timeout(200)
    before = p.evaluate(IMP_LIVE_JS)
    check(before['alert'] is not None and before['alert']['text'] == '' and before['status'] is not None, 'B3-6 the import dialog has an empty role=alert region and a polite status region from the start', before)
    fake.STATE['fail'] = 'nonce'
    fake.STATE['fail_actions'] = ['es_lm_import_preview']
    p.set_input_files('#impFile', files=[{'name': 'x.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_timeout(800)
    after = p.evaluate(IMP_LIVE_JS)
    check(after['alert'] and after['alert']['id'] == before['alert']['id'] and 'نشست' in after['alert']['text'] and 'نشست' in after['msg'],
          'B3-6 a failed preview puts its error into that same alert region (and on screen)', after)
    check(after['msgRole'] is None, 'B3-6 no element gets role=alert at the moment its text is set', after)
    fake.STATE['fail'] = None
    p.set_input_files('#impFile', files=[{'name': 'x.csv', 'mimeType': 'text/csv', 'buffer': b'key,fa_url,en_url,ar_url\n'}])
    p.wait_for_selector('#impDiff:not([hidden])', timeout=3000)
    p.wait_for_timeout(200)
    ok = p.evaluate(IMP_LIVE_JS)
    check(ok['alert']['text'] == '' and ok['status']['text'] != '', 'B3-6 a later summary goes to the polite region and clears the alert', ok)
    p.click('#impBack')
    p.wait_for_timeout(200)
    f = p.evaluate("() => { const a = document.activeElement; const d = document.getElementById('impDrop'); return {id: a.id, ring: getComputedStyle(d).boxShadow}; }")
    check(f['id'] == 'impFile' and f['ring'] not in ('none', ''), 'B3-6 the file input focus target shows its focus ring on the drop zone', f)
    c.close()


def main():
    with sync_playwright() as pw:
        b = pw.chromium.launch()
        for cid, fn in CASES:
            if ONLY and cid not in ONLY and not any(o.endswith('*') and cid.startswith(o[:-1]) for o in ONLY):
                continue
            try:
                fn(b)
            except Exception as e:  # a crashed case is a failure, never a silent skip
                check(False, f'{cid} ran without a harness error', repr(e)[:300])
        b.close()
    print(f"\nResult: {RES['p']} passed, {RES['f']} failed")
    sys.exit(1 if RES['f'] else 0)


if __name__ == '__main__':
    main()
