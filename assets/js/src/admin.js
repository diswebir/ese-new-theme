/**
 * Admin bundle — repeaters, media pickers, tabbed meta boxes.
 *
 * Mirrors the JetEngine data shape exactly (`item-0`, `item-1`, …) so the
 * existing database stays readable by both worlds.
 */

import { $, $$, on, delegate, ready } from './lib/dom.js';

/** Persian digits for counters. */
function faNumber(value) {
	return String(value).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)] ?? digit);
}

/* ---------------------------------------------------------------------------
 * Repeaters
 * ------------------------------------------------------------------------ */

/** Re-index every row so the stored keys stay `item-0 … item-N`. */
function reindexRepeater(repeater) {
	const rows = $$('[data-repeater-row]', repeater);
	const name = repeater.dataset.name ?? '';
	const summaryField = repeater.dataset.summary ?? '';

	rows.forEach((row, index) => {
		row.dataset.index = String(index);
		row.querySelector('[data-repeater-index]')?.replaceChildren(document.createTextNode(faNumber(index + 1)));

		$$('input, textarea, select', row).forEach((field) => {
			if (!field.name) {
				return;
			}

			field.name = field.name.replace(
				new RegExp(`^${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\[[^\]]+\\]`),
				`${name}[item-${index}]`,
			);
		});

		const summary = $('[data-repeater-summary]', row);

		if (summary && summaryField) {
			const source = row.querySelector(`[name$="[${summaryField}]"]`);
			summary.textContent = source && source.value ? source.value : '';
		}
	});

	const count = rows.length;
	const min = Number(repeater.dataset.min ?? 0);
	const max = Number(repeater.dataset.max ?? 0);

	$$('[data-repeater-remove]', repeater).forEach((button) => {
		button.toggleAttribute('disabled', count <= min);
	});

	const add = $('[data-repeater-add]', repeater);

	if (add) {
		add.toggleAttribute('disabled', max > 0 && count >= max);
	}

	repeater.querySelector('[data-repeater-empty]')?.toggleAttribute('hidden', count > 0);
	repeater.dispatchEvent(new CustomEvent('erfan:repeater-changed', { detail: { count }, bubbles: true }));
}

/** Add one row from the template. */
function addRow(repeater) {
	const template = $('[data-repeater-template]', repeater);
	const rows = $('[data-repeater-rows]', repeater);
	const max = Number(repeater.dataset.max ?? 0);

	if (!template || !rows) {
		return;
	}

	if (max > 0 && $$('[data-repeater-row]', repeater).length >= max) {
		return;
	}

	const index = Number(repeater.dataset.nextIndex ?? rows.children.length);
	const fragment = template.content.cloneNode(true);
	const html = fragment.firstElementChild;

	if (!html) {
		return;
	}

	html.innerHTML = html.innerHTML.replace(/__INDEX__/g, String(index));

	rows.append(html);
	repeater.dataset.nextIndex = String(index + 1);
	reindexRepeater(repeater);
	html.querySelector('input, textarea, select')?.focus();

	repeater.dispatchEvent(new CustomEvent('erfan:repeater-added', { detail: { row: html }, bubbles: true }));
}

const ADMIN_TAB_STORAGE = 'erfan:admin-tab:';

/** Tabbed meta boxes (project / product screens). */
function initAdminTabs() {
	$$('[data-admin-tabs]').forEach((root) => {
		const triggers = $$('[data-admin-tab]', root);
		const panels = $$('[data-admin-panel]', root);

		if (!triggers.length || !panels.length) {
			return;
		}

		const storageKey = ADMIN_TAB_STORAGE + (root.dataset.adminTabs ?? '');
		let current = '';

		try {
			current = window.sessionStorage.getItem(storageKey) ?? '';
		} catch {
			current = '';
		}

		const activate = (key, persist = true) => {
			triggers.forEach((trigger) => {
				const selected = trigger.dataset.adminTab === key;
				trigger.setAttribute('aria-selected', selected ? 'true' : 'false');
				trigger.classList.toggle('is-active', selected);
			});

			panels.forEach((panel) => {
				panel.hidden = panel.dataset.adminPanel !== key;
			});

			if (persist) {
				try {
					window.sessionStorage.setItem(storageKey, key);
				} catch {
					/* storage unavailable — tabs still work. */
				}
			}
		};

		if (!current || !triggers.some((trigger) => trigger.dataset.adminTab === current)) {
			current = triggers[0]?.dataset.adminTab ?? '';
		}

		activate(current, false);

		delegate(root, 'click', '[data-admin-tab]', (event, trigger) => {
			event.preventDefault();
			activate(trigger.dataset.adminTab ?? '');
		});
	});
}

/** Keep the collapsed summary in sync with the first field of the row. */
function initRepeaterSummaries() {
	on(document, 'input', (event) => {
		const field = event.target;

		if (!(field instanceof HTMLElement) || !field.closest('[data-repeater-row]')) {
			return;
		}

		const row = field.closest('[data-repeater-row]');
		const repeater = field.closest('[data-repeater]');
		const summaryField = repeater?.dataset.summary ?? '';

		if (!row || !summaryField || !field.name?.endsWith(`[${summaryField}]`)) {
			return;
		}

		const summary = $('[data-repeater-summary]', row);

		if (summary) {
			summary.textContent = field.value;
		}
	});

	/* Mirror the first row into a hidden "primary" field when configured. */
	on(document, 'input', (event) => {
		const field = event.target;

		if (!(field instanceof HTMLElement) || !field.name) {
			return;
		}

		const repeater = field.closest('[data-repeater]');
		const primary = repeater?.dataset.repeaterPrimary;
		const target = repeater?.dataset.repeaterPrimaryInput;

		if (!repeater || !primary || !target || !field.name.endsWith(`[${primary}]`)) {
			return;
		}

		const first = $$('[data-repeater-row]', repeater)[0];

		if (!first) {
			return;
		}

		const source = first.querySelector(`[name$="[${primary}]"]`);
		const input = document.querySelector(target);

		if (source && input instanceof HTMLInputElement) {
			input.value = source.value;
			input.dispatchEvent(new Event('change', { bubbles: true }));
		}
	});
}

/** Drag & drop ordering with the row handle. */
function initRepeaterSorting() {
	let dragged = null;
	let container = null;

	on(document, 'dragstart', (event) => {
		const handle = event.target instanceof Element ? event.target.closest('[data-repeater-handle]') : null;

		if (!handle) {
			return;
		}

		dragged = handle.closest('[data-repeater-row]');
		container = dragged?.parentElement ?? null;

		if (!dragged) {
			return;
		}

		dragged.classList.add('is-dragging');
		event.dataTransfer.effectAllowed = 'move';
		event.dataTransfer.setData('text/plain', dragged.dataset.index ?? '0');
	});

	on(document, 'dragover', (event) => {
		if (!dragged || !container) {
			return;
		}

		event.preventDefault();

		const row = event.target instanceof Element ? event.target.closest('[data-repeater-row]') : null;

		if (!row || row === dragged || row.parentElement !== container) {
			return;
		}

		const rect = row.getBoundingClientRect();
		const after = event.clientY > rect.top + rect.height / 2;

		container.insertBefore(dragged, after ? row.nextElementSibling : row);
	});

	on(document, 'dragend', () => {
		if (!dragged) {
			return;
		}

		dragged.classList.remove('is-dragging');

		const repeater = dragged.closest('[data-repeater]');

		if (repeater) {
			reindexRepeater(repeater);
		}

		dragged = null;
		container = null;
	});
}

function initRepeaters() {
	$$('[data-repeater]').forEach((repeater) => {
		repeater.dataset.nextIndex = String($$('[data-repeater-row]', repeater).length);
		reindexRepeater(repeater);
	});

	on(document, 'click', (event) => {
		const button = event.target instanceof Element ? event.target.closest('[data-repeater-add], [data-repeater-remove]') : null;

		if (!button) {
			return;
		}

		event.preventDefault();

		const repeater = button.closest('[data-repeater]');

		if (!repeater) {
			return;
		}

		if (button.hasAttribute('data-repeater-add')) {
			addRow(repeater);

			return;
		}

		const row = button.closest('[data-repeater-row]');

		row?.remove();
		reindexRepeater(repeater);
	});

	delegate(document, 'click', '[data-repeater-toggle]', (event, button) => {
		event.preventDefault();

		const row = button.closest('[data-repeater-row]');
		const expanded = row.getAttribute('data-open') === 'true';

		row.setAttribute('data-open', expanded ? 'false' : 'true');
		button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
		button.textContent = expanded ? button.dataset.labelOpen ?? 'نمایش' : button.dataset.labelClose ?? 'بستن';
	});
}

/* ---------------------------------------------------------------------------
 * Media pickers
 * ------------------------------------------------------------------------ */

/** Build the hidden input name list of a picker (multi mode). */
/** Keep the hidden inputs of a picker in sync with its items. */
function syncPicker(picker) {
	reindexPicker(picker);
}

function reindexPicker(picker) {
	const mode = picker.dataset.mode ?? 'single';
	const items = $$('[data-media-item]', picker);
	const input = $('[data-media-input]', picker);
	const clear = $('[data-media-clear]', picker);
	const isFile = 'file' === mode;

	if (input instanceof HTMLInputElement) {
		const ids = items.map((item) => item.dataset.value ?? item.dataset.id ?? '').filter(Boolean);
		input.value = isFile ? (items[0]?.dataset.url ?? '') : ids.join(',');
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}

	if (clear) {
		clear.hidden = items.length === 0;
	}

	picker.querySelector('[data-media-empty]')?.toggleAttribute('hidden', items.length > 0);
	picker.classList.toggle('is-empty', items.length === 0);
}

/** Render one selected attachment (or file) as a removable item. */
function mediaItem(attachment, mode) {
	const isFile = 'file' === mode;
	const url = attachment.get('url') ?? '';
	const thumb = attachment.get('sizes')?.medium?.url ?? attachment.get('thumb')?.url ?? '';
	const title = attachment.get('title') ?? attachment.get('filename') ?? '';

	const item = document.createElement('div');
	item.className = 'erfan-media__item';
	item.dataset.mediaItem = '';
	item.dataset.id = String(attachment.get('id') ?? '');
	item.dataset.value = String(attachment.get('id') ?? '');
	item.dataset.url = String(url);

	item.innerHTML = `
		${isFile || !thumb ? '' : `<img src="${thumb}" alt="" class="erfan-media__thumb">`}
		<span class="erfan-media__name">${title}</span>
		<button type="button" class="erfan-media__remove" data-media-remove aria-label="حذف">&times;</button>
	`;

	return item;
}

function openMediaFrame(picker) {
	if (!window.wp || !window.wp.media) {
		/* No media modal (rare): fall back to a prompt so nothing breaks. */
		const value = window.prompt(picker.dataset.prompt ?? 'شناسهٔ فایل را وارد کنید');

		if (value) {
			const fake = new Map([['id', value], ['url', value], ['title', value]]);

			document.querySelector('[data-media-list]', picker)?.append(
				mediaItem(
					{ get: (key) => fake.get(key) },
					picker.dataset.mode ?? 'single',
				),
			);

			syncPicker(picker);
		}

		return;
	}

	const mode = picker.dataset.mode ?? 'single';
	const isFile = 'file' === mode;
	const frame = window.wp.media({
		title: picker.dataset.title ?? 'انتخاب فایل',
		button: { text: picker.dataset.button ?? 'انتخاب' },
		multiple: mode !== 'single',
		library: { type: (picker.dataset.type ?? 'image').split(',') },
	});

	frame.on('select', () => {
		const selection = frame.state().get('selection');
		const list = $('[data-media-list]', picker);

		if (!list) {
			return;
		}

		if (mode === 'single' || isFile) {
			list.replaceChildren();

			const attachment = selection.first();

			if (attachment) {
				list.append(mediaItem(attachment, isFile ? 'file' : 'single'));
			}
		} else {
			selection.forEach((attachment) => {
				const id = String(attachment.get('id') ?? '');

				if (id && !$(`[data-media-item][data-id="${id}"]`, picker)) {
					list.append(mediaItem(attachment, 'multi'));
				}
			});
		}

		syncPicker(picker);
	});

	frame.open();
}

function initMediaPickers() {
	$$('[data-media-picker]').forEach((picker) => reindexPicker(picker));

	on(document, 'click', (event) => {
		const select = event.target instanceof Element ? event.target.closest('[data-media-select]') : null;

		if (select) {
			event.preventDefault();
			openMediaFrame(select.closest('[data-media-picker]'));

			return;
		}

		const remove = event.target instanceof Element ? event.target.closest('[data-media-remove]') : null;

		if (remove) {
			event.preventDefault();

			const picker = remove.closest('[data-media-picker]');
			remove.closest('[data-media-item]')?.remove();

			if (picker) {
				syncPicker(picker);
			}

			return;
		}

		const clear = event.target instanceof Element ? event.target.closest('[data-media-clear]') : null;

		if (clear) {
			event.preventDefault();

			const picker = clear.closest('[data-media-picker]');
			$('[data-media-list]', picker)?.replaceChildren();

			if (picker) {
				syncPicker(picker);
			}
		}
	});

	/* Order control for galleries: move an item one step to the start. */
	delegate(document, 'click', '[data-media-move]', (event, button) => {
		event.preventDefault();

		const item = button.closest('[data-media-item]');
		const list = item?.parentElement;
		const direction = button.dataset.mediaMove ?? 'prev';

		if (!item || !list) {
			return;
		}

		if ('prev' === direction && item.previousElementSibling) {
			list.insertBefore(item, item.previousElementSibling);
		}

		if ('next' === direction && item.nextElementSibling) {
			list.insertBefore(item.nextElementSibling, item);
		}

		const picker = item.closest('[data-media-picker]');

		if (picker) {
			syncPicker(picker);
		}
	});
}

/* ---------------------------------------------------------------------------
 * Small niceties
 * ------------------------------------------------------------------------ */

/** Copy-to-clipboard buttons used on the dashboard/integrity screens. */
function initCopyButtons() {
	delegate(document, 'click', '[data-copy]', async (event, button) => {
		event.preventDefault();

		const text = button.dataset.copyText ?? $('[data-copy-target]')?.textContent ?? '';

		try {
			await navigator.clipboard.writeText(String(text).trim());
			button.classList.add('is-copied');

			window.setTimeout(() => button.classList.remove('is-copied'), 1600);
		} catch {
			/* Clipboard blocked — nothing to do. */
		}
	});
}

/** Live export helpers on the integrity screen. */
function initIntegrityTable() {
	delegate(document, 'click', '[data-integrity-filter]', (event, button) => {
		event.preventDefault();

		const key = button.dataset.integrityFilter ?? '';

		$$('[data-integrity-row]').forEach((row) => {
			row.hidden = key !== '' && row.dataset.integrityRow !== key;
		});

		$$('[data-integrity-filter]').forEach((node) => node.classList.toggle('is-active', node === button));
	});
}

/** Confirm destructive buttons (`data-confirm`). */
function initConfirmations() {
	delegate(document, 'click', '[data-confirm]', (event, button) => {
		if (!window.confirm(button.dataset.confirm ?? '')) {
			event.preventDefault();
		}
	});
}

function boot() {
	initRepeaters();
	initRepeaterSummaries();
	initRepeaterSorting();
	initAdminTabs();
	initMediaPickers();
	initCopyButtons();
	initIntegrityTable();
	initConfirmations();
}

ready(boot);

export { reindexRepeater, addRow, syncPicker };
