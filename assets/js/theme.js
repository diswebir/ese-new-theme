/**
 * Erfan Sanat Pro — frontend behaviour.
 *
 * Vanilla ES6+, zero jQuery. Modules are progressive: every feature simply
 * does nothing when its markup is absent from the current template.
 *
 * @package ErfanSanatPro
 */

(() => {
	'use strict';

	const config = window.erfansanatPublic || {};
	const strings = config.strings || {};

	/**
	 * Run a callback once the DOM is ready.
	 *
	 * @param {Function} callback Callback to run.
	 */
	const ready = (callback) => {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', callback);
			return;
		}

		callback();
	};

	/**
	 * Elements focusable inside a container.
	 *
	 * @param {HTMLElement} container Container element.
	 * @return {HTMLElement[]} Focusable elements.
	 */
	const getFocusable = (container) =>
		Array.from(
			container.querySelectorAll(
				'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
			)
		).filter((element) => null !== element.offsetParent);

	/* ─────────────────────────────────────────────────────────────────────
	 * Sticky header state
	 * ───────────────────────────────────────────────────────────────────── */

	const initHeader = () => {
		const header = document.querySelector('[data-es-header]');

		if (!header) {
			return;
		}

		let ticking = false;

		const update = () => {
			header.classList.toggle('is-scrolled', window.scrollY > 24);
			ticking = false;
		};

		window.addEventListener(
			'scroll',
			() => {
				if (ticking) {
					return;
				}

				ticking = true;
				window.requestAnimationFrame(update);
			},
			{ passive: true }
		);

		update();
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Mobile drawer + submenu accordions
	 * ───────────────────────────────────────────────────────────────────── */

	const initNavigation = () => {
		const drawer = document.querySelector('[data-es-drawer]');
		const toggles = document.querySelectorAll('[data-es-menu-toggle]');

		if (drawer && toggles.length > 0) {
			const closeButtons = drawer.querySelectorAll('[data-es-menu-close]');
			let lastFocused = null;
			let previousOverflow = '';
			const background = [...document.body.children].filter(element => !element.contains(drawer) && element.tagName !== 'SCRIPT');
			const previousInert = new Map();

			/**
			 * Open the drawer.
			 *
			 * @param {HTMLElement} trigger Toggle that opened the drawer.
			 */
			const open = (trigger) => {
				lastFocused = trigger;
				previousOverflow = document.documentElement.style.overflow;
				background.forEach(element => { previousInert.set(element, element.inert); element.inert = true; });
				drawer.hidden = false;
				document.body.classList.add('es-menu-open');
				document.documentElement.style.overflow = 'hidden';

				toggles.forEach((toggle) => {
					toggle.setAttribute('aria-expanded', 'true');
					toggle.setAttribute('aria-label', strings.menuClose || 'Close menu');
				});

				const first = getFocusable(drawer)[0];

				if (first) {
					first.focus();
				}
			};

			/**
			 * Close the drawer and restore focus.
			 */
			const close = () => {
				drawer.hidden = true;
				document.body.classList.remove('es-menu-open');
				document.documentElement.style.overflow = previousOverflow;
				background.forEach(element => { element.inert = previousInert.get(element) || false; });

				toggles.forEach((toggle) => {
					toggle.setAttribute('aria-expanded', 'false');
					toggle.setAttribute('aria-label', strings.menuOpen || 'Open menu');
				});

				if (lastFocused) {
					lastFocused.focus();
				}
			};

			toggles.forEach((toggle) => {
				toggle.addEventListener('click', () => {
					if (drawer.hidden) {
						open(toggle);
					} else {
						close();
					}
				});
			});

			const desktop = window.matchMedia('(min-width: 1024px)');
			desktop.addEventListener('change', event => { if (event.matches && !drawer.hidden) close(); });

			closeButtons.forEach((button) => button.addEventListener('click', close));

			document.addEventListener('keydown', (event) => {
				if (drawer.hidden) {
					return;
				}

				if ('Escape' === event.key) {
					close();

					return;
				}

				if ('Tab' !== event.key) {
					return;
				}

				const focusable = getFocusable(drawer);

				if (0 === focusable.length) {
					return;
				}

				const first = focusable[0];
				const last = focusable[focusable.length - 1];

				if (event.shiftKey && document.activeElement === first) {
					event.preventDefault();
					last.focus();

					return;
				}

				if (!event.shiftKey && document.activeElement === last) {
					event.preventDefault();
					first.focus();
				}
			});

			drawer.addEventListener('click', (event) => {
				if (event.target.closest('a[href]')) {
					close();
				}
			});
		}

		/*
		 * Submenu toggles: used inside the mobile drawer and for keyboard access
		 * in the desktop mega menu.
		 */
		document.querySelectorAll('[data-es-submenu-toggle]').forEach((toggle) => {
			toggle.addEventListener('click', (event) => {
				event.preventDefault();

				const item = toggle.closest('.menu-item');
				const expanded = 'true' === toggle.getAttribute('aria-expanded');

				if (!item) {
					return;
				}

				item.classList.toggle('is-open', !expanded);
				toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
			});
		});

		// Desktop mega menu: close any open panel on Escape.
		document.querySelectorAll('[data-es-nav-primary]').forEach((nav) => {
			nav.addEventListener('pointermove', () => nav.classList.remove('es-menu-dismissed'));
			nav.addEventListener('click', () => nav.classList.remove('es-menu-dismissed'));
			nav.addEventListener('keydown', (event) => {
				if ('Escape' !== event.key) {
					return;
				}

				const openItem = nav.querySelector('.menu-item.is-open, .menu-item:focus-within');

				if (openItem) {
					openItem.classList.remove('is-open');
					const toggle = openItem.querySelector('[data-es-submenu-toggle]');
					toggle?.setAttribute('aria-expanded', 'false');
					toggle?.focus();
					nav.classList.add('es-menu-dismissed');
				}
			});
		});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Sliders (Swiper)
	 * ───────────────────────────────────────────────────────────────────── */

	const initSliders = () => {
		const sliders = document.querySelectorAll('[data-es-slider]');

		if (0 === sliders.length || typeof window.Swiper === 'undefined') {
			return;
		}

		const isRtl = Boolean(config.isRtl);

		sliders.forEach((slider) => {
			if (slider.dataset.esSliderReady) {
				return;
			}

			let options = {};

			try {
				options = JSON.parse(slider.dataset.esSlider || '{}');
			} catch (error) {
				options = {};
			}

			const navigation = {};

			if (slider.querySelector('.swiper-button-prev')) {
				navigation.prevEl = slider.querySelector('.swiper-button-prev');
			}

			if (slider.querySelector('.swiper-button-next')) {
				navigation.nextEl = slider.querySelector('.swiper-button-next');
			}

			const settings = Object.assign(
				{
					slidesPerView: 1,
					spaceBetween: 16,
					watchOverflow: true,
					keyboard: { enabled: true, onlyInViewport: true },
					a11y: { enabled: true },
					rtl: isRtl,
				},
				options
			);

			if (Object.keys(navigation).length > 0) {
				settings.navigation = navigation;
			}

			if (slider.querySelector('.swiper-pagination')) {
				settings.pagination = {
					el: slider.querySelector('.swiper-pagination'),
					clickable: true,
				};
			}

			slider.dataset.esSliderReady = 'true';

			// eslint-disable-next-line no-new
			new window.Swiper(slider, settings);
		});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Reveal on scroll + back to top
	 * ───────────────────────────────────────────────────────────────────── */

	const initReveal = () => {
		const targets = document.querySelectorAll('[data-es-reveal]');

		if (0 === targets.length) {
			return;
		}

		if (!('IntersectionObserver' in window)) {
			targets.forEach((target) => target.classList.add('is-visible'));

			return;
		}

		const observer = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					if (!entry.isIntersecting) {
						return;
					}

					entry.target.classList.add('is-visible');
					observer.unobserve(entry.target);
				});
			},
			{ rootMargin: '0px 0px -10% 0px', threshold: 0.1 }
		);

		targets.forEach((target) => observer.observe(target));
	};

	const initBackToTop = () => {
		const button = document.querySelector('[data-es-to-top]');

		if (!button) {
			return;
		}

		const update = () => {
			button.hidden = window.scrollY < 400;
		};

		window.addEventListener('scroll', update, { passive: true });
		button.addEventListener('click', () => {
			window.scrollTo({ top: 0, behavior: 'smooth' });
		});

		update();
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Header search panel
	 * ───────────────────────────────────────────────────────────────────── */

	const initSearchPanel = () => {
		const toggle = document.querySelector('[data-es-search-toggle]');
		const panel = document.querySelector('[data-es-search-panel]');

		if (!toggle || !panel) {
			return;
		}

		const close = () => {
			panel.hidden = true;
			toggle.setAttribute('aria-expanded', 'false');
		};

		toggle.addEventListener('click', () => {
			const willOpen = panel.hidden;

			panel.hidden = !willOpen;
			toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

			if (willOpen) {
				const field = panel.querySelector('input[type="search"], input[type="text"]');

				if (field) {
					field.focus();
				}
			}
		});

		document.addEventListener('keydown', (event) => {
			if ('Escape' === event.key && !panel.hidden) {
				close();
				toggle.focus();
			}
		});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * View counter beacon (used when a page is served from cache)
	 * ───────────────────────────────────────────────────────────────────── */

	const initViewPing = () => {
		const ping = config.viewPing;

		if (!ping || !ping.id || !config.ajaxUrl) {
			return;
		}

		const body = new URLSearchParams();
		body.set('action', 'erfansanat_view_ping');
		body.set('nonce', config.nonce || '');
		body.set('id', String(ping.id));
		body.set('objectType', ping.type || 'post');

		window
			.fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				keepalive: true,
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			})
			.catch(() => {
				// Counting is best effort: a failed beacon must never break the page.
			});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Boot
	 * ───────────────────────────────────────────────────────────────────── */

	const initGalleryZoom = () => {
		document.querySelectorAll('[data-es-gallery]').forEach(gallery => {
			const dialog = gallery.querySelector('dialog');
			if (!dialog || !dialog.showModal) return;
			const image = dialog.querySelector('img');
			let trigger;
			gallery.querySelectorAll('[data-es-zoom]').forEach(link => link.addEventListener('click', event => {
				event.preventDefault(); trigger = link;
				image.src = link.href; image.alt = link.querySelector('img')?.alt || '';
				dialog.showModal();
			}));
			dialog.querySelector('[data-es-zoom-close]').addEventListener('click', () => dialog.close());
			dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
			dialog.addEventListener('close', () => trigger?.focus());
		});
	};

	ready(() => {
		initHeader();
		initGalleryZoom();
		initNavigation();
		initSearchPanel();
		initReveal();
		initBackToTop();
		initViewPing();

		// Swiper may still be loading when this script runs first.
		if (typeof window.Swiper === 'undefined' && document.querySelector('[data-es-slider]')) {
			window.addEventListener('load', initSliders);
		} else {
			initSliders();
		}
	});
})();
