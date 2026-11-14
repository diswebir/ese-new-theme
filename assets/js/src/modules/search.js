/**
 * Live search overlay — native replacement for JetSearch.
 *
 * Debounced AJAX suggestions grouped by post type, keyboard navigation,
 * recent-search persistence and screen-reader announcements.
 */

import { $, $$, on, delegate, post, debounce, openOverlay, closeOverlay, i18n, data } from '../lib/dom.js';

const RECENT_KEY = 'erfan:recent-searches';
const MAX_RECENT = 5;

/** Read recently searched terms from localStorage (best-effort). */
function readRecent() {
	try {
		const raw = window.localStorage.getItem(RECENT_KEY);
		const parsed = raw ? JSON.parse(raw) : [];

		return Array.isArray(parsed) ? parsed.filter((item) => typeof item === 'string') : [];
	} catch {
		return [];
	}
}

/** Persist a search term. */
function remember(term) {
	const clean = term.trim();

	if (clean.length < 2) {
		return;
	}

	try {
		const next = [clean, ...readRecent().filter((item) => item !== clean)].slice(0, MAX_RECENT);
		window.localStorage.setItem(RECENT_KEY, JSON.stringify(next));
	} catch {
		/* Storage disabled (private mode) — silently ignore. */
	}
}

/** Render a group of results as HTML. */
function renderItems(items) {
	return items
		.map(
			(item) => `
			<a class="search-result" href="${item.url}" role="option" data-result>
				<span class="search-result__thumb">
					${item.thumb ? `<img src="${item.thumb}" alt="" width="52" height="52" loading="lazy" decoding="async">` : ''}
				</span>
				<span class="min-w-0 flex-1">
					<span class="search-result__title">${item.title}</span>
					${item.meta ? `<span class="search-result__meta">${item.meta}</span>` : ''}
				</span>
			</a>`,
		)
		.join('');
}

export function initSearch() {
	const overlay = $('#erfan-search');

	if (!overlay) {
		return;
	}

	const form = $('[data-live-search-form]', overlay);
	const input = $('[data-live-search-input]', overlay);
	const results = $('[data-live-search-results]', overlay);
	const status = $('[data-live-search-status]', overlay);
	const allLink = $('[data-live-search-all]', overlay);

	if (!form || !input || !results) {
		return;
	}

	let controller = null;
	let activeIndex = -1;

	/* Open/close ------------------------------------------------------- */
	$$('[data-search-open]').forEach((trigger) => {
		on(trigger, 'click', (event) => {
			event.preventDefault();
			openOverlay(overlay, trigger);

			window.requestAnimationFrame(() => {
				input.value = '';
				input.focus({ preventScroll: true });
				renderDefault();
			});
		});
	});

	$$('[data-search-close]', overlay).forEach((button) => {
		on(button, 'click', (event) => {
			event.preventDefault();
			closeOverlay(overlay);
		});
	});

	/* ⌘K / Ctrl+K / "/" shortcut --------------------------------------- */
	on(document, 'keydown', (event) => {
		const target = event.target;
		const typing =
			target instanceof HTMLElement &&
			(['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName) || target.isContentEditable);

		if (typing) {
			return;
		}

		const isShortcut = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k';

		if (isShortcut || event.key === '/') {
			event.preventDefault();
			openOverlay(overlay);
			input.focus({ preventScroll: true });
		}
	});

	/** Popular terms + recent searches, shown before the first keystroke. */
	function renderDefault() {
		const recent = readRecent();
		const popular = (data.popularSearches ?? []).slice(0, 8);

		if (!recent.length && !popular.length) {
			results.innerHTML = '';
			updateAllLink('');
			return;
		}

		const blocks = [];

		if (recent.length) {
			blocks.push(`
				<div class="erfan-search__group">
					<p class="erfan-search__group-title">${i18n.recentSearches ?? ''}</p>
					<div class="flex flex-wrap gap-2">
						${recent
							.map(
								(term) =>
									`<button type="button" class="chip" data-suggest="${term.replace(/"/g, '&quot;')}">${term}</button>`,
							)
							.join('')}
					</div>
				</div>`);
		}

		if (popular.length) {
			blocks.push(`
				<div class="erfan-search__group">
					<p class="erfan-search__group-title">${i18n.popularSearches ?? ''}</p>
					<div class="flex flex-wrap gap-2">
						${popular
							.map(
								(term) =>
									`<button type="button" class="chip" data-suggest="${term.replace(/"/g, '&quot;')}">${term}</button>`,
							)
							.join('')}
					</div>
				</div>`);
		}

		results.innerHTML = blocks.join('');
		updateAllLink('');
		activeIndex = -1;
	}

	/** Update the "see all results" link target. */
	function updateAllLink(term) {
		if (!allLink) {
			return;
		}

		const base = allLink.dataset.searchAll || data.homeUrl;

		allLink.href = term ? `${base}?s=${encodeURIComponent(term)}` : base;
		allLink.hidden = !term;
	}

	/** Fetch suggestions for the current query. */
	const search = debounce(async (term) => {
		controller?.abort();
		controller = new AbortController();

		if (term.length < 2) {
			renderDefault();
			return;
		}

		results.setAttribute('aria-busy', 'true');

		try {
			const payload = await post(
				'erfan_live_search',
				{ term },
				{ signal: controller.signal },
			);

			const groups = Array.isArray(payload?.groups) ? payload.groups : [];

			if (!groups.length) {
				results.innerHTML = `<p class="erfan-search__empty">${i18n.noResults ?? ''}</p>`;
				if (status) {
					status.textContent = i18n.noResults ?? '';
				}
			} else {
				results.innerHTML = groups
					.map(
						(group) => `
						<div class="erfan-search__group">
							<p class="erfan-search__group-title">${group.title}</p>
							<div role="listbox" aria-label="${group.title}">
								${renderItems(group.items)}
							</div>
						</div>`,
					)
					.join('');

				if (status) {
					status.textContent = (payload?.countText ?? '').toString();
				}
			}

			activeIndex = -1;
			updateAllLink(term);
		} catch (error) {
			if (error?.name !== 'AbortError') {
				results.innerHTML = `<p class="erfan-search__empty">${i18n.genericError ?? ''}</p>`;
			}
		} finally {
			results.removeAttribute('aria-busy');
		}
	}, 260);

	on(input, 'input', () => search(input.value));

	on(form, 'submit', (event) => {
		event.preventDefault();

		const term = input.value.trim();

		if (term) {
			remember(term);
			window.location.href = `${data.homeUrl}?s=${encodeURIComponent(term)}`;
		}
	});

	/* Suggestion chips ------------------------------------------------- */
	delegate(results, 'click', '[data-suggest]', (event, chip) => {
		event.preventDefault();
		input.value = chip.dataset.suggest ?? '';
		input.focus({ preventScroll: true });
		search(input.value);
	});

	/* Keyboard navigation within results ------------------------------- */
	on(input, 'keydown', (event) => {
		const items = $$('[data-result]', results);

		if (!items.length) {
			return;
		}

		if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
			event.preventDefault();
			activeIndex = event.key === 'ArrowDown' ? (activeIndex + 1) % items.length : (activeIndex - 1 + items.length) % items.length;
			items.forEach((item, index) => item.classList.toggle('bg-surface-muted', index === activeIndex));
			items[activeIndex].scrollIntoView({ block: 'nearest' });
		}

		if (event.key === 'Enter' && activeIndex >= 0) {
			event.preventDefault();
			items[activeIndex].click();
		}
	});

	delegate(results, 'click', '[data-result]', () => remember(input.value));

	on(document, 'erfan:overlay-closed', (event) => {
		if (event.detail?.panel === overlay) {
			controller?.abort();
			input.value = '';
			results.innerHTML = '';
		}
	});
}
