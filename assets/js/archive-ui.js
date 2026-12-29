/**
 * Archive Hero Slider, Filters, Expandable SEO Description, FAQs & Mobile Drawer UI.
 * Unifies shop (archive-product.php) and projects (archive-projects.php) archive interactions.
 */
document.addEventListener('DOMContentLoaded', function () {
    // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
    function esT(s) {
        var m = window.erfanSanatI18n;
        return m && typeof m[s] === 'string' && m[s] !== '' ? m[s] : s;
    }

    // 0. Archive Hero Showcase Slider (Shop categories & Featured projects)
    var sliderRoots = document.querySelectorAll('[data-es-shop-slider="true"]');
    sliderRoots.forEach(function (root) {
        var slides = Array.prototype.slice.call(root.querySelectorAll('[data-es-slider-slide]'));
        if (slides.length < 2) return;

        var dots = Array.prototype.slice.call(root.querySelectorAll('[data-es-slider-dot]'));
        var prevBtn = root.querySelector('[data-es-slider-prev="true"]');
        var nextBtn = root.querySelector('[data-es-slider-next="true"]');
        var capInfo = root.querySelector('[data-es-slider-cap-info="true"]');
        var titleEl = root.querySelector('[data-es-slider-title="true"]');
        var yearEl = root.querySelector('[data-es-slider-year="true"]');
        var ctaEl = root.querySelector('[data-es-slider-cta="true"]');
        var intervalMs = parseInt(root.getAttribute('data-autoplay-ms') || '4000', 10) || 4000;
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var current = 0;
        var timerId = null;
        var swapTimer = null;
        var paused = false;

        function updateCaption(slide) {
            if (!titleEl || !yearEl) return;
            var nextTitle = slide.getAttribute('data-slide-title') || '';
            var nextYear = slide.getAttribute('data-slide-year') || '';
            var nextUrl = slide.getAttribute('data-slide-url') || '#archive';

            if (ctaEl) {
                ctaEl.setAttribute('href', nextUrl);
            }

            if (reduceMotion || !capInfo) {
                titleEl.textContent = nextTitle;
                titleEl.setAttribute('href', nextUrl);
                yearEl.textContent = nextYear;
                return;
            }

            clearTimeout(swapTimer);
            capInfo.classList.add('is-swapping');
            swapTimer = setTimeout(function () {
                titleEl.textContent = nextTitle;
                titleEl.setAttribute('href', nextUrl);
                yearEl.textContent = nextYear;
                capInfo.classList.remove('is-swapping');
            }, 160);
        }

        function hydrateSlideImg(slide) {
            if (!slide) return;
            var img = slide.querySelector('img[data-src]');
            if (img) {
                var realSrc = img.getAttribute('data-src');
                if (realSrc) {
                    img.setAttribute('src', realSrc);
                    img.removeAttribute('data-src');
                }
            }
        }

        function goTo(index) {
            var nextIdx = (index + slides.length) % slides.length;
            if (nextIdx === current) return;

            hydrateSlideImg(slides[nextIdx]);
            hydrateSlideImg(slides[(nextIdx + 1) % slides.length]);

            slides[current].classList.remove('is-active');
            slides[current].setAttribute('aria-hidden', 'true');
            slides[current].setAttribute('tabindex', '-1');
            if (dots[current]) {
                dots[current].classList.remove('is-active');
                dots[current].setAttribute('aria-selected', 'false');
            }

            current = nextIdx;
            slides[current].classList.add('is-active');
            slides[current].removeAttribute('aria-hidden');
            slides[current].removeAttribute('tabindex');
            if (dots[current]) {
                dots[current].classList.add('is-active');
                dots[current].setAttribute('aria-selected', 'true');
            }

            if (dotSync) dotSync();
            updateCaption(slides[current]);
        }

        function stopAutoplay() {
            if (timerId) {
                clearInterval(timerId);
                timerId = null;
            }
        }

        function startAutoplay() {
            stopAutoplay();
            if (reduceMotion || paused || document.hidden) return;
            timerId = setInterval(function () {
                goTo(current + 1);
            }, intervalMs);
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goTo(current - 1);
                startAutoplay();
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goTo(current + 1);
                startAutoplay();
            });
        }
        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                goTo(i);
                startAutoplay();
            });
        });
        // #30: ARIA tabs keyboard pattern on the dots (roving tabindex, Arrow/Home/End, RTL-aware).
        var dotSync = (window.esTabKeyNav && dots.length) ? window.esTabKeyNav(dots, function (d) { d.click(); }) : null;

        root.addEventListener('mouseenter', function () { paused = true; stopAutoplay(); });
        root.addEventListener('mouseleave', function () { paused = false; startAutoplay(); });
        root.addEventListener('focusin', function () { paused = true; stopAutoplay(); });
        root.addEventListener('focusout', function (e) {
            if (!root.contains(e.relatedTarget)) {
                paused = false;
                startAutoplay();
            }
        });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stopAutoplay();
            else startAutoplay();
        });

        var touchStartX = null;
        var viewport = root.querySelector('.es-shop-slider__viewport');
        if (viewport) {
            viewport.addEventListener('touchstart', function (e) {
                if (e.touches && e.touches.length === 1) {
                    touchStartX = e.touches[0].clientX;
                }
            }, { passive: true });
            viewport.addEventListener('touchend', function (e) {
                if (touchStartX === null || !e.changedTouches || !e.changedTouches.length) return;
                var dx = e.changedTouches[0].clientX - touchStartX;
                touchStartX = null;
                if (Math.abs(dx) > 40) {
                    goTo(dx > 0 ? current - 1 : current + 1);
                    startAutoplay();
                }
            }, { passive: true });
        }

        if (document.readyState === 'complete') {
            setTimeout(function () { hydrateSlideImg(slides[1]); }, 400);
        } else {
            window.addEventListener('load', function () {
                setTimeout(function () { hydrateSlideImg(slides[1]); }, 400);
            }, { once: true });
        }

        startAutoplay();
    });

    // 1. Expandable Archive / Category SEO Description Card
    var descCard = document.querySelector('.es-cat-description-card');
    if (descCard) {
        var content = descCard.querySelector('.es-cat-desc-content');
        var wrapper = descCard.querySelector('.es-cat-desc-wrapper');
        var fade = descCard.querySelector('.es-cat-desc-fade');
        var toggleBtn = descCard.querySelector('.es-cat-desc-toggle');
        var toggleText = descCard.querySelector('.es-cat-desc-toggle-text');
        var toggleIcon = descCard.querySelector('.es-cat-desc-icon');
        var btnWrap = descCard.querySelector('.es-cat-desc-btn-wrap');
        var COLLAPSED_HEIGHT = 240;

        if (content && wrapper && toggleBtn) {
            if (content.scrollHeight <= COLLAPSED_HEIGHT + 40) {
                wrapper.style.maxHeight = 'none';
                if (fade) fade.style.display = 'none';
                if (btnWrap) btnWrap.style.display = 'none';
            } else {
                var isExpanded = false;
                toggleBtn.addEventListener('click', function () {
                    isExpanded = !isExpanded;
                    if (isExpanded) {
                        wrapper.style.maxHeight = (content.scrollHeight + 80) + 'px';
                        if (fade) fade.style.opacity = '0';
                        if (btnWrap) btnWrap.classList.add('is-expanded');
                        if (toggleText) toggleText.textContent = esT('بستن و نمایش کمتر');
                        if (toggleIcon) toggleIcon.classList.add('rotate-180');
                        toggleBtn.setAttribute('aria-expanded', 'true');
                    } else {
                        wrapper.style.maxHeight = COLLAPSED_HEIGHT + 'px';
                        if (fade) fade.style.opacity = '1';
                        if (btnWrap) btnWrap.classList.remove('is-expanded');
                        if (toggleText) toggleText.textContent = esT('مشاهده بیشتر و مطالعه راهنما');
                        if (toggleIcon) toggleIcon.classList.remove('rotate-180');
                        toggleBtn.setAttribute('aria-expanded', 'false');
                        descCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            }
        }
    }

    // 2. Smart Filter Dropdowns (Projects Archive Sidebar)
    var dropdownBtns = document.querySelectorAll('.ese-filter-btn');
    var dropdownPanels = document.querySelectorAll('.ese-filter-dropdown-panel');

    function closeAllDropdowns() {
        dropdownPanels.forEach(function (panel) { panel.classList.remove('is-open'); });
        dropdownBtns.forEach(function (btn) {
            btn.classList.remove('is-active');
            btn.setAttribute('aria-expanded', 'false');
        });
    }

    if (dropdownBtns.length) {
        dropdownBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var targetId = this.getAttribute('data-dropdown-id');
                var targetPanel = document.getElementById(targetId);
                if (!targetPanel) return;

                var isOpen = targetPanel.classList.contains('is-open');
                closeAllDropdowns();

                if (!isOpen) {
                    targetPanel.classList.add('is-open');
                    this.classList.add('is-active');
                    this.setAttribute('aria-expanded', 'true');
                    var searchInput = targetPanel.querySelector('.ese-filter-search-box');
                    if (searchInput) {
                        setTimeout(function () { searchInput.focus(); }, 60);
                    }
                }
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.ese-filter-dropdown-wrapper')) {
                closeAllDropdowns();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAllDropdowns();
            }
        });

        dropdownPanels.forEach(function (panel) {
            panel.addEventListener('click', function (e) {
                e.stopPropagation();
            });
        });
    }

    // Live search inside inline filter card, dropdown, and mobile drawer (delegated for mirrored groups)
    function normalizeFilterText(val) {
        return (val || '')
            .trim()
            .toLowerCase()
            .replace(/\u064a/g, '\u06cc')
            .replace(/\u0643/g, '\u06a9');
    }

    function applyLiveFilterSearch(input) {
        if (!input) return;
        var container = input.closest('.ese-filter-inline-card, .ese-filter-dropdown-panel, .ese-drawer-filter-group');
        if (!container) return;

        var rawVal = (input.value || '').trim();
        var query = normalizeFilterText(rawVal);
        var clearBtn = container.querySelector('.ese-filter-search-clear');
        if (clearBtn) {
            clearBtn.classList.toggle('is-visible', rawVal.length > 0);
        }

        var visibleCount = 0;
        container.querySelectorAll('.ese-filter-item').forEach(function (item) {
            var label = normalizeFilterText(item.getAttribute('data-label') || item.textContent);
            var matched = (!query || label.indexOf(query) !== -1);
            item.style.display = matched ? 'flex' : 'none';
            if (matched) visibleCount++;
        });

        var emptyMsg = container.querySelector('[data-es-filter-empty="true"]');
        if (emptyMsg) {
            emptyMsg.classList.toggle('is-visible', visibleCount === 0);
        }
    }

    document.addEventListener('input', function (e) {
        var input = e.target && e.target.closest ? e.target.closest('.ese-filter-search-box') : null;
        if (input) {
            applyLiveFilterSearch(input);
        }
    });

    document.addEventListener('click', function (e) {
        var clearBtn = e.target && e.target.closest ? e.target.closest('.ese-filter-search-clear') : null;
        if (!clearBtn) return;
        var container = clearBtn.closest('.ese-filter-inline-card, .ese-filter-dropdown-panel, .ese-drawer-filter-group');
        if (!container) return;
        var input = container.querySelector('.ese-filter-search-box');
        if (!input) return;
        input.value = '';
        applyLiveFilterSearch(input);
        input.focus();
    });

    // 3. FAQ Accordion Handler in Shop SEO Section
    document.querySelectorAll('.es-shop-faq-card').forEach(function (card) {
        var btn = card.querySelector('.es-shop-faq-btn');
        var body = card.querySelector('.es-shop-faq-body');
        var iconWrap = btn ? btn.querySelector('span:last-child') : null;
        if (!btn || !body) return;

        if (btn.getAttribute('aria-expanded') === 'true') {
            body.style.maxHeight = body.scrollHeight + 'px';
        }

        btn.addEventListener('click', function () {
            var isExpanded = btn.getAttribute('aria-expanded') === 'true';
            if (!isExpanded) {
                btn.setAttribute('aria-expanded', 'true');
                body.classList.remove('max-h-0', 'opacity-0');
                body.classList.add('opacity-100');
                body.style.maxHeight = body.scrollHeight + 'px';
                if (iconWrap) {
                    iconWrap.classList.remove('bg-emerald-100', 'text-emerald-800', 'group-hover:bg-emerald-200');
                    iconWrap.classList.add('bg-emerald-700', 'text-white', 'rotate-45', 'shadow-2xs');
                }
            } else {
                btn.setAttribute('aria-expanded', 'false');
                body.style.maxHeight = body.scrollHeight + 'px';
                void body.offsetHeight;
                body.style.maxHeight = '0px';
                body.classList.remove('opacity-100');
                body.classList.add('max-h-0', 'opacity-0');
                if (iconWrap) {
                    iconWrap.classList.add('bg-emerald-100', 'text-emerald-800', 'group-hover:bg-emerald-200');
                    iconWrap.classList.remove('bg-emerald-700', 'text-white', 'rotate-45', 'shadow-2xs');
                }
            }
        });
    });

    // 4. Mobile Drawer Open / Close / Backdrop with Smooth Transition
    var openBtns = document.querySelectorAll('[data-archive-drawer-open="true"]');
    var closeBtns = document.querySelectorAll('[data-archive-drawer-close="true"]');
    var drawer = document.querySelector('[data-archive-drawer="true"]');
    var backdrop = document.querySelector('[data-archive-drawer-backdrop="true"]');
    var panel = document.querySelector('[data-archive-drawer-panel="true"]');

    if (drawer && drawer.getAttribute('data-drawer-ready') !== 'true') {
        drawer.setAttribute('data-drawer-ready', 'true');

        var isDrawerClosing = false;
        var drawerOpener = null; // #42: focus goes back here on close

        // #42: keyboard-reachable controls inside the open drawer (for the focus trap).
        function drawerFocusables() {
            return Array.prototype.filter.call(
                drawer.querySelectorAll('a[href], button, input, select, textarea, [tabindex]'),
                function (el) {
                    return !el.disabled && el.type !== 'hidden' && el.getAttribute('tabindex') !== '-1' && el.getClientRects().length > 0;
                }
            );
        }

        // #42: aria-expanded / aria-hidden follow the drawer however it was opened or closed.
        function syncDrawerAria() {
            var isOpen = !drawer.classList.contains('hidden');
            drawer.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            openBtns.forEach(function (btn) { btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false'); });
        }
        syncDrawerAria();
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(syncDrawerAria).observe(drawer, { attributes: true, attributeFilter: ['class'] });
        }

        function openDrawer(e) {
            isDrawerClosing = false;
            drawerOpener = (e && e.currentTarget) || document.activeElement || null;
            drawer.classList.remove('hidden');
            drawer.classList.add('flex');
            document.body.style.overflow = 'hidden';
            var first = drawerFocusables()[0];
            if (first) first.focus();

            requestAnimationFrame(function () {
                if (backdrop) {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                }
                if (panel) {
                    panel.classList.remove('translate-y-full', 'sm:translate-y-6', 'sm:scale-95');
                    panel.classList.add('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
                }
            });
        }

        function closeDrawer() {
            if (isDrawerClosing) return;
            isDrawerClosing = true;

            if (backdrop) {
                backdrop.classList.remove('opacity-100');
                backdrop.classList.add('opacity-0');
            }
            if (panel) {
                panel.classList.remove('translate-y-0', 'sm:translate-y-0', 'sm:scale-100');
                panel.classList.add('translate-y-full', 'sm:translate-y-6', 'sm:scale-95');
            }
            document.body.style.overflow = '';
            if (drawerOpener && drawerOpener.focus) drawerOpener.focus();
            drawerOpener = null;

            setTimeout(function () {
                if (isDrawerClosing) {
                    drawer.classList.add('hidden');
                    drawer.classList.remove('flex');
                    isDrawerClosing = false;
                }
            }, 300);
        }

        openBtns.forEach(function (btn) { btn.addEventListener('click', openDrawer); });
        closeBtns.forEach(function (btn) { btn.addEventListener('click', closeDrawer); });
        if (backdrop) backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !drawer.classList.contains('hidden')) {
                closeDrawer();
            }
            // #42: keep Tab / Shift+Tab inside the open drawer.
            if (e.key === 'Tab' && !drawer.classList.contains('hidden') && !isDrawerClosing) {
                var items = drawerFocusables();
                if (!items.length) return;
                var first = items[0];
                var last = items[items.length - 1];
                var active = document.activeElement;
                if (e.shiftKey && (active === first || !drawer.contains(active))) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && (active === last || !drawer.contains(active))) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });

        // #42: growing the window to desktop width closes the mobile drawer.
        var drawerDesktopMq = window.matchMedia ? window.matchMedia('(min-width: 1024px)') : null;
        if (drawerDesktopMq) {
            var onDrawerDesktop = function (ev) {
                if (ev.matches && !drawer.classList.contains('hidden')) closeDrawer();
            };
            if (drawerDesktopMq.addEventListener) drawerDesktopMq.addEventListener('change', onDrawerDesktop);
            else if (drawerDesktopMq.addListener) drawerDesktopMq.addListener(onDrawerDesktop);
        }
    }

    // 5. Sidebar Extra Categories Toggle
    var toggleCatsBtn = document.querySelector('[data-toggle-extra-cats="true"]');
    if (toggleCatsBtn) {
        toggleCatsBtn.addEventListener('click', function () {
            var extraCats = document.querySelectorAll('[data-extra-cat="true"]');
            var isExpanded = toggleCatsBtn.getAttribute('data-expanded') === 'true';
            extraCats.forEach(function (el) {
                el.classList.toggle('hidden', isExpanded);
            });
            toggleCatsBtn.setAttribute('data-expanded', isExpanded ? 'false' : 'true');
            var span = toggleCatsBtn.querySelector('span');
            var svg = toggleCatsBtn.querySelector('svg');
            if (span) span.textContent = isExpanded ? esT('نمایش همه دسته‌بندی‌ها (') + (extraCats.length + 8) + ')' : esT('نمایش کمتر');
            if (svg) svg.classList.toggle('rotate-180', !isExpanded);
        });
    }

    // 6. Auto-hide Mobile FAB when #contact or footer is visible
    var mobileFab = document.querySelector('[data-archive-fab="true"]');
    if (mobileFab && 'IntersectionObserver' in window) {
        var targets = [document.getElementById('contact'), document.querySelector('footer')].filter(Boolean);
        if (targets.length) {
            var visibleSet = new Set();
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) visibleSet.add(entry.target);
                    else visibleSet.delete(entry.target);
                });
                var shouldHide = visibleSet.size > 0;
                mobileFab.classList.toggle('opacity-0', shouldHide);
                mobileFab.classList.toggle('pointer-events-none', shouldHide);
                mobileFab.classList.toggle('translate-y-4', shouldHide);
            }, { threshold: 0.05 });
            targets.forEach(function (t) { observer.observe(t); });
        }
    }
});

/*
 * One copy of the shop filters in the HTML (SEO W4-2): the mobile drawer borrows the
 * sidebar's filter panel while it is open and hands it back when it closes.
 */
(function () {
    function initFilterPanelMove() {
        var panel = document.querySelector('[data-archive-filters="true"]');
        var drawer = document.querySelector('[data-archive-drawer="true"]');
        var slot = drawer ? drawer.querySelector('[data-archive-drawer-body="true"]') : null;
        if (!panel || !drawer || !slot || panel.getAttribute('data-move-ready') === 'true') return;
        panel.setAttribute('data-move-ready', 'true');

        var home = document.createComment('archive-filters-home');
        panel.parentNode.insertBefore(home, panel);

        function moveIn() {
            if (panel.parentNode !== slot) slot.appendChild(panel);
        }
        function moveBack() {
            if (home.parentNode && panel.parentNode !== home.parentNode) {
                home.parentNode.insertBefore(panel, home.nextSibling);
            }
        }

        document.addEventListener('click', function (e) {
            var opener = e.target && e.target.closest ? e.target.closest('[data-archive-drawer-open="true"]') : null;
            if (opener) moveIn();
        }, true);

        // #42: also move in when the drawer is opened by code, not only by a click.
        new MutationObserver(function () {
            if (drawer.classList.contains('hidden')) moveBack();
            else moveIn();
        }).observe(drawer, { attributes: true, attributeFilter: ['class'] });

        // #42: at desktop width the sidebar <aside> gets its panel back at once.
        var desktopMq = window.matchMedia ? window.matchMedia('(min-width: 1024px)') : null;
        if (desktopMq) {
            var onDesktop = function (ev) { if (ev.matches) moveBack(); };
            if (desktopMq.addEventListener) desktopMq.addEventListener('change', onDesktop);
            else if (desktopMq.addListener) desktopMq.addListener(onDesktop);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFilterPanelMove);
    } else {
        initFilterPanelMove();
    }
})();
