/**
 * Live Google snippet preview + quick content analysis in the editor.
 */
var I18N = (window.sanirmaAdmin && window.sanirmaAdmin.i18n) || {};
function t(key, fallback) { return I18N[key] || fallback; }
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
	}

	ready(function () {
		var box = document.querySelector('.snr-seo');
		if (!box) { return; }

		var titleInput = document.getElementById('sanirma_seo_title');
		var descInput = document.getElementById('sanirma_seo_desc');
		var keywordInput = document.getElementById('sanirma_seo_keyword');
		var previewTitle = box.querySelector('.snr-seo__title');
		var previewDesc = box.querySelector('.snr-seo__desc');
		var list = box.querySelector('.snr-seo__list');

		function postTitle() {
			var field = document.getElementById('title');
			if (field) { return field.value; }
			if (window.wp && wp.data && wp.data.select('core/editor')) {
				return wp.data.select('core/editor').getEditedPostAttribute('title') || '';
			}
			return previewTitle.getAttribute('data-fallback') || '';
		}

		function postContent() {
			if (window.wp && wp.data && wp.data.select && wp.data.select('core/editor')) {
				var value = wp.data.select('core/editor').getEditedPostAttribute('content');
				if (value) { return typeof value === 'string' ? value : String(value); }
			}
			var area = document.getElementById('content');
			if (area && area.value) { return area.value; }
			/* Block editor DOM fallback (works even when wp.data is unavailable). */
			var canvas = document.querySelector('.block-editor-writing-flow, .editor-styles-wrapper, iframe[name="editor-canvas"]');
			if (canvas && canvas.tagName === 'IFRAME') {
				try { canvas = canvas.contentDocument.body; } catch (err) { canvas = null; }
			}
			if (canvas) { return canvas.innerText || ''; }
			var tinymce = window.tinymce && window.tinymce.get('content');
			return tinymce ? tinymce.getContent({ format: 'text' }) : '';
		}

		function counter(input) {
			var hint = input.parentNode.querySelector('.snr-seo__count');
			if (!hint) { return; }
			var max = parseInt(input.getAttribute('data-counter'), 10) || 60;
			var len = input.value.length;
			hint.textContent = len.toLocaleString('fa-IR');
			var wrap = hint.parentNode;
			wrap.classList.toggle('is-over', len > max);
			wrap.classList.toggle('is-good', len > max * 0.5 && len <= max);
		}

		function analyse() {
			var title = (titleInput.value || postTitle()).trim();
			var desc = (descInput.value || previewDesc.getAttribute('data-fallback') || '').trim();
			var keyword = (keywordInput.value || '').trim().toLowerCase();
			var content = postContent().replace(/<[^>]+>/g, ' ');
			var words = content.trim() ? content.trim().split(/\s+/).length : 0;
			var checks = [];

			checks.push({
				ok: title.length >= 15 && title.length <= 70,
				text: t('titleLen', 'طول عنوان:') + ' ' + title.length.toLocaleString('fa-IR') + ' کاراکتر (مناسب: ۱۵ تا ۷۰)'
			});
			checks.push({
				ok: desc.length >= 70 && desc.length <= 165,
				text: t('descLen', 'طول توضیحات:') + ' ' + desc.length.toLocaleString('fa-IR') + ' کاراکتر (مناسب: ۷۰ تا ۱۶۰)'
			});
			checks.push({
				ok: words >= 200,
				warn: words >= 80,
				text: t('words', 'تعداد کلمات محتوا:') + ' ' + words.toLocaleString('fa-IR')
			});

			if (keyword) {
				checks.push({ ok: title.toLowerCase().indexOf(keyword) !== -1, text: t('kwTitle', 'کلیدواژه در عنوان') });
				checks.push({ ok: desc.toLowerCase().indexOf(keyword) !== -1, text: t('kwDesc', 'کلیدواژه در توضیحات متا') });
				checks.push({ ok: content.toLowerCase().indexOf(keyword) !== -1, text: t('kwBody', 'کلیدواژه در متن محتوا') });
			} else {
				checks.push({ ok: false, warn: true, text: t('kwMissing', 'کلیدواژه اصلی تعیین نشده است') });
			}

			var img = document.querySelector('#postimagediv img, .editor-post-featured-image img, .editor-post-featured-image__preview img');
			checks.push({ ok: !!img, text: t('thumb', 'تصویر شاخص') });

			list.innerHTML = checks.map(function (c) {
				var cls = c.ok ? 'is-ok' : (c.warn ? 'is-warn' : 'is-bad');
				return '<li class="' + cls + '">' + c.text + '</li>';
			}).join('');
		}

		function sync() {
			previewTitle.textContent = titleInput.value || postTitle() || previewTitle.getAttribute('data-fallback');
			previewDesc.textContent = descInput.value || previewDesc.getAttribute('data-fallback');
			counter(titleInput);
			counter(descInput);
			analyse();
		}

		[titleInput, descInput, keywordInput].forEach(function (el) {
			if (el) { el.addEventListener('input', sync); }
		});
		sync();
		window.setInterval(analyse, 4000);
	});
})();
