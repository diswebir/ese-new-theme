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

    // 1. Live Search Modal / Header Handling
    function initLiveSearch() {
        const searchInputs = document.querySelectorAll('input[type="text"][name="s"], #product-sidebar-search');

        searchInputs.forEach(input => {
            input.addEventListener('input', debounce(function() {
                const term = this.value.trim();
                if (term.length < 2) return;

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

        const gridContainer = archiveContainer.querySelector('.grid.grid-cols-1');
        const countSpan     = document.querySelector('[data-product-count="true"]');
        const searchInput   = document.querySelector('#product-sidebar-search');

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
                    if (gridContainer) gridContainer.innerHTML = data.data.html;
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
    }

    document.addEventListener('DOMContentLoaded', function() {
        initLiveSearch();
        initProductFilters();
    });

})();
