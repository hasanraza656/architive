<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Order;
use App\Services\Leads\SheetsSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Lead records, consent handling, test records, Meta Conversions API and the Google Sheets sync. */
class LeadTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET = 'https://script.google.com/macros/s/TEST/exec';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.recaptcha.site_key' => 'k', 'services.recaptcha.secret_key' => 's', 'site.admin_email' => 'admin@example.com',
            'services.openai_pixel' => ['enabled' => true, 'id' => 'PIX123', 'debug' => false, 'api_key' => 'openai-key', 'server_events' => true, 'server_whatsapp' => true],
            'services.meta_pixel' => ['enabled' => true, 'id' => '1407331684572495'],
            'services.meta_capi' => ['enabled' => true, 'token' => 'EAAmeta-secret-token', 'test_code' => null, 'version' => 'v23.0'],
            'services.lead_sheet' => ['url' => self::SHEET, 'secret' => 'sheet-secret'],
            'app.url' => 'https://architive.net',
        ]);
        Mail::fake();
    }

    private function fakes(array $extra = []): void
    {
        Http::fake($extra + [
            'www.google.com/*' => Http::response(['success' => true]),
            'bzr.openai.com/*' => Http::response(['ok' => true]),
            'graph.facebook.com/*' => Http::response(['events_received' => 1]),
            'script.google.com/*' => Http::response(['ok' => true, 'action' => 'inserted']),
        ]);
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'name' => 'Pat Buyer', 'email' => 'Pat@Studio-Mail.dev', 'service' => 'scan-bim', 'message' => 'Scan to BIM for a two storey office please.',
            'consent' => '1', 'g-recaptcha-response' => 'tok', 'form_type' => 'free_trial', 'form_id' => 'cad_drafting_trial_form', 'ads_consent' => '1',
            'attribution' => json_encode([
                'first' => ['utm_source' => 'chatgpt', 'utm_medium' => 'paid', 'utm_campaign' => 'cad_support_us', 'utm_content' => 'ad_77', 'oppref' => 'opp_1', 'gclid' => 'GCL123456789', 'fbclid' => 'FBC123456789', 'landing' => '/lp/cad-drafting/', 'referrer' => 'https://chatgpt.com/'],
                'last' => ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'brand', 'landing' => '/about-us/'],
            ]),
        ], $over);
    }

    private function sentTo(string $host): array
    {
        $out = [];
        foreach (Http::recorded() as [$req]) {
            if (str_contains($req->url(), $host)) {
                $out[] = $req;
            }
        }

        return $out;
    }

    public function test_one_submission_creates_one_lead_with_the_starting_values_and_the_new_service(): void
    {
        $this->fakes();
        $this->postJson('/contact/send', $this->form())->assertOk()->assertJsonPath('lead.service_type', 'scan_to_bim')->assertJsonPath('lead.form_type', 'free_trial');

        $this->assertSame(1, Lead::count());
        $l = Lead::first();
        $o = Order::first();
        $this->assertSame($o->number, $l->lead_id);
        $this->assertSame('scan-bim', $l->service);
        $this->assertSame(['New', 'Unreviewed', 'Genuine', 'Not Ready'], [$l->lead_status, $l->lead_quality, $l->record_type, $l->offline_sync_status]);
        $this->assertSame('pat@studio-mail.dev', $l->email);
        $this->assertSame('google', $l->utm_source);                      // latest tagged touch for the campaign fields
        $this->assertSame('/lp/cad-drafting/', $l->landing_page);         // original landing page = first touch
        $this->assertSame('chatgpt', json_decode($l->first_touch, true)['utm_source']);
        $this->assertSame('GCL123456789', $l->gclid);
        $this->assertSame('FBC123456789', $l->fbclid);
        $this->assertTrue($l->ads_consent);
    }

    public function test_every_service_option_is_accepted_and_mapped(): void
    {
        $this->fakes();
        foreach (['cad' => 'cad_drafting', 'bim' => 'bim_revit', 'scan-bim' => 'scan_to_bim', 'visualization' => 'architectural_visualization', 'outsourcing' => 'other', 'unsure' => 'other'] as $svc => $type) {
            $this->postJson('/contact/send', $this->form(['service' => $svc, 'email' => "x-{$svc}@studio-mail.dev"]))->assertOk()->assertJsonPath('lead.service_type', $type);
        }
        $this->assertSame(6, Lead::count());
    }

    public function test_declined_ad_cookies_keep_basic_attribution_but_no_ad_identifiers_and_no_server_events(): void
    {
        $this->fakes();
        $this->postJson('/contact/send', $this->form(['ads_consent' => '0']))->assertOk();

        $l = Lead::first();
        $this->assertFalse($l->ads_consent);
        $this->assertSame('google', $l->utm_source);                       // utm_* is basic campaign attribution
        $this->assertSame('/lp/cad-drafting/', $l->landing_page);
        foreach (['gclid', 'gbraid', 'wbraid', 'fbclid', 'fbc', 'fbp', 'oppref'] as $col) {
            $this->assertNull($l->$col, $col);
        }
        $this->assertStringNotContainsString('oppref', json_encode(Order::first()->attribution));
        $this->assertStringNotContainsString('gclid', json_encode(Order::first()->attribution));
        $this->assertSame([], $this->sentTo('bzr.openai.com'));            // consent is not bypassed through the server
        $this->assertSame([], $this->sentTo('graph.facebook.com'));
    }

    public function test_test_records_are_marked_and_never_reach_ad_platforms(): void
    {
        $this->fakes();
        $this->postJson('/contact/send', $this->form(['is_test' => '1']))->assertOk()->assertJsonPath('lead.record_type', 'test');
        $this->postJson('/contact/send', $this->form(['email' => 'qa@example.com']))->assertOk()->assertJsonPath('lead.record_type', 'test');

        $this->assertSame(2, Lead::where('record_type', 'Test')->count());
        $this->assertSame([], $this->sentTo('bzr.openai.com'));
        $this->assertSame([], $this->sentTo('graph.facebook.com'));
        $sheet = $this->sentTo('script.google.com');                         // but they still reach the CRM, marked Test
        $this->assertCount(2, $sheet);
        $this->assertSame('Test', $sheet[0]['defaults']['Record Type']);
    }

    public function test_a_meta_testing_session_receives_test_leads_flagged_as_test_events_only(): void
    {
        $this->fakes();
        config(['services.meta_capi.test_code' => 'TEST123']);
        $this->postJson('/contact/send', $this->form(['is_test' => '1']))->assertOk();

        $this->assertCount(1, $this->sentTo('graph.facebook.com'));
        $this->assertSame('TEST123', $this->sentTo('graph.facebook.com')[0]['test_event_code']);
        $this->assertSame([], $this->sentTo('bzr.openai.com'));            // OpenAI still gets nothing from a test record
    }

    public function test_failed_submission_creates_nothing(): void
    {
        $this->fakes();
        $this->postJson('/contact/send', $this->form(['message' => 'short']))->assertStatus(422);
        $this->assertSame(0, Lead::count());
        $this->assertSame([], $this->sentTo('graph.facebook.com'));
        $this->assertSame([], $this->sentTo('script.google.com'));
    }

    public function test_meta_lead_uses_the_same_event_id_as_the_browser_and_hashes_the_email(): void
    {
        $this->fakes();
        config(['services.meta_capi.test_code' => 'TEST123']);
        $this->withCredentials()->withUnencryptedCookies(['_fbp' => 'fb.1.111.222', '_fbc' => 'fb.1.111.abc'])
            ->withHeader('Referer', 'https://architive.net/lp/cad-drafting/?email=a@b.c')->postJson('/contact/send', $this->form())->assertOk();

        $order = Order::first();
        $calls = $this->sentTo('graph.facebook.com');
        $this->assertCount(1, $calls);
        $this->assertStringContainsString('/1407331684572495/events', $calls[0]->url());
        $this->assertStringNotContainsString('EAAmeta', $calls[0]->url());   // the token is never in a URL
        $e = $calls[0]['data'][0];
        $this->assertSame('Lead', $e['event_name']);
        $this->assertSame('lead_' . $order->number, $e['event_id']);          // fbq('track','Lead',{}, {eventID:'lead_ARC-...'}) in the browser
        $this->assertSame('website', $e['action_source']);
        $this->assertSame(hash('sha256', 'pat@studio-mail.dev'), $e['user_data']['em'][0]);
        $this->assertSame('fb.1.111.222', $e['user_data']['fbp']);
        $this->assertSame('https://architive.net/lp/cad-drafting/', $e['event_source_url']);   // no query string
        $this->assertSame('TEST123', $calls[0]['test_event_code']);
        $this->assertStringNotContainsString('Pat', json_encode($e));        // no plain-text name
    }

    public function test_meta_event_is_not_sent_without_a_token_and_a_failure_never_breaks_the_enquiry(): void
    {
        $this->fakes();
        config(['services.meta_capi.token' => null]);
        $this->postJson('/contact/send', $this->form())->assertOk();
        $this->assertSame([], $this->sentTo('graph.facebook.com'));

        config(['services.meta_capi.token' => 'EAAmeta-secret-token']);
        $this->fakes(['graph.facebook.com/*' => Http::response('boom', 500)]);
        $this->postJson('/contact/send', $this->form(['email' => 'second@studio-mail.dev']))->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(2, Lead::count());
    }

    public function test_whatsapp_beacon_sends_meta_contact_with_the_browser_id_once(): void
    {
        $this->fakes();
        $body = ['id' => 'wa_abcd1234xyz', 'at' => (int) (microtime(true) * 1000), 'path' => '/lp/cad-drafting/'];
        $this->withCredentials()->withUnencryptedCookie('_fbp', 'fb.1.111.222')->postJson('/ads/whatsapp', $body)->assertNoContent();
        $this->withCredentials()->withUnencryptedCookie('_fbp', 'fb.1.111.222')->postJson('/ads/whatsapp', $body)->assertNoContent();

        $meta = $this->sentTo('graph.facebook.com');
        $this->assertCount(1, $meta);
        $e = $meta[0]['data'][0];
        $this->assertSame(['Contact', 'wa_abcd1234xyz', 'whatsapp'], [$e['event_name'], $e['event_id'], $e['custom_data']['content_name']]);
        $this->assertCount(1, $this->sentTo('bzr.openai.com'));              // and the same id to OpenAI
    }

    public function test_sheet_payload_uses_the_exact_column_names_and_keeps_starting_values_separate(): void
    {
        $this->fakes();
        $this->postJson('/contact/send', $this->form())->assertOk();

        $call = $this->sentTo('script.google.com')[0];
        $this->assertSame('sheet-secret', $call['secret']);
        $this->assertSame(Order::first()->number, $call['lead_id']);
        $f = $call['fields'];
        $this->assertSame($call['lead_id'], $f['Lead ID']);
        $this->assertSame('Pat Buyer', $f['Client Name']);
        $this->assertSame('Scan-to-BIM', $f['Service Requested']);
        $this->assertSame('Free trial request', $f['Inquiry Type']);
        $this->assertSame('Google Ads', $f['Lead Source']);
        $this->assertSame('chatgpt / paid / cad_support_us', $f['First Touch Source']);
        $this->assertSame('google / cpc / brand', $f['Latest Non-Direct Source']);
        $this->assertSame('GCL123456789', $f['GCLID']);
        $this->assertArrayNotHasKey('Lead Status', $f);                       // manual / starting fields are never in "fields"
        $this->assertArrayNotHasKey('Notes', $f);
        $this->assertSame(['Lead Status' => 'New', 'Lead Quality' => 'Unreviewed', 'Record Type' => 'Genuine', 'Google Offline Sync Status' => 'Not Ready', 'Meta Offline Sync Status' => 'Not Ready'], $call['defaults']);
        $this->assertSame('synced', Lead::first()->sheet_status);
    }

    public function test_failed_sheet_sync_is_logged_retried_with_backoff_and_never_duplicated(): void
    {
        $this->fakes(['script.google.com/*' => Http::sequence()->push('down', 500)->push(['ok' => false, 'error' => 'tab not found'])->push(['ok' => true, 'action' => 'updated'])]);
        $this->postJson('/contact/send', $this->form())->assertOk();                 // attempt 1 fails
        $lead = Lead::first();
        $this->assertSame(['pending', 1], [$lead->sheet_status, $lead->sheet_attempts]);
        $this->assertNotNull($lead->sheet_next_attempt_at);
        $this->assertStringContainsString('HTTP 500', $lead->sheet_error);

        $this->artisan('leads:sync')->assertSuccessful();                            // not due yet: nothing is sent
        $this->assertCount(1, $this->sentTo('script.google.com'));

        $this->travel(2)->minutes();
        $this->artisan('leads:sync')->assertSuccessful();                            // attempt 2 fails, waits longer
        $lead->refresh();
        $this->assertSame(2, $lead->sheet_attempts);
        $this->assertStringContainsString('tab not found', $lead->sheet_error);
        $this->assertTrue($lead->sheet_next_attempt_at->gt(now()->addMinutes(1)));

        $this->travel(5)->minutes();
        $this->artisan('leads:sync')->assertSuccessful();                            // attempt 3 succeeds
        $lead->refresh();
        $this->assertSame(['synced', null], [$lead->sheet_status, $lead->sheet_error]);

        $this->travel(10)->minutes();
        $this->artisan('leads:sync')->assertSuccessful();                            // synced leads are never sent again
        $this->assertCount(3, $this->sentTo('script.google.com'));
        $this->assertSame(1, Lead::count());
    }

    public function test_sheet_sync_gives_up_after_the_last_attempt_and_the_lead_is_kept(): void
    {
        $this->fakes(['script.google.com/*' => Http::response('down', 500)]);
        $this->postJson('/contact/send', $this->form())->assertOk();
        $lead = Lead::first();
        $lead->forceFill(['sheet_attempts' => SheetsSync::MAX_ATTEMPTS - 1])->save();

        app(SheetsSync::class)->attempt($lead->fresh());
        $this->assertSame('failed', $lead->fresh()->sheet_status);
        $this->assertNotNull(Lead::first());
    }

    public function test_nothing_is_sent_to_the_sheet_until_it_is_configured(): void
    {
        $this->fakes();
        config(['services.lead_sheet.url' => null]);
        $this->postJson('/contact/send', $this->form())->assertOk();
        $this->assertSame([], $this->sentTo('script.google.com'));
        $this->assertSame('pending', Lead::first()->sheet_status);

        config(['services.lead_sheet.url' => self::SHEET]);
        $this->artisan('leads:sync')->assertSuccessful();
        $this->assertSame('synced', Lead::first()->fresh()->sheet_status);
    }

    public function test_direct_and_gtm_modes_never_load_both(): void
    {
        config(['services.analytics.enabled' => true, 'services.analytics.ga4_id' => 'G-TEST1', 'services.gtm.id' => 'GTM-TXS9HX9']);
        $get = fn () => $this->withoutMiddleware(\App\Http\Middleware\EnsureTrailingSlash::class)->get('/lp/cad-drafting/')->assertOk()->getContent();

        config(['services.gtm.mode' => 'direct']);
        $html = $get();
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=G-TEST1', $html);
        $this->assertStringContainsString('fbevents.js', $html);
        $this->assertStringNotContainsString('GTM-TXS9HX9', $html);

        config(['services.gtm.mode' => 'gtm']);
        $html = $get();
        $this->assertStringContainsString("'dataLayer','GTM-TXS9HX9'", $html);
        $this->assertStringContainsString('ns.html?id=GTM-TXS9HX9', $html);
        $this->assertStringNotContainsString('gtag/js?id=', $html);           // no direct GA4 / Ads
        $this->assertStringNotContainsString('fbevents.js', $html);            // no direct Meta pixel
        $this->assertStringContainsString('oaiq', $html);                      // OpenAI stays direct
        $this->assertSame(1, substr_count($html, "'dataLayer','GTM-TXS9HX9'"));
    }

    public function test_a_tester_can_preview_gtm_in_their_own_browser_only(): void
    {
        config(['services.analytics.enabled' => true, 'services.analytics.ga4_id' => 'G-TEST1', 'services.gtm.id' => 'GTM-TXS9HX9', 'services.gtm.mode' => 'direct']);
        $res = $this->withoutMiddleware(\App\Http\Middleware\EnsureTrailingSlash::class)->get('/lp/cad-drafting/?tracking=gtm')->assertOk();
        $this->assertStringContainsString("'dataLayer','GTM-TXS9HX9'", $res->getContent());
        $res->assertCookie('arc_tracking', 'gtm', false);

        $other = $this->withoutMiddleware(\App\Http\Middleware\EnsureTrailingSlash::class)->get('/lp/cad-drafting/')->assertOk()->getContent();   // everyone else
        $this->assertStringNotContainsString('GTM-TXS9HX9', $other);
    }

    public function test_pages_ship_the_data_layer_helpers_and_no_secrets(): void
    {
        $html = $this->withoutMiddleware(\App\Http\Middleware\EnsureTrailingSlash::class)->get('/lp/cad-drafting/')->assertOk()->getContent();
        foreach (['architive_lead_success', 'architive_contact_click', 'architive_event', 'window.architiveLead', 'transaction_id', 'arc_test'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        foreach (['EAAmeta-secret-token', 'sheet-secret', 'openai-key', 'script.google.com'] as $secret) {
            $this->assertStringNotContainsString($secret, $html, $secret);
        }
        $this->assertStringContainsString('name="form_type" value="free_trial"', $html);
        $this->assertStringContainsString('name="form_id" value="cad_drafting_trial_form"', $html);
    }
}
