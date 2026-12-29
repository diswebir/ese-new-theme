document.addEventListener('DOMContentLoaded', function () {
    // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
    function esT(s) {
        var m = window.erfanSanatI18n;
        return m && typeof m[s] === 'string' && m[s] !== '' ? m[s] : s;
    }

    const galleryContainer = document.getElementById('gallery');
    const thumbBtns = document.querySelectorAll('.es-proj-thumb-btn');
    let galleryUrls = [];

    if (galleryContainer) {
        const raw = galleryContainer.getAttribute('data-gallery-urls');
        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) galleryUrls = parsed;
            } catch (err) {}
        }
    }
    if (!galleryUrls.length && thumbBtns.length) {
        thumbBtns.forEach(function (btn) {
            const url = btn.getAttribute('data-img-url');
            if (url) galleryUrls.push(url);
        });
    }

    let currentIndex = 0;

    const mainImg = document.getElementById('es-proj-main-img');
    const sliderCounter = document.getElementById('ese-slider-counter');
    const sliderPrev = document.getElementById('ese-slider-prev');
    const sliderNext = document.getElementById('ese-slider-next');
    const expandBtn = document.getElementById('ese-open-lightbox-btn');

    const lightbox = document.getElementById('ese-lightbox');
    const lightboxImg = document.getElementById('ese-lightbox-img');
    const lightboxCounter = document.querySelector('.ese-lightbox-counter');
    const closeBtn = document.querySelector('.ese-lightbox-close');
    const overlay = document.querySelector('.ese-lightbox-overlay');
    const prevBtn = document.querySelector('.ese-lightbox-prev');
    const nextBtn = document.querySelector('.ese-lightbox-next');

    const animTokens = new WeakMap();
    const FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    let lastFocusedBeforeLightbox = null;

    function toFa(val) {
        return String(val).replace(/\d/g, function (d) {
            return FA_DIGITS[Number(d)] || d;
        });
    }

    function getLightboxFocusables() {
        if (!lightbox) return [];
        return Array.from(lightbox.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])')).filter(function (el) {
            return !el.disabled && el.offsetParent !== null;
        });
    }

    function applyGalleryImage(imgEl, nextSrc, altText) {
        if (!imgEl || !nextSrc) return;
        imgEl.removeAttribute('srcset');
        imgEl.removeAttribute('sizes');
        if (altText) {
            imgEl.alt = altText;
        }
        imgEl.src = nextSrc;
    }

    function resetImageVisualState(imgEl) {
        if (!imgEl) return;
        imgEl.style.transition = 'none';
        imgEl.style.opacity = '1';
        imgEl.style.transform = 'translateX(0) scale(1)';
        imgEl.style.filter = 'blur(0px)';
        void imgEl.offsetWidth;
        imgEl.style.transition = '';
    }

    function animateImageSwap(imgEl, nextSrc, dir, altText) {
        if (!imgEl || !nextSrc) return;
        const token = (animTokens.get(imgEl) || 0) + 1;
        animTokens.set(imgEl, token);
        clearTimeout(imgEl._esSwapTimer);

        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduceMotion) {
            applyGalleryImage(imgEl, nextSrc, altText);
            resetImageVisualState(imgEl);
            return;
        }

        const shift = dir > 0 ? '-26px' : (dir < 0 ? '26px' : '0px');
        const enterShift = dir > 0 ? '26px' : (dir < 0 ? '-26px' : '0px');

        let imgReady = false;
        let outDone = false;
        const preloader = new Image();

        function revealIncoming() {
            if (!imgReady || !outDone) return;
            if (animTokens.get(imgEl) !== token) return;

            applyGalleryImage(imgEl, nextSrc, altText);
            imgEl.style.transition = 'none';
            imgEl.style.transform = 'translateX(' + enterShift + ') scale(0.96)';
            imgEl.style.filter = 'blur(4px)';
            void imgEl.offsetWidth;

            requestAnimationFrame(function () {
                if (animTokens.get(imgEl) !== token) return;
                imgEl.style.transition = 'opacity 320ms cubic-bezier(0.22, 1, 0.36, 1), transform 340ms cubic-bezier(0.22, 1, 0.36, 1), filter 320ms ease';
                imgEl.style.opacity = '1';
                imgEl.style.transform = 'translateX(0) scale(1)';
                imgEl.style.filter = 'blur(0px)';
            });
        }

        preloader.onload = preloader.onerror = function () {
            imgReady = true;
            revealIncoming();
        };
        preloader.src = nextSrc;
        if (preloader.complete) {
            imgReady = true;
        }

        imgEl.style.transition = 'opacity 170ms cubic-bezier(0.4, 0, 1, 1), transform 170ms cubic-bezier(0.4, 0, 1, 1), filter 170ms ease';
        imgEl.style.opacity = '0';
        imgEl.style.transform = 'translateX(' + shift + ') scale(0.96)';
        imgEl.style.filter = 'blur(4px)';

        imgEl._esSwapTimer = setTimeout(function () {
            outDone = true;
            revealIncoming();
        }, 150);
    }

    function getThumbAlt(index) {
        const thumbBtn = thumbBtns[index];
        const thumbImg = thumbBtn ? thumbBtn.querySelector('img') : null;
        return thumbImg && thumbImg.alt ? thumbImg.alt : '';
    }

    function setGalleryImage(imgEl, nextUrl, dir, altText) {
        if (!imgEl || !nextUrl) return;
        if (typeof dir === 'number' && dir !== 0) {
            animateImageSwap(imgEl, nextUrl, dir, altText);
            return;
        }
        animTokens.set(imgEl, (animTokens.get(imgEl) || 0) + 1);
        clearTimeout(imgEl._esSwapTimer);
        applyGalleryImage(imgEl, nextUrl, altText);
        resetImageVisualState(imgEl);
    }

    function updateMainImage(index, dir) {
        if (!galleryUrls.length) return;
        currentIndex = (index + galleryUrls.length) % galleryUrls.length;
        setGalleryImage(mainImg, galleryUrls[currentIndex], dir, getThumbAlt(currentIndex));
        if (sliderCounter) sliderCounter.textContent = toFa(currentIndex + 1) + ' / ' + toFa(galleryUrls.length);

        thumbBtns.forEach(function (btn, idx) {
            if (idx === currentIndex) {
                btn.classList.add('border-emerald-500', 'ring-1', 'ring-emerald-400/50', 'shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]');
                btn.classList.remove('border-transparent', 'opacity-65');
                btn.setAttribute('aria-pressed', 'true');
            } else {
                btn.classList.remove('border-emerald-500', 'ring-1', 'ring-emerald-400/50', 'shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]');
                btn.classList.add('border-transparent', 'opacity-65');
                btn.setAttribute('aria-pressed', 'false');
            }
        });
    }

    function updateLightbox(index, dir) {
        if (!galleryUrls.length) return;
        currentIndex = (index + galleryUrls.length) % galleryUrls.length;
        setGalleryImage(lightboxImg, galleryUrls[currentIndex], dir, getThumbAlt(currentIndex));
        if (lightboxCounter) lightboxCounter.textContent = toFa(currentIndex + 1) + esT(' از ') + toFa(galleryUrls.length);
        updateMainImage(currentIndex, 0);
    }

    function openLightbox(index) {
        if (!lightbox) return;
        lastFocusedBeforeLightbox = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        updateLightbox(index, 0);
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (closeBtn && typeof closeBtn.focus === 'function') {
            closeBtn.focus();
        }
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('flex');
        lightbox.classList.add('hidden');
        document.body.style.overflow = '';
        if (lastFocusedBeforeLightbox && typeof lastFocusedBeforeLightbox.focus === 'function') {
            lastFocusedBeforeLightbox.focus();
        }
        lastFocusedBeforeLightbox = null;
    }

    if (sliderPrev) {
        sliderPrev.addEventListener('click', function (e) {
            e.stopPropagation();
            if (galleryUrls.length <= 1) return;
            updateMainImage(currentIndex - 1, -1);
        });
    }
    if (sliderNext) {
        sliderNext.addEventListener('click', function (e) {
            e.stopPropagation();
            if (galleryUrls.length <= 1) return;
            updateMainImage(currentIndex + 1, 1);
        });
    }

    if (mainImg && lightbox) {
        mainImg.addEventListener('click', function () {
            openLightbox(currentIndex);
        });
    }

    if (expandBtn) {
        expandBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            openLightbox(currentIndex);
        });
    }

    thumbBtns.forEach(function (btn, idx) {
        btn.addEventListener('click', function () {
            const dir = idx > currentIndex ? 1 : (idx < currentIndex ? -1 : 0);
            updateMainImage(idx, dir);
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (overlay) overlay.addEventListener('click', closeLightbox);
    if (prevBtn) prevBtn.addEventListener('click', function () {
        if (galleryUrls.length <= 1) return;
        updateLightbox(currentIndex - 1, -1);
    });
    if (nextBtn) nextBtn.addEventListener('click', function () {
        if (galleryUrls.length <= 1) return;
        updateLightbox(currentIndex + 1, 1);
    });

    document.addEventListener('keydown', function (e) {
        if (!lightbox || lightbox.classList.contains('hidden')) return;
        if (e.key === 'Escape') {
            closeLightbox();
            return;
        }
        if (e.key === 'Tab') {
            const focusables = getLightboxFocusables();
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
            return;
        }
        if (galleryUrls.length <= 1) return;
        if (e.key === 'ArrowRight' || e.key === 'ArrowUp') updateLightbox(currentIndex - 1, -1);
        if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') updateLightbox(currentIndex + 1, 1);
    });

    // Sidebar Single-Row Auto-Sliding Features (5 items)
    const featureSlider = document.getElementById('ese-sidebar-feature-slider');
    if (featureSlider) {
        const featureSlides = featureSlider.querySelectorAll('.ese-feature-slide');
        const featureDots = featureSlider.querySelectorAll('.ese-feature-dot');
        let currentFeatureIdx = 0;
        let featureTimer = null;

        function showFeatureSlide(idx) {
            if (!featureSlides.length) return;
            currentFeatureIdx = (idx + featureSlides.length) % featureSlides.length;

            featureSlides.forEach(function (slide, i) {
                if (i === currentFeatureIdx) {
                    slide.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none', 'z-0');
                    slide.classList.add('opacity-100', 'translate-y-0', 'z-10');
                } else {
                    slide.classList.remove('opacity-100', 'translate-y-0', 'z-10');
                    slide.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none', 'z-0');
                }
            });

            featureDots.forEach(function (dot, i) {
                if (i === currentFeatureIdx) {
                    dot.classList.remove('w-1.5', 'bg-slate-300');
                    dot.classList.add('w-4', 'bg-emerald-600');
                } else {
                    dot.classList.remove('w-4', 'bg-emerald-600');
                    dot.classList.add('w-1.5', 'bg-slate-300');
                }
            });
        }

        function startFeatureAutoSlide() {
            stopFeatureAutoSlide();
            featureTimer = setInterval(function () {
                showFeatureSlide(currentFeatureIdx + 1);
            }, 3500);
        }

        function stopFeatureAutoSlide() {
            if (featureTimer) {
                clearInterval(featureTimer);
                featureTimer = null;
            }
        }

        featureDots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                const targetIdx = parseInt(this.getAttribute('data-target-index') || '0', 10);
                showFeatureSlide(targetIdx);
                startFeatureAutoSlide();
            });
        });

        featureSlider.addEventListener('mouseenter', stopFeatureAutoSlide);
        featureSlider.addEventListener('mouseleave', startFeatureAutoSlide);

        startFeatureAutoSlide();
    }
});
