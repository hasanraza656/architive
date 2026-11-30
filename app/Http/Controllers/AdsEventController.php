<?php

namespace App\Http\Controllers;

use App\Services\Ads\MetaEvents;
use App\Services\Ads\OpenAiEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Server copy of the browser's WhatsApp tap: OpenAI custom event "whatsapp" and Meta "Contact", both with the SAME id as the browser's own event, so
 * each platform keeps one. The browser only calls this after sending its own event, only when the visitor's cookie choice allows ad measurement
 * and never for test visitors (?arc_test=1). The ad cookies (__oppref, __obref, _fbp, _fbc) arrive with the request itself.
 * Public endpoint, so: same-site only, strict id format, an id counts once, rate limited, and it always answers 204.
 */
class AdsEventController extends Controller
{
    public function whatsapp(Request $request, OpenAiEvents $openai, MetaEvents $meta)
    {
        $origin = $request->headers->get('Origin');
        if ($origin && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
            return response()->noContent();
        }

        $id = (string) $request->input('id');
        $useOpenAi = $openai->enabled() && config('services.openai_pixel.server_whatsapp');
        $useMeta = $meta->enabled();
        if (! preg_match('/^wa_[a-z0-9]{8,40}$/', $id) || (! $useOpenAi && ! $useMeta)) {
            return response()->noContent();
        }
        if (! Cache::add('wa-tap:' . $id, 1, now()->addHour())) {   // the same tap is never sent twice (retries, double beacons)
            return response()->noContent();
        }

        $at = (int) $request->input('at');
        $ip = $request->ip();
        $ua = mb_substr((string) $request->userAgent(), 0, 300);
        $path = (string) $request->input('path', '/');   // address of the page without query string (the event builders strip it anyway)

        if ($useOpenAi) {
            $openai->whatsapp($id, [
                'consent' => true,   // the browser only sends this after checking the visitor's choice
                'at_ms' => $at, 'ip' => $ip, 'user_agent' => $ua, 'source_url' => $path,
                'oppref' => $this->cookie($request, '__oppref'), 'obref' => $this->cookie($request, '__obref'),
            ]);
        }
        if ($useMeta) {
            $meta->contact($id, 'whatsapp', [
                'consent' => true,
                'at_ms' => $at, 'ip' => $ip, 'user_agent' => $ua, 'source_url' => $path,
                'fbp' => $this->cookie($request, '_fbp'), 'fbc' => $this->cookie($request, '_fbc'),
            ]);
        }

        return response()->noContent();
    }

    private function cookie(Request $request, string $name): string
    {
        $v = (string) $request->cookies->get($name, '');

        return (strlen($v) <= 200 && preg_match('/^[\x21-\x7E]*$/', $v)) ? $v : '';
    }
}
