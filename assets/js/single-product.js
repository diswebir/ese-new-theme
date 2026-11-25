/**
 * Single Product PDP interactive tabs, gallery enhancements, lightbox, and star rating.
 *
 * @package ErfanSanat\Theme
 */
document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // =========================================================================
    // 1. PDP Tab Navigation
    // =========================================================================
    const tabBtns = document.querySelectorAll('.es-pdp-tab-btn');
    const panels  = document.querySelectorAll('.es-tab-panel');

    if (tabBtns.length && panels.length) {
        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const target = this.dataset.tabTarget;

                // Deactivate all buttons
                tabBtns.forEach(b => {
                    b.classList.remove('bg-emerald-800', 'text-white', 'shadow-sm');
                    b.classList.add('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');
                    const icon = b.querySelector('[data-prod-tab-icon]');
                    if (icon) {
                        icon.classList.remove('text-white');
                        icon.classList.add('text-emerald-700');
                    }
                });
                // Activate clicked button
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
            });
        });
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
    const thumbBtns     = document.querySelectorAll('.es-thumb-btn');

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
            productImgs = JSON.parse(lightbox.dataset.galleryImages);
        } catch (e) {
            productImgs = [];
        }
    }
    if (!productImgs.length && mainImg && mainImg.src) {
        productImgs = [mainImg.src];
    }

    let currentIndex = 0;
    let slideFadeTimer = null;

    function toPersianDigits(n) {
        return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
    }

    function goToSlide(index, animate = true) {
        if (!productImgs.length) return;
        currentIndex = (index + productImgs.length) % productImgs.length;

        // 1. Update Main Slider Image with Subtle Fade
        if (mainImg) {
            if (slideFadeTimer) {
                clearTimeout(slideFadeTimer);
                slideFadeTimer = null;
            }
            if (animate) {
                mainImg.style.opacity = '0.35';
                mainImg.style.transform = 'scale(0.98)';
                slideFadeTimer = setTimeout(() => {
                    mainImg.src = productImgs[currentIndex];
                    mainImg.style.opacity = '1';
                    mainImg.style.transform = 'scale(1)';
                    slideFadeTimer = null;
                }, 140);
            } else {
                mainImg.src = productImgs[currentIndex];
                mainImg.style.opacity = '1';
                mainImg.style.transform = 'scale(1)';
            }
        }

        // 2. Update Slider Counter Badge
        if (sliderCounter) {
            sliderCounter.textContent = toPersianDigits(currentIndex + 1) + ' / ' + toPersianDigits(productImgs.length);
        }

        // 3. Update Thumbnail Highlight and Auto-scroll Horizontally Without Vertical Page Jump
        if (thumbBtns.length) {
            thumbBtns.forEach(btn => {
                const btnIdx = parseInt(btn.dataset.index, 10);
                if (btnIdx === currentIndex) {
                    btn.classList.remove('border-transparent', 'opacity-70', 'border');
                    btn.classList.add('border-emerald-500', 'border-2', 'shadow-md', 'shadow-emerald-500/20', 'opacity-100');
                    if (thumbsTrack) {
                        const targetLeft = btn.offsetLeft - (thumbsTrack.clientWidth / 2) + (btn.offsetWidth / 2);
                        if (typeof thumbsTrack.scrollTo === 'function') {
                            thumbsTrack.scrollTo({ left: targetLeft, behavior: 'smooth' });
                        } else {
                            thumbsTrack.scrollLeft = targetLeft;
                        }
                    }
                } else {
                    btn.classList.remove('border-emerald-500', 'border-2', 'shadow-md', 'shadow-emerald-500/20', 'opacity-100');
                    btn.classList.add('border-transparent', 'opacity-70');
                }
            });
        }
    }

    function updateLightbox(index) {
        if (!productImgs.length) return;
        currentIndex = (index + productImgs.length) % productImgs.length;
        if (lightboxImg) {
            lightboxImg.src = productImgs[currentIndex];
        }
        if (lightboxCounter) {
            lightboxCounter.textContent = toPersianDigits(currentIndex + 1) + ' از ' + toPersianDigits(productImgs.length);
        }
    }

    function openLightbox(index) {
        if (!lightbox) return;
        updateLightbox(index);
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('flex');
        lightbox.classList.add('hidden');
        document.body.style.overflow = '';
        goToSlide(currentIndex, false);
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
            goToSlide(currentIndex - 1);
        });
    }

    if (sliderNext) {
        sliderNext.addEventListener('click', function(e) {
            e.stopPropagation();
            goToSlide(currentIndex + 1);
        });
    }

    // Thumbnail Buttons click
    if (thumbBtns.length) {
        thumbBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const idx = parseInt(this.dataset.index, 10);
                if (!isNaN(idx)) {
                    goToSlide(idx);
                }
            });
        });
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
                    goToSlide(currentIndex + 1);
                } else {
                    goToSlide(currentIndex - 1);
                }
            }
        }, { passive: true });
    }

    // Lightbox Controls
    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (overlay)  overlay.addEventListener('click', closeLightbox);
    if (prevBtn)  prevBtn.addEventListener('click', () => updateLightbox(currentIndex - 1));
    if (nextBtn)  nextBtn.addEventListener('click', () => updateLightbox(currentIndex + 1));

    document.addEventListener('keydown', function(e) {
        if (!lightbox || lightbox.classList.contains('hidden')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') updateLightbox(currentIndex + 1);
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') updateLightbox(currentIndex - 1);
    });

    // =========================================================================
    // 3. Interactive Review Star Rating Selection
    // =========================================================================
    const starBtns    = document.querySelectorAll('.es-review-star-btn');
    const ratingInput = document.getElementById('es-review-rating-input');
    const ratingLabel = document.getElementById('es-review-rating-label');

    if (starBtns.length && ratingInput) {
        const setStarRating = function(val, label) {
            ratingInput.value = val;
            if (ratingLabel && label) {
                ratingLabel.textContent = label;
            }

            starBtns.forEach(btn => {
                const btnVal = parseInt(btn.dataset.starValue, 10);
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
                const label = this.dataset.starLabel || (val + ' از ۵ ستاره');
                setStarRating(val, label);
            });
        });
    }

    // =========================================================================
    // 4. Quantity Stepper Controls (+ / -)
    // =========================================================================
    document.addEventListener('click', function(e) {
        const plusBtn = e.target.closest('.ese-qty-plus');
        const minusBtn = e.target.closest('.ese-qty-minus');

        if (!plusBtn && !minusBtn) return;

        e.preventDefault();
        const stepper = (plusBtn || minusBtn).closest('.ese-quantity-stepper') || (plusBtn || minusBtn).closest('.quantity');
        if (!stepper) return;

        const input = stepper.querySelector('input.qty, input[type="number"], .ese-qty-input');
        if (!input || input.disabled) return;

        const currentVal = parseFloat(input.value) || 1;
        const step = parseFloat(input.getAttribute('step')) || 1;
        let min = parseFloat(input.getAttribute('min'));
        const max = parseFloat(input.getAttribute('max'));

        if (isNaN(min)) min = 1;

        let newVal = currentVal;
        if (plusBtn) {
            newVal = currentVal + step;
            if (!isNaN(max) && newVal > max) {
                newVal = max;
            }
        } else if (minusBtn) {
            newVal = currentVal - step;
            if (newVal < min) {
                newVal = min;
            }
        }

        input.value = newVal;

        // Dispatch input and change events for WooCommerce reactivity
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));

        if (window.jQuery) {
            window.jQuery(input).trigger('change');
        }
    });

    // =========================================================================
    // 5. Click-to-Copy Product SKU Micro-Interaction
    // =========================================================================
    document.querySelectorAll('.ese-sku-copy-btn[data-copy-sku]').forEach(function(btn) {
        const sku = btn.dataset.copySku || '';
        const labelEl = btn.querySelector('.sku-label');
        let resetTimer = null;

        btn.addEventListener('click', function() {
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
                labelEl.textContent = 'کپی شد';
            }

            if (resetTimer) clearTimeout(resetTimer);
            resetTimer = setTimeout(function() {
                btn.classList.remove('is-copied');
                if (labelEl) {
                    labelEl.classList.add('sku-code');
                    labelEl.textContent = sku;
                }
            }, 1400);
        });
    });
});
