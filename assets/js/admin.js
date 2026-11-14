(() => {
  'use strict';

  const config = window.ErfanSanatAdmin || {};
  const messages = config.messages || {};
  const query = (selector, root = document) => root.querySelector(selector);
  const queryAll = (selector, root = document) => Array.from(root.querySelectorAll(selector));

  const safeIdList = (value) => {
    const found = new Set();
    String(value || '')
      .split(',')
      .map((part) => Number.parseInt(part.trim(), 10))
      .filter((id) => Number.isInteger(id) && id > 0)
      .forEach((id) => found.add(id));
    return Array.from(found);
  };

  const attachmentUrl = (attachment, size = 'medium') => {
    if (!attachment) return '';
    return attachment.sizes?.[size]?.url || attachment.sizes?.thumbnail?.url || attachment.url || '';
  };

  const updateMediaPreview = (field, attachment) => {
    const input = query('[data-media-input]', field);
    const preview = query('[data-media-preview]', field);
    const removeButton = query('[data-media-remove]', field);
    if (!input || !preview || !removeButton) return;

    const kind = field.dataset.mediaKind === 'file' ? 'file' : 'image';
    const store = field.dataset.mediaStore === 'url' ? 'url' : 'id';
    const url = attachmentUrl(attachment, 'medium');
    const value = store === 'url' ? (attachment.url || url) : String(attachment.id || '');

    input.value = value;
    preview.replaceChildren();

    if (kind === 'image' && url) {
      const image = document.createElement('img');
      image.src = url;
      image.alt = '';
      image.loading = 'lazy';
      preview.append(image);
    } else if (url) {
      const link = document.createElement('a');
      link.href = attachment.url || url;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = attachment.filename || attachment.title || messages.chooseFile || 'مشاهده فایل';
      preview.append(link);
    } else if (value) {
      const text = document.createElement('span');
      text.className = 'es-media-value';
      text.textContent = value;
      preview.append(text);
    }

    removeButton.hidden = !value;
  };

  const setupMediaFields = () => {
    queryAll('[data-es-media-field]').forEach((field) => {
      const input = query('[data-media-input]', field);
      const uploadButton = query('[data-media-upload]', field);
      const removeButton = query('[data-media-remove]', field);
      if (!input || !uploadButton) return;

      uploadButton.addEventListener('click', (event) => {
        event.preventDefault();
        if (!window.wp?.media) return;

        const kind = field.dataset.mediaKind === 'file' ? 'file' : 'image';
        const mediaOptions = {
          title: kind === 'image'
            ? (messages.chooseImage || 'انتخاب تصویر')
            : (messages.chooseFile || 'انتخاب فایل'),
          button: { text: kind === 'image' ? (messages.chooseImage || 'انتخاب تصویر') : (messages.chooseFile || 'انتخاب فایل') },
          multiple: false,
        };
        if (kind === 'image') mediaOptions.library = { type: 'image' };

        const frame = window.wp.media(mediaOptions);
        frame.on('open', () => {
          const selection = frame.state().get('selection');
          selection.reset();
          const currentId = Number.parseInt(input.value, 10);
          if (Number.isInteger(currentId) && currentId > 0) {
            const current = window.wp.media.attachment(currentId);
            selection.add(current);
            if (typeof current.fetch === 'function') current.fetch();
          }
        });
        frame.on('select', () => {
          const selected = frame.state().get('selection').first();
          if (selected) updateMediaPreview(field, selected.toJSON());
        });
        frame.open();
      });

      removeButton?.addEventListener('click', (event) => {
        event.preventDefault();
        input.value = '';
        query('[data-media-preview]', field)?.replaceChildren();
        removeButton.hidden = true;
      });
    });
  };

  const renderGallery = (preview, input, attachments) => {
    const unique = new Map();
    attachments.forEach((attachment) => {
      const id = Number.parseInt(attachment.id, 10);
      if (Number.isInteger(id) && id > 0) unique.set(id, attachment);
    });

    input.value = Array.from(unique.keys()).join(',');
    preview.replaceChildren();

    unique.forEach((attachment, id) => {
      const url = attachmentUrl(attachment, 'thumbnail');
      if (!url) return;

      const item = document.createElement('div');
      item.className = 'es-gallery-item';
      item.dataset.galleryItem = '';
      item.dataset.attachmentId = String(id);

      const image = document.createElement('img');
      image.src = url;
      image.alt = attachment.alt || '';
      image.loading = 'lazy';

      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'button-link-delete';
      remove.dataset.galleryRemove = '';
      remove.setAttribute('aria-label', 'حذف تصویر از گالری');
      remove.textContent = '×';

      item.append(image, remove);
      preview.append(item);
    });
  };

  const setupGalleryFields = () => {
    queryAll('[data-es-gallery-field]').forEach((field) => {
      const input = query('[data-gallery-input]', field);
      const preview = query('[data-gallery-preview]', field);
      const uploadButton = query('[data-gallery-upload]', field);
      if (!input || !preview || !uploadButton) return;

      uploadButton.addEventListener('click', (event) => {
        event.preventDefault();
        if (!window.wp?.media) return;

        const frame = window.wp.media({
          title: messages.chooseImage || 'انتخاب تصاویر گالری',
          button: { text: 'استفاده از تصاویر انتخاب‌شده' },
          library: { type: 'image' },
          multiple: true,
        });

        frame.on('open', () => {
          const selection = frame.state().get('selection');
          selection.reset();
          safeIdList(input.value).forEach((id) => {
            const attachment = window.wp.media.attachment(id);
            selection.add(attachment);
            if (typeof attachment.fetch === 'function') attachment.fetch();
          });
        });
        frame.on('select', () => {
          const selection = frame.state().get('selection').toJSON();
          renderGallery(preview, input, selection);
        });
        frame.open();
      });

      preview.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-gallery-remove]');
        if (!remove) return;
        event.preventDefault();
        const item = remove.closest('[data-gallery-item]');
        if (!item) return;
        const removedId = Number.parseInt(item.dataset.attachmentId, 10);
        const remaining = safeIdList(input.value).filter((id) => id !== removedId);
        input.value = remaining.join(',');
        item.remove();
      });
    });
  };

  const toSlug = (value) => String(value || '').toLowerCase().replace(/[^a-z0-9_-]/g, '-').replace(/_+/g, '-');

  const reindexRepeater = (repeater) => {
    const metaKey = repeater.dataset.metaKey || '';
    const rows = query('[data-repeater-rows]', repeater);
    if (!rows) return;

    queryAll('[data-repeater-row]', rows).forEach((row, index) => {
      const itemKey = `item-${index}`;
      const rowTitle = query('[data-repeater-row-title]', row);
      const number = new Intl.NumberFormat(document.documentElement.lang || 'fa-IR').format(index + 1);
      row.dataset.itemKey = itemKey;
      if (rowTitle) rowTitle.textContent = `${repeater.dataset.rowLabel || 'ردیف'} ${number}`;

      queryAll('[data-repeater-field]', row).forEach((field) => {
        const fieldKey = field.dataset.repeaterField || '';
        const fieldId = `es-field-${toSlug(metaKey)}-${itemKey}-${toSlug(fieldKey)}`;
        field.name = `${metaKey}[${itemKey}][${fieldKey}]`;
        field.id = fieldId;
        field.disabled = false;
        const label = field.closest('.es-repeater-subfield')?.querySelector('label');
        if (label) label.htmlFor = fieldId;
      });
    });
  };

  const setupRepeaters = () => {
    queryAll('[data-es-repeater]').forEach((repeater) => {
      const rows = query('[data-repeater-rows]', repeater);
      const template = query('template[data-repeater-template]', repeater);
      const addButton = query('[data-repeater-add]', repeater);
      if (!rows || !template || !addButton) return;

      reindexRepeater(repeater);
      addButton.addEventListener('click', (event) => {
        event.preventDefault();
        const fragment = template.content.cloneNode(true);
        const newRow = query('[data-repeater-row]', fragment);
        if (!newRow) return;
        queryAll('[data-repeater-field]', newRow).forEach((field) => {
          field.disabled = false;
          field.value = '';
        });
        rows.append(fragment);
        reindexRepeater(repeater);
        query('[data-repeater-field]', rows.lastElementChild)?.focus();
      });

      repeater.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-repeater-remove]');
        if (!removeButton || !repeater.contains(removeButton)) return;
        event.preventDefault();
        removeButton.closest('[data-repeater-row]')?.remove();
        reindexRepeater(repeater);
      });
    });
  };

  const isRelationshipSelected = (selected, id) => queryAll('[data-relationship-chip]', selected)
    .some((chip) => chip.dataset.itemId === String(id));

  const addRelationshipChip = (control, item) => {
    const selected = query('[data-relationship-selected]', control);
    const metaKey = control.dataset.metaKey || '';
    const id = Number.parseInt(item.id, 10);
    if (!selected || !Number.isInteger(id) || id < 1 || isRelationshipSelected(selected, id)) return;

    const chip = document.createElement('span');
    chip.className = 'es-relationship-chip';
    chip.dataset.relationshipChip = '';
    chip.dataset.itemId = String(id);

    const label = document.createElement('span');
    label.className = 'es-relationship-chip-label';
    label.textContent = String(item.label || `#${id}`);

    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = `${metaKey}[]`;
    hidden.value = String(id);

    const remove = document.createElement('button');
    remove.className = 'es-relationship-remove';
    remove.type = 'button';
    remove.dataset.relationshipRemove = '';
    remove.setAttribute('aria-label', `${messages.remove || 'حذف'} ${label.textContent}`);
    remove.textContent = '×';

    chip.append(label, hidden, remove);
    selected.append(chip);
  };

  const renderRelationshipResults = (control, items) => {
    const results = query('[data-relationship-results]', control);
    const status = query('[data-relationship-status]', control);
    const selected = query('[data-relationship-selected]', control);
    if (!results || !status || !selected) return;

    results.replaceChildren();
    if (!items.length) {
      results.hidden = true;
      status.textContent = messages.noResults || 'موردی پیدا نشد.';
      return;
    }

    items.forEach((item) => {
      const id = Number.parseInt(item.id, 10);
      if (!Number.isInteger(id) || id < 1) return;
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'es-relationship-option';
      button.dataset.relationshipOption = '';
      button.dataset.itemId = String(id);
      button.dataset.itemLabel = String(item.label || `#${id}`);
      button.setAttribute('role', 'option');
      button.setAttribute('aria-selected', isRelationshipSelected(selected, id) ? 'true' : 'false');
      button.textContent = button.dataset.itemLabel;
      results.append(button);
    });

    results.hidden = results.childElementCount === 0;
    status.textContent = results.hidden ? (messages.noResults || 'موردی پیدا نشد.') : '';
  };

  const searchRelationships = (control, term, requestNumber) => {
    const results = query('[data-relationship-results]', control);
    const status = query('[data-relationship-status]', control);
    if (!results || !status) return;

    const body = new URLSearchParams({
      action: 'es_relationship_search',
      nonce: config.nonce || '',
      type: control.dataset.objectType || '',
      q: term,
    });
    status.textContent = messages.loading || 'در حال جستجو…';
    results.hidden = true;

    fetch(config.ajaxUrl || window.ajaxurl || '', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
    })
      .then((response) => {
        if (!response.ok) throw new Error('Relationship search request failed');
        return response.json();
      })
      .then((response) => {
        if (requestNumber !== control._esRelationshipRequest) return;
        if (!response?.success || !Array.isArray(response.data)) throw new Error('Unexpected response');
        renderRelationshipResults(control, response.data);
      })
      .catch((error) => {
        if (error.name === 'AbortError' || requestNumber !== control._esRelationshipRequest) return;
        results.hidden = true;
        status.textContent = messages.loadError || 'جستجو انجام نشد؛ دوباره تلاش کنید.';
      });
  };

  const setupRelationshipFields = () => {
    queryAll('[data-es-relationship]').forEach((control) => {
      const input = query('[data-relationship-search]', control);
      const results = query('[data-relationship-results]', control);
      const status = query('[data-relationship-status]', control);
      if (!input || !results || !status) return;

      let timer = 0;
      input.addEventListener('input', () => {
        window.clearTimeout(timer);
        const term = input.value.trim();
        control._esRelationshipRequest = (control._esRelationshipRequest || 0) + 1;
        const requestNumber = control._esRelationshipRequest;

        if (term.length < 2) {
          results.replaceChildren();
          results.hidden = true;
          status.textContent = 'برای جستجو حداقل دو حرف وارد کنید…';
          return;
        }

        timer = window.setTimeout(() => searchRelationships(control, term, requestNumber), 250);
      });

      control.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-relationship-remove]');
        if (removeButton && control.contains(removeButton)) {
          event.preventDefault();
          removeButton.closest('[data-relationship-chip]')?.remove();
          const term = input.value.trim();
          if (term.length >= 2) {
            control._esRelationshipRequest = (control._esRelationshipRequest || 0) + 1;
            searchRelationships(control, term, control._esRelationshipRequest);
          }
          return;
        }

        const option = event.target.closest('[data-relationship-option]');
        if (!option || !control.contains(option)) return;
        event.preventDefault();
        addRelationshipChip(control, { id: option.dataset.itemId, label: option.dataset.itemLabel });
        input.value = '';
        results.replaceChildren();
        results.hidden = true;
        status.textContent = 'برای انتخاب چند مورد جستجو کنید؛ موارد انتخاب‌شده حفظ می‌شوند.';
      });

      input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
          results.hidden = true;
          return;
        }
        if (event.key === 'ArrowDown' && !results.hidden) {
          event.preventDefault();
          query('button[data-relationship-option]', results)?.focus();
        }
      });

      results.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
          results.hidden = true;
          input.focus();
        }
      });
    });

    document.addEventListener('click', (event) => {
      queryAll('[data-es-relationship]').forEach((control) => {
        if (!control.contains(event.target)) {
          const results = query('[data-relationship-results]', control);
          if (results) results.hidden = true;
        }
      });
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    setupMediaFields();
    setupGalleryFields();
    setupRepeaters();
    setupRelationshipFields();
  });
})();
