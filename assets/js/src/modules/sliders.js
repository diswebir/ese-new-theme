/**
 * Swiper integration — one factory, many named presets.
 *
 * Markup contract:
 *   <div data-slider-root>
 *     <div class="swiper" data-slider="cards">…</div>
 *     <button data-slider-prev>  <button data-slider-next>
 *     <div data-slider-pagination></div>   (optional custom target)
 *   </div>
 */

import Swiper from 'swiper';
import { A11y, Autoplay, EffectFade, FreeMode, Keyboard, Mousewheel, Navigation, Pagination, Scrollbar, Thumbs } from 'swiper/modules';
import { $, $$, on, prefersReducedMotion } from '../lib/dom.js';

const isRtl = typeof document !== 'undefined' && document.documentElement.dir === 'rtl';

/** Lazily created thumbs instances, keyed by element id. */
const instances = new Map();

/** Shared defaults. */
const baseOptions = {
	modules: [A11y, Autoplay, EffectFade, FreeMode, Keyboard, Mousewheel, Navigation, Pagination, Scrollbar, Thumbs],
	rtlTranslate: isRtl,
	watchOverflow: true,
	observer: true,
	observeParents: true,
	resizeObserver: true,
	a11y: {
		enabled: true,
		prevSlideMessage: 'اسلاید قبلی',
		nextSlideMessage: 'اسلاید بعدی',
		firstSlideMessage: 'این اولین اسلاید است',
		lastSlideMessage: 'این آخرین اسلاید است',
		paginationBulletMessage: 'برو به اسلاید {{index}}',
	},
};

/**
 * Resolve a preset to concrete Swiper options.
 *
 * @param {string} name
 * @param {HTMLElement} element
 * @param {{prev: Element|null, next: Element|null, pagination: Element|null}} controls
 */
function preset(name, element, controls) {
	const navigation = controls.prev && controls.next ? { prevEl: controls.prev, nextEl: controls.next, disabledClass: 'is-disabled' } : {};
	const pagination = controls.pagination
		? { el: controls.pagination, clickable: true, type: controls.pagination.dataset.paginationType ?? 'bullets' }
		: {};

	if (name === 'hero') {
		return {
			effect: 'fade',
			fadeEffect: { crossFade: true },
			speed: 900,
			loop: (element.querySelectorAll('.swiper-slide').length > 1),
			autoplay: prefersReducedMotion() ? false : { delay: 7000, disableOnInteraction: false, pauseOnMouseEnter: true },
			keyboard: { enabled: true, onlyInViewport: true },
			navigation,
			pagination,
		};
	}

	if (name === 'logos') {
		return {
			slidesPerView: 2,
			spaceBetween: 24,
			loop: (element.querySelectorAll('.swiper-slide').length > 6),
			speed: 600,
			autoplay: prefersReducedMotion() ? false : { delay: 2600, disableOnInteraction: false, pauseOnMouseEnter: true },
			breakpoints: { 640: { slidesPerView: 3 }, 768: { slidesPerView: 4 }, 1024: { slidesPerView: 5 }, 1280: { slidesPerView: 6 } },
			navigation,
			pagination,
		};
	}

	if (name === 'testimonials') {
		return {
			slidesPerView: 1,
			spaceBetween: 24,
			loop: (element.querySelectorAll('.swiper-slide').length > 2),
			autoplay: prefersReducedMotion() ? false : { delay: 6500, disableOnInteraction: false },
			breakpoints: { 768: { slidesPerView: 2 }, 1280: { slidesPerView: 3 } },
			navigation,
			pagination,
		};
	}

	if (name === 'rail') {
		return {
			slidesPerView: 'auto',
			spaceBetween: 12,
			freeMode: { enabled: true, sticky: false, momentumBounce: false },
			mousewheel: { forceToAxis: true },
			navigation,
			pagination,
			scrollbar: { el: element.parentElement?.querySelector('[data-slider-scrollbar]') ?? undefined, draggable: true, hide: false },
		};
	}

	if (name === 'thumbs') {
		return {
			slidesPerView: 4,
			spaceBetween: 10,
			watchSlidesProgress: true,
			freeMode: { enabled: true },
			breakpoints: { 768: { slidesPerView: 5 } },
			navigation,
		};
	}

	if (name === 'product-gallery') {
		return {
			slidesPerView: 1,
			spaceBetween: 12,
			speed: 500,
			keyboard: { enabled: true, onlyInViewport: true },
			navigation,
			pagination,
		};
	}

	/* Default: responsive card carousel (products, projects, posts). */
	return {
		slidesPerView: 1,
		spaceBetween: 16,
		speed: 500,
		keyboard: { enabled: true, onlyInViewport: true },
		breakpoints: {
			480: { slidesPerView: 1.15, spaceBetween: 16 },
			640: { slidesPerView: 2, spaceBetween: 18 },
			1024: { slidesPerView: 3, spaceBetween: 20 },
			1280: { slidesPerView: Number(element.dataset.slides ?? 3), spaceBetween: 24 },
		},
		navigation,
		pagination,
	};
}

/** Create Swiper instances for every `[data-slider]` below `scope`. */
export function initSliders(scope = document) {
	if (!('Swiper' in window) && typeof Swiper !== 'function') {
		return;
	}

	$$('[data-slider]', scope).forEach((element) => {
		if (element.swiper) {
			return;
		}

		const name = element.dataset.slider ?? 'cards';
		const root = element.closest('[data-slider-root]') ?? element.parentElement ?? document;

		const controls = {
			prev: $(`[data-slider-prev="${name}"]`, root) ?? $('[data-slider-prev]', root),
			next: $(`[data-slider-next="${name}"]`, root) ?? $('[data-slider-next]', root),
			pagination: $(`[data-slider-pagination="${name}"]`, root) ?? $('[data-slider-pagination]', root),
		};

		const options = { ...baseOptions, ...preset(name, element, controls) };

		if (!options.navigation || !Object.keys(options.navigation).length) {
			delete options.navigation;
		}

		if (!options.pagination || !Object.keys(options.pagination).length) {
			delete options.pagination;
		}

		const swiper = new Swiper(element, options);

		element.swiper = swiper;
		instances.set(element.id || String(instances.size), swiper);

		/* Disable arrows entirely when there is nothing to scroll. */
		if (swiper.isLocked) {
			controls.prev?.setAttribute('disabled', 'true');
			controls.next?.setAttribute('disabled', 'true');
		}

		/* Keep pagination keyboard-reachable. */
		controls.pagination?.querySelectorAll('.swiper-pagination-bullet').forEach((bullet, index) => {
			bullet.setAttribute('role', 'button');
			bullet.setAttribute('tabindex', '0');
			bullet.setAttribute('aria-label', `اسلاید ${index + 1}`);
		});
	});

	/* Product / project gallery: link main slider and thumbs ------------ */
	$$('[data-gallery-main]').forEach((main) => {
		const thumbsEl = document.querySelector(`[data-gallery-thumbs="${main.dataset.galleryMain}"]`);

		if (!thumbsEl || main.swiper) {
			return;
		}

		const thumbs = new Swiper(thumbsEl, {
			...baseOptions,
			slidesPerView: 4,
			spaceBetween: 10,
			watchSlidesProgress: true,
			freeMode: { enabled: true },
			slideToClickedSlide: true,
			breakpoints: { 768: { slidesPerView: 5 } },
		});

		main.swiper = new Swiper(main, {
			...baseOptions,
			slidesPerView: 1,
			spaceBetween: 12,
			thumbs: { swiper: thumbs },
			navigation: {
				prevEl: document.querySelector(`[data-gallery-prev="${main.dataset.galleryMain}"]`),
				nextEl: document.querySelector(`[data-gallery-next="${main.dataset.galleryMain}"]`),
			},
		});

		instances.set(`${main.dataset.galleryMain}-thumbs`, thumbs);
	});
}

/** Recalculate sliders inside a container that was just revealed. */
export function refreshSliders(scope = document) {
	initSliders(scope);

	$$('[data-slider]', scope).forEach((element) => {
		element.swiper?.update?.();
	});
}

/** Pause autoplay on a slider (used when a modal opens above it). */
export function pauseSliders() {
	instances.forEach((swiper) => swiper.autoplay?.stop?.());
}

/** Resume autoplay. */
export function resumeSliders() {
	instances.forEach((swiper) => swiper.autoplay?.start?.());
}

/** Expose for inline usage. */
window.ErfanSanat = Object.assign(window.ErfanSanat ?? {}, {
	refreshSliders,
	pauseSliders,
	resumeSliders,
});
