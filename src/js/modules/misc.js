/**
 * Small progressive enhancements: back to top button and lazy in-page anchors.
 *
 * @package ErfanSanatPro
 */

const SELECTORS = {
	toTop: '[data-esp-to-top]',
};

/**
 * Initialise the miscellaneous enhancements.
 */
export const initMisc = () => {
	const toTop = document.querySelector( SELECTORS.toTop );

	if ( toTop instanceof HTMLButtonElement ) {
		const syncVisibility = () => {
			const visible = window.scrollY > 600;

			toTop.hidden = ! visible;
		};

		syncVisibility();
		window.addEventListener( 'scroll', syncVisibility, { passive: true } );

		toTop.addEventListener( 'click', () => {
			window.scrollTo( {
				top: 0,
				behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth',
			} );
		} );
	}

	// External links open safely, internal anchors scroll smoothly.
	document.querySelectorAll( '.esp-prose a[href^="http"]' ).forEach( ( link ) => {
		try {
			const url = new URL( link.href, window.location.href );

			if ( url.hostname !== window.location.hostname ) {
				link.setAttribute( 'rel', 'noopener noreferrer' );
			}
		} catch ( error ) {
			// Malformed URL: leave the link untouched.
		}
	} );
};
