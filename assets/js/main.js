/**
 * Erfan Sanat Esfahan (ESE) — Pure Vanilla JS Interactive Engine
 * Zero framework dependencies. Works 100% offline over file:// and http://.
 */
(function () {
  "use strict";

  var PERSIAN_DIGITS = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];

  function toFa(val) {
    return String(val).replace(/\d/g, function (d) {
      return PERSIAN_DIGITS[Number(d)];
    });
  }
  var toPersianDigits = toFa;

  // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
  function esT(s) {
    var m = window.erfanSanatI18n;
    return m && typeof m[s] === "string" && m[s] !== "" ? m[s] : s;
  }

  window.esT = esT;

  function formatToman(num) {
    var formatted = String(num).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return toFa(formatted) + esT(" تومان");
  }

  /* ───────────────────────────────────────────────
     Focus Trap & Accessibility Management Utility
     ─────────────────────────────────────────────── */
  var activeFocusTraps = typeof Map === "function" ? new Map() : {
    _data: {},
    get: function (k) { return this._data[k]; },
    set: function (k, v) { this._data[k] = v; },
    delete: function (k) { delete this._data[k]; }
  };

  function enableModalFocusTrap(modalEl, options) {
    if (!modalEl) return;
    options = options || {};
    var previousActiveEl = document.activeElement;

    var focusableSelector = 'a[href], area[href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function getFocusableElements() {
      var all = modalEl.querySelectorAll(focusableSelector);
      var visible = [];
      for (var i = 0; i < all.length; i++) {
        var el = all[i];
        if (el.offsetParent !== null || el.getClientRects().length > 0) {
          visible.push(el);
        }
      }
      return visible;
    }

    var initialTarget = options.initialFocus
      ? modalEl.querySelector(options.initialFocus)
      : null;
    if (!initialTarget) {
      var focusables = getFocusableElements();
      initialTarget = focusables.length > 0 ? focusables[0] : modalEl;
    }
    var focusTimer = null;
    if (initialTarget && typeof initialTarget.focus === "function") {
      focusTimer = setTimeout(function () {
        initialTarget.focus();
      }, 50);
    }

    function keyHandler(e) {
      if (e.key !== "Tab" && e.keyCode !== 9) return;
      var currentFocusables = getFocusableElements();
      if (currentFocusables.length === 0) {
        e.preventDefault();
        return;
      }
      var first = currentFocusables[0];
      var last = currentFocusables[currentFocusables.length - 1];

      if (e.shiftKey) {
        if (document.activeElement === first || !modalEl.contains(document.activeElement)) {
          e.preventDefault();
          last.focus();
        }
      } else {
        if (document.activeElement === last || !modalEl.contains(document.activeElement)) {
          e.preventDefault();
          first.focus();
        }
      }
    }

    var prevTrap = typeof activeFocusTraps.get === "function" ? activeFocusTraps.get(modalEl) : null;
    if (prevTrap && prevTrap.keyHandler) {
      modalEl.removeEventListener("keydown", prevTrap.keyHandler);
      if (prevTrap.focusTimer) clearTimeout(prevTrap.focusTimer);
      previousActiveEl = prevTrap.previousActiveEl || previousActiveEl;
    }

    modalEl.addEventListener("keydown", keyHandler);
    if (typeof activeFocusTraps.set === "function") {
      activeFocusTraps.set(modalEl, {
        previousActiveEl: previousActiveEl,
        keyHandler: keyHandler,
        focusTimer: focusTimer,
      });
    }
  }

  function disableModalFocusTrap(modalEl) {
    if (!modalEl) return;
    var trap = typeof activeFocusTraps.get === "function" ? activeFocusTraps.get(modalEl) : null;
    if (trap) {
      if (trap.focusTimer) clearTimeout(trap.focusTimer);
      modalEl.removeEventListener("keydown", trap.keyHandler);
      if (trap.previousActiveEl && typeof trap.previousActiveEl.focus === "function") {
        try {
          trap.previousActiveEl.focus();
        } catch (e) {}
      }
      if (typeof activeFocusTraps.delete === "function") {
        activeFocusTraps.delete(modalEl);
      }
    }
  }

  // Shared with page scripts (single-product.js) so every modal uses one focus trap.
  window.esFocusTrap = { enable: enableModalFocusTrap, disable: disableModalFocusTrap };

  // FE-12b: ARIA tabs keyboard pattern — roving tabindex + Left/Right/Home/End (RTL-aware:
  // in RTL ArrowLeft moves to the next tab). Returns sync() to re-run after other activations.
  function esTabKeyNav(tabs, onActivate) {
    tabs = Array.prototype.slice.call(tabs);
    var sync = function () {
      var sel = 0;
      for (var i = 0; i < tabs.length; i++) {
        if (tabs[i].getAttribute("aria-selected") === "true") { sel = i; break; }
      }
      for (var j = 0; j < tabs.length; j++) tabs[j].tabIndex = j === sel ? 0 : -1;
    };
    var onKey = function (e) {
      var i = tabs.indexOf(this);
      var rtl = (window.getComputedStyle(this).direction || document.documentElement.dir) === "rtl";
      var n;
      if (e.key === "ArrowLeft") n = rtl ? i + 1 : i - 1;
      else if (e.key === "ArrowRight") n = rtl ? i - 1 : i + 1;
      else if (e.key === "Home") n = 0;
      else if (e.key === "End") n = tabs.length - 1;
      else return;
      e.preventDefault();
      var next = tabs[(n + tabs.length) % tabs.length];
      next.focus();
      if (onActivate) onActivate(next);
      sync();
    };
    for (var k = 0; k < tabs.length; k++) tabs[k].addEventListener("keydown", onKey);
    sync();
    return sync;
  }
  window.esTabKeyNav = esTabKeyNav;

  function prefersReducedMotion() {
    return typeof window.matchMedia === "function" &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  }

  function hasOpenBlockingOverlay() {
    var mobileMenu = document.querySelector('[data-mobile-menu="true"]');
    if (mobileMenu && !mobileMenu.classList.contains("hidden")) return true;
    var cartModal = document.querySelector('[data-cart-modal="true"]');
    if (cartModal && !cartModal.classList.contains("hidden")) return true;
    var authModal = document.querySelector('[data-auth-modal="true"]');
    if (authModal && !authModal.classList.contains("hidden")) return true;
    var reportModal = document.getElementById("ese-site-report-modal");
    if (reportModal && !reportModal.hidden) return true;
    var inquiryModal = document.getElementById("ese-prod-inquiry-modal");
    if (inquiryModal && !inquiryModal.classList.contains("hidden")) return true;
    var lightbox = document.getElementById("ese-lightbox");
    if (lightbox && !lightbox.classList.contains("hidden")) return true;
    var archiveDrawer = document.querySelector('[data-archive-drawer="true"]');
    if (archiveDrawer && !archiveDrawer.classList.contains("hidden")) return true;
    return false;
  }

  function unlockBodyScrollIfNoneOpen() {
    if (!hasOpenBlockingOverlay()) {
      document.body.style.overflow = "";
    }
  }

  function parseJsonResponse(res) {
    var ct = res.headers && typeof res.headers.get === "function"
      ? (res.headers.get("content-type") || "")
      : "";
    var isJson = ct.toLowerCase().indexOf("json") !== -1;
    if (!res.ok) {
      if (isJson) {
        return res.json();
      }
      throw new Error("HTTP " + res.status);
    }
    if (ct && !isJson) {
      throw new Error("Unexpected content-type: " + ct);
    }
    return res.json();
  }

  /* WOO-R1: a page served from LiteSpeed's cache can carry nonces older than their
     lifetime. es_get_cart_fragments returns a fresh set; AJAX calls that get a 403
     refresh the nonces once and retry. */
  function getAjaxUrl() {
    return (window.erfanSanatData && window.erfanSanatData.ajaxUrl) ||
           (window.es_ajax_object && window.es_ajax_object.ajax_url) ||
           "/wp-admin/admin-ajax.php";
  }

  function applyAjaxNonces(nonces) {
    if (!nonces) return;
    if (nonces.erfansanat_nonce && window.erfanSanatData) window.erfanSanatData.nonce = nonces.erfansanat_nonce;
    if (nonces.es_ajax_nonce && window.es_ajax_object) window.es_ajax_object.nonce = nonces.es_ajax_nonce;
  }

  var pendingNonceRefresh = null;
  function refreshAjaxNonces() {
    if (pendingNonceRefresh) return pendingNonceRefresh;
    var body = new FormData();
    body.append("action", "es_get_cart_fragments");
    pendingNonceRefresh = fetch(getAjaxUrl(), { method: "POST", body: body, credentials: "same-origin" })
      .then(parseJsonResponse)
      .then(function (data) {
        if (data && data.success && data.data) applyAjaxNonces(data.data.nonces);
        return data;
      })
      .finally(function () { pendingNonceRefresh = null; });
    return pendingNonceRefresh;
  }
  window.esRefreshAjaxNonces = refreshAjaxNonces;

  // buildInit() is called again for the retry so it picks up the refreshed nonce.
  function fetchWithNonceRetry(url, buildInit) {
    return fetch(url, buildInit()).then(function (res) {
      if (res.status !== 403) return res;
      return refreshAjaxNonces().then(
        function () { return fetch(url, buildInit()); },
        function () { return res; }
      );
    });
  }

  var closeMobileDrawer = null;
  var ensureMobileNavHydrated = null;

  /* ───────────────────────────────────────────────
     1. Navbar Scroll Effect & Mobile Menu Drawer
     ─────────────────────────────────────────────── */
  function initNavbar() {
    var header = document.querySelector('[data-navbar-header="true"]');
    var toggleBtn = document.querySelector('[data-mobile-toggle="true"]');
    var mobileMenu = document.querySelector('[data-mobile-menu="true"]');
    var iconOpen = document.querySelector('[data-icon-open="true"]');
    var iconClose = document.querySelector('[data-icon-close="true"]');

    if (header) {
      var stickyMode = header.getAttribute("data-header-sticky") || "fixed";
      var bgStyle = header.getAttribute("data-header-bg") || "glass";
      var borderStyle = header.getAttribute("data-header-border") || "border_bottom";
      var lastScrollY = window.scrollY;

      var syncHeaderHeightVars = function () {
        var rootStyle = document.documentElement.style;
        var headerH = Math.ceil(header.getBoundingClientRect().height);
        var topbar = header.querySelector('[data-topbar="true"]');
        var topbarH = topbar ? Math.ceil(topbar.getBoundingClientRect().height) : 0;
        var navH = Math.max(0, headerH - topbarH);
        if (navH > 0) {
          rootStyle.setProperty("--es-nav-height", navH + "px");
        }
        if (stickyMode === "static") {
          rootStyle.setProperty("--es-header-height", "0px");
          rootStyle.setProperty("--es-topbar-height", "0px");
          return;
        }
        if (headerH > 0) {
          rootStyle.setProperty("--es-header-height", headerH + "px");
        }
        rootStyle.setProperty("--es-topbar-height", topbarH + "px");
      };
      syncHeaderHeightVars();
      window.addEventListener("resize", syncHeaderHeightVars, { passive: true });
      if (typeof ResizeObserver === "function") {
        try {
          new ResizeObserver(syncHeaderHeightVars).observe(header);
        } catch (e) {}
      }

      var updateScroll = function () {
        var currentScrollY = window.scrollY;
        header.classList.toggle("is-past-adminbar", currentScrollY >= 46);

        // 1. Smart Hide behavior (hide on scroll down past threshold, show on scroll up)
        if (stickyMode === "smart_hide") {
          if (currentScrollY > 90 && currentScrollY > lastScrollY) {
            header.classList.add("-translate-y-full");
          } else {
            header.classList.remove("-translate-y-full");
          }
        }

        // 2. Transparent Home scroll background restoration (front page only, matching site-header.php)
        var isHomePage = header.hasAttribute("data-header-is-home")
          ? header.getAttribute("data-header-is-home") === "1"
          : document.body.classList.contains("home");
        if (bgStyle === "transparent_home" && isHomePage) {
          if (currentScrollY > 28) {
            header.classList.add("bg-white/95", "backdrop-blur-md");
            header.classList.remove("bg-transparent", "backdrop-blur-none");
          } else {
            header.classList.remove("bg-white/95", "backdrop-blur-md");
            header.classList.add("bg-transparent", "backdrop-blur-none");
          }
        }

        // 3. Border and Shadow respect user choice
        if (borderStyle !== "none") {
          if (currentScrollY > 28) {
            if (borderStyle === "border_bottom") {
              header.classList.add(
                "border-emerald-100",
                "shadow-[0_8px_30px_-20px_rgba(0,168,62,.35)]"
              );
              header.classList.remove(
                "border-transparent",
                "shadow-[0_1px_0_0_rgba(5,150,105,0.04)]"
              );
            } else if (borderStyle === "drop_shadow") {
              header.classList.add("shadow-[0_8px_30px_-20px_rgba(0,168,62,.35)]");
              header.classList.remove("shadow-[0_1px_0_0_rgba(5,150,105,0.04)]");
            }
          } else {
            if (borderStyle === "border_bottom") {
              header.classList.remove(
                "border-emerald-100",
                "shadow-[0_8px_30px_-20px_rgba(0,168,62,.35)]"
              );
              header.classList.add(
                "border-transparent",
                "shadow-[0_1px_0_0_rgba(5,150,105,0.04)]"
              );
            } else if (borderStyle === "drop_shadow") {
              header.classList.remove("shadow-[0_8px_30px_-20px_rgba(0,168,62,.35)]");
              header.classList.add("shadow-[0_1px_0_0_rgba(5,150,105,0.04)]");
            }
          }
        } else {
          // borderStyle === 'none' - ensure no border or heavy shadow injected on scroll
          header.classList.remove(
            "border-emerald-100",
            "shadow-[0_8px_30px_-20px_rgba(0,168,62,.35)]"
          );
        }

        lastScrollY = currentScrollY;
      };
      updateScroll();
      var scrollTicking = false;
      window.addEventListener("scroll", function () {
        if (!scrollTicking) {
          scrollTicking = true;
          window.requestAnimationFrame(function () {
            updateScroll();
            scrollTicking = false;
          });
        }
      }, { passive: true });
    }

    if (toggleBtn && mobileMenu) {
      var isOpen = false;
      var closeBtns = mobileMenu.querySelectorAll('[data-mobile-close="true"], [data-mobile-backdrop="true"]');
      var setMenuOpen = function (next) {
        isOpen = next;
        toggleBtn.setAttribute("aria-expanded", String(isOpen));
        var toggleLabel = isOpen ? toggleBtn.getAttribute("data-label-close") : toggleBtn.getAttribute("data-label-open");
        if (toggleLabel) toggleBtn.setAttribute("aria-label", toggleLabel);
        mobileMenu.setAttribute("aria-hidden", String(!isOpen));
        if (isOpen) {
          if (typeof ensureMobileNavHydrated === "function") {
            ensureMobileNavHydrated();
          }
          mobileMenu.classList.remove("hidden");
          mobileMenu.classList.add("block");
          document.body.style.overflow = "hidden";
          if (iconOpen) iconOpen.classList.add("hidden");
          if (iconClose) iconClose.classList.remove("hidden");
          enableModalFocusTrap(mobileMenu, { initialFocus: '[data-mobile-close="true"]' });
        } else {
          mobileMenu.classList.add("hidden");
          mobileMenu.classList.remove("block");
          unlockBodyScrollIfNoneOpen();
          if (iconOpen) iconOpen.classList.remove("hidden");
          if (iconClose) iconClose.classList.add("hidden");
          disableModalFocusTrap(mobileMenu);
        }
      };

      closeMobileDrawer = function () {
        if (isOpen) {
          setMenuOpen(false);
        }
      };

      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && isOpen) {
          var reportModal = document.getElementById("ese-site-report-modal");
          if (reportModal && !reportModal.hidden) return;
          setMenuOpen(false);
        }
      });

      toggleBtn.addEventListener("click", function () {
        setMenuOpen(!isOpen);
      });

      for (var c = 0; c < closeBtns.length; c++) {
        closeBtns[c].addEventListener("click", function () {
          setMenuOpen(false);
        });
      }

      mobileMenu.addEventListener("click", function (ev) {
        var anchor = ev.target && ev.target.closest ? ev.target.closest("a[href]") : null;
        if (anchor) {
          setMenuOpen(false);
        }
      });
    }
  }

  /* ───────────────────────────────────────────────
     2. Footer Scroll-to-Top Button
     ─────────────────────────────────────────────── */
  function initScrollTop() {
    var btns = document.querySelectorAll('[data-scroll-top="true"]');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener("click", function () {
        window.scrollTo({ top: 0, behavior: "smooth" });
      });
    }
  }

  /* ───────────────────────────────────────────────
     3. Statistical Counters (About Section)
     ─────────────────────────────────────────────── */
  function initCounters() {
    var counters = document.querySelectorAll("[data-counter-target]");
    if (!counters.length) return;

    var animateCounter = function (el) {
      if (el.getAttribute("data-counted") === "true") return;
      el.setAttribute("data-counted", "true");
      var target = parseInt(el.getAttribute("data-counter-target") || "0", 10);
      var suffix = el.getAttribute("data-counter-suffix") || "";
      if (!target || isNaN(target)) return;

      var duration = 1400;
      var startTime = null;

      function step(timestamp) {
        if (!startTime) startTime = timestamp;
        var progress = Math.min((timestamp - startTime) / duration, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        var current = Math.round(eased * target);
        el.textContent = toFa(current) + suffix;
        if (progress < 1) {
          window.requestAnimationFrame(step);
        } else {
          el.textContent = toFa(target) + suffix;
        }
      }

      window.requestAnimationFrame(step);
    };

    if ("IntersectionObserver" in window) {
      var observer = new IntersectionObserver(
        function (entries) {
          for (var i = 0; i < entries.length; i++) {
            if (entries[i].isIntersecting) {
              animateCounter(entries[i].target);
              observer.unobserve(entries[i].target);
            }
          }
        },
        { threshold: 0.25 }
      );
      for (var i = 0; i < counters.length; i++) {
        observer.observe(counters[i]);
      }
    } else {
      for (var j = 0; j < counters.length; j++) {
        animateCounter(counters[j]);
      }
    }
  }

  /* ───────────────────────────────────────────────
     4. Home Page Services Slider (Light Premium)
     ─────────────────────────────────────────────── */
  function initHomeServices() {
    var section = document.querySelector('[data-services-section="true"]');
    if (!section) return;

    var tabs = section.querySelectorAll("[data-service-tab]");
    if (!tabs.length) return;

    var imgA = section.querySelector('[data-service-img-a="true"]');
    var imgB = section.querySelector('[data-service-img-b="true"]');
    var capIconWrap = section.querySelector(".es-svc__capico");
    var capTitle = section.querySelector('[data-service-cap-title="true"]');
    var capDesc = section.querySelector('[data-service-cap-desc="true"]');
    var capBox = section.querySelector('[data-service-cap="true"]');
    var countEl = section.querySelector('[data-service-count="true"]');
    var autoplay = section.getAttribute("data-autoplay") === "1";
    var reducedMotion =
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    var index = 0;
    var useA = true;
    var faDigits = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];

    function faNum(num) {
      return String(num).replace(/[0-9]/g, function (d) {
        return faDigits[+d] || d;
      });
    }

    function show(i) {
      if (i < 0) i = tabs.length - 1;
      if (i >= tabs.length) i = 0;
      index = i;
      var tab = tabs[i];

      for (var t = 0; t < tabs.length; t++) {
        tabs[t].classList.toggle("is-active", t === i);
        tabs[t].setAttribute("aria-selected", t === i ? "true" : "false");
      }

      /* Crossfade preview image */
      var nextImg = useA ? imgB : imgA;
      var curImg = useA ? imgA : imgB;
      if (nextImg) {
        nextImg.setAttribute("src", tab.getAttribute("data-img") || "");
        nextImg.setAttribute("alt", tab.getAttribute("data-title") || "");
        var swapped = false;
        var activate = function () {
          if (swapped) return;
          swapped = true;
          if (curImg) curImg.classList.remove("is-active");
          nextImg.classList.add("is-active");
        };
        if (nextImg.complete) {
          activate();
        } else {
          nextImg.onload = activate;
          window.setTimeout(activate, 350);
        }
        useA = !useA;
      }

      /* Update caption */
      if (capTitle) capTitle.textContent = tab.getAttribute("data-title") || "";
      if (capDesc) capDesc.textContent = tab.getAttribute("data-desc") || "";
      if (capIconWrap) {
        var iconSpans = capIconWrap.querySelectorAll("[data-service-cap-icon]");
        for (var k = 0; k < iconSpans.length; k++) {
          iconSpans[k].classList.toggle(
            "is-active",
            iconSpans[k].getAttribute("data-service-cap-icon") === String(i)
          );
        }
      }
      if (countEl) countEl.textContent = faNum(i + 1) + " / " + faNum(tabs.length);
      if (capBox) {
        capBox.classList.remove("is-swap");
        void capBox.offsetWidth;
        capBox.classList.add("is-swap");
      }
    }

    for (var i = 0; i < tabs.length; i++) {
      (function (idx) {
        tabs[idx].addEventListener("click", function () {
          if (idx !== index) show(idx);
        });
      })(i);
    }

    /* Auto-advance is driven by the active tab's progress bar animation,
       so pausing CSS animations also pauses the rotation. */
    if (autoplay && tabs.length > 1 && !reducedMotion) {
      for (var p = 0; p < tabs.length; p++) {
        var bar = tabs[p].querySelector(".es-svc__prog i");
        if (bar) {
          bar.addEventListener("animationend", function () {
            show((index + 1) % tabs.length);
          });
        }
      }
      section.addEventListener("mouseenter", function () {
        section.classList.add("is-paused");
      });
      section.addEventListener("mouseleave", function () {
        section.classList.remove("is-paused");
      });
    }
  }

  /* ───────────────────────────────────────────────
     5. Detail Page Image Gallery & Lightbox
     ─────────────────────────────────────────────── */
  function initGalleries() {
    var galleries = document.querySelectorAll('[data-gallery-root="true"]');
    for (var g = 0; g < galleries.length; g++) {
      (function (root) {
        var thumbs = root.querySelectorAll("[data-gallery-thumb]");
        var mainImg = root.querySelector('[data-gallery-main-img="true"]');
        var counter = root.querySelector('[data-gallery-counter="true"]');
        var prevBtn = root.querySelector('[data-gallery-prev="true"]');
        var nextBtn = root.querySelector('[data-gallery-next="true"]');
        var expandBtn = root.querySelector('[data-gallery-expand="true"]');
        var lightbox = root.querySelector('[data-gallery-lightbox="true"]');
        var lbClose = root.querySelector('[data-gallery-lightbox-close="true"]');
        var lbImg = root.querySelector('[data-gallery-lightbox-img="true"]');
        var lbPrev = root.querySelector('[data-gallery-lightbox-prev="true"]');
        var lbNext = root.querySelector('[data-gallery-lightbox-next="true"]');
        var lbDots = root.querySelectorAll("[data-gallery-lightbox-dot]");

        var srcs = [];
        for (var i = 0; i < thumbs.length; i++) {
          srcs.push(thumbs[i].getAttribute("data-gallery-src") || "");
        }
        if (srcs.length === 0 && mainImg) {
          srcs.push(mainImg.getAttribute("src") || "");
        }

        var active = 0;
        var isOpen = false;

        function setSlide(idx) {
          if (!srcs.length) return;
          active = (idx + srcs.length) % srcs.length;
          var src = srcs[active];
          if (mainImg) mainImg.setAttribute("src", src);
          if (lbImg) lbImg.setAttribute("src", src);
          if (counter) {
            counter.textContent = toFa(active + 1) + " / " + toFa(srcs.length);
          }
          for (var t = 0; t < thumbs.length; t++) {
            var thumb = thumbs[t];
            var ring = thumb.querySelector("[data-gallery-thumb-ring]");
            if (t === active) {
              thumb.classList.add(
                "border-emerald-500",
                "shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]"
              );
              thumb.classList.remove("border-transparent", "opacity-65", "hover:opacity-100");
              if (ring) {
                ring.classList.remove("hidden");
                ring.classList.add("block");
              }
            } else {
              thumb.classList.remove(
                "border-emerald-500",
                "shadow-[0_4px_16px_-4px_rgba(5,150,105,.45)]"
              );
              thumb.classList.add("border-transparent", "opacity-65", "hover:opacity-100");
              if (ring) {
                ring.classList.add("hidden");
                ring.classList.remove("block");
              }
            }
          }
          for (var d = 0; d < lbDots.length; d++) {
            if (d === active) {
              lbDots[d].classList.add("w-7", "bg-emerald-400");
              lbDots[d].classList.remove("w-2", "bg-white/40", "hover:bg-white/70");
            } else {
              lbDots[d].classList.remove("w-7", "bg-emerald-400");
              lbDots[d].classList.add("w-2", "bg-white/40", "hover:bg-white/70");
            }
          }
        }

        function setLightboxOpen(openState) {
          if (!lightbox) return;
          isOpen = openState;
          if (isOpen) {
            lightbox.classList.remove("hidden");
            lightbox.classList.add("flex");
            document.body.style.overflow = "hidden";
          } else {
            lightbox.classList.add("hidden");
            lightbox.classList.remove("flex");
            document.body.style.overflow = "";
          }
        }

        for (var j = 0; j < thumbs.length; j++) {
          (function (idx) {
            thumbs[idx].addEventListener("click", function () {
              setSlide(idx);
            });
          })(j);
        }

        for (var k = 0; k < lbDots.length; k++) {
          (function (idx) {
            lbDots[idx].addEventListener("click", function (e) {
              e.stopPropagation();
              setSlide(idx);
            });
          })(k);
        }

        if (prevBtn) {
          prevBtn.addEventListener("click", function () {
            setSlide(active - 1);
          });
        }
        if (nextBtn) {
          nextBtn.addEventListener("click", function () {
            setSlide(active + 1);
          });
        }
        if (mainImg) {
          mainImg.addEventListener("click", function () {
            setLightboxOpen(true);
          });
        }
        if (expandBtn) {
          expandBtn.addEventListener("click", function () {
            setLightboxOpen(true);
          });
        }
        if (lbClose) {
          lbClose.addEventListener("click", function (e) {
            e.stopPropagation();
            setLightboxOpen(false);
          });
        }
        if (lightbox) {
          lightbox.addEventListener("click", function () {
            setLightboxOpen(false);
          });
        }
        if (lbImg) {
          lbImg.addEventListener("click", function (e) {
            e.stopPropagation();
          });
        }
        if (lbPrev) {
          lbPrev.addEventListener("click", function (e) {
            e.stopPropagation();
            setSlide(active - 1);
          });
        }
        if (lbNext) {
          lbNext.addEventListener("click", function (e) {
            e.stopPropagation();
            setSlide(active + 1);
          });
        }

        window.addEventListener("keydown", function (e) {
          if (!isOpen) return;
          if (e.key === "Escape") setLightboxOpen(false);
          if (e.key === "ArrowLeft") setSlide(active + 1);
          if (e.key === "ArrowRight") setSlide(active - 1);
        });
      })(galleries[g]);
    }
  }

  /* ───────────────────────────────────────────────
     6. Shared Archive Drawer & Pagination Helper
     ─────────────────────────────────────────────── */
  function initArchiveDrawer(archiveRoot) {
    var drawer = archiveRoot.querySelector('[data-archive-drawer="true"]');
    if (!drawer) return;
    if (drawer.getAttribute("data-drawer-ready") === "true") return;
    drawer.setAttribute("data-drawer-ready", "true");

    var openBtns = archiveRoot.querySelectorAll('[data-archive-drawer-open="true"]');
    var closeBtns = archiveRoot.querySelectorAll('[data-archive-drawer-close="true"]');
    var backdrop = archiveRoot.querySelector('[data-archive-drawer-backdrop="true"]');
    var panel = drawer.querySelector('[data-archive-drawer-panel="true"]') || drawer.querySelector(".relative.z-10");
    var isClosing = false;

    function setOpen(openState) {
      if (openState) {
        isClosing = false;
        drawer.classList.remove("hidden");
        drawer.classList.add("flex");
        document.body.style.overflow = "hidden";
        requestAnimationFrame(function () {
          if (backdrop) {
            backdrop.classList.remove("opacity-0");
            backdrop.classList.add("opacity-100");
          }
          if (panel) {
            panel.classList.remove("translate-y-full", "sm:translate-y-6", "sm:scale-95");
            panel.classList.add("translate-y-0", "sm:translate-y-0", "sm:scale-100");
          }
        });
      } else {
        isClosing = true;
        if (backdrop) {
          backdrop.classList.remove("opacity-100");
          backdrop.classList.add("opacity-0");
        }
        if (panel) {
          panel.classList.remove("translate-y-0", "sm:translate-y-0", "sm:scale-100");
          panel.classList.add("translate-y-full", "sm:translate-y-6", "sm:scale-95");
        }
        document.body.style.overflow = "";
        setTimeout(function () {
          if (isClosing) {
            drawer.classList.add("hidden");
            drawer.classList.remove("flex");
          }
        }, 300);
      }
    }

    for (var i = 0; i < openBtns.length; i++) {
      openBtns[i].addEventListener("click", function () {
        setOpen(true);
      });
    }
    for (var j = 0; j < closeBtns.length; j++) {
      closeBtns[j].addEventListener("click", function () {
        setOpen(false);
      });
    }
    if (backdrop) {
      backdrop.addEventListener("click", function () {
        setOpen(false);
      });
    }
    window.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !drawer.classList.contains("hidden")) {
        setOpen(false);
      }
    });
  }

  function updatePaginationUI(paginationRoot, matchingItems, currentPage, perPage, onPageSelect) {
    var totalMatches = matchingItems.length;
    var totalPages = Math.max(1, Math.ceil(totalMatches / perPage));
    var safePage = Math.min(Math.max(1, currentPage), totalPages);
    var startIdx = (safePage - 1) * perPage;
    var endIdx = startIdx + perPage;

    for (var i = 0; i < matchingItems.length; i++) {
      if (i >= startIdx && i < endIdx) {
        matchingItems[i].classList.remove("hidden");
      } else {
        matchingItems[i].classList.add("hidden");
      }
    }

    if (!paginationRoot) return safePage;
    if (paginationRoot.querySelector(".navigation.pagination")) return safePage;

    if (totalPages <= 1) {
      paginationRoot.classList.add("hidden");
      return safePage;
    }

    paginationRoot.classList.remove("hidden");
    var pageBtns = paginationRoot.querySelectorAll("[data-page-btn]");
    var prevBtn = paginationRoot.querySelector('[data-page-prev="true"]');
    var nextBtn = paginationRoot.querySelector('[data-page-next="true"]');
    var summaryEl = paginationRoot.querySelector('[data-pagination-summary="true"]');

    for (var b = 0; b < pageBtns.length; b++) {
      var btn = pageBtns[b];
      var pNum = parseInt(btn.getAttribute("data-page-btn") || "1", 10);
      if (pNum > totalPages) {
        btn.classList.add("hidden");
      } else {
        btn.classList.remove("hidden");
        if (pNum === safePage) {
          btn.classList.add(
            "bg-emerald-700",
            "text-white",
            "shadow-md",
            "shadow-emerald-700/25"
          );
          btn.classList.remove(
            "border",
            "border-slate-200",
            "bg-white",
            "text-slate-700",
            "hover:border-emerald-400",
            "hover:text-emerald-700"
          );
          btn.setAttribute("aria-current", "page");
        } else {
          btn.classList.remove(
            "bg-emerald-700",
            "text-white",
            "shadow-md",
            "shadow-emerald-700/25"
          );
          btn.classList.add(
            "border",
            "border-slate-200",
            "bg-white",
            "text-slate-700",
            "hover:border-emerald-400",
            "hover:text-emerald-700"
          );
          btn.removeAttribute("aria-current");
        }
      }
    }

    if (prevBtn) {
      prevBtn.disabled = safePage <= 1;
    }
    if (nextBtn) {
      nextBtn.disabled = safePage >= totalPages;
    }
    if (summaryEl) {
      summaryEl.textContent =
        esT("صفحه ") +
        toFa(safePage) +
        esT(" از ") +
        toFa(totalPages) +
        " (" +
        toFa(totalMatches) +
        esT(" مورد)");
    }

    if (paginationRoot.getAttribute("data-pagination-bound") !== "true") {
      paginationRoot.setAttribute("data-pagination-bound", "true");
      for (var k = 0; k < pageBtns.length; k++) {
        pageBtns[k].addEventListener("click", function () {
          var targetP = parseInt(this.getAttribute("data-page-btn") || "1", 10);
          onPageSelect(targetP);
        });
      }
      if (prevBtn) {
        prevBtn.addEventListener("click", function () {
          onPageSelect("prev");
        });
      }
      if (nextBtn) {
        nextBtn.addEventListener("click", function () {
          onPageSelect("next");
        });
      }
    }

    return safePage;
  }

  /* ───────────────────────────────────────────────
     7. Projects Archive Filter, Sort & Pagination
     ─────────────────────────────────────────────── */
  function initProjectsArchive() {
    var archive = document.querySelector('[data-projects-archive="true"]');
    if (!archive) return;

    var gridEl = archive.querySelector('[data-project-grid="true"]');
    if (!gridEl) return;

    initArchiveDrawer(archive);

    var searchInputs = archive.querySelectorAll('[data-project-search="true"]');
    var sortSelect = archive.querySelector('[data-project-sort="true"]');
    var countEls = archive.querySelectorAll('[data-project-count="true"]');
    var emptyEl = archive.querySelector('[data-project-empty="true"]');
    var paginationRoot = archive.querySelector('[data-pagination-root="true"]');
    var perPage = paginationRoot
      ? parseInt(paginationRoot.getAttribute("data-per-page") || "6", 10)
      : 6;

    var activeType = archive.getAttribute("data-initial-type") || "همه";
    var activeLoc = archive.getAttribute("data-initial-location") || "همه";
    var searchQuery = "";
    var sortBy = "newest";
    var currentPage = 1;

    try {
      var params = new URLSearchParams(window.location.search);
      var qType = params.get("type");
      var qLoc = params.get("location");
      var qPage = params.get("page");
      if (qType) activeType = qType;
      if (qLoc) activeLoc = qLoc;
      if (qPage) currentPage = Math.max(1, parseInt(qPage, 10) || 1);
    } catch (_e) {}

    function renderProjectsFilter() {
      if (!gridEl) return;
      var allItems = Array.prototype.slice.call(
        gridEl.querySelectorAll('[data-project-item="true"]')
      );

      // Sort items in DOM if needed
      allItems.sort(function (a, b) {
        if (sortBy === "popular") {
          var vA = parseInt(a.getAttribute("data-project-views") || "0", 10);
          var vB = parseInt(b.getAttribute("data-project-views") || "0", 10);
          return vB - vA;
        }
        if (sortBy === "rating") {
          var rA = parseFloat(a.getAttribute("data-project-rating") || "0");
          var rB = parseFloat(b.getAttribute("data-project-rating") || "0");
          return rB - rA;
        }
        var dA = a.getAttribute("data-project-date") || "";
        var dB = b.getAttribute("data-project-date") || "";
        return dB.localeCompare(dA);
      });

      for (var s = 0; s < allItems.length; s++) {
        gridEl.appendChild(allItems[s]);
      }

      var q = searchQuery.trim();
      var matchingItems = [];

      for (var i = 0; i < allItems.length; i++) {
        var item = allItems[i];
        var pType = item.getAttribute("data-project-type") || "";
        var pLoc = item.getAttribute("data-project-location") || "";
        var pText = item.getAttribute("data-project-search-text") || "";
        var matchType = activeType === "همه" || pType === activeType;
        var matchLoc = activeLoc === "همه" || pLoc === activeLoc;
        var matchQuery = !q || pText.indexOf(q) !== -1;

        if (matchType && matchLoc && matchQuery) {
          matchingItems.push(item);
        } else {
          item.classList.add("hidden");
        }
      }

      for (var c = 0; c < countEls.length; c++) {
        countEls[c].textContent = toFa(matchingItems.length);
      }

      if (emptyEl && gridEl) {
        if (matchingItems.length === 0) {
          emptyEl.classList.remove("hidden");
          emptyEl.classList.add("block");
          gridEl.classList.add("hidden");
        } else {
          emptyEl.classList.add("hidden");
          emptyEl.classList.remove("block");
          gridEl.classList.remove("hidden");
        }
      }

      currentPage = updatePaginationUI(
        paginationRoot,
        matchingItems,
        currentPage,
        perPage,
        function (action) {
          if (action === "prev") currentPage = Math.max(1, currentPage - 1);
          else if (action === "next") currentPage = currentPage + 1;
          else currentPage = Number(action) || 1;
          renderProjectsFilter();
          archive.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      );
    }

    for (var s = 0; s < searchInputs.length; s++) {
      searchInputs[s].addEventListener("input", function () {
        var val = this.value || "";
        searchQuery = val;
        currentPage = 1;
        for (var k = 0; k < searchInputs.length; k++) {
          if (searchInputs[k] !== this) searchInputs[k].value = val;
        }
        renderProjectsFilter();
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener("change", function () {
        sortBy = this.value || "newest";
        currentPage = 1;
        renderProjectsFilter();
      });
    }

    renderProjectsFilter();
  }

  /* ───────────────────────────────────────────────
     8. Products Archive JetSmartFilters, Sort & Pagination
     ─────────────────────────────────────────────── */
  function initProductsArchive() {
    var archive = document.querySelector("[data-products-archive]");
    if (!archive) return;
    if (archive.getAttribute("data-filters-ready") === "true" || archive.querySelector(".navigation.pagination")) return;

    initArchiveDrawer(archive);

    var searchInputs = archive.querySelectorAll('[data-product-search="true"]');
    var purchaseRadios = archive.querySelectorAll("[data-product-purchase-mode]");
    var priceSliders = archive.querySelectorAll('[data-product-price-range="true"]');
    var priceLabels = archive.querySelectorAll('[data-product-price-label="true"]');
    var ipCheckboxes = archive.querySelectorAll("[data-product-ip-filter]");
    var voltageCheckboxes = archive.querySelectorAll("[data-product-voltage-filter]");
    var sortSelect = archive.querySelector('[data-product-sort="true"]');
    var purchBadge = archive.querySelector('[data-product-active-purch-badge="true"]');
    var countEls = archive.querySelectorAll('[data-product-count="true"]');
    var emptyEl = archive.querySelector('[data-product-empty="true"]');
    var gridEl = archive.querySelector('[data-product-grid="true"]');
    var paginationRoot = archive.querySelector('[data-pagination-root="true"]');
    var perPage = paginationRoot
      ? parseInt(paginationRoot.getAttribute("data-per-page") || "9", 10)
      : 9;

    var purchaseMode = "all";
    var maxPrice = 3000000;
    var selectedIps = [];
    var selectedVoltages = [];
    var searchQuery = "";
    var sortBy = "popular";
    var currentPage = 1;

    try {
      var params = new URLSearchParams(window.location.search);
      if (params.get("purchasable") === "true") purchaseMode = "online";
      var qPage = params.get("page");
      if (qPage) currentPage = Math.max(1, parseInt(qPage, 10) || 1);
    } catch (_e) {}

    function renderProductsFilter() {
      if (!gridEl) return;
      var allItems = Array.prototype.slice.call(
        gridEl.querySelectorAll("[data-product-item]")
      );

      // Sort items
      allItems.sort(function (a, b) {
        if (sortBy === "rating") {
          var rA = parseFloat(a.getAttribute("data-product-rating") || "0");
          var rB = parseFloat(b.getAttribute("data-product-rating") || "0");
          return rB - rA;
        }
        if (sortBy === "price-asc") {
          var pA = parseInt(a.getAttribute("data-product-price") || "999999999", 10) || 999999999;
          var pB = parseInt(b.getAttribute("data-product-price") || "999999999", 10) || 999999999;
          return pA - pB;
        }
        if (sortBy === "price-desc") {
          var pdA = parseInt(a.getAttribute("data-product-price") || "0", 10) || 0;
          var pdB = parseInt(b.getAttribute("data-product-price") || "0", 10) || 0;
          return pdB - pdA;
        }
        var vA = parseInt(a.getAttribute("data-product-views") || "0", 10);
        var vB = parseInt(b.getAttribute("data-product-views") || "0", 10);
        return vB - vA;
      });

      for (var s = 0; s < allItems.length; s++) {
        gridEl.appendChild(allItems[s]);
      }

      var q = searchQuery.trim();
      var matchingItems = [];

      for (var i = 0; i < allItems.length; i++) {
        var item = allItems[i];
        var purch = item.getAttribute("data-product-purchasable") === "true";
        var itemPrice = parseInt(item.getAttribute("data-product-price") || "0", 10) || 0;
        var itemIp = item.getAttribute("data-product-ip") || "";
        var itemVoltage = item.getAttribute("data-product-voltage") || "";
        var pText = item.getAttribute("data-product-search-text") || "";

        var matchPurch =
          purchaseMode === "all" ||
          (purchaseMode === "online" && purch) ||
          (purchaseMode === "call" && !purch);

        var matchPrice = maxPrice >= 3000000 || (purch && itemPrice <= maxPrice);

        var matchIp =
          selectedIps.length === 0 ||
          selectedIps.some(function (ip) {
            return itemIp.indexOf(ip) !== -1;
          });

        var matchVoltage =
          selectedVoltages.length === 0 ||
          selectedVoltages.some(function (v) {
            return itemVoltage.indexOf(v) !== -1;
          });

        var matchQuery = !q || pText.indexOf(q) !== -1;

        if (matchPurch && matchPrice && matchIp && matchVoltage && matchQuery) {
          matchingItems.push(item);
        } else {
          item.classList.add("hidden");
        }
      }

      if (purchBadge) {
        if (purchaseMode === "online") {
          purchBadge.classList.remove("hidden");
          purchBadge.classList.add("inline-flex");
        } else {
          purchBadge.classList.add("hidden");
          purchBadge.classList.remove("inline-flex");
        }
      }

      for (var c = 0; c < countEls.length; c++) {
        countEls[c].textContent = toFa(matchingItems.length);
      }

      if (emptyEl && gridEl) {
        if (matchingItems.length === 0) {
          emptyEl.classList.remove("hidden");
          emptyEl.classList.add("block");
          gridEl.classList.add("hidden");
        } else {
          emptyEl.classList.add("hidden");
          emptyEl.classList.remove("block");
          gridEl.classList.remove("hidden");
        }
      }

      currentPage = updatePaginationUI(
        paginationRoot,
        matchingItems,
        currentPage,
        perPage,
        function (action) {
          if (action === "prev") currentPage = Math.max(1, currentPage - 1);
          else if (action === "next") currentPage = currentPage + 1;
          else currentPage = Number(action) || 1;
          renderProductsFilter();
          archive.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      );
    }

    for (var r = 0; r < purchaseRadios.length; r++) {
      purchaseRadios[r].addEventListener("change", function () {
        if (!this.checked) return;
        purchaseMode = this.getAttribute("data-product-purchase-mode") || "all";
        currentPage = 1;
        for (var k = 0; k < purchaseRadios.length; k++) {
          purchaseRadios[k].checked =
            purchaseRadios[k].getAttribute("data-product-purchase-mode") === purchaseMode;
        }
        renderProductsFilter();
      });
    }

    for (var sl = 0; sl < priceSliders.length; sl++) {
      priceSliders[sl].addEventListener("input", function () {
        var val = parseInt(this.value || "3000000", 10);
        maxPrice = val;
        currentPage = 1;
        for (var k = 0; k < priceSliders.length; k++) {
          if (priceSliders[k] !== this) priceSliders[k].value = String(val);
        }
        for (var l = 0; l < priceLabels.length; l++) {
          priceLabels[l].textContent = esT("تا ") + formatToman(val);
        }
        renderProductsFilter();
      });
    }

    for (var ipIdx = 0; ipIdx < ipCheckboxes.length; ipIdx++) {
      ipCheckboxes[ipIdx].addEventListener("change", function () {
        var ipVal = this.getAttribute("data-product-ip-filter") || "";
        var checked = this.checked;
        for (var k = 0; k < ipCheckboxes.length; k++) {
          if (ipCheckboxes[k].getAttribute("data-product-ip-filter") === ipVal) {
            ipCheckboxes[k].checked = checked;
          }
        }
        selectedIps = [];
        for (var m = 0; m < ipCheckboxes.length; m++) {
          var v = ipCheckboxes[m].getAttribute("data-product-ip-filter") || "";
          if (ipCheckboxes[m].checked && selectedIps.indexOf(v) === -1) {
            selectedIps.push(v);
          }
        }
        currentPage = 1;
        renderProductsFilter();
      });
    }

    for (var vIdx = 0; vIdx < voltageCheckboxes.length; vIdx++) {
      voltageCheckboxes[vIdx].addEventListener("change", function () {
        var vVal = this.getAttribute("data-product-voltage-filter") || "";
        var checked = this.checked;
        for (var k = 0; k < voltageCheckboxes.length; k++) {
          if (voltageCheckboxes[k].getAttribute("data-product-voltage-filter") === vVal) {
            voltageCheckboxes[k].checked = checked;
          }
        }
        selectedVoltages = [];
        for (var m = 0; m < voltageCheckboxes.length; m++) {
          var v = voltageCheckboxes[m].getAttribute("data-product-voltage-filter") || "";
          if (voltageCheckboxes[m].checked && selectedVoltages.indexOf(v) === -1) {
            selectedVoltages.push(v);
          }
        }
        currentPage = 1;
        renderProductsFilter();
      });
    }

    for (var s = 0; s < searchInputs.length; s++) {
      searchInputs[s].addEventListener("input", function () {
        var val = this.value || "";
        searchQuery = val;
        currentPage = 1;
        for (var k = 0; k < searchInputs.length; k++) {
          if (searchInputs[k] !== this) searchInputs[k].value = val;
        }
        renderProductsFilter();
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener("change", function () {
        sortBy = this.value || "popular";
        currentPage = 1;
        renderProductsFilter();
      });
    }

    renderProductsFilter();
  }

  /* ───────────────────────────────────────────────
     9. Product Detail Tabs, All FAQ Accordions & Options
     ─────────────────────────────────────────────── */
  function initProductDetailAndFaqs() {
    var tabsContainer = document.querySelector('[data-prod-tabs-container="true"]');
    if (tabsContainer && !tabsContainer.querySelector('.es-pdp-tab-btn')) {
      var tabBtns = tabsContainer.querySelectorAll("[data-prod-tab-btn]");
      var tabPanels = tabsContainer.querySelectorAll("[data-prod-tab-panel]");

      var activateProdTab = function (targetId) {
        for (var b = 0; b < tabBtns.length; b++) {
          var btn = tabBtns[b];
          var icon = btn.querySelector("[data-prod-tab-icon]");
          var isAct = btn.getAttribute("data-prod-tab-btn") === targetId;
          btn.setAttribute("aria-selected", isAct ? "true" : "false");
          if (isAct) {
            btn.classList.add("bg-emerald-800", "text-white", "shadow-sm");
            btn.classList.remove(
              "text-slate-600",
              "hover:bg-emerald-100/60",
              "hover:text-emerald-900"
            );
            if (icon) {
              icon.classList.add("text-white");
              icon.classList.remove("text-emerald-700");
            }
          } else {
            btn.classList.remove("bg-emerald-800", "text-white", "shadow-sm");
            btn.classList.add(
              "text-slate-600",
              "hover:bg-emerald-100/60",
              "hover:text-emerald-900"
            );
            if (icon) {
              icon.classList.remove("text-white");
              icon.classList.add("text-emerald-700");
            }
          }
        }
        for (var p = 0; p < tabPanels.length; p++) {
          var panel = tabPanels[p];
          if (panel.getAttribute("data-prod-tab-panel") === targetId) {
            panel.classList.remove("hidden");
            panel.classList.add("block");
          } else {
            panel.classList.add("hidden");
            panel.classList.remove("block");
          }
        }
      };

      for (var i = 0; i < tabBtns.length; i++) {
        tabBtns[i].addEventListener("click", function () {
          var targetId = this.getAttribute("data-prod-tab-btn");
          activateProdTab(targetId);
        });
      }

      var scrollToSpecsBtns = document.querySelectorAll('[data-scroll-to-specs="true"]');
      for (var s = 0; s < scrollToSpecsBtns.length; s++) {
        scrollToSpecsBtns[s].addEventListener("click", function () {
          activateProdTab("specs");
        });
      }

      var scrollToTabBtns = document.querySelectorAll("[data-scroll-to-tab]");
      for (var stIdx = 0; stIdx < scrollToTabBtns.length; stIdx++) {
        scrollToTabBtns[stIdx].addEventListener("click", function () {
          var tId = this.getAttribute("data-scroll-to-tab");
          if (tId) activateProdTab(tId);
        });
      }
    }

    // All FAQ Accordions across the site (ProductDetail, ProductsPage Category FAQ, FaqPage)
    var faqLists = document.querySelectorAll('[data-faq-list="true"]');
    for (var fl = 0; fl < faqLists.length; fl++) {
      (function (faqList) {
        var toggles = faqList.querySelectorAll("[data-faq-toggle]");
        for (var f = 0; f < toggles.length; f++) {
          toggles[f].addEventListener("click", function (e) {
            e.preventDefault();
            var idx = this.getAttribute("data-faq-toggle");
            var body = faqList.querySelector('[data-faq-body="' + idx + '"]');
            var icon = faqList.querySelector('[data-faq-icon="' + idx + '"]');
            if (!body) return;
            var isCurrentlyOpen = !body.classList.contains("hidden");

            // Close other items in the same accordion group
            var allBodies = faqList.querySelectorAll("[data-faq-body]");
            var allIcons = faqList.querySelectorAll("[data-faq-icon]");
            var allToggles = faqList.querySelectorAll("[data-faq-toggle]");

            for (var b = 0; b < allBodies.length; b++) {
              allBodies[b].classList.add("hidden");
              allBodies[b].classList.remove("block");
            }
            for (var ic = 0; ic < allIcons.length; ic++) {
              allIcons[ic].classList.remove("bg-emerald-800", "text-white", "rotate-45", "shadow-sm");
              allIcons[ic].classList.add("bg-emerald-50", "text-emerald-700", "group-hover:bg-emerald-100", "group-hover:text-emerald-800");
              allIcons[ic].classList.remove("bg-emerald-100", "text-emerald-800");
            }
            for (var tg = 0; tg < allToggles.length; tg++) {
              allToggles[tg].setAttribute("aria-expanded", "false");
            }

            // If it was not open, open it
            if (!isCurrentlyOpen) {
              body.classList.remove("hidden");
              body.classList.add("block");
              this.setAttribute("aria-expanded", "true");
              if (icon) {
                icon.classList.add("bg-emerald-800", "text-white", "rotate-45", "shadow-sm");
                icon.classList.remove("bg-emerald-50", "text-emerald-700", "bg-emerald-100", "text-emerald-800", "group-hover:bg-emerald-100", "group-hover:text-emerald-800");
              }
            }
          });
        }
      })(faqLists[fl]);
    }

    // Product Options Selector
    var optGroups = document.querySelectorAll("[data-opt-group]");
    for (var g = 0; g < optGroups.length; g++) {
      (function (groupEl) {
        var btns = groupEl.querySelectorAll("[data-opt-btn]");
        var selectedLabel = groupEl.querySelector('[data-opt-selected-label="true"]');
        for (var k = 0; k < btns.length; k++) {
          btns[k].addEventListener("click", function () {
            var clicked = this;
            var valLabel = clicked.getAttribute("data-opt-value-label") || "";
            if (selectedLabel) {
              selectedLabel.textContent = valLabel;
            }
            for (var m = 0; m < btns.length; m++) {
              var b = btns[m];
              var isColor = b.getAttribute("data-opt-is-color") === "true";
              if (b === clicked) {
                if (isColor) {
                  b.classList.add("ring-2", "ring-emerald-700", "ring-offset-2", "scale-110");
                  b.classList.remove("ring-1", "ring-slate-200", "hover:scale-105");
                } else {
                  b.classList.add("border-emerald-600", "bg-emerald-700", "text-white", "shadow-xs");
                  b.classList.remove(
                    "border-slate-200",
                    "bg-white",
                    "bg-slate-50",
                    "text-slate-700",
                    "hover:border-emerald-400",
                    "hover:text-emerald-800",
                    "hover:bg-white"
                  );
                }
              } else {
                if (isColor) {
                  b.classList.remove("ring-2", "ring-emerald-700", "ring-offset-2", "scale-110");
                  b.classList.add("ring-1", "ring-slate-200", "hover:scale-105");
                } else {
                  b.classList.remove(
                    "border-emerald-600",
                    "bg-emerald-700",
                    "text-white",
                    "shadow-xs"
                  );
                  b.classList.add(
                    "border-slate-200",
                    "bg-white",
                    "text-slate-700",
                    "hover:border-emerald-400",
                    "hover:text-emerald-800"
                  );
                }
              }
            }
          });
        }
      })(optGroups[g]);
    }
  }

  /* ───────────────────────────────────────────────
     10. Blog Archive Search, Category Filter & Pagination
     ─────────────────────────────────────────────── */
  function initBlogArchive() {
    var archive = document.querySelector('[data-blog-archive="true"]');
    if (!archive) return;

    var searchInput = document.querySelector('[data-blog-search="true"]');
    var catBtns = document.querySelectorAll("[data-blog-cat-btn]");
    var resetBtn = archive.querySelector('[data-blog-reset="true"]');
    var headingEl = archive.querySelector('[data-blog-heading="true"]');
    var countEl = archive.querySelector('[data-blog-count="true"]');
    var emptyEl = archive.querySelector('[data-blog-empty="true"]');
    var gridEl = archive.querySelector('[data-blog-grid="true"]');
    var items = archive.querySelectorAll('[data-blog-item="true"]');
    var paginationRoot = archive.querySelector('[data-pagination-root="true"]');
    var perPage = paginationRoot
      ? parseInt(paginationRoot.getAttribute("data-per-page") || "6", 10)
      : 6;

    var activeCat = "همه";
    var query = "";
    var currentPage = 1;

    function renderBlogFilter() {
      var q = query.trim();
      var matchingItems = [];

      for (var i = 0; i < items.length; i++) {
        var item = items[i];
        var itemCat = item.getAttribute("data-blog-category") || "";
        var itemText = item.getAttribute("data-blog-search-text") || "";
        var matchCat = activeCat === "همه" || itemCat === activeCat;
        var matchQ = !q || itemText.indexOf(q) !== -1;

        if (matchCat && matchQ) {
          matchingItems.push(item);
        } else {
          item.classList.add("hidden");
        }
      }

      for (var c = 0; c < catBtns.length; c++) {
        var btn = catBtns[c];
        var bCat = btn.getAttribute("data-blog-cat-btn");
        if (bCat === activeCat) {
          btn.classList.add(
            "bg-emerald-700",
            "text-white",
            "shadow-md",
            "shadow-emerald-700/25"
          );
          btn.classList.remove(
            "border",
            "border-slate-200",
            "bg-white",
            "text-slate-600",
            "hover:border-emerald-400",
            "hover:text-emerald-700"
          );
        } else {
          btn.classList.remove(
            "bg-emerald-700",
            "text-white",
            "shadow-md",
            "shadow-emerald-700/25"
          );
          btn.classList.add(
            "border",
            "border-slate-200",
            "bg-white",
            "text-slate-600",
            "hover:border-emerald-400",
            "hover:text-emerald-700"
          );
        }
      }

      if (headingEl && !window.location.pathname.includes("/category/")) {
        headingEl.textContent = activeCat === "همه" && !q ? esT("آخرین مقالات") : esT("نتایج جستجو");
      }
      if (countEl) {
        countEl.textContent = toFa(matchingItems.length);
      }
      if (resetBtn) {
        if (activeCat !== "همه" || q) {
          resetBtn.classList.remove("hidden");
          resetBtn.classList.add("inline-flex");
        } else {
          resetBtn.classList.add("hidden");
          resetBtn.classList.remove("inline-flex");
        }
      }
      if (emptyEl && gridEl) {
        if (matchingItems.length === 0) {
          emptyEl.classList.remove("hidden");
          emptyEl.classList.add("block");
          gridEl.classList.add("hidden");
        } else {
          emptyEl.classList.add("hidden");
          emptyEl.classList.remove("block");
          gridEl.classList.remove("hidden");
        }
      }

      currentPage = updatePaginationUI(
        paginationRoot,
        matchingItems,
        currentPage,
        perPage,
        function (action) {
          if (action === "prev") currentPage = Math.max(1, currentPage - 1);
          else if (action === "next") currentPage = currentPage + 1;
          else currentPage = Number(action) || 1;
          renderBlogFilter();
          archive.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      );
    }

    if (searchInput) {
      searchInput.addEventListener("input", function () {
        query = this.value || "";
        currentPage = 1;
        renderBlogFilter();
      });
    }
    for (var i = 0; i < catBtns.length; i++) {
      catBtns[i].addEventListener("click", function () {
        activeCat = this.getAttribute("data-blog-cat-btn") || "همه";
        currentPage = 1;
        renderBlogFilter();
      });
    }
    if (resetBtn) {
      resetBtn.addEventListener("click", function () {
        activeCat = "همه";
        query = "";
        currentPage = 1;
        if (searchInput) searchInput.value = "";
        renderBlogFilter();
      });
    }

    renderBlogFilter();
  }

  /* ───────────────────────────────────────────────
     11. Recruitment Department Tabs
     ─────────────────────────────────────────────── */
  function initRecruitmentTabs() {
    var root = document.querySelector('[data-recruit-tabs="true"]');
    if (!root) return;

    var btns = root.querySelectorAll("[data-recruit-tab-btn]");
    var panels = root.querySelectorAll("[data-recruit-panel]");

    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener("click", function () {
        var target = this.getAttribute("data-recruit-tab-btn") || "all";

        for (var b = 0; b < btns.length; b++) {
          var btn = btns[b];
          var isAct = btn.getAttribute("data-recruit-tab-btn") === target;
          if (isAct) {
            btn.classList.add("bg-emerald-700", "text-white", "shadow-sm");
            btn.classList.remove(
              "border",
              "border-slate-200",
              "bg-slate-50",
              "text-slate-700",
              "hover:border-emerald-300",
              "hover:text-emerald-800"
            );
          } else {
            btn.classList.remove("bg-emerald-700", "text-white", "shadow-sm");
            btn.classList.add(
              "border",
              "border-slate-200",
              "bg-slate-50",
              "text-slate-700",
              "hover:border-emerald-300",
              "hover:text-emerald-800"
            );
          }
        }

        for (var p = 0; p < panels.length; p++) {
          var panel = panels[p];
          var pKey = panel.getAttribute("data-recruit-panel");
          if (target === "all" || pKey === target) {
            panel.classList.remove("hidden");
          } else {
            panel.classList.add("hidden");
          }
        }
      });
    }
  }

  /* ───────────────────────────────────────────────
     12. Share Link Button (BlogPost)
     ─────────────────────────────────────────────── */
  function initShareButtons() {
    var shareBtns = document.querySelectorAll('[data-share-btn="true"]');
    for (var i = 0; i < shareBtns.length; i++) {
      shareBtns[i].addEventListener("click", function () {
        var label = this.querySelector('[data-share-label="true"]');
        var url = window.location.href;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).catch(function () {});
        }
        if (label) {
          var orig = label.textContent;
          label.textContent = esT("لینک مقاله کپی شد ✓");
          setTimeout(function () {
            label.textContent = orig;
          }, 2200);
        }
      });
    }
  }

  /* ───────────────────────────────────────────────
     14. Mega-Menu Tabs, Mobile Accordions & Live AJAX Search
     ─────────────────────────────────────────────── */
  function initMegaMenuAndSearch() {
    // 14a. Desktop Mega-Menu Triggers (Hover + Click + Escape + Outside Click)
    var headerEl = document.querySelector('[data-navbar-header="true"]');
    var navEl = headerEl ? headerEl.querySelector('nav[aria-label="' + esT("منوی اصلی") + '"]') : null;
    var triggerMode = navEl ? (navEl.getAttribute("data-mega-trigger-mode") || "hover_click") : "hover_click";
    var megaBackdrop = document.querySelector('[data-mega-backdrop-overlay="true"]');
    var desktopTriggers = document.querySelectorAll("[data-desktop-mega-trigger]");
    var desktopPanels = document.querySelectorAll("[data-desktop-mega-panel]");

    function setDesktopMegaMenu(activeKey) {
      var anyOpen = false;
      for (var t = 0; t < desktopTriggers.length; t++) {
        var trig = desktopTriggers[t];
        var key = trig.getAttribute("data-desktop-mega-trigger");
        var isAct = key === activeKey;
        trig.setAttribute("aria-expanded", String(isAct));
        var chev = trig.querySelector("[data-desktop-mega-chevron]");
        if (chev) {
          if (isAct) chev.classList.add("rotate-180");
          else chev.classList.remove("rotate-180");
        }
      }
      for (var p = 0; p < desktopPanels.length; p++) {
        var panel = desktopPanels[p];
        var pKey = panel.getAttribute("data-desktop-mega-panel");
        var hasCustomAnim =
          panel.classList.contains("es-mega-anim-slide") ||
          panel.classList.contains("es-mega-anim-scale") ||
          panel.classList.contains("es-mega-anim-instant");
        if (pKey === activeKey) {
          anyOpen = true;
          panel.classList.add("es-mega-open", "visible", "opacity-100");
          panel.classList.remove("invisible", "opacity-0");
          if (!hasCustomAnim) {
            panel.classList.add("translate-y-0");
            panel.classList.remove("translate-y-1");
          }
        } else {
          panel.classList.remove("es-mega-open", "visible", "opacity-100");
          panel.classList.add("invisible", "opacity-0");
          if (!hasCustomAnim) {
            panel.classList.remove("translate-y-0");
            panel.classList.add("translate-y-1");
          }
        }
      }
      if (megaBackdrop) {
        if (anyOpen) {
          megaBackdrop.classList.remove("hidden");
          megaBackdrop.classList.add("block");
        } else {
          megaBackdrop.classList.add("hidden");
          megaBackdrop.classList.remove("block");
        }
      }
    }

    for (var d = 0; d < desktopTriggers.length; d++) {
      if (triggerMode !== "click_only") {
        desktopTriggers[d].addEventListener("mouseenter", function () {
          setDesktopMegaMenu(this.getAttribute("data-desktop-mega-trigger"));
        });
      }
      desktopTriggers[d].addEventListener("click", function (e) {
        var clickBehavior = this.getAttribute("data-mega-parent-click") || "toggle";
        if (clickBehavior === "navigate" && this.tagName === "A") {
          return;
        }
        e.preventDefault();
        var key = this.getAttribute("data-desktop-mega-trigger");
        var isAlreadyOpen = this.getAttribute("aria-expanded") === "true";
        setDesktopMegaMenu(isAlreadyOpen ? null : key);
      });
    }

    // Close open mega menu when hovering plain top-level links inside nav
    if (navEl) {
      var plainLinks = navEl.querySelectorAll(":scope > a");
      for (var pl = 0; pl < plainLinks.length; pl++) {
        plainLinks[pl].addEventListener("mouseenter", function () {
          setDesktopMegaMenu(null);
        });
      }
    }

    if (headerEl && triggerMode !== "click_only") {
      headerEl.addEventListener("mouseleave", function () {
        setDesktopMegaMenu(null);
      });
    }

    // Close mega menu on Escape; when focus was in the menu, hand it back to the trigger (FE-12).
    function closeDesktopMegaMenuOnEscape() {
      var openTrigger = null;
      for (var ot = 0; ot < desktopTriggers.length; ot++) {
        if (desktopTriggers[ot].getAttribute("aria-expanded") === "true") {
          openTrigger = desktopTriggers[ot];
          break;
        }
      }
      var openPanel = null;
      if (openTrigger) {
        var openKey = openTrigger.getAttribute("data-desktop-mega-trigger");
        for (var op = 0; op < desktopPanels.length; op++) {
          if (desktopPanels[op].getAttribute("data-desktop-mega-panel") === openKey) {
            openPanel = desktopPanels[op];
            break;
          }
        }
      }
      var focusWasInside = !!openTrigger && (document.activeElement === openTrigger || (openPanel && openPanel.contains(document.activeElement)));
      setDesktopMegaMenu(null);
      if (focusWasInside && typeof openTrigger.focus === "function") {
        openTrigger.focus();
      }
    }
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" || e.keyCode === 27) {
        closeDesktopMegaMenuOnEscape();
      }
    });
    document.addEventListener("click", function (e) {
      if (headerEl && !headerEl.contains(e.target)) {
        setDesktopMegaMenu(null);
      }
    });
    if (megaBackdrop) {
      megaBackdrop.addEventListener("click", function () {
        setDesktopMegaMenu(null);
      });
    }

    // 14a-2. Scoped Dynamic Desktop Mega-Menu Tabs
    var scopedDesktopMenus = document.querySelectorAll("[data-mega-tabs-scope]");
    for (var sm = 0; sm < scopedDesktopMenus.length; sm++) {
      (function (scopeEl) {
        var tabs = scopeEl.querySelectorAll("[data-mega-tab]");
        var panels = scopeEl.querySelectorAll("[data-mega-tab-panel]");
        function activateScopedTab(idxStr) {
          for (var i = 0; i < tabs.length; i++) {
            var btn = tabs[i];
            var isAct = btn.getAttribute("data-mega-tab") === idxStr;
            var iconWrap = btn.querySelector("[data-mega-tab-icon]");
            if (isAct) {
              btn.classList.add("bg-white", "text-emerald-950", "shadow-2xs", "ring-1", "ring-emerald-200");
              btn.classList.remove("text-slate-700", "hover:bg-white/70");
              if (iconWrap) {
                iconWrap.classList.add("bg-emerald-700", "text-white");
                iconWrap.classList.remove("bg-emerald-50", "text-emerald-700");
              }
            } else {
              btn.classList.remove("bg-white", "text-emerald-950", "shadow-2xs", "ring-1", "ring-emerald-200");
              btn.classList.add("text-slate-700", "hover:bg-white/70");
              if (iconWrap) {
                iconWrap.classList.remove("bg-emerald-700", "text-white");
                iconWrap.classList.add("bg-emerald-50", "text-emerald-700");
              }
            }
          }
          for (var j = 0; j < panels.length; j++) {
            var pnl = panels[j];
            if (pnl.getAttribute("data-mega-tab-panel") === idxStr) {
              pnl.classList.remove("hidden");
              pnl.classList.add("block");
            } else {
              pnl.classList.add("hidden");
              pnl.classList.remove("block");
            }
          }
        }
        for (var t = 0; t < tabs.length; t++) {
          tabs[t].addEventListener("mouseenter", function () {
            activateScopedTab(this.getAttribute("data-mega-tab"));
          });
          tabs[t].addEventListener("click", function () {
            activateScopedTab(this.getAttribute("data-mega-tab"));
          });
          tabs[t].addEventListener("focus", function () {
            activateScopedTab(this.getAttribute("data-mega-tab"));
          });
        }
      })(scopedDesktopMenus[sm]);
    }

    // 14b. Products Mega-Menu Tab Switching (Desktop)
    var prodTabs = document.querySelectorAll("[data-mega-prod-tab]");
    var prodPanels = document.querySelectorAll("[data-mega-prod-panel]");
    function activateProdTab(slug) {
      for (var i = 0; i < prodTabs.length; i++) {
        var btn = prodTabs[i];
        var isActive = btn.getAttribute("data-mega-prod-tab") === slug;
        btn.setAttribute("aria-selected", String(isActive));
        var tabIcon = btn.querySelector("[data-mega-tab-icon]");
        var tabChev = btn.querySelector(".lucide-chevron-left");
        if (isActive) {
          btn.classList.add("bg-white", "text-emerald-950", "shadow-2xs", "ring-1", "ring-emerald-200");
          btn.classList.remove("shadow-sm", "ring-emerald-300/90", "text-slate-700", "hover:bg-white/70");
          if (tabIcon) {
            tabIcon.classList.add("bg-emerald-700", "text-white");
            tabIcon.classList.remove("bg-emerald-50", "text-emerald-700");
          }
          if (tabChev) {
            tabChev.classList.add("text-emerald-700");
            tabChev.classList.remove("text-slate-300");
          }
        } else {
          btn.classList.remove("bg-white", "text-emerald-950", "shadow-2xs", "ring-1", "ring-emerald-200", "shadow-sm", "ring-emerald-300/90");
          btn.classList.add("text-slate-700", "hover:bg-white/70");
          if (tabIcon) {
            tabIcon.classList.remove("bg-emerald-700", "text-white");
            tabIcon.classList.add("bg-emerald-50", "text-emerald-700");
          }
          if (tabChev) {
            tabChev.classList.remove("text-emerald-700");
            tabChev.classList.add("text-slate-300");
          }
        }
      }
      for (var j = 0; j < prodPanels.length; j++) {
        var panel = prodPanels[j];
        if (panel.getAttribute("data-mega-prod-panel") === slug) {
          panel.classList.remove("hidden");
          panel.classList.add("block");
        } else {
          panel.classList.add("hidden");
          panel.classList.remove("block");
        }
      }
      if (prodTabSync) prodTabSync();
    }
    // FE-12: tab semantics — each tab names its panel and reports its selected state.
    for (var i = 0; i < prodTabs.length; i++) {
      prodTabs[i].setAttribute("role", "tab");
      if (prodTabs[i].parentElement) prodTabs[i].parentElement.setAttribute("role", "tablist");
      var tabSlug = prodTabs[i].getAttribute("data-mega-prod-tab");
      for (var pp = 0; pp < prodPanels.length; pp++) {
        if (prodPanels[pp].getAttribute("data-mega-prod-panel") === tabSlug) {
          if (!prodPanels[pp].id) prodPanels[pp].id = "es-mega-prod-panel-" + pp;
          prodPanels[pp].setAttribute("role", "tabpanel");
          prodTabs[i].setAttribute("aria-controls", prodPanels[pp].id);
          prodTabs[i].setAttribute("aria-selected", String(!prodPanels[pp].classList.contains("hidden")));
          break;
        }
      }
    }
    // FE-12b: arrow keys move focus; the focus listener below activates the tab.
    var prodTabSync = prodTabs.length ? esTabKeyNav(prodTabs, null) : null;
    for (var i = 0; i < prodTabs.length; i++) {
      prodTabs[i].addEventListener("mouseenter", function () {
        activateProdTab(this.getAttribute("data-mega-prod-tab"));
      });
      prodTabs[i].addEventListener("click", function () {
        activateProdTab(this.getAttribute("data-mega-prod-tab"));
      });
      prodTabs[i].addEventListener("focus", function () {
        activateProdTab(this.getAttribute("data-mega-prod-tab"));
      });
    }

    // 14c. Projects Mega-Menu Tab Switching (Desktop: type vs city)
    var projTabs = document.querySelectorAll("[data-mega-proj-tab]");
    var projPanels = document.querySelectorAll("[data-mega-proj-panel]");
    function activateProjTab(mode) {
      for (var k = 0; k < projTabs.length; k++) {
        var pBtn = projTabs[k];
        var active = pBtn.getAttribute("data-mega-proj-tab") === mode;
        var pChev = pBtn.querySelector(".lucide-chevron-left");
        if (active) {
          pBtn.classList.add("bg-white", "text-emerald-950", "shadow-2xs", "ring-1", "ring-emerald-200");
          pBtn.classList.remove("shadow-sm", "ring-emerald-300/90", "text-slate-700", "hover:bg-white/70");
          if (pChev) {
            pChev.classList.add("text-emerald-700");
            pChev.classList.remove("text-slate-300");
          }
        } else {
          pBtn.classList.remove("bg-white", "text-emerald-950", "shadow-2xs", "ring-1", "ring-emerald-200", "shadow-sm", "ring-emerald-300/90");
          pBtn.classList.add("text-slate-700", "hover:bg-white/70");
          if (pChev) {
            pChev.classList.remove("text-emerald-700");
            pChev.classList.add("text-slate-300");
          }
        }
      }
      for (var m = 0; m < projPanels.length; m++) {
        var pPanel = projPanels[m];
        if (pPanel.getAttribute("data-mega-proj-panel") === mode) {
          pPanel.classList.remove("hidden");
          pPanel.classList.add("block");
        } else {
          pPanel.classList.add("hidden");
          pPanel.classList.remove("block");
        }
      }
    }
    for (var n = 0; n < projTabs.length; n++) {
      projTabs[n].addEventListener("mouseenter", function () {
        activateProjTab(this.getAttribute("data-mega-proj-tab"));
      });
      projTabs[n].addEventListener("click", function () {
        activateProjTab(this.getAttribute("data-mega-proj-tab"));
      });
      projTabs[n].addEventListener("focus", function () {
        activateProjTab(this.getAttribute("data-mega-proj-tab"));
      });
    }

    // 14d. Mobile Off-Canvas Hydration & Accordion Delegation + Archive Marquee/Filter Mirroring
    var mobileNavMirror = document.querySelector('[data-mobile-nav-mirror="true"]');
    var desktopNavEl = document.querySelector('header nav[aria-label="' + esT("منوی اصلی") + '"]');
    var mobileAccContainer = document.querySelector("[data-mobile-accordion-mode]");
    var mobShowTabs = mobileAccContainer ? mobileAccContainer.getAttribute("data-mobile-show-tabs") !== "0" : true;
    var mobShowParentCta = mobileAccContainer ? mobileAccContainer.getAttribute("data-mobile-show-parent-cta") !== "0" : true;

    var mobileNavHydrated = false;
    ensureMobileNavHydrated = function () {
      if (mobileNavHydrated || !mobileNavMirror || !desktopNavEl || mobileNavMirror.children.length) {
        mobileNavHydrated = true;
        return;
      }
      mobileNavHydrated = true;
      var mobFrag = document.createDocumentFragment();
      var nsSvg = "http://www.w3.org/2000/svg";
      var createArrowSvg = function (cls) {
        var svg = document.createElementNS(nsSvg, "svg");
        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("fill", "none");
        svg.setAttribute("stroke", "currentColor");
        svg.setAttribute("stroke-width", "2");
        svg.setAttribute("stroke-linecap", "round");
        svg.setAttribute("stroke-linejoin", "round");
        svg.setAttribute("aria-hidden", "true");
        svg.setAttribute("class", cls || "lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300");
        var p1 = document.createElementNS(nsSvg, "path");
        p1.setAttribute("d", "m12 19-7-7 7-7");
        var p2 = document.createElementNS(nsSvg, "path");
        p2.setAttribute("d", "M19 12H5");
        svg.appendChild(p1);
        svg.appendChild(p2);
        return svg;
      };
      var createChevSvg = function () {
        var svg = document.createElementNS(nsSvg, "svg");
        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("fill", "none");
        svg.setAttribute("stroke", "currentColor");
        svg.setAttribute("stroke-width", "2");
        svg.setAttribute("stroke-linecap", "round");
        svg.setAttribute("stroke-linejoin", "round");
        svg.setAttribute("aria-hidden", "true");
        svg.setAttribute("data-mobile-acc-icon", "true");
        svg.setAttribute("class", "lucide lucide-chevron-down h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200");
        var p = document.createElementNS(nsSvg, "path");
        p.setAttribute("d", "m6 9 6 6 6-6");
        svg.appendChild(p);
        return svg;
      };
      var cleanTxt = function (el) {
        return el ? (el.textContent || "").replace(/\s+/g, " ").trim() : "";
      };
      var cloneIconBox = function (svgEl, boxCls, svgCls) {
        if (!svgEl) return null;
        var box = document.createElement("span");
        box.className = boxCls || "grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700";
        var cloned = svgEl.cloneNode(true);
        cloned.setAttribute("class", svgCls || "h-3.5 w-3.5");
        cloned.setAttribute("aria-hidden", "true");
        box.appendChild(cloned);
        return box;
      };
      var makeMobLink = function (href, text, cls, iconSvgEl) {
        var a = document.createElement("a");
        a.href = href;
        a.className = cls;
        var leftWrap = document.createElement("span");
        leftWrap.className = "inline-flex min-w-0 items-center gap-2";
        if (iconSvgEl) {
          var iconBox = cloneIconBox(iconSvgEl, "grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700", "h-3.5 w-3.5");
          if (iconBox) leftWrap.appendChild(iconBox);
        }
        var sp = document.createElement("span");
        sp.className = "truncate";
        sp.textContent = text;
        leftWrap.appendChild(sp);
        a.appendChild(leftWrap);
        a.appendChild(createArrowSvg("lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300"));
        return a;
      };
      var makeGridChip = function (href, text) {
        var a = document.createElement("a");
        a.href = href;
        a.className = "truncate rounded-lg border border-slate-200/70 bg-white px-2.5 py-2 text-[11px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800";
        a.textContent = text;
        return a;
      };
      var makeCtaBtn = function (href, text, isPrimary) {
        var a = document.createElement("a");
        a.href = href;
        a.className = isPrimary
          ? "flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-xs font-black text-white transition-colors hover:bg-emerald-800"
          : "flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-xs font-black text-emerald-800 transition-colors hover:bg-emerald-50";
        var sp = document.createElement("span");
        sp.className = "truncate";
        sp.textContent = text;
        a.appendChild(sp);
        a.appendChild(createArrowSvg(isPrimary ? "lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-white" : "lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-emerald-700"));
        return a;
      };
      var appendFooterCtas = function (container, ctaList) {
        if (!mobShowParentCta || !ctaList.length) return;
        var footerWrap = document.createElement("div");
        footerWrap.className = "space-y-1.5 pt-1";
        for (var ci = 0; ci < ctaList.length; ci++) {
          footerWrap.appendChild(makeCtaBtn(ctaList[ci].href, ctaList[ci].text, ctaList[ci].primary));
        }
        container.appendChild(footerWrap);
      };
      var extractTriggerInfo = function (trigEl) {
        var badgeEl = trigEl.querySelector(":scope > .rounded-full, .rounded-full");
        var badgeText = badgeEl ? cleanTxt(badgeEl) : "";
        var labelText = "";
        var spans = trigEl.querySelectorAll(":scope > span");
        for (var si = 0; si < spans.length; si++) {
          var s = spans[si];
          if (s.classList.contains("rounded-full") || s.querySelector("svg")) continue;
          var st = cleanTxt(s);
          if (st) {
            labelText = st;
            break;
          }
        }
        if (!labelText) {
          labelText = cleanTxt(trigEl);
          if (badgeText) labelText = labelText.replace(badgeText, "").trim();
        }
        return { label: labelText, badge: badgeText, badgeEl: badgeEl };
      };

      var navChildren = desktopNavEl.children;
      for (var nc = 0; nc < navChildren.length; nc++) {
        var child = navChildren[nc];
        if (child.tagName === "A") {
          var isCur = child.classList.contains("bg-emerald-50") || child.getAttribute("aria-current") === "page";
          var linkInfo = extractTriggerInfo(child);
          var topLink = makeMobLink(
            child.href,
            linkInfo.label,
            "flex items-center justify-between rounded-xl border px-3.5 py-3 text-xs font-black transition-colors " +
              (isCur ? "border-emerald-200 bg-emerald-50 text-emerald-900" : "border-slate-200/80 bg-white text-slate-900 hover:bg-slate-50")
          );
          if (linkInfo.badgeEl && topLink.firstElementChild) {
            topLink.firstElementChild.appendChild(linkInfo.badgeEl.cloneNode(true));
          }
          if (isCur) {
            var arw = topLink.querySelector("svg");
            if (arw) arw.setAttribute("class", "lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-emerald-700");
          }
          mobFrag.appendChild(topLink);
          continue;
        }
        var trig = child.querySelector("[data-desktop-mega-trigger], button[aria-expanded]");
        var panelEl = child.querySelector("[data-desktop-mega-panel], .mega-dropdown");
        if (!trig || !panelEl) {
          var fallbackA = child.querySelector("a[href]");
          if (fallbackA) {
            mobFrag.appendChild(
              makeMobLink(fallbackA.href, cleanTxt(fallbackA), "flex items-center justify-between rounded-xl border border-slate-200/80 bg-white px-3.5 py-3 text-xs font-black text-slate-900 hover:bg-slate-50")
            );
          }
          continue;
        }

        var trigKey = trig.getAttribute("data-desktop-mega-trigger") || ("mob-" + nc);
        var trigInfo = extractTriggerInfo(trig);
        var wrap = document.createElement("div");
        wrap.className = "overflow-hidden rounded-xl border border-slate-200/80 bg-white transition-colors";
        wrap.setAttribute("data-mobile-acc-item", "true");

        var accBtn = document.createElement("button");
        accBtn.type = "button";
        accBtn.setAttribute("data-mobile-acc-btn", trigKey);
        accBtn.setAttribute("aria-expanded", "false");
        accBtn.className = "flex w-full items-center justify-between px-3.5 py-3 text-right cursor-pointer transition-colors hover:bg-slate-50";

        var titleWrap = document.createElement("span");
        titleWrap.className = "inline-flex items-center gap-2 text-xs font-black text-slate-900";
        var lblNode = document.createElement("span");
        lblNode.textContent = trigInfo.label;
        titleWrap.appendChild(lblNode);
        if (trigInfo.badgeEl) {
          titleWrap.appendChild(trigInfo.badgeEl.cloneNode(true));
        }
        accBtn.appendChild(titleWrap);
        accBtn.appendChild(createChevSvg());
        wrap.appendChild(accBtn);

        var accPanel = document.createElement("div");
        accPanel.setAttribute("data-mobile-acc-panel", trigKey);
        accPanel.className = "hidden flex-col gap-2.5 border-t border-slate-100 bg-slate-50/75 p-2.5";

        var layoutType = child.getAttribute("data-mega-layout") || "";
        var tabEls = panelEl.querySelectorAll("[data-mega-tab], [data-mega-prod-tab], [data-mega-proj-tab]");
        var tabPanelEls = panelEl.querySelectorAll("[data-mega-tab-panel], [data-mega-prod-panel], [data-mega-proj-panel]");

        if (tabEls.length > 0 && tabPanelEls.length > 0) {
          // Structured Tabbed Mega Menu (Products & Projects — both wp_menu and mega_catalog)
          var groups = [];
          var tMax = Math.min(tabEls.length, tabPanelEls.length);
          for (var ti = 0; ti < tMax; ti++) {
            var tbEl = tabEls[ti];
            var tpEl = tabPanelEls[ti];
            var tbLabelEl = tbEl.querySelector(".flex-1");
            var tbLabel = cleanTxt(tbLabelEl || tbEl);
            var hdBar = tpEl.querySelector(":scope > .border-b");
            var grpViewUrl = "";
            var grpViewTitle = tbLabel;
            if (hdBar) {
              var hdLinks = hdBar.querySelectorAll("a[href]");
              if (hdLinks.length > 0) {
                grpViewTitle = cleanTxt(hdLinks[0]) || tbLabel;
                grpViewUrl = hdLinks[hdLinks.length - 1].href || "";
              }
            } else {
              var hdTitle = tpEl.querySelector(":scope > .font-black");
              if (hdTitle) grpViewTitle = cleanTxt(hdTitle) || tbLabel;
            }
            var gridBox = tpEl.querySelector(".grid");
            var isGridMode = !!(gridBox && (gridBox.classList.contains("grid-cols-3") || gridBox.classList.contains("es-mega-cols-3") || trigKey === "projects" || child.hasAttribute("data-mega-menu-projects")));
            var rawItems = (gridBox || tpEl).querySelectorAll("a[href]");
            var itemLinks = [];
            var seenTabHref = {};
            for (var ri = 0; ri < rawItems.length; ri++) {
              var itA = rawItems[ri];
              if (hdBar && hdBar.contains(itA)) continue;
              var itTxt = cleanTxt(itA);
              var itHref = itA.getAttribute("href") || "";
              if (!itTxt || !itHref || itHref === "#" || seenTabHref[itA.href + "|" + itTxt]) continue;
              seenTabHref[itA.href + "|" + itTxt] = true;
              itemLinks.push({ href: itA.href, text: itTxt });
            }
            if (itemLinks.length) {
              groups.push({
                label: tbLabel,
                title: grpViewTitle,
                viewAllUrl: grpViewUrl,
                isGrid: isGridMode,
                links: itemLinks
              });
            }
          }

          if (mobShowTabs && groups.length > 1) {
            var scopeBox = document.createElement("div");
            scopeBox.setAttribute("data-mobile-tabs-scope", "mirror-" + trigKey);
            scopeBox.className = "space-y-2.5";
            var isTwoTabs = groups.length === 2;
            var tabsBar = document.createElement("div");
            tabsBar.className = isTwoTabs
              ? "grid grid-cols-2 gap-1 rounded-xl border border-slate-200/80 bg-white p-1"
              : "grid grid-cols-2 gap-1.5";
            if (isTwoTabs) {
              tabsBar.setAttribute("data-mobile-tabs-bar", "segmented");
            }
            scopeBox.appendChild(tabsBar);

            for (var gi = 0; gi < groups.length; gi++) {
              var grp = groups[gi];
              var isFirstG = gi === 0;
              var mTab = document.createElement("button");
              mTab.type = "button";
              mTab.setAttribute("data-mobile-mega-tab", String(gi));
              var tabCls = "truncate rounded-lg border px-2.5 py-2 text-center text-[11px] font-extrabold transition-all cursor-pointer ";
              tabCls += isFirstG
                ? "border-emerald-600 bg-emerald-700 text-white shadow-2xs hover:bg-emerald-800 hover:text-white"
                : (isTwoTabs ? "border-transparent bg-transparent text-slate-600 hover:text-slate-900" : "border-slate-200/90 bg-white text-slate-700 hover:border-emerald-200 hover:text-emerald-900");
              if (!isTwoTabs && isFirstG && groups.length % 2 === 1) {
                tabCls += " col-span-2";
              }
              mTab.className = tabCls;
              mTab.textContent = grp.label;
              tabsBar.appendChild(mTab);

              var mPnl = document.createElement("div");
              mPnl.setAttribute("data-mobile-mega-panel", String(gi));
              mPnl.setAttribute("data-mobile-panel-grid", grp.isGrid ? "grid" : "list");
              mPnl.className = isFirstG ? (grp.isGrid ? "grid grid-cols-2 gap-1.5" : "space-y-1.5 block") : "hidden";

              if (grp.viewAllUrl && grp.links.length > 1) {
                var subHead = document.createElement("div");
                subHead.className = "col-span-full flex items-center justify-between px-1 pb-0.5 text-[10.5px]";
                var shTitle = document.createElement("span");
                shTitle.className = "truncate font-bold text-slate-400";
                shTitle.textContent = grp.title;
                var shAll = document.createElement("a");
                shAll.href = grp.viewAllUrl;
                shAll.className = "shrink-0 font-black text-emerald-700 hover:text-emerald-800";
                shAll.textContent = esT("مشاهده همه ←");
                subHead.appendChild(shTitle);
                subHead.appendChild(shAll);
                mPnl.appendChild(subHead);
              }

              for (var li = 0; li < grp.links.length; li++) {
                if (grp.isGrid) {
                  mPnl.appendChild(makeGridChip(grp.links[li].href, grp.links[li].text));
                } else {
                  mPnl.appendChild(
                    makeMobLink(grp.links[li].href, grp.links[li].text, "flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800")
                  );
                }
              }
              scopeBox.appendChild(mPnl);
            }
            accPanel.appendChild(scopeBox);
          } else {
            for (var sg = 0; sg < groups.length; sg++) {
              var sGrp = groups[sg];
              var grpBlock = document.createElement("div");
              grpBlock.className = "space-y-1.5";
              var grpHead = document.createElement("div");
              grpHead.className = "flex items-center justify-between px-1 pt-0.5 text-[11px] font-black text-emerald-800";
              grpHead.textContent = sGrp.label;
              grpBlock.appendChild(grpHead);
              var grpList = document.createElement("div");
              grpList.className = sGrp.isGrid ? "grid grid-cols-2 gap-1.5" : "space-y-1.5";
              for (var slk = 0; slk < sGrp.links.length; slk++) {
                if (sGrp.isGrid) {
                  grpList.appendChild(makeGridChip(sGrp.links[slk].href, sGrp.links[slk].text));
                } else {
                  grpList.appendChild(
                    makeMobLink(sGrp.links[slk].href, sGrp.links[slk].text, "flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800")
                  );
                }
              }
              grpBlock.appendChild(grpList);
              accPanel.appendChild(grpBlock);
            }
          }

          // Collect panel footer CTAs cleanly (separate from category tabs/items)
          var tabFooterCtas = [];
          var seenFooterHref = {};
          var panelCtaEls = panelEl.querySelectorAll(".col-span-7 > .border-t a[href], .col-span-4 > a.bg-emerald-700[href]");
          for (var fci = 0; fci < panelCtaEls.length; fci++) {
            var fcA = panelCtaEls[fci];
            var fcTxt = cleanTxt(fcA);
            if (!fcTxt || !fcA.href || seenFooterHref[fcA.href]) continue;
            seenFooterHref[fcA.href] = true;
            tabFooterCtas.push({
              href: fcA.href,
              text: fcTxt,
              primary: fcA.classList.contains("bg-emerald-700")
            });
          }
          appendFooterCtas(accPanel, tabFooterCtas);
        } else if (layoutType === "featured_cards" || child.hasAttribute("data-mega-menu-corporate")) {
          // Structured Featured Cards (About / Corporate mega menu)
          var cardsCol = panelEl.querySelector(".col-span-8");
          var cardsWrap = document.createElement("div");
          cardsWrap.className = "space-y-1.5";
          var cardLinks = (cardsCol || panelEl).querySelectorAll("a[href]");
          for (var cdi = 0; cdi < cardLinks.length; cdi++) {
            var cardA = cardLinks[cdi];
            var cardTitleEl = cardA.querySelector(".font-extrabold");
            var cardSubEl = cardA.querySelector(".line-clamp-1");
            var cardTitle = cleanTxt(cardTitleEl || cardA);
            var cardSub = cardSubEl ? cleanTxt(cardSubEl) : "";
            var cardSvg = cardA.querySelector("svg");
            if (!cardTitle || !cardA.href) continue;

            var mobCard = document.createElement("a");
            mobCard.href = cardA.href;
            mobCard.className = "flex items-center justify-between gap-2.5 rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-right transition-colors hover:border-emerald-200";
            var innerLeft = document.createElement("span");
            innerLeft.className = "flex min-w-0 items-center gap-2.5";
            var cIconBox = cloneIconBox(cardSvg, "grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-emerald-100 bg-emerald-50/80 text-emerald-700", "h-3.5 w-3.5");
            if (cIconBox) innerLeft.appendChild(cIconBox);
            var txtCol = document.createElement("span");
            txtCol.className = "min-w-0";
            var ttlSpan = document.createElement("span");
            ttlSpan.className = "block truncate text-xs font-extrabold text-slate-800";
            ttlSpan.textContent = cardTitle;
            txtCol.appendChild(ttlSpan);
            if (cardSub) {
              var subSpan = document.createElement("span");
              subSpan.className = "mt-0.5 block truncate text-[10px] font-medium text-slate-500";
              subSpan.textContent = cardSub;
              txtCol.appendChild(subSpan);
            }
            innerLeft.appendChild(txtCol);
            mobCard.appendChild(innerLeft);
            mobCard.appendChild(createArrowSvg("lucide lucide-arrow-left h-3.5 w-3.5 shrink-0 text-slate-300"));
            cardsWrap.appendChild(mobCard);
          }
          accPanel.appendChild(cardsWrap);

          var corpCtas = [];
          var promoBtn = panelEl.querySelector(".col-span-4 a.bg-emerald-700[href]");
          if (promoBtn && promoBtn.href) {
            var pTxt = cleanTxt(promoBtn);
            if (pTxt) corpCtas.push({ href: promoBtn.href, text: pTxt, primary: true });
          }
          appendFooterCtas(accPanel, corpCtas);
        } else if (layoutType === "columns_grid") {
          // Structured Columns Grid
          var colEls = panelEl.querySelectorAll(".grid > div");
          for (var cgi = 0; cgi < colEls.length; cgi++) {
            var colEl = colEls[cgi];
            var colHeadA = colEl.querySelector(":scope > a[href]");
            var colLinks = colEl.querySelectorAll("div a[href]");
            var colGroup = document.createElement("div");
            colGroup.className = "space-y-1.5";
            if (colHeadA) {
              var colHdrLink = document.createElement("a");
              colHdrLink.href = colHeadA.href;
              colHdrLink.className = "block border-b border-emerald-100 px-1 pb-1 text-[11px] font-black text-emerald-800";
              colHdrLink.textContent = cleanTxt(colHeadA);
              colGroup.appendChild(colHdrLink);
            }
            for (var clj = 0; clj < colLinks.length; clj++) {
              var cSubA = colLinks[clj];
              var cSubTxt = cleanTxt(cSubA);
              if (!cSubTxt || !cSubA.href) continue;
              colGroup.appendChild(
                makeMobLink(cSubA.href, cSubTxt, "flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-[11.5px] font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800")
              );
            }
            accPanel.appendChild(colGroup);
          }
        } else {
          // Compact Dropdown (Services & standard submenus)
          var compactListWrap = document.createElement("div");
          compactListWrap.className = "space-y-1.5";
          var compactLinks = panelEl.querySelectorAll(".space-y-1 a[href]");
          if (!compactLinks.length) {
            compactLinks = panelEl.querySelectorAll("a[href]");
          }
          var seenCompact = {};
          for (var cki = 0; cki < compactLinks.length; cki++) {
            var ckA = compactLinks[cki];
            var ckTxt = cleanTxt(ckA);
            var ckHref = ckA.getAttribute("href") || "";
            if (!ckTxt || !ckHref || ckHref === "#" || seenCompact[ckA.href + "|" + ckTxt]) continue;
            seenCompact[ckA.href + "|" + ckTxt] = true;
            var ckIcon = ckA.querySelector("svg:not(.lucide-arrow-left)");
            compactListWrap.appendChild(
              makeMobLink(ckA.href, ckTxt, "flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:border-emerald-200 hover:text-emerald-800", ckIcon)
            );
          }
          accPanel.appendChild(compactListWrap);

          var compactCta = panelEl.querySelector(":scope > div > div:first-child a[href], .mb-1 a[href]");
          if (compactCta && compactCta.href) {
            var ckCtaTxt = cleanTxt(compactCta).replace(/←/g, "").trim();
            if (ckCtaTxt) {
              appendFooterCtas(accPanel, [{ href: compactCta.href, text: ckCtaTxt, primary: false }]);
            }
          }
        }

        wrap.appendChild(accPanel);
        mobFrag.appendChild(wrap);
      }
      mobileNavMirror.appendChild(mobFrag);
    };

    var mirrorTargets = document.querySelectorAll("[data-es-mirror-target]");
    for (var mt = 0; mt < mirrorTargets.length; mt++) {
      var mTarget = mirrorTargets[mt];
      var mKey = mTarget.getAttribute("data-es-mirror-target");
      var mSource = mKey ? document.querySelector('[data-es-mirror-source="' + mKey + '"]') : null;
      if (!mSource) continue;
      var srcLinks = mSource.querySelectorAll("a[href]");
      var startIdx = mKey === "shop-cats" ? 1 : 0;
      if ((mKey === "proj-types" || mKey === "proj-cities") && srcLinks.length > 0 && mTarget.children.length > 0) {
        startIdx = 1;
      }
      for (var sl = startIdx; sl < srcLinks.length; sl++) {
        var clonedLink = srcLinks[sl].cloneNode(true);
        clonedLink.classList.remove("hidden");
        clonedLink.removeAttribute("data-extra-cat");
        mTarget.appendChild(clonedLink);
      }
    }

    var marqueeSources = document.querySelectorAll('[data-es-marquee-source="true"]');
    for (var ms = 0; ms < marqueeSources.length; ms++) {
      var srcGroup = marqueeSources[ms];
      var track = srcGroup.parentElement;
      var outerWrap = track ? track.parentElement : null;
      var repeatCount = outerWrap ? Math.max(1, parseInt(outerWrap.getAttribute("data-es-marquee-repeat") || "1", 10) || 1) : 1;
      var baseHtml = srcGroup.innerHTML;
      for (var rp = 1; rp < repeatCount; rp++) {
        srcGroup.insertAdjacentHTML("beforeend", baseHtml);
      }
      if (track && !track.querySelector('[aria-hidden="true"]')) {
        var dupGroup = srcGroup.cloneNode(true);
        dupGroup.removeAttribute("data-es-marquee-source");
        dupGroup.setAttribute("aria-hidden", "true");
        var dupLinks = dupGroup.querySelectorAll("a[href]");
        for (var dl = 0; dl < dupLinks.length; dl++) {
          dupLinks[dl].setAttribute("tabindex", "-1");
        }
        track.appendChild(dupGroup);
      }
    }

    var mobileAccMode = mobileAccContainer ? (mobileAccContainer.getAttribute("data-mobile-accordion-mode") || "single") : "single";
    if (mobileAccContainer) {
      mobileAccContainer.addEventListener("click", function (ev) {
        var target = ev.target && ev.target.closest ? ev.target : null;
        if (!target) return;

        var accBtn = target.closest("[data-mobile-acc-btn]");
        if (accBtn) {
          var key = accBtn.getAttribute("data-mobile-acc-btn");
          var panel = mobileAccContainer.querySelector('[data-mobile-acc-panel="' + key + '"]');
          var icon = accBtn.querySelector("[data-mobile-acc-icon]");
          var accCard = accBtn.closest("[data-mobile-acc-item]");
          if (!panel) return;
          var isHidden = panel.classList.contains("hidden");
          if (isHidden && mobileAccMode === "single") {
            var allBtns = mobileAccContainer.querySelectorAll("[data-mobile-acc-btn]");
            for (var ob = 0; ob < allBtns.length; ob++) {
              var otherBtn = allBtns[ob];
              if (otherBtn === accBtn) continue;
              var otherKey = otherBtn.getAttribute("data-mobile-acc-btn");
              var otherPanel = mobileAccContainer.querySelector('[data-mobile-acc-panel="' + otherKey + '"]');
              var otherIcon = otherBtn.querySelector("[data-mobile-acc-icon]");
              var otherCard = otherBtn.closest("[data-mobile-acc-item]");
              if (otherPanel) {
                otherPanel.classList.add("hidden");
                otherPanel.classList.remove("flex");
              }
              otherBtn.setAttribute("aria-expanded", "false");
              otherBtn.classList.remove("bg-emerald-50/40");
              if (otherCard) {
                otherCard.classList.remove("border-emerald-200");
                otherCard.classList.add("border-slate-200/80");
              }
              if (otherIcon) otherIcon.classList.remove("rotate-180");
            }
          }
          if (isHidden) {
            panel.classList.remove("hidden");
            panel.classList.add("flex");
            accBtn.setAttribute("aria-expanded", "true");
            accBtn.classList.add("bg-emerald-50/40");
            if (accCard) {
              accCard.classList.add("border-emerald-200");
              accCard.classList.remove("border-slate-200/80");
            }
            if (icon) icon.classList.add("rotate-180");
          } else {
            panel.classList.add("hidden");
            panel.classList.remove("flex");
            accBtn.setAttribute("aria-expanded", "false");
            accBtn.classList.remove("bg-emerald-50/40");
            if (accCard) {
              accCard.classList.remove("border-emerald-200");
              accCard.classList.add("border-slate-200/80");
            }
            if (icon) icon.classList.remove("rotate-180");
          }
          return;
        }

        var megaTab = target.closest("[data-mobile-mega-tab]");
        if (megaTab) {
          var scopeEl = megaTab.closest("[data-mobile-tabs-scope]");
          if (!scopeEl) return;
          var idxStr = megaTab.getAttribute("data-mobile-mega-tab");
          var mTabs = scopeEl.querySelectorAll("[data-mobile-mega-tab]");
          var mPanels = scopeEl.querySelectorAll("[data-mobile-mega-panel]");
          var isSeg = !!scopeEl.querySelector('[data-mobile-tabs-bar="segmented"]') || mTabs.length === 2;
          for (var b = 0; b < mTabs.length; b++) {
            var tb = mTabs[b];
            if (tb.getAttribute("data-mobile-mega-tab") === idxStr) {
              tb.classList.add("border-emerald-600", "bg-emerald-700", "text-white", "shadow-2xs", "hover:bg-emerald-800", "hover:text-white");
              tb.classList.remove("border-slate-200", "border-slate-200/90", "border-transparent", "bg-white", "bg-transparent", "text-slate-700", "text-slate-600", "hover:text-slate-900", "hover:border-emerald-200", "hover:text-emerald-900");
            } else {
              tb.classList.remove("border-emerald-600", "bg-emerald-700", "text-white", "shadow-2xs", "hover:bg-emerald-800", "hover:text-white");
              if (isSeg) {
                tb.classList.add("border-transparent", "bg-transparent", "text-slate-600", "hover:text-slate-900");
                tb.classList.remove("border-slate-200", "border-slate-200/90", "bg-white", "text-slate-700", "hover:border-emerald-200", "hover:text-emerald-900");
              } else {
                tb.classList.add("border-slate-200/90", "bg-white", "text-slate-700", "hover:border-emerald-200", "hover:text-emerald-900");
                tb.classList.remove("border-transparent", "bg-transparent", "text-slate-600", "hover:text-slate-900");
              }
            }
          }
          for (var p = 0; p < mPanels.length; p++) {
            var pnl = mPanels[p];
            var gridMode = pnl.getAttribute("data-mobile-panel-grid") || "list";
            if (pnl.getAttribute("data-mobile-mega-panel") === idxStr) {
              pnl.classList.remove("hidden");
              if (gridMode === "grid") {
                pnl.classList.add("grid", "grid-cols-2", "gap-1.5");
              } else {
                pnl.classList.add("space-y-1.5", "block");
              }
            } else {
              pnl.classList.add("hidden");
              pnl.classList.remove("block", "grid", "grid-cols-2", "gap-1", "gap-1.5", "space-y-1", "space-y-1.5");
            }
          }
          return;
        }

        var prodTab = target.closest("[data-mobile-prod-tab]");
        if (prodTab) {
          var targetIdx = prodTab.getAttribute("data-mobile-prod-tab");
          var mobProdTabs = mobileAccContainer.querySelectorAll("[data-mobile-prod-tab]");
          var mobProdPanels = mobileAccContainer.querySelectorAll("[data-mobile-prod-panel]");
          for (var pb = 0; pb < mobProdTabs.length; pb++) {
            var tBtn = mobProdTabs[pb];
            if (tBtn.getAttribute("data-mobile-prod-tab") === targetIdx) {
              tBtn.classList.add("border-emerald-600", "bg-emerald-700", "text-white", "shadow-xs");
              tBtn.classList.remove("border-slate-200", "bg-slate-50", "text-slate-700");
            } else {
              tBtn.classList.remove("border-emerald-600", "bg-emerald-700", "text-white", "shadow-xs");
              tBtn.classList.add("border-slate-200", "bg-slate-50", "text-slate-700");
            }
          }
          for (var pp = 0; pp < mobProdPanels.length; pp++) {
            var pPnl = mobProdPanels[pp];
            if (pPnl.getAttribute("data-mobile-prod-panel") === targetIdx) {
              pPnl.classList.remove("hidden");
              pPnl.classList.add("block");
            } else {
              pPnl.classList.add("hidden");
              pPnl.classList.remove("block");
            }
          }
          return;
        }

        var projTab = target.closest("[data-mobile-proj-tab]");
        if (projTab) {
          var mode = projTab.getAttribute("data-mobile-proj-tab");
          var mobProjTabs = mobileAccContainer.querySelectorAll("[data-mobile-proj-tab]");
          var mobProjPanels = mobileAccContainer.querySelectorAll("[data-mobile-proj-panel]");
          for (var jb = 0; jb < mobProjTabs.length; jb++) {
            var jBtn = mobProjTabs[jb];
            if (jBtn.getAttribute("data-mobile-proj-tab") === mode) {
              jBtn.classList.add("bg-white", "text-emerald-800", "shadow-2xs");
              jBtn.classList.remove("text-slate-600");
            } else {
              jBtn.classList.remove("bg-white", "text-emerald-800", "shadow-2xs");
              jBtn.classList.add("text-slate-600");
            }
          }
          for (var jp = 0; jp < mobProjPanels.length; jp++) {
            var jPnl = mobProjPanels[jp];
            if (jPnl.getAttribute("data-mobile-proj-panel") === mode) {
              jPnl.classList.remove("hidden");
              jPnl.classList.add("grid", "grid-cols-2", "gap-1.5");
            } else {
              jPnl.classList.add("hidden");
              jPnl.classList.remove("grid", "grid-cols-2", "gap-1.5");
            }
          }
        }
      });
    }

    // 14e. Inline Mobile Search Bar Toggle (when header_search_mode === 'inline', no modal/AJAX)
    var headerEl = document.querySelector('[data-navbar-header="true"]');
    var headerSearchMode = headerEl ? (headerEl.getAttribute("data-header-search-mode") || "modal") : "modal";
    var inlineMobToggle = document.querySelector('[data-inline-mobile-search-toggle="true"]');
    var inlineMobBar = document.querySelector('[data-inline-mobile-search-bar="true"]');
    var inlineMobInput = document.querySelector('[data-inline-mobile-search-input="true"]');

    if (inlineMobToggle && inlineMobBar) {
      function setInlineMobileSearch(isOpen) {
        if (isOpen) {
          inlineMobBar.classList.remove("hidden");
          inlineMobToggle.setAttribute("aria-expanded", "true");
          if (inlineMobInput) {
            setTimeout(function () {
              inlineMobInput.focus();
            }, 40);
          }
        } else {
          inlineMobBar.classList.add("hidden");
          inlineMobToggle.setAttribute("aria-expanded", "false");
        }
      }

      inlineMobToggle.addEventListener("click", function (e) {
        e.preventDefault();
        e.stopPropagation();
        setInlineMobileSearch(inlineMobBar.classList.contains("hidden"));
      });

      document.addEventListener("click", function (e) {
        if (inlineMobBar.classList.contains("hidden")) return;
        if (!e.target || !document.contains(e.target)) return;
        if (inlineMobToggle.contains(e.target) || inlineMobBar.contains(e.target)) return;
        setInlineMobileSearch(false);
      });

      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && !inlineMobBar.classList.contains("hidden")) {
          setInlineMobileSearch(false);
        }
      });
    }

    // 14f. Global AJAX Search Modal (Floating Mega-Menu Style with Backdrop — modal mode only)
    var searchModal = document.querySelector('[data-search-modal="true"]');
    if (headerSearchMode === "inline" || !searchModal) {
      return;
    }
    var searchBackdrop = document.querySelector('[data-search-backdrop="true"]');
    var searchContainer = searchModal ? searchModal.querySelector('[data-search-container="true"]') : null;
    var searchOpenBtns = document.querySelectorAll('[data-search-modal-open="true"]');
    var searchCloseBtns = document.querySelectorAll('[data-search-modal-close="true"], [data-search-backdrop="true"]');
    var searchInput = document.querySelector('[data-global-search-input="true"]');
    var searchSuggestions = searchModal ? searchModal.querySelector('[data-search-suggestions="true"]') : null;
    var searchTags = searchModal ? searchModal.querySelectorAll('[data-search-tag]') : [];
    var resultsWrapper = searchModal ? searchModal.querySelector('[data-search-results-wrapper="true"]') : null;

    function syncSearchButtonsState(isOpen) {
      for (var s = 0; s < searchOpenBtns.length; s++) {
        var btn = searchOpenBtns[s];
        btn.setAttribute("aria-expanded", String(isOpen));
        if (btn.classList.contains("grid")) {
          if (isOpen) {
            btn.classList.add("border-emerald-500", "bg-emerald-100", "text-emerald-900", "shadow-inner");
            btn.classList.remove("border-slate-200", "bg-slate-50/80", "text-slate-700");
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none h-4 w-4"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
            btn.setAttribute("aria-label", esT("بستن کادر جستجو"));
          } else {
            btn.classList.remove("border-emerald-500", "bg-emerald-100", "text-emerald-900", "shadow-inner");
            btn.classList.add("border-slate-200", "bg-slate-50/80", "text-slate-700");
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none h-4 w-4"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
            btn.setAttribute("aria-label", esT("جستجو در محصولات و پروژه‌ها"));
          }
        }
      }
    }

    function openSearchModal() {
      if (!searchModal) return;
      var wasOpen = searchModal.classList.contains("block") && !searchModal.classList.contains("hidden");
      searchModal.classList.remove("hidden");
      searchModal.classList.add("block");
      if (searchBackdrop) {
        searchBackdrop.classList.remove("hidden");
        searchBackdrop.classList.add("block");
      }
      syncSearchButtonsState(true);

      var q = (searchInput ? searchInput.value : "").trim();
      if (q.length < 3) {
        if (resultsWrapper) resultsWrapper.classList.add("hidden");
        if (searchSuggestions) searchSuggestions.classList.remove("hidden");
        if (searchHint) searchHint.classList.add("hidden");
      } else {
        if (resultsWrapper) resultsWrapper.classList.remove("hidden");
        if (searchSuggestions) searchSuggestions.classList.add("hidden");
      }

      if (wasOpen) {
        if (searchInput) searchInput.focus();
        return;
      }
      enableModalFocusTrap(searchModal, { initialFocus: '[data-global-search-input="true"]' });
    }

    function closeSearchModal() {
      if (!searchModal) return;
      searchModal.classList.add("hidden");
      searchModal.classList.remove("block");
      if (searchBackdrop) {
        searchBackdrop.classList.add("hidden");
        searchBackdrop.classList.remove("block");
      }
      syncSearchButtonsState(false);
      disableModalFocusTrap(searchModal);
    }

    function toggleSearchModal() {
      if (!searchModal) return;
      var isOpen = !searchModal.classList.contains("hidden");
      if (isOpen) {
        closeSearchModal();
      } else {
        openSearchModal();
      }
    }

    for (var s = 0; s < searchOpenBtns.length; s++) {
      searchOpenBtns[s].addEventListener("click", function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (this.closest && this.closest('[data-mobile-sidebar="true"]')) {
          if (typeof closeMobileDrawer === "function") {
            closeMobileDrawer();
          }
          openSearchModal();
        } else {
          toggleSearchModal();
        }
      });
    }

    for (var c = 0; c < searchCloseBtns.length; c++) {
      searchCloseBtns[c].addEventListener("click", closeSearchModal);
    }

    if (searchBackdrop) {
      searchBackdrop.addEventListener("click", function (e) {
        e.preventDefault();
        closeSearchModal();
      });
    }

    // Auto-close on click outside search container
    document.addEventListener("click", function (e) {
      if (!searchModal || searchModal.classList.contains("hidden")) return;
      if (!e.target || !document.contains(e.target)) return;
      if (e.target.closest && e.target.closest('[data-search-modal-open="true"]')) return;
      if (searchContainer && searchContainer.contains(e.target)) return;
      for (var b = 0; b < searchOpenBtns.length; b++) {
        if (searchOpenBtns[b].contains(e.target)) return;
      }
      closeSearchModal();
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && searchModal && !searchModal.classList.contains("hidden")) {
        closeSearchModal();
      }
    });

    // Quick suggestion tags click handler
    for (var t = 0; t < searchTags.length; t++) {
      searchTags[t].addEventListener("click", function (e) {
        e.preventDefault();
        var tag = this.getAttribute("data-search-tag") || this.textContent.trim();
        if (searchInput && tag) {
          searchInput.value = tag;
          searchInput.dispatchEvent(new Event("input", { bubbles: true }));
          searchInput.focus();
        }
      });
    }

    // 14f. Debounced 500ms AJAX Live Search with Skeleton Loading & Slim Progress Bar
    var searchTimer = null;
    var searchAbortCtrl = null;
    var searchProgressBar = searchModal ? searchModal.querySelector('[data-search-progress-bar="true"]') : null;
    var searchHint = searchModal ? searchModal.querySelector('[data-search-hint="true"]') : null;
    var productsContainer = searchModal ? searchModal.querySelector('[data-global-search-products="true"]') : null;
    var projectsContainer = searchModal ? searchModal.querySelector('[data-global-search-projects="true"]') : null;
    var postsSection = searchModal ? searchModal.querySelector('[data-global-search-posts-section="true"]') : null;
    var postsContainer = searchModal ? searchModal.querySelector('[data-global-search-posts="true"]') : null;
    var noResultsEl = searchModal ? searchModal.querySelector('[data-search-no-results="true"]') : null;

    function renderSearchSkeletons() {
      var skeletonItem =
        '<div class="flex w-full min-w-0 items-center justify-between gap-2.5 rounded-xl border border-slate-100 bg-slate-50/70 p-2 sm:p-2.5 animate-pulse">' +
          '<div class="flex min-w-0 flex-1 items-center gap-2.5">' +
            '<div class="h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg bg-slate-200/80"></div>' +
            '<div class="min-w-0 flex-1 space-y-1.5">' +
              '<div class="h-3 w-3/4 rounded bg-slate-200/80"></div>' +
              '<div class="h-2.5 w-1/3 rounded bg-slate-200/60"></div>' +
            '</div>' +
          '</div>' +
          '<div class="h-5 w-14 shrink-0 rounded bg-slate-200/70"></div>' +
        '</div>';

      var skeletonHtml = skeletonItem + skeletonItem + skeletonItem;

      if (productsContainer) productsContainer.innerHTML = skeletonHtml;
      if (projectsContainer) projectsContainer.innerHTML = skeletonHtml;
      if (postsSection) postsSection.classList.add("hidden");
      if (postsContainer) postsContainer.textContent = "";
    }

    function createEmptyNotice(message) {
      var div = document.createElement("div");
      div.className = "text-[11px] text-slate-400 py-3 text-center rounded-xl bg-slate-50/70";
      div.textContent = message;
      return div;
    }

    function createProductResultItem(item) {
      var a = document.createElement("a");
      a.href = item.url || "#";
      a.className = "group flex w-full min-w-0 items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 p-2 sm:gap-2.5 sm:p-2.5 transition-colors hover:border-emerald-300 hover:bg-emerald-50/50";

      var leftWrap = document.createElement("div");
      leftWrap.className = "flex min-w-0 flex-1 items-center gap-2 sm:gap-2.5";

      if (item.thumbnail) {
        var img = document.createElement("img");
        img.src = item.thumbnail;
        img.alt = item.title || "";
        img.className = "h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg object-cover";
        leftWrap.appendChild(img);
      } else {
        var fallback = document.createElement("div");
        fallback.className = "h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg bg-emerald-100 grid place-items-center text-emerald-700 font-black text-xs";
        fallback.textContent = "ESE";
        leftWrap.appendChild(fallback);
      }

      var textWrap = document.createElement("div");
      textWrap.className = "flex-1 min-w-0";

      var titleDiv = document.createElement("div");
      titleDiv.className = "truncate text-xs font-extrabold text-slate-900";
      titleDiv.textContent = item.title || "";
      textWrap.appendChild(titleDiv);

      var catDiv = document.createElement("div");
      catDiv.className = "truncate text-[10.5px] font-semibold text-slate-500";
      catDiv.textContent = item.category || esT("تجهیزات روشنایی");
      textWrap.appendChild(catDiv);

      leftWrap.appendChild(textWrap);
      a.appendChild(leftWrap);

      var priceSpan = document.createElement("span");
      priceSpan.className = "shrink-0 rounded-lg bg-emerald-50 px-2 py-0.5 text-[10.5px] font-black text-emerald-800 border border-emerald-200/60 max-w-[90px] sm:max-w-[120px] truncate text-center";
      priceSpan.textContent = item.price || esT("استعلامی");
      a.appendChild(priceSpan);

      return a;
    }

    function createProjectResultItem(prj) {
      var a = document.createElement("a");
      a.href = prj.url || "#";
      a.className = "group flex w-full min-w-0 items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 p-2 sm:gap-2.5 sm:p-2.5 transition-colors hover:border-emerald-300 hover:bg-emerald-50/50";

      var leftWrap = document.createElement("div");
      leftWrap.className = "flex min-w-0 flex-1 items-center gap-2 sm:gap-2.5";

      if (prj.thumbnail) {
        var img = document.createElement("img");
        img.src = prj.thumbnail;
        img.alt = prj.title || "";
        img.className = "h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg object-cover";
        leftWrap.appendChild(img);
      } else {
        var fallback = document.createElement("div");
        fallback.className = "h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg bg-emerald-100 grid place-items-center text-emerald-700 font-black text-xs";
        fallback.textContent = "ESE";
        leftWrap.appendChild(fallback);
      }

      var textWrap = document.createElement("div");
      textWrap.className = "flex-1 min-w-0";

      var titleDiv = document.createElement("div");
      titleDiv.className = "truncate text-xs font-extrabold text-slate-900";
      titleDiv.textContent = prj.title || "";
      textWrap.appendChild(titleDiv);

      var extraDiv = document.createElement("div");
      extraDiv.className = "truncate text-[10.5px] font-semibold text-slate-500";
      extraDiv.textContent = prj.extra || (prj.city ? prj.city + esT(" · پروژه نورپردازی") : esT("پروژه نورپردازی"));
      textWrap.appendChild(extraDiv);

      leftWrap.appendChild(textWrap);
      a.appendChild(leftWrap);

      var iconWrap = document.createElement("div");
      iconWrap.className = "grid h-6 w-6 sm:h-7 sm:w-7 shrink-0 place-items-center rounded-lg bg-white border border-slate-200 text-slate-400 group-hover:text-emerald-700 group-hover:border-emerald-300 transition-colors";

      var svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      svg.setAttribute("width", "24");
      svg.setAttribute("height", "24");
      svg.setAttribute("viewBox", "0 0 24 24");
      svg.setAttribute("fill", "none");
      svg.setAttribute("stroke", "currentColor");
      svg.setAttribute("stroke-width", "2");
      svg.setAttribute("stroke-linecap", "round");
      svg.setAttribute("stroke-linejoin", "round");
      svg.setAttribute("class", "lucide lucide-arrow-up-left h-3.5 w-3.5");
      svg.setAttribute("aria-hidden", "true");

      var path1 = document.createElementNS("http://www.w3.org/2000/svg", "path");
      path1.setAttribute("d", "M7 17V7h10");
      var path2 = document.createElementNS("http://www.w3.org/2000/svg", "path");
      path2.setAttribute("d", "M17 17 7 7");
      svg.appendChild(path1);
      svg.appendChild(path2);

      iconWrap.appendChild(svg);
      a.appendChild(iconWrap);

      return a;
    }

    function createPostResultItem(post) {
      var a = document.createElement("a");
      a.href = sanitizeUrl(post.url || "#");
      a.className = "group flex w-full min-w-0 items-center justify-between gap-2.5 rounded-xl border border-slate-100 bg-slate-50/70 p-2 sm:p-2.5 transition-colors hover:border-emerald-200 hover:bg-emerald-50/40";

      var leftWrap = document.createElement("div");
      leftWrap.className = "flex min-w-0 flex-1 items-center gap-2.5";

      var safeImg = sanitizeUrl(post.image || "");
      if (safeImg && safeImg !== "#") {
        var img = document.createElement("img");
        img.src = safeImg;
        img.alt = post.title || "";
        img.className = "h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg object-cover border border-slate-200/70 bg-white";
        img.loading = "lazy";
        leftWrap.appendChild(img);
      } else {
        var fallback = document.createElement("div");
        fallback.className = "h-9 w-9 sm:h-10 sm:w-10 shrink-0 rounded-lg bg-emerald-100 grid place-items-center text-emerald-700 font-black text-xs";
        fallback.textContent = "ESE";
        leftWrap.appendChild(fallback);
      }

      var textWrap = document.createElement("div");
      textWrap.className = "flex-1 min-w-0";

      var titleDiv = document.createElement("div");
      titleDiv.className = "truncate text-xs font-extrabold text-slate-900";
      titleDiv.textContent = post.title || "";
      textWrap.appendChild(titleDiv);

      var extraDiv = document.createElement("div");
      extraDiv.className = "truncate text-[10.5px] font-semibold text-slate-500";
      extraDiv.textContent = post.extra || post.category || esT("وبلاگ و مقالات تخصصی");
      textWrap.appendChild(extraDiv);

      leftWrap.appendChild(textWrap);
      a.appendChild(leftWrap);

      var iconWrap = document.createElement("div");
      iconWrap.className = "grid h-6 w-6 sm:h-7 sm:w-7 shrink-0 place-items-center rounded-lg bg-white border border-slate-200 text-slate-400 group-hover:text-emerald-700 group-hover:border-emerald-300 transition-colors";

      var svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      svg.setAttribute("width", "24");
      svg.setAttribute("height", "24");
      svg.setAttribute("viewBox", "0 0 24 24");
      svg.setAttribute("fill", "none");
      svg.setAttribute("stroke", "currentColor");
      svg.setAttribute("stroke-width", "2");
      svg.setAttribute("stroke-linecap", "round");
      svg.setAttribute("stroke-linejoin", "round");
      svg.setAttribute("class", "lucide lucide-arrow-up-left h-3.5 w-3.5");
      svg.setAttribute("aria-hidden", "true");

      var path1 = document.createElementNS("http://www.w3.org/2000/svg", "path");
      path1.setAttribute("d", "M7 17V7h10");
      var path2 = document.createElementNS("http://www.w3.org/2000/svg", "path");
      path2.setAttribute("d", "M17 17 7 7");
      svg.appendChild(path1);
      svg.appendChild(path2);

      iconWrap.appendChild(svg);
      a.appendChild(iconWrap);

      return a;
    }

    function renderLiveSearchResults(data, term) {
      if (searchProgressBar) {
        searchProgressBar.classList.add("hidden");
        searchProgressBar.classList.remove("block");
      }

      var products = (data && Array.isArray(data.products)) ? data.products : [];
      var projects = (data && Array.isArray(data.projects)) ? data.projects : [];
      var posts = (data && Array.isArray(data.posts)) ? data.posts : [];
      var total = (data && typeof data.count === "number")
        ? data.count
        : (products.length + projects.length + posts.length);

      if (total === 0) {
        if (noResultsEl) noResultsEl.classList.remove("hidden");
        if (productsContainer) {
          productsContainer.textContent = "";
          productsContainer.appendChild(createEmptyNotice(esT("محصول مرتبطی یافت نشد")));
        }
        if (projectsContainer) {
          projectsContainer.textContent = "";
          projectsContainer.appendChild(createEmptyNotice(esT("پروژه مرتبطی یافت نشد")));
        }
        if (postsSection) postsSection.classList.add("hidden");
        if (postsContainer) postsContainer.textContent = "";
        if (searchHint) searchHint.textContent = esT('نتیجه‌ای برای «') + term + esT('» پیدا نشد.');
        return;
      }

      if (noResultsEl) noResultsEl.classList.add("hidden");
      if (searchHint) {
        searchHint.textContent = esT('یافت شد: ') + toFa(total) + esT(' مورد برای «') + term + '»';
      }

      // Render Products safely via DOM APIs
      if (productsContainer) {
        productsContainer.textContent = "";
        if (products.length === 0) {
          productsContainer.appendChild(createEmptyNotice(esT("محصول مرتبطی یافت نشد")));
        } else {
          var prodFrag = document.createDocumentFragment();
          for (var p = 0; p < products.length; p++) {
            prodFrag.appendChild(createProductResultItem(products[p]));
          }
          productsContainer.appendChild(prodFrag);
        }
      }

      // Render Projects safely via DOM APIs
      if (projectsContainer) {
        projectsContainer.textContent = "";
        if (projects.length === 0) {
          projectsContainer.appendChild(createEmptyNotice(esT("پروژه مرتبطی یافت نشد")));
        } else {
          var projFrag = document.createDocumentFragment();
          for (var j = 0; j < projects.length; j++) {
            projFrag.appendChild(createProjectResultItem(projects[j]));
          }
          projectsContainer.appendChild(projFrag);
        }
      }

      // Render Blog Posts safely via DOM APIs
      if (postsSection && postsContainer) {
        postsContainer.textContent = "";
        if (posts.length === 0) {
          postsSection.classList.add("hidden");
        } else {
          var postFrag = document.createDocumentFragment();
          for (var b = 0; b < posts.length; b++) {
            postFrag.appendChild(createPostResultItem(posts[b]));
          }
          postsContainer.appendChild(postFrag);
          postsSection.classList.remove("hidden");
        }
      }
    }

    function executeAjaxLiveSearch(queryTerm) {
      if (resultsWrapper) resultsWrapper.classList.remove("hidden");
      if (searchSuggestions) searchSuggestions.classList.add("hidden");

      if (searchProgressBar) {
        searchProgressBar.classList.remove("hidden");
        searchProgressBar.classList.add("block");
      }
      if (noResultsEl) noResultsEl.classList.add("hidden");
      if (searchHint) {
        searchHint.classList.remove("hidden");
        searchHint.textContent = esT('در حال جستجوی زنده برای «') + queryTerm + '»...';
      }

      // Show instant shimmer skeleton placeholders
      renderSearchSkeletons();

      if (searchAbortCtrl && searchAbortCtrl.abort) {
        searchAbortCtrl.abort();
      }
      if (window.AbortController) {
        searchAbortCtrl = new AbortController();
      }

      var ajaxUrl = (window.erfanSanatData && window.erfanSanatData.ajaxUrl) ||
                    (window.es_ajax_object && window.es_ajax_object.ajax_url) ||
                    '/wp-admin/admin-ajax.php';
      var searchContainer = document.querySelector('[data-search-container="true"]');
      var searchSignal = searchAbortCtrl ? searchAbortCtrl.signal : undefined;
      function buildSearchRequest() {
        var nonce = (window.es_ajax_object && window.es_ajax_object.nonce) ||
                    (window.erfanSanatData && window.erfanSanatData.nonce) || '';
        var params = new URLSearchParams();
        params.append('action', 'es_live_search');
        params.append('term', queryTerm);
        if (nonce) params.append('nonce', nonce);
        if (searchContainer && searchContainer.getAttribute('data-search-scope')) {
          params.append('scope', searchContainer.getAttribute('data-search-scope'));
        }
        return {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
          },
          body: params.toString(),
          signal: searchSignal
        };
      }

      fetchWithNonceRetry(ajaxUrl, buildSearchRequest)
      .then(parseJsonResponse)
      .then(function (data) {
        if (data && data.success && data.data) {
          renderLiveSearchResults(data.data, queryTerm);
        } else {
          renderLiveSearchResults({ products: [], projects: [], posts: [], count: 0 }, queryTerm);
          if (data && !data.success && data.data && data.data.message && searchHint) {
            searchHint.textContent = data.data.message;
          }
        }
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        if (searchProgressBar) {
          searchProgressBar.classList.add("hidden");
          searchProgressBar.classList.remove("block");
        }
        if (searchHint) searchHint.textContent = esT('خطا در برقراری ارتباط با سرور.');
      });
    }

    if (searchInput) {
      searchInput.addEventListener("input", function () {
        var rawQuery = (this.value || "").trim();

        if (searchTimer) {
          clearTimeout(searchTimer);
          searchTimer = null;
        }

        // Must have at least 3 characters
        if (rawQuery.length < 3) {
          if (searchProgressBar) {
            searchProgressBar.classList.add("hidden");
            searchProgressBar.classList.remove("block");
          }
          if (searchAbortCtrl && searchAbortCtrl.abort) {
            searchAbortCtrl.abort();
          }
          if (resultsWrapper) {
            resultsWrapper.classList.add("hidden");
          }
          if (searchSuggestions) {
            searchSuggestions.classList.remove("hidden");
          }
          if (searchHint) {
            if (rawQuery.length === 0) {
              searchHint.classList.add("hidden");
            } else {
              searchHint.classList.remove("hidden");
              searchHint.textContent = esT('حداقل ۳ حرف بنویسید (در حال حاضر ') + toFa(rawQuery.length) + esT(' حرف)...');
            }
          }
          if (noResultsEl) noResultsEl.classList.add("hidden");
          if (productsContainer) {
            productsContainer.innerHTML = '';
          }
          if (projectsContainer) {
            projectsContainer.innerHTML = '';
          }
          return;
        }

        if (resultsWrapper) {
          resultsWrapper.classList.remove("hidden");
        }
        if (searchSuggestions) {
          searchSuggestions.classList.add("hidden");
        }

        if (searchHint) {
          searchHint.classList.remove("hidden");
          searchHint.textContent = esT('در حال تایپ... (جستجو پس از ۵۰۰ میلی‌ثانیه توقف)');
        }

        // Debounce: Wait 500ms of user inactivity before triggering AJAX search
        searchTimer = setTimeout(function () {
          executeAjaxLiveSearch(rawQuery);
        }, 500);
      });
    }
  }

  /* ───────────────────────────────────────────────
     15. Complete Purchase Journey (PDP, Cart & Checkout)
     ─────────────────────────────────────────────── */
  function initPurchaseJourney() {
    var ajaxUrl = (window.erfanSanatData && window.erfanSanatData.ajaxUrl) ||
                  (window.es_ajax_object && window.es_ajax_object.ajax_url) ||
                  "/wp-admin/admin-ajax.php";
    function currentNonce() {
      return (window.erfanSanatData && window.erfanSanatData.nonce) ||
             (window.es_ajax_object && window.es_ajax_object.nonce) || "";
    }

    var refreshFragmentsTimer = null;
    var isFetchingFragments = false;
    var suppressCartEventRefreshUntil = 0;

    function syncHeaderCartVisibility() {
      var autoHideBtns = document.querySelectorAll('[data-cart-modal-open="true"][data-hide-when-empty="true"]');
      if (!autoHideBtns.length) return;
      var badge = document.querySelector('[data-header-cart-badge="true"]');
      var count = 0;
      if (badge) {
        var rawAttr = badge.getAttribute("data-cart-count");
        if (rawAttr !== null && rawAttr !== "") {
          count = parseInt(rawAttr, 10) || 0;
        } else {
          var rawTxt = (badge.textContent || "").replace(/[۰-۹]/g, function (d) {
            return String("۰۱۲۳۴۵۶۷۸۹".indexOf(d));
          }).replace(/[٠-٩]/g, function (d) {
            return String("٠١٢٣٤٥٦٧٨٩".indexOf(d));
          }).replace(/[^0-9]/g, "");
          count = parseInt(rawTxt, 10) || 0;
        }
      }
      for (var hb = 0; hb < autoHideBtns.length; hb++) {
        if (count > 0) {
          autoHideBtns[hb].classList.remove("hidden");
          autoHideBtns[hb].classList.add("inline-flex");
        } else {
          autoHideBtns[hb].classList.add("hidden");
          autoHideBtns[hb].classList.remove("inline-flex");
        }
      }
    }

    function syncPageAfterModalMutation() {
      if (!window.jQuery) return;
      if (document.body && document.body.classList.contains("woocommerce-cart")) {
        suppressCartEventRefreshUntil = Date.now() + 1500;
        window.jQuery(document.body).trigger("wc_update_cart");
      } else if (document.body && document.body.classList.contains("woocommerce-checkout")) {
        window.jQuery(document.body).trigger("update_checkout");
      }
      window.jQuery(document.body).trigger("wc_fragment_refresh");
    }

    function applyCartFragments(fragments) {
      if (!fragments || typeof fragments !== "object") return;
      for (var selector in fragments) {
        if (!Object.prototype.hasOwnProperty.call(fragments, selector)) continue;
        var html = fragments[selector];
        if (typeof html !== "string") continue;
        var targets = document.querySelectorAll(selector);
        for (var t = 0; t < targets.length; t++) {
          var el = targets[t];
          var temp = document.createElement("div");
          temp.innerHTML = html;
          if (temp.children.length > 0) {
            var frag = document.createDocumentFragment();
            while (temp.firstChild) {
              frag.appendChild(temp.firstChild);
            }
            el.replaceWith(frag);
          }
        }
      }
      bindCartModalRowEvents();
      syncHeaderCartVisibility();
    }

    function setCartModalError(message) {
      var modal = document.querySelector('[data-cart-modal="true"]');
      if (!modal) return;
      var itemsList = modal.querySelector('[data-cart-modal-items-list="true"]');
      if (!itemsList || !itemsList.parentNode) return;
      var alertEl = modal.querySelector('[data-cart-modal-error="true"]');
      if (!message) {
        if (alertEl) alertEl.classList.add("hidden");
        return;
      }
      if (!alertEl) {
        alertEl = document.createElement("div");
        alertEl.setAttribute("data-cart-modal-error", "true");
        alertEl.setAttribute("role", "alert");
        alertEl.className = "rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700";
        itemsList.parentNode.insertBefore(alertEl, itemsList);
      }
      alertEl.textContent = message;
      alertEl.classList.remove("hidden");
    }

    function updateCartItemQuantity(cartItemKey, newQty, row) {
      if (!cartItemKey) return;
      setCartModalError("");
      if (row) row.classList.add("opacity-50", "pointer-events-none");

      fetchWithNonceRetry(ajaxUrl, function () {
        var formData = new FormData();
        formData.append("action", "es_update_cart_quantity");
        formData.append("cart_item_key", cartItemKey);
        formData.append("quantity", String(newQty));
        if (currentNonce()) formData.append("nonce", currentNonce());
        return { method: "POST", body: formData, credentials: "same-origin" };
      })
        .then(parseJsonResponse)
        .then(function (data) {
          if (data && data.success && data.data && data.data.fragments) {
            applyCartFragments(data.data.fragments);
            syncPageAfterModalMutation();
          } else if (data && !data.success) {
            if (data.data && data.data.fragments) {
              applyCartFragments(data.data.fragments);
            }
            if (data.data && data.data.message) {
              setCartModalError(data.data.message);
            }
          }
        })
        .catch(function (err) {
          console.error("Cart quantity update error:", err);
          setCartModalError(esT("خطا در به‌روزرسانی تعداد محصول. لطفاً دوباره تلاش کنید."));
        })
        .finally(function () {
          if (row) row.classList.remove("opacity-50", "pointer-events-none");
        });
    }

    function removeCartItem(cartItemKey, row) {
      if (!cartItemKey) return;
      setCartModalError("");
      if (row) row.classList.add("opacity-50", "pointer-events-none");

      fetchWithNonceRetry(ajaxUrl, function () {
        var formData = new FormData();
        formData.append("action", "es_remove_cart_item");
        formData.append("cart_item_key", cartItemKey);
        if (currentNonce()) formData.append("nonce", currentNonce());
        return { method: "POST", body: formData, credentials: "same-origin" };
      })
        .then(parseJsonResponse)
        .then(function (data) {
          if (data && data.success && data.data && data.data.fragments) {
            applyCartFragments(data.data.fragments);
            syncPageAfterModalMutation();
          } else if (data && !data.success) {
            if (data.data && data.data.fragments) {
              applyCartFragments(data.data.fragments);
            }
            setCartModalError(
              (data.data && data.data.message) || esT("خطا در حذف محصول از سبد خرید.")
            );
          }
        })
        .catch(function (err) {
          console.error("Cart item remove error:", err);
          setCartModalError(esT("خطا در حذف محصول از سبد خرید. لطفاً دوباره تلاش کنید."));
        })
        .finally(function () {
          if (row) row.classList.remove("opacity-50", "pointer-events-none");
        });
    }

    function fetchRefreshedFragments() {
      if (isFetchingFragments) return;
      isFetchingFragments = true;
      var formData = new FormData();
      formData.append("action", "es_get_cart_fragments");
      if (currentNonce()) formData.append("nonce", currentNonce());

      fetch(ajaxUrl, {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      })
        .then(parseJsonResponse)
        .then(function (data) {
          if (data && data.success && data.data) applyAjaxNonces(data.data.nonces);
          if (data && data.success && data.data && data.data.fragments) {
            applyCartFragments(data.data.fragments);
          }
        })
        .catch(function () {})
        .finally(function () {
          isFetchingFragments = false;
        });
    }

    function scheduleRefreshedFragments() {
      if (refreshFragmentsTimer) clearTimeout(refreshFragmentsTimer);
      refreshFragmentsTimer = setTimeout(function () {
        refreshFragmentsTimer = null;
        fetchRefreshedFragments();
      }, 80);
    }

    // 15.0 Interactive Cart Modal (Open/Close, Focus Trap)
    var cartModal = document.querySelector('[data-cart-modal="true"]');
    var cartOpenBtns = document.querySelectorAll('[data-cart-modal-open="true"]');
    var cartCloseBtns = document.querySelectorAll(
      '[data-cart-modal-close="true"], [data-cart-modal-backdrop="true"]'
    );

    function openCartModal() {
      if (!cartModal) return;
      cartModal.classList.remove("hidden");
      cartModal.classList.add("flex");
      cartModal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
      enableModalFocusTrap(cartModal, { initialFocus: '[data-cart-modal-close="true"]' });
    }

    function closeCartModal() {
      if (!cartModal) return;
      cartModal.classList.add("hidden");
      cartModal.classList.remove("flex");
      cartModal.setAttribute("aria-hidden", "true");
      unlockBodyScrollIfNoneOpen();
      disableModalFocusTrap(cartModal);
    }

    for (var co = 0; co < cartOpenBtns.length; co++) {
      cartOpenBtns[co].addEventListener("click", function (e) {
        e.preventDefault();
        if (typeof closeMobileDrawer === "function") {
          closeMobileDrawer();
        }
        openCartModal();
      });
    }
    for (var cc = 0; cc < cartCloseBtns.length; cc++) {
      cartCloseBtns[cc].addEventListener("click", closeCartModal);
    }
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && cartModal && !cartModal.classList.contains("hidden")) {
        closeCartModal();
      }
    });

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
      unlockBodyScrollIfNoneOpen();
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
        if (typeof closeMobileDrawer === "function") {
          closeMobileDrawer();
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

    function bindCartModalRowEvents() {
      if (!cartModal) return;
      var modalRows = cartModal.querySelectorAll("[data-cart-modal-row]");

      for (var mr = 0; mr < modalRows.length; mr++) {
        (function (row) {
          var itemKey = row.getAttribute("data-cart-item-key") || row.getAttribute("data-cart-modal-row") || "";
          var decBtn = row.querySelector('[data-cart-modal-dec]');
          var incBtn = row.querySelector('[data-cart-modal-inc]');
          var remBtn = row.querySelector('[data-cart-modal-remove]');

          if (decBtn && !decBtn.dataset.bound) {
            decBtn.dataset.bound = "true";
            decBtn.addEventListener("click", function (e) {
              e.preventDefault();
              var cur = parseInt(row.getAttribute("data-current-qty") || "1", 10);
              var nextQty = Math.max(0, cur - 1);
              updateCartItemQuantity(itemKey, nextQty, row);
            });
          }
          if (incBtn && !incBtn.dataset.bound) {
            incBtn.dataset.bound = "true";
            incBtn.addEventListener("click", function (e) {
              e.preventDefault();
              var cur = parseInt(row.getAttribute("data-current-qty") || "1", 10);
              var nextQty = cur + 1;
              updateCartItemQuantity(itemKey, nextQty, row);
            });
          }
          if (remBtn && !remBtn.dataset.bound) {
            remBtn.dataset.bound = "true";
            remBtn.addEventListener("click", function (e) {
              e.preventDefault();
              removeCartItem(itemKey, row);
            });
          }
        })(modalRows[mr]);
      }
    }

    bindCartModalRowEvents();
    syncHeaderCartVisibility();

    // Hook into WooCommerce cart jQuery events (loop-free bidirectional sync)
    if (window.jQuery) {
      window.jQuery(document.body).on("added_to_cart removed_from_cart", function (_e, fragments) {
        if (fragments) {
          applyCartFragments(fragments);
        } else {
          scheduleRefreshedFragments();
        }
      });
      window.jQuery(document.body).on("wc_fragments_refreshed wc_fragments_loaded", function (_e, fragments) {
        if (fragments) {
          applyCartFragments(fragments);
        } else {
          bindCartModalRowEvents();
          syncHeaderCartVisibility();
        }
      });
      window.jQuery(document.body).on("updated_wc_div updated_cart_totals wc_cart_emptied", function () {
        if (Date.now() < suppressCartEventRefreshUntil) {
          return;
        }
        scheduleRefreshedFragments();
      });
    }

    // 15d. User Account Dashboard ([data-account-dashboard="true"])
    var accountDash = document.querySelector('[data-account-dashboard="true"]');
    if (accountDash) {
      var tabBtns = accountDash.querySelectorAll("[data-account-tab-btn]");
      var jumpBtns = accountDash.querySelectorAll("[data-account-jump-tab]");
      var tabPanels = accountDash.querySelectorAll("[data-account-panel]");

      function activateDashboardTab(targetTab) {
        var hasMatchingPanel = false;
        for (var chk = 0; chk < tabPanels.length; chk++) {
          if (tabPanels[chk].getAttribute("data-account-panel") === targetTab) {
            hasMatchingPanel = true;
            break;
          }
        }
        if (!hasMatchingPanel) return;

        for (var i = 0; i < tabBtns.length; i++) {
          var bTab = tabBtns[i].getAttribute("data-account-tab-btn");
          var isAct = bTab === targetTab;
          var iconSvg = tabBtns[i].querySelector("svg");
          var badgeEl = tabBtns[i].querySelector('[data-account-tab-badge="true"]');
          if (isAct) {
            tabBtns[i].classList.add("is-active", "bg-emerald-700", "text-white", "shadow-xs");
            tabBtns[i].classList.remove(
              "bg-slate-50/70",
              "lg:bg-transparent",
              "text-slate-600",
              "text-slate-700",
              "hover:bg-slate-50",
              "hover:text-emerald-800"
            );
            if (iconSvg) {
              iconSvg.classList.add("text-white");
              iconSvg.classList.remove("text-slate-400", "text-emerald-700");
            }
            if (badgeEl) {
              badgeEl.classList.add("text-white/90");
              badgeEl.classList.remove("text-slate-400");
            }
          } else {
            tabBtns[i].classList.remove("is-active", "bg-emerald-700", "text-white", "shadow-xs");
            tabBtns[i].classList.add(
              "bg-slate-50/70",
              "lg:bg-transparent",
              "text-slate-600",
              "hover:bg-slate-50",
              "hover:text-emerald-800"
            );
            if (iconSvg) {
              iconSvg.classList.remove("text-white");
              iconSvg.classList.add("text-slate-400");
            }
            if (badgeEl) {
              badgeEl.classList.remove("text-white/90");
              badgeEl.classList.add("text-slate-400");
            }
          }
        }
        for (var p = 0; p < tabPanels.length; p++) {
          var pKey = tabPanels[p].getAttribute("data-account-panel");
          if (pKey === targetTab) {
            tabPanels[p].classList.remove("hidden");
            tabPanels[p].classList.add("block");
          } else {
            tabPanels[p].classList.add("hidden");
            tabPanels[p].classList.remove("block");
          }
        }
      }

      for (var tb = 0; tb < tabBtns.length; tb++) {
        tabBtns[tb].addEventListener("click", function () {
          var target = this.getAttribute("data-account-tab-btn") || "overview";
          activateDashboardTab(target);
          if (window.history && window.history.replaceState) {
            try {
              var nextUrl = new URL(window.location.href);
              if (target === "overview") {
                nextUrl.searchParams.delete("tab");
              } else {
                nextUrl.searchParams.set("tab", target);
              }
              window.history.replaceState({}, "", nextUrl.toString());
            } catch (err) {}
          }
        });
      }

      for (var jb = 0; jb < jumpBtns.length; jb++) {
        jumpBtns[jb].addEventListener("click", function () {
          var target = this.getAttribute("data-account-jump-tab") || "overview";
          activateDashboardTab(target);
          if (window.history && window.history.replaceState) {
            try {
              var nextUrl = new URL(window.location.href);
              if (target === "overview") {
                nextUrl.searchParams.delete("tab");
              } else {
                nextUrl.searchParams.set("tab", target);
              }
              window.history.replaceState({}, "", nextUrl.toString());
            } catch (err) {}
          }
          window.scrollTo({ top: 0, behavior: "smooth" });
        });
      }

      var inqFilterBtns = accountDash.querySelectorAll("[data-inq-filter]");
      var inqCards      = accountDash.querySelectorAll("[data-inq-card-bucket]");
      if (inqFilterBtns.length && inqCards.length) {
        for (var fb = 0; fb < inqFilterBtns.length; fb++) {
          inqFilterBtns[fb].addEventListener("click", function () {
            var bucket = this.getAttribute("data-inq-filter") || "all";
            for (var x = 0; x < inqFilterBtns.length; x++) {
              var isSel = inqFilterBtns[x] === this;
              inqFilterBtns[x].classList.toggle("bg-emerald-700", isSel);
              inqFilterBtns[x].classList.toggle("text-white", isSel);
              inqFilterBtns[x].classList.toggle("border", !isSel);
              inqFilterBtns[x].classList.toggle("border-slate-200", !isSel);
              inqFilterBtns[x].classList.toggle("bg-slate-50", !isSel);
              inqFilterBtns[x].classList.toggle("text-slate-600", !isSel);
            }
            for (var c = 0; c < inqCards.length; c++) {
              var cardBucket = inqCards[c].getAttribute("data-inq-card-bucket") || "pending";
              var showCard = (bucket === "all" || cardBucket === bucket);
              inqCards[c].style.display = showCard ? "" : "none";
            }
          });
        }
      }

      var initialDashTab = "";
      try {
        initialDashTab = new URLSearchParams(window.location.search || "").get("tab") || "";
      } catch (err) {}
      if (initialDashTab === "overview" || initialDashTab === "inquiries" || initialDashTab === "warranty") {
        activateDashboardTab(initialDashTab);
      }
    }

    // LiteSpeed / Full-Page Cache compatibility: if a shopper already has items in cart
    // (WooCommerce sets `woocommerce_items_in_cart=1`), refresh header cart badge & modal
    // in the background once so cached HTML never shows a stale `0`. Normal guests fire 0 AJAX calls.
    var hasCartBadge = Boolean(document.querySelector('[data-header-cart-badge="true"]'));
    var isTransactionalBody = document.body && (
      document.body.classList.contains("woocommerce-cart") ||
      document.body.classList.contains("woocommerce-checkout")
    );
    if (hasCartBadge && !isTransactionalBody && typeof document.cookie === "string" && document.cookie.indexOf("woocommerce_items_in_cart=1") !== -1) {
      fetchRefreshedFragments();
    }
  }

  /* ───────────────────────────────────────────────
     16. Hero Multi-Project Showcase, Background Cross-Fade & Video Modal
     ─────────────────────────────────────────────── */
  function initHeroVideo() {
    var heroSection = document.querySelector('[data-hero-section="true"]');
    var bgSlides = heroSection
      ? heroSection.querySelectorAll("[data-hero-bg-slide]")
      : [];
    var cardSlides = heroSection
      ? heroSection.querySelectorAll("[data-hero-card-slide]")
      : [];
    var slideBtns = heroSection
      ? heroSection.querySelectorAll("[data-hero-slide-btn]")
      : [];
    var prevBtn = heroSection
      ? heroSection.querySelector('[data-hero-prev="true"]')
      : null;
    var nextBtn = heroSection
      ? heroSection.querySelector('[data-hero-next="true"]')
      : null;
    var titleEl = heroSection
      ? heroSection.querySelector('[data-hero-project-title="true"]')
      : null;
    var provinceEl = heroSection
      ? heroSection.querySelector('[data-hero-project-province="true"]')
      : null;

    var modal = document.querySelector('[data-hero-video-modal="true"]');
    var modalVideo = document.querySelector('[data-hero-modal-video="true"]');
    var openBtns = document.querySelectorAll('[data-hero-modal-open="true"]');
    var closeBtns = document.querySelectorAll(
      '[data-hero-modal-close="true"], [data-hero-modal-backdrop="true"]'
    );

    var activeIdx = 0;
    var totalSlides = bgSlides.length;

    function setHeroSlide(nextIdx) {
      if (!totalSlides) return;
      activeIdx = (nextIdx + totalSlides) % totalSlides;

      for (var i = 0; i < bgSlides.length; i++) {
        var bgEl = bgSlides[i];
        if (i === activeIdx) {
          bgEl.classList.remove("opacity-0", "scale-105");
          bgEl.classList.add("opacity-100", "scale-100");
          if (titleEl) {
            titleEl.textContent = bgEl.getAttribute("data-project-title") || "";
          }
          if (provinceEl) {
            provinceEl.textContent = bgEl.getAttribute("data-project-province") || "";
          }
        } else {
          bgEl.classList.remove("opacity-100", "scale-100");
          bgEl.classList.add("opacity-0", "scale-105");
        }
      }

      for (var j = 0; j < cardSlides.length; j++) {
        if (j === activeIdx) {
          cardSlides[j].classList.remove("opacity-0", "scale-105");
          cardSlides[j].classList.add("opacity-90", "scale-100");
        } else {
          cardSlides[j].classList.remove("opacity-90", "scale-100");
          cardSlides[j].classList.add("opacity-0", "scale-105");
        }
      }

      for (var k = 0; k < slideBtns.length; k++) {
        if (k === activeIdx) {
          slideBtns[k].classList.remove("w-2", "bg-slate-300");
          slideBtns[k].classList.add("w-5", "bg-emerald-600");
        } else {
          slideBtns[k].classList.remove("w-5", "bg-emerald-600");
          slideBtns[k].classList.add("w-2", "bg-slate-300");
        }
      }
    }

    if (totalSlides > 0) {
      if (prevBtn) {
        prevBtn.addEventListener("click", function () {
          setHeroSlide(activeIdx - 1);
        });
      }
      if (nextBtn) {
        nextBtn.addEventListener("click", function () {
          setHeroSlide(activeIdx + 1);
        });
      }
      for (var s = 0; s < slideBtns.length; s++) {
        (function (idx) {
          slideBtns[idx].addEventListener("click", function () {
            setHeroSlide(idx);
          });
        })(s);
      }
      if (!prefersReducedMotion()) {
        var heroTimer = null;
        var startHeroAuto = function () {
          if (heroTimer || document.hidden) return;
          heroTimer = window.setInterval(function () {
            if (document.hidden) return;
            if (modal && !modal.classList.contains("hidden")) return;
            setHeroSlide(activeIdx + 1);
          }, 12000);
        };
        var stopHeroAuto = function () {
          if (heroTimer) {
            clearInterval(heroTimer);
            heroTimer = null;
          }
        };
        document.addEventListener("visibilitychange", function () {
          if (document.hidden) {
            stopHeroAuto();
          } else {
            startHeroAuto();
          }
        });
        startHeroAuto();
      }
    }

    function openVideoModal() {
      if (!modal) return;
      modal.classList.remove("hidden");
      modal.classList.add("flex");
      modal.setAttribute("aria-hidden", "false");
      if (modalVideo) {
        modalVideo.play().catch(function () {});
      }
    }

    function closeVideoModal() {
      if (!modal) return;
      if (modalVideo) {
        modalVideo.pause();
      }
      modal.classList.add("hidden");
      modal.classList.remove("flex");
      modal.setAttribute("aria-hidden", "true");
    }

    for (var m = 0; m < openBtns.length; m++) {
      openBtns[m].addEventListener("click", openVideoModal);
    }
    for (var c = 0; c < closeBtns.length; c++) {
      closeBtns[c].addEventListener("click", closeVideoModal);
    }
  }

  function initHomeHeroVariants() {
    /* Home 1: Backdrop Scene Switcher & Inline Video Player */
    var h1Btns = document.querySelectorAll("[data-home1-scene-btn]");
    var h1Imgs = document.querySelectorAll("[data-home1-scene-img]");
    var h1Video = document.querySelector('[data-home1-inline-video="true"]');
    var h1PlayBtn = document.querySelector('[data-home1-play-trigger="true"]');
    var h1CloseBtn = document.querySelector('[data-home1-video-close="true"]');
    var h1MuteBtn = document.querySelector('[data-home1-video-mute="true"]');
    var h1Controls = document.querySelector('[data-home1-video-controls="true"]');
    var h1Atmosphere = document.querySelector('[data-home1-atmosphere="true"]');
    var h1Overlays = document.querySelectorAll('[data-home1-overlay-item="true"]');
    var h1BottomTab = document.querySelector('[data-home1-bottom-tab="true"]');
    var h1BottomFillets = document.querySelectorAll('[data-home1-bottom-fillet="true"]');
    var h1CategoriesGrid = document.querySelector('[data-home1-categories-grid="true"]');
    var h1TitleEl = document.querySelector('[data-home1-scene-title="true"]');
    var h1CtaEl = document.querySelector('[data-home1-scene-cta="true"]');
    var h1LinkEl = document.querySelector('[data-home1-scene-link="true"]');

    var h1ActiveScene = "0";
    var h1IsFullVideo = false;
    var h1ActiveVideoUrl = h1Video ? (h1Video.getAttribute("data-default-video") || h1Video.getAttribute("src") || "") : "";
    var h1CloseFadeTimer = null;

    function isH1ReducedMotion() {
      return Boolean(
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
      );
    }

    function clearH1CloseFadeTimer() {
      if (h1CloseFadeTimer) {
        clearTimeout(h1CloseFadeTimer);
        h1CloseFadeTimer = null;
      }
    }

    function isSlowOrSaveData() {
      var conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
      return Boolean(conn && (conn.saveData || conn.effectiveType === "slow-2g" || conn.effectiveType === "2g"));
    }

    function warmHeroVideo(url, preloadMode, forceLoad) {
      if (!h1Video || !url) return;
      if (!forceLoad && isSlowOrSaveData()) return;
      var curPreload = h1Video.getAttribute("preload") || "none";
      if (preloadMode === "auto" && curPreload !== "auto") {
        h1Video.setAttribute("preload", "auto");
      } else if (preloadMode === "metadata" && (!curPreload || curPreload === "none")) {
        h1Video.setAttribute("preload", "metadata");
      }
      if (h1Video.getAttribute("src") !== url) {
        h1Video.setAttribute("src", url);
        h1Video.load();
      }
    }

    if (h1Video) {
      h1Video.playbackRate = 1.0;
      // Warm metadata silently after load/idle (no autoplay) so clicking Play starts instantaneously while the cover image stays visible.
      var h1DefaultVidUrl = h1Video.getAttribute("data-default-video") || "";
      if (h1DefaultVidUrl && !h1Video.getAttribute("src")) {
        var hydrateDefaultHeroVideo = function () {
          if (!h1Video || h1Video.getAttribute("src") || h1ActiveScene !== "0" || h1IsFullVideo) return;
          warmHeroVideo(h1DefaultVidUrl, "metadata", false);
        };
        var scheduleHeroVideo = function () {
          if (typeof window.requestIdleCallback === "function") {
            window.requestIdleCallback(hydrateDefaultHeroVideo, { timeout: 1500 });
          } else {
            window.setTimeout(hydrateDefaultHeroVideo, 200);
          }
        };
        if (document.readyState === "complete") {
          scheduleHeroVideo();
        } else {
          window.addEventListener("load", scheduleHeroVideo, { once: true });
        }
      }
    }

    if (h1PlayBtn) {
      var prebufferOnIntent = function () {
        warmHeroVideo(h1ActiveVideoUrl, "auto", false);
      };
      h1PlayBtn.addEventListener("pointerenter", prebufferOnIntent, { passive: true });
      h1PlayBtn.addEventListener("focus", prebufferOnIntent, { passive: true });
      h1PlayBtn.addEventListener("touchstart", prebufferOnIntent, { passive: true });
    }

    (function initHeroGlassNotchClip() {
      var glassBg = document.querySelector(".ese-hero-glass-notch__bg");
      var glassNotch = glassBg ? glassBg.closest(".ese-hero-glass-notch") : null;
      var glassRim = glassNotch ? glassNotch.querySelector(".ese-hero-glass-notch__rim") : null;
      var filletLeft = glassNotch ? glassNotch.querySelector(".ese-hero-glass-fillet--left") : null;
      if (!glassBg || !glassNotch || !glassRim || typeof CSS === "undefined" || !CSS.supports || !CSS.supports("clip-path", 'path("M0 0")')) {
        return;
      }

      function updateGlassClip() {
        var bgCs = window.getComputedStyle(glassBg);
        var notchCs = window.getComputedStyle(glassNotch);
        var rimCs = window.getComputedStyle(glassRim);
        var wBg = parseFloat(bgCs.width);
        var hBg = parseFloat(bgCs.height);
        var wNotch = parseFloat(notchCs.width);
        var hNotch = parseFloat(notchCs.height);
        var f = filletLeft ? parseFloat(window.getComputedStyle(filletLeft).width) : 36;
        if (!isFinite(wBg) || !isFinite(hBg) || !isFinite(wNotch) || !isFinite(hNotch) || !isFinite(f) || wBg <= f + 4 || hBg <= f + 4) {
          return;
        }
        var bleedTop = Math.max(0, -(parseFloat(bgCs.top) || 0));
        var bleedRight = Math.max(0, -(parseFloat(bgCs.right) || 0));
        var w = wBg - f - bleedRight;
        var h = bleedTop + hNotch;
        var bl = parseFloat(rimCs.borderBottomLeftRadius) || 0;
        bl = Math.max(0, Math.min(bl, w * 0.48, (h - bleedTop) * 0.48));

        var k = 0.5522847498;
        var kf = k * f;
        var kb = k * bl;

        var edgeParts = [
          "M 0 " + bleedTop.toFixed(2),
          "C " + kf.toFixed(2) + " " + bleedTop.toFixed(2) + " " + f.toFixed(2) + " " + (bleedTop + f - kf).toFixed(2) + " " + f.toFixed(2) + " " + (bleedTop + f).toFixed(2),
          "L " + f.toFixed(2) + " " + (h - bl).toFixed(2),
          "C " + f.toFixed(2) + " " + (h - bl + kb).toFixed(2) + " " + (f + bl - kb).toFixed(2) + " " + h.toFixed(2) + " " + (f + bl).toFixed(2) + " " + h.toFixed(2),
          "L " + w.toFixed(2) + " " + h.toFixed(2),
          "C " + (w + kf).toFixed(2) + " " + h.toFixed(2) + " " + (w + f).toFixed(2) + " " + (h + f - kf).toFixed(2) + " " + (w + f).toFixed(2) + " " + hBg.toFixed(2)
        ];

        var d = [
          "M 0 0",
          "L 0 " + bleedTop.toFixed(2),
          edgeParts[1],
          edgeParts[2],
          edgeParts[3],
          edgeParts[4],
          edgeParts[5],
          "L " + wBg.toFixed(2) + " " + hBg.toFixed(2),
          "L " + wBg.toFixed(2) + " 0",
          "Z"
        ].join(" ");

        glassBg.style.clipPath = 'path("' + d + '")';
        glassBg.classList.add("is-vector-clipped");

        var liquidSvg = glassNotch.querySelector(".ese-hero-liquid-svg");
        if (liquidSvg) {
          var edgeD = edgeParts.join(" ");
          liquidSvg.setAttribute("viewBox", "0 0 " + wBg.toFixed(2) + " " + hBg.toFixed(2));
          liquidSvg.setAttribute("width", wBg.toFixed(2));
          liquidSvg.setAttribute("height", hBg.toFixed(2));
          var liquidPaths = liquidSvg.querySelectorAll('[data-hero-liquid-edge="true"]');
          for (var lp = 0; lp < liquidPaths.length; lp++) {
            liquidPaths[lp].setAttribute("d", edgeD);
          }
        }
      }

      var glassResizeRaf = 0;
      var scheduleGlassClip = function () {
        if (glassResizeRaf) return;
        glassResizeRaf = window.requestAnimationFrame(function () {
          glassResizeRaf = 0;
          updateGlassClip();
        });
      };
      updateGlassClip();
      if (window.ResizeObserver) {
        var ro = new ResizeObserver(scheduleGlassClip);
        ro.observe(glassNotch);
      }
      window.addEventListener("resize", scheduleGlassClip, { passive: true });
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(scheduleGlassClip).catch(function () {});
      }
    })();

    var onH1LedVisibilityChange = null;

    (function initHeroEseLedMatrix() {
      var ledRoot = document.querySelector('[data-hero-ese-led="true"]');
      if (ledRoot && ledRoot.getAttribute("data-hero-ese-variant") === "logo") {
        return;
      }
      var canvas = ledRoot ? ledRoot.querySelector(".ese-hero-ese__canvas") : null;
      if (!ledRoot || !canvas || typeof canvas.getContext !== "function") {
        return;
      }
      var ctx = canvas.getContext("2d");
      if (!ctx) {
        return;
      }

      var GRID_COLS = 33;
      var GRID_ROWS = 14;
      var PAD = 14;
      var MODE_COUNT = 9;
      var MODE_MS = 3200;
      var BLEND_MS = 350;

      var E_MAP = [
        "#########",
        "#########",
        "##.......",
        "##.......",
        "##.......",
        "##.......",
        "#######..",
        "#######..",
        "##.......",
        "##.......",
        "##.......",
        "##.......",
        "#########",
        "#########"
      ];

      var S_MAP = [
        ".#######.",
        "#########",
        "##.....##",
        "##.......",
        "##.......",
        "###......",
        ".######..",
        "..######.",
        "......###",
        ".......##",
        ".......##",
        "##.....##",
        "#########",
        ".#######."
      ];

      function sortStrokeOrder(list, isS) {
        var out = [];
        function pushFiltered(pred, cmp) {
          var part = [];
          for (var i = 0; i < list.length; i++) {
            if (pred(list[i])) part.push(list[i]);
          }
          part.sort(cmp);
          for (var j = 0; j < part.length; j++) out.push(part[j]);
        }

        if (!isS) {
          pushFiltered(
            function (p) { return p.ly <= 1 && p.lx >= 2; },
            function (a, b) { return (b.lx - a.lx) || (a.ly - b.ly); }
          );
          pushFiltered(
            function (p) { return p.ly <= 5 && p.lx <= 1; },
            function (a, b) { return (a.ly - b.ly) || (a.lx - b.lx); }
          );
          pushFiltered(
            function (p) { return p.ly === 6 && p.lx >= 2; },
            function (a, b) { return a.lx - b.lx; }
          );
          pushFiltered(
            function (p) { return p.ly === 7 && p.lx >= 2; },
            function (a, b) { return b.lx - a.lx; }
          );
          pushFiltered(
            function (p) { return p.ly >= 6 && p.lx <= 1; },
            function (a, b) { return (a.ly - b.ly) || (a.lx - b.lx); }
          );
          pushFiltered(
            function (p) { return p.ly >= 12 && p.lx >= 2; },
            function (a, b) { return (a.lx - b.lx) || (a.ly - b.ly); }
          );
        } else {
          pushFiltered(
            function (p) { return p.ly === 2 && p.lx >= 7; },
            function (a, b) { return b.lx - a.lx; }
          );
          pushFiltered(
            function (p) { return p.ly <= 1; },
            function (a, b) { return (b.lx - a.lx) || (a.ly - b.ly); }
          );
          pushFiltered(
            function (p) { return p.ly >= 2 && p.ly <= 5 && p.lx < 7; },
            function (a, b) { return (a.ly - b.ly) || (a.lx - b.lx); }
          );
          pushFiltered(
            function (p) { return p.ly === 6 || p.ly === 7; },
            function (a, b) { return (a.lx - b.lx) || (a.ly - b.ly); }
          );
          pushFiltered(
            function (p) { return p.ly >= 8 && p.ly <= 11 && p.lx >= 5; },
            function (a, b) { return (a.ly - b.ly) || (b.lx - a.lx); }
          );
          pushFiltered(
            function (p) { return p.ly >= 12; },
            function (a, b) { return (b.lx - a.lx) || (b.ly - a.ly); }
          );
          pushFiltered(
            function (p) { return p.ly === 11 && p.lx <= 1; },
            function (a, b) { return b.lx - a.lx; }
          );
        }
        return out;
      }

      var pixels = [];
      var letterConfigs = [
        { map: E_MAP, xOff: 0, isS: false },
        { map: S_MAP, xOff: 12, isS: true },
        { map: E_MAP, xOff: 24, isS: false }
      ];
      var maxDist = Math.hypot(16, 6.5);
      var chainIdx = 0;

      for (var lc = 0; lc < letterConfigs.length; lc++) {
        var cfg = letterConfigs[lc];
        var rawLetter = [];
        for (var ry = 0; ry < cfg.map.length; ry++) {
          var rowStr = cfg.map[ry];
          for (var rx = 0; rx < rowStr.length; rx++) {
            if (rowStr.charAt(rx) !== "#") continue;
            var gx = cfg.xOff + rx;
            var gy = ry;
            rawLetter.push({
              letter: lc,
              lx: rx,
              ly: ry,
              gx: gx,
              gy: gy,
              nx: gx / (GRID_COLS - 1),
              ny: gy / (GRID_ROWS - 1),
              dist: Math.hypot(gx - 16, gy - 6.5) / maxDist,
              letterSeq: 0,
              letterTotal: 0,
              chainSeq: 0,
              seed: ((gx * 73 + gy * 151 + 19) % 97) / 97,
              px: 0,
              py: 0
            });
          }
        }
        var ordered = sortStrokeOrder(rawLetter, cfg.isS);
        var lTotal = ordered.length;
        for (var oi = 0; oi < lTotal; oi++) {
          ordered[oi].letterSeq = oi;
          ordered[oi].letterTotal = lTotal;
          ordered[oi].chainSeq = chainIdx++;
          pixels.push(ordered[oi]);
        }
      }

      var totalPixels = pixels.length;

      function clamp01(v) {
        return v < 0 ? 0 : (v > 1 ? 1 : v);
      }

      function hslToRgb(h, s, l) {
        h = ((h % 1) + 1) % 1;
        var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
        var p = 2 * l - q;
        function hue2rgb(t) {
          if (t < 0) t += 1;
          if (t > 1) t -= 1;
          if (t < 1 / 6) return p + (q - p) * 6 * t;
          if (t < 1 / 2) return q;
          if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;
          return p;
        }
        return [
          Math.round(hue2rgb(h + 1 / 3) * 255),
          Math.round(hue2rgb(h) * 255),
          Math.round(hue2rgb(h - 1 / 3) * 255)
        ];
      }

      function evalMode(mode, p, u, out) {
        var r = 16, g = 185, b = 129, a = 0;
        var i;

        if (mode === 0) {
          // Horizontal bi-directional emerald wave scan
          var scanPos = u < 0.5 ? (u * 2) : (2 - u * 2);
          var dScan = Math.abs(p.nx - scanPos);
          var core = Math.exp(-(dScan * dScan) / 0.011);
          a = core > 0.08 ? core : 0;
          r = Math.round(16 + 151 * core);
          g = Math.round(185 + 65 * core);
          b = Math.round(129 + 91 * core);
        } else if (mode === 1) {
          // Wiring-path dual comet chase (emerald + cyan)
          var lt = p.letterTotal || 66;
          var head1 = ((u * 2.2 * lt) + p.letter * 11) % lt;
          var head2 = (head1 + lt * 0.5) % lt;
          var dist1 = (head1 - p.letterSeq + lt) % lt;
          var dist2 = (head2 - p.letterSeq + lt) % lt;
          var a1 = dist1 < 12 ? Math.pow(1 - dist1 / 12, 1.45) : 0;
          var a2 = dist2 < 12 ? Math.pow(1 - dist2 / 12, 1.45) : 0;
          if (a1 >= a2) {
            a = a1;
            r = Math.round(16 + 140 * a1);
            g = Math.round(185 + 65 * a1);
            b = Math.round(129 + 80 * a1);
          } else {
            a = a2;
            r = Math.round(34 + 145 * a2);
            g = Math.round(211 + 40 * a2);
            b = Math.round(238 + 17 * a2);
          }
        } else if (mode === 2) {
          // Sequential letter step-on & double architectural strobe
          if (u < 0.22) {
            if (p.letter === 0) { r = 16; g = 185; b = 129; a = 1; }
          } else if (u < 0.44) {
            if (p.letter === 0) { r = 16; g = 185; b = 129; a = 1; }
            else if (p.letter === 1) { r = 34; g = 211; b = 238; a = 1; }
          } else if (u < 0.66) {
            if (p.letter === 0) { r = 16; g = 185; b = 129; a = 1; }
            else if (p.letter === 1) { r = 34; g = 211; b = 238; a = 1; }
            else { r = 251; g = 191; b = 36; a = 1; }
          } else {
            var sp = (u - 0.66) / 0.34;
            var flashOn = (sp < 0.18) || (sp >= 0.34 && sp < 0.52) || (sp >= 0.68 && sp < 0.92);
            if (flashOn) {
              if (p.letter === 0) { r = 52; g = 211; b = 153; a = 1; }
              else if (p.letter === 1) { r = 103; g = 232; b = 249; a = 1; }
              else { r = 253; g = 224; b = 71; a = 1; }
            }
          }
        } else if (mode === 3) {
          // Full-color RGB diagonal spectrum
          var hue = p.nx * 0.75 + p.ny * 0.45 - u * 2.0;
          var rgb = hslToRgb(hue, 0.95, 0.56);
          r = rgb[0];
          g = rgb[1];
          b = rgb[2];
          a = 0.78 + 0.22 * Math.sin((p.nx * 6 - u * Math.PI * 4));
        } else if (mode === 4) {
          // Vertical digital meteor rain
          var colSeed = ((p.gx * 37 + 13) % 29) / 29;
          var speed = 1.4 + colSeed * 0.9;
          var cycle = GRID_ROWS + 7;
          var headY = ((u * speed * cycle) + colSeed * cycle) % cycle;
          var dy = headY - p.gy;
          if (dy >= 0 && dy < 5.5) {
            a = Math.pow(1 - dy / 5.5, 1.35);
            if (dy < 0.9) {
              r = 224; g = 255; b = 244;
            } else {
              r = colSeed > 0.55 ? 34 : 16;
              g = colSeed > 0.55 ? 211 : 220;
              b = colSeed > 0.55 ? 238 : 155;
            }
          }
        } else if (mode === 5) {
          // Radial center shockwave rings (emerald & warm gold)
          var wavePhase = p.dist * 3.1 - u * 3.6;
          var ring = Math.sin(wavePhase * Math.PI * 2);
          if (ring > 0.12) {
            a = Math.pow((ring - 0.12) / 0.88, 1.15);
            var isGold = (Math.floor(wavePhase) & 1) === 0;
            if (isGold) {
              r = 251; g = 191; b = 36;
            } else {
              r = 52; g = 211; b = 153;
            }
          }
        } else if (mode === 6) {
          // Column equalizer bars
          var phase = u * Math.PI * 2;
          var hNorm = clamp01(
            0.48 +
            0.27 * Math.sin(phase * 3 + p.gx * 0.52) +
            0.21 * Math.cos(phase * 2 - p.gx * 0.34)
          );
          var litRows = Math.max(1, Math.round(hNorm * GRID_ROWS));
          var rowFromBottom = (GRID_ROWS - 1) - p.gy;
          if (rowFromBottom < litRows) {
            var level = p.ny;
            if (rowFromBottom === litRows - 1) {
              r = 254; g = 240; b = 138; a = 1;
            } else if (level < 0.35) {
              r = 245; g = 158; b = 11; a = 0.96;
            } else if (level < 0.68) {
              r = 34; g = 211; b = 238; a = 0.94;
            } else {
              r = 16; g = 185; b = 129; a = 0.92;
            }
          }
        } else if (mode === 7) {
          // Starlight sparkle & diamond twinkle
          var twinkle = Math.sin((u * Math.PI * 2 * (3 + Math.floor(p.seed * 4))) + p.seed * Math.PI * 10);
          var spark = twinkle > 0.72 ? Math.pow((twinkle - 0.72) / 0.28, 1.8) : 0;
          if (spark > 0.01) {
            a = 0.25 + spark * 0.75;
            if (p.seed > 0.5) {
              r = Math.round(110 + 145 * spark);
              g = Math.round(231 + 24 * spark);
              b = Math.round(240 + 15 * spark);
            } else {
              r = Math.round(167 + 88 * spark);
              g = Math.round(243 + 12 * spark);
              b = Math.round(208 + 47 * spark);
            }
          } else {
            r = 16; g = 185; b = 129; a = 0.16;
          }
        } else {
          // Mode 8: Serpentine chain fill & emerald-gold breathe
          if (u < 0.58) {
            var fillPos = (u / 0.58) * totalPixels;
            if (p.chainSeq <= fillPos) {
              var sparkDist = fillPos - p.chainSeq;
              if (sparkDist < 4) {
                var hot = 1 - sparkDist / 4;
                r = Math.round(52 + 203 * hot);
                g = Math.round(211 + 44 * hot);
                b = Math.round(153 + 102 * hot);
                a = 1;
              } else {
                r = 16; g = 185; b = 129; a = 0.88;
              }
            }
          } else {
            var bu = (u - 0.58) / 0.42;
            var mix = 0.5 + 0.5 * Math.sin(bu * Math.PI * 2);
            r = Math.round(52 + (251 - 52) * mix);
            g = Math.round(211 + (191 - 211) * mix);
            b = Math.round(153 + (36 - 153) * mix);
            a = 0.82 + 0.18 * mix;
          }
        }

        out[0] = r;
        out[1] = g;
        out[2] = b;
        out[3] = a;
      }

      var housingCanvas = document.createElement("canvas");
      var housingCtx = housingCanvas.getContext("2d");
      var canvasCssW = 0;
      var canvasCssH = 0;
      var dpr = 1;
      var ledR = 4;
      var ready = false;
      var activeModeAttr = "";
      var rafId = 0;
      var isInView = true;
      var startTs = 0;
      var pausedAccum = 0;
      var pausedAt = 0;
      var sampleA = [0, 0, 0, 0];
      var sampleB = [0, 0, 0, 0];

      function layoutCanvas() {
        ledRoot.classList.add("is-led-ready");
        var rect = ledRoot.getBoundingClientRect();
        var boxW = rect.width;
        var boxH = rect.height;
        if (!isFinite(boxW) || !isFinite(boxH) || boxW < 40 || boxH < 20) {
          return false;
        }
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvasCssW = boxW + PAD * 2;
        canvasCssH = boxH + PAD * 2;

        var nextCanvasW = Math.round(canvasCssW * dpr);
        var nextCanvasH = Math.round(canvasCssH * dpr);
        if (ready && canvas.width === nextCanvasW && canvas.height === nextCanvasH) {
          return true;
        }

        canvas.width = nextCanvasW;
        canvas.height = nextCanvasH;
        housingCanvas.width = nextCanvasW;
        housingCanvas.height = nextCanvasH;

        var pitch = Math.min(boxW / GRID_COLS, boxH / GRID_ROWS);
        ledR = Math.max(1.5, pitch * 0.42);
        var gridW = GRID_COLS * pitch;
        var gridH = GRID_ROWS * pitch;
        var offX = PAD + (boxW - gridW) * 0.5 + pitch * 0.5;
        var offY = PAD + (boxH - gridH) * 0.5 + pitch * 0.5;

        for (var i = 0; i < totalPixels; i++) {
          pixels[i].px = offX + pixels[i].gx * pitch;
          pixels[i].py = offY + pixels[i].gy * pitch;
        }

        if (housingCtx) {
          housingCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
          housingCtx.clearRect(0, 0, canvasCssW, canvasCssH);
          var rimWidth = Math.max(0.75, ledR * 0.14);

          for (var hi = 0; hi < totalPixels; hi++) {
            var hp = pixels[hi];
            housingCtx.beginPath();
            housingCtx.arc(hp.px, hp.py, ledR * 1.18, 0, Math.PI * 2);
            housingCtx.fillStyle = "rgba(2, 6, 23, 0.46)";
            housingCtx.fill();

            housingCtx.beginPath();
            housingCtx.arc(hp.px, hp.py, ledR * 0.82, 0, Math.PI * 2);
            housingCtx.fillStyle = "rgba(15, 23, 42, 0.88)";
            housingCtx.fill();
            housingCtx.lineWidth = rimWidth;
            housingCtx.strokeStyle = "rgba(255, 255, 255, 0.24)";
            housingCtx.stroke();

            housingCtx.beginPath();
            housingCtx.arc(hp.px, hp.py, ledR * 0.25, 0, Math.PI * 2);
            housingCtx.fillStyle = "rgba(148, 163, 184, 0.28)";
            housingCtx.fill();
          }
        }
        ready = true;
        return true;
      }

      function renderPixels(elapsedMs, isStatic) {
        if (!ready && !layoutCanvas()) return;
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(housingCanvas, 0, 0);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        var totalCycle = MODE_COUNT * MODE_MS;
        var cycleMs = ((elapsedMs % totalCycle) + totalCycle) % totalCycle;
        var modeIdx = Math.floor(cycleMs / MODE_MS);
        var modeLocalMs = cycleMs - modeIdx * MODE_MS;
        var u = modeLocalMs / MODE_MS;
        var blendStart = MODE_MS - BLEND_MS;
        var blendT = (!isStatic && modeLocalMs >= blendStart) ? ((modeLocalMs - blendStart) / BLEND_MS) : 0;
        var nextMode = (modeIdx + 1) % MODE_COUNT;

        var modeTag = isStatic ? "static" : String(modeIdx);
        if (activeModeAttr !== modeTag) {
          activeModeAttr = modeTag;
          ledRoot.setAttribute("data-ese-led-mode", modeTag);
        }

        var rs = new Array(totalPixels);
        var gs = new Array(totalPixels);
        var bs = new Array(totalPixels);
        var as = new Array(totalPixels);

        for (var i = 0; i < totalPixels; i++) {
          var p = pixels[i];
          if (isStatic) {
            rs[i] = 110;
            gs[i] = 231;
            bs[i] = 183;
            as[i] = 0.9;
          } else {
            evalMode(modeIdx, p, u, sampleA);
            if (blendT > 0) {
              evalMode(nextMode, p, blendT * (BLEND_MS / MODE_MS), sampleB);
              rs[i] = Math.round(sampleA[0] + (sampleB[0] - sampleA[0]) * blendT);
              gs[i] = Math.round(sampleA[1] + (sampleB[1] - sampleA[1]) * blendT);
              bs[i] = Math.round(sampleA[2] + (sampleB[2] - sampleA[2]) * blendT);
              as[i] = sampleA[3] + (sampleB[3] - sampleA[3]) * blendT;
            } else {
              rs[i] = sampleA[0];
              gs[i] = sampleA[1];
              bs[i] = sampleA[2];
              as[i] = sampleA[3];
            }
          }
        }

        // Pass 1: optical bloom (additive)
        ctx.globalCompositeOperation = "lighter";
        for (var bIdx = 0; bIdx < totalPixels; bIdx++) {
          var ba = as[bIdx];
          if (ba <= 0.04) continue;
          var bp = pixels[bIdx];
          var rgbStr = rs[bIdx] + "," + gs[bIdx] + "," + bs[bIdx] + ",";
          ctx.beginPath();
          ctx.arc(bp.px, bp.py, ledR * 1.95, 0, Math.PI * 2);
          ctx.fillStyle = "rgba(" + rgbStr + (ba * 0.25).toFixed(3) + ")";
          ctx.fill();

          ctx.beginPath();
          ctx.arc(bp.px, bp.py, ledR * 1.22, 0, Math.PI * 2);
          ctx.fillStyle = "rgba(" + rgbStr + (ba * 0.38).toFixed(3) + ")";
          ctx.fill();
        }

        // Pass 2: polycarbonate lit dome + hot white diode core
        ctx.globalCompositeOperation = "source-over";
        for (var dIdx = 0; dIdx < totalPixels; dIdx++) {
          var da = as[dIdx];
          if (da <= 0.04) continue;
          var dp = pixels[dIdx];
          ctx.beginPath();
          ctx.arc(dp.px, dp.py, ledR * 0.72, 0, Math.PI * 2);
          ctx.fillStyle = "rgba(" + rs[dIdx] + "," + gs[dIdx] + "," + bs[dIdx] + "," + Math.min(1, 0.32 + da * 0.68).toFixed(3) + ")";
          ctx.fill();

          if (da > 0.42) {
            ctx.beginPath();
            ctx.arc(dp.px, dp.py, ledR * 0.32, 0, Math.PI * 2);
            ctx.fillStyle = "rgba(255,255,255," + Math.min(0.96, (da - 0.42) * 1.6).toFixed(3) + ")";
            ctx.fill();
          }
        }
      }

      function shouldAnimate() {
        return !isH1ReducedMotion() && !document.hidden && !h1IsFullVideo && isInView;
      }

      function tick(now) {
        rafId = 0;
        if (!shouldAnimate()) {
          if (!pausedAt) pausedAt = now;
          return;
        }
        if (!startTs) {
          startTs = now;
        } else if (pausedAt) {
          pausedAccum += (now - pausedAt);
          pausedAt = 0;
        }
        renderPixels(now - startTs - pausedAccum, false);
        rafId = window.requestAnimationFrame(tick);
      }

      function syncRunState() {
        if (isH1ReducedMotion()) {
          if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = 0;
          }
          renderPixels(0, true);
          return;
        }
        if (shouldAnimate()) {
          if (!rafId) {
            rafId = window.requestAnimationFrame(tick);
          }
        } else if (rafId) {
          window.cancelAnimationFrame(rafId);
          rafId = 0;
          if (!pausedAt) {
            pausedAt = (typeof performance !== "undefined" && performance.now) ? performance.now() : Date.now();
          }
        }
      }

      onH1LedVisibilityChange = syncRunState;

      layoutCanvas();
      if (isH1ReducedMotion()) {
        renderPixels(0, true);
      } else {
        renderPixels(0, false);
        syncRunState();
      }

      var resizeRaf = 0;
      function scheduleResize() {
        if (resizeRaf) return;
        resizeRaf = window.requestAnimationFrame(function () {
          resizeRaf = 0;
          var prevW = canvas.width;
          var prevH = canvas.height;
          layoutCanvas();
          if (isH1ReducedMotion()) {
            renderPixels(0, true);
          } else if (!rafId || canvas.width !== prevW || canvas.height !== prevH) {
            var nowTs = (typeof performance !== "undefined" && performance.now) ? performance.now() : Date.now();
            renderPixels(startTs ? (nowTs - startTs - pausedAccum) : 0, false);
          }
        });
      }

      if (window.ResizeObserver) {
        var ledRo = new ResizeObserver(scheduleResize);
        ledRo.observe(ledRoot);
      }
      window.addEventListener("resize", scheduleResize, { passive: true });
      document.addEventListener("visibilitychange", syncRunState);

      var homeSection = document.getElementById("home");
      if (window.IntersectionObserver && homeSection) {
        var ledIo = new IntersectionObserver(function (entries) {
          if (entries && entries[0]) {
            isInView = Boolean(entries[0].isIntersecting);
            syncRunState();
          }
        }, { threshold: 0.05 });
        ledIo.observe(homeSection);
      }
    })();

    (function initCarvedCornerCards() {
      var cards = document.querySelectorAll(".ese-carved-card");
      if (!cards.length || typeof CSS === "undefined" || !CSS.supports || !CSS.supports("clip-path", 'path("M0 0")')) {
        return;
      }

      var k = 0.5522847498;

      function measureCardCutout(card) {
        var bgLayer = card.querySelector(".ese-card-bg-layer");
        if (!bgLayer) return null;

        var bgCs = window.getComputedStyle(bgLayer);
        var w = parseFloat(bgCs.width);
        var h = parseFloat(bgCs.height);
        if (!isFinite(w) || !isFinite(h) || w < 120 || h < 80) return null;

        var r = parseFloat(bgCs.borderTopLeftRadius) || 36;
        r = Math.max(0, Math.min(r, w * 0.25, h * 0.25));
        var kR = k * r;

        var trWrap = card.querySelector(".ese-corner-notch-wrap--tr");
        var trNotch = trWrap ? trWrap.querySelector(".ese-corner-notch--tr") : null;
        var hasTr = Boolean(trWrap && trNotch && window.getComputedStyle(trWrap).display !== "none");

        var blWrap = card.querySelector(".ese-corner-notch-wrap--bl");
        var blNotch = blWrap ? blWrap.querySelector(".ese-corner-notch--bl") : null;
        var hasBl = Boolean(blWrap && blNotch && window.getComputedStyle(blWrap).display !== "none");

        var parts = ["M " + r.toFixed(2) + " 0"];

        if (hasTr) {
          var trCs = window.getComputedStyle(trNotch);
          var wTr = parseFloat(trCs.width) || 0;
          var hTr = parseFloat(trCs.height) || 48;
          var wingTr = parseFloat(trCs.getPropertyValue("--ese-cn-wing")) || 68;
          var fvTr = parseFloat(trCs.getPropertyValue("--ese-cn-fv")) || 30;
          var xStartTr = Math.max(r + 4, w - wTr - wingTr);
          var wingSpanTr = Math.max(0, (w - wTr) - xStartTr);
          fvTr = Math.max(0, Math.min(fvTr, wTr * 0.45, h - hTr - r - 4));

          parts.push("L " + xStartTr.toFixed(2) + " 0");
          parts.push(
            "C " + (xStartTr + 0.48 * wingSpanTr).toFixed(2) + " 0 " +
            (xStartTr + 0.52 * wingSpanTr).toFixed(2) + " " + hTr.toFixed(2) + " " +
            (w - wTr).toFixed(2) + " " + hTr.toFixed(2)
          );
          parts.push("L " + (w - fvTr).toFixed(2) + " " + hTr.toFixed(2));
          parts.push(
            "C " + (w - fvTr + k * fvTr).toFixed(2) + " " + hTr.toFixed(2) + " " +
            w.toFixed(2) + " " + (hTr + fvTr - k * fvTr).toFixed(2) + " " +
            w.toFixed(2) + " " + (hTr + fvTr).toFixed(2)
          );
        } else {
          parts.push("L " + (w - r).toFixed(2) + " 0");
          parts.push(
            "C " + (w - r + kR).toFixed(2) + " 0 " +
            w.toFixed(2) + " " + (r - kR).toFixed(2) + " " +
            w.toFixed(2) + " " + r.toFixed(2)
          );
        }

        parts.push("L " + w.toFixed(2) + " " + (h - r).toFixed(2));
        parts.push(
          "C " + w.toFixed(2) + " " + (h - r + kR).toFixed(2) + " " +
          (w - r + kR).toFixed(2) + " " + h.toFixed(2) + " " +
          (w - r).toFixed(2) + " " + h.toFixed(2)
        );

        if (hasBl) {
          var blCs = window.getComputedStyle(blNotch);
          var wBl = parseFloat(blCs.width) || 0;
          var hBl = parseFloat(blCs.height) || 48;
          var wingBl = parseFloat(blCs.getPropertyValue("--ese-cn-wing")) || 68;
          var fvBl = parseFloat(blCs.getPropertyValue("--ese-cn-fv")) || 30;
          var xStartBl = Math.min(w - r - 4, wBl + wingBl);
          var wingSpanBl = Math.max(0, xStartBl - wBl);
          fvBl = Math.max(0, Math.min(fvBl, wBl * 0.45, h - hBl - r - 4));

          parts.push("L " + xStartBl.toFixed(2) + " " + h.toFixed(2));
          parts.push(
            "C " + (wBl + 0.52 * wingSpanBl).toFixed(2) + " " + h.toFixed(2) + " " +
            (wBl + 0.48 * wingSpanBl).toFixed(2) + " " + (h - hBl).toFixed(2) + " " +
            wBl.toFixed(2) + " " + (h - hBl).toFixed(2)
          );
          parts.push("L " + fvBl.toFixed(2) + " " + (h - hBl).toFixed(2));
          parts.push(
            "C " + (fvBl - k * fvBl).toFixed(2) + " " + (h - hBl).toFixed(2) + " " +
            "0 " + (h - hBl - fvBl + k * fvBl).toFixed(2) + " " +
            "0 " + (h - hBl - fvBl).toFixed(2)
          );
        } else {
          parts.push("L " + r.toFixed(2) + " " + h.toFixed(2));
          parts.push(
            "C " + (r - kR).toFixed(2) + " " + h.toFixed(2) + " " +
            "0 " + (h - r + kR).toFixed(2) + " " +
            "0 " + (h - r).toFixed(2)
          );
        }

        parts.push("L 0 " + r.toFixed(2));
        parts.push(
          "C 0 " + (r - kR).toFixed(2) + " " +
          (r - kR).toFixed(2) + " 0 " +
          r.toFixed(2) + " 0"
        );
        parts.push("Z");

        return { card: card, bgLayer: bgLayer, clipPath: 'path("' + parts.join(" ") + '")' };
      }

      // Batched Read -> Write to eliminate layout thrashing across multiple carved cards
      function updateCardList(list) {
        var plans = [];
        for (var i = 0; i < list.length; i++) {
          var plan = measureCardCutout(list[i]);
          if (plan) plans.push(plan);
        }
        for (var w = 0; w < plans.length; w++) {
          plans[w].bgLayer.style.clipPath = plans[w].clipPath;
          plans[w].card.classList.add("is-vector-carved");
        }
      }

      var cardResizeRaf = 0;
      function scheduleAllCards() {
        if (cardResizeRaf) return;
        cardResizeRaf = window.requestAnimationFrame(function () {
          cardResizeRaf = 0;
          updateCardList(cards);
        });
      }

      updateCardList(cards);
      if (window.ResizeObserver) {
        var cardRo = new ResizeObserver(function (entries) {
          var targets = [];
          for (var j = 0; j < entries.length; j++) {
            targets.push(entries[j].target);
          }
          window.requestAnimationFrame(function () {
            updateCardList(targets);
          });
        });
        for (var i = 0; i < cards.length; i++) {
          cardRo.observe(cards[i]);
        }
      }
      window.addEventListener("resize", scheduleAllCards, { passive: true });
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(scheduleAllCards).catch(function () {});
      }
    })();

    (function initUnifiedSCurveBottomTabs() {
      var SVG_NS = "http://www.w3.org/2000/svg";

      function measureUnifiedTab(tab) {
        if (!tab || !tab.isConnected) return null;
        var isHeroTab = tab.getAttribute("data-home1-bottom-tab") === "true";
        var cs = window.getComputedStyle(tab);
        var wTab = parseFloat(cs.width);
        var hTab = parseFloat(cs.height);
        if (!isFinite(wTab) || !isFinite(hTab) || wTab < 20 || hTab < 12) return null;
        return { tab: tab, isHeroTab: isHeroTab, wTab: wTab, hTab: hTab };
      }

      function applyUnifiedTab(m, isSmUp) {
        var tab = m.tab;
        var wing = m.isHeroTab ? (isSmUp ? 68 : 60) : 38;
        var fill = m.isHeroTab ? "#f6f8f7" : "#ffffff";
        var bleedBottom = 2;
        var totalW = m.wTab + 2 * wing;
        var totalH = m.hTab + bleedBottom;

        var svg = tab.querySelector(":scope > .ese-unified-tab-svg");
        var pathEl = svg ? svg.firstElementChild : null;
        if (!svg || !pathEl) {
          svg = document.createElementNS(SVG_NS, "svg");
          svg.setAttribute("class", "ese-unified-tab-svg");
          svg.setAttribute("aria-hidden", "true");
          svg.setAttribute("preserveAspectRatio", "none");
          pathEl = document.createElementNS(SVG_NS, "path");
          svg.appendChild(pathEl);
          tab.insertBefore(svg, tab.firstChild);
        }

        svg.style.left = (-wing) + "px";
        svg.style.width = totalW.toFixed(2) + "px";
        svg.style.height = totalH.toFixed(2) + "px";
        svg.setAttribute("viewBox", "0 0 " + totalW.toFixed(2) + " " + totalH.toFixed(2));
        pathEl.setAttribute("fill", fill);

        var xRightStart = wing + m.wTab;
        var d = [
          "M 0 " + m.hTab.toFixed(2),
          "C " + (0.48 * wing).toFixed(2) + " " + m.hTab.toFixed(2) + " " + (0.52 * wing).toFixed(2) + " 0 " + wing.toFixed(2) + " 0",
          "L " + xRightStart.toFixed(2) + " 0",
          "C " + (xRightStart + 0.48 * wing).toFixed(2) + " 0 " + (xRightStart + 0.52 * wing).toFixed(2) + " " + m.hTab.toFixed(2) + " " + totalW.toFixed(2) + " " + m.hTab.toFixed(2),
          "L " + totalW.toFixed(2) + " " + totalH.toFixed(2),
          "L 0 " + totalH.toFixed(2),
          "Z"
        ].join(" ");
        pathEl.setAttribute("d", d);
        tab.classList.add("is-unified-tab");
      }

      // Batched Read -> Write across tab nodes
      function syncTabList(list) {
        if (!list || !list.length) return;
        var isSmUp = Boolean(window.matchMedia && window.matchMedia("(min-width: 640px)").matches);
        var measured = [];
        for (var i = 0; i < list.length; i++) {
          var m = measureUnifiedTab(list[i]);
          if (m) measured.push(m);
        }
        for (var w = 0; w < measured.length; w++) {
          applyUnifiedTab(measured[w], isSmUp);
        }
      }

      var tabRo = window.ResizeObserver
        ? new ResizeObserver(function (entries) {
            var targets = [];
            for (var i = 0; i < entries.length; i++) {
              targets.push(entries[i].target);
            }
            window.requestAnimationFrame(function () {
              syncTabList(targets);
            });
          })
        : null;

      function bindTabs(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var tabs = scope.querySelectorAll('[data-home1-bottom-tab="true"], .ese-card--3__bottom-tab');
        for (var i = 0; i < tabs.length; i++) {
          var t = tabs[i];
          if (!t._eseUnifiedBound) {
            t._eseUnifiedBound = true;
            if (tabRo) tabRo.observe(t);
          }
        }
        syncTabList(tabs);
      }

      var tabResizeRaf = 0;
      function scheduleTabsSync() {
        if (tabResizeRaf) return;
        tabResizeRaf = window.requestAnimationFrame(function () {
          tabResizeRaf = 0;
          bindTabs(document);
        });
      }

      // Explicit hook replaces global document.body MutationObserver (called by live-filters.js after AJAX swaps)
      window.esSyncUnifiedTabs = bindTabs;

      bindTabs(document);
      window.addEventListener("resize", scheduleTabsSync, { passive: true });
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(scheduleTabsSync).catch(function () {});
      }
    })();

    function syncH1VideoUI(keepVideoOnTopDuringFade) {
      var h1Frame = document.querySelector('[data-home1-hero-frame="true"]');
      if (h1Frame) {
        h1Frame.classList.toggle("is-full-video", Boolean(h1IsFullVideo));
      }
      if (typeof onH1LedVisibilityChange === "function") {
        onH1LedVisibilityChange();
      }
      var showVid = Boolean(h1ActiveVideoUrl) && Boolean(h1IsFullVideo);
      if (h1Video) {
        if (showVid) {
          clearH1CloseFadeTimer();
          h1Video.classList.remove("opacity-0", "z-0", "pointer-events-none");
          h1Video.classList.add("opacity-100", "z-10");
        } else {
          h1Video.classList.add("opacity-0", "pointer-events-none");
          h1Video.classList.remove("opacity-100");
          if (!keepVideoOnTopDuringFade) {
            h1Video.classList.remove("z-10");
            h1Video.classList.add("z-0");
          }
        }
      }
      if (h1PlayBtn) {
        if (h1ActiveVideoUrl) {
          h1PlayBtn.classList.remove("hidden");
        } else {
          h1PlayBtn.classList.add("hidden");
        }
      }
      for (var im = 0; im < h1Imgs.length; im++) {
        var isImgAct =
          String(h1Imgs[im].getAttribute("data-home1-scene-img")) === String(h1ActiveScene);
        if (isImgAct) {
          var lazySceneSrc = h1Imgs[im].getAttribute("data-scene-src");
          if (lazySceneSrc && h1Imgs[im].getAttribute("src") !== lazySceneSrc) {
            h1Imgs[im].setAttribute("src", lazySceneSrc);
          }
          h1Imgs[im].classList.remove("opacity-0", "z-0", "scale-100");
          h1Imgs[im].classList.add("opacity-100", "z-10", "scale-105");
        } else {
          h1Imgs[im].classList.remove("opacity-100", "z-10", "scale-105");
          h1Imgs[im].classList.add("opacity-0", "z-0", "scale-100");
        }
      }
      if (h1Controls) {
        if (h1IsFullVideo) {
          h1Controls.classList.remove("opacity-0", "-translate-y-3", "pointer-events-none");
          h1Controls.classList.add("opacity-100", "translate-y-0");
        } else {
          h1Controls.classList.add("opacity-0", "-translate-y-3", "pointer-events-none");
          h1Controls.classList.remove("opacity-100", "translate-y-0");
        }
      }
      if (h1Atmosphere) {
        if (h1IsFullVideo) {
          h1Atmosphere.classList.remove("opacity-100");
          h1Atmosphere.classList.add("opacity-15");
        } else {
          h1Atmosphere.classList.remove("opacity-15");
          h1Atmosphere.classList.add("opacity-100");
        }
      }
      for (var ov = 0; ov < h1Overlays.length; ov++) {
        if (h1IsFullVideo) {
          h1Overlays[ov].classList.remove("opacity-100");
          h1Overlays[ov].classList.add("opacity-0", "pointer-events-none");
        } else {
          h1Overlays[ov].classList.remove("opacity-0", "pointer-events-none");
          h1Overlays[ov].classList.add("opacity-100");
        }
      }
      if (h1BottomTab) {
        if (h1IsFullVideo) {
          h1BottomTab.classList.remove("translate-y-0");
          h1BottomTab.classList.add("translate-y-13", "sm:translate-y-15");
        } else {
          h1BottomTab.classList.remove("translate-y-13", "sm:translate-y-15");
          h1BottomTab.classList.add("translate-y-0");
        }
      }
      for (var bf = 0; bf < h1BottomFillets.length; bf++) {
        if (h1IsFullVideo) {
          h1BottomFillets[bf].classList.remove("opacity-100");
          h1BottomFillets[bf].classList.add("opacity-0");
        } else {
          h1BottomFillets[bf].classList.remove("opacity-0");
          h1BottomFillets[bf].classList.add("opacity-100");
        }
      }
      if (h1CategoriesGrid) {
        if (h1IsFullVideo) {
          h1CategoriesGrid.classList.remove("translate-y-0", "pb-0");
          h1CategoriesGrid.classList.add("translate-y-13", "pb-13", "sm:translate-y-15", "sm:pb-15");
        } else {
          h1CategoriesGrid.classList.remove("translate-y-13", "pb-13", "sm:translate-y-15", "sm:pb-15");
          h1CategoriesGrid.classList.add("translate-y-0", "pb-0");
        }
      }
    }

    function syncH1MuteUI() {
      if (!h1MuteBtn || !h1Video) return;
      var isMuted = Boolean(h1Video.muted);
      h1MuteBtn.setAttribute("aria-pressed", isMuted ? "true" : "false");
      h1MuteBtn.setAttribute("aria-label", isMuted ? esT("وصل صدای ویدیو") : esT("قطع صدای ویدیو"));
      var unmutedIcon = h1MuteBtn.querySelector ? h1MuteBtn.querySelector('[data-home1-icon-unmuted="true"]') : null;
      var mutedIcon = h1MuteBtn.querySelector ? h1MuteBtn.querySelector('[data-home1-icon-muted="true"]') : null;
      if (unmutedIcon && unmutedIcon.classList) {
        if (isMuted) unmutedIcon.classList.add("hidden");
        else unmutedIcon.classList.remove("hidden");
      }
      if (mutedIcon && mutedIcon.classList) {
        if (isMuted) mutedIcon.classList.remove("hidden");
        else mutedIcon.classList.add("hidden");
      }
    }

    syncH1MuteUI();

    function exitH1FullVideo() {
      if (!h1IsFullVideo) return;
      clearH1CloseFadeTimer();
      h1IsFullVideo = false;
      if (h1Video) {
        h1Video.muted = true;
      }
      syncH1MuteUI();
      syncH1VideoUI(true);
      if (h1Video) {
        var finalizeStop = function () {
          h1CloseFadeTimer = null;
          if (h1IsFullVideo || !h1Video) return;
          h1Video.pause();
          if (h1Video.readyState > 0) {
            try {
              h1Video.currentTime = 0;
            } catch (err) {}
          }
          h1Video.classList.remove("z-10");
          h1Video.classList.add("z-0");
        };
        if (isH1ReducedMotion()) {
          finalizeStop();
        } else {
          h1CloseFadeTimer = window.setTimeout(finalizeStop, 720);
        }
      }
    }

    if (h1PlayBtn) {
      h1PlayBtn.addEventListener("click", function () {
        if (!h1ActiveVideoUrl) return;
        clearH1CloseFadeTimer();
        h1IsFullVideo = true;
        if (h1Video) {
          warmHeroVideo(h1ActiveVideoUrl, "auto", true);
        }
        syncH1VideoUI(false);
        if (h1Video) {
          h1Video.playbackRate = 1.0;
          h1Video.muted = false;
          syncH1MuteUI();
          if (h1Video.readyState > 0) {
            try {
              h1Video.currentTime = 0;
            } catch (err) {}
          }
          var playPromise = h1Video.play();
          if (playPromise && typeof playPromise.then === "function") {
            playPromise.then(function () {
              if (!h1IsFullVideo && h1Video) {
                h1Video.pause();
              }
            }).catch(function () {
              if (!h1IsFullVideo || !h1Video) return;
              h1Video.muted = true;
              syncH1MuteUI();
              var retry = h1Video.play();
              if (retry && typeof retry.then === "function") {
                retry.then(function () {
                  if (!h1IsFullVideo && h1Video) {
                    h1Video.pause();
                  }
                }).catch(function () {});
              } else if (retry && typeof retry.catch === "function") {
                retry.catch(function () {});
              }
            });
          } else if (playPromise && typeof playPromise.catch === "function") {
            playPromise.catch(function () {
              if (!h1IsFullVideo || !h1Video) return;
              h1Video.muted = true;
              syncH1MuteUI();
              var retry = h1Video.play();
              if (retry && typeof retry.catch === "function") {
                retry.catch(function () {});
              }
            });
          }
        }
      });
    }

    if (h1CloseBtn) {
      h1CloseBtn.addEventListener("click", exitH1FullVideo);
    }

    document.addEventListener("keydown", function (e) {
      if (e && e.key === "Escape" && h1IsFullVideo) {
        exitH1FullVideo();
      }
    });

    if (h1MuteBtn && h1Video) {
      h1MuteBtn.addEventListener("click", function () {
        h1Video.muted = !h1Video.muted;
        syncH1MuteUI();
      });
    }

    if (h1Btns.length > 0 && h1Imgs.length > 0) {
      var activateH1 = function (targetIdx, btnEl) {
        clearH1CloseFadeTimer();
        h1ActiveScene = String(targetIdx);
        h1IsFullVideo = false;
        var nextVideoUrl = btnEl ? (btnEl.getAttribute("data-scene-video") || "") : "";
        var nextPoster = btnEl ? (btnEl.getAttribute("data-scene-poster") || "") : "";
        h1ActiveVideoUrl = nextVideoUrl;
        for (var i = 0; i < h1Btns.length; i++) {
          var isAct =
            String(h1Btns[i].getAttribute("data-home1-scene-btn")) === String(targetIdx);
          var isDesktopBtn = h1Btns[i].parentElement && h1Btns[i].parentElement.getAttribute("role") === "tablist";
          if (isDesktopBtn) {
            h1Btns[i].setAttribute("aria-selected", isAct ? "true" : "false");
            h1Btns[i].className =
              "inline-flex shrink-0 items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-[11px] font-extrabold no-underline transition-all cursor-pointer whitespace-nowrap " +
              (isAct
                ? "bg-emerald-500 text-slate-950 shadow-xs"
                : "text-white/85 hover:bg-white/10 hover:text-white");
          } else {
            h1Btns[i].className =
              "inline-flex shrink-0 items-center gap-1 rounded-xl border px-2.5 py-1.5 text-[11px] font-extrabold no-underline transition-all cursor-pointer whitespace-nowrap " +
              (isAct
                ? "border-emerald-600 bg-emerald-600 text-white"
                : "border-slate-200 bg-slate-50 text-slate-700");
          }
        }
        if (h1Video) {
          h1Video.pause();
          h1Video.muted = true;
          if (nextPoster) {
            h1Video.setAttribute("poster", nextPoster);
          } else {
            h1Video.removeAttribute("poster");
          }
          if (nextVideoUrl) {
            warmHeroVideo(nextVideoUrl, "metadata", false);
          } else {
            h1Video.removeAttribute("src");
            h1Video.load();
          }
        }
        syncH1VideoUI(false);
        if (btnEl) {
          var sTitle = btnEl.getAttribute("data-scene-title");
          var sCta = btnEl.getAttribute("data-scene-cta");
          var sHref = btnEl.getAttribute("data-scene-href");
          if (h1TitleEl && sTitle) h1TitleEl.textContent = sTitle;
          if (h1CtaEl) h1CtaEl.textContent = sHref ? (sCta || "") : "";
          if (h1LinkEl) {
            if (sHref) h1LinkEl.setAttribute("href", sHref);
            else h1LinkEl.removeAttribute("href");
            h1LinkEl.querySelectorAll("[data-home1-link-decoration]").forEach(function (part) {
              part.style.display = sHref ? "" : "none";
            });
          }
        }
      };

      for (var s1 = 0; s1 < h1Btns.length; s1++) {
        (function (btn) {
          btn.addEventListener("click", function (e) {
            if (e && (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0)) {
              return;
            }
            if (e) e.preventDefault();
            activateH1(btn.getAttribute("data-home1-scene-btn"), btn);
          });
        })(h1Btns[s1]);
      }
    }

    /* Home 2: Sticky Scrollytelling History Timeline (1380 - 1405) */
    var h2HistTrack = document.querySelector('[data-history-scroll-track="true"]');
    var h2HistRunway = document.querySelector('[data-history-runway="true"]');
    var h2HistSticky = document.querySelector('[data-history-sticky="true"]');
    var h2HistStage = document.querySelector('[data-history-stage="true"]');
    var h2HistDeck = h2HistTrack ? h2HistTrack.querySelector(".es-tl-deck") : null;
    var h2HistBtns = document.querySelectorAll("[data-home2-history-btn]");
    var h2HistPanels = document.querySelectorAll("[data-home2-history-panel]");
    var h2HistPrevBtns = document.querySelectorAll('[data-home2-history-prev="true"]');
    var h2HistNextBtns = document.querySelectorAll('[data-home2-history-next="true"]');
    var h2HistProgBar = document.querySelector('[data-history-progress-bar="true"]');
    var h2HistRailFill = document.querySelector('[data-history-rail-fill="true"]');
    var h2HistStepLabel = document.querySelector('[data-history-step-label="true"]');
    var h2HistCue = document.querySelector('[data-history-scroll-cue="true"]');
    var h2HistCueText = document.querySelector('[data-history-scroll-cue-text="true"]');
    var h2OrbitRotator = document.querySelector('[data-history-orbit-rotator="true"]');
    var h2OrbitArc = document.querySelector('[data-history-orbit-arc="true"]');
    var h2CoreStep = document.querySelector('[data-history-core-step="true"]');
    var h2CoreYear = document.querySelector('[data-history-core-year="true"]');
    var h2CoreBadge = document.querySelector('[data-history-core-badge="true"]');
    var h2OrbitCircumference = h2OrbitArc ? (Number(h2OrbitArc.getAttribute("stroke-dasharray")) || 1105.84) : 1105.84;
    var h2CurrentIdx = 0;
    var h2ProgrammaticUntil = 0;
    var faNums = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];
    var toFaNum = function (n) {
      return String(n).replace(/\d/g, function (d) {
        return faNums[Number(d)] || d;
      });
    };

    if (h2HistTrack) {
      var revealTimeline = function () {
        h2HistTrack.classList.add("is-visible");
      };
      if ("IntersectionObserver" in window) {
        var h2RevealObserver = new IntersectionObserver(
          function (entries, observer) {
            for (var e = 0; e < entries.length; e++) {
              if (entries[e].isIntersecting) {
                revealTimeline();
                observer.disconnect();
                break;
              }
            }
          },
          { threshold: 0.08, rootMargin: "0px 0px -6% 0px" }
        );
        h2RevealObserver.observe(h2HistTrack);
        if (h2HistTrack.getBoundingClientRect().top < (window.innerHeight || 800)) {
          revealTimeline();
          h2RevealObserver.disconnect();
        }
      } else {
        revealTimeline();
      }
    }

    if (h2HistBtns.length > 0 && h2HistPanels.length > 0) {
      var totalHistSteps = h2HistBtns.length;
      var prefersReducedMotion =
        window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      var h2StickyTopPx = 88;

      var updateStickyTopOffset = function () {
        if (!h2HistTrack) return;
        var siteHeader = document.querySelector("header");
        var topOffset = 88;
        if (siteHeader) {
          var headerStyle = window.getComputedStyle ? window.getComputedStyle(siteHeader) : null;
          if (headerStyle && (headerStyle.position === "fixed" || headerStyle.position === "sticky")) {
            topOffset = Math.max(68, Math.min(112, Math.round(siteHeader.getBoundingClientRect().height) + 8));
          }
        }
        h2StickyTopPx = topOffset;
        h2HistTrack.style.setProperty("--es-tl-sticky-top", String(topOffset) + "px");
      };

      var activateH2History = function (targetIdx, direction, fromScroll) {
        var nextIdx = Math.max(0, Math.min(totalHistSteps - 1, Number(targetIdx) || 0));
        var dir = direction || (nextIdx >= h2CurrentIdx ? "next" : "prev");
        h2CurrentIdx = nextIdx;

        if (h2HistDeck) {
          h2HistDeck.setAttribute("data-dir", dir);
        }

        var activeYearText = "۱۳۷۸";
        var activeBadgeText = "";
        var activeStepText = toFaNum(h2CurrentIdx + 1);
        var activeTheme = "emerald";
        var rotDeg = totalHistSteps > 1 ? (-h2CurrentIdx * (360 / totalHistSteps)) : 0;
        if (h2OrbitRotator) {
          h2OrbitRotator.style.transform = "rotate(" + rotDeg.toFixed(2) + "deg)";
        }
        for (var i = 0; i < h2HistBtns.length; i++) {
          var btnIdx = Number(h2HistBtns[i].getAttribute("data-home2-history-btn")) || 0;
          var isAct = btnIdx === h2CurrentIdx;
          var isPassed = btnIdx < h2CurrentIdx;
          h2HistBtns[i].setAttribute("aria-selected", isAct ? "true" : "false");
          h2HistBtns[i].setAttribute("data-state", isAct ? "active" : isPassed ? "passed" : "upcoming");
          if (h2OrbitRotator) {
            h2HistBtns[i].style.transform =
              "rotate(" + (-rotDeg).toFixed(2) + "deg) scale(" + (isAct ? "1.14" : "1") + ")";
          }
          var yearSpan = h2HistBtns[i].querySelector(".es-tl-tab-year");
          if (yearSpan && isAct) {
            activeYearText = yearSpan.textContent || "";
            activeBadgeText = h2HistBtns[i].getAttribute("data-badge") || "";
            activeStepText = h2HistBtns[i].getAttribute("data-step") || activeStepText;
            activeTheme = h2HistBtns[i].getAttribute("data-theme") || "emerald";
          }
        }

        if (h2HistTrack) {
          h2HistTrack.setAttribute("data-active-theme", activeTheme);
        }
        if (h2CoreStep) {
          h2CoreStep.textContent = esT("گام ") + activeStepText + esT(" از ") + toFaNum(totalHistSteps);
        }
        if (h2CoreYear) {
          h2CoreYear.textContent = activeYearText;
        }
        if (h2CoreBadge) {
          h2CoreBadge.textContent = activeBadgeText;
        }

        if (h2HistStepLabel) {
          h2HistStepLabel.textContent =
            esT("گام ") + toFaNum(h2CurrentIdx + 1) + esT(" از ") + toFaNum(totalHistSteps) + esT(" (سال ") + activeYearText + ")";
        }

        if (h2HistCue) {
          var isLastStep = h2CurrentIdx >= totalHistSteps - 1;
          h2HistCue.setAttribute("data-is-last", isLastStep ? "true" : "false");
          if (h2HistCueText) {
            var defaultCue = h2HistCueText.getAttribute("data-default-cue") || esT("برای مشاهده سال بعدی اسکرول کنید");
            h2HistCueText.textContent = isLastStep
              ? esT("پایان مسیر افتخارات — برای ادامه صفحه اسکرول کنید")
              : defaultCue;
          }
        }

        if (!fromScroll) {
          if (h2HistProgBar) {
            var progRatio = Math.max(0, Math.min(1, (h2CurrentIdx + 1) / totalHistSteps));
            h2HistProgBar.style.transform = "scaleX(" + progRatio.toFixed(4) + ")";
          }
          if (h2HistRailFill) {
            var railRatio = totalHistSteps > 1 ? Math.max(0, Math.min(1, h2CurrentIdx / (totalHistSteps - 1))) : 1;
            h2HistRailFill.style.transform = "scaleX(" + railRatio.toFixed(4) + ")";
          }
          if (h2OrbitArc) {
            var arcRatio = totalHistSteps > 1 ? Math.max(0, Math.min(1, h2CurrentIdx / (totalHistSteps - 1))) : 1;
            h2OrbitArc.style.strokeDashoffset = (h2OrbitCircumference * (1 - arcRatio)).toFixed(2);
          }
        }

        var hydrateTimelinePanelImgs = function (panelEl) {
          if (!panelEl) return;
          var deferredImgs = panelEl.querySelectorAll("img[data-tl-src]");
          for (var di = 0; di < deferredImgs.length; di++) {
            var dImg = deferredImgs[di];
            var realSrc = dImg.getAttribute("data-tl-src");
            var realSrcset = dImg.getAttribute("data-tl-srcset");
            if (realSrcset) {
              dImg.setAttribute("srcset", realSrcset);
              dImg.removeAttribute("data-tl-srcset");
            }
            if (realSrc) {
              dImg.setAttribute("src", realSrc);
              dImg.removeAttribute("data-tl-src");
            }
          }
        };

        for (var p = 0; p < h2HistPanels.length; p++) {
          var panelIdxStr = String(h2HistPanels[p].getAttribute("data-home2-history-panel"));
          var isPanelAct = panelIdxStr === String(h2CurrentIdx);
          if (isPanelAct) {
            hydrateTimelinePanelImgs(h2HistPanels[p]);
            h2HistPanels[p].classList.add("is-active");
          } else {
            if (panelIdxStr === String(h2CurrentIdx + 1)) {
              hydrateTimelinePanelImgs(h2HistPanels[p]);
            }
            h2HistPanels[p].classList.remove("is-active");
          }
        }
      };

      var isDesktopStickyActive = function () {
        return Boolean(
          totalHistSteps > 1 &&
          h2HistRunway &&
          !h2HistRunway.classList.contains("es-tl-runway--single") &&
          h2HistSticky &&
          window.innerWidth >= 1024 &&
          !prefersReducedMotion
        );
      };

      var scrollToHistoryStep = function (targetIdx) {
        if (totalHistSteps <= 1 || !isDesktopStickyActive()) return;
        var runwayRect = h2HistRunway.getBoundingClientRect();
        var totalScrollable = Math.max(1, h2HistRunway.offsetHeight - h2HistSticky.offsetHeight);
        var runwayDocTop = (window.pageYOffset || document.documentElement.scrollTop || 0) + runwayRect.top;
        var baseTop = runwayDocTop - h2StickyTopPx;
        var stepFraction = (targetIdx + 0.5) / totalHistSteps;
        if (targetIdx === 0) stepFraction = 0.02;
        if (targetIdx === totalHistSteps - 1) stepFraction = 0.99;
        var targetScrollY = Math.max(baseTop, Math.min(baseTop + totalScrollable, baseTop + stepFraction * totalScrollable));
        h2ProgrammaticUntil = Date.now() + 700;
        window.scrollTo({ top: targetScrollY, behavior: "smooth" });
      };

      var h2ScrollRaf = 0;
      var h2InRange = !("IntersectionObserver" in window);
      if (h2HistRunway && "IntersectionObserver" in window) {
        var h2RangeIo = new IntersectionObserver(
          function (entries) {
            for (var ei = 0; ei < entries.length; ei++) {
              h2InRange = entries[ei].isIntersecting;
              if (h2InRange) {
                scheduleHistorySync();
              }
            }
          },
          { rootMargin: "300px 0px" }
        );
        h2RangeIo.observe(h2HistRunway);
      }

      var syncHistoryFromScroll = function () {
        h2ScrollRaf = 0;
        if (!h2InRange || !isDesktopStickyActive()) return;
        var runwayRect = h2HistRunway.getBoundingClientRect();
        var totalScrollable = Math.max(1, h2HistRunway.offsetHeight - h2HistSticky.offsetHeight);
        var scrolled = Math.max(0, Math.min(totalScrollable, h2StickyTopPx - runwayRect.top));
        var rawProgress = scrolled / totalScrollable;

        if (h2HistRailFill) {
          h2HistRailFill.style.transform = "scaleX(" + rawProgress.toFixed(4) + ")";
        }
        if (h2OrbitArc) {
          h2OrbitArc.style.strokeDashoffset = (h2OrbitCircumference * (1 - rawProgress)).toFixed(2);
        }
        if (h2HistProgBar) {
          var minRatio = 1 / totalHistSteps;
          var barRatio = Math.max(0, Math.min(1, minRatio + rawProgress * (1 - minRatio)));
          h2HistProgBar.style.transform = "scaleX(" + barRatio.toFixed(4) + ")";
        }

        if (Date.now() < h2ProgrammaticUntil) return;

        var nextIdx =
          rawProgress >= 0.995
            ? totalHistSteps - 1
            : Math.min(totalHistSteps - 1, Math.floor(rawProgress * totalHistSteps));
        if (nextIdx !== h2CurrentIdx) {
          activateH2History(nextIdx, nextIdx > h2CurrentIdx ? "next" : "prev", true);
        }
      };

      var scheduleHistorySync = function () {
        if (!h2InRange || h2ScrollRaf) return;
        h2ScrollRaf = window.requestAnimationFrame(syncHistoryFromScroll);
      };

      updateStickyTopOffset();
      if (h2InRange && isDesktopStickyActive()) {
        syncHistoryFromScroll();
      }

      window.addEventListener("scroll", scheduleHistorySync, { passive: true });
      window.addEventListener(
        "resize",
        function () {
          updateStickyTopOffset();
          scheduleHistorySync();
        },
        { passive: true }
      );

      for (var hb = 0; hb < h2HistBtns.length; hb++) {
        (function (btn) {
          btn.addEventListener("click", function () {
            var idx = Number(btn.getAttribute("data-home2-history-btn")) || 0;
            activateH2History(idx, idx >= h2CurrentIdx ? "next" : "prev", false);
            scrollToHistoryStep(idx);
          });

          btn.addEventListener("keydown", function (e) {
            if (totalHistSteps <= 1) return;
            if (e.key === "ArrowLeft") {
              e.preventDefault();
              var nextIdx = h2CurrentIdx < totalHistSteps - 1 ? h2CurrentIdx + 1 : 0;
              activateH2History(nextIdx, "next", false);
              scrollToHistoryStep(nextIdx);
              if (h2HistBtns[nextIdx]) h2HistBtns[nextIdx].focus();
            } else if (e.key === "ArrowRight") {
              e.preventDefault();
              var prevIdx = h2CurrentIdx > 0 ? h2CurrentIdx - 1 : totalHistSteps - 1;
              activateH2History(prevIdx, "prev", false);
              scrollToHistoryStep(prevIdx);
              if (h2HistBtns[prevIdx]) h2HistBtns[prevIdx].focus();
            }
          });
        })(h2HistBtns[hb]);
      }

      for (var pv = 0; pv < h2HistPrevBtns.length; pv++) {
        h2HistPrevBtns[pv].addEventListener("click", function () {
          if (totalHistSteps <= 1) return;
          var prevIdx = h2CurrentIdx > 0 ? h2CurrentIdx - 1 : totalHistSteps - 1;
          activateH2History(prevIdx, "prev", false);
          scrollToHistoryStep(prevIdx);
        });
      }

      for (var nx = 0; nx < h2HistNextBtns.length; nx++) {
        h2HistNextBtns[nx].addEventListener("click", function () {
          if (totalHistSteps <= 1) return;
          var nextIdx = h2CurrentIdx < totalHistSteps - 1 ? h2CurrentIdx + 1 : 0;
          activateH2History(nextIdx, "next", false);
          scrollToHistoryStep(nextIdx);
        });
      }

      if (h2HistStage && totalHistSteps > 1) {
        var h2TouchStartX = 0;
        var h2TouchStartY = 0;
        h2HistStage.addEventListener(
          "touchstart",
          function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            h2TouchStartX = e.changedTouches[0].clientX;
            h2TouchStartY = e.changedTouches[0].clientY;
          },
          { passive: true }
        );
        h2HistStage.addEventListener(
          "touchend",
          function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            var dx = e.changedTouches[0].clientX - h2TouchStartX;
            var dy = e.changedTouches[0].clientY - h2TouchStartY;
            if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.4) {
              if (dx > 0) {
                var nextIdx = h2CurrentIdx < totalHistSteps - 1 ? h2CurrentIdx + 1 : 0;
                activateH2History(nextIdx, "next", false);
              } else {
                var prevIdx = h2CurrentIdx > 0 ? h2CurrentIdx - 1 : totalHistSteps - 1;
                activateH2History(prevIdx, "prev", false);
              }
            }
          },
          { passive: true }
        );
      }
    }

    /* Home 2: Portfolio Category Filter Tabs + Dynamic Slider (Model 6: Glass Dock / Model 9: 2-Row Matrix) */
    var h2PortTabs = document.querySelectorAll("[data-home2-port-tab]");
    var h2PortGrid = document.querySelector('[data-home2-port-grid="true"]');
    var h2PortItems = h2PortGrid ? h2PortGrid.querySelectorAll("[data-home2-port-item]") : [];
    var h2PortPanels = document.querySelectorAll("[data-home2-port-panel]");
    var h2PortRoot = document.querySelector('[data-urban-slider-root="true"]');
    var h2PortDock = h2PortRoot ? h2PortRoot.querySelector('[data-urban-dock="true"]') : null;
    var h2PortMatrixCtrl = h2PortRoot ? h2PortRoot.querySelector('[data-urban-matrix-ctrl="true"]') : null;

    var urbanSliderCtrl = (function () {
      if (!h2PortRoot || !h2PortGrid) return null;
      var style = h2PortRoot.getAttribute("data-urban-slider-style") || "glass_dock";
      var isLoop = h2PortRoot.getAttribute("data-urban-slider-loop") === "1";
      var autoplayCfg = h2PortRoot.getAttribute("data-urban-slider-autoplay") === "1";
      var intervalSec = Number(h2PortRoot.getAttribute("data-urban-slider-interval")) || 4;
      var intervalMs = Math.max(2000, Math.min(15000, intervalSec * 1000));
      var prefersReduced = Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
      var faDigits = function (num) {
        var map = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];
        return String(num).replace(/\d/g, function (d) { return map[Number(d)] || d; });
      };

      var curIdx = 0;
      var isActive = false;
      var isHovered = false;
      var isFocused = false;
      var userPaused = false;
      var isDragging = false;
      var autoTimer = null;
      var visibleEls = [];

      var getVisibleEls = function () {
        var out = [];
        var kids = h2PortGrid.querySelectorAll("[data-home2-port-item]");
        for (var i = 0; i < kids.length; i++) {
          if (!kids[i].classList.contains("hidden")) {
            out.push(kids[i]);
          }
        }
        return out;
      };

      var getPerViewCols = function () {
        var w = window.innerWidth;
        if (style === "matrix_2row") {
          return w < 640 ? 1 : (w < 1024 ? 2 : 3);
        }
        return w < 640 ? 1 : (w < 1024 ? 3 : 5);
      };

      var getTotalUnits = function () {
        if (style === "matrix_2row") {
          return Math.ceil(visibleEls.length / 2);
        }
        return visibleEls.length;
      };

      var getStepWidth = function () {
        if (!visibleEls.length) return 0;
        var rectW = visibleEls[0].getBoundingClientRect().width;
        var cs = window.getComputedStyle ? window.getComputedStyle(h2PortGrid) : null;
        var colGap = cs ? (parseFloat(cs.columnGap || cs.gap || "16") || 16) : 16;
        return rectW + colGap;
      };

      var eagerLoadVisibleImages = function () {
        if (!visibleEls.length) return;
        var mult = style === "matrix_2row" ? 2 : 1;
        var perCols = getPerViewCols();
        var startIdx = isActive ? Math.max(0, (curIdx - 1) * mult) : 0;
        var endIdx = isActive
          ? Math.min(visibleEls.length - 1, (curIdx + perCols + 2) * mult - 1)
          : Math.min(visibleEls.length - 1, 5);
        for (var i = startIdx; i <= endIdx; i++) {
          var imgs = visibleEls[i].querySelectorAll("img");
          for (var m = 0; m < imgs.length; m++) {
            if (imgs[m].getAttribute("loading") === "lazy") {
              imgs[m].setAttribute("loading", "eager");
              imgs[m].loading = "eager";
            }
          }
        }
      };

      var stopAuto = function () {
        if (autoTimer) {
          clearInterval(autoTimer);
          autoTimer = null;
        }
      };

      var urbanInViewport = !("IntersectionObserver" in window);
      if ("IntersectionObserver" in window) {
        var urbanIo = new IntersectionObserver(
          function (entries) {
            for (var ui = 0; ui < entries.length; ui++) {
              if (entries[ui].isIntersecting) {
                urbanInViewport = true;
                eagerLoadVisibleImages();
                urbanIo.disconnect();
                break;
              }
            }
          },
          { rootMargin: "250px 0px" }
        );
        urbanIo.observe(h2PortRoot);
      }

      var syncUI = function (fromInteraction) {
        var total = visibleEls.length;
        if (!isActive || total <= 5) {
          stopAuto();
          h2PortRoot.classList.remove("es-urban-port--slider", "es-urban-port--dock", "es-urban-port--matrix");
          h2PortRoot.setAttribute("data-urban-slider-mode", "grid");
          h2PortGrid.style.transform = "";
          if (h2PortDock) h2PortDock.classList.add("hidden");
          if (h2PortMatrixCtrl) h2PortMatrixCtrl.classList.add("hidden");
          if (fromInteraction || urbanInViewport) eagerLoadVisibleImages();
          return;
        }

        h2PortRoot.classList.add("es-urban-port--slider");
        h2PortRoot.classList.toggle("es-urban-port--dock", style === "glass_dock");
        h2PortRoot.classList.toggle("es-urban-port--matrix", style === "matrix_2row");
        h2PortRoot.setAttribute("data-urban-slider-mode", style);
        if (h2PortDock) h2PortDock.classList.toggle("hidden", style !== "glass_dock");
        if (h2PortMatrixCtrl) h2PortMatrixCtrl.classList.toggle("hidden", style !== "matrix_2row");

        var perViewCols = getPerViewCols();
        var totalUnits = getTotalUnits();
        var maxIdx = Math.max(0, totalUnits - perViewCols);
        if (curIdx > maxIdx) curIdx = isLoop ? 0 : maxIdx;
        if (curIdx < 0) curIdx = isLoop ? maxIdx : 0;

        var stepW = getStepWidth();
        h2PortGrid.style.transform = "translate3d(" + String(curIdx * stepW) + "px, 0, 0)";

        var dockCounter = h2PortRoot.querySelector('[data-urban-counter="dock"]');
        var matCounter = h2PortRoot.querySelector('[data-urban-counter="matrix"]');
        var progFill = h2PortRoot.querySelector('[data-urban-progress="true"]');

        if (style === "matrix_2row") {
          var fromP = curIdx * 2 + 1;
          var toP = Math.min(total, (curIdx + perViewCols) * 2);
          if (matCounter) {
            matCounter.textContent = faDigits(fromP) + "–" + faDigits(toP) + esT(" از ") + faDigits(total);
          }
        } else {
          var fromD = curIdx + 1;
          var toD = Math.min(total, curIdx + perViewCols);
          if (dockCounter) {
            dockCounter.textContent = faDigits(fromD) + "–" + faDigits(toD) + esT(" از ") + faDigits(total);
          }
          if (progFill) {
            var pct = total > 0 ? Math.round((toD / total) * 100) : 100;
            progFill.style.width = String(Math.max(15, Math.min(100, pct))) + "%";
          }
        }

        var prevBtns = h2PortRoot.querySelectorAll('[data-urban-prev="true"]');
        var nextBtns = h2PortRoot.querySelectorAll('[data-urban-next="true"]');
        for (var pb = 0; pb < prevBtns.length; pb++) {
          prevBtns[pb].disabled = maxIdx <= 0 || (!isLoop && curIdx <= 0);
        }
        for (var nb = 0; nb < nextBtns.length; nb++) {
          nextBtns[nb].disabled = maxIdx <= 0 || (!isLoop && curIdx >= maxIdx);
        }
        if (fromInteraction || urbanInViewport) eagerLoadVisibleImages();
      };

      var moveBy = function (delta, fromAuto) {
        if (!isActive) return;
        var maxIdx = Math.max(0, getTotalUnits() - getPerViewCols());
        if (maxIdx <= 0) return;
        var target = curIdx + delta;
        if (target > maxIdx) {
          if (isLoop) {
            target = 0;
          } else {
            target = maxIdx;
            if (fromAuto) stopAuto();
          }
        } else if (target < 0) {
          target = isLoop ? maxIdx : 0;
        }
        curIdx = target;
        syncUI(!fromAuto);
      };

      var startAuto = function () {
        stopAuto();
        if (!autoplayCfg || !isActive || userPaused || prefersReduced) return;
        var maxIdx = Math.max(0, getTotalUnits() - getPerViewCols());
        if (maxIdx <= 0) return;
        autoTimer = setInterval(function () {
          if (isHovered || isFocused || isDragging || userPaused || document.hidden) return;
          moveBy(1, true);
        }, intervalMs);
      };

      var refresh = function (resetIdx, fromInteraction) {
        visibleEls = getVisibleEls();
        isActive = visibleEls.length > 5;
        if (resetIdx) curIdx = 0;
        syncUI(Boolean(fromInteraction));
        startAuto();
      };

      var prevAll = h2PortRoot.querySelectorAll('[data-urban-prev="true"]');
      for (var pbi = 0; pbi < prevAll.length; pbi++) {
        prevAll[pbi].addEventListener("click", function () {
          moveBy(-1, false);
          startAuto();
        });
      }
      var nextAll = h2PortRoot.querySelectorAll('[data-urban-next="true"]');
      for (var nbi = 0; nbi < nextAll.length; nbi++) {
        nextAll[nbi].addEventListener("click", function () {
          moveBy(1, false);
          startAuto();
        });
      }

      var toggleAll = h2PortRoot.querySelectorAll('[data-urban-autoplay-toggle="true"]');
      for (var ti = 0; ti < toggleAll.length; ti++) {
        toggleAll[ti].addEventListener("click", function () {
          userPaused = !userPaused;
          for (var tj = 0; tj < toggleAll.length; tj++) {
            toggleAll[tj].setAttribute("aria-pressed", userPaused ? "true" : "false");
          }
          if (userPaused) stopAuto();
          else startAuto();
        });
      }

      h2PortRoot.addEventListener("mouseenter", function () { isHovered = true; });
      h2PortRoot.addEventListener("mouseleave", function () { isHovered = false; });
      h2PortRoot.addEventListener("focusin", function () { isFocused = true; });
      h2PortRoot.addEventListener("focusout", function () { isFocused = false; });

      var vp = h2PortRoot.querySelector('[data-urban-viewport="true"]');
      if (vp) {
        var dragStartX = 0;
        var dragStartY = 0;
        var dragActive = false;
        var dragMoved = false;
        var dragAxisLockedY = false;
        var activePointerId = null;
        vp.addEventListener("pointerdown", function (e) {
          if (!isActive || (e.pointerType === "mouse" && e.button !== 0)) return;
          if (activePointerId !== null && e.pointerId !== activePointerId) return;
          activePointerId = e.pointerId;
          dragActive = true;
          isDragging = false;
          dragMoved = false;
          dragAxisLockedY = false;
          dragStartX = e.clientX;
          dragStartY = e.clientY;
        });
        var dragRaf = 0;
        var pendingDragDx = 0;
        var cachedDragStepW = 0;
        window.addEventListener("pointermove", function (e) {
          if (!dragActive || dragAxisLockedY) return;
          if (activePointerId !== null && e.pointerId !== activePointerId) return;
          var dx = e.clientX - dragStartX;
          var dy = e.clientY - dragStartY;
          if (!dragMoved && (Math.abs(dx) > 6 || Math.abs(dy) > 6)) {
            if (Math.abs(dy) > Math.abs(dx)) {
              dragAxisLockedY = true;
              return;
            }
            dragMoved = true;
            isDragging = true;
            cachedDragStepW = getStepWidth();
            h2PortGrid.classList.add("is-dragging");
          }
          if (!dragMoved) return;
          pendingDragDx = dx;
          if (!dragRaf) {
            dragRaf = window.requestAnimationFrame(function () {
              dragRaf = 0;
              if (!dragActive || !dragMoved) return;
              h2PortGrid.style.transform = "translate3d(" + String(curIdx * cachedDragStepW + pendingDragDx) + "px, 0, 0)";
            });
          }
        }, { passive: true });
        var endDrag = function (e) {
          if (!dragActive) return;
          if (activePointerId !== null && e.pointerId !== undefined && e.pointerId !== activePointerId) return;
          var wasCanceled = e && e.type === "pointercancel";
          activePointerId = null;
          dragActive = false;
          isDragging = false;
          if (dragRaf) {
            window.cancelAnimationFrame(dragRaf);
            dragRaf = 0;
          }
          h2PortGrid.classList.remove("is-dragging");
          var dx = e.clientX - dragStartX;
          if (!wasCanceled && dragMoved && Math.abs(dx) > 48) {
            // RTL: dragging right (+dx) reveals items to the left (next), dragging left (-dx) goes prev
            moveBy(dx > 0 ? 1 : -1, false);
            startAuto();
          } else if (dragMoved) {
            syncUI(true);
          }
          if (dragMoved) {
            var blockClick = function (ce) {
              ce.preventDefault();
              ce.stopPropagation();
            };
            vp.addEventListener("click", blockClick, { capture: true, once: true });
            setTimeout(function () {
              vp.removeEventListener("click", blockClick, { capture: true });
            }, 60);
          }
        };
        window.addEventListener("pointerup", endDrag, { passive: true });
        window.addEventListener("pointercancel", endDrag, { passive: true });
      }

      var urbanResizeRaf = 0;
      window.addEventListener("resize", function () {
        if (!isActive || urbanResizeRaf) return;
        urbanResizeRaf = window.requestAnimationFrame(function () {
          urbanResizeRaf = 0;
          if (isActive) syncUI(false);
        });
      }, { passive: true });

      refresh(true, false);
      return { refresh: function (resetIdx) { refresh(resetIdx, true); } };
    })();

    if (h2PortTabs.length > 0 && (h2PortItems.length > 0 || h2PortPanels.length > 0)) {
      var revealUrbanTabInList = function (tabBtn, instant) {
        if (!tabBtn) return;
        var list = tabBtn.closest ? tabBtn.closest('[role="tablist"]') : tabBtn.parentElement;
        if (!list || list.scrollWidth <= list.clientWidth + 1) return;
        var listRect = list.getBoundingClientRect();
        var btnRect = tabBtn.getBoundingClientRect();
        var cs = window.getComputedStyle ? window.getComputedStyle(list) : null;
        var padLeft = cs ? (parseFloat(cs.paddingLeft) || 4) : 4;
        var padRight = cs ? (parseFloat(cs.paddingRight) || 4) : 4;
        var innerLeft = listRect.left + padLeft;
        var innerRight = listRect.right - padRight;
        var delta = 0;
        if (btnRect.width > innerRight - innerLeft) {
          var isRtl = Boolean(cs && cs.direction === "rtl");
          delta = isRtl ? btnRect.right - innerRight : btnRect.left - innerLeft;
        } else if (btnRect.left < innerLeft) {
          delta = btnRect.left - innerLeft;
        } else if (btnRect.right > innerRight) {
          delta = btnRect.right - innerRight;
        }
        if (Math.abs(delta) > 0.5) {
          var reduced = Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
          var useSmooth = !instant && !reduced;
          if (typeof list.scrollBy === "function") {
            try {
              list.scrollBy({ left: delta, behavior: useSmooth ? "smooth" : "auto" });
            } catch (err) {
              list.scrollLeft += delta;
            }
          } else {
            list.scrollLeft += delta;
          }
        }
      };

      var getActiveUrbanTab = function () {
        for (var ti = 0; ti < h2PortTabs.length; ti++) {
          if (h2PortTabs[ti].getAttribute("aria-selected") === "true") return h2PortTabs[ti];
        }
        return h2PortTabs[0] || null;
      };

      revealUrbanTabInList(getActiveUrbanTab(), true);
      window.addEventListener("resize", function () {
        revealUrbanTabInList(getActiveUrbanTab(), true);
      });

      for (var pt = 0; pt < h2PortTabs.length; pt++) {
        (function (tabBtn) {
          tabBtn.addEventListener("click", function () {
            var cat = tabBtn.getAttribute("data-home2-port-tab") || "all";
            for (var j = 0; j < h2PortTabs.length; j++) {
              var isTabAct = h2PortTabs[j].getAttribute("data-home2-port-tab") === cat;
              h2PortTabs[j].setAttribute("aria-selected", isTabAct ? "true" : "false");
              h2PortTabs[j].className = isTabAct
                ? "inline-flex shrink-0 items-center gap-1 sm:gap-1.5 rounded-xl px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 text-[11px] sm:text-xs font-extrabold transition-colors duration-150 cursor-pointer whitespace-nowrap bg-emerald-700 text-white shadow-xs"
                : "inline-flex shrink-0 items-center gap-1 sm:gap-1.5 rounded-xl px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 text-[11px] sm:text-xs font-extrabold transition-colors duration-150 cursor-pointer whitespace-nowrap text-slate-600 hover:bg-white/80 hover:text-slate-900";
              var badgeSpans = h2PortTabs[j].querySelectorAll("span");
              if (badgeSpans.length >= 2) {
                badgeSpans[1].className = isTabAct
                  ? "rounded-md px-1.5 py-0.5 text-[9.5px] sm:text-[10px] font-black tabular-nums bg-white/20 text-white"
                  : "rounded-md px-1.5 py-0.5 text-[9.5px] sm:text-[10px] font-black tabular-nums bg-slate-200/75 text-slate-600";
              }
            }
            revealUrbanTabInList(tabBtn, false);
            var visibleForOrder = [];
            for (var k = 0; k < h2PortItems.length; k++) {
              var rawCats = h2PortItems[k].getAttribute("data-home2-port-item");
              var itemCats = (rawCats ? rawCats : "all").split(/\s+/);
              var orderMap = {};
              try {
                var rawOrd = h2PortItems[k].getAttribute("data-home2-port-order");
                if (rawOrd) orderMap = JSON.parse(rawOrd) || {};
              } catch (err) {
                orderMap = {};
              }
              if (itemCats.indexOf(cat) !== -1) {
                var pos = Object.prototype.hasOwnProperty.call(orderMap, cat) ? Number(orderMap[cat]) : 999;
                if (isNaN(pos)) pos = 999;
                h2PortItems[k].style.order = String(pos);
                h2PortItems[k].classList.remove("hidden");
                h2PortItems[k].classList.add("flex");
                visibleForOrder.push({ el: h2PortItems[k], pos: pos });
              } else {
                h2PortItems[k].classList.add("hidden");
                h2PortItems[k].classList.remove("flex");
              }
            }
            if (h2PortGrid && visibleForOrder.length > 1) {
              visibleForOrder.sort(function (a, b) {
                return a.pos - b.pos;
              });
              for (var vo = 0; vo < visibleForOrder.length; vo++) {
                h2PortGrid.appendChild(visibleForOrder[vo].el);
              }
            }
            if (urbanSliderCtrl) {
              urbanSliderCtrl.refresh(true);
            }
            for (var p = 0; p < h2PortPanels.length; p++) {
              var pKey = h2PortPanels[p].getAttribute("data-home2-port-panel");
              if (pKey === cat) {
                h2PortPanels[p].classList.remove("hidden");
                h2PortPanels[p].classList.add("grid");
              } else {
                h2PortPanels[p].classList.add("hidden");
                h2PortPanels[p].classList.remove("grid");
              }
            }
          });
        })(h2PortTabs[pt]);
      }
    }

    /* Home 3: "Get to Know ESE Better" Interactive Feature Rows & Video */
    var h3KnowRows = document.querySelectorAll("[data-home3-know-row]");
    var h3KnowThumb = document.querySelector('[data-home3-know-thumb="true"]');
    if (h3KnowRows.length > 0) {
      var activateH3Know = function (targetIdx) {
        var idxNum = Number(targetIdx) || 0;
        if (h3KnowThumb) {
          h3KnowThumb.style.marginTop = String(idxNum * 18) + "%";
        }
        for (var i = 0; i < h3KnowRows.length; i++) {
          var isAct = String(h3KnowRows[i].getAttribute("data-home3-know-row")) === String(idxNum);
          var iconBox = h3KnowRows[i].querySelector("[data-home3-know-icon]");
          var titleEl = h3KnowRows[i].querySelector("[data-home3-know-title]");
          var descEl = h3KnowRows[i].querySelector("[data-home3-know-desc]");
          if (iconBox) {
            iconBox.className = isAct
              ? "grid h-10 w-10 shrink-0 place-items-center rounded-xl transition-colors bg-emerald-100 text-emerald-700"
              : "grid h-10 w-10 shrink-0 place-items-center rounded-xl transition-colors bg-slate-100 text-slate-600 group-hover:bg-emerald-50 group-hover:text-emerald-700";
          }
          if (titleEl) {
            titleEl.className = isAct
              ? "text-xs font-extrabold transition-colors sm:text-sm text-emerald-800"
              : "text-xs font-extrabold transition-colors sm:text-sm text-slate-700 group-hover:text-slate-950";
          }
          if (descEl) {
            if (isAct) {
              descEl.classList.remove("hidden");
              descEl.classList.add("block");
            } else {
              descEl.classList.add("hidden");
              descEl.classList.remove("block");
            }
          }
        }
      };

      for (var kr = 0; kr < h3KnowRows.length; kr++) {
        (function (rowEl) {
          rowEl.addEventListener("click", function () {
            activateH3Know(rowEl.getAttribute("data-home3-know-row"));
          });
        })(h3KnowRows[kr]);
      }
    }

    var h3VideoToggle = document.querySelector('[data-home3-video-toggle="true"]');
    var h3AboutVideo = document.querySelector('[data-home3-about-video="true"]');
    if (h3VideoToggle && h3AboutVideo) {
      h3VideoToggle.addEventListener("click", function () {
        if (h3AboutVideo.paused) {
          h3AboutVideo.muted = false;
          h3AboutVideo.play().catch(function () {
            h3AboutVideo.muted = true;
            h3AboutVideo.play().catch(function () {});
          });
        } else {
          h3AboutVideo.pause();
        }
      });
    }
  }

  /* ───────────────────────────────────────────────
     Blog Preview Horizontal Carousel Controller
     ─────────────────────────────────────────────── */
  function initBlogCarousels() {
    var carousels = document.querySelectorAll('[data-blog-carousel="true"]');
    if (!carousels || carousels.length === 0) return;

    var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    for (var i = 0; i < carousels.length; i++) {
      (function (root) {
        var track = root.querySelector('[data-blog-carousel-track="true"]');
        if (!track) return;

        var prevBtn = root.querySelector('[data-blog-carousel-prev="true"]');
        var nextBtn = root.querySelector('[data-blog-carousel-next="true"]');
        var autoplay = root.getAttribute("data-autoplay") === "true" && !reduceMotion;
        var timer = null;

        function getStep() {
          var firstItem = track.querySelector(".ese-blog-item");
          if (!firstItem) return 320;
          var style = window.getComputedStyle(track);
          var gap = parseFloat(style.columnGap || style.gap || "16") || 16;
          return firstItem.getBoundingClientRect().width + gap;
        }

        function isRtl() {
          return window.getComputedStyle(track).direction === "rtl";
        }

        function stepNext(wrap) {
          var step = getStep();
          var rtl = isRtl();
          var maxScroll = track.scrollWidth - track.clientWidth;
          if (maxScroll <= 4) return;

          if (wrap) {
            var atEnd = rtl
              ? Math.abs(track.scrollLeft) >= maxScroll - 8
              : track.scrollLeft >= maxScroll - 8;
            if (atEnd) {
              track.scrollTo({ left: 0, behavior: reduceMotion ? "auto" : "smooth" });
              return;
            }
          }

          track.scrollBy({
            left: rtl ? -step : step,
            behavior: reduceMotion ? "auto" : "smooth",
          });
        }

        function stepPrev() {
          var step = getStep();
          var rtl = isRtl();
          var maxScroll = track.scrollWidth - track.clientWidth;
          if (maxScroll <= 4) return;
          var atStart = Math.abs(track.scrollLeft) <= 8;
          if (atStart) {
            track.scrollTo({
              left: rtl ? -maxScroll : maxScroll,
              behavior: reduceMotion ? "auto" : "smooth",
            });
            return;
          }
          track.scrollBy({
            left: rtl ? step : -step,
            behavior: reduceMotion ? "auto" : "smooth",
          });
        }

        function stopAuto() {
          if (timer) {
            clearInterval(timer);
            timer = null;
          }
        }

        function startAuto() {
          if (!autoplay || prefersReducedMotion() || document.hidden) return;
          stopAuto();
          timer = setInterval(function () {
            if (document.hidden) return;
            stepNext(true);
          }, 5000);
        }

        if (nextBtn) {
          nextBtn.addEventListener("click", function (e) {
            e.preventDefault();
            stepNext(true);
            startAuto();
          });
        }

        if (prevBtn) {
          prevBtn.addEventListener("click", function (e) {
            e.preventDefault();
            stepPrev();
            startAuto();
          });
        }

        if (autoplay && !prefersReducedMotion()) {
          root.addEventListener("mouseenter", stopAuto);
          root.addEventListener("mouseleave", startAuto);
          root.addEventListener("focusin", stopAuto);
          root.addEventListener("focusout", startAuto);
          root.addEventListener("touchstart", stopAuto, { passive: true });
          document.addEventListener("visibilitychange", function () {
            if (document.hidden) {
              stopAuto();
            } else {
              startAuto();
            }
          });
          startAuto();
        }
      })(carousels[i]);
    }
  }

  function initStandaloneUiHandlers() {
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

    // Single post URL copy button
    document.querySelectorAll('button[data-copy-url]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var url = btn.getAttribute('data-copy-url') || window.location.href;
        var label = btn.querySelector('[data-copy-label="true"]');
        var copiedText = btn.getAttribute('data-copied-label') || esT('کپی شد!');
        var origText = label ? label.textContent : '';
        var showFeedback = function () {
          if (!label) return;
          label.textContent = copiedText;
          btn.classList.add('border-emerald-400', 'text-emerald-700');
          setTimeout(function () {
            label.textContent = origText;
            btn.classList.remove('border-emerald-400', 'text-emerald-700');
          }, 2000);
        };
        var fallbackCopy = function (text) {
          var ta = document.createElement('textarea');
          ta.value = text;
          ta.setAttribute('readonly', '');
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          try {
            document.execCommand('copy');
            showFeedback();
          } catch (err) {}
          document.body.removeChild(ta);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(showFeedback).catch(function () { fallbackCopy(url); });
        } else {
          fallbackCopy(url);
        }
      });
    });

    // Blog home featured hero slider
    var blogSlider = document.querySelector('[data-blog-hero-slider="true"]');
    if (blogSlider) {
      var bSlides = blogSlider.querySelectorAll('[data-hero-slide]');
      var bDots = blogSlider.querySelectorAll('[data-hero-dot]');
      var bPrev = blogSlider.querySelector('[data-hero-prev]');
      var bNext = blogSlider.querySelector('[data-hero-next]');
      var bTotal = bSlides.length;
      if (bTotal > 1) {
        var bCurr = 0;
        var bTimer = null;
        var bHydrateSlide = function (slideEl) {
          if (!slideEl) return;
          var dImg = slideEl.querySelector('img[data-src]');
          if (dImg) {
            var realSrc = dImg.getAttribute('data-src');
            if (realSrc) {
              dImg.setAttribute('src', realSrc);
              dImg.removeAttribute('data-src');
            }
          }
        };
        var bGoTo = function (index) {
          bCurr = (index + bTotal) % bTotal;
          bHydrateSlide(bSlides[bCurr]);
          bHydrateSlide(bSlides[(bCurr + 1) % bTotal]);
          for (var i = 0; i < bTotal; i++) {
            var active = (i === bCurr);
            bSlides[i].classList.toggle('opacity-100', active);
            bSlides[i].classList.toggle('z-10', active);
            bSlides[i].classList.toggle('opacity-0', !active);
            bSlides[i].classList.toggle('pointer-events-none', !active);
            bSlides[i].classList.toggle('z-0', !active);
            bSlides[i].setAttribute('aria-hidden', active ? 'false' : 'true');
            if (active) {
              bSlides[i].removeAttribute('tabindex');
            } else {
              bSlides[i].setAttribute('tabindex', '-1');
            }
            if (bDots[i]) {
              bDots[i].classList.toggle('w-7', active);
              bDots[i].classList.toggle('bg-emerald-400', active);
              bDots[i].classList.toggle('w-2', !active);
              bDots[i].classList.toggle('bg-white/50', !active);
            }
          }
        };
        var bStopAuto = function () {
          if (bTimer) {
            clearInterval(bTimer);
            bTimer = null;
          }
        };
        var bStartAuto = function () {
          if (prefersReducedMotion() || document.hidden) return;
          bStopAuto();
          bTimer = setInterval(function () {
            if (document.hidden) return;
            bGoTo(bCurr + 1);
          }, 4500);
        };
        if (bNext) bNext.addEventListener('click', function (e) { e.preventDefault(); bGoTo(bCurr + 1); bStartAuto(); });
        if (bPrev) bPrev.addEventListener('click', function (e) { e.preventDefault(); bGoTo(bCurr - 1); bStartAuto(); });
        for (var bd = 0; bd < bDots.length; bd++) {
          (function (idx) {
            bDots[idx].addEventListener('click', function (e) { e.preventDefault(); bGoTo(idx); bStartAuto(); });
          })(bd);
        }
        if (!prefersReducedMotion()) {
          blogSlider.addEventListener('mouseenter', bStopAuto);
          blogSlider.addEventListener('mouseleave', bStartAuto);
          blogSlider.addEventListener('focusin', bStopAuto);
          blogSlider.addEventListener('focusout', bStartAuto);
          document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
              bStopAuto();
            } else {
              bStartAuto();
            }
          });
          bStartAuto();
        }
      }
    }

    // Comment star rating controls
    var starGroup = document.getElementById('es-comment-star-group');
    var starBtns = document.querySelectorAll('.es-comment-star-btn');
    var ratingInput = document.getElementById('es-comment-rating-input');
    var ratingLabel = document.getElementById('es-comment-rating-label');
    if (starBtns.length && ratingInput) {
      var parsedInit = parseInt(ratingInput.value, 10);
      var selectedVal = (parsedInit >= 1 && parsedInit <= 5) ? parsedInit : 0;
      var selectedLabel = ratingLabel ? ratingLabel.textContent : '';
      var paintStars = function (val, labelText) {
        if (ratingLabel && typeof labelText === 'string' && labelText !== '') ratingLabel.textContent = labelText;
        starBtns.forEach(function (btn) {
          var btnVal = parseInt(btn.getAttribute('data-star-value'), 10);
          var svg = btn.querySelector('.es-star-icon');
          if (!svg) return;
          svg.setAttribute('fill', btnVal <= val ? '#f59e0b' : 'none');
          svg.setAttribute('stroke', btnVal <= val ? '#f59e0b' : '#cbd5e1');
        });
      };
      starBtns.forEach(function (btn) {
        btn.addEventListener('mouseenter', function () {
          paintStars(parseInt(btn.getAttribute('data-star-value'), 10), btn.getAttribute('data-star-label'));
        });
        btn.addEventListener('click', function () {
          selectedVal = parseInt(btn.getAttribute('data-star-value'), 10);
          selectedLabel = btn.getAttribute('data-star-label') || '';
          ratingInput.value = selectedVal;
          starBtns.forEach(function (b) {
            b.setAttribute('aria-checked', parseInt(b.getAttribute('data-star-value'), 10) === selectedVal ? 'true' : 'false');
          });
          paintStars(selectedVal, selectedLabel);
        });
      });
      if (starGroup) {
        starGroup.addEventListener('mouseleave', function () { paintStars(selectedVal, selectedLabel); });
      }
    }
  }

  function initQuantitySteppers() {
    document.addEventListener("click", function (e) {
      var plusBtn = e.target.closest(".ese-qty-plus");
      var minusBtn = e.target.closest(".ese-qty-minus");
      if (!plusBtn && !minusBtn) return;

      e.preventDefault();
      var stepper = (plusBtn || minusBtn).closest(".ese-quantity-stepper") || (plusBtn || minusBtn).closest(".quantity");
      if (!stepper) return;

      var input = stepper.querySelector('input.qty, input[type="number"], .ese-qty-input');
      if (!input || input.disabled || input.readOnly) return;

      var parsed = parseFloat(input.value);
      var currentVal = isNaN(parsed) ? 1 : parsed;
      var stepParsed = parseFloat(input.getAttribute("step"));
      var step = isNaN(stepParsed) || stepParsed <= 0 ? 1 : stepParsed;
      var minParsed = parseFloat(input.getAttribute("min"));
      var min = isNaN(minParsed) ? 1 : minParsed;
      var maxParsed = parseFloat(input.getAttribute("max"));

      var newVal = currentVal;
      if (plusBtn) {
        newVal = currentVal + step;
        if (!isNaN(maxParsed) && newVal > maxParsed) {
          newVal = maxParsed;
        }
      } else if (minusBtn) {
        newVal = currentVal - step;
        if (newVal < min) {
          newVal = min;
        }
      }

      input.value = newVal;
      input.dispatchEvent(new Event("input", { bubbles: true }));
      input.dispatchEvent(new Event("change", { bubbles: true }));

      if (window.jQuery) {
        window.jQuery(input).trigger("change");
      }
    });
  }

  function initSiteReportWidget() {
    var fab = document.getElementById("ese-site-report-fab");
    var modal = document.getElementById("ese-site-report-modal");
    var form = document.getElementById("ese-site-report-form");
    if (!fab || !modal || !form) return;

    var urlInput = document.getElementById("ese-sr-page-url-input");
    var titleInput = document.getElementById("ese-sr-page-title-input");
    var viewportInput = document.getElementById("ese-sr-viewport-input");
    var chipVal = document.getElementById("ese-sr-page-chip-val");
    var messageEl = document.getElementById("ese-sr-message");
    var subjectEl = document.getElementById("ese-sr-subject");
    var feedbackEl = document.getElementById("ese-sr-feedback");
    var submitBtn = document.getElementById("ese-sr-submit-btn");
    var submitLabel = submitBtn ? submitBtn.querySelector(".ese-sr-submit-label") : null;
    var defaultBtnText = submitLabel ? submitLabel.textContent : esT("ارسال گزارش");
    var isSubmitting = false;

    var showFeedback = function (type, text) {
      if (!feedbackEl) return;
      feedbackEl.className = "ese-sr-feedback " + (type === "success" ? "is-success" : "is-error");
      feedbackEl.textContent = text;
      feedbackEl.hidden = false;
    };

    var clearFeedback = function () {
      if (!feedbackEl) return;
      feedbackEl.hidden = true;
      feedbackEl.textContent = "";
    };

    var syncContext = function () {
      var href = window.location.href || "";
      var path = (window.location.pathname || "/") + (window.location.search || "");
      try {
        path = decodeURIComponent(path);
      } catch (e) {}
      if (urlInput) urlInput.value = href;
      if (titleInput) titleInput.value = document.title || "";
      if (viewportInput) viewportInput.value = String(window.innerWidth) + "x" + String(window.innerHeight);
      if (chipVal) chipVal.textContent = path || href;
    };

    var openModal = function () {
      syncContext();
      clearFeedback();
      modal.hidden = false;
      modal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
      enableModalFocusTrap(modal, { initialFocus: "#ese-sr-message" });
    };

    var closeModal = function () {
      modal.hidden = true;
      modal.setAttribute("aria-hidden", "true");
      disableModalFocusTrap(modal);
      unlockBodyScrollIfNoneOpen();
    };

    fab.addEventListener("click", openModal);

    modal.querySelectorAll('[data-site-report-close="true"]').forEach(function (el) {
      el.addEventListener("click", closeModal);
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !modal.hidden) {
        closeModal();
      }
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (isSubmitting) return;
      clearFeedback();

      var msg = messageEl ? messageEl.value.trim() : "";
      if (msg.length < 5) {
        showFeedback("error", esT("لطفاً توضیح خطا یا پیشنهاد خود را حداقل در ۵ کاراکتر بنویسید."));
        if (messageEl) messageEl.focus();
        return;
      }

      syncContext();
      var ajaxUrl = (window.erfanSanatData && window.erfanSanatData.ajaxUrl) || "/wp-admin/admin-ajax.php";
      var body = new FormData(form);

      isSubmitting = true;
      if (submitBtn) submitBtn.disabled = true;
      if (submitLabel) submitLabel.textContent = esT("در حال ارسال...");

      fetch(ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        body: body,
      })
        .then(function (res) {
          return parseJsonResponse(res);
        })
        .then(function (data) {
          if (data && data.success) {
            showFeedback("success", (data.data && data.data.message) || esT("گزارش شما با موفقیت ثبت شد."));
            if (subjectEl) subjectEl.value = "";
            if (messageEl) messageEl.value = "";
            setTimeout(function () {
              if (!modal.hidden) closeModal();
            }, 2200);
          } else {
            var errMsg = (data && data.data && data.data.message) || esT("خطایی در ارسال گزارش رخ داد. لطفاً دوباره تلاش کنید.");
            showFeedback("error", errMsg);
          }
        })
        .catch(function () {
          showFeedback("error", esT("ارتباط با سرور برقرار نشد. لطفاً اتصال اینترنت خود را بررسی کنید."));
        })
        .finally(function () {
          isSubmitting = false;
          if (submitBtn) submitBtn.disabled = false;
          if (submitLabel) submitLabel.textContent = defaultBtnText;
        });
    });
  }

  /* [Phase 3B: Interactive Google Maps Facade] */
  function initLazyMapFacades() {
    var facades = document.querySelectorAll('[data-es-map-facade="true"]');
    if (!facades.length) return;

    var preconnected = false;
    var warmGoogleMaps = function () {
      if (preconnected || !document.head) return;
      preconnected = true;
      var link = document.createElement("link");
      link.rel = "preconnect";
      link.href = "https://maps.google.com";
      link.crossOrigin = "anonymous";
      document.head.appendChild(link);
    };

    for (var i = 0; i < facades.length; i++) {
      (function (facade) {
        var btn = facade.querySelector('[data-es-map-load="true"]');
        var tpl = facade.querySelector('template[data-es-map-template="true"]');
        if (!tpl) return;

        var mountMap = function () {
          if (facade.getAttribute("data-es-map-loaded") === "1") return;
          facade.setAttribute("data-es-map-loaded", "1");
          var frag = tpl.content ? tpl.content.cloneNode(true) : null;
          if (!frag) return;
          facade.innerHTML = "";
          facade.classList.remove("items-center", "justify-center");
          facade.appendChild(frag);
        };

        facade.addEventListener("pointerenter", warmGoogleMaps, { once: true, passive: true });
        facade.addEventListener("focusin", warmGoogleMaps, { once: true });

        if (btn) {
          btn.addEventListener("click", function (e) {
            e.preventDefault();
            mountMap();
          });
        }
      })(facades[i]);
    }
  }
  /* [/Phase 3B: Interactive Google Maps Facade] */

  /* [Motion System: Lightweight GPU Scroll Reveal] */
  function initLightweightMotion() {
    if (
      typeof window === "undefined" ||
      typeof document === "undefined" ||
      !("IntersectionObserver" in window)
    ) {
      return;
    }
    if (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
      return;
    }

    var docEl = document.documentElement;
    var bodyEl = document.body;
    if (!docEl) return;
    // Skip scroll-reveal hiding on transactional WooCommerce flows (cart, checkout, account)
    if (
      bodyEl &&
      bodyEl.classList &&
      (bodyEl.classList.contains("woocommerce-cart") ||
        bodyEl.classList.contains("woocommerce-checkout") ||
        bodyEl.classList.contains("woocommerce-account"))
    ) {
      return;
    }
    docEl.classList.add("es-motion-ready");

    var revealEl = function (el) {
      if (!el || el.getAttribute("data-es-rv-state") !== "pending") return;
      el.setAttribute("data-es-rv-state", "in");

      var durMs = parseInt(el.style.getPropertyValue("--es-rv-dur"), 10) || 520;
      var delayMs = parseInt(el.style.getPropertyValue("--es-rv-delay"), 10) || 0;
      var released = false;
      var release = function () {
        if (released) return;
        released = true;
        el.setAttribute("data-es-rv-state", "done");
        el.style.removeProperty("--es-rv-delay");
        el.style.removeProperty("--es-rv-dur");
      };
      el.addEventListener(
        "transitionend",
        function (ev) {
          if (ev.target === el && (ev.propertyName === "transform" || ev.propertyName === "opacity")) {
            release();
          }
        },
        { once: true }
      );
      window.setTimeout(release, durMs + delayMs + 140);
    };

    var observer = new IntersectionObserver(
      function (entries) {
        for (var i = 0; i < entries.length; i++) {
          if (entries[i].isIntersecting) {
            var target = entries[i].target;
            observer.unobserve(target);
            revealEl(target);
          }
        }
      },
      { rootMargin: "0px 0px -3% 0px", threshold: 0.01 }
    );

    var isExcluded = function (el) {
      if (!el || el.nodeType !== 1) return true;
      if (el.hasAttribute("data-es-rv")) return true;
      if (el.closest("#company-history")) return true;
      if (el.closest(".es-shop-slider__viewport")) return true;
      if (el.closest('[data-blog-hero-slider="true"]')) return true;
      if (el.closest(".ese-cat-subcat-marquee")) return true;
      if (el.closest("[data-mobile-menu]")) return true;
      if (el.hasAttribute("aria-hidden") && el.getAttribute("aria-hidden") === "true") return true;
      if (el.classList && (el.classList.contains("hidden") || el.classList.contains("sr-only"))) return true;
      if (el.querySelector && el.querySelector(".sticky, .lg\\:sticky, .es-pdp-sticky")) return true;
      return false;
    };

    var collectTargets = function (root) {
      var list = [];
      var seen = typeof Set === "function" ? new Set() : null;
      var pushUnique = function (el, variant, delayMs, durMs) {
        if (isExcluded(el)) return;
        if (seen) {
          if (seen.has(el)) return;
          // Prevent nested scroll-reveal animations (never animate both an ancestor and its descendant)
          var anc = el.parentElement;
          while (anc && anc !== document.body) {
            if (seen.has(anc)) return;
            anc = anc.parentElement;
          }
          seen.add(el);
        }
        list.push({ el: el, variant: variant, delay: delayMs, dur: durMs });
      };

      var pushGroup = function (nodes, variant, stepMs, maxDelayMs, durMs) {
        for (var k = 0; k < nodes.length; k++) {
          pushUnique(nodes[k], variant, Math.min(k * stepMs, maxDelayMs), durMs);
        }
      };

      var scope = root || document;

      // 1. Hero bottom category strip (below hero frame — zero LCP impact)
      var heroCats = scope.querySelectorAll("#home1-categories > a");
      if (heroCats.length) {
        pushGroup(heroCats, "up", 38, 220, 420);
      }

      // 2. Homepage & page sections (excluding #home LCP hero and #company-history sticky timeline)
      var sections = scope.querySelectorAll("#main-content > section");
      for (var s = 0; s < sections.length; s++) {
        var sec = sections[s];
        if (sec.id === "home" || sec.id === "company-history") continue;

        // Standalone CTA card shell (#contact) — animate cleanly as one scale unit without double-nesting inner columns
        if (sec.id === "contact") {
          var ctaBox = sec.querySelector(":scope > div");
          if (ctaBox) pushUnique(ctaBox, "scale", 0, 520);
          continue;
        }

        // Carved corner feature/warranty bento cards & dedicated showcase shells
        var carved = sec.querySelectorAll(".ese-carved-card, .es-svc__card, .es-home-catalog-banner");
        if (carved.length) {
          pushGroup(carved, "scale", 70, 210, 540);
        }

        // Two-column split blocks BEFORE headH2 so inner headings inside split columns are never double-nested
        var splitGrids = sec.querySelectorAll(":scope > div > .grid.lg\\:grid-cols-12, :scope > .grid.lg\\:grid-cols-12");
        for (var g = 0; g < splitGrids.length; g++) {
          var cols = splitGrids[g].children;
          if (cols.length === 2) {
            pushUnique(cols[0], "right", 0, 540);
            pushUnique(cols[1], "left", 90, 540);
          }
        }

        // Section intro headers (first heading block inside section, skipped if inside an already-queued split col/card)
        var headH2 = sec.querySelector("h2");
        if (headH2 && !headH2.classList.contains("sr-only")) {
          var headWrap = headH2.parentElement;
          if (headWrap && headWrap !== sec && headWrap.tagName !== "A" && !headWrap.closest(".ese-carved-card") && !headWrap.closest(".es-svc__card")) {
            pushUnique(headWrap, "up", 0, 500);
          }
        }

        // Standalone Google Maps facade (e.g. /contact/ page where it is not inside a 2-col split)
        var mapFacades = sec.querySelectorAll("[data-es-map-facade='true']");
        if (mapFacades.length) {
          pushGroup(mapFacades, "scale", 0, 0, 520);
        }

        // Card & bento grids inside the section (skip slider tracks that control their own transforms)
        var grids = sec.querySelectorAll(".grid");
        for (var gi = 0; gi < grids.length; gi++) {
          var gridEl = grids[gi];
          if (gridEl.classList.contains("lg:grid-cols-12")) continue;
          if (gridEl.hasAttribute("data-home2-port-grid")) {
            var urbanRoot = gridEl.closest("[data-urban-slider-root='true']");
            if (urbanRoot && urbanRoot.getAttribute("data-urban-slider-mode") !== "grid") {
              var urbanVp = urbanRoot.querySelector(".es-urban-viewport") || gridEl;
              pushUnique(urbanVp, "up", 60, 520);
              continue;
            }
          }
          if (gridEl.closest(".ese-carved-card")) continue;
          var kids = [];
          for (var c = 0; c < gridEl.children.length; c++) {
            var kid = gridEl.children[c];
            if (kid.nodeType === 1 && !kid.classList.contains("hidden")) {
              kids.push(kid);
            }
          }
          if (kids.length >= 2 && kids.length <= 24) {
            var step = kids.length > 8 ? 32 : 52;
            var cap = kids.length > 8 ? 260 : 300;
            pushGroup(kids, "up", step, cap, 480);
          }
        }
      }

      // 3. Archive / AJAX-refreshed card containers (shop, projects, blog, search)
      if (root && root !== document) {
        var ajaxCards = root.querySelectorAll(":scope > article, :scope > div, :scope > a");
        if (ajaxCards.length) {
          pushGroup(ajaxCards, "up", 42, 260, 440);
        }
      } else {
        // 4. Footer columns subtle reveal
        var footerCols = scope.querySelectorAll("footer > div > div.grid > div");
        if (footerCols.length) {
          pushGroup(footerCols, "up", 55, 220, 480);
        }
      }

      return list;
    };

    var observeContainer = function (root, forceAnimate) {
      var items = collectTargets(root);
      if (!items.length) return;

      // Batch ALL geometric reads first to guarantee zero layout thrashing
      var vh = window.innerHeight || document.documentElement.clientHeight || 800;
      var skipPendingFlags = new Array(items.length);
      for (var r = 0; r < items.length; r++) {
        var rect = items[r].el.getBoundingClientRect();
        // Skip hiding elements that are already above/near fold (0ms LCP penalty) or hidden via responsive CSS (0x0)
        var isHiddenResponsive = rect.width === 0 && rect.height === 0;
        skipPendingFlags[r] = isHiddenResponsive || (!forceAnimate && rect.top < vh * 0.9);
      }

      // Batch ALL DOM writes second
      for (var w = 0; w < items.length; w++) {
        var item = items[w];
        var el = item.el;
        el.setAttribute("data-es-rv", item.variant);
        if (skipPendingFlags[w]) {
          el.setAttribute("data-es-rv-state", "done");
        } else {
          el.style.setProperty("--es-rv-delay", String(item.delay) + "ms");
          el.style.setProperty("--es-rv-dur", String(item.dur) + "ms");
          el.setAttribute("data-es-rv-state", "pending");
          if (forceAnimate) {
            (function (node) {
              window.requestAnimationFrame(function () {
                revealEl(node);
              });
            })(el);
          } else {
            observer.observe(el);
          }
        }
      }
    };

    window.esObserveMotion = function (container) {
      observeContainer(container || document, Boolean(container));
    };

    observeContainer(document, false);
  }
  /* [/Motion System: Lightweight GPU Scroll Reveal] */

  function initAll() {
    initHomeHeroVariants();
    initNavbar();
    initMegaMenuAndSearch();
    initHeroVideo();
    initScrollTop();
    initCounters();
    initHomeServices();
    initGalleries();
    initProjectsArchive();
    initProductsArchive();
    initProductDetailAndFaqs();
    initPurchaseJourney();
    initQuantitySteppers();
    initBlogArchive();
    initBlogCarousels();
    initRecruitmentTabs();
    initShareButtons();
    initStandaloneUiHandlers();
    initSiteReportWidget();
    initLazyMapFacades();
    initLightweightMotion();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAll);
  } else {
    initAll();
  }
})();


