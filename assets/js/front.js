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

  const esc = (value) =>
    String(value ?? '').replace(/[&<>"']/g, (ch) => {
      switch (ch) {
        case '&':
          return '&amp;';
        case '<':
          return '&lt;';
        case '>':
          return '&gt;';
        case '"':
          return '&quot;';
        default:
          return '&#39;';
      }
    });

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
    if (qs('[data-navbar-header]')) return;
    const header = qs('[data-esp-header]');
    if (!header) return;
    const onScroll = () => {
      const stuck = window.scrollY > 12;
      header.classList.toggle('is-stuck', stuck);
      header.classList.toggle('esp-is-stuck', stuck);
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
      qsa('[data-esp-search-open]').forEach((b) => b.setAttribute('aria-expanded', 'true'));
      const input = qs('input[type="search"]', overlay);
      if (input) input.focus();
    };
    const close = () => {
      hide(overlay);
      qsa('[data-esp-search-open]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
    };
    qsa('[data-esp-search-open]').forEach((b) => on(b, 'click', open));
    qsa('[data-esp-search-close]').forEach((b) => on(b, 'click', close));
    on(overlay, 'click', (e) => {
      if (e.target === overlay) close();
    });
  }

  function liveSearch() {
    const goSearch = (input) => {
      on(input, 'keydown', (e) => {
        if (e.key !== 'Enter') return;
        const q = input.value.trim();
        if (!q) return;
        e.preventDefault();
        window.location.href = (cfg.homeUrl || '/') + '?s=' + encodeURIComponent(q);
      });
    };
    if (!cfg.search || !cfg.search.ajax) {
      qsa('[data-global-search-input]').forEach(goSearch);
      return;
    }

    qsa('[data-esp-search="ajax"]').forEach((form) => {
      const input = qs('input[type="search"]', form);
      const box = qs('.esp-search__results', form);
      if (!input || !box) return;

      let timer = 0;
      let last = '';

      const mark = (text, q) => {
        const raw = String(text || '');
        const needle = String(q || '').trim();
        if (!needle) {
          return esc(raw);
        }
        const lower = raw.toLowerCase();
        const find = needle.toLowerCase();
        const i = lower.indexOf(find);
        if (i < 0) {
          return esc(raw);
        }
        return (
          esc(raw.slice(0, i)) +
          '<mark>' +
          esc(raw.slice(i, i + needle.length)) +
          '</mark>' +
          esc(raw.slice(i + needle.length))
        );
      };

      const render = (items, q) => {
        if (!items.length) {
          box.innerHTML = '<p class="esp-search__empty">' + esc(cfg.search.empty || '') + '</p>';
          show(box);
          return;
        }
        box.innerHTML = items
          .map((item) => {
            const thumb = item.thumb
              ? '<img src="' + esc(item.thumb) + '" alt="" width="40" height="40" />'
              : '';
            return (
              '<a class="esp-search__hit" href="' +
              esc(item.url) +
              '">' +
              thumb +
              '<span><strong>' +
              mark(item.title, q || item.query || input.value) +
              '</strong><em>' +
              esc(item.type) +
              '</em></span></a>'
            );
          })
          .join('');
        show(box);
      };

      const min = Math.max(1, parseInt(String(cfg.search.min || 2), 10) || 2);
      const delay = Math.max(80, parseInt(String(cfg.search.delay || 280), 10) || 280);

      const run = () => {
        const q = input.value.trim();
        if (q.length < min) {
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
            if (json && json.success) render((json.data && json.data.items) || [], q);
          })
          .catch(() => {});
      };

      on(input, 'input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, delay);
      });
      on(form, 'submit', (e) => {
        if (input.value.trim().length < min) e.preventDefault();
      });
      document.addEventListener('click', (e) => {
        if (!form.contains(e.target)) hide(box);
      });
    });

    qsa('[data-global-search-input]').forEach((input) => {
      goSearch(input);
      const box = qs('[data-global-search-products]');
      if (!box) return;
      let timer = 0;
      let last = '';
      const min = Math.max(1, parseInt(String(cfg.search.min || 2), 10) || 2);
      const delay = Math.max(80, parseInt(String(cfg.search.delay || 280), 10) || 280);
      const run = () => {
        const q = input.value.trim();
        if (q.length < min) return;
        if (q === last) return;
        last = q;
        const body = new FormData();
        body.append('action', 'esp_live_search');
        body.append('nonce', cfg.nonce || '');
        body.append('q', q);
        fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((json) => {
            if (!json || !json.success) return;
            const items = (json.data && json.data.items) || [];
            if (!items.length) {
              box.innerHTML = '<p class="esp-search__empty px-2 py-3 text-xs font-bold text-slate-500">' + esc(cfg.search.empty || '') + '</p>';
              return;
            }
            box.innerHTML = items
              .map((item) => {
                const thumb = item.thumb
                  ? '<img src="' + esc(item.thumb) + '" alt="" class="h-10 w-10 rounded-lg object-cover" />'
                  : '';
                return (
                  '<a href="' +
                  esc(item.url) +
                  '" class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 p-2.5 transition-colors hover:border-emerald-300 hover:bg-emerald-50/50">' +
                  '<span class="flex min-w-0 items-center gap-3">' +
                  thumb +
                  '<strong class="truncate text-xs font-black text-slate-900">' +
                  esc(item.title) +
                  '</strong></span><em class="text-[10px] font-bold text-slate-400">' +
                  esc(item.type || '') +
                  '</em></a>'
                );
              })
              .join('');
          })
          .catch(() => {});
      };
      on(input, 'input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, delay);
      });
      on(input, 'keydown', (e) => {
        if (e.key !== 'Enter') return;
        const q = input.value.trim();
        if (!q) return;
        e.preventDefault();
        window.location.href = (cfg.homeUrl || '/') + '?s=' + encodeURIComponent(q);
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
    qsa('[data-esp-top]').forEach((btn) => {
      const onScroll = () => {
        btn.hidden = window.scrollY < 400;
      };
      on(btn, 'click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    });
    qsa('[data-scroll-top]').forEach((btn) => {
      on(btn, 'click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    });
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
        if (navigator.share && window.matchMedia('(max-width: 900px)').matches) {
          try {
            await navigator.share({ url, title: document.title });
            return;
          } catch (e) {
            /* fall through to clipboard */
          }
        }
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

  function webShare() {
    qsa('[data-esp-web-share]').forEach((btn) => {
      on(btn, 'click', () => {
        const url = btn.getAttribute('data-url') || window.location.href;
        const title = btn.getAttribute('data-title') || document.title;
        if (navigator.share) {
          navigator.share({ url, title }).catch(() => {});
          return;
        }
        if (navigator.clipboard) {
          navigator.clipboard.writeText(url).catch(() => {});
        }
      });
    });
  }

  function qty() {
    qsa('[data-esp-qty]').forEach((wrap) => {
      const input = qs('input', wrap);
      if (!input) return;
      const min = parseFloat(input.min || '1') || 1;
      const max = parseFloat(input.max || '0') || 0;
      const step = parseFloat(input.step || '1') || 1;
      const apply = (delta) => {
        let v = parseFloat(input.value || String(min)) || min;
        v += delta * step;
        if (v < min) v = min;
        if (max > 0 && v > max) v = max;
        input.value = String(v);
        input.dispatchEvent(new Event('change', { bubbles: true }));
      };
      on(qs('[data-esp-qty-minus]', wrap), 'click', () => apply(-1));
      on(qs('[data-esp-qty-plus]', wrap), 'click', () => apply(1));
    });
  }

  function productGallery() {
    const root = qs('[data-esp-pgallery]');
    if (!root) return;
    const slides = qsa('.esp-pgallery__slide', root);
    const thumbs = qsa('[data-esp-thumb]', root);
    if (!slides.length) return;
    let i = 0;

    const go = (n) => {
      i = (n + slides.length) % slides.length;
      slides.forEach((s, idx) => s.classList.toggle('is-active', idx === i));
      thumbs.forEach((t, idx) => t.classList.toggle('is-active', idx === i));
    };

    thumbs.forEach((t) => {
      on(t, 'click', () => go(parseInt(t.getAttribute('data-esp-thumb') || '0', 10)));
    });
    on(qs('[data-esp-pgallery-prev]', root), 'click', () => go(i - 1));
    on(qs('[data-esp-pgallery-next]', root), 'click', () => go(i + 1));

    if (root.dataset.lightbox === '1') {
      bindLightbox(qsa('[data-esp-lightbox]', root));
    }

    if (root.dataset.zoom === '1') {
      const stage = qs('.esp-pgallery__stage', root);
      if (!stage) return;
      on(stage, 'mousemove', (e) => {
        const slide = qs('.esp-pgallery__slide.is-active img', root);
        if (!slide) return;
        const r = stage.getBoundingClientRect();
        const x = ((e.clientX - r.left) / r.width) * 100;
        const y = ((e.clientY - r.top) / r.height) * 100;
        slide.style.transformOrigin = x + '% ' + y + '%';
        slide.style.transform = 'scale(1.6)';
      });
      on(stage, 'mouseleave', () => {
        qsa('.esp-pgallery__slide img', root).forEach((img) => {
          img.style.transform = '';
        });
      });
    }
  }

  function bindLightbox(links) {
    links.forEach((a) => {
      on(a, 'click', (e) => {
        const href = a.getAttribute('href') || '';
        if (!href || href.startsWith('javascript:')) return;
        e.preventDefault();
        const overlay = document.createElement('div');
        overlay.className = 'esp-lightbox';
        overlay.innerHTML =
          '<img src="' +
          esc(href) +
          '" alt="" /><button type="button" class="esp-lightbox__close" aria-label="بستن">×</button>';
        document.body.appendChild(overlay);
        const close = () => overlay.remove();
        on(overlay, 'click', (ev) => {
          if (ev.target === overlay || ev.target.closest('.esp-lightbox__close')) close();
        });
        document.addEventListener('keydown', function onEsc(ev) {
          if (ev.key === 'Escape') {
            close();
            document.removeEventListener('keydown', onEsc);
          }
        });
      });
    });
  }

  function stickyCart() {
    const bar = qs('[data-esp-sticky-cart]');
    if (!bar) return;
    on(qs('a[href="#esp-product-cart"]', bar), 'click', (e) => {
      const target = qs('#esp-product-cart');
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }

  function frontToast() {
    const el = qs('[data-esp-front-toast]');
    if (!el) return;
    setTimeout(() => {
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 4200);
  }

  function externalBlank() {
    if (!cfg.externalBlank) return;
    qsa('a[href^="http"]').forEach((a) => {
      try {
        const url = new URL(a.href);
        if (url.origin !== window.location.origin) {
          a.setAttribute('target', '_blank');
          a.setAttribute('rel', 'noopener');
        }
      } catch (e) {
        /* ignore */
      }
    });
  }

  function announceDismiss() {
    const bar = qs('[data-esp-announce]');
    if (!bar || !cfg.announceDismiss) return;
    const key = 'esp_announce_' + (bar.getAttribute('data-esp-announce') || '1');
    try {
      if (window.localStorage.getItem(key) === '1') {
        hide(bar);
        return;
      }
    } catch (e) {
      /* ignore */
    }
    show(bar);
    on(qs('[data-esp-announce-dismiss]', bar), 'click', () => {
      try {
        window.localStorage.setItem(key, '1');
      } catch (err) {
        /* ignore */
      }
      hide(bar);
    });
  }

  function persianForms() {
    const i18n = cfg.i18n || {};
    const setError = (input, message) => {
      input.classList.add('esp-input-invalid');
      let err = input.parentElement && input.parentElement.querySelector('.esp-field-error');
      if (!err) {
        err = document.createElement('p');
        err.className = 'esp-field-error';
        input.insertAdjacentElement('afterend', err);
      }
      err.textContent = message;
    };
    const clearError = (input) => {
      input.classList.remove('esp-input-invalid');
      const err = input.parentElement && input.parentElement.querySelector('.esp-field-error');
      if (err) err.remove();
    };

    qsa('form[data-contact-form]').forEach((form) => {
      const inputs = qsa('input, textarea', form).filter((el) => el.type !== 'hidden');
      const name = inputs.find((el) => el.type === 'text') || inputs[0];
      const phone = inputs.find((el) => el.type === 'tel') || inputs[1];
      const org = inputs.filter((el) => el.type === 'text')[1];
      const message = inputs.find((el) => el.tagName === 'TEXTAREA');

      on(form, 'submit', (e) => {
        e.preventDefault();
        let ok = true;
        [name, phone, message].forEach((el) => {
          if (!el) return;
          clearError(el);
          if (!el.value.trim()) {
            setError(el, i18n.required || '');
            ok = false;
          }
        });
        if (phone && phone.value.trim()) {
          const enPhone = phone.value.trim().replace(/[۰-۹]/g, (d) => '0123456789'['۰۱۲۳۴۵۶۷۸۹'.indexOf(d)]).replace(/[٠-٩]/g, (d) => '0123456789'['٠١٢٣٤٥٦٧٨٩'.indexOf(d)]);
          if (!/^[0-9+\-\s]{8,18}$/.test(enPhone)) {
            setError(phone, i18n.phone || '');
            ok = false;
          }
        }
        if (!ok) return;
        const isRecruit = !!form.querySelector('select[name="department"]') || !!form.querySelector('input[type="file"]');
        const body = new FormData(form);
        body.set('action', isRecruit ? 'esp_recruit' : 'esp_contact');
        body.set('nonce', cfg.nonce || '');
        if (name) body.set('name', name.value);
        if (phone) body.set('phone', phone.value);
        if (org) body.set('org', org.value);
        if (message) body.set('message', message.value);
        fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((json) => {
            if (json && json.success) {
              form.reset();
              const note = document.createElement('p');
              note.className = 'esp-front-toast';
              note.textContent = (json.data && json.data.message) || i18n.formOk || '';
              form.prepend(note);
              return;
            }
            const errors = (json && json.data && json.data.errors) || {};
            if (errors.name && name) setError(name, errors.name);
            if (errors.phone && phone) setError(phone, errors.phone);
            if (errors.message && message) setError(message, errors.message);
          })
          .catch(() => {});
      });
    });

    qsa('form.esp-nl, form[data-esp-search]').forEach((form) => {
      on(form, 'submit', (e) => {
        const email = qs('input[type="email"]', form);
        if (!email) return;
        clearError(email);
        if (email.hasAttribute('required') && !email.value.trim()) {
          e.preventDefault();
          setError(email, i18n.required || '');
        } else if (email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
          e.preventDefault();
          setError(email, i18n.email || '');
        }
      });
    });
  }

  function toast(message) {
    if (!message) return;
    const el = document.createElement('div');
    el.className = 'esp-front-toast';
    el.textContent = message;
    document.body.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 3200);
  }

  function chipFilters() {
    if (!cfg.chipFilters) return;
    qsa('[data-esp-live-archive]').forEach((root) => {
      const kind = root.getAttribute('data-esp-live-archive') || '';
      const grid = qs('[data-esp-live-grid]', root);
      if (!grid) return;

      const collect = () => {
        const filters = {};
        qsa('[data-esp-chips]', root).forEach((nav) => {
          const tax = nav.getAttribute('data-esp-chips') || '';
          const onBtn = qs('[data-esp-chip].is-on', nav);
          if (tax) filters[tax] = onBtn ? onBtn.getAttribute('data-esp-chip') || '0' : '0';
        });
        return filters;
      };

      const run = () => {
        const body = new FormData();
        body.append('action', 'esp_filter_archive');
        body.append('nonce', cfg.nonce || '');
        body.append('kind', kind);
        const filters = collect();
        Object.keys(filters).forEach((tax) => {
          body.append(`filters[${tax}]`, filters[tax]);
        });
        const search = qs('[data-esp-archive-search] input', root);
        if (search && search.value.trim()) body.append('q', search.value.trim());
        fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((json) => {
            if (json && json.success && json.data && json.data.html) {
              grid.innerHTML = json.data.html;
              quickView();
              compare();
            }
          })
          .catch(() => {});
        const base = root.getAttribute('data-esp-archive-url') || window.location.pathname;
        const params = new URLSearchParams();
        Object.keys(filters).forEach((tax) => {
          if (filters[tax] && filters[tax] !== '0') params.set(tax, filters[tax]);
        });
        if (search && search.value.trim()) params.set('q', search.value.trim());
        const qsStr = params.toString();
        if (window.history.replaceState) {
          window.history.replaceState({}, '', qsStr ? `${base}?${qsStr}` : base);
        }
      };

      qsa('[data-esp-chips]', root).forEach((nav) => {
        qsa('[data-esp-chip]', nav).forEach((btn) => {
          on(btn, 'click', (e) => {
            e.preventDefault();
            qsa('[data-esp-chip]', nav).forEach((b) => b.classList.toggle('is-on', b === btn));
            run();
          });
        });
      });
      const searchForm = qs('[data-esp-archive-search]', root);
      if (searchForm) {
        let timer = 0;
        on(searchForm, 'submit', (e) => {
          e.preventDefault();
          run();
        });
        const input = qs('input', searchForm);
        on(input, 'input', () => {
          window.clearTimeout(timer);
          timer = window.setTimeout(run, 280);
        });
      }
    });
  }

  function addToCart() {
    if (!cfg.usesCart) return;
    const i18n = cfg.i18n || {};
    const paintCount = (count) => {
      qsa('[data-header-cart-badge]').forEach((el) => {
        el.textContent = String(count);
        el.hidden = count <= 0;
      });
    };
    qsa('form.esp-atc').forEach((form) => {
      on(form, 'submit', (e) => {
        const btn = qs('[data-esp-add-to-cart]', form);
        const id = parseInt((btn && btn.getAttribute('data-esp-add-to-cart')) || '0', 10);
        if (!id || !cfg.ajaxUrl) return;
        e.preventDefault();
        const qty = qs('input[name="quantity"]', form);
        const body = new FormData();
        body.append('action', 'esp_add_to_cart');
        body.append('nonce', cfg.nonce || '');
        body.append('product_id', String(id));
        body.append('quantity', qty ? qty.value || '1' : '1');
        fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((json) => {
            if (json && json.success) {
              paintCount((json.data && json.data.count) || 0);
              toast(i18n.addedToCart || '');
              return;
            }
            toast((json && json.data && json.data.message) || i18n.addFailed || '');
          })
          .catch(() => toast(i18n.addFailed || ''));
      });
    });
  }

  function quickView() {
    if (!cfg.quickView) return;
    const shell = qs('[data-esp-qv]');
    const body = qs('[data-esp-qv-body]');
    if (!shell || !body) return;
    const close = () => hide(shell);
    qsa('[data-esp-qv-close]').forEach((btn) => on(btn, 'click', close));
    on(shell, 'click', (e) => {
      if (e.target === shell) close();
    });
    qsa('[data-esp-qv-open]').forEach((btn) => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      on(btn, 'click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const id = btn.getAttribute('data-esp-qv-open') || '';
        const fd = new FormData();
        fd.append('action', 'esp_quick_view');
        fd.append('nonce', cfg.nonce || '');
        fd.append('id', id);
        fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then((r) => r.json())
          .then((json) => {
            if (!json || !json.success) return;
            body.innerHTML = (json.data && json.data.html) || '';
            show(shell);
          })
          .catch(() => {});
      });
    });
  }

  function compare() {
    if (!cfg.compare) return;
    const tray = qs('[data-esp-compare]');
    const list = qs('[data-esp-compare-list]');
    const modal = qs('[data-esp-compare-modal]');
    const modalBody = qs('[data-esp-compare-body]');
    if (!tray || !list) return;
    const i18n = cfg.i18n || {};
    const key = 'esp_compare_ids';
    const read = () => {
      try {
        return JSON.parse(window.localStorage.getItem(key) || '[]').map((n) => parseInt(n, 10)).filter(Boolean);
      } catch (e) {
        return [];
      }
    };
    const write = (ids) => {
      window.localStorage.setItem(key, JSON.stringify(ids.slice(0, 3)));
    };
    const paint = () => {
      const ids = read();
      list.textContent = ids.length ? ids.length + ' / 3' : '';
      tray.hidden = ids.length === 0;
    };
    qsa('[data-esp-compare-add]').forEach((btn) => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      on(btn, 'click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const id = parseInt(btn.getAttribute('data-esp-compare-add') || '0', 10);
        if (!id) return;
        const ids = read();
        if (ids.includes(id)) return;
        if (ids.length >= 3) {
          window.alert(i18n.compareMax || '');
          return;
        }
        ids.push(id);
        write(ids);
        paint();
      });
    });
    on(qs('[data-esp-compare-clear]'), 'click', () => {
      write([]);
      paint();
    });
    on(qs('[data-esp-compare-open]'), 'click', () => {
      const ids = read();
      if (!ids.length || !modal || !modalBody) return;
      const fd = new FormData();
      fd.append('action', 'esp_compare_cards');
      fd.append('nonce', cfg.nonce || '');
      fd.append('ids', ids.join(','));
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then((r) => r.json())
        .then((json) => {
          if (!json || !json.success) return;
          modalBody.innerHTML = (json.data && json.data.html) || '';
          show(modal);
        })
        .catch(() => {});
    });
    on(qs('[data-esp-compare-close]'), 'click', () => hide(modal));
    paint();
  }

  function quoteCatalog() {
    if (!cfg.quoteCatalog) return;
    qsa('[data-cart-modal-open], a.esp-cartbtn').forEach((el) => {
      el.hidden = true;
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
  qty();
  productGallery();
  bindLightbox(qsa('[data-esp-lightbox]').filter((a) => !a.closest('[data-esp-pgallery]')));
  stickyCart();
  frontToast();
  backToTop();
  cookieBar();
  copyLink();
  webShare();
  externalBlank();
  announceDismiss();
  persianForms();
  chipFilters();
  addToCart();
  quickView();
  compare();
  quoteCatalog();
})();
