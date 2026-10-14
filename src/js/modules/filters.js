/**
 * Project filter enhancement (JetSmartFilters replacement).
 *
 * The form itself is a working GET form; this module upgrades it to instant
 * filtering through the `esp/v1/projects` REST route, keeps the URL shareable
 * and refreshes the facet counts without a page reload.
 *
 * @package ErfanSanatPro
 */

const SELECTORS = {
	root: '[data-esp-filter-root]',
	form: '[data-esp-filters]',
	results: '[data-esp-results]',
	count: '[data-esp-count]',
	status: '[data-esp-filters-status]',
	facetCount: '[data-facet-count]',
	toggle: '[data-esp-filters-toggle]',
	order: '[data-esp-order]',
	search: '[data-esp-filters-search]',
	reset: '[data-esp-filters-reset]',
};

/**
 * Initialise the archive filter form.
 */
export const initFilters = () => {
	const form = document.querySelector( SELECTORS.form );
	const root = document.querySelector( SELECTORS.root );

	if ( ! ( form instanceof HTMLFormElement ) || ! root ) {
		return;
	}

	const results = root.querySelector( SELECTORS.results );
	const countLabel = root.querySelector( SELECTORS.count );
	const status = root.querySelector( SELECTORS.status );
	const restUrl = form.dataset.rest ?? '';

	if ( ! results || ! restUrl ) {
		return;
	}

	const strings = ( window.ESP && window.ESP.strings ) || {};
	let controller = null;
	let debounceTimer = null;

	/**
	 * Read the form state as URLSearchParams.
	 *
	 * @return {URLSearchParams} Collected parameters.
	 */
	const collect = () => {
		const params = new URLSearchParams();
		const data = new FormData( form );

		const orderField = form.querySelector( SELECTORS.order );

		// Checkboxes: join multiple values per taxonomy into one parameter.
		const grouped = {};

		data.forEach( ( value, key ) => {
			if ( value === '' ) {
				return;
			}

			if ( key.endsWith( '[]' ) ) {
				const name = key.slice( 0, -2 );

				grouped[ name ] = grouped[ name ] || [];
				grouped[ name ].push( String( value ) );

				return;
			}

			params.set( key, String( value ) );
		} );

		Object.keys( grouped ).forEach( ( name ) => {
			params.set( name, grouped[ name ].join( ',' ) );
		} );

		if ( orderField instanceof HTMLSelectElement && orderField.value ) {
			params.set( orderField.name, orderField.value );
		}

		params.delete( 'paged' );

		return params;
	};

	/**
	 * Update the visible facet counts and disable empty facets.
	 *
	 * @param {Object} counts Term counts keyed by taxonomy and term id.
	 */
	const applyCounts = ( counts ) => {
		if ( ! counts || typeof counts !== 'object' ) {
			return;
		}

		form.querySelectorAll( SELECTORS.facetCount ).forEach( ( label ) => {
			const termId = label.dataset.facetCount;

			if ( ! termId ) {
				return;
			}

			let total = null;

			Object.keys( counts ).forEach( ( taxonomy ) => {
				if ( counts[ taxonomy ] && Object.prototype.hasOwnProperty.call( counts[ taxonomy ], termId ) ) {
					total = counts[ taxonomy ][ termId ];
				}
			} );

			if ( total === null ) {
				return;
			}

			label.textContent = new Intl.NumberFormat( 'fa-IR' ).format( total );

			const item = label.closest( '.esp-filters__item' );
			const input = item ? item.querySelector( 'input' ) : null;

			if ( item && input && ! input.checked ) {
				item.classList.toggle( 'is-empty', total === 0 );
			}
		} );
	};

	/**
	 * Fetch filtered results and swap them into the page.
	 */
	const request = async () => {
		const params = collect();
		const url = `${ restUrl }?${ params.toString() }`;

		if ( controller ) {
			controller.abort();
		}

		controller = new AbortController();

		results.classList.add( 'is-loading' );

		if ( status ) {
			status.hidden = false;
			status.textContent = strings.loading || '';
		}

		try {
			const response = await fetch( url, {
				headers: { Accept: 'application/json' },
				signal: controller.signal,
				credentials: 'same-origin',
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const payload = await response.json();
			const wrapper = document.createElement( 'div' );

			// The route returns the card grid plus its pagination, exactly the
			// markup the template renders — so the container keeps its own
			// class and `data-esp-results` hook while its children are swapped.
			wrapper.innerHTML = payload.html || '';
			results.replaceChildren( ...Array.from( wrapper.childNodes ) );

			if ( countLabel ) {
				countLabel.textContent = ( strings.results || '%s' ).replace( '%s', new Intl.NumberFormat( 'fa-IR' ).format( payload.found || 0 ) );
			}

			applyCounts( payload.counts );

			const query = params.toString();
			const nextUrl = query ? `${ window.location.pathname }?${ query }` : window.location.pathname;

			window.history.replaceState( { espFilters: true }, '', nextUrl );

			if ( status ) {
				status.hidden = true;
				status.textContent = '';
			}
		} catch ( error ) {
			if ( error.name === 'AbortError' ) {
				return;
			}

			// Network or server failure: fall back to a normal page load.
			if ( status ) {
				status.textContent = strings.error || '';
			}

			form.submit();

			return;
		} finally {
			results.classList.remove( 'is-loading' );
		}
	};

	/**
	 * Debounced request used by text inputs.
	 */
	const requestDebounced = () => {
		window.clearTimeout( debounceTimer );
		debounceTimer = window.setTimeout( request, 350 );
	};

	// Checkbox and select changes filter immediately.
	form.addEventListener( 'change', ( event ) => {
		if ( event.target instanceof HTMLInputElement || event.target instanceof HTMLSelectElement ) {
			request();
		}
	} );

	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		request();
	} );

	form.addEventListener( 'input', ( event ) => {
		if ( event.target instanceof HTMLInputElement && event.target.dataset.espFiltersSearch !== undefined ) {
			requestDebounced();
		}
	} );

	// The sort select lives in the toolbar but belongs to the form.
	document.querySelectorAll( SELECTORS.order ).forEach( ( select ) => {
		select.addEventListener( 'change', request );
	} );

	// Mobile filter drawer.
	const toggle = document.querySelector( SELECTORS.toggle );

	if ( toggle ) {
		toggle.addEventListener( 'click', () => {
			const isOpen = toggle.getAttribute( 'aria-expanded' ) === 'true';
			toggle.setAttribute( 'aria-expanded', isOpen ? 'false' : 'true' );
			form.classList.toggle( 'is-open', ! isOpen );
			root.classList.toggle( 'is-filtering', ! isOpen );
		} );
	}

	// Reset link keeps the base archive URL and clears the form state.
	const reset = form.querySelector( SELECTORS.reset );

	if ( reset ) {
		reset.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			form.querySelectorAll( 'input[type="checkbox"]' ).forEach( ( input ) => {
				input.checked = false;
			} );

			const search = form.querySelector( SELECTORS.search );

			if ( search ) {
				search.value = '';
			}

			request();
		} );
	}

	// Back/forward navigation restores the previous filter state.
	window.addEventListener( 'popstate', () => {
		window.location.reload();
	} );
};
