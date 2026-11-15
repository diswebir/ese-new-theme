/**
 * Archive filters — native replacement for JetSmartFilters.
 *
 * Works for both the `projects` archive (project_type / city) and WooCommerce
 * product archives (product_cat / usage_countr / price / stock). Results are
 * swapped through admin-ajax, the URL stays shareable, and the whole thing
 * degrades to a plain server-rendered GET form without JS.
 */

import {
	$, $$, on, delegate, post, debounce, announce, syncUrl, i18n,
} from '../lib/dom.js';

/** Build the request payload from the current form state. */
function collect(form, paged = 1) {
	const payload = { paged, context: form.dataset.context ?? 'projects' };

	new FormData(form).forEach((value, key) => {
		const stringValue = String(value).trim();

		if (stringValue === '') {
			return;
		}

		if (key in payload && key !== 'paged') {
			payload[key] = [].concat(payload[key], stringValue);
		} else {
			payload[key] = stringValue;
		}
	});

	if (form.dataset.baseUrl) {
		payload.baseUrl = form.dataset.baseUrl;
	}

	return payload;
}

/** Serialise the payload into a shareable query string. */
function toQuery(payload, form) {
	const params = new URLSearchParams();
	const multi = ['project_type', 'city', 'product_cat', 'usage_countr', 'tag', 'pa_color', 'pa_material', 's'];

	Object.entries(payload).forEach(([key, value]) => {
		if (key === 'paged' && Number(value) <= 1) {
			return;
		}

		if (key === 'context' || key === 'baseUrl') {
			return;
		}

		[].concat(value).forEach((item) => {
			if (String(item).trim() !== '') {
				params.append(multi.includes(key) ? `${key}[]` : key, String(item));
			}
		});
	});

	if (form.dataset.baseUrl) {
		const url = new URL(form.dataset.baseUrl, window.location.origin);
		params.forEach((value, key) => url.searchParams.append(key, value));

		return url.toString();
	}

	return `${window.location.pathname}?${params.toString()}`;
}

export function initFilters() {
	const roots = $$('[data-filter-root]');

	if (!roots.length) {
		return;
	}

	roots.forEach((root) => {
		const form = $('[data-filter-form]', root) ?? $('[data-filter-form]');
		const results = $('[data-results]', root);

		if (!form || !results) {
			return;
		}

		const status = $('[data-results-status]', root);
		const countLabel = $('[data-results-count]', root);
		const activeFilters = $('[data-active-filters]', root);
		const loadMore = $('[data-load-more]', root);
		const pagination = $('[data-results-pagination]', root);
		const submitButtons = $$('[data-filter-submit]', root);

		let page = Number(loadMore?.dataset.paged ?? 1);
		let request = null;
		let pending = false;

		/* View mode persistence (grid / list) -------------------------- */
		const grid = $('[data-results-grid]', results);
		const viewButtons = $$('[data-view-toggle] [data-view]', root);

		if (grid && viewButtons.length) {
			let stored = 'grid';

			try {
				stored = window.localStorage.getItem('erfan:view') ?? 'grid';
			} catch {
				stored = 'grid';
			}

			const apply = (mode) => {
				grid.dataset.view = mode;
				grid.classList.toggle('is-list', mode === 'list');
				viewButtons.forEach((button) =>
					button.setAttribute('aria-pressed', button.dataset.view === mode ? 'true' : 'false'),
				);
			};

			apply(stored);

			viewButtons.forEach((button) =>
				on(button, 'click', () => {
					const mode = button.dataset.view ?? 'grid';
					apply(mode);

					try {
						window.localStorage.setItem('erfan:view', mode);
					} catch {
						/* ignore */
					}
				}),
			);
		}

		/** Replace result markup. */
		const render = (payload, { append = false, pushUrl = true } = {}) => {
			const html = payload?.html ?? '';

			if (append) {
				const parser = new DOMParser();
				const doc = parser.parseFromString(html, 'text/html');
				const incoming = doc.querySelector('[data-results-grid]') ?? doc.body;

				grid?.insertAdjacentHTML('beforeend', incoming.innerHTML);
			} else {
				results.innerHTML = html;
			}

			page = Number(payload?.paged ?? page);

			if (countLabel) {
				countLabel.textContent = payload?.countText ?? '';
			}

			const nextLoadMore = $('[data-load-more]', results);

			if (nextLoadMore) {
				nextLoadMore.dataset.paged = String(page);
				nextLoadMore.hidden = !payload?.hasMore;
				nextLoadMore.disabled = false;
				nextLoadMore.textContent = nextLoadMore.dataset.label ?? nextLoadMore.textContent;
			}

			void pagination;

			if (status) {
				announce(status, payload?.countText ?? i18n.resultsUpdated ?? '');
			}

			document.dispatchEvent(new CustomEvent('erfan:results-updated', { detail: { root, payload } }));

			if (pushUrl) {
				syncUrl(toQuery(collect(form, payload?.paged ?? 1), form));
			}
		};

		/** Perform one AJAX round-trip. */
		const fetchResults = async ({ append = false, payload = null, pushUrl = true } = {}) => {
			if (pending) {
				return;
			}

			pending = true;
			showBusy(true);

			try {
				const response = await post('erfan_filter', payload ?? collect(form, page));

				if (!append) {
					page = 1;
				}

				render(response, { append, pushUrl });
			} catch (error) {
				if (error?.name !== 'AbortError') {
					window.ErfanSanat?.toast?.(error?.message ?? i18n.genericError ?? '', 'error');
				}
			} finally {
				pending = false;
				showBusy(false);
			}
		};

		/** Busy state for the results panel. */
		const showBusy = (busy) => {
			const panel = $('[data-results-panel]', root) ?? results;
			panel.setAttribute('aria-busy', busy ? 'true' : 'false');
			submitButtons.forEach((button) => {
				button.disabled = busy;
				button.classList.toggle('is-loading', busy);
			});
		};

		const apply = debounce(() => {
			page = 1;
			fetchResults({ pushUrl: true });
		}, 280);

		/* Mobile panel toggle ------------------------------------------ */
		const panelToggle = $('[data-filters-toggle]', root);

		if (panelToggle && form) {
			on(panelToggle, 'click', () => {
				const open = form.classList.toggle('is-open');
				panelToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		}

		/* Live reactions to filter changes ------------------------------ */
		delegate(root, 'change', 'input[type="checkbox"], input[type="radio"], select, input[type="range"]', () => apply());
		delegate(root, 'click', '[data-filter-chip]', (event, chip) => {
			event.preventDefault();
			chip.setAttribute('aria-pressed', chip.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
			apply();
		});

		const numberInputs = $$('input[type="number"]', form);
		numberInputs.forEach((input) => on(input, 'change', () => apply()));

		on(form, 'submit', (event) => {
			event.preventDefault();
			apply();
		});

		/* Reset -------------------------------------------------------- */
		delegate(root, 'click', '[data-filter-reset]', (event) => {
			event.preventDefault();
			form.reset();
			$$('input[type="hidden"]', form).forEach((input) => {
				if (input.name && !['context', 'baseUrl'].includes(input.name)) {
					input.value = '';
				}
			});
			page = 1;
			fetchResults({ pushUrl: true });
		});

		/* Remove one active filter chip -------------------------------- */
		delegate(root, 'click', '[data-remove-filter]', (event, button) => {
			event.preventDefault();

			const name = button.dataset.filterName;
			const value = button.dataset.filterValue;

			if (!name) {
				return;
			}

			if (name === 'price') {
				$$('[name="min_price"], [name="max_price"]', form).forEach((input) => {
					input.value = '';
				});
			} else if (name === 'purchase') {
				$$('[name="purchase"]', form).forEach((input) => {
					input.checked = input.value === 'all';
				});
			} else {
				$$(`[name="${name}${name.endsWith('[]') ? '' : '[]'}"], [name="${name}"]`, form).forEach((input) => {
					if (input instanceof HTMLInputElement && ['checkbox', 'radio'].includes(input.type)) {
						if (input.value === value || value === undefined) {
							input.checked = false;
						}
					} else if (input instanceof HTMLInputElement || input instanceof HTMLSelectElement) {
						input.value = '';
					}
				});
			}

			page = 1;
			fetchResults({ pushUrl: true });
		});

		/* Load more / infinite scroll ---------------------------------- */
		if (loadMore) {
			on(loadMore, 'click', async (event) => {
				event.preventDefault();

				const nextPage = page + 1;
				loadMore.disabled = true;

				await fetchResults({
					append: true,
					payload: collect(form, nextPage),
					pushUrl: false,
				});
			});
		}

		/* Browser navigation ------------------------------------------ */
		on(window, 'popstate', () => {
			const params = new URLSearchParams(window.location.search);

			$$('input, select', form).forEach((input) => {
				if (!(input instanceof HTMLInputElement || input instanceof HTMLSelectElement)) {
					return;
				}

				if (!input.name || input.name === 'context') {
					return;
				}

				if (input instanceof HTMLInputElement && ['checkbox', 'radio'].includes(input.type)) {
					input.checked = params.getAll(input.name).includes(input.value) ||
						params.getAll(`${input.name}[]`).includes(input.value);
				} else {
					input.value = params.get(input.name) ?? '';
				}
			});

			page = 1;
			fetchResults({ pushUrl: false });
		});

		void activeFilters;

		/* Restore paging from the URL on first load --------------------- */
		const initialPage = Number(new URLSearchParams(window.location.search).get('paged') ?? 1);

		if (loadMore && initialPage > 1) {
			page = initialPage;
		}
	});
}
