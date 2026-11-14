/**
 * ARIA tabs — native replacement for JetTabs.
 *
 * Features: full keyboard support, deep-linking (`#tab-id`), optional lazy
 * loading of remote panel content, and an event the rest of the theme can use
 * to re-initialise sliders inside a newly revealed panel.
 */

import { $, $$, on, delegate, post, i18n } from '../lib/dom.js';

export function initTabs() {
	$$('[data-tabs]').forEach((root) => {
		const triggers = $$('[data-tab-trigger]', root);
		const panels = $$('[data-tab-panel]', root);

		if (!triggers.length || !panels.length) {
			return;
		}

		const activate = (id, { focus = false, scroll = false } = {}) => {
			triggers.forEach((trigger) => {
				const selected = trigger.dataset.tabTrigger === id;
				trigger.setAttribute('aria-selected', selected ? 'true' : 'false');
				trigger.setAttribute('tabindex', selected ? '0' : '-1');

				if (selected && focus) {
					trigger.focus({ preventScroll: !scroll });
				}
			});

			panels.forEach((panel) => {
				const selected = panel.dataset.tabPanel === id;
				panel.hidden = !selected;
				panel.classList.toggle('is-active', selected);

				if (selected) {
					loadPanel(panel);
					document.dispatchEvent(
						new CustomEvent('erfan:tab-activated', { detail: { panel, id } }),
					);
				}
			});
		};

		/** Lazily fetch panel content once (progressive enhancement). */
		const loadPanel = async (panel) => {
			const url = panel.dataset.tabUrl;

			if (!url || panel.dataset.loaded === 'true') {
				return;
			}

			panel.dataset.loaded = 'true';
			panel.setAttribute('aria-busy', 'true');

			try {
				const payload = await post('erfan_tab_content', { url, id: panel.dataset.tabPanel ?? '' });
				panel.innerHTML = payload?.html ?? panel.innerHTML;
			} catch (error) {
				panel.innerHTML = `<p class="text-red-600">${error?.message ?? i18n.genericError ?? ''}</p>`;
			} finally {
				panel.removeAttribute('aria-busy');
			}
		};

		/* Click ---------------------------------------------------------- */
		delegate(root, 'click', '[data-tab-trigger]', (event, trigger) => {
			event.preventDefault();

			const id = trigger.dataset.tabTrigger ?? '';

			activate(id);

			if (id) {
				window.history.replaceState({ erfan: true }, '', `#tab-${id}`);
			}
		});

		/* Keyboard ------------------------------------------------------- */
		on(root, 'keydown', (event) => {
			const trigger = event.target instanceof Element ? event.target.closest('[data-tab-trigger]') : null;

			if (!trigger) {
				return;
			}

			const index = triggers.indexOf(trigger);
			const isRtl = document.documentElement.dir === 'rtl';
			const forward = event.key === (isRtl ? 'ArrowLeft' : 'ArrowRight');
			const backward = event.key === (isRtl ? 'ArrowRight' : 'ArrowLeft');

			if (forward || backward) {
				event.preventDefault();
				const next = forward ? (index + 1) % triggers.length : (index - 1 + triggers.length) % triggers.length;
				activate(triggers[next].dataset.tabTrigger ?? '', { focus: true, scroll: true });
			}

			if (event.key === 'Home') {
				event.preventDefault();
				activate(triggers[0].dataset.tabTrigger ?? '', { focus: true, scroll: true });
			}

			if (event.key === 'End') {
				event.preventDefault();
				activate(triggers[triggers.length - 1].dataset.tabTrigger ?? '', { focus: true, scroll: true });
			}
		});

		/* Initial state: hash > aria-selected > first --------------------- */
		const hash = window.location.hash.replace('#tab-', '');
		const preselected = triggers.find((trigger) => trigger.getAttribute('aria-selected') === 'true');
		const initialId =
			(hash && triggers.some((trigger) => trigger.dataset.tabTrigger === hash) ? hash : '') ||
			preselected?.dataset.tabTrigger ||
			triggers[0].dataset.tabTrigger ||
			'';

		if (initialId) {
			activate(initialId, { scroll: false });
		}

		on(window, 'hashchange', () => {
			const next = window.location.hash.replace('#tab-', '');

			if (next && triggers.some((trigger) => trigger.dataset.tabTrigger === next)) {
				activate(next);
			}
		});

		/* Re-init sliders when a panel becomes visible -------------------- */
		on(document, 'erfan:tab-activated', (event) => {
			window.ErfanSanat?.refreshSliders?.(event.detail?.panel ?? document);
		});
	});
}
