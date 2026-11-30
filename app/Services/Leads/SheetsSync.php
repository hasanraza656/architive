<?php

namespace App\Services\Leads;

use App\Mail\ContactEnquiry;
use App\Models\Lead;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends each lead to the client's Google Sheets CRM (tab 06_Lead_Tracker) through an Apps Script web app (docs/lead-sheet-sync.gs).
 *
 * - Lead ID is the unique key. The script updates the existing row when it finds that Lead ID, otherwise it adds one, so retries never create
 *   duplicates. On an existing row it only fills cells that are still empty: nothing the team typed (quality, status, owner, follow-ups,
 *   quotes, revenue, notes, ...) is ever overwritten.
 * - Starting values (New / Unreviewed / Genuine or Test / Not Ready) are written only when the row is first created.
 * - A failed attempt is logged and retried by `php artisan leads:sync` with growing waits (1, 2, 4 ... up to 6 hours), 15 tries in all,
 *   then the lead is marked `failed` (it stays visible with the error text in the leads table).
 * - The shared secret and the web-app address live in .env only (LEAD_SHEET_SECRET, LEAD_SHEET_URL).
 */
class SheetsSync
{
    public const MAX_ATTEMPTS = 15;

    public function configured(): bool
    {
        return (bool) (config('services.lead_sheet.url') && config('services.lead_sheet.secret'));
    }

    /** One attempt. Updates the lead's sync fields. Returns true when the sheet confirmed it. */
    public function attempt(Lead $lead): bool
    {
        if (! $this->configured() || $lead->sheet_status === 'synced') {
            return $lead->sheet_status === 'synced';
        }

        $error = null;
        try {
            $response = Http::asJson()->acceptJson()->timeout(20)->post(config('services.lead_sheet.url'), [
                'secret' => config('services.lead_sheet.secret'),
                'lead_id' => $lead->lead_id,
                'fields' => $this->fields($lead),
                'defaults' => $this->defaults($lead),
            ]);
            $json = $response->json();
            if ($response->successful() && is_array($json) && ! empty($json['ok'])) {
                $lead->forceFill(['sheet_status' => 'synced', 'sheet_synced_at' => now(), 'sheet_error' => null, 'sheet_next_attempt_at' => null, 'sheet_attempts' => $lead->sheet_attempts + 1])->save();
                if (! empty($json['missing'])) {
                    Log::warning('Lead sheet: columns not found in the tab', ['columns' => $json['missing']]);
                }

                return true;
            }
            $error = 'HTTP ' . $response->status() . ' ' . mb_substr(is_array($json) ? (string) ($json['error'] ?? '') : strip_tags($response->body()), 0, 200);
        } catch (ConnectionException $e) {
            $error = 'Connection: ' . mb_substr($e->getMessage(), 0, 200);
        } catch (\Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 250);
        }

        $attempts = $lead->sheet_attempts + 1;
        $lead->forceFill([
            'sheet_attempts' => $attempts,
            'sheet_status' => $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'pending',
            'sheet_error' => $error,
            'sheet_next_attempt_at' => now()->addMinutes(min(2 ** ($attempts - 1), 360)),
        ])->save();
        Log::warning('Lead sheet sync failed', ['lead' => $lead->lead_id, 'attempt' => $attempts, 'error' => $error]);

        return false;
    }

    /** Facts about the inquiry, keyed by the exact column names of 06_Lead_Tracker. Filled only into empty cells of an existing row. */
    public function fields(Lead $lead): array
    {
        $first = json_decode((string) $lead->first_touch, true) ?: [];
        $last = json_decode((string) $lead->latest_touch, true) ?: $first;

        return array_filter([
            'Lead ID' => $lead->lead_id,
            'Date Received' => $lead->submitted_at->copy()->timezone('Asia/Karachi')->format('Y-m-d'),   // reporting time zone of the sheet (00_README)
            'Lead Source' => $this->sourceLabel($lead),
            'Campaign' => $lead->utm_campaign,
            'Ad Name' => $lead->utm_content,
            'UTM Source' => $lead->utm_source,
            'UTM Medium' => $lead->utm_medium,
            'UTM Campaign' => $lead->utm_campaign,
            'UTM Content' => $lead->utm_content,
            'UTM Term' => $lead->utm_term,
            'Contact Method' => 'Website form',
            'Client Name' => $lead->name,
            'Company Name' => $lead->company,
            'Country' => $lead->country,
            'Email' => $lead->email,
            'Phone' => $lead->phone,
            'Service Requested' => ContactEnquiry::serviceLabel($lead->service) ?? 'Not specified',
            'Project Description' => $lead->project_description,
            'Inquiry Type' => ['quote' => 'Quote request', 'free_trial' => 'Free trial request', 'contact' => 'Contact form'][$lead->form_type] ?? $lead->form_type,
            'Submission Timestamp' => $lead->submitted_at->copy()->utc()->toIso8601String(),
            'Landing Page' => $lead->landing_page,
            'Referrer' => $lead->referrer,
            'GCLID' => $lead->gclid,
            'GBRAID' => $lead->gbraid,
            'WBRAID' => $lead->wbraid,
            'FBCLID' => $lead->fbclid,
            'FBC' => $lead->fbc,
            'FBP' => $lead->fbp,
            'Consent Status' => $lead->ads_consent ? 'Ad measurement allowed' : 'Ad measurement not allowed',
            'First Touch Source' => $this->touchLabel($first),
            'Latest Non-Direct Source' => $this->touchLabel($last, true),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** Starting values, written only when the row is first created. */
    public function defaults(Lead $lead): array
    {
        return [
            'Lead Status' => $lead->lead_status ?: 'New',
            'Lead Quality' => $lead->lead_quality ?: 'Unreviewed',
            'Record Type' => $lead->record_type ?: 'Genuine',     // Genuine | Test
            'Google Offline Sync Status' => $lead->offline_sync_status ?: 'Not Ready',
            'Meta Offline Sync Status' => $lead->offline_sync_status ?: 'Not Ready',
        ];
    }

    private function sourceLabel(Lead $lead): string
    {
        $s = strtolower((string) $lead->utm_source);
        $m = strtolower((string) $lead->utm_medium);
        $paid = (bool) preg_match('/cpc|paid|ppc|ads?/', $m);
        if (preg_match('/chatgpt|openai/', $s)) {
            return $paid ? 'ChatGPT Ads' : 'ChatGPT';
        }
        if ($lead->gclid || $lead->gbraid || $lead->wbraid || (str_contains($s, 'google') && $paid)) {
            return 'Google Ads';
        }
        if ($lead->fbclid || preg_match('/facebook|meta|instagram|^fb$|^ig$/', $s)) {
            return $paid || $lead->fbclid ? 'Meta Ads' : 'Meta (organic)';
        }
        if ($s !== '') {
            return $lead->utm_source;
        }
        $host = parse_url((string) $lead->referrer, PHP_URL_HOST);

        return $host ? 'Referral: ' . preg_replace('/^www\./', '', $host) : 'Direct / unknown';
    }

    private function touchLabel(array $t, bool $nonDirectOnly = false): ?string
    {
        $bits = array_filter([$t['utm_source'] ?? null, $t['utm_medium'] ?? null, $t['utm_campaign'] ?? null]);
        if ($bits) {
            return implode(' / ', $bits);
        }
        $host = parse_url((string) ($t['referrer'] ?? ''), PHP_URL_HOST);
        if ($host) {
            return 'referral / ' . preg_replace('/^www\./', '', $host);
        }

        return $nonDirectOnly ? null : '(direct)';
    }
}
