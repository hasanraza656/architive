/* ==========================================================================
   Architive – page-specific interactive widgets.
   Each block is guarded: it only runs when its markup exists on the page.
   ========================================================================== */
(function ($, window, document) {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var raf = window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); };

  function inView(el, cb, threshold) {
    if (!('IntersectionObserver' in window)) { cb(); return; }
    var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { io.disconnect(); cb(); } }, { threshold: threshold || 0.35 });
    io.observe(el);
  }

  /* ---- "Split vs one team" diagram ---------------------------------------- */
  $('[data-unify]').each(function () {
    var $u = $(this), touched = false;
    function set(state) {
      $u.attr('data-state', state);
      $u.find('[data-state-btn]').each(function () {
        var on = $(this).data('state-btn') === state;
        $(this).toggleClass('is-active', on).attr('aria-pressed', on);
      });
      $u.find('[data-cap]').each(function () { $(this).prop('hidden', $(this).data('cap') !== state); });
    }
    $u.on('click', '[data-state-btn]', function () { touched = true; set($(this).data('state-btn')); });
    set('split');
    if (!reduceMotion) { inView(this, function () { setTimeout(function () { if (!touched) { set('one'); } }, 1900); }, 0.5); }
  });

  /* ---- Before / after compare --------------------------------------------- */
  $('[data-compare]').each(function () {
    var el = this, $c = $(el), $r = $c.find('.compare__range');
    function set(v) { el.style.setProperty('--pos', v + '%'); }
    $r.on('input change', function () { $c.removeClass('is-intro'); set(this.value); });
    if (!reduceMotion) {
      set(8); $c.addClass('is-intro');
      inView(el, function () {
        setTimeout(function () { set(58); setTimeout(function () { set(50); }, 1500); setTimeout(function () { $c.removeClass('is-intro'); }, 3000); }, 350);
      }, 0.4);
    }
    // Re-run layout when a hidden Bootstrap tab becomes visible.
    $(document).on('shown.bs.tab', function () { set($r.val()); });
  });

  /* ---- CAD layer toggles --------------------------------------------------- */
  $('[data-layers]').on('click', '.layer', function () {
    var $b = $(this), on = !$b.hasClass('is-on'), key = $b.data('layer');
    $b.toggleClass('is-on', on).attr('aria-pressed', on);
    $('[data-layer-group="' + key + '"]').toggleClass('is-off', !on);
  });

  /* ---- Services picker: choosing a situation opens the enquiry form with it pre-selected ---- */
  $('[data-picker]').on('click', '.picker__opt', function () {
    var $o = $(this);
    $o.closest('[data-picker]').find('.picker__opt').attr('aria-pressed', false); $o.attr('aria-pressed', true);
    if (window.architiveEnquiry) { window.architiveEnquiry.open({ service: $o.data('svc'), topic: $.trim($o.text()) }); }
  });

  /* ---- Collaboration filters ------------------------------------------------ */
  $('.filters').each(function () {
    var $f = $(this), $rows = $('.collab-row');
    $f.on('click', 'button', function () {
      var k = $(this).data('filter');
      $f.find('button').removeClass('is-active'); $(this).addClass('is-active');
      $rows.each(function () { $(this).toggleClass('is-hidden', k !== 'all' && $(this).data('kind') !== k); });
    });
  });

  /* ---- Vertical timeline progress ------------------------------------------- */
  $('[data-vsteps]').each(function () {
    var el = this;
    function update() {
      var r = el.getBoundingClientRect(), vh = window.innerHeight;
      var p = (vh * 0.55 - r.top) / r.height;
      el.style.setProperty('--p', Math.max(0, Math.min(1, p)).toFixed(3));
    }
    $(window).on('scroll resize', function () { raf(update); }); update();
  });

  /* ---- Time-zone widget ------------------------------------------------------- */
  $('[data-tz]').each(function () {
    var $t = $(this), $region = $t.find('[data-tz-region]'), $slider = $t.find('[data-tz-slider]');
    var $you = $t.find('[data-tz-bar="you"]'), $studio = $t.find('[data-tz-bar="studio"]');
    var OPEN = [9, 17], STUDIO_PKT = [9, 18], PKT = 5;
    function pad(n) { return (n < 10 ? '0' : '') + n + ':00'; }
    function mod(n) { return ((n % 24) + 24) % 24; }
    function seg($bar, from, to) {            // draw a (possibly midnight-wrapping) segment on a 24h bar
      from = mod(from); to = mod(to);
      function add(a, b) { $('<i></i>').css({ left: (a / 24 * 100) + '%', width: ((b - a) / 24 * 100) + '%' }).appendTo($bar); }
      $bar.empty();
      if (from < to) { add(from, to); } else { add(from, 24); add(0, to); }
    }
    function render() {
      var off = parseInt($region.val(), 10), h = parseInt($slider.val(), 10);
      var studioHour = mod(h - off + PKT);                 // local hour -> UTC -> Pakistan time
      seg($you, OPEN[0], OPEN[1]);
      seg($studio, STUDIO_PKT[0] - PKT + off, STUDIO_PKT[1] - PKT + off);
      $t.find('[data-tz-local]').text(pad(h));
      $t.find('[data-tz-studio]').text(pad(studioHour) + ' PKT');
      $t.find('[data-tz-marker]')[0].style.setProperty('--h', h);
      var officeOpen = h >= OPEN[0] && h < OPEN[1], studioOpen = studioHour >= STUDIO_PKT[0] && studioHour < STUDIO_PKT[1], msg;
      if (officeOpen && studioOpen) { msg = '<b>Both online.</b> A good moment to brief and review together.'; }
      else if (officeOpen) { msg = '<b>Your office is open.</b> The studio is offline—send today\'s well-defined tasks before you finish for the day.'; }
      else if (studioOpen) { msg = '<b>Your office is closed. The studio is working.</b> A suitable redline or model update can be ready for your morning.'; }
      else { msg = '<b>Both offline.</b> Work queues for the start of the studio day.'; }
      $t.find('[data-tz-status]').html(msg);
    }
    $region.add($slider).on('input change', render); render();
  });

  /* ---- reCAPTCHA v2 widget: loaded lazily, rendered once visible --------------- */
  window.architiveCaptcha = function () {       // Google calls this once its script is ready; we also call it when a form becomes visible
    if (!window.grecaptcha || !grecaptcha.render) { return; }
    $('[data-captcha]').each(function () {
      var el = this;
      if (el._wid !== undefined || !$(el).is(':visible')) { return; }
      var w = $(el).parent().width();
      el._wid = grecaptcha.render(el, {
        sitekey: $(el).data('sitekey'),
        theme: document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light',
        size: (w && w < 306) ? 'compact' : 'normal',          // keeps it inside narrow phone screens
        callback: function () { $(el).closest('form').find('[data-err-for="captcha"]').text(''); }
      });
    });
  };
  window.architiveCaptchaLoad = function () {
    if (!$('[data-captcha]').length) { return; }
    if (window.grecaptcha && grecaptcha.render) { window.architiveCaptcha(); return; }
    if (window._captchaLoading) { return; }
    window._captchaLoading = true;
    var s = document.createElement('script');
    s.src = 'https://www.google.com/recaptcha/api.js?onload=architiveCaptcha&render=explicit'; s.async = true; s.defer = true;
    document.head.appendChild(s);
  };
  $(function () { if ($('.enquiry-card [data-captcha]:visible').length) { window.architiveCaptchaLoad(); } });   // the full form on /contact/

  /* ---- Contact form --------------------------------------------------------- */
  $('[data-contact-form]').each(function () {
    var form = this, $f = $(form);
    function setErr(name, msg) {
      $f.find('[data-err-for="' + name + '"]').text(msg || '');
      $f.find('[name="' + name + '"]').attr('aria-invalid', msg ? 'true' : null);
    }
    function validate() {
      var ok = true, v = function (n) { return $.trim($f.find('[name="' + n + '"]').val() || ''); };
      ['name', 'email', 'message', 'consent', 'captcha'].forEach(function (n) { setErr(n, ''); });   // (file errors are set when files are added)
      if (!v('name')) { setErr('name', 'Please tell us your name.'); ok = false; }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('email'))) { setErr('email', 'Please enter a valid email address.'); ok = false; }
      if (v('message').length < 10) { setErr('message', 'A little more detail helps—at least 10 characters.'); ok = false; }
      if (!$f.find('[name="consent"]').is(':checked')) { setErr('consent', 'Please confirm you agree to be contacted about this enquiry.'); ok = false; }
      var $cap = $f.find('[data-captcha]');
      if ($cap.length && !(window.grecaptcha && $cap[0]._wid !== undefined && grecaptcha.getResponse($cap[0]._wid))) {
        setErr('captcha', 'Please tick “I’m not a robot” to continue.'); ok = false;
      }
      return ok;
    }
    /* ---- file attachments: up to 5 files, 10 MB each, no executables (the server checks again) ---- */
    var $drop = $f.find('[data-files-drop]'), $fin = $f.find('[data-files-input]'), $flist = $f.find('[data-files-list]'),
        dt = window.DataTransfer ? new DataTransfer() : null, MAXF = 5, MAXB = 10 * 1048576, BLOCK = /\.(php|phtml|phar|exe|bat|cmd|com|sh|js|vbs|msi|jar|dll|scr|html?)$/i;
    function fmtSize(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
    function renderFiles() {
      $flist.empty();
      if (!dt) { return; }
      Array.prototype.forEach.call(dt.files, function (file, i) {
        var $li = $('<li>').append($('<span>').text(file.name), $('<small>').text(fmtSize(file.size)),
          $('<button type="button">').attr('aria-label', 'Remove ' + file.name).html('&times;').on('click', function () {
            var n = new DataTransfer(); Array.prototype.forEach.call(dt.files, function (x, k) { if (k !== i) { n.items.add(x); } });
            dt = n; $fin[0].files = dt.files; renderFiles(); setErr('files', '');
          }));
        $flist.append($li);
      });
    }
    function addFiles(files) {
      if (!dt) { return; }
      var problem = '';
      Array.prototype.forEach.call(files, function (file) {
        if (dt.files.length >= MAXF) { problem = 'You can attach up to ' + MAXF + ' files.'; return; }
        if (file.size > MAXB) { problem = '“' + file.name + '” is over 10 MB. Please share a link for larger files.'; return; }
        if (BLOCK.test(file.name)) { problem = '“' + file.name + '” is not an allowed file type. Please send it as a .zip.'; return; }
        dt.items.add(file);
      });
      $fin[0].files = dt.files; renderFiles(); setErr('files', problem);
    }
    if ($fin.length && dt) {
      $fin.on('change', function () { addFiles(Array.prototype.slice.call($fin[0].files)); });
      $drop.on('dragover', function (e) { e.preventDefault(); $drop.addClass('is-over'); }).on('dragleave drop', function () { $drop.removeClass('is-over'); })
           .on('drop', function (e) { e.preventDefault(); addFiles(e.originalEvent.dataTransfer.files); });
      $f.on('reset', function () { dt = new DataTransfer(); renderFiles(); });
    }
    function resetCaptcha() { var $c = $f.find('[data-captcha]'); if ($c.length && window.grecaptcha && $c[0]._wid !== undefined) { grecaptcha.reset($c[0]._wid); } }
    $f.on('input change', 'input, textarea', function () { if (this.name && $(this).attr('aria-invalid')) { setErr(this.name, ''); } });
    $f.on('submit', function (e) {
      var $err = $f.find('[data-form-error]').prop('hidden', true);
      if (!validate()) {
        e.preventDefault();
        var $first = $f.find('[aria-invalid="true"]').first(); if ($first.length) { $first.trigger('focus'); }
        return;
      }
      if (!window.fetch) { return; }       // fall back to a normal POST
      e.preventDefault();
      $f.addClass('is-loading');
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (res) { return res.json().then(function (data) { return { res: res, data: data }; }); })
        .then(function (o) {
          $f.removeClass('is-loading');
          resetCaptcha();
          if (o.res.ok) {
            var $s = $f.closest('.enquiry-card').find('[data-success]'); $s.find('[data-success-text]').text(o.data.message || '');
            if (o.data.request) {            // a request was opened: show its number and invite them to the client area
              $s.find('[data-success-ref]').text(o.data.request).prop('hidden', false);
              $s.find('[data-success-next]').prop('hidden', false);
              $s.find('[data-success-portal]').attr('href', o.data.portal_url).prop('hidden', false);
            }
            // One successful inquiry = one lead event for every platform (data layer + GA4 / Google Ads / Meta in direct mode). The request number is the
            // unique id; the server already stored the lead. Form type and service come from the server's answer, so they are the real values.
            if (window.architiveLead) {   // no request number only if the database step failed and the enquiry went by e-mail: still one lead, with a one-off id
              var li = o.data.lead || {};
              window.architiveLead({ id: o.data.request || ('web-' + Date.now().toString(36)), form_type: li.form_type || $f.find('[name="form_type"]').val() || 'contact', service_type: li.service_type, form_id: li.form_id || $f.data('formName') || 'enquiry', record_type: li.record_type, email: $.trim($f.find('[name="email"]').val() || '') });
            }
            var thanks = $f.data('thanks');   // ad landing pages continue to the thank-you page
            if (thanks) {
              try { sessionStorage.setItem('architive-lead', o.data.request || '1'); } catch (e) {}   // lets /thank-you/ confirm a real submission
              setTimeout(function () { location.href = thanks + (o.data.request ? '?ref=' + encodeURIComponent(o.data.request) : ''); }, 600);
              return;
            }
            if (window.architiveOaiLead) { window.architiveOaiLead(o.data.request); }   // OpenAI lead_created (forms that stay on the page)
            form.reset();
            $f.prop('hidden', true); $s.prop('hidden', false).addClass('is-shown');
            if (!$f.closest('.modal').length) { $s[0].scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' }); }
          } else if (o.res.status === 422 && o.data.errors) {
            $.each(o.data.errors, function (k, msgs) { setErr(k === 'g-recaptcha-response' ? 'captcha' : (k.indexOf('files') === 0 ? 'files' : k), msgs[0]); });
          } else {
            $err.text('Something went wrong—please try again, or email us directly.').prop('hidden', false);
          }
        })
        .catch(function () {
          $f.removeClass('is-loading');
          resetCaptcha();
          $err.text('We could not send your message. Please check your connection or email us directly.').prop('hidden', false);
        });
    });
  });

  /* ---- Service sliders: fade through real work, pause on hover/focus, idle when off-screen ---- */
  $('[data-slider]').each(function (idx) {
    var $s = $(this), $sl = $s.find('.slider__slide'), $dots = $s.find('.slider__dot'), n = $sl.length, cur = 0, timer = null, visible = false, held = false;
    if (n < 2) { return; }
    function go(k) {
      cur = (k + n) % n;
      $sl.removeClass('is-active').eq(cur).addClass('is-active');
      $dots.removeClass('is-active').eq(cur).addClass('is-active');
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function play() { stop(); if (reduceMotion || !visible || held) { return; } timer = setInterval(function () { go(cur + 1); }, 3400 + idx * 450); }
    $dots.on('click', function () { go($dots.index(this)); play(); });
    $s.closest('.svc-feature, .svc-big').on('mouseenter focusin', function () { held = true; stop(); }).on('mouseleave focusout', function () { held = false; play(); });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { visible = en[0].isIntersecting; play(); }, { threshold: .25 }).observe(this);
    } else { visible = true; play(); }
  });

  /* ---- Service cards (home): autoplay carousel, arrows, dots, swipe, keyboard, progress bar ---- */
  $('[data-carousel]').each(function (idx) {
    var $c = $(this), $card = $c.closest('.svcard'), $slides = $c.find('.svcard__slide'), $dots = $card.find('[data-dot]'),
        $cur = $c.find('[data-cur]'), $cap = $card.find('[data-cap]'), $prog = $c.find('.svcard__progress i'), n = $slides.length, cur = 0, down = null, moved = false;
    if (!n) { return; }
    $c[0].style.setProperty('--dur', (5 + idx * 0.6) + 's');
    function pad(v) { return v < 10 ? '0' + v : '' + v; }
    function go(k) {
      cur = (k + n) % n;
      $slides.removeClass('is-active').attr({ 'aria-hidden': 'true', tabindex: -1 }).eq(cur).addClass('is-active').removeAttr('aria-hidden').attr('tabindex', 0);
      $dots.removeClass('is-active').eq(cur).addClass('is-active');
      $cur.text(pad(cur + 1));
      $cap.text($slides.eq(cur).data('caption') || '');
      $c.removeClass('is-run'); void $c[0].offsetWidth; $c.addClass('is-run');        // restart the progress bar
    }
    $prog.on('animationend', function () { go(cur + 1); });                             // autoplay = progress bar finished
    $c.find('[data-prev]').on('click', function () { go(cur - 1); });
    $c.find('[data-next]').on('click', function () { go(cur + 1); });
    $dots.on('click', function () { go($dots.index(this)); });
    $c.on('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(cur - 1); } else if (e.key === 'ArrowRight') { e.preventDefault(); go(cur + 1); }
    });
    $c.on('mouseenter focusin', function () { $c.addClass('is-held'); }).on('mouseleave focusout', function () { $c.removeClass('is-held'); });
    // swipe / drag
    $c.on('pointerdown', function (e) { if ($(e.target).closest('button').length) { return; } down = e.clientX; moved = false; });
    $c.on('pointermove', function (e) { if (down !== null && Math.abs(e.clientX - down) > 10) { moved = true; } });
    $c.on('pointerup pointercancel', function (e) {
      if (down === null) { return; }
      var dx = e.clientX - down; down = null;
      if (Math.abs(dx) > 40) { go(cur + (dx < 0 ? 1 : -1)); }
    });
    $c.on('click', '.svcard__slide', function (e) { if (moved) { e.preventDefault(); e.stopImmediatePropagation(); moved = false; } });
    // only run while the card is on screen
    $c.addClass('is-off');
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { $c.toggleClass('is-off', !en[0].isIntersecting); if (en[0].isIntersecting && !$c.hasClass('is-run')) { $c.addClass('is-run'); } }, { threshold: .35 }).observe(this);
    } else { $c.removeClass('is-off').addClass('is-run'); }
  });

  /* ---- Service page showcase: category pill pre-filters the gallery further down, if that page has one ---- */
  $(document).on('click', '[data-showcase-jump]', function () {
    var $btn = $('[data-gfilter="' + $(this).data('showcase-jump') + '"]');
    if ($btn.length) { $btn.trigger('click'); }
  });

  /* ---- Track record tabs (Fiverr / Upwork / direct): one big number, counts up when shown ---- */
  $('[data-track]').each(function () {
    var $t = $(this), $tabs = $t.find('[role="tab"]'), $panels = $t.find('[role="tabpanel"]'), $meter = $t.find('.track__meter i'), seen = {};
    function fmt(v) { return v.toLocaleString('en-US'); }
    function count($panel) {
      var $n = $panel.find('[data-to]'), id = $panel.attr('id');
      if (!$n.length || seen[id]) { return; }
      seen[id] = true;
      var to = +$n.data('to'), suf = $n.data('suffix') || '';
      if (reduceMotion) { return; }
      var t0 = null;
      function step(ts) {
        if (t0 === null) { t0 = ts; }
        var p = Math.min((ts - t0) / 1100, 1), e = 1 - Math.pow(1 - p, 3);
        $n.text(fmt(Math.round(to * e)) + (p < 1 ? '' : suf));
        if (p < 1) { requestAnimationFrame(step); }
      }
      $n.text('0'); requestAnimationFrame(step);
    }
    function select(k, focus) {
      $tabs.attr({ 'aria-selected': 'false', tabindex: -1 }).eq(k).attr({ 'aria-selected': 'true', tabindex: 0 });
      if (focus) { $tabs.eq(k).trigger('focus'); }
      $panels.removeClass('is-active').eq(k).addClass('is-active');
      $meter.removeClass('is-on').eq(k).addClass('is-on');
      count($panels.eq(k));
    }
    $tabs.on('click', function () { select($tabs.index(this)); });
    $tabs.on('keydown', function (e) {
      var k = $tabs.index(this), n = $tabs.length;
      if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); select((k + 1) % n, true); }
      else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); select((k + n - 1) % n, true); }
      else if (e.key === 'Home') { e.preventDefault(); select(0, true); }
      else if (e.key === 'End') { e.preventDefault(); select(n - 1, true); }
    });
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { count($panels.filter('.is-active')); io.disconnect(); } }, { threshold: .4 });
      io.observe(this);
    }
  });

}(jQuery, window, document));
