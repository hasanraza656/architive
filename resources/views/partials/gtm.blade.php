{{-- Google Tag Manager container (TRACKING_MODE=gtm only, see config/services.php -> gtm and partials/tracking-core).
     Loaded AFTER the consent defaults set in tracking-core, so every Google tag in the container respects the visitor's choice.
     In direct mode nothing is output here: GA4, Google Ads and Meta are then loaded by the site itself and GTM must not load as well. --}}
@php
    $gtmOn = tracking_mode() === 'gtm' && ! empty(config('services.analytics.enabled')) && ! empty(config('services.analytics.ga4_id')) && ! empty(config('services.gtm.id'));
@endphp
@if ($gtmOn)
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ config('services.gtm.id') }}');</script>
@endif
