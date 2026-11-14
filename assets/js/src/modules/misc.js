/**
 * Supporting behaviours: reveal-on-scroll, back-to-top, copy buttons,
 * lazy map embeds, sticky add-to-cart, drawer swipes, external links.
 */

import { $, $$, on, delegate, toast, debounce, i18n } from '../lib/dom.js';

/** Mark the document as JS-capable (progressive enhancement hooks in CSS). */
export function markJsReady() {
	document.documentElement.classList.remove('no-js');
	document.documentElement.classList.add('js');
}

/** Reveal sections as they enter the viewport. */
function initReveal() {
	const nodes = $$('[data-reveal]');

	if (!nodes.length) {
		return;
	}

	if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		nodes.forEach((node) => node.classList.add('is-visible'));
		return;
	}

	const observer = new IntersectionObserver(
		(entries) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-visible');
					observer.unobserve(entry.target);
				}
			});
		},
		{ rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
	);

	nodes.forEach((node) => observer.observe(node));
}

/** Floating "back to top" button. */
function initBackToTop() {
	const button = $('[data-back-to-top]');

	if (!button) {
		return;
	}

	const toggle = () => button.classList.toggle('is-visible', window.scrollY > 600);

	on(window, 'scroll', toggle, { passive: true });
	toggle();

	on(button, 'click', () => {
		window.scrollTo({
			top: 0,
			behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
		});
	});
}

/** Copy-to-clipboard buttons. */
function initCopyButtons() {
	delegate(document, 'click', '[data-copy]', async (event, button) => {
		event.preventDefault();

		const text = button.dataset.copy ?? '';

		if (!text) {
			return;
		}

		try {
			await navigator.clipboard.writeText(text);
			toast(button.dataset.copiedLabel ?? i18n.copied ?? '', 'success', 2200);
		} catch {
			/* Fallback for non-secure contexts. */
			const helper = document.createElement('textarea');
			helper.value = text;
			helper.setAttribute('readonly', '');
			helper.style.position = 'fixed';
			helper.style.opacity = '0';
			document.body.append(helper);
			helper.select();

			try {
				document.execCommand('copy');
				toast(button.dataset.copiedLabel ?? i18n.copied ?? '', 'success', 2200);
			} catch {
				toast(i18n.copyFailed ?? i18n.genericError ?? '', 'error');
			}

			helper.remove();
		}
	});
}

/** Load map iframes only after the visitor asks (privacy + performance). */
function initMapFacades() {
	delegate(document, 'click', '[data-map-facade]', (event, facade) => {
		event.preventDefault();

		const src = facade.dataset.mapSrc ?? '';
		const title = facade.dataset.mapTitle ?? '';

		if (!src) {
			return;
		}

		const iframe = document.createElement('iframe');
		iframe.src = src;
		iframe.title = title;
		iframe.loading = 'lazy';
		iframe.referrerPolicy = 'no-referrer-when-downgrade';
		iframe.setAttribute('allowfullscreen', 'true');
		iframe.style.inlineSize = '100%';
		iframe.style.blockSize = '100%';
		iframe.style.border = '0';

		facade.replaceWith(iframe);
	});
}

/** Sticky add-to-cart bar on product pages. */
function initStickyAtc() {
	const bar = $('[data-sticky-atc]');

	if (!bar) {
		return;
	}

	const anchor = $('[data-atc-anchor]') ?? $('form.cart');

	if (!anchor || !('IntersectionObserver' in window)) {
		return;
	}

	const observer = new IntersectionObserver(
		([entry]) => {
			const visible = !entry.isIntersecting && entry.boundingClientRect.top < 0;
			bar.classList.toggle('is-visible', visible);
			bar.setAttribute('aria-hidden', visible ? 'false' : 'true');
		},
		{ rootMargin: '-120px 0px 0px 0px' },
	);

	observer.observe(anchor);

	on(bar, 'click', (event) => {
		const target = event.target instanceof Element ? event.target.closest('[data-sticky-atc-action]') : null;

		if (target) {
			event.preventDefault();
			anchor.scrollIntoView({ behavior: 'smooth', block: 'center' });
			window.setTimeout(() => {
				anchor.querySelector('button[type="submit"], .single_add_to_cart_button')?.focus();
			}, 500);
		}
	});
}

/** Swipe-to-close for drawers on touch devices. */
function initDrawerSwipe() {
	$$('[data-overlay]').forEach((drawer) => {
		let startX = 0;
		let startTime = 0;
		let dragging = false;

		const isRtl = document.documentElement.dir === 'rtl';

		on(drawer, 'touchstart', (event) => {
			const touch = event.touches[0];

			if (!touch) {
				return;
			}

			startX = touch.clientX;
			startTime = Date.now();
			dragging = true;
		}, { passive: true });

		on(drawer, 'touchmove', (event) => {
			if (!dragging) {
				return;
			}

			const touch = event.touches[0];

			if (!touch) {
				return;
			}

			const delta = touch.clientX - startX;
			const intended = isRtl ? delta > 0 : delta < 0;

			if (!intended) {
				return;
			}

			drawer.style.transform = `translateX(${delta}px)`;
			drawer.style.transition = 'none';
		}, { passive: true });

		on(drawer, 'touchend', (event) => {
			if (!dragging) {
				return;
			}

			dragging = false;

			const touch = event.changedTouches[0];
			const delta = (touch?.clientX ?? startX) - startX;
			const elapsed = Date.now() - startTime;
			const threshold = Math.min(120, drawer.offsetWidth * 0.25);

			drawer.style.transform = '';
			drawer.style.transition = '';

			if (Math.abs(delta) > threshold && elapsed < 700) {
				window.ErfanSanat?.closeOverlay?.(drawer);
			}
		}, { passive: true });
	});
}

/** Smooth in-page anchors that respect the sticky header height. */
function initAnchors() {
	delegate(document, 'click', 'a[href*="#"]:not([href="#"])', (event, link) => {
		const url = new URL(link.href, window.location.href);

		if (url.pathname !== window.location.pathname || url.search !== window.location.search) {
			return;
		}

		const target = url.hash ? document.getElementById(url.hash.slice(1)) : null;

		if (!target) {
			return;
		}

		event.preventDefault();

		const header = $('[data-header]');
		const offset = (header?.offsetHeight ?? 0) + 16;
		const top = target.getBoundingClientRect().top + window.scrollY - offset;

		window.scrollTo({
			top,
			behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
		});

		window.history.replaceState({ erfan: true }, '', url.hash);
		target.setAttribute('tabindex', '-1');
		target.focus({ preventScroll: true });
	});
}

/** Harden outbound links + add rel attributes where the editor forgot. */
function initExternalLinks() {
	$$('a[href^="http"]').forEach((link) => {
		if (link.hostname === window.location.hostname) {
			return;
		}

		link.setAttribute('rel', 'noopener noreferrer');

		if (link.dataset.external === 'blank') {
			link.setAttribute('target', '_blank');
		}
	});
}

/** Print buttons (`[data-print]`). */
function initPrint() {
	delegate(document, 'click', '[data-print]', (event) => {
		event.preventDefault();
		window.print();
	});
}

/**
 * "نمایش بیشتر / کمتر" collapse for long single-page content.
 *
 * Only runs when the theme option `enable_content_collapse` added the
 * `erfan-collapse` class to <body>. Content taller than the clamp height is
 * trimmed with a fade; short content is left untouched and the toggle stays
 * hidden.
 */
function initCollapse() {
	if (!document.body.classList.contains('erfan-collapse')) {
		return;
	}

	const CLAMP = 360;
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	$$('[data-collapse]').forEach((root) => {
		const content = $('[data-collapse-content]', root);
		const toggle = $('[data-collapse-toggle]', root);
		const label = $('[data-collapse-label]', root);

		if (!content || !toggle) {
			return;
		}

		const more = label?.dataset.more ?? 'نمایش بیشتر';
		const less = label?.dataset.less ?? 'نمایش کمتر';
		let expanded = false;

		const measure = () => {
			const wasCollapsed = root.classList.contains('is-collapsed');
			content.style.maxHeight = 'none';
			const height = content.scrollHeight;
			content.style.maxHeight = '';

			if (height <= CLAMP) {
				root.classList.remove('is-collapsed', 'is-expanded');
				toggle.hidden = true;
				toggle.setAttribute('aria-expanded', 'true');
				return;
			}

			toggle.hidden = false;

			if (wasCollapsed || !root.classList.contains('is-expanded')) {
				apply(false);
			}
		};

		const apply = (next) => {
			expanded = next;
			root.classList.toggle('is-expanded', expanded);
			root.classList.toggle('is-collapsed', !expanded);
			toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');

			if (label) {
				label.textContent = expanded ? less : more;
			}

			if (expanded) {
				content.style.maxHeight = `${content.scrollHeight}px`;
				const done = () => {
					if (expanded) {
						content.style.maxHeight = 'none';
					}
					content.removeEventListener('transitionend', done);
				};
				if (!reduced) {
					content.addEventListener('transitionend', done);
				} else {
					content.style.maxHeight = 'none';
				}
			} else {
				content.style.maxHeight = `${CLAMP}px`;
			}
		};

		on(toggle, 'click', () => apply(!expanded));

		measure();
		on(window, 'resize', debounce(measure, 200));
	});
}

export function initMisc() {
	markJsReady();
	initCollapse();
	initReveal();
	initBackToTop();
	initCopyButtons();
	initMapFacades();
	initStickyAtc();
	initDrawerSwipe();
	initAnchors();
	initExternalLinks();
	initPrint();
}

/** Re-run idempotent behaviours after AJAX replaced part of the DOM. */
export function refreshMisc(scope = document) {
	initReveal();
	initExternalLinks();
	void scope;
}
