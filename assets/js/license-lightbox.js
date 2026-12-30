/**
 * Licenses & Honors rich lightbox modal.
 * FE-19a: split out of main.js; AssetManager enqueues it only on the licenses page, after
 * erfansanat-main (which provides window.esFocusTrap).
 */
(function () {
  "use strict";

  var enableModalFocusTrap = function (modalEl, options) {
    if (window.esFocusTrap) window.esFocusTrap.enable(modalEl, options);
  };
  var disableModalFocusTrap = function (modalEl) {
    if (window.esFocusTrap) window.esFocusTrap.disable(modalEl);
  };

  function initLicenseLightbox() {
    var TRANSPARENT_PIXEL = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    // Licenses & Honors rich lightbox modal
    var licenseModal = document.getElementById('ese-license-lightbox');
    if (licenseModal) {
      var lImgEl = document.getElementById('ese-license-lightbox-img');
      var lPlaceholderEl = document.getElementById('ese-license-lightbox-placeholder');
      var lPhCodeEl = document.getElementById('ese-license-ph-code');
      var lPhYearEl = document.getElementById('ese-license-ph-year');
      var lTitleEl = document.getElementById('ese-license-lightbox-title');
      var lCatEl = document.getElementById('ese-license-lightbox-cat');
      var lCodeEl = document.getElementById('ese-license-lightbox-code');
      var lDescEl = document.getElementById('ese-license-lightbox-desc');
      var lFullWrap = document.getElementById('ese-license-lightbox-full-wrap');
      var lFullEl = document.getElementById('ese-license-lightbox-full');
      var lIssuerWrap = document.getElementById('ese-license-lightbox-issuer-wrap');
      var lIssuerEl = document.getElementById('ese-license-lightbox-issuer');
      var lYearWrap = document.getElementById('ese-license-lightbox-year-wrap');
      var lYearEl = document.getElementById('ese-license-lightbox-year');
      var lValidityWrap = document.getElementById('ese-license-lightbox-validity-wrap');
      var lValidityEl = document.getElementById('ese-license-lightbox-validity');
      var lPdfLink = document.getElementById('ese-license-lightbox-pdf');
      var lCloseBtn = document.getElementById('ese-license-lightbox-close');
      var lDismissBtn = document.getElementById('ese-license-lightbox-dismiss');
      var lRawJson = licenseModal.getAttribute('data-licenses-json') || '';
      var lDataset = {};
      if (lRawJson) {
        try { lDataset = JSON.parse(lRawJson) || {}; } catch (err) { lDataset = {}; }
      }

      var closeLicenseModal = function () {
        licenseModal.classList.add('hidden');
        licenseModal.classList.remove('flex');
        document.body.style.overflow = '';
        if (lImgEl) lImgEl.src = TRANSPARENT_PIXEL;
        disableModalFocusTrap(licenseModal);
      };

      var openLicenseItem = function (item) {
        if (!item) return;
        if (lImgEl && lPlaceholderEl) {
          if (item.img_url) {
            lImgEl.src = item.img_url;
            lImgEl.alt = item.title || '';
            lImgEl.hidden = false;
            lPlaceholderEl.hidden = true;
          } else {
            lImgEl.src = TRANSPARENT_PIXEL;
            lImgEl.hidden = true;
            lPlaceholderEl.hidden = false;
            if (lPhCodeEl) {
              lPhCodeEl.textContent = item.code || '';
              lPhCodeEl.hidden = !item.code;
            }
            if (lPhYearEl) {
              lPhYearEl.textContent = item.year || '';
              lPhYearEl.hidden = !item.year;
            }
          }
        }
        if (lTitleEl) lTitleEl.textContent = item.title || '';
        if (lCatEl) {
          lCatEl.textContent = item.category || '';
          lCatEl.hidden = !item.category;
        }
        if (lCodeEl) {
          lCodeEl.textContent = item.code || '';
          lCodeEl.hidden = !item.code;
        }
        if (lDescEl) {
          lDescEl.textContent = item.desc || '';
          lDescEl.hidden = !item.desc;
        }
        if (lFullWrap && lFullEl) {
          lFullEl.textContent = item.full_desc || '';
          lFullWrap.hidden = !item.full_desc;
        }
        if (lIssuerWrap && lIssuerEl) {
          lIssuerEl.textContent = item.issuer || '';
          lIssuerWrap.hidden = !item.issuer;
        }
        if (lYearWrap && lYearEl) {
          lYearEl.textContent = item.year || '';
          lYearWrap.hidden = !item.year;
        }
        if (lValidityWrap && lValidityEl) {
          lValidityEl.textContent = item.validity || '';
          lValidityWrap.hidden = !item.validity;
        }
        if (lPdfLink) {
          if (item.pdf_url) {
            lPdfLink.setAttribute('href', item.pdf_url);
            lPdfLink.hidden = false;
          } else {
            lPdfLink.setAttribute('href', '#');
            lPdfLink.hidden = true;
          }
        }
        licenseModal.classList.remove('hidden');
        licenseModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        enableModalFocusTrap(licenseModal, { initialFocus: '#ese-license-lightbox-close' });
      };

      document.querySelectorAll('[data-license-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var key = btn.getAttribute('data-license-modal');
          if (key !== null && lDataset[key]) {
            openLicenseItem(lDataset[key]);
          }
        });
      });

      document.querySelectorAll('[data-license-zoom]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          openLicenseItem({
            img_url: btn.getAttribute('data-license-zoom') || '',
            title: btn.getAttribute('data-license-title') || ''
          });
        });
      });

      if (lCloseBtn) lCloseBtn.addEventListener('click', closeLicenseModal);
      if (lDismissBtn) lDismissBtn.addEventListener('click', closeLicenseModal);
      licenseModal.addEventListener('click', function (e) { if (e.target === licenseModal) closeLicenseModal(); });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !licenseModal.classList.contains('hidden')) closeLicenseModal();
      });
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLicenseLightbox);
  } else {
    initLicenseLightbox();
  }
})();
