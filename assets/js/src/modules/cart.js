/**
 * AJAX cart — add to cart, mini-cart drawer, line updates.
 *
 * Talks to the theme's own `erfan_*` endpoints, which wrap WooCommerce cart
 * APIs and return ready-to-inject fragments. No jQuery, no page reloads.
 */

import {
	$, $$, on, delegate, post, openOverlay, closeOverlay, toast, serializeForm, i18n,
} from '../lib/dom.js';

/** Apply the fragments returned by the server. */
function applyFragments(fragments = {}) {
	Object.entries(fragments).forEach(([selector, html]) => {
		if (!html) {
			return;
		}

		let targets = [];

		try {
			targets = $$(selector);
		} catch {
			return;
		}

		if (!targets.length) {
			return;
		}

		const template = document.createElement('template');
		template.innerHTML = html;

		targets.forEach((target) => {
			const replacement = target.querySelector('[data-fragment-root]') ?? template.content.cloneNode(true);

			if (target.querySelector('[data-fragment-root]')) {
				target.replaceChildren(...replacement.childNodes);
			} else {
				target.replaceChildren(template.content.cloneNode(true));
			}
		});
	});

	document.dispatchEvent(new CustomEvent('erfan:cart-updated', { detail: { fragments } }));
}

/** Show the mini-cart drawer after a successful add. */
function openMiniCart() {
	const drawer = $('#erfan-mini-cart');

	if (drawer) {
		openOverlay(drawer);
	}
}

/** Loading state for a button. */
function setBusy(button, busy) {
	if (!(button instanceof HTMLElement)) {
		return;
	}

	button.setAttribute('aria-busy', busy ? 'true' : 'false');
	button.classList.toggle('is-loading', busy);
	button.toggleAttribute('disabled', busy);

	const label = button.dataset.label ?? button.textContent?.trim() ?? '';

	if (label) {
		button.dataset.label = label;
	}
}

export function initCart() {
	/* Add to cart from loop cards ------------------------------------- */
	delegate(document, 'click', '[data-add-to-cart]', async (event, button) => {
		event.preventDefault();

		const productId = button.dataset.productId;
		const quantity = button.dataset.quantity ?? 1;

		if (!productId) {
			return;
		}

		setBusy(button, true);

		try {
			const result = await post('erfan_add_to_cart', { product_id: productId, quantity });

			applyFragments(result?.fragments);
			toast(result?.message ?? i18n.addedToCart ?? '', 'success');

			if (result?.openDrawer) {
				openMiniCart();
			}
		} catch (error) {
			toast(error?.message ?? i18n.genericError ?? '', 'error');
		} finally {
			setBusy(button, false);
		}
	});

	/* Single product form (simple + variable) ------------------------- */
	$$('form.cart').forEach((form) => {
		if (form.dataset.cartEnhanced === 'true') {
			return;
		}

		form.dataset.cartEnhanced = 'true';

		on(form, 'submit', async (event) => {
			const isVariationForm = form.classList.contains('variations_form');

			/* Variable products without a full selection: let Woo handle it. */
			if (isVariationForm) {
				const variationField = form.querySelector('input[name="variation_id"]');
				const missing = $$('select[name^="attribute_"]', form).some((select) => !select.value);

				if (missing || !variationField || variationField.value === '' || variationField.value === '0') {
					return;
				}
			}

			event.preventDefault();

			const submit = form.querySelector('[type="submit"]');
			const payload = serializeForm(form);

			setBusy(submit, true);

			try {
				const result = await post('erfan_add_to_cart', {
					product_id: payload.product_id ?? payload.add_to_cart ?? '',
					variation_id: payload.variation_id ?? 0,
					quantity: payload.quantity ?? 1,
					variation: Object.fromEntries(
						Object.entries(payload).filter(([key]) => key.startsWith('attribute_')),
					),
				});

				applyFragments(result?.fragments);
				toast(result?.message ?? i18n.addedToCart ?? '', 'success');

				if (result?.openDrawer) {
					openMiniCart();
				}
			} catch (error) {
				toast(error?.message ?? i18n.genericError ?? '', 'error');
			} finally {
				setBusy(submit, false);
			}
		});
	});

	/* Remove a line from the mini-cart --------------------------------- */
	delegate(document, 'click', '[data-remove-cart-item]', async (event, button) => {
		event.preventDefault();

		const key = button.dataset.cartItemKey;

		if (!key) {
			return;
		}

		setBusy(button, true);

		try {
			const result = await post('erfan_remove_cart_item', { cart_item_key: key });

			applyFragments(result?.fragments);
			toast(result?.message ?? i18n.removedFromCart ?? '', 'info');
		} catch (error) {
			toast(error?.message ?? i18n.genericError ?? '', 'error');
		} finally {
			setBusy(button, false);
		}
	});

	/* Quantity change inside the mini-cart ---------------------------- */
	let quantityTimer = 0;

	delegate(document, 'change', '[data-cart-item-qty]', (event, input) => {
		const key = input.dataset.cartItemKey;
		const value = input.value;

		if (!key) {
			return;
		}

		window.clearTimeout(quantityTimer);

		quantityTimer = window.setTimeout(async () => {
			try {
				const result = await post('erfan_update_cart_item', {
					cart_item_key: key,
					quantity: value,
				});

				applyFragments(result?.fragments);
			} catch (error) {
				toast(error?.message ?? i18n.genericError ?? '', 'error');
			}
		}, 500);

		void event;
	});

	/* Close the drawer when the cart becomes empty --------------------- */
	on(document, 'erfan:cart-updated', () => {
		const drawer = $('#erfan-mini-cart');

		if (drawer && !drawer.querySelector('[data-cart-line]')) {
			closeOverlay(drawer);
		}
	});
}
