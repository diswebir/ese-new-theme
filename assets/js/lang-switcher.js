/**
 * Header language switcher (#33): arrow keys, Home and End move focus between the
 * three language links of a switcher; Tab still leaves it as usual.
 *
 * Touch (B2-17): a finger cannot hover, so it cannot see what the orange dot on a
 * fallback flag means; in the bar pill the first tap on such a flag shows its name and
 * hint and a second tap follows the link. Only a tap that started with a touch
 * pointerdown is stopped (B3-1): keyboard Enter and screen-reader activation (a click
 * with no pointer, detail 0) navigate at once, since the reason is already in the link's
 * accessible name. Flags with a real twin page always navigate at once.
 */
(function () {
  'use strict';

  function onKey(e) {
    var keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
    if (keys.indexOf(e.key) < 0) { return; }
    var nav = e.currentTarget;
    var links = Array.prototype.slice.call(nav.querySelectorAll('a'));
    var i = links.indexOf(document.activeElement);
    if (i < 0) { return; }
    var rtl = window.getComputedStyle(nav).direction === 'rtl';
    var next = i;
    if (e.key === 'Home') { next = 0; }
    else if (e.key === 'End') { next = links.length - 1; }
    else {
      var forward = (e.key === 'ArrowLeft') === rtl;
      next = (i + (forward ? 1 : -1) + links.length) % links.length;
    }
    e.preventDefault();
    links[next].focus();
  }

  var openItem = null;
  var openTimer = null;
  function closeHint() {
    if (openItem) { openItem.classList.remove('is-hint-open'); openItem = null; }
    clearTimeout(openTimer);
  }
  var touchAt = 0;
  function onPointerDown(e) { touchAt = e.pointerType === 'touch' ? Date.now() : 0; }
  function onClick(e) {
    var a = e.target.closest ? e.target.closest('a.is-fallback') : null;
    var byTouch = e.detail > 0 && touchAt > 0 && Date.now() - touchAt < 1500;
    touchAt = 0;
    if (!a || !byTouch || a === openItem) { closeHint(); return; }
    e.preventDefault();
    closeHint();
    openItem = a;
    place(a);
    a.classList.add('is-hint-open');
    openTimer = setTimeout(closeHint, 5000);
  }

  /**
   * B3-5: the inactive flag's name is an overlay capsule that opens toward one side of the
   * flag (the CSS default for the pill's place). When that side would hide another flag of
   * the same pill or run off the screen, open it toward the other side, or under the flag
   * when neither side has room. Measured on each hover / focus / tap, so it follows the
   * current width; only an absolutely placed capsule is touched (never the drawer).
   */
  function place(a) {
    if (!a || a.getAttribute('aria-current') === 'page') { return; }
    var nav = a.closest('[data-es-lsw]');
    var name = a.querySelector('.es-lsw__name');
    if (!nav || !name || window.getComputedStyle(name).position !== 'absolute') { return; }
    var flags = Array.prototype.slice.call(nav.querySelectorAll('.es-lsw__item')).filter(function (x) { return x !== a; }).map(function (x) {
      return (x.querySelector('.es-lsw__flag') || x.querySelector('.es-lsw__code') || x).getBoundingClientRect();
    });
    var vw = document.documentElement.clientWidth || window.innerWidth;
    var fits = function () {
      var r = name.getBoundingClientRect();
      if (r.left < 0 || r.right > vw) { return false; }
      for (var i = 0; i < flags.length; i++) {
        var f = flags[i];
        if (Math.min(r.right, f.right) - Math.max(r.left, f.left) > 1 && Math.min(r.bottom, f.bottom) - Math.max(r.top, f.top) > 1) { return false; }
      }
      return true;
    };
    a.removeAttribute('data-grow');
    if (fits()) { return; }
    // Physical sides first, then mapped to the item's own inline direction for the CSS.
    var rtl = window.getComputedStyle(a).direction === 'rtl';
    var anchor = function (side) { return (side === 'right') === rtl ? 'from-start' : 'from-end'; };
    var item = a.getBoundingClientRect();
    var opensLeft = name.getBoundingClientRect().left < item.left - 1;
    var tries = opensLeft
      ? [anchor('left'), 'below-' + anchor('right'), 'below-' + anchor('left')]
      : [anchor('right'), 'below-' + anchor('left'), 'below-' + anchor('right')];
    for (var t = 0; t < tries.length; t++) {
      a.setAttribute('data-grow', tries[t]);
      if (fits()) { return; }
    }
    a.removeAttribute('data-grow');
  }
  function onEnter(e) {
    var a = e.target.closest ? e.target.closest('.es-lsw__item') : null;
    if (a && !(e.relatedTarget && a.contains(e.relatedTarget))) { place(a); }
  }

  function init() {
    var navs = document.querySelectorAll('[data-es-lsw]');
    for (var k = 0; k < navs.length; k++) {
      navs[k].addEventListener('keydown', onKey);
      if (navs[k].getAttribute('data-es-lsw') !== 'drawer') {
        navs[k].addEventListener('pointerdown', onPointerDown);
        navs[k].addEventListener('mouseover', onEnter);
        navs[k].addEventListener('focusin', onEnter);
        navs[k].addEventListener('click', onClick);
      }
    }
    document.addEventListener('click', function (e) {
      if (openItem && !openItem.contains(e.target)) { closeHint(); }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
