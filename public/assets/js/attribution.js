/* Where did this visitor come from? Keeps the first and the latest campaign touch (utm_* tags, landing page, referrer and, when the visitor
   allows ad measurement, the ad click ids gclid / gbraid / wbraid / fbclid / oppref) in localStorage for 90 days and adds them to every enquiry
   form as hidden fields, so each lead says which ad, campaign and keyword brought it. Nothing is sent anywhere else.
   - Basic campaign attribution (utm_*, landing page, referrer) is always kept.
   - Advertising identifiers are kept ONLY while ad measurement is allowed (window.architiveAdsConsent, partials/tracking-core). If the visitor
     declines later they are wiped; if they accept later on the landing page they are picked up from the address (window.architiveAttrRefresh,
     called by consent.js). The server drops them again when the form says ads_consent=0.
   Hidden form fields added here: attribution (JSON), ads_consent (1/0), is_test (1 for testers who opened a page with ?arc_test=1). */
(function () {
  var KEY = 'architive-src', TTL = 90 * 864e5;
  var BASIC = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
  var IDS = ['gclid', 'gbraid', 'wbraid', 'fbclid', 'oppref'];
  function adsOk() { return typeof window.architiveAdsConsent === 'function' ? !!window.architiveAdsConsent() : false; }
  function read() { try { var s = JSON.parse(localStorage.getItem(KEY) || 'null'); return s && Date.now() - s.t < TTL ? s : null; } catch (e) { return null; } }
  function write(s) { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} }
  function strip(t) { if (t) { IDS.forEach(function (k) { delete t[k]; }); } }

  var q = new URLSearchParams(location.search), touch = {}, tagged = false, ok = adsOk();
  BASIC.concat(ok ? IDS : []).forEach(function (k) { var v = q.get(k); if (v) { touch[k] = v.slice(0, 150); tagged = true; } });
  if (!ok) { IDS.forEach(function (k) { if (q.get(k)) { tagged = true; } }); }   // an ad click still counts as a tagged visit, just without its id
  var ref = document.referrer && document.referrer.indexOf(location.origin) !== 0 ? document.referrer.slice(0, 200) : '';
  touch.landing = location.pathname;
  if (ref) { touch.referrer = ref; }
  touch.at = new Date().toISOString().slice(0, 10);

  var s = read();
  if (!s) { s = { first: touch, last: tagged ? touch : null, t: Date.now() }; write(s); }
  else if (tagged || ref) { s.last = touch; s.t = Date.now(); write(s); }   // a new campaign click or outside visit refreshes the 90 days

  // Consent changed (consent.js): wipe the ids on decline, pick them up from the current address on accept.
  window.architiveAttrRefresh = function () {
    var cur = read(); if (!cur) { return; }
    if (!adsOk()) { strip(cur.first); strip(cur.last); write(cur); attach(); return; }
    var changed = false, qq = new URLSearchParams(location.search);
    IDS.forEach(function (k) {
      var v = qq.get(k); if (!v) { return; }
      [cur.last, cur.first].forEach(function (t) { if (t && t.landing === location.pathname && !t[k]) { t[k] = v.slice(0, 150); changed = true; } });
    });
    if (changed) { write(cur); }
    attach();
  };

  // Campaign tags for contact-click events (WhatsApp / phone / email): latest tagged touch, else the first one.
  window.architiveAttr = function () {
    var c = read(), out = {}; if (!c) { return out; }
    var t = (c.last && c.last.utm_source) ? c.last : ((c.first && c.first.utm_source) ? c.first : null); if (!t) { return out; }
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'].forEach(function (k) { if (t[k]) { out[k] = t[k]; } });
    return out;
  };

  function field(f, name, val) {
    var i = f.querySelector('input[name="' + name + '"]');
    if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = name; f.appendChild(i); }
    i.defaultValue = i.value = val;   // defaultValue survives form.reset() after a successful send
  }
  function testFlag() { try { return localStorage.getItem('architive-test') === '1' ? '1' : '0'; } catch (e) { return '0'; } }
  function attach() {
    var cur = read(), val = cur ? JSON.stringify({ first: cur.first, last: cur.last }) : '', ads = adsOk() ? '1' : '0', test = testFlag();
    document.querySelectorAll('form[data-contact-form], form[data-attribution]').forEach(function (f) {
      if (val) { field(f, 'attribution', val); }
      field(f, 'ads_consent', ads);
      field(f, 'is_test', test);
    });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', attach); } else { attach(); }
  document.addEventListener('submit', attach, true);   // refreshed at the moment of sending (consent may have changed since the page loaded)
})();
