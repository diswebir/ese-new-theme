(() => {
  'use strict';

  const cfg = window.espFront || {};

  const qs = (sel, root = document) => root.querySelector(sel);
  const qsa = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  const on = (el, ev, fn) => {
    if (el) el.addEventListener(ev, fn);
  };

  const hide = (el) => {
    if (el) el.hidden = true;
  };
  const show = (el) => {
    if (el) el.hidden = false;
  };

  function preloader() {
    const el = qs('[data-esp-preloader]');
    if (!el) return;
    const done = () => el.classList.add('is-done');
    if (document.readyState === 'complete') {
      done();
      return;
    }
    window.addEventListener('load', done);
    setTimeout(done, 4000);
  }

  function stickyHeader() {
    const header = qs('[data-esp-header]');
    if (!header || !document.body.classList.contains('esp-header-sticky')) return;
    const onScroll = () => {
      header.classList.toggle('is-stuck', window.scrollY > 12);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  function drawer() {
    const drawerEl = qs('[data-esp-drawer]');
    const openBtns = qsa('[data-esp-drawer-open]');
    const closeBtns = qsa('[data-esp-drawer-close]');
    if (!drawerEl) return;

    const open = () => {
      show(drawerEl);
      document.body.classList.add('esp-lock');
      openBtns.forEach((b) => b.setAttribute('aria-expanded', 'true'));
    };
    const close = () => {
      hide(drawerEl);
      document.body.classList.remove('esp-lock');
      openBtns.forEach((b) => b.setAttribute('aria-expanded', 'false'));
    };

    openBtns.forEach((b) => on(b, 'click', open));
    closeBtns.forEach((b) => on(b, 'click', close));
    on(drawerEl, 'click', (e) => {
      if (e.target === drawerEl) close();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
    });
  }

  function searchOverlay() {
    const overlay = qs('[data-esp-search-overlay]');
    if (!overlay) return;
    const open = () => {
      show(overlay);
      const input = qs('input[type="search"]', overlay);
      if (input) input.focus();
    };
    const close = () => hide(overlay);
    qsa('[data-esp-search-open]').forEach((b) => on(b, 'click', open));
    qsa('[data-esp-search-close]').forEach((b) => on(b, 'click', close));
    on(overlay, 'click', (e) => {
      if (e.target === overlay) close();
    });
  }

  function liveSearch() {
    if (!cfg.search || !cfg.search.ajax) return;

    qsa('[data-esp-search="ajax"]').forEach((form) => {
      const input = qs('input[type="search"]', form);
      const box = qs('.esp-search__results', form);
      if (!input || !box) return;

      let timer = 0;
      let last = '';

      const render = (items) => {
        if (!items.length) {
          box.innerHTML = '<p class="esp-search__empty">' + (cfg.search.empty || '') + '</p>';
          show(box);
          return;
        }
        box.innerHTML = items
          .map((item) => {
            const thumb = item.thumb
              ? '<img src="' + item.thumb + '" alt="" />'
              : '';
            return (
              '<a class="esp-search__hit" href="' +
              item.url +
              '">' +
              thumb +
              '<span><strong>' +
              item.title +
              '</strong><em>' +
              item.type +
              '</em></span></a>'
            );
          })
          .join('');
        show(box);
      };

      const run = () => {
        const q = input.value.trim();
        if (q.length < 2) {
          hide(box);
          box.innerHTML = '';
          return;
        }
        if (q === last) return;
        last = q;
        const body = new FormData();
        body.append('action', 'esp_live_search');
        body.append('nonce', cfg.nonce || '');
        body.append('q', q);
        fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((json) => {
            if (json && json.success) render((json.data && json.data.items) || []);
          })
          .catch(() => {});
      };

      on(input, 'input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, 280);
      });
      on(form, 'submit', (e) => {
        if (input.value.trim().length < 2) e.preventDefault();
      });
      document.addEventListener('click', (e) => {
        if (!form.contains(e.target)) hide(box);
      });
    });
  }

  function hero() {
    const root = qs('[data-esp-hero]');
    if (!root) return;
    const slides = qsa('.esp-hero__slide', root);
    if (slides.length < 2) return;

    const heroCfg = cfg.hero || {};
    const loop = root.dataset.loop !== '0' && heroCfg.loop !== false;
    const autoplay = root.dataset.autoplay !== '0' && heroCfg.autoplay !== false;
    const delay = parseInt(root.dataset.delay || heroCfg.delay || 5000, 10);
    let i = 0;
    let timer = 0;

    const dotsWrap = qs('[data-esp-hero-dots]', root);
    if (dotsWrap) {
      dotsWrap.innerHTML = slides
        .map((_, n) => '<button type="button" data-i="' + n + '" aria-label="' + (n + 1) + '"></button>')
        .join('');
    }

    const paint = () => {
      slides.forEach((s, n) => s.classList.toggle('is-active', n === i));
      qsa('button', dotsWrap || document.createElement('div')).forEach((b, n) =>
        b.classList.toggle('is-active', n === i)
      );
    };

    const go = (n) => {
      if (loop) {
        i = (n + slides.length) % slides.length;
      } else {
        i = Math.max(0, Math.min(slides.length - 1, n));
      }
      paint();
    };

    const next = () => go(i + 1);
    const prev = () => go(i - 1);

    on(qs('[data-esp-hero-next]', root), 'click', next);
    on(qs('[data-esp-hero-prev]', root), 'click', prev);
    if (dotsWrap) {
      on(dotsWrap, 'click', (e) => {
        const btn = e.target.closest('button');
        if (btn) go(parseInt(btn.dataset.i, 10));
      });
    }

    const start = () => {
      if (!autoplay) return;
      stop();
      timer = window.setInterval(next, delay);
    };
    const stop = () => window.clearInterval(timer);

    on(root, 'mouseenter', stop);
    on(root, 'mouseleave', start);
    paint();
    start();
  }

  function tabs() {
    qsa('[data-esp-tabs]').forEach((root) => {
      const btns = qsa('[data-tab]', root);
      const panels = qsa('[data-tab-panel]', root);
      btns.forEach((btn) => {
        on(btn, 'click', () => {
          const id = btn.getAttribute('data-tab');
          btns.forEach((b) => {
            b.classList.toggle('is-active', b === btn);
            b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
          });
          panels.forEach((p) => {
            const onPanel = p.getAttribute('data-tab-panel') === id;
            p.classList.toggle('is-active', onPanel);
            p.hidden = !onPanel;
          });
        });
      });
    });
  }

  function swatches() {
    qsa('[data-esp-swatch]').forEach((root) => {
      const select = qs('select', root);
      if (!select) return;
      select.classList.add('esp-swatch__select');
      qsa('[data-value]', root).forEach((btn) => {
        on(btn, 'click', () => {
          select.value = btn.getAttribute('data-value') || '';
          select.dispatchEvent(new Event('change', { bubbles: true }));
          qsa('[data-value]', root).forEach((b) => b.classList.toggle('is-active', b === btn));
        });
      });
    });
  }

  function backToTop() {
    const btn = qs('[data-esp-top]');
    if (!btn) return;
    const onScroll = () => {
      btn.hidden = window.scrollY < 400;
    };
    on(btn, 'click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  function cookieBar() {
    const bar = qs('[data-esp-cookie]');
    if (!bar) return;
    try {
      if (window.localStorage.getItem('esp_cookie_ok') === '1') return;
    } catch (e) {
      return;
    }
    show(bar);
    on(qs('[data-esp-cookie-ok]', bar), 'click', () => {
      try {
        window.localStorage.setItem('esp_cookie_ok', '1');
      } catch (e) {
        /* ignore */
      }
      hide(bar);
    });
  }

  function copyLink() {
    qsa('[data-esp-copy]').forEach((btn) => {
      on(btn, 'click', async () => {
        const url = btn.getAttribute('data-esp-copy') || '';
        try {
          await navigator.clipboard.writeText(url);
          btn.classList.add('is-copied');
          setTimeout(() => btn.classList.remove('is-copied'), 1600);
        } catch (e) {
          /* ignore */
        }
      });
    });
  }

  preloader();
  stickyHeader();
  drawer();
  searchOverlay();
  liveSearch();
  hero();
  tabs();
  swatches();
  backToTop();
  cookieBar();
  copyLink();
})();
