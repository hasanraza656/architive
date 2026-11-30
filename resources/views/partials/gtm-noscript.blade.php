{{-- GTM <noscript> fallback, placed right after <body> (TRACKING_MODE=gtm only). --}}
@if (tracking_mode() === 'gtm' && ! empty(config('services.analytics.enabled')) && ! empty(config('services.analytics.ga4_id')) && ! empty(config('services.gtm.id')))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ config('services.gtm.id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
