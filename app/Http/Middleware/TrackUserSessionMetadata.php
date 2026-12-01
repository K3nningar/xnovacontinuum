<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackUserSessionMetadata
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->hasSession() || ! Auth::check()) {
            return $response;
        }

        if (! $request->session()->has('auth.logged_in_at')) {
            $request->session()->put('auth.logged_in_at', now()->timestamp);
        }

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            $request->session()->put('tracking.last_url', $request->fullUrl());
            $request->session()->put('tracking.last_url_at', now()->timestamp);
        }

        if ($request->headers->has('CF-IPCountry')) {
            $country = strtoupper((string) $request->header('CF-IPCountry'));
            if (preg_match('/\A[A-Z]{2}\z/', $country) === 1) {
                $request->session()->put('tracking.country', $country);
            }
        }

        if ($request->headers->has('X-VPN-Detected')) {
            $value = strtolower((string) $request->header('X-VPN-Detected'));
            $request->session()->put('tracking.vpn', in_array($value, ['1', 'true', 'yes', 'on'], true));
        }

        return $response;
    }
}

