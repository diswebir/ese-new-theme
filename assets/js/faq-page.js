/**
 * Erfan Sanat — Dedicated Modular FAQ Page Interactions
 * Live search (Persian/Arabic normalized), category filtering, topic jump cards,
 * single/multi accordion, expand/collapse all, copy direct link, and hash deep-linking.
 */
(function () {
    'use strict';
    // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
    function esT(s) {
        var m = window.erfanSanatI18n;
        return m && typeof m[s] === 'string' && m[s] !== '' ? m[s] : s;
    }


    function normalizeFa(input) {
        if (!input) {
            return '';
        }
        var str = String(input).toLowerCase();
        str = str
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .replace(/[يئ]/g, 'ی')
            .replace(/ك/g, 'ک')
            .replace(/[ةهٔ]/g, 'ه')
            .replace(/[أإآ]/g, 'ا')
            .replace(/\u200c/g, ' ');

        var faDigits = '۰۱۲۳۴۵۶۷۸۹';
        var arDigits = '٠١٢٣٤٥٦٧٨٩';
        for (var i = 0; i < 10; i++) {
            str = str.split(faDigits[i]).join(String(i));
            str = str.split(arDigits[i]).join(String(i));
        }

        return str.replace(/\s+/g, ' ').trim();
    }

    function toFaDigits(num) {
        var fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return String(num).replace(/\d/g, function (d) {
            return fa[Number(d)] || d;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var directory = document.querySelector('[data-faq-directory="true"]');
        if (!directory) {
            return;
        }

        var singleOpen = directory.getAttribute('data-faq-single-open') === '1';
        var items = Array.prototype.slice.call(directory.querySelectorAll('.es-gen-faq-item'));
        var groups = Array.prototype.slice.call(directory.querySelectorAll('[data-faq-group]'));
        var catBtns = Array.prototype.slice.call(directory.querySelectorAll('[data-faq-cat]'));
        var topicCards = Array.prototype.slice.call(document.querySelectorAll('[data-faq-jump-cat]'));
        var searchInput = document.getElementById('es-faq-search-input');
        var searchClear = document.getElementById('es-faq-search-clear');
        var searchStatus = document.getElementById('es-faq-search-status');
        var emptyState = document.getElementById('es-faq-empty-state');
        var visibleCountEl = directory.querySelector('[data-faq-visible-count]');
        var activeTitleEl = directory.querySelector('[data-faq-active-title]');
        var toggleAllBtn = directory.querySelector('[data-faq-toggle-all="true"]');
        var toggleAllLabel = directory.querySelector('[data-faq-toggle-all-label]');

        var activeCategory = 'all';
        var searchQuery = '';

        // Pre-normalize item search blobs once
        items.forEach(function (item) {
            var raw = item.getAttribute('data-faq-search-text') || item.textContent || '';
            item.dataset.normSearch = normalizeFa(raw);
        });

        function setItemOpen(item, open) {
            var btn = item.querySelector('.es-gen-faq-btn');
            var body = item.querySelector('.es-gen-faq-body');
            if (!btn || !body) {
                return;
            }
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                item.classList.add('is-open');
                body.classList.add('is-open');
            } else {
                item.classList.remove('is-open');
                body.classList.remove('is-open');
            }
        }

        function syncToggleAllState() {
            if (!toggleAllBtn || !toggleAllLabel) {
                return;
            }
            var visibleItems = items.filter(function (item) {
                return !item.hidden;
            });
            var allOpen = visibleItems.length > 0 && visibleItems.every(function (item) {
                return item.classList.contains('is-open');
            });
            toggleAllBtn.setAttribute('data-state', allOpen ? 'expanded' : 'collapsed');
            toggleAllLabel.textContent = allOpen ? esT('بستن همه') : esT('باز کردن همه');
        }

        function updateActiveCategoryUI() {
            var activeLabelText = esT('همه پرسش‌ها و پاسخ‌ها');
            catBtns.forEach(function (btn) {
                var cat = btn.getAttribute('data-faq-cat');
                var isMatch = cat === activeCategory;
                btn.classList.toggle('is-active', isMatch);
                btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
                if (isMatch && cat !== 'all') {
                    var labelEl = btn.querySelector('.es-faq-cat-label');
                    if (labelEl) {
                        activeLabelText = labelEl.textContent.trim();
                    }
                }
            });

            topicCards.forEach(function (card) {
                var cat = card.getAttribute('data-faq-jump-cat');
                card.classList.toggle('is-active', cat === activeCategory);
            });

            if (activeTitleEl) {
                activeTitleEl.textContent = activeLabelText;
            }
        }

        function applyFilters() {
            var normQ = normalizeFa(searchQuery);
            var tokens = normQ ? normQ.split(' ').filter(Boolean) : [];
            var visibleTotal = 0;

            items.forEach(function (item) {
                var itemCat = item.getAttribute('data-faq-item-cat') || '';
                var matchesCat = activeCategory === 'all' || itemCat === activeCategory;
                var matchesQuery = true;
                if (tokens.length > 0) {
                    var hay = item.dataset.normSearch || '';
                    matchesQuery = tokens.every(function (tok) {
                        return hay.indexOf(tok) !== -1;
                    });
                }
                var show = matchesCat && matchesQuery;
                item.hidden = !show;
                if (show) {
                    visibleTotal++;
                }
            });

            groups.forEach(function (group) {
                var groupItems = Array.prototype.slice.call(group.querySelectorAll('.es-gen-faq-item'));
                var hasVisible = groupItems.some(function (it) {
                    return !it.hidden;
                });
                group.hidden = !hasVisible;
            });

            if (visibleCountEl) {
                visibleCountEl.setAttribute('data-faq-visible-count', String(visibleTotal));
                visibleCountEl.textContent = toFaDigits(visibleTotal) + esT(' مورد');
            }

            if (emptyState) {
                emptyState.hidden = visibleTotal > 0;
            }

            if (searchClear) {
                searchClear.hidden = searchQuery.trim() === '';
            }

            if (searchStatus) {
                if (normQ !== '') {
                    searchStatus.hidden = false;
                    searchStatus.textContent = visibleTotal > 0
                        ? toFaDigits(visibleTotal) + esT(' نتیجه مرتبط یافت شد')
                        : esT('نتیجه‌ای یافت نشد');
                } else {
                    searchStatus.hidden = true;
                    searchStatus.textContent = '';
                }
            }

            // Auto-expand first match when searching if nothing visible is open
            if (tokens.length > 0 && visibleTotal > 0) {
                var visibleItems = items.filter(function (it) { return !it.hidden; });
                var anyOpen = visibleItems.some(function (it) { return it.classList.contains('is-open'); });
                if (!anyOpen && visibleItems[0]) {
                    setItemOpen(visibleItems[0], true);
                }
            }

            updateActiveCategoryUI();
            syncToggleAllState();
        }

        // Accordion item click
        items.forEach(function (item) {
            var btn = item.querySelector('.es-gen-faq-btn');
            if (!btn) {
                return;
            }
            btn.addEventListener('click', function () {
                var willOpen = !item.classList.contains('is-open');
                if (willOpen && singleOpen) {
                    items.forEach(function (other) {
                        if (other !== item) {
                            setItemOpen(other, false);
                        }
                    });
                }
                setItemOpen(item, willOpen);
                syncToggleAllState();
            });
        });

        // Category buttons
        catBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeCategory = btn.getAttribute('data-faq-cat') || 'all';
                applyFilters();
            });
        });

        // Topic jump cards
        topicCards.forEach(function (card) {
            card.addEventListener('click', function () {
                activeCategory = card.getAttribute('data-faq-jump-cat') || 'all';
                applyFilters();
                directory.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        // Live search input
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                searchQuery = searchInput.value || '';
                applyFilters();
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && searchInput.value !== '') {
                    searchInput.value = '';
                    searchQuery = '';
                    applyFilters();
                }
            });
        }

        if (searchClear && searchInput) {
            searchClear.addEventListener('click', function () {
                searchInput.value = '';
                searchQuery = '';
                applyFilters();
                searchInput.focus();
            });
        }

        // Reset filters from empty state
        var resetBtns = Array.prototype.slice.call(directory.querySelectorAll('[data-faq-reset-filters="true"]'));
        resetBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeCategory = 'all';
                searchQuery = '';
                if (searchInput) {
                    searchInput.value = '';
                }
                applyFilters();
            });
        });

        // Quick-search chips inside hero
        var quickChips = Array.prototype.slice.call(document.querySelectorAll('[data-faq-quick-search]'));
        quickChips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                var term = chip.getAttribute('data-faq-quick-search') || '';
                if (!term) {
                    return;
                }
                activeCategory = 'all';
                searchQuery = term;
                if (searchInput) {
                    searchInput.value = term;
                    searchInput.focus({ preventScroll: true });
                }
                applyFilters();
                directory.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        // Expand / Collapse all
        if (toggleAllBtn) {
            toggleAllBtn.addEventListener('click', function () {
                var state = toggleAllBtn.getAttribute('data-state');
                var shouldOpen = state !== 'expanded';
                items.forEach(function (item) {
                    if (!item.hidden) {
                        setItemOpen(item, shouldOpen);
                    }
                });
                syncToggleAllState();
            });
        }

        // Copy direct link
        var copyBtns = Array.prototype.slice.call(directory.querySelectorAll('[data-faq-copy-link]'));
        copyBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var hash = btn.getAttribute('data-faq-copy-link') || '';
                var targetUrl = window.location.origin + window.location.pathname + hash;
                var labelSpan = btn.querySelector('span');
                var originalText = labelSpan ? labelSpan.textContent : '';

                function markCopied() {
                    btn.classList.add('is-copied');
                    if (labelSpan) {
                        labelSpan.textContent = esT('لینک کپی شد!');
                    }
                    setTimeout(function () {
                        btn.classList.remove('is-copied');
                        if (labelSpan) {
                            labelSpan.textContent = originalText;
                        }
                    }, 2000);
                }

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(targetUrl).then(markCopied).catch(function () {});
                } else {
                    var tmp = document.createElement('input');
                    tmp.value = targetUrl;
                    document.body.appendChild(tmp);
                    tmp.select();
                    try {
                        document.execCommand('copy');
                        markCopied();
                    } catch (err) {}
                    document.body.removeChild(tmp);
                }
            });
        });

        // Hash deep-link handler
        function openFromHash() {
            var rawHash = window.location.hash ? window.location.hash.replace(/^#/, '') : '';
            if (!rawHash) {
                return;
            }
            var target = document.getElementById(rawHash);
            if (!target || !target.classList.contains('es-gen-faq-item')) {
                return;
            }
            activeCategory = 'all';
            searchQuery = '';
            if (searchInput) {
                searchInput.value = '';
            }
            applyFilters();
            if (singleOpen) {
                items.forEach(function (other) {
                    if (other !== target) {
                        setItemOpen(other, false);
                    }
                });
            }
            setItemOpen(target, true);
            syncToggleAllState();
            target.classList.remove('is-highlighted');
            void target.offsetWidth;
            target.classList.add('is-highlighted');
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        applyFilters();
        openFromHash();
        window.addEventListener('hashchange', openFromHash);
    });
})();
