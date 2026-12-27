/**
 * Homepage Hero Animated LED Logo Engine (ESE RFAN — Compact 88x28 Matrix)
 *
 * Renders the company logo as a 1,084-pixel polycarbonate LED matrix cycling
 * smoothly through the 5 selected modes:
 *   3 (Animated Iran Flag), 6 (Wave Scan), 7 (Comet Chase),
 *   9 (RGB Diagonal Spectrum), 14 (Serpentine Chain Fill & Breathe).
 *
 * Uses quintic smootherstep 1.8s cross-fades with premultiplied-alpha blending
 * and exponential per-pixel inertia so transitions never appear as a jump.
 *
 * @package ErfanSanat\Theme
 */
(function () {
  "use strict";

  var ledRoot = document.querySelector('[data-hero-ese-led="true"][data-hero-ese-variant="logo"]');
  var canvas = ledRoot ? ledRoot.querySelector(".ese-hero-ese__canvas") : null;
  if (!ledRoot || !canvas || typeof canvas.getContext !== "function") {
    return;
  }
  var ctx = canvas.getContext("2d");
  if (!ctx) {
    return;
  }

  var heroFrame = document.querySelector('[data-home1-hero-frame="true"]');

  var GRID_COLS = 88;
  var GRID_ROWS = 28;
  var PAD = 14;
  var BLEND_MS = 1800;
  var TWO_PI = Math.PI * 2;

  // Lossless letter-only RLE for the 88x28 compact ESE RFAN semantic matrix
  // Alphabet: . (empty), T (top swoosh), A (1st E), S (middle S), E (2nd E), R (RFAN), B (bottom swoosh)
  var LOGO_RLE = ".46T23.19|.39T35.14|.33T43.12|.28T50.10|.24T24.19T13.8|.21T19.32T8.8|.17T17.41T6.7|.14T15.48T4.7|.12T13.52T4.7|.11A19.4S16.2E19.7T2.8|.10A20.3S16.2E20.7T2.8|.10A20.3S6.12E20.7T.9|.13A6.14S6.16E5.17T.10|.13A6.A6.6S16.6E6.E5.10T.11|.3B.9A5.2A6.6S16.6E5.E6.9T.12|.2B2.8A6.2A5.17S6.5E6.E5.23|.2B.9A6.23S6.6E6.10R4.R4.2R.2R2.R2|.B2.5A19.2S18.2E19.R4.R3.2R2.2R4.|B3.4A20.S19.E20.R3.2R3.R4.R.R2.|B4.3A19.2S18.2E20R2.R4.2R2.R4.2R.|B5.51B13.19|B7.44B16.21|.B9.35B19.24|.2B14.20B25.27|.3B53.32|.6B46.36|.9B37.42|.13B25.50";

  var MODES = [
    { id: 3,  ms: 6000, trail: 0   }, // Animated Iran Flag on Logo
    { id: 6,  ms: 4800, trail: 140 }, // Wave Scan (brand-tinted)
    { id: 7,  ms: 4800, trail: 180 }, // Comet Chase (brand-tinted)
    { id: 9,  ms: 5200, trail: 0   }, // RGB Diagonal Spectrum
    { id: 14, ms: 5600, trail: 120 }  // Serpentine Chain Fill & Breathe (brand-tinted)
  ];

  var MODE_COUNT = MODES.length;
  var TOTAL_CYCLE_MS = 0;
  for (var mc = 0; mc < MODE_COUNT; mc++) {
    TOTAL_CYCLE_MS += MODES[mc].ms;
  }

  var BRAND_GREEN = [0, 248, 112];
  var SILVER = [244, 250, 255];
  var WHITE = [255, 255, 255];
  var FLAG_GREEN = [0, 232, 98];
  var FLAG_WHITE = [255, 255, 255];
  var FLAG_RED = [255, 28, 46];
  var PART_ORDER = ["1", "2", "3", "R", "T", "B"];
  var CODE_MAP = { "T": "T", "A": "1", "S": "2", "E": "3", "R": "R", "B": "B" };

  var reducedMotionQuery = window.matchMedia ? window.matchMedia("(prefers-reduced-motion: reduce)") : null;
  var canHover = !!(window.matchMedia && window.matchMedia("(hover: hover)").matches);

  function isReducedMotion() {
    return !!(reducedMotionQuery && reducedMotionQuery.matches);
  }

  function clamp01(v) {
    return v < 0 ? 0 : (v > 1 ? 1 : v);
  }

  function clamp255(v) {
    return v < 0 ? 0 : (v > 255 ? 255 : Math.round(v));
  }

  function smoothstep(e0, e1, x) {
    var t = clamp01((x - e0) / (e1 - e0 || 1e-6));
    return t * t * (3 - 2 * t);
  }

  // Quintic C2 easing: zero velocity AND zero acceleration at both ends of a cross-fade
  function smootherstep(t) {
    t = clamp01(t);
    return t * t * t * (t * (t * 6 - 15) + 10);
  }

  function mixRgb(r, g, b, target, k) {
    k = clamp01(k);
    return [
      r + (target[0] - r) * k,
      g + (target[1] - g) * k,
      b + (target[2] - b) * k
    ];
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

  function brandRgb(p, boost) {
    if (p.isGreen) {
      return [
        BRAND_GREEN[0] + 110 * boost,
        BRAND_GREEN[1] + 57 * boost,
        BRAND_GREEN[2] + 120 * boost
      ];
    }
    return [
      SILVER[0] + 41 * boost,
      SILVER[1] + 33 * boost,
      SILVER[2] + 23 * boost
    ];
  }

  function sortPartOrder(partCode, list) {
    if (partCode === "T" || partCode === "R") {
      list.sort(function (a, b) { return (a.gx - b.gx) || (a.gy - b.gy); });
      return list;
    }
    if (partCode === "B") {
      list.sort(function (a, b) { return (b.gx - a.gx) || (b.gy - a.gy); });
      return list;
    }

    var minY = Infinity, maxY = -Infinity;
    for (var i = 0; i < list.length; i++) {
      if (list[i].gy < minY) minY = list[i].gy;
      if (list[i].gy > maxY) maxY = list[i].gy;
    }
    var h = Math.max(1, maxY - minY);
    var items = [];
    for (var j = 0; j < list.length; j++) {
      var p = list[j];
      items.push({ p: p, lny: (p.gy - minY) / h, dx: p.gx + (p.gy - minY) * 0.40 });
    }
    var dMin = Infinity, dMax = -Infinity;
    for (var k = 0; k < items.length; k++) {
      if (items[k].dx < dMin) dMin = items[k].dx;
      if (items[k].dx > dMax) dMax = items[k].dx;
    }
    var dw = Math.max(1, dMax - dMin);
    for (var m = 0; m < items.length; m++) {
      items[m].lnx = (items[m].dx - dMin) / dw;
    }

    var out = [];
    function pushGroup(pred, cmp) {
      var part = [];
      for (var gi = 0; gi < items.length; gi++) {
        if (pred(items[gi])) part.push(items[gi]);
      }
      part.sort(cmp);
      for (var gj = 0; gj < part.length; gj++) out.push(part[gj].p);
    }

    if (partCode === "2") {
      pushGroup(function (o) { return o.lny <= 0.24; }, function (a, b) { return (b.lnx - a.lnx) || (a.lny - b.lny); });
      pushGroup(function (o) { return o.lny > 0.24 && o.lny < 0.45; }, function (a, b) { return (a.lny - b.lny) || (a.lnx - b.lnx); });
      pushGroup(function (o) { return o.lny >= 0.45 && o.lny <= 0.62; }, function (a, b) { return (a.lnx - b.lnx) || (a.lny - b.lny); });
      pushGroup(function (o) { return o.lny > 0.62 && o.lny < 0.80; }, function (a, b) { return (a.lny - b.lny) || (b.lnx - a.lnx); });
      pushGroup(function (o) { return o.lny >= 0.80; }, function (a, b) { return (b.lnx - a.lnx) || (b.lny - a.lny); });
    } else {
      pushGroup(function (o) { return o.lny <= 0.26 && o.lnx >= 0.30; }, function (a, b) { return (b.lnx - a.lnx) || (a.lny - b.lny); });
      pushGroup(function (o) { return o.lny < 0.48 && o.lnx < 0.30; }, function (a, b) { return (a.lny - b.lny) || (a.lnx - b.lnx); });
      pushGroup(function (o) { return o.lny >= 0.26 && o.lny <= 0.74 && o.lnx >= 0.30; }, function (a, b) { return (a.lnx - b.lnx) || (a.lny - b.lny); });
      pushGroup(function (o) { return o.lny >= 0.48 && o.lnx < 0.30; }, function (a, b) { return (a.lny - b.lny) || (a.lnx - b.lnx); });
      pushGroup(function (o) { return o.lny > 0.74 && o.lnx >= 0.30; }, function (a, b) { return (a.lnx - b.lnx) || (a.lny - b.lny); });
    }

    if (out.length !== list.length) {
      list.sort(function (a, b) { return (a.gx - b.gx) || (a.gy - b.gy); });
      return list;
    }
    return out;
  }

  // Decode RLE and build pixel metadata
  var rawRows = LOGO_RLE.split("|");
  var byPart = { "T": [], "1": [], "2": [], "3": [], "R": [], "B": [] };

  for (var gy = 0; gy < rawRows.length && gy < GRID_ROWS; gy++) {
    var rowStr = rawRows[gy].replace(/([.TASERB])(\d+)/g, function (_, ch, n) {
      return ch.repeat(parseInt(n, 10));
    });
    for (var gx = 0; gx < rowStr.length && gx < GRID_COLS; gx++) {
      var rawCh = rowStr.charAt(gx);
      if (rawCh === ".") continue;
      var ch = CODE_MAP[rawCh];
      if (!ch || !byPart[ch]) continue;
      byPart[ch].push({
        part: ch,
        partIdx: PART_ORDER.indexOf(ch),
        isGreen: (ch === "T" || ch === "1" || ch === "2"),
        isText: (ch === "1" || ch === "2" || ch === "3" || ch === "R"),
        gx: gx,
        gy: gy,
        nx: gx / Math.max(1, GRID_COLS - 1),
        ny: gy / Math.max(1, GRID_ROWS - 1),
        partSeq: 0,
        partTotal: 0,
        chainSeq: 0,
        px: 0,
        py: 0
      });
    }
  }

  var pixels = [];
  var chainIdx = 0;
  for (var pi = 0; pi < PART_ORDER.length; pi++) {
    var code = PART_ORDER[pi];
    var ordered = sortPartOrder(code, byPart[code]);
    var ptTotal = ordered.length;
    for (var oi = 0; oi < ptTotal; oi++) {
      var pxObj = ordered[oi];
      pxObj.partSeq = oi;
      pxObj.partTotal = ptTotal;
      pxObj.chainSeq = chainIdx++;
      pixels.push(pxObj);
    }
  }

  var totalPixels = pixels.length;
  if (totalPixels === 0) {
    return;
  }

  var rs = new Float32Array(totalPixels);
  var gs = new Float32Array(totalPixels);
  var bs = new Float32Array(totalPixels);
  var as = new Float32Array(totalPixels);
  // Trail / temporal smoothing state buffers
  var pr = new Float32Array(totalPixels);
  var pg = new Float32Array(totalPixels);
  var pb = new Float32Array(totalPixels);
  var pa = new Float32Array(totalPixels);
  var hasPrevFrame = false;

  function evalMode(modeId, p, u, out) {
    var r = 0, g = 0, b = 0, a = 0;
    var t = u * TWO_PI;

    if (modeId === 3) {
      // Animated Waving Iran Flag across the Logo
      var wave =
        Math.sin(p.nx * TWO_PI * 1.65 - t * 2.0) * 0.095 +
        Math.sin(p.nx * TWO_PI * 3.1 - t * 4.0 + p.ny * 1.8) * 0.022;
      var slope = Math.cos(p.nx * TWO_PI * 1.65 - t * 2.0);
      var shade = 0.86 + 0.14 * slope;
      var spec = Math.pow(Math.max(0, slope), 5) * 0.52;
      var wy = p.ny + wave;

      // Smooth tricolor bands (Green / White / Red)
      var topEdge = 0.36;
      var botEdge = 0.64;
      var blendW = 0.032;
      var wGreen = 1 - smoothstep(topEdge - blendW, topEdge + blendW, wy);
      var wRed = smoothstep(botEdge - blendW, botEdge + blendW, wy);
      var wWhite = clamp01(1 - wGreen - wRed);

      r = FLAG_GREEN[0] * wGreen + FLAG_WHITE[0] * wWhite + FLAG_RED[0] * wRed;
      g = FLAG_GREEN[1] * wGreen + FLAG_WHITE[1] * wWhite + FLAG_RED[1] * wRed;
      b = FLAG_GREEN[2] * wGreen + FLAG_WHITE[2] * wWhite + FLAG_RED[2] * wRed;

      // Stylized waving red center emblem inside the white stripe
      var waveC =
        Math.sin(0.46 * TWO_PI * 1.65 - t * 2.0) * 0.095 +
        Math.sin(0.46 * TWO_PI * 3.1 - t * 4.0 + 0.9) * 0.022;
      var ex = (p.nx - 0.46) / 0.055;
      var ey = (p.ny + waveC - 0.50) / 0.085;
      var ed = Math.hypot(ex, ey);
      var inEmblem =
        (ed < 1.0 && ed > 0.52 && Math.abs(ex) > 0.22) ||
        (Math.abs(ex) < 0.16 && Math.abs(ey) < 1.05);
      if (inEmblem && wWhite > 0.45) {
        r = FLAG_RED[0]; g = FLAG_RED[1]; b = FLAG_RED[2];
      }

      // Subtle rhythmic Takbir seam shimmer along green/white and white/red borders
      var nearSeam = Math.exp(-Math.pow((wy - topEdge) / 0.026, 2)) + Math.exp(-Math.pow((wy - botEdge) / 0.026, 2));
      if (nearSeam > 0.35) {
        var takbir = 0.5 + 0.5 * Math.sin(p.nx * 56 - t * 2.0);
        if (takbir > 0.72) {
          var tm = mixRgb(r, g, b, WHITE, (takbir - 0.72) * 1.4);
          r = tm[0]; g = tm[1]; b = tm[2];
        }
      }

      // Apply cloth fold shading & silk crest sheen
      r = r * shade + (255 - r * shade) * spec;
      g = g * shade + (255 - g * shade) * spec;
      b = b * shade + (255 - b * shade) * spec;
      a = clamp01(0.92 + 0.08 * slope);

    } else if (modeId === 6) {
      // Horizontal Bi-directional Wave Scan (brand-tinted)
      var scanPos = u < 0.5 ? (u * 2) : (2 - u * 2);
      var dScan = Math.abs(p.nx - scanPos);
      var core = Math.exp(-(dScan * dScan) / 0.018);
      a = 0.34 + 0.66 * core;
      var wc = brandRgb(p, core * 0.92);
      r = wc[0]; g = wc[1]; b = wc[2];

    } else if (modeId === 7) {
      // Wiring-path Dual Comet Chase (brand-tinted)
      var pt = Math.max(12, p.partTotal);
      var offset = p.partIdx * 9;
      var head1 = ((u * 2.0 * pt) + offset) % pt;
      var head2 = (head1 + pt * 0.5) % pt;
      var dist1 = (head1 - p.partSeq + pt) % pt;
      var dist2 = (head2 - p.partSeq + pt) % pt;
      var tail = Math.min(44, Math.max(12, pt * 0.16));
      var a1 = dist1 < tail ? Math.pow(1 - dist1 / tail, 1.4) : 0;
      var a2 = dist2 < tail ? Math.pow(1 - dist2 / tail, 1.4) : 0;
      if (a1 >= a2) {
        a = Math.max(0.28, a1);
        var c1 = brandRgb(p, a1 * 0.80);
        r = c1[0]; g = c1[1]; b = c1[2];
      } else {
        a = Math.max(0.28, a2);
        if (!p.isGreen) {
          r = 165 + 90 * a2;
          g = 212 + 43 * a2;
          b = 240 + 15 * a2;
        } else {
          r = 34 + 145 * a2;
          g = 211 + 40 * a2;
          b = 238 + 17 * a2;
        }
      }

    } else if (modeId === 9) {
      // Full-color RGB Diagonal Spectrum
      var hue = p.nx * 0.78 + p.ny * 0.42 - u * 2.0;
      var rgb = hslToRgb(hue, 0.98, 0.60);
      r = rgb[0]; g = rgb[1]; b = rgb[2];
      a = 0.86 + 0.14 * Math.sin(p.nx * 7 - u * Math.PI * 4);

    } else {
      // 14: Serpentine Chain Fill & Breathe (brand-tinted)
      if (u < 0.58) {
        var fillPos = (u / 0.58) * totalPixels;
        var edgeSoft = Math.max(10, totalPixels * 0.024);
        var reveal = smoothstep(fillPos + edgeSoft * 0.4, fillPos - edgeSoft * 0.4, p.chainSeq);
        var sparkDist = fillPos - p.chainSeq;
        if (sparkDist >= 0 && sparkDist < edgeSoft) {
          var hot = 1 - sparkDist / edgeSoft;
          var hc = brandRgb(p, hot * 0.90);
          r = hc[0]; g = hc[1]; b = hc[2];
          a = 0.22 + 0.78 * Math.max(reveal, hot);
        } else {
          var fc = brandRgb(p, 0);
          r = fc[0]; g = fc[1]; b = fc[2];
          a = 0.18 + 0.72 * reveal;
        }
      } else {
        var bu = (u - 0.58) / 0.42;
        var mix = 0.5 + 0.5 * Math.sin(bu * TWO_PI);
        var bc14 = brandRgb(p, mix * 0.35);
        r = bc14[0]; g = bc14[1]; b = bc14[2];
        a = 0.78 + 0.22 * mix;
      }
    }

    out[0] = clamp255(r);
    out[1] = clamp255(g);
    out[2] = clamp255(b);
    out[3] = clamp01(a);
  }

  var housingCanvas = document.createElement("canvas");
  var housingCtx = housingCanvas.getContext("2d");
  var canvasCssW = 0;
  var canvasCssH = 0;
  var dpr = 1;
  var pitch = 3;
  var ledR = 1.4;
  var ready = false;
  var activeModeAttr = "";
  var rafId = 0;
  var isInView = true;
  var isFullVideo = !!(heroFrame && heroFrame.classList.contains("is-full-video"));
  var simTime = 0;
  var lastNow = 0;
  var sampleA = [0, 0, 0, 0];
  var sampleB = [0, 0, 0, 0];

  var pointerX = 0;
  var pointerY = 0;
  var pointerTarget = 0;
  var pointerStrength = 0;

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

    var nextW = Math.round(canvasCssW * dpr);
    var nextH = Math.round(canvasCssH * dpr);
    if (ready && canvas.width === nextW && canvas.height === nextH) {
      return true;
    }

    canvas.width = nextW;
    canvas.height = nextH;
    housingCanvas.width = nextW;
    housingCanvas.height = nextH;

    pitch = Math.min(boxW / GRID_COLS, boxH / GRID_ROWS);
    ledR = Math.max(0.85, pitch * 0.37);
    var gridW = GRID_COLS * pitch;
    var gridH = GRID_ROWS * pitch;
    var gridOffX = PAD + (boxW - gridW) * 0.5 + pitch * 0.5;
    var gridOffY = PAD + (boxH - gridH) * 0.5 + pitch * 0.5;

    for (var i = 0; i < totalPixels; i++) {
      pixels[i].px = gridOffX + pixels[i].gx * pitch;
      pixels[i].py = gridOffY + pixels[i].gy * pitch;
    }

    if (housingCtx) {
      housingCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
      housingCtx.clearRect(0, 0, canvasCssW, canvasCssH);
      var rimWidth = Math.max(0.45, ledR * 0.14);

      // Feathered dark contrast cushion behind text pixels so ESE RFAN pops off bright hero scenes
      for (var ci = 0; ci < totalPixels; ci++) {
        var cp = pixels[ci];
        if (cp.isText) {
          housingCtx.beginPath();
          housingCtx.arc(cp.px, cp.py, ledR * 2.55, 0, TWO_PI);
          housingCtx.fillStyle = "rgba(2, 6, 23, 0.34)";
          housingCtx.fill();

          housingCtx.beginPath();
          housingCtx.arc(cp.px, cp.py, ledR * 1.75, 0, TWO_PI);
          housingCtx.fillStyle = "rgba(2, 6, 23, 0.50)";
          housingCtx.fill();
        } else {
          housingCtx.beginPath();
          housingCtx.arc(cp.px, cp.py, ledR * 1.70, 0, TWO_PI);
          housingCtx.fillStyle = "rgba(2, 6, 23, 0.28)";
          housingCtx.fill();
        }
      }

      for (var hi = 0; hi < totalPixels; hi++) {
        var hp = pixels[hi];
        housingCtx.beginPath();
        housingCtx.arc(hp.px, hp.py, ledR * (hp.isText ? 1.26 : 1.18), 0, TWO_PI);
        housingCtx.fillStyle = hp.isText ? "rgba(2, 6, 23, 0.95)" : "rgba(2, 6, 23, 0.86)";
        housingCtx.fill();

        housingCtx.beginPath();
        housingCtx.arc(hp.px, hp.py, ledR * 0.86, 0, TWO_PI);
        housingCtx.fillStyle = "rgba(2, 6, 23, 0.98)";
        housingCtx.fill();
        housingCtx.lineWidth = rimWidth;
        housingCtx.strokeStyle = hp.isText ? "rgba(255, 255, 255, 0.36)" : "rgba(255, 255, 255, 0.26)";
        housingCtx.stroke();

        housingCtx.beginPath();
        housingCtx.arc(hp.px, hp.py, ledR * 0.26, 0, TWO_PI);
        housingCtx.fillStyle = "rgba(148, 163, 184, 0.28)";
        housingCtx.fill();
      }
    }
    ready = true;
    return true;
  }

  function resolveModeTiming(simMs) {
    var cycleMs = ((simMs % TOTAL_CYCLE_MS) + TOTAL_CYCLE_MS) % TOTAL_CYCLE_MS;
    var acc = 0;
    for (var i = 0; i < MODE_COUNT; i++) {
      var m = MODES[i];
      if (cycleMs < acc + m.ms || i === MODE_COUNT - 1) {
        var localMs = cycleMs - acc;
        var u = clamp01(localMs / m.ms);
        var blendWin = Math.min(BLEND_MS, m.ms * 0.5);
        var blendStart = m.ms - blendWin;
        var blendT = 0;
        var nextIdx = (i + 1) % MODE_COUNT;
        var nextU = 0;
        if (localMs >= blendStart) {
          var raw = clamp01((localMs - blendStart) / blendWin);
          blendT = smootherstep(raw);
          nextU = clamp01((localMs - blendStart) / MODES[nextIdx].ms);
        }
        return { modeIdx: i, u: u, blendT: blendT, nextIdx: nextIdx, nextU: nextU };
      }
      acc += m.ms;
    }
    return { modeIdx: 0, u: 0, blendT: 0, nextIdx: 1, nextU: 0 };
  }

  function drawLedDots() {
    // Pass 1: 3-tier radiant optical bloom (additive — stronger LED illumination)
    ctx.globalCompositeOperation = "lighter";
    for (var bIdx = 0; bIdx < totalPixels; bIdx++) {
      var ba = as[bIdx];
      if (ba <= 0.04) continue;
      var bp = pixels[bIdx];
      var isTxtB = bp.isText;
      var rgbStr = Math.round(rs[bIdx]) + "," + Math.round(gs[bIdx]) + "," + Math.round(bs[bIdx]) + ",";

      ctx.beginPath();
      ctx.arc(bp.px, bp.py, ledR * (isTxtB ? 2.15 : 1.85), 0, TWO_PI);
      ctx.fillStyle = "rgba(" + rgbStr + (ba * (isTxtB ? 0.22 : 0.16)).toFixed(3) + ")";
      ctx.fill();

      ctx.beginPath();
      ctx.arc(bp.px, bp.py, ledR * (isTxtB ? 1.48 : 1.32), 0, TWO_PI);
      ctx.fillStyle = "rgba(" + rgbStr + (ba * (isTxtB ? 0.36 : 0.26)).toFixed(3) + ")";
      ctx.fill();

      ctx.beginPath();
      ctx.arc(bp.px, bp.py, ledR * (isTxtB ? 1.12 : 1.00), 0, TWO_PI);
      ctx.fillStyle = "rgba(" + rgbStr + (ba * (isTxtB ? 0.56 : 0.40)).toFixed(3) + ")";
      ctx.fill();
    }

    // Pass 2: high-luminance polycarbonate lit dome + white-hot diode core
    ctx.globalCompositeOperation = "source-over";
    for (var dIdx = 0; dIdx < totalPixels; dIdx++) {
      var da = as[dIdx];
      if (da <= 0.04) continue;
      var dp = pixels[dIdx];
      var isTxtD = dp.isText;
      ctx.beginPath();
      ctx.arc(dp.px, dp.py, ledR * (isTxtD ? 0.88 : 0.80), 0, TWO_PI);
      ctx.fillStyle = "rgba(" + Math.round(rs[dIdx]) + "," + Math.round(gs[dIdx]) + "," + Math.round(bs[dIdx]) + "," + Math.min(1, (isTxtD ? 0.84 : 0.68) + da * (isTxtD ? 0.16 : 0.32)).toFixed(3) + ")";
      ctx.fill();

      var coreThresh = isTxtD ? 0.12 : 0.22;
      if (da > coreThresh) {
        ctx.beginPath();
        ctx.arc(dp.px, dp.py, ledR * (isTxtD ? 0.54 : 0.42), 0, TWO_PI);
        ctx.fillStyle = "rgba(255,255,255," + Math.min(1, (da - coreThresh) * (isTxtD ? 1.85 : 1.50)).toFixed(3) + ")";
        ctx.fill();
      }
    }
  }

  function renderPixels(simMs, dtMs, isStatic) {
    if (!ready && !layoutCanvas()) return;

    var timing = isStatic
      ? { modeIdx: 0, u: 0.45, blendT: 0, nextIdx: 0, nextU: 0 }
      : resolveModeTiming(simMs);
    var modeObj = MODES[timing.modeIdx];
    var modeTag = isStatic ? "static" : String(modeObj.id);
    if (activeModeAttr !== modeTag) {
      activeModeAttr = modeTag;
      ledRoot.setAttribute("data-ese-led-mode", modeTag);
    }

    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(housingCanvas, 0, 0);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    // Evaluate target colors with premultiplied-alpha cross-fade (prevents color pops)
    for (var i = 0; i < totalPixels; i++) {
      var p = pixels[i];
      if (isStatic) {
        var sr = brandRgb(p, 0.08);
        rs[i] = clamp255(sr[0]);
        gs[i] = clamp255(sr[1]);
        bs[i] = clamp255(sr[2]);
        as[i] = 0.9;
      } else {
        evalMode(modeObj.id, p, timing.u, sampleA);
        if (timing.blendT > 0) {
          evalMode(MODES[timing.nextIdx].id, p, timing.nextU, sampleB);
          var bt = timing.blendT;
          var invBt = 1 - bt;
          var aA = sampleA[3];
          var aB = sampleB[3];
          var outA = aA * invBt + aB * bt;
          if (outA > 0.001) {
            var invA = 1 / outA;
            rs[i] = (sampleA[0] * aA * invBt + sampleB[0] * aB * bt) * invA;
            gs[i] = (sampleA[1] * aA * invBt + sampleB[1] * aB * bt) * invA;
            bs[i] = (sampleA[2] * aA * invBt + sampleB[2] * aB * bt) * invA;
          } else {
            rs[i] = sampleA[0] * invBt + sampleB[0] * bt;
            gs[i] = sampleA[1] * invBt + sampleB[1] * bt;
            bs[i] = sampleA[2] * invBt + sampleB[2] * bt;
          }
          as[i] = outA;
        } else {
          rs[i] = sampleA[0];
          gs[i] = sampleA[1];
          bs[i] = sampleA[2];
          as[i] = sampleA[3];
        }
      }
    }

    // Phosphor trails + gentle exponential temporal smoothing for silk-smooth transitions
    var trailMs = modeObj.trail || 0;
    var decay = (trailMs > 0 && dtMs > 0) ? Math.pow(0.5, dtMs / trailMs) : (trailMs > 0 ? 1 : 0);
    var inertiaTau = timing.blendT > 0 ? 150 : 75;
    var followK = (!isStatic && hasPrevFrame && dtMs > 0) ? (1 - Math.exp(-dtMs / inertiaTau)) : 1;

    for (var ti = 0; ti < totalPixels; ti++) {
      var tr = rs[ti];
      var tg = gs[ti];
      var tb = bs[ti];
      var ta = as[ti];

      if (!isStatic && hasPrevFrame) {
        if (trailMs > 0) {
          var decayed = pa[ti] * decay;
          if (decayed > ta) {
            tr = pr[ti];
            tg = pg[ti];
            tb = pb[ti];
            ta = decayed;
          }
        }
        // Soft temporal damping so no pixel ever jumps in brightness or hue
        var nextA = pa[ti] + (ta - pa[ti]) * followK;
        var nextR = pr[ti] + (tr - pr[ti]) * followK;
        var nextG = pg[ti] + (tg - pg[ti]) * followK;
        var nextB = pb[ti] + (tb - pb[ti]) * followK;
        rs[ti] = nextR;
        gs[ti] = nextG;
        bs[ti] = nextB;
        as[ti] = nextA;
      }

      pr[ti] = rs[ti];
      pg[ti] = gs[ti];
      pb[ti] = bs[ti];
      pa[ti] = as[ti];
    }
    hasPrevFrame = true;

    if (canHover && !isStatic && pointerStrength > 0.005) {
      var sigma = pitch * 3.2;
      var denom = 2 * sigma * sigma;
      for (var gi = 0; gi < totalPixels; gi++) {
        var gp = pixels[gi];
        var pdx = gp.px - pointerX;
        var pdy = gp.py - pointerY;
        var k = pointerStrength * Math.exp(-(pdx * pdx + pdy * pdy) / denom);
        if (k > 0.01) {
          var km = k * 0.6;
          rs[gi] = rs[gi] + (WHITE[0] - rs[gi]) * km;
          gs[gi] = gs[gi] + (WHITE[1] - gs[gi]) * km;
          bs[gi] = bs[gi] + (WHITE[2] - bs[gi]) * km;
          if (k * 0.95 > as[gi]) as[gi] = Math.min(1, k * 0.95);
        }
      }
    }

    drawLedDots();
  }

  function shouldAnimate() {
    return !isReducedMotion() && !document.hidden && !isFullVideo && isInView;
  }

  function tick(now) {
    rafId = 0;
    if (!shouldAnimate()) {
      lastNow = now;
      return;
    }
    var dt = lastNow ? Math.min(Math.max(0, now - lastNow), 100) : 16.67;
    lastNow = now;
    simTime += dt;
    pointerStrength += (pointerTarget - pointerStrength) * 0.12;
    renderPixels(simTime, dt, false);
    rafId = window.requestAnimationFrame(tick);
  }

  function syncRunState() {
    if (isReducedMotion()) {
      if (rafId) {
        window.cancelAnimationFrame(rafId);
        rafId = 0;
      }
      renderPixels(0, 0, true);
      return;
    }
    if (shouldAnimate()) {
      if (!rafId) {
        lastNow = (window.performance && performance.now) ? performance.now() : Date.now();
        rafId = window.requestAnimationFrame(tick);
      }
    } else if (rafId) {
      window.cancelAnimationFrame(rafId);
      rafId = 0;
    }
  }

  if (canHover && heroFrame) {
    heroFrame.addEventListener("pointermove", function (ev) {
      var rect = canvas.getBoundingClientRect();
      var x = ev.clientX - rect.left;
      var y = ev.clientY - rect.top;
      var margin = pitch * 12;
      if (x >= -margin && x <= rect.width + margin && y >= -margin && y <= rect.height + margin) {
        pointerX = x;
        pointerY = y;
        pointerTarget = 0.65;
      } else {
        pointerTarget = 0;
      }
    }, { passive: true });

    heroFrame.addEventListener("pointerleave", function () {
      pointerTarget = 0;
    }, { passive: true });
  }

  if (typeof IntersectionObserver === "function") {
    var io = new IntersectionObserver(function (entries) {
      for (var i = 0; i < entries.length; i++) {
        isInView = entries[i].isIntersecting;
      }
      syncRunState();
    }, { threshold: 0.05 });
    io.observe(ledRoot);
  }

  if (heroFrame && typeof MutationObserver === "function") {
    var mo = new MutationObserver(function () {
      var nextFull = heroFrame.classList.contains("is-full-video");
      if (nextFull !== isFullVideo) {
        isFullVideo = nextFull;
        syncRunState();
      }
    });
    mo.observe(heroFrame, { attributes: true, attributeFilter: ["class"] });
  }

  document.addEventListener("visibilitychange", syncRunState);

  if (reducedMotionQuery && typeof reducedMotionQuery.addEventListener === "function") {
    reducedMotionQuery.addEventListener("change", syncRunState);
  }

  var resizeRaf = 0;
  function scheduleResize() {
    if (resizeRaf) return;
    resizeRaf = window.requestAnimationFrame(function () {
      resizeRaf = 0;
      var prevW = canvas.width;
      var prevH = canvas.height;
      ready = false;
      layoutCanvas();
      if (isReducedMotion()) {
        renderPixels(0, 0, true);
      } else if (!rafId || canvas.width !== prevW || canvas.height !== prevH) {
        renderPixels(simTime, 0, false);
      }
    });
  }

  if (typeof ResizeObserver === "function") {
    var ro = new ResizeObserver(scheduleResize);
    ro.observe(ledRoot);
  } else {
    window.addEventListener("resize", scheduleResize, { passive: true });
  }

  layoutCanvas();
  if (isReducedMotion()) {
    renderPixels(0, 0, true);
  } else {
    renderPixels(0, 0, false);
    syncRunState();
  }
})();
