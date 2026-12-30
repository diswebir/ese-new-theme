/**
 * Live AJAX Filters & Search (Native replacement for JetSearch and JetSmartFilters).
 *
 * @package ErfanSanat\Theme
 */

(function() {
    'use strict';
    // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
    function esT(s) {
        var m = window.erfanSanatI18n;
        return m && typeof m[s] === 'string' && m[s] !== '' ? m[s] : s;
    }


    const ajaxUrl = window.es_ajax_object ? window.es_ajax_object.ajax_url : '/wp-admin/admin-ajax.php';
    // WOO-R1: read the nonce per request; main.js may refresh it on cached pages.
    const currentNonce = () => (window.es_ajax_object && window.es_ajax_object.nonce) || '';

    const FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    function toFa(val) {
        return String(val).replace(/\d/g, d => FA_DIGITS[Number(d)]);
    }

    function parseJsonResponse(res) {
        const ct = res.headers && typeof res.headers.get === 'function'
            ? (res.headers.get('content-type') || '')
            : '';
        const isJson = ct.toLowerCase().indexOf('json') !== -1;
        if (!res.ok) {
            if (isJson) {
                return res.json();
            }
            throw new Error('HTTP ' + res.status);
        }
        if (ct && !isJson) {
            throw new Error('Unexpected content-type: ' + ct);
        }
        return res.json();
    }

    function debounce(callback, delay) {
        let timer;
        const debounced = function(...args) {
            clearTimeout(timer);
            timer = setTimeout(() => callback.apply(this, args), delay);
        };
        debounced.cancel = function() {
            clearTimeout(timer);
        };
        return debounced;
    }

    function sanitizeAndParseNodes(htmlString) {
        if (!htmlString) return [];
        const parser = new DOMParser();
        const doc = parser.parseFromString(String(htmlString), 'text/html');
        doc.querySelectorAll('script, iframe, object, embed').forEach(el => el.remove());
        doc.querySelectorAll('*').forEach(el => {
            Array.from(el.attributes).forEach(attr => {
                const name = attr.name.toLowerCase();
                if (name.startsWith('on')) {
                    el.removeAttribute(attr.name);
                } else if ((name === 'href' || name === 'src') && /^\s*(javascript|data|vbscript):/i.test(attr.value)) {
                    el.removeAttribute(attr.name);
                }
            });
        });
        return Array.from(doc.body.childNodes).map(node => document.importNode(node, true));
    }

    // 1. Archive Filters (Products — Full-Catalog AJAX + Server Pagination Preservation)
    function initProductFilters() {
        const archiveContainer = document.querySelector('[data-products-archive="true"]');
        if (!archiveContainer) return;

        const gridContainer       = archiveContainer.querySelector('[data-product-grid="true"]');
        const paginationContainer = archiveContainer.querySelector('[data-products-pagination="true"]');
        const emptyState          = archiveContainer.querySelector('[data-product-empty="true"]');
        const countBadges         = archiveContainer.querySelectorAll('[data-product-count="true"]');
        const searchInputs        = archiveContainer.querySelectorAll('[data-product-search="true"]');
        const purchaseBtns        = archiveContainer.querySelectorAll('[data-product-purchase-mode]');
        const priceSliders        = archiveContainer.querySelectorAll('[data-product-price-range="true"]');
        const priceLabels         = archiveContainer.querySelectorAll('[data-product-price-label="true"]');
        const ipSelects           = archiveContainer.querySelectorAll('[data-product-ip-filter="true"]');
        const voltageSelects      = archiveContainer.querySelectorAll('[data-product-voltage-filter="true"]');
        const sortSelect          = archiveContainer.querySelector('[data-product-sort="true"]');
        const clearBtns           = archiveContainer.querySelectorAll('[data-product-clear-filters="true"]');

        const perPage           = parseInt(archiveContainer.getAttribute('data-per-page') || (paginationContainer ? paginationContainer.getAttribute('data-per-page') || '9' : '9'), 10) || 9;
        const sliderMax         = parseInt(archiveContainer.getAttribute('data-slider-max') || '15000000', 10) || 15000000;
        const archiveCategory   = archiveContainer.getAttribute('data-archive-category') || '';
        const archiveTaxonomy   = archiveContainer.getAttribute('data-archive-taxonomy') || '';
        const archiveTerm       = archiveContainer.getAttribute('data-archive-term') || '';
        const initialCountValue = archiveContainer.getAttribute('data-total-count') || (countBadges.length ? countBadges[0].textContent : '0');
        let lastLocationKey     = window.location.pathname + window.location.search;

        const initialGridNodes       = gridContainer ? Array.from(gridContainer.childNodes).map(n => n.cloneNode(true)) : [];
        const initialPaginationNodes = paginationContainer ? Array.from(paginationContainer.childNodes).map(n => n.cloneNode(true)) : [];

        // SEO-30: start from the URL so a GET request and the live layer agree.
        const initialParams = new URLSearchParams(window.location.search);
        const params = {
            s: initialParams.get('es_q') || '',
            purchase_mode: initialParams.get('purchase_mode') || 'all',
            ip: initialParams.get('ip') || 'all',
            voltage: initialParams.get('voltage') || 'all',
            orderby: initialParams.get('es_sort') || 'default',
        };
        const initialMaxPrice = parseInt(initialParams.get('max_price') || '', 10);
        const hasPriceSlider  = priceSliders.length > 0;
        const isAllowedSort   = val => sortSelect
            ? Array.from(sortSelect.options).some(opt => opt.value === val)
            : ['default', 'popular', 'rating', 'price-asc', 'price-desc'].includes(val);

        let currentSearch       = params.s;
        let currentPurchaseMode = params.purchase_mode;
        let currentMaxPrice     = (hasPriceSlider && initialMaxPrice > 0 && initialMaxPrice < sliderMax) ? initialMaxPrice : sliderMax;
        let currentIp           = params.ip;
        let currentVoltage      = params.voltage;
        let currentSort         = isAllowedSort(params.orderby) ? params.orderby : 'default';
        let requestSeq          = 0;

        const baseUrl = archiveContainer.getAttribute('data-shop-filter-url');
        const initiallyFiltered = hasActiveFilters() || parseInt(initialParams.get('paged') || '1', 10) > 1
            || /\/page\/\d+\/?$/.test(window.location.pathname);

        function formatPriceText(val) {
            if (val >= sliderMax) return esT('همه قیمت‌ها');
            if (val >= 1000000000) {
                const billion = val / 1000000000;
                return esT('تا ') + (Number.isInteger(billion) ? billion : billion.toFixed(1)) + esT(' میلیارد تومان');
            }
            const million = val / 1000000;
            const formatted = Number.isInteger(million) ? million : million.toFixed(1);
            return esT('تا ') + formatted + esT(' میلیون تومان');
        }

        function hasActiveFilters() {
            return (
                currentSearch.trim() !== '' ||
                currentPurchaseMode !== 'all' ||
                currentMaxPrice < sliderMax ||
                currentIp !== 'all' ||
                currentVoltage !== 'all' ||
                currentSort !== 'default'
            );
        }

        function syncClearButtonVisibility() {
            const showClear = hasActiveFilters();
            clearBtns.forEach(btn => {
                btn.classList.toggle('hidden', !showClear);
                btn.classList.toggle('inline-flex', showClear);
            });
        }

        function restoreInitialServerState() {
            if (typeof debouncedFetch !== 'undefined' && typeof debouncedFetch.cancel === 'function') {
                debouncedFetch.cancel();
            }
            requestSeq++;
            if (gridContainer) {
                gridContainer.replaceChildren(...initialGridNodes.map(n => n.cloneNode(true)));
                gridContainer.classList.remove('hidden');
                gridContainer.style.opacity = '1';
                if (typeof window.esSyncUnifiedTabs === 'function') {
                    window.esSyncUnifiedTabs(gridContainer);
                }
            }
            if (paginationContainer) {
                paginationContainer.replaceChildren(...initialPaginationNodes.map(n => n.cloneNode(true)));
                paginationContainer.classList.remove('hidden');
            }
            if (emptyState) {
                emptyState.classList.add('hidden');
            }
            countBadges.forEach(badge => {
                badge.textContent = toFa(initialCountValue);
            });
            if (window.history && window.history.replaceState) {
                const cleanUrl = new URL(window.location.href);
                ['es_q', 'max_price', 'paged', 'ip', 'voltage', 'es_sort', 'purchase_mode'].forEach(key => cleanUrl.searchParams.delete(key));
                window.history.replaceState({}, '', cleanUrl.toString());
                lastLocationKey = window.location.pathname + window.location.search;
            }
            syncClearButtonVisibility();
        }

        function filterUrl(page) {
            const nextUrl = new URL(baseUrl || window.location.href, window.location.href);
            const setParam = (key, value, isDefault) => {
                if (value && !isDefault) nextUrl.searchParams.set(key, value);
                else nextUrl.searchParams.delete(key);
            };
            setParam('es_q', currentSearch.trim(), false);
            setParam('max_price', String(currentMaxPrice), !hasPriceSlider || currentMaxPrice >= sliderMax);
            setParam('ip', currentIp, currentIp === 'all');
            setParam('voltage', currentVoltage, currentVoltage === 'all');
            setParam('es_sort', currentSort, currentSort === 'default');
            setParam('purchase_mode', currentPurchaseMode, currentPurchaseMode === 'all');
            if (page > 1) nextUrl.searchParams.set('paged', String(page));
            else nextUrl.searchParams.delete('paged');
            return nextUrl;
        }

        function fetchFilteredProducts(paged) {
            syncClearButtonVisibility();

            if (!hasActiveFilters()) {
                if (initiallyFiltered && baseUrl) window.location.assign(baseUrl + "#archive");
                else restoreInitialServerState();
                return;
            }

            const seq = ++requestSeq;
            const formData = new FormData();
            formData.append('action', 'es_filter_products');
            formData.append('paged', String(paged || 1));
            formData.append('per_page', String(perPage));
            if (archiveCategory) formData.append('category', archiveCategory);
            if (!archiveCategory && archiveTaxonomy && archiveTerm) {
                formData.append('taxonomy', archiveTaxonomy);
                formData.append('term', archiveTerm);
            }
            if (currentSearch.trim() !== '') formData.append('s', currentSearch.trim());
            formData.append('purchase_mode', currentPurchaseMode);
            if (hasPriceSlider && currentMaxPrice < sliderMax) formData.append('max_price', String(currentMaxPrice));
            if (currentIp !== 'all') formData.append('ip', currentIp);
            if (currentVoltage !== 'all') formData.append('voltage', currentVoltage);
            formData.append('sort', currentSort);
            const send = () => {
                formData.delete('nonce');
                if (currentNonce()) formData.append('nonce', currentNonce());
                return fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData,
                });
            };

            if (gridContainer) gridContainer.style.opacity = '0.5';

            // Retry once with refreshed nonces when a cached page's nonce has expired (403).
            send()
            .then(res => (res.status === 403 && typeof window.esRefreshAjaxNonces === 'function')
                ? window.esRefreshAjaxNonces().then(send, () => res)
                : res)
            .then(parseJsonResponse)
            .then(data => {
                if (seq !== requestSeq) return;
                if (gridContainer) gridContainer.style.opacity = '1';
                if (!data || !data.success || !data.data) return;

                const totalCount = parseInt(data.data.count || 0, 10);
                countBadges.forEach(badge => {
                    badge.textContent = toFa(totalCount);
                });

                if (gridContainer) {
                    const nodes = sanitizeAndParseNodes(data.data.html || '');
                    gridContainer.replaceChildren(...nodes);
                    gridContainer.classList.toggle('hidden', totalCount === 0);
                    if (totalCount > 0) {
                        if (typeof window.esSyncUnifiedTabs === 'function') {
                            window.esSyncUnifiedTabs(gridContainer);
                        }
                        if (typeof window.esObserveMotion === 'function') {
                            window.esObserveMotion(gridContainer);
                        }
                    }
                }

                if (emptyState) {
                    emptyState.classList.toggle('hidden', totalCount !== 0);
                }

                if (paginationContainer) {
                    const pagHtml = data.data.pagination || '';
                    const pagNodes = sanitizeAndParseNodes(pagHtml);
                    paginationContainer.replaceChildren(...pagNodes);
                    paginationContainer.classList.toggle('hidden', pagNodes.length === 0);
                }


                const currentPage = Number(data.data.page) || paged || 1;
                if (paginationContainer && baseUrl) {
                    paginationContainer.querySelectorAll('a.page-numbers').forEach(link => {
                        const href = link.getAttribute('href') || '';
                        const match = href.match(/[?&]paged=(\d+)/) || href.match(/\/page\/(\d+)(?:\/|$|\?)/);
                        if (match) link.href = filterUrl(Number(match[1])).toString();
                    });
                }
                if (baseUrl && window.history && window.history.pushState) {
                    window.history.pushState({}, '', filterUrl(currentPage).toString());
                    lastLocationKey = window.location.pathname + window.location.search;
                }
            })
            .catch(err => {
                if (seq !== requestSeq) return;
                if (gridContainer) gridContainer.style.opacity = '1';
                console.error('Filter error:', err);
            });
        }

        const debouncedFetch = debounce(function() {
            fetchFilteredProducts(1);
        }, 300);

        function updatePurchaseButtons(mode) {
            currentPurchaseMode = mode;
            purchaseBtns.forEach(btn => {
                const isActive = (btn.getAttribute('data-product-purchase-mode') === mode);
                btn.classList.toggle('is-active', isActive);
                btn.classList.toggle('bg-emerald-700', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('shadow-xs', isActive);
                btn.classList.toggle('text-slate-600', !isActive);
                btn.classList.toggle('hover:text-slate-900', !isActive);
                btn.classList.toggle('hover:bg-white/60', !isActive);
            });
        }

        purchaseBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const mode = this.getAttribute('data-product-purchase-mode') || 'all';
                updatePurchaseButtons(mode);
                fetchFilteredProducts(1);
            });
        });

        searchInputs.forEach(input => {
            input.addEventListener('input', function() {
                currentSearch = this.value || '';
                searchInputs.forEach(other => {
                    if (other !== input) other.value = currentSearch;
                });
                debouncedFetch();
            });
        });

        priceSliders.forEach(slider => {
            slider.addEventListener('input', function() {
                const val = parseInt(this.value || String(sliderMax), 10);
                currentMaxPrice = isNaN(val) ? sliderMax : val;
                priceSliders.forEach(other => {
                    if (other !== slider) other.value = String(currentMaxPrice);
                });
                const labelText = formatPriceText(currentMaxPrice);
                priceLabels.forEach(label => {
                    label.textContent = labelText;
                });
                debouncedFetch();
            });
        });

        ipSelects.forEach(select => {
            select.addEventListener('change', function() {
                currentIp = this.value || 'all';
                ipSelects.forEach(other => {
                    if (other !== select) other.value = currentIp;
                });
                fetchFilteredProducts(1);
            });
        });

        voltageSelects.forEach(select => {
            select.addEventListener('change', function() {
                currentVoltage = this.value || 'all';
                voltageSelects.forEach(other => {
                    if (other !== select) other.value = currentVoltage;
                });
                fetchFilteredProducts(1);
            });
        });

        if (sortSelect) {
            sortSelect.addEventListener('change', function() {
                currentSort = this.value || 'default';
                fetchFilteredProducts(1);
            });
        }

        clearBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                currentSearch       = '';
                currentPurchaseMode = 'all';
                currentMaxPrice     = sliderMax;
                currentIp           = 'all';
                currentVoltage      = 'all';
                currentSort         = 'default';

                searchInputs.forEach(input => { input.value = ''; });
                priceSliders.forEach(slider => { slider.value = String(sliderMax); });
                priceLabels.forEach(label => { label.textContent = esT('همه قیمت‌ها'); });
                ipSelects.forEach(select => { select.value = 'all'; });
                voltageSelects.forEach(select => { select.value = 'all'; });
                if (sortSelect) sortSelect.value = 'default';
                updatePurchaseButtons('all');
                fetchFilteredProducts(1);
            });
        });

        searchInputs.forEach(input => { input.value = currentSearch; });
        priceSliders.forEach(slider => { slider.value = String(currentMaxPrice); });
        priceLabels.forEach(label => { label.textContent = formatPriceText(currentMaxPrice); });
        ipSelects.forEach(select => { select.value = currentIp; });
        voltageSelects.forEach(select => { select.value = currentVoltage; });
        if (sortSelect) sortSelect.value = currentSort;
        updatePurchaseButtons(currentPurchaseMode);
        syncClearButtonVisibility();
        if (baseUrl) {
            window.addEventListener('popstate', () => {
                const nextLocationKey = window.location.pathname + window.location.search;
                if (nextLocationKey === lastLocationKey) {
                    return;
                }
                lastLocationKey = nextLocationKey;
                window.location.reload();
            });
        }

        if (paginationContainer) {
            paginationContainer.addEventListener('click', function(e) {
                const link = e.target.closest('a.page-numbers');
                if (!link || !hasActiveFilters() || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                const href = link.getAttribute('href') || '';
                const match = href.match(/[?&]paged=(\d+)/) || href.match(/\/page\/(\d+)(?:\/|$|\?)/);
                if (match || baseUrl) {
                    e.preventDefault();
                    fetchFilteredProducts(match ? parseInt(match[1], 10) : 1);
                    archiveContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        }
    }

    /**
     * Handle AJAX Form Submissions (Contact & Recruitment)
     */
    function initAjaxForms() {
        const contactForm = document.getElementById('contact-form');
        const recruitForm = document.getElementById('recruitment-form');

        function handleFormSubmit(form, action, feedbackId) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const feedbackEl = document.getElementById(feedbackId);
                const submitBtn = form.querySelector('button[type="submit"]');
                const origBtnText = submitBtn ? submitBtn.innerHTML : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.style.opacity = '0.7';
                }

                if (feedbackEl) {
                    feedbackEl.className = 'text-xs font-bold p-3 rounded-xl bg-blue-50 text-blue-700';
                    feedbackEl.textContent = esT('در حال ارسال اطلاعات، لطفاً شکیبا باشید...');
                    feedbackEl.classList.remove('hidden');
                }

                const formData = new FormData(form);
                formData.append('action', action);

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(parseJsonResponse)
                .then(data => {
                    if (data && data.success) {
                        const container = form.parentElement || document;
                        const successBox = container.querySelector('[data-contact-success="true"]');
                        const msgText = (data.data && data.data.message) ? data.data.message : esT('درخواست شما با موفقیت ثبت شد.');
                        if (feedbackEl) {
                            feedbackEl.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200';
                            feedbackEl.textContent = msgText;
                        }
                        if (successBox && form.hasAttribute('data-contact-form')) {
                            form.classList.add('hidden');
                            successBox.classList.remove('hidden');
                            successBox.classList.add('flex');
                        }
                        form.reset();
                    } else {
                        if (feedbackEl) {
                            feedbackEl.className = 'text-xs font-bold p-3 rounded-xl bg-red-50 text-red-800 border border-red-200';
                            feedbackEl.textContent = (data && data.data && data.data.message) ? data.data.message : esT('خطا در ارسال فرم. لطفاً مجدداً تلاش کنید.');
                        }
                    }
                })
                .catch(err => {
                    if (feedbackEl) {
                        feedbackEl.className = 'text-xs font-bold p-3 rounded-xl bg-red-50 text-red-800 border border-red-200';
                        feedbackEl.textContent = esT('خطای ارتباط با سرور. لطفاً اتصال اینترنت خود را بررسی نمایید.');
                    }
                })
                .finally(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.innerHTML = origBtnText;
                    }
                });
            });
        }

        if (contactForm) {
            handleFormSubmit(contactForm, 'es_submit_contact', 'contact-form-feedback');
            const container = contactForm.parentElement || document;
            const successBox = container.querySelector('[data-contact-success="true"]');
            const resetBtn = container.querySelector('[data-contact-reset="true"]');
            const feedbackEl = document.getElementById('contact-form-feedback');
            if (resetBtn && successBox) {
                resetBtn.addEventListener('click', function() {
                    successBox.classList.add('hidden');
                    successBox.classList.remove('flex');
                    contactForm.reset();
                    contactForm.classList.remove('hidden');
                    if (feedbackEl) {
                        feedbackEl.classList.add('hidden');
                        feedbackEl.textContent = '';
                    }
                });
            }
        }

        if (recruitForm) {
            if (recruitForm.tagName === 'FORM') {
                handleFormSubmit(recruitForm, 'es_submit_recruitment', 'recruitment-form-feedback');
            }

            const positionSelect = document.getElementById('recruit-position');
            const applyBtns = document.querySelectorAll('[data-recruit-apply-position]');
            if (applyBtns.length > 0) {
                applyBtns.forEach(btn => {
                    btn.addEventListener('click', function() {
                        const targetPos = (btn.getAttribute('data-recruit-apply-position') || '').trim();
                        if (positionSelect && targetPos) {
                            const normTarget = targetPos.toLowerCase();
                            let matchedOpt = null;
                            Array.from(positionSelect.options).forEach(opt => {
                                if (matchedOpt) return;
                                const optVal = (opt.value || '').trim().toLowerCase();
                                const optTxt = (opt.textContent || '').trim().toLowerCase();
                                if (optVal === normTarget || optTxt === normTarget || optTxt.includes(normTarget) || normTarget.includes(optTxt)) {
                                    matchedOpt = opt;
                                }
                            });
                            if (!matchedOpt) {
                                matchedOpt = document.createElement('option');
                                matchedOpt.value = targetPos;
                                matchedOpt.textContent = targetPos;
                                positionSelect.insertBefore(matchedOpt, positionSelect.firstChild);
                            }
                            positionSelect.value = matchedOpt.value;
                        }
                        recruitForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        recruitForm.classList.add('ese-recruit-form-highlight');
                        window.setTimeout(() => {
                            recruitForm.classList.remove('ese-recruit-form-highlight');
                        }, 1200);
                        const nameInput = document.getElementById('recruit-name');
                        if (nameInput) {
                            nameInput.focus({ preventScroll: true });
                        }
                    });
                });
            }
        }
    }

    /**
     * Auto-advancing Recruitment Jobs Accordion
     */
    function initRecruitmentAccordion() {
        const container = document.querySelector('[data-recruit-accordion="true"]');
        if (!container) return;

        const items = Array.from(container.querySelectorAll('[data-recruit-accordion-item="true"]'));
        if (items.length === 0) return;

        const autoplayMs = parseInt(container.getAttribute('data-autoplay-ms') || '0', 10);
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let currentIndex = Math.max(0, items.findIndex(el => el.getAttribute('data-open') === 'true'));
        let timerId = null;
        let isHovered = false;
        let isKbFocused = false;

        function isPaused() {
            return isHovered || isKbFocused;
        }

        function setItemState(item, isOpen) {
            const trigger = item.querySelector('[data-recruit-accordion-trigger="true"]');
            const progress = item.querySelector('[data-recruit-accordion-progress="true"]');

            item.setAttribute('data-open', isOpen ? 'true' : 'false');
            if (trigger) {
                trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
            if (progress) {
                progress.style.transition = 'none';
                progress.style.width = '0%';
            }
        }

        function openIndex(idx) {
            currentIndex = ((idx % items.length) + items.length) % items.length;
            items.forEach((item, i) => setItemState(item, i === currentIndex));
        }

        function stopTimer() {
            if (timerId !== null) {
                clearTimeout(timerId);
                timerId = null;
            }
            items.forEach(item => {
                const progress = item.querySelector('[data-recruit-accordion-progress="true"]');
                if (progress) {
                    progress.style.transition = 'none';
                    progress.style.width = '0%';
                }
            });
        }

        function scheduleNext() {
            stopTimer();
            if (autoplayMs <= 0 || items.length < 2 || prefersReduced || isPaused()) {
                return;
            }
            const activeItem = items[currentIndex];
            const activeProgress = activeItem && activeItem.getAttribute('data-open') === 'true'
                ? activeItem.querySelector('[data-recruit-accordion-progress="true"]')
                : null;
            if (activeProgress) {
                activeProgress.style.transition = 'none';
                activeProgress.style.width = '0%';
                void activeProgress.offsetWidth;
                activeProgress.style.transition = 'width ' + autoplayMs + 'ms linear';
                activeProgress.style.width = '100%';
            }
            timerId = window.setTimeout(() => {
                openIndex(currentIndex + 1);
                scheduleNext();
            }, autoplayMs);
        }

        items.forEach((item, idx) => {
            const trigger = item.querySelector('[data-recruit-accordion-trigger="true"]');
            if (!trigger) return;
            trigger.addEventListener('click', function() {
                const wasOpen = item.getAttribute('data-open') === 'true';
                if (wasOpen) {
                    setItemState(item, false);
                    stopTimer();
                    if (!isPaused() && autoplayMs > 0 && items.length > 1 && !prefersReduced) {
                        timerId = window.setTimeout(() => {
                            openIndex(idx + 1);
                            scheduleNext();
                        }, autoplayMs);
                    }
                    return;
                }
                openIndex(idx);
                scheduleNext();
            });
        });

        container.addEventListener('mouseenter', function() {
            isHovered = true;
            stopTimer();
        });
        container.addEventListener('mouseleave', function() {
            isHovered = false;
            scheduleNext();
        });
        container.addEventListener('focusin', function(e) {
            if (e.target && typeof e.target.matches === 'function' && e.target.matches(':focus-visible')) {
                isKbFocused = true;
                stopTimer();
            }
        });
        container.addEventListener('focusout', function(e) {
            if (!container.contains(e.relatedTarget)) {
                isKbFocused = false;
                scheduleNext();
            }
        });

        openIndex(currentIndex);
        scheduleNext();
    }

    document.addEventListener('DOMContentLoaded', function() {
        initProductFilters();
        initAjaxForms();
        initRecruitmentAccordion();
    });

})();
