/**
 * AJAX forms — contact, RFQ / پیش‌فاکتور and newsletter.
 *
 * Progressive enhancement: the form keeps a real `action`/`method`, so without
 * JavaScript it still posts to admin-ajax (which renders the same JSON) and the
 * PHP layer stores the lead and mails the sales desk either way.
 */

import { $, $$, on, delegate, post, announce, i18n } from '../lib/dom.js';

/** Convert Persian/Arabic digits to ASCII. */
function toLatin(value) {
	return String(value)
		.replace(/[\u06F0-\u06F9]/g, (d) => String(d.charCodeAt(0) - 0x06f0))
		.replace(/[\u0660-\u0669]/g, (d) => String(d.charCodeAt(0) - 0x0660));
}

/** Iranian mobile numbers, with or without country code. */
export function isMobile(value) {
	return /^(?:\+98|0098|98|0)?9\d{9}$/.test(toLatin(value).replace(/[\s()-]/g, ''));
}

/** Iranian landline numbers (area code + number). */
export function isLandline(value) {
	return /^0\d{2,3}\d{7,8}$/.test(toLatin(value).replace(/[\s()-]/g, ''));
}

/** Iranian national ID (کد ملی) checksum. */
export function isNationalId(value) {
	const digits = toLatin(value).replace(/\D/g, '');

	if (digits.length !== 10 || /^(\d)\1{9}$/.test(digits)) {
		return false;
	}

	let sum = 0;

	for (let index = 0; index < 9; index += 1) {
		sum += Number(digits[index]) * (10 - index);
	}

	const remainder = sum % 11;
	const check = Number(digits[9]);

	return remainder < 2 ? check === remainder : check === 11 - remainder;
}

/** Validate a single field; returns an error message or an empty string. */
function validateField(field) {
	const value = field.value.trim();
	const rule = field.dataset.rule ?? '';
	const label = field.dataset.label ?? field.name;

	if (field.type === 'email') {
		if (value !== '' || field.required) {
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
				return `${label}: ${i18n.invalidEmail ?? 'ایمیل معتبر نیست.'}`;
			}
		}
	}

	if (field.type === 'tel' || rule === 'phone' || rule === 'mobile') {
		if (value !== '' || field.required) {
			if (!isMobile(value) && !isLandline(value)) {
				return `${label}: ${i18n.invalidPhone ?? 'شمارهٔ تماس معتبر نیست.'}`;
			}
		}
	}

	if (rule === 'national-id' && value !== '' && !isNationalId(value)) {
		return `${label}: ${i18n.invalidNationalId ?? 'کد ملی معتبر نیست.'}`;
	}

	if (rule === 'numeric' && value !== '' && !/^\d+$/.test(toLatin(value))) {
		return `${label}: ${i18n.invalidNumber ?? 'فقط عدد وارد کنید.'}`;
	}

	if (field.required && value === '' && !(field instanceof HTMLInputElement && field.type === 'checkbox')) {
		return `${label}: ${i18n.required ?? 'این فیلد الزامی است.'}`;
	}

	if (field.required && field instanceof HTMLInputElement && field.type === 'checkbox' && !field.checked) {
		return `${label}: ${i18n.required ?? 'این فیلد الزامی است.'}`;
	}

	return '';
}

/** Show or clear the inline error of a field. */
function setFieldError(field, message) {
	const wrapper = field.closest('.field') ?? field.closest('label') ?? field.parentElement;
	const errorNode = wrapper ? $('[data-field-error]', wrapper) : null;

	field.setAttribute('aria-invalid', message ? 'true' : 'false');

	if (errorNode) {
		errorNode.textContent = message;
		errorNode.hidden = !message;
	}
}

/** Feedback banner of a form. */
function setFeedback(form, message, status) {
	const node = form.querySelector('[data-form-feedback]');

	if (!node) {
		return;
	}

	node.textContent = message;
	node.hidden = !message;
	node.classList.toggle('form-feedback--error', status === 'error');
	node.classList.toggle('form-feedback--success', status === 'success');
}

/**
 * Quote drawer: product buttons and `?quote_product=` deep links fill the
 * hidden product field before the overlay opens.
 */
function initQuoteDrawer() {
	delegate(document, 'click', '[data-quote-product]', (event, trigger) => {
		const modal = document.getElementById(trigger.dataset.overlayOpen ?? 'erfan-quote');

		if (!modal) {
			return;
		}

		const field = $('[name="product_id"]', modal);
		const label = $('[data-quote-product-name]', modal);
		const name = trigger.dataset.quoteName ?? trigger.dataset.productName ?? '';

		if (field instanceof HTMLInputElement) {
			field.value = trigger.dataset.quoteProduct ?? '';
		}

		if (label instanceof HTMLElement) {
			label.textContent = name;
			label.hidden = name === '';
		}

		void event;
	});

	const requested = new URLSearchParams(window.location.search).get('quote_product');
	const modal = document.getElementById('erfan-quote');

	if (requested && modal) {
		const field = $('[name="product_id"]', modal);

		if (field instanceof HTMLInputElement) {
			field.value = requested;
		}

		modal.hidden = false;
		modal.classList.add('is-open');
		document.documentElement.classList.add('has-overlay');
	}
}

export function initForms() {
	initQuoteDrawer();

	$$('[data-ajax-form]').forEach((form) => {
		if (form.dataset.erfanForm === 'true') {
			return;
		}

		form.dataset.erfanForm = 'true';

		const action = form.dataset.action ?? 'erfan_contact';
		const submit = form.querySelector('[type="submit"]');
		const honeypot = form.querySelector('[name="erfan_hp"]');
		const timeField = form.querySelector('[name="erfan_ts"]');
		const initial = Number(timeField?.value ?? 0);

		if (timeField && (!initial || initial < 1000000000)) {
			timeField.value = String(Math.floor(Date.now() / 1000));
		}

		/* Live validation ------------------------------------------------ */
		$$('input, textarea, select', form).forEach((field) => {
			if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement || field instanceof HTMLSelectElement)) {
				return;
			}

			const event = field instanceof HTMLSelectElement || (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type))
				? 'change'
				: 'blur';

			on(field, event, () => setFieldError(field, validateField(field)));
			on(field, 'input', () => {
				if (field.getAttribute('aria-invalid') === 'true') {
					setFieldError(field, validateField(field));
				}
			});
		});

		/* File inputs: reflect the chosen file name. --------------------- */
		$$('input[type="file"]', form).forEach((input) => {
			on(input, 'change', () => {
				const label = form.querySelector(`[data-file-label="${input.name}"]`);

				if (label) {
					label.textContent = input.files?.[0]?.name ?? '';
				}
			});
		});

		on(form, 'submit', async (event) => {
			event.preventDefault();

			/* Honeypot + speed trap (bots fill hidden fields instantly). */
			if (honeypot && String(honeypot.value).trim() !== '') {
				setFeedback(form, i18n.genericError ?? '', 'error');

				return;
			}

			if (initial && Math.floor(Date.now() / 1000) - initial < 3) {
				setFeedback(form, i18n.tooFast ?? '', 'error');

				return;
			}

			let firstInvalid = null;

			$$('input, textarea, select', form).forEach((field) => {
				if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement || field instanceof HTMLSelectElement)) {
					return;
				}

				const message = validateField(field);

				setFieldError(field, message);

				if (message && !firstInvalid) {
					firstInvalid = field;
				}
			});

			if (firstInvalid) {
				firstInvalid.focus({ preventScroll: false });
				setFeedback(form, i18n.checkFields ?? '', 'error');

				return;
			}

			const data = new FormData(form);

			if (submit instanceof HTMLElement) {
				submit.classList.add('is-loading');
				submit.setAttribute('aria-busy', 'true');
			}

			setFeedback(form, '', null);

			try {
				const payload = await post(action, data);
				const message = payload?.message ?? i18n.formSuccess ?? '';

				setFeedback(form, message, 'success');
				announce(message);
				form.dispatchEvent(new CustomEvent('erfan:form-success', { detail: { payload }, bubbles: true }));

				if (form.dataset.reset !== 'false') {
					form.reset();

					$$('input, textarea, select', form).forEach((field) => setFieldError(field, ''));
				}

				const redirect = form.dataset.redirect || payload?.redirect;

				if (redirect) {
					window.setTimeout(() => {
						window.location.assign(redirect);
					}, 900);
				}
			} catch (error) {
				const errors = error?.payload?.data?.errors;

				if (errors && typeof errors === 'object') {
					Object.entries(errors).forEach(([name, message]) => {
						const field = form.querySelector(`[name="${name}"]`);

						if (field) {
							setFieldError(field, String(message));
						}
					});
				}

				setFeedback(form, error?.message ?? i18n.genericError ?? '', 'error');
			} finally {
				if (submit instanceof HTMLElement) {
					submit.classList.remove('is-loading');
					submit.removeAttribute('aria-busy');
				}
			}
		});
	});
}
