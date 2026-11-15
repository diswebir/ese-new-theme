/**
 * Quantity steppers — native replacement for the WPC Product Quantity plugin.
 *
 * Markup contract:
 *   <div class="qty" data-qty data-min="1" data-max="12" data-step="1">
 *     <button data-qty-dec>  <input data-qty-input>  <button data-qty-inc>
 *
 * On cart/checkout pages the step changes are pushed to WooCommerce so totals
 * update without the visitor hunting for the "update cart" button.
 */

import { $$, on, delegate } from '../lib/dom.js';

/** Convert Persian/Arabic digits back to Latin for numeric parsing. */
function toLatin(value) {
	return String(value).replace(/[۰-۹]/g, (digit) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
		.replace(/[٠-٩]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)));
}

/** Clamp + step one quantity widget. */
function step(container, direction) {
	const input = container.querySelector('[data-qty-input]');

	if (!(input instanceof HTMLInputElement)) {
		return;
	}

	const min = Number(input.min || container.dataset.min || 1);
	const max = Number(input.max || container.dataset.max || 0);
	const stepSize = Number(input.step || container.dataset.step || 1);
	const current = Number(toLatin(input.value) || min);

	let next = current + direction * stepSize;

	next = Math.max(min, next);

	if (max > 0) {
		next = Math.min(max, next);
	}

	input.value = String(next);
	input.dispatchEvent(new Event('change', { bubbles: true }));

	/* WooCommerce cart quantity: auto-apply after a short pause. */
	const form = container.closest('form');

	if (form && (form.classList.contains('woocommerce-cart-form') || form.dataset.autoUpdate === 'true')) {
		window.clearTimeout(container.updateTimer);
		container.updateTimer = window.setTimeout(() => {
			form.querySelector('button[name="update_cart"]')?.removeAttribute('disabled');
			form.requestSubmit?.();
		}, 700);
	}
}

export function initQuantity() {
	/* Hide the browser-native number spinners on Woo inputs we replaced. */
	$$('.qty').forEach((container) => {
		const input = container.querySelector('[data-qty-input]');

		if (!(input instanceof HTMLInputElement)) {
			return;
		}

		/* Progressive enhancement: if JS is enabled the widget is interactive. */
		input.setAttribute('inputmode', 'numeric');
		input.setAttribute('autocomplete', 'off');
		input.setAttribute('role', 'spinbutton');

		const sync = () => {
			const value = Number(toLatin(input.value) || 0);
			const min = Number(input.min || 1);
			const max = Number(input.max || 0);

			container.querySelector('[data-qty-dec]')?.toggleAttribute('disabled', value <= min);
			container.querySelector('[data-qty-inc]')?.toggleAttribute('disabled', max > 0 && value >= max);
		};

		sync();
		on(input, 'change', sync);
		on(input, 'blur', () => {
			const min = Number(input.min || 1);
			const max = Number(input.max || 0);
			const value = Number(toLatin(input.value) || min);
			input.value = String(Math.min(Math.max(value, min), max > 0 ? max : Number.POSITIVE_INFINITY));
			sync();
		});
	});

	delegate(document, 'click', '[data-qty-dec]', (event, button) => {
		event.preventDefault();
		step(button.closest('[data-qty]'), -1);
	});

	delegate(document, 'click', '[data-qty-inc]', (event, button) => {
		event.preventDefault();
		step(button.closest('[data-qty]'), 1);
	});
}
