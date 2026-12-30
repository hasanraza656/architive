/* Renovations page: the top slideshow and the three-layout switcher. Without this script the first slide and first layout show. */
(function () {
  'use strict';
  var all = function (s, r) { return Array.prototype.slice.call(r.querySelectorAll(s)); };
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var show = document.querySelector('[data-rn-show]');
  if (show) {
    var slides = all('[data-slide]', show), tabs = all('[data-go]', show), pause = show.querySelector('[data-pause]');
    var cur = 0, timer = null, stopped = !!calm, held = false, TIME = 6000;
    show.style.setProperty('--time', TIME + 'ms');
    var go = function (n) {
      cur = (n + slides.length) % slides.length;
      slides.forEach(function (s, i) { s.classList.toggle('is-on', i === cur); });
      tabs.forEach(function (t, i) {
        t.classList.toggle('is-on', i === cur);
        if (i === cur) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
      });
      plan();
    };
    var plan = function () {
      clearTimeout(timer);
      var running = !stopped && !held && !document.hidden;
      show.classList.remove('is-running');
      if (!running) return;
      void show.offsetWidth;   // restart the progress line
      show.classList.add('is-running');
      timer = setTimeout(function () { go(cur + 1); }, TIME);
    };
    var label = function () { pause.textContent = stopped ? 'Play' : 'Pause'; pause.setAttribute('aria-pressed', stopped ? 'true' : 'false'); };
    tabs.forEach(function (t) { t.addEventListener('click', function () { go(+t.getAttribute('data-go')); }); });
    pause.addEventListener('click', function () { stopped = !stopped; label(); plan(); });
    var reel = show.querySelector('.rn-reel__list');
    reel.addEventListener('mouseenter', function () { held = true; plan(); });
    reel.addEventListener('mouseleave', function () { held = false; plan(); });
    var x = null;
    show.addEventListener('touchstart', function (e) { x = e.touches[0].clientX; }, { passive: true });
    show.addEventListener('touchend', function (e) {
      if (x === null) return;
      var d = e.changedTouches[0].clientX - x; x = null;
      if (Math.abs(d) > 50) go(cur + (d < 0 ? 1 : -1));
    }, { passive: true });
    document.addEventListener('visibilitychange', plan);
    label(); plan();
  }

  var pick = document.querySelector('[data-rn-pick]');
  if (pick) {
    var btns = all('[data-tab]', pick), panes = all('[data-pane]', pick);
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        var n = b.getAttribute('data-tab');
        btns.forEach(function (o) { var on = o === b; o.classList.toggle('is-on', on); o.setAttribute('aria-pressed', on ? 'true' : 'false'); });
        panes.forEach(function (p) { p.classList.toggle('is-on', p.getAttribute('data-pane') === n); });
      });
    });
  }
})();
