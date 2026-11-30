# Architive – Tracking audit and proposed implementation

Status: **audit and proposal only. Nothing in this document has been changed on the live website.**
Prepared 28 Nov 2026 from a review of the website code (not from Tag Assistant, so items marked "to confirm" need a check in the tools named).

---

## 1. What is installed today (audit)

| Tool | ID | How it is installed | Notes |
|---|---|---|---|
| Google Tag Manager | GTM-TXS9HX9 | **Not installed on the site** | Matches Tag Assistant. The container exists but the site never loads it. |
| GA4 | G-36RQKB0CMB | Direct `gtag()` in `partials/analytics` | Consent Mode v2 (EU/UK denied until accepted, rest granted). |
| Google Ads | AW-11156317089 | Direct `gtag('config')`, enhanced conversions switched on | Conversion "Lead form sent" label `ICeWCKKdpbYdEKHH38cp` is fired by the site (`architiveTrack`). |
| Meta Pixel | **4612268002249962** (the "existing" pixel, set in `config/services.php`) | Direct `fbq` in `partials/meta-pixel` | Sends **PageView only**. No Lead, Contact, ViewContent or Schedule events. No server-side events. The new pixel 1407331684572495 is not installed yet. |
| ChatGPT Ads pixel | YPTyqKwCMSTuLdM7QmBV88 | Direct `oaiq` in `partials/openai-pixel` | `page_viewed`, `lead_created`, custom `whatsapp`. Server-side Conversions API ready, needs its key in `.env`. |
| Cookie banner | – | `consent.js` | Shown to EU/UK visitors only. Drives GA4/Ads consent, Meta `fbq('consent')` and `oaiq('consent')`. |
| Tawk.to chat | – | `partials/tawk` | Sends a `contact_click` when someone opens the chat. |

Only one copy of each tag is installed (no duplicate GA4 or Ads config in the code). Nothing is installed through a plugin.

### Events the site sends today
- **GA4:** `generate_lead`, `contact_click`, `whatsapp_click`, `phone_click`, `email_click`, `cta_click`, `form_start`, `scroll_depth`, `file_download`, `outbound_click`, `view_work_click`, `proof_click`.
- **Google Ads:** the "Lead form sent" conversion, sent together with `generate_lead`. A secondary conversion for taps on WhatsApp, phone, email and chat (`contact_click`) is wired up in code and works once a label is added.
- **Lead storage:** every form creates one request (ARC-xxxx) in the portal. Since 26 Nov the campaign details (utm tags, gclid, gbraid, wbraid, oppref, landing page, referrer, first and latest touch) are saved with it.

---

## 2. Why Tag Assistant showed extra hits (analysis)

During one successful free trial submission you saw: 2 × "Lead form sent", 1 × GA4 `generate_lead`, 1 × Ads "Generate Lead", 1 × GA4 conversion, 2 × `form_start`.

What the code does, and what most likely explains each hit:

1. **Every event goes to both GA4 and Google Ads.** The site configures `gtag` for G-36RQKB0CMB *and* AW-11156317089, and events are sent without a destination. gtag therefore delivers each event to both. This is the most likely reason for **2 × `form_start`** (the form is only started once in the code, with a once-per-page guard) and for the **extra "Ads Generate Lead" hit**. *Confirm in Tag Assistant: the two hits should show different destinations (G- and AW-).*
2. **"Lead form sent" appearing twice.** The code sends the conversion exactly once per successful submission (inside the success branch of the form, after the server has answered OK). Likely causes of a second hit, all outside the page code: (a) Tag Assistant lists the conversion hit and the enhanced-conversions data hit as two lines, (b) the conversion label is also fired by a second source, such as a GA4-imported conversion or a tag inside GTM-TXS9HX9, (c) the conversion has no unique ID, so Google cannot recognise a repeat. *To confirm: check Google Ads > Goals > Conversions. If a GA4-imported "generate_lead" action is Primary alongside "Lead form sent", one lead is counted twice in Google Ads.*
3. **"GA4 conversion" hit.** `generate_lead` is marked as a key event in GA4, so GA4 labels that one hit as a conversion. This is expected and is the same single event as the `generate_lead` line.

What is already correct:
- Conversions fire only after the **server confirms** the submission (HTTP success), never on the submit click, never on page load, and **not on `/thank-you/`**, so a refresh cannot repeat the Google or GA4 conversion.
- The ChatGPT `lead_created` is deduplicated per request number.

What is missing (to fix in the proposal): the Google Ads conversion has **no `transaction_id`**, so Google cannot deduplicate it. We will send the request number (ARC-xxxx) as the transaction ID.

---

## 3. Proposed implementation

### 3.1 Principle: one source for each tag
We move browser tags into Google Tag Manager (GTM-TXS9HX9) and **remove** the direct copy at the same time. Never both. To make this safe and reversible, the website gets one setting, `TRACKING_MODE`:
- `direct` (today): the site loads gtag, Meta and OpenAI itself.
- `gtm`: the site loads **only** the GTM container, and pushes clean events to the data layer. The direct tags are not output at all.
Switching is one line in `.env` plus clearing the cache. GTM is prepared and tested in Preview mode first, while the site is still in `direct` mode, so nothing double-counts during testing.

### 3.2 What stays in code in both modes
- **Consent:** the default consent state is set in the page before GTM loads (EU/UK denied, rest granted, as today) and updated by the cookie banner. GTM tags use built-in consent checks.
- **Server-side events** (cannot live in GTM): Meta Conversions API and the OpenAI Conversions API, sent from our server with the same event IDs as the browser events.
- **Lead records** and attribution storage.

### 3.3 Data layer (one structure for everything)
Successful submission (pushed once, only after the server confirms, with the request number as ID):
```javascript
dataLayer.push({
  event: "architive_lead_success",
  lead_id: "ARC-1017",          // real request number
  form_type: "free_trial",      // quote | free_trial | contact
  service_type: "cad_drafting", // cad_drafting | bim_revit | scan_to_bim | architectural_visualization | other
  form_id: "cad_trial_form"
});
```
No names, emails, phone numbers or message text are ever put in the data layer or sent to GA4. (Enhanced conversions use Google's own supported method with consent, see 3.6.)
Engagement events use the same style: `architive_contact_click` (`method`: whatsapp | phone | email, `button_location`), `architive_form_start`, `architive_file_upload`, `architive_sample_download`, `architive_service_view`, `architive_portfolio_view`, `architive_pricing_view`.

### 3.4 What GTM will do with `architive_lead_success`
| Platform | What fires (once) | Dedup |
|---|---|---|
| GA4 | `generate_lead` + one inquiry-type event (`free_trial_request`, `quote_request` or `contact_form_submit`). In GA4 only `generate_lead` is a key event, so one inquiry is counted once; the specific event is for reporting by type. | `transaction_id` = lead_id |
| Google Ads | Existing "Lead form sent" conversion only | `transaction_id` = lead_id. Remove any second Primary conversion that counts the same lead (e.g. GA4-imported `generate_lead`). |
| Meta | `Lead` (browser) | `event_id` = lead_id, same ID sent by the server (CAPI) |
| ChatGPT Ads | `lead_created` (browser) | `event_id` = `lead_<lead_id>`, same ID sent by the server |

WhatsApp, phone and email taps trigger **separate** tags (GA4 `whatsapp_click` / `phone_click` / `email_click`, Meta `Contact`, OpenAI custom `whatsapp`) and never the lead conversion.

### 3.5 Meta Pixel and Conversions API
- New dataset **Architive | Website Pixel, ID 1407331684572495** replaces the old pixel 4612268002249962 so one site never feeds two pixels.
- Browser (via GTM): `PageView` (all pages), `ViewContent` (service and sample pages), `Lead` (only on `architive_lead_success`), `Contact` (WhatsApp / phone / email taps). `Schedule` is not used: the site has no booking feature.
- Server (CAPI, direct HTTPS call from our server, no paid connector): `Lead` and `Contact` with the same `event_id` as the browser, plus `fbp` / `fbc` / `fbclid`, IP and user agent. Email and phone are sent only **hashed (SHA-256)** and only when the visitor has allowed ad measurement.
- The CAPI access token is stored **only** in the server `.env` (`META_CAPI_TOKEN`), never in code or the browser.
- Tested with Meta Events Manager > Test Events (browser and server events must show as one deduplicated event).

### 3.6 Attribution (already partly in place)
Captured today: utm_source, utm_medium, utm_campaign, utm_content, utm_term, gclid, gbraid, wbraid, landing page, referrer, first touch and latest tagged touch, kept for 90 days across pages and saved with the lead.
To add: `fbclid` plus the Meta `_fbp` / `_fbc` cookie values, and a timestamp of the click (needed for offline imports).
Consent: stored attribution is used for ad platforms only when the visitor allowed it; the lead record itself keeps the campaign details because they are business information about the inquiry, not an ad-tracking cookie. (To confirm with the client / privacy policy review.)

### 3.7 Lead records and the Google Sheets tracker
- Each successful submission already creates exactly one request with a unique ID (ARC-xxxx). We add a **lead record** next to it with: request ID, date/time, name, company, email, phone, country, service, inquiry type (form_type), description, source, campaign, all attribution identifiers, **lead status** and a **test** flag.
- Statuses: New, Contacted, Qualified, Unqualified, Proposal sent, Negotiation, Won, Lost, Spam, Test. For Won: project value, currency, won date.
- Admin screen to change status, and "Test" / "Spam" leads are excluded from real lead counts.
- **Sheets sync:** the safest option is a Google Apps Script web-app attached to your existing Lead Tracker sheet. Our server sends each new lead (and each status change) to it with a secret key kept in `.env`; the sheet never exposes anything publicly and no Google credentials are stored on the website. Alternative: a Google service account with access to that sheet only. We recommend the Apps Script option.
- **Offline conversions (Qualified lead, Won deal):** the lead record keeps gclid / gbraid / wbraid and the click and submission timestamps, which is what a later offline import needs. We will not change those two conversion actions until the data is reliable.

### 3.8 Events that apply to this website
Implement: generate_lead, free_trial_request, quote_request, contact_form_submit, whatsapp_click, email_click, phone_click, form_start, file_upload (attachments chosen in the form), sample_download (the "View complete sheet" buttons), portfolio_view (open a sample or case study), service_view (the three service pages), pricing_view (the permit-revisions estimate and the hourly option).
Not applicable: `meeting_booked` (there is no booking tool).

### 3.9 Privacy and security
- GA4 gets no personal data: no names, emails, phones, descriptions or files, and no personal data in URLs or parameters. The only ID is the request number.
- Review the GA4 setting "User-provided data collection" (keep it off); enhanced conversions go only to Google Ads, only with consent.
- API credentials (Meta token, OpenAI key, Sheets key) live only in the server `.env`.
- The privacy policy will be updated to name Meta, ChatGPT Ads and the server-side sending.

---

## 4. Delivery plan (nothing goes live until you approve)

1. **Phase 1, safe fixes (small):** send each GA4 event only to GA4; add `transaction_id` to the Ads conversion; Meta `Lead`/`Contact` and the new pixel ID; Meta CAPI + OpenAI CAPI with matching IDs; `fbclid`/`fbp`/`fbc` capture; lead record + statuses + test flag; the new engagement events.
2. **Phase 2, GTM:** build the container (variables, triggers, tags, consent), test in Preview and Tag Assistant while the site is still `direct`, then flip `TRACKING_MODE=gtm` in one step and re-test.
3. **Phase 3, Sheets sync** and the admin lead screen.
4. **Phase 4, offline conversions** (separate, after real data exists).

### Test checklist (before launch)
Tag Assistant, GA4 DebugView, Google Ads conversion diagnostics, Meta Test Events, ChatGPT Ads test session. Cases: successful submission, failed submission (no conversion), repeated server response, thank-you refresh, direct thank-you visit, WhatsApp / phone / email taps, UTM and click-id carry-over between pages, EU consent declined (nothing sent to ad platforms), test leads excluded from reports.
Acceptance criteria are exactly the list in your brief.

---

## 5. Decisions and items we need from you

1. **Approve the plan** above (or tell us what to change) before anything is published.
2. **Google Ads:** in Conversions, tell us whether a GA4-imported `generate_lead` action also exists and is Primary. If so, keep only "Lead form sent" as Primary.
3. **Google Tag Manager access:** we need Edit access to container GTM-TXS9HX9 (or you build the tags from our written spec).
4. **Sheets:** the Lead Tracker link and which columns it uses today, and your choice of Apps Script (recommended) or service account.
5. **Service types:** the form has Visualization, BIM and Revit, CAD drafting, Ongoing production support and Not sure. `scan_to_bim` is not a separate choice today. Do you want it added to the form?
6. Confirm that lead records may keep campaign details for visitors who declined ad cookies (see 3.6).
