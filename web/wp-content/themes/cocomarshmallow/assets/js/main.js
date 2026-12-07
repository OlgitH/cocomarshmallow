(function () {
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('primary-nav');
  if (!toggle || !nav) return;

  function set(open) {
    toggle.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('nav-open', open);
  }

  toggle.addEventListener('click', function () {
    set(toggle.getAttribute('aria-expanded') !== 'true');
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      set(false);
      toggle.focus();
    }
  });

  // Reset when growing past the mobile breakpoint.
  window.matchMedia('(min-width: 56em)').addEventListener('change', function (e) {
    if (e.matches) set(false);
  });
})();

// Keep the desktop menu on one line: shrink its text only when it would otherwise not fit.
(function () {
  var inner = document.querySelector('.site-header__inner');
  var nav = document.getElementById('primary-nav');
  if (!inner || !nav) return;
  var desktop = window.matchMedia('(min-width: 56em)');

  function fit() {
    var scale = 1;
    nav.style.removeProperty('--nav-scale');
    if (!desktop.matches) return;
    while (inner.scrollWidth > inner.clientWidth + 1 && scale > 0.55) {
      scale = Math.round((scale - 0.02) * 100) / 100;
      nav.style.setProperty('--nav-scale', scale);
    }
  }

  fit();
  window.addEventListener('resize', fit);
  window.addEventListener('load', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
})();

// Accessible tabs (e.g. Activities / Colouring sheets). Without JS every panel is shown under its own heading.
(function () {
  document.querySelectorAll('[data-tabs]').forEach(function (root) {
    var list = root.querySelector('[role="tablist"]');
    if (!list) return;
    var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
    var panels = tabs.map(function (t) { return document.getElementById(t.getAttribute('aria-controls')); });
    list.hidden = false;
    root.classList.add('tabs--js');

    function select(i, focus) {
      tabs.forEach(function (t, n) {
        var on = n === i;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        panels[n].hidden = !on;
      });
      if (focus) tabs[i].focus();
    }

    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () {
        select(i);
        if (history.replaceState) history.replaceState(null, '', '#' + t.id.replace('tab-', ''));
      });
      t.addEventListener('keydown', function (e) {
        var n = null;
        if (e.key === 'ArrowRight') n = (i + 1) % tabs.length;
        else if (e.key === 'ArrowLeft') n = (i - 1 + tabs.length) % tabs.length;
        else if (e.key === 'Home') n = 0;
        else if (e.key === 'End') n = tabs.length - 1;
        if (n !== null) { e.preventDefault(); select(n, true); }
      });
    });

    var start = 0;
    var hash = location.hash.replace('#', '');
    tabs.forEach(function (t, i) { if (t.id === 'tab-' + hash) start = i; });
    select(start);
  });
})();

// Art gallery: open artwork larger in a dialog.
(function () {
  var dlg = document.querySelector('.art-dialog');
  if (!dlg || typeof dlg.showModal !== 'function') return;
  var img = dlg.querySelector('img');
  document.querySelectorAll('[data-art-full]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      img.src = a.getAttribute('data-art-full');
      img.alt = a.getAttribute('data-art-alt') || '';
      dlg.showModal();
    });
  });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();

/* Homepage carousel: slides are moved by the buttons, dots, arrow keys or a horizontal swipe. The track never scrolls by itself,
   so it cannot trap the page's vertical scrolling. No auto-play. */
(function () {
  document.querySelectorAll('[data-carousel]').forEach(function (root) {
    var track = root.querySelector('.carousel__track');
    var slides = root.querySelectorAll('.carousel__slide');
    var dots = root.querySelectorAll('[data-carousel-dot]');
    var hero = root.closest('.hero');
    var current = 0;
    if (!track || slides.length < 2) return;

    function show(i, focusFirst) {
      current = (i + slides.length) % slides.length;
      track.scrollTo({ left: current * track.clientWidth });
      dots.forEach(function (d, n) { if (n === current) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
      slides.forEach(function (sl, n) { if (n === current) sl.removeAttribute('inert'); else sl.setAttribute('inert', ''); });
      var sw = slides[current].getAttribute('data-swatch');
      if (hero && sw) {
        Array.prototype.filter.call(hero.classList, function (c) { return c.indexOf('swatch--') === 0; }).forEach(function (c) { hero.classList.remove(c); });
        sw.split(' ').forEach(function (c) { if (c) hero.classList.add(c); });
      }
    }
    var prev = root.querySelector('[data-carousel-prev]');
    var next = root.querySelector('[data-carousel-next]');
    if (prev) prev.addEventListener('click', function () { show(current - 1); });
    if (next) next.addEventListener('click', function () { show(current + 1); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(Number(d.getAttribute('data-carousel-dot'))); }); });
    root.addEventListener('keydown', function (e) {
      if (e.target.closest('input, textarea, select')) return;
      if (e.key === 'ArrowRight') show(current + 1);
      if (e.key === 'ArrowLeft') show(current - 1);
    });

    // Swipe: only a clearly horizontal gesture changes slide; vertical gestures scroll the page as normal.
    var x0 = 0, y0 = 0;
    track.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    track.addEventListener('touchend', function (e) {
      var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) show(current + (dx < 0 ? 1 : -1));
    }, { passive: true });
    window.addEventListener('resize', function () { track.scrollTo({ left: current * track.clientWidth, behavior: 'instant' }); });
    // S-curve between slides: --wave is 0 when a slide is at rest and rises to 1 halfway through a change,
    // so the edge is only curved while moving and each slide is full-bleed colour at rest.
    track.addEventListener('scroll', function () {
      var f = track.scrollLeft / track.clientWidth, p = f - Math.floor(f);
      track.style.setProperty('--wave', p < 0.002 || p > 0.998 ? '0' : Math.sin(p * Math.PI).toFixed(3));
    }, { passive: true });
    show(0);
  });
})();

/* Book page gallery: WooCommerce's slider (FlexSlider) builds the thumbnail list after load. Add the same hand-drawn
   previous/next arrows as the homepage carousel; they just click the neighbouring thumbnail. */
(function () {
  var arrow = function (dir) {
    var d = dir === 'left'
      ? 'M20.5 4.5C17.8 9.2 13.4 14.6 7.2 20.4C12.9 25.1 17.1 30.3 20.9 35.6'
      : 'M7.5 4.5C10.2 9.2 14.6 14.6 20.8 20.4C15.1 25.1 10.9 30.3 7.1 35.6';
    return '<svg class="hand-arrow" viewBox="0 0 28 40" width="28" height="40" aria-hidden="true" focusable="false"><path d="' + d + '" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  };
  function setup(gallery) {
    var thumbs = gallery.querySelector('.flex-control-thumbs');
    var viewport = gallery.querySelector('.flex-viewport');
    if (!thumbs || !viewport || gallery.querySelector('.gallery-btn')) return;
    var items = thumbs.querySelectorAll('li');
    if (items.length < 2) return;
    function go(step) {
      var list = Array.prototype.slice.call(thumbs.querySelectorAll('li'));
      var i = list.findIndex(function (li) { return li.querySelector('img.flex-active'); });
      var t = list[(i + step + list.length) % list.length].querySelector('img');
      if (t) t.click();
    }
    // Thumbnails: tap/click or Enter/Space moves the slider to that picture (drives the slider directly, so it also works on touch).
    var fs = window.jQuery && window.jQuery(gallery).data('flexslider');
    thumbs.querySelectorAll('li').forEach(function (li, n) {
      var img = li.querySelector('img');
      if (!img) return;
      img.setAttribute('tabindex', '0'); img.setAttribute('role', 'button'); img.setAttribute('aria-label', 'Show picture ' + (n + 1));
      var pick = function (e) {
        if (!fs || !fs.flexAnimate) return;
        e.preventDefault(); e.stopImmediatePropagation();
        fs.flexAnimate(n, true);
      };
      img.addEventListener('click', pick, true);
      img.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') pick(e); });
    });
    [['left', -1, 'Previous picture'], ['right', 1, 'Next picture']].forEach(function (b) {
      var btn = document.createElement('button');
      btn.type = 'button'; btn.className = 'gallery-btn gallery-btn--' + (b[0] === 'left' ? 'prev' : 'next');
      btn.setAttribute('aria-label', b[2]); btn.innerHTML = arrow(b[0]);
      btn.addEventListener('click', function () { go(b[1]); });
      viewport.appendChild(btn);
    });
  }
  function init() {
    document.querySelectorAll('.woocommerce-product-gallery').forEach(function (g) {
      setup(g);
      if (!g.querySelector('.gallery-btn')) new MutationObserver(function (_, o) { setup(g); if (g.querySelector('.gallery-btn')) o.disconnect(); }).observe(g, { childList: true, subtree: true });
    });
  }
  init();
})();
