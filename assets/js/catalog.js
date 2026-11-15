/** Race-safe public search and catalogue filtering, without jQuery. */
(() => {
	'use strict';
	const config = window.erfansanatCatalog;
	if (!config) return;
	const request = async (action, values, signal) => {
		const response = await fetch(config.url, { method: 'POST', body: new URLSearchParams({ action, nonce: config.nonce, ...values }), signal, credentials: 'same-origin' });
		if (!response.ok) throw new Error(config.error);
		const json = await response.json();
		if (!json.success) throw new Error(config.error);
		return json.data;
	};
	document.querySelectorAll('[data-es-live-search]').forEach(form => {
		const input = form.querySelector('input[type="search"]');
		const results = form.querySelector('[data-es-live-results]');
		if (!input || !results) return;
		let timer, controller, generation = 0;
		const dismiss = () => { generation++; clearTimeout(timer); controller?.abort(); results.hidden = true; input.removeAttribute('aria-busy'); };
		input.addEventListener('input', () => {
			dismiss(); results.replaceChildren();
			const value = input.value.trim();
			if ([...value].length < 2) return;
			const current = generation;
			timer = setTimeout(async () => {
				controller = new AbortController();
				input.setAttribute('aria-busy', 'true');
				try {
					const items = await request('erfansanat_live_search', { search: value }, controller.signal);
					if (generation !== current) return;
					results.replaceChildren();
					items.forEach(item => {
						const url = new URL(item.url, location.href);
						if (!['http:', 'https:'].includes(url.protocol)) return;
						const link = document.createElement('a'); link.href = url.href; link.textContent = item.title; results.append(link);
					});
					if (!results.childElementCount) results.textContent = config.empty;
					results.hidden = false;
				} catch (error) { if (error.name !== 'AbortError' && generation === current) { results.textContent = config.error; results.hidden = false; } }
				finally { if (generation === current) input.removeAttribute('aria-busy'); }
			}, 300);
		});
		form.addEventListener('keydown', event => {
			if (event.key === 'Escape') { dismiss(); input.focus(); }
			if (results.hidden || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
			const links = [...results.querySelectorAll('a')]; if (!links.length) return;
			event.preventDefault(); const index = links.indexOf(document.activeElement);
			links[(index + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length].focus();
		});
		form.addEventListener('submit', dismiss);
		document.addEventListener('click', event => { if (!form.contains(event.target)) dismiss(); });
	});
	document.querySelectorAll('[data-es-catalog]').forEach(root => {
		const form = root.querySelector('[data-es-filters]');
		const target = root.querySelector('[data-es-catalog-results]');
		const status = root.querySelector('[data-es-status]');
		if (!form || !target || !status) return;
		let controller, generation = 0, timer;
		const load = async (page = 1, focus = false) => {
			clearTimeout(timer); controller?.abort(); controller = new AbortController();
			const current = ++generation;
			const values = Object.fromEntries(new FormData(form));
			status.textContent = config.loading; target.setAttribute('aria-busy', 'true');
			try {
				const data = await request('erfansanat_catalog', { ...values, type: root.dataset.esCatalog, page }, controller.signal);
				if (current !== generation) return;
				// This HTML is rendered by escaped WordPress templates on our own endpoint.
				target.innerHTML = data.html;
				const nav = document.createElement('nav'); nav.className = 'es-pagination mt-8';
				[[page - 1, config.previous], [page + 1, config.next]].filter(([number]) => number > 0 && number <= data.pages).forEach(([number, label]) => {
					const button = document.createElement('button'); button.type = 'button'; button.textContent = label || String(number);
					button.addEventListener('click', () => load(number, true)); nav.append(button);
				});
				target.append(nav);
				status.textContent = Number.isFinite(data.total) ? `${config.found || ''} ${new Intl.NumberFormat('fa-IR').format(data.total)}` : '';
				const url = new URL(form.action || location.href); url.search = new URLSearchParams(values).toString();
				if (page > 1) url.searchParams.set('paged', page);
				if (url.origin === location.origin) history.replaceState(null, '', url);
				if (focus) { status.tabIndex = -1; status.focus(); }
			} catch (error) { if (error.name !== 'AbortError' && current === generation) status.textContent = config.error; }
			finally { if (current === generation) target.removeAttribute('aria-busy'); }
		};
		form.addEventListener('submit', event => { event.preventDefault(); load(); });
		form.addEventListener('change', () => load());
		form.querySelectorAll('input[type="search"], input[type="number"]').forEach(input => input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(), 400); }));
	});
})();
