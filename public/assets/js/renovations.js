/* Renovations page: opens the three-step form with the chosen space, shows only the questions that apply, uploads with progress.
   Nothing typed is ever lost: a failed send keeps the form as it is and offers "Try again". The server repeats every check. */
(function () {
  'use strict';
  var form = document.getElementById('rn-form'), cfgEl = document.getElementById('rn-config');
  if (!form || !cfgEl) return;
  var C = JSON.parse(cfgEl.textContent);
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var steps = $$('[data-step]', form), total = steps.length, cur = 1, files = [], busy = false, sent = false;
  var NAMES = ['You and your project', 'What you need', 'Your files'];
  var next = $('#rn-next'), back = $('#rn-back'), up = $('#rn-up');
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // one id per enquiry: the server uses it so that repeated clicks or retries never create a second one
  var submission = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'r' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);

  function val(n) { var e = form.querySelector('[name="' + n + '"]:checked'); return e ? e.value : ''; }
  function fv(n) { var e = form.elements[n]; return e ? String(e.value || '').trim() : ''; }
  function err(n, m) { var e = $('[data-err="' + n + '"]', form); if (e) e.textContent = m || ''; }
  function today() { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }

  function label() { next.textContent = cur === total ? 'Send my enquiry' : 'Continue'; }
  function show(n, quiet) {
    cur = n;
    steps.forEach(function (s, i) { s.hidden = i + 1 !== n; });
    $$('#rn-progress i').forEach(function (b, i) { b.classList.toggle('on', i < n); });
    $('#rn-stepname').textContent = 'Step ' + n + ' of ' + total + ': ' + NAMES[n - 1];
    back.style.visibility = n === 1 ? 'hidden' : 'visible';
    label(); conditions();
    if (n === total && window.architiveCaptchaLoad) window.architiveCaptchaLoad();
    if (!quiet) {
      $('#rn-stepname').scrollIntoView({ block: 'start', behavior: calm ? 'auto' : 'smooth' });
      $('.pr-h', steps[n - 1]).focus({ preventScroll: true });
    }
  }

  /* only the questions that fit the chosen space and support */
  function supports() { return $$('input[name="support[]"]:checked', form).map(function (e) { return e.value; }); }
  function conditions() {
    var type = val('type'), on = { room: type !== 'deck' && type !== 'exterior', deck: type === 'deck', permit: supports().indexOf('permit') >= 0 };
    $$('[data-when]', form).forEach(function (b) {
      var yes = on[b.getAttribute('data-when')];
      b.hidden = !yes;
      $$('input,select,textarea', b).forEach(function (f) { f.disabled = !yes; });   // hidden answers are not sent
    });
    $('#rn-statehint').textContent = on.permit ? '(needed for permits)' : '(optional)';
  }
  form.addEventListener('change', function (e) {
    if (e.target.name === 'type' || e.target.name === 'support[]') conditions();
    err(cur, '');
    e.target.classList.remove('is-wrong');
  });
  form.addEventListener('input', function (e) { e.target.classList.remove('is-wrong'); });

  /* ---------- checks ---------- */
  function wrong(n, msg, field) {
    err(n, msg);
    if (field) { field.classList.add('is-wrong'); field.focus(); }
    return false;
  }
  function validate(n) {
    err(n, '');
    var f = form.elements;
    if (n === 1) {
      if (!val('type')) return wrong(1, 'Please choose what you are renovating.', null);
      if (!val('role')) return wrong(1, 'Please tell us who you are.', null);
      if (!fv('name')) return wrong(1, 'Please enter your name.', f.name);
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fv('email'))) return wrong(1, 'Please enter a valid email address.', f.email);
      if (!fv('country')) return wrong(1, 'Please select your country.', f.country);
      if (!fv('city')) return wrong(1, 'Please enter your city.', f.city);
      if (fv('deadline') && fv('deadline') < today()) return wrong(1, 'This date has passed. Choose a later date or leave it empty.', f.deadline);
    }
    if (n === 2) {
      if (!supports().length) return wrong(2, 'Please choose at least one kind of support.', null);
      if (!fv('description')) return wrong(2, 'Please describe your renovation in a few words.', f.description);
      if (f.area.validity && !f.area.validity.valid) return wrong(2, 'Please enter the area as a number, or leave it empty.', f.area);
    }
    if (n === 3) {
      if (files.some(function (x) { return x.msg; })) return wrong(3, 'Please remove the files marked with a problem.', null);
      if (totalMb() > C.max_post_mb) return wrong(3, 'Your files add up to ' + totalMb().toFixed(1) + ' MB. This form accepts about ' + C.max_post_mb + ' MB in total. Please remove some and send them later.', null);
      if (fv('link') && !/^https?:\/\/[^\s.]+\.\S+$/i.test(fv('link'))) return wrong(3, 'Please paste the full link, starting with https://', f.link);
      if (!f.consent.checked) return wrong(3, 'Please tick the privacy box so we can review your enquiry.', f.consent);
      if ($('[data-captcha]', form) && !captcha()) return wrong(3, 'Please tick “I’m not a robot” to continue.', null);
    }
    return true;
  }
  function captcha() { var t = form.querySelector('[name="g-recaptcha-response"]'); return t ? t.value : ''; }
  function resetCaptcha() {
    var t = form.querySelector('[name="g-recaptcha-response"]');
    if (!t || !window.grecaptcha) return;
    // the pop-up form on this page has its own box: reset the one that belongs to this form
    var n = $$('[name="g-recaptcha-response"]').indexOf(t);
    try { window.grecaptcha.reset(n); } catch (e) { try { window.grecaptcha.reset(); } catch (x) {} }
  }

  /* ---------- files ---------- */
  function totalMb() { return files.reduce(function (s, x) { return s + x.file.size; }, 0) / 1048576; }
  function problem(file) {
    var i = file.name.lastIndexOf('.'), ext = i < 0 ? '' : file.name.slice(i + 1).toLowerCase();
    if (C.allowed_extensions.indexOf(ext) < 0) return 'This file type is not supported.';
    if (!file.size) return 'This file is empty.';
    if (file.size > C.max_file_mb * 1048576) return 'Over ' + C.max_file_mb + ' MB.';
    return '';
  }
  function add(list) {
    var extra = '';
    Array.prototype.slice.call(list).forEach(function (f) {
      if (files.some(function (x) { return x.file.name === f.name && x.file.size === f.size; })) return;
      if (files.length >= C.max_files) { extra = 'You can attach up to ' + C.max_files + ' files.'; return; }
      files.push({ file: f, msg: problem(f) });
    });
    renderFiles(); err(3, extra);
  }
  function renderFiles() {
    var ul = $('#rn-filelist'); ul.textContent = '';
    files.forEach(function (x, i) {
      var li = document.createElement('li'), s = document.createElement('span'), em = document.createElement('em'), b = document.createElement('button');
      if (x.msg) li.className = 'bad';
      s.textContent = x.file.name; em.textContent = x.msg || (x.file.size / 1048576 < .1 ? Math.max(1, Math.round(x.file.size / 1024)) + ' KB' : (x.file.size / 1048576).toFixed(1) + ' MB');
      s.appendChild(em); b.type = 'button'; b.textContent = '×'; b.setAttribute('aria-label', 'Remove ' + x.file.name);
      b.addEventListener('click', function () { if (busy) return; files.splice(i, 1); renderFiles(); err(3, ''); });
      li.appendChild(s); li.appendChild(b); ul.appendChild(li);
    });
  }
  var fin = $('#rn-filein'), drop = $('#rn-drop');
  fin.addEventListener('change', function () { add(fin.files); fin.value = ''; });
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { if (e.dataTransfer) add(e.dataTransfer.files); });

  /* ---------- send ---------- */
  function stepFor(k) {
    k = k.replace(/\..*$/, '');
    if (['type', 'role', 'name', 'email', 'phone', 'company', 'country', 'state', 'city', 'deadline'].indexOf(k) >= 0) return 1;
    if (['files', 'measured', 'link', 'consent', 'g-recaptcha-response', 'attribution'].indexOf(k) >= 0) return 3;
    return 2;
  }
  function progress(p) {
    up.hidden = false;
    $('.rn-up__bar i', up).style.transform = 'scaleX(' + p + ')';
    $('#rn-uptxt').textContent = p < 1 ? (files.length ? 'Uploading your files: ' : 'Sending: ') + Math.round(p * 100) + '%' : 'Almost done. Saving your enquiry...';
  }
  function release(retry) { busy = false; next.disabled = back.disabled = false; up.hidden = true; label(); if (retry) next.textContent = 'Try again'; }
  function failed(msg) { release(true); resetCaptcha(); err(3, msg + ' Nothing you entered was lost.'); }

  function submit() {
    if (busy || sent) return;
    busy = true; next.disabled = back.disabled = true; next.textContent = 'Sending...'; err(3, ''); progress(0);
    var fd = new FormData(form), x = new XMLHttpRequest();
    files.forEach(function (f) { fd.append('files[]', f.file, f.file.name); });
    fd.append('submission', submission);
    x.open('POST', C.endpoint);
    x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    x.timeout = 300000;
    x.upload.onprogress = function (e) { if (e.lengthComputable) progress(e.loaded / e.total); };
    x.onload = function () {
      var j = {}; try { j = JSON.parse(x.responseText) || {}; } catch (e) {}
      if (x.status >= 200 && x.status < 300 && j.ok) return done(j);
      if (x.status === 422 && j.errors) {
        release(false); resetCaptcha();
        var keys = Object.keys(j.errors).sort(function (a, b) { return stepFor(a) - stepFor(b); }), st = stepFor(keys[0]);
        show(st); err(st, j.errors[keys[0]][0]);
        return;
      }
      if (x.status === 419) return failed('This page was open for a long time. Please copy your description, reload the page and send it again.');
      if (x.status === 429) return failed('Too many tries in a short time. Please wait a minute and try again.');
      failed(j.message || 'Something went wrong on our side. Please try again.');
    };
    x.onerror = function () { failed('We could not reach the server. Please check your connection and try again.'); };
    x.ontimeout = function () { failed('The upload took too long. Try again, or remove the largest file and send it later.'); };
    x.send(fd);
  }
  function done(j) {
    busy = false; sent = true;
    steps.forEach(function (s) { s.hidden = true; }); $('#rn-nav').hidden = true;
    $('#rn-stepname').textContent = 'Done';
    var d = $('#rn-done'); d.hidden = false;
    $('#rn-donemsg').textContent = j.message;
    if (j.portal_url) $('#rn-portal').href = j.portal_url; else $('#rn-portal').hidden = true;
    d.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
    $('.pr-h', d).focus({ preventScroll: true });
  }

  /* ---------- wiring ---------- */
  next.addEventListener('click', function () { if (busy || !validate(cur)) return; if (cur < total) show(cur + 1); else submit(); });
  back.addEventListener('click', function () { if (!busy && cur > 1) { err(cur, ''); show(cur - 1); } });
  form.addEventListener('submit', function (e) { e.preventDefault(); next.click(); });
  function pick(type) { var r = type && form.querySelector('input[name="type"][value="' + type + '"]'); if (r) { r.checked = true; conditions(); } }
  $$('[data-reno-start]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      pick(a.getAttribute('data-reno-start'));
      if (!sent && !busy && cur !== 1) show(1, true);
      $('#start').scrollIntoView({ block: 'start', behavior: calm ? 'auto' : 'smooth' });
    });
  });
  var q = /[?&]project=([a-z]+)/.exec(location.search); if (q) pick(q[1]);
  form.elements.deadline.min = today();
  window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
  show(1, true);
})();
