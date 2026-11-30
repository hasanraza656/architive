<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Lets a tester add ?tracking=gtm (or ?tracking=direct) to any public URL to see that tracking version in their own browser for a day,
 * while every other visitor keeps the configured TRACKING_MODE. ?tracking=reset removes the override. See tracking_mode() in app/helpers.php.
 */
class TrackingMode
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $q = $request->query('tracking');
        if (config('services.gtm.allow_override') && is_string($q) && $request->isMethod('GET')) {
            if (in_array($q, ['gtm', 'direct'], true)) {
                $response->headers->setCookie(cookie('arc_tracking', $q, 60 * 24, '/', null, $request->isSecure(), false, false, 'lax'));
            } elseif ($q === 'reset') {
                $response->headers->setCookie(cookie()->forget('arc_tracking'));
            }
        }

        return $response;
    }
}
