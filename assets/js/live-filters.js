/**
 * Live AJAX Filters & Search (Native replacement for JetSearch and JetSmartFilters).
 *
 * @package ErfanSanat\Theme
 */

(function() {
    'use strict';

    const ajaxUrl = window.es_ajax_object ? window.es_ajax_object.ajax_url : '/wp-admin/admin-ajax.php';
    const nonce   = window.es_ajax_object ? window.es_ajax_object.nonce : '';

    let debounceTimer;

    function debounce(callback, delay) {
        return function(...args) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => callback.apply(this, args), delay);
        };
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

    // 1. Live Search Modal / Header Handling
    function initLiveSearch() {
        const searchInputs = document.querySelectorAll('input[type="text"][name="s"], #product-sidebar-search');

        searchInputs.forEach(input => {
            input.addEventListener('input', debounce(function() {
                const term = this.value.trim();
                if (term.length < 3) return;

                const formData = new FormData();
                formData.append('action', 'es_live_search');
                formData.append('term', term);
                if (nonce) formData.append('nonce', nonce);

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData,
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        // Render results dropdown or trigger custom event
                        const event = new CustomEvent('es-search-results', { detail: data.data });
                        window.dispatchEvent(event);
                    }
                })
                .catch(err => console.error('Live search error:', err));
            }, 300));
        });
    }

    // 2. Archive Filters (Products)
    function initProductFilters() {
        const archiveContainer = document.querySelector('[data-products-archive="true"]');
        if (!archiveContainer) return;

        const gridContainer       = archiveContainer.querySelector('.grid.grid-cols-1');
        const paginationContainer = archiveContainer.querySelector('.navigation.pagination')
            ? archiveContainer.querySelector('.navigation.pagination').parentElement
            : archiveContainer.querySelector('[data-products-pagination="true"]');
        const countSpan           = document.querySelector('[data-product-count="true"]');
        const searchInput         = document.querySelector('#product-sidebar-search');

        function fetchFilteredProducts(params) {
            const formData = new FormData();
            formData.append('action', 'es_filter_products');
            if (params.category) formData.append('category', params.category);
            if (params.s) formData.append('s', params.s);
            if (params.paged) formData.append('paged', params.paged);
            if (nonce) formData.append('nonce', nonce);

            if (gridContainer) gridContainer.style.opacity = '0.5';

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
            })
            .then(res => res.json())
            .then(data => {
                if (gridContainer) gridContainer.style.opacity = '1';
                if (data.success && data.data) {
                    if (gridContainer) {
                        const nodes = sanitizeAndParseNodes(data.data.html || '');
                        gridContainer.replaceChildren(...nodes);
                    }
                    if (paginationContainer) {
                        const pagNodes = sanitizeAndParseNodes(data.data.pagination || '');
                        paginationContainer.replaceChildren(...pagNodes);
                    }
                    if (countSpan) countSpan.textContent = data.data.count;

                    // Update URL without refresh
                    if (params.updateUrl !== false) {
                        const url = new URL(window.location);
                        if (params.s) url.searchParams.set('s', params.s);
                        else url.searchParams.delete('s');
                        window.history.pushState({}, '', url);
                    }
                }
            })
            .catch(err => {
                if (gridContainer) gridContainer.style.opacity = '1';
                console.error('Filter error:', err);
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', debounce(function() {
                fetchFilteredProducts({ s: this.value.trim() });
            }, 400));
        }

        if (paginationContainer) {
            paginationContainer.addEventListener('click', function(e) {
                const link = e.target.closest('a.page-numbers');
                if (!link) return;
                const href = link.getAttribute('href') || '';
                const match = href.match(/#page-(\d+)/);
                if (match) {
                    e.preventDefault();
                    fetchFilteredProducts({
                        s: searchInput ? searchInput.value.trim() : '',
                        paged: parseInt(match[1], 10),
                        updateUrl: false,
                    });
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
                    feedbackEl.textContent = 'در حال ارسال اطلاعات، لطفاً شکیبا باشید...';
                    feedbackEl.classList.remove('hidden');
                }

                const formData = new FormData(form);
                formData.append('action', action);

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        const container = form.parentElement || document;
                        const successBox = container.querySelector('[data-contact-success="true"]');
                        const msgText = (data.data && data.data.message) ? data.data.message : 'درخواست شما با موفقیت ثبت شد.';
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
                            feedbackEl.textContent = (data && data.data && data.data.message) ? data.data.message : 'خطا در ارسال فرم. لطفاً مجدداً تلاش کنید.';
                        }
                    }
                })
                .catch(err => {
                    if (feedbackEl) {
                        feedbackEl.className = 'text-xs font-bold p-3 rounded-xl bg-red-50 text-red-800 border border-red-200';
                        feedbackEl.textContent = 'خطای ارتباط با سرور. لطفاً اتصال اینترنت خود را بررسی نمایید.';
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
            handleFormSubmit(recruitForm, 'es_submit_recruitment', 'recruitment-form-feedback');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        initLiveSearch();
        initProductFilters();
        initAjaxForms();
    });

})();
