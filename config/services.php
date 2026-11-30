<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Stripe Checkout for invoices (keys live in .env only)
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    // Google Drive as long-term file storage (keys live in .env only). The redirect must match the one registered in Google Cloud.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Tawk.to live chat widget (public embed IDs; set TAWK_ENABLED=false to switch it off)
    'tawk' => [
        'enabled'     => env('TAWK_ENABLED', true),
        'property_id' => env('TAWK_PROPERTY_ID', '686d1b63b0df99190ce93c1c'),
        'widget_id'   => env('TAWK_WIDGET_ID', '1ivl35vbb'),
    ],

    // OpenAI (ChatGPT Ads) measurement pixel. Public ID, not a secret. Empty = no pixel. debug logs to the browser console while testing.
    'openai_pixel' => [
        'enabled' => env('OPENAI_PIXEL_ENABLED', env('APP_ENV', 'production') === 'production'),
        'id'      => env('OPENAI_PIXEL_ID', 'YPTyqKwCMSTuLdM7QmBV88'),
        'debug'   => env('OPENAI_PIXEL_DEBUG', false),
        // Server-to-server Conversions API (same events as the pixel, same ids, so OpenAI counts each once). Key = .env ONLY, never in code.
        'api_key'         => env('OPENAI_CAPI_KEY'),
        'server_events'   => env('OPENAI_SERVER_EVENTS', true),    // lead_created from the server
        'server_whatsapp' => env('OPENAI_SERVER_WHATSAPP', true),  // WhatsApp taps through /ads/whatsapp
    ],

    // Meta (Facebook) Pixel. Public ID, not a secret. Empty = no pixel. Same on/off switch as analytics.
    'meta_pixel' => [
        'enabled' => env('META_PIXEL_ENABLED', env('APP_ENV', 'production') === 'production'),
        'id'      => env('META_PIXEL_ID', '1407331684572495'),   // Architive | Website Pixel (replaced 4612268002249962 on 2026-11-28)
    ],

    // Meta Conversions API (server-side Lead / Contact with the same event ids as the browser pixel). Token = .env ONLY, never in code.
    // META_TEST_EVENT_CODE (from Events Manager > Test events) marks events as tests while you check them; remove it for normal running.
    'meta_capi' => [
        'enabled'    => env('META_CAPI_ENABLED', true),
        'token'      => env('META_CAPI_TOKEN'),
        'test_code'  => env('META_TEST_EVENT_CODE'),
        'version'    => env('META_GRAPH_VERSION', 'v23.0'),
    ],

    // Google Tag Manager. TRACKING_MODE=direct (today): the site loads GA4 / Google Ads / Meta itself. TRACKING_MODE=gtm: the site loads ONLY the GTM
    // container for those tags (never both). OpenAI stays direct in both modes. allow_override lets a tester add ?tracking=gtm to see the GTM version
    // in their own browser while everybody else keeps the current one (?tracking=reset undoes it).
    'gtm' => [
        'id'             => env('GTM_ID', 'GTM-TXS9HX9'),
        'mode'           => env('TRACKING_MODE', 'direct'),
        'allow_override' => env('TRACKING_ALLOW_OVERRIDE', true),
    ],

    // Google Sheets CRM (tab 06_Lead_Tracker) through a small Apps Script web app owned by the client. Both values live in .env only.
    'lead_sheet' => [
        'url'    => env('LEAD_SHEET_URL'),
        'secret' => env('LEAD_SHEET_SECRET'),
    ],

    // Google Analytics 4 (public Measurement ID, not a secret). Off outside production unless GA4_ENABLED=true.
    'analytics' => [
        'enabled' => env('GA4_ENABLED', env('APP_ENV', 'production') === 'production'),
        'ga4_id'  => env('GA4_MEASUREMENT_ID', 'G-36RQKB0CMB'),
        // Google Ads (public IDs, not secrets). Empty = no Ads tag. ads_id looks like AW-123456789; labels come from
        // Google Ads > Goals > Conversions > the conversion action > Tag setup ("send_to": "AW-123456789/AbC-dEfGh").
        'ads_id'            => env('GOOGLE_ADS_ID', 'AW-11156317089'),
        'ads_lead_label'    => env('GOOGLE_ADS_LEAD_LABEL', 'lCeWCKKdpbYdEKHH38cp'),     // form sent (primary conversion)
        'ads_contact_label' => env('GOOGLE_ADS_CONTACT_LABEL'),  // WhatsApp / phone / email tap (secondary)
    ],

    // Google reCAPTCHA v2 ("I'm not a robot" checkbox) for website forms
    'recaptcha' => [
        'site_key'   => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
    ],

];
