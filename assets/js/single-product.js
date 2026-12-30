/**
 * Single Product PDP interactive tabs, gallery enhancements, lightbox, and star rating.
 *
 * @package ErfanSanat\Theme
 */
document.addEventListener('DOMContentLoaded', function() {
    'use strict';
    // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
    function esT(s) {
        var m = window.erfanSanatI18n;
        return m && typeof m[s] === 'string' && m[s] !== '' ? m[s] : s;
    }


    // =========================================================================
    // 1. PDP Tab Navigation
    // =========================================================================
    const tabBtns = document.querySelectorAll('.es-pdp-tab-btn');
    const panels  = document.querySelectorAll('.es-tab-panel');

    if (tabBtns.length && panels.length) {
        let syncTabs = null;
        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const target = this.dataset.tabTarget;

                // Deactivate all buttons
                tabBtns.forEach(b => {
                    b.setAttribute('aria-selected', 'false');
                    b.classList.remove('bg-emerald-800', 'text-white', 'shadow-sm');
                    b.classList.add('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');
                    const icon = b.querySelector('[data-prod-tab-icon]');
                    if (icon) {
                        icon.classList.remove('text-white');
                        icon.classList.add('text-emerald-700');
                    }
                });
                // Activate clicked button
                this.setAttribute('aria-selected', 'true');
                this.classList.add('bg-emerald-800', 'text-white', 'shadow-sm');
                this.classList.remove('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');
                const activeIcon = this.querySelector('[data-prod-tab-icon]');
                if (activeIcon) {
                    activeIcon.classList.add('text-white');
                    activeIcon.classList.remove('text-emerald-700');
                }

                // Toggle panels
                panels.forEach(p => {
                    p.classList.add('hidden');
                    p.classList.remove('block');
                });
                const activePanel = document.getElementById('tab-panel-' + target);
                if (activePanel) {
                    activePanel.classList.remove('hidden');
                    activePanel.classList.add('block');
                }
                if (syncTabs) syncTabs();
            });
        });
        // FE-12b: roving tabindex + Left/Right/Home/End (RTL-aware) from main.js.
        if (window.esTabKeyNav) syncTabs = window.esTabKeyNav(tabBtns, b => b.click());
    }

    // =========================================================================
    // 2. Gallery Slider, Single-Row Thumbnails & Lightbox Modal
    // =========================================================================
    const mainImg       = document.getElementById('es-product-main-img');
    const expandBtn     = document.getElementById('ese-prod-open-lightbox-btn');
    const sliderPrev    = document.getElementById('ese-prod-slider-prev');
    const sliderNext    = document.getElementById('ese-prod-slider-next');
    const sliderCounter = document.getElementById('ese-prod-slider-counter');
    const thumbsTrack   = document.getElementById('ese-prod-thumbs-track');
    const thumbsPrev    = document.getElementById('ese-prod-thumbs-prev');
    const thumbsNext    = document.getElementById('ese-prod-thumbs-next');
    const thumbBtns     = document.querySelectorAll('.es-thumb-btn');
    const galleryDots   = document.querySelectorAll('[data-es-gallery-dot]');
    let galleryDotSync  = null; // #30: roving tabindex re-sync after any slide change

    const lightbox        = document.getElementById('ese-prod-lightbox');
    const lightboxImg     = document.getElementById('ese-prod-lightbox-img');
    const lightboxCounter = document.querySelector('.ese-prod-lightbox-counter');
    const closeBtn        = document.querySelector('.ese-prod-lightbox-close');
    const overlay         = document.querySelector('.ese-prod-lightbox-overlay');
    const prevBtn         = document.querySelector('.ese-prod-lightbox-prev');
    const nextBtn         = document.querySelector('.ese-prod-lightbox-next');

    let productImgs = [];
    if (lightbox && lightbox.dataset.galleryImages) {
        try {
            const parsedImgs = JSON.parse(lightbox.dataset.galleryImages);
            productImgs = Array.isArray(parsedImgs) ? parsedImgs : [];
        } catch (e) {
            productImgs = [];
        }
    }
    if (!productImgs.length && mainImg && mainImg.src) {
        productImgs = [mainImg.src];
    }

    let currentIndex = 0;
    const animTokens = new WeakMap();

    function toPersianDigits(n) {
        return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
    }

    function animateGalleryImage(imgEl, nextSrc, dir, animate) {
        if (!imgEl || !nextSrc) return;
        const token = (animTokens.get(imgEl) || 0) + 1;
        animTokens.set(imgEl, token);

        if (!animate) {
            imgEl.style.transition = 'none';
            imgEl.src = nextSrc;
            imgEl.removeAttribute('srcset');
            imgEl.style.opacity = '1';
            imgEl.style.transform = 'scale(1) translate3d(0, 0, 0)';
            void imgEl.offsetWidth;
            imgEl.style.transition = '';
            return;
        }

        const isRtl   = document.documentElement.dir === 'rtl' || window.getComputedStyle(imgEl).direction === 'rtl';
        const sign    = dir >= 0 ? 1 : -1;
        const outShift = isRtl ? (sign * 14) : (-sign * 14);
        const inShift  = -outShift;

        // Preload target image cleanly while fading out current frame
        let imgReady = false;
        let outDone  = false;
        const preloader = new Image();

        const revealIncoming = function() {
            if (!imgReady || !outDone) return;
            if (animTokens.get(imgEl) !== token) return;

            imgEl.style.transition = 'none';
            imgEl.src = nextSrc;
            imgEl.removeAttribute('srcset');
            imgEl.style.opacity = '0';
            imgEl.style.transform = 'scale(1.024) translate3d(' + inShift + 'px, 0, 0)';
            void imgEl.offsetWidth;

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    if (animTokens.get(imgEl) !== token) return;
                    imgEl.style.transition = '';
                    imgEl.style.opacity = '1';
                    imgEl.style.transform = 'scale(1) translate3d(0, 0, 0)';
                });
            });
        };

        preloader.onload = preloader.onerror = function() {
            imgReady = true;
            revealIncoming();
        };
        preloader.src = nextSrc;
        if (preloader.complete) {
            imgReady = true;
        }

        // Smooth GPU-composited exit animation (opacity + transform only, no paint-heavy blur)
        imgEl.style.transition = '';
        imgEl.style.opacity = '0';
        imgEl.style.transform = 'scale(0.97) translate3d(' + outShift + 'px, 0, 0)';

        setTimeout(() => {
            outDone = true;
            revealIncoming();
        }, 175);

        // Safety cap so slow network never stalls transition
        setTimeout(() => {
            if (!imgReady && animTokens.get(imgEl) === token) {
                imgReady = true;
                outDone = true;
                revealIncoming();
            }
        }, 650);
    }

    function updateThumbsNavState() {
        if (!thumbsTrack || !thumbBtns.length || (!thumbsPrev && !thumbsNext)) return;
        const trackRect = thumbsTrack.getBoundingClientRect();
        const firstRect = thumbBtns[0].getBoundingClientRect();
        const lastRect  = thumbBtns[thumbBtns.length - 1].getBoundingClientRect();
        const isRtl     = window.getComputedStyle(thumbsTrack).direction === 'rtl';

        const canPrev = isRtl ? (firstRect.right > trackRect.right + 4) : (firstRect.left < trackRect.left - 4);
        const canNext = isRtl ? (lastRect.left < trackRect.left - 4) : (lastRect.right > trackRect.right + 4);

        if (thumbsPrev) thumbsPrev.disabled = !canPrev;
        if (thumbsNext) thumbsNext.disabled = !canNext;
    }

    function goToSlide(index, animate = true, explicitDir = null) {
        if (!productImgs.length) return;
        const prevIndex = currentIndex;
        const nextIndex = (index + productImgs.length) % productImgs.length;
        if (animate && nextIndex === prevIndex) return;

        let dir = explicitDir;
        if (dir === null) {
            if (prevIndex === productImgs.length - 1 && nextIndex === 0) {
                dir = 1;
            } else if (prevIndex === 0 && nextIndex === productImgs.length - 1) {
                dir = -1;
            } else {
                dir = nextIndex >= prevIndex ? 1 : -1;
            }
        }
        currentIndex = nextIndex;

        // 1. Update Main Slider Image with Smooth Preloaded Directional Blur+Scale+Fade
        if (mainImg) {
            animateGalleryImage(mainImg, productImgs[currentIndex], dir, animate);
        }

        // 2. Update Slider Counter Badge
        if (sliderCounter) {
            sliderCounter.textContent = toPersianDigits(currentIndex + 1) + ' / ' + toPersianDigits(productImgs.length);
        }

        // 2.5 Sync S-Curve Dots
        if (galleryDots.length) {
            galleryDots.forEach(dot => {
                const dIdx = parseInt(dot.dataset.esGalleryDot, 10);
                const isCur = dIdx === currentIndex;
                dot.classList.toggle('is-active', isCur);
                dot.setAttribute('aria-selected', isCur ? 'true' : 'false');
            });
            if (galleryDotSync) galleryDotSync();
        }

        // 3. Update Thumbnail Highlight and Auto-scroll Horizontally Without Vertical Page Jump
        if (thumbBtns.length) {
            thumbBtns.forEach(btn => {
                const btnIdx = parseInt(btn.dataset.index, 10);
                const isCur = btnIdx === currentIndex;
                btn.classList.toggle('is-active', isCur);
                if (isCur && thumbsTrack) {
                    const trackRect = thumbsTrack.getBoundingClientRect();
                    const btnRect   = btn.getBoundingClientRect();
                    const delta     = (btnRect.left + btnRect.width / 2) - (trackRect.left + trackRect.width / 2);
                    if (Math.abs(delta) > 2) {
                        if (typeof thumbsTrack.scrollBy === 'function') {
                            thumbsTrack.scrollBy({ left: delta, behavior: 'smooth' });
                        } else {
                            thumbsTrack.scrollLeft += delta;
                        }
                    }
                }
            });
            setTimeout(updateThumbsNavState, 220);
        }
    }

    function updateLightbox(index, animate = true, explicitDir = null) {
        if (!productImgs.length) return;
        const prevIndex = currentIndex;
        const nextIndex = (index + productImgs.length) % productImgs.length;
        let dir = explicitDir;
        if (dir === null) {
            if (prevIndex === productImgs.length - 1 && nextIndex === 0) {
                dir = 1;
            } else if (prevIndex === 0 && nextIndex === productImgs.length - 1) {
                dir = -1;
            } else {
                dir = nextIndex >= prevIndex ? 1 : -1;
            }
        }
        currentIndex = nextIndex;
        if (lightboxImg) {
            animateGalleryImage(lightboxImg, productImgs[currentIndex], dir, animate);
        }
        if (lightboxCounter) {
            lightboxCounter.textContent = toPersianDigits(currentIndex + 1) + esT(' از ') + toPersianDigits(productImgs.length);
        }
    }

    let lastFocusedBeforeLightbox = null;

    function getLightboxFocusables() {
        if (!lightbox) return [];
        return Array.from(lightbox.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])')).filter(function (el) {
            return !el.disabled && el.offsetParent !== null;
        });
    }

    function openLightbox(index) {
        if (!lightbox) return;
        lastFocusedBeforeLightbox = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        updateLightbox(index, false);
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (lightboxImg) {
            lightboxImg.style.opacity = '0';
            lightboxImg.style.transform = 'scale(0.96) translate3d(0, 0, 0)';
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    lightboxImg.style.opacity = '1';
                    lightboxImg.style.transform = 'scale(1) translate3d(0, 0, 0)';
                });
            });
        }
        if (closeBtn && typeof closeBtn.focus === 'function') {
            closeBtn.focus();
        }
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('flex');
        lightbox.classList.add('hidden');
        document.body.style.overflow = '';
        goToSlide(currentIndex, false);
        if (lastFocusedBeforeLightbox && typeof lastFocusedBeforeLightbox.focus === 'function' && document.contains(lastFocusedBeforeLightbox)) {
            lastFocusedBeforeLightbox.focus();
        }
        lastFocusedBeforeLightbox = null;
    }

    // Main Image click opens Lightbox
    if (mainImg) {
        mainImg.addEventListener('click', function() {
            openLightbox(currentIndex);
        });
    }

    // Expand button opens Lightbox
    if (expandBtn) {
        expandBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            openLightbox(currentIndex);
        });
    }

    // Slider Next & Prev buttons on main image
    if (sliderPrev) {
        sliderPrev.addEventListener('click', function(e) {
            e.stopPropagation();
            goToSlide(currentIndex - 1, true, -1);
        });
    }

    if (sliderNext) {
        sliderNext.addEventListener('click', function(e) {
            e.stopPropagation();
            goToSlide(currentIndex + 1, true, 1);
        });
    }

    // S-Curve Dots click
    if (galleryDots.length) {
        galleryDots.forEach(dot => {
            dot.addEventListener('click', function(e) {
                e.stopPropagation();
                const idx = parseInt(this.dataset.esGalleryDot, 10);
                if (!isNaN(idx)) {
                    goToSlide(idx, true);
                }
            });
        });
        // #30: ARIA tabs keyboard pattern on the dots (roving tabindex, Arrow/Home/End, RTL-aware).
        if (window.esTabKeyNav) galleryDotSync = window.esTabKeyNav(galleryDots, d => d.click());
    }

    // Thumbnail Buttons click
    if (thumbBtns.length) {
        thumbBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const idx = parseInt(this.dataset.index, 10);
                if (!isNaN(idx)) {
                    goToSlide(idx, true);
                }
            });
        });
    }

    // Thumbnail Slider Prev / Next Controls (Exact Slot-Aligned Step + Boundary Disabled State)
    if (thumbsTrack && (thumbsPrev || thumbsNext)) {
        const getThumbSlotStep = function() {
            if (!thumbBtns.length) return 100;
            const cs  = window.getComputedStyle(thumbsTrack);
            const gap = parseFloat(cs.columnGap || cs.gap || '8') || 8;
            return Math.round(thumbBtns[0].getBoundingClientRect().width + gap);
        };

        const slideThumbs = function(dir) {
            const isRtl = window.getComputedStyle(thumbsTrack).direction === 'rtl';
            const step  = getThumbSlotStep();
            const delta = isRtl ? (-dir * step) : (dir * step);
            if (typeof thumbsTrack.scrollBy === 'function') {
                thumbsTrack.scrollBy({ left: delta, behavior: 'smooth' });
            } else {
                thumbsTrack.scrollLeft += delta;
            }
            setTimeout(updateThumbsNavState, 220);
        };

        if (thumbsPrev) {
            thumbsPrev.addEventListener('click', function(e) {
                e.stopPropagation();
                slideThumbs(-1);
            });
        }
        if (thumbsNext) {
            thumbsNext.addEventListener('click', function(e) {
                e.stopPropagation();
                slideThumbs(1);
            });
        }

        let thumbsNavRaf = 0;
        const scheduleThumbsNavState = function() {
            if (thumbsNavRaf) return;
            thumbsNavRaf = requestAnimationFrame(() => {
                thumbsNavRaf = 0;
                updateThumbsNavState();
            });
        };
        thumbsTrack.addEventListener('scroll', scheduleThumbsNavState, { passive: true });
        window.addEventListener('resize', scheduleThumbsNavState, { passive: true });
        setTimeout(updateThumbsNavState, 80);
    }

    // Touch Swipe support on main image for mobile
    if (mainImg) {
        let touchStartX = 0;
        let touchEndX = 0;
        mainImg.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        mainImg.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            const diff = touchEndX - touchStartX;
            if (Math.abs(diff) > 40) {
                // RTL: swipe left goes to next, swipe right goes to prev
                if (diff < 0) {
                    goToSlide(currentIndex + 1, true, 1);
                } else {
                    goToSlide(currentIndex - 1, true, -1);
                }
            }
        }, { passive: true });
    }

    // Lightbox Controls
    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (overlay)  overlay.addEventListener('click', closeLightbox);
    if (prevBtn)  prevBtn.addEventListener('click', () => updateLightbox(currentIndex - 1, true, -1));
    if (nextBtn)  nextBtn.addEventListener('click', () => updateLightbox(currentIndex + 1, true, 1));

    document.addEventListener('keydown', function(e) {
        if (!lightbox || lightbox.classList.contains('hidden')) return;
        if (e.key === 'Escape') { closeLightbox(); return; }
        if (e.key === 'Tab') {
            const focusables = getLightboxFocusables();
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (!lightbox.contains(document.activeElement)) {
                e.preventDefault();
                first.focus();
            } else if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
            return;
        }
        if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') updateLightbox(currentIndex + 1, true, 1);
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') updateLightbox(currentIndex - 1, true, -1);
    });

    // =========================================================================
    // 3. Interactive Review Star Rating Selection
    // =========================================================================
    const starBtns     = document.querySelectorAll('.es-review-star-btn');
    const ratingInput  = document.getElementById('es-review-rating-input');
    const ratingLabel  = document.getElementById('es-review-rating-label');
    const reviewForm   = document.getElementById('es-product-review-form');
    const ratingPicker = document.getElementById('es-review-rating-picker');
    const ratingError  = document.getElementById('es-review-rating-error');

    if (starBtns.length && ratingInput) {
        const setStarRating = function(val, label) {
            ratingInput.value = val;
            if (ratingLabel && label) {
                ratingLabel.textContent = label;
            }
            if (ratingError) {
                ratingError.textContent = '';
                ratingError.classList.add('hidden');
            }
            if (ratingPicker) {
                ratingPicker.classList.remove('border-rose-300');
                ratingPicker.classList.add('border-emerald-200/70');
            }

            starBtns.forEach(btn => {
                const btnVal = parseInt(btn.dataset.starValue, 10);
                btn.setAttribute('aria-checked', btnVal === val ? 'true' : 'false');
                const svg = btn.querySelector('.es-star-icon');
                if (btnVal <= val) {
                    btn.classList.add('border-amber-300', 'bg-amber-50/60');
                    btn.classList.remove('border-slate-100', 'bg-slate-50/70');
                    if (svg) {
                        svg.classList.add('fill-amber-400', 'text-amber-400');
                        svg.classList.remove('text-slate-300');
                    }
                } else {
                    btn.classList.remove('border-amber-300', 'bg-amber-50/60');
                    btn.classList.add('border-slate-100', 'bg-slate-50/70');
                    if (svg) {
                        svg.classList.remove('fill-amber-400', 'text-amber-400');
                        svg.classList.add('text-slate-300');
                    }
                }
            });
        };

        starBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const val   = parseInt(this.dataset.starValue, 10) || 5;
                const label = this.dataset.starLabel || (val + esT(' از ۵ ستاره'));
                setStarRating(val, label);
            });
        });

        if (reviewForm && reviewForm.dataset.ratingRequired === 'true') {
            reviewForm.addEventListener('submit', function(e) {
                const ratingVal = parseInt(ratingInput.value || '0', 10);
                if (!(ratingVal >= 1 && ratingVal <= 5)) {
                    e.preventDefault();
                    if (ratingError) {
                        ratingError.textContent = esT('لطفاً پیش از ارسال دیدگاه، امتیاز ستاره‌ای خود را انتخاب کنید.');
                        ratingError.classList.remove('hidden');
                    }
                    if (ratingPicker) {
                        ratingPicker.classList.remove('border-emerald-200/70');
                        ratingPicker.classList.add('border-rose-300');
                    }
                    starBtns[0].focus();
                }
            });
        }
    }

    // Quantity stepper (+ / -) is registered globally in assets/js/main.js
    // so both single-product pages and /cart/ share one handler.

    // =========================================================================
    // 5. Click-to-Copy Product SKU Micro-Interaction
    // =========================================================================
    document.querySelectorAll('.ese-sku-copy-btn[data-copy-sku]').forEach(function(btn) {
        const labelEl = btn.querySelector('.sku-label');
        let resetTimer = null;

        btn.addEventListener('click', function() {
            const sku = btn.dataset.copySku || '';
            if (!sku) return;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(sku).catch(function() {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = sku;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                } catch (err) {}
                document.body.removeChild(ta);
            }

            btn.classList.add('is-copied');
            if (labelEl) {
                labelEl.classList.remove('sku-code');
                labelEl.textContent = esT('کپی شد');
            }

            if (resetTimer) clearTimeout(resetTimer);
            resetTimer = setTimeout(function() {
                btn.classList.remove('is-copied');
                if (labelEl) {
                    labelEl.classList.add('sku-code');
                    labelEl.textContent = btn.dataset.copySku || '';
                }
            }, 1400);
        });
    });

    // =========================================================================
    // 5.5 Variable Product Sync (Gallery, SKU, Price Stage & Status/Inquiry)
    // =========================================================================
    if (window.jQuery && document.querySelector('form.variations_form')) {
        const jq = window.jQuery;
        const skuBtn = document.querySelector('.ese-sku-copy-btn[data-copy-sku]');
        const skuLabel = skuBtn ? skuBtn.querySelector('.sku-label') : null;
        const heroPriceEl = document.querySelector('.ese-pdp-hero-price');
        const statusPillEl = document.querySelector('.ese-pdp-status-pill');
        const statusTextEl = statusPillEl ? statusPillEl.querySelector('span') : null;
        const varOosInquiryBtn = document.querySelector('[data-var-oos-inquiry="true"]');

        const defaultMainImg = mainImg ? {
            src: mainImg.getAttribute('src') || '',
            srcset: mainImg.getAttribute('srcset') || '',
            sizes: mainImg.getAttribute('sizes') || '',
            alt: mainImg.getAttribute('alt') || ''
        } : null;
        const defaultSku = skuBtn ? {
            code: skuBtn.dataset.copySku || '',
            aria: skuBtn.getAttribute('aria-label') || '',
            label: skuLabel ? skuLabel.textContent : ''
        } : null;
        const defaultPriceHtml = heroPriceEl ? heroPriceEl.innerHTML : '';
        const defaultStatus = statusPillEl ? {
            isOos: statusPillEl.classList.contains('ese-pdp-status-pill--oos'),
            text: statusTextEl ? statusTextEl.textContent : ''
        } : null;

        function setVarOosInquiryVisible(show) {
            if (!varOosInquiryBtn) return;
            if (show) {
                varOosInquiryBtn.classList.remove('hidden');
                varOosInquiryBtn.style.display = 'flex';
            } else {
                varOosInquiryBtn.classList.add('hidden');
                varOosInquiryBtn.style.display = 'none';
            }
        }

        function restoreDefaultMainImg() {
            if (!mainImg || !defaultMainImg) return;
            if (productImgs.length > 0) {
                goToSlide(0, true);
            } else if (defaultMainImg.src) {
                mainImg.setAttribute('src', defaultMainImg.src);
            }
            if (defaultMainImg.srcset) mainImg.setAttribute('srcset', defaultMainImg.srcset);
            else mainImg.removeAttribute('srcset');
            if (defaultMainImg.sizes) mainImg.setAttribute('sizes', defaultMainImg.sizes);
            else mainImg.removeAttribute('sizes');
            mainImg.setAttribute('alt', defaultMainImg.alt);
        }

        jq(document).on('found_variation', 'form.variations_form', function(_evt, variation) {
            if (!variation || typeof variation !== 'object') return;

            const varImg = variation.image && (variation.image.full_src || variation.image.src);
            if (mainImg && varImg) {
                const matchIdx = productImgs.indexOf(varImg);
                if (matchIdx >= 0) {
                    goToSlide(matchIdx, true);
                } else {
                    mainImg.removeAttribute('srcset');
                    mainImg.removeAttribute('sizes');
                    animateGalleryImage(mainImg, varImg, 1, true);
                }
                if (variation.image && variation.image.alt) {
                    mainImg.setAttribute('alt', String(variation.image.alt));
                }
            }

            if (skuBtn && variation.sku) {
                const nextSku = String(variation.sku);
                skuBtn.dataset.copySku = nextSku;
                skuBtn.setAttribute('aria-label', esT('کپی کد محصول ') + nextSku);
                if (skuLabel && !skuBtn.classList.contains('is-copied')) {
                    skuLabel.classList.add('sku-code');
                    skuLabel.textContent = nextSku;
                }
            }

            if (heroPriceEl && typeof variation.price_html === 'string' && variation.price_html.trim() !== '') {
                heroPriceEl.innerHTML = variation.price_html;
            }

            const isOos = variation.is_in_stock === false || variation.is_purchasable === false;
            if (statusPillEl) {
                statusPillEl.classList.toggle('ese-pdp-status-pill--oos', isOos);
                if (statusTextEl) {
                    statusTextEl.textContent = isOos ? esT('ناموجود') : esT('آماده تحویل و خرید');
                }
            }
            setVarOosInquiryVisible(isOos);
        });

        jq(document).on('reset_data', 'form.variations_form', function() {
            restoreDefaultMainImg();

            if (skuBtn && defaultSku) {
                skuBtn.dataset.copySku = defaultSku.code;
                if (defaultSku.aria) skuBtn.setAttribute('aria-label', defaultSku.aria);
                if (skuLabel && !skuBtn.classList.contains('is-copied')) {
                    skuLabel.textContent = defaultSku.label;
                }
            }

            if (heroPriceEl) {
                heroPriceEl.innerHTML = defaultPriceHtml;
            }

            if (statusPillEl && defaultStatus) {
                statusPillEl.classList.toggle('ese-pdp-status-pill--oos', defaultStatus.isOos);
                if (statusTextEl) {
                    statusTextEl.textContent = defaultStatus.text;
                }
            }
            setVarOosInquiryVisible(false);
        });
    }

    // =========================================================================
    // 6. Gated Inquiry CTA -> Existing Auth Modal (Guests) / 2-Step Modal (Logged In)
    // =========================================================================
    const PENDING_INQUIRY_KEY = 'ese_pending_inquiry_url';
    const inquiryTrigger = document.querySelector('[data-ese-inquiry-trigger="true"]');
    const inquiryModal   = document.getElementById('ese-prod-inquiry-modal');
    const inquiryForm    = document.getElementById('ese-prod-inquiry-form');

    function toAsciiDigits(val) {
        const fa = '۰۱۲۳۴۵۶۷۸۹';
        const ar = '٠١٢٣٤٥٦٧٨٩';
        return String(val || '')
            .replace(/[۰-۹]/g, ch => String(fa.indexOf(ch)))
            .replace(/[٠-٩]/g, ch => String(ar.indexOf(ch)));
    }

    function openExistingAuthModalForInquiry() {
        try {
            sessionStorage.setItem(PENDING_INQUIRY_KEY, JSON.stringify({
                path: window.location.pathname + window.location.search,
                ts: Date.now()
            }));
        } catch (err) {}

        const headerAuthBtn = document.querySelector('[data-auth-modal-open="true"], [data-account-action="modal_login"]');
        const authModalEl   = document.getElementById('ese-auth-modal') || document.querySelector('[data-auth-modal="true"]');

        if (headerAuthBtn) {
            headerAuthBtn.click();
            if (authModalEl && !authModalEl.classList.contains('hidden')) {
                return;
            }
        }

        if (authModalEl) {
            authModalEl.classList.remove('hidden');
            authModalEl.classList.add('flex');
            authModalEl.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            const userInput = document.getElementById('ese-modal-username');
            if (userInput) {
                setTimeout(() => userInput.focus(), 50);
            }
        } else {
            const accountLink = document.querySelector('a[href*="my-account"], a[href*="myaccount"]');
            if (accountLink) {
                window.location.href = accountLink.href;
            }
        }
    }

    if (inquiryModal && inquiryForm) {
        if (inquiryModal.parentElement !== document.body) {
            document.body.appendChild(inquiryModal);
        }

        const stepPanes      = inquiryModal.querySelectorAll('[data-inquiry-step]');
        const stepIndicators = inquiryModal.querySelectorAll('[data-step-indicator]');
        const errorBox       = document.getElementById('ese-inquiry-error');
        const successBox     = document.getElementById('ese-inquiry-success');
        const successMsgEl   = document.getElementById('ese-inquiry-success-msg');
        const trackingCodeEl = document.getElementById('ese-inquiry-tracking-code');
        const nextBtn        = document.getElementById('ese-inquiry-next-step');
        const prevBtnStep    = document.getElementById('ese-inquiry-prev-step');
        const submitBtn      = document.getElementById('ese-inquiry-submit-btn');
        const submitTextEl   = submitBtn ? submitBtn.querySelector('[data-inquiry-submit-text]') : null;
        const closeEls       = inquiryModal.querySelectorAll('[data-inquiry-modal-close="true"], [data-inquiry-modal-backdrop="true"]');

        const nameInput  = document.getElementById('ese-inq-name');
        const phoneInput = document.getElementById('ese-inq-phone');
        const cityInput  = document.getElementById('ese-inq-city');

        function showError(msg) {
            if (!errorBox) return;
            errorBox.textContent = msg;
            errorBox.classList.remove('hidden');
        }

        function clearError() {
            if (errorBox) {
                errorBox.textContent = '';
                errorBox.classList.add('hidden');
            }
            inquiryForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        }

        let currentStep = 1;

        function setStep(stepNum) {
            currentStep = stepNum;
            clearError();
            stepPanes.forEach(pane => {
                const pStep = parseInt(pane.dataset.inquiryStep, 10);
                pane.classList.toggle('hidden', pStep !== stepNum);
            });
            stepIndicators.forEach(ind => {
                const iStep = parseInt(ind.dataset.stepIndicator, 10);
                ind.classList.toggle('is-active', iStep === stepNum);
                ind.classList.toggle('is-done', iStep < stepNum);
            });
            if (stepNum === 1 && nameInput) {
                setTimeout(() => nameInput.focus(), 40);
            } else if (stepNum === 2) {
                const qtyInput = document.getElementById('ese-inq-qty');
                if (qtyInput) setTimeout(() => qtyInput.focus(), 40);
            }
        }

        function openInquiryModal() {
            inquiryForm.classList.remove('hidden');
            if (successBox) successBox.classList.add('hidden');
            setStep(1);
            inquiryModal.classList.remove('hidden');
            inquiryModal.classList.add('flex', 'is-open');
            inquiryModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            if (window.esFocusTrap) window.esFocusTrap.enable(inquiryModal, { initialFocus: '#ese-inq-name' });
        }

        function closeInquiryModal() {
            inquiryModal.classList.add('hidden');
            inquiryModal.classList.remove('flex', 'is-open');
            inquiryModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (window.esFocusTrap) window.esFocusTrap.disable(inquiryModal);
        }

        function validateStep1() {
            clearError();
            const nameVal  = nameInput ? nameInput.value.trim() : '';
            const phoneRaw = phoneInput ? toAsciiDigits(phoneInput.value.trim()) : '';
            const phoneDigits = phoneRaw.replace(/[^0-9]/g, '');
            const cityVal  = cityInput ? cityInput.value.trim() : '';

            if (nameVal.length < 2) {
                if (nameInput) nameInput.classList.add('is-invalid');
                showError(esT('لطفاً نام و نام خانوادگی خود را وارد کنید.'));
                if (nameInput) nameInput.focus();
                return false;
            }
            if (phoneDigits.length < 8 || phoneDigits.length > 15) {
                if (phoneInput) phoneInput.classList.add('is-invalid');
                showError(esT('لطفاً یک شماره تماس یا موبایل معتبر وارد کنید.'));
                if (phoneInput) phoneInput.focus();
                return false;
            }
            if (cityVal.length < 2) {
                if (cityInput) cityInput.classList.add('is-invalid');
                showError(esT('لطفاً استان و شهر پروژه را وارد کنید.'));
                if (cityInput) cityInput.focus();
                return false;
            }
            return true;
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function() {
                if (validateStep1()) {
                    setStep(2);
                }
            });
        }

        if (prevBtnStep) {
            prevBtnStep.addEventListener('click', function() {
                setStep(1);
            });
        }

        closeEls.forEach(el => el.addEventListener('click', closeInquiryModal));
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !inquiryModal.classList.contains('hidden')) {
                closeInquiryModal();
            }
        });

        inquiryForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (currentStep === 1) {
                if (validateStep1()) {
                    setStep(2);
                }
                return;
            }
            if (!validateStep1()) {
                setStep(1);
                validateStep1();
                return;
            }
            if (typeof erfanSanatData === 'undefined' || !erfanSanatData.ajaxUrl) {
                showError(esT('تنظیمات ارتباط با سرور یافت نشد. لطفاً صفحه را تازه‌سازی کنید.'));
                return;
            }

            clearError();
            if (submitBtn) submitBtn.disabled = true;
            if (submitTextEl) submitTextEl.textContent = esT('در حال ارسال...');

            const formData = new FormData(inquiryForm);
            formData.append('action', 'es_submit_inquiry');
            formData.append('nonce', erfanSanatData.nonce || '');

            fetch(erfanSanatData.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(resp => {
                const ct = (resp.headers && typeof resp.headers.get === 'function' ? (resp.headers.get('content-type') || '') : '').toLowerCase();
                const isJson = ct.indexOf('json') !== -1;
                if (!resp.ok) {
                    if (isJson) {
                        return resp.json();
                    }
                    throw new Error('HTTP ' + resp.status);
                }
                if (ct && !isJson) {
                    throw new Error('HTTP ' + resp.status);
                }
                return resp.json();
            })
            .then(data => {
                if (data && data.success) {
                    inquiryForm.classList.add('hidden');
                    if (successBox) successBox.classList.remove('hidden');
                    if (successMsgEl) {
                        successMsgEl.textContent = (data.data && data.data.message)
                            ? data.data.message
                            : esT('درخواست استعلام شما با موفقیت ثبت شد.');
                    }
                    if (trackingCodeEl) {
                        trackingCodeEl.textContent = (data.data && data.data.tracking_code)
                            ? data.data.tracking_code
                            : 'ES-RFQ';
                    }
                } else {
                    const errMsg = (data && data.data && data.data.message)
                        ? data.data.message
                        : esT('خطا در ارسال اطلاعات. لطفاً دوباره تلاش کنید.');
                    showError(errMsg);
                }
            })
            .catch(() => {
                showError(esT('ارتباط با سرور برقرار نشد. لطفاً اتصال اینترنت خود را بررسی کنید.'));
            })
            .finally(() => {
                if (submitBtn) submitBtn.disabled = false;
                if (submitTextEl) submitTextEl.textContent = esT('ثبت و ارسال نهایی استعلام');
            });
        });

        // Auto-resume inquiry modal right after logging in on this product page
        try {
            const rawPending = sessionStorage.getItem(PENDING_INQUIRY_KEY);
            if (rawPending) {
                const pending = JSON.parse(rawPending);
                const curPath = window.location.pathname + window.location.search;
                if (pending && pending.path === curPath && (Date.now() - Number(pending.ts || 0)) < 900000) {
                    sessionStorage.removeItem(PENDING_INQUIRY_KEY);
                    openInquiryModal();
                } else {
                    sessionStorage.removeItem(PENDING_INQUIRY_KEY);
                }
            }
        } catch (err) {}

        if (inquiryTrigger) {
            inquiryTrigger.addEventListener('click', function() {
                if (this.dataset.loggedIn === '1') {
                    openInquiryModal();
                } else {
                    openExistingAuthModalForInquiry();
                }
            });
        }
    } else if (inquiryTrigger) {
        inquiryTrigger.addEventListener('click', function() {
            openExistingAuthModalForInquiry();
        });
    }
});
