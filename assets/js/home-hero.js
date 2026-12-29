/**
 * Home hero (template-parts/home/section-hero.php): Home 1 backdrop scene switcher & inline video
 * player, glass notch clip and the ESE LED matrix.
 * FE-19c: split out of main.js (initHomeHeroVariants); AssetManager enqueues it only on the front
 * page, after erfansanat-main. Carved-corner cards and the unified S-curve tabs stay in main.js.
 */
(function () {
  "use strict";

  // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
  function esT(s) {
    var m = window.erfanSanatI18n;
    return m && typeof m[s] === "string" && m[s] !== "" ? m[s] : s;
  }

  function initHomeHero() {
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
        if (h1TabSync) h1TabSync();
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
      // #30: ARIA tabs keyboard pattern on the desktop scene tablist (roving tabindex, Arrow/Home/End, RTL-aware).
      var h1Tabs = document.querySelectorAll('[role="tablist"] > [role="tab"][data-home1-scene-btn]');
      var h1TabSync = (window.esTabKeyNav && h1Tabs.length) ? window.esTabKeyNav(h1Tabs, function (b) { b.click(); }) : null;
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initHomeHero);
  } else {
    initHomeHero();
  }
})();
