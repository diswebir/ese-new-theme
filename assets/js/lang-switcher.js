/**
 * Header language switcher (#33): arrow keys, Home and End move focus between the
 * three language links of a switcher; Tab still leaves it as usual.
 *
 * Touch (B2-17): a device without hover cannot see what the orange dot on a fallback
 * flag means, so in the bar pill the first tap on such a flag shows its name and hint
 * and a second tap follows the link. Flags with a real twin page navigate at once.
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
  function onClick(e) {
    var a = e.target.closest ? e.target.closest('a.is-fallback') : null;
    var noHover = window.matchMedia && window.matchMedia('(hover: none)').matches;
    if (!a || !noHover || a === openItem) { closeHint(); return; }
    e.preventDefault();
    closeHint();
    openItem = a;
    a.classList.add('is-hint-open');
    openTimer = setTimeout(closeHint, 5000);
  }

  function init() {
    var navs = document.querySelectorAll('[data-es-lsw]');
    for (var k = 0; k < navs.length; k++) {
      navs[k].addEventListener('keydown', onKey);
      if (navs[k].getAttribute('data-es-lsw') !== 'drawer') { navs[k].addEventListener('click', onClick); }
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
