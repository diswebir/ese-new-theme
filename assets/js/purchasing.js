/** Attribute buttons delegate to WooCommerce's native variation selects. */
(() => {
	'use strict';
	document.querySelectorAll('[data-es-swatches]').forEach(group => {
		const select = group.parentElement.querySelector('select');
		if (!select) return;
		const buttons = [...group.querySelectorAll('[data-es-option]')];
		let variations = [];
		try { variations = JSON.parse(select.form?.dataset.product_variations || '[]'); } catch { variations = []; }
		if (Array.isArray(variations)) {
			buttons.forEach(button => {
				const variation = variations.find(item => item.attributes?.[select.name] === button.dataset.esOption && item.image?.gallery_thumbnail_src);
				if (!variation) return;
				const image = document.createElement('img');
				image.src = variation.image.gallery_thumbnail_src;
				image.alt = '';
				image.loading = 'lazy';
				image.width = 40;
				image.height = 40;
				button.prepend(image);
			});
		}
		buttons.forEach(button => {
			const color = button.dataset.esOption;
			if (!button.querySelector('img') && window.CSS?.supports('color', color)) {
				const chip = document.createElement('span');
				chip.className = 'es-color-chip';
				chip.setAttribute('aria-hidden', 'true');
				chip.style.setProperty('--es-chip-color', color);
				button.prepend(chip);
			}
		});
		const sync = () => {
			buttons.forEach(button => {
				const option = [...select.options].find(item => item.value === button.dataset.esOption);
				button.disabled = !option || option.disabled;
				button.setAttribute('aria-pressed', String(select.value === button.dataset.esOption));
			});
		};
		buttons.forEach(button => button.addEventListener('click', () => {
			select.value = button.dataset.esOption;
			select.dispatchEvent(new Event('change', { bubbles: true }));
			sync();
		}));
		select.addEventListener('change', sync);
		new MutationObserver(sync).observe(select, { childList: true, subtree: true, attributes: true });
		select.form?.addEventListener('reset', () => setTimeout(sync, 0));
		select.form?.querySelector('.reset_variations')?.addEventListener('click', () => setTimeout(sync, 0));
		sync();
	});
})();
