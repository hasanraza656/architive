{{-- Google Analytics 4 + Google Ads, direct mode (TRACKING_MODE=direct). IDs and switches: config/services.php -> GA4_* / GOOGLE_ADS_* in .env.
     The data layer, consent defaults, architiveTrack / architiveLead and the WhatsApp / phone / email tap events live in partials/tracking-core.
     In gtm mode this file only keeps the click / scroll listeners below (they push to the data layer for the Tag Manager container) and does NOT
     load gtag.js or configure GA4 / Ads, so nothing is counted twice.
     Every GA4 event is sent to GA4 only (send_to), never also to the Google Ads destination.
     GA4-only events: cta_click, form_start, scroll_depth, file_download, outbound_click, view_work_click, proof_click (+ the ones in tracking-core).
     Ad-click details (utm_*, gclid, fbclid, landing page, referrer) are kept per visitor and sent with the enquiry form (public/assets/js/attribution.js). --}}
@php
    $ga = config('services.analytics');
    $gaOn = ! empty($ga['enabled']) && ! empty($ga['ga4_id']);
    $gtmOn = tracking_mode() === 'gtm' && $gaOn && ! empty(config('services.gtm.id'));
@endphp
@if ($gaOn)
    <script>
        @unless ($gtmOn)
        gtag('js', new Date());
        gtag('config', '{{ $ga['ga4_id'] }}');
        @if (! empty($ga['ads_id']))
        gtag('config', '{{ $ga['ads_id'] }}', { allow_enhanced_conversions: true });
        @endif
        @endunless
        // Every other useful click: buttons and quote links (cta_click), files (file_download), other sites (outbound_click), sample work (view_work_click). GA4 only, never an Ads conversion.
        document.addEventListener('click', function (e) {
            var l = e.target.closest && e.target.closest('a[href], button[data-bs-target], [data-enquiry], .btn-ay');
            if (!l) { return; }
            var h = l.getAttribute('href') || '', txt = (l.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 60);
            var where = l.closest('header') ? 'header' : (l.closest('footer') ? 'footer' : 'page');
            if (/^(tel:|mailto:)/i.test(h) || /wa\.me|whatsapp/i.test(h) || /view complete sheet/i.test(txt)) { return; }   // contact taps and sample sheets: partials/tracking-core
            if (/\.(pdf|docx?|xlsx?|zip|pptx?)(\?|$)/i.test(h)) { window.architiveTrack('file_download', { file_url: h, link_text: txt }); return; }
            if (/^https?:\/\//i.test(h) && h.indexOf(location.host) === -1) { var pf = l.getAttribute('data-proof'); if (pf) { window.architiveTrack('proof_click', { platform: pf, link_url: h, page_path: location.pathname }); } window.architiveTrack('outbound_click', { link_url: h, link_text: txt }); return; }
            if (l.matches('.btn-ay, [data-enquiry], button[data-bs-target]') || /\/(contact|quote|request)/i.test(h)) {
                window.architiveTrack('cta_click', { link_text: txt, link_url: h, link_location: where, page_path: location.pathname });
            } else if (/\/(portfolio|work|sample|case-stud)/i.test(h)) {
                window.architiveTrack('view_work_click', { link_text: txt, link_url: h, link_location: where });
            }
        }, true);
        // Someone starts typing in an enquiry form (once per page), and how far down the page they read
        (function () {
            var started = false, marks = { 50: false, 90: false };
            document.addEventListener('focusin', function (e) {
                var f = e.target.closest && e.target.closest('form[data-contact-form]');
                if (f && !started) { started = true; window.architiveTrack('form_start', { form_name: f.getAttribute('data-form-name') || 'enquiry', page_path: location.pathname }); }
            });
            window.addEventListener('scroll', function () {
                var d = document.documentElement, p = Math.round((window.scrollY + window.innerHeight) / Math.max(d.scrollHeight, 1) * 100);
                [50, 90].forEach(function (m) { if (!marks[m] && p >= m) { marks[m] = true; window.architiveTrack('scroll_depth', { percent: m, page_path: location.pathname }); } });
            }, { passive: true });
        })();
        @unless ($gtmOn)
        // gtag.js loads after the page has finished loading so it never delays rendering
        (function () {
            function load() {
                var s = document.createElement('script');
                s.async = true;
                s.src = 'https://www.googletagmanager.com/gtag/js?id={{ $ga['ga4_id'] }}';
                document.head.appendChild(s);
            }
            if (document.readyState === 'complete') { load(); } else { window.addEventListener('load', load); }
        })();
        @endunless
    </script>
@endif
