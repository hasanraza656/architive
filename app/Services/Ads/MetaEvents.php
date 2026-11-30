<?php

namespace App\Services\Ads;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Meta Conversions API, called directly from our server (no paid connector).
 *
 * The browser pixel and this class send the SAME event with the SAME name and event_id, which is how Meta deduplicates them:
 *   Lead     event_id "lead_<request number>"   (pixel: fbq('track','Lead',{},{eventID:'lead_<request number>'}))
 *   Contact  event_id "wa_..."                  (WhatsApp tap; same id as the browser's Contact and the OpenAI whatsapp event)
 * Never sent without the visitor's ad consent, for test records, or without the access token (META_CAPI_TOKEN, .env only).
 * The token travels in the request body, not in a URL, and is never logged. Failures are logged, retried with the same event id, and never
 * reach the visitor.
 */
class MetaEvents
{
    public function enabled(): bool
    {
        $p = config('services.meta_pixel');
        $c = config('services.meta_capi');

        return ! empty($p['enabled']) && ! empty($p['id']) && ! empty($c['enabled']) && ! empty($c['token']);
    }

    /** @param array{consent?:bool,fbp?:?string,fbc?:?string,fbclid?:?string,ip?:?string,user_agent?:?string,source_url?:?string,at_ms?:?int} $ctx */
    public function lead(Order $order, array $ctx): void
    {
        if (! $this->wants($ctx)) {
            return;
        }
        $email = $order->customer?->email ? mb_strtolower(trim($order->customer->email)) : null;

        $this->queue($this->event('Lead', 'lead_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $order->number), $ctx, $email ? ['em' => [hash('sha256', $email)]] : [], [
            'content_name' => \App\Services\Leads\LeadService::serviceType($order->service),
            'content_category' => 'inquiry',
        ]));
    }

    /** @param array{consent?:bool,fbp?:?string,fbc?:?string,fbclid?:?string,ip?:?string,user_agent?:?string,source_url?:?string,at_ms?:?int} $ctx */
    public function contact(string $eventId, string $method, array $ctx): void
    {
        if (! $this->wants($ctx)) {
            return;
        }
        $this->queue($this->event('Contact', $eventId, $ctx, [], ['content_name' => $method]));
    }

    private function wants(array $ctx): bool
    {
        return $this->enabled() && ! empty($ctx['consent']);
    }

    private function event(string $name, string $id, array $ctx, array $extraUser, array $custom): array
    {
        $user = array_filter([
            'client_ip_address' => $ctx['ip'] ?? null,
            'client_user_agent' => $ctx['user_agent'] ?? null,
            'fbp' => $this->clean($ctx['fbp'] ?? null),
            'fbc' => $this->fbc($ctx),
        ]) + $extraUser;

        return array_filter([
            'event_name' => $name,
            'event_time' => (int) round($this->ts($ctx) / 1000),
            'event_id' => $id,
            'event_source_url' => $this->url($ctx['source_url'] ?? null),
            'action_source' => 'website',
            'user_data' => $user,
            'custom_data' => $custom ?: null,
        ], fn ($v) => $v !== null);
    }

    private function queue(array $event): void
    {
        $done = false;   // a terminating callback stays registered on long-lived apps (tests, Octane): it must run once
        app()->terminating(function () use ($event, &$done) {
            if (! $done) {
                $done = true;
                $this->send($event);
            }
        });
    }

    public function send(array $event): bool
    {
        $p = config('services.meta_pixel');
        $c = config('services.meta_capi');
        $body = ['data' => [$event], 'access_token' => (string) $c['token']];
        if (! empty($c['test_code'])) {
            $body['test_event_code'] = (string) $c['test_code'];
        }
        try {
            $response = Http::asJson()->acceptJson()->timeout(6)
                ->retry(3, 400, fn ($e) => $e instanceof ConnectionException || ($e instanceof RequestException && $e->response->serverError()), throw: false)
                ->post('https://graph.facebook.com/' . trim((string) ($c['version'] ?: 'v23.0')) . '/' . rawurlencode((string) $p['id']) . '/events', $body);
            if ($response->successful()) {
                return true;
            }
            // Only the event id, status and Meta's own error text: never the token or visitor data.
            Log::warning('Meta conversion event rejected', ['event' => $event['event_id'] ?? null, 'status' => $response->status(), 'body' => mb_substr(preg_replace('/EAA[A-Za-z0-9]+/', '[token]', $response->body()), 0, 300)]);
        } catch (\Throwable $e) {
            Log::warning('Meta conversion event failed', ['event' => $event['event_id'] ?? null, 'error' => preg_replace('/EAA[A-Za-z0-9]+/', '[token]', $e->getMessage())]);
        }

        return false;
    }

    private function ts(array $ctx): int
    {
        $now = (int) round(microtime(true) * 1000);
        $at = (int) ($ctx['at_ms'] ?? 0);

        return ($at > 0 && abs($at - $now) < 60000) ? $at : $now;
    }

    private function clean(?string $v): ?string
    {
        $v = trim((string) $v);

        return ($v !== '' && strlen($v) <= 200 && preg_match('/^[\x21-\x7E]+$/', $v)) ? $v : null;
    }

    /** The _fbc cookie, or one built from the fbclid in the ad link (Meta's documented format fb.1.<time>.<fbclid>). */
    private function fbc(array $ctx): ?string
    {
        $c = $this->clean($ctx['fbc'] ?? null);
        if ($c) {
            return $c;
        }
        $id = $this->clean($ctx['fbclid'] ?? null);

        return $id ? 'fb.1.' . $this->ts($ctx) . '.' . $id : null;
    }

    /** Page address without query string or fragment. */
    private function url(?string $u): string
    {
        $p = parse_url((string) $u);
        $base = rtrim((string) config('app.url'), '/');
        $path = (is_array($p) && ! empty($p['path'])) ? $p['path'] : '/';

        return $base . (str_starts_with($path, '/') ? $path : '/' . $path);
    }
}
