/**
 * Header behaviour: sticky state, mobile navigation, search panel and the
 * language switcher dropdown.
 *
 * @package ErfanSanatPro
 */

const SELECTORS = {
	header: '[data-esp-header]',
	navToggle: '[data-esp-nav-toggle]',
	mobileNav: '[data-esp-mobile-nav]',
	searchToggle: '[data-esp-search-toggle]',
	searchPanel: '[data-esp-search-panel]',
	searchInput: '[data-esp-search-input]',
	lang: '[data-esp-lang]',
	langToggle: '[data-esp-lang-toggle]',
	langList: '[data-esp-lang-list]',
	menuItemHasChildren: '.esp-menu .menu-item-has-children > a',
};

/**
 * Toggle a panel and keep the triggering button's ARIA state in sync.
 *
 * @param {HTMLElement} panel  Panel element.
 * @param {HTMLElement} toggle Trigger element.
 * @param {boolean}     open   Desired state.
 */
const setPanelState = ( panel, toggle, open ) => {
	panel.hidden = ! open;
	toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
};

/**
 * Initialise header interactions.
 */
export const initHeader = () => {
	const header = document.querySelector( SELECTORS.header );

	// Sticky shadow state.
	if ( header ) {
		const syncStuck = () => {
			header.classList.toggle( 'esp-header--stuck', window.scrollY > 12 );
		};

		syncStuck();
		window.addEventListener( 'scroll', syncStuck, { passive: true } );
	}

	// Mobile navigation drawer.
	const navToggle = document.querySelector( SELECTORS.navToggle );
	const mobileNav = document.querySelector( SELECTORS.mobileNav );

	if ( navToggle && mobileNav ) {
		navToggle.addEventListener( 'click', () => {
			const isOpen = navToggle.getAttribute( 'aria-expanded' ) === 'true';
			setPanelState( mobileNav, navToggle, ! isOpen );

			if ( ! isOpen ) {
				const firstLink = mobileNav.querySelector( 'a' );

				if ( firstLink ) {
					firstLink.focus( { preventScroll: true } );
				}
			}
		} );

		// Close the drawer when a link is used or Escape is pressed.
		mobileNav.addEventListener( 'click', ( event ) => {
			if ( event.target instanceof HTMLAnchorElement ) {
				setPanelState( mobileNav, navToggle, false );
			}
		} );

		document.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && ! mobileNav.hidden ) {
				setPanelState( mobileNav, navToggle, false );
				navToggle.focus();
			}
		} );
	}

	// Header search panel.
	const searchToggle = document.querySelector( SELECTORS.searchToggle );
	const searchPanel = document.querySelector( SELECTORS.searchPanel );

	if ( searchToggle && searchPanel ) {
		searchToggle.addEventListener( 'click', () => {
			const isOpen = searchToggle.getAttribute( 'aria-expanded' ) === 'true';

			setPanelState( searchPanel, searchToggle, ! isOpen );

			if ( ! isOpen ) {
				const input = searchPanel.querySelector( SELECTORS.searchInput );

				if ( input ) {
					input.focus( { preventScroll: true } );
				}
			}
		} );

		document.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && ! searchPanel.hidden ) {
				setPanelState( searchPanel, searchToggle, false );
				searchToggle.focus();
			}
		} );
	}

	// Language switcher dropdown.
	document.querySelectorAll( SELECTORS.lang ).forEach( ( container ) => {
		const toggle = container.querySelector( SELECTORS.langToggle );
		const list = container.querySelector( SELECTORS.langList );

		if ( ! toggle || ! list ) {
			return;
		}

		toggle.addEventListener( 'click', () => {
			const isOpen = toggle.getAttribute( 'aria-expanded' ) === 'true';
			setPanelState( list, toggle, ! isOpen );
		} );

		document.addEventListener( 'click', ( event ) => {
			if ( ! container.contains( event.target ) && ! list.hidden ) {
				setPanelState( list, toggle, false );
			}
		} );

		document.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && ! list.hidden ) {
				setPanelState( list, toggle, false );
				toggle.focus();
			}
		} );
	} );

	// Keyboard support for submenus: focus reveals the submenu (CSS), Escape
	// collapses it again.
	document.querySelectorAll( SELECTORS.menuItemHasChildren ).forEach( ( link ) => {
		link.addEventListener( 'keydown', ( event ) => {
			if ( event.key !== 'Escape' ) {
				return;
			}

			link.blur();
		} );
	} );
};
