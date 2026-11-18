/**
 * Erfan Sanat Pro — vanilla ES6+ admin metabox behaviours.
 */
(() => {
  'use strict';

  const i18n = (window.espAdmin && window.espAdmin.i18n) || {};
  const ajaxUrl = (window.espAdmin && window.espAdmin.ajaxUrl) || '';
  const nonce = (window.espAdmin && window.espAdmin.nonce) || '';

  const debounce = (fn, wait = 280) => {
    let t;
    return (...args) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...args), wait);
    };
  };

  const escapeHtml = (value) =>
    String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

  const safeDecode = (value) => {
    try {
      return decodeURIComponent(value || '');
    } catch (err) {
      return value || '';
    }
  };

  const on = (root, event, selector, handler) => {
    root.addEventListener(event, (e) => {
      const target = e.target instanceof Element ? e.target.closest(selector) : null;
      if (target && root.contains(target)) {
        handler(e, target);
      }
    });
  };

  /* ------------------------------------------------------------------ */
  /* Media (single)                                                     */
  /* ------------------------------------------------------------------ */

  const openMedia = ({ multiple = false, type = 'image', title, button }) =>
    new Promise((resolve) => {
      if (!window.wp || !window.wp.media) {
        resolve(null);
        return;
      }

      const frame = window.wp.media({
        title: title || i18n.selectImage,
        button: { text: button || i18n.useImage },
        multiple,
        library: type ? { type } : undefined,
      });

      frame.on('select', () => {
        const selection = frame.state().get('selection');
        resolve(multiple ? selection.toJSON() : selection.first().toJSON());
      });

      frame.open();
    });

  const mediaPlaceholder = () =>
    `<span class="esp-media__placeholder"><strong>${escapeHtml(i18n.dropImage || i18n.selectImage || '')}</strong><em>${escapeHtml(i18n.fromLibrary || '')}</em></span>`;

  const setMediaUi = (wrap, att) => {
    const input = wrap.querySelector('.esp-media__id');
    const preview = wrap.querySelector('.esp-media__preview');
    const remove = wrap.querySelector('.esp-media__remove');
    const select = wrap.querySelector('.esp-media__select');
    const nameEl = wrap.querySelector('.esp-media__name');
    const filled = !!(att && att.id);

    if (input) {
      input.value = filled ? String(att.id) : '';
      input.dispatchEvent(new Event('input', { bubbles: true }));
    }
    wrap.classList.toggle('is-filled', filled);
    if (preview) {
      if (filled) {
        const src = att.sizes?.medium?.url || att.sizes?.thumbnail?.url || att.url || '';
        preview.innerHTML = src ? `<img src="${escapeHtml(src)}" alt="" />` : mediaPlaceholder();
      } else {
        preview.innerHTML = mediaPlaceholder();
      }
    }
    if (nameEl) {
      nameEl.textContent = filled ? att.filename || att.title || '' : '';
    }
    if (remove) {
      remove.hidden = !filled;
    }
    if (select) {
      const label = filled ? select.getAttribute('data-filled-label') : select.getAttribute('data-empty-label');
      if (label) {
        select.textContent = label;
      }
    }
  };

  const bindMedia = () => {
    const pick = async (wrap) => {
      const att = await openMedia({
        title: i18n.selectImage,
        button: i18n.useImage,
        type: 'image',
      });
      if (!att || !wrap) {
        return;
      }
      setMediaUi(wrap, att);
    };

    on(document, 'click', '[data-esp-media] .esp-media__select', async (e, btn) => {
      e.preventDefault();
      await pick(btn.closest('[data-esp-media]'));
    });

    on(document, 'click', '[data-esp-media] .esp-media__preview', async (e, preview) => {
      e.preventDefault();
      await pick(preview.closest('[data-esp-media]'));
    });

    on(document, 'click', '[data-esp-media] .esp-media__remove', (e, btn) => {
      e.preventDefault();
      e.stopPropagation();
      const wrap = btn.closest('[data-esp-media]');
      if (wrap) {
        setMediaUi(wrap, null);
      }
    });

    on(document, 'dragover', '[data-esp-media]', (e, wrap) => {
      e.preventDefault();
      wrap.classList.add('is-drag');
    });
    on(document, 'dragleave', '[data-esp-media]', (e, wrap) => {
      wrap.classList.remove('is-drag');
    });
    on(document, 'drop', '[data-esp-media]', async (e, wrap) => {
      wrap.classList.remove('is-drag');
      const types = e.dataTransfer ? [...e.dataTransfer.types] : [];
      if (!types.includes('Files')) {
        return;
      }
      e.preventDefault();
      await pick(wrap);
    });
  };

  /* ------------------------------------------------------------------ */
  /* File URL                                                           */
  /* ------------------------------------------------------------------ */

  const syncFileUrl = (wrap) => {
    const input = wrap.querySelector('.esp-fileurl__input');
    const open = wrap.querySelector('.esp-fileurl__open');
    const clear = wrap.querySelector('.esp-fileurl__clear');
    const has = !!(input && String(input.value || '').trim());
    wrap.classList.toggle('is-filled', has);
    if (open) {
      open.hidden = !has;
      if (has) {
        open.setAttribute('href', input.value);
      } else {
        open.setAttribute('href', '#');
      }
    }
    if (clear) {
      clear.hidden = !has;
    }
  };

  const bindFileUrl = () => {
    on(document, 'click', '[data-esp-fileurl] .esp-fileurl__select', async (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-fileurl]');
      const att = await openMedia({
        multiple: false,
        type: '',
        title: i18n.selectFile,
        button: i18n.useFile,
      });
      if (!att || !wrap) {
        return;
      }
      const input = wrap.querySelector('.esp-fileurl__input');
      if (input) {
        input.value = att.url || '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
      }
      syncFileUrl(wrap);
    });

    on(document, 'click', '[data-esp-fileurl] .esp-fileurl__clear', (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-fileurl]');
      const input = wrap?.querySelector('.esp-fileurl__input');
      if (input) {
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
      }
      if (wrap) {
        syncFileUrl(wrap);
      }
    });

    on(document, 'input', '[data-esp-fileurl] .esp-fileurl__input', (e, input) => {
      const wrap = input.closest('[data-esp-fileurl]');
      if (wrap) {
        syncFileUrl(wrap);
      }
    });

    document.querySelectorAll('[data-esp-fileurl]').forEach(syncFileUrl);
  };

  /* ------------------------------------------------------------------ */
  /* Gallery (comma-separated IDs)                                      */
  /* ------------------------------------------------------------------ */

  const syncGallery = (wrap) => {
    const ids = [...wrap.querySelectorAll('.esp-gallery__item')]
      .map((el) => el.getAttribute('data-id'))
      .filter(Boolean);
    const input = wrap.querySelector('.esp-gallery__ids');
    if (input) {
      input.value = ids.join(',');
      input.dispatchEvent(new Event('input', { bubbles: true }));
    }
    wrap.classList.toggle('is-empty', ids.length === 0);
    const count = wrap.querySelector('[data-esp-gallery-count]');
    if (count) {
      count.textContent = ids.length ? `${ids.length} ${i18n.images || ''}`.trim() : '';
    }
  };

  const galleryItemHtml = (att) => {
    const src = escapeHtml(att.sizes?.thumbnail?.url || att.url || '');
    return `<div class="esp-gallery__item" draggable="true" data-id="${escapeHtml(att.id)}">
      <img src="${src}" alt="" />
      <button type="button" class="esp-gallery__remove" aria-label="${escapeHtml(i18n.remove || '')}"><span aria-hidden="true">&times;</span></button>
    </div>`;
  };

  const bindGallery = () => {
    on(document, 'click', '[data-esp-gallery] .esp-gallery__add', async (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-gallery]');
      const atts = await openMedia({
        multiple: true,
        type: 'image',
        title: i18n.selectImages,
        button: i18n.useImage,
      });
      if (!atts || !wrap) {
        return;
      }
      const list = wrap.querySelector('.esp-gallery__list');
      const items = Array.isArray(atts) ? atts : [atts];
      items.forEach((att) => {
        if (!att?.id) {
          return;
        }
        if (wrap.querySelector(`.esp-gallery__item[data-id="${att.id}"]`)) {
          return;
        }
        list.insertAdjacentHTML('beforeend', galleryItemHtml(att));
      });
      syncGallery(wrap);
    });

    on(document, 'click', '[data-esp-gallery] .esp-gallery__remove', (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-gallery]');
      btn.closest('.esp-gallery__item')?.remove();
      if (wrap) {
        syncGallery(wrap);
      }
    });

    bindSortable(document, '.esp-gallery__list', '.esp-gallery__item', (list) => {
      const wrap = list.closest('[data-esp-gallery]');
      if (wrap) {
        syncGallery(wrap);
      }
    });

    on(document, 'click', '[data-esp-gallery].is-empty .esp-gallery__list', (e, list) => {
      if (e.target instanceof Element && e.target.closest('.esp-gallery__item, .esp-gallery__remove')) {
        return;
      }
      const add = list.closest('[data-esp-gallery]')?.querySelector('.esp-gallery__add');
      add?.click();
    });

    on(document, 'dragover', '[data-esp-gallery]', (e, wrap) => {
      e.preventDefault();
      wrap.classList.add('is-drag');
    });
    on(document, 'dragleave', '[data-esp-gallery]', (e, wrap) => {
      wrap.classList.remove('is-drag');
    });
    on(document, 'drop', '[data-esp-gallery]', (e, wrap) => {
      wrap.classList.remove('is-drag');
      const types = e.dataTransfer ? [...e.dataTransfer.types] : [];
      if (!types.includes('Files')) {
        return;
      }
      e.preventDefault();
      wrap.querySelector('.esp-gallery__add')?.click();
    });
  };

  /* ------------------------------------------------------------------ */
  /* HTML5 sortable                                                     */
  /* ------------------------------------------------------------------ */

  const bindSortable = (root, listSel, itemSel, onDrop) => {
    let dragEl = null;

    on(root, 'dragstart', itemSel, (e, item) => {
      dragEl = item;
      item.classList.add('is-dragging');
      if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', item.getAttribute('data-id') || '1');
      }
    });

    on(root, 'dragend', itemSel, (e, item) => {
      item.classList.remove('is-dragging');
      dragEl = null;
    });

    root.addEventListener('dragover', (e) => {
      const list = e.target instanceof Element ? e.target.closest(listSel) : null;
      if (!list || !dragEl) {
        return;
      }
      e.preventDefault();
      const after = [...list.querySelectorAll(itemSel)].find((el) => {
        if (el === dragEl) {
          return false;
        }
        const box = el.getBoundingClientRect();
        return e.clientY < box.top + box.height / 2 || e.clientX < box.left + box.width / 2;
      });
      if (after) {
        list.insertBefore(dragEl, after);
      } else {
        list.appendChild(dragEl);
      }
    });

    root.addEventListener('drop', (e) => {
      const list = e.target instanceof Element ? e.target.closest(listSel) : null;
      if (!list) {
        return;
      }
      e.preventDefault();
      if (typeof onDrop === 'function') {
        onDrop(list);
      }
    });
  };

  /* ------------------------------------------------------------------ */
  /* Repeater                                                           */
  /* ------------------------------------------------------------------ */

  const reindexRepeater = (wrap) => {
    const name = wrap.getAttribute('data-name') || '';
    wrap.querySelectorAll('.esp-repeater__item').forEach((item, i) => {
      item.setAttribute('data-index', String(i));
      const num = item.querySelector('.esp-repeater__num');
      if (num) {
        num.textContent = String(i + 1);
      }
      item.querySelectorAll('[name]').forEach((el) => {
        const current = el.getAttribute('name') || '';
        el.setAttribute('name', current.replace(/\[item-(?:__INDEX__|\d+)\]/, `[item-${i}]`));
        if (name && !current.includes(name)) {
          /* keep as-is */
        }
      });
    });
  };

  const bindRepeater = () => {
    on(document, 'click', '[data-esp-repeater] .esp-repeater__add', (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-repeater]');
      const tpl = wrap?.querySelector('.esp-repeater__tpl');
      const list = wrap?.querySelector('.esp-repeater__items');
      if (!wrap || !tpl || !list) {
        return;
      }
      const node = tpl.content.firstElementChild.cloneNode(true);
      list.appendChild(node);
      reindexRepeater(wrap);
      wrap.dispatchEvent(new Event('change', { bubbles: true }));
      node.querySelector('input, textarea')?.focus();
    });

    on(document, 'click', '[data-esp-repeater] .esp-repeater__remove', (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-repeater]');
      btn.closest('.esp-repeater__item')?.remove();
      if (wrap) {
        reindexRepeater(wrap);
        wrap.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });

    on(document, 'click', '[data-esp-repeater] .esp-repeater__dup', (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-repeater]');
      const item = btn.closest('.esp-repeater__item');
      if (!wrap || !item) {
        return;
      }
      const clone = item.cloneNode(true);
      item.after(clone);
      reindexRepeater(wrap);
      wrap.dispatchEvent(new Event('change', { bubbles: true }));
      clone.querySelector('input, textarea')?.focus();
    });

    document.querySelectorAll('[data-esp-repeater]').forEach(reindexRepeater);

    on(document, 'mousedown', '.esp-repeater__handle', (e, handle) => {
      handle.closest('.esp-repeater__item')?.setAttribute('draggable', 'true');
    });

    on(document, 'mouseup', '.esp-repeater__item', (e, item) => {
      item.setAttribute('draggable', 'false');
    });

    bindSortable(document, '.esp-repeater__items', '.esp-repeater__item', (list) => {
      const wrap = list.closest('[data-esp-repeater]');
      list.querySelectorAll('.esp-repeater__item').forEach((item) => {
        item.setAttribute('draggable', 'false');
      });
      if (wrap) {
        reindexRepeater(wrap);
      }
    });
  };

  /* ------------------------------------------------------------------ */
  /* Relation AJAX multi-select                                         */
  /* ------------------------------------------------------------------ */

  const chipHtml = (item, name) => {
    const thumb = item.thumb
      ? `<img src="${escapeHtml(item.thumb)}" alt="" />`
      : '';
    return `<div class="esp-chip" data-id="${escapeHtml(item.id)}">
      ${thumb}
      <span></span>
      <button type="button" class="esp-chip__remove" aria-label="${escapeHtml(i18n.remove || '')}">&times;</button>
      <input type="hidden" name="${escapeHtml(name)}[]" value="${escapeHtml(item.id)}" />
    </div>`;
  };

  const selectedIds = (wrap) =>
    [...wrap.querySelectorAll('.esp-chip')].map((el) => el.getAttribute('data-id'));

  const renderResults = (box, items, selected) => {
    if (!items.length) {
      box.innerHTML = `<div class="esp-relation__empty">${i18n.noResults || ''}</div>`;
      box.hidden = false;
      return;
    }

    box.innerHTML = items
      .filter((item) => !selected.includes(String(item.id)))
      .map((item, idx) => {
        const title = escapeHtml(item.title || '');
        const meta = item.meta ? `<small>${escapeHtml(item.meta)}</small>` : '';
        const thumb = item.thumb
          ? `<img src="${escapeHtml(item.thumb)}" alt="" />`
          : '';
        return `<button type="button" class="esp-relation__option${idx === 0 ? ' is-active' : ''}" data-id="${escapeHtml(item.id)}" data-title="${encodeURIComponent(item.title || '')}" data-thumb="${encodeURIComponent(item.thumb || '')}">
          ${thumb}
          <span>${title}${meta}</span>
        </button>`;
      })
      .join('');
    box.hidden = false;
  };

  const searchRelation = async (wrap, query) => {
    const type = wrap.getAttribute('data-type') === 'projects' ? 'projects' : 'products';
    const action = type === 'projects' ? 'esp_search_projects' : 'esp_search_products';
    const box = wrap.querySelector('.esp-relation__results');
    if (!box) {
      return;
    }

    box.hidden = false;
    box.innerHTML = `<div class="esp-relation__empty">${i18n.searching || ''}</div>`;

    const params = new URLSearchParams({
      action,
      nonce,
      q: query,
    });

    try {
      const res = await fetch(`${ajaxUrl}?${params.toString()}`, {
        credentials: 'same-origin',
      });
      const json = await res.json();
      const items = json?.data?.items || [];
      renderResults(box, items, selectedIds(wrap));
    } catch (err) {
      box.innerHTML = `<div class="esp-relation__empty">${i18n.noResults || ''}</div>`;
    }
  };

  const bindRelation = () => {
    const run = debounce((wrap, value) => {
      searchRelation(wrap, value);
    });

    on(document, 'input', '[data-esp-relation] .esp-relation__search', (e, input) => {
      const wrap = input.closest('[data-esp-relation]');
      if (wrap) {
        run(wrap, input.value.trim());
      }
    });

    on(document, 'focusin', '[data-esp-relation] .esp-relation__search', (e, input) => {
      const wrap = input.closest('[data-esp-relation]');
      if (wrap) {
        searchRelation(wrap, input.value.trim());
      }
    });

    on(document, 'click', '[data-esp-relation] .esp-relation__option', (e, btn) => {
      e.preventDefault();
      const wrap = btn.closest('[data-esp-relation]');
      const name = wrap?.getAttribute('data-name');
      const selected = wrap?.querySelector('.esp-relation__selected');
      if (!wrap || !name || !selected) {
        return;
      }
      const item = {
        id: btn.getAttribute('data-id'),
        title: safeDecode(btn.getAttribute('data-title') || ''),
        thumb: safeDecode(btn.getAttribute('data-thumb') || ''),
      };
      if (wrap.querySelector(`.esp-chip[data-id="${item.id}"]`)) {
        return;
      }
      selected.insertAdjacentHTML('beforeend', chipHtml(item, name));
      const span = selected.querySelector(`.esp-chip[data-id="${item.id}"] span`);
      if (span) {
        span.textContent = item.title;
      }
      wrap.querySelector('.esp-relation__results').hidden = true;
      wrap.querySelector('.esp-relation__search').value = '';
    });

    on(document, 'click', '[data-esp-relation] .esp-chip__remove', (e, btn) => {
      e.preventDefault();
      btn.closest('.esp-chip')?.remove();
    });

    document.addEventListener('click', (e) => {
      if (!(e.target instanceof Element)) {
        return;
      }
      if (!e.target.closest('[data-esp-relation]')) {
        document.querySelectorAll('.esp-relation__results').forEach((el) => {
          el.hidden = true;
        });
      }
    });

    on(document, 'keydown', '[data-esp-relation] .esp-relation__search', (e) => {
      const wrap = e.target.closest('[data-esp-relation]');
      const box = wrap?.querySelector('.esp-relation__results');
      if (!box || box.hidden) {
        return;
      }
      const options = [...box.querySelectorAll('.esp-relation__option')];
      const active = box.querySelector('.esp-relation__option.is-active');
      const idx = options.indexOf(active);
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        const next = options[idx + 1] || options[0];
        options.forEach((el) => el.classList.remove('is-active'));
        next?.classList.add('is-active');
        next?.scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const prev = options[idx - 1] || options[options.length - 1];
        options.forEach((el) => el.classList.remove('is-active'));
        prev?.classList.add('is-active');
        prev?.scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter' && active) {
        e.preventDefault();
        active.click();
      } else if (e.key === 'Escape') {
        box.hidden = true;
      }
    });
  };

  /* ------------------------------------------------------------------ */
  /* Term local filter                                                  */
  /* ------------------------------------------------------------------ */

  const bindTerms = () => {
    on(document, 'input', '[data-esp-terms] .esp-terms__filter', (e, input) => {
      const wrap = input.closest('[data-esp-terms]');
      const q = input.value.trim().toLowerCase();
      wrap?.querySelectorAll('.esp-check').forEach((el) => {
        const label = el.getAttribute('data-label') || el.textContent || '';
        el.classList.toggle('is-hidden', q !== '' && !label.includes(q));
      });
    });
  };

  const bindColor = () => {
    on(document, 'input', '.esp-color__picker', (e, picker) => {
      const text = picker.closest('.esp-color')?.querySelector('.esp-color__text');
      if (text) {
        text.value = picker.value;
      }
    });

    on(document, 'input', '.esp-color__text', (e, text) => {
      const picker = text.closest('.esp-color')?.querySelector('.esp-color__picker');
      if (picker && /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(text.value)) {
        picker.value = text.value;
      }
    });
  };

  const bindCopy = () => {
    on(document, 'click', '[data-esp-copy]', async (e, btn) => {
      e.preventDefault();
      const key = btn.getAttribute('data-esp-copy') || '';
      if (!key || !navigator.clipboard) {
        return;
      }
      try {
        await navigator.clipboard.writeText(key);
        const prev = btn.textContent;
        btn.classList.add('is-copied');
        btn.textContent = i18n.copied || prev;
        window.setTimeout(() => {
          btn.classList.remove('is-copied');
          btn.textContent = prev;
        }, 1400);
      } catch (err) {
        /* ignore */
      }
    });
  };

  const bindPanel = () => {
    if (!window.espAdmin || !espAdmin.isPanel) {
      return;
    }

    const i18n = espAdmin.i18n || {};
    const form = document.getElementById('esp-panel-form');
    const dirtyLabel = document.querySelector('[data-esp-dirty-label]');
    const toast = document.querySelector('[data-esp-toast]');
    const search = document.querySelector('.esp-panel__search');
    const results = document.querySelector('.esp-panel__search-results');
    const modal = document.querySelector('[data-esp-reset-modal]');
    const codeModal = document.querySelector('[data-esp-code-modal]');
    let dirty = false;
    let saving = false;
    let codeArmed = false;

    const setDirty = (value) => {
      dirty = value;
      document.body.classList.toggle('esp-is-dirty', value);
      if (dirtyLabel) {
        dirtyLabel.textContent = value ? i18n.unsaved : i18n.savedAll;
      }
    };

    const applyDepends = () => {
      document.querySelectorAll('[data-esp-depends]').forEach((el) => {
        const name = el.getAttribute('data-esp-depends') || '';
        const want = el.getAttribute('data-esp-depends-value') || 'true';
        const input = document.querySelector(`.esp-switch__input[name="${CSS.escape(name)}"]`);
        const on = !!(input && input.checked);
        el.hidden = want === 'true' ? !on : on;
      });
    };

    const syncPreview = () => {
      const preview = document.querySelector('[data-esp-theme-preview]');
      if (!preview) {
        return;
      }
      document.querySelectorAll('[data-esp-css-var]').forEach((wrap) => {
        const key = wrap.getAttribute('data-esp-css-var');
        const input = wrap.querySelector('.esp-color__text');
        if (key && input && input.value) {
          preview.style.setProperty(key, input.value);
        }
      });
    };

    const showToast = (message) => {
      if (!toast || !message) {
        return;
      }
      toast.textContent = message;
      toast.hidden = false;
      toast.classList.add('is-show');
      window.setTimeout(() => toast.classList.remove('is-show'), 3400);
    };

    const highlightField = (field) => {
      if (!field) {
        return;
      }
      const adv = field.closest('details.esp-advanced');
      if (adv) {
        adv.open = true;
      }
      field.classList.add('is-highlight');
      field.scrollIntoView({ block: 'center', behavior: 'smooth' });
      window.setTimeout(() => field.classList.remove('is-highlight'), 2400);
      const input = field.querySelector('input, textarea, select');
      if (input && typeof input.focus === 'function') {
        input.focus({ preventScroll: true });
      }
    };

    const jumpFromLocation = () => {
      const url = new URL(window.location.href);
      const jump = url.searchParams.get('jump') || (window.location.hash || '').replace(/^#esp-?/, '');
      if (!jump) {
        return;
      }
      const field = document.querySelector(`[data-esp-key="${CSS.escape(jump)}"]`);
      if (field) {
        highlightField(field);
      }
    };

    const flash = document.querySelector('[data-esp-flash]');
    if (flash) {
      showToast(flash.getAttribute('data-esp-flash') === 'reset' ? i18n.resetToast : i18n.savedToast);
      if (window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.delete('updated');
        url.searchParams.delete('reset');
        window.history.replaceState({}, '', url);
      }
    }

    applyDepends();
    syncPreview();
    jumpFromLocation();

    document.addEventListener('change', (e) => {
      if (e.target instanceof Element && e.target.classList.contains('esp-switch__input')) {
        applyDepends();
      }
    });

    document.addEventListener('input', (e) => {
      if (e.target instanceof Element && e.target.closest('[data-esp-css-var]')) {
        syncPreview();
      }
    });

    if (form) {
      form.addEventListener('input', () => setDirty(true));
      form.addEventListener('change', () => setDirty(true));
    }

    window.addEventListener('beforeunload', (e) => {
      if (!dirty || saving) {
        return;
      }
      e.preventDefault();
      e.returnValue = '';
    });

    const confirmLeave = (href) => {
      if (!dirty) {
        window.location.href = href;
        return;
      }
      const ok = window.confirm(i18n.leave || '');
      if (ok) {
        dirty = false;
        window.location.href = href;
      }
    };

    document.querySelectorAll('.esp-panel__nav a[href], .esp-nav-sub[href], .esp-toc a[href], .esp-atlas a[href]').forEach((link) => {
      link.addEventListener('click', (e) => {
        if (!dirty) {
          return;
        }
        const href = link.getAttribute('href');
        if (!href || href === window.location.href) {
          return;
        }
        e.preventDefault();
        confirmLeave(href);
      });
    });

    const saveForm = (asReset = false) => {
      if (!form || saving) {
        return Promise.resolve();
      }
      if (form.hasAttribute('data-esp-confirm-code') && !asReset && !codeArmed) {
        if (codeModal) {
          codeModal.hidden = false;
        } else if (!window.confirm(i18n.codeConfirm || '')) {
          return Promise.resolve();
        } else {
          codeArmed = true;
        }
        if (!codeArmed) {
          return Promise.resolve();
        }
      }
      saving = true;
      const fd = new FormData(form);
      fd.set('action', 'esp_save_panel');
      if (asReset) {
        fd.set('esp_reset', '1');
      } else {
        fd.delete('esp_reset');
      }
      document.querySelectorAll('[data-esp-save]').forEach((btn) => {
        btn.disabled = true;
        btn.dataset.label = btn.textContent || '';
        btn.textContent = i18n.saving || btn.textContent;
      });
      const endpoint = ajaxUrl || (window.espAdmin && window.espAdmin.ajaxUrl) || '';
      return fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then((r) => r.json())
        .then((json) => {
          if (!json || !json.success) {
            throw new Error((json && json.data && json.data.message) || 'fail');
          }
          setDirty(false);
          codeArmed = false;
          showToast((json.data && json.data.message) || i18n.savedToast);
          const meta = document.querySelector('[data-esp-saved-meta]');
          if (meta && json.data && json.data.saved) {
            meta.textContent = json.data.saved;
          }
          if (asReset && json.data && json.data.reset) {
            window.setTimeout(() => window.location.reload(), 400);
          }
        })
        .catch(() => {
          showToast(i18n.saveFailed || '');
        })
        .finally(() => {
          saving = false;
          document.querySelectorAll('[data-esp-save]').forEach((btn) => {
            btn.disabled = false;
            if (btn.dataset.label) {
              btn.textContent = btn.dataset.label;
            }
          });
        });
    };

    if (form) {
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const submitter = e.submitter;
        const asReset = !!(submitter && submitter.getAttribute('name') === 'esp_reset');
        saveForm(asReset);
      });
    }

    document.querySelectorAll('[data-esp-save]').forEach((btn) => {
      btn.setAttribute('type', 'button');
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        saveForm(false);
      });
    });

    const closeNav = () => {
      document.body.classList.remove('esp-nav-open');
      const toggle = document.querySelector('[data-esp-nav-toggle]');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
      }
      const scrim = document.querySelector('[data-esp-nav-scrim]');
      if (scrim) {
        scrim.hidden = true;
      }
    };

    const openNav = () => {
      document.body.classList.add('esp-nav-open');
      const toggle = document.querySelector('[data-esp-nav-toggle]');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'true');
      }
      const scrim = document.querySelector('[data-esp-nav-scrim]');
      if (scrim) {
        scrim.hidden = false;
      }
    };

    document.querySelector('[data-esp-nav-toggle]')?.addEventListener('click', () => {
      if (document.body.classList.contains('esp-nav-open')) {
        closeNav();
      } else {
        openNav();
      }
    });
    document.querySelector('[data-esp-nav-scrim]')?.addEventListener('click', closeNav);

    const navFilter = document.querySelector('[data-esp-nav-filter]');
    navFilter?.addEventListener('input', () => {
      const q = String(navFilter.value || '').trim().toLowerCase();
      document.querySelectorAll('.esp-nav-acc').forEach((acc) => {
        let any = false;
        acc.querySelectorAll('.esp-nav-sub').forEach((a) => {
          const hit = q === '' || String(a.textContent || '').toLowerCase().includes(q);
          a.classList.toggle('is-search-hidden', !hit);
          if (hit) {
            any = true;
          }
        });
        const title = String(acc.querySelector('.esp-panel__nav-text')?.textContent || '').toLowerCase();
        const titleHit = q === '' || title.includes(q);
        acc.hidden = !(any || titleHit);
        if (q !== '' && any) {
          acc.open = true;
        }
      });
      document.querySelectorAll('.esp-panel__nav-item[data-esp-nav]').forEach((item) => {
        const text = String(item.textContent || '').toLowerCase();
        item.classList.toggle('is-search-hidden', q !== '' && !text.includes(q));
      });
    });

    const importInput = document.querySelector('[data-esp-import] .esp-filepick__input');
    importInput?.addEventListener('change', () => {
      const name = importInput.files && importInput.files[0] ? importInput.files[0].name : '';
      const label = document.querySelector('[data-esp-file-name]');
      if (label) {
        label.textContent = name || i18n.dropJson || label.textContent;
      }
      importInput.closest('.esp-filepick')?.classList.toggle('is-filled', !!name);
    });

    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
        e.preventDefault();
        saveForm(false);
      }
      if (e.key === 'Escape') {
        if (results) {
          results.hidden = true;
        }
        if (modal) {
          modal.hidden = true;
        }
        if (codeModal) {
          codeModal.hidden = true;
        }
        closeNav();
      }
      if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
        const t = e.target;
        if (
          t instanceof HTMLElement &&
          (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)
        ) {
          return;
        }
        e.preventDefault();
        search?.focus();
      }
    });

    document.querySelector('[data-esp-reset-open]')?.addEventListener('click', () => {
      if (modal) {
        modal.hidden = false;
      }
    });
    document.querySelector('[data-esp-reset-cancel]')?.addEventListener('click', () => {
      if (modal) {
        modal.hidden = true;
      }
    });
    modal?.addEventListener('click', (e) => {
      if (e.target === modal) {
        modal.hidden = true;
      }
    });

    document.querySelector('[data-esp-code-cancel]')?.addEventListener('click', () => {
      if (codeModal) {
        codeModal.hidden = true;
      }
      codeArmed = false;
    });
    document.querySelector('[data-esp-code-ok]')?.addEventListener('click', () => {
      codeArmed = true;
      if (codeModal) {
        codeModal.hidden = true;
      }
      saveForm(false);
    });
    codeModal?.addEventListener('click', (e) => {
      if (e.target === codeModal) {
        codeModal.hidden = true;
      }
    });

    const lower = (value) => String(value || '').toLowerCase();

    const runSearch = (query) => {
      const q = lower(query.trim());
      document.querySelectorAll('[data-esp-q]').forEach((el) => {
        const hay = el.getAttribute('data-esp-q') || '';
        el.classList.toggle('is-search-hidden', q !== '' && !hay.includes(q));
      });
      document.querySelectorAll('.esp-card').forEach((card) => {
        const fields = [...card.querySelectorAll('.esp-field')];
        if (!fields.length) {
          return;
        }
        const visible = fields.some((field) => !field.classList.contains('is-search-hidden') && !field.hidden);
        card.classList.toggle('is-search-hidden', q !== '' && !visible);
      });
      const adv = document.querySelector('details.esp-advanced');
      if (adv && q !== '') {
        adv.open = true;
      }

      document.querySelectorAll('[data-esp-nav]').forEach((item) => {
        const text = lower(item.textContent);
        item.classList.toggle('is-search-hidden', q !== '' && !text.includes(q));
      });

      if (!results) {
        return;
      }
      if (q === '') {
        results.hidden = true;
        results.innerHTML = '';
        return;
      }

      const hits = (espAdmin.panelIndex || [])
        .filter((item) => lower(`${item.label} ${item.hint} ${item.title} ${item.section} ${item.key || ''}`).includes(q))
        .slice(0, 8);

      if (!hits.length) {
        results.innerHTML = `<div class="esp-search-empty">${i18n.noResults || ''}</div>`;
        results.hidden = false;
        return;
      }

      results.innerHTML = hits
        .map((item) => {
          let href =
            item.href ||
            `${espAdmin.panelBase}${encodeURIComponent(item.slug)}${item.sec ? '&sec=' + encodeURIComponent(item.sec) : ''}`;
          if (item.key) {
            href += (href.includes('?') ? '&' : '?') + 'jump=' + encodeURIComponent(item.key);
          }
          return `<a href="${href}" data-esp-jump="${escapeHtml(item.key || '')}"><strong>${escapeHtml(item.label)}</strong><small>${escapeHtml(item.title)}${item.section ? ' · ' + escapeHtml(item.section) : ''}</small></a>`;
        })
        .join('');
      results.hidden = false;
    };

    search?.addEventListener('input', (e) => {
      runSearch(e.target.value || '');
    });

    results?.addEventListener('click', (e) => {
      const a = e.target instanceof Element ? e.target.closest('a[data-esp-jump]') : null;
      if (!a) {
        return;
      }
      const key = a.getAttribute('data-esp-jump') || '';
      const field = key ? document.querySelector(`[data-esp-key="${CSS.escape(key)}"]`) : null;
      if (field) {
        e.preventDefault();
        results.hidden = true;
        highlightField(field);
      }
    });

    document.addEventListener('click', (e) => {
      if (!(e.target instanceof Element)) {
        return;
      }
      if (!e.target.closest('.esp-panel__search-wrap') && results) {
        results.hidden = true;
      }
    });
  };

  const onReady = (fn) => {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  };

  onReady(() => {
    const run = (fn) => {
      try {
        fn();
      } catch (err) {
        /* keep other binders alive */
      }
    };
    run(bindPanel);
    run(bindMedia);
    run(bindFileUrl);
    run(bindGallery);
    run(bindRepeater);
    run(bindRelation);
    run(bindTerms);
    run(bindColor);
    run(bindCopy);
  });
})();
