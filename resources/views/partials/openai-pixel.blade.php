{{-- OpenAI (ChatGPT Ads) measurement pixel. ID / switches: config/services.php -> OPENAI_PIXEL_ID, OPENAI_PIXEL_ENABLED, OPENAI_PIXEL_DEBUG in .env.
     Install it ONCE per page (here), never also through Google Tag Manager. It is initialised once (window.__oaiqInit guard) and stays direct
     in both tracking modes (its own consent rule, event ids and server copy live here and in App\Services\Ads\OpenAiEvents).
     - page_viewed is sent on every page load (OpenAI's name for a page view).
     - lead_created is sent by window.architiveOaiLead(ref): on /thank-you/ (ad landing pages) and by the enquiry forms that stay on the page.
       Once per request number (event_id + a stored list), so refreshing the thank-you page never counts twice. The server sends the same event
       with the same id "lead_<request number>": OpenAI keeps the first one only (it matches on pixel id + event name + id).
     - whatsapp custom event: sent by the WhatsApp tap handler in partials/tracking-core (same event_id as the server copy).
     - Consent: visitors in the EU / UK and anyone who declined the cookie banner start with consent = false (rule: window.architiveAdsConsent in
       tracking-core); consent.js switches it when they choose.
     - Test visitors (?arc_test=1) send nothing.
     - OpenAI saves the ad click reference (oppref) from the landing page URL in its own first-party cookie (__oppref); UTM parameters and the
       oppref are also kept 90 days in architive-src (attribution.js) when ad measurement is allowed, and travel with the form. --}}
@php $oai = config('services.openai_pixel'); @endphp
@if (! empty($oai['enabled']) && ! empty($oai['id']))
<script>
!function(w,d,s,u){if(w.oaiq)return;var q=function(){q.q.push(arguments)};q.q=[];w.oaiq=q;var j=d.createElement(s);j.async=1;j.src=u;var f=d.getElementsByTagName(s)[0];f.parentNode.insertBefore(j,f);}(window,document,"script","https://bzrcdn.openai.com/sdk/oaiq.min.js");
(function () {
    if (window.__oaiqInit) { return; }
    window.__oaiqInit = true;
    var test = !!(window.ARC && ARC.test);
    if (window.architiveAdsConsent && !window.architiveAdsConsent()) { oaiq('consent', false); }
    oaiq('init', { pixelId: @json($oai['id']) @if (! empty($oai['debug'])), debug: true @endif });
    if (!test) { oaiq('measure', 'page_viewed', { type: 'contents', contents: [{ id: location.pathname, name: document.title, content_type: 'page' }] }); }

    // Lead conversion, once per request number. ref = request number (falls back to one random id kept for the browser session).
    window.architiveOaiLead = function (ref) {
        try {
            if (window.ARC && ARC.test) { return false; }
            var id = String(ref || '').replace(/[^A-Za-z0-9_-]/g, '').slice(0, 40), seen = [];
            if (!id) { id = sessionStorage.getItem('architive-oai-sid') || ('s' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8)); sessionStorage.setItem('architive-oai-sid', id); }
            try { seen = JSON.parse(localStorage.getItem('architive-oai-leads') || '[]') || []; } catch (e) { seen = []; }
            if (seen.indexOf(id) !== -1) { return false; }
            seen.push(id); try { localStorage.setItem('architive-oai-leads', JSON.stringify(seen.slice(-30))); } catch (e) {}
            oaiq('measure', 'lead_created', { type: 'customer_action' }, { event_id: 'lead_' + id });
            return true;
        } catch (e) { return false; }
    };
})();
</script>
@endif
