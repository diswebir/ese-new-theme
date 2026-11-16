/**
 * Sanirma — WooCommerce cart module (Phase C, v6.0.0).
 *
 * Replaces the retired localStorage inquiry-list module of theme.js.
 *
 * Responsibilities:
 *  1. Header / footer cart badges — kept in sync with the WC cart via the
 *     `added_to_cart` / `removed_from_cart` jQuery events fired by
 *     WooCommerce's own add-to-cart script.
 *  2. The 4-step checkout controller on the cart page:
 *       step 1  basket      — render lines, qty steppers, remove / clear
 *       step 2  details     — client-side validation + persist to WC session
 *       step 3  review      — items + fields + payment method + terms
 *       step 4  receipt     — inline receipt (COD/bank) or gateway redirect
 *
 * All server communication goes through the endpoints registered in
 * inc/wc-checkout-ajax.php (admin-ajax.php, `sanirma_form` nonce).
 */
(function () {
        'use strict';

        var theme = window.sanirmaData || {};
        var woo = window.sanirmaWooData || {};
        var ajaxUrl = theme.ajax || '';
        var nonce = theme.nonce || '';
        var i18n = woo.i18n || {};

        if (!ajaxUrl || !nonce) {
                return;
        }

        /* ------------------------------------------------------------- utils */

        function $(sel, ctx) { return (ctx || document).querySelector(sel); }
        function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

        var FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        function toPersian(value) {
                var out = String(value == null ? '' : value);
                if (!theme.persianNums) { return out; }
                return out.replace(/[0-9]/g, function (d) { return FA[+d]; });
        }
        function toLatin(value) {
                return String(value == null ? '' : value)
                        .replace(/[۰-۹]/g, function (d) { return String(FA.indexOf(d)); })
                        .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
        }
        function txt(key, fallback) { return i18n[key] || fallback || ''; }

        function debounce(fn, ms) {
                var t = 0;
                return function () {
                        var args = arguments;
                        window.clearTimeout(t);
                        t = window.setTimeout(function () { fn.apply(null, args); }, ms || 400);
                };
        }

        /* Guarded JSON parse: logs real status/body when the host returns non-JSON
         * (403 WAF, 500 fatal, cached HTML) instead of a silent generic error. */
        function parseAjax(r) {
                return r.text().then(function (t) {
                        if (r.status !== 200 || String(t).charAt(0) !== '{') {
                                if (window.console && console.warn) { console.warn('[sanirma] admin-ajax HTTP ' + r.status + ': ' + String(t).slice(0, 200)); }
                        }
                        return JSON.parse(t);
                });
        }

        /* POST admin-ajax with the shared nonce. Returns a promise of the JSON. */
        function post(action, fields) {
                var body = new window.FormData();
                body.append('action', action);
                body.append('nonce', nonce);
                Object.keys(fields || {}).forEach(function (key) {
                        body.append(key, fields[key]);
                });
                return window.fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
                        .then(parseAjax);
        }

        /* ------------------------------------------------------------ toast */

        function toast(message, kind) {
                var stack = $('#snr-toast-stack');
                if (!stack) {
                        stack = document.createElement('div');
                        stack.id = 'snr-toast-stack';
                        stack.setAttribute('aria-live', 'polite');
                        document.body.appendChild(stack);
                }
                var el = document.createElement('div');
                el.className = 'snr-toast' + (kind ? ' is-' + kind : '');
                var text = document.createElement('span');
                text.className = 'snr-toast__text';
                text.textContent = message && message.text ? message.text : String(message || '');
                if (message && message.strong) {
                        var b = document.createElement('b');
                        b.textContent = ' ' + message.strong;
                        text.appendChild(b);
                }
                var close = document.createElement('button');
                close.type = 'button';
                close.className = 'snr-toast__close';
                close.setAttribute('aria-label', txt('close', 'بستن'));
                close.textContent = '×';
                el.appendChild(text);
                el.appendChild(close);
                stack.appendChild(el);

                var life = (Number(theme.toastLife) || 5) * 1000;
                var timer = window.setTimeout(closeFn, life);
                function closeFn() {
                        window.clearTimeout(timer);
                        el.classList.add('is-out');
                        window.setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 320);
                }
                close.addEventListener('click', closeFn);
        }

        /* ------------------------------------------------------------ badges */

        var lastBadgeCount = null;

        function popBadges() {
                $$('.sanirma-cart-count').forEach(function (el) {
                        if (el.classList.contains('hidden')) { return; }
                        el.classList.remove('is-pop');
                        /* restart the CSS animation on the fresh/updated node */
                        void el.offsetWidth;
                        el.classList.add('is-pop');
                        window.setTimeout(function () { el.classList.remove('is-pop'); }, 500);
                });
        }

        function setBadges(count) {
                var changed = lastBadgeCount !== null && lastBadgeCount !== count;
                lastBadgeCount = count;
                $$('.sanirma-cart-count').forEach(function (el) {
                        el.textContent = toPersian(count);
                        el.classList.toggle('hidden', count === 0);
                });
                if (changed) { popBadges(); }
        }

        /* Subtotal spans (nav cart item + mobile drawer row) — filled from the
           same payload so they stay in step with the badges. The WC fragment
           pipeline replaces these server-side too (Phase F); this is the
           fallback path when WC's own JS didn't run. */
        function setSubtotals(payload) {
                if (!payload) { return; }
                var html = payload.count > 0
                        ? ('\u062c\u0645\u0639: ' + (payload.subtotal_html || ''))
                        : '\u0633\u0628\u062f \u062e\u0627\u0644\u06cc';
                $$('.sanirma-nav-cart__subtotal').forEach(function (el) {
                        el.innerHTML = html;
                        el.classList.toggle('is-empty', payload.count === 0);
                });
        }

        /* Keep badges honest after WooCommerce add-to-cart (any page). */
        if (window.jQuery) {
                window.jQuery(document.body)
                        .on('added_to_cart', function (e, fragments, hash, button) {
                                var title = '';
                                try {
                                        var btn = button && button[0] ? button[0] : null;
                                        if (btn) {
                                                /* Product title: prefer the card heading, fall back to
                                                   the quoted part of WC's aria-label. */
                                                var card = btn.closest('li');
                                                var head = card ? card.querySelector('h3 a, h2 a, .woocommerce-loop-product__title') : null;
                                                if (head) {
                                                        title = head.textContent.trim();
                                                } else {
                                                        var m = /\u201c(.+?)\u201d/.exec(btn.getAttribute('aria-label') || '');
                                                        title = m ? m[1] : '';
                                                }
                                        }
                                } catch (err) { /* noop */ }
                                toast({ text: txt('cartAdded', 'به سبد خرید اضافه شد ✓'), strong: title }, 'success');
                                refresh();
                        })
                        .on('removed_from_cart wc_fragments_refreshed wc_fragments_added updated_wc_div updated_cart_totals', function () {
                                refresh();
                        });
        }

        function refresh() {
                return post('sanirma_wc_cart_get', {}).then(function (res) {
                        if (res && res.success && res.data) {
                                applyPayload(res.data);
                        }
                        return res;
                }).catch(function () { /* silent */ });
        }

        /* ============================================== 4-step checkout page */

        var state = { payload: null };
        var root = $('[data-cart-root]');
        /* Set by initCartPage() — render() lives inside that closure, so the
           module-level applyPayload() must reach it through this reference. */
        var renderCart = null;

        function applyPayload(payload) {
                state.payload = payload;
                setBadges(payload.count);
                setSubtotals(payload);
                if (root && renderCart) { renderCart(); }
        }

        if (root) {
                initCartPage();
        }

        function initCartPage() {
                var listEl = $('.sanirma-cart__items', root);
                var emptyEl = $('.sanirma-cart__empty', root);
                var wrapEl = $('.sanirma-cart__wrap', root);
                var doneEl = $('.sanirma-cart__done', root);
                var form = $('.sanirma-cart-form', root);
                var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                /* ---------------------------------------------------- steps */
                function goStep(step) {
                        root.setAttribute('data-step', step);
                        $$('[data-step-panel]', root).forEach(function (p) {
                                p.classList.toggle('hidden', p.getAttribute('data-step-panel') !== step);
                        });
                        var order = ['cart', 'details', 'review', 'done'];
                        $$('[data-step-item]', root).forEach(function (el) {
                                var key = el.getAttribute('data-step-item');
                                el.classList.toggle('is-active', key === step);
                                el.classList.toggle('is-done', order.indexOf(key) < order.indexOf(step));
                        });
                        if (step === 'review') { renderReview(); }
                        var top = root.getBoundingClientRect().top + window.pageYOffset - 110;
                        window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
                }

                /* ---------------------------------------------------- render */
                function render() {
                        var payload = state.payload || { count: 0, items: [], lines: 0, total_html: '' };
                        var items = payload.items || [];
                        emptyEl.classList.toggle('hidden', items.length > 0);
                        wrapEl.classList.toggle('hidden', items.length === 0);

                        var countEl = $('.sanirma-cart__count', root);
                        var qtyEl = $('.sanirma-cart__qty', root);
                        var totalEl = $('.sanirma-cart__total', root);
                        if (countEl) { countEl.textContent = toPersian(payload.lines || items.length); }
                        if (qtyEl) { qtyEl.textContent = toPersian(payload.count || 0); }
                        if (totalEl) { totalEl.innerHTML = payload.total_html || ''; }

                        listEl.textContent = '';
                        items.forEach(function (item) { listEl.appendChild(lineEl(item)); });

                        if (!items.length && root.getAttribute('data-step') !== 'done') { goStep('cart'); }
                }

                function lineEl(item) {
                        var row = document.createElement('div');
                        row.className = 'sanirma-line';
                        row.setAttribute('data-key', item.key);
                        row.setAttribute('data-id', String(item.id));

                        var thumb = document.createElement('span');
                        thumb.className = 'sanirma-line__thumb';
                        if (item.image) {
                                var img = document.createElement('img');
                                img.src = item.image;
                                img.alt = '';
                                thumb.appendChild(img);
                        }

                        var body = document.createElement('div');
                        body.className = 'sanirma-line__body';
                        var title = document.createElement('a');
                        title.className = 'sanirma-line__title';
                        title.textContent = item.title;
                        if (item.url) { title.href = item.url; }
                        var meta = document.createElement('span');
                        meta.className = 'sanirma-line__meta sanirma-wc-price';
                        var bits = [];
                        if (item.brand) { bits.push(item.brand); }
                        if (item.sku) { bits.push(txt('sku', 'کد:') + ' ' + item.sku); }
                        meta.textContent = bits.join(' · ');
                        var priceEl = document.createElement('b');
                        priceEl.className = 'sanirma-line__price';
                        priceEl.innerHTML = item.price_html || '';
                        if (bits.length) { meta.appendChild(document.createTextNode(' · ')); }
                        meta.appendChild(priceEl);
                        body.appendChild(title);
                        body.appendChild(meta);

                        var qty = document.createElement('div');
                        qty.className = 'sanirma-qty';
                var minus = document.createElement('button');
                        minus.type = 'button'; minus.className = 'sanirma-qty__btn'; minus.textContent = '−';
                        minus.setAttribute('data-qty', '-');
                        minus.setAttribute('aria-label', txt('qtyMinus', 'کاهش تعداد'));
                        var input = document.createElement('input');
                        input.type = 'text'; input.inputMode = 'numeric'; input.className = 'sanirma-qty__input';
                        input.value = toPersian(item.qty || 1);
                        input.setAttribute('aria-label', txt('qtyLabel', 'تعداد'));
                        var plus = document.createElement('button');
                        plus.type = 'button'; plus.className = 'sanirma-qty__btn'; plus.textContent = '+';
                        plus.setAttribute('data-qty', '+');
                        plus.setAttribute('aria-label', txt('qtyPlus', 'افزایش تعداد'));
                        qty.appendChild(minus); qty.appendChild(input); qty.appendChild(plus);

                        var remove = document.createElement('button');
                        remove.type = 'button';
                        remove.className = 'sanirma-line__remove';
                        remove.setAttribute('aria-label', txt('remove', 'حذف'));
                        remove.textContent = '×';

                        row.appendChild(thumb); row.appendChild(body); row.appendChild(qty); row.appendChild(remove);
                        return row;
                }

                /* ---------------------------------------------------- qty / remove / clear */
                var qtyDebounced = debounce(function (key, qty) {
                        post('sanirma_wc_cart_update', { key: key, qty: qty })
                                .then(function (res) { if (res && res.success) { applyPayload(res.data); } })
                                .catch(function () {});
                }, 450);

                function setQty(key, qty) {
                        $$('.sanirma-line', listEl).forEach(function (row) {
                                if (row.getAttribute('data-key') === key) {
                                        var input = $('.sanirma-qty__input', row);
                                        if (input) { input.value = toPersian(Math.max(1, qty)); }
                                }
                        });
                        qtyDebounced(key, Math.max(1, qty));
                }

                listEl.addEventListener('click', function (e) {
                        var target = e.target;
                        if (!target || !target.closest) { return; }
                        var row = target.closest('.sanirma-line');
                        if (!row) { return; }
                        var key = row.getAttribute('data-key');

                        var btn = target.closest('.sanirma-qty__btn');
                        if (btn) {
                                var inputEl = $('.sanirma-qty__input', row);
                                var current = parseInt(toLatin((inputEl || {}).value || '1').replace(/\D+/g, ''), 10) || 1;
                                var delta = btn.getAttribute('data-qty') === '+' ? 1 : -1;
                                setQty(key, current + delta);
                                return;
                        }
                        if (target.closest('.sanirma-line__remove')) {
                                post('sanirma_wc_cart_remove', { key: key })
                                        .then(function (res) {
                                                if (res && res.success) {
                                                        applyPayload(res.data);
                                                        toast({ text: txt('cartRemoved', 'از سبد خرید حذف شد') }, 'muted');
                                                }
                                        })
                                        .catch(function () {});
                        }
                });

                listEl.addEventListener('change', function (e) {
                        var input = e.target;
                        if (!input || !input.classList || !input.classList.contains('sanirma-qty__input')) { return; }
                        var row = input.closest('.sanirma-line');
                        if (!row) { return; }
                        var v = parseInt(toLatin(input.value).replace(/\D+/g, ''), 10);
                        setQty(row.getAttribute('data-key'), isNaN(v) ? 1 : v);
                });

                var clearBtn = $('.sanirma-cart__clear', root);
                if (clearBtn) {
                        clearBtn.addEventListener('click', function () {
                                post('sanirma_wc_cart_clear', {})
                                        .then(function (res) { if (res && res.success) { applyPayload(res.data); } })
                                        .catch(function () {});
                        });
                }

                /* ---------------------------------------------------- form validation */
                function validateForm() {
                        if (!form) { return true; }
                        var invalid = null;
                        $$('.sanirma-form__field-error', form).forEach(function (el) { el.textContent = ''; });
                        $$('input, textarea', form).forEach(function (field) {
                                if (field.type === 'hidden' || field.name === 'website' || field.classList.contains('sanirma-hp')) { return; }
                                var value = String(field.value).trim();
                                field.removeAttribute('aria-invalid');
                                var holder = form.querySelector('[data-for="' + field.name + '"]');
                                var fail = function (msg) {
                                        invalid = invalid || field;
                                        field.setAttribute('aria-invalid', 'true');
                                        if (holder) { holder.textContent = msg; }
                                };
                                if (field.hasAttribute('required') && !value) { fail(txt('fillRequired', 'لطفاً فیلدهای الزامی را کامل کنید.')); return; }
                                if (!value) { return; }
                                if (field.type === 'tel') {
                                        var digits = toLatin(value).replace(/\D+/g, '');
                                        if (digits.length < 8 || digits.length > 15) { fail(txt('phone', 'شماره تماس معتبر نیست.')); }
                                }
                                if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
                                        fail(txt('email', 'ایمیل معتبر نیست.'));
                                }
                        });
                        if (invalid) {
                                invalid.focus({ preventScroll: true });
                                invalid.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
                                return false;
                        }
                        return true;
                }

                /* ---------------------------------------------------- review rendering */
                function renderReview() {
                        var payload = state.payload || { items: [] };
                        var box = $('.sanirma-review__items', root);
                        if (box) {
                                box.textContent = '';
                                (payload.items || []).forEach(function (item) {
                                        var r = document.createElement('div');
                                        r.className = 'sanirma-review__row';
                                        var t = document.createElement('span');
                                        t.textContent = item.title;
                                        var q = document.createElement('b');
                                        q.textContent = '× ' + toPersian(item.qty || 1);
                                        r.appendChild(t); r.appendChild(q);
                                        box.appendChild(r);
                                });
                        }
                        var fieldsBox = $('.sanirma-review__fields', root);
                        if (fieldsBox && form) {
                                fieldsBox.textContent = '';
                                $$('input, textarea', form).forEach(function (field) {
                                        if (field.type === 'hidden' || field.name === 'website' || field.classList.contains('sanirma-hp') || !String(field.value).trim()) { return; }
                                        var label = field.closest('label');
                                        var name = label ? (label.querySelector('span') || {}).textContent : field.name;
                                        var r = document.createElement('div');
                                        r.className = 'sanirma-review__row';
                                        var t = document.createElement('span');
                                        t.textContent = String(name || '').replace('*', '').trim();
                                        var v = document.createElement('b');
                                        v.textContent = field.value;
                                        r.appendChild(t); r.appendChild(v);
                                        fieldsBox.appendChild(r);
                                });
                        }
                }

                /* ---------------------------------------------------- navigation */
                $$('.sanirma-next', root).forEach(function (btn) {
                        btn.addEventListener('click', function () {
                                var target = btn.getAttribute('data-next');
                                var payload = state.payload || {};
                                if (!payload.count) { return; }
                                if (target === 'review') {
                                        if (!validateForm()) { return; }
                                        btn.disabled = true;
                                        var body = new window.FormData(form);
                                        body.append('action', 'sanirma_wc_checkout_save_step');
                                        body.append('nonce', nonce);
                                        window.fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
                                                .then(parseAjax)
                                                .then(function (res) {
                                                        btn.disabled = false;
                                                        if (res && res.success) { goStep('review'); return; }
                                                        if (res && res.data && res.data.fields && form) {
                                                                Object.keys(res.data.fields).forEach(function (key) {
                                                                        var holder = form.querySelector('[data-for="' + key + '"]');
                                                                        if (holder) { holder.textContent = res.data.fields[key]; }
                                                                });
                                                        }
                                                })
                                                .catch(function () { btn.disabled = false; });
                                        return;
                                }
                                goStep(target);
                        });
                });
                $$('.sanirma-prev', root).forEach(function (btn) {
                        btn.addEventListener('click', function () { goStep(btn.getAttribute('data-prev')); });
                });

                /* ---------------------------------------------------- payment method UI */
                $$('.sanirma-paymethod', root).forEach(function (row) {
                        row.addEventListener('click', function () {
                                $$('.sanirma-paymethod', root).forEach(function (r) { r.classList.toggle('is-active', r === row); });
                        });
                });

                /* ---------------------------------------------------- submit */
                var submitBtn = $('.sanirma-cart__submit', root);
                if (submitBtn) {
                        submitBtn.addEventListener('click', function () {
                                var msg = $('.sanirma-cart__msg', root);
                                var terms = $('.sanirma-terms', root);
                                function say(text, bad) {
                                        if (msg) {
                                                msg.textContent = text;
                                                msg.className = 'sanirma-cart__msg text-[12px] font-bold ' + (bad ? 'text-red-400' : 'text-sage');
                                        }
                                }
                                if (terms && !terms.checked) {
                                        say(txt('acceptTerms', 'برای ثبت سفارش، شرایط را تأیید کنید.'), true);
                                        return;
                                }
                                if (!validateForm()) { goStep('details'); return; }

                                var methodEl = $('input[name="payment_method"]:checked', root);
                                var method = methodEl ? methodEl.value : '';
                                if (!method) {
                                        say(txt('noGateway', 'روش پرداخت را انتخاب کنید.'), true);
                                        return;
                                }

                                var body = new window.FormData(form);
                                body.append('action', 'sanirma_wc_checkout_place_order');
                                body.append('nonce', nonce);
                                body.append('payment_method', method);

                                say(txt('sending', 'در حال ثبت سفارش…'), false);
                                submitBtn.disabled = true;

                                window.fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
                                        .then(parseAjax)
                                        .then(function (res) {
                                                submitBtn.disabled = false;
                                                if (res && res.success && res.data) {
                                                        var d = res.data;
                                                        /* Hosted gateway → leave the page for the provider. */
                                                        if (d.redirect) {
                                                                window.location.href = d.redirect;
                                                                return;
                                                        }
                                                        /* Inline gateway → render the step-4 receipt. */
                                                        var codeEl = $('.sanirma-cart__code', root);
                                                        var itemsEl = $('.sanirma-cart__done-items', root);
                                                        var totalEl = $('.sanirma-cart__done-total', root);
                                                        var methodEl2 = $('.sanirma-cart__done-method', root);
                                                        var statusEl = $('.sanirma-cart__done-status', root);
                                                        var doneMsg = $('.sanirma-cart__done-msg', root);
                                                        if (codeEl) { codeEl.textContent = d.order_number || d.order_id || ''; }
                                                        if (itemsEl) { itemsEl.textContent = toPersian(d.items || 0) + ' قلم'; }
                                                        if (totalEl) { totalEl.innerHTML = d.total_html || ''; }
                                                        if (methodEl2) { methodEl2.textContent = d.method_title || ''; }
                                                        if (statusEl) { statusEl.textContent = d.status_label || d.status || ''; }
                                                        if (doneMsg) { doneMsg.textContent = d.message || ''; }
                                                        say('', false);
                                                        wrapEl.classList.add('hidden');
                                                        emptyEl.classList.add('hidden');
                                                        doneEl.classList.remove('hidden');
                                                        setBadges(0);
                                                        goStep('done');
                                                        return;
                                                }
                                                if (res && res.data && res.data.fields && form) {
                                                        Object.keys(res.data.fields).forEach(function (key) {
                                                                var holder = form.querySelector('[data-for="' + key + '"]');
                                                                if (holder) { holder.textContent = res.data.fields[key]; }
                                                        });
                                                        goStep('details');
                                                }
                                                say((res && res.data && res.data.message) || txt('serverError', 'خطا در ارتباط با سرور'), true);
                                        })
                                        .catch(function () {
                                                submitBtn.disabled = false;
                                                say(txt('serverError', 'خطا در ارتباط با سرور'), true);
                                        });
                        });
                }

                var printBtn = $('.sanirma-print', root);
                if (printBtn) { printBtn.addEventListener('click', function () { window.print(); }); }

                /* Expose the closure render() to the module scope (see applyPayload). */
                renderCart = render;

                /* ---------------------------------------------------- boot */
                refresh();
        }
})();
