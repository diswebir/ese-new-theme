/** Reference interactions rebuilt without static demo data or scroll hijacking. */
(() => {
	'use strict';
	const hero = document.querySelector('[data-home1-hero-frame]');
	if (hero) {
		const section = hero.closest('section');
		const video = section.querySelector('video');
		const buttons = [...section.querySelectorAll('[data-home1-scene-btn]')];
		const media = video?.parentElement;
		if (media) { media.id = 'es-hero-media'; media.setAttribute('role', 'tabpanel'); }
		const play = section.querySelector('[data-home1-play-trigger]');
		const close = section.querySelector('[data-home1-video-close]');
		const controls = section.querySelector('[data-home1-video-controls]');
		const overlays = [...section.querySelectorAll('[data-home1-overlay-item]')];
		let selected = '0';
		const full = enabled => {
			hero.classList.toggle('is-playing', enabled);
			controls?.classList.toggle('pointer-events-none', !enabled);
			controls?.classList.toggle('opacity-0', !enabled);
			controls?.classList.toggle('-translate-y-3', !enabled);
			controls?.setAttribute('aria-hidden', String(!enabled));
			controls?.querySelectorAll('button').forEach(button => { button.tabIndex = enabled ? 0 : -1; });
			overlays.forEach(item => { item.classList.toggle('opacity-0', enabled); item.inert = enabled; });
			if (video) { video.hidden = !enabled && selected !== '0'; }
		};
		const activate = button => {
			selected = button.dataset.home1SceneBtn;
			media?.setAttribute('aria-labelledby', button.id);
			buttons.forEach(item => { item.setAttribute('aria-selected', String(item === button)); item.tabIndex = item === button ? 0 : -1; });
			section.querySelectorAll('[data-home1-scene-img]').forEach(image => {
				const active = image.dataset.home1SceneImg === selected;
				image.setAttribute('aria-hidden', String(!active));
				image.classList.toggle('opacity-0', !active);
				image.classList.toggle('opacity-100', active);
			});
			const link = section.querySelector('[data-home1-scene-link]');
			if (link && button.dataset.sceneHref) link.href = button.dataset.sceneHref;
			const title = section.querySelector('[data-home1-scene-title]');
			const cta = section.querySelector('[data-home1-scene-cta]');
			if (title) title.textContent = button.dataset.sceneTitle;
			if (cta) cta.textContent = button.dataset.sceneCta;
			video?.pause();
			full(false);
		};
		buttons.forEach((button, index) => {
			button.setAttribute('role', 'tab');
			button.id ||= `es-hero-tab-${index}`; button.setAttribute('aria-controls', 'es-hero-media');
			button.parentElement.setAttribute('role', 'tablist');
			button.addEventListener('click', () => activate(button));
			button.addEventListener('keydown', event => {
				let target = index;
				if (event.key === 'ArrowLeft') target = (index + 1) % buttons.length;
				else if (event.key === 'ArrowRight') target = (index - 1 + buttons.length) % buttons.length;
				else if (event.key === 'Home') target = 0;
				else if (event.key === 'End') target = buttons.length - 1;
				else return;
				event.preventDefault(); activate(buttons[target]); buttons[target].focus();
			});
		});
		play?.addEventListener('click', async () => {
			if (!video) return;
			video.hidden = false;
			try { await video.play(); full(true); close?.focus(); } catch { full(false); play.focus(); }
		});
		close?.addEventListener('click', () => { video?.pause(); full(false); play?.focus(); });
		section.querySelector('[data-home1-video-mute]')?.addEventListener('click', event => {
			if (video) { video.muted = !video.muted; event.currentTarget.setAttribute('aria-pressed', String(!video.muted)); }
		});
		section.addEventListener('keydown', event => { if (event.key === 'Escape' && hero.classList.contains('is-playing')) close?.click(); });
		document.addEventListener('visibilitychange', () => { if (document.hidden) video?.pause(); });
		if (buttons.length) activate(buttons[0]);
	}

	const history = document.querySelector('[data-history-stage]');
	if (history) {
		const buttons = [...history.querySelectorAll('[data-home2-history-btn]')];
		const panels = [...history.querySelectorAll('[data-home2-history-panel]')];
		let current = 0;
		const show = index => {
			current = (index + buttons.length) % buttons.length;
			buttons.forEach((button, i) => { button.setAttribute('aria-selected', String(i === current)); button.tabIndex = i === current ? 0 : -1; });
			panels.forEach((panel, i) => { panel.hidden = i !== current; panel.classList.toggle('hidden', i !== current); panel.classList.toggle('grid', i === current); });
			const label = history.querySelector('[data-history-step-label]');
			const format = new Intl.NumberFormat('fa-IR');
			if (label) label.textContent = (window.erfansanatPublic?.strings?.historyStep || '%1$s / %2$s · %3$s').replace('%1$s', format.format(current + 1)).replace('%2$s', format.format(buttons.length)).replace('%3$s', buttons[current].querySelector('span')?.textContent || '');
			const progress = history.querySelector('[data-history-progress-bar]');
			if (progress) progress.style.width = `${(current + 1) / buttons.length * 100}%`;
		};
		buttons.forEach((button, i) => {
			button.id ||= `es-history-tab-${i}`; button.setAttribute('role', 'tab');
			if (panels[i]) { panels[i].id ||= `es-history-panel-${i}`; panels[i].setAttribute('role', 'tabpanel'); panels[i].setAttribute('aria-labelledby', button.id); button.setAttribute('aria-controls', panels[i].id); }
			button.addEventListener('click', () => show(i));
			button.addEventListener('keydown', event => {
				if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
				event.preventDefault(); show(event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : current + (event.key === 'ArrowLeft' ? 1 : -1)); buttons[current].focus();
			});
		});
		history.querySelectorAll('[data-home2-history-prev]').forEach(button => button.addEventListener('click', () => show(current - 1)));
		history.querySelectorAll('[data-home2-history-next]').forEach(button => button.addEventListener('click', () => show(current + 1)));
		if (buttons.length) show(0);
	}

	const services = document.querySelector('#services');
	if (services) {
		const rows = [...services.querySelectorAll('[data-service-row]')];
		const show = active => rows.forEach((row, index) => {
			const selected = row === active;
			row.setAttribute('aria-expanded', String(selected));
			row.classList.toggle('bg-emerald-50', selected);
			row.querySelectorAll('[data-service-desc], [data-service-mobile-img]').forEach(element => { element.hidden = !selected; element.classList.toggle('hidden', !selected); });
			if (selected) {
				const image = services.querySelector('[data-service-preview-img]');
				if (image) { image.src = row.dataset.serviceImg; image.alt = row.dataset.serviceTitle; }
				for (const [selector, value] of [['title', row.dataset.serviceTitle], ['desc', row.dataset.serviceDescText], ['counter', row.dataset.serviceCounter]]) {
					const target = services.querySelector(`[data-service-preview-${selector}]`); if (target) target.textContent = value;
				}
				services.querySelectorAll('[data-service-preview-icon]').forEach((icon, i) => { icon.classList.toggle('hidden', index !== i); });
			}
		});
		rows.forEach(row => row.addEventListener('click', () => show(row)));
		if (rows.length) show(rows[0]);
	}
})();
