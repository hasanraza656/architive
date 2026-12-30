<?php

namespace App\Services\Leads;

use App\Mail\ContactEnquiry;
use App\Models\Lead;
use App\Models\Order;
use App\Services\Ads\MetaEvents;
use App\Services\Ads\OpenAiEvents;
use App\Support\Attribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * One lead record per successful website inquiry, plus the server-side ad events and the Google Sheets copy.
 * Everything here is best effort: a problem is logged and can never stop or delay the enquiry itself.
 */
class LeadService
{
    public const FORM_TYPES = ['quote', 'free_trial', 'contact'];

    public function __construct(private SheetsSync $sheets, private OpenAiEvents $openai, private MetaEvents $meta)
    {
    }

    /** dataLayer / GA4 service_type values. */
    public static function serviceType(?string $service): string
    {
        return match ($service) {
            'cad' => 'cad_drafting',
            'bim' => 'bim_revit',
            'scan-bim' => 'scan_to_bim',
            'visualization' => 'architectural_visualization',
            default => 'other',   // outsourcing, unsure, permit-revisions, renovations, nothing chosen
        };
    }

    /** Test submissions: the tester flag from ?arc_test=1, or an address on a domain that can never be a real client. */
    public static function looksLikeTest(Request $request, ?string $email): bool
    {
        if ($request->input('is_test') === '1') {
            return true;
        }

        return (bool) preg_match('/@(example\.(com|org|net|test)|test\.test|invalid)$/i', (string) $email);
    }

    /** Creates (once) the lead record for an order. Safe to call again: the request number is the unique key. */
    public function capture(Order $order, array $data, Request $request, string $formType, ?array $attr, bool $adsConsent, bool $isTest, ?string $formId = null): ?Lead
    {
        try {
            $first = $attr['first'] ?? [];
            $last = $attr['last'] ?? [];
            $tagged = ! empty($last['utm_source']) ? $last : (! empty($first['utm_source']) ? $first : ($last ?: $first));
            $pick = fn (string $k) => $last[$k] ?? $first[$k] ?? null;     // latest touch wins for click ids
            $fbclid = $adsConsent ? $pick('fbclid') : null;

            $lead = Lead::firstOrCreate(['lead_id' => $order->number], [
                'order_id' => $order->id,
                'submitted_at' => now(),
                'form_type' => in_array($formType, self::FORM_TYPES, true) ? $formType : 'contact',
                'service' => $order->service,
                'service_type' => self::serviceType($order->service),
                'form_id' => $formId ? Str::limit($formId, 60, '') : null,
                'name' => Str::limit((string) $order->customer?->name, 160, ''),
                'company' => $order->company,
                'email' => mb_strtolower((string) $order->customer?->email),
                'phone' => isset($data['phone']) ? Str::limit((string) $data['phone'], 60, '') : null,
                'country' => isset($data['country']) ? Str::limit((string) $data['country'], 80, '') : null,
                'project_description' => $order->brief,
                'utm_source' => $tagged['utm_source'] ?? null,
                'utm_medium' => $tagged['utm_medium'] ?? null,
                'utm_campaign' => $tagged['utm_campaign'] ?? null,
                'utm_content' => $tagged['utm_content'] ?? null,
                'utm_term' => $tagged['utm_term'] ?? null,
                'landing_page' => Str::limit((string) ($first['landing'] ?? $last['landing'] ?? ''), 255, '') ?: null,
                'referrer' => Str::limit((string) ($first['referrer'] ?? $last['referrer'] ?? ''), 255, '') ?: null,
                'first_touch' => $first ? json_encode($first) : null,
                'latest_touch' => ($last && $last !== $first) ? json_encode($last) : null,
                // advertising identifiers: only with the visitor's ad consent
                'gclid' => $adsConsent ? $pick('gclid') : null,
                'gbraid' => $adsConsent ? $pick('gbraid') : null,
                'wbraid' => $adsConsent ? $pick('wbraid') : null,
                'fbclid' => $fbclid,
                'fbc' => $adsConsent ? ($this->cookie($request, '_fbc') ?: null) : null,
                'fbp' => $adsConsent ? ($this->cookie($request, '_fbp') ?: null) : null,
                'oppref' => $adsConsent ? ($pick('oppref') ?: $this->cookie($request, '__oppref') ?: null) : null,
                'ads_consent' => $adsConsent,
                'record_type' => $isTest ? 'Test' : 'Genuine',
            ]);

            return $lead->wasRecentlyCreated ? $lead->refresh() : $lead;   // refresh = load the database starting values (New / Unreviewed / Not Ready)
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Server copies of the browser Lead / lead_created events (same event ids = no double counting). Consent and real leads only. */
    public function sendAdEvents(Request $request, Order $order, Lead $lead): void
    {
        if (! $lead->ads_consent) {
            return;   // declined ad cookies are never bypassed through the server
        }
        // Test records never reach ad platforms, with one exception: while META_TEST_EVENT_CODE is set (a Meta Events Manager testing session) they are sent
        // to Meta flagged as TEST events, which Meta shows only in its Test events tab and never uses for ad optimisation.
        $metaTestOnly = $lead->isTest() && ! empty(config('services.meta_capi.test_code'));
        if ($lead->isTest() && ! $metaTestOnly) {
            return;
        }
        try {
            $source = url()->previous() ?: pu('contact', [], [], true);
            $ua = mb_substr((string) $request->userAgent(), 0, 300);
            if (! $metaTestOnly) {
                $this->openai->lead($order, [
                    'consent' => true, 'oppref' => $lead->oppref, 'obref' => $this->cookie($request, '__obref'),
                    'ip' => $request->ip(), 'user_agent' => $ua, 'source_url' => $source,
                ]);
            }
            $this->meta->lead($order, [
                'consent' => true, 'fbp' => $lead->fbp, 'fbc' => $lead->fbc, 'fbclid' => $lead->fbclid,
                'ip' => $request->ip(), 'user_agent' => $ua, 'source_url' => $source,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** First attempt right after the visitor has their answer; the scheduled `leads:sync` command retries anything that failed. */
    public function syncSoon(Lead $lead): void
    {
        $done = false;
        app()->terminating(function () use ($lead, &$done) {
            if (! $done) {
                $done = true;
                $this->sheets->attempt($lead);
            }
        });
    }

    /** What the browser needs for its dataLayer event (no personal data). */
    public static function clientInfo(Lead $lead): array
    {
        return ['id' => $lead->lead_id, 'form_type' => $lead->form_type, 'service_type' => $lead->service_type, 'form_id' => $lead->form_id, 'record_type' => strtolower($lead->record_type)];
    }

    private function cookie(Request $request, string $name): string
    {
        $v = (string) $request->cookies->get($name, '');

        return (strlen($v) <= 200 && preg_match('/^[\x21-\x7E]*$/', $v)) ? $v : '';
    }
}
