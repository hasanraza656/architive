<?php

use Illuminate\Support\Facades\Route;

if (! function_exists('pu')) {
    /**
     * Page URL with the canonical trailing slash (client URL structure: /about-us/).
     * Usage: pu('contact', [], ['service' => 'bim'])  ->  https://site/contact/?service=bim
     */
    function pu(string $name, array $params = [], array $query = [], bool $absolute = false): string
    {
        $url = route($name, $params, $absolute);
        $url = ($url === '' ? '/' : rtrim($url, '/') . '/');

        return $query ? $url . '?' . http_build_query($query) : $url;
    }
}

if (! function_exists('tracking_mode')) {
    /** 'direct' (GA4 / Ads / Meta loaded by the site) or 'gtm' (only the Tag Manager container). A tester can override it for their own browser. */
    function tracking_mode(): string
    {
        $mode = config('services.gtm.mode') === 'gtm' ? 'gtm' : 'direct';
        if (config('services.gtm.allow_override')) {
            $q = request()->query('tracking');
            $o = in_array($q, ['gtm', 'direct'], true) ? $q : ($q === 'reset' ? null : request()->cookie('arc_tracking'));
            if (in_array($o, ['gtm', 'direct'], true)) {
                $mode = $o;
            }
        }

        return $mode;
    }
}

if (! function_exists('hl')) {
    /** Escape text and turn [[...]] into a highlighted <mark> (case-study text the client still has to check). */
    function hl(?string $text): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString(preg_replace('/\[\[(.+?)\]\]/', '<mark>$1</mark>', e($text)));
    }
}

if (! function_exists('abs_pu')) {
    /** Absolute canonical URL for a named page. */
    function abs_pu(string $name, array $params = []): string
    {
        return pu($name, $params, [], true);
    }
}

if (! function_exists('asset_v')) {
    /** Asset URL with a cache-busting mtime query string. */
    function asset_v(string $path): string
    {
        $file = public_path($path);
        $v = is_file($file) ? filemtime($file) : time();

        return asset($path) . '?v=' . $v;
    }
}

if (! function_exists('is_page')) {
    /** True when the current route matches one of the given names (wildcards allowed). */
    function is_page(string ...$names): bool
    {
        return Route::currentRouteName() !== null && Route::is(...$names);
    }
}

if (! function_exists('money')) {
    /** money(125000) -> "$1,250.00" (amounts are stored in cents) */
    function money(int|float|null $cents, ?string $currency = null): string
    {
        return \App\Support\Money::format($cents, $currency);
    }
}
