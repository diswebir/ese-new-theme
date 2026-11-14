/**
 * Countdown timers driven by the product's `true_sale` meta.
 *
 * Markup contract:
 *   <div data-countdown data-deadline="2026-12-01T23:59:59+03:30">
 *     <div data-countdown-units></div>   (rendered here)
 *     <span data-countdown-done hidden>…</span>
 */

import { $$, on } from '../lib/dom.js';

/** Persian labels, indexed by unit. */
const LABELS = { days: 'روز', hours: 'ساعت', minutes: 'دقیقه', seconds: 'ثانیه' };

/** Pad a number to two Persian digits. */
function pad(value) {
	return String(value).padStart(2, '0').replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);
}

/** Render the unit blocks. */
function render(container, remaining) {
	const totalSeconds = Math.max(0, Math.floor(remaining / 1000));

	const parts = {
		days: Math.floor(totalSeconds / 86400),
		hours: Math.floor((totalSeconds % 86400) / 3600),
		minutes: Math.floor((totalSeconds % 3600) / 60),
		seconds: totalSeconds % 60,
	};

	container.innerHTML = Object.entries(parts)
		.map(
			([unit, value]) => `
			<span class="countdown__unit">
				<span class="countdown__num">${unit === 'days' ? pad(value) : pad(value)}</span>
				<span class="countdown__label">${LABELS[unit]}</span>
			</span>`,
		)
		.join('');
}

export function initCountdowns() {
	const timers = $$('[data-countdown]');

	if (!timers.length) {
		return;
	}

	const active = new Set();

	const tick = () => {
		const now = Date.now();

		active.forEach(({ element, deadline, target, done }) => {
			const remaining = deadline - now;

			if (remaining <= 0) {
				element.dataset.finished = 'true';
				done?.removeAttribute('hidden');
				target.innerHTML = '';
				active.delete(element);

				document.dispatchEvent(new CustomEvent('erfan:countdown-finished', { detail: { element } }));
				return;
			}

			render(target, remaining);
		});

		if (!active.size) {
			window.clearInterval(interval);
		}
	};

	timers.forEach((element) => {
		const deadlineAttribute = element.dataset.deadline ?? '';
		const duration = Number(element.dataset.duration ?? 0);

		const deadline = deadlineAttribute
			? Date.parse(deadlineAttribute)
			: (duration > 0 ? Date.now() + duration * 1000 : NaN);

		if (Number.isNaN(deadline)) {
			return;
		}

		const target = element.querySelector('[data-countdown-units]');
		const done = element.querySelector('[data-countdown-done]');

		if (!target) {
			return;
		}

		active.add({ element, deadline, target, done });
	});

	if (!active.size) {
		return;
	}

	/* 1s cadence is plenty; align to the next second to avoid drift jumps. */
	const interval = window.setInterval(tick, 1000);
	tick();

	/* Only run while visible to save battery on long pages. */
	if ('IntersectionObserver' in window) {
		const visibility = new IntersectionObserver((entries) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) {
					tick();
				}
			});
		});

		timers.forEach((element) => visibility.observe(element));
	}

	on(document, 'visibilitychange', () => {
		if (!document.hidden) {
			tick();
		}
	});
}
