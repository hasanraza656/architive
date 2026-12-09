/* Order workspace: the "Details" toggle (slide-out side panel, hidden by default) and the conversation height that fills the screen.
   Markup: resources/views/portal/shared/workspace.blade.php, styles: portal-workspace.css */
(function () {
  'use strict';
  var ws = document.querySelector('[data-ws]');
  if (!ws) { return; }
  var btn = ws.querySelector('[data-ws-toggle]');
  var side = ws.querySelector('.ws__side');
  var bar = ws.querySelector('.wsbar');
  if (!btn || !side || !bar) { return; }

  var drawerMq = window.matchMedia('(max-width: 1199.98px)');
  var isDrawer = function () { return drawerMq.matches; };
  var isOpen = function () { return ws.classList.contains('is-side'); };

  /* The conversation grows to the bottom of the screen (page does not need to scroll to reach the message box). */
  var fitTimer = 0;
  function fit() {
    if (window.innerWidth < 768) { ws.style.removeProperty('--ws-chat-h'); return; }
    var top = bar.getBoundingClientRect().bottom + window.pageYOffset + 16;   // 16 = the gap under the tabs
    var h = Math.round(window.innerHeight - top - 16);
    ws.style.setProperty('--ws-chat-h', Math.max(520, Math.min(1100, h)) + 'px');
  }
  function fitSoon() { window.clearTimeout(fitTimer); fitTimer = window.setTimeout(fit, 60); }

  function set(open, moveFocus) {
    ws.classList.toggle('is-side', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-label', open ? 'Hide the order details' : 'Show the order details');
    document.body.classList.toggle('ws-lock', open && isDrawer());
    if (moveFocus && isDrawer()) {
      if (open) { var c = side.querySelector('[data-ws-close]'); if (c) { window.setTimeout(function () { c.focus(); }, 60); } }
      else { btn.focus(); }
    }
  }

  btn.addEventListener('click', function () { set(!isOpen(), true); });
  ws.addEventListener('click', function (e) {
    var close = e.target.closest ? e.target.closest('[data-ws-close]') : null;
    if (close && isOpen()) { set(false, true); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && isOpen() && isDrawer()) { set(false, true); }
  });
  var onMq = function () { document.body.classList.toggle('ws-lock', isOpen() && isDrawer()); fitSoon(); };
  if (drawerMq.addEventListener) { drawerMq.addEventListener('change', onMq); } else if (drawerMq.addListener) { drawerMq.addListener(onMq); }

  btn.setAttribute('aria-label', 'Show the order details');
  window.addEventListener('resize', fitSoon);
  window.addEventListener('load', fitSoon);
  document.addEventListener('portal:tab', fitSoon);
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fitSoon); }
  if (window.ResizeObserver) { new ResizeObserver(fitSoon).observe(document.querySelector('.ohead') || bar); }
  fit();
})();
