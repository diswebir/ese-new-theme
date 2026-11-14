/**
 * Erfan Sanat Pro — front-end entry point.
 *
 * Boots every feature module once, then re-runs the idempotent ones whenever
 * AJAX swaps part of the page (filters, tabs, load-more). A failing module can
 * never take down the others.
 */

import { ready, on, $$ } from './lib/dom.js';
import { initOverlays } from './lib/dom.js';

import { initHeader } from './modules/header.js';
import { initSearch } from './modules/search.js';
import { initFilters } from './modules/filters.js';
import { initTabs } from './modules/tabs.js';
import { initAccordions } from './modules/accordion.js';
import { initSliders, refreshSliders } from './modules/sliders.js';
import { initQuantity } from './modules/quantity.js';
import { initSwatches } from './modules/swatches.js';
import { initCart } from './modules/cart.js';
import { initForms } from './modules/forms.js';
import { initCountdowns } from './modules/countdown.js';
import { initGallery } from './modules/gallery.js';
import { initMisc, refreshMisc } from './modules/misc.js';

/** Modules that must run exactly once per page load. */
const once = [
	['overlays', initOverlays],
	['header', initHeader],
	['search', initSearch],
	['filters', initFilters],
	['tabs', initTabs],
	['accordions', initAccordions],
	['sliders', () => initSliders(document)],
	['quantity', initQuantity],
	['swatches', initSwatches],
	['cart', initCart],
	['forms', initForms],
	['countdowns', initCountdowns],
	['gallery', initGallery],
	['misc', initMisc],
];

/** Re-entrant refreshes after dynamic content changes. */
function refresh(scope = document) {
	refreshMisc(scope);
	refreshSliders(scope);
	initAccordions(scope);
	initCountdowns(scope);
	initQuantity(scope);
	initGallery(scope);
}

function boot() {
	once.forEach(([name, initialise]) => {
		try {
			initialise();
		} catch (error) {
			/* Keep the rest of the page alive; log for the console. */
			// eslint-disable-next-line no-console
			console.error(`[erfan] module "${name}" failed`, error);
		}
	});

	/* Re-initialise after AJAX partial updates -------------------------- */
	on(document, 'erfan:results-updated', (event) => {
		refresh(event.detail?.root ?? document);
	});

	on(document, 'erfan:form-submitted', () => {
		refresh();
	});

	/* Pause autoplaying sliders when an overlay covers them -------------- */
	on(document, 'erfan:overlay-opened', () => {
		window.ErfanSanat?.pauseSliders?.();
	});

	on(document, 'erfan:overlay-closed', () => {
		window.ErfanSanat?.resumeSliders?.();
	});

	/* Let the browser restore a shared URL / form state smoothly. -------- */
	on(window, 'pageshow', (event) => {
		if (event.persisted) {
			refresh();
		}
	});

	document.dispatchEvent(new CustomEvent('erfan:ready'));
}

window.ErfanSanat = Object.assign(window.ErfanSanat ?? {}, { refresh, boot });

ready(boot);

/* Sanity check for developers: how many interactive widgets were found. */
if (window.location.search.includes('erfan-debug')) {
	ready(() => {
		const counts = {
			sliders: $$('[data-slider]').length,
			filters: $$('[data-filter-root]').length,
			tabs: $$('[data-tabs]').length,
			accordions: $$('[data-accordion]').length,
			forms: $$('[data-ajax-form]').length,
			countdowns: $$('[data-countdown]').length,
		};

		// eslint-disable-next-line no-console
		console.info('[erfan] widgets on page:', counts);
	});
}
