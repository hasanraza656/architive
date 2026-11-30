# Tracking system: test results and the live test checklist

Date: 28 Nov 2026. Nothing below has been published to the live site yet.

## A. What has already been tested (automated, in the development copy)
209 automated tests pass (the one failing test, `DraftCaseStudiesTest`, was failing before this work and is unrelated). New tests in `tests/Feature/LeadTrackingTest.php` and `OpenAiServerEventsTest.php`:

| Requirement | Result |
|---|---|
| One successful inquiry creates exactly one lead record with the request number as the unique key | passed |
| Starting values: Lead Status New, Lead Quality Unreviewed, Record Type Genuine / Test, Offline Sync Status Not Ready | passed |
| All six service options accepted and mapped (cad_drafting, bim_revit, scan_to_bim, architectural_visualization, other) | passed |
| Failed submission (validation error) creates no lead and sends nothing anywhere | passed |
| Declined ad cookies: utm_* and landing page kept, **no** gclid / gbraid / wbraid / fbclid / fbc / fbp / oppref stored, **nothing** sent to OpenAI or Meta from the server | passed |
| Test records (`?arc_test=1` or an `@example.com` style address): stored as Test, no OpenAI / Meta events; Meta receives them only as flagged TEST events while a Meta test code is set | passed |
| Meta Conversions API: Lead with event id `lead_<request number>` (same as the browser), hashed email, `_fbp`/`_fbc`, address without query string, token never in a URL | passed |
| Meta / OpenAI problems never break the enquiry; no token = nothing sent | passed |
| WhatsApp tap: one OpenAI `whatsapp` event + one Meta `Contact` event from the server with the browser's id; a repeat of the same tap is ignored | passed |
| Google Sheets payload uses the exact 06_Lead_Tracker column names; starting values are separate (written only when the row is created) | passed |
| Sheets sync failure is logged, retried with growing waits (1, 2, 4 … 360 min, 15 tries), never duplicates, lead is kept; nothing is sent until the sheet is configured | passed |
| `direct` and `gtm` modes never load both; a tester can preview GTM in their own browser only | passed |
| Pages contain no secrets (Meta token, OpenAI key, sheet secret / address) | passed |

Browser logic (the page scripts were run in a simulated browser for both modes):
| Case | direct mode | gtm mode |
|---|---|---|
| Successful lead | GA4 `generate_lead` + `free_trial_request` (transaction_id = request number), **one** Google Ads conversion (transaction_id = request number), **one** Meta `Lead` (eventID `lead_ARC-…`), data layer `architive_lead_success` | data layer `architive_lead_success` only (GTM sends the tags) |
| Same lead again (duplicate callback / refresh) | nothing | nothing |
| WhatsApp tap (two quick clicks) | one `contact_click` + one `whatsapp_click` (GA4), Meta `Contact`, OpenAI `whatsapp`, server beacon; **no lead event** | data layer `architive_contact_click`, OpenAI `whatsapp`, server beacon |
| Test visitor | GA4 events marked `traffic_type=internal`; **no** Ads / Meta / OpenAI | same |

Google Apps Script (`docs/lead-sheet-sync.gs`) was tested against a copy of the real 49-column header row: wrong secret refused; new lead inserted with starting values; re-sent lead updates the same row (no duplicate); team-entered values (quality, status, owner, notes, quote, even an edited name) are never overwritten, empty cells are filled; text that looks like a formula is stored as text; bad lead ids refused.

## B. What cannot be tested here and must be checked after upload (needs the live accounts)
Please do these in order. Use the test switch so nothing pollutes reporting: open any page once with `?arc_test=1` (undo with `?arc_test=0`).

1. **Sheets:** deploy the Apps Script (see the top of `docs/lead-sheet-sync.gs`), put `LEAD_SHEET_URL` and `LEAD_SHEET_SECRET` in the live `.env`, clear the cache. With `?arc_test=1` submit the free trial form. Expect: one new row in `06_Lead_Tracker` with Record Type = Test, Lead Status New, Lead Quality Unreviewed, both Offline Sync = Not Ready. If the row does not appear: `php artisan leads:sync --lead=ARC-xxxx` (or wait one minute: it retries by itself).
2. **GA4 DebugView / Realtime:** submit once → exactly one `generate_lead` and one `free_trial_request`, with `traffic_type = internal`. Tap WhatsApp → one `whatsapp_click` (+ one `contact_click`), no `generate_lead`. Refresh the thank-you page → nothing new.
3. **Meta Events Manager > Test events:** put the test code in `.env` as `META_TEST_EVENT_CODE`, submit a test form: the server `Lead` appears flagged as a test event. Remove the code afterwards.
4. **Meta (real, not test):** submit once **without** `?arc_test=1` (then mark the row Test in the sheet): browser `Lead` and server `Lead` with the same event id show as ONE deduplicated event; tap WhatsApp → one `Contact`.
5. **ChatGPT Ads test session:** submit once (not test mode) → one `lead_created`; tap WhatsApp → one `whatsapp`. Refresh the thank-you page → no second lead.
6. **Google Ads:** Goals > Conversions > "Lead form sent": the diagnostics show one conversion per submission. In Tag Assistant, a submission must show ONE "Lead form sent" hit, ONE GA4 `generate_lead` and no Google Ads copy of the GA4 events.
7. **Consent:** in a browser set to an EU time zone / language (or choose Decline in the banner), submit a form and tap WhatsApp: nothing reaches Google Ads, Meta or OpenAI, and the new row shows Consent Status "Ad measurement not allowed" with empty GCLID / FBCLID columns.
8. **Direct thank-you visit:** open `/thank-you/` directly: no Google, GA4 or Meta lead event. (The ChatGPT lead is sent there only when the page was reached from a real submission.)
9. **UTM carry-over:** open `/lp/cad-drafting/?utm_source=chatgpt&utm_medium=paid&utm_campaign=cad_support_us&utm_content=AD123`, click to another page, then submit the form from the pop-up: the row shows Lead Source = ChatGPT Ads, Campaign = cad_support_us, Ad Name = AD123, Landing Page = /lp/cad-drafting/.
10. **GTM:** follow `docs/GTM-BUILD-SPEC.md` section 1 (Preview with `?tracking=gtm&arc_test=1`) before switching `TRACKING_MODE`.

Excluding tests from genuine reporting: filter the sheet and any dashboard on Record Type = Genuine. Test submissions are also marked `traffic_type=internal` in GA4 (add the data filter described in the spec) and never sent to Google Ads, Meta (except flagged test events) or OpenAI.

## C. New environment values (server `.env`, never in code or chat)
```
META_CAPI_TOKEN=            # Meta access token (new one, generated in Events Manager)
META_TEST_EVENT_CODE=       # only while testing in Events Manager, then remove
OPENAI_CAPI_KEY=            # OpenAI Conversions API key (from the earlier step)
LEAD_SHEET_URL=             # Apps Script web app URL
LEAD_SHEET_SECRET=          # same secret as the Apps Script property LEAD_SHEET_SECRET
TRACKING_MODE=direct        # change to gtm only at cut-over (docs/GTM-BUILD-SPEC.md)
```
Optional: `META_PIXEL_ID` (default is the new pixel 1407331684572495). Remove any old `META_PIXEL_ID=4612268002249962` line from the live `.env` so the new default applies.

## D. Meta checks before switching pixels
- In Events Manager, open the **old** pixel (4612268002249962) > Connected assets / Ads: note every active campaign or ad set that optimises on its events. Those ad sets must be pointed at the new pixel (Ads Manager > ad set > Conversion > Pixel) and the new pixel needs a few days of events before it optimises well. Do not delete the old pixel.
- The **pending managed CAPI connection** (a partner / gateway connection in Events Manager) must be **removed or left unconfirmed**: with it active the same Lead would arrive from the managed connection and from our server. Our direct implementation uses matching event ids, but two server sources would still double the events Meta cannot match.
