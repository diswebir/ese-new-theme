/**
 * Swiper initialisation.
 *
 * Swiper is loaded from `assets/vendor/swiper/` only when the request renders
 * a slider, and every slider is declared in markup with `data-esp-slider`, so
 * this module never needs to know a specific template.
 *
 * @package ErfanSanatPro
 */

/**
 * Swiper instance of the global bundle.
 *
 * @return {Object|null} Swiper constructor.
 */
const getSwiper = () => ( typeof window.Swiper === 'function' ? window.Swiper : null );

/**
 * Read a numeric data attribute with a fallback.
 *
 * @param {HTMLElement} element Target element.
 * @param {string}      name    Attribute name without the data- prefix.
 * @param {number}      fallback Default value.
 * @return {number} Parsed value.
 */
const number = ( element, name, fallback ) => {
	const value = parseFloat( element.dataset[ name ] ?? '' );

	return Number.isFinite( value ) ? value : fallback;
};

/**
 * Build the common Swiper configuration for a container.
 *
 * @param {HTMLElement} root Slider root element.
 * @return {Object} Swiper options.
 */
const buildOptions = ( root ) => {
	const desktop = number( root, 'slidesDesktop', 3 );
	const tablet = number( root, 'slidesTablet', 2 );
	const mobile = number( root, 'slidesMobile', 1.1 );
	const autoplay = root.dataset.autoplay === '1';

	return {
		slidesPerView: mobile,
		spaceBetween: 16,
		watchOverflow: true,
		keyboard: { enabled: true },
		a11y: { enabled: true },
		breakpoints: {
			640: { slidesPerView: tablet, spaceBetween: 18 },
			1024: { slidesPerView: desktop, spaceBetween: 24 },
		},
		navigation: {
			prevEl: root.querySelector( '[data-slider-prev]' ),
			nextEl: root.querySelector( '[data-slider-next]' ),
		},
		pagination: {
			el: root.querySelector( '[data-slider-pagination]' ),
			clickable: true,
		},
		autoplay: autoplay ? { delay: 6000, disableOnInteraction: true } : false,
	};
};

/**
 * Initialise the project sliders.
 */
const initProjectSliders = ( Swiper ) => {
	document.querySelectorAll( '[data-esp-slider]' ).forEach( ( root ) => {
		const container = root.querySelector( '.swiper' );

		if ( ! container ) {
			return;
		}

		// The pagination element is a sibling of the slides inside the slider.
		const paginationEl = root.querySelector( '[data-slider-pagination]' );
		const options = buildOptions( root );

		if ( ! paginationEl ) {
			options.pagination = false;
		}

		new Swiper( container, options ); // eslint-disable-line no-new
	} );
};

/**
 * Initialise project galleries (main slider + thumbnail controller + lightbox).
 */
const initGalleries = ( Swiper ) => {
	document.querySelectorAll( '[data-esp-gallery]' ).forEach( ( root ) => {
		const main = root.querySelector( '.esp-gallery__main' );
		const thumbs = root.querySelector( '.esp-gallery__thumbs' );

		if ( ! main ) {
			return;
		}

		let thumbsSwiper = null;

		if ( thumbs ) {
			thumbsSwiper = new Swiper( thumbs, { // eslint-disable-line no-new
				slidesPerView: 4,
				spaceBetween: 10,
				watchSlidesProgress: true,
				slideToClickedSlide: true,
				breakpoints: {
					768: { slidesPerView: 6 },
				},
			} );
		}

		new Swiper( main, { // eslint-disable-line no-new
			slidesPerView: 1,
			spaceBetween: 0,
			speed: 450,
			keyboard: { enabled: true },
			a11y: { enabled: true },
			thumbs: thumbsSwiper ? { swiper: thumbsSwiper } : undefined,
			navigation: {
				prevEl: root.querySelector( '[data-slider-prev]' ),
				nextEl: root.querySelector( '[data-slider-next]' ),
			},
		} );
	} );
};

/**
 * Initialise every slider on the page.
 */
export const initSliders = () => {
	const Swiper = getSwiper();

	if ( ! Swiper ) {
		return;
	}

	initProjectSliders( Swiper );
	initGalleries( Swiper );
};
