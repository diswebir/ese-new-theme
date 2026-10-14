/**
 * Erfan Sanat Pro — meta box admin script (vanilla, zero jQuery).
 *
 * Enhances the server rendered fields:
 *   - single image pickers (`wp.media`),
 *   - galleries with ordering,
 *   - post / product relation search through `admin-ajax.php`,
 *   - repeaters (add, remove, reorder).
 *
 * Every field keeps working without this script; it only removes friction.
 *
 * @package ErfanSanatPro
 */

/* global ESP_ADMIN, wp */

const config = window.ESP_ADMIN || {};
const strings = config.strings || {};

/**
 * Open the WordPress media library and return the selected attachments.
 *
 * @param {Object}   options            Frame configuration.
 * @param {string}   options.title      Frame title.
 * @param {boolean}  options.multiple   Whether several items may be selected.
 * @param {boolean}  options.imagesOnly Restrict to images.
 * @param {Function} onSelect           Receives the selected attachments.
 */
const openMediaFrame = ( options, onSelect ) => {
	if ( typeof wp === 'undefined' || ! wp.media ) {
		return;
	}

	const frame = wp.media( {
		title: options.title,
		library: { type: options.imagesOnly === false ? undefined : 'image' },
		multiple: Boolean( options.multiple ),
		button: { text: options.buttonText || strings.selectImage },
	} );

	frame.on( 'select', () => {
		const selection = frame.state().get( 'selection' );
		const items = [];

		selection.each( ( attachment ) => {
			items.push( attachment.toJSON() );
		} );

		onSelect( items );
	} );

	frame.open();
};

/**
 * Build a preview element for an attachment.
 *
 * @param {Object} attachment Media attachment JSON.
 * @return {HTMLImageElement} Preview image.
 */
const buildPreview = ( attachment ) => {
	const sizes = attachment.sizes || {};
	const source = ( sizes.medium && sizes.medium.url ) || attachment.url;
	const image = document.createElement( 'img' );

	image.src = source;
	image.alt = attachment.alt || '';
	image.className = 'esp-media__image';

	return image;
};

/* -------------------------------------------------------------------------
 * Single image fields
 * ---------------------------------------------------------------------- */

const initMediaFields = () => {
	document.querySelectorAll( '[data-esp-media]' ).forEach( ( field ) => {
		const input = field.querySelector( '.esp-media__input' );
		const preview = field.querySelector( '.esp-media__preview' );
		const selectButton = field.querySelector( '.esp-media__select' );
		const removeButton = field.querySelector( '.esp-media__remove' );

		if ( ! input || ! preview || ! selectButton ) {
			return;
		}

		selectButton.addEventListener( 'click', () => {
			openMediaFrame(
				{
					title: strings.selectImage,
					multiple: false,
				},
				( items ) => {
					const attachment = items[ 0 ];

					if ( ! attachment ) {
						return;
					}

					input.value = String( attachment.id );
					preview.innerHTML = '';
					preview.appendChild( buildPreview( attachment ) );
					preview.hidden = false;

					if ( removeButton ) {
						removeButton.hidden = false;
					}
				}
			);
		} );

		if ( removeButton ) {
			removeButton.addEventListener( 'click', ( event ) => {
				event.preventDefault();
				input.value = '';
				preview.innerHTML = '';
				preview.hidden = true;
				removeButton.hidden = true;
			} );
		}
	} );
};

/* -------------------------------------------------------------------------
 * Multi image galleries
 * ---------------------------------------------------------------------- */

const initMediaLists = () => {
	document.querySelectorAll( '[data-esp-media-list]' ).forEach( ( list ) => {
		const input = list.querySelector( '.esp-media-list__input' );
		const items = list.querySelector( '.esp-media-list__items' );
		const addButton = list.querySelector( '.esp-media-list__add' );
		// `data-max` is the field's own ceiling; `config.maxItems` is the house
		// default for galleries that do not declare one.
		const max = parseInt( list.dataset.max ?? '0', 10 ) || parseInt( config.maxItems ?? '0', 10 ) || 0;

		if ( ! input || ! items || ! addButton ) {
			return;
		}

		const sync = () => {
			const ids = Array.from( items.querySelectorAll( '.esp-media-list__item' ) )
				.filter( ( item ) => ! item.hidden )
				.map( ( item ) => item.dataset.id )
				.filter( ( id ) => id && id !== '0' );

			input.value = ids.join( ',' );
		};

		const removeItem = ( item ) => {
			item.remove();
			sync();
		};

		const move = ( item, direction ) => {
			const sibling = direction < 0 ? item.previousElementSibling : item.nextElementSibling;

			if ( ! sibling ) {
				return;
			}

			if ( direction < 0 ) {
				items.insertBefore( item, sibling );
			} else {
				items.insertBefore( sibling, item );
			}

			sync();
		};

		items.addEventListener( 'click', ( event ) => {
			const target = event.target;

			if ( ! ( target instanceof HTMLElement ) ) {
				return;
			}

			const item = target.closest( '.esp-media-list__item' );

			if ( ! item ) {
				return;
			}

			if ( target.classList.contains( 'esp-media-list__remove' ) ) {
				event.preventDefault();

				if ( ! window.confirm( strings.confirmDelete ) ) {
					return;
				}

				removeItem( item );

				return;
			}

			if ( target.classList.contains( 'esp-media-list__up' ) ) {
				event.preventDefault();
				move( item, -1 );

				return;
			}

			if ( target.classList.contains( 'esp-media-list__down' ) ) {
				event.preventDefault();
				move( item, 1 );
			}
		} );

		addButton.addEventListener( 'click', () => {
			const existing = items.querySelectorAll( '.esp-media-list__item:not([hidden])' );

			if ( max > 0 && existing.length >= max ) {
				window.alert( strings.limitReached || strings.error || '' );

				return;
			}

			openMediaFrame(
				{
					title: strings.chooseImages || strings.selectImage,
					multiple: true,
				},
				( attachments ) => {
					attachments.forEach( ( attachment ) => {
						const item = document.createElement( 'li' );

						item.className = 'esp-media-list__item';
						item.dataset.id = String( attachment.id );

						const preview = document.createElement( 'span' );
						preview.className = 'esp-media-list__preview';
						preview.appendChild( buildPreview( attachment ) );

						const title = document.createElement( 'span' );
						title.className = 'esp-media-list__title';
						title.textContent = attachment.title || '';

						const controls = document.createElement( 'span' );
						controls.className = 'esp-media-list__controls';
						controls.innerHTML = '<button type="button" class="button-link esp-media-list__up" aria-label="' + ( strings.up || 'up' ) + '">&uarr;</button>' +
							'<button type="button" class="button-link esp-media-list__down" aria-label="' + ( strings.down || 'down' ) + '">&darr;</button>' +
							'<button type="button" class="button-link esp-media-list__remove" aria-label="' + ( strings.remove || 'remove' ) + '">&times;</button>';

						item.append( preview, title, controls );
						items.appendChild( item );
					} );

					sync();
				}
			);
		} );

		sync();
	} );
};

/* -------------------------------------------------------------------------
 * Post relations
 * ---------------------------------------------------------------------- */

const initRelations = () => {
	document.querySelectorAll( '[data-esp-relation]' ).forEach( ( root ) => {
		const input = root.querySelector( '.esp-relation__search' );
		const results = root.querySelector( '.esp-relation__results' );
		const items = root.querySelector( '.esp-relation__items' );
		const postType = root.dataset.postType || '';

		if ( ! input || ! results || ! items ) {
			return;
		}

		let timer = null;

		const selectedIds = () => Array.from( items.querySelectorAll( '.esp-relation__item' ) )
			.map( ( item ) => item.dataset.id )
			.filter( ( id ) => id && id !== '0' );

		const addItem = ( result ) => {
			if ( selectedIds().includes( String( result.id ) ) ) {
				return;
			}

			const item = document.createElement( 'li' );

			item.className = 'esp-relation__item';
			item.dataset.id = String( result.id );
			item.dataset.type = result.type || '';

			const title = document.createElement( 'span' );
			title.className = 'esp-relation__title';
			title.textContent = result.title;

			const remove = document.createElement( 'button' );
			remove.type = 'button';
			remove.className = 'button-link esp-relation__remove';
			remove.setAttribute( 'aria-label', strings.remove || 'remove' );
			remove.innerHTML = '&times;';

			const hidden = document.createElement( 'input' );
			hidden.type = 'hidden';
			hidden.name = `${ root.dataset.name || '' }[]`;
			hidden.value = String( result.id );

			item.append( title, remove, hidden );
			items.appendChild( item );
		};

		const search = async ( term ) => {
			if ( term.length < 2 ) {
				results.hidden = true;
				results.innerHTML = '';

				return;
			}

			results.hidden = false;
			results.innerHTML = '<li class="esp-relation__message">' + ( strings.searching || '' ) + '</li>';

			const url = new URL( config.ajaxUrl );
			url.searchParams.set( 'action', 'esp_admin_search' );
			url.searchParams.set( 'nonce', config.nonce );
			url.searchParams.set( 'post_type', postType );
			url.searchParams.set( 'q', term );

			try {
				const response = await fetch( url.toString(), { credentials: 'same-origin' } );
				const payload = await response.json();

				results.innerHTML = '';

				if ( ! payload.success || ! payload.data || ! payload.data.results || payload.data.results.length === 0 ) {
					results.innerHTML = '<li class="esp-relation__message">' + ( strings.noResults || '' ) + '</li>';

					return;
				}

				payload.data.results.forEach( ( result ) => {
					const row = document.createElement( 'li' );
					const button = document.createElement( 'button' );

					button.type = 'button';
					button.className = 'esp-relation__result';
					button.innerHTML = '<span class="esp-relation__result-title"></span> <span class="esp-relation__result-type"></span>';
					button.querySelector( '.esp-relation__result-title' ).textContent = result.title;
					button.querySelector( '.esp-relation__result-type' ).textContent = result.status || '';

					button.addEventListener( 'click', () => {
						addItem( result );
						results.hidden = true;
						results.innerHTML = '';
						input.value = '';
					} );

					row.appendChild( button );
					results.appendChild( row );
				} );
			} catch ( error ) {
				results.innerHTML = '<li class="esp-relation__message">' + ( strings.error || '' ) + '</li>';
			}
		};

		input.addEventListener( 'input', () => {
			window.clearTimeout( timer );
			timer = window.setTimeout( () => search( input.value.trim() ), 300 );
		} );

		items.addEventListener( 'click', ( event ) => {
			const target = event.target;

			if ( target instanceof HTMLElement && target.classList.contains( 'esp-relation__remove' ) ) {
				event.preventDefault();

				if ( ! window.confirm( strings.confirmDelete ) ) {
					return;
				}

				const item = target.closest( '.esp-relation__item' );

				if ( item ) {
					item.remove();
				}
			}
		} );

		// One shared listener per document, not one per relation root.
		document.addEventListener( 'click', ( event ) => {
			if ( ! root.contains( event.target ) ) {
				results.hidden = true;
				results.innerHTML = '';
			}
		} );
	} );
};

/* -------------------------------------------------------------------------
 * Repeaters
 * ---------------------------------------------------------------------- */

const initRepeaters = () => {
	document.querySelectorAll( '[data-esp-repeater]' ).forEach( ( root ) => {
		const rows = root.querySelector( '[data-rows]' );
		const addButton = root.querySelector( '.esp-repeater__add' );
		const template = root.querySelector( 'template.esp-repeater__template' );

		if ( ! rows || ! addButton || ! template ) {
			return;
		}

		let next = parseInt( root.dataset.next ?? '0', 10 ) || 0;

		const move = ( row, direction ) => {
			const sibling = direction < 0 ? row.previousElementSibling : row.nextElementSibling;

			if ( ! sibling ) {
				return;
			}

			if ( direction < 0 ) {
				rows.insertBefore( row, sibling );
			} else {
				rows.insertBefore( sibling, row );
			}
		};

		addButton.addEventListener( 'click', () => {
			const html = template.innerHTML.split( '__INDEX__' ).join( String( next ) );
			const holder = document.createElement( 'div' );

			holder.innerHTML = html;

			const row = holder.firstElementChild;

			if ( ! row ) {
				return;
			}

			row.hidden = false;
			rows.appendChild( row );
			next += 1;

			const firstInput = row.querySelector( 'input, textarea' );

			if ( firstInput ) {
				firstInput.focus();
			}
		} );

		rows.addEventListener( 'click', ( event ) => {
			const target = event.target;

			if ( ! ( target instanceof HTMLElement ) ) {
				return;
			}

			const row = target.closest( '.esp-repeater__row' );

			if ( ! row ) {
				return;
			}

			if ( target.classList.contains( 'esp-repeater__remove' ) ) {
				event.preventDefault();

				if ( ! window.confirm( strings.confirmDelete ) ) {
					return;
				}

				row.remove();

				return;
			}

			if ( target.classList.contains( 'esp-repeater__up' ) ) {
				event.preventDefault();
				move( row, -1 );

				return;
			}

			if ( target.classList.contains( 'esp-repeater__down' ) ) {
				event.preventDefault();
				move( row, 1 );
			}
		} );
	} );
};

/* -------------------------------------------------------------------------
 * Boot
 * ---------------------------------------------------------------------- */

const boot = () => {
	initMediaFields();
	initMediaLists();
	initRelations();
	initRepeaters();
};

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
} else {
	boot();
}
