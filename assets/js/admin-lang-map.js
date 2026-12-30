/**
 * Language map admin screen (#33): Erfan Sanat › Language map.
 *
 * Rows, counters and coverage come from admin-ajax (es_lm_list); every write goes
 * through es_lm_save / es_lm_bulk with the screen nonce, and the server re-validates.
 * All UI text arrives translated in esLangMap.strings. Server data is only ever put
 * into the DOM through esc() or textContent.
 */
(function () {
  'use strict';

  var CFG = window.esLangMap;
  var root = document.querySelector('.es-lm');
  if (!CFG || !root) { return; }

  var T = CFG.strings || {};
  var LANGS = ['en', 'ar'];
  var NATIVE = { fa: CFG.natives ? CFG.natives.fa : 'FA', en: 'English', ar: CFG.natives ? CFG.natives.ar : 'AR' };
  var FANAME = { fa: T.faName, en: T.enName, ar: T.arName };
  var CODE = { fa: 'FA', en: 'EN', ar: 'AR' };
  var CHECK_BATCH = 20;

  var NF = new Intl.NumberFormat('fa-IR');
  var PF = new Intl.NumberFormat('fa-IR', { style: 'percent', maximumFractionDigits: 0 });
  var DTF = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
  var TF = new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit' });
  var RTF = new Intl.RelativeTimeFormat('fa', { numeric: 'auto' });
  var IS_MAC = /Mac|iPhone|iPad/.test(navigator.platform || '');
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function n(x) { return NF.format(x || 0); }
  function pct(x) { return PF.format(x || 0); }
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  /** sprintf-lite: %s and %1$s placeholders. */
  function fmt(str) {
    var args = Array.prototype.slice.call(arguments, 1);
    var i = 0;
    return String(str || '').replace(/%(\d+\$)?s/g, function (m, pos) {
      var v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
      return v == null ? '' : String(v);
    });
  }
  function dec(u) { try { return decodeURI(u); } catch (e) { return u; } }
  /**
   * Text with URLs and hosts isolated (B2-9): every URL or host run in a Persian sentence
   * becomes <bdi dir="ltr" class="ltr">, its host and each path segment unbreakable, with a
   * break opportunity only after a «/», so «ese-new-theme.test» is never split at a hyphen
   * nor reordered. Everything is escaped; returns HTML.
   */
  var LTR_RUN = /[a-z][a-z0-9+.\-]*:\/\/[^\s\u060c\u061b]+|[a-z0-9][a-z0-9\-]*(?:\.[a-z0-9\-]+)*\.[a-z]{2,}(?:[\/:][^\s\u060c\u061b]*)?/gi;
  function ltrRun(m) {
    var head = m.match(/^(?:[a-z][a-z0-9+.\-]*:\/\/)?[^\/]*/i)[0];
    var rest = m.slice(head.length).split('/');
    var html = '<span class="nobr">' + esc(head) + '</span>';
    for (var i = 1; i < rest.length; i++) { html += '/<wbr>' + (rest[i] ? '<span class="nobr">' + esc(rest[i]) + '</span>' : ''); }
    return '<bdi dir="ltr" class="ltr">' + html + '</bdi>';
  }
  function ltrHtml(text) {
    text = String(text == null ? '' : text);
    var out = ''; var last = 0; var m;
    LTR_RUN.lastIndex = 0;
    while ((m = LTR_RUN.exec(text)) !== null) {
      var run = m[0]; var tail = '';
      while (run.length > 1 && /[.,)!?]$/.test(run)) { tail = run.slice(-1) + tail; run = run.slice(0, -1); }
      out += esc(text.slice(last, m.index)) + ltrRun(run) + esc(tail);
      last = m.index + m[0].length;
    }
    return out + esc(text.slice(last));
  }
  /**
   * Display form of a URL (B-2): the path (decoded) when it sits on that language's own
   * host, which the column header already names; otherwise the full URL. Display only:
   * names, tips and the editor keep the full URL.
   */
  function rel(u, l) {
    if (!u) { return ''; }
    var x; try { x = new URL(u); } catch (e) { return dec(u); }
    var b = l === 'fa' ? CFG.home : (CFG.bases[l] ? CFG.bases[l].scheme + '://' + CFG.bases[l].host : '');
    return b && x.origin.toLowerCase() === String(b).toLowerCase() ? dec(x.pathname + x.search + x.hash) : dec(u);
  }
  function svg(id, cls) { return '<svg class="' + (cls || '') + '" aria-hidden="true"><use href="#es-lm-' + id + '"/></svg>'; }
  function flag(l, size) {
    var code = (CFG.flags || {})[l] || 'none';
    if (code === 'none') { return '<span class="flag flag--code" style="--s:' + size + 'px" aria-hidden="true">' + CODE[l] + '</span>'; }
    return '<span class="flag" style="--s:' + size + 'px" aria-hidden="true"><svg viewBox="0 0 60 40" preserveAspectRatio="xMidYMid slice"><use href="#es-lm-f-' + esc(code) + '"/></svg></span>';
  }

  // ------------------------------------------------------------------ state
  var params = new URLSearchParams(window.location.search);
  var perParam = parseInt(params.get('lm_per') || '10', 10);
  var S = {
    type: params.get('lm_type') || 'all',
    status: params.get('lm_status') || 'all',
    q: params.get('lm_q') || '',
    sort: { key: params.get('lm_sort') || '', dir: params.get('lm_dir') === 'desc' ? -1 : 1 },
    page: Math.max(1, parseInt(params.get('lm_page') || '1', 10) || 1),
    per: [10, 25, 50].indexOf(perParam) >= 0 ? perParam : 10,
    sel: new Set(), edit: null, editSeq: 0, flash: null, check: null, showSug: true, loading: true,
    rows: [], total: 0, counts: { types: {}, statuses: {} }, coverage: null, sug: {}, lastCheck: 0,
    pendingSearch: false, editSave: null, savingCell: null, listP: null, listQueued: 0, shownQ: null, listBusy: false
  };
  var listCtl = null;

  function syncUrl() {
    var p = new URLSearchParams(window.location.search);
    var set = function (k, v, def) { if (v && v !== def) { p.set(k, v); } else { p.delete(k); } };
    set('lm_type', S.type, 'all'); set('lm_status', S.status, 'all'); set('lm_q', S.q, '');
    set('lm_sort', S.sort.key, ''); set('lm_dir', S.sort.key && S.sort.dir < 0 ? 'desc' : '', '');
    set('lm_page', String(S.page), '1'); set('lm_per', String(S.per), '10');
    window.history.replaceState(null, '', window.location.pathname + '?' + p.toString());
  }

  // ------------------------------------------------------------------ server
  /** How long a cell save may take before it counts as a network error (B9-3); CFG.saveTimeout is a test hook. */
  function saveTimeout() { var ms = parseInt(CFG.saveTimeout, 10); return ms > 0 ? ms : 30000; }
  /**
   * Quiet reloads after a timed-out save (B11-1), in ms after the timeout: the browser aborts the
   * request at once, so its settling says nothing about when the server is done. CFG.timeoutReloads
   * is a test hook.
   */
  function timeoutReloads() { return Array.isArray(CFG.timeoutReloads) ? CFG.timeoutReloads : [5000, 15000]; }
  /**
   * POST to admin-ajax. With timeout (ms) a request that neither answers nor fails is
   * aborted and rejects as T.netError with code 'timeout', never the browser's AbortError (B9-3).
   */
  function post(action, data, signal, timeout) {
    var fd = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) {
      Object.keys(data || {}).forEach(function (k) {
        var v = data[k];
        fd.append(k, typeof v === 'object' && v !== null ? JSON.stringify(v) : (v == null ? '' : String(v)));
      });
    }
    fd.append('action', action);
    fd.append('nonce', CFG.nonce);
    var ctl = null;
    if (timeout > 0 && !signal && window.AbortController) { ctl = new AbortController(); signal = ctl.signal; }
    var req = fetch(CFG.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin', signal: signal })
      .catch(function (e) {
        // fetch() rejects with the browser's English TypeError: never show that (B-7).
        if (e && e.name === 'AbortError') { throw e; }
        var err = new Error(T.netError); err.code = 'network'; throw err;
      })
      .then(function (r) { return r.json().catch(function () { return { success: false, data: { message: T.netError } }; }); })
      .then(function (j) {
        if (!j || !j.success) {
          var d = (j && j.data) || {};
          var err = new Error(d.message || T.netError);
          err.code = d.code || 'error';
          throw err;
        }
        return j.data;
      });
    if (!(timeout > 0)) { return req; }
    var timer = null; var timedOut = false;
    // A timed-out save may still be applied by the server (B10-2): the message says so, and
    // .settled resolves once the request itself is done, ok or not, so the list can be reloaded then.
    var settled = req.then(noop, noop);
    var timeoutErr = function () { var err = new Error(T.saveMaybe || T.netError); err.code = 'timeout'; err.settled = settled; return err; };
    // A race, not only the abort: a request that ignores the abort still settles here.
    var guard = new Promise(function (resolve, reject) {
      timer = setTimeout(function () { timedOut = true; if (ctl) { ctl.abort(); } reject(timeoutErr()); }, timeout);
    });
    return Promise.race([req, guard]).then(function (v) { clearTimeout(timer); return v; }, function (e) {
      clearTimeout(timer);
      throw timedOut ? timeoutErr() : e;
    });
  }

  function load(opts) {
    opts = opts || {};
    if (listCtl) { listCtl.abort(); }
    listCtl = window.AbortController ? new AbortController() : null;
    if (!opts.quiet) { S.loading = true; render(); }
    syncUrl();
    var reqQ = S.q;
    var pr = post('es_lm_list', {
      type: S.type, status: S.status, q: S.q, sort: S.sort.key, dir: S.sort.dir < 0 ? 'desc' : 'asc',
      page: S.page, per: S.per, sug: S.showSug ? '1' : '0'
    }, listCtl ? listCtl.signal : undefined).then(function (d) {
      if (S.listP === pr) { S.listBusy = false; }
      S.loading = false; S.error = null; S.shownQ = reqQ;
      S.rows = d.rows || []; S.total = d.total || 0; S.counts = d.counts || S.counts;
      S.coverage = d.coverage || null; S.sug = d.suggestions || {}; S.lastCheck = d.lastCheck || 0;
      var pages = Math.max(1, Math.ceil(S.total / S.per));
      if (S.page > pages) { S.page = pages; return load(opts); }
      // An editor whose row this list no longer has is closed here, with the user's value
      // said in an alert, so it can never remount later and take focus (B6-3).
      if (S.edit && !byKey(S.edit.key)) { dropStaleEdit(); }
      // An IME composing in the editor keeps its input (B12-2): rebuilding it mid-composition makes the
      // IME insert the word again. The data is stored now; compositionend renders it.
      if (opts.quiet && S.composing && S.edit) { S.composeHeld = true; return; }
      render();
    }).catch(function (e) {
      if (e && e.name === 'AbortError') { return; }
      if (S.listP === pr) { S.listBusy = false; }
      S.loading = false; S.error = e.message || T.netError; render();
    });
    S.listP = pr; S.listBusy = true;
    return pr;
  }

  function byKey(key) { for (var i = 0; i < S.rows.length; i++) { if (S.rows[i].key === key) { return S.rows[i]; } } return null; }
  function replaceRow(state) {
    var r = byKey(state.key);
    if (!r) { return; }
    LANGS.forEach(function (l) { r[l] = state[l]; });
    r.state = rowStateLabel(r);
  }

  // ------------------------------------------------------------------ status logic
  function isBadH(h) { return h === 'broken' || h === 'redirect'; }
  function rowStateLabel(r) {
    var bad = LANGS.some(function (l) { return r[l].url && isBadH(r[l].health); });
    var miss = LANGS.some(function (l) { return !r[l].url; });
    var unk = LANGS.some(function (l) { return r[l].url && r[l].health === 'unchecked'; });
    return bad ? 'bad' : (miss ? 'miss' : (unk ? 'unk' : 'ok'));
  }
  var STATUS_TXT = { ok: T.stOk, miss: T.stMiss, bad: T.stBad, unk: T.stUnk };
  var STATUS_IC = { ok: 'i-check', miss: 'i-info', bad: 'i-warn', unk: 'i-clock' };
  function chipOf(cell) {
    if (cell.health === 'ok') { return { cls: 'ok', txt: T.chipOk }; }
    if (cell.health === 'redirect') { return { cls: '301', txt: T.chipRedirect }; }
    if (cell.health === 'broken') { return { cls: '404', txt: cell.code ? n(cell.code) : T.chipBroken }; }
    return { cls: 'unk', txt: T.chipUnk };
  }
  function chipTip(cell, l) {
    var when = cell.checked ? DTF.format(cell.checked * 1000) : '';
    if (cell.health === 'ok') { return fmt(T.tipOk, when); }
    if (cell.health === 'broken') { return fmt(T.tipBroken, cell.code ? n(cell.code) : '—', NATIVE[l]); }
    if (cell.health === 'redirect') { return fmt(T.tipRedirect, n(cell.code), dec(cell.final || '')); }
    return T.tipUnk;
  }

  // ------------------------------------------------------------------ toasts + tooltip
  /**
   * Toasts. kind 'error': warning icon, red, in the role=alert region (B-7); others polite.
   * An undo toast (B-15) lives 10 s, pauses while hovered or focused, answers Ctrl/⌘+Z,
   * and while a dialog is open the host moves into it so it is not under the backdrop.
   */
  function toastHost() {
    var box = $('#toasts'); var host = document.querySelector('.es-lm dialog[open]') || root;
    if (box.parentNode !== host) { host.appendChild(box); }
    return box;
  }
  /** actLabel: the action button says this instead of T.undo, has no Ctrl+Z, and may return false to keep the toast (round 6). */
  function toast(msg, undo, kind, actLabel) {
    var isErr = kind === 'error';
    var host = toastHost();
    var box = $(isErr ? '#toastsAlert' : '#toastsPolite');
    // The same message again replaces the older toast instead of stacking a copy (B3-3);
    // one the user is on (focus inside) stays as it is.
    var same = $$('.toast', box).filter(function (x) { return x.getAttribute('data-msg') === String(msg); });
    for (var si = 0; si < same.length; si++) {
      if (same[si].contains(document.activeElement)) { return; }
      closeToast(same[si]);
    }
    var el = document.createElement('div');
    el.setAttribute('data-msg', String(msg));
    el.className = 'toast' + (isErr ? ' is-error' : '');
    el.innerHTML = svg(isErr ? 'i-warn' : 'i-check') + '<span></span>' + (undo ? (actLabel ? '<button class="undo" type="button"></button>' : '<button class="undo" type="button" aria-keyshortcuts="Control+Z Meta+Z"></button><kbd aria-hidden="true">' + (IS_MAC ? '\u2318Z' : 'Ctrl+Z') + '</kbd>') : '')
      + (isErr ? '<button class="close" type="button" aria-label="' + esc(T.closeMsg) + '">' + svg('i-x') + '</button>' : '');
    el.querySelector('span').innerHTML = ltrHtml(msg);
    box.appendChild(el);
    // An error is an instruction the user has to read and act on: it stays until closed (B2-16).
    var ttl = isErr ? 0 : (undo ? 10000 : 4200); var t = null;
    // Where focus came from when it entered this toast, so closing it never drops focus to <body> (B3-2).
    var back = null;
    el.addEventListener('focusin', function (e) {
      var from = e.relatedTarget;
      if (from && from.nodeType === 1 && !from.closest('#toasts')) { back = from; }
    });
    var drop = function () {
      clearTimeout(t);
      var had = el.contains(document.activeElement);
      el.remove(); if (S.undo && S.undo.el === el) { S.undo = null; }
      if (had) { focusAfterToast(back); }
    };
    // Every way a toast goes (close, Esc, timeout, dedupe, the cap) runs this one close (B4-3).
    el.lmClose = drop;
    var start = function () { clearTimeout(t); if (ttl) { t = setTimeout(drop, ttl); } };
    if (isErr) {
      el.querySelector('.close').addEventListener('click', drop);
      el.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); drop(); } });
    }
    var stop = function () { clearTimeout(t); };
    el.addEventListener('mouseenter', stop);
    el.addEventListener('mouseleave', function () { if (!el.contains(document.activeElement)) { start(); } });
    el.addEventListener('focusin', stop);
    el.addEventListener('focusout', function (e) { if (!el.contains(e.relatedTarget)) { start(); } });
    start();
    if (undo) {
      var b = el.querySelector('.undo');
      b.textContent = actLabel || T.undo;
      var run = actLabel ? function () {
        // The action could not run (its row has left the list): the button goes, the message stays.
        // 'held': an open editor must be settled first; the button and the toast stay (B9-1).
        var res = undo();
        if (res === 'held') { return; }
        if (res === false) { var cl = el.querySelector('.close'); b.remove(); if (cl) { cl.focus(); } return; }
        stop(); drop();
      } : function () { stop(); drop(); undo(); };
      b.addEventListener('click', run);
      if (!actLabel) { S.undo = { el: el, run: run }; }
    }
    // At most three, in DOM order (polite toasts before alerts), so an older error outlives
    // newer polite toasts (B2-16); never the new one or the one the user is on (B4-3).
    var all = $$('#toasts .toast'); var extra = all.length - 3;
    for (var i = 0; i < all.length && extra > 0; i++) {
      if (all[i] === el || all[i].contains(document.activeElement)) { continue; }
      closeToast(all[i]); extra--;
    }
    // A stack taller than its 40vh scrolls: bring the new toast itself into view (it is not
    // always the last one: the polite region comes before the alerts, B5-2), unless the
    // user is inside the stack, where moving it would shift what they are on (B4-2).
    // Measured from layout (offsetTop / offsetHeight), not getBoundingClientRect(): the
    // entrance animation's translateY counts in the painted box and made the scroll stop
    // 8 px short of a toast above the visible part of a scrolled stack (B6-5).
    if (!host.contains(document.activeElement)) {
      // The host is position:fixed and the live regions are display:contents, so it is the toast's offsetParent.
      var top = el.offsetParent === host ? el.offsetTop : el.getBoundingClientRect().top - host.getBoundingClientRect().top - host.clientTop + host.scrollTop;
      var pad = parseFloat(getComputedStyle(host).paddingTop) || 0; var bot = top + el.offsetHeight;
      if (top - pad < host.scrollTop) { host.scrollTop = Math.max(0, top - pad); } else if (bot + pad > host.scrollTop + host.clientHeight) { host.scrollTop = Math.min(top - pad, bot + pad - host.clientHeight); }
    }
  }
  function closeToast(x) {
    if (typeof x.lmClose === 'function') { x.lmClose(); } else { x.remove(); if (S.undo && S.undo.el === x) { S.undo = null; } }
  }
  /** Focus after a focused toast closes (B3-2): where it came from, else another toast, else the table. */
  function focusAfterToast(back) {
    var ok = function (x) { return x && document.contains(x) && !x.disabled && x.getClientRects().length > 0; };
    var t = ok(back) ? back : ($('#toasts .toast button') || $('#rows .t-link') || $('#q'));
    if (ok(t)) { t.focus(); }
  }
  var tip = $('#tip'); var tipEl = null;
  function showTip(el) {
    if (tipEl && tipEl !== el) { tipEl.removeAttribute('aria-describedby'); }
    tipEl = el;
    if (!el.hasAttribute('aria-describedby')) { el.setAttribute('aria-describedby', 'tip'); }
    var host = el.closest('dialog[open]') || root;
    if (tip.parentNode !== host) { host.appendChild(tip); }
    tip.innerHTML = ltrHtml(el.getAttribute('data-tip'));
    tip.hidden = false;
    var r = el.getBoundingClientRect(); var w = tip.offsetWidth; var h = tip.offsetHeight;
    var x = Math.max(8, Math.min(window.innerWidth - w - 8, r.left + r.width / 2 - w / 2));
    var y = r.top - h - 8; if (y < 40) { y = r.bottom + 8; }
    tip.style.left = x + 'px'; tip.style.top = y + 'px';
  }
  function hideTip() {
    if (tipEl && tipEl.getAttribute('aria-describedby') === 'tip') { tipEl.removeAttribute('aria-describedby'); }
    tip.hidden = true; tipEl = null;
  }
  root.addEventListener('mouseover', function (e) {
    var t = e.target.closest('[data-tip]');
    if (t) { if (t !== tipEl) { showTip(t); } } else if (tipEl) { hideTip(); }
  });
  root.addEventListener('focusin', function (e) {
    var t = e.target.closest('[data-tip]');
    if (t && e.target.matches(':focus-visible')) { showTip(t); } else { hideTip(); }
  });
  window.addEventListener('scroll', hideTip, { passive: true });

  // ------------------------------------------------------------------ render
  function renderSummary() {
    var c = S.coverage;
    if (!c) { return; }
    var total = Math.max(1, c.rows * 2);
    var ok = c.en.ok + c.ar.ok; var bad = c.en.bad + c.ar.bad;
    var p = c.rows ? ok / total : 0;
    $('#ringPct').textContent = pct(p);
    $('#ringVal').style.strokeDashoffset = String(282.74 * (1 - p));
    $('#ringImg').setAttribute('aria-label', fmt(T.covAria, pct(p)));
    $('#ringText').textContent = fmt(T.covText, n(ok), n(c.rows * 2));
    var N = Math.max(1, c.rows);
    $('#langBars').innerHTML = LANGS.map(function (l) {
      var d = c[l];
      return '<div class="lb-row">' + flag(l, 24) + '<span class="nm"><span lang="' + l + '">' + esc(NATIVE[l]) + '</span><small>' + esc(FANAME[l]) + '</small></span>'
        + '<span class="cnt tnum">' + esc(fmt(T.langBarCount, '\u2068' + n(d.set) + '\u2069', n(c.rows))) + '</span>'
        + '<div class="lb-bar" role="img" aria-label="' + esc(fmt(T.langBarAria, FANAME[l], n(d.ok), n(d.unk), n(d.bad), n(c.rows - d.set))) + '">'
        + '<i class="ok" style="width:' + (d.ok / N * 100) + '%"></i><i class="unk" style="width:' + (d.unk / N * 100) + '%"></i><i class="bad" style="width:' + (d.bad / N * 100) + '%"></i></div></div>';
    }).join('') + '<div class="lb-legend"><span><i style="background:var(--accent)"></i>' + esc(T.legendOk) + '</span><span><i style="background:#94a3b8"></i>' + esc(T.legendUnk)
      + '</span><span><i style="background:var(--danger)"></i>' + esc(T.legendBad) + '</span><span><i style="background:#eef2f6;box-shadow:inset 0 0 0 1px #cbd5e1"></i>' + esc(T.legendEmpty) + '</span></div>';
    $('#kBad').textContent = n(bad);
    var sugs = liveSugs(); var hi = sugs.filter(function (s) { return s.score >= 0.9; });
    $('#kSug').textContent = n(sugs.length);
    var ah = $('#acceptHigh');
    ah.textContent = fmt(T.acceptHigh, n(hi.length)); ah.hidden = !hi.length; ah.disabled = !hi.length;
    if (S.lastCheck) {
      var t = S.lastCheck * 1000; var mins = Math.round((t - Date.now()) / 60000);
      $('#kTime').textContent = TF.format(t);
      $('#kTimeSub').textContent = fmt(T.lastCheckAgo, Math.abs(mins) < 60 ? RTF.format(mins, 'minute') : (Math.abs(mins) < 1440 ? RTF.format(Math.round(mins / 60), 'hour') : RTF.format(Math.round(mins / 1440), 'day')));
    } else {
      $('#kTime').textContent = '—'; $('#kTimeSub').textContent = T.lastCheckNever;
    }
  }

  function liveSugs() {
    var out = [];
    if (!S.showSug) { return out; }
    S.rows.forEach(function (r) {
      LANGS.forEach(function (l) {
        var s = S.sug[r.key] && S.sug[r.key][l];
        if (s && !r[l].url) { out.push({ row: r, l: l, url: s.url, score: s.score }); }
      });
    });
    return out;
  }

  function renderFilters() {
    var tc = S.counts.types || {}; var sc = S.counts.statuses || {};
    var labels = CFG.typesPlural || CFG.types || {};
    var keys = ['all'].concat(Object.keys(tc).filter(function (k) { return k !== 'all' && tc[k] > 0; }));
    if (keys.indexOf(S.type) < 0) { keys.push(S.type); }
    $('#typeSeg').innerHTML = keys.map(function (k) {
      return '<button type="button" aria-pressed="' + (S.type === k) + '" data-type="' + esc(k) + '" data-focus-key="ty:' + esc(k) + '">' + esc(k === 'all' ? T.all : (labels[k] || k)) + '<span class="c tnum">' + n(tc[k] || 0) + '</span></button>';
    }).join('');
    var dots = { ok: 'var(--accent)', miss: 'var(--warn)', bad: 'var(--danger)', unk: '#94a3b8' };
    $('#statusChips').innerHTML = ['all', 'ok', 'miss', 'bad', 'unk'].map(function (k) {
      return '<button type="button" class="chipf" aria-pressed="' + (S.status === k) + '" data-status="' + k + '" data-focus-key="st:' + k + '">'
        + (k !== 'all' ? '<span class="d" style="background:' + dots[k] + '"></span>' : '')
        + esc(k === 'all' ? T.allStatuses : STATUS_TXT[k]) + '<span class="n tnum">' + n(sc[k] || 0) + '</span></button>';
    }).join('');
  }

  function cellHTML(r, l) {
    var key = r.key + ':' + l; var cell = r[l];
    var lab = '<span class="lc-lab">' + flag(l, 16) + '<span lang="' + l + '">' + esc(NATIVE[l]) + '</span></span>';
    if (S.edit && S.edit.key === r.key && S.edit.l === l) {
      var ev = S.edit.value != null ? S.edit.value : (cell.url ? dec(cell.url) : '');
      var bad = S.edit.failed ? ' aria-invalid="true"' : '';
      return '<div class="lc">' + lab + '<div class="lc-edit"><input type="url" dir="ltr" spellcheck="false" data-editor value="' + esc(ev) + '"' + bad + ' placeholder="' + esc(CFG.bases[l].url) + '…" aria-label="' + esc(fmt(T.linkFor, FANAME[l], r.title)) + '" aria-describedby="edMsg"><div class="ef"><span id="edMsg" aria-live="polite"' + (S.edit.failed ? ' class="err"' : '') + '>' + (S.edit.failed ? ltrHtml(S.edit.msg || '') : '') + '</span><span class="keys"><kbd>Enter</kbd>' + esc(T.enterSave) + ' <kbd>Esc</kbd>' + esc(T.escCancel) + '</span></div></div></div>';
    }
    var pending = S.check && S.check.pending.has(key);
    if (cell.url) {
      var chip;
      if (pending) { chip = '<span class="skel" role="img" aria-label="' + esc(T.checking) + '"></span>'; }
      else if (S.flash === key) { chip = '<span class="chip s-saved">' + esc(T.saved) + '</span>'; }
      else { var c = chipOf(cell); chip = '<span class="chip s-' + c.cls + '" tabindex="0" data-tip="' + esc(chipTip(cell, l)) + '" aria-label="' + esc(fmt(T.status, c.txt)) + '">' + esc(c.txt) + '</span>'; }
      return '<div class="lc">' + lab + '<button type="button" class="lc-url" data-act="edit" data-key="' + esc(r.key) + '" data-l="' + l + '" aria-label="' + esc(fmt(T.editLink, FANAME[l], dec(cell.url))) + '" data-tip="' + esc(dec(cell.url)) + '"><span class="u" dir="ltr">' + esc(rel(cell.url, l)) + '</span>' + svg('i-pen', 'pen') + '</button>' + chip + '</div>';
    }
    var s = S.showSug && S.sug[r.key] && S.sug[r.key][l];
    if (s) {
      return '<div class="lc">' + lab + '<div class="sug"><button type="button" class="lc-url" data-act="edit" data-key="' + esc(r.key) + '" data-l="' + l + '" aria-label="' + esc(fmt(T.sugAria, FANAME[l], dec(s.url))) + '" data-tip="' + esc(dec(s.url)) + '"><span class="u" dir="ltr">' + esc(rel(s.url, l)) + '</span></button>'
        + '<span class="m tnum" data-tip="' + esc(fmt(T.sugTip, NATIVE[l])) + '" aria-hidden="true">' + pct(s.score) + '</span>'
        + '<button type="button" class="acc" data-act="accept" data-key="' + esc(r.key) + '" data-l="' + l + '" aria-label="' + esc(fmt(T.acceptAriaPct, dec(s.url), pct(s.score))) + '">' + esc(T.accept) + '</button>'
        + '<button type="button" class="x" data-act="dismiss" data-key="' + esc(r.key) + '" data-l="' + l + '" aria-label="' + esc(T.dismissAria) + '">' + svg('i-x') + '</button></div></div>';
    }
    return '<div class="lc">' + lab + '<button type="button" class="lc-url add" data-act="edit" data-key="' + esc(r.key) + '" data-l="' + l + '" aria-label="' + esc(fmt(T.addLinkFor, FANAME[l], r.title)) + '"><span class="u">' + esc(T.addLink) + '</span></button></div>';
  }

  function rowHTML(r) {
    var st = rowStateLabel(r); var sel = S.sel.has(r.key);
    var tl = (CFG.types || {})[r.type] || r.type;
    return '<tr data-key="' + esc(r.key) + '" class="' + (sel ? 'is-sel' : '') + '">'
      + '<td class="c-chk"><input type="checkbox" data-act="sel" ' + (sel ? 'checked' : '') + ' aria-label="' + esc(fmt(T.select, r.title)) + '"></td>'
      + '<td class="c-title"><button type="button" class="t-link" data-act="drawer" aria-haspopup="dialog">' + esc(r.title) + '</button><bdi class="slug" dir="ltr" title="' + esc(dec(r.fa)) + '">' + esc(rel(r.fa, 'fa')) + '</bdi><span class="type type-inline ty-' + esc(r.type) + '"><i></i>' + esc(tl) + '</span></td>'
      + '<td class="c-type"><span class="type ty-' + esc(r.type) + '"><i></i>' + esc(tl) + '</span></td>'
      + '<td class="c-en">' + cellHTML(r, 'en') + '</td>'
      + '<td class="c-ar">' + cellHTML(r, 'ar') + '</td>'
      + '<td class="c-st"><span class="rs ' + st + '">' + svg(STATUS_IC[st]) + esc(STATUS_TXT[st]) + '</span></td></tr>';
  }

  function render() {
    S.composing = false; S.composeHeld = false; // a rebuilt editor is not composing (B12-2)
    if (!S.edit) { setHeldHint(false); }
    var ctl = ctlFocusKey();
    renderSummary(); renderFilters(); restoreCtlFocus(ctl);
    var tb = $('#rows');
    if (S.loading && !S.rows.length && !S.error) {
      var sk = '';
      for (var i = 0; i < 6; i++) {
        sk += '<tr class="row-skel"><td class="c-chk"><span class="skel" style="width:16px;height:16px"></span></td><td><span class="skel w" style="width:70%"></span></td><td class="c-type"><span class="skel w"></span></td><td><span class="skel w"></span></td><td><span class="skel w"></span></td><td class="c-st"><span class="skel w"></span></td></tr>';
      }
      tb.innerHTML = sk; tb.setAttribute('aria-busy', 'true');
      return;
    }
    tb.setAttribute('aria-busy', S.loading ? 'true' : 'false');
    var ae = document.activeElement;
    // A rebuild while the user types in the editor keeps their caret, selection and scroll (B11-3):
    // a quiet reload between keystrokes never moves the caret to the end of the URL.
    var caret = null;
    if (S.edit && ae && ae.matches && ae.matches('[data-editor]')) {
      S.edit.focus = true;
      caret = { key: S.edit.key, l: S.edit.l, s: ae.selectionStart, e: ae.selectionEnd, d: ae.selectionDirection, x: ae.scrollLeft };
    }
    var keep = focusDesc();
    tb.innerHTML = S.error ? '' : S.rows.map(rowHTML).join('');
    // A failed load is an error state with a retry, never «no rows match these filters» (B-7).
    var le = $('#loadError'); le.hidden = !S.error; if (S.error) { $('#loadErrorText').innerHTML = ltrHtml(S.error); }
    $('#emptyState').hidden = !!S.rows.length || !!S.error;
    $('#lmTable').hidden = !S.rows.length || !!S.error;
    $('#emptyText').textContent = S.q ? fmt(T.emptySearch, S.q) : T.emptyFilter;
    $$('#lmTable thead th[data-sort]').forEach(function (th) {
      th.setAttribute('aria-sort', S.sort.key === th.getAttribute('data-sort') ? (S.sort.dir > 0 ? 'ascending' : 'descending') : 'none');
    });
    var visSel = S.rows.filter(function (r) { return S.sel.has(r.key); }).length; var ca = $('#chkAll');
    ca.checked = !!S.rows.length && visSel === S.rows.length; ca.indeterminate = visSel > 0 && visSel < S.rows.length;
    $('#bulkBar').hidden = !S.sel.size; $('#filterBar').hidden = !!S.sel.size;
    $('#bulkCnt').textContent = fmt(T.selected, n(S.sel.size));
    var pages = Math.max(1, Math.ceil(S.total / S.per));
    var from = S.total ? (S.page - 1) * S.per + 1 : 0; var to = Math.min(S.total, S.page * S.per);
    $('#pgInfo').textContent = fmt(T.showing, n(from), n(to), n(S.total));
    var pb = '<button type="button" data-pg="' + (S.page - 1) + '" data-focus-key="pg:prev" ' + (S.page <= 1 ? 'disabled' : '') + ' aria-label="' + esc(T.pagePrev) + '">' + svg('i-chev-r') + '</button>';
    var lo = Math.max(1, S.page - 3); var hi = Math.min(pages, lo + 6); lo = Math.max(1, hi - 6);
    for (var p = lo; p <= hi; p++) {
      pb += '<button type="button" class="tnum" data-pg="' + p + '" data-focus-key="pg:' + p + '" ' + (p === S.page ? 'aria-current="page"' : '') + ' aria-label="' + esc(fmt(T.pageN, n(p))) + '">' + n(p) + '</button>';
    }
    pb += '<button type="button" data-pg="' + (S.page + 1) + '" data-focus-key="pg:next" ' + (S.page >= pages ? 'disabled' : '') + ' aria-label="' + esc(T.pageNext) + '">' + svg('i-chev-l') + '</button>';
    $('#pgBtns').innerHTML = pb;
    $('#pgSize').value = String(S.per);
    var cb = $('#btnCheck'); cb.disabled = !!S.check || !!S.checkStarting; cb.querySelector('span').textContent = S.check ? T.checkingBtn : T.checkBtn;
    if (S.edit) { mountEditor(); restoreCaret(caret); }
    restoreFocus(keep);
    restoreCtlFocus(ctl);
  }

  /** Put back the caret an editor had before a render (B11-3), when the same cell's editor still has focus. */
  function restoreCaret(c) {
    var inp = $('[data-editor]');
    if (!c || !inp || !S.edit || S.edit.key !== c.key || S.edit.l !== c.l || document.activeElement !== inp) { return; }
    var len = inp.value.length;
    try { inp.setSelectionRange(Math.min(c.s, len), Math.min(c.e, len), c.d || 'none'); } catch (e) { /* not a text input */ }
    inp.scrollLeft = c.x;
  }

  /**
   * Focus on a filter or pagination control survives the re-render that rebuilds it (B7-3):
   * each carries a stable data-focus-key (ty:<type>, st:<status>, pg:<n|prev|next>), read
   * before the rebuild and focused again after, when focus was lost with the old button. A
   * page button that is gone (or disabled) falls back to the current page.
   */
  function ctlFocusKey() {
    var a = document.activeElement;
    return a && a.getAttribute && a.getAttribute('data-focus-key') ? a.getAttribute('data-focus-key') : null;
  }
  function restoreCtlFocus(k) {
    var a = document.activeElement;
    if (!k || (a && a !== document.body && document.contains(a))) { return; }
    var el = $('[data-focus-key="' + cssEsc(k) + '"]');
    if ((!el || el.disabled) && k.indexOf('pg:') === 0) { el = $('#pgBtns [aria-current=page]'); }
    if (el && !el.disabled) { el.focus({ preventScroll: true }); }
  }

  /**
   * Focus survives a re-render of the table body (B-4): what had focus inside #rows is
   * described by row key + action + language before the replace and found again after,
   * falling back to the cell's link button, then the row title.
   */
  function focusDesc() {
    var a = document.activeElement; var tb = $('#rows');
    if (!a || !tb || !tb.contains(a)) { return null; }
    var tr = a.closest('tr'); var td = a.closest('td');
    if (!tr) { return null; }
    var l = a.getAttribute('data-l') || (td && td.classList.contains('c-en') ? 'en' : (td && td.classList.contains('c-ar') ? 'ar' : ''));
    return { key: tr.getAttribute('data-key'), act: a.getAttribute('data-act') || (a.matches('[data-editor]') ? 'edit' : ''), l: l, chip: a.classList.contains('chip') };
  }
  function restoreFocus(d) {
    var a = document.activeElement;
    if (!d || (a && a !== document.body && document.contains(a))) { return; }
    var tr = $('#rows tr[data-key="' + cssEsc(d.key) + '"]'); if (!tr) { return; }
    var sel = [];
    if (d.chip && d.l) { sel.push('td.c-' + d.l + ' .chip[tabindex]'); }
    if (d.act) { sel.push('[data-act="' + d.act + '"]' + (d.l ? '[data-l="' + d.l + '"]' : '')); }
    if (d.l) { sel.push('[data-act="edit"][data-l="' + d.l + '"]'); }
    sel.push('.t-link');
    for (var i = 0; i < sel.length; i++) {
      var el = tr.querySelector(sel[i]);
      if (el) { el.focus({ preventScroll: true }); return; }
    }
  }

  // ------------------------------------------------------------------ inline edit
  /** Mirrors UrlValidator (the server stays the authority). */
  function validate(v, l) {
    if (!v) { return { ok: true, url: '' }; }
    var b = CFG.bases[l]; var u;
    try { u = new URL(v); } catch (e) { return { err: fmt(T.errFull, b.url + '…') }; }
    if (u.protocol !== 'http:' && u.protocol !== 'https:') { return { err: fmt(T.errScheme, b.scheme + '://') }; }
    if (u.host.toLowerCase() !== b.host) { return { err: fmt(T.errHost, b.host) }; }
    if (u.protocol !== b.scheme + ':') { return { err: fmt(T.errScheme, b.scheme + '://') }; }
    var raw = v.replace(/^[a-z]+:\/\/[^/]*/i, '').split(/[?#]/)[0];
    var dotSeg = /(^|\/)\.\.?(\/|$)/.test(dec(raw).replace(/%2e/gi, '.'));
    var path = dec(u.pathname); if (path.slice(-1) !== '/') { path += '/'; }
    if (dotSeg || path.toLowerCase().indexOf(dec(b.path).toLowerCase()) !== 0) { return { err: fmt(T.errPrefix, b.path, FANAME[l]) }; }
    return { ok: true, url: v.trim() };
  }
  /**
   * Mount the editor after a render. Each mount gets its own token, so a blur timer of an
   * input that a later render replaced can never act (B-1). Focus moves into the editor
   * only when it was opened by the user or already had focus before this render.
   */
  function mountEditor() {
    var inp = $('[data-editor]'); if (!inp || !S.edit) { return; }
    var ed = S.edit; var mount = ++S.editSeq; ed.mount = mount;
    var key = ed.key; var l = ed.l; var msg = $('#edMsg');
    if (ed.focus) {
      inp.focus();
      if (ed.value == null) { inp.select(); } else { inp.setSelectionRange(inp.value.length, inp.value.length); }
      ed.focus = false;
    }
    var live = function () {
      var v = inp.value.trim(); var res = validate(v, l);
      inp.setAttribute('aria-invalid', res.err ? 'true' : 'false');
      setEdMsg(msg, res.err ? 'err' : (v ? 'ok' : ''), ltrHtml(res.err || (v ? T.urlLooksOk : T.emptyRemoves)));
    };
    if (inp.value && !ed.failed) { live(); }
    inp.addEventListener('focus', function () { ed.held = false; });
    // A quiet reload that lands during an IME composition waits for its end (B12-2); render() then
    // keeps the caret (restoreCaret), as it does for any reload while the editor has focus.
    inp.addEventListener('compositionstart', function () { if (S.edit && S.edit.mount === mount) { S.composing = true; } });
    inp.addEventListener('compositionend', function () {
      if (!S.edit || S.edit.mount !== mount) { return; }
      S.composing = false;
      if (S.composeHeld) { S.composeHeld = false; setTimeout(function () { if (!S.composing) { render(); } }, 0); }
    });
    inp.addEventListener('input', function () { ed.value = inp.value; ed.failed = false; live(); });
    inp.addEventListener('keydown', function (e) {
      // An input whose edit has been committed (its save is in flight) or replaced acts on
      // nothing: a second Enter can never send a second save (B7-1).
      if (!S.edit || S.edit.mount !== mount) { if (e.key === 'Enter') { e.preventDefault(); } return; }
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cancelEdit(true); }
      if (e.key === 'Enter') {
        e.preventDefault();
        var res = validate(inp.value.trim(), l);
        if (res.err) { live(); return; }
        commit(key, l, res.url, true);
      }
    });
    inp.addEventListener('blur', function () {
      setTimeout(function () {
        // A stale input (replaced by a render) or a newer editor: nothing to do.
        if (!S.edit || S.edit.mount !== mount || !document.contains(inp) || document.activeElement === inp) { return; }
        // A failed save is retried only by an explicit Enter, never by leaving the field;
        // an invalid edit held open by the search box (B4-1) waits for the user too.
        if (S.edit.failed || S.edit.held) { return; }
        var r = byKey(key); var res = validate(inp.value.trim(), l);
        if (!res.err && r && res.url !== dec(r[l].url || '') && res.url !== (r[l].url || '')) { commit(key, l, res.url, false); } else { cancelEdit(false); }
      }, 140);
    });
  }
  /**
   * Settle an open editor before the user acts elsewhere (B2-1): a valid changed value is
   * saved, an unchanged one is closed, an invalid one keeps its editor and error open and
   * returns false so the caller does nothing. A failed editor is left for an explicit Enter.
   * With keepFocus (the search box, B4-1) the error is shown without moving focus, and the
   * editor is held open when it loses focus, so typing goes where the user put it.
   */
  function flushEdit(keepFocus) {
    var ed = S.edit; var inp = $('[data-editor]');
    if (!ed || !inp || ed.failed) { return true; }
    var res = validate(inp.value.trim(), ed.l);
    if (res.err) {
      inp.setAttribute('aria-invalid', 'true');
      setEdMsg($('#edMsg'), 'err', ltrHtml(res.err));
      if (keepFocus === true) { ed.held = true; setHeldHint(true); } else { inp.focus(); }
      return false;
    }
    var r = byKey(ed.key); var key = ed.key; var l = ed.l; var title = r ? r.title : (ed.title || '');
    S.edit = null; setHeldHint(false);
    render(); // the editor goes now, whatever its save does
    var done = function (searched) { if (searched) { focusSettled(key, l, -1, true, false); } };
    if (r && res.url !== dec(r[l].url || '') && res.url !== (r[l].url || '')) {
      // The user has moved on: a failure is an alert toast naming the row (title taken
      // before the save) with the user's value, not a reopened editor (B6-3, B6-4). A held
      // search runs once the save has settled, never before (B6-1).
      // orig: the value before this edit, kept by T.reEdit after a timeout for undo (B11-2).
      trackSave(saveCell(key, l, res.url, true, { inlineError: false, title: title, reedit: true, orig: r[l].url || '' })).then(function () { settle(done); });
    } else {
      settle(done);
    }
    return true;
  }
  /**
   * Write the editor's live message only when it changes (B5-3): the region is polite, and
   * a rewrite of the same error on every pause in the search box re-announces it.
   */
  function setEdMsg(msg, cls, html) {
    if (!msg || (msg.className === cls && msg.lmHtml === html)) { return; }
    msg.className = cls; msg.innerHTML = html; msg.lmHtml = html;
  }
  /**
   * While an invalid edit holds the search back (B4-1), the search box says so: a short
   * visible hint tied to #q by aria-describedby, gone once the edit is settled (B5-3).
   */
  function setHeldHint(on) {
    var h = $('#qHeld'); var q = $('#q'); if (!h || !q) { return; }
    if (h.hidden === !on) { return; }
    h.hidden = !on;
    var ids = (q.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (x) { return x && x !== 'qHeld'; });
    if (on) { ids.push('qHeld'); }
    if (ids.length) { q.setAttribute('aria-describedby', ids.join(' ')); } else { q.removeAttribute('aria-describedby'); }
  }
  function startEdit(key, l) {
    if (S.edit && S.edit.key === key && S.edit.l === l) { return; }
    // The cell whose committed save is still in flight opens no editor until that save has
    // settled (B8-1): a failure brings its value back inline, a success shows the saved value,
    // and nothing typed into an editor opened meanwhile can be lost. Focus stays on the cell.
    // The press is not a silent no-op: it says the cell is saving (B9-3).
    if (S.editSave && S.savingCell === key + ':' + l) {
      var sr = byKey(key);
      toast(fmt(T.savingCell, FANAME[l], sr ? sr.title : ''), null);
      return;
    }
    // A failed edit is settled only by the user: Enter retries it, Esc discards it. Another
    // cell never replaces it silently, nor leaves focus on a destroyed button: focus goes
    // back into it and its error is said again (B7-2, B7-6).
    if (S.edit && S.edit.failed && holdFailedEdit()) { return; }
    // Read before flushEdit(): settling an unchanged edit runs the held search at once and
    // clears S.pendingSearch, and this editor must still wait for that list (B7-5). A search
    // typed but not yet sent, or a list still loading, waits the same way.
    var pending = S.pendingSearch || qVal() !== S.q || S.listBusy;
    if (!flushEdit()) { return; }
    var open = function () { var r = byKey(key); S.edit = { key: key, l: l, focus: true, title: r ? r.title : '' }; hideTip(); render(); };
    if (!pending) { open(); return; }
    // A search was waiting on the edit just settled: it runs first (after that edit's save),
    // then this editor opens if its row is still listed, else focus goes to the search box (B6-1).
    listAction(function (changed) {
      return Promise.resolve(changed ? load({ quiet: true }) : S.listP).then(function () {
        if (S.edit) { return; }
        if (byKey(key)) { open(); } else { var q = $('#q'); if (q) { q.focus(); } }
      });
    });
  }
  /** Focus the open failed editor and announce its error; false when it is not on screen. */
  function holdFailedEdit() {
    var inp = $('[data-editor]'); var ed = S.edit;
    if (!inp || !ed) { return false; }
    inp.focus();
    inp.setSelectionRange(inp.value.length, inp.value.length);
    toast(fmt(T.error, ed.msg || T.netError), null, 'error');
    return true;
  }
  /**
   * Focus a row's title ('t') or a language cell. When the row has left the list (a save
   * moved it out of the active filter, B2-2), focus the same column in the row now at its
   * old index (or the last row); with no rows left, «clear filters» (B-4).
   */
  function focusCell(key, l, idx) {
    var pick = function (tr) {
      if (!tr) { return null; }
      return l === 't' ? $('.t-link', tr) : ($('[data-act="edit"][data-l="' + l + '"]', tr) || $('.t-link', tr));
    };
    var b = pick($('#rows tr[data-key="' + cssEsc(key) + '"]'));
    if (!b && typeof idx === 'number' && idx >= 0) {
      var trs = $$('#rows tr[data-key]');
      b = trs.length ? pick(trs[Math.min(idx, trs.length - 1)]) : null;
      if (!b && !$('#emptyState').hidden) { b = $('#clearFilters'); }
    }
    if (b) { b.focus(); }
  }
  function rowIdx(key) { return S.rows.findIndex(function (r) { return r.key === key; }); }
  function cssEsc(s) { return window.CSS && CSS.escape ? CSS.escape(s) : String(s).replace(/["\\]/g, '\\$&'); }
  function cancelEdit(refocus) {
    var e = S.edit; S.edit = null; render();
    if (!e) { settle(); return; }
    var idx = rowIdx(e.key);
    settle(function (searched) { focusSettled(e.key, e.l, idx, searched, refocus); });
  }
  function noop() {}

  // ------------------------------------------------------------------ the held search (round 6)
  // One state, S.pendingSearch: true while #q says something the list does not (#q ≠ S.q)
  // because an edit blocks the search. (1) No search runs while an edit is open (invalid,
  // failed or not yet settled) or its save is in flight. (2) When the edit settles (its save
  // done, ok or failed, or cancelled) the pending search runs, after the save. (3) Every
  // list action (status, type, page, sort, page size) applies #q too, so typed text is
  // never dropped. (4) Then focus goes to the edited row's cell if it is still listed, else
  // to #q, unless the user already put focus somewhere else.
  function qVal() { var q = $('#q'); return q ? q.value.trim() : ''; }
  /** The search box asks for its search (debounce, focus, IME end): run it, or hold it. */
  function requestSearch() {
    clearTimeout(qTimer);
    if (composing) { return; }
    if (S.edit && !flushEdit(true)) { S.pendingSearch = qVal() !== S.q; return; }
    if (S.edit || S.editSave) {
      S.pendingSearch = qVal() !== S.q;
      if (S.edit && S.pendingSearch) { setHeldHint(true); }
      return;
    }
    runSearch();
  }
  /** Take #q into S.q; true when the search changed (page back to 1). */
  function applyQ() {
    clearTimeout(qTimer); S.pendingSearch = false; setHeldHint(false);
    if (composing) { return false; }
    var v = qVal(); if (v === S.q) { return false; }
    S.q = v; S.page = 1; return true;
  }
  function runSearch() { return applyQ() ? load({ quiet: true }) : null; }
  /** A list action runs after an edit's save has settled and always with the box's search. */
  function listAction(fn) {
    // While a list action is queued or loading it owns focus: focusSettled() leaves it alone (B7-3).
    S.listQueued = (S.listQueued || 0) + 1;
    var end = function () { S.listQueued--; };
    var go = function () {
      var out;
      try { out = fn(applyQ()); } catch (e) { end(); throw e; }
      Promise.resolve(out).then(end, end);
      return out;
    };
    return S.editSave ? S.editSave.then(go) : go();
  }
  /** The in-flight save of a closed edit; resolves true / false once it is done either way. */
  function trackSave(p) {
    var t = p.then(function () { return true; }, function () { return false; });
    S.editSave = t;
    t.then(function () { if (S.editSave === t) { S.editSave = null; } });
    return t;
  }
  /** An edit has settled: run the pending search unless another edit or save still blocks it. */
  function settle(then) {
    if (S.edit || S.editSave) { if (S.edit) { setHeldHint(S.pendingSearch); } if (then) { then(false); } return; }
    setHeldHint(false);
    var p = S.pendingSearch ? runSearch() : null;
    S.pendingSearch = false;
    if (!then) { return; }
    if (p) { p.then(function () { then(true); }); } else { then(false); }
  }
  /**
   * Focus once an edit has settled. Moved only when it was lost (<body>) or, for Enter /
   * Esc, is still in the table; an open editor keeps it. After a search: the row's cell if
   * listed, else #q (B6-2). Without one: the cell, or the row now at its index (B2-2).
   */
  function focusSettled(key, l, idx, searched, refocus) {
    // An open editor keeps focus; a queued list action (chip, segment, page …) sets its own (B7-3).
    if (S.edit || S.listQueued) { return; }
    var a = document.activeElement; var lost = !a || a === document.body || !document.contains(a);
    if (!lost && !(refocus && a.closest && a.closest('#rows'))) { return; }
    if (!searched) { if (refocus) { focusCell(key, l, idx); } return; }
    if ($('#rows tr[data-key="' + cssEsc(key) + '"]')) { focusCell(key, l); } else { var q = $('#q'); if (q) { q.focus(); } }
  }
  /** A failed save the inline editor cannot show: an alert with the row title and the user's value. */
  function failToast(key, l, url, title, message, reedit, orig) {
    var msg = fmt(T.saveFailedRow, FANAME[l], title, message, url ? dec(url) : '—');
    toast(msg, reedit ? function () { return reEdit(key, l, url, orig); } : null, 'error', reedit ? T.reEdit : null);
  }
  /**
   * T.reEdit: reopen the row's editor with the value that failed; false when the row is not
   * listed, 'held' when an open editor must be settled first (the button stays, B9-1), or one
   * is already open on this cell with a newer value (B10-1). orig: the value before a timed-out
   * save, kept for undo so Enter saves with it as undo's target (B11-2).
   */
  function reEdit(key, l, url, orig) {
    var r = byKey(key);
    if (!r) { return false; }
    // Another cell's failed edit is settled only by the user (B7-2, B7-6): focus goes back into
    // it and its error is said again, never replaced silently (B9-1). Off screen, its value is said.
    var e = S.edit;
    // An editor already open on this same cell holds a newer value than the alert (B10-1): it is
    // never flushed nor replaced by the older one. Focus goes into it, a failed one says its error again.
    if (e && e.key === key && e.l === l) {
      var cur = $('[data-editor]');
      if (cur) {
        if (e.failed) { holdFailedEdit(); } else { cur.focus(); cur.setSelectionRange(cur.value.length, cur.value.length); }
        return 'held';
      }
    }
    if (e && e.failed && !(e.key === key && e.l === l)) {
      if (holdFailedEdit()) { return 'held'; }
      dropStaleEdit();
    }
    // An invalid open editor keeps its text, error and focus (flushEdit() put focus back in it):
    // blocked, not "row gone", so the button stays (B9-2).
    if (!flushEdit()) { return 'held'; }
    S.edit = { key: key, l: l, focus: true, value: url ? dec(url) : '', title: r.title, orig: orig }; hideTip(); render();
    return true;
  }
  /** Close an editor whose row a reload took away (B6-3); its value is said, never lost silently. */
  function dropStaleEdit() {
    var e = S.edit; S.edit = null;
    if (e.failed) { failToast(e.key, e.l, e.value || '', e.title || '', e.msg || '', false); return; }
    if (e.value != null && e.value !== '') { toast(fmt(T.editGone, FANAME[e.l], e.title || '', e.value), null, 'error'); }
  }
  function commit(key, l, url, refocus) {
    var r = byKey(key); var idx = rowIdx(key); var title = r ? r.title : ''; var ed = S.edit; S.edit = null;
    // A retry of a save that timed out keeps the value from before that save for undo (B10-2):
    // the server may already hold the timed-out value, which must not become undo's target.
    var undoTo = ed && ed.key === key && ed.l === l && ed.orig !== undefined ? ed.orig : undefined;
    var done = function (searched) { focusSettled(key, l, idx, searched, refocus); };
    // A retry (undoTo set) is always sent (B12-1): the row may be stale while the server already holds
    // the timed-out value, so a value equal to the row (or to the original) is no reason to drop it.
    if (!r || (undoTo === undefined && url === (r[l].url || ''))) { render(); settle(done); return; }
    // The search waits for the save (B6-3): a failure reopens this editor on a row that is
    // still listed, and the toast names the row from the title taken now (B6-4).
    var cell = key + ':' + l; S.savingCell = cell;
    var orig = undoTo !== undefined ? undoTo : (r[l].url || '');
    trackSave(saveCell(key, l, url, true, { focusOnError: refocus, title: title, orig: orig, undoTo: undoTo })).then(function () {
      if (S.savingCell === cell) { S.savingCell = null; }
      settle(done);
    });
    // The editor goes now, not when the save answers (B7-1): with nothing left to type into,
    // a second Enter or more typing cannot send a second save whose «previous» would make
    // undo restore the first save instead of the original. Focus stays on the cell (restoreFocus).
    render();
  }
  /**
   * Save one cell. Resolves after the quiet table reload; rejects on error (B-19) after
   * showing it: by default in the cell's editor (inline), else as an error toast.
   * opts: focusOnError (move focus into the failed editor), inlineError=false, silent, orig (the
   * value before this edit, kept by a timed-out failed editor), undoTo (undo target of a retry, B10-2).
   */
  function saveCell(key, l, url, withUndo, opts) {
    opts = opts || {};
    return post('es_lm_save', { key: key, lang: l, url: url }, undefined, saveTimeout()).then(function (d) {
      replaceRow(d.row); flashCell(key, l);
      var r = byKey(key); var title = r ? r.title : (opts.title || '');
      if (withUndo) {
        var prev = opts.undoTo !== undefined ? opts.undoTo : (d.previous || '');
        toast(fmt(url ? T.savedToast : T.removedToast, FANAME[l], title), function () {
          saveCell(key, l, prev, false, { inlineError: false }).then(function () { toast(T.undone); }, noop);
        });
      }
      return load({ quiet: true });
    }, function (e) {
      var r = byKey(key);
      // Never an editor on a row that is not rendered (B6-3), nor one that replaces an editor
      // the user opened while the save ran (B8-1): then it is an alert with the value and
      // the T.reEdit button, and the open editor keeps its value and focus.
      var other = S.edit && !(S.edit.key === key && S.edit.l === l && S.edit.value == null && !S.edit.failed);
      // The pre-edit value goes with a timed-out (or retried) save into its editor or alert (B10-2, B11-2).
      var keepOrig = e.code === 'timeout' || opts.undoTo !== undefined ? opts.orig : undefined;
      if (opts.inlineError !== false && r && other) {
        failToast(key, l, url, opts.title !== undefined ? (opts.title || r.title) : r.title, e.message, true, keepOrig);
      } else if (opts.inlineError !== false && r) {
        // A queued list action (a chip, a page) takes focus next (B7-3): the editor does not grab
        // it on the way, so focus never visits the field and jumps back (B10-3).
        S.edit = { key: key, l: l, failed: true, value: url ? dec(url) : '', msg: e.message, focus: !!opts.focusOnError && !S.listQueued, title: r.title,
          orig: keepOrig };
        render();
        // The user already left the field (blur): the inline message is not announced, so say it (B2-12).
        // The same when focus is not in the reopened editor after all: something else took it, or a
        // queued list action (a chip, a page) is about to (B7-3), so the inline message goes unheard (B9-4).
        var edIn = $('[data-editor]');
        if (!opts.focusOnError || S.listQueued || !edIn || document.activeElement !== edIn) { toast(fmt(T.error, e.message), null, 'error'); }
      } else if (opts.title !== undefined) {
        failToast(key, l, url, opts.title || (r ? r.title : ''), e.message, !!opts.reedit && !!r, keepOrig);
      } else if (!opts.silent) {
        toast(fmt(T.error, e.message), null, 'error');
      }
      // The server may have applied a timed-out save: the list is reloaded quietly now, once the
      // request is done (B10-2), and again on timers, since an aborted request is "done" at once
      // while the server may still apply it later (B11-1); the row shows what the server holds.
      if (e && e.code === 'timeout') {
        load({ quiet: true });
        if (e.settled) { e.settled.then(function () { load({ quiet: true }); }); }
        timeoutReloads().forEach(function (ms) { setTimeout(function () { load({ quiet: true }); }, ms); });
      }
      throw e;
    });
  }
  function flashCell(key, l) {
    S.flash = key + ':' + l; render();
    clearTimeout(flashCell.t);
    // Clearing the highlight redraws only that cell, never the whole screen, so focus on a
    // filter, a page button or another row is left where it is (B7-3).
    flashCell.t = setTimeout(function () { S.flash = null; renderCell(key, l); }, 1400);
  }
  /** Redraw one language cell in place (not while its own editor is open), keeping focus inside it. */
  function renderCell(key, l) {
    var r = byKey(key); var tr = $('#rows tr[data-key="' + cssEsc(key) + '"]');
    if (!r || !tr || (S.edit && S.edit.key === key && S.edit.l === l)) { return; }
    var td = $('td.c-' + l, tr); if (!td) { return; }
    var keep = focusDesc();
    td.innerHTML = cellHTML(r, l);
    restoreFocus(keep);
  }

  // ------------------------------------------------------------------ suggestions
  /** One bulk write at a time: a second click while one is in flight does nothing (B-6). */
  function bulkOnce(fn) {
    if (S.bulkBusy) { return; }
    S.bulkBusy = true;
    var end = function () { S.bulkBusy = false; };
    fn().then(end, end);
  }
  function acceptMany(list) {
    if (!list.length) { return; }
    bulkOnce(function () { return acceptManyNow(list); });
  }
  function acceptManyNow(list) {
    var items = list.map(function (s) { return { key: s.row.key, lang: s.l, url: s.url }; });
    return post('es_lm_bulk', { op: 'set', items: items }).then(function (d) {
      (d.rows || []).forEach(replaceRow); render();
      toast(fmt(T.sugAcceptedN, n(d.done)), function () {
        var undoItems = items.map(function (it) { return { key: it.key, lang: it.lang, url: '' }; });
        bulkOnce(function () { return undoBulk(undoItems); });
      });
      if (d.rejected && d.rejected.length) { toast(fmt(T.rejectedN, n(d.rejected.length))); }
      load({ quiet: true });
    }).catch(function (e) { toast(fmt(T.error, e.message), null, 'error'); });
  }

  /** Undo of a bulk accept / clear (B2-4): a failure is reported and the table reloads to the server truth. */
  function undoBulk(items) {
    return post('es_lm_bulk', { op: 'set', items: items }).then(function () {
      toast(T.undone); return load({ quiet: true });
    }).catch(function (e) {
      toast(fmt(T.error, e.message), null, 'error'); return load({ quiet: true });
    });
  }
  /** One request per row action at a time (B2-14): a second click while it is in flight does nothing. */
  var rowBusy = new Set();
  function rowOnce(id, fn) {
    if (rowBusy.has(id)) { return; }
    rowBusy.add(id);
    var end = function () { rowBusy.delete(id); };
    fn().then(end, end);
  }

  // ------------------------------------------------------------------ link check
  function runCheck(keys) {
    // Guard before the request: S.check only exists once the queue has answered (B-6).
    if (S.check || S.checkStarting) { return; }
    S.checkStarting = true; $('#btnCheck').disabled = true;
    post('es_lm_check_queue', { keys: keys || [] }).then(function (d) {
      S.checkStarting = false;
      var jobs = d.jobs || [];
      if (!jobs.length) { render(); toast(T.nothingToCheck); return; }
      S.check = { total: jobs.length, done: 0, pending: new Set(jobs.map(function (j) { return j.key + ':' + j.lang; })), stop: false, ok: 0, bad: 0 };
      $('#prog').hidden = false; $('#progBar').setAttribute('aria-valuemax', String(jobs.length)); updProg(); render();
      var step = function () {
        var c = S.check; if (!c) { return; }
        if (c.stop || !jobs.length) { finishCheck(); return; }
        var batch = jobs.splice(0, CHECK_BATCH);
        post('es_lm_check', { jobs: batch, force: '1' }).then(function (res) {
          (res.results || []).forEach(function (x) {
            c.pending.delete(x.key + ':' + x.lang); c.done++;
            if (x.health === 'ok') { c.ok++; } else if (x.health) { c.bad++; }
            var r = byKey(x.key);
            if (r && x.health) { r[x.lang].health = x.health; r[x.lang].code = x.code; r[x.lang].final = x.final || ''; r[x.lang].checked = x.checked || 0; }
          });
          S.lastCheck = res.lastCheck || S.lastCheck;
          updProg(); render(); step();
        }).catch(function (e) { toast(fmt(T.error, e.message), null, 'error'); finishCheck(); });
      };
      step();
    }).catch(function (e) { S.checkStarting = false; render(); toast(fmt(T.error, e.message), null, 'error'); });
  }
  function updProg() {
    var c = S.check; if (!c) { return; }
    $('#progFill').style.width = (c.done / c.total * 100) + '%';
    $('#progBar').setAttribute('aria-valuenow', String(c.done));
    $('#progText').textContent = fmt(T.progress, n(c.done), n(c.total));
  }
  function finishCheck() {
    var c = S.check; S.check = null; $('#prog').hidden = true;
    render(); // the button is back at the same moment as the «done» toast, not after the reload (B2-19)
    toast(c.stop ? fmt(T.checkStopped, n(c.done), n(c.total)) : fmt(T.checkDone, n(c.ok), n(c.bad)));
    load({ quiet: true });
  }

  // ------------------------------------------------------------------ CSV export
  function exportCSV(keys) {
    var u = new URL(CFG.exportUrl, window.location.href);
    if (keys && keys.length) { u.searchParams.set('keys', keys.join(',')); }
    else {
      u.searchParams.set('type', S.type); u.searchParams.set('status', S.status); u.searchParams.set('q', S.q);
    }
    window.location.href = u.toString();
    toast(T.exported);
  }

  // ------------------------------------------------------------------ drawer
  var drawer = $('#drawer'); var drawerOpener = null; var drawerKey = ''; var drawerIdx = -1;
  function openDrawer(key, opener) {
    drawerOpener = opener; drawerKey = key; drawerIdx = rowIdx(key);
    post('es_lm_row', { key: key }).then(function (d) {
      var body = $('#drBody');
      var thumb = d.thumb ? '<div class="thumb"><img src="' + esc(d.thumb) + '" alt=""></div>' : '';
      var urls = ['fa'].concat(LANGS).map(function (l) {
        var u = l === 'fa' ? d.fa : d.state[l].url;
        var act = '';
        if (l !== 'fa' && u) { var c = chipOf(d.state[l]); act = '<span class="chip s-' + c.cls + '">' + esc(c.txt) + '</span>'; }
        if (l !== 'fa' && !u) { act = '<span class="fb-badge">' + esc(T.notSet) + '</span>'; }
        if (l !== 'fa' && d.state[l].health === 'redirect' && d.state[l].final) {
          act += '<button type="button" class="es-lm-btn es-lm-btn--sm" data-final="' + esc(d.state[l].final) + '" data-l="' + l + '">' + esc(T.useFinal) + '</button>';
        }
        if (l !== 'fa') { act += '<button type="button" class="es-lm-icon-btn" data-dedit="' + l + '" aria-label="' + esc(fmt(T.editAria, FANAME[l])) + '">' + svg('i-pen') + '</button>'; }
        if (u) { act += '<button type="button" class="es-lm-icon-btn" data-copy="' + esc(dec(u)) + '" aria-label="' + esc(fmt(T.copyAria, FANAME[l])) + '">' + svg('i-copy') + '</button>'; }
        return '<div class="urlrow"><span>' + flag(l, 20) + '</span><span class="ln" lang="' + l + '">' + esc(NATIVE[l]) + '</span><span class="act">' + act + '</span>'
          + (u ? '<bdi class="uu" dir="ltr" title="' + esc(dec(u)) + '">' + esc(rel(u, l)) + '</bdi>' : '<span class="uu none">' + esc(T.noLink) + '</span>') + '</div>';
      }).join('');
      var tag = function (code, u) {
        return '<span class="t">&lt;link</span> <span class="a">rel</span>=<span class="v">"alternate"</span> <span class="a">hreflang</span>=<span class="v">"' + esc(code) + '"</span> <span class="a">href</span>=<span class="v">"' + esc(dec(u)) + '"</span><span class="t">/&gt;</span>';
      };
      var hl = d.hreflang || {};
      var alt = LANGS.filter(function (l) { return hl[l]; });
      var pre = '';
      if (alt.length) {
        pre = [tag('fa', hl.fa)].concat(LANGS.map(function (l) {
          if (hl[l]) { return tag(l, hl[l]); }
          var st = d.state[l];
          var why = !st.url ? '<bdi dir="rtl">' + esc(T.hlNoLink) + '</bdi>' : esc(st.code ? String(st.code) : st.health);
          return '<span class="c">&lt;!-- ' + l + ': ' + why + ' → omitted --&gt;</span>';
        })).concat([tag('x-default', hl.fa)]).join('\n');
      }
      var hist = (d.history || []).map(function (h) {
        var c = chipOf({ health: h.code >= 200 && h.code < 300 ? 'ok' : (h.code >= 300 && h.code < 400 ? 'redirect' : 'broken'), code: h.code });
        return '<li>' + flag(h.l, 18) + '<span lang="' + esc(h.l) + '">' + esc(NATIVE[h.l] || h.l) + '</span><time class="tnum">' + esc(DTF.format(h.t * 1000)) + '</time><span class="chip s-' + c.cls + '">' + esc(c.txt) + '</span></li>';
      }).join('');
      var type = d.type || (byKey(key) || {}).type || '';
      var meta = [];
      if (d.id) { meta.push(fmt(T.drId, n(d.id))); }
      if (d.modified) { meta.push(fmt(T.drModified, DTF.format(d.modified * 1000))); }
      body.innerHTML = thumb
        + (type ? '<span class="type ty-' + esc(type) + '"><i></i>' + esc((CFG.types || {})[type] || type) + '</span>' : '')
        + '<h3 class="dr-title" id="drTitle">' + esc(d.title) + '</h3>'
        + '<div class="dr-meta tnum">' + meta.map(function (m) { return '<span>' + esc(m) + '</span>'; }).join('') + '</div>'
        + '<section class="dr-sec"><h3>' + esc(T.drUrls) + '</h3>' + urls + '</section>'
        + '<section class="dr-sec"><h3>' + esc(T.drHreflang) + '</h3>' + (pre ? '<pre class="code" dir="ltr">' + pre + '</pre>' : '<p>' + esc(T.hreflangNone) + '</p>') + '</section>'
        + '<section class="dr-sec"><h3>' + esc(T.drHistory) + '</h3><ul class="hist">' + (hist || '<li>' + esc(T.noHistory) + '</li>') + '</ul></section>';
      $$('[data-copy]', body).forEach(function (b) {
        b.addEventListener('click', function () {
          var t = b.getAttribute('data-copy');
          var done = function () { toast(T.copied); };
          var fail = function () { toast(fmt(T.error, T.copyFailed), null, 'error'); };
          if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t).then(done, fail); }
          else { if (legacyCopy(t, b)) { done(); } else { fail(); } }
        });
      });
      $$('[data-dedit]', body).forEach(function (b) {
        b.addEventListener('click', function () {
          var l = b.getAttribute('data-dedit'); drawerKey = ''; drawerOpener = null;
          drawer.close(); startEdit(key, l);
        });
      });
      $('#drOpen').href = d.fa || '#';
      var ed = $('#drEdit'); ed.hidden = !d.edit; ed.href = d.edit || '#';
      $$('[data-final]', body).forEach(function (b) {
        b.addEventListener('click', function () {
          saveCell(key, b.getAttribute('data-l'), b.getAttribute('data-final'), true, { inlineError: false, silent: true })
            .then(function () { drawer.close(); }, function (e) { drawerError(e.message); });
        });
      });
      if (!drawer.open) { drawer.showModal(); }
      var closeBtn = $('[data-close]', drawer); if (closeBtn) { closeBtn.focus(); }
    }).catch(function (e) { toast(fmt(T.error, e.message), null, 'error'); });
  }
  /**
   * Copy without the Clipboard API (http admin, older Safari): a hidden textarea and
   * execCommand('copy'); focus returns to the button (B2-15).
   */
  function legacyCopy(text, back) {
    var ta = document.createElement('textarea');
    ta.value = text; ta.setAttribute('readonly', ''); ta.className = 'es-lm-sr';
    (back.closest('dialog') || document.body).appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    ta.remove(); back.focus();
    return ok;
  }
  /** An error inside the open drawer (B-19), announced assertively. */
  function drawerError(msg) {
    var body = $('#drBody'); var el = $('.dr-err', body);
    if (!el) { el = document.createElement('p'); el.className = 'dr-err'; el.setAttribute('role', 'alert'); body.insertBefore(el, body.firstChild); }
    el.innerHTML = ltrHtml(fmt(T.error, msg));
  }
  $$('dialog [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
  // The opener is usually re-rendered while the drawer is open: find it again by row key (B-4).
  drawer.addEventListener('close', function () {
    if (drawerKey) { focusCell(drawerKey, 't', drawerIdx); }
    if ((!document.activeElement || document.activeElement === document.body) && drawerOpener && document.contains(drawerOpener)) { drawerOpener.focus(); }
  });
  [drawer, $('#importDlg')].forEach(function (dlg) {
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
    dlg.addEventListener('close', function () { var box = $('#toasts'); if (box.parentNode !== root) { root.appendChild(box); } });
  });

  // ------------------------------------------------------------------ CSV import
  var imp = $('#importDlg'); var impToken = ''; var impOpener = null;
  function impReset() {
    impToken = ''; impRows = []; impSum = null; impFilter = 'all';
    $('#impDiff').hidden = true; $('#impDiff').innerHTML = ''; $('#impDrop').hidden = false;
    $('#importDlg .fmt').hidden = false; $('#impBack').hidden = true;
    $('#impApply').disabled = true; impMessage(''); $('#impFile').value = '';
    $('#impStep1').className = 'on'; $('#impStep2').className = '';
  }
  var impRows = []; var impSum = null; var impFilter = 'all';
  /**
   * Import status line. The visible line is not live; the same words go to one of two
   * screen-reader regions that are in the page from the start (B3-6), so nothing gets a
   * role at the moment its text appears: an error to role=alert (B2-13), the rest to
   * role=status. The region is emptied first, so the same error twice is read twice.
   */
  var impSay = null;
  function impMessage(text, isError) {
    var m = $('#impMsg'); var live = $('#impLive'); var alert = $('#impAlert');
    m.innerHTML = ltrHtml(text);
    var said = m.textContent;
    clearTimeout(impSay); live.textContent = ''; alert.textContent = '';
    if (said) { impSay = setTimeout(function () { (isError ? alert : live).textContent = said; }, 30); }
  }
  /** Diff table in the mockup's column order, filtered by the summary chips (B-13). */
  function impRender() {
    var s = impSum || { new: 0, chg: 0, bad: 0, same: 0 };
    var tags = { new: T.impNew, chg: T.impChg, bad: T.impBad, same: T.impSame };
    var counts = { all: impRows.length, new: s.new, chg: s.chg, bad: s.bad, same: s.same };
    var list = impRows.filter(function (r) { return impFilter === 'all' || r.state === impFilter; }).slice(0, 300);
    var rows = list.map(function (r) {
      var lang = r.lang && NATIVE[r.lang] ? flag(r.lang, 18) + '<span class="es-lm-sr" lang="' + esc(r.lang) + '">' + esc(NATIVE[r.lang]) + '</span>' : '—';
      return '<tr data-state="' + esc(r.state) + '"><td><b>' + esc(r.title || '') + '</b><bdi class="u" dir="ltr">' + esc(rel(r.fa, 'fa')) + '</bdi></td>'
        + '<td>' + lang + '</td>'
        // Only a change strikes out the current value; an unchanged row shows it plain (B2-11).
        + '<td class="c-old">' + (r.old ? (r.state === 'chg' ? '<del class="u" dir="ltr">' + esc(rel(r.old, r.lang)) + '</del>' : '<bdi class="u" dir="ltr">' + esc(rel(r.old, r.lang)) + '</bdi>') : '<span class="none">' + esc(T.impEmpty) + '</span>') + '</td>'
        + '<td>' + (r.state === 'chg' && r.old ? '<del class="u old-m" dir="ltr">' + esc(rel(r.old, r.lang)) + '</del>' : '')
        + (r.url ? (r.state === 'new' || r.state === 'chg' ? '<ins class="u" dir="ltr">' + esc(rel(r.url, r.lang)) + '</ins>' : '<bdi class="u" dir="ltr">' + esc(rel(r.url, r.lang)) + '</bdi>') : '')
        + (r.why ? '<span class="why">' + ltrHtml(r.why) + '</span>' : '') + '</td>'
        + '<td><span class="tag ' + esc(r.state) + '">' + esc(tags[r.state] || r.state) + '</span></td></tr>';
    }).join('');
    $('#impDiff').innerHTML = '<div class="dsum" role="group" aria-label="' + esc(T.impFilter) + '">' + ['all', 'new', 'chg', 'bad', 'same'].map(function (k) {
      return '<button type="button" class="chipf" aria-pressed="' + (impFilter === k) + '" data-if="' + k + '">' + (k !== 'all' ? '<span class="d ' + k + '"></span>' : '') + esc(k === 'all' ? T.all : tags[k]) + '<span class="n tnum">' + n(counts[k]) + '</span></button>';
    }).join('') + '</div>' + (impRows.length ? '<div class="diff-wrap"><table class="diff"><thead><tr>'
      + '<th scope="col">' + esc(T.impThPage) + '</th><th scope="col">' + esc(T.impThLang) + '</th><th scope="col" class="c-old">' + esc(T.impThOld) + '</th><th scope="col">' + esc(T.impThNew) + '</th><th scope="col">' + esc(T.impThResult) + '</th>'
      + '</tr></thead><tbody>' + rows + '</tbody></table></div>' : '<p>' + esc(T.impNoChanges) + '</p>');
  }
  $('#impDiff').addEventListener('click', function (e) {
    var b = e.target.closest('[data-if]'); if (!b) { return; }
    impFilter = b.getAttribute('data-if'); impRender();
    var nb = $('#impDiff [data-if="' + impFilter + '"]'); if (nb) { nb.focus(); }
  });
  function impUpload(file) {
    if (!file) { return; }
    impMessage(T.impReading);
    var fd = new FormData(); fd.append('file', file);
    post('es_lm_import_preview', fd).then(function (d) {
      impToken = d.token || '';
      var s = d.summary || { new: 0, chg: 0, bad: 0, same: 0 };
      $('#impStep1').className = 'done'; $('#impStep2').className = 'on';
      $('#impDrop').hidden = true;
      impRows = d.rows || []; impSum = s; impFilter = 'all';
      impRender();
      $('#importDlg .fmt').hidden = true; $('#impBack').hidden = false;
      $('#impDiff').hidden = false;
      impMessage(fmt(T.impSummary, n(s.new), n(s.chg), n(s.bad), n(s.same)));
      var applyN = (s.new || 0) + (s.chg || 0);
      $('#impApply').disabled = !applyN || !impToken;
      $('#impApply').textContent = fmt(T.impApply, n(applyN));
    }).catch(function (e) { impMessage(fmt(T.error, e.message), true); });
  }
  $('#btnImport').addEventListener('click', function () { if (!flushEdit()) { return; } impOpener = this; impReset(); imp.showModal(); });
  imp.addEventListener('close', function () { if (impOpener) { impOpener.focus(); } });
  $('#impBack').addEventListener('click', function () { impReset(); $('#impFile').focus(); });
  $('#impFile').addEventListener('change', function () { impUpload(this.files && this.files[0]); });
  var drop = $('#impDrop');
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { impUpload(e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]); });
  $('#impApply').addEventListener('click', function () {
    if (!impToken) { return; }
    this.disabled = true;
    post('es_lm_import_apply', { token: impToken }).then(function (d) {
      imp.close(); toast(fmt(T.impApplied, n(d.applied), n(d.rejected))); load({ quiet: true });
    }).catch(function (e) {
      // The server consumed the plan: back to the file picker, keeping the message (B-20).
      // Focus goes to the file picker: the focused apply button (impApply) is now disabled and hidden (B2-13).
      impReset(); impMessage(fmt(T.error, e.message), true); $('#impFile').focus();
    });
  });

  // ------------------------------------------------------------------ events
  $('#rows').addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'); if (!b) { return; }
    var tr = b.closest('tr'); var key = b.getAttribute('data-key') || (tr && tr.getAttribute('data-key'));
    var act = b.getAttribute('data-act'); var l = b.getAttribute('data-l');
    if (act === 'edit') { startEdit(key, l); }
    // Every action settles an open edit first (B2-1, B3-4); an invalid one keeps its editor and the action does not happen.
    if (act !== 'edit' && act !== 'drawer' && !flushEdit()) { if (act === 'sel') { b.checked = !b.checked; } return; }
    if (act === 'sel') { if (b.checked) { S.sel.add(key); } else { S.sel.delete(key); } render(); var c = $('#rows tr[data-key="' + cssEsc(key) + '"] [data-act=sel]'); if (c) { c.focus(); } }
    if (act === 'drawer') { if (flushEdit()) { openDrawer(key, b); } }
    if (act === 'accept') {
      var s = S.sug[key] && S.sug[key][l];
      var ai = rowIdx(key);
      if (s) { rowOnce('acc:' + key + ':' + l, function () { return saveCell(key, l, s.url, true, { focusOnError: true }).then(function () { focusCell(key, l, ai); }, noop); }); }
    }
    if (act === 'dismiss') {
      var sd = S.sug[key] && S.sug[key][l];
      if (!sd) { return; }
      rowOnce('dis:' + key + ':' + l, function () {
        return post('es_lm_dismiss', { key: key, lang: l, url: sd.url }).then(function () {
          if (S.sug[key]) { delete S.sug[key][l]; } render(); toast(T.sugDismissed); focusCell(key, l);
        }).catch(function (er) { toast(fmt(T.error, er.message), null, 'error'); });
      });
    }
  });
  $('#rows').addEventListener('keydown', function (e) {
    var b = e.target.closest('.lc-url,.t-link');
    if (!b || ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].indexOf(e.key) < 0) { return; }
    var tr = b.closest('tr'); var cols = ['t', 'en', 'ar'];
    var col = b.classList.contains('t-link') ? 't' : b.getAttribute('data-l');
    var ri = S.rows.findIndex(function (r) { return r.key === tr.getAttribute('data-key'); }); var ci = cols.indexOf(col);
    if (e.key === 'ArrowDown') { ri = Math.min(S.rows.length - 1, ri + 1); }
    if (e.key === 'ArrowUp') { ri = Math.max(0, ri - 1); }
    var rtl = getComputedStyle(root).direction === 'rtl';
    if (e.key === 'ArrowLeft') { ci = rtl ? Math.min(2, ci + 1) : Math.max(0, ci - 1); }
    if (e.key === 'ArrowRight') { ci = rtl ? Math.max(0, ci - 1) : Math.min(2, ci + 1); }
    e.preventDefault(); focusCell(S.rows[ri].key, cols[ci]);
  });
  $('#chkAll').addEventListener('change', function (e) {
    if (!flushEdit()) { e.target.checked = !e.target.checked; return; }
    S.rows.forEach(function (r) { if (e.target.checked) { S.sel.add(r.key); } else { S.sel.delete(r.key); } });
    render();
  });
  $$('#lmTable thead th[data-sort] .sortb').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!flushEdit()) { return; }
      var k = b.closest('th').getAttribute('data-sort');
      listAction(function () {
        S.sort = S.sort.key === k ? { key: k, dir: -S.sort.dir } : { key: k, dir: 1 };
        S.page = 1; return load().then(function () { var nb = $('#lmTable thead th[data-sort="' + k + '"] .sortb'); if (nb) { nb.focus(); } });
      });
    });
  });
  $('#typeSeg').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || !flushEdit()) { return; }
    var ty = b.getAttribute('data-type');
    listAction(function () {
      S.type = ty; S.page = 1; S.sel.clear();
      return load().then(function () { var nb = $('#typeSeg [data-type="' + cssEsc(S.type) + '"]'); if (nb) { nb.focus(); } });
    });
  });
  $('#statusChips').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || !flushEdit()) { return; }
    var stv = b.getAttribute('data-status');
    listAction(function () {
      S.status = stv; S.page = 1;
      return load().then(function () { var nb = $('#statusChips [data-status="' + S.status + '"]'); if (nb) { nb.focus(); } });
    });
  });
  var qTimer = null; var composing = false;
  function searchSoon() {
    // qVal() trims for the server only; the input keeps what was typed. An invalid open
    // edit blocks the search but focus stays in the search box (B4-1); an open edit or its
    // save holds it (S.pendingSearch) until the edit settles (round 6).
    clearTimeout(qTimer);
    qTimer = setTimeout(requestSearch, 250);
  }
  // An IME composition (Persian / Arabic keyboards on some systems) searches once, when committed (B2-25).
  // Moving to the search box settles an open edit like moving to another cell (B3-4); an
  // invalid one shows its error without taking focus back from the search box (B4-1).
  $('#q').addEventListener('focus', requestSearch);
  $('#q').addEventListener('compositionstart', function () { composing = true; clearTimeout(qTimer); });
  $('#q').addEventListener('compositionend', function (e) { composing = false; searchSoon(e.target); });
  $('#q').addEventListener('input', function (e) {
    if (composing || e.isComposing) { return; }
    searchSoon(e.target);
  });
  $('#loadRetry').addEventListener('click', function () { if (!flushEdit()) { return; } listAction(function () { S.error = null; return load().then(function () { var f = $('#rows .t-link'); if (f) { f.focus(); } }); }); });
  $('#sugToggle').addEventListener('change', function (e) { if (!flushEdit()) { e.target.checked = !e.target.checked; return; } var on = e.target.checked; listAction(function () { S.showSug = on; return load({ quiet: true }); }); });
  $('#pgSize').addEventListener('change', function (e) { if (!flushEdit()) { e.target.value = String(S.per); return; } var per = parseInt(e.target.value, 10) || 10; listAction(function () { S.per = per; S.page = 1; return load(); }); });
  $('#pgBtns').addEventListener('click', function (e) {
    // The page numbers belong to the list on screen (S.shownQ): when the search changes
    // before this page loads (applied here, or by the held edit settling first) it starts at
    // page 1 (B7-4).
    var shown = S.shownQ;
    var b = e.target.closest('button'); if (!b || b.disabled || !flushEdit()) { return; }
    var pg = parseInt(b.getAttribute('data-pg'), 10) || 1;
    listAction(function (changed) {
      S.page = changed || S.q !== shown ? 1 : pg;
      return load().then(function () { var c = $('#pgBtns [aria-current=page]'); if (c) { c.focus(); } });
    });
  });
  $('#clearFilters').addEventListener('click', function () { if (!flushEdit()) { return; } $('#q').value = ''; listAction(function () { S.q = ''; S.status = 'all'; S.type = 'all'; S.page = 1; return load().then(function () { $('#q').focus(); }); }); });
  $('#showBad').addEventListener('click', function () { if (!flushEdit()) { return; }
    listAction(function () {
      S.status = 'bad'; S.type = 'all'; S.page = 1;
      return load().then(function () { $('#panel').scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' }); });
    });
  });
  $('#acceptHigh').addEventListener('click', function () { if (!flushEdit()) { return; } acceptMany(liveSugs().filter(function (s) { return s.score >= 0.9; })); });
  $('#btnCheck').addEventListener('click', function () { if (!flushEdit()) { return; } runCheck(null); });
  $('#progStop').addEventListener('click', function () { if (S.check) { S.check.stop = true; } });
  $('#btnExport').addEventListener('click', function () { if (!flushEdit()) { return; } exportCSV(null); });
  $('#bulkCheck').addEventListener('click', function () { if (!flushEdit()) { return; } runCheck(Array.from(S.sel)); });
  $('#bulkSug').addEventListener('click', function () { if (!flushEdit()) { return; } acceptMany(liveSugs().filter(function (s) { return S.sel.has(s.row.key); })); });
  $('#bulkExport').addEventListener('click', function () { if (!flushEdit()) { return; } exportCSV(Array.from(S.sel)); });
  $('#bulkClear').addEventListener('click', function () { if (!flushEdit()) { return; }
    var keys = Array.from(S.sel);
    bulkOnce(function () { return bulkClearNow(keys); });
  });
  function bulkClearNow(keys) {
    return post('es_lm_bulk', { op: 'clear', keys: keys }).then(function (d) {
      var prev = d.previous || {};
      S.sel.clear(); render(); $('#chkAll').focus();
      toast(fmt(T.cleared, n(d.done)), function () {
        var items = [];
        Object.keys(prev).forEach(function (k) { LANGS.forEach(function (l) { if (prev[k][l]) { items.push({ key: k, lang: l, url: prev[k][l] }); } }); });
        bulkOnce(function () { return undoBulk(items); });
      });
      if (d.rejected && d.rejected.length) { toast(fmt(T.rejectedN, n(d.rejected.length))); }
      load({ quiet: true });
    }).catch(function (e) { toast(fmt(T.error, e.message), null, 'error'); });
  }
  // The bulk bar hides when the selection is cleared: focus moves to «select all» (B-4).
  function clearSelection() { S.sel.clear(); render(); $('#chkAll').focus(); }
  $('#bulkNone').addEventListener('click', function () { if (flushEdit()) { clearSelection(); } });
  document.addEventListener('keydown', function (e) {
    var tag = (e.target.tagName || '').toLowerCase();
    var itype = tag === 'input' ? (e.target.type || '').toLowerCase() : '';
    var typing = (tag === 'input' && ['checkbox', 'radio', 'button', 'submit'].indexOf(itype) < 0) || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if (e.key === '/' && !typing && !document.querySelector('dialog[open]')) { e.preventDefault(); $('#q').focus(); }
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && (e.key === 'z' || e.key === 'Z') && !typing && S.undo && document.contains(S.undo.el)) {
      e.preventDefault(); S.undo.run(); return;
    }
    if (e.key === 'Escape') {
      if (tipEl) { hideTip(); }
      if (!typing && S.sel.size && !document.querySelector('dialog[open]')) { clearSelection(); }
    }
  });

  // The English / Arabic column heads are server-rendered (AdminPage::columnHead, B2-6).

  // The search box is written only here and by «clear filters»: render() never writes it
  // back, so a slow response cannot overwrite what is being typed (B-5).
  $('#q').value = S.q;
  load();
})();
