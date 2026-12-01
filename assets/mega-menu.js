/* Category Mega Menu for Astra: desktop opens on hover (CSS); touch screens and the phone menu open on the
   first tap and follow the link on the second. */
(function () {
  if (!document.querySelector('.acmm-li')) return;
  var touch = false;
  document.addEventListener('pointerdown', function (e) { touch = e.pointerType !== 'mouse'; }, true);
  var inPhoneMenu = function (el) { return !!el.closest('.ast-builder-menu-mobile'); };
  var kids = function (el, sel) { return Array.prototype.filter.call(el.children, function (c) { return c.matches(sel); }); };

  /* keep the desktop panel inside the window */
  var place = function (li) {
    var p = kids(li, '.acmm')[0];
    if (!p || inPhoneMenu(li)) return;
    p.style.setProperty('--acmm-x', '0px');
    var r = p.getBoundingClientRect(), vw = document.documentElement.clientWidth, x = 0;
    if (r.right > vw - 16) x = vw - 16 - r.right;
    if (r.left + x < 16) x = 16 - r.left;
    p.style.setProperty('--acmm-x', x + 'px');
  };
  var setTop = function (li, on) {
    li.classList.toggle('is-open', on);
    var b = kids(li, '.acmm__open')[0];
    if (b) b.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (on) place(li);
  };
  var closeOthers = function (keep) {
    Array.prototype.forEach.call(document.querySelectorAll('.acmm-li.is-open'), function (li) { if (li !== keep) setTop(li, false); });
  };
  /* desktop: the hovered or focused category shows its subcategories */
  var activate = function (li) {
    kids(li.parentElement, 'li').forEach(function (x) { x.classList.toggle('is-active', x === li); });
  };

  Array.prototype.forEach.call(document.querySelectorAll('.acmm-li'), function (top) {
    top.addEventListener('mouseenter', function () { place(top); });
    top.addEventListener('focusin', function () { place(top); });
    Array.prototype.forEach.call(top.querySelectorAll('.acmm__l1 > li'), function (li) {
      var t = 0;
      li.addEventListener('mouseenter', function () { clearTimeout(t); t = setTimeout(function () { activate(li); }, 60); });
      li.addEventListener('mouseleave', function () { clearTimeout(t); });
      li.addEventListener('focusin', function () { activate(li); });
    });
  });

  document.addEventListener('click', function (e) {
    var el = e.target.closest('.acmm__open, .acmm-li a');
    if (!el) {
      if (!e.target.closest('.acmm-li')) closeOthers(null);
      return;
    }
    var top = el.closest('.acmm-li'), phone = inPhoneMenu(top);
    if (el.classList.contains('acmm__open')) {           // the arrow only opens and closes
      e.preventDefault();
      closeOthers(top);
      setTop(top, !top.classList.contains('is-open'));
      return;
    }
    if (el.parentElement === top) {                        // the top-level shop / brands link itself
      if ((phone || touch) && !top.classList.contains('is-open')) {
        e.preventDefault();
        closeOthers(top);
        setTop(top, true);
      }
      return;
    }
    var li = el.parentElement;
    if (!li.classList.contains('has-kids')) return;        // a leaf: just go
    if (phone) {
      if (!li.classList.contains('is-open')) {             // first tap opens, second tap goes
        e.preventDefault();
        kids(li.parentElement, 'li').forEach(function (x) { if (x !== li) x.classList.remove('is-open'); });
        li.classList.add('is-open');
      }
      return;
    }
    if (touch && li.parentElement.classList.contains('acmm__l1') && !li.classList.contains('is-active')) {
      e.preventDefault();                                  // tablet: first tap shows the subcategories
      activate(li);
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeOthers(null);
  });
  window.addEventListener('resize', function () {
    Array.prototype.forEach.call(document.querySelectorAll('.acmm-li.is-open'), place);
  });

  /* Astra keeps two copies of the desktop header: the one in the page and #ast-fixed-header, which slides in at the
     top once the page scrolls. An open panel moves to whichever copy is on screen, keeping the category it showed. */
  var desk = function () { return document.querySelectorAll('.ast-builder-menu-1 .acmm-li'); };
  var onScreen = function (li) {
    if (!li.offsetParent || getComputedStyle(li).visibility === 'hidden') return false;
    var r = li.getBoundingClientRect();
    return r.top >= -1 && r.bottom > 0 && r.bottom <= window.innerHeight;
  };
  var shown = function (li) {
    return !li.classList.contains('acmm-off') &&
      (li.classList.contains('is-open') || li.matches(':hover') || li.matches(':focus-within'));
  };
  var activeIndex = function (li) {
    var l1 = li.querySelector('.acmm__l1');
    return l1 ? kids(l1, 'li').findIndex(function (x) { return x.classList.contains('is-active'); }) : -1;
  };
  /* the panel stays where it is until the other copy is fully on screen, then moves across in one step */
  var sync = function () {
    Array.prototype.forEach.call(desk(), function (li) {
      if (li.classList.contains('acmm-off') && onScreen(li) && !li.matches(':hover')) li.classList.remove('acmm-off');
      if (!shown(li) || onScreen(li)) return;
      var kind = li.classList.contains('acmm-li--shop') ? 'shop' : 'brands';
      var twin = Array.prototype.filter.call(document.querySelectorAll('.ast-builder-menu-1 .acmm-li--' + kind), function (x) {
        return x !== li && onScreen(x);
      })[0];
      if (!twin) return;
      var idx = activeIndex(li), l1 = twin.querySelector('.acmm__l1');
      li.classList.add('acmm-off');                         // hidden until the pointer leaves it
      setTop(li, false);
      if (li.contains(document.activeElement)) document.activeElement.blur();
      if (l1 && idx > -1 && kids(l1, 'li')[idx]) activate(kids(l1, 'li')[idx]);
      twin.classList.remove('acmm-off');
      setTop(twin, true);
    });
  };
  var queued = false, settle = 0, settle2 = 0;
  window.addEventListener('scroll', function () {
    if (!queued) { queued = true; requestAnimationFrame(function () { queued = false; sync(); }); }
    clearTimeout(settle); clearTimeout(settle2);
    settle = setTimeout(sync, 350);                         // again once the header has finished sliding in or out
    settle2 = setTimeout(sync, 800);
  }, { passive: true });
  var fixed = document.getElementById('ast-fixed-header');
  if (fixed) fixed.addEventListener('transitionend', sync);
  Array.prototype.forEach.call(desk(), function (li) {
    li.addEventListener('mouseleave', function () {
      li.classList.remove('acmm-off');
      if (li.classList.contains('is-open') && !touch) setTop(li, false);   // an opened panel closes when the pointer leaves it
    });
  });
})();
