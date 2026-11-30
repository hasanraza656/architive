{{-- Meta (Facebook) Pixel. ID and switch: config/services.php -> META_PIXEL_ID / META_PIXEL_ENABLED in .env.
     Respects the cookie banner: visitors in the EU / UK (guessed the same way as public/assets/js/consent.js) and anyone who declined
     start with consent revoked, and consent.js grants it when they accept. --}}
@php
    $mp = config('services.meta_pixel');
    $gtmOn = tracking_mode() === 'gtm' && ! empty(config('services.analytics.enabled')) && ! empty(config('services.analytics.ga4_id')) && ! empty(config('services.gtm.id'));
@endphp
{{-- TRACKING_MODE=gtm: the pixel is installed by the Tag Manager container instead, so it is NOT output here (never both). --}}
@if (! $gtmOn && ! empty($mp['enabled']) && ! empty($mp['id']))
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
// consent rule shared with every other tag (partials/tracking-core): EU / UK and anyone who declined start revoked; consent.js grants on accept
if (window.architiveAdsConsent && !window.architiveAdsConsent()) { fbq('consent', 'revoke'); }
fbq('init', '{{ $mp['id'] }}');
if (!(window.ARC && ARC.test)) { fbq('track', 'PageView'); }   // testers (?arc_test=1) are not counted
</script>
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $mp['id'] }}&ev=PageView&noscript=1" alt=""/></noscript>
<!-- End Meta Pixel Code -->
@endif
