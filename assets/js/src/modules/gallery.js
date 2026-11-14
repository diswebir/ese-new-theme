/**
 * Galleries: lightbox for project photos + hover-zoom for product images.
 */

import { $, $$, on, delegate, openOverlay, closeOverlay } from '../lib/dom.js';

export function initGallery() {
	const lightbox = $('#erfan-lightbox');

	if (lightbox) {
		const image = $('[data-lightbox-image]', lightbox);
		const caption = $('[data-lightbox-caption]', lightbox);
		const counter = $('[data-lightbox-counter]', lightbox);
		const prev = $('[data-lightbox-prev]', lightbox);
		const next = $('[data-lightbox-next]', lightbox);

		let group = [];
		let index = 0;

		const show = (position) => {
			if (!group.length) {
				return;
			}

			index = (position + group.length) % group.length;

			const item = group[index];
			const full = item.dataset.galleryFull ?? item.getAttribute('href') ?? '';

			if (image instanceof HTMLImageElement) {
				image.src = full;
				image.alt = item.dataset.galleryCaption ?? '';
			}

			if (caption) {
				caption.textContent = item.dataset.galleryCaption ?? '';
			}

			if (counter) {
				counter.textContent = `${index + 1} / ${group.length}`;
			}

			const multiple = group.length > 1;

			prev?.toggleAttribute('hidden', !multiple);
			next?.toggleAttribute('hidden', !multiple);
		};

		delegate(document, 'click', '[data-gallery-item]', (event, item) => {
			event.preventDefault();

			const groupName = item.dataset.galleryGroup ?? 'default';

			group = $$(`[data-gallery-item][data-gallery-group="${groupName}"]`);
			index = Math.max(0, group.indexOf(item));

			show(index);
			openOverlay(lightbox, item);
		});

		on(prev ?? lightbox, 'click', (event) => {
			if (event.target === prev || prev?.contains(event.target)) {
				event.preventDefault();
				show(index - 1);
			}
		});

		on(next ?? lightbox, 'click', (event) => {
			if (event.target === next || next?.contains(event.target)) {
				event.preventDefault();
				show(index + 1);
			}
		});

		const isRtl = document.documentElement.dir === 'rtl';

		on(document, 'keydown', (event) => {
			if (!lightbox.classList.contains('is-open')) {
				return;
			}

			if (event.key === (isRtl ? 'ArrowLeft' : 'ArrowRight')) {
				event.preventDefault();
				show(index + 1);
			}

			if (event.key === (isRtl ? 'ArrowRight' : 'ArrowLeft')) {
				event.preventDefault();
				show(index - 1);
			}
		});

		/* Swipe navigation on touch devices ---------------------------- */
		let startX = 0;

		on(lightbox, 'touchstart', (event) => {
			startX = event.touches[0]?.clientX ?? 0;
		}, { passive: true });

		on(lightbox, 'touchend', (event) => {
			const delta = (event.changedTouches[0]?.clientX ?? startX) - startX;

			if (Math.abs(delta) > 60) {
				show(delta > 0 ? index + (isRtl ? 1 : -1) : index + (isRtl ? -1 : 1));
			}
		}, { passive: true });

		on(document, 'erfan:overlay-closed', (event) => {
			if (event.detail?.panel === lightbox && image instanceof HTMLImageElement) {
				image.src = '';
				group = [];
				closeOverlay;
			}
		});
	}

	/* Hover zoom for product imagery ---------------------------------- */
	$$('[data-zoom]').forEach((container) => {
		const target = $('img', container);

		if (!(target instanceof HTMLImageElement)) {
			return;
		}

		if (window.matchMedia('(hover: none)').matches) {
			return;
		}

		on(container, 'mousemove', (event) => {
			const rect = container.getBoundingClientRect();
			const x = ((event.clientX - rect.left) / rect.width) * 100;
			const y = ((event.clientY - rect.top) / rect.height) * 100;

			target.style.transformOrigin = `${x}% ${y}%`;
			target.style.transform = 'scale(1.75)';
		});

		on(container, 'mouseleave', () => {
			target.style.transform = '';
		});

		container.classList.add('cursor-zoom-in');
	});
}
