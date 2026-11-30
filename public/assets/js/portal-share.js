/* "Share invoice" dialog (admin order page). Click [data-share-open] -> loads the signed pay link, the PDF link and a ready message from the server,
   then sends it with WhatsApp, Gmail, the mail app, Messenger, SMS, or the phone / computer's own share menu (with the PDF attached when the
   device allows it). Each real share leaves a line in the order's activity. Nothing is sent by this page itself: the admin always presses a send button. */
(function () {
  var dlg = document.querySelector('[data-share-dialog]');
  if (!dlg) { return; }
  var $ = function (s) { return dlg.querySelector(s); };
  var state = $('[data-share-state]'), main = $('[data-share-main]'), msg = $('[data-share-message]'), toast = $('[data-share-toast]');
  var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
  var data = null, pdfFile = null;
  var mobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent), ios = /iPhone|iPad|iPod/i.test(navigator.userAgent);

  function say(t) { toast.textContent = t; toast.hidden = false; clearTimeout(say.t); say.t = setTimeout(function () { toast.hidden = true; }, 5000); }
  function log(channel) {
    try {
      fetch(dlg.getAttribute('data-log'), { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ channel: channel }) });
    } catch (e) {}
  }
  function copy(text) {
    if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(text); }
    return new Promise(function (ok, fail) {
      var t = document.createElement('textarea'); t.value = text; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select();
      try { document.execCommand('copy') ? ok() : fail(); } catch (e) { fail(e); } document.body.removeChild(t);
    });
  }
  function body() { return msg.value.trim(); }
  function openTab(url) { var w = window.open(url, '_blank', 'noopener'); if (!w) { location.href = url; } }

  function load() {
    state.hidden = false; state.textContent = 'Preparing the links…'; main.hidden = true; toast.hidden = true; data = null; pdfFile = null;
    fetch(dlg.getAttribute('data-src'), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
      .then(function (d) {
        data = d; msg.value = d.message;
        $('[data-share-payurl]').textContent = d.pay_url || '';
        $('[data-share-pdfurl]').textContent = d.pdf_url || '';
        dlg.querySelectorAll('[data-needs-pay]').forEach(function (el) { el.hidden = !d.payable; });
        $('[data-share-sub]').textContent = d.payable
          ? 'Send ' + d.customer + ' the invoice (' + d.amount + ') and a payment link they can open without signing in.'
          : 'This invoice is already paid. You can send ' + d.customer + ' a receipt message with the PDF.';
        $('[data-share="native"]').hidden = !navigator.share;
        state.hidden = true; main.hidden = false;
        if (navigator.share && d.file_url) {   // fetch the PDF now so the share menu can open instantly (browsers need it right after the click)
          fetch(d.file_url, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.blob() : null; })
            .then(function (b) { if (b) { pdfFile = new File([b], d.filename, { type: 'application/pdf' }); } }).catch(function () {});
        }
      })
      .catch(function () { state.textContent = 'We could not prepare the links. Please reload the page and try again.'; });
  }

  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-share-open]');
    if (o) { e.preventDefault(); if (dlg.showModal) { dlg.showModal(); } load(); }
  });

  dlg.addEventListener('click', function (e) {
    var b = e.target.closest('[data-share]');
    if (!b || !data) { return; }
    var k = b.getAttribute('data-share'), text = body(), enc = encodeURIComponent;
    if (!text) { say('The message is empty.'); return; }

    if (k === 'whatsapp') {
      openTab('https://wa.me/' + (data.wa_phone || '') + '?text=' + enc(text));
      log('whatsapp');
    } else if (k === 'email') {
      openTab('https://mail.google.com/mail/?view=cm&fs=1&to=' + enc(data.email || '') + '&su=' + enc(data.subject) + '&body=' + enc(text));
      log('email');
    } else if (k === 'mailto') {
      location.href = 'mailto:' + (data.email || '') + '?subject=' + enc(data.subject) + '&body=' + enc(text);
      log('email');
    } else if (k === 'sms') {
      location.href = 'sms:' + (data.wa_phone ? '+' + data.wa_phone : '') + (ios ? '&' : '?') + 'body=' + enc(text);
      log('sms');
    } else if (k === 'messenger') {
      // Messenger cannot be pre-filled from a web page: copy the message, open Messenger, the admin pastes it into the chat.
      copy(text).then(function () { say('Message copied. Paste it into the Messenger chat.'); }, function () { say('Open Messenger and paste the message (copy it with "Copy message").'); });
      openTab(mobile ? 'fb-messenger://share/?link=' + enc(data.pay_url || data.pdf_url) : 'https://www.messenger.com/');
      log('messenger');
    } else if (k === 'copy_message') {
      copy(text).then(function () { say('Message copied.'); log('copy_message'); }, function () { say('Could not copy. Select the text and copy it by hand.'); });
    } else if (k === 'copy_link') {
      copy(data.pay_url || data.pdf_url).then(function () { say('Payment link copied.'); log('copy_link'); }, function () { say('Could not copy the link.'); });
    } else if (k === 'native') {
      var payload = { title: data.subject, text: text };
      if (pdfFile && navigator.canShare && navigator.canShare({ files: [pdfFile] })) { payload.files = [pdfFile]; }
      navigator.share(payload).then(function () { log('native'); }, function (err) {
        if (!err || err.name !== 'AbortError') { say('Sharing is not possible here. Use one of the other buttons.'); }
      });
    }
  });
})();
