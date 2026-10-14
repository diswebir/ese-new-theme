/**
 * Erfan Sanat Pro — front-end bundle.
 *
 * Vanilla ES6+ only: no jQuery, no framework. Every module is progressive
 * enhancement — the site is fully usable, navigable and filterable without it.
 *
 * @package ErfanSanatPro
 */

import { initHeader } from './modules/header.js';
import { initSliders } from './modules/sliders.js';
import { initFilters } from './modules/filters.js';
import { initMisc } from './modules/misc.js';

/**
 * Run a callback once the DOM is parsed.
 *
 * @param {Function} callback Initialiser.
 */
const ready = ( callback ) => {
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', callback, { once: true } );

		return;
	}

	callback();
};

ready( () => {
	initHeader();
	initSliders();
	initFilters();
	initMisc();
} );

export { ready };
