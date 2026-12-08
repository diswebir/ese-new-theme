/**
 * Product metabox interactions: tabs, repeaters, media pickers, id-list pickers.
 * Everything degrades gracefully: without JS all panels stay visible.
 */
(function () {
	'use strict';

	var TEXT = {
		filePicked: 'فایل انتخاب شده است.',
		fileEmpty: 'فایلی انتخاب نشده است.',
		selectedOf: 'انتخاب‌شده از',
		rowsSuffix: 'ردیف',
		frameTitle: 'انتخاب فایل',
		frameButton: 'استفاده از این فایل',
		emptyResult: 'موردی با این عنوان پیدا نشد.',
		removeRow: 'این ردیف حذف شود؟'
	};

	// Localized payload from ProductMetaboxes::enqueueAdminAssets().
	var data = window.esPmbData || {};

	function all(selector, context) {
		return Array.prototype.slice.call((context || document).querySelectorAll(selector));
	}

	function escRe(value) {
		return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	function normalize(value) {
		return String(value)
			.toLowerCase()
			.replace(/ي/g, 'ی')
			.replace(/ك/g, 'ک')
			.replace(/\u200c/g, ' ')
			.replace(/\s+/g, ' ')
			.trim();
	}

	/* ------------------------------------------------------------------ tabs */

	function initTabs() {
		var root = document.querySelector('.es-pmb');
		if (!root) {
			return;
		}

		var buttons = all('[data-es-pmb-tab]', root);
		root.classList.add('js-ready');

		if (buttons.length === 0) {
			return;
		}

		var storageKey = 'esPmbActiveTab';

		function activate(slug, moveFocus) {
			var activeButton = null;

			buttons.forEach(function (button) {
				var isActive = button.getAttribute('data-es-pmb-tab') === slug;
				button.classList.toggle('is-active', isActive);
				button.setAttribute('aria-selected', isActive ? 'true' : 'false');
				button.tabIndex = isActive ? 0 : -1;
				if (isActive) {
					activeButton = button;
				}
			});

			all('[data-es-pmb-panel]', root).forEach(function (panel) {
				var isActive = panel.getAttribute('data-es-pmb-panel') === slug;
				panel.classList.toggle('is-active', isActive);
				panel.hidden = !isActive;
			});

			if (activeButton) {
				try {
					window.localStorage.setItem(storageKey, slug);
				} catch (error) {
					/* storage disabled: keep the tab in-memory only */
				}
				if (moveFocus) {
					activeButton.focus();
				}
			}

			return activeButton;
		}

		buttons.forEach(function (button, position) {
			button.addEventListener('click', function () {
				activate(button.getAttribute('data-es-pmb-tab'), false);
			});

			button.addEventListener('keydown', function (event) {
				var next = null;

				if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
					next = position + 1;
				} else if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
					next = position - 1;
				} else if (event.key === 'Home') {
					next = 0;
				} else if (event.key === 'End') {
					next = buttons.length - 1;
				}

				if (next === null) {
					return;
				}

				event.preventDefault();

				if (next < 0) {
					next = buttons.length - 1;
				}
				if (next >= buttons.length) {
					next = 0;
				}

				activate(buttons[next].getAttribute('data-es-pmb-tab'), true);
			});
		});

		var stored = null;
		try {
			stored = window.localStorage.getItem(storageKey);
		} catch (error) {
			stored = null;
		}

		var initial = buttons.filter(function (button) {
			return button.getAttribute('aria-selected') === 'true';
		})[0] || buttons[0];

		var known = stored ? buttons.filter(function (button) {
			return button.getAttribute('data-es-pmb-tab') === stored;
		})[0] : null;

		activate((known || initial).getAttribute('data-es-pmb-tab'), false);
	}

	/* -------------------------------------------------------------- repeaters */

	function initRepeaters() {
		all('[data-es-pmb-repeater]').forEach(function (repeater) {
			var rows = repeater.querySelector('[data-es-pmb-rows]');
			var template = repeater.querySelector('[data-es-pmb-template]');
			var addButton = repeater.querySelector('[data-es-pmb-add]');
			var emptyNote = repeater.querySelector('[data-es-pmb-empty]');
			var countLabel = repeater.querySelector('[data-es-pmb-count]');
			var key = template ? template.getAttribute('data-es-pmb-template') : '';

			if (!rows || !template) {
				return;
			}

			var namePattern = new RegExp('\\[' + escRe(key) + '\\]\\[\\d+\\]', 'g');
			var idPattern = new RegExp('es-pmb-' + escRe(key) + '-\\d+-', 'g');

			function rowNodes() {
				return Array.prototype.filter.call(rows.children, function (node) {
					return node.hasAttribute && node.hasAttribute('data-es-pmb-row');
				});
			}

			function nextIndex() {
				var stored = parseInt(repeater.getAttribute('data-es-pmb-next-index'), 10);
				return isNaN(stored) ? rowNodes().length : stored;
			}

			function renumber() {
				if (!key) {
					return;
				}

				all('[data-es-pmb-row]', rows).forEach(function (row, position) {
					all('[name], [id], [for]', row).forEach(function (field) {
						['name', 'id', 'for'].forEach(function (attribute) {
							var current = field.getAttribute(attribute);

							if (!current) {
								return;
							}

							var updated = current
								.replace(namePattern, '[' + key + '][' + position + ']')
								.replace(idPattern, 'es-pmb-' + key + '-' + position + '-');

							if (updated !== current) {
								field.setAttribute(attribute, updated);
							}
						});
					});
				});
			}

			function refresh() {
				renumber();

				var total = rowNodes().length;

				if (emptyNote) {
					emptyNote.classList.toggle('is-hidden', total > 0);
				}

				if (countLabel) {
					countLabel.textContent = toFa(total) + ' ' + TEXT.rowsSuffix;
				}
			}

			function appendRow() {
				var index = nextIndex();
				var holder = document.createElement('div');

				holder.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(index));

				var row = holder.firstElementChild;

				if (!row) {
					return;
				}

				rows.appendChild(row);
				repeater.setAttribute('data-es-pmb-next-index', String(index + 1));
				refresh();
				markDirty(null);

				var firstField = row.querySelector('input, textarea');

				if (firstField) {
					firstField.focus();
				}
			}

			if (addButton) {
				addButton.addEventListener('click', function (event) {
					event.preventDefault();
					appendRow();
				});
			}

			rows.addEventListener('click', function (event) {
				var remove = event.target.closest('[data-es-pmb-remove]');

				if (!remove) {
					return;
				}

				event.preventDefault();

				var row = remove.closest('[data-es-pmb-row]');

				if (row && window.confirm(TEXT.removeRow)) {
					row.parentNode.removeChild(row);
					refresh();
					markDirty(null);
				}
			});

			refresh();
		});
	}

	/* ----------------------------------------------------------------- media */

	function initMedia() {
		all('[data-es-pmb-media]').forEach(function (wrapper) {
			var input = wrapper.querySelector('.es-pmb-media__input');
			var status = wrapper.querySelector('[data-es-pmb-media-status]');
			var pick = wrapper.querySelector('.es-pmb-media__pick');
			var clear = wrapper.querySelector('.es-pmb-media__clear');

			if (!input) {
				return;
			}

			var isImage = wrapper.getAttribute('data-es-pmb-media') === 'image';

			function fileName(url) {
				var clean = String(url || '').split('?')[0].split('#')[0];
				var part = clean.substring(clean.lastIndexOf('/') + 1);

				try {
					part = decodeURIComponent(part);
				} catch (error) {
					part = part || '';
				}

				return part || clean;
			}

			function setStatus(isSet) {
				if (!status) {
					return;
				}

				var url = input.value.trim();
				var safe = /^https?:\/\/\S+$/i.test(url);

				status.classList.toggle('is-set', isSet);
				status.textContent = '';

				if (!isSet) {
					status.textContent = TEXT.fileEmpty;
					return;
				}

				if (isImage && safe) {
					var thumb = document.createElement('img');

					thumb.className = 'es-pmb-media__thumb';
					thumb.src = url;
					thumb.alt = '';
					thumb.loading = 'lazy';
					status.appendChild(thumb);
				}

				var name = document.createElement('span');

				name.className = 'es-pmb-media__name';
				name.textContent = fileName(url) || TEXT.filePicked;
				status.appendChild(name);

				if (!safe) {
					return;
				}

				var open = document.createElement('a');

				open.className = 'es-pmb-media__open';
				open.href = url;
				open.target = '_blank';
				open.rel = 'noopener noreferrer';
				open.textContent = t('open', 'مشاهده فایل');
				status.appendChild(open);
			}

			setStatus(input.value.trim() !== '');

			if (pick) {
				pick.addEventListener('click', function (event) {
					event.preventDefault();

					if (!window.wp || !window.wp.media) {
						input.focus();
						return;
					}

					var frame = window.wp.media({
						title: TEXT.frameTitle,
						button: { text: TEXT.frameButton },
						multiple: false,
						library: { type: wrapper.getAttribute('data-es-pmb-media') }
					});

					frame.on('select', function () {
						var attachment = frame.state().get('selection').first();

						if (!attachment) {
							return;
						}

						var data = attachment.toJSON();
						input.value = data.url || '';
						input.dispatchEvent(new Event('input', { bubbles: true }));
						setStatus(input.value !== '');
					});

					frame.open();
				});
			}

			if (clear) {
				clear.addEventListener('click', function (event) {
					event.preventDefault();
					input.value = '';
					input.dispatchEvent(new Event('input', { bubbles: true }));
					setStatus(false);
					input.focus();
				});
			}

			input.addEventListener('input', function () {
				setStatus(input.value.trim() !== '');
			});
		});
	}

	/* ---------------------------------------------------------------- pickers */

	function initPickers() {
		all('[data-es-pmb-picker]').forEach(function (picker) {
			var filter = picker.querySelector('[data-es-pmb-picker-filter]');
			var countLabel = picker.querySelector('[data-es-pmb-picker-count]');
			var list = picker.querySelector('.es-pmb-picker__list');
			var grid = picker.querySelector('.es-pmb-checkgrid');
			var host = list || grid;

			if (!host) {
				return;
			}

			var items = all(list ? 'option' : '.es-pmb-checkgrid__item', host).map(function (node) {
				return { node: node, text: normalize(node.textContent) };
			});

			if (items.length === 0) {
				return;
			}

			if (list) {
				list._esPmbOptions = items.map(function (item) {
					return item.node;
				});

				var form = list.form || list.closest('form');
				if (form) {
					form.addEventListener('submit', function () {
						items.forEach(function (item) {
							host.appendChild(item.node);
						});
					});
				}
			}

			var emptyNote = document.createElement('p');
			emptyNote.className = 'es-pmb-picker__empty';
			emptyNote.textContent = TEXT.emptyResult;
			emptyNote.hidden = true;
			host.parentNode.insertBefore(emptyNote, host.nextSibling);

			function isChecked(item) {
				if (item.node.tagName === 'OPTION') {
					return item.node.selected;
				}

				var box = item.node.querySelector('input[type="checkbox"]');
				return box ? box.checked : false;
			}

			function updateCount() {
				if (!countLabel) {
					return;
				}

				var selected = items.filter(isChecked).length;
				countLabel.textContent = toFa(selected) + ' ' + TEXT.selectedOf + ' ' + toFa(items.length);
			}

			function applyFilter(term) {
				var needle = normalize(term);
				var matches = 0;

				items.forEach(function (item) {
					var hit = needle === '' || item.text.indexOf(needle) !== -1;

					if (hit) {
						matches += 1;
					}

					// PMB-08: Safari ignores the `hidden` attribute on <option>.
					// Detach filtered options from the DOM and keep them for restore.
					if (item.node.tagName === 'OPTION') {
						if (hit) {
							if (!item.node.parentNode) {
								host.appendChild(item.node);
							}
						} else if (item.node.parentNode) {
							item.node.parentNode.removeChild(item.node);
						}
						return;
					}

					item.node.hidden = !hit;
				});

				emptyNote.hidden = matches > 0;
				updateCount();
			}

			if (filter) {
				filter.addEventListener('input', function () {
					applyFilter(filter.value);
				});

				filter.addEventListener('search', function () {
					applyFilter(filter.value);
				});
			}

			host.addEventListener('change', updateCount);

			updateCount();
		});
	}

	var t = function (key, fallback) {
		return (data.i18n && data.i18n[key]) || fallback || '';
	};

	function toFa(value) {
		return String(value).replace(/[0-9]/g, function (d) {
			return '۰۱۲۳۴۵۶۷۸۹'.charAt(parseInt(d, 10));
		});
	}

	function root() {
		return document.querySelector('[data-es-pmb]');
	}

	function markDirty(field) {
		if (field) {
			field.classList.add('is-dirty');
		}
		var wrap = root();
		if (!wrap) {
			return;
		}
		wrap.classList.add('is-dirty');
		var head = wrap.querySelector('.es-pmb__head-side');
		if (head && !head.querySelector('.es-pmb__dirty')) {
			var pill = document.createElement('span');
			pill.className = 'es-pmb__dirty';
			pill.textContent = t('dirty', 'تغییرات ذخیره‌نشده');
			head.appendChild(pill);
		}
	}

	function initSegmented() {
		var sale = (data.sale || {});

		all('[data-es-pmb-segmented]').forEach(function (group) {
			var key = group.getAttribute('data-es-pmb-segmented');
			var badge = document.querySelector('[data-es-pmb-sale-badge]');

			function sync() {
				var checked = group.querySelector('input[type="radio"]:checked');
				var mode = checked ? checked.value : '';

				Array.prototype.forEach.call(group.querySelectorAll('.es-pmb-segmented__item'), function (item) {
					var radio = item.querySelector('input[type="radio"]');
					item.classList.toggle('is-checked', !!radio && radio.checked);
					item.classList.remove('is-warning');
				});

				if (key === 'true_sale' && badge) {
					badge.classList.remove('is-on', 'is-off', 'is-auto');
					badge.classList.add(mode === 'true' ? 'is-on' : (mode === 'false' ? 'is-off' : 'is-auto'));
					var label = badge.querySelector('[data-es-pmb-sale-label]');
					var note = badge.querySelector('[data-es-pmb-sale-note]');
					if (label && sale.labels) {
						label.textContent = sale.labels[mode] || sale.labels[''] || '';
					}
					if (note && sale.notes) {
						note.textContent = sale.notes[mode] || sale.notes[''] || '';
					}
					var price = document.getElementById('_regular_price') || document.getElementById('_sale_price');
					if (mode === 'true' && price && price.value.trim() === '') {
						var item = group.querySelector('input[value="true"]');
						if (item && item.parentNode) {
							item.parentNode.classList.add('is-warning');
							item.parentNode.setAttribute('title', sale.noPrice || '');
						}
					}
				}
			}

			group.addEventListener('change', function () {
				sync();
				markDirty(group.closest('.es-pmb-field'));
			});

			sync();
		});
	}

	function initKeysToggle() {
		var wrap = root();
		var toggle = document.querySelector('[data-es-pmb-keys-toggle]');
		if (!wrap || !toggle) {
			return;
		}

		var text = toggle.querySelector('[data-es-pmb-keys-text]');
		var stored = null;

		try {
			stored = window.localStorage.getItem('esPmbShowKeys');
		} catch (e) {
			stored = null;
		}

		function apply(on) {
			wrap.classList.toggle('is-keys-visible', on);
			toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
			if (text) {
				text.textContent = on ? t('keysHide', 'پنهان کردن کلیدهای متا') : t('keysShow', 'نمایش کلیدهای متا');
			}
			try {
				window.localStorage.setItem('esPmbShowKeys', on ? '1' : '0');
			} catch (e) {
				return;
			}
		}

		apply(stored === '1');

		toggle.addEventListener('click', function () {
			apply(!wrap.classList.contains('is-keys-visible'));
		});

		all('[data-es-pmb-copy]').forEach(function (button) {
			button.addEventListener('click', function () {
				var value = button.textContent.replace(/—.*$/, '').trim();
				var copiedText = t('copied', 'کپی شد');
				var fallback = function () {
					var input = document.createElement('textarea');
					input.value = value;
					input.setAttribute('readonly', 'readonly');
					input.style.position = 'fixed';
					input.style.opacity = '0';
					document.body.appendChild(input);
					input.select();
					var copied = false;
					try {
						copied = document.execCommand('copy');
					} catch (error) {
						copied = false;
					}
					document.body.removeChild(input);
					return copied;
				};
				var showCopied = function (success) {
					if (!success) {
						return;
					}
					button.classList.add('is-copied');
					button.setAttribute('aria-label', copiedText + ': ' + value);
					window.setTimeout(function () {
						button.classList.remove('is-copied');
						button.removeAttribute('aria-label');
					}, 900);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(value).then(function () {
						showCopied(true);
					}).catch(function () {
						showCopied(fallback());
					});
				} else {
					showCopied(fallback());
				}
			});
		});
	}

	function initCounters() {
		all('.es-pmb-field').forEach(function (field) {
			var counter = field.querySelector('[data-es-pmb-count]');
			var rule = field.getAttribute('data-es-pmb-validate') || '';
			var warn = field.querySelector('[data-es-pmb-warn]');
			var control = field.querySelector('input[name^="es_meta["], textarea[name^="es_meta["]');

			if (!control) {
				return;
			}

			function checkValue() {
				var value = control.value.trim();

				if (counter) {
					var max = parseInt(counter.getAttribute('data-es-pmb-count'), 10) || 0;
					var min = parseInt(counter.getAttribute('data-es-pmb-count-min'), 10) || 0;
					var len = value.length;
					counter.textContent = toFa(len) + ' / ' + toFa(max);
					counter.classList.toggle('is-over', max > 0 && len > max);
					counter.classList.toggle('is-warn', min > 0 && len > 0 && len < min);
				}

				if (!warn) {
					return;
				}

				var message = '';
				if (value !== '') {
					if (rule === 'national' && !(/^(\d{13}|0)$/.test(value))) {
						message = t('warnNational', '');
					} else if (rule === 'gs1' && !/^\d{8,14}$/.test(value)) {
						message = t('warnGs1', '');
					} else if (rule === 'url' && !/^https?:\/\/\S+$/i.test(value)) {
						message = t('warnUrl', '');
					}
				}

				warn.textContent = message;
				if (message) {
					warn.removeAttribute('hidden');
				} else {
					warn.setAttribute('hidden', 'hidden');
				}
			}

			control.addEventListener('input', function () {
				checkValue();
				markDirty(field);
			});
			checkValue();
		});
	}

	function decorateRow(row) {
		if (!row || row.querySelector('.es-pmb-row__bar')) {
			return;
		}

		var bar = document.createElement('div');
		bar.className = 'es-pmb-row__bar';

		var index = document.createElement('span');
		index.className = 'es-pmb-row__index';
		bar.appendChild(index);

		var moves = document.createElement('div');
		moves.className = 'es-pmb-row__moves';

		[['up', 'arrow-up-alt2', t('moveUp', 'بالا')], ['down', 'arrow-down-alt2', t('moveDown', 'پایین')]].forEach(function (spec) {
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'es-pmb-row__move';
			btn.setAttribute('data-es-pmb-move', spec[0]);
			btn.setAttribute('aria-label', spec[2]);
			btn.setAttribute('title', spec[2]);
			btn.innerHTML = '<span class="dashicons dashicons-' + spec[1] + '" aria-hidden="true"></span>';
			btn.addEventListener('click', function () {
				var sibling = spec[0] === 'up' ? row.previousElementSibling : row.nextElementSibling;
				if (!sibling || !sibling.hasAttribute('data-es-pmb-row')) {
					return;
				}
				var repeater = row.closest('[data-es-pmb-repeater]');
				if (spec[0] === 'up') {
					row.parentNode.insertBefore(row, sibling);
				} else {
					row.parentNode.insertBefore(sibling, row);
				}
				if (repeater) {
					repeater.dispatchEvent(new CustomEvent('es-pmb:reorder'));
				}
				refreshRows(row.parentNode);
				markDirty(null);
			});
			moves.appendChild(btn);
		});

		bar.appendChild(moves);

		var remove = row.querySelector('[data-es-pmb-remove]');
		if (remove) {
			bar.appendChild(remove);
		}

		row.insertBefore(bar, row.firstChild);
		refreshRows(row.parentNode);
	}

	function refreshRows(host) {
		if (!host) {
			return;
		}
		var rows = Array.prototype.filter.call(host.children, function (node) {
			return node.hasAttribute && node.hasAttribute('data-es-pmb-row');
		});
		rows.forEach(function (row, i) {
			var index = row.querySelector('.es-pmb-row__index');
			if (index) {
				index.textContent = t('row', 'ردیف %s').replace('%s', toFa(i + 1));
			}
			var up = row.querySelector('[data-es-pmb-move="up"]');
			var down = row.querySelector('[data-es-pmb-move="down"]');
			if (up) {
				up.disabled = i === 0;
			}
			if (down) {
				down.disabled = i === rows.length - 1;
			}
		});
	}

	function initRows() {
		all('[data-es-pmb-rows]').forEach(function (host) {
			Array.prototype.forEach.call(host.children, function (node) {
				if (node.hasAttribute && node.hasAttribute('data-es-pmb-row')) {
					decorateRow(node);
				}
			});

			if (typeof window.MutationObserver !== 'function') {
				return;
			}

			var observer = new window.MutationObserver(function (records) {
				records.forEach(function (record) {
					Array.prototype.forEach.call(record.addedNodes || [], function (node) {
						if (node.nodeType === 1 && node.hasAttribute && node.hasAttribute('data-es-pmb-row')) {
							decorateRow(node);
						}
					});
					if (record.removedNodes && record.removedNodes.length > 0) {
						refreshRows(host);
					}
				});
			});

			observer.observe(host, { childList: true });
		});
	}

	function initChips() {
		all('[data-es-pmb-picker]').forEach(function (host) {
			var list = host.querySelector('.es-pmb-picker__list');
			var grid = host.querySelector('.es-pmb-checkgrid');
			var tools = host.querySelector('.es-pmb-picker__tools');

			if (grid) {
				var syncGrid = function () {
					Array.prototype.forEach.call(grid.querySelectorAll('.es-pmb-checkgrid__item'), function (item) {
						var box = item.querySelector('input[type="checkbox"]');
						item.classList.toggle('is-checked', !!box && box.checked);
					});
				};
				grid.addEventListener('change', function () {
					syncGrid();
					markDirty(host.closest('.es-pmb-field'));
				});
				syncGrid();
			}

			if (!list) {
				return;
			}

			var chips = document.createElement('div');
			chips.className = 'es-pmb-picker__chips';
			list.parentNode.insertBefore(chips, list);

			function getAllOptions() {
				return list._esPmbOptions ? list._esPmbOptions : Array.prototype.slice.call(list.options);
			}

			function renderChips() {
				chips.textContent = '';
				getAllOptions().forEach(function (option) {
					if (!option.selected) {
						return;
					}
					var chip = document.createElement('span');
					chip.className = 'es-pmb-chip';
					chip.appendChild(document.createTextNode(option.textContent.trim()));

					var x = document.createElement('button');
					x.type = 'button';
					x.className = 'es-pmb-chip__x';
					x.setAttribute('aria-label', t('clear', 'حذف'));
					x.textContent = '×';
					x.addEventListener('click', function () {
						option.selected = false;
						list.dispatchEvent(new Event('change', { bubbles: true }));
					});

					chip.appendChild(x);
					chips.appendChild(chip);
				});
			}

			list.addEventListener('change', function () {
				renderChips();
				markDirty(host.closest('.es-pmb-field'));
			});

			if (tools && host.querySelector('[data-es-pmb-picker-filter]')) {
				var filter = host.querySelector('[data-es-pmb-picker-filter]');

				var allBtn = document.createElement('button');
				allBtn.type = 'button';
				allBtn.className = 'es-pmb-picker__act';
				allBtn.textContent = t('selectAll', 'انتخاب همه نتایج');
				allBtn.addEventListener('click', function () {
					Array.prototype.forEach.call(list.options, function (option) {
						if (!option.hidden) {
							option.selected = true;
						}
					});
					list.dispatchEvent(new Event('change', { bubbles: true }));
				});

				var clearBtn = document.createElement('button');
				clearBtn.type = 'button';
				clearBtn.className = 'es-pmb-picker__act';
				clearBtn.textContent = t('clear', 'پاک کردن');
				clearBtn.addEventListener('click', function () {
					getAllOptions().forEach(function (option) {
						option.selected = false;
					});
					list.dispatchEvent(new Event('change', { bubbles: true }));
					filter.value = '';
					filter.dispatchEvent(new Event('search', { bubbles: true }));
				});

				tools.appendChild(allBtn);
				tools.appendChild(clearBtn);
			}

			renderChips();
		});
	}

	function init() {
		initTabs();
		initRepeaters();
		initMedia();
		initPickers();
		initSegmented();
		initKeysToggle();
		initCounters();
		initRows();
		initChips();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();