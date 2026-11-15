/**
 * Header behaviour: sticky shadow, mobile drawer, submenu toggles.
 */

import { $, $$, on, rafThrottle, delegate } from '../lib/dom.js';

export function initHeader() {
	const header = $('[data-header]');

	if (!header) {
		return;
	}

	/* Sticky elevation ------------------------------------------------- */
	const sentinel = $('[data-header-sentinel]');
	const sync = () => header.classList.toggle('is-stuck', window.scrollY > 8);

	if (sentinel && 'IntersectionObserver' in window) {
		const observer = new IntersectionObserver(
			([entry]) => header.classList.toggle('is-stuck', !entry.isIntersecting),
			{ rootMargin: '0px' },
		);

		observer.observe(sentinel);
	} else {
		on(window, 'scroll', rafThrottle(sync), { passive: true });
		sync();
	}

	/* Mobile navigation drawer ---------------------------------------- */
	const mobileNav = $('#erfan-mobile-nav');

	$$('[data-nav-toggle]').forEach((button) => {
		on(button, 'click', (event) => {
			event.preventDefault();

			if (mobileNav) {
				const { openOverlay, closeOverlay } = window.ErfanSanat ?? {};

				if (mobileNav.classList.contains('is-open')) {
					closeOverlay?.(mobileNav);
				} else {
					openOverlay?.(mobileNav, button);
				}
			}
		});
	});

	/* Touch-friendly submenu disclosure ------------------------------- */
	delegate(document, 'click', '[data-submenu-toggle]', (event, toggle) => {
		event.preventDefault();

		const expanded = toggle.getAttribute('aria-expanded') === 'true';
		const panelId = toggle.getAttribute('aria-controls');
		const panel = panelId ? document.getElementById(panelId) : null;
		const parent = toggle.closest('[data-has-children]');

		toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
		parent?.classList.toggle('is-open', !expanded);

		if (panel) {
			panel.hidden = expanded;
		}
	});

	/* Desktop mega menus: keyboard support ---------------------------- */
	$$('[data-has-children]').forEach((item) => {
		const trigger = $('[data-submenu-toggle], .nav__link', item);

		on(item, 'keydown', (event) => {
			if (event.key === 'Escape') {
				item.classList.remove('is-open');
				trigger?.setAttribute('aria-expanded', 'false');
			}
		});
	});

	/* Close the mobile drawer after an in-page jump -------------------- */
	delegate(document, 'click', '#erfan-mobile-nav a[href*="#"]', () => {
		const { closeOverlay } = window.ErfanSanat ?? {};
		closeOverlay?.(mobileNav);
	});
}
