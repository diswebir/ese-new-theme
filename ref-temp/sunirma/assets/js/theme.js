/**
 * Sanirma theme front-end behaviour.
 *
 * @package Sanirma
 */
(function () {
        'use strict';

        var data = window.sanirmaData || {};
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function ready(fn) {
                if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
        }

        function $(sel, ctx) { return (ctx || document).querySelector(sel); }
        function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

        /* ---------------------------------------------------------- reveal */
        function initReveal() {
                var items = $$('.reveal, .lines');
                if (!items.length) { return; }

                if (!('IntersectionObserver' in window) || !Number(data.anim) || reduce) {
                        items.forEach(function (el) {
                                el.classList.add(el.classList.contains('lines') ? 'lines-in' : 'in');
                        });
                        return;
                }

                var io = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                                if (!entry.isIntersecting) { return; }
                                var el = entry.target;
                                el.classList.add(el.classList.contains('lines') ? 'lines-in' : 'in');
                                io.unobserve(el);
                        });
                }, { rootMargin: '240px 0px 240px 0px', threshold: 0.02 });

                items.forEach(function (el) { io.observe(el); });

                // Safety nets so content can never stay invisible.
                function revealNear(multiplier) {
                        items.forEach(function (el) {
                                if (el.classList.contains('in') || el.classList.contains('lines-in')) { return; }
                                var box = el.getBoundingClientRect();
                                if (box.top < window.innerHeight * multiplier) {
                                        el.classList.add(el.classList.contains('lines') ? 'lines-in' : 'in');
                                }
                        });
                }
                window.setTimeout(function () { revealNear(1.6); }, 1200);
                window.addEventListener('load', function () { revealNear(1.4); });
                var idle = null;
                window.addEventListener('scroll', function () {
                        window.clearTimeout(idle);
                        idle = window.setTimeout(function () { revealNear(1.3); }, 220);
                }, { passive: true });
        }

        /* ---------------------------------------------------------- header */
        function initHeader() {
                var header = $('.sanirma-header');
                var progress = $('.sanirma-progress');
                var top = $('.sanirma-top');
                var shadow = header && header.getAttribute('data-shadow') === '1';
                var hideOnScroll = header && header.getAttribute('data-hide-scroll') === '1';
                var lastY = 0;

                function onScroll() {
                        var y = window.scrollY || document.documentElement.scrollTop;

                        if (header) {
                                header.classList.toggle('is-scrolled', y > 24);
                                header.classList.toggle('shadow-lg', !!shadow && y > 24);
                                if (hideOnScroll) {
                                        header.classList.toggle('is-hidden', y > 260 && y > lastY);
                                }
                        }

                        if (progress) {
                                var height = document.documentElement.scrollHeight - window.innerHeight;
                                progress.style.width = (height > 0 ? (y / height) * 100 : 0) + '%';
                        }

                        if (top) {
                                top.classList.toggle('opacity-0', y <= 500);
                                top.classList.toggle('pointer-events-none', y <= 500);
                        }

                var bar = $('.sanirma-mobile-bar');
                if (bar && bar.getAttribute('data-hide-scroll') === '1') {
                        bar.classList.toggle('is-hidden', y > 260 && y > lastY);
                }

                lastY = y;
        }

        /* mark the dock button that points at the page being viewed so the bar
           shows an active state like a native bottom navigation */
        function initBar() {
                var bar = $('.sanirma-mobile-bar');
                if (!bar) { return; }
                var here = window.location.pathname.replace(/\/+$/, '');
                $$('a[href]', bar).forEach(function (link) {
                        var href = (link.getAttribute('href') || '');
                        if (!href || href.charAt(0) === '#' || href.indexOf('tel:') === 0 || href.indexOf('mailto:') === 0) {
                                return;
                        }
                        var path;
                        try { path = new URL(href, window.location.origin).pathname.replace(/\/+$/, ''); } catch (err) { return; }
                        if (path && path === here) {
                                link.classList.add('is-active');
                                link.setAttribute('aria-current', 'page');
                        }
                });
        }

                window.addEventListener('scroll', onScroll, { passive: true });
                window.addEventListener('resize', onScroll);
                onScroll();

                if (top) {
                        top.addEventListener('click', function () {
                                window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
                        });
                }

                document.addEventListener('click', function (e) {
                        var btn = e.target.closest ? e.target.closest('[data-scroll-top]') : null;
                        if (btn) { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); }
                });
        }

        /* ---------------------------------------------------------- mobile menu */
        function initMenu() {
                var menu = $('.sanirma-mobile-menu');
                if (!menu) { return; }
                var toggles = $$('.sanirma-menu-toggle, [data-mmenu-open]');
                var panel = $('.sanirma-mobile-menu__panel', menu);
                var lastFocus = null;

                function setOpen(open) {
                        if (open) {
                                lastFocus = document.activeElement;
                                menu.removeAttribute('hidden');
                                /* next frame so the transition runs; the rAF callback may be
                                   dropped when the tab is backgrounded, so force the class. */
                                var frames = 0;
                                window.requestAnimationFrame(function frame() {
                                        menu.classList.add('is-open');
                                        if (!menu.classList.contains('is-open') && frames++ < 5) {
                                                window.requestAnimationFrame(frame);
                                        }
                                });
                                window.setTimeout(function () { menu.classList.add('is-open'); }, 60);
                                document.documentElement.classList.add('snr-no-scroll');
                                var focusable = panel ? panel.querySelector('a, button, input') : null;
                                if (focusable) { focusable.focus({ preventScroll: true }); }
                        } else {
                                menu.classList.remove('is-open');
                                document.documentElement.classList.remove('snr-no-scroll');
                                window.setTimeout(function () {
                                        if (!menu.classList.contains('is-open')) { menu.setAttribute('hidden', 'hidden'); }
                                }, 320);
                                if (lastFocus && lastFocus.focus) { lastFocus.focus({ preventScroll: true }); }
                        }
                        toggles.forEach(function (t) { t.setAttribute('aria-expanded', open ? 'true' : 'false'); });
                }

                toggles.forEach(function (t) {
                        t.addEventListener('click', function (e) {
                                e.preventDefault();
                                setOpen(!menu.classList.contains('is-open'));
                        });
                });

                $$('[data-close]', menu).forEach(function (el) {
                        el.addEventListener('click', function () { setOpen(false); });
                });

                /* close after following a link */
                $$('a', menu).forEach(function (link) {
                        link.addEventListener('click', function () { setOpen(false); });
                });

                /* accordion sub menus */
                $$('.sanirma-mtoggle', menu).forEach(function (btn) {
                        btn.addEventListener('click', function () {
                                var row = btn.closest('.sanirma-mrow');
                                var sub = row ? row.nextElementSibling : null;
                                if (!sub || !sub.classList.contains('sanirma-msub')) { return; }
                                var open = sub.hasAttribute('hidden');
                                if (open) { sub.removeAttribute('hidden'); } else { sub.setAttribute('hidden', 'hidden'); }
                                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                                btn.classList.toggle('is-open', open);
                        });
                });

                document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') { setOpen(false); }
                        /* focus trap */
                        if (e.key === 'Tab' && menu.classList.contains('is-open') && panel) {
                                var items = $$('a[href], button:not([disabled]), input, select, textarea', panel)
                                        .filter(function (el) { return el.offsetParent !== null; });
                                if (!items.length) { return; }
                                var first = items[0];
                                var last = items[items.length - 1];
                                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                        }
                });

                window.addEventListener('resize', function () {
                        if (window.innerWidth >= 1280 && menu.classList.contains('is-open')) { setOpen(false); }
                });
        }

        /* ------------------------------------------------- deep links (#section) */
        function initHashScroll() {
                function headerOffset() {
                        var header = $('.sanirma-header');
                        if (!header) { return 20; }
                        var sticky = getComputedStyle(header).position === 'sticky' || getComputedStyle(header).position === 'fixed';
                        return (sticky ? header.getBoundingClientRect().height : 0) + 18;
                }

                function goTo(hash, smooth) {
                        if (!hash || hash.length < 2) { return false; }
                        var target;
                        try { target = document.querySelector(hash); } catch (e) { return false; }
                        if (!target) { return false; }
                        var y = target.getBoundingClientRect().top + window.pageYOffset - headerOffset();
                        window.scrollTo({ top: y, behavior: (smooth && !reduce) ? 'smooth' : 'auto' });
                        target.classList.add('snr-target');
                        window.setTimeout(function () { target.classList.remove('snr-target'); }, 1600);
                        return true;
                }

                /* same page anchors */
                document.addEventListener('click', function (e) {
                        var link = e.target.closest ? e.target.closest('a[href*="#"]') : null;
                        if (!link || link.hasAttribute('data-no-scroll')) { return; }
                        var url = link.getAttribute('href') || '';
                        var hash = url.indexOf('#') > -1 ? url.slice(url.indexOf('#')) : '';
                        if (!hash || hash === '#') { return; }
                        var path = url.split('#')[0];
                        var samePage = !path || path === window.location.pathname || path === window.location.href.split('#')[0];
                        if (!samePage) { return; }
                        if (goTo(hash, true)) {
                                e.preventDefault();
                                history.replaceState(null, '', hash);
                        }
                });

                /* arriving with a hash (e.g. /packages/#offgrid) */
                if (window.location.hash) {
                        window.setTimeout(function () { goTo(window.location.hash, false); }, 120);
                        window.addEventListener('load', function () {
                                window.setTimeout(function () { goTo(window.location.hash, false); }, 240);
                        });
                }
        }

        /* ---------------------------------------------------------- search panel */
        function initSearch() {
                var btn = $('.sanirma-search-toggle');
                var panel = $('.sanirma-search-panel');
                if (!btn || !panel) { return; }
                btn.addEventListener('click', function () {
                        var open = panel.classList.toggle('hidden');
                        btn.setAttribute('aria-expanded', open ? 'false' : 'true');
                        if (!open) {
                                var field = $('input[type="search"]', panel);
                                if (field) { field.focus(); }
                        }
                });
                document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape' && !panel.classList.contains('hidden')) {
                                panel.classList.add('hidden');
                                btn.setAttribute('aria-expanded', 'false');
                        }
                });
        }

        /* ---------------------------------------------------------- theme toggle */
        function applyMode(mode) {
                var light = mode === 'light';
                document.documentElement.classList.toggle('light', light);
                var moon = $('.sanirma-icon-moon');
                var sun = $('.sanirma-icon-sun');
                if (moon && sun) {
                        moon.classList.toggle('hidden', light);
                        sun.classList.toggle('hidden', !light);
                }
        }

        function initThemeToggle() {
                var stored = null;
                try { stored = window.localStorage.getItem('sanirma-mode'); } catch (e) { stored = null; }
                var fallback = data.defaultMode || 'dark';
                if ('auto' === fallback) {
                        fallback = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
                }
                applyMode(stored || fallback);

                var btn = $('.sanirma-theme-toggle');
                if (!btn) { return; }
                btn.addEventListener('click', function () {
                        var light = !document.documentElement.classList.contains('light');
                        applyMode(light ? 'light' : 'dark');
                        try { window.localStorage.setItem('sanirma-mode', light ? 'light' : 'dark'); } catch (e) {}
                });
        }

        /* ---------------------------------------------------------- counters */
        /* Convert Persian/Arabic-Indic digits back to latin ones. */
        function toLatinDigits(value) {
                return String(value).replace(/[\u06F0-\u06F9\u0660-\u0669]/g, function (d) {
                        var code = d.charCodeAt(0);
                        return String(code >= 0x06F0 ? code - 0x06F0 : code - 0x0660);
                });
        }

        function toPersian(value) {
                if (!Number(data.persianNums)) { return String(value); }
                return String(value).replace(/[0-9]/g, function (d) {
                        return String.fromCharCode(1776 + Number(d));
                });
        }

        function initCounters() {
                var nodes = $$('.sanirma-count');
                if (!nodes.length) { return; }
                if (!('IntersectionObserver' in window) || reduce) { return; }

                var io = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                                if (!entry.isIntersecting) { return; }
                                var el = entry.target;
                                var target = parseInt(el.getAttribute('data-to'), 10) || 0;
                                var suffix = (el.textContent.match(/[+٪%]/g) || []).join('');
                                var start = performance.now();
                                var duration = 1400;

                                function step(now) {
                                        var p = Math.min((now - start) / duration, 1);
                                        var eased = 1 - Math.pow(1 - p, 3);
                                        el.textContent = toPersian(Math.round(target * eased)) + suffix;
                                        if (p < 1) { requestAnimationFrame(step); }
                                }
                                requestAnimationFrame(step);
                                io.unobserve(el);
                        });
                }, { threshold: 0.4 });

                nodes.forEach(function (el) { io.observe(el); });
        }

        /* ---------------------------------------------------------- filters */
        function initFilters() {
                $$('[data-filter-group]').forEach(function (group) {
                        var scope = group.parentElement;
                        var wrapper = $('[data-filter-items]', scope);
                        var empty = $('.sanirma-empty-filter', scope);
                        if (!wrapper) { return; }

                        $$('.sanirma-filter', group).forEach(function (btn) {
                                btn.addEventListener('click', function () {
                                        var value = btn.getAttribute('data-filter');
                                        $$('.sanirma-filter', group).forEach(function (other) {
                                                other.classList.remove('is-active');
                                                other.setAttribute('aria-selected', 'false');
                                        });
                                        btn.classList.add('is-active');
                                        btn.setAttribute('aria-selected', 'true');

                                        var visible = 0;
                                        $$('[data-cat]', wrapper).forEach(function (item) {
                                                var cats = (item.getAttribute('data-cat') || '').split(' ');
                                                var show = !value || cats.indexOf(value) !== -1;
                                                item.style.display = show ? '' : 'none';
                                                if (show) { visible++; }
                                        });
                                        if (empty) { empty.classList.toggle('hidden', visible > 0); }
                                });
                        });
                });
        }

        /* ---------------------------------------------------------- accordion */
        function initAccordions() {
                $$('.sanirma-acc').forEach(function (acc) {
                        var btn = $('.sanirma-acc__btn', acc);
                        var body = $('.sanirma-acc__body', acc);
                        var icon = $('.sanirma-acc__icon', acc);
                        if (!btn || !body) { return; }

                        btn.addEventListener('click', function () {
                                var isOpen = body.style.maxHeight && body.style.maxHeight !== '0px';

                                $$('.sanirma-acc').forEach(function (other) {
                                        var otherBody = $('.sanirma-acc__body', other);
                                        var otherIcon = $('.sanirma-acc__icon', other);
                                        var otherBtn = $('.sanirma-acc__btn', other);
                                        if (otherBody) { otherBody.style.maxHeight = '0px'; }
                                        if (otherIcon) { otherIcon.classList.remove('rotate-45'); }
                                        if (otherBtn) { otherBtn.setAttribute('aria-expanded', 'false'); }
                                });

                                if (!isOpen) {
                                        body.style.maxHeight = body.scrollHeight + 'px';
                                        if (icon) { icon.classList.add('rotate-45'); }
                                        btn.setAttribute('aria-expanded', 'true');
                                }
                        });
                });

                window.addEventListener('resize', function () {
                        $$('.sanirma-acc__body').forEach(function (body) {
                                if (body.style.maxHeight && body.style.maxHeight !== '0px') {
                                        body.style.maxHeight = body.scrollHeight + 'px';
                                }
                        });
                });
        }

        /* ---------------------------------------------------------- forms */
        function initForms() {
                $$('.sanirma-form').forEach(function (form) {
                        form.addEventListener('submit', function (event) {
                                event.preventDefault();

                                var msg = $('.sanirma-form__msg', form);
                                var button = form.querySelector('button[type="submit"]');
                                var i18n = data.i18n || {};

                                $$('.sanirma-form__field-error', form).forEach(function (el) { el.textContent = ''; });

                                /* Client-side validation: required + format (phone / email). */
                                var invalid = null;
                                var toLatin = function (v) {
                                        return String(v)
                                                .replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); }) /* digit map */
                                                .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }); /* digit map */
                                };
                                var fail = function (field, message) {
                                        invalid = invalid || field;
                                        var holder = form.querySelector('[data-for="' + field.name + '"]');
                                        if (holder) { holder.textContent = message; }
                                        field.classList.add('border-red-400');
                                        field.setAttribute('aria-invalid', 'true');
                                };

                                $$('input, select, textarea', form).forEach(function (field) {
                                        if (field.type === 'hidden' || field.name === 'website' || field.classList.contains('sanirma-hp')) { return; }
                                        var value = String(field.value).trim();
                                        field.classList.remove('border-red-400');
                                        field.removeAttribute('aria-invalid');

                                        if (field.hasAttribute('required') && !value) {
                                                fail(field, i18n.required || 'این فیلد الزامی است.');
                                                return;
                                        }
                                        if (!value) { return; }
                                        if (field.type === 'tel' || field.name === 'phone') {
                                                var digits = toLatin(value).replace(/\D+/g, '');
                                                if (digits.length < 8 || digits.length > 15) {
                                                        fail(field, i18n.phone || 'شماره تماس معتبر نیست.');
                                                }
                                        }
                                        if (field.type === 'email' || field.name === 'email') {
                                                if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
                                                        fail(field, i18n.email || 'ایمیل معتبر نیست.');
                                                }
                                        }
                                });
                                if (invalid) {
                                        invalid.focus({ preventScroll: true });
                                        invalid.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
                                        if (msg) {
                                                /* name the offending field so the user knows where to look */
                                                var wrap = invalid.closest('label');
                                                var label = wrap ? (wrap.querySelector('span') || {}).textContent : '';
                                                label = (label || invalid.getAttribute('placeholder') || '').replace('*', '').trim();
                                                msg.textContent = label
                                                        ? (i18nOf('fillField') || 'لطفاً «%s» را کامل کنید.').replace('%s', label)
                                                        : i18nOf('fillRequired');
                                                msg.className = 'sanirma-form__msg text-[12px] font-bold text-red-400';
                                        }
                                        return;
                                }

                                var body = new FormData(form);
                                body.append('action', 'sanirma_form');
                                body.append('nonce', data.nonce);

                                if (msg) {
                                        msg.textContent = i18n.sending || '...';
                                        msg.className = 'sanirma-form__msg text-[12px] font-bold text-sage';
                                }
                                if (form.classList.contains('is-sending')) { return; }
                                form.classList.add('is-sending');
                                form.setAttribute('aria-busy', 'true');
                                if (button) { button.disabled = true; }

                                var release = function () {
                                        form.classList.remove('is-sending');
                                        form.removeAttribute('aria-busy');
                                        if (button) { button.disabled = false; }
                                };

                                fetch(data.ajax, { method: 'POST', body: body, credentials: 'same-origin' })
                                                                                .then(function (res) {
                                                return res.text().then(function (text) {
                                                        if (res.status !== 200 || String(text).charAt(0) !== '{') {
                                                                /* 403 = host WAF on admin-ajax; 500 = PHP fatal; HTML = cache/maintenance */
                                                                if (window.console && console.warn) { console.warn('[sanirma] admin-ajax HTTP ' + res.status + ': ' + String(text).slice(0, 200)); }
                                                        }
                                                        return JSON.parse(text);
                                                });
                                        })
                                        .then(function (res) {
                                                release();
                                                var ok = res && res.success;

                                                if (res && res.data && res.data.fields) {
                                                        Object.keys(res.data.fields).forEach(function (field) {
                                                                var holder = form.querySelector('[data-for="' + field + '"]');
                                                                if (holder) { holder.textContent = res.data.fields[field]; }
                                                        });
                                                }

                                                if (ok) {
                                                        document.dispatchEvent(new CustomEvent('sanirma:lead', {
                                                                detail: { type: form.getAttribute('data-request-type') || 'contact' }
                                                        }));
                                                }
                                                var box = form.closest('.sanirma-tabform');
                                                if (ok && box) {
                                                        form.reset();
                                                        var done = box.querySelector('.sanirma-tabform__done');
                                                        var codeEl = box.querySelector('.sanirma-tabform__code');
                                                        box.querySelectorAll('.sanirma-tabform__panel').forEach(function (p) { p.classList.add('hidden'); });
                                                        if (codeEl && res.data && res.data.code) {
                                                                codeEl.textContent = '';
                                                                codeEl.appendChild(document.createTextNode(i18nOf('trackingCode') + ' '));
                                                                var codeB = document.createElement('b');
                                                                codeB.className = 'text-gold';
                                                                codeB.setAttribute('dir', 'ltr');
                                                                codeB.textContent = res.data.code;
                                                                codeEl.appendChild(codeB);
                                                        }
                                                        if (done) { done.classList.remove('hidden'); }
                                                        return;
                                                }
                                                if (!msg) { return; }
                                                msg.textContent = (res && res.data && res.data.message) || i18n.error;
                                                msg.className = 'sanirma-form__msg text-[12px] font-bold ' + (ok ? 'text-moss' : 'text-red-400');
                                                if (ok) { form.reset(); }
                                        })
                                        .catch(function (err) {
                                                if (window.console && console.warn) { console.warn('[sanirma] submit failed:', err); }
                                                release();
                                                if (msg) {
                                                        msg.textContent = i18n.error || 'خطا در ارسال';
                                                        msg.className = 'sanirma-form__msg text-[12px] font-bold text-red-400';
                                                }
                                        });
                        });
                });
        }


        /* ---------------------------------------------------------- WC cart
         *
         * Phase C (v6.0.0): the localStorage inquiry-list module was retired.
         * The WooCommerce-backed replacement lives in assets/js/woo-cart.js
         * (basket, 4-step checkout, cart badges). This file keeps only the
         * shared helpers used by the contact-form module below.
         */

        /* Localised string with a safe fallback. */
        function i18nOf(key) {
                var map = data.i18n || {};
                var fallback = {
                        cartAdded: 'به سبد خرید اضافه شد',
                        cartRemoved: 'از سبد خرید حذف شد',
                        trackingCode: 'کد پیگیری:',
                        remove: 'حذف',
                        fillField: 'لطفاً «%s» را کامل کنید.',
                        fillRequired: 'لطفاً فیلدهای الزامی را کامل کنید.',
                        serverError: 'خطا در ارتباط با سرور',
                        quotePending: 'قیمت: استعلام از کارشناس',
                        acceptTerms: 'برای ثبت سفارش، شرایط را تأیید کنید.',
                        close: 'بستن',
                        qtyMinus: 'کاهش تعداد',
                        qtyPlus: 'افزایش تعداد',
                        qtyLabel: 'تعداد',
                        cartStale: 'برخی اقلام دیگر در دسترس نیستند و از سبد حذف شدند.',
                };
                return map[key] || fallback[key] || '';
        }

        /* keep the colour-mode choice in sync across tabs (cart sync now lives in woo-cart.js) */
        function initStorageSync() {
                window.addEventListener('storage', function (e) {
                        if (e.key === 'sanirma-mode') {
                                document.documentElement.classList.toggle('light', e.newValue === 'light');
                                document.dispatchEvent(new CustomEvent('sanirma:mode', { detail: e.newValue }));
                        }
                });
        }

        /* ---------------------------------------------------------- tabbed forms */
        function initTabForms() {
                $$('.sanirma-tabform').forEach(function (box) {
                        var tabs = $$('.sanirma-tabform__tab', box);
                        var panels = $$('.sanirma-tabform__panel', box);
                        var done = $('.sanirma-tabform__done', box);

                        tabs.forEach(function (tab) {
                                tab.addEventListener('click', function () {
                                        var key = tab.getAttribute('data-tab');
                                        tabs.forEach(function (t) {
                                                var on = t === tab;
                                                t.classList.toggle('is-active', on);
                                                t.setAttribute('aria-selected', on ? 'true' : 'false');
                                        });
                                        panels.forEach(function (p) {
                                                p.classList.toggle('hidden', p.getAttribute('data-panel') !== key);
                                        });
                                        if (done) { done.classList.add('hidden'); }
                                });
                        });

                        var again = $('.sanirma-tabform__again', box);
                        if (again) {
                                again.addEventListener('click', function () {
                                        if (done) { done.classList.add('hidden'); }
                                        var active = tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0] || tabs[0];
                                        if (active) { active.click(); }
                                });
                        }
                });
        }

        /* ---------------------------------------------------------- sub navigation */
        function initSubnav() {
                var nav = $('.sanirma-subnav');
                if (!nav) { return; }
                var links = $$('.sanirma-subnav__item', nav);
                var targets = links.map(function (link) {
                        var id = (link.getAttribute('href') || '').replace('#', '');
                        return document.getElementById(id);
                });

                links.forEach(function (link, i) {
                        link.addEventListener('click', function (e) {
                                var target = targets[i];
                                if (!target) { return; }
                                e.preventDefault();
                                var top = target.getBoundingClientRect().top + window.scrollY - (nav.offsetHeight + 80);
                                window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
                        });
                });

                function spy() {
                        var pos = window.scrollY + nav.offsetHeight + 140;
                        var activeIndex = -1;
                        targets.forEach(function (target, i) {
                                if (target && target.offsetTop <= pos) { activeIndex = i; }
                        });
                        links.forEach(function (link, i) {
                                link.classList.toggle('is-active', i === activeIndex);
                        });
                }
                window.addEventListener('scroll', spy, { passive: true });
                spy();
        }

		/* ---------------------------------------------------------- maps */
		function initMaps() {
			$$('.sanirma-map').forEach(function (wrap) {
				if (!wrap.hasAttribute('data-height')) {
					wrap.setAttribute('data-height', '420');
				}
				var h = parseInt(wrap.getAttribute('data-height'), 10);
				if (!isFinite(h) || h < 200) { h = 420; }
				if (h > 700) { h = 700; }
				wrap.style.setProperty('--snr-map-h', h + 'px');
			});
		}

		/* ---------------------------------------------------------- misc */
		function initMisc() {
                // Pause the marquee while hovered (CSS handles it) and when the tab is hidden.
                document.addEventListener('visibilitychange', function () {
                        $$('.marquee-track').forEach(function (track) {
                                track.style.animationPlayState = document.hidden ? 'paused' : 'running';
                        });
                });

                // Copy-link buttons.
                $$('.sanirma-copy').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                                var url = btn.getAttribute('data-url') || window.location.href;
                                var done = function () {
                                        btn.classList.add('text-moss', 'border-moss');
                                        window.setTimeout(function () { btn.classList.remove('text-moss', 'border-moss'); }, 1600);
                                };
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                        navigator.clipboard.writeText(url).then(done).catch(function () {});
                                } else {
                                        var input = document.createElement('input');
                                        input.value = url;
                                        document.body.appendChild(input);
                                        input.select();
                                        try { document.execCommand('copy'); done(); } catch (e) {}
                                        document.body.removeChild(input);
                                }
                        });
                });

                // External links open safely.
                $$('a[target="_blank"]').forEach(function (link) {
                        if (!link.rel) { link.rel = 'noopener noreferrer'; }
                });
        }

		function initLightbox() {
			var lb = $('#sanirma-lightbox');
			if (!lb) { return; }
			var items = $$('.sanirma-gallery-item');
			if (!items.length) { return; }
			var img = $('#sanirma-lightbox-img');
			var counter = $('.sanirma-lightbox-counter', lb);
			var urls = items.map(function (el) { return el.getAttribute('href'); });
			var current = 0;
			// In RTL, "next" visually sits on the left and "prev" on the right.
			// The button DOM is already flipped via Tailwind's start-4/end-4
			// classes, but the arrow-key semantics still need to be inverted
			// so the user experience stays intuitive: ArrowLeft always means
			// "previous item" (the one the user already saw) regardless of dir.
			var isRtl = document.documentElement.dir === 'rtl' || document.body.dir === 'rtl';

			function show(idx) {
				current = ((idx % urls.length) + urls.length) % urls.length;
				img.src = urls[current];
				img.alt = items[current].querySelector('img').alt || '';
				if (counter) { counter.textContent = (current + 1) + ' / ' + urls.length; }
				lb.classList.add('is-open');
				document.body.style.overflow = 'hidden';
			}

			function close() {
				lb.classList.remove('is-open');
				document.body.style.overflow = '';
				setTimeout(function () { img.src = ''; }, 300);
			}

			items.forEach(function (el, i) {
				el.addEventListener('click', function (e) { e.preventDefault(); show(i); });
			});

			var closeBtn = $('.sanirma-lightbox-close', lb);
			var overlayBtn = $('.sanirma-lightbox-overlay', lb);
			var prevBtn = $('.sanirma-lightbox-prev', lb);
			var nextBtn = $('.sanirma-lightbox-next', lb);
			if (closeBtn) { closeBtn.addEventListener('click', close); }
			if (overlayBtn) { overlayBtn.addEventListener('click', close); }
			if (prevBtn) { prevBtn.addEventListener('click', function () { show(current - 1); }); }
			if (nextBtn) { nextBtn.addEventListener('click', function () { show(current + 1); }); }

			document.addEventListener('keydown', function (e) {
				if (!lb.classList.contains('is-open')) { return; }
				if (e.key === 'Escape') { close(); }
				if (e.key === 'ArrowLeft') { show(isRtl ? current + 1 : current - 1); }
				if (e.key === 'ArrowRight') { show(isRtl ? current - 1 : current + 1); }
			});
		}

		ready(function () {
			initReveal();
			initHeader();
			initHashScroll();
			initStorageSync();
			initMenu();
			initSearch();
			initThemeToggle();
			initCounters();
			initFilters();
			initAccordions();
			initForms();
			initTabForms();
			initSubnav();
			initMaps();
			initLightbox();
			initMisc();
			initBar();
		});
})();
