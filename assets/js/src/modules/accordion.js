/**
 * Accordions & FAQ lists.
 *
 * Markup contract:
 *   <div data-accordion="single|multi" data-accordion-open-first>
 *     <button data-accordion-trigger aria-expanded="false" aria-controls="id">
 *     <div data-accordion-panel id="id" data-open="false">
 */

import { $$, delegate, on, prefersReducedMotion } from '../lib/dom.js';

export function initAccordions() {
	$$('[data-accordion]').forEach((root) => {
		const mode = root.dataset.accordion ?? 'multi';
		const triggers = $$('[data-accordion-trigger]', root);

		if (!triggers.length) {
			return;
		}

		const setOpen = (trigger, open) => {
			const panelId = trigger.getAttribute('aria-controls');
			const panel = panelId ? document.getElementById(panelId) : null;

			trigger.setAttribute('aria-expanded', open ? 'true' : 'false');

			if (panel) {
				panel.dataset.open = open ? 'true' : 'false';
				panel.hidden = false;
				panel.style.transition = prefersReducedMotion() ? 'none' : '';
			}
		};

		/** Open only the requested item (single mode). */
		const collapseOthers = (current) => {
			if (mode !== 'single') {
				return;
			}

			triggers.forEach((trigger) => {
				if (trigger !== current) {
					setOpen(trigger, false);
				}
			});
		};

		delegate(root, 'click', '[data-accordion-trigger]', (event, trigger) => {
			event.preventDefault();

			const open = trigger.getAttribute('aria-expanded') === 'true';

			if (!open) {
				collapseOthers(trigger);
			}

			setOpen(trigger, !open);

			const panelId = trigger.getAttribute('aria-controls');

			if (open && panelId) {
				void document.getElementById(panelId);
			}
		});

		/* Keyboard: arrow keys move between headers ---------------------- */
		on(root, 'keydown', (event) => {
			const trigger = event.target instanceof Element ? event.target.closest('[data-accordion-trigger]') : null;

			if (!trigger || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
				return;
			}

			event.preventDefault();

			const index = triggers.indexOf(trigger);

			const map = {
				ArrowDown: (index + 1) % triggers.length,
				ArrowUp: (index - 1 + triggers.length) % triggers.length,
				Home: 0,
				End: triggers.length - 1,
			};

			triggers[map[event.key]].focus();
		});

		/* Initial state -------------------------------------------------- */
		triggers.forEach((trigger) => {
			const panelId = trigger.getAttribute('aria-controls');
			const panel = panelId ? document.getElementById(panelId) : null;

			setOpen(trigger, trigger.getAttribute('aria-expanded') === 'true' || panel?.dataset.open === 'true');
		});

		if (root.hasAttribute('data-accordion-open-first')) {
			setOpen(triggers[0], true);
		}
	});

	/* Handle `#hash` deep links to an FAQ answer ------------------------ */
	if (window.location.hash) {
		const target = document.querySelector(window.location.hash);

		if (target instanceof HTMLElement && !target.getAttribute('aria-expanded')) {
			const container = target.closest('[data-accordion]');

			if (container) {
				const parentPanel = target.closest('[data-accordion-panel]');

				if (parentPanel) {
					const trigger = container.querySelector(
						`[aria-controls="${parentPanel.id}"]`,
					);
					trigger?.click();
				}
			}
		}
	}
}
