/**
 * Auth (quick login) modal: open/close and focus management.
 * FE-19e: split out of main.js; AssetManager enqueues it only where template-parts/header/auth-modal.php
 * renders (guests: header account action modal_login, single product, recruitment page), after
 * erfansanat-main (which provides window.esFocusTrap, window.esUnlockBodyScroll, window.esCloseMobileDrawer).
 */
(function () {
  "use strict";

  var enableModalFocusTrap = function (modalEl, options) {
    if (window.esFocusTrap) window.esFocusTrap.enable(modalEl, options);
  };
  var disableModalFocusTrap = function (modalEl) {
    if (window.esFocusTrap) window.esFocusTrap.disable(modalEl);
  };
  var unlockBodyScroll = function () {
    if (typeof window.esUnlockBodyScroll === "function") window.esUnlockBodyScroll();
  };

  function initAuthModal() {
    // 15.0b Auth Modal (Open/Close, Focus Management)
    var authModal = document.querySelector('[data-auth-modal="true"]');
    var authOpenBtns = document.querySelectorAll(
      '[data-auth-modal-open="true"], [data-account-action="modal_login"]'
    );
    var authCloseBtns = document.querySelectorAll(
      '[data-auth-modal-close="true"], [data-auth-modal-backdrop="true"]'
    );

    function openAuthModal() {
      if (!authModal) return;
      authModal.classList.remove("hidden");
      authModal.classList.add("flex");
      authModal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
      enableModalFocusTrap(authModal, { initialFocus: "#ese-modal-username" });
    }

    function closeAuthModal() {
      if (!authModal) return;
      authModal.classList.add("hidden");
      authModal.classList.remove("flex");
      authModal.setAttribute("aria-hidden", "true");
      unlockBodyScroll();
      disableModalFocusTrap(authModal);
    }

    for (var ao = 0; ao < authOpenBtns.length; ao++) {
      authOpenBtns[ao].addEventListener("click", function (e) {
        if (!authModal) {
          var isAnchor = this.tagName === "A" && this.getAttribute("href") && this.getAttribute("href") !== "#";
          if (isAnchor) {
            return;
          }
          var fallbackUrl = this.getAttribute("data-auth-fallback-url");
          if (fallbackUrl) {
            e.preventDefault();
            window.location.href = fallbackUrl;
          }
          return;
        }
        e.preventDefault();
        if (typeof window.esCloseMobileDrawer === "function") {
          window.esCloseMobileDrawer();
        }
        openAuthModal();
      });
    }
    for (var ac = 0; ac < authCloseBtns.length; ac++) {
      authCloseBtns[ac].addEventListener("click", closeAuthModal);
    }
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && authModal && !authModal.classList.contains("hidden")) {
        closeAuthModal();
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAuthModal);
  } else {
    initAuthModal();
  }
})();
