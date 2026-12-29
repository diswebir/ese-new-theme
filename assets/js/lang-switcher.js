/**
 * Header language switcher (#33): arrow keys, Home and End move focus between the
 * three language links of a switcher; Tab still leaves it as usual.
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

  function init() {
    var navs = document.querySelectorAll('[data-es-lsw]');
    for (var k = 0; k < navs.length; k++) {
      navs[k].addEventListener('keydown', onKey);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
