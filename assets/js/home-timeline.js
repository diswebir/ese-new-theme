/**
 * Home: sticky scrollytelling history timeline (template-parts/home/section-timeline.php).
 * FE-19b: split out of main.js (initHomeHeroVariants); AssetManager enqueues it only on the
 * front page, after erfansanat-main.
 */
(function () {
  "use strict";

  // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
  function esT(s) {
    var m = window.erfanSanatI18n;
    return m && typeof m[s] === "string" && m[s] !== "" ? m[s] : s;
  }

  function initHomeTimeline() {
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
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initHomeTimeline);
  } else {
    initHomeTimeline();
  }
})();
