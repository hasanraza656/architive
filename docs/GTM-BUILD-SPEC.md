# Google Tag Manager build spec: container GTM-TXS9HX9

How to build the container so it replaces the direct GA4, Google Ads and Meta tags on architive.net. The website already pushes everything to the
data layer and can load the container; the switch is `TRACKING_MODE` in the server `.env` (see "Go-live" at the end).

**Golden rules**
1. Build and test in a GTM **workspace + Preview** first. The site keeps running the direct tags (`TRACKING_MODE=direct`) until the cut-over, and in that mode the container is not loaded for normal visitors, so nothing can double-count while you build.
2. The **OpenAI (ChatGPT Ads) pixel stays in the website code**, not in GTM. It has its own consent switch, event ids and a server copy. Do not add it to GTM.
3. After the cut-over the website outputs **no** direct GA4 / Google Ads / Meta code. Never re-add those tags directly.
4. No names, emails (except `ec_email`, below), phone numbers or message text go to GA4 or into any event parameter.

## 1. Preview the container on the live site without affecting visitors
Open `https://architive.net/lp/cad-drafting/?tracking=gtm&arc_test=1` in your own browser, then start Tag Assistant / GTM Preview for GTM-TXS9HX9.
- `?tracking=gtm` loads the container **only in your browser** (for one day) and switches the direct tags off for you. `?tracking=reset` undoes it.
- `?arc_test=1` marks everything you do as a **test** (stored in your browser; `?arc_test=0` switches it off). Test events carry `record_type = test` in the data layer: **block every advertising tag when it is `test`** (see Triggers).

## 2. Constants (Variables > New > Constant)
| Name | Value |
|---|---|
| `const GA4 ID` | `G-36RQKB0CMB` |
| `const Ads ID` | `AW-11156317089` (conversion id 11156317089) |
| `const Ads Lead label` | the label of the conversion action "Lead form sent". **Copy and paste it from Google Ads > Goals > Conversions > Lead form sent > Tag setup > Use Google Tag Manager. Do not retype it:** the website's current value starts with a lowercase "L" (`lCeWCK…`) and the one in your message with a capital "I" (`ICeWCK…`); only one is right and labels are case-sensitive. |
| `const Meta Pixel ID` | `1407331684572495` |

## 3. Data layer variables (Variables > New > Data Layer Variable, version 2)
`lead_id`, `form_type`, `service_type`, `form_id`, `record_type`, `ads_consent`, `ec_email`, `method`, `button_location`, `event_id`, `page_path`, `page_location`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `architive_event`, `file_count`, `form_name`, `link_url`, `link_text`, `link_location`, `file_url`, `platform`, `item`, `percent`.
Name each one `dlv - <key>`.

Helper variables
| Name | Type | Value |
|---|---|---|
| `traffic_type` | Lookup table on `dlv - record_type` | `test` → `internal`, default → (leave empty / undefined) |
| `inquiry event name` | Lookup table on `dlv - form_type` | `free_trial` → `free_trial_request`, `quote` → `quote_request`, `contact` → `contact_form_submit` |
| `meta lead event id` | Custom JavaScript | `function(){return 'lead_' + {{dlv - lead_id}};}` |
| `contact event name` | Custom JavaScript | `function(){return {{dlv - method}} + '_click';}` |
| `Ads enhanced data` | **Google Ads user-provided data** (Manual configuration) | Email = `{{dlv - ec_email}}` |

## 4. Triggers
| Name | Type | Fires when |
|---|---|---|
| `All pages` | built in | every page |
| `lead success` | Custom event `architive_lead_success` | always |
| `contact click` | Custom event `architive_contact_click` | always |
| `engagement` | Custom event `architive_event` | always |
| `service view` | Custom event `architive_event` | `dlv - architive_event` equals `service_view` |
| `BLOCK test visitor` | Custom event `.*` (regex) | `dlv - record_type` equals `test` → use as an **exception** on every Google Ads, Meta tag (and the GA4 events you do not want from testers). |

## 5. Tags
Consent: GA4, Google Ads and Conversion Linker tags use GTM's built-in consent checks. The website sets Consent Mode v2 defaults (EU/UK denied until accepted, others granted) **before** the container loads, so nothing extra is needed. In **Tag > Advanced > Consent settings** set the two Custom HTML Meta tags to *Require additional consent*: `ad_storage`.

| # | Tag | Type | Trigger | Settings |
|---|---|---|---|---|
| 1 | Google tag GA4 | Google tag | All pages | Tag ID `{{const GA4 ID}}`. Keep "Send a page view event" ON. |
| 2 | Google tag Ads | Google tag | All pages | Tag ID `{{const Ads ID}}`, enable enhanced conversions by "Ads enhanced data" (needed for #5). |
| 3 | Conversion Linker | Conversion Linker | All pages | defaults |
| 4 | GA4 generate_lead | GA4 event | lead success | Event name `generate_lead`. Params: `transaction_id`={{dlv - lead_id}}, `form_type`, `service_type`, `form_id`, `traffic_type`={{traffic_type}}. **This is the only inquiry key event.** |
| 5 | Ads: Lead form sent | Google Ads conversion tracking | lead success, exception `BLOCK test visitor` | Conversion ID `{{const Ads ID}}` (11156317089), label `{{const Ads Lead label}}`, **Transaction ID = {{dlv - lead_id}}**, enhanced conversion data = `Ads enhanced data`. One conversion per lead; Google ignores a repeated transaction id. |
| 6 | GA4 inquiry type | GA4 event | lead success | Event name `{{inquiry event name}}`, same params as #4. (Do **not** mark as a key event: `generate_lead` is the one inquiry count.) |
| 7 | GA4 contact method | GA4 event | contact click | Event name `{{contact event name}}` (`whatsapp_click`, `phone_click`, `email_click`). Params: `button_location`, `page_path`, `page_location`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `traffic_type`. |
| 8 | GA4 contact_click | GA4 event | contact click | Event name `contact_click`, params `method`={{dlv - method}}, `link_location`={{dlv - button_location}}. (Keeps the old report working.) |
| 9 | GA4 engagement | GA4 event | engagement | Event name `{{dlv - architive_event}}`. Params: `form_name`, `page_path`, `link_url`, `link_text`, `link_location`, `file_url`, `platform`, `item`, `percent`, `file_count`, `service_type`, `traffic_type`. |
| 10 | Meta base | Custom HTML | All pages, exception `BLOCK test visitor` | the standard Meta Pixel base code with `fbq('init','1407331684572495')` and `fbq('track','PageView')`. Do not call `fbq('consent', ...)` here: consent comes from the required-consent setting. |
| 11 | Meta Lead | Custom HTML | lead success, exception `BLOCK test visitor` | `<script>fbq('track','Lead',{content_name:{{dlv - service_type}},content_category:'inquiry'},{eventID:{{meta lead event id}}});</script>` |
| 12 | Meta Contact | Custom HTML | contact click, exception `BLOCK test visitor` | `<script>fbq('track','Contact',{content_name:{{dlv - method}}},{eventID:{{dlv - event_id}}});</script>` |
| 13 | Meta ViewContent | Custom HTML | service view, exception `BLOCK test visitor` | `<script>fbq('track','ViewContent',{content_name:{{dlv - service_type}},content_category:'service'});</script>` |
| 14 | (optional) Ads: contact tap | Google Ads conversion | contact click, exception `BLOCK test visitor` | only if you keep the secondary "contact" conversion; it must be a **Secondary** action so it never bids as a lead. |

The server sends the matching Meta `Lead` (`lead_<request number>`) and `Contact` (`wa_…`) events with the same event ids, so Meta counts each once.

## 6. GA4 property settings (Admin)
- **Key events:** `generate_lead` and `whatsapp_click`. Nothing else for inquiries.
- **Custom dimensions (event scope):** `button_location`, `form_type`, `service_type`, `form_id`, `utm_campaign`, `utm_content`, `utm_source`, `utm_medium`.
- **Data filter "Internal Traffic":** Admin > Data collection > Data filters: create an "Internal traffic" filter that matches the event parameter `traffic_type = internal` (first set to *Testing*, check in DebugView, then *Active*). All test submissions are tagged that way.
- Keep "User-provided data collection" **off** for GA4.
- Google Ads: the conversion "Lead form sent" stays the only Primary lead conversion; WhatsApp / phone / email actions must be Secondary. No GA4-imported `generate_lead` conversion as Primary.

## 7. Go-live (after Preview shows exactly one of each event)
1. Publish the container version.
2. In the server `.env` set `TRACKING_MODE=gtm`, then Admin > System > Clear cache. From that moment the site stops loading the direct GA4 / Ads / Meta code and loads only GTM (they are never both on).
3. Check GA4 Realtime, Google Ads conversion diagnostics and Meta Events Manager for a few minutes.
4. **Rollback:** set `TRACKING_MODE=direct` and clear the cache (takes effect immediately).

## 8. What the site pushes to the data layer
```
architive_lead_success  { lead_id, form_type, service_type, form_id, record_type, ads_consent, ec_email? }
architive_contact_click { method, button_location, event_id, page_path, page_location, utm_*, record_type, ads_consent }
architive_event         { architive_event: <name>, record_type, ...parameters }   // form_start, scroll_depth, cta_click, file_upload, file_download,
                                                                                   // outbound_click, proof_click, view_work_click, service_view, pricing_view,
                                                                                   // portfolio_view, sample_download, contact_click (chat)
```
- `architive_lead_success` is pushed once per successful submission, only after the server confirmed it, with the real request number (e.g. `ARC-1017`). A repeated callback or page refresh never pushes it again.
- `ec_email` appears only in `gtm` mode, only when the visitor allowed ad measurement, never for test records, and is cleared from the data layer straight after. Use it only in the Google Ads user-provided-data variable.
