/**
 * Erfan Sanat Pro — DOM & networking toolkit.
 *
 * Zero dependencies, zero jQuery. Everything the theme's feature modules need:
 * selectors, events, focus management, scroll locking, fetch with nonce,
 * toasts and drawer/modal plumbing.
 */

/** Server data injected by wp_localize_script as `ErfanSanatData`. */
export const data = window.ErfanSanatData ?? {
	ajaxUrl: '',
	nonce: '',
	homeUrl: '/',
	shopUrl: '/',
	projectsUrl: '/',
	cartUrl: '',
	checkoutUrl: '',
	isWoo: false,
	isRtl: true,
	i18n: {},
};

/** Translated strings with defensive fallbacks. */
export const i18n = new Proxy(data.i18n ?? {}, {
	get(target, key) {
		return typeof key === 'string' && key in target ? target[key] : '';
	},
});

/* -------------------------------------------------------------------------- */
/* Selection & events                                                         */
/* -------------------------------------------------------------------------- */

/**
 * querySelector with optional scope.
 *
 * @param {string} selector CSS selector.
 * @param {ParentNode} [scope] Search root.
 * @returns {Element|null}
 */
export const $ = (selector, scope = document) => scope.querySelector(selector);

/**
 * querySelectorAll as a real array.
 *
 * @param {string} selector CSS selector.
 * @param {ParentNode} [scope] Search root.
 * @returns {Element[]}
 */
export const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

/**
 * Run a callback once the DOM is parsed.
 *
 * @param {() => void} callback
 */
export function ready(callback) {
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', callback, { once: true });
	} else {
		callback();
	}
}

/**
 * addEventListener with an options shortcut.
 *
 * @param {EventTarget} target
 * @param {string} type
 * @param {(event: Event) => void} handler
 * @param {AddEventListenerOptions|boolean} [options]
 * @returns {() => void} Unsubscribe function.
 */
export function on(target, type, handler, options) {
	target.addEventListener(type, handler, options);

	return () => target.removeEventListener(type, handler, options);
}

/**
 * Delegated event listener.
 *
 * @param {EventTarget} root
 * @param {string} type
 * @param {string} selector
 * @param {(event: Event, element: Element) => void} handler
 * @returns {() => void} Unsubscribe function.
 */
export function delegate(root, type, selector, handler) {
	return on(root, type, (event) => {
		const target = event.target instanceof Element ? event.target.closest(selector) : null;

		if (target && root.contains(target)) {
			handler(event, target);
		}
	});
}

/* -------------------------------------------------------------------------- */
/* Timing                                                                     */
/* -------------------------------------------------------------------------- */

/**
 * Trailing-edge debounce.
 *
 * @template {(...args: any[]) => void} F
 * @param {F} callback
 * @param {number} wait
 * @returns {(...args: Parameters<F>) => void}
 */
export function debounce(callback, wait = 250) {
	let timer = 0;

	return (...args) => {
		window.clearTimeout(timer);
		timer = window.setTimeout(() => callback(...args), wait);
	};
}

/**
 * requestAnimationFrame throttle.
 *
 * @template {(...args: any[]) => void} F
 * @param {F} callback
 * @returns {(...args: Parameters<F>) => void}
 */
export function rafThrottle(callback) {
	let scheduled = false;
	let lastArgs = [];

	return (...args) => {
		lastArgs = args;

		if (scheduled) {
			return;
		}

		scheduled = true;

		window.requestAnimationFrame(() => {
			scheduled = false;
			callback(...lastArgs);
		});
	};
}

/** Whether the visitor asked for reduced motion. */
export const prefersReducedMotion = () =>
	window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* -------------------------------------------------------------------------- */
/* Classes, attributes, focus & scroll                                        */
/* -------------------------------------------------------------------------- */

/**
 * Toggle a class and mirror it into aria state.
 *
 * @param {Element} element
 * @param {string} className
 * @param {boolean} state
 */
export function toggleClass(element, className, state) {
	element.classList.toggle(className, Boolean(state));
}

/**
 * Focus trap for drawers/modals — returns a teardown function.
 *
 * @param {HTMLElement} container
 * @returns {() => void}
 */
export function trapFocus(container) {
	const selector =
		'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])';

	const handleKeydown = (event) => {
		if (event.key !== 'Tab') {
			return;
		}

		const focusable = $$(selector, container).filter(
			(element) => element.offsetParent !== null || element === document.activeElement,
		);

		if (!focusable.length) {
			return;
		}

		const first = focusable[0];
		const last = focusable[focusable.length - 1];

		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	};

	document.addEventListener('keydown', handleKeydown);

	return () => document.removeEventListener('keydown', handleKeydown);
}

let scrollLockCount = 0;
let scrollLockOffset = 0;

/** Lock body scroll (reference-counted so nested overlays behave). */
export function lockScroll() {
	if (scrollLockCount === 0) {
		scrollLockOffset = window.scrollY;
		const gap = window.innerWidth - document.documentElement.clientWidth;

		document.body.style.position = 'fixed';
		document.body.style.insetInline = '0';
		document.body.style.top = `-${scrollLockOffset}px`;
		document.body.style.overflow = 'hidden';

		if (gap > 0) {
			document.body.style.paddingInlineEnd = `${gap}px`;
		}
	}

	scrollLockCount += 1;
}

/** Release the body scroll lock. */
export function unlockScroll() {
	scrollLockCount = Math.max(0, scrollLockCount - 1);

	if (scrollLockCount > 0) {
		return;
	}

	document.body.style.position = '';
	document.body.style.insetInline = '';
	document.body.style.top = '';
	document.body.style.overflow = '';
	document.body.style.paddingInlineEnd = '';
	window.scrollTo({ top: scrollLockOffset, behavior: 'instant' in window ? 'instant' : 'auto' });
}

/**
 * Keep keyboard focus visible when opening overlays.
 *
 * @param {HTMLElement} element
 * @param {boolean} [focusInside]
 */
export function setExpanded(element, expanded, { focusInside = false, returnFocusTo = null } = {}) {
	const trigger = element.querySelector('[data-toggle-trigger]') ?? null;

	element.classList.toggle('is-open', expanded);
	element.setAttribute('aria-hidden', expanded ? 'false' : 'true');

	if (trigger) {
		trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
	}

	document.querySelectorAll('[data-overlay-trigger]').forEach((node) => {
		if (returnFocusTo && node === returnFocusTo) {
			node.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		}
	});

	if (expanded) {
		lockScroll();

		if (focusInside) {
			const target = $('[data-autofocus]', element) ?? element;

			window.requestAnimationFrame(() => {
				if (target instanceof HTMLElement) {
					target.focus({ preventScroll: true });
				}
			});
		}
	} else {
		unlockScroll();
	}
}

/* -------------------------------------------------------------------------- */
/* Overlays: drawers, modals, backdrops                                       */
/* -------------------------------------------------------------------------- */

const overlayStack = [];

/**
 * Open an overlay element (`.erfan-drawer`, `[data-overlay]`, …).
 *
 * @param {HTMLElement} panel
 * @param {HTMLElement|null} [trigger]
 */
export function openOverlay(panel, trigger = null) {
	panel.dataset.overlayOpen = 'true';
	panel.classList.add('is-open');
	panel.removeAttribute('inert');
	panel.setAttribute('aria-hidden', 'false');

	const backdrop = document.getElementById(panel.dataset.overlayBackdrop ?? 'erfan-backdrop');

	if (backdrop) {
		backdrop.classList.add('is-open');
		backdrop.hidden = false;
	}

	lockScroll();

	overlayStack.push({ panel, trigger, releaseFocus: trapFocus(panel) });

	if (trigger) {
		trigger.setAttribute('aria-expanded', 'true');
	}

	const autofocus = $('[data-autofocus]', panel);

	window.requestAnimationFrame(() => {
		(autofocus ?? panel).focus?.({ preventScroll: true });
	});

	document.dispatchEvent(new CustomEvent('erfan:overlay-opened', { detail: { panel } }));
}

/**
 * Close the top-most (or a specific) overlay.
 *
 * @param {HTMLElement} [panel]
 */
export function closeOverlay(panel = null) {
	const index = panel ? overlayStack.findIndex((entry) => entry.panel === panel) : overlayStack.length - 1;

	if (index < 0) {
		return;
	}

	const [entry] = overlayStack.splice(index, 1);
	const { panel: target, trigger, releaseFocus } = entry;

	releaseFocus?.();

	target.classList.remove('is-open');
	target.dataset.overlayOpen = 'false';
	target.setAttribute('aria-hidden', 'true');

	const backdrop = document.getElementById(target.dataset.overlayBackdrop ?? 'erfan-backdrop');

	if (backdrop && !overlayStack.length) {
		backdrop.classList.remove('is-open');
		window.setTimeout(() => {
			backdrop.hidden = true;
		}, 300);
	}

	if (trigger) {
		trigger.setAttribute('aria-expanded', 'false');
		trigger.focus?.({ preventScroll: true });
	}

	unlockScroll();

	document.dispatchEvent(new CustomEvent('erfan:overlay-closed', { detail: { panel: target } }));
}

/** Wire `[data-overlay-open]` / `[data-overlay-close]` / backdrop / Escape globally. */
export function initOverlays() {
	delegate(document, 'click', '[data-overlay-open]', (event, element) => {
		event.preventDefault();

		const target = document.getElementById(element.dataset.overlayOpen ?? '');

		if (target) {
			openOverlay(target, element);
		}
	});

	delegate(document, 'click', '[data-overlay-close]', (event, element) => {
		event.preventDefault();

		const panel = element.closest('[data-overlay]');

		closeOverlay(panel instanceof HTMLElement ? panel : null);
	});

	delegate(document, 'click', '[data-overlay-backdrop]', () => {
		closeOverlay();
	});

	on(document, 'keydown', (event) => {
		if (event.key === 'Escape' && overlayStack.length) {
			event.preventDefault();
			closeOverlay();
		}
	});
}

/* -------------------------------------------------------------------------- */
/* Toasts                                                                     */
/* -------------------------------------------------------------------------- */

/**
 * Show a transient toast message.
 *
 * @param {string} message
 * @param {'success'|'error'|'info'} [type]
 * @param {number} [duration]
 */
export function toast(message, type = 'info', duration = 4200) {
	if (!message) {
		return;
	}

	let region = $('.erfan-toast');

	if (!region) {
		region = document.createElement('div');
		region.className = 'erfan-toast';
		region.setAttribute('role', 'status');
		region.setAttribute('aria-live', 'polite');
		document.body.append(region);
	}

	const icon = { success: 'check-circle', error: 'alert', info: 'info' }[type] ?? 'info';

	const node = document.createElement('div');
	node.className = `toast toast--${type}`;
	node.innerHTML = `${window.erfanIconMarkup?.(icon) ?? ''}<span></span>`;

	const label = node.querySelector('span');
	if (label) {
		label.textContent = message;
	}

	region.append(node);

	window.setTimeout(() => {
		node.style.transition = 'opacity .25s, transform .25s';
		node.style.opacity = '0';
		node.style.transform = 'translateY(.5rem)';

		window.setTimeout(() => node.remove(), 260);
	}, duration);
}

/* -------------------------------------------------------------------------- */
/* Networking                                                                 */
/* -------------------------------------------------------------------------- */

export class HttpError extends Error {
	constructor(message, status, payload) {
		super(message);
		this.name = 'HttpError';
		this.status = status;
		this.payload = payload;
	}
}

/**
 * POST to admin-ajax.php with the theme nonce.
 *
 * @param {string} action
 * @param {Record<string, any>|FormData} [payload]
 * @param {{ signal?: AbortSignal, method?: string }} [options]
 * @returns {Promise<any>} Parsed JSON payload (`data` when using wp_send_json_success).
 */
export async function post(action, payload = {}, { signal, method = 'POST' } = {}) {
	if (!data.ajaxUrl) {
		throw new HttpError(i18n.ajaxUnavailable ?? 'AJAX endpoint unavailable.', 0, null);
	}

	const body = payload instanceof FormData ? payload : new FormData();

	if (!(payload instanceof FormData)) {
		Object.entries(payload).forEach(([key, value]) => {
			if (Array.isArray(value)) {
				value.forEach((item) => body.append(`${key}[]`, item));
			} else if (value !== undefined && value !== null) {
				body.append(key, String(value));
			}
		});
	}

	body.set('action', action);
	body.set('nonce', data.nonce);

	const response = await fetch(data.ajaxUrl, {
		method,
		body,
		signal,
		credentials: 'same-origin',
		headers: { 'X-Requested-With': 'XMLHttpRequest' },
	});

	let parsed = null;

	try {
		parsed = await response.json();
	} catch {
		parsed = null;
	}

	if (!response.ok) {
		throw new HttpError(
			parsed?.data?.message ?? `Request failed (${response.status})`,
			response.status,
			parsed,
		);
	}

	if (parsed && parsed.success === false) {
		throw new HttpError(parsed.data?.message ?? i18n.genericError ?? 'Error', response.status, parsed);
	}

	return parsed?.data ?? parsed;
}

/**
 * Update the address bar without a reload (filters, tabs, pagination).
 *
 * @param {string} url Absolute or relative URL.
 * @param {'push'|'replace'} [mode]
 */
export function syncUrl(url, mode = 'push') {
	const target = new URL(url, window.location.href);

	if (target.href === window.location.href) {
		return;
	}

	window.history[mode === 'replace' ? 'replaceState' : 'pushState'](
		{ erfan: true },
		'',
		target.href,
	);
}

/**
 * Serialise a form into a plain object (repeatable keys become arrays).
 *
 * @param {HTMLFormElement} form
 * @returns {Record<string, string|string[]>}
 */
export function serializeForm(form) {
	const output = {};

	new FormData(form).forEach((value, key) => {
		const existing = output[key];

		if (existing === undefined) {
			output[key] = String(value);
		} else if (Array.isArray(existing)) {
			existing.push(String(value));
		} else {
			output[key] = [existing, String(value)];
		}
	});

	return output;
}

/**
 * Announce dynamic content changes to assistive tech.
 *
 * @param {Element} region
 * @param {string} message
 */
export function announce(region, message) {
	if (!region || !message) {
		return;
	}

	region.textContent = '';
	window.setTimeout(() => {
		region.textContent = message;
	}, 80);
}

/** Expose the API for inline handlers & other scripts. */
window.ErfanSanat = Object.assign(window.ErfanSanat ?? {}, {
	$,
	$$,
	on,
	delegate,
	post,
	toast,
	openOverlay,
	closeOverlay,
	get data() {
		return data;
	},
});
