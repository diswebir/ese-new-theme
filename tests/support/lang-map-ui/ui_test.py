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


def main():
    with sync_playwright() as pw:
        b = pw.chromium.launch()
        for cid, fn in CASES:
            if ONLY and cid not in ONLY:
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
