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
                });
                // Activate clicked button
                this.classList.add('bg-emerald-800', 'text-white', 'shadow-sm');
                this.classList.remove('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');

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
    // 2. Gallery Thumbnails & Lightbox Modal
    // =========================================================================
    const mainImg    = document.getElementById('es-product-main-img');
    const expandBtn  = document.getElementById('ese-prod-open-lightbox-btn');
    const thumbBtns  = document.querySelectorAll('.es-thumb-btn');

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

    function updateLightbox(index) {
        if (!productImgs.length) return;
        currentIndex = (index + productImgs.length) % productImgs.length;
        if (lightboxImg) {
            lightboxImg.src = productImgs[currentIndex];
        }
        if (lightboxCounter) {
            lightboxCounter.textContent = (currentIndex + 1) + ' از ' + productImgs.length;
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
    }

    if (mainImg) {
        mainImg.addEventListener('click', function() {
            openLightbox(currentIndex);
        });
    }

    if (expandBtn) {
        expandBtn.addEventListener('click', function() {
            openLightbox(currentIndex);
        });
    }

    if (thumbBtns.length) {
        thumbBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                thumbBtns.forEach(b => {
                    b.classList.remove('border-emerald-500', 'border-2');
                    b.classList.add('border-slate-200', 'border');
                });
                this.classList.remove('border-slate-200', 'border');
                this.classList.add('border-emerald-500', 'border-2');

                const idx = parseInt(this.dataset.index, 10);
                if (!isNaN(idx)) {
                    currentIndex = idx;
                }
                if (mainImg && this.dataset.imgUrl) {
                    mainImg.src = this.dataset.imgUrl;
                }
            });
        });
    }

    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (overlay)  overlay.addEventListener('click', closeLightbox);
    if (prevBtn)  prevBtn.addEventListener('click', () => updateLightbox(currentIndex - 1));
    if (nextBtn)  nextBtn.addEventListener('click', () => updateLightbox(currentIndex + 1));

    document.addEventListener('keydown', function(e) {
        if (!lightbox || lightbox.classList.contains('hidden')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowRight' || e.key === 'ArrowUp') updateLightbox(currentIndex + 1);
        if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') updateLightbox(currentIndex - 1);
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
});
