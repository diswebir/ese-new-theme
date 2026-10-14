/**
 * Erfan Sanat Pro — admin field behaviours.
 *
 * Vanilla ES6+, zero jQuery. Powers the native replacement for the JetEngine
 * field UI: media pickers, galleries, file selection, repeaters and the
 * searchable post/term pickers.
 *
 * @package ErfanSanatPro
 */

(() => {
	'use strict';

	const config = window.erfansanatAdmin || {};
	const strings = config.strings || {};
	const PERSIAN_DIGITS = '۰۱۲۳۴۵۶۷۸۹';

	/**
	 * Convert Latin digits to Persian numerals.
	 *
	 * @param {string|number} value Source value.
	 * @return {string} Converted value.
	 */
	const toPersianDigits = (value) => String(value).replace(/\d/g, (digit) => PERSIAN_DIGITS[Number(digit)]);

	/**
	 * Run a callback once the DOM is ready.
	 *
	 * @param {Function} callback Callback to run.
	 */
	const ready = (callback) => {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', callback);
			return;
		}

		callback();
	};

	/**
	 * Lazily create and memoise a `wp.media` frame per element.
	 *
	 * @param {HTMLElement} el      Owner element.
	 * @param {Object}      options Frame options.
	 * @return {Object|null} Media frame instance.
	 */
	const getFrame = (el, options) => {
		if (typeof window.wp === 'undefined' || typeof window.wp.media === 'undefined') {
			return null;
		}

		if (!el.esMediaFrame) {
			el.esMediaFrame = window.wp.media(options);
		} else {
			el.esMediaFrame.options.title = options.title;
			el.esMediaFrame.options.button = options.button;
			el.esMediaFrame.options.library = options.library;
		}

		return el.esMediaFrame;
	};

	/**
	 * Build an `<img>` preview without ever injecting remote markup.
	 *
	 * @param {string} url Image URL.
	 * @param {string} className CSS class name.
	 * @return {HTMLImageElement} Image element.
	 */
	const buildImage = (url, className) => {
		const image = document.createElement('img');
		image.src = url;
		image.alt = '';
		image.className = className;
		image.loading = 'lazy';

		return image;
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Single media picker
	 * ───────────────────────────────────────────────────────────────────── */

	/**
	 * Initialise one single-image picker.
	 *
	 * @param {HTMLElement} root Picker root element.
	 */
	const initMediaField = (root) => {
		const input = root.querySelector('[data-es-media-input]');
		const box = root.querySelector('[data-es-media-box]');
		const selectButton = root.querySelector('[data-es-media-select]');
		const removeButton = root.querySelector('[data-es-media-remove]');

		if (!input || !box || !selectButton || !removeButton) {
			return;
		}

		const empty = box.querySelector('.es-media__empty');

		/**
		 * Apply a new picker value.
		 *
		 * @param {string} id  Attachment ID.
		 * @param {string} url Preview URL.
		 */
		const apply = (id, url) => {
			input.value = id;

			box.querySelectorAll('img').forEach((image) => image.remove());

			if (id && url) {
				box.prepend(buildImage(url, 'es-media__image'));
			}

			if (empty) {
				empty.hidden = Boolean(id && url);
			}

			removeButton.hidden = !id;
		};

		selectButton.addEventListener('click', () => {
			const frame = getFrame(root, {
				title: strings.selectImage || 'Select image',
				button: { text: strings.selectImage || 'Select image' },
				library: { type: 'image' },
				multiple: false,
			});

			if (!frame) {
				return;
			}

			frame.off('select');
			frame.on('select', () => {
				const attachment = frame.state().get('selection').first();

				if (!attachment) {
					return;
				}

				const data = attachment.toJSON();
				const url = (data.sizes && data.sizes.medium && data.sizes.medium.url) || data.url || '';

				apply(String(data.id || ''), url);
			});

			frame.open();
		});

		removeButton.addEventListener('click', () => apply('', ''));

		if (!input.value) {
			removeButton.hidden = true;
		}
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Gallery picker (comma separated attachment IDs)
	 * ───────────────────────────────────────────────────────────────────── */

	/**
	 * Initialise one gallery picker.
	 *
	 * @param {HTMLElement} root Gallery root element.
	 */
	const initGalleryField = (root) => {
		const input = root.querySelector('[data-es-gallery-input]');
		const list = root.querySelector('[data-es-gallery-list]');
		const addButton = root.querySelector('[data-es-gallery-add]');

		if (!input || !list || !addButton) {
			return;
		}

		/**
		 * Collect the current attachment IDs in display order.
		 *
		 * @return {string[]} Attachment IDs.
		 */
		const currentIds = () => Array.from(list.querySelectorAll('[data-es-gallery-item]')).map((item) => item.dataset.id);

		/**
		 * Write the ID list back into the hidden field.
		 */
		const sync = () => {
			input.value = currentIds().filter(Boolean).join(',');
		};

		/**
		 * Append one attachment tile.
		 *
		 * @param {number} id        Attachment ID.
		 * @param {string} thumbnail Thumbnail URL.
		 */
		const appendItem = (id, thumbnail) => {
			const item = document.createElement('li');
			item.className = 'es-gallery__item';
			item.dataset.esGalleryItem = '';
			item.dataset.id = String(id);

			if (thumbnail) {
				item.appendChild(buildImage(thumbnail, 'es-gallery__image'));
			}

			const remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'es-gallery__remove';
			remove.dataset.esGalleryRemove = '';
			remove.setAttribute('aria-label', strings.remove || 'Remove');
			remove.textContent = '×';

			item.appendChild(remove);
			list.appendChild(item);
		};

		addButton.addEventListener('click', () => {
			const frame = getFrame(root, {
				title: strings.selectImages || 'Select images',
				button: { text: strings.selectImages || 'Select images' },
				library: { type: 'image' },
				multiple: true,
			});

			if (!frame) {
				return;
			}

			const existing = currentIds();

			frame.off('select');
			frame.on('select', () => {
				frame.state().get('selection').forEach((attachment) => {
					const data = attachment.toJSON();
					const id = String(data.id || '');

					if (!id || existing.includes(id)) {
						return;
					}

					const thumbnail = (data.sizes && data.sizes.thumbnail && data.sizes.thumbnail.url) || data.url || '';
					appendItem(id, thumbnail);
					existing.push(id);
				});

				sync();
			});

			frame.open();
		});

		list.addEventListener('click', (event) => {
			const button = event.target.closest('[data-es-gallery-remove]');

			if (!button) {
				return;
			}

			const item = button.closest('[data-es-gallery-item]');

			if (item) {
				item.remove();
				sync();
			}
		});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * File URL field
	 * ───────────────────────────────────────────────────────────────────── */

	/**
	 * Initialise one file URL field.
	 *
	 * @param {HTMLElement} root Field root element.
	 */
	const initFileField = (root) => {
		const input = root.querySelector('[data-es-file-input]');
		const name = root.querySelector('[data-es-file-name]');
		const button = root.querySelector('[data-es-file-select]');

		if (!input || !name || !button) {
			return;
		}

		button.addEventListener('click', () => {
			const frame = getFrame(root, {
				title: strings.selectFile || 'Select file',
				button: { text: strings.selectFile || 'Select file' },
				library: {},
				multiple: false,
			});

			if (!frame) {
				return;
			}

			frame.off('select');
			frame.on('select', () => {
				const attachment = frame.state().get('selection').first();

				if (!attachment) {
					return;
				}

				const data = attachment.toJSON();
				input.value = data.url || '';
				name.textContent = data.filename || '';
			});

			frame.open();
		});

		input.addEventListener('change', () => {
			const parts = String(input.value).split('/');
			name.textContent = parts.length > 0 ? parts[parts.length - 1] : '';
		});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Repeater
	 * ───────────────────────────────────────────────────────────────────── */

	/**
	 * Initialise one repeater.
	 *
	 * @param {HTMLElement} root Repeater root element.
	 */
	const initRepeater = (root) => {
		const rows = root.querySelector('[data-es-rows]');
		const template = root.querySelector('[data-es-template]');
		const addButton = root.querySelector('[data-es-add]');
		const empty = root.querySelector('[data-es-empty]');

		if (!rows || !template || !addButton) {
			return;
		}

		let sequence = 0;

		/**
		 * Renumber every row so the stored array always reads item-0 … item-N.
		 */
		const reindex = () => {
			const items = Array.from(rows.querySelectorAll('[data-es-row]'));

			items.forEach((row, position) => {
				row.dataset.esItem = 'item-' + position;

				row.querySelectorAll('[name]').forEach((field) => {
					field.name = field.name.replace(/\[item-[^\]]+\]/, '[item-' + position + ']');
				});

				row.querySelectorAll('[id]').forEach((field) => {
					field.id = field.id.replace(/-item-[A-Za-z0-9_]+-/, '-item-' + position + '-');
				});

				const label = row.querySelector('[data-es-index]');

				if (label) {
					label.textContent = (strings.rowLabel || 'Row') + ' ' + toPersianDigits(position + 1);
				}

				const up = row.querySelector('[data-es-move="up"]');
				const down = row.querySelector('[data-es-move="down"]');

				if (up) {
					up.disabled = 0 === position;
				}

				if (down) {
					down.disabled = position === items.length - 1;
				}
			});

			if (empty) {
				empty.hidden = items.length > 0;
			}
		};

		/**
		 * Append a new empty row from the template.
		 */
		const addRow = () => {
			sequence += 1;

			const markup = template.innerHTML.split('__INDEX__').join('tmp-' + sequence);
			const holder = document.createElement('div');
			holder.innerHTML = markup;

			const row = holder.querySelector('[data-es-row]');

			if (!row) {
				return;
			}

			rows.appendChild(row);
			reindex();

			const focusable = row.querySelector('input, textarea, select');

			if (focusable) {
				focusable.focus();
			}
		};

		addButton.addEventListener('click', addRow);

		rows.addEventListener('click', (event) => {
			const row = event.target.closest('[data-es-row]');

			if (!row) {
				return;
			}

			const removeButton = event.target.closest('[data-es-remove]');

			if (removeButton) {
				const hasContent = Array.from(row.querySelectorAll('input, textarea, select')).some(
					(field) => 'hidden' !== field.type && '' !== String(field.value).trim()
				);

				if (hasContent && !window.confirm(strings.confirmRemove || 'Delete this row?')) {
					return;
				}

				row.remove();
				reindex();

				return;
			}

			const moveButton = event.target.closest('[data-es-move]');

			if (moveButton) {
				if ('up' === moveButton.dataset.esMove) {
					const previous = row.previousElementSibling;

					if (previous) {
						rows.insertBefore(row, previous);
					}
				} else {
					const next = row.nextElementSibling;

					if (next) {
						rows.insertBefore(next, row);
					}
				}

				reindex();
			}
		});

		reindex();
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Searchable post / term picker
	 * ───────────────────────────────────────────────────────────────────── */

	/** Monotonic picker instance counter, used to build unique DOM ids. */
	let instance = 0;

	/**
	 * Initialise one object picker.
	 *
	 * @param {HTMLElement} root Picker root element.
	 */
	const initObjectPicker = (root) => {		const chips = root.querySelector('[data-es-chips]');
		const search = root.querySelector('[data-es-object-input]');
		const results = root.querySelector('[data-es-results]');
		const spinner = root.querySelector('[data-es-spinner]');

		if (!chips || !search || !results) {
			return;
		}

		const inputName = root.dataset.inputName || '';
		const objectType = root.dataset.objectType || 'post';
		const supportsAbort = typeof window.AbortController !== 'undefined';

		instance += 1;
		root.dataset.esInstance = String(instance);

		let activeIndex = -1;
		let debounce = 0;
		let pendingRequest = null;

		/**
		 * Currently selected object IDs.
		 *
		 * @return {string[]} Selected IDs.
		 */
		const selectedIds = () => Array.from(chips.querySelectorAll('[data-es-chip-input]')).map((input) => String(input.value));

		/**
		 * Hide the results list.
		 */
		const closeResults = () => {
			results.hidden = true;
			results.innerHTML = '';
			search.setAttribute('aria-expanded', 'false');
			activeIndex = -1;
		};

		/**
		 * Add a chip for the chosen object.
		 *
		 * @param {number} id   Object ID.
		 * @param {string} text Label.
		 */
		const addChip = (id, text) => {
			const value = String(id);

			if (selectedIds().includes(value)) {
				return;
			}

			const chip = document.createElement('span');
			chip.className = 'es-chip';
			chip.dataset.esChip = '';
			chip.dataset.id = value;

			const label = document.createElement('span');
			label.className = 'es-chip__text';
			label.textContent = text;
			chip.appendChild(label);

			const remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'es-chip__remove';
			remove.dataset.esChipRemove = '';
			remove.setAttribute('aria-label', strings.remove || 'Remove');
			remove.innerHTML = '<span aria-hidden="true">&times;</span>';
			chip.appendChild(remove);

			const hidden = document.createElement('input');
			hidden.type = 'hidden';
			hidden.name = inputName + '[]';
			hidden.value = value;
			hidden.dataset.esChipInput = '';
			chip.appendChild(hidden);

			chips.appendChild(chip);
		};

		/**
		 * Render the result rows.
		 *
		 * @param {Array<Object>} items Result items.
		 */
		const renderResults = (items) => {
			results.innerHTML = '';
			activeIndex = -1;

			if (!items || 0 === items.length) {
				const message = document.createElement('li');
				message.className = 'es-object__message';
				message.textContent = strings.noResults || 'No results';
				results.appendChild(message);
				results.hidden = false;
				search.setAttribute('aria-expanded', 'true');

				return;
			}

			items.forEach((item, index) => {
				const option = document.createElement('li');
				option.className = 'es-object__result';
				option.setAttribute('role', 'option');
				option.setAttribute('aria-selected', 'false');
				option.id = 'es-result-' + root.dataset.esInstance + '-' + String(item.id);
				option.dataset.id = String(item.id);
				option.dataset.text = item.text;
				option.textContent = item.text;

				if (item.meta) {
					const meta = document.createElement('span');
					meta.className = 'es-object__result-meta';
					meta.textContent = item.meta;
					option.appendChild(meta);
				}

				results.appendChild(option);
			});

			results.hidden = false;
			search.setAttribute('aria-expanded', 'true');
		};

		/**
		 * Query the admin AJAX endpoint.
		 *
		 * @param {string} term Search phrase.
		 */
		const query = (term) => {
			if (spinner) {
				spinner.hidden = false;
			}

			if (pendingRequest && supportsAbort) {
				pendingRequest.abort();
			}

			pendingRequest = supportsAbort ? new AbortController() : null;

			const body = new URLSearchParams();
			body.set('action', 'erfansanat_search_objects');
			body.set('nonce', config.nonce || '');
			body.set('object', objectType);
			body.set('search', term);
			body.set('exclude', selectedIds().join(','));

			if ('term' === objectType) {
				body.set('taxonomy', root.dataset.taxonomy || '');
			} else {
				body.set('post_type', root.dataset.postType || '');
			}

			window
				.fetch(config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString(),
					signal: pendingRequest ? pendingRequest.signal : undefined,
				})
				.then((response) => response.json())
				.then((payload) => {
					if (!payload || !payload.success || !payload.data) {
						renderResults([]);

						return;
					}

					renderResults(payload.data.items || []);
				})
				.catch((error) => {
					// Aborted requests are superseded by a newer keystroke.
					if (error && 'AbortError' === error.name) {
						return;
					}

					renderResults([]);
				})
				.finally(() => {
					if (spinner) {
						spinner.hidden = true;
					}
				});
		};

		search.addEventListener('input', () => {
			window.clearTimeout(debounce);

			const term = search.value.trim();

			if (term.length < 2) {
				closeResults();

				return;
			}

			debounce = window.setTimeout(() => query(term), 250);
		});

		search.addEventListener('keydown', (event) => {
			const options = Array.from(results.querySelectorAll('.es-object__result'));

			if ('ArrowDown' === event.key) {
				event.preventDefault();

				if (options.length > 0) {
					activeIndex = (activeIndex + 1) % options.length;
					highlight(options);
				}

				return;
			}

			if ('ArrowUp' === event.key) {
				event.preventDefault();

				if (options.length > 0) {
					activeIndex = activeIndex <= 0 ? options.length - 1 : activeIndex - 1;
					highlight(options);
				}

				return;
			}

			if ('Escape' === event.key) {
				closeResults();

				return;
			}

			if ('Enter' === event.key && activeIndex >= 0 && options[activeIndex]) {
				event.preventDefault();
				choose(options[activeIndex]);
			}
		});

		/**
		 * Highlight the active option.
		 *
		 * @param {HTMLElement[]} options Option elements.
		 */
		const highlight = (options) => {
			options.forEach((option, index) => {
				const isActive = index === activeIndex;
				option.setAttribute('aria-selected', isActive ? 'true' : 'false');

				if (isActive) {
					search.setAttribute('aria-activedescendant', option.id);
					option.scrollIntoView({ block: 'nearest' });
				}
			});
		};

		/**
		 * Commit an option into a chip.
		 *
		 * @param {HTMLElement} option Option element.
		 */
		const choose = (option) => {
			addChip(option.dataset.id, option.dataset.text || option.textContent);
			search.value = '';
			closeResults();
			search.focus();
		};

		results.addEventListener('pointerdown', (event) => {
			event.preventDefault();

			const option = event.target.closest('.es-object__result');

			if (option) {
				choose(option);
			}
		});

		chips.addEventListener('click', (event) => {
			const button = event.target.closest('[data-es-chip-remove]');

			if (!button) {
				return;
			}

			const chip = button.closest('[data-es-chip]');

			if (chip) {
				chip.remove();
			}
		});

		search.addEventListener('blur', () => {
			window.setTimeout(closeResults, 150);
		});
	};

	/* ─────────────────────────────────────────────────────────────────────
	 * Boot
	 * ───────────────────────────────────────────────────────────────────── */

	ready(() => {
		document.querySelectorAll('[data-es-media]').forEach(initMediaField);
		document.querySelectorAll('[data-es-gallery]').forEach(initGalleryField);
		document.querySelectorAll('[data-es-file]').forEach(initFileField);
		document.querySelectorAll('[data-es-repeater]').forEach(initRepeater);
		document.querySelectorAll('[data-es-object]').forEach(initObjectPicker);
	});
})();
