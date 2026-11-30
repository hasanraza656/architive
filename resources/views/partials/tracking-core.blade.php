{{-- Tracking core: ONE place for the data layer, the visitor's ad-consent answer, the tester flag and the three site events that feed every platform.
     Included first in <head> (layouts/app), before partials/analytics, partials/gtm, partials/meta-pixel and partials/openai-pixel.

     Modes (tracking_mode(), config/services.php -> gtm):
       direct  GA4, Google Ads and the Meta pixel are loaded by this site (partials/analytics, partials/meta-pixel) and the calls below send to them.
       gtm     ONLY the Google Tag Manager container loads for those three: nothing is sent from here except dataLayer pushes, so nothing double-counts.
     The OpenAI pixel stays direct in both modes (its own event ids, consent and server copy live in partials/openai-pixel).

     dataLayer events (what GTM listens for, see docs/GTM-BUILD-SPEC.md):
       architive_lead_success   once per successful inquiry (server confirmed): lead_id, form_type, service_type, form_id, record_type, ads_consent
       architive_contact_click  WhatsApp / phone / email tap: method, button_location, event_id, page_path, page_location, utm_*, record_type
       architive_event          every other engagement event: architive_event = its name (form_start, service_view, file_upload, ...) + parameters
     No names, e-mail addresses, phone numbers or message text are ever pushed (the one exception is ec_email for Google Ads enhanced conversions,
     only in gtm mode, only with consent, only for genuine leads, and it is removed from the data layer straight after).

     Test submissions: open any page once with ?arc_test=1 (?arc_test=0 switches it off). The form then sends is_test=1, the lead is stored and
     synced as Record Type "Test", no ad platform receives a conversion (browser or server) and GA4 events carry traffic_type=internal. --}}
@php
    $ga = config('services.analytics');
    $gaOn = ! empty($ga['enabled']) && ! empty($ga['ga4_id']);
    $gtmOn = tracking_mode() === 'gtm' && $gaOn && ! empty(config('services.gtm.id'));   // runs only where analytics runs (production)
    $mp = config('services.meta_pixel');
    $metaDirect = ! $gtmOn && ! empty($mp['enabled']) && ! empty($mp['id']);
    $beacon = (app(\App\Services\Ads\OpenAiEvents::class)->enabled() && config('services.openai_pixel.server_whatsapp')) || app(\App\Services\Ads\MetaEvents::class)->enabled();
@endphp
<script>
window.dataLayer = window.dataLayer || [];
function gtag() { dataLayer.push(arguments); }
window.ARC = {
    mode: @json($gtmOn ? 'gtm' : 'direct'),
    ga4: @json($gaOn && ! $gtmOn ? $ga['ga4_id'] : null),
    ads: @json($gaOn && ! $gtmOn && ! empty($ga['ads_id']) ? ['id' => $ga['ads_id'], 'lead' => $ga['ads_lead_label'] ?: null, 'contact' => $ga['ads_contact_label'] ?: null] : null),
    meta: @json($metaDirect ? $mp['id'] : null),
    beacon: @json($beacon ? url('ads/whatsapp') : null),
    test: false
};
(function () {
    var A = window.ARC;
    try {
        var t = new URLSearchParams(location.search).get('arc_test');
        if (t === '1') { localStorage.setItem('architive-test', '1'); } else if (t === '0') { localStorage.removeItem('architive-test'); }
        A.test = localStorage.getItem('architive-test') === '1';
    } catch (e) {}

    // ---- consent: same rule everywhere (EU / UK start denied until they accept; everyone else starts allowed and can decline) ----
    var EU_TZ = /^(Europe\/(Amsterdam|Athens|Berlin|Bratislava|Brussels|Bucharest|Budapest|Busingen|Copenhagen|Dublin|Helsinki|Lisbon|Ljubljana|London|Belfast|Guernsey|Isle_of_Man|Jersey|Gibraltar|Luxembourg|Madrid|Malta|Mariehamn|Paris|Prague|Riga|Rome|Sofia|Stockholm|Tallinn|Vienna|Vilnius|Warsaw|Zagreb|Nicosia)|Asia\/(Nicosia|Famagusta)|Atlantic\/(Canary|Madeira|Azores))$/;
    var EU = 'AT BE BG HR CY CZ DK EE FI FR DE GR HU IE IT LV LT LU MT NL PL PT RO SK SI ES SE GB'.split(' ');
    window.architiveAdsConsent = function () {
        var ask = false, c = null;
        try {
            ask = EU_TZ.test(Intl.DateTimeFormat().resolvedOptions().timeZone || '');
            var langs = navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || ''];
            for (var i = 0; i < langs.length && !ask; i++) { var m = /[-_]([A-Za-z]{2})$/.exec(langs[i]); if (m && EU.indexOf(m[1].toUpperCase()) !== -1) { ask = true; } }
            c = JSON.parse(localStorage.getItem('architive-consent') || 'null');
        } catch (e) {}
        var chosen = c && typeof c.analytics === 'boolean';
        return chosen ? !!c.analytics : !ask;
    };
    @if ($gaOn)
    // Google Consent Mode v2 defaults (EU / UK denied, rest granted), then the visitor's saved choice. Before GA4 / Ads / GTM load.
    gtag('consent', 'default', {
        analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
        region: ['AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IE','IT','LV','LT','LU','MT','NL','PL','PT','RO','SK','SI','ES','SE','GB'],
        wait_for_update: 500
    });
    gtag('consent', 'default', { analytics_storage: 'granted', ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' });
    try {
        var sc = JSON.parse(localStorage.getItem('architive-consent') || 'null');
        if (sc && typeof sc.analytics === 'boolean') {
            var v = sc.analytics ? 'granted' : 'denied';
            gtag('consent', 'update', { analytics_storage: v, ad_storage: v, ad_user_data: v, ad_personalization: v });
        }
    } catch (e) {}
    @endif

    function attr() { try { return window.architiveAttr ? window.architiveAttr() : {}; } catch (e) { return {}; } }
    function rec() { return A.test ? 'test' : 'genuine'; }
    function newId(p) { return p + Date.now().toString(36) + Math.random().toString(36).slice(2, 8); }

    // direct mode only: send one event to GA4 (and only GA4: never to the Google Ads destination, which doubled every event before)
    function gaSend(name, p) {
        if (!A.ga4) { return; }
        var g = { send_to: A.ga4 };
        for (var k in p) { g[k] = p[k]; }
        if (A.test) { g.traffic_type = 'internal'; }   // GA4 data filter "Internal traffic" removes these from reports
        gtag('event', name, g);
    }

    // Generic engagement event (GA4 in direct mode, dataLayer in both modes). Used by the other partials too.
    window.architiveTrack = function (name, params) {
        try {
            var p = params || {}, d = { event: 'architive_event', architive_event: name, record_type: rec() };
            for (var k in p) { d[k] = p[k]; }
            dataLayer.push(d);
            gaSend(name, p);
            if (A.ads && !A.test && name === 'contact_click' && A.ads.contact) { gtag('event', 'conversion', { send_to: A.ads.id + '/' + A.ads.contact }); }
        } catch (e) {}
    };

    // Successful inquiry (called only after the server confirmed it). info = { id, form_type, service_type, form_id, record_type, email? }.
    // Once per lead id in this browser, so a repeated callback or a page refresh can never count it twice.
    window.architiveLead = function (info) {
        try {
            var id = String((info && info.id) || '').replace(/[^A-Za-z0-9_-]/g, '').slice(0, 40);
            if (!id) { return false; }
            var seen = [];
            try { seen = JSON.parse(localStorage.getItem('architive-leads-sent') || '[]') || []; } catch (e) { seen = []; }
            if (seen.indexOf(id) !== -1) { return false; }
            seen.push(id); try { localStorage.setItem('architive-leads-sent', JSON.stringify(seen.slice(-30))); } catch (e) {}

            var test = A.test || info.record_type === 'test', consent = window.architiveAdsConsent();
            var base = { lead_id: id, form_type: info.form_type || 'contact', service_type: info.service_type || 'other', form_id: info.form_id || '' };
            var d = { event: 'architive_lead_success', record_type: test ? 'test' : 'genuine', ads_consent: consent ? 1 : 0 };
            for (var k in base) { d[k] = base[k]; }
            var em = (!test && consent && info.email) ? String(info.email).trim() : '';
            if (A.mode === 'gtm' && em) { d.ec_email = em; }     // read by the Google Ads user-provided-data variable, then cleared below
            dataLayer.push(d);
            if (d.ec_email) { dataLayer.push({ ec_email: undefined }); }

            if (A.mode !== 'gtm') {
                // GA4: generate_lead is the ONE inquiry event (the only key event); the specific one is for reporting by inquiry type
                var gp = { transaction_id: id, form_type: base.form_type, service_type: base.service_type, form_id: base.form_id };
                gaSend('generate_lead', gp);
                gaSend({ free_trial: 'free_trial_request', quote: 'quote_request', contact: 'contact_form_submit' }[base.form_type] || 'contact_form_submit', gp);
                // Google Ads "Lead form sent": exactly one conversion, with the request number as the transaction id (Google ignores a repeat)
                if (A.ads && A.ads.lead && !test) {
                    if (em) { gtag('set', 'user_data', { email: em }); }   // enhanced conversions: Google hashes it; ignored without ad consent
                    gtag('event', 'conversion', { send_to: A.ads.id + '/' + A.ads.lead, transaction_id: id });
                }
                // Meta Lead: same event id as the server's Conversions API Lead, so Meta counts it once
                if (A.meta && !test && window.fbq) { fbq('track', 'Lead', { content_name: base.service_type, content_category: 'inquiry' }, { eventID: 'lead_' + id }); }
            }
            return true;
        } catch (e) { return false; }
    };

    // ---- WhatsApp / phone / email taps: contact INTENT, never a lead ----
    var WA = /(wa\.me\/\d|api\.whatsapp\.com\/send\?phone=|whatsapp:\/\/send\?phone=)/i;
    function btnLoc(l) {
        var b = document.body.className || '';
        if (l.closest('.lp-sticky')) { return 'floating_widget'; }
        if (l.closest('header, .mobile-menu')) { return 'header'; }
        if (l.closest('footer')) { return 'footer'; }
        if (b.indexOf('page-thanks') !== -1) { return 'thank_you_page'; }
        if (b.indexOf('page-contact') !== -1) { return 'contact_page'; }
        if (location.pathname.indexOf('/lp/') === 0) { return 'landing_page'; }
        return 'other_page';
    }
    var last = {};
    document.addEventListener('click', function (e) {
        var l = e.target.closest && e.target.closest('a[href]');
        if (!l) { return; }
        var h = l.getAttribute('href') || '';
        var m = /^tel:/i.test(h) ? 'phone' : (/^mailto:/i.test(h) ? 'email' : (WA.test(h) ? 'whatsapp' : null));
        if (!m) { return; }
        var now = Date.now();
        if (now - (last[m] || 0) < 1500) { return; }   // one event per intentional tap
        last[m] = now;
        var loc = btnLoc(l), id = newId(m === 'whatsapp' ? 'wa_' : 'ct_'), consent = window.architiveAdsConsent();
        var pageLoc = location.origin + location.pathname + location.search;
        var at = attr(), d = { event: 'architive_contact_click', method: m, button_location: loc, event_id: id, page_path: location.pathname, page_location: pageLoc, record_type: rec(), ads_consent: consent ? 1 : 0 };
        for (var k in at) { d[k] = at[k]; }
        dataLayer.push(d);
        if (A.mode !== 'gtm') {
            gaSend('contact_click', { method: m, link_location: loc });
            var p = { button_location: loc, page_path: location.pathname, page_location: pageLoc };
            for (var j in at) { p[j] = at[j]; }
            gaSend(m + '_click', p);
            if (A.ads && A.ads.contact && !A.test) { gtag('event', 'conversion', { send_to: A.ads.id + '/' + A.ads.contact }); }
            if (A.meta && !A.test && window.fbq) { fbq('track', 'Contact', { content_name: m }, { eventID: id }); }
        }
        if (m === 'whatsapp' && consent && !A.test) {
            if (window.oaiq) { try { oaiq('measure', 'custom', { type: 'custom' }, { custom_event_name: 'whatsapp', event_id: id }); } catch (x) {} }
            if (A.beacon) {   // server copies (OpenAI + Meta) with the same id: the platforms keep one. Never delays the WhatsApp redirect.
                try {
                    var body = JSON.stringify({ id: id, at: now, path: location.pathname });
                    if (!(navigator.sendBeacon && navigator.sendBeacon(A.beacon, new Blob([body], { type: 'application/json' })))) {
                        fetch(A.beacon, { method: 'POST', body: body, headers: { 'Content-Type': 'application/json' }, keepalive: true, credentials: 'same-origin' });
                    }
                } catch (x) {}
            }
        }
    }, true);

    // ---- other engagement events that exist on this site ----
    document.addEventListener('DOMContentLoaded', function () {
        var b = document.body.className || '', st = null;
        if (b.indexOf('page-services-visualization') !== -1) { st = 'architectural_visualization'; }
        else if (b.indexOf('page-services-bim') !== -1) { st = 'bim_revit'; }
        else if (b.indexOf('page-services-cad') !== -1) { st = 'cad_drafting'; }
        if (st) {
            window.architiveTrack('service_view', { service_type: st, page_path: location.pathname });
            if (A.meta && !A.test && window.fbq) { fbq('track', 'ViewContent', { content_name: st, content_category: 'service' }); }
        }
        if (b.indexOf('page-permit-revisions') !== -1) { window.architiveTrack('pricing_view', { page_path: location.pathname }); }
        if (b.indexOf('page-collaborations-show') !== -1) { window.architiveTrack('portfolio_view', { item: location.pathname }); }
    });
    var lb = false, up = {};
    document.addEventListener('click', function (e) {
        var l = e.target.closest && e.target.closest('a[href]');
        if (!l) { return; }
        if (/view complete sheet/i.test(l.textContent || '')) {
            window.architiveTrack('sample_download', { link_url: l.getAttribute('href') || '', page_path: location.pathname });
        } else if (!lb && l.hasAttribute('data-lightbox')) {
            lb = true; window.architiveTrack('portfolio_view', { item: 'sample_lightbox', page_path: location.pathname });
        }
    }, true);
    document.addEventListener('change', function (e) {
        var i = e.target;
        if (i && i.matches && i.matches('input[data-files-input]') && i.files && i.files.length) {
            var f = i.closest('form'), key = f ? (f.getAttribute('data-form-name') || 'form') : 'form';
            if (!up[key]) { up[key] = true; window.architiveTrack('file_upload', { file_count: i.files.length, form_name: key }); }
        }
    }, true);
})();
</script>
