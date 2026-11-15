/** Native public search and project filtering; zero jQuery. */
(() => {
	'use strict';
	const config = window.erfansanatCatalog;
	if (!config) return;
	const request = async (action, values, signal) => {
		const body = new URLSearchParams({ action, nonce: config.nonce, ...values });
		const response = await fetch(config.url, { method: 'POST', body, signal, credentials: 'same-origin' });
		if (!response.ok) throw new Error(config.error);
		const json = await response.json();
		if (!json.success) throw new Error(config.error);
		return json.data;
	};
	document.querySelectorAll('[data-es-live-search]').forEach(form => {
		const input = form.querySelector('input[type="search"]');
		const results = form.querySelector('[data-es-live-results]');
		let timer, controller;
		input.addEventListener('input', () => {
			clearTimeout(timer);
			controller?.abort();
			results.replaceChildren();
			results.hidden = true;
			if (input.value.trim().length < 2) return;
			timer = setTimeout(async () => {
				controller = new AbortController();
				try {
					const items = await request('erfansanat_live_search', { search: input.value.trim() }, controller.signal);
					items.forEach(item => {
						const link = document.createElement('a');
						link.href = item.url;
						link.textContent = item.title;
						results.append(link);
					});
					if (!items.length) results.textContent = config.empty;
					results.hidden = false;
				} catch (error) { if (error.name !== 'AbortError') { results.textContent = config.error; results.hidden = false; } }
			}, 300);
		});
		form.addEventListener('keydown', event => { if (event.key === 'Escape') results.hidden = true; });
		document.addEventListener('click', event => { if (!form.contains(event.target)) results.hidden = true; });
	});
	document.querySelectorAll('[data-es-catalog]').forEach(root => {
		const form = root.querySelector('[data-es-filters]');
		const target = root.querySelector('[data-es-catalog-results]');
		const status = root.querySelector('[data-es-status]');
		let controller;
		const load = async (page = 1) => {
			controller?.abort();
			controller = new AbortController();
			const active = controller;
			status.textContent = config.loading;
			target.setAttribute('aria-busy', 'true');
			try {
				const data = await request('erfansanat_catalog', { ...Object.fromEntries(new FormData(form)), type: root.dataset.esCatalog, page }, controller.signal);
				// Markup is server-rendered from escaped WordPress templates.
				target.innerHTML = data.html;
				const nav = document.createElement('nav');
				nav.className = 'es-pagination mt-8';
				[page - 1, page + 1].filter(number => number > 0 && number <= data.pages).forEach(number => {
					const button = document.createElement('button');
					button.type = 'button';
					button.textContent = String(number);
					button.addEventListener('click', () => load(number));
					nav.append(button);
				});
				target.append(nav);
				status.textContent = '';
			} catch (error) { if (error.name !== 'AbortError') status.textContent = config.error; }
			finally { if (!active.signal.aborted) target.removeAttribute('aria-busy'); }
		};
		form.addEventListener('submit', event => { event.preventDefault(); load(); });
	});
})();
