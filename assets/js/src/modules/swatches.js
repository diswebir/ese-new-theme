/**
 * Variation swatches — native replacement for the Variation Swatches plugin.
 *
 * Strategy: WooCommerce remains the source of truth for price/stock/validity.
 * We (a) render visual swatches that drive the real `<select>` elements,
 * (b) compute per-value availability from the `data-product_variations` JSON
 *     that WooCommerce already prints, and (c) keep everything in sync through
 *     native `change` events — no jQuery dependency in our own code.
 */

import { $, $$, on, delegate } from '../lib/dom.js';

/** Parse WooCommerce's variation payload, tolerating malformed data. */
function readVariations(form) {
	const raw = form.dataset.productVariations;

	if (!raw) {
		return [];
	}

	try {
		const parsed = JSON.parse(raw);

		return Array.isArray(parsed) ? parsed : [];
	} catch {
		return [];
	}
}

/** Current value of every attribute select in the form. */
function readSelection(form) {
	const selection = {};

	$$('select[name^="attribute_"]', form).forEach((select) => {
		if (select.value) {
			selection[select.name] = select.value;
		}
	});

	return selection;
}

/** Does at least one variation match the selection (optionally ignoring one key)? */
function matches(variations, selection, ignoreKey = null) {
	const keys = Object.keys(selection).filter((key) => key !== ignoreKey);

	if (!keys.length) {
		return variations.length > 0;
	}

	return variations.some((variation) =>
		keys.every((key) => {
			const attributes = variation.attributes ?? {};
			const value = attributes[key];

			/* `any` means the variation accepts anything for that attribute. */
			return value === selection[key] || value === '' || typeof value === 'undefined';
		}),
	);
}

export function initSwatches() {
	$$('.variations_form[data-product_variations]').forEach((form) => {
		const groups = $$('[data-swatches]', form);

		if (!groups.length) {
			return;
		}

		const variations = readVariations(form);

		if (!variations.length) {
			return;
		}

		/** Reflect select values onto swatch buttons. */
		const syncSelection = () => {
			groups.forEach((group) => {
				const select = form.querySelector(`select[name="${group.dataset.swatches}"]`);
				const value = select?.value ?? '';

				$$('[data-swatch]', group).forEach((swatch) => {
					const selected = swatch.dataset.value === value;
					swatch.dataset.selected = selected ? 'true' : 'false';
					swatch.setAttribute('aria-pressed', selected ? 'true' : 'false');
				});
			});
		};

		/** Grey out combinations that do not exist. */
		const syncAvailability = () => {
			const selection = readSelection(form);

			groups.forEach((group) => {
				const name = group.dataset.swatches ?? '';

				$$('[data-swatch]', group).forEach((swatch) => {
					const value = swatch.dataset.value ?? '';
					const active = selection[name] === value;

					const available =
						active ||
						matches(variations, { ...selection, [name]: value }, null) ||
						matches(variations, { ...selection, [name]: value }, name);

					swatch.dataset.disabled = available ? 'false' : 'true';
					swatch.setAttribute('aria-disabled', available ? 'false' : 'true');
					swatch.toggleAttribute('disabled', !available && swatch instanceof HTMLButtonElement);
				});
			});
		};

		delegate(form, 'click', '[data-swatch]', (event, swatch) => {
			event.preventDefault();

			if (swatch.dataset.disabled === 'true' && swatch.dataset.selected !== 'true') {
				window.ErfanSanat?.toast?.(form.dataset.unavailableMessage ?? '', 'info', 2600);
				return;
			}

			const name = swatch.dataset.attribute ?? swatch.closest('[data-swatches]')?.dataset.swatches ?? '';
			const value = swatch.dataset.value ?? '';
			const select = form.querySelector(`select[name="${name}"]`);

			if (!(select instanceof HTMLSelectElement)) {
				return;
			}

			/* Toggle off when clicking the already-selected value. */
			select.value = select.value === value ? '' : value;

			/* Native `change` keeps WooCommerce's own JS in sync. */
			select.dispatchEvent(new Event('change', { bubbles: true }));

			syncSelection();
			syncAvailability();
		});

		/* Mirror Woo's own changes (reset link, keyboard use of the select). */
		on(form, 'change', (event) => {
			const target = event.target;

			if (target instanceof HTMLSelectElement && target.name.startsWith('attribute_')) {
				syncSelection();
				syncAvailability();
			}
		});

		delegate(form, 'click', '.reset_variations', () => {
			window.setTimeout(() => {
				syncSelection();
				syncAvailability();
			}, 0);
		});

		/* Keyboard support on the swatch list ------------------------------ */
		on(form, 'keydown', (event) => {
			const swatch = event.target instanceof Element ? event.target.closest('[data-swatch]') : null;

			if (!swatch || !['ArrowDown', 'ArrowUp', 'ArrowRight', 'ArrowLeft'].includes(event.key)) {
				return;
			}

			const list = $$('[data-swatch]', swatch.closest('[data-swatches]'));
			const index = list.indexOf(swatch);
			const nextIndex =
				event.key === 'ArrowDown' || event.key === 'ArrowRight'
					? (index + 1) % list.length
					: (index - 1 + list.length) % list.length;

			event.preventDefault();
			list[nextIndex]?.focus();
		});

		syncSelection();
		syncAvailability();
	});
}
